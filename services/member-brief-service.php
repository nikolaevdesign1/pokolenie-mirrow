<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Find the lead in pipeline 9395722 with status 83319054 for an Amo contact.
 * Used before sending contact data (e.g. in save_user_initially).
 *
 * @param object $contact Amo contact with _embedded->leads.
 * @return array{ 'lead' => object|null, 'reason' => null|'refill_disabled'|'tg_incorrect' } Lead to use and reason when null.
 */
function get_amo_lead_for_contact( $contact, $Amo = null ) {
    $stub_leads = isset( $contact->_embedded->leads ) ? $contact->_embedded->leads : [];
    $all_leads  = [];
    foreach ( $stub_leads as $stub ) {
        if ( ! isset( $stub->pipeline_id ) && isset( $stub->id ) && $Amo ) {
            $full = $Amo->GetLead( $stub->id );
            if ( $full && isset( $full->id ) ) {
                $all_leads[] = $full;
                continue;
            }
        }
        $all_leads[] = $stub;
    }
    $leads_in_pipeline  = array_values( array_filter( $all_leads, function ( $lead ) {
        return isset( $lead->pipeline_id ) && (int) $lead->pipeline_id === AMO_PIPELINE_CHILDER;
    } ) );
    $lead_to_use = null;
    $has_active_not_83319054 = false;
    foreach ( $leads_in_pipeline as $lead ) {
        $sid = isset( $lead->status_id ) ? (int) $lead->status_id : 0;
        if ( $sid === AMO_STATUS_READY_FOR_CONTACT || $sid === AMO_STATUS_WARM_BASE ) {
            $lead_to_use = $lead;
            break;
        }
        if ( $sid !== AMO_STATUS_CLOSED_1 && $sid !== AMO_STATUS_CLOSED_2 ) {
            $has_active_not_83319054 = true;
        }
    }
    $reason = null;
    if ( $lead_to_use === null ) {
        $reason = ( count( $leads_in_pipeline ) > 0 && $has_active_not_83319054 ) ? 'refill_disabled' : 'tg_incorrect';
    }
    return [ 'lead' => $lead_to_use, 'reason' => $reason ];
}

function save_user_initially() {
    if ( ! isset( $_POST['save_data'] ) ) {
        return;
    }
    if ( ! is_user_logged_in() ) {
        return;
    }

    if ( ! isset( $_POST['contact_nonce'] ) ) {
        return;
    }
    if ( ! wp_verify_nonce( $_POST['contact_nonce'], 'save_contact_data' ) ) {
        return;
    }

    $user_id  = get_current_user_id();
    $user_key = 'user_' . $user_id;

    // Получаем текущие значения
    $existing_group    = get_field('user', $user_key) ?: [];
    $existing_guardian = get_field('guardian', $user_key) ?: [];

    // -----------------------
    // ТЕКСТОВЫЕ ПОЛЯ USER
    // -----------------------
    $user_map = [
        'name'     => 'name',
        'phone'    => 'phone',
        'telegram' => 'telegram',
        'vk'       => 'vk',
        'city'     => 'city',
        'email'    => 'email',
    ];

    foreach ($user_map as $post_key => $acf_key) {
        if (isset($_POST[$post_key])) {
            $existing_group[$acf_key] = sanitize_text_field($_POST[$post_key]);
        }
    }

    // -----------------------
    // ТЕКСТОВЫЕ ПОЛЯ GUARDIAN
    // -----------------------
    $guardian_map = [
        'guardian_name'  => 'name',
        'guardian_phone' => 'phone',
        'guardian_email' => 'email',
    ];
    foreach ($guardian_map as $post_key => $acf_key) {
        if (isset($_POST[$post_key])) {
            $existing_guardian[$acf_key] = sanitize_text_field($_POST[$post_key]);
        }
    }

    // -----------------------
    // ФАЙЛЫ
    // -----------------------
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';

    // --- Passport ---
    if (!empty($_FILES['passport-file']['name'])) {
        // загружаем новый файл
        $attachment_id = media_handle_upload('passport-file', $user_id);
        if (!is_wp_error($attachment_id)) {
            $existing_group['passport'] = $attachment_id;
        }
    } elseif (!empty($_POST['passport-file-delete']) && $_POST['passport-file-delete'] === '1') {
        // удаляем файл
        $existing_group['passport'] = null;
    } elseif (!empty($_POST['passport_current'])) {
        // оставляем старый файл, если ничего не меняли
        $attachment_id = attachment_url_to_postid(esc_url_raw($_POST['passport_current']));
        if ($attachment_id) {
            $existing_group['passport'] = $attachment_id;
        }
    }

    // --- Child Doc ---
    if (!empty($_FILES['passport-reg-file']['name'])) {
        $attachment_id = media_handle_upload('passport-reg-file', $user_id);
        if (!is_wp_error($attachment_id)) {
            $existing_group['child_doc'] = $attachment_id;
        }
    } elseif (!empty($_POST['passport-reg-file-delete']) && $_POST['passport-reg-file-delete'] === '1') {
        $existing_group['child_doc'] = null;
    } elseif (!empty($_POST['passport-reg-current'])) {
        $attachment_id = attachment_url_to_postid(esc_url_raw($_POST['passport-reg-current']));
        if ($attachment_id) {
            $existing_group['child_doc'] = $attachment_id;
        }
    }

    // -----------------------
    // СОХРАНЕНИЕ ВСЕГО
    // -----------------------
    update_field('user', $existing_group, $user_key);
    update_field('guardian', $existing_guardian, $user_key);

    // -----------------------
    // Обновление email WP-пользователя
    // -----------------------
    if (!empty($_POST['email']) && is_email($_POST['email'])) {
        wp_update_user([
            'ID' => $user_id,
            'user_email' => sanitize_email($_POST['email']),
        ]);
    }

    // -----------------------
    // Push contact/guardian data to AmoCRM (contact fields only; no lead status change)
    // -----------------------
    $userData     = get_user_data( $user_id );
    $telegram     = isset( $userData['user']['telegram'] ) ? trim( (string) $userData['user']['telegram'] ) : '';
    $clearedPhone = preg_replace( '/[^0-9]/', '', $userData['user']['phone'] ?? '' );

    if ( $telegram === '' ) {
        wp_redirect( home_url( '/контактные-данные/?tg_error=1' ) );
        exit;
    }

    require_once get_template_directory() . '/amo/AmoClassEA.php';
    $Amo    = new AmoClassEA();
    $contact = $Amo->FindContactByTelegram( $telegram );

    if ( ! $contact ) {
        wp_redirect( home_url( '/контактные-данные/?tg_error=1' ) );
        exit;
    }

    $result = get_amo_lead_for_contact( $contact, $Amo );
    if ( $result['lead'] === null ) {
        $param = $result['reason'] === 'refill_disabled' ? 'refill' : '1';
        wp_redirect( home_url( '/контактные-данные/?tg_error=' . $param ) );
        exit;
    }
    $lead_to_use = $result['lead'];

    $u = $userData['user'] ?? [];
    $age = get_age( $u['birthday'] ?? '' );
    try {
        $Amo->EditedContact( [
            'contact_id'           => (int) $contact->id,
            'phone'                => $clearedPhone,
            'first_name'           => trim( $u['name'] ?? '' ),
            'custom_fields_values' => [
                ['field_code' => 'EMAIL', 'values' => [['value' => trim( $u['email'] ?? '' ), 'enum_code' => 'WORK']]],
                ['field_code' => "PHONE", 'values' => [['value' => $clearedPhone]]],
                ['field_id' => 495265, 'values' => [['value' => $clearedPhone]]],
                ['field_id' => 536525, 'values' => [['value' => trim( $u['vk'] ?? '' )]]],
                ['field_id' => 528891, 'values' => [['value' => is_numeric( $age ) ? (int) $age : 0]]],
                ['field_id' => 528903, 'values' => [['value' => trim( $u['city'] ?? '' )]]],
            ],
        ] );
    } catch ( Exception $e ) {
        error_log( 'AmoCRM EditedContact Error: ' . $e->getMessage() );
        wp_redirect( home_url( '/контактные-данные/?tg_error=1' ) );
        exit;
    }

    $g = $userData['guardian'] ?? [];
    $m = $userData['main'] ?? [];
    $is_old_label = ( isset( $m['is_old'] ) && $m['is_old'] === 'yes' ) ? 'Да' : 'Нет';
    $passport_val = $u['passport'] ?? '';
    $passport_val = is_array( $passport_val ) && ! empty( $passport_val['url'] ) ? $passport_val['url'] : ( is_scalar( $passport_val ) ? (string) $passport_val : '' );
    $child_doc_val = $u['child_doc'] ?? '';
    $child_doc_val = is_array( $child_doc_val ) && ! empty( $child_doc_val['url'] ) ? $child_doc_val['url'] : ( is_scalar( $child_doc_val ) ? (string) $child_doc_val : '' );
    try {
        $Amo->EditedLead( [ [
            'id'                   => (int) $lead_to_use->id,
            'custom_fields_values' => [
                ['field_id' => 500205, 'values' => [['value' => $is_old_label]]],
                ['field_id' => 550443, 'values' => [['value' => trim( $u['name'] ?? '' )]]],
                ['field_id' => 550449, 'values' => [['value' => $clearedPhone]]],
                ['field_id' => 550451, 'values' => [['value' => trim( $u['email'] ?? '' )]]],
                ['field_id' => 550453, 'values' => [['value' => trim( $u['telegram'] ?? '' )]]],
                ['field_id' => 550455, 'values' => [['value' => trim( $u['vk'] ?? '' )]]],
                ['field_id' => 550457, 'values' => [['value' => trim( $u['city'] ?? '' )]]],
                ['field_id' => 550465, 'values' => [['value' => trim( $u['city'] ?? '' )]]],
                ['field_id' => 550459, 'values' => [['value' => trim( $passport_val )]]],
                ['field_id' => 550461, 'values' => [['value' => trim( $child_doc_val )]]],
                ['field_id' => 556051, 'values' => [['value' => trim( $g['name'] ?? '' )]]],
                ['field_id' => 556053, 'values' => [['value' => trim( $g['phone'] ?? '' )]]],
                ['field_id' => 556055, 'values' => [['value' => trim( $g['email'] ?? '' )]]],
            ],
        ] ] );
    } catch ( Exception $e ) {
        error_log( 'AmoCRM EditedLead Error: ' . $e->getMessage() );
    }

    update_user_meta( $user_id, 'amo_lead_id', (int) $lead_to_use->id );
    update_user_meta( $user_id, 'amo_contact_id', (int) $contact->id );

    wp_redirect( home_url( '/выбор-наставника' ) );
    exit;
}

add_action('template_redirect', 'save_user_initially');


function get_age( $birthday ) {
	if ( empty( $birthday ) ) {
		return '';
	}
	try {
		$birth = new DateTime( $birthday );
		$now = new DateTime();
		return $birth->diff( $now )->y;
	} catch ( Exception $e ) {
		return '';
	}
}

function get_user_data($userID = false) {

	if(!$userID) $userID = get_current_user_id();
	if(!$userID) return false;

	return [
		'main' => [
			'name' => get_field('name', 'user_'.$userID),
			'is_old' => get_field('is_old', 'user_'.$userID),
			'status' => get_field('status', 'user_'.$userID),
			'amo_id' => get_field('amo_id', 'user_'.$userID)
		],
		'guardian' => get_field('guardian', 'user_'.$userID),
		'user' => get_field('user', 'user_'.$userID),
		'data' => get_field('data', 'user_'.$userID),
	];

}

/**
 * Build AmoCRM custom fields for brief/questionnaire only (available after full brief).
 *
 * @param array $userData From GetUserData().
 * @return array
 */
function build_amo_brief_fields( $userData ) {
	$d = $userData['data'] ?? [];
	$dob = $d['question_2'] ?? '';
	$age = '';
	if ( $dob && preg_match( '/^(\d{2})\.(\d{2})\.(\d{4})$/', $dob, $m ) ) {
		$age = (string) ( (int) date('Y') - (int) $m[3] - ( date('md') < $m[2] . $m[1] ? 1 : 0 ) );
	}
	return [
        ['field_id' => 557271, 'values' => [['value' => (string) $dob]]],
		['field_id' => 557269, 'values' => [['value' => (string) $age]]],
		['field_id' => 550463, 'values' => [['value' => (string) ($d['formentor'] ?? '')]]],
		['field_id' => 556495, 'values' => [['value' => (string) ($d['question_4'] ?? '')]]],
		['field_id' => 550469, 'values' => [['value' => (string) ($d['question_5'] ?? '')]]],
		['field_id' => 556713, 'values' => [['value' => (string) ($d['question_6'] ?? '')]]],
		['field_id' => 557075, 'values' => [['value' => (string) ($d['question_7'] ?? '')]]],
		['field_id' => 556717, 'values' => [['value' => (string) ($d['question_8'] ?? '')]]],
		['field_id' => 556719, 'values' => [['value' => (string) ($d['question_9'] ?? '')]]],
		['field_id' => 556721, 'values' => [['value' => (string) ($d['question_10'] ?? '')]]],
		['field_id' => 556723, 'values' => [['value' => (string) ($d['question_11'] ?? '')]]],
		['field_id' => 556725, 'values' => [['value' => (string) ($d['question_12'] ?? '')]]],
		['field_id' => 556727, 'values' => [['value' => (string) ($d['question_13'] ?? '')]]],
	];
}

function get_custom_user_fields() {

	$result = [];

	$fields = acf_get_fields(993);

	foreach($fields as $k => $field) {
		if($field['type'] != 'group') continue;
		$result[$field['name']] = $field;
	}

	return $result;

}

/**
 * Обработчик «Сохранить» анкету.
 *
 * Использует закэшированный amo_lead_id (сохраняется при успешной отправке контактных данных в save_user_initially).
 * Сохраняет бриф в ACF, создаёт CPT application, обновляет контакт и лид в AmoCRM, редирект на /статус/.
 */
function finish_brief( $redirect = '/статус/' ) {
    $user_id    = get_current_user_id();
    $user_group = get_field( 'user', 'user_' . $user_id );

    $lead_id      = (int) get_user_meta( $user_id, 'amo_lead_id', true );
    $contact_id   = (int) get_user_meta( $user_id, 'amo_contact_id', true );

    $notesModifiedFields = '';
    $date_group = get_field( 'data', 'user_' . $user_id );
    if ( ! is_array( $date_group ) ) {
        $date_group = [];
    }
    $allFields = get_custom_user_fields();

    if ( isset( $_POST['formentor'] ) ) {
        $new_val = sanitize_text_field( $_POST['formentor'] );
        if ( isset( $date_group['formentor'] ) && $date_group['formentor'] !== $new_val ) {
            $notesModifiedFields .= "Изменено поле (К какому наставнику) \nСтарое значение: " . $date_group['formentor'] . " \nНовое значение: " . $new_val . "\n\n____________________________\n\n";
        }
        $date_group['formentor'] = $new_val;
    }
    for ( $i = 2; $i <= 15; $i++ ) {
        $field_name = 'question_' . $i;
        if ( isset( $_POST[ $field_name ] ) ) {
            $new_val = sanitize_text_field( $_POST[ $field_name ] );
            if ( isset( $date_group[ $field_name ] ) && $date_group[ $field_name ] !== $new_val ) {
                $itemLabel = '';
                if ( ! empty( $allFields['data']['sub_fields'] ) ) {
                    foreach ( $allFields['data']['sub_fields'] as $fieldItem ) {
                        if ( $fieldItem['name'] === $field_name ) {
                            $itemLabel = $fieldItem['label'];
                            break;
                        }
                    }
                }
                $notesModifiedFields .= "Изменено поле (" . $itemLabel . ") \nСтарое значение: " . ( $date_group[ $field_name ] ?? '' ) . " \nНовое значение: " . $new_val . "\n\n____________________________\n\n";
            }
            $date_group[ $field_name ] = $new_val;
        }
    }
    $date_group['системное_поле'] = '123';
    update_field( 'data', $date_group, 'user_' . $user_id );
    update_field( 'status', 'step1', 'user_' . $user_id );

    $has_previous_applications = get_posts( [
        'post_type'      => 'application',
        'author'         => $user_id,
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'post_status'    => 'any',
    ] );
    $is_first_application = empty( $has_previous_applications );
    $application_type    = $is_first_application ? 'new' : 'update';
    $user_name           = $user_group['name'] ?? '';
    $mentor_name         = $date_group['formentor'] ?? '';

    $application_id = wp_insert_post( [
        'post_type'   => 'application',
        'post_status' => 'publish',
        'post_title'  => ( $is_first_application ? 'Новая заявка' : 'Обновление заявки' ) . ' — ' . $user_name . ' — ' . current_time( 'd.m.Y H:i' ),
    ] );

    if ( ! is_wp_error( $application_id ) && $application_id ) {
        update_post_meta( $application_id, 'app_user', $user_name );
        update_post_meta( $application_id, 'application_type', $application_type );
        update_post_meta( $application_id, 'created_at', current_time( 'mysql' ) );
        update_post_meta( $application_id, 'phone', $user_group['phone'] ?? '' );
        update_post_meta( $application_id, 'email', $user_group['email'] ?? '' );
        update_post_meta( $application_id, 'coach', $mentor_name );
        for ( $i = 2; $i <= 15; $i++ ) {
            $key = 'question_' . $i;
            if ( ! empty( $date_group[ $key ] ) ) {
                update_post_meta( $application_id, $key, sanitize_textarea_field( $date_group[ $key ] ) );
            }
        }
        wp_mail(
            get_option( 'admin_email' ),
            $is_first_application ? 'Новая заявка' : 'Обновление заявки',
            $is_first_application ? 'Поступила новая заявка от ' . $user_name : 'Пользователь отправил обновление заявки: ' . $user_name
        );
    }

    $userData      = get_user_data();
    $clearedPhone  = preg_replace( '/[^0-9]/', '', $userData['user']['phone'] ?? '' );
    $u             = $userData['user'] ?? [];
    $age           = get_age( $u['birthday'] ?? '' );
    $contactFields = [
        ['field_id' => 495263, 'values' => [['value' => (string) trim( $userData['data']['question_2'] ?? '' )]]],
    ];
    $briefFields   = build_amo_brief_fields( $userData );

    require_once get_template_directory() . '/amo/AmoClassEA.php';
    $Amo = new AmoClassEA();

    try {
        $Amo->EditedContact( [
            'contact_id'            => $contact_id ?: null,
            'phone'                 => $clearedPhone,
            'first_name'            => trim( $userData['user']['name'] ?? '' ),
            'custom_fields_values'  => $contactFields,
        ] );

        if ( $lead_id > 0 ) {
            if ( $notesModifiedFields ) {
                $Amo->AddLeadNote( $lead_id, $notesModifiedFields );
            }

            $fullBriefNote = "Наставник: " . ( $date_group['formentor'] ?? '' ) . "\n\n";
            if ( ! empty( $allFields['data']['sub_fields'] ) ) {
                foreach ( $allFields['data']['sub_fields'] as $fieldItem ) {
                    $key = $fieldItem['name'];
                    if ( isset( $date_group[ $key ] ) && $date_group[ $key ] !== '' ) {
                        $fullBriefNote .= $fieldItem['label'] . ":\n" . $date_group[ $key ] . "\n\n";
                    }
                }
            }
            $Amo->AddLeadNote( $lead_id, trim( $fullBriefNote ) );

            $current_lead       = $Amo->GetLead( $lead_id );
            $current_status_id  = isset( $current_lead->status_id ) ? (int) $current_lead->status_id : 0;
            $is_warm_base       = $current_status_id === AMO_STATUS_WARM_BASE;

            if ( $is_warm_base ) {
                $Amo->AddLeadNote( $lead_id, 'Переведено из теплой базы' );
            }

            $new_status_id = $is_warm_base ? AMO_STATUS_ACCEPTED_BRIEF : AMO_STATUS_BRIEF_SUBMITTED;

            $Amo->EditedLead( [ [
                'id'                   => $lead_id,
                'status_id'            => $new_status_id,
                'pipeline_id'          => AMO_PIPELINE_CHILDER,
                'tags_to_add'          => [ [ 'name' => 'Анкета отправлена' ], [ 'name' => $mentor_name ] ],
                'custom_fields_values' => $briefFields,
            ] ] );
        } else {
            error_log( 'AmoCRM skipped: amo_lead_id is 0 for user_id=' . $user_id );
        }
    } catch ( Exception $e ) {
        error_log( 'AmoCRM API Error in handle_save_brief: ' . $e->getMessage() . ' | contact_id: ' . $contact_id . ' | lead_id: ' . $lead_id );
    }

    wp_redirect( home_url( $redirect ) );
    exit;
}

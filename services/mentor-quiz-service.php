<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'MENTOR_QUIZ_AMO_FIELD_MAP', [
    1  => 556143, // ФИО
    2  => 556145, // Возраст
    3  => 556147, // Город
    4  => 556149, // Telegram
    5  => 556151, // Телефон
    6  => 556163, // Текущая роль
    7  => 556165, // Сферы работы
    8  => 557273, // Компании/проекты
    9  => 556169, // Годовой оборот
    10 => 556171, // Личный доход
    11 => 556173, // Сотрудники
    12 => 557275, // Рекомендации
    13 => 556177, // Мотивация
    14 => 556179, // Время
    15 => 556181, // Источник
] );

/**
 * Extract and normalize the submitter's full name from answers.
 *
 * @param array<int, string> $answers
 * @return string
 */
function mentor_quiz_extract_fio( array $answers ): string {
    return ! empty( $answers[1] )
        ? trim( preg_replace( '/\s+/', ' ', $answers[1] ) )
        : 'Без имени';
}

/**
 * Parse and sanitize quiz answers from a POST array (quiz_q1…quiz_q15).
 *
 * @param array $post Typically $_POST.
 * @return array<int, string> 1-indexed answers array.
 */
function mentor_quiz_parse_answers( array $post ): array {
    $answers = [];
    for ( $i = 1; $i <= 15; $i++ ) {
        $key        = 'quiz_q' . $i;
        $answers[$i] = isset( $post[$key] ) ? sanitize_textarea_field( $post[$key] ) : '';
    }
    return $answers;
}

/**
 * Save quiz answers as a private CPT post.
 *
 * @param array<int, string> $answers
 * @return int|WP_Error Post ID or error.
 */
function mentor_quiz_save_post( array $answers ) {
    $fio = mentor_quiz_extract_fio( $answers );

    $current_datetime = current_time( 'd.m.Y H:i' );
    $post_title       = sprintf( 'Новая заявка — %s — %s', $fio, $current_datetime );

    $post_id = wp_insert_post( [
        'post_type'   => 'application_coaches',
        'post_status' => 'private',
        'post_title'  => $post_title,
    ] );

    if ( $post_id && ! is_wp_error( $post_id ) ) {
        for ( $i = 1; $i <= 15; $i++ ) {
            update_field( 'вопрос_' . $i, $answers[$i], $post_id );
        }
    }

    return $post_id;
}

/**
 * Build AmoCRM custom_fields_values array from quiz answers.
 *
 * @param array<int, string> $answers
 * @return array
 */
function mentor_quiz_build_amo_fields( array $answers ): array {
    $fields = [];
    foreach ( MENTOR_QUIZ_AMO_FIELD_MAP as $questionNum => $fieldId ) {
        if ( ! empty( $answers[$questionNum] ) ) {
            $fields[] = [
                'field_id' => $fieldId,
                'values'   => [ [ 'value' => $answers[$questionNum] ] ],
            ];
        }
    }
    return $fields;
}

/**
 * Normalize a Telegram handle — ensure it starts with @.
 *
 * @param string $telegram
 * @return string
 */
function mentor_quiz_normalize_telegram( string $telegram ): string {
    $telegram = trim( $telegram );
    if ( $telegram !== '' && strpos( $telegram, '@' ) !== 0 ) {
        $telegram = '@' . $telegram;
    }
    return $telegram;
}

/**
 * Push quiz answers into AmoCRM (Stage 2).
 * Patches the existing lead and contact with all quiz answers.
 *
 * @param AmoClassEA         $amo
 * @param int                $lead_id
 * @param array<int, string> $answers
 * @return void
 */
function mentor_quiz_sync_amo( AmoClassEA $amo, int $lead_id, array $answers ): void {
    $custom_fields = mentor_quiz_build_amo_fields( $answers );
    $fio           = mentor_quiz_extract_fio( $answers );
    $telegram      = mentor_quiz_normalize_telegram( $answers[4] ?? '' );
    $phone         = ! empty( $answers[5] ) ? trim( $answers[5] ) : '';

    $amo->EditedLead( [ [
        'id'                   => $lead_id,
        'custom_fields_values' => $custom_fields,
    ] ] );

    if ( $telegram ) {
        $contact = $amo->FindContactByTelegram( $telegram );
        if ( $contact && ! empty( $contact->id ) ) {
            $contact_fields = [];
            if ( $phone ) {
                $contact_fields[] = [ 'field_code' => 'PHONE', 'values' => [ [ 'value' => $phone ] ] ];
            }

            $amo->EditedContact( [
                'contact_id'           => (int) $contact->id,
                'first_name'           => $fio,
                'custom_fields_values' => $contact_fields,
            ] );
        }
    }

    $note_labels = [
        1  => 'ФИО',
        2  => 'Возраст',
        3  => 'Город',
        4  => 'Telegram',
        5  => 'Телефон',
        6  => 'Текущая роль',
        7  => 'Сферы работы',
        8  => 'Компании/проекты',
        9  => 'Годовой оборот',
        10 => 'Личный доход',
        11 => 'Сотрудники',
        12 => 'Рекомендации',
        13 => 'Мотивация',
        14 => 'Время',
        15 => 'Источник',
    ];

    $note_lines = [];
    foreach ( $note_labels as $num => $label ) {
        if ( ! empty( $answers[$num] ) ) {
            $note_lines[] = $label . ': ' . $answers[$num];
        }
    }

    if ( ! empty( $note_lines ) ) {
        $amo->AddLeadNote( $lead_id, implode( "\n", $note_lines ) );
    }
}

/**
 * Handle the full mentor quiz POST submission.
 * Validates nonce, saves the CPT post, syncs with AmoCRM.
 *
 * @param array $post POST data. Defaults to $_POST.
 * @return bool True on success, false if nonce invalid or post save failed.
 */
function mentor_quiz_handle_submission( array $post = [] ): bool {
    if ( empty( $post ) ) {
        $post = $_POST;
    }

    if ( ! isset( $post['application_nonce'] ) ) {
        return false;
    }
    if ( ! wp_verify_nonce( $post['application_nonce'], 'save_application_coach' ) ) {
        return false;
    }

    $answers = mentor_quiz_parse_answers( $post );
    $post_id = mentor_quiz_save_post( $answers );

    if ( ! $post_id || is_wp_error( $post_id ) ) {
        return false;
    }

    $lead_id = ! empty( $post['amo_lead_id'] ) ? intval( $post['amo_lead_id'] ) : 0;

    if ( ! $lead_id ) {
        error_log( 'AmoCRM Stage 2 error: amo_lead_id missing in submission' );
        return true;
    }

    require_once get_template_directory() . '/amo/AmoClassEA.php';
    $amo = new AmoClassEA();

    try {
        mentor_quiz_sync_amo( $amo, $lead_id, $answers );
    } catch ( Exception $e ) {
        error_log( 'AmoCRM Stage 2 error: ' . $e->getMessage() );
    }

    return true;
}

/**
 * AJAX handler — Stage 1: create an initial AmoCRM lead when Telegram is entered.
 */
function mentor_quiz_create_initial_lead(): void {
    if ( empty( $_POST['quiz_q4'] ) ) {
        wp_send_json_error( [ 'message' => 'Telegram is required' ] );
    }

    $telegram = sanitize_text_field( $_POST['quiz_q4'] );
    $name     = ! empty( $_POST['quiz_q1'] ) ? sanitize_text_field( $_POST['quiz_q1'] ) : '';
    $age      = ! empty( $_POST['quiz_q2'] ) ? sanitize_text_field( $_POST['quiz_q2'] ) : '';
    $city     = ! empty( $_POST['quiz_q3'] ) ? sanitize_text_field( $_POST['quiz_q3'] ) : '';

    $telegram = mentor_quiz_normalize_telegram( $telegram );

    require_once get_template_directory() . '/amo/AmoClassEA.php';
    $amo = new AmoClassEA();

    try {
        $result = $amo->CreateInitialLead( $telegram, $name, $age, $city, AMO_PIPELINE_COACHES, AMO_STATUS_NEW_LEAD, [
            'hard_block'   => AMO_STATUS_READY_FOR_CONTACT,
            'allow_closed' => [ AMO_STATUS_CLOSED_1, AMO_STATUS_CLOSED_2 ],
        ] );

        if ( ! empty( $result['blocked'] ) ) {
            wp_send_json_error( [ 'message' => $result['error'], 'blocked' => true ] );
        }

        if ( ! empty( $result['lead_id'] ) ) {
            wp_send_json_success( [ 'lead_id' => $result['lead_id'], 'message' => 'Lead created successfully' ] );
        }

        wp_send_json_error( [ 'message' => $result['error'] ?? 'Failed to create lead' ] );

    } catch ( Exception $e ) {
        error_log( 'AmoCRM Stage 1 error: ' . $e->getMessage() );
        wp_send_json_error( [ 'message' => 'Error creating lead' ] );
    }
}

<?php
/* Template Name: Личный кабинет опекуна */
get_header('person');

if ( ! is_user_logged_in() ) {
    echo '<p>Вы не авторизованы</p>';
    return;
} 



$user_id = get_current_user_id();


$group = get_field('user', 'user_' . $user_id);
$name = $group['name'];
$date = $group['birthday'];
$age = $group['age'];
$phone = $group['phone'];
$user = wp_get_current_user();
$email = $user->user_email;
$telegram = $group['telegram'];
$vk = $group['vk'];
$city = $group['city'];
$passport = $group['passport'];
$passport_reg_url = $group['child_doc'];


$group_parent = get_field('guardian', 'user_' . $user_id);
$name_guardian = $group_parent['name'];
$phone_guardian = $group_parent['phone'];
$email_guardian = $group_parent['email']


?>

<main>

    <div class="personal-main-section">
        <div class="container">
            <div class="personal-header">
                <div class = "title">Личный кабинет</div>
            </div>
            
            <div class="personal-flex">
                <div class="personal-sidebar">
                    <div class="personal-sidebar-container">
                        <div class = "title">Анкета участника</div>
                        <ul>
                            <li  class = "active"><a href="/профиль/"><img src="<?php echo get_template_directory_uri() . '/assets/images/acc/i1-a.svg'?>" alt="">Контактные данные</a></li>
                            <li><a href="/бриф/"><img src="<?php echo get_template_directory_uri() . '/assets/images/acc/i2.svg'?>" alt="">Регистрация к наставнику</a></li>
                        </ul>
                        <div class = "title">Статус</div>
                        <ul>
                            <li><a href="/статус/"><img src="<?php echo get_template_directory_uri() . '/assets/images/acc/i3.svg'?>" alt="">Отследить статус заявки</a></li>
                        </ul>

                        <div class="pesronal-sidebar-button">
                            <a href="<?php the_field('телеграм', 'options')?>" target = "_blank">Перейти в Telegram канал</a>
                        </div>
                    </div>
                </div>
                <div class="personal-admin">
                    <div class="brief-container" style = "height:100%;">
                        <div class="brief-header">
                            <div class = "title">Контактные данные</div>
                        </div>
                        <div class="brief-contact-data">
						
                            <form class = "contact-data-form" method="post" enctype="multipart/form-data">
								<div class = "contact-data-form-step" data-step="1" style="display:block;">
									<div class = "title">
										Шаг 1. Контактные данные родителя или опекуна
									</div>
									 <label>
                                    	<p>1. ФИО опекуна</p>
										<input type="text" name="guardian_name" placeholder="ФИО" value = "<?php echo $name_guardian?>"  required>
                                	</label>
									  <label>
                                    	<p>2. Ваш телефон</p>
                                    	<input type="text" name="guardian_phone" placeholder = "8(___)___-__-__" value = "<?php echo $phone_guardian?>" required>
                               		</label>
									 <label>
                                    <p>3. Ваш e-mail</p>
                                    <input type="email" name="guardian_email" value = "<?php echo $email_guardian ?>" required> 
                                </label>
									<div class="file-upload">
    <p>4. Фотография лицевой стороны паспорта</p>

    <?php
$passport_url = '';

    // Если ACF вернул массив
    if (is_array($passport) && !empty($passport['url'])) {
        $passport_url = $passport['url'];
    }
    // Если вернул число (ID вложения)
    elseif (is_numeric($passport)) {
        $passport_url = wp_get_attachment_url($passport);
    }
    // Если вернул строку
    elseif (is_string($passport) && !empty($passport)) {
        $passport_url = trim($passport);
    }
    ?>

    <div class="file-upload-buttons">
        <input type="file" name="passport-file" id="passport-file" accept="image/*" hidden >
        <input type="hidden" name="passport-file-delete" id="passport-file-delete" value="0" >
  		<input type="hidden" name="passport_current" value="<?php echo esc_url($passport_url); ?>">

        <?php if ($passport_url): ?>
            <!-- Уже загружен файл -->
            <button type="button" id="upload-btn" class="btn-red full-width" style="display:none;">Выбрать файл</button>

            <div class="preview" style="display:block;">
                <img id="preview-img" src="<?php echo esc_url($passport_url); ?>" alt="Превью">
                <button type="button" id="zoom-btn" class="zoom-btn">🔍</button>
            </div>

            <button type="button" id="replace-btn" class="btn-gray full-width">Заменить</button>
            <button type="button" id="remove-btn" class="btn-gray full-width">Удалить</button>
        <?php else: ?>
            <!-- Файла нет -->
            <button type="button" id="upload-btn" class="btn-red full-width">Выбрать файл</button>

            <div class="preview" style="display:none;">
                <img id="preview-img" src="" alt="Превью">
                <button type="button" id="zoom-btn" class="zoom-btn">🔍</button>
            </div>

            <button type="button" id="replace-btn" class="btn-gray full-width" style="display:none;">Заменить</button>
            <button type="button" id="remove-btn" class="btn-gray full-width" style="display:none;">Удалить</button>
        <?php endif; ?>
    </div>
</div>
									
									
									
									<div class="file-upload">
  <p>5. Фотография страницы паспорта с записью о ребенке или сведетельство о рождении</p>

  <?php
  //$passport_reg = get_field('паспорт_прописка', 'user_' . $user_id);

 $passport_url_reg = '';

    // Если ACF вернул массив
    if (is_array($passport_reg_url) && !empty($passport_reg_url['url'])) {
        $passport_url_reg = $passport_reg_url['url'];
    }
    // Если вернул число (ID вложения)
    elseif (is_numeric($passport_reg_url)) {
        $passport_url_reg = wp_get_attachment_url($passport_reg_url);
    }
    // Если вернул строку
    elseif (is_string($passport_reg_url) && !empty($passport_reg_url)) {
        $passport_url_reg = trim($passport_reg_url);
    }
  ?>

  <div class="file-upload-buttons">
      <input type="file" name="passport-reg-file" id="passport-reg-file" accept="image/*" hidden >
      <input type="hidden" name="passport-reg-file-delete" id="passport-reg-file-delete" value="0" >
  	  <input type="hidden" name="passport-reg-current" value="<?php echo esc_url($passport_url_reg); ?>">

      <?php if ($passport_reg_url): ?>
         
          <button type="button" id="upload-btn-reg" class="btn-red full-width" style="display:none;">Выбрать файл</button>

          <div class="preview" style="display:block;">
              <img id="preview-img-reg" src="<?php echo esc_url($passport_reg_url); ?>" alt="Превью">
              <button type="button" id="zoom-btn-reg" class="zoom-btn">🔍</button>
          </div>

          <button type="button" id="replace-btn-reg" class="btn-gray full-width">Заменить</button>
          <button type="button" id="remove-btn-reg" class="btn-gray full-width">Удалить</button>
      <?php else: ?>
         
          <button type="button" id="upload-btn-reg" class="btn-red full-width">Выбрать файл</button>

          <div class="preview" style="display:none;">
              <img id="preview-img-reg" src="" alt="Превью">
              <button type="button" id="zoom-btn-reg" class="zoom-btn">🔍</button>
          </div>

          <button type="button" id="replace-btn-reg" class="btn-gray full-width" style="display:none;">Заменить</button>
          <button type="button" id="remove-btn-reg" class="btn-gray full-width" style="display:none;">Удалить</button>
      <?php endif; ?>
  </div>
</div>
					
									<div class="form-sub-info">
                                    <p><span>Важно!</span> На фотографии не должно быть бликов, отблесков. Информация должна хорошо считываться

Данные используются исключительно для идентификации в проекте и надёжно хранятся на защищённой российской платформе AMO CRM.
На сайте размещена политика конфиденциальности, в которой мы обязуемся защищать и не передавать данные третьим лицам.»</p>
                                </div>
									<div class = "next-step-checkbox">
										<p>
											Я, как законный представитель несовершеннолетнего, даю согласие АНО «Поколение» на обработку персональных данных несовершеннолетнего, указанных в данной форме, в соответствии с <a href="https://pokolenie.info/privacy-policy/" target = "_blank">Политикой конфиденциальности</a>
										</p>
										<input type = "checkbox"  id="consent-1" checked>
									</div>
									<div class = "next-step-checkbox">
										<p>
											Даю согласие от несовершенолетнего лица, регистрируемого в проекте, <a href="https://pokolenie.info/reglament/" target = "_blank">с регламентом порядка работы</a> 
										</p>
										<input type = "checkbox"  id="consent-2" checked>
									</div>
									<div class = "next-step-button">
										<div class = "contact-data-form-step-button">
                                			<p class = "next-btn-steps">Далее</p>
											<p id="consent-error" style="display:none;">
												Для продолжения, пожалуйста поставьте галочки в согласии на обработку персональных данных и порядке работы
											</p>
									</div>
									</div>
								</div>
								<div class = "contact-data-form-step" data-step="2" style="display:none;">
									<div class = "title">
										Шаг 2. Контактные данные участника
									</div>
									 <label>
                                    	<p>1. ФИО участника</p>
										<input type="text" name="name" placeholder="ФИО" value = "<?php echo $name?>"  required>
                                	</label>
									 <label>
                                    	<p>2. Дата рождения</p>
										<input type="text" id="date" name="date" placeholder="дд.мм.гггг" value = "<?php echo $date?>"  required>
										<span id="date-error" style="position: absolute; right: 10px; top: -15px; font-size: 12px; color:#C41414; display:none;">Введите корректную дату</span>
                                	</label>
									  <label>
                                    	<p>3. Телефон участника</p>
                                    	<input type="text" name="phone" placeholder = "8(___)___-__-__" value = "<?php echo $phone?>" required>
                               		</label>
									
									 <label>
                                    <p>4. E-mail участника</p>
                                    <input type="email" name="email" value = "<?php echo esc_attr($email)?>" required> 
                                </label>
									  <label>
                                    <p>5. Ник в Telegram</p>
                                    <input type="text" placeholder = "@" name="telegram" value = "<?php echo $telegram?>" required>
                                </label>
                                <div class="form-sub-info">
                                    <p><span>Важно!</span> Убедитесь, что вы указали корректный Telegram-никнейм. Именно на него прийдет сообщение о статусе участия.

                                        У вашего аккаунта должна быть открыта возможность получать сообщения от всех (проверьте настройки приватности).
                                        Никнейм вашего аккаунта должен точно совпадать с тем, что вы указали в анкете.</p>
                                </div>
									  <label>
                                    <p>6. Город проживания</p>
                                    <input type="text" name="city" value = "<?php echo $city?>" required>
                                </label>
									<div class = "contact-data-form-step-button">
										<p class = "back-btn-steps">
											Назад
										</p>
                                			<button type="submit" name="save_data">Сохранить и продолжить</button>
									</div>
								</div>
                            </form>
                        </div>
                       
                    </div>
                      
                </div>
            </div>
            


        </div>
    </div>

    <div class="section-footer-qr">
        <div class="container">
            <div class="section-footer-qr-plashka">
                <div class="plashka-content">
                    <div class = "title">Возникли вопросы?</div>
                    <p>Наша служба заботы с удовольствием ответит 
                        на них и расскажет больше о нашем проекте</p>
                    <a href="#">Написать </a>
                </div>
                <div class="plashka-background">
                    <img src= "<?php echo get_template_directory_uri() . '/assets/images/qr-back.svg'?>">
                </div>
                <div class="plashka-background-image">
                    <img src="<?php echo get_template_directory_uri() . '/assets/images/big-qr.svg'?>" alt="">
                </div>
            </div>
        </div>
    </div>
</main>
<!-- Попап -->
<div class="popup_zoom" id="popup_zoom">
  <span class="close">&times;</span>
  <img class="popup-content" id="popup-img">
</div>

<div class = "bottom_mobile_menu">
	 <ul>
         <li><a href="/профиль/" class = "active"><img src="<?php echo get_template_directory_uri() . '/assets/images/acc/i1-a.svg'?>" alt="">Контактные данные</a></li>
         <li><a href="/бриф/"><img src="<?php echo get_template_directory_uri() . '/assets/images/acc/i2.svg'?>" alt="">Регистрация к наставнику</a></li>
         <li><a href="/статус/"><img src="<?php echo get_template_directory_uri() . '/assets/images/acc/i3.svg'?>" alt="">Отследить статус заявки</a></li>
     </ul>
</div>


<!--

    <footer>
        <div class="container">
            <div class="footer-flex">
                <div class="footer_logo">
                    <a href = "/"><img src = "<?php the_field('логотип_подвал', 'options')?>"></a>
                    <p>Помогаем предпринимателям выделить главное и масштабировать бизнес быстрее</p>
                    <div class="footer_social">
						<?php if( have_rows('соц_сети', 'option') ): ?>
    						<?php while( have_rows('соц_сети', 'option') ): the_row(); ?>
        						 <a href="<?php the_sub_field('ссылка')?>"><img src="<?php the_sub_field('иконка')?>" alt=""></a>
    						<?php endwhile; ?>
						<?php endif; ?>
                       
                       
                    </div>
                </div>
                <div class="footer_info">
                    <h1>Меню</h1>
                    <ul>
						<?php if( have_rows('меню_подвал', 'option') ): ?>
    						<?php while( have_rows('меню_подвал', 'option') ): the_row(); ?>
        						 <li><a href = "<?php the_sub_field('ссылка')?>"><?php the_sub_field('название_пункта')?></a></li>
    						<?php endwhile; ?>
						<?php endif; ?>
                       
                    
                    </ul>
                    <h1>Реквизиты</h1>
                    <p><?php the_field('реквизиты', 'options')?></p>
                </div>
                <div class="footer_buttons">
                    <a class = "start_register">Личный кабинет</a>
                    <a href="https://t.me/pokoleniecare" target = "_blank">Служба заботы</a>
                </div>
            </div>
            <div class="footer_sub">
                <a href="#">Политика конфиденциальности</a>
                <a href="#">Регламент порядка работы АНО «Поколение»</a>
            </div>

        </div>
    </footer>
    


		<?php get_template_part( 'template-parts/template-user');?>




    <script src = "https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src = "<?php echo get_template_directory_uri() . '/assets/js/slick.min.js'?>"></script>
	<script src="https://cdn.jsdelivr.net/npm/inputmask@5.0.8/dist/jquery.inputmask.min.js"></script>

    <script src = "<?php echo get_template_directory_uri() . '/assets/js/account.js'?>"></script>
<?php wp_footer(); ?>

</body>
</html>

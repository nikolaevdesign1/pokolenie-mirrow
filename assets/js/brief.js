document.addEventListener("DOMContentLoaded", function () {

    const items = document.querySelectorAll('.brief-content-coaches-list-item');
    const button = document.querySelector('.mentor-submit');

    function updateButton() {
        const chosen = document.querySelector('.brief-content-coaches-list-item.choose');

        if (chosen) {
            button.classList.remove('no-click');
        } else {
            button.classList.add('no-click');
        }
    }

    items.forEach(item => {

        item.addEventListener('click', function(){

            items.forEach(el => el.classList.remove('choose'));
            item.classList.add('choose');

            const radio = item.querySelector('input[type="radio"]');
            if(radio) radio.checked = true;

            updateButton();
        });

    });

    updateButton();

});


document.addEventListener('DOMContentLoaded', function () {

  // =========================================================
  // === ВЫБОР НАСТАВНИКА (если блок есть на странице)
  // =========================================================

  (function initCoachSelect() {
    const coaches = document.querySelectorAll('.brief-content-coaches-list-item');
    if (!coaches.length) return;

    const nextBtn = document.getElementById('next-btn') 
      || document.querySelector('.brief-buttons .next-button')
      || document.querySelector('.brief-container .brief-buttons p.next-button');

    function setNextActive(isActive) {
      if (!nextBtn) return;
      nextBtn.classList.toggle('active', !!isActive);
    }

    coaches.forEach(coach => {
      const selectBtn = coach.querySelector('.choose-trainer');
      const radio = coach.querySelector('input[type="radio"]');
      if (!selectBtn || !radio) return;

      selectBtn.addEventListener('click', () => {
        const isChosen = coach.classList.contains('choose');

        // сброс
        coaches.forEach(c => {
          c.classList.remove('choose', 'hide');
          const r = c.querySelector('input[type="radio"]');
          if (r) r.checked = false;
        });

        // выбор
        if (!isChosen) {
          coach.classList.add('choose');
          coaches.forEach(c => {
            if (c !== coach) c.classList.add('hide');
          });
          radio.checked = true;
          setNextActive(true);
        } else {
          setNextActive(false);
        }
      });
    });
  })();


  // =========================================================
  // === УПРАВЛЕНИЕ ШАГАМИ ФОРМЫ (#brief-form)
  // =========================================================

  (function initSteps() {
    const form = document.getElementById('brief-form');
    if (!form) return;

    const steps = form.querySelectorAll('.step');
    if (!steps.length) return;

    const prevBtn = document.getElementById('prev-btn');
    const nextBtn = document.getElementById('next-btn');
    const briefButtons = document.querySelector('.brief-buttons');

    let currentStep = 0;

    function getCurrentField(stepIndex) {
      const step = steps[stepIndex];
      if (!step) return null;
      // textarea/input для вопроса
      return step.querySelector(
        `textarea[name^="question_"], input[name^="question_"], input[type="radio"][name="formentor"]`
      );
    }

    function isStepValid(stepIndex) {
      // Шаг 0 — выбор наставника (по классу choose или checked radio)
      if (stepIndex === 0) {
        const chosen = document.querySelector('.brief-content-coaches-list-item.choose');
        if (chosen) return true;
        const checked = form.querySelector('input[type="radio"][name="formentor"]:checked');
        return !!checked;
      }

      // Если на шаге кастомный select — валидируем hidden input
      const hiddenQ6 = form.querySelector('#question_6');
      if (hiddenQ6 && steps[stepIndex].contains(hiddenQ6)) {
        return hiddenQ6.value.trim() !== '';
      }

      // Обычная валидация: любое поле внутри шага не пустое
      const field = getCurrentField(stepIndex);

      if (!field) {
        // если нет поля — считаем валидным, чтобы не блокировать
        return true;
      }

      // для textarea/input
      if (field.matches('textarea, input')) {
        return field.value.trim() !== '';
      }

      return true;
    }

    function setNextActive(isActive) {
      if (!nextBtn) return;
      nextBtn.classList.toggle('active', !!isActive);
    }

    function updateNextButtonState() {
      setNextActive(isStepValid(currentStep));
    }

    function showStep(index) {
      steps.forEach((step, i) => {
        step.style.display = (i === index) ? 'block' : 'none';
      });

      if (prevBtn) prevBtn.style.display = (index === 0) ? 'none' : 'inline-block';
      if (briefButtons) briefButtons.style.display = (index === steps.length - 1) ? 'none' : 'flex';

      currentStep = index;
      updateNextButtonState();
    }

    // слушатели полей для активации next
    form.querySelectorAll('textarea, input').forEach(field => {
      field.addEventListener('input', updateNextButtonState);
      field.addEventListener('change', updateNextButtonState);
    });

    if (prevBtn) {
      prevBtn.addEventListener('click', () => {
        if (currentStep > 0) showStep(currentStep - 1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener('click', () => {
        // защита — не двигаемся если не валидно
        if (!isStepValid(currentStep)) return;
        if (currentStep < steps.length - 1) showStep(currentStep + 1);
      });
    }

    // старт
    showStep(currentStep);
  })();


  // =========================================================
  // === КАСТОМНЫЙ SELECT + COMMENT (question_6)
  // =========================================================

 (function initCustomSelect() {

  document.querySelectorAll('.custom-select-wrapper').forEach(wrapper => {

    const trigger = wrapper.querySelector('.custom-select-trigger');
    const options = wrapper.querySelector('.custom-options');
    const hiddenInput = wrapper.parentElement.querySelector('input[type="hidden"][name^="question_"]');
    const commentWrapper = wrapper.parentElement.querySelector('.select-comment');
    const commentInput = commentWrapper ? commentWrapper.querySelector('input') : null;

    if (!trigger || !options || !hiddenInput) return;

    let selectedValue = '';

    function updateCombinedValue() {
      const comment = commentInput ? commentInput.value.trim() : '';
      hiddenInput.value = comment ? `${selectedValue}, ${comment}` : selectedValue;
      hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
    }

    // ===== ИНИЦИАЛИЗАЦИЯ =====
    if (hiddenInput.value) {
      const parts = hiddenInput.value.split(',');
      selectedValue = (parts[0] || '').trim();
      const savedComment = parts.slice(1).join(',').trim();

      wrapper.querySelectorAll('.custom-option').forEach(option => {
        if (option.dataset.value === selectedValue) {
          trigger.textContent = option.textContent;
          option.classList.add('selected');
        }
      });

      if (commentWrapper && commentInput && savedComment) {

  if (hiddenInput.name === 'question_15') {

    if (selectedValue === 'От участников') {
      commentWrapper.style.display = 'block';
      commentInput.value = savedComment;
    }

  } else {
    commentWrapper.style.display = 'block';
    commentInput.value = savedComment;
  }

}
    }

    trigger.addEventListener('click', () => {
      options.style.display = options.style.display === 'flex' ? 'none' : 'flex';
    });

    wrapper.querySelectorAll('.custom-option').forEach(option => {
      option.addEventListener('click', () => {
        selectedValue = option.dataset.value || '';
        trigger.textContent = option.textContent;
        options.style.display = 'none';

        wrapper.querySelectorAll('.custom-option').forEach(o => o.classList.remove('selected'));
        option.classList.add('selected');

					  // специальная логика только для question_15
				if (commentWrapper && commentInput) {

				  if (hiddenInput.name === 'question_15') {

					if (selectedValue === 'От участников') {
					  commentWrapper.style.display = 'block';
					  commentInput.required = true;
					} else {
					  commentWrapper.style.display = 'none';
					  commentInput.required = false;
					  commentInput.value = '';
					}

				  } else {
					// обычное поведение для других select
					commentWrapper.style.display = 'block';
				  }

				}

        updateCombinedValue();
      });
    });

    if (commentInput) {
      commentInput.addEventListener('input', updateCombinedValue);
    }

    document.addEventListener('click', e => {
      if (!e.target.closest('.custom-select-wrapper')) {
        options.style.display = 'none';
      }
    });

  });

})();


  // =========================================================
  // === СЧЁТЧИК СИМВОЛОВ TEXTAREA (если есть .char-count)
  // =========================================================

  (function initTextareaCounters() {
    document.querySelectorAll('textarea').forEach(textarea => {
      const max = textarea.getAttribute('maxlength') || 1000;

      // у тебя в верстке counter идет как следующий sibling
      const counter = textarea.parentElement?.querySelector('.char-count') 
        || textarea.nextElementSibling;

      if (!counter) return;

      let typingTimer;
      const doneTypingInterval = 800;

      function updateLength() {
        const len = textarea.value.length;
        counter.textContent = `${len} из ${max}`;
        counter.style.color = '';
      }

      function updateMessage() {
        const len = textarea.value.length;
        let msg = '';
        let color = '';

        if (len < 300) {
          msg = 'Советуем сделать ответ более содержательным. Это повысит шансы для прохождения в проект.';
          color = 'red';
        } else if (len <= 800) {
          msg = 'Советуем еще чуть-чуть дополнить ответ.';
          color = 'orange';
        } else {
          msg = 'Вы развернуто ответили на вопрос.';
          color = 'green';
        }

        counter.textContent = `${len} из ${max} — ${msg}`;
        counter.style.color = color;
      }

      textarea.addEventListener('input', () => {
        updateLength();
        clearTimeout(typingTimer);
        typingTimer = setTimeout(updateMessage, doneTypingInterval);
      });

      // init
      updateLength();
    });
  })();


  // =========================================================
  // === LOCAL STORAGE для черновиков (не перетираем PHP/ACF)
  // =========================================================

  (function initDraftStorage() {
    const form = document.getElementById('brief-form');
    if (!form) return;

    const fields = form.querySelectorAll('input[name], textarea[name]');
    if (!fields.length) return;

    fields.forEach(field => {
      const key = 'brief_' + field.name;

      // Восстановление: только если поле пустое (не затираем PHP/ACF)
      const saved = localStorage.getItem(key);
      if (!field.value && saved) {
        field.value = saved;
        field.dispatchEvent(new Event('input', { bubbles: true }));
      }

      // Сохранение
      field.addEventListener('input', () => {
        localStorage.setItem(key, field.value);
      });
      field.addEventListener('change', () => {
        localStorage.setItem(key, field.value);
      });
    });
  })();

});
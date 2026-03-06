$('.quiz_popup_open').on('click', function () {
    $('.modal_quiz').addClass('active');
});

$('.background_modal_quiz').on('click', function(){
    $('.modal_quiz').removeClass('active');
});

document.addEventListener('DOMContentLoaded', function() {

    /* ─────────────────────────────
       AMO STAGE 1
    ───────────────────────────── */

    var LEAD_KEY = 'quiz_amo_lead_id';
    var tgInput = document.querySelector('input[name="quiz_q4"]');
    var leadIdField = document.getElementById('amo_lead_id');
    var leadCreationPromise = null;
    var telegramBlocked = false;

    var storedLeadId = localStorage.getItem(LEAD_KEY) || '';
    if (storedLeadId && leadIdField) {
        leadIdField.value = storedLeadId;
    }

    function createInitialLead() {
        var telegram = tgInput ? tgInput.value.trim() : '';
        var existingId = localStorage.getItem(LEAD_KEY);

        if (!telegram || existingId || leadCreationPromise) {
            return leadCreationPromise || Promise.resolve();
        }

        var formData = new FormData();
        formData.append('action', 'create_initial_lead');
        formData.append('quiz_q1', document.querySelector('input[name="quiz_q1"]').value || '');
        formData.append('quiz_q2', document.querySelector('input[name="quiz_q2"]').value || '');
        formData.append('quiz_q3', document.querySelector('input[name="quiz_q3"]').value || '');
        formData.append('quiz_q4', telegram);

        var controller = new AbortController();
        var timeoutId = setTimeout(function() { controller.abort(); }, 15000);

        leadCreationPromise = fetch(quiz_ajax.ajax_url, { method: 'POST', body: formData, signal: controller.signal })
            .then(function(r) { return r.json(); })
            .then(function(response) {

                var mistakeEl = tgInput.closest('.quiz_question').querySelector('.mistake');
                telegramBlocked = false;
                if (mistakeEl) mistakeEl.classList.add('hide');

                if (response.success && response.data && response.data.lead_id) {
                    localStorage.setItem(LEAD_KEY, response.data.lead_id);
                    if (leadIdField) leadIdField.value = response.data.lead_id;
                } else if (!response.success && response.data && response.data.blocked) {
                    telegramBlocked = true;
                    if (mistakeEl) mistakeEl.classList.remove('hide');
                }
            })
            .catch(function(err) {
                console.error('AmoCRM Stage 1 error:', err);
            })
            .finally(function() {
                clearTimeout(timeoutId);
                leadCreationPromise = null;
            });

        return leadCreationPromise;
    }

    if (tgInput) {
        tgInput.addEventListener('blur', createInitialLead);
        tgInput.addEventListener('input', function() {
            telegramBlocked = false;
            localStorage.removeItem(LEAD_KEY);
            var mistakeEl = tgInput.closest('.quiz_question').querySelector('.mistake');
            if (mistakeEl) mistakeEl.classList.add('hide');
        });
    }

    var quizForm = document.getElementById('quiz_form');
    if (quizForm) {
        quizForm.addEventListener('submit', function(e) {

            if (!isStepValid(currentStep)) {
                e.preventDefault();
                return;
            }

            var id = localStorage.getItem(LEAD_KEY) || '';
            if (id && leadIdField) leadIdField.value = id;
            localStorage.removeItem(LEAD_KEY);
        });
    }

    /* ─────────────────────────────
       CUSTOM SELECT
    ───────────────────────────── */

    const selects = document.querySelectorAll('.quiz-custom_select');

    selects.forEach(function(select) {
        const selected = select.querySelector('.quiz-custom_select_selected');
        const hiddenInput = select.querySelector('input[type="hidden"]');

        selected.addEventListener('click', function(e) {
            e.stopPropagation();
            select.classList.toggle('active');
        });

        select.querySelectorAll('.quiz-custom_select_option').forEach(function(option) {
            option.addEventListener('click', function(e) {
                e.stopPropagation();
                selected.textContent = option.textContent;
                hiddenInput.value = option.textContent;
                select.classList.remove('active');
                updateButtonsState();
            });
        });
    });

    document.addEventListener('click', function() {
        selects.forEach(function(select) { select.classList.remove('active'); });
    });

    /* ─────────────────────────────
       STEP NAVIGATION
    ───────────────────────────── */

    const questions = document.querySelectorAll('.quiz_questions .quiz_question');
    const backBtn = document.querySelector('.modal_quiz_navigations p:first-child');
    const nextBtn = document.querySelector('.modal_quiz_navigations p:last-child');
    const submitBtn = document.querySelector('.final_step button');

    let currentStep = 0;

    function showStep(index) {
        questions.forEach(function(q, i) {
            q.style.display = (i === index) ? 'block' : 'none';
        });

        if (index === 0) {
            backBtn.style.display = 'none';
            nextBtn.style.display = 'block';
        } else if (index === questions.length - 1) {
            backBtn.style.display = 'block';
            nextBtn.style.display = 'none';
        } else {
            backBtn.style.display = 'block';
            nextBtn.style.display = 'block';
        }

        updateButtonsState();
    }

    function isStepValid(stepIndex) {
        const currentQuestion = questions[stepIndex];
        if (!currentQuestion) return false;

        const inputs = currentQuestion.querySelectorAll('input:not([type="hidden"]), textarea, .quiz-custom_select input[type="hidden"]');

        for (let input of inputs) {
            if (!input.value.trim()) {
                return false;
            }
        }

        return true;
    }

    function updateButtonsState() {
        const valid = isStepValid(currentStep);

        if (currentStep !== questions.length - 1) {
            nextBtn.classList.toggle('disabled', !valid);
        }

        if (submitBtn) {
            submitBtn.disabled = !valid;
            submitBtn.classList.toggle('disabled', !valid);
        }
    }

    document.querySelectorAll('#quiz_form input, #quiz_form textarea').forEach(function(field) {
        field.addEventListener('input', updateButtonsState);
    });

    nextBtn.addEventListener('click', function() {

        if (nextBtn.classList.contains('disabled')) return;

        if (currentStep === 3) {

            nextBtn.style.pointerEvents = 'none';
            nextBtn.style.opacity = '0.5';
            nextBtn.textContent = 'Загрузка...';

            createInitialLead()
                .then(function() {
                    if (telegramBlocked) return;

                    if (currentStep < questions.length - 1) {
                        currentStep++;
                        showStep(currentStep);
                    }
                })
                .finally(function() {
                    nextBtn.style.pointerEvents = '';
                    nextBtn.style.opacity = '';
                    nextBtn.textContent = 'Дальше';
                });

        } else if (currentStep < questions.length - 1) {
            currentStep++;
            showStep(currentStep);
        }
    });

    backBtn.addEventListener('click', function() {
        if (currentStep > 0) {
            currentStep--;
            showStep(currentStep);
        }
    });

    showStep(currentStep);

});
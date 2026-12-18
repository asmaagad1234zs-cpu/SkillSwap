/* =====================================================================
   Skill Swap - shared client-side JavaScript (Module 5)

   1. Form validation for every <form data-validate>:
        required, type="email", minlength, maxlength, min/max (numbers),
        data-match="otherFieldId"  (e.g. confirm password)
      Errors are shown under the field and the form is not submitted.
      NOTE: this is only for the user's convenience. The PHP code ALWAYS
      validates again on the server, because JavaScript can be switched off.
   2. Confirmation dialog for forms with data-confirm="question".
   3. Live character counter for textareas with maxlength.
   4. Mobile menu toggle.
   ===================================================================== */
(function () {
    'use strict';

    /** Returns an error message for one field, or '' if it is valid. */
    function validateField(field) {
        var value = field.value.trim();
        var label = field.dataset.label || field.name;

        if (field.hasAttribute('required') && value === '') {
            return label + ' is required.';
        }
        if (value === '') {
            return '';
        }
        if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            return 'Please enter a valid email address.';
        }
        var min = field.getAttribute('minlength');
        if (min && value.length < Number(min)) {
            return label + ' must be at least ' + min + ' characters.';
        }
        var max = field.getAttribute('maxlength');
        if (max && value.length > Number(max)) {
            return label + ' must be at most ' + max + ' characters.';
        }
        if (field.type === 'number') {
            var n = Number(value);
            if (Number.isNaN(n)) { return label + ' must be a number.'; }
            if (field.min !== '' && n < Number(field.min)) { return label + ' must be at least ' + field.min + '.'; }
            if (field.max !== '' && n > Number(field.max)) { return label + ' must be at most ' + field.max + '.'; }
        }
        if (field.dataset.match) {
            var other = document.getElementById(field.dataset.match);
            if (other && other.value !== field.value) {
                return 'The two values do not match.';
            }
        }
        return '';
    }

    /** Shows or clears the error message under a field. */
    function showError(field, message) {
        var holder = field.parentElement;
        var old = holder.querySelector('.field-error.js-error');
        if (old) { old.remove(); }
        field.classList.toggle('input-invalid', message !== '');
        field.setAttribute('aria-invalid', message !== '' ? 'true' : 'false');
        if (message !== '') {
            var small = document.createElement('small');
            small.className = 'field-error js-error';
            small.textContent = message;
            holder.appendChild(small);
        }
    }

    function fieldsOf(form) {
        return Array.prototype.slice.call(form.querySelectorAll('input, select, textarea'))
            .filter(function (f) { return f.type !== 'hidden' && f.type !== 'submit' && !f.disabled; });
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.setAttribute('novalidate', 'novalidate'); // use our messages instead of the browser's

        form.addEventListener('submit', function (event) {
            var firstInvalid = null;
            fieldsOf(form).forEach(function (field) {
                var message = validateField(field);
                showError(field, message);
                if (message && !firstInvalid) { firstInvalid = field; }
            });
            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        // Re-check a field as soon as the user leaves it
        fieldsOf(form).forEach(function (field) {
            field.addEventListener('blur', function () { showError(field, validateField(field)); });
        });
    });

    // 2. Confirmation before dangerous actions (delete, reject, cancel ...)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // 3. Live character counter (dynamic content update)
    document.querySelectorAll('textarea[maxlength]').forEach(function (area) {
        var counter = document.createElement('small');
        counter.className = 'char-counter';
        area.insertAdjacentElement('afterend', counter);
        function update() { counter.textContent = area.value.length + ' / ' + area.getAttribute('maxlength'); }
        area.addEventListener('input', update);
        update();
    });

    // 4. Mobile navigation menu
    var toggle = document.querySelector('.nav-toggle');
    var nav = document.getElementById('main-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
})();

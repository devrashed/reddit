document.addEventListener('click', function (event) {
    var toggle = event.target.closest('[data-toggle-password]');

    if (!toggle) {
        return;
    }

    var target = document.querySelector(toggle.getAttribute('data-target'));

    if (!target) {
        return;
    }

    var isPassword = target.getAttribute('type') === 'password';
    var icon = toggle.querySelector('i');

    target.setAttribute('type', isPassword ? 'text' : 'password');
    toggle.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');

    if (icon) {
        icon.classList.toggle('bi-eye', !isPassword);
        icon.classList.toggle('bi-eye-slash', isPassword);
    }
});

document.addEventListener('submit', function (event) {
    var form = event.target.closest('form[data-submit-once]');

    if (!form) {
        return;
    }

    var submit = form.querySelector('[type="submit"]');

    if (submit) {
        submit.disabled = true;
    }
});

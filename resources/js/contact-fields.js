function showError(input, message) {
    const feedback = document.getElementById(`${input.id}-error`);
    if (message) input.setAttribute('aria-invalid', 'true');
    else input.removeAttribute('aria-invalid');
    feedback.hidden = !message;
    feedback.textContent = message;
}

document.querySelectorAll('[data-phone-field]').forEach(field => {
    const country = field.querySelector('[data-phone-country]');
    const number = field.querySelector('[data-phone-number]');
    const prefix = field.querySelector('[data-phone-prefix]');
    const hint = field.querySelector('[data-phone-length]');
    const hasServerError = number.hasAttribute('aria-invalid');
    let edited = false;
    let lengths = [];

    function updateCountry() {
        const { code, lengths: allowed } = country.selectedOptions[0].dataset;
        lengths = allowed.split(',').map(Number);
        prefix.textContent = `+${code}`;
        hint.textContent = `${lengths.join(' o ')} dígitos después del código.`;
        number.maxLength = Math.max(...lengths);
        number.pattern = lengths.map(length => `[0-9]{${length}}`).join('|');
    }

    function validate(rejected = false) {
        let message = '';
        if (rejected) message = 'Usa solo dígitos y respeta el largo indicado para el país.';
        else if (!number.value && number.required) message = 'Escribe tu número de celular.';
        else if (number.value && !lengths.includes(number.value.length)) {
            message = `Escribe ${lengths.join(' o ')} dígitos después del código ${prefix.textContent}.`;
        }
        if (!message && hasServerError && !edited) return;
        number.setCustomValidity(message);
        showError(number, message);
    }

    country.addEventListener('change', () => {
        edited = true;
        updateCountry();
        if (number.value || number.hasAttribute('aria-invalid')) validate();
    });
    number.addEventListener('input', () => {
        edited = true;
        const digits = number.value.replace(/[^0-9]/g, '');
        const rejected = digits !== number.value || digits.length > number.maxLength;
        if (rejected) number.value = digits.slice(0, number.maxLength);
        if (rejected || number.hasAttribute('aria-invalid')) validate(rejected);
    });
    number.addEventListener('blur', () => validate());
    number.addEventListener('invalid', () => validate());
    updateCountry();
});

document.querySelectorAll('[data-email-input]').forEach(input => {
    const hasServerError = input.hasAttribute('aria-invalid');
    let edited = false;
    function validate() {
        if (input.validity.valid && hasServerError && !edited) return;
        showError(input, input.validity.valid ? ''
            : input.validity.valueMissing ? 'Escribe tu correo.' : input.dataset.emailMessage);
    }
    input.addEventListener('blur', validate);
    input.addEventListener('invalid', validate);
    input.addEventListener('input', () => {
        edited = true;
        if (input.hasAttribute('aria-invalid')) validate();
    });
});

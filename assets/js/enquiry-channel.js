document.querySelectorAll('form[data-enquiry-form]').forEach((form) => {
  const channels = Array.from(form.querySelectorAll('[data-enquiry-channel]'));
  const emailField = form.querySelector('[data-enquiry-email-field]');
  const emailInput = emailField?.querySelector('input[type="email"]');
  const phoneInput = form.querySelector('[data-phone-field] input[name="phone"]');
  const phoneRequired = form.querySelector('[data-phone-required]');
  const phoneHelp = form.querySelector('[data-phone-help]');
  const channelNote = form.querySelector('[data-channel-note]');
  const submitButton = form.querySelector('[data-enquiry-submit]');
  const submitLabel = submitButton?.querySelector('[data-submit-label]');
  const defaultCountryCode = '+254';

  const normalizeKenyaPhone = (value) => {
    const trimmed = (value ?? '').trim();
    if (!trimmed) return '';
    const digits = trimmed.replace(/\D/g, '');
    if (!digits) return '';
    const local = digits.startsWith('254')
      ? digits.slice(3)
      : (digits.startsWith('0') ? digits.slice(1) : digits);
    return /^[17]\d{8}$/.test(local) ? `+254${local}` : '';
  };

  const formatKenyaPhoneDisplay = (value) => {
    return value.replace(/^(\+254)([17]\d{2})(\d{3})(\d{3})$/, '$1 $2 $3 $4');
  };

  const updatePhoneFormat = () => {
    if (!phoneInput) return;
    phoneInput.placeholder = `${defaultCountryCode} 7XX XXX XXX`;
    phoneInput.setAttribute('aria-describedby', 'enquiry-phone-help');
    if (phoneHelp) {
      phoneHelp.textContent = 'Format: +254 7XX XXX XXX or +254 1XX XXX XXX.';
    }

    const formatted = normalizeKenyaPhone(phoneInput.value);
    if (formatted) {
      const displayValue = formatKenyaPhoneDisplay(formatted);
      if (displayValue !== phoneInput.value) {
        phoneInput.value = displayValue;
      }
    }

    if (!phoneInput.value.trim()) {
      phoneInput.value = defaultCountryCode;
    }
  };

  const updateChannel = () => {
    const channel = form.querySelector('[data-enquiry-channel]:checked')
      || form.querySelector('input[name="channel"][type="hidden"]');
    const isWhatsApp = channel?.value === 'whatsapp';

    if (emailField && emailInput) {
      const needsEmail = !isWhatsApp;
      emailField.hidden = !needsEmail;
      emailInput.disabled = !needsEmail;
      emailInput.required = needsEmail;
    }

    if (phoneInput) {
      updatePhoneFormat();
      const number = normalizeKenyaPhone(phoneInput.value);
      const isValidKenyaPhone = /^\+254[17]\d{8}$/.test(number || '');
      phoneInput.required = isWhatsApp;
      phoneInput.setCustomValidity(
        isWhatsApp && !isValidKenyaPhone
          ? 'Enter a valid Kenyan mobile number: +254 7XX XXX XXX or +254 1XX XXX XXX.'
          : ''
      );
      if (phoneRequired) phoneRequired.hidden = !isWhatsApp;
      if (phoneHelp) phoneHelp.hidden = !isWhatsApp;
    }

    if (channelNote) {
      const note = isWhatsApp ? channelNote.dataset.whatsappNote : channelNote.dataset.emailNote;
      channelNote.textContent = note || (isWhatsApp
        ? 'After saving your enquiry, we’ll open WhatsApp with your message ready. Tap Send there to complete it.'
        : 'Your enquiry will be saved and sent to our team. We will reply by email.');
    }

    channels.forEach((option) => {
      option.closest('.enquiry-channel-card')?.classList.toggle('is-selected', option.checked);
    });

    if (submitLabel && submitButton) {
      submitLabel.textContent = isWhatsApp
        ? submitButton.dataset.whatsappLabel
        : submitButton.dataset.emailLabel;
    } else if (submitButton) {
      const visibleLabel = submitButton.querySelector('span:not([aria-hidden])');
      if (visibleLabel) {
        visibleLabel.textContent = isWhatsApp ? 'Continue to WhatsApp' : 'Send enquiry';
      }
    }
  };

  channels.forEach((channel) => channel.addEventListener('change', updateChannel));
  phoneInput?.addEventListener('input', updateChannel);
  updateChannel();

  form.addEventListener('submit', () => {
    if (!submitButton || submitButton.disabled) return;
    if (phoneInput) {
      const formatted = normalizeKenyaPhone(phoneInput.value);
      if (formatted) phoneInput.value = formatted;
      if (!formatted) phoneInput.value = defaultCountryCode;
    }
    submitButton.setAttribute('aria-busy', 'true');
    if (submitLabel) submitLabel.textContent = 'Preparing your enquiry...';
  });
});

document.querySelector('.alert-error[role="alert"]')?.focus();

document.addEventListener('click', (event) => {
  document.querySelectorAll('.account-menu[open]').forEach((menu) => {
    if (!menu.contains(event.target)) menu.removeAttribute('open');
  });
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') {
    document.querySelectorAll('.account-menu[open]').forEach((menu) => menu.removeAttribute('open'));
  }
});

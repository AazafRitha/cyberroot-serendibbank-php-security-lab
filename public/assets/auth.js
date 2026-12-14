document.querySelectorAll('[data-password-toggle]').forEach((button) => {
  const input = document.getElementById(button.dataset.passwordToggle);
  if (!input) return;
  button.hidden = false;
  button.addEventListener('click', () => {
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'Hide' : 'Show';
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    button.setAttribute('aria-pressed', String(visible));
    input.focus();
  });
});

document.querySelectorAll('[data-resend-button]').forEach((button) => {
  let remaining = Number.parseInt(button.dataset.resendSeconds || '0', 10);
  if (!Number.isFinite(remaining) || remaining <= 0) return;
  const update = () => {
    button.disabled = remaining > 0;
    button.textContent = remaining > 0 ? `Resend code in ${remaining}s` : 'Resend code';
  };
  update();
  const timer = window.setInterval(() => {
    remaining -= 1;
    update();
    if (remaining <= 0) window.clearInterval(timer);
  }, 1000);
});

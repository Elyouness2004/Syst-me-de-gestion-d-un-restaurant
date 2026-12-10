document.addEventListener('DOMContentLoaded', () => {
  const button = document.querySelector('[data-password-toggle]');
  const input = document.getElementById('login-password');
  button?.addEventListener('click', () => {
    const visible = input.type === 'password';
    input.type = visible ? 'text' : 'password';
    button.textContent = visible ? 'Masquer' : 'Afficher';
    button.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    input.focus();
  });
});

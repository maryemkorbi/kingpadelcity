/* King Padel City — sends website forms to send-mail.php */
(function () {
  var css = document.createElement('style');
  css.textContent =
    '.kpc-hp{position:absolute!important;left:-9999px!important;width:1px;height:1px;overflow:hidden}' +
    '.kpc-status{margin-top:14px;font-size:.9rem;line-height:1.5;display:none}' +
    '.kpc-status.show{display:block}' +
    '.kpc-status.ok{color:#c8a84b}' +
    '.kpc-status.err{color:#e5736b}' +
    'form[data-kpc-form] button[disabled]{opacity:.6;cursor:wait}';
  document.head.appendChild(css);

  function init(form) {
    var status = document.createElement('p');
    status.className = 'kpc-status';
    status.setAttribute('role', 'status');
    status.setAttribute('aria-live', 'polite');
    form.insertAdjacentElement('afterend', status);

    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      var btn = form.querySelector('button[type="submit"], button:not([type])');
      if (btn && btn.disabled) return;

      status.className = 'kpc-status';
      if (btn) btn.disabled = true;

      fetch(form.getAttribute('action') || 'send-mail.php', {
        method: 'POST',
        body: new FormData(form),
        headers: { 'Accept': 'application/json' }
      })
        .then(function (r) {
          return r.json().catch(function () { return { ok: false }; });
        })
        .then(function (res) {
          if (res && res.ok) {
            status.textContent = res.message || 'Merci ! Votre message a bien été envoyé.';
            status.className = 'kpc-status show ok';
            form.reset();
          } else {
            status.textContent = (res && res.message) ||
              "Une erreur est survenue. Merci de réessayer ou d'écrire à contact@kingpadelcity.com.";
            status.className = 'kpc-status show err';
          }
        })
        .catch(function () {
          status.textContent = "Connexion impossible. Merci de réessayer ou d'écrire à contact@kingpadelcity.com.";
          status.className = 'kpc-status show err';
        })
        .then(function () {
          if (btn) btn.disabled = false;
        });
    });
  }

  function start() {
    var forms = document.querySelectorAll('form[data-kpc-form]');
    for (var i = 0; i < forms.length; i++) init(forms[i]);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();

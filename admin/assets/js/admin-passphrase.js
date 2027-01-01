(function () {
  'use strict';

  var form = document.querySelector('[data-passphrase-form]');
  var submit = form ? form.querySelector('button[type="submit"]') : null;
  var roleInputs = form ? form.querySelectorAll('input[name="admin_role"]') : [];
  var accountInput = form ? form.querySelector('[data-account-username]') : null;
  var passphraseInput = document.getElementById('passphrase');
  var passphraseLabel = document.querySelector('[data-passphrase-label]');
  var submitLabel = document.querySelector('.adm-passphrase-submit-label');

  function updateSubmitState() {
    if (!submit || !passphraseInput) return;
    var hasPassword = passphraseInput.value.length > 0;
    submit.hidden = !hasPassword;
    submit.disabled = !hasPassword;
  }

  function selectRole(role) {
    var roleValue = role ? role.value : '';
    roleInputs.forEach(function (input) {
      var card = input.closest('.adm-role-card');
      if (card) card.classList.toggle('is-selected', input.checked);
    });
    passphraseInput.value = '';
    passphraseInput.type = 'password';
    var toggle = document.querySelector('[data-toggle-password]');
    if (toggle) toggle.setAttribute('aria-label', 'Show passphrase');
    var alert = document.querySelector('.adm-passphrase-alert');
    if (alert) alert.remove();

    if (roleValue === 'bca') {
      passphraseLabel.textContent = 'BCA Administrator Passphrase';
      passphraseInput.placeholder = 'Enter your BCA passphrase';
      submitLabel.textContent = 'Save & Login';
      accountInput.value = 'BCA';
    } else if (roleValue === 'nursing') {
      passphraseLabel.textContent = 'Nursing Administrator Passphrase';
      passphraseInput.placeholder = 'Enter your Nursing passphrase';
      submitLabel.textContent = 'Save & Login';
      accountInput.value = 'Nursing';
    } else {
      passphraseLabel.textContent = 'Admin Passphrase';
      passphraseInput.placeholder = 'Enter your passphrase';
      submitLabel.textContent = 'Save & Login';
      accountInput.value = '';
    }
    updateSubmitState();
  }

  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.setAttribute('aria-label', show ? 'Hide passphrase' : 'Show passphrase');
    });
  });

  if (form && submit) {
    form.addEventListener('submit', function (event) {
      var role = form.querySelector('input[name="admin_role"]:checked');
      var passphrase = document.getElementById('passphrase');
      if (!role && (!passphrase || passphrase.value === '')) {
        event.preventDefault();
        var alert = document.querySelector('.adm-passphrase-alert');
        if (!alert) {
          alert = document.createElement('div');
          alert.className = 'adm-alert adm-alert--error adm-login-alert adm-passphrase-alert';
          alert.setAttribute('role', 'alert');
          form.parentNode.insertBefore(alert, form);
        }
        alert.textContent = 'Select a department before signing in.';
        alert.classList.remove('is-shake');
        void alert.offsetWidth;
        alert.classList.add('is-shake');
        return;
      }
      if (role && (!passphrase || passphrase.value === '')) {
        event.preventDefault();
        passphrase.focus();
        var alert = document.querySelector('.adm-passphrase-alert');
        if (!alert) {
          alert = document.createElement('div');
          alert.className = 'adm-alert adm-alert--error adm-login-alert adm-passphrase-alert';
          alert.setAttribute('role', 'alert');
          form.parentNode.insertBefore(alert, form);
        }
        alert.textContent = role.value === 'bca'
          ? 'Enter the BCA Admin passphrase.'
          : 'Enter the Nursing Admin passphrase.';
        alert.classList.remove('is-shake');
        void alert.offsetWidth;
        alert.classList.add('is-shake');
        return;
      }
      if (submit.disabled) return;
      submit.disabled = true;
      submit.classList.add('is-loading');
      submitLabel.textContent = 'Verifying...';
    });
  }

  roleInputs.forEach(function (input) {
    input.addEventListener('change', function () {
      var url = new URL(window.location.href);
      url.search = '';
      url.searchParams.set('role', input.value);
      window.history.replaceState({}, '', url.toString());
      selectRole(input);
      passphraseInput.focus();
    });
  });

  if (passphraseInput) {
    ['input', 'change', 'keyup', 'paste', 'pageshow', 'focus'].forEach(function (eventName) {
      var target = eventName === 'pageshow' ? window : passphraseInput;
      target.addEventListener(eventName, updateSubmitState);
    });
  }

  var capsWarning = document.createElement('div');
  capsWarning.className = 'adm-caps-warning';
  capsWarning.setAttribute('role', 'status');
  capsWarning.textContent = 'Caps Lock is on.';
  capsWarning.hidden = true;
  if (passphraseInput) {
    passphraseInput.parentNode.insertAdjacentElement('afterend', capsWarning);
    passphraseInput.addEventListener('keydown', function (event) {
      capsWarning.hidden = !(event.getModifierState && event.getModifierState('CapsLock'));
    });
    passphraseInput.addEventListener('keyup', function (event) {
      capsWarning.hidden = !(event.getModifierState && event.getModifierState('CapsLock'));
    });
  }

  window.addEventListener('pageshow', updateSubmitState);
  document.addEventListener('DOMContentLoaded', updateSubmitState);
  window.addEventListener('load', updateSubmitState);
  updateSubmitState();

  var alert = document.querySelector('.adm-passphrase-alert');
  if (alert && alert.classList.contains('adm-alert--error')) {
    alert.classList.remove('is-shake');
    void alert.offsetWidth;
    alert.classList.add('is-shake');
  }

  document.querySelectorAll('[data-open-modal]').forEach(function (button) {
    button.addEventListener('click', function () {
      var modal = document.getElementById(button.getAttribute('data-open-modal'));
      if (!modal) return;
      modal.hidden = false;
      document.body.style.overflow = 'hidden';
      var close = modal.querySelector('[data-close-modal]');
      if (close) close.focus();
    });
  });

  function closeModal(modal) {
    modal.hidden = true;
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-close-modal]').forEach(function (control) {
    control.addEventListener('click', function () {
      closeModal(control.closest('.adm-modal'));
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      document.querySelectorAll('.adm-modal:not([hidden])').forEach(closeModal);
    }
  });
})();

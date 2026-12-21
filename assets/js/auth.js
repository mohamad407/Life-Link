/*
 * LifeLink Campus: auth form helpers.
 *  - Show or hide password buttons
 *  - Password strength meter (display only; the server still enforces the rules)
 */
(function () {
  'use strict';

  document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-pw'));
      if (!input) { return; }
      var reveal = input.type === 'password';
      input.type = reveal ? 'text' : 'password';
      btn.textContent = reveal ? 'Hide' : 'Show';
      btn.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
      btn.setAttribute('aria-pressed', String(reveal));
    });
  });

  var input = document.querySelector('input[data-strength]');
  if (!input) { return; }
  var meter = document.getElementById(input.getAttribute('data-strength'));
  if (!meter) { return; }
  var text = meter.querySelector('.strength-text');
  var labels = ['Use 8 or more characters, with a letter and a number.', 'Weak', 'Fair', 'Good', 'Strong'];

  function score(value) {
    if (!value) { return 0; }
    var s = 0;
    if (value.length >= 8) { s++; }
    if (value.length >= 12) { s++; }
    if (/[a-z]/.test(value) && /[A-Z]/.test(value)) { s++; }
    if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) { s++; }
    return Math.max(1, Math.min(4, s));
  }

  input.addEventListener('input', function () {
    var level = score(input.value);
    meter.setAttribute('data-level', String(level));
    text.textContent = level === 0 ? labels[0] : labels[level];
  });
})();

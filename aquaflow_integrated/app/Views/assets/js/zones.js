/**
 * Validation côté client des formulaires (form[data-validate]).
 * Chaque champ décrit ses règles dans data-rules='{"required":true,"min":3,...}'.
 * La validation PHP côté serveur reste la référence (le JS n'est qu'un confort).
 */
(function () {
  'use strict';

  function check(el, form) {
    var r = {};
    try { r = JSON.parse(el.getAttribute('data-rules') || '{}'); } catch (e) { return ''; }
    var v = (el.value || '').trim();

    if (r.required && v === '') { return r.requiredMsg || 'Ce champ est obligatoire.'; }
    if (v === '') { return ''; }

    if (r.min && v.length < r.min) { return 'Minimum ' + r.min + ' caractères.'; }
    if (r.max && v.length > r.max) { return 'Maximum ' + r.max + ' caractères.'; }
    if (r.pattern && !new RegExp(r.pattern).test(v)) { return r.patternMsg || 'Format invalide.'; }
    if (r.int && !/^\d+$/.test(v)) { return 'Entrez un nombre entier.'; }
    if (r.minVal !== undefined && Number(v) < r.minVal) { return 'La valeur minimale est ' + r.minVal + '.'; }
    if (r.maxVal !== undefined && Number(v) > r.maxVal) { return 'La valeur maximale est ' + r.maxVal + '.'; }
    if (r.notBefore) {
      var other = form.elements[r.notBefore];
      if (other && other.value && v < other.value) { return 'La date de fin doit être postérieure ou égale à la date de début.'; }
    }
    return '';
  }

  function show(el, msg) {
    var field = el.closest('.field');
    if (!field) { return; }
    var out = field.querySelector('.field-error');
    field.classList.toggle('invalid', msg !== '');
    if (out) { out.textContent = msg; }
    el.setAttribute('aria-invalid', msg !== '' ? 'true' : 'false');
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var fields = form.querySelectorAll('[data-rules]');

    fields.forEach(function (el) {
      var ev = (el.tagName === 'SELECT' || el.type === 'date') ? 'change' : 'blur';
      el.addEventListener(ev, function () { show(el, check(el, form)); });
      el.addEventListener('input', function () { if (el.closest('.field').classList.contains('invalid')) { show(el, check(el, form)); } });
    });

    var code = form.elements['code'];
    if (code) { code.addEventListener('input', function () { code.value = code.value.toUpperCase(); }); }

    form.addEventListener('submit', function (e) {
      var firstBad = null;
      fields.forEach(function (el) {
        var msg = check(el, form);
        show(el, msg);
        if (msg && !firstBad) { firstBad = el; }
      });
      if (firstBad) { e.preventDefault(); firstBad.focus(); }
    });
  });
})();

document.getElementById('use-suggestion')?.addEventListener('click', function () {
  document.getElementById('select-plombier').value = this.dataset.id;
});

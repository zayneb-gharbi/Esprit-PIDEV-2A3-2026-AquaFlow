// Validation côté client (en complément de la validation PHP, qui reste l'autorité)
// Utilisation : <form data-validate> et <input data-rules="required|min:3|max:100|email|phone|name|int:1:5|num:0:99|selected|after:autre_champ">
(function () {
  var rules = {
    required: function (v) { return v.trim() !== '' || 'Ce champ est obligatoire.'; },
    min: function (v, a) { return v.trim().length >= +a[0] || 'Minimum ' + a[0] + ' caractères.'; },
    max: function (v, a) { return v.trim().length <= +a[0] || 'Maximum ' + a[0] + ' caractères.'; },
    email: function (v) { return v === '' || /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || 'Adresse e-mail invalide.'; },
    phone: function (v) { return v === '' || /^(\+216)?\d{8}$/.test(v.replace(/\s+/g, '')) || 'Téléphone invalide (8 chiffres, ex. 22 123 456).'; },
    name: function (v) { return v === '' || /^[\p{L}][\p{L}\s'-]*$/u.test(v.trim()) || 'Lettres uniquement.'; },
    int: function (v, a) { var n = Number(v); return v === '' || (Number.isInteger(n) && n >= +a[0] && n <= +a[1]) || 'Entier entre ' + a[0] + ' et ' + a[1] + '.'; },
    num: function (v, a) { var n = Number(String(v).replace(',', '.')); return v === '' || (!isNaN(n) && n >= +a[0] && n <= +a[1]) || 'Nombre entre ' + a[0] + ' et ' + a[1] + '.'; },
    password: function (v) { return v === '' || (v.length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)) || 'Au moins 8 caractères, avec une lettre et un chiffre.'; },
    match: function (v, a, form) { var o = form.elements[a[0]]; return !o || v === o.value || 'Les mots de passe ne correspondent pas.'; },
    selected: function (v) { return (v !== '' && v !== '0') || 'Faites un choix.'; },
    after: function (v, a, form) {
      var o = form.elements[a[0]];
      return !v || !o || !o.value || new Date(v) >= new Date(o.value) || 'La date de fin doit être postérieure au début.';
    }
  };

  function check(field, form) {
    var specs = (field.getAttribute('data-rules') || '').split('|'), msg = true;
    for (var i = 0; i < specs.length && msg === true; i++) {
      var parts = specs[i].split(':'), fn = rules[parts[0]];
      if (fn) msg = fn(field.value, parts.slice(1), form);
    }
    var inline = form.classList.contains('inline-form');
    var span = field.parentNode.querySelector('.js-err[data-for="' + field.name + '"]');
    if (msg !== true) {
      field.classList.add('invalid'); field.title = msg;
      if (!inline) {
        if (!span) { span = document.createElement('span'); span.className = 'error js-err'; span.setAttribute('data-for', field.name); field.insertAdjacentElement('afterend', span); }
        span.textContent = msg;
      }
      return false;
    }
    field.classList.remove('invalid'); field.title = '';
    if (span) span.remove();
    return true;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var fields = form.querySelectorAll('[data-rules]');
    fields.forEach(function (f) {
      f.addEventListener('blur', function () { check(f, form); });
      f.addEventListener('input', function () { if (f.classList.contains('invalid')) check(f, form); });
    });
    form.addEventListener('submit', function (ev) {
      var ok = true;
      fields.forEach(function (f) { if (!check(f, form)) ok = false; });
      if (!ok) { ev.preventDefault(); var bad = form.querySelector('.invalid'); if (bad) bad.focus(); }
    });
  });
})();

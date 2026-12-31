(function () {
  var badWords = [
    'fuck','fucking','motherfucker','shit','bullshit','bitch','bastard','asshole','dickhead','dick','pussy',
    'merde','putain','connard','connasse','encule','enculee','salope','pute','bordel','fdp',
    'zebi','zebbi','zab','nik','nikom','nikmok','nikomha','kos om','kos omek','9a7ba','9ahba','kahba','3asba','hmar','bhim','mnik','mnayek'
  ];
  function hasBadWords(value) {
    var text = (value || '').toLocaleLowerCase('fr').replace(/[’'_-]/g, ' ');
    return badWords.some(function (word) {
      var escaped = word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
      return new RegExp('(^|[^a-z0-9à-ÿ])' + escaped + '($|[^a-z0-9à-ÿ])', 'i').test(text);
    });
  }
  function warningFor(el) {
    var warning = el.parentNode.querySelector('.badword-warning');
    if (!warning) { warning = document.createElement('div'); warning.className = 'badword-warning'; warning.textContent = 'Attention : ce texte contient des mots inappropriés. Veuillez le modifier avant de l’envoyer.'; el.insertAdjacentElement('afterend', warning); }
    return warning;
  }
  document.querySelectorAll('textarea:not([hidden])').forEach(function (el) {
    var warning = warningFor(el);
    el.addEventListener('input', function () { var bad = hasBadWords(el.value); warning.classList.toggle('visible', bad); el.dataset.badWords = bad ? '1' : '0'; });
  });
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      var bad = false;
      form.querySelectorAll('textarea:not([hidden])').forEach(function (el) { if (hasBadWords(el.value)) { bad = true; warningFor(el).classList.add('visible'); } });
      var editor = form.querySelector('[contenteditable="true"]');
      if (editor && hasBadWords(editor.innerText)) { bad = true; }
      if (bad) {
        event.preventDefault();
        if (window.Swal) Swal.fire({icon:'warning',title:'Texte à corriger',text:'Votre message contient des mots inappropriés. Modifiez-le avant de continuer.',confirmButtonText:'Compris'});
        else alert('Votre message contient des mots inappropriés.');
        return;
      }
      if (form.dataset.confirm && window.Swal) {
        event.preventDefault();
        Swal.fire({title:'Confirmer',text:form.dataset.confirm,icon:'warning',showCancelButton:true,confirmButtonText:'Confirmer',cancelButtonText:'Annuler'}).then(function(result){ if(result.isConfirmed){ form.dataset.confirmed='1'; form.submit(); } });
      }
    });
  });
  var open = document.getElementById('aquabot-open'), close = document.getElementById('aquabot-close'), panel = document.getElementById('aquabot-panel');
  if (open && panel) open.addEventListener('click', function(){panel.classList.toggle('open');});
  if (close && panel) close.addEventListener('click', function(){panel.classList.remove('open');});
  var answers = {
    signalement:'Ouvrez « Signalements » pour consulter les demandes, filtrer par statut et ouvrir les détails.',
    intervention:'Les plombiers trouvent leurs tâches dans « Tâches intervention » depuis le menu latéral.',
    rapport:'Ouvrez une intervention, cliquez sur « Ajouter un rapport », décrivez les travaux, choisissez le matériel et envoyez le formulaire.',
    contact:'Utilisez les coordonnées affichées dans votre profil ou contactez le responsable AquaFlow de votre organisation.'
  };
  document.querySelectorAll('[data-answer]').forEach(function(btn){btn.addEventListener('click',function(){var target=document.getElementById('aquabot-answer');if(target)target.textContent=answers[btn.dataset.answer]||'Je ne dispose pas encore de cette réponse.';});});
})();

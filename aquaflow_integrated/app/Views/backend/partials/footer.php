<footer class="footer admin-footer">
    <span>&copy; <?= date('Y') ?> AquaFlow</span>
    <span>Console d’administration · Gestion des comptes</span>
</footer>

<div class="aquabot-panel" id="aquabot-panel" aria-label="Assistant AquaBot">
  <div class="aquabot-head"><span>AquaBot · Assistant AquaFlow</span><button type="button" id="aquabot-close" aria-label="Fermer">×</button></div>
  <div class="aquabot-body" id="aquabot-answer">Bonjour ! Je peux vous aider à utiliser AquaFlow.</div>
  <div class="aquabot-questions">
    <button type="button" data-answer="signalement">Comment suivre un signalement ?</button>
    <button type="button" data-answer="intervention">Où trouver mes interventions ?</button>
    <button type="button" data-answer="rapport">Comment envoyer un rapport ?</button>
    <button type="button" data-answer="contact">Comment contacter l'administration ?</button>
  </div>
</div>
<button class="aquabot-launch" type="button" id="aquabot-open">AquaBot</button>

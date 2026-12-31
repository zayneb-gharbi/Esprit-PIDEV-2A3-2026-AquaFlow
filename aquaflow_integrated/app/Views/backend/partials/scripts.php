<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="app/Views/assets/js/aquaflow-extras.js"></script>
<?php if (!empty($isCompteursModule)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="app/Views/assets/js/app.js?v=20261207-admin-layout-fix"></script>
<?php endif; ?>
<!-- ========= scripts specifiques a la page ========= -->
<?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
<?php endif; ?>
</body>
</html>

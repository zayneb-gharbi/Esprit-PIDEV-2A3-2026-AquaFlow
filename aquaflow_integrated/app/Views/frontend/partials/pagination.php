<?php
$route = (string)($route ?? ($_GET['page'] ?? 'compteurs'));
if (!in_array($route, ['compteurs', 'releves'], true)) $route = 'compteurs';
$params = $_GET;
unset($params['action'], $params['page'], $params['p'], $params['per_page']);
$current = max(1, (int)($_GET['p'] ?? 1));
$last = max(1, (int)($pages ?? 1));
$perPageValue = (int)($perPage ?? ($_GET['per_page'] ?? 5));
$perPageValue = in_array($perPageValue, [5, 10, 15, 20], true) ? $perPageValue : 5;
$href = static function (int $target) use ($route, $params, $perPageValue): string {
    return af_url($route, array_merge($params, ['per_page'=>$perPageValue, 'p'=>$target]));
};
?>
<div class="pagination">
  <form class="pagination-size" method="get" action="index.php">
    <input type="hidden" name="page" value="<?= e($route) ?>">
    <input type="hidden" name="p" value="1">
    <?php foreach ($params as $key => $value): ?>
      <?php if (is_scalar($value)): ?><input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>"><?php endif; ?>
    <?php endforeach; ?>
    <label for="pagination-size">Afficher</label>
    <select id="pagination-size" name="per_page" onchange="this.form.submit()">
      <?php foreach ([5, 10, 15, 20] as $option): ?><option value="<?= $option ?>" <?= $perPageValue === $option ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?>
    </select>
    <span>par page</span>
  </form>
  <nav class="pagination-pages" aria-label="Pagination">
    <?php if ($current > 1): ?>
      <a class="page-nav" href="<?= e($href(1)) ?>">Première</a>
      <a class="page-arrow" href="<?= e($href($current - 1)) ?>" aria-label="Page précédente" title="Page précédente">‹</a>
    <?php else: ?><span class="page-nav disabled">Première</span><span class="page-arrow disabled">‹</span><?php endif; ?>
    <?php
      $visible = [1, $last];
      for ($number = max(1, $current - 1); $number <= min($last, $current + 1); $number++) $visible[] = $number;
      $visible = array_values(array_unique($visible));
      sort($visible);
      $previousNumber = 0;
      foreach ($visible as $number):
        if ($previousNumber && $number > $previousNumber + 1): ?><span class="page-ellipsis">…</span><?php endif; ?>
        <a class="page-number <?= $number === $current ? 'active' : '' ?>" href="<?= e($href($number)) ?>" <?= $number === $current ? 'aria-current="page"' : '' ?>><?= $number ?></a>
      <?php $previousNumber = $number; endforeach; ?>
    <?php if ($current < $last): ?>
      <a class="page-arrow" href="<?= e($href($current + 1)) ?>" aria-label="Page suivante" title="Page suivante">›</a>
      <a class="page-nav" href="<?= e($href($last)) ?>">Dernière</a>
    <?php else: ?><span class="page-arrow disabled">›</span><span class="page-nav disabled">Dernière</span><?php endif; ?>
  </nav>
</div>

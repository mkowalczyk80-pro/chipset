<?php $title = 'Trudność pytań'; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/pytania') ?>"><?= ico('left') ?>Bank pytań</a></p>
    <h1>Trudność pytań</h1>
    <p>Odsetek drużyn, które zdobyły pełne punkty za pytanie. Najtrudniejsze na górze. Pomaga wychwycić błędny klucz i dobrać pytania na kolejną edycję.</p>
  </div>
  <form method="get" action="./" class="inline-form">
    <input type="hidden" name="r" value="admin/statystyki">
    <select name="etap" aria-label="Etap" data-autosubmit><?php foreach ($stages as $st): ?><option value="<?= (int)$st['id'] ?>"<?= $s && (int)$s['id'] === (int)$st['id'] ? ' selected' : '' ?>><?= h($st['name']) ?></option><?php endforeach; ?></select>
  </form>
</div>
<?php if (!$s): ?>
  <div class="empty"><p>Brak etapów.</p></div>
<?php elseif (!$finished): ?>
  <div class="empty"><?= ico('chart') ?><p>Statystyki pojawią się, gdy pierwsze drużyny zakończą „<?= h($s['name']) ?>”.</p></div>
<?php else: ?>
  <p class="small">Zakończonych podejść: <?= $finished ?>.</p>
  <table class="tbl">
    <thead><tr><th>Pytanie</th><th>Kategoria</th><th class="num">Odpowiedzi</th><th class="num">Średnio</th><th>Pełne punkty</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): $pct = (int)$r['correct_pct']; ?>
        <tr>
          <td><a href="<?= url('admin/pytanie', ['id' => $r['q']['id']]) ?>"><?= h(plain_body($r['q']['body'], 110)) ?></a></td>
          <td class="small"><?= h($cats[(int)$r['q']['category_id']]['name'] ?? '–') ?></td>
          <td class="num"><?= $r['answered'] ?></td>
          <td class="num"><?= pts(round((float)$r['avg'], 2)) ?> / <?= pts($r['q']['points']) ?></td>
          <td><span class="bar <?= $pct < 20 ? 'low' : ($pct > 85 ? 'high' : '') ?>"><i style="width:<?= $pct ?>%"></i></span><b class="pct"><?= $pct ?>%</b></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

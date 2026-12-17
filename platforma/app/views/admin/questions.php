<?php
/** Bank pytań z filtrami. */
$title = 'Pytania';
$total = array_sum($counts);
?>
<div class="page-head">
  <div>
    <h1>Bank pytań</h1>
    <p><?= plural($total, 'pytanie', 'pytania', 'pytań') ?> w <?= plural(count($cats), 'kategorii', 'kategoriach', 'kategoriach') ?>. Pytania mogą mieć zdjęcie w treści i zdjęcia jako odpowiedzi.</p>
  </div>
  <div class="btns">
    <a class="btn line" href="<?= url('admin/pytania/import') ?>"><?= ico('upload') ?>Import z pliku</a>
    <a class="btn line" href="<?= url('admin/statystyki') ?>"><?= ico('chart') ?>Trudność pytań</a>
    <a class="btn cta" href="<?= url('admin/pytanie', ['kat' => $f['kat'] ?: null]) ?>"><?= ico('plus') ?>Dodaj pytanie</a>
  </div>
</div>

<div class="with-side">
  <aside class="side">
    <nav class="cat-nav" aria-label="Kategorie">
      <a href="<?= url('admin/pytania') ?>"<?= !$f['kat'] ? ' aria-current="true"' : '' ?>><span>Wszystkie kategorie</span><b><?= $total ?></b></a>
      <?php foreach ($cats as $c): ?>
        <a href="<?= url('admin/pytania', ['kat' => $c['id']]) ?>"<?= $f['kat'] === (int)$c['id'] ? ' aria-current="true"' : '' ?>><span><?= h($c['name']) ?></span><b><?= $counts[(int)$c['id']] ?? 0 ?></b></a>
      <?php endforeach; ?>
      <?php if (!empty($counts[0])): ?><span class="small">Bez kategorii: <?= $counts[0] ?></span><?php endif; ?>
    </nav>
    <details class="cat-edit">
      <summary><?= ico('settings') ?>Zarządzaj kategoriami</summary>
      <?php foreach ($cats as $c): ?>
        <form method="post" action="<?= url('admin/kategorie') ?>" class="inline-form">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
          <input name="name" value="<?= h($c['name']) ?>" aria-label="Nazwa kategorii">
          <button class="btn-icon" name="action" value="rename" title="Zapisz nazwę"><?= ico('check') ?></button>
          <button class="btn-icon danger" name="action" value="delete" title="Usuń kategorię" data-confirm="Usunąć kategorię „<?= h($c['name']) ?>”?"><?= ico('trash') ?></button>
        </form>
      <?php endforeach; ?>
      <form method="post" action="<?= url('admin/kategorie') ?>" class="inline-form">
        <?= csrf_field() ?><input name="name" placeholder="Nowa kategoria" aria-label="Nowa kategoria">
        <button class="btn-icon" name="action" value="add" title="Dodaj kategorię"><?= ico('plus') ?></button>
      </form>
    </details>
  </aside>

  <section>
    <form class="filters" method="get" action="./">
      <input type="hidden" name="r" value="admin/pytania">
      <?php if ($f['kat']): ?><input type="hidden" name="kat" value="<?= $f['kat'] ?>"><?php endif; ?>
      <label class="search"><?= ico('search') ?><input type="search" name="szukaj" value="<?= h($f['szukaj']) ?>" placeholder="Szukaj w treści pytań" aria-label="Szukaj w treści pytań"></label>
      <select name="typ" aria-label="Typ pytania"><option value="">Każdy typ</option><?php foreach (QUESTION_TYPES as $k => $v): ?><option value="<?= $k ?>"<?= $f['typ'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      <select name="status" aria-label="Status"><option value="">Szkice i zatwierdzone</option><?php foreach (QUESTION_STATUS as $k => $v): ?><option value="<?= $k ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      <select name="etap" aria-label="Etap"><option value="">W dowolnym etapie</option><?php foreach ($stages as $st): ?><option value="<?= (int)$st['id'] ?>"<?= $f['etap'] === (int)$st['id'] ? ' selected' : '' ?>><?= h($st['name']) ?></option><?php endforeach; ?></select>
      <button class="btn line" type="submit">Filtruj</button>
    </form>

    <?php if (!$list): ?>
      <div class="empty"><?= ico('question') ?><p>Brak pytań spełniających warunki. Dodaj pierwsze pytanie albo zaimportuj bank z pliku CSV.</p><a class="btn primary" href="<?= url('admin/pytanie', ['kat' => $f['kat'] ?: null]) ?>"><?= ico('plus') ?>Dodaj pytanie</a></div>
    <?php else: ?>
    <ul class="q-list">
      <?php foreach ($list as $q): ?>
        <li class="q-row status-<?= h($q['status']) ?>">
          <a class="q-thumb" href="<?= url('admin/pytanie', ['id' => $q['id']]) ?>" tabindex="-1" aria-hidden="true">
            <?php if ($q['image']): ?><img src="<?= upload_url($q['image']) ?>" alt="" loading="lazy"><?php else: ?><span><?= ico($q['opt_images'] ? 'image' : 'question') ?></span><?php endif; ?>
          </a>
          <div class="q-main">
            <a class="q-title" href="<?= url('admin/pytanie', ['id' => $q['id']]) ?>"><?= h(plain_body($q['body'], 180)) ?></a>
            <p class="q-meta">
              <span class="pill"><?= h(QUESTION_TYPES[$q['type']]) ?></span>
              <span><?= h($cats[(int)$q['category_id']]['name'] ?? 'Bez kategorii') ?></span>
              <span><?= pts($q['points']) ?> pkt, <?= h(DIFFICULTY[(int)$q['difficulty']] ?? '') ?></span>
              <?php if ($q['image'] || $q['opt_images']): ?><span class="has-img"><?= ico('image') ?><?= $q['image'] ? 'zdjęcie' : '' ?><?= $q['image'] && $q['opt_images'] ? ' + ' : '' ?><?= $q['opt_images'] ? 'odpowiedzi ze zdjęciami' : '' ?></span><?php endif; ?>
              <?php foreach ($inStages[(int)$q['id']] ?? [] as $st): ?><span class="pill stage"><?= h($st['name']) ?></span><?php endforeach; ?>
            </p>
          </div>
          <span class="status-tag"><?= h(QUESTION_STATUS[$q['status']]) ?></span>
          <span class="row-act">
            <a href="<?= url('admin/pytanie/podglad', ['id' => $q['id']]) ?>" title="Podgląd jak u ucznia"><?= ico('eye') ?></a>
            <a href="<?= url('admin/pytanie', ['id' => $q['id']]) ?>" title="Edytuj"><?= ico('edit') ?></a>
            <form method="post" action="<?= url('admin/pytanie/kopiuj') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn-icon" title="Utwórz kopię"><?= ico('copy') ?></button></form>
            <form method="post" action="<?= url('admin/pytanie/usun') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$q['id'] ?>"><button class="btn-icon danger" title="Usuń" data-confirm="Usunąć to pytanie? Jeśli drużyny już na nie odpowiadały, trafi do archiwum."><?= ico('trash') ?></button></form>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="small"><a href="<?= url('admin/pytania/eksport') ?>"><?= ico('download') ?>Pobierz cały bank pytań jako CSV (kopia zapasowa, archiwum zadań)</a></p>
    <?php endif; ?>
  </section>
</div>

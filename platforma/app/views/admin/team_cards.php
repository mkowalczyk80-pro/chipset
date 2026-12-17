<?php $title = 'Karty logowania'; ?>
<div class="page-head no-print">
  <div>
    <p class="crumbs"><a href="<?= url('admin/druzyny') ?>"><?= ico('left') ?>Drużyny</a></p>
    <h1>Nowe hasła: <?= plural(count($cards), 'drużyna', 'drużyny', 'drużyn') ?></h1>
    <p class="warn-line"><?= ico('alert') ?>Hasła widać tylko teraz. Wydrukuj karty albo pobierz plik CSV, zanim opuścisz tę stronę.</p>
  </div>
  <div class="btns">
    <a class="btn line" href="<?= url('admin/druzyny/hasla', ['csv' => 1]) ?>"><?= ico('download') ?>Pobierz CSV (do korespondencji seryjnej)</a>
    <button class="btn cta" type="button" data-print><?= ico('print') ?>Drukuj karty</button>
  </div>
</div>
<div class="cards">
  <?php foreach ($cards as $c): ?>
    <article class="login-card-print">
      <header><?= brand_svg() ?><div><b>Konkurs Chipset</b><span>Karta logowania drużyny</span></div></header>
      <p class="lc-team"><?= h($c['name']) ?></p>
      <p class="small"><?= h(implode(', ', array_filter([$c['member1'], $c['member2']]))) ?></p>
      <dl>
        <div><dt>Adres</dt><dd><?= h($url) ?></dd></div>
        <div><dt>Login</dt><dd class="mono"><?= h($c['login']) ?></dd></div>
        <div><dt>Hasło</dt><dd class="mono"><?= h($c['password']) ?></dd></div>
      </dl>
      <?php if ($first && $first['opens_at']): ?><p class="small">I etap: <?= fmt_dt((int)$first['opens_at']) ?>–<?= date('H:i', (int)$first['closes_at']) ?>, <?= (int)$first['duration_min'] ?> min od startu. Kod dostępu poda nauczyciel.</p><?php endif; ?>
    </article>
  <?php endforeach; ?>
</div>

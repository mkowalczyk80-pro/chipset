<?php $title = $s ? 'Wyniki: ' . $s['name'] : 'Wyniki'; $wide = true; ?>
<section class="card public-results">
  <a class="brand" href="../index.html"><?= brand_svg() ?><span><b>Chipset</b><span>Wojewódzki Konkurs Informatyczny</span></span></a>
  <?php if (!$s): ?>
    <h1>Wyniki</h1>
    <p>Komisja nie opublikowała jeszcze wyników. Wyniki I etapu pojawią się w dniu podanym w harmonogramie.</p>
  <?php else: ?>
    <h1>Wyniki: <?= h($s['name']) ?></h1>
    <?php if (count($stages) > 1): ?><p class="tabs"><?php foreach ($stages as $st): ?><a href="<?= url('wyniki', ['etap' => $st['id']]) ?>"<?= (int)$st['id'] === (int)$s['id'] ? ' aria-current="page"' : '' ?>><?= h($st['name']) ?></a><?php endforeach; ?></p><?php endif; ?>
    <p>Kolejność: liczba punktów, a przy remisie krótszy czas rozwiązywania testu.<?= $qualified ? ' Wyróżnione drużyny zakwalifikowały się do kolejnego etapu.' : '' ?></p>
    <div class="table-wrap">
    <table class="tbl ranking">
      <thead><tr><th class="num">Miejsce</th><th>Drużyna</th><th>Szkoła</th><th class="num">Punkty</th><th class="num">Czas</th></tr></thead>
      <tbody>
        <?php foreach ($ranking['rows'] as $r): if ($r['place'] === null) continue; $isQ = isset($qualified[(int)$r['team']['id']]); ?>
          <tr class="<?= $isQ ? 'qualified' : '' ?>">
            <td class="num place"><span class="medal p<?= min(4, (int)$r['place']) ?>"><?= (int)$r['place'] ?></span></td>
            <td><b><?= h($r['team']['name']) ?></b><?= $isQ ? ' <span class="pill ok">' . ico('trophy') . 'awans</span>' : '' ?></td>
            <td><?= h($r['team']['school']) ?><span class="sub"><?= h($r['team']['city']) ?></span></td>
            <td class="num"><b><?= pts($r['total']) ?></b></td>
            <td class="num mono"><?= fmt_dur($r['time']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  <?php endif; ?>
  <p class="small links"><a href="<?= url('login') ?>">Logowanie na platformę</a><a href="../index.html">Strona konkursu</a></p>
</section>

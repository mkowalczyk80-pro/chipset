<?php $title = 'Monitor: ' . $s['name']; ?>
<div class="page-head">
  <div>
    <h1>Monitor na żywo</h1>
    <p>Kto pisze test, ile ma odpowiedzi i ile czasu mu zostało. Odświeża się co 5 sekund.</p>
  </div>
  <form method="get" action="./" class="inline-form">
    <input type="hidden" name="r" value="admin/monitor">
    <select name="etap" aria-label="Etap" data-autosubmit><?php foreach ($stages as $st): ?><option value="<?= (int)$st['id'] ?>"<?= (int)$s['id'] === (int)$st['id'] ? ' selected' : '' ?>><?= h($st['name']) ?></option><?php endforeach; ?></select>
  </form>
</div>
<div class="monitor" id="monitor" data-src="<?= h(url('admin/monitor/dane', ['etap' => $s['id']])) ?>">
  <div class="kpis">
    <div class="kpi live"><span class="kpi-num" data-m="running">–</span><span class="kpi-lbl">pisze teraz</span></div>
    <div class="kpi"><span class="kpi-num" data-m="done">–</span><span class="kpi-lbl">zakończyło</span></div>
    <div class="kpi"><span class="kpi-num" data-m="eligible">–</span><span class="kpi-lbl">może przystąpić</span></div>
    <div class="kpi"><span class="kpi-num small-num" data-m="state">–</span><span class="kpi-lbl">stan etapu, <span data-m="now">–</span></span></div>
  </div>
  <?php if ($s['access_code']): ?><p class="code-banner"><?= ico('key') ?>Kod dostępu do tego etapu: <code class="code big"><?= h($s['access_code']) ?></code></p><?php endif; ?>
  <div class="table-wrap">
  <table class="tbl monitor-tbl">
    <thead><tr><th>Drużyna</th><th>Start</th><th>Postęp</th><th>Zostało</th><th>Bez zapisu</th><th>Dziennik</th><th></th></tr></thead>
    <tbody id="monitor-rows"><tr><td colspan="7" class="small">Wczytywanie…</td></tr></tbody>
  </table>
  </div>
  <p class="small">„Bez zapisu” to czas od ostatniej zapisanej odpowiedzi. Długa przerwa może oznaczać problem z komputerem albo internetem. „Dziennik” to liczba wyjść z okna testu i innych zdarzeń.</p>
</div>

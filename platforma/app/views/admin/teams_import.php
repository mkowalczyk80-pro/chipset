<?php $title = 'Import drużyn'; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/druzyny') ?>"><?= ico('left') ?>Drużyny</a></p>
    <h1>Import zgłoszeń z formularza</h1>
    <p>W Formularzach Google otwórz „Odpowiedzi”, potem arkusz i „Plik → Pobierz → CSV”. Jeden wiersz to jedna drużyna. Drużyny, które już są w bazie (ta sama szkoła i uczniowie), zostaną pominięte.</p>
  </div>
</div>
<?php if ($step === 'upload'): ?>
  <form method="post" action="<?= url('admin/druzyny/import') ?>" enctype="multipart/form-data" class="box form narrow-box">
    <?= csrf_field() ?><input type="hidden" name="action" value="upload">
    <label class="drop" data-drop>
      <input type="file" name="file" accept=".csv,.txt,text/csv">
      <span class="drop-text"><?= ico('upload') ?><span><b>Plik CSV z odpowiedziami</b>: przeciągnij go tutaj albo kliknij.</span></span>
    </label>
    <label class="field"><span>albo wklej tabelę skopiowaną z arkusza (z wierszem nagłówków)</span><textarea name="text" rows="6"></textarea></label>
    <button class="btn cta" type="submit"><?= ico('right') ?>Dalej: przypisz kolumny</button>
  </form>
<?php else: ?>
  <form method="post" action="<?= url('admin/druzyny/import') ?>" class="form">
    <?= csrf_field() ?><input type="hidden" name="action" value="import">
    <p>W pliku jest <b><?= plural($total, 'wiersz', 'wiersze', 'wierszy') ?></b>. Sprawdź, co trafi do której rubryki. Kolumny dopasowaliśmy po nagłówkach.</p>
    <div class="table-wrap">
    <table class="tbl map-tbl">
      <thead><tr><th>Kolumna w pliku</th><th>Trafia do</th><th>Przykład</th></tr></thead>
      <tbody>
        <?php foreach ($header as $i => $hcol): ?>
          <tr>
            <td><b><?= h($hcol) ?></b></td>
            <td><select name="map[<?= $i ?>]" aria-label="Rubryka dla kolumny <?= h($hcol) ?>"><option value="">pomiń</option><?php foreach (TEAM_FIELDS as $k => $v): ?><option value="<?= $k ?>"<?= $guess[$i] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></td>
            <td class="small"><?= h(implode(' | ', array_filter(array_map(fn ($r) => $r[$i] ?? '', array_slice($sample, 0, 2))))) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <div class="form-bar">
      <a class="btn line" href="<?= url('admin/druzyny/import') ?>"><?= ico('left') ?>Inny plik</a>
      <button class="btn cta" type="submit"><?= ico('check') ?>Importuj <?= plural($total, 'drużynę', 'drużyny', 'drużyn') ?></button>
    </div>
  </form>
<?php endif; ?>

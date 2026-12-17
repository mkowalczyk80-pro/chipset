<?php $title = 'Import pytań'; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/pytania') ?>"><?= ico('left') ?>Bank pytań</a></p>
    <h1>Import pytań z pliku</h1>
    <p>Szybki sposób na przeniesienie banku pytań z poprzednich edycji lub z arkusza Excel. Zdjęcia dodasz potem w edytorze pytania.</p>
  </div>
  <div class="btns"><a class="btn line" href="<?= url('admin/pytania/wzor') ?>"><?= ico('download') ?>Pobierz wzór CSV</a></div>
</div>

<?php if ($report && $report['errors']): ?>
  <div class="box">
    <h2 class="box-title"><?= ico('alert') ?>Wiersze pominięte przy imporcie</h2>
    <ul class="errors"><?php foreach ($report['errors'] as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<div class="cols">
  <form method="post" action="<?= url('admin/pytania/import') ?>" enctype="multipart/form-data" class="box form">
    <?= csrf_field() ?>
    <label class="drop" data-drop>
      <input type="file" name="file" accept=".csv,.txt,text/csv">
      <span class="drop-text"><?= ico('upload') ?><span><b>Plik CSV</b> z Excela („CSV UTF-8” albo zwykły CSV, średnik lub przecinek). Przeciągnij go tutaj albo kliknij.</span></span>
    </label>
    <label class="field"><span>albo wklej wiersze skopiowane z Excela</span><textarea name="text" rows="6" placeholder="kategoria;typ;punkty;trudnosc;tresc;odp_A;odp_B;odp_C;odp_D;odp_E;odp_F;poprawne;wyjasnienie"></textarea></label>
    <div class="two">
      <label class="field"><span>Status nowych pytań</span><select name="status"><option value="draft">Szkic (do sprawdzenia)</option><option value="ready">Zatwierdzone</option></select></label>
      <label class="field"><span>Od razu dodaj do etapu</span><select name="stage"><option value="">Nie dodawaj</option><?php foreach ($stages as $s): ?><option value="<?= (int)$s['id'] ?>"><?= h($s['name']) ?></option><?php endforeach; ?></select></label>
    </div>
    <button class="btn cta" type="submit"><?= ico('upload') ?>Importuj pytania</button>
  </form>
  <section class="box">
    <h2 class="box-title">Kolumny pliku</h2>
    <table class="tbl compact">
      <tbody>
        <tr><th>kategoria</th><td>numer kategorii (1–6) albo początek jej nazwy</td></tr>
        <tr><th>typ</th><td><b>J</b> jednokrotny, <b>W</b> wielokrotny, <b>PF</b> prawda/fałsz, <b>K</b> krótka odpowiedź</td></tr>
        <tr><th>punkty</th><td>np. 1 albo 0,5</td></tr>
        <tr><th>trudnosc</th><td>1 łatwe, 2 średnie, 3 trudne</td></tr>
        <tr><th>tresc</th><td>treść pytania</td></tr>
        <tr><th>odp_A…odp_F</th><td>odpowiedzi do wyboru (puste pomijamy)</td></tr>
        <tr><th>poprawne</th><td>litery, np. <b>B</b> albo <b>A,C</b>; dla PF: <b>P</b> lub <b>F</b>; dla K: odpowiedzi rozdzielone <b>|</b></td></tr>
        <tr><th>wyjasnienie</th><td>opcjonalnie, dla komisji</td></tr>
      </tbody>
    </table>
  </section>
</div>

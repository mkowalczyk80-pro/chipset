<?php
/** Edytor pytania: treść, zdjęcie, odpowiedzi (tekst i/lub zdjęcie), punktacja. Skrypt: assets/app.js (część „editor”). */
$title = $q['id'] ? 'Pytanie nr ' . $q['id'] : 'Nowe pytanie';
$tfCorrect = 'p';
if ($q['type'] === 'tf') {
    foreach ($q['options'] as $o) {
        if ((int)$o['correct']) {
            $tfCorrect = $o['body'] === 'Fałsz' ? 'f' : 'p';
        }
    }
}
$choiceOptions = $q['type'] === 'tf' || $q['type'] === 'short' ? [] : $q['options'];
if (!$choiceOptions) {
    $choiceOptions = blank_question()['options'];
}
$letters = 'ABCDEFGHIJ';
?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/pytania') ?>"><?= ico('left') ?>Bank pytań</a></p>
    <h1><?= $q['id'] ? 'Edycja pytania' : 'Nowe pytanie' ?></h1>
    <?php if ($used): ?><p class="warn-line"><?= ico('alert') ?>Na to pytanie odpowiedziało już <?= plural($used, 'drużyna', 'drużyny', 'drużyn') ?>. Po zmianie klucza punkty zostaną przeliczone.</p><?php endif; ?>
  </div>
  <?php if ($q['id']): ?>
  <div class="btns">
    <a class="btn line" href="<?= url('admin/pytanie/podglad', ['id' => $q['id']]) ?>"><?= ico('eye') ?>Podgląd jak u ucznia</a>
  </div>
  <?php endif; ?>
</div>

<?php foreach ($errors as $e): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($e) ?></p></div><?php endforeach; ?>

<form method="post" action="<?= url('admin/pytanie', $q['id'] ? ['id' => $q['id']] : []) ?>" enctype="multipart/form-data" class="editor" id="editor" data-type="<?= h($q['type']) ?>">
  <?= csrf_field() ?>
  <div class="editor-main">
    <fieldset class="box">
      <legend class="box-title">Rodzaj pytania</legend>
      <div class="seg" role="radiogroup" aria-label="Rodzaj pytania">
        <?php foreach (QUESTION_TYPES as $k => $v): ?>
          <label><input type="radio" name="type" value="<?= $k ?>"<?= $q['type'] === $k ? ' checked' : '' ?>><span><?= h($v) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>

    <section class="box">
      <label class="field"><span class="box-title">Treść pytania</span>
        <textarea name="body" rows="5" required placeholder="Np. Który z poniższych adresów prowadzi do prawdziwej strony banku?"><?= h($q['body']) ?></textarea>
      </label>
      <p class="hint">Nowa linia działa jak w zwykłym tekście. <code>`tekst`</code> pokaże się czcionką jak w terminalu, <code>**tekst**</code> zostanie pogrubiony.</p>

      <div class="img-field">
        <span class="box-title">Ilustracja do pytania <small>(opcjonalnie)</small></span>
        <?php if ($q['image']): ?>
          <div class="img-current">
            <img src="<?= upload_url($q['image']) ?>" alt="">
            <label class="check"><input type="checkbox" name="remove_image" value="1"><span>Usuń to zdjęcie</span></label>
          </div>
        <?php endif; ?>
        <label class="drop" data-drop>
          <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
          <img class="drop-preview" alt="" hidden>
          <span class="drop-text"><?= ico('image') ?><span><b><?= $q['image'] ? 'Podmień zdjęcie' : 'Dodaj zdjęcie' ?>:</b> przeciągnij plik tutaj, kliknij albo wklej zrzut ekranu (Ctrl+V). JPG, PNG, GIF, WebP do <?= (int)cfg('upload_max_mb') ?> MB. Duże zdjęcia zmniejszymy automatycznie.</span></span>
        </label>
        <label class="field"><span>Opis zdjęcia dla osób niewidomych i gdy obraz się nie wczyta</span><input name="image_alt" value="<?= h($q['image_alt']) ?>" maxlength="180" placeholder="Np. SMS od „Poczty” z linkiem do dopłaty 1,99 zł"></label>
      </div>
    </section>

    <section class="box for-choice">
      <h2 class="box-title">Odpowiedzi</h2>
      <p class="hint for-single">Zaznacz jedną poprawną odpowiedź. Odpowiedź może być tekstem, zdjęciem albo jednym i drugim.</p>
      <p class="hint for-multi">Zaznacz wszystkie poprawne odpowiedzi. Odpowiedź może być tekstem, zdjęciem albo jednym i drugim.</p>
      <ol class="opt-edit" id="opt-list">
        <?php $i = 0; foreach ($choiceOptions as $key => $o): $key = (string)($o['id'] ?: $key); ?>
          <li class="opt-row" data-key="<?= h($key) ?>">
            <input type="hidden" name="opt[<?= h($key) ?>][id]" value="<?= (int)$o['id'] ?>">
            <label class="correct" title="Poprawna odpowiedź"><input type="checkbox" name="opt[<?= h($key) ?>][correct]" value="1"<?= (int)$o['correct'] ? ' checked' : '' ?>><span class="mark"><?= ico('check') ?></span><span class="visually-hidden">Poprawna</span></label>
            <span class="letter"><?= $letters[$i] ?? '' ?></span>
            <div class="opt-fields">
              <input name="opt[<?= h($key) ?>][body]" value="<?= h($o['body']) ?>" placeholder="Treść odpowiedzi" aria-label="Treść odpowiedzi">
              <div class="opt-img">
                <?php if (!empty($o['image'])): ?>
                  <span class="img-current small-img"><img src="<?= upload_url($o['image']) ?>" alt=""><label class="check"><input type="checkbox" name="opt[<?= h($key) ?>][remove_image]" value="1"><span>Usuń</span></label></span>
                <?php endif; ?>
                <label class="drop mini" data-drop>
                  <input type="file" name="opt_img[<?= h($key) ?>]" accept="image/jpeg,image/png,image/gif,image/webp">
                  <img class="drop-preview" alt="" hidden>
                  <span class="drop-text"><?= ico('image') ?><span><?= !empty($o['image']) ? 'Podmień zdjęcie' : 'Zdjęcie' ?></span></span>
                </label>
                <input name="opt[<?= h($key) ?>][alt]" value="<?= h($o['image_alt']) ?>" placeholder="Opis zdjęcia" aria-label="Opis zdjęcia odpowiedzi" class="alt-input">
              </div>
            </div>
            <button type="button" class="btn-icon danger" data-remove-opt title="Usuń odpowiedź"><?= ico('trash') ?></button>
          </li>
        <?php $i++; endforeach; ?>
      </ol>
      <button type="button" class="btn line" id="add-opt"><?= ico('plus') ?>Dodaj odpowiedź</button>
      <label class="check for-multi"><input type="checkbox" name="partial" value="1"<?= (int)$q['partial'] ? ' checked' : '' ?>><span>Punkty częściowe (za część poprawnych odpowiedzi, błędne zaznaczenia odejmują)</span></label>
      <template id="opt-tpl">
        <li class="opt-row" data-key="__KEY__">
          <input type="hidden" name="opt[__KEY__][id]" value="0">
          <label class="correct" title="Poprawna odpowiedź"><input type="checkbox" name="opt[__KEY__][correct]" value="1"><span class="mark"><?= ico('check') ?></span><span class="visually-hidden">Poprawna</span></label>
          <span class="letter"></span>
          <div class="opt-fields">
            <input name="opt[__KEY__][body]" placeholder="Treść odpowiedzi" aria-label="Treść odpowiedzi">
            <div class="opt-img">
              <label class="drop mini" data-drop>
                <input type="file" name="opt_img[__KEY__]" accept="image/jpeg,image/png,image/gif,image/webp">
                <img class="drop-preview" alt="" hidden>
                <span class="drop-text"><?= ico('image') ?><span>Zdjęcie</span></span>
              </label>
              <input name="opt[__KEY__][alt]" placeholder="Opis zdjęcia" aria-label="Opis zdjęcia odpowiedzi" class="alt-input">
            </div>
          </div>
          <button type="button" class="btn-icon danger" data-remove-opt title="Usuń odpowiedź"><?= ico('trash') ?></button>
        </li>
      </template>
    </section>

    <section class="box for-tf">
      <h2 class="box-title">Poprawna odpowiedź</h2>
      <div class="seg">
        <label><input type="radio" name="tf" value="p"<?= $tfCorrect === 'p' ? ' checked' : '' ?>><span>Prawda</span></label>
        <label><input type="radio" name="tf" value="f"<?= $tfCorrect === 'f' ? ' checked' : '' ?>><span>Fałsz</span></label>
      </div>
    </section>

    <section class="box for-short">
      <label class="field"><span class="box-title">Akceptowane odpowiedzi</span>
        <textarea name="accepted" rows="3" placeholder="Każda poprawna wersja w osobnym wierszu, np.&#10;deepfake&#10;deep fake"><?= h($q['accepted']) ?></textarea>
      </label>
      <p class="hint">Wielkość liter i nadmiarowe spacje nie mają znaczenia. Inne odpowiedzi komisja może uznać ręcznie w przeglądzie pracy.</p>
    </section>
  </div>

  <aside class="editor-side">
    <section class="box sticky">
      <label class="field"><span>Kategoria</span>
        <select name="category_id"><option value="">Bez kategorii</option><?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$q['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= h($c['name']) ?></option><?php endforeach; ?></select>
      </label>
      <div class="two">
        <label class="field"><span>Punkty</span><input name="points" value="<?= h(pts($q['points'])) ?>" inputmode="decimal" required></label>
        <label class="field"><span>Trudność</span>
          <select name="difficulty"><?php foreach (DIFFICULTY as $k => $v): ?><option value="<?= $k ?>"<?= (int)$q['difficulty'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
        </label>
      </div>
      <label class="field"><span>Status</span>
        <select name="status"><?php foreach (QUESTION_STATUS as $k => $v): ?><option value="<?= $k ?>"<?= $q['status'] === $k ? ' selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
      </label>
      <p class="hint">Do losowania pytań do etapu trafiają tylko pytania zatwierdzone.</p>
      <?php if ($stages): ?>
      <label class="field"><span>Dodaj do etapu</span>
        <select name="add_stage"><option value="">Nie dodawaj</option><?php foreach ($stages as $st): ?><option value="<?= (int)$st['id'] ?>"<?= $addStage === (int)$st['id'] ? ' selected' : '' ?><?= in_array((int)$st['id'], $inStages, true) ? ' disabled' : '' ?>><?= h($st['name']) ?><?= in_array((int)$st['id'], $inStages, true) ? ' (już jest)' : '' ?></option><?php endforeach; ?></select>
      </label>
      <?php endif; ?>
      <label class="field"><span>Wyjaśnienie dla komisji <small>(widać je też w teście próbnym po zakończeniu)</small></span><textarea name="explanation" rows="3"><?= h($q['explanation']) ?></textarea></label>
      <div class="btns col">
        <button class="btn cta" type="submit"><?= ico('check') ?>Zapisz pytanie</button>
        <button class="btn line" type="submit" name="next" value="1"><?= ico('plus') ?>Zapisz i dodaj następne</button>
      </div>
    </section>
  </aside>
</form>

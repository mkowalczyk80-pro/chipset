<?php
$title = $s['id'] ? $s['name'] : 'Nowy etap';
?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/etapy') ?>"><?= ico('left') ?>Etapy</a></p>
    <h1><?= $s['id'] ? h($s['name']) : 'Nowy etap' ?></h1>
    <?php if ($attempts): ?><p class="warn-line"><?= ico('alert') ?>Drużyny rozpoczęły już ten etap (<?= $attempts ?>). Zmiana pytań dotyczy tylko nowych podejść, a zmiana czasu i okna obowiązuje od razu.</p><?php endif; ?>
  </div>
  <?php if ($s['id']): ?><div class="btns"><a class="btn line" href="<?= url('admin/etap/pytania', ['id' => $s['id']]) ?>"><?= ico('question') ?>Pytania etapu</a></div><?php endif; ?>
</div>
<?php foreach ($errors as $e): ?><div class="flash error" role="alert"><?= ico('alert') ?><p><?= h($e) ?></p></div><?php endforeach; ?>

<form method="post" action="<?= url('admin/etap', $s['id'] ? ['id' => $s['id']] : []) ?>" class="form stage-form">
  <?= csrf_field() ?>
  <div class="cols">
    <section class="box">
      <h2 class="box-title">Podstawowe</h2>
      <label class="field"><span>Nazwa</span><input name="name" value="<?= h($s['name']) ?>" required placeholder="Np. I etap – test online"></label>
      <div class="seg">
        <label><input type="radio" name="kind" value="test"<?= $s['kind'] === 'test' ? ' checked' : '' ?>><span>Etap konkursu</span></label>
        <label><input type="radio" name="kind" value="practice"<?= $s['kind'] === 'practice' ? ' checked' : '' ?>><span>Test próbny</span></label>
      </div>
      <p class="hint">Test próbny można rozwiązywać wiele razy, nie wchodzi do rankingu, a po zakończeniu drużyna widzi wynik.</p>
      <label class="field"><span>Opis dla drużyn <small>(opcjonalnie)</small></span><textarea name="description" rows="3"><?= h($s['description']) ?></textarea></label>
      <div class="two">
        <label class="field"><span>Kolejność na liście</span><input type="number" name="position" value="<?= (int)$s['position'] ?>"></label>
        <label class="field"><span>Czas na rozwiązanie (min)</span><input type="number" name="duration_min" value="<?= (int)$s['duration_min'] ?>" min="1" max="600" required></label>
      </div>
    </section>

    <section class="box">
      <h2 class="box-title">Termin i dostęp</h2>
      <div class="two">
        <label class="field"><span>Start możliwy od</span><input type="datetime-local" name="opens_at" value="<?= dt_input($s['opens_at'] ? (int)$s['opens_at'] : null) ?>"></label>
        <label class="field"><span>Start możliwy do</span><input type="datetime-local" name="closes_at" value="<?= dt_input($s['closes_at'] ? (int)$s['closes_at'] : null) ?>"></label>
      </div>
      <p class="hint">Zegar każdej drużyny liczy się od jej startu, ale test kończy się najpóźniej o godzinie zamknięcia okna. Przy I etapie 10:00–15:00 drużyna, która zacznie o 14:45, ma 15 minut.</p>
      <label class="field"><span>Kod dostępu <small>(puste = bez kodu)</small></span>
        <span class="input-btn"><input name="access_code" value="<?= h($s['access_code']) ?>" maxlength="20" autocomplete="off" class="code-input" id="access-code"><button type="button" class="btn line sm" data-gen-code="#access-code"><?= ico('dice') ?>Losuj</button></span>
      </label>
      <p class="hint">Kod przekazujesz opiekunom tuż przed testem (I etap) albo zapisujesz na tablicy w sali (finał).</p>
      <div class="seg">
        <label><input type="radio" name="access" value="all"<?= $s['access'] === 'all' ? ' checked' : '' ?>><span>Wszystkie drużyny</span></label>
        <label><input type="radio" name="access" value="list"<?= $s['access'] === 'list' ? ' checked' : '' ?>><span>Tylko z listy</span></label>
      </div>
      <details class="team-pick"<?= $s['access'] === 'list' ? ' open' : '' ?>>
        <summary>Drużyny dopuszczone do etapu (<?= count($listed) ?>)</summary>
        <p class="hint">Listę uzupełnia automatycznie przycisk „Zakwalifikuj” na stronie wyników poprzedniego etapu.</p>
        <div class="pick-list">
          <?php foreach ($teams as $t): ?>
            <label class="check"><input type="checkbox" name="teams[]" value="<?= (int)$t['id'] ?>"<?= in_array((int)$t['id'], $listed, true) ? ' checked' : '' ?>><span><?= h($t['name']) ?> <small><?= h($t['city']) ?></small></span></label>
          <?php endforeach; ?>
        </div>
      </details>
    </section>

    <section class="box">
      <h2 class="box-title">Przebieg testu</h2>
      <label class="check"><input type="checkbox" name="shuffle_questions" value="1"<?= (int)$s['shuffle_questions'] ? ' checked' : '' ?>><span>Losowa kolejność pytań dla każdej drużyny</span></label>
      <label class="check"><input type="checkbox" name="shuffle_options" value="1"<?= (int)$s['shuffle_options'] ? ' checked' : '' ?>><span>Losowa kolejność odpowiedzi</span></label>
      <label class="check"><input type="checkbox" name="show_score" value="1"<?= (int)$s['show_score'] ? ' checked' : '' ?>><span>Pokaż drużynie wynik i poprawne odpowiedzi zaraz po zakończeniu <small>(dla testu próbnego)</small></span></label>
    </section>

    <section class="box">
      <h2 class="box-title">Awans i zadania praktyczne</h2>
      <div class="two">
        <label class="field"><span>Do finału przechodzi</span><input type="number" name="qualify_count" value="<?= (int)$s['qualify_count'] ?>" min="0"></label>
        <label class="field"><span>Następny etap</span><select name="next_stage_id"><option value="">brak</option><?php foreach ($others as $o): ?><option value="<?= (int)$o['id'] ?>"<?= (int)$s['next_stage_id'] === (int)$o['id'] ? ' selected' : '' ?>><?= h($o['name']) ?></option><?php endforeach; ?></select></label>
      </div>
      <p class="hint">Regulamin §4 ust. 9: liczą się punkty, a przy równej liczbie punktów krótszy czas rozwiązywania (z dokładnością do sekundy).</p>
      <h3 class="sub">Zadania praktyczne (np. finał, część II)</h3>
      <p class="hint">Komisja wpisuje punkty za każde zadanie. Wynik etapu to suma testu i zadań.</p>
      <ol class="task-edit" id="task-list">
        <?php foreach ($tasks as $i => $t): ?>
          <li><input type="hidden" name="task[<?= $i ?>][id]" value="<?= (int)$t['id'] ?>"><input name="task[<?= $i ?>][name]" value="<?= h($t['name']) ?>" placeholder="Nazwa zadania" aria-label="Nazwa zadania"><input name="task[<?= $i ?>][max]" value="<?= h(pts($t['max_points'])) ?>" inputmode="decimal" aria-label="Maksymalnie punktów" class="pts-input"><span class="small">pkt</span><button type="button" class="btn-icon danger" data-remove-row title="Usuń zadanie"><?= ico('trash') ?></button></li>
        <?php endforeach; ?>
      </ol>
      <button type="button" class="btn line sm" id="add-task"><?= ico('plus') ?>Dodaj zadanie</button>
      <template id="task-tpl"><li><input type="hidden" name="task[__I__][id]" value="0"><input name="task[__I__][name]" placeholder="Nazwa zadania" aria-label="Nazwa zadania"><input name="task[__I__][max]" value="10" inputmode="decimal" aria-label="Maksymalnie punktów" class="pts-input"><span class="small">pkt</span><button type="button" class="btn-icon danger" data-remove-row title="Usuń zadanie"><?= ico('trash') ?></button></li></template>
    </section>
  </div>
  <div class="form-bar">
    <button class="btn cta" type="submit"><?= ico('check') ?>Zapisz etap</button>
  </div>
</form>
<?php if ($s['id'] && !$attempts): ?>
  <form method="post" action="<?= url('admin/etap/usun') ?>" class="danger-zone">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
    <button class="btn line danger sm" data-confirm="Usunąć etap „<?= h($s['name']) ?>”?"><?= ico('trash') ?>Usuń etap</button>
  </form>
<?php endif; ?>

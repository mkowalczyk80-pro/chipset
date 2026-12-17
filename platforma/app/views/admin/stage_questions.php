<?php $title = 'Pytania: ' . $s['name']; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/etapy') ?>"><?= ico('left') ?>Etapy</a></p>
    <h1>Pytania etapu „<?= h($s['name']) ?>”</h1>
    <p>Wybrano <b data-count-checked="q[]"><?= count($in) ?></b> pytań za <?= pts($max) ?> pkt. Kolejność pytań i odpowiedzi losuje się osobno dla każdej drużyny<?= (int)$s['shuffle_questions'] ? '' : ' (losowanie wyłączone w ustawieniach etapu)' ?>.</p>
    <?php if ($attempts): ?><p class="warn-line"><?= ico('alert') ?>Drużyny rozpoczęły już ten etap. Zmiany dotyczą tylko nowych podejść.</p><?php endif; ?>
  </div>
  <div class="btns"><a class="btn line" href="<?= url('admin/pytanie', ['etap' => $s['id']]) ?>"><?= ico('plus') ?>Nowe pytanie do etapu</a></div>
</div>

<details class="box random-box">
  <summary><?= ico('dice') ?><b>Wylosuj pytania z kategorii</b> <span class="small">spośród zatwierdzonych, których jeszcze nie ma w etapie</span></summary>
  <form method="post" action="<?= url('admin/etap/pytania', ['id' => $s['id']]) ?>" class="random-form">
    <?= csrf_field() ?><input type="hidden" name="action" value="random">
    <?php foreach ($cats as $c): ?>
      <label class="field"><span><?= h($c['name']) ?> <small>(dostępnych: <?= $ready[(int)$c['id']] ?? 0 ?>)</small></span><input type="number" name="n[<?= (int)$c['id'] ?>]" min="0" max="<?= $ready[(int)$c['id']] ?? 0 ?>" value="0"></label>
    <?php endforeach; ?>
    <button class="btn primary" type="submit"><?= ico('dice') ?>Wylosuj i dodaj</button>
  </form>
</details>

<form method="post" action="<?= url('admin/etap/pytania', ['id' => $s['id']]) ?>" class="pick-questions">
  <?= csrf_field() ?>
  <?php foreach ($cats + [0 => ['id' => 0, 'name' => 'Bez kategorii']] as $cid => $c): if (empty($byCat[(int)$cid])) continue; ?>
    <fieldset class="box">
      <legend class="box-title"><?= h($c['name']) ?> <small><?= count($byCat[(int)$cid]) ?></small></legend>
      <ul class="pick-q">
        <?php foreach ($byCat[(int)$cid] as $q): ?>
          <li class="status-<?= h($q['status']) ?>">
            <label class="check"><input type="checkbox" name="q[]" value="<?= (int)$q['id'] ?>"<?= isset($in[(int)$q['id']]) ? ' checked' : '' ?>>
              <span><?= h(plain_body($q['body'], 150)) ?>
                <small><?= h(QUESTION_TYPES[$q['type']]) ?>, <?= pts($q['points']) ?> pkt<?= $q['image'] || $q['opt_images'] ? ', ze zdjęciem' : '' ?><?= $q['status'] === 'draft' ? ', szkic' : '' ?></small></span>
            </label>
            <a href="<?= url('admin/pytanie/podglad', ['id' => $q['id']]) ?>" class="row-act" title="Podgląd"><?= ico('eye') ?></a>
          </li>
        <?php endforeach; ?>
      </ul>
    </fieldset>
  <?php endforeach; ?>
  <div class="form-bar sticky-bar">
    <span>Zaznaczono <b data-count-checked="q[]"><?= count($in) ?></b> pytań</span>
    <button class="btn cta" type="submit"><?= ico('check') ?>Zapisz pytania etapu</button>
  </div>
</form>

<?php $title = 'Podgląd pytania'; ?>
<div class="page-head">
  <div>
    <p class="crumbs"><a href="<?= url('admin/pytania') ?>"><?= ico('left') ?>Bank pytań</a></p>
    <h1>Podgląd jak u ucznia</h1>
    <p><?= h($cats[(int)$q['category_id']]['name'] ?? 'Bez kategorii') ?>, <?= h(QUESTION_TYPES[$q['type']]) ?>, <?= h(QUESTION_STATUS[$q['status']]) ?>. Zielone ramki oznaczają klucz odpowiedzi, którego uczeń nie widzi.</p>
  </div>
  <div class="btns"><a class="btn primary" href="<?= url('admin/pytanie', ['id' => $q['id']]) ?>"><?= ico('edit') ?>Edytuj pytanie</a></div>
</div>
<div class="preview-frame">
  <?php partial('question', ['q' => $q, 'n' => 1, 'total' => 0, 'key' => true]); ?>
</div>

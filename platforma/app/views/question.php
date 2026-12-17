<?php
/**
 * Jedno pytanie tak, jak widzi je drużyna.
 * Zmienne: $q (pytanie z opcjami w kolejności wyświetlania), $n (numer), $total, $resp (zapisana odpowiedź lub null),
 * $key (bool: pokaż poprawne odpowiedzi, podgląd komisji), $live (bool: aktywne pola testu).
 */
$key ??= false;
$live ??= false;
$resp ??= null;
$chosen = array_map('intval', (array)($resp['o'] ?? []));
$hasOptImages = (bool)array_filter($q['options'], fn ($o) => !empty($o['image']));
$hint = [
    'single' => 'Zaznacz jedną odpowiedź.',
    'multi' => 'Zaznacz wszystkie poprawne odpowiedzi.',
    'tf' => 'Zdecyduj, czy zdanie jest prawdziwe.',
    'short' => 'Wpisz krótką odpowiedź.',
][$q['type']];
$name = 'q' . (int)$q['id'];
$letters = 'ABCDEFGHIJ';
?>
<article class="q" id="pytanie-<?= (int)$n ?>" data-qid="<?= (int)$q['id'] ?>" data-type="<?= h($q['type']) ?>" data-n="<?= (int)$n ?>"<?= $live && $n > 1 ? ' hidden' : '' ?>>
  <header class="q-head">
    <span class="q-num">Pytanie <?= (int)$n ?><?php if (!empty($total)): ?> z <?= (int)$total ?><?php endif; ?></span>
    <span class="q-pts"><?= pts($q['points']) ?> pkt</span>
  </header>
  <div class="q-body"><?= fmt_body($q['body']) ?></div>
  <?php if (!empty($q['image'])): ?>
    <figure class="q-fig">
      <button type="button" class="zoom" data-zoom="<?= upload_url($q['image']) ?>" data-alt="<?= h($q['image_alt']) ?>" aria-label="Powiększ ilustrację">
        <img src="<?= upload_url($q['image']) ?>" alt="<?= h($q['image_alt']) ?>" loading="lazy">
        <span class="zoom-hint"><?= ico('expand') ?>Powiększ</span>
      </button>
    </figure>
  <?php endif; ?>
  <p class="q-hint"><?= h($hint) ?></p>
  <?php if ($q['type'] === 'short'): ?>
    <label class="short">
      <span class="visually-hidden">Odpowiedź</span>
      <input type="text" name="<?= $name ?>" value="<?= h($resp['t'] ?? '') ?>" maxlength="500" autocomplete="off" spellcheck="false" <?= $live ? '' : 'disabled' ?> placeholder="Twoja odpowiedź">
    </label>
    <?php if ($key): ?><p class="key-note"><?= ico('check') ?>Akceptowane odpowiedzi: <?= h(str_replace("\n", ', ', (string)$q['accepted'])) ?></p><?php endif; ?>
  <?php else: ?>
    <fieldset class="opts<?= $hasOptImages ? ' with-images' : '' ?><?= $q['type'] === 'tf' ? ' tf' : '' ?>">
      <legend class="visually-hidden">Odpowiedzi do pytania <?= (int)$n ?></legend>
      <?php $i = 0; foreach ($q['options'] as $oid => $o): ?>
        <label class="opt<?= $key && (int)$o['correct'] ? ' is-key' : '' ?>">
          <input type="<?= $q['type'] === 'multi' ? 'checkbox' : 'radio' ?>" name="<?= $name ?>" value="<?= (int)$oid ?>"<?= in_array((int)$oid, $chosen, true) ? ' checked' : '' ?><?= $live ? '' : ' disabled' ?>>
          <span class="opt-mark" aria-hidden="true"><?= $q['type'] === 'tf' ? ($o['body'] === 'Prawda' ? 'P' : 'F') : $letters[$i] ?? '' ?></span>
          <span class="opt-content">
            <?php if (!empty($o['image'])): ?>
              <img src="<?= upload_url($o['image']) ?>" alt="<?= h($o['image_alt'] ?: $o['body']) ?>" loading="lazy">
            <?php endif; ?>
            <?php if ($o['body'] !== '' && $o['body'] !== null): ?><span class="opt-text"><?= fmt_body($o['body']) ?></span><?php endif; ?>
          </span>
          <?php if (!empty($o['image'])): ?>
            <button type="button" class="zoom-mini" data-zoom="<?= upload_url($o['image']) ?>" data-alt="<?= h($o['image_alt'] ?: $o['body']) ?>" aria-label="Powiększ obraz odpowiedzi <?= $letters[$i] ?? '' ?>"><?= ico('expand') ?></button>
          <?php endif; ?>
          <?php if ($key && (int)$o['correct']): ?><span class="key-tag"><?= ico('check') ?>poprawna</span><?php endif; ?>
        </label>
      <?php $i++; endforeach; ?>
    </fieldset>
  <?php endif; ?>
  <?php if ($key && !empty($q['explanation'])): ?>
    <div class="note"><b>Wyjaśnienie dla komisji:</b> <?= fmt_body($q['explanation']) ?></div>
  <?php endif; ?>
</article>

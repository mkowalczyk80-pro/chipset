<?php
/** Panel drużyny: dane drużyny i lista etapów z przyciskiem rozpoczęcia testu. */
$title = 'Panel drużyny';
?>
<section class="team-hero">
  <div>
    <p class="kicker"><?= h($team['school']) ?><?= $team['city'] ? ', ' . h($team['city']) : '' ?></p>
    <h1><?= h($team['name']) ?></h1>
    <p class="members"><?= ico('users') ?><?= h(implode(' i ', array_filter([$team['member1'], $team['member2']])) ?: 'Skład drużyny uzupełni organizator.') ?></p>
  </div>
  <div class="hero-note">
    <p><b>Opiekun:</b> <?= h($team['guardian_name'] ?: '–') ?></p>
    <p class="small">Jeśli dane się nie zgadzają, opiekun pisze na <a href="mailto:konkurs@tzn.edu.pl">konkurs@tzn.edu.pl</a>.</p>
  </div>
</section>

<h2 class="section-title">Etapy konkursu</h2>
<?php if (!$items): ?>
  <div class="empty"><?= ico('clock') ?><p>Organizator nie udostępnił jeszcze żadnego testu. Zajrzyjcie tu w dniu I etapu.</p></div>
<?php endif; ?>
<div class="stage-list">
<?php foreach ($items as $it):
    $s = $it['stage'];
    $last = $it['last'];
    $running = $last && !$last['finished_at'];
    $practice = $s['kind'] === 'practice';
?>
  <article class="stage-card state-<?= h($it['state']) ?><?= $running ? ' is-running' : '' ?>">
    <div class="stage-led" aria-hidden="true"></div>
    <div class="stage-main">
      <h3><?= h($s['name']) ?><?php if ($practice): ?> <span class="tag">bez punktów do rankingu</span><?php endif; ?></h3>
      <?php if ($s['description']): ?><p><?= fmt_body($s['description']) ?></p><?php endif; ?>
      <ul class="meta-list">
        <?php if ($s['opens_at']): ?><li><?= ico('clock') ?><?= $practice ? 'Dostępny od ' . fmt_dt((int)$s['opens_at']) : 'Start między ' . fmt_dt((int)$s['opens_at']) . ' a ' . date('H:i', (int)$s['closes_at']) ?></li><?php endif; ?>
        <li><?= ico('clock') ?><?= (int)$s['duration_min'] ?> min od rozpoczęcia</li>
        <li><?= ico('question') ?><?= plural($it['questions'], 'pytanie', 'pytania', 'pytań') ?></li>
      </ul>
    </div>
    <div class="stage-act">
      <?php if (!$it['access']): ?>
        <p class="state-text">Etap tylko dla zakwalifikowanych drużyn.</p>
      <?php elseif ($running): ?>
        <a class="btn cta" href="<?= url('test', ['id' => $last['id']]) ?>"><?= ico('play') ?>Wróć do testu</a>
        <p class="state-text">Zostało <?= fmt_dur(max(0, (int)$last['deadline_at'] - time())) ?> min</p>
      <?php elseif ($last && !$practice): ?>
        <p class="state-text done"><?= ico('check') ?>Test wysłany <?= fmt_dt((int)$last['finished_at']) ?></p>
        <p class="small">Czas rozwiązywania: <?= fmt_dur(min((int)$s['duration_min'] * 60, (int)$last['finished_at'] - (int)$last['started_at'])) ?></p>
      <?php elseif ($it['state'] === 'open'): ?>
        <a class="btn cta" href="<?= url('start', ['etap' => $s['id']]) ?>"><?= ico('play') ?><?= $practice ? ($last ? 'Rozwiąż ponownie' : 'Rozwiąż test próbny') : 'Rozpocznij test' ?></a>
        <?php if ($practice && $last): ?><p class="small">Ostatni wynik: <?= pts($last['score']) ?> / <?= pts($last['max_score']) ?> pkt</p><?php endif; ?>
      <?php elseif ($it['state'] === 'soon'): ?>
        <p class="state-text">Test otworzy się <?= fmt_dt((int)$s['opens_at']) ?></p>
      <?php else: ?>
        <p class="state-text">Etap zakończony<?= $last ? '' : '. Drużyna nie przystąpiła do testu.' ?></p>
      <?php endif; ?>
    </div>
    <?php if ($it['result'] && $it['result']['place']): $r = $it['result']; ?>
      <div class="stage-result">
        <div class="big-num"><span><?= (int)$r['place'] ?>.</span><small>miejsce</small></div>
        <div class="big-num"><span><?= pts($r['total']) ?></span><small>pkt</small></div>
        <?php if ($r['time'] !== null): ?><div class="big-num"><span><?= fmt_dur($r['time']) ?></span><small>czas testu</small></div><?php endif; ?>
        <?php if ($s['next_stage_id']): ?>
          <p class="qual <?= $it['qualified'] ? 'yes' : 'no' ?>"><?= ico($it['qualified'] ? 'trophy' : 'info') ?><?= $it['qualified'] ? 'Gratulacje! Drużyna jest zakwalifikowana do finału.' : 'Tym razem bez awansu do finału. Dziękujemy za udział!' ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
</div>

<section class="howto">
  <h2 class="section-title">Zanim zaczniecie test</h2>
  <ol class="steps-mini">
    <li><b>Kod dostępu.</b> Przed startem wpiszecie kod, który poda nauczyciel w sali.</li>
    <li><b>Zegar.</b> Test trwa określoną liczbę minut od kliknięcia „Rozpocznij test” i nie da się go zatrzymać.</li>
    <li><b>Autozapis.</b> Każda odpowiedź zapisuje się od razu. Po awarii odświeżcie stronę albo zalogujcie się ponownie i wróćcie do testu.</li>
    <li><b>Uczciwość.</b> Nie przełączajcie kart ani programów. Platforma zapisuje każde wyjście z okna testu, a komisja to widzi.</li>
  </ol>
</section>

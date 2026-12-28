<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<?php
  $openReportsCount = isset($openReportsCount) ? (int) $openReportsCount : 0;
  if ($openReportsCount === 0) {
    foreach ($reports as $repRow) {
      if (($repRow['status'] ?? '') === 'open') {
        $openReportsCount++;
      }
    }
  }
  $modNotedList = $modNotedPosts ?? [];
  $allNoteTypes = View::allModNoteTypes();
  $modPage = max(1, (int) ($page ?? 1));
  $modPerPage = max(1, (int) ($perPage ?? 10));
  $reportsTotalCnt = (int) ($reportsTotal ?? count($reports));
  $hiddenTotalCnt = (int) ($hiddenPostsTotal ?? count($hiddenPosts));
  $notesTotalCnt = (int) ($modNotedTotal ?? count($modNotedList));
  $topicsTotalCnt = (int) ($recentTopicsTotal ?? count($recentTopics));
  $membersTotalCnt = (int) ($membersTotal ?? count($members));
  $logsTotalCnt = (int) ($modLogsTotal ?? count($modLogs));
  $resolvedReportsCnt = max(0, $reportsTotalCnt - $openReportsCount);
  $resolvedRatePct = $reportsTotalCnt > 0 ? (int) round(($resolvedReportsCnt / $reportsTotalCnt) * 100) : 100;
  $reportCategories = [];
  foreach ($reports as $repCatRow) {
    $catName = trim((string) ($repCatRow['category'] ?? ''));
    if ($catName !== '' && !in_array($catName, $reportCategories, true)) {
      $reportCategories[] = $catName;
    }
  }
  $modQuickMacros = [
    ['label' => 'Spam / reklama', 'note' => 'Treść narusza zakaz spamu i nieautoryzowanej reklamy.'],
    ['label' => 'Kultura wypowiedzi', 'note' => 'Prosimy o zachowanie kultury wypowiedzi zgodnej z regulaminem.'],
    ['label' => 'Zły dział', 'note' => 'Wpis niezgodny z tematyką działu — przeniesiono lub uporządkowano.'],
    ['label' => 'Wyjaśnione', 'note' => 'Zgłoszenie zweryfikowane, sprawa wyjaśniona bez naruszenia regulaminu.'],
  ];
?>
<div class="vf-modcp-shell">
<div class="vf-u-s4 vf-modcp-header">
  <div>
    <h1 class="vf-u-s473">
      <span class="vf-u-s6 vf-modtpl-head-ico" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
      </span>
      <span>Panel Moderatora (ModCP)</span>
    </h1>
    <p class="vf-u-s430 vf-muted">Zgłoszenia społeczności, kolejka moderacji, rejestr notatek, wyróżnianie i przenoszenie wątków, ostrzeżenia oraz dziennik akcji.</p>
  </div>
  <div class="vf-u-s432">
    <div class="vf-mod-health-box" title="Wskaźnik rozpatrzenia kolejki zgłoszeń">
      <div class="vf-mod-health-head">
        <span>Stan kolejki</span>
        <strong><?= $resolvedRatePct ?>% rozpatrzonych</strong>
      </div>
      <div class="vf-mod-health-track" aria-hidden="true">
        <div class="vf-mod-health-fill<?= $openReportsCount === 0 ? ' is-clear' : '' ?>" data-vf-style="width:<?= $resolvedRatePct ?>%;"></div>
      </div>
    </div>
    <?php if (!empty($currentUser) && ((int) ($currentUser['is_admin'] ?? 0) === 1 || !empty($canAccessAcp))): ?>
      <a href="/admin?tab=mod_templates" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Szablony moderacji</a>
    <?php endif; ?>
    <a href="/" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Powrót na forum</a>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <?php
    $modFlashText = match ((string) $flash) {
      'warn'         => 'Ostrzeżenie lub blokada użytkownika zostały zapisane i odnotowane w dzienniku.',
      'cleared'      => 'Ostrzeżenia zostały wyzerowane, a ewentualna blokada konta została zdjęta.',
      'report'       => 'Status zgłoszenia został zaktualizowany i zapisany w dzienniku.',
      'post'         => 'Stan wpisu w kolejce moderacji został zaktualizowany.',
      'note_cleared' => 'Notatka moderacyjna została usunięta.',
      'moved'        => 'Temat został przeniesiony do wybranego działu.',
      default        => 'Akcja moderatorska została zapisana i odnotowana w dzienniku.',
    };
  ?>
  <div class="vf-alert-success" role="status">
    <?= View::e($modFlashText) ?>
  </div>
<?php endif; ?>

<?php if (empty($isGlobalStaff)): ?>
  <section class="vf-u-s215 vf-card vf-surface-card">
    <div class="vf-card-head">Zakres Twojej moderacji kategorii (IC5)</div>
    <div class="vf-u-s13 vf-row">
      <span class="vf-muted">Posiadasz uprawnienia moderatorskie delegowane dla wybranych kategorii i działów:</span>
      <?php if (!empty($supervisedForums)): ?>
        <div class="vf-u-s8">
          <?php foreach ($supervisedForums as $sf): ?>
            <a href="/forum/<?= (int) $sf['id'] ?>-<?= View::e($sf['slug']) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
              <?= View::e($sf['name']) ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<div class="vf-kpi-grid">
  <a href="/mod?tab=reports" class="vf-u-s11 vf-kpi-card vf-surface-card vf-glow-card vf-pressable">
    <span>Otwarte zgłoszenia</span>
    <strong class="<?= $openReportsCount > 0 ? 'vf-status-danger' : 'vf-status-ok' ?>"><?= $openReportsCount ?></strong>
  </a>
  <a href="/mod?tab=queue" class="vf-u-s11 vf-kpi-card vf-surface-card vf-glow-card vf-pressable">
    <span>Ukryte posty</span>
    <strong class="<?= $hiddenTotalCnt > 0 ? 'vf-status-warn' : '' ?>"><?= $hiddenTotalCnt ?></strong>
  </a>
  <a href="/mod?tab=notes" class="vf-u-s11 vf-kpi-card vf-surface-card vf-glow-card vf-pressable">
    <span>Notatki moderacji</span>
    <strong><?= $notesTotalCnt ?></strong>
  </a>
  <a href="/mod?tab=topics" class="vf-u-s11 vf-kpi-card vf-surface-card vf-glow-card vf-pressable">
    <span>Aktywne tematy</span>
    <strong><?= $topicsTotalCnt ?></strong>
  </a>
  <a href="/mod?tab=logs" class="vf-u-s11 vf-kpi-card vf-surface-card vf-glow-card vf-pressable">
    <span>Wpisy w dzienniku</span>
    <strong><?= $logsTotalCnt ?></strong>
  </a>
</div>

<?php
  $wsDays = is_array($weeklyStats['days'] ?? null) ? $weeklyStats['days'] : [];
  $wsTotals = is_array($weeklyStats['totals'] ?? null)
    ? $weeklyStats['totals']
    : ['warnings' => 0, 'hidden_posts' => 0, 'resolved_reports' => 0];
  $wsMaxVal = 4;
  foreach ($wsDays as $dRow) {
    $wsMaxVal = max(
      $wsMaxVal,
      (int) ($dRow['warnings'] ?? 0),
      (int) ($dRow['hidden_posts'] ?? 0),
      (int) ($dRow['resolved_reports'] ?? 0)
    );
  }
  $wsCeil = (int) (ceil($wsMaxVal / 4) * 4);
  if ($wsCeil < 4) { $wsCeil = 4; }
  $svgW = 760;
  $svgH = 220;
  $padL = 40;
  $padR = 20;
  $padT = 18;
  $padB = 34;
  $plotW = $svgW - $padL - $padR;
  $plotH = $svgH - $padT - $padB;
  $dayCount = max(1, count($wsDays));
  $stepX = $dayCount > 1 ? ($plotW / ($dayCount - 1)) : 0;

  $seriesDefs = [
    'warnings' => ['label' => 'Udzielone ostrzeżenia', 'color' => '#d97706', 'total' => (int) ($wsTotals['warnings'] ?? 0)],
    'hidden_posts' => ['label' => 'Ukryte posty', 'color' => '#dc2626', 'total' => (int) ($wsTotals['hidden_posts'] ?? 0)],
    'resolved_reports' => ['label' => 'Rozpatrzone zgłoszenia', 'color' => '#2563eb', 'total' => (int) ($wsTotals['resolved_reports'] ?? 0)],
  ];
  $seriesPoints = [];
  foreach (array_keys($seriesDefs) as $sKey) {
    $pts = [];
    foreach ($wsDays as $i => $dRow) {
      $val = (int) ($dRow[$sKey] ?? 0);
      $x = round($padL + ($i * $stepX), 1);
      $y = round($padT + $plotH - (($val / $wsCeil) * $plotH), 1);
      $pts[] = ['x' => $x, 'y' => $y, 'val' => $val, 'label' => (string) ($dRow['label'] ?? ''), 'full' => (string) ($dRow['full_date'] ?? '')];
    }
    $seriesPoints[$sKey] = $pts;
  }
?>
<?php if ($wsDays !== []): ?>
  <section class="vf-card vf-surface-card vf-mod-chart-card" data-vf-mod-chart>
    <div class="vf-mod-chart-head">
      <div>
        <h2 class="vf-u-s474">Tygodniowe statystyki moderacyjne (ostatnie 7 dni)</h2>
        <p class="vf-u-s358 vf-muted">Zestawienie udzielonych ostrzeżeń, ukrytych postów oraz rozpatrzonych zgłoszeń dzień po dniu.</p>
      </div>
      <div class="vf-mod-chart-toggles" role="group" aria-label="Przełącz serie wykresu">
        <?php foreach ($seriesDefs as $sKey => $sMeta): ?>
          <button
            type="button"
            class="vf-mod-chart-toggle is-active"
            data-vf-chart-toggle="<?= View::e($sKey) ?>"
            data-vf-style="--series-color:<?= View::e($sMeta['color']) ?>;"
            aria-pressed="true"
          >
            <span class="vf-mod-chart-swatch" aria-hidden="true"></span>
            <span><?= View::e($sMeta['label']) ?></span>
            <strong class="vf-tabular"><?= (int) $sMeta['total'] ?></strong>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="vf-mod-chart-canvas">
      <svg viewBox="0 0 <?= $svgW ?> <?= $svgH ?>" class="vf-mod-chart-svg" role="img" aria-label="Wykres liniowy tygodniowych statystyk moderacyjnych">
        <?php for ($g = 0; $g <= 4; $g++):
          $gy = round($padT + ($plotH * $g / 4), 1);
          $gVal = (int) round($wsCeil - ($wsCeil * $g / 4));
        ?>
          <line x1="<?= $padL ?>" y1="<?= $gy ?>" x2="<?= $svgW - $padR ?>" y2="<?= $gy ?>" class="vf-chart-grid-line" />
          <text x="<?= $padL - 8 ?>" y="<?= $gy + 4 ?>" text-anchor="end" class="vf-chart-axis-text"><?= $gVal ?></text>
        <?php endfor; ?>

        <?php foreach ($wsDays as $i => $dRow):
          $lx = round($padL + ($i * $stepX), 1);
        ?>
          <text x="<?= $lx ?>" y="<?= $svgH - 10 ?>" text-anchor="middle" class="vf-chart-axis-text"><?= View::e((string) ($dRow['label'] ?? '')) ?></text>
        <?php endforeach; ?>

        <?php foreach ($seriesDefs as $sKey => $sMeta):
          $pts = $seriesPoints[$sKey];
          $polyStr = implode(' ', array_map(static fn (array $p): string => $p['x'] . ',' . $p['y'], $pts));
        ?>
          <g data-vf-chart-series="<?= View::e($sKey) ?>">
            <polyline
              fill="none"
              stroke="<?= View::e($sMeta['color']) ?>"
              stroke-width="2.5"
              stroke-linecap="round"
              stroke-linejoin="round"
              points="<?= View::e($polyStr) ?>"
            />
            <?php foreach ($pts as $idx => $pt): ?>
              <circle
                cx="<?= $pt['x'] ?>"
                cy="<?= $pt['y'] ?>"
                r="4.2"
                fill="<?= View::e($sMeta['color']) ?>"
                stroke="var(--surface)"
                stroke-width="2"
                class="vf-chart-dot"
                data-vf-chart-day="<?= (int) $idx ?>"
              >
                <title><?= View::e($pt['full'] . ' · ' . $sMeta['label'] . ': ' . $pt['val']) ?></title>
              </circle>
            <?php endforeach; ?>
          </g>
        <?php endforeach; ?>
      </svg>

      <div class="vf-mod-chart-tooltip" data-vf-chart-tooltip hidden></div>
      <script type="application/json" data-vf-chart-days><?= json_encode($wsDays, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]' ?></script>
    </div>
  </section>
<?php endif; ?>

<section class="vf-card vf-surface-card">
  <nav class="vf-tabs" aria-label="Zakładki Panelu Moderatora">
    <?php
    $tabs = [
      'reports'  => ['label' => 'Zgłoszenia (' . $openReportsCount . ')', 'svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/></svg>'],
      'queue'    => ['label' => 'Ukryte posty (' . $hiddenTotalCnt . ')', 'svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>'],
      'notes'    => ['label' => 'Notatki (' . $notesTotalCnt . ')', 'svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>'],
      'topics'   => ['label' => 'Tematy (Zarządzanie)', 'svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'],
      'warnings' => ['label' => 'Ostrzeżenia i Bany', 'svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>'],
      'logs'     => ['label' => 'Dziennik Moderacji', 'svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 21h12a2 2 0 0 0 2-2v-2H10v2a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v3h4"/><path d="M19 17V5a2 2 0 0 0-2-2H4"/></svg>'],
    ];
    foreach ($tabs as $key => $meta):
    ?>
      <a href="/mod?tab=<?= $key ?>" class="vf-u-s39 vf-tab vf-pressable<?= $tab === $key ? ' is-active' : '' ?>">
        <?= $meta['svg'] ?>
        <span><?= View::e($meta['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>

  <?php if ($tab === 'reports'): ?>
    <div class="vf-u-s12 vf-card-head vf-modcp-card-head">
      <span>Zgłoszenia postów (<?= $reportsTotalCnt ?>)</span>
      <div class="vf-u-s225 vf-modcp-filter-bar">
        <?php if (count($reportCategories) > 1): ?>
          <select class="vf-select vf-modcp-ctrl vf-modcp-select" data-vf-mod-cat-filter="mod-reports" aria-label="Filtruj kategorię zgłoszeń">
            <option value="all">Wszystkie kategorie</option>
            <?php foreach ($reportCategories as $rc): ?>
              <option value="<?= View::e(mb_strtolower($rc)) ?>"><?= View::e($rc) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <input type="search" class="vf-input vf-modcp-ctrl vf-modcp-search" data-vf-filter-input="mod-reports" placeholder="Filtruj zgłoszenia...">
      </div>
    </div>
    <?php if (empty($reports)): ?>
      <div class="vf-row"><span class="vf-muted">Brak zgłoszeń w kolejce.</span></div>
    <?php endif; ?>
    <div data-vf-filter-list="mod-reports">
    <?php foreach ($reports as $rep): ?>
      <div
        class="vf-u-s477 vf-row"
       
        data-vf-filter-item="<?= View::e(mb_strtolower(($rep['topic_title'] ?? '') . ' ' . ($rep['category'] ?? '') . ' ' . ($rep['reason'] ?? '') . ' ' . ($rep['reporter_name'] ?? '') . ' ' . ($rep['post_author_name'] ?? ''))) ?>"
        data-vf-report-cat="<?= View::e(mb_strtolower(trim((string) ($rep['category'] ?? '')))) ?>"
      >
        <div class="vf-u-s478">
          <div class="vf-u-s76">
            <a href="/topic/<?= (int) $rep['topic_id'] ?>-<?= View::e($rep['topic_slug']) ?>#post-<?= (int) $rep['post_id'] ?>">
              <?= View::e($rep['topic_title']) ?> (Post #<?= (int) $rep['post_id'] ?>)
            </a>
          </div>
          <div class="vf-u-s372 vf-muted">
            Kategoria: <strong><?= View::e($rep['category']) ?></strong> · Zgłosił(a):
            <?= View::formatUsername((string) $rep['reporter_name'], $rep['reporter_color'] ?? null, $rep['reporter_prefix'] ?? null, $rep['reporter_suffix'] ?? null, $rep['reporter_group'] ?? null) ?>
            · <?= date('d.m.Y H:i', (int) $rep['created_at']) ?> ·
            Status: <span class="<?= $rep['status'] === 'open' ? 'vf-status-danger' : 'vf-status-ok' ?>"><?= View::e($rep['status']) ?></span>
          </div>
          <div class="vf-u-s479">Powód: <?= View::e($rep['reason']) ?></div>
          <div class="vf-u-s480 vf-subbox vf-muted">
            Autor posta: <?= View::formatUsername((string) $rep['post_author_name'], $rep['post_author_color'] ?? null, $rep['post_author_prefix'] ?? null, $rep['post_author_suffix'] ?? null, $rep['post_author_group'] ?? null) ?> — <?= View::e(mb_strimwidth(strip_tags((string) $rep['post_html']), 0, 180, '...')) ?>
          </div>
        </div>
        <?php if ($rep['status'] === 'open'): ?>
          <form method="post" action="/mod/report/handle" class="vf-u-s481 vf-modcp-decision-form">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="report_id" value="<?= (int) $rep['id'] ?>">
            <div class="vf-mod-macros" aria-label="Szybkie szablony powodów">
              <?php foreach ($modQuickMacros as $macro): ?>
                <button type="button" class="vf-mod-macro-btn" data-vf-mod-macro="<?= View::e($macro['note']) ?>">
                  <?= View::e($macro['label']) ?>
                </button>
              <?php endforeach; ?>
            </div>
            <textarea name="note" rows="2" class="vf-textarea vf-modcp-textarea" placeholder="Notatka moderatorska / powód decyzji..."></textarea>
            <div class="vf-modcp-note-row">
              <select name="mod_note_type" class="vf-select vf-modcp-ctrl" aria-label="Typ notatki moderacyjnej">
                <?php foreach ($allNoteTypes as $ntKey => $ntMeta): ?>
                  <option value="<?= View::e($ntKey) ?>"<?= $ntKey === 'warning' ? ' selected' : '' ?>>Typ: <?= View::e($ntMeta['short']) ?></option>
                <?php endforeach; ?>
              </select>
              <button type="submit" name="decision" value="resolve_note" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Rozwiąż + notatka</button>
            </div>
            <div class="vf-modcp-decision-btns">
              <button type="submit" name="decision" value="resolve_hide" class="vf-btn vf-btn-sm vf-btn-danger-solid vf-pressable">Rozwiąż i ukryj</button>
              <button type="submit" name="decision" value="resolve_warn" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable">Ostrzeżenie (+1)</button>
              <button type="submit" name="decision" value="resolve" class="vf-btn vf-btn-sm vf-btn-primary vf-pressable">Rozwiąż</button>
              <button type="submit" name="decision" value="dismiss" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Odrzuć</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    </div>
    <?= View::renderPagination($modPage, $reportsTotalCnt, $modPerPage, '/mod?tab=reports', 'zgłoszeń') ?>

  <?php elseif ($tab === 'queue'): ?>
    <div class="vf-card-head">Ukryte posty oczekujące na decyzję (<?= $hiddenTotalCnt ?>)</div>
    <?php if (empty($hiddenPosts)): ?>
      <div class="vf-row"><span class="vf-muted">Kolejka ukrytych postów jest pusta.</span></div>
    <?php endif; ?>
    <?php foreach ($hiddenPosts as $hp): ?>
      <div class="vf-u-s69 vf-row">
        <div class="vf-u-s192">
          <div class="vf-u-s76"><?= View::e($hp['topic_title']) ?> (Post #<?= (int) $hp['id'] ?>)</div>
          <div class="vf-muted">
            Autor: <?= View::formatUsername((string) $hp['author_name'], $hp['author_group_color'] ?? null, $hp['author_group_prefix'] ?? null, $hp['author_group_suffix'] ?? null, $hp['author_group_name'] ?? null) ?>
            · <?= date('d.m.Y H:i', (int) $hp['created_at']) ?>
          </div>
          <div class="vf-u-s484"><?= View::e(mb_strimwidth(strip_tags((string) $hp['content_html']), 0, 220, '...')) ?></div>
        </div>
        <div class="vf-modcp-row-actions">
          <form method="post" action="/mod/post/toggle-approve" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="post_id" value="<?= (int) $hp['id'] ?>">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-primary vf-pressable">Przywróć</button>
          </form>
          <form method="post" action="/mod/post/toggle-approve" data-vf-confirm-delete class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="post_id" value="<?= (int) $hp['id'] ?>">
            <input type="hidden" name="action" value="delete">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable" data-confirm-label="Potwierdź trwałe usunięcie">Usuń trwale</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?= View::renderPagination($modPage, $hiddenTotalCnt, $modPerPage, '/mod?tab=queue', 'ukrytych postów') ?>

  <?php elseif ($tab === 'notes'): ?>
    <div class="vf-u-s12 vf-card-head vf-modcp-card-head">
      <span>Aktywne notatki moderacyjne w postach (<?= $notesTotalCnt ?>)</span>
      <input type="search" class="vf-input vf-modcp-ctrl vf-modcp-search" data-vf-filter-input="mod-notes" placeholder="Filtruj wg treści, typu lub autora...">
    </div>
    <?php if (empty($modNotedList)): ?>
      <div class="vf-row"><span class="vf-muted">Żaden post w Twoich działach nie ma obecnie przypisanej notatki moderacyjnej.</span></div>
    <?php else: ?>
      <div data-vf-filter-list="mod-notes">
      <?php foreach ($modNotedList as $np): ?>
        <?php $nMeta = View::modNoteMeta($np['mod_note_type'] ?? 'warning'); ?>
        <div class="vf-u-s477 vf-row" data-vf-filter-item="<?= View::e(mb_strtolower($nMeta['short'] . ' ' . $nMeta['type'] . ' ' . ($np['topic_title'] ?? '') . ' ' . ($np['mod_note'] ?? '') . ' ' . ($np['mod_note_author'] ?? '') . ' ' . ($np['author_name'] ?? ''))) ?>">
          <div class="vf-u-s478">
            <div class="vf-u-s76">
              <a href="/topic/<?= (int) $np['topic_id'] ?>-<?= View::e($np['topic_slug']) ?>#post-<?= (int) $np['id'] ?>">
                <?= View::e($np['topic_title']) ?> (Post #<?= (int) $np['id'] ?>)
              </a>
            </div>
            <div class="vf-u-s375 vf-muted">
              Dział: <?= View::e($np['forum_name']) ?> · Autor posta:
              <?= View::formatUsername((string) $np['author_name'], $np['author_group_color'] ?? null, $np['author_group_prefix'] ?? null, $np['author_group_suffix'] ?? null, $np['author_group_name'] ?? null) ?>
            </div>
            <div class="vf-u-s480 vf-mod-note is-<?= View::e($nMeta['type']) ?>">
              <div class="vf-mod-note-head">
                <span class="vf-mod-note-title"><?= $nMeta['icon_svg'] ?><span><?= View::e($nMeta['label']) ?></span></span>
                <span class="vf-mod-note-meta">
                  <?= View::e((string) ($np['mod_note_author'] ?? 'Moderator')) ?>
                  <?php if (!empty($np['mod_note_at'])): ?>
                    · <?= View::e(View::formatRelativeTime((int) $np['mod_note_at'])) ?>
                  <?php endif; ?>
                </span>
              </div>
              <div class="vf-mod-note-body"><?= nl2br(View::e((string) $np['mod_note'])) ?></div>
            </div>
          </div>
          <div class="vf-modcp-row-actions">
            <a href="/topic/<?= (int) $np['topic_id'] ?>-<?= View::e($np['topic_slug']) ?>#post-<?= (int) $np['id'] ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Przejdź do posta</a>
            <form method="post" action="/mod/post/clear-note" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="post_id" value="<?= (int) $np['id'] ?>">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable">Usuń notatkę</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
      </div>
      <?= View::renderPagination($modPage, $notesTotalCnt, $modPerPage, '/mod?tab=notes', 'notatek') ?>
    <?php endif; ?>

  <?php elseif ($tab === 'topics'): ?>
    <div class="vf-u-s12 vf-card-head vf-modcp-card-head">
      <span>Szybkie zarządzanie, wyróżnianie i przenoszenie tematów między działami</span>
      <input type="search" class="vf-input vf-modcp-ctrl vf-modcp-search" data-vf-filter-input="mod-topics" placeholder="Filtruj tematy na żywo...">
    </div>
    <div data-vf-filter-list="mod-topics">
    <?php foreach ($recentTopics as $t): ?>
      <?php
        $tid = (int) $t['id'];
        $tPinned = (int) ($t['is_pinned'] ?? 0) === 1;
        $tFeatured = (int) ($t['is_featured'] ?? 0) === 1;
        $tLocked = (int) ($t['is_locked'] ?? 0) === 1;
      ?>
      <div class="vf-u-s53 vf-row" data-vf-filter-item="<?= View::e(mb_strtolower($t['title'] . ' ' . $t['forum_name'] . ' ' . $t['author_name'])) ?>">
        <div class="vf-u-s192">
          <div class="vf-mod-topic-title-line">
            <?php if ($tPinned): ?><span class="vf-status-icon-badge is-pinned" title="Temat przypięty" aria-label="Temat przypięty"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg></span><?php endif; ?>
            <?php if ($tFeatured): ?><span class="vf-status-icon-badge is-featured" title="Temat wyróżniony" aria-label="Temat wyróżniony"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span><?php endif; ?>
            <?php if ($tLocked): ?><span class="vf-status-icon-badge is-locked" title="Temat zamknięty" aria-label="Temat zamknięty"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span><?php endif; ?>
            <a href="/topic/<?= $tid ?>-<?= View::e($t['slug']) ?>" class="vf-u-s180"><?= View::e($t['title']) ?></a>
          </div>
          <div class="vf-muted">
            Dział: <?= View::e($t['forum_name']) ?> · Autor:
            <?= View::formatUsername((string) $t['author_name'], $t['author_group_color'] ?? null, $t['author_group_prefix'] ?? null, $t['author_group_suffix'] ?? null, $t['author_group_name'] ?? null) ?>
          </div>
        </div>
        <div class="vf-modcp-topic-actions">
          <div class="vf-modcp-topic-toggles">
            <a href="/topic/<?= $tid ?>-<?= View::e($t['slug']) ?>#modtpl" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" title="Otwórz temat z otwartym panelem szablonów moderacji">Szablony</a>
            <form method="post" action="/topic/<?= $tid ?>/pin" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="redirect" value="/mod?tab=topics">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable<?= $tPinned ? ' vf-modcp-btn-active' : '' ?>"><?= $tPinned ? 'Odepnij' : 'Przypnij' ?></button>
            </form>
            <form method="post" action="/topic/<?= $tid ?>/feature" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="redirect" value="/mod?tab=topics">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable<?= $tFeatured ? ' vf-modcp-btn-warn' : '' ?>"><?= $tFeatured ? 'Cofnij wyróżn.' : 'Wyróżnij' ?></button>
            </form>
            <form method="post" action="/topic/<?= $tid ?>/lock" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="redirect" value="/mod?tab=topics">
              <button type="submit" class="vf-btn vf-btn-sm <?= $tLocked ? 'vf-btn-danger' : 'vf-btn-secondary' ?> vf-pressable"><?= $tLocked ? 'Otwórz' : 'Zamknij' ?></button>
            </form>
          </div>
          <?php
            $modForumsById = [];
            foreach ($forums as $mfRow) {
              $modForumsById[(int) $mfRow['id']] = $mfRow;
            }
            $modMoveGroups = [];
            foreach ($forums as $mfRow) {
              if ((int) $mfRow['is_category'] === 1 || trim((string) ($mfRow['redirect_url'] ?? '')) !== '') {
                continue;
              }
              $catLbl = 'Działy główne';
              $pidCur = !empty($mfRow['parent_id']) ? (int) $mfRow['parent_id'] : 0;
              if ($pidCur > 0 && isset($modForumsById[$pidCur])) {
                $catLbl = (string) ($modForumsById[$pidCur]['name'] ?? 'Działy główne');
              }
              $modMoveGroups[$catLbl][] = $mfRow;
            }
          ?>
          <form method="post" action="/mod/topic/move" class="vf-mod-move-inline vf-modcp-move-form">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="topic_id" value="<?= $tid ?>">
            <select name="target_forum_id" class="vf-select vf-modcp-ctrl vf-modcp-move-select" aria-label="Wybierz dział docelowy">
              <?php foreach ($modMoveGroups as $gName => $gForums): ?>
                <optgroup label="<?= View::e($gName) ?>">
                  <?php foreach ($gForums as $f): ?>
                    <option value="<?= (int) $f['id'] ?>" <?= (int) $f['id'] === (int) $t['forum_id'] ? 'selected' : '' ?>>
                      <?= View::e($f['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-primary vf-pressable">Przenieś</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
    <?= View::renderPagination($modPage, $topicsTotalCnt, $modPerPage, '/mod?tab=topics', 'tematów') ?>

  <?php elseif ($tab === 'warnings'): ?>
    <?php
      $curSanctionFilter = (string) ($sanctionFilter ?? 'all');
      $allMembersTotalCnt = (int) ($membersAllTotal ?? $membersTotalCnt);
      $bannedCnt = (int) ($bannedMembersCount ?? 0);
      $warnedCnt = (int) ($warnedMembersCount ?? 0);
      $sanctionBaseUrl = '/mod?tab=warnings' . ($curSanctionFilter !== 'all' ? '&status=' . urlencode($curSanctionFilter) : '');
    ?>
    <div class="vf-card-head vf-card-head-flex vf-mod-warn-head">
      <span class="vf-head-icon-title">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
        <span>Nadaj ostrzeżenie lub zablokuj użytkownika</span>
      </span>
      <span class="vf-muted vf-mod-warn-sub">Każda decyzja jest zapisywana w dzienniku i wysyła powiadomienie użytkownikowi</span>
    </div>

    <form method="post" action="/mod/member/warn" data-vf-warn-form class="vf-mod-warn-form">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">

      <div class="vf-mod-preset-panel">
        <span class="vf-mod-preset-label">Szybkie szablony decyzji</span>
        <div class="vf-mod-preset-row">
          <button type="button" class="vf-mod-preset-btn" data-vf-warn-preset data-warn-pts="1" data-warn-ban="0" data-warn-hours="0" data-warn-reason="Spam / pisanie poza tematem wątku.">+1 pkt · Spam / Off-topic</button>
          <button type="button" class="vf-mod-preset-btn" data-vf-warn-preset data-warn-pts="2" data-warn-ban="0" data-warn-hours="0" data-warn-reason="Naruszenie kultury wypowiedzi lub zaczepki wobec użytkowników.">+2 pkt · Kultura wypowiedzi</button>
          <button type="button" class="vf-mod-preset-btn is-danger" data-vf-warn-preset data-warn-pts="3" data-warn-ban="1" data-warn-hours="24" data-warn-reason="Powtarzające się łamanie regulaminu forum (blokada 24h).">+3 pkt + Ban 24h</button>
          <button type="button" class="vf-mod-preset-btn is-danger" data-vf-warn-preset data-warn-pts="5" data-warn-ban="1" data-warn-hours="168" data-warn-reason="Poważne naruszenie regulaminu społeczności (blokada 7 dni).">+5 pkt + Ban 7 dni</button>
        </div>
      </div>

      <div class="vf-mod-warn-grid">
        <div class="vf-mod-warn-field vf-mod-warn-span-2">
          <label class="vf-mod-field-label">Wybierz użytkownika</label>
          <span class="vf-mod-field-hint">Wpisz pierwsze litery nicku (jak w @mention), aby wskazać konto do ostrzeżenia lub blokady.</span>
          <?= View::renderMemberPicker('member_id', [
            'required'       => true,
            'include_banned' => true,
            'show_warnings'  => true,
            'exclude_id'     => (int) ($currentUser['id'] ?? 0),
            'placeholder'    => 'Wpisz pierwsze litery nicku użytkownika…',
          ]) ?>
        </div>

        <div class="vf-mod-warn-field">
          <label class="vf-mod-field-label" for="vf-mod-warn-points">Punkty ostrzeżeń (0–10)</label>
          <span class="vf-mod-field-hint">Dodawane do aktualnej puli konta. Wpisz 0, jeśli nakładasz wyłącznie blokadę.</span>
          <input id="vf-mod-warn-points" type="number" name="points" min="0" max="10" value="1" class="vf-input" placeholder="np. 1">
        </div>

        <div class="vf-mod-warn-field">
          <label class="vf-mod-field-label" for="vf-mod-ban-hours">Czas blokady w godzinach (ban_hours)</label>
          <span class="vf-mod-field-hint">Działa po zaznaczeniu blokady konta. 0 = blokada bezterminowa (maks. 8760 godz. = 1 rok).</span>
          <input id="vf-mod-ban-hours" type="number" name="ban_hours" min="0" max="8760" value="0" class="vf-input" placeholder="0 = bezterminowy">
          <div class="vf-mod-dur-pills">
            <button type="button" class="vf-mod-dur-pill" data-vf-ban-dur="24">24h</button>
            <button type="button" class="vf-mod-dur-pill" data-vf-ban-dur="72">3 dni</button>
            <button type="button" class="vf-mod-dur-pill" data-vf-ban-dur="168">7 dni</button>
            <button type="button" class="vf-mod-dur-pill" data-vf-ban-dur="720">30 dni</button>
            <button type="button" class="vf-mod-dur-pill" data-vf-ban-dur="0">Bezterminowy</button>
          </div>
        </div>

        <div class="vf-mod-warn-field vf-mod-warn-span-2">
          <label class="vf-mod-field-label" for="vf-mod-warn-reason">Powód ostrzeżenia lub blokady</label>
          <span class="vf-mod-field-hint">Widoczny dla użytkownika w powiadomieniu oraz na liście sankcji w ModCP.</span>
          <textarea id="vf-mod-warn-reason" name="reason" rows="2" maxlength="255" class="vf-textarea vf-modcp-textarea" placeholder="Opisz krótko powód nałożenia ostrzeżenia lub blokady..." required></textarea>
        </div>
      </div>

      <div class="vf-mod-warn-footer">
        <label class="vf-mod-ban-toggle">
          <input type="checkbox" name="apply_ban" value="1">
          <span class="vf-mod-ban-toggle-body">
            <strong>Nałóż blokadę konta (Ban)</strong>
            <span>Zablokuje logowanie i pisanie na forum zgodnie z podanym czasem blokady powyżej.</span>
          </span>
        </label>
        <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger-solid vf-btn-glow vf-glow-rose vf-pressable vf-mod-warn-submit">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <span>Zastosuj decyzję</span>
        </button>
      </div>
    </form>

    <div class="vf-card-head vf-card-head-flex vf-mod-sanctions-head">
      <div class="vf-mod-sanctions-title">
        <span class="vf-head-icon-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m17 11 2 2 4-4"/></svg>
          <span>Stan ostrzeżeń i blokad użytkowników</span>
        </span>
        <div class="vf-mod-sanctions-filters" role="navigation" aria-label="Filtruj sankcje">
          <a href="/mod?tab=warnings" class="vf-mod-sfilter-pill<?= $curSanctionFilter === 'all' ? ' is-active' : '' ?>">Wszyscy <span><?= $allMembersTotalCnt ?></span></a>
          <a href="/mod?tab=warnings&amp;status=banned" class="vf-mod-sfilter-pill is-danger<?= $curSanctionFilter === 'banned' ? ' is-active' : '' ?>">Zbanowani <span><?= $bannedCnt ?></span></a>
          <a href="/mod?tab=warnings&amp;status=warned" class="vf-mod-sfilter-pill is-warn<?= $curSanctionFilter === 'warned' ? ' is-active' : '' ?>">Z ostrzeżeniami <span><?= $warnedCnt ?></span></a>
        </div>
      </div>
      <input type="search" class="vf-input vf-modcp-ctrl vf-modcp-search vf-mod-sanctions-search" data-vf-filter-input="mod-members" placeholder="Filtruj użytkowników na liście...">
    </div>

    <div class="vf-mod-sanctions-list" data-vf-filter-list="mod-members">
    <?php if (empty($members)): ?>
      <div class="vf-mod-sanctions-empty">
        <span class="vf-muted">Brak użytkowników spełniających wybrane kryterium.</span>
      </div>
    <?php endif; ?>
    <?php foreach ($members as $m): ?>
      <?php
        $mid = (int) $m['id'];
        $mSlug = (string) ($m['slug'] ?? 'profil');
        $mName = (string) ($m['username'] ?? ('Użytkownik #' . $mid));
        $mGroup = (string) ($m['group_name'] ?? 'Użytkownik');
        $mColor = (string) ($m['color_hex'] ?? '');
        $mAv = View::safeMediaUrl($m['avatar_url'] ?? null);
        $mAvStyle = View::avatarBgStyle($mAv, $mColor !== '' ? $mColor : null, $mName);
        $mInit = View::avatarInitial($mName);
        $warnPts = max(0, min(10, (int) ($m['warning_points'] ?? 0)));
        $warnPct = $warnPts * 10;
        $warnTone = $warnPts >= 5 ? 'is-danger' : ($warnPts > 0 ? 'is-warn' : 'is-clean');
        $isBanned = (int) ($m['is_banned'] ?? 0) === 1;
        $bannedUntilTs = (int) ($m['banned_until'] ?? 0);
        $banReasonTxt = trim((string) ($m['ban_reason'] ?? ''));
        $banBadgeText = $isBanned
          ? ($bannedUntilTs > time() ? ('Ban do ' . date('d.m.Y H:i', $bannedUntilTs)) : 'Ban bezterminowy')
          : ($warnPts > 0 ? 'Ostrzeżony' : 'Aktywne');
      ?>
      <div class="vf-mod-sanction-row<?= $isBanned ? ' is-banned' : ($warnPts > 0 ? ' is-warned' : '') ?>" data-vf-filter-item="<?= View::e(mb_strtolower($mName . ' ' . $mGroup . ' ' . $banReasonTxt)) ?>">
        <div class="vf-mod-sanction-user">
          <a href="/member/<?= $mid ?>-<?= View::e($mSlug) ?>" class="vf-avatar vf-mod-sanction-ava"<?= $mAvStyle !== '' ? ' data-vf-style="' . View::e($mAvStyle) . '"' : '' ?>>
            <?php if ($mAv): ?>
              <img src="<?= View::e($mAv) ?>" alt="<?= View::e($mName) ?>" loading="lazy" decoding="async">
            <?php else: ?>
              <?= View::e($mInit) ?>
            <?php endif; ?>
          </a>
          <div class="vf-mod-sanction-ident">
            <div class="vf-mod-sanction-name-line">
              <a href="/member/<?= $mid ?>-<?= View::e($mSlug) ?>" class="vf-mod-sanction-link">
                <?= View::formatUsername($mName, $m['color_hex'] ?? null, $m['group_prefix'] ?? null, $m['group_suffix'] ?? null, $mGroup) ?>
              </a>
              <span class="vf-mod-sanction-group"><?= View::e($mGroup) ?></span>
            </div>
            <?php if ($banReasonTxt !== ''): ?>
              <div class="vf-mod-sanction-reason" title="<?= View::e($banReasonTxt) ?>">
                <span>Powód:</span> <?= View::e($banReasonTxt) ?>
              </div>
            <?php else: ?>
              <div class="vf-mod-sanction-meta vf-muted">
                ID #<?= $mid ?> · Posty: <?= (int) ($m['posts_count'] ?? 0) ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="vf-mod-sanction-meter" title="Punkty ostrzeżeń: <?= $warnPts ?> z 10">
          <div class="vf-mod-sanction-meter-head">
            <span>Ostrzeżenia</span>
            <strong class="<?= $warnTone ?>"><?= $warnPts ?>/10 pkt</strong>
          </div>
          <div class="vf-mod-sanction-track" aria-hidden="true">
            <span class="vf-mod-sanction-fill <?= $warnTone ?>" data-vf-style="width:<?= $warnPct ?>%;"></span>
          </div>
        </div>

        <div class="vf-mod-sanction-actions">
          <span class="vf-mod-sanction-status <?= $isBanned ? 'is-banned' : ($warnPts > 0 ? 'is-warned' : 'is-ok') ?>">
            <i aria-hidden="true"></i>
            <span><?= View::e($banBadgeText) ?></span>
          </span>
          <a href="/member/<?= $mid ?>-<?= View::e($mSlug) ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Profil</a>
          <?php if ($warnPts > 0 || $isBanned): ?>
            <form method="post" action="/mod/member/clear-sanctions" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="member_id" value="<?= $mid ?>">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-mod-clear-btn">Cofnij / wyzeruj</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    </div>
    <?= View::renderPagination($modPage, $membersTotalCnt, $modPerPage, $sanctionBaseUrl, 'użytkowników') ?>

  <?php elseif ($tab === 'logs'): ?>
    <div class="vf-u-s12 vf-card-head vf-modcp-card-head">
      <span>Dziennik akcji moderatorskich (<?= $logsTotalCnt ?>)</span>
      <input type="search" class="vf-input vf-modcp-ctrl vf-modcp-search" data-vf-filter-input="mod-logs" placeholder="Szukaj w dzienniku...">
    </div>
    <?php if (empty($modLogs)): ?>
      <div class="vf-row"><span class="vf-muted">Brak zapisanych akcji w dzienniku.</span></div>
    <?php endif; ?>
    <div data-vf-filter-list="mod-logs">
    <?php foreach ($modLogs as $log): ?>
      <div class="vf-u-s13 vf-row" data-vf-filter-item="<?= View::e(mb_strtolower(($log['moderator_name'] ?? '') . ' ' . ($log['action'] ?? '') . ' ' . ($log['details'] ?? ''))) ?>">
        <div>
          <?= View::formatUsername((string) $log['moderator_name'], $log['moderator_color'] ?? null, $log['moderator_prefix'] ?? null, $log['moderator_suffix'] ?? null, $log['moderator_group'] ?? null) ?>
          · <span class="vf-u-s494 vf-muted"><?= View::e($log['action']) ?></span>
          <div class="vf-muted"><?= View::e($log['details']) ?></div>
        </div>
        <div class="vf-u-s355 vf-muted"><?= date('d.m.Y H:i', (int) $log['created_at']) ?></div>
      </div>
    <?php endforeach; ?>
    </div>
    <?= View::renderPagination($modPage, $logsTotalCnt, $modPerPage, '/mod?tab=logs', 'wpisów') ?>
  <?php endif; ?>
</section>
</div>

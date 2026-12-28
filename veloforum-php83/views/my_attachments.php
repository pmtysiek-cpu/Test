<?php

declare(strict_types=1);

use VeloForum\Core\Csrf;
use VeloForum\Core\View;

$items = is_array($attachments ?? null) ? $attachments : [];
$st = is_array($stats ?? null) ? $stats : [
    'total_count'     => 0,
    'images_count'    => 0,
    'files_count'     => 0,
    'total_bytes'     => 0,
    'total_downloads' => 0,
];
$quota = max(1, (int) ($quotaBytes ?? (50 * 1024 * 1024)));
$usedBytes = (int) ($st['total_bytes'] ?? 0);
$usedPct = min(100, (int) round(($usedBytes / $quota) * 100));
$quotaTone = $usedPct >= 85 ? 'is-danger' : ($usedPct >= 65 ? 'is-warn' : 'is-ok');

$curType = (string) ($filterType ?? 'all');
$curSort = (string) ($sortBy ?? 'newest');
$curQuery = (string) ($searchQuery ?? '');
$delCount = (int) ($deletedCount ?? 0);

$formatBytes = static function (int $bytes): string {
    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 2, ',', ' ') . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1, ',', ' ') . ' KB';
    }
    return $bytes . ' B';
};

$extLabel = static function (string $name, string $mime): string {
    $ext = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
    if ($ext !== '') {
        return strtoupper(mb_substr($ext, 0, 6));
    }
    if (str_contains($mime, 'pdf')) return 'PDF';
    if (str_contains($mime, 'zip')) return 'ZIP';
    if (str_starts_with($mime, 'image/')) return 'IMG';
    return 'PLIK';
};

$buildUrl = static function (array $overrides = []) use ($curType, $curSort, $curQuery): string {
    $params = [
        'type' => $overrides['type'] ?? $curType,
        'sort' => $overrides['sort'] ?? $curSort,
        'q'    => $overrides['q'] ?? $curQuery,
    ];
    $clean = [];
    if ($params['type'] !== '' && $params['type'] !== 'all') {
        $clean['type'] = $params['type'];
    }
    if ($params['sort'] !== '' && $params['sort'] !== 'newest') {
        $clean['sort'] = $params['sort'];
    }
    if (trim((string) $params['q']) !== '') {
        $clean['q'] = trim((string) $params['q']);
    }
    return '/my-attachments' . ($clean !== [] ? '?' . http_build_query($clean) : '');
};

$chevronSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
?>

<div class="vf-myatt-page" data-vf-myatt-root>
  <nav class="vf-breadcrumb" aria-label="Ścieżka nawigacji">
    <a href="/">Forum</a>
    <?= $chevronSvg ?>
    <?php if (!empty($currentUser)): ?>
      <a href="/member/<?= (int) $currentUser['id'] ?>-<?= View::e((string) ($currentUser['slug'] ?? 'profil')) ?>">Mój profil</a>
      <?= $chevronSvg ?>
    <?php endif; ?>
    <span class="vf-breadcrumb-cur">Moje załączniki</span>
  </nav>

  <header class="vf-myatt-head">
    <div>
      <h1 class="vf-u-s495 vf-myatt-title">
        <span class="vf-u-s6 vf-modtpl-head-ico" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
        </span>
        <span>Moje załączniki</span>
      </h1>
      <p class="vf-u-s7 vf-muted">
        Zarządzaj wszystkimi plikami i obrazami dodanymi w Twoich tematach oraz postach na forum.
      </p>
    </div>
    <div class="vf-myatt-head-actions">
      <a href="/bookmarks" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Zapisane wątki</a>
      <a href="/" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">← Wróć na forum</a>
    </div>
  </header>

  <?php if ($delCount > 0): ?>
    <div class="vf-u-s215 vf-alert-success" role="status">
      <?= $delCount === 1 ? 'Usunięto 1 załącznik i zwolniono miejsce na dysku.' : ('Usunięto ' . $delCount . ' załączników i zwolniono miejsce na dysku.') ?>
    </div>
  <?php endif; ?>

  <!-- KPI & Storage Quota Strip -->
  <section class="vf-card vf-surface-card vf-glow-card vf-myatt-kpi-card" aria-label="Podsumowanie załączników i limit przestrzeni">
    <div class="vf-myatt-kpi-grid">
      <div class="vf-myatt-kpi-cell">
        <span class="vf-myatt-kpi-label">Wszystkie pliki</span>
        <strong class="vf-myatt-kpi-val"><?= (int) $st['total_count'] ?></strong>
        <span class="vf-myatt-kpi-sub"><?= (int) $st['images_count'] ?> obrazów · <?= (int) $st['files_count'] ?> dokumentów</span>
      </div>
      <div class="vf-myatt-kpi-cell">
        <span class="vf-myatt-kpi-label">Łączne pobrania</span>
        <strong class="vf-myatt-kpi-val"><?= (int) $st['total_downloads'] ?></strong>
        <span class="vf-myatt-kpi-sub">Wyświetlenia i pobrania z postów</span>
      </div>
      <div class="vf-myatt-kpi-cell vf-myatt-kpi-quota">
        <div class="vf-myatt-quota-top">
          <span class="vf-myatt-kpi-label">Wykorzystany limit przestrzeni</span>
          <strong class="vf-myatt-quota-pct <?= $quotaTone ?>"><?= $usedPct ?>% (<?= View::e($formatBytes($usedBytes)) ?> / <?= View::e($formatBytes($quota)) ?>)</strong>
        </div>
        <div class="vf-myatt-quota-track" role="progressbar" aria-valuenow="<?= $usedPct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Wykorzystanie limitu załączników">
          <span class="vf-myatt-quota-fill <?= $quotaTone ?>" data-vf-style="width:<?= $usedPct ?>%;"></span>
        </div>
        <span class="vf-myatt-kpi-sub">
          Wolne miejsce: <?= View::e($formatBytes(max(0, $quota - $usedBytes))) ?> · usuwanie plików natychmiast zwalnia limit
        </span>
      </div>
    </div>
  </section>

  <!-- Filter, Search, Sort & Layout Toolbar -->
  <section class="vf-card vf-surface-card vf-myatt-toolbar-card">
    <div class="vf-myatt-toolbar">
      <div class="vf-myatt-tabs" role="tablist" aria-label="Filtr typu załączników">
        <a href="<?= View::e($buildUrl(['type' => 'all'])) ?>" class="vf-myatt-tab vf-pressable<?= $curType === 'all' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $curType === 'all' ? 'true' : 'false' ?>">
          Wszystkie <span>(<?= (int) $st['total_count'] ?>)</span>
        </a>
        <a href="<?= View::e($buildUrl(['type' => 'images'])) ?>" class="vf-myatt-tab vf-pressable<?= $curType === 'images' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $curType === 'images' ? 'true' : 'false' ?>">
          Obrazy <span>(<?= (int) $st['images_count'] ?>)</span>
        </a>
        <a href="<?= View::e($buildUrl(['type' => 'files'])) ?>" class="vf-myatt-tab vf-pressable<?= $curType === 'files' ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $curType === 'files' ? 'true' : 'false' ?>">
          Dokumenty <span>(<?= (int) $st['files_count'] ?>)</span>
        </a>
      </div>

      <form method="get" action="/my-attachments" class="vf-myatt-controls">
        <?php if ($curType !== 'all'): ?>
          <input type="hidden" name="type" value="<?= View::e($curType) ?>">
        <?php endif; ?>
        <input
          type="search"
          name="q"
          value="<?= View::e($curQuery) ?>"
          class="vf-input vf-myatt-search"
          placeholder="Szukaj po nazwie pliku lub temacie..."
          aria-label="Szukaj załączników"
        >
        <select name="sort" class="vf-input vf-myatt-sort" aria-label="Sortowanie załączników" data-vf-auto-submit>
          <option value="newest"<?= $curSort === 'newest' ? ' selected' : '' ?>>Najnowsze</option>
          <option value="largest"<?= $curSort === 'largest' ? ' selected' : '' ?>>Największe</option>
          <option value="downloads"<?= $curSort === 'downloads' ? ' selected' : '' ?>>Najczęściej pobierane</option>
          <option value="name"<?= $curSort === 'name' ? ' selected' : '' ?>>Nazwa A–Z</option>
        </select>
        <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Filtruj</button>
        <div class="vf-myatt-view-switch" role="group" aria-label="Układ listy załączników">
          <button type="button" class="vf-myatt-view-btn vf-pressable is-active" data-vf-myatt-view="list" title="Widok listy" aria-label="Widok listy">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
          </button>
          <button type="button" class="vf-myatt-view-btn vf-pressable" data-vf-myatt-view="grid" title="Widok siatki" aria-label="Widok siatki">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
          </button>
        </div>
      </form>
    </div>

    <?php if ($items !== []): ?>
      <form method="post" action="/my-attachments/bulk-delete" class="vf-myatt-bulk-bar" data-vf-myatt-bulk-form>
        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
        <label class="vf-myatt-select-all">
          <input type="checkbox" data-vf-myatt-check-all>
          <span>Zaznacz wszystkie widoczne (<?= count($items) ?>)</span>
        </label>
        <div class="vf-myatt-bulk-actions" data-vf-myatt-bulk-actions hidden>
          <span class="vf-myatt-bulk-summary" data-vf-myatt-bulk-summary>Wybrano: 0</span>
          <button type="button" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable" data-vf-myatt-bulk-arm>Usuń zaznaczone</button>
          <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable" data-vf-myatt-bulk-confirm hidden>Potwierdź trwałe usunięcie</button>
          <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-myatt-bulk-cancel hidden>Anuluj</button>
        </div>
        <div data-vf-myatt-hidden-inputs></div>
      </form>
    <?php endif; ?>

    <?php if ($items === []): ?>
      <div class="vf-myatt-empty">
        <div class="vf-myatt-empty-ico" aria-hidden="true">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
        </div>
        <h2 class="vf-u-s496">
          <?= $curQuery !== '' || $curType !== 'all' ? 'Brak załączników pasujących do filtrów' : 'Nie masz jeszcze żadnych załączników' ?>
        </h2>
        <p class="vf-u-s497 vf-muted">
          <?= $curQuery !== '' || $curType !== 'all'
            ? 'Zmień wyszukiwaną frazę lub wyczyść aktywne filtry typu pliku.'
            : 'Gdy dodasz obraz, archiwum lub dokument podczas pisania tematu albo odpowiedzi na forum, pojawi się on tutaj z możliwością podglądu i zarządzania.' ?>
        </p>
        <?php if ($curQuery !== '' || $curType !== 'all'): ?>
          <a href="/my-attachments" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Wyczyść filtry</a>
        <?php else: ?>
          <a href="/" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Przejdź do działów forum</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="vf-myatt-list" data-vf-myatt-container>
        <?php foreach ($items as $att): ?>
          <?php
            $aid = (int) $att['id'];
            $isImg = (int) ($att['is_image'] ?? 0) === 1;
            $origName = (string) ($att['original_name'] ?? 'zalacznik');
            $mime = (string) ($att['mime_type'] ?? 'application/octet-stream');
            $fSize = (int) ($att['file_size'] ?? 0);
            $dls = (int) ($att['downloads_count'] ?? 0);
            $cAt = (int) ($att['created_at'] ?? time());
            $tid = (int) ($att['topic_id'] ?? 0);
            $pid = (int) ($att['post_id'] ?? 0);
            $tSlug = (string) ($att['topic_slug'] ?? 'temat');
            $tTitle = (string) ($att['topic_title'] ?? ('Temat #' . $tid));
            $fName = (string) ($att['forum_name'] ?? 'Forum');
            $postUrl = "/topic/{$tid}-" . urlencode($tSlug) . "#post-{$pid}";
            $inlineUrl = "/attachment/{$aid}/download";
            $dlUrl = "/attachment/{$aid}/download?download=1";
            $badgeExt = $extLabel($origName, $mime);
          ?>
          <article class="vf-myatt-item" data-vf-myatt-item data-att-id="<?= $aid ?>" data-att-size="<?= $fSize ?>">
            <label class="vf-myatt-check" aria-label="Zaznacz <?= View::e($origName) ?>">
              <input type="checkbox" value="<?= $aid ?>" data-vf-myatt-check data-size="<?= $fSize ?>">
            </label>

            <div class="vf-myatt-thumb">
              <?php if ($isImg): ?>
                <button
                  type="button"
                  class="vf-myatt-thumb-img-btn"
                  data-vf-lightbox-src="<?= View::e($inlineUrl) ?>"
                  data-vf-lightbox-caption="<?= View::e($origName) ?>"
                  title="Powiększ obraz"
                >
                  <img src="<?= View::e($inlineUrl) ?>" alt="<?= View::e($origName) ?>" loading="lazy" decoding="async">
                </button>
              <?php else: ?>
                <span class="vf-myatt-thumb-ext" aria-hidden="true"><?= View::e($badgeExt) ?></span>
              <?php endif; ?>
            </div>

            <div class="vf-myatt-info">
              <div class="vf-myatt-name-row">
                <a href="<?= View::e($dlUrl) ?>" class="vf-myatt-name" title="<?= View::e($origName) ?>">
                  <?= View::e($origName) ?>
                </a>
                <span class="vf-myatt-ext-tag"><?= View::e($badgeExt) ?></span>
              </div>
              <div class="vf-myatt-meta">
                <span><?= View::e($formatBytes($fSize)) ?></span>
                <span aria-hidden="true">·</span>
                <span><?= $dls ?> pobrań</span>
                <span aria-hidden="true">·</span>
                <span title="<?= date('d.m.Y H:i', $cAt) ?>"><?= View::e(View::formatRelativeTime($cAt)) ?></span>
              </div>
              <div class="vf-myatt-origin">
                <span>W wątku:</span>
                <a href="<?= View::e($postUrl) ?>" class="vf-myatt-topic-link"><?= View::e($tTitle) ?></a>
                <span class="vf-muted">· <?= View::e($fName) ?></span>
              </div>
            </div>

            <div class="vf-myatt-actions">
              <a href="<?= View::e($postUrl) ?>" class="vf-myatt-act-btn" title="Przejdź do posta z załącznikiem">
                Post →
              </a>
              <a href="<?= View::e($dlUrl) ?>" class="vf-myatt-act-btn" title="Pobierz plik" download>
                Pobierz
              </a>
              <button
                type="button"
                class="vf-myatt-act-btn"
                data-vf-myatt-copy="<?= View::e($inlineUrl) ?>"
                title="Kopiuj link do załącznika"
              >
                Kopiuj link
              </button>
              <form method="post" action="/attachment/<?= $aid ?>/delete" class="vf-myatt-del-form" data-vf-myatt-single-del>
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="redirect_to" value="my-attachments">
                <button type="button" class="vf-myatt-act-btn is-danger" data-vf-myatt-del-arm>Usuń</button>
                <button type="submit" class="vf-myatt-act-btn is-danger-solid" data-vf-myatt-del-confirm hidden>Potwierdź</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

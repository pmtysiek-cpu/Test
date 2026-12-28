<?php

declare(strict_types=1);

use VeloForum\Core\View;

$entries = is_array($entries ?? null) ? $entries : [];
$membersCount = (int) ($membersCount ?? 0);
$guestsCount = (int) ($guestsCount ?? 0);
$totalCount = (int) ($totalCount ?? ($membersCount + $guestsCount));
$filter = (string) ($filter ?? 'all');
$sort = (string) ($sort ?? 'recent');

$buildOnlineUrl = static function (string $nextFilter, string $nextSort): string {
    $params = [];
    if ($nextFilter !== 'all') {
        $params['filter'] = $nextFilter;
    }
    if ($nextSort !== 'recent') {
        $params['sort'] = $nextSort;
    }
    return '/online' . ($params !== [] ? ('?' . http_build_query($params)) : '');
};
?>

<div class="vf-online-page">
  <section class="vf-card vf-surface-card vf-online-hero-card">
    <div class="vf-online-hero-top">
      <div>
        <div class="vf-online-kicker">
          <span class="vf-live-dot-sm" aria-hidden="true"></span>
          <span>Aktywność na żywo</span>
        </div>
        <h1 class="vf-online-page-title">Osoby online w społeczności</h1>
        <p class="vf-muted vf-online-page-sub">Podgląd zalogowanych użytkowników oraz gości aktualnie przeglądających forum (użytkownicy z ostatnich 20 min, goście z ostatnich 5 min).</p>
      </div>
      <div class="vf-online-kpis">
        <div class="vf-online-kpi">
          <strong><?= $totalCount ?></strong>
          <span>Łącznie online</span>
        </div>
        <div class="vf-online-kpi">
          <strong><?= $membersCount ?></strong>
          <span>Użytkowników</span>
        </div>
        <div class="vf-online-kpi">
          <strong><?= $guestsCount ?></strong>
          <span>Gości</span>
        </div>
      </div>
    </div>

    <div class="vf-online-toolbar">
      <div class="vf-forum-filter-tabs" role="tablist" aria-label="Filtr osób online">
        <a href="<?= View::e($buildOnlineUrl('all', $sort)) ?>" class="vf-forum-filter-tab<?= $filter === 'all' ? ' is-active' : '' ?>">
          Wszyscy <span class="vf-online-tab-cnt"><?= $totalCount ?></span>
        </a>
        <a href="<?= View::e($buildOnlineUrl('members', $sort)) ?>" class="vf-forum-filter-tab<?= $filter === 'members' ? ' is-active' : '' ?>">
          Użytkownicy <span class="vf-online-tab-cnt"><?= $membersCount ?></span>
        </a>
        <a href="<?= View::e($buildOnlineUrl('guests', $sort)) ?>" class="vf-forum-filter-tab<?= $filter === 'guests' ? ' is-active' : '' ?>">
          Goście <span class="vf-online-tab-cnt"><?= $guestsCount ?></span>
        </a>
      </div>

      <div class="vf-online-toolbar-right">
        <a href="<?= View::e($buildOnlineUrl($filter, $sort === 'recent' ? 'name' : 'recent')) ?>" class="vf-btn vf-btn-sm vf-btn-secondary">
          Sortuj: <?= $sort === 'recent' ? 'Ostatnia aktywność' : 'Alfabetycznie' ?>
        </a>
        <a href="<?= View::e($buildOnlineUrl($filter, $sort)) ?>" class="vf-btn vf-btn-sm vf-btn-secondary" title="Odśwież listę">
          Odśwież
        </a>
      </div>
    </div>
  </section>

  <section class="vf-card vf-surface-card vf-online-list-card">
    <?php if (empty($entries)): ?>
      <div class="vf-online-empty vf-muted">
        Brak aktywnych osób w wybranej kategorii.
      </div>
    <?php else: ?>
      <div class="vf-online-rows">
        <?php foreach ($entries as $entry): ?>
          <?php
            $isGuest = !empty($entry['is_guest']);
            $lastSeen = (int) ($entry['last_seen'] ?? time());
            $viewingPrefix = trim((string) ($entry['viewing_prefix'] ?? 'Przegląda stronę główną'));
            $viewingTarget = isset($entry['viewing_target']) && $entry['viewing_target'] !== '' ? (string) $entry['viewing_target'] : null;
            $viewingUrl = isset($entry['viewing_url']) && $entry['viewing_url'] !== '' ? (string) $entry['viewing_url'] : null;
            $eName = (string) ($entry['username'] ?? ($isGuest ? 'Gość' : 'Użytkownik'));
            $eInit = View::avatarInitial($eName);
            $eBg = View::avatarBgColor($entry['group_color'] ?? null, $eName);
            $eAvStyle = View::avatarBgStyle($entry['avatar_url'] ?? null, $entry['group_color'] ?? null, $eName);
            $gTag = (string) ($entry['guest_tag'] ?? '');
          ?>
          <div class="vf-online-row<?= $isGuest ? ' is-guest' : '' ?>">
            <div class="vf-online-row-user">
              <?php if ($isGuest): ?>
                <span class="vf-avatar vf-online-guest-ava" aria-hidden="true">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <div class="vf-online-row-ident">
                  <div class="vf-online-row-name">
                    <span class="vf-online-guest-label">Gość</span>
                    <?php if ($gTag !== ''): ?>
                      <span class="vf-online-guest-code">#<?= View::e($gTag) ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="vf-online-row-role vf-muted">Niezalogowany odwiedzający</div>
                </div>
              <?php else: ?>
                <a href="/member/<?= (int) $entry['id'] ?>-<?= View::e((string) $entry['slug']) ?>" class="vf-avatar vf-online-mem-ava" data-vf-style="<?= $eAvStyle ?>" data-vf-avatar-color="<?= View::e($eBg) ?>">
                  <?php if (!empty($entry['avatar_url'])): ?>
                    <img src="<?= View::e((string) $entry['avatar_url']) ?>" alt="<?= View::e($eName) ?>" data-vf-initials="<?= View::e($eInit) ?>" loading="lazy" decoding="async">
                  <?php else: ?>
                    <?= View::e($eInit) ?>
                  <?php endif; ?>
                  <span class="vf-avatar-online" aria-hidden="true"></span>
                </a>
                <div class="vf-online-row-ident">
                  <div class="vf-online-row-name">
                    <a href="/member/<?= (int) $entry['id'] ?>-<?= View::e((string) $entry['slug']) ?>">
                      <?= View::formatUsername($eName, $entry['group_color'] ?? null, $entry['group_prefix'] ?? null, $entry['group_suffix'] ?? null, $entry['group_name'] ?? null) ?>
                    </a>
                  </div>
                  <?php if (!empty($entry['group_name'])): ?>
                    <div class="vf-online-row-role vf-muted"><?= View::e((string) $entry['group_name']) ?></div>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>

            <div class="vf-online-row-activity">
              <span class="vf-online-act-prefix"><?= View::e($viewingPrefix) ?></span>
              <?php if ($viewingTarget !== null): ?>
                <?php if ($viewingUrl !== null): ?>
                  <a href="<?= View::e($viewingUrl) ?>" class="vf-online-act-target"><?= View::e($viewingTarget) ?></a>
                <?php else: ?>
                  <strong class="vf-online-act-target"><?= View::e($viewingTarget) ?></strong>
                <?php endif; ?>
              <?php elseif ($viewingUrl !== null && $viewingPrefix !== ''): ?>
                <a href="<?= View::e($viewingUrl) ?>" class="vf-online-act-link-ico" title="Przejdź" aria-label="Przejdź">→</a>
              <?php endif; ?>
            </div>

            <div class="vf-online-row-time vf-muted" title="<?= View::e(View::formatDate($lastSeen)) ?>">
              <?= View::e(View::timeAgo($lastSeen)) ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>

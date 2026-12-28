<?php use VeloForum\Core\View; ?>
<?php
  $curTab = $tab ?? 'activity';
  $chevronRightSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
  $pinSvg = '<svg class="vf-status-icon is-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>';
  $solvedSvg = '<svg class="vf-status-icon is-solved" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';
  $tabHeadings = [
    'activity' => 'Strumień ostatniej aktywności',
    'latest'   => 'Najnowsze założone tematy',
    'solved'   => 'Wątki z wybranym rozwiązaniem',
    'polls'    => 'Tematy zawierające ankietę',
  ];
?>
<nav class="vf-breadcrumb" aria-label="Ścieżka nawigacji">
  <a href="/">Forum</a>
  <?= $chevronRightSvg ?>
  <span class="vf-breadcrumb-cur"><?= View::e($pageTitle ?? 'Co nowego?') ?></span>
</nav>

<div class="vf-feed-pills" role="navigation" aria-label="Widoki aktywności">
  <a href="/" class="vf-feed-pill vf-pressable">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
    <span>Struktura działów</span>
  </a>
  <a href="/activity?tab=activity" class="vf-feed-pill vf-pressable<?= $curTab === 'activity' ? ' is-active' : '' ?>">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
    <span>Co nowego?</span>
  </a>
  <a href="/activity?tab=latest" class="vf-feed-pill vf-pressable<?= $curTab === 'latest' ? ' is-active' : '' ?>">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
    <span>Najnowsze tematy</span>
  </a>
  <a href="/activity?tab=solved" class="vf-feed-pill vf-pressable<?= $curTab === 'solved' ? ' is-active' : '' ?>">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
    <span>Rozwiązane</span>
  </a>
  <a href="/activity?tab=polls" class="vf-feed-pill vf-pressable<?= $curTab === 'polls' ? ' is-active' : '' ?>">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
    <span>Ankiety</span>
  </a>
</div>

<section class="vf-card vf-surface-card">
  <div class="vf-card-head vf-card-head-flex">
    <span class="vf-head-icon-title">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
      <span><?= View::e($tabHeadings[$curTab] ?? 'Strumień aktywności') ?></span>
    </span>
    <span class="vf-cat-count"><?= (int) ($totalItems ?? count($latestTopics ?? [])) ?> wątków</span>
  </div>
  <?php if (empty($latestTopics)): ?>
    <div class="vf-row"><span class="vf-muted">Brak dyskusji w tej kategorii widoku.</span></div>
  <?php endif; ?>
  <?php foreach ($latestTopics as $t): ?>
    <?php
      $tid = (int) $t['id'];
      $tLast = (int) ($t['last_post_at'] ?? $t['created_at'] ?? 0);
      $lpName = (string) ($t['last_poster_name'] ?? 'U');
      $lpInitials = View::avatarInitial($lpName);
      $lpBg = View::avatarBgColor($t['last_poster_color'] ?? null, $lpName);
      $lpAvStyle = View::avatarBgStyle($t['last_poster_avatar'] ?? null, $t['last_poster_color'] ?? null, $lpName);
      $isUnread = !empty($unreadTopicsMap[$tid]);
      $isHot = !empty($hotTopicsMap[$tid]);
      $tags = $topicTags[$tid] ?? [];
      $authorBadge = View::formatUsername(
        (string) ($t['author_name'] ?? 'Gość'),
        $t['author_group_color'] ?? null,
        $t['author_group_prefix'] ?? null,
        $t['author_group_suffix'] ?? null,
        $t['author_group_name'] ?? null
      );
      $lpBadge = View::formatUsername(
        $lpName,
        $t['last_poster_color'] ?? null,
        $t['last_poster_prefix'] ?? null,
        $t['last_poster_suffix'] ?? null,
        $t['last_poster_group'] ?? null
      );
    ?>
    <div class="vf-forum-row vf-topic-row-perf">
      <div class="vf-u-s1">
        <div class="vf-topic-title-line">
          <?php if ((int) ($t['is_pinned'] ?? 0) === 1): ?><?= $pinSvg ?><?php endif; ?>
          <?php if (!empty($t['best_answer_post_id'])): ?><?= $solvedSvg ?><?php endif; ?>
          <?php if (!empty($t['prefix_label'])): ?>
            <span class="vf-prefix" data-vf-style="color:<?= View::e((string) ($t['prefix_color'] ?? '#2563eb')) ?>;"><?= View::e((string) $t['prefix_label']) ?></span>
          <?php endif; ?>
          <a href="/topic/<?= $tid ?>-<?= View::e((string) $t['slug']) ?>" class="vf-topic-link<?= $isUnread ? ' is-unread' : '' ?>">
            <?= View::e((string) $t['title']) ?>
          </a>
        </div>
        <div class="vf-u-s2 vf-muted">
          <span class="vf-activity-forum-ref">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
            <a href="/forum/<?= (int) $t['forum_id'] ?>-<?= View::e((string) ($t['forum_slug'] ?? 'dzial')) ?>"><?= View::e((string) $t['forum_name']) ?></a>
          </span>
          <span aria-hidden="true">·</span>
          <span>
            <?php if (!empty($t['author_id'])): ?>
              <a href="/member/<?= (int) $t['author_id'] ?>-<?= View::e((string) ($t['author_slug'] ?? 'profil')) ?>"><?= $authorBadge ?></a>
            <?php else: ?>
              <?= $authorBadge ?>
            <?php endif; ?>
          </span>
          <?php if ($isUnread): ?>
            <span aria-hidden="true">·</span>
            <span class="vf-unread-label">Nieprzeczytany</span>
          <?php endif; ?>
          <?php if ($isHot): ?>
            <span aria-hidden="true">·</span>
            <span class="vf-hot-flag" title="Gorący temat — min. 3 wpisy w ciągu 1 godz. (aktywny 24h)">Gorący</span>
          <?php endif; ?>
          <?php if (!empty($t['has_poll'])): ?>
            <span aria-hidden="true">·</span>
            <span class="vf-unread-label">Ankieta</span>
          <?php endif; ?>
          <?php foreach ($tags as $tg): ?>
            <span aria-hidden="true">·</span>
            <a href="/tag/<?= View::e($tg['tag_slug']) ?>">#<?= View::e($tg['tag_label']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="vf-forum-stats">
        <div><strong><?= max(0, (int) $t['posts_count'] - 1) ?></strong><span>odp.</span></div>
        <div><strong><?= (int) $t['views_count'] ?></strong><span>wyśw.</span></div>
      </div>
      <div class="vf-last-post">
        <span class="vf-avatar"<?= $lpAvStyle !== '' ? ' data-vf-style="' . $lpAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($lpBg) ?>">
          <?php if (!empty($t['last_poster_avatar'])): ?>
            <img src="<?= View::e((string) $t['last_poster_avatar']) ?>" alt="<?= View::e($lpName) ?>" data-vf-initials="<?= View::e($lpInitials) ?>" loading="lazy" decoding="async">
          <?php else: ?>
            <?= View::e($lpInitials) ?>
          <?php endif; ?>
        </span>
        <div class="vf-last-post-meta">
          <div class="vf-u-s3 vf-last-post-title">
            <?php if (!empty($t['last_poster_id'])): ?>
              <a href="/member/<?= (int) $t['last_poster_id'] ?>-<?= View::e((string) ($t['last_poster_slug'] ?? 'profil')) ?>"><?= $lpBadge ?></a>
            <?php else: ?>
              <?= $lpBadge ?>
            <?php endif; ?>
          </div>
          <div class="vf-last-post-sub" title="<?= date('d.m.Y H:i', $tLast) ?>">
            <?= View::e(View::formatRelativeTime($tLast)) ?>
            · <a href="/topic/<?= $tid ?>-<?= View::e((string) $t['slug']) ?><?= !empty($t['last_post_id']) ? ('#post-' . (int) $t['last_post_id']) : '#reply-box' ?>">Ostatni →</a>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</section>
<?= View::renderPagination(
  (int) ($page ?? 1),
  (int) ($totalItems ?? count($latestTopics ?? [])),
  (int) ($perPage ?? 15),
  '/activity?tab=' . urlencode($curTab),
  'wątków'
) ?>

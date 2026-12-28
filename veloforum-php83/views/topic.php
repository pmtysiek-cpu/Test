<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; use VeloForum\Repository\OnlineTimeRepository; use VeloForum\Service\HtmlSanitizer; ?>
<?php
  $chevronRightSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
?>
<nav class="vf-breadcrumb" aria-label="Ścieżka nawigacji">
  <a href="/">Forum</a>
  <?php foreach ($breadcrumbs as $crumb): ?>
    <?= $chevronRightSvg ?>
    <a href="/forum/<?= (int) $crumb['id'] ?>-<?= View::e($crumb['slug']) ?>"><?= View::e($crumb['name']) ?></a>
  <?php endforeach; ?>
  <?= $chevronRightSvg ?>
  <span class="vf-breadcrumb-cur"><?= View::e($topic['title']) ?></span>
</nav>

<?php if (!empty($_GET['reported'])): ?>
  <div class="vf-alert-success">
    Zgłoszenie zostało przekazane do Panelu Moderatora. Dziękujemy za pomoc w utrzymaniu porządku.
  </div>
<?php endif; ?>

<?php if (!empty($queuedNotice)): ?>
  <div class="vf-alert-success">
    Twoja odpowiedź została zapisana i oczekuje w kolejce na akceptację moderatora działu.
  </div>
<?php endif; ?>

<?php
  $isModInForum = !empty($forumPerms['can_moderate']);
  $eligibleModTemplates = is_array($eligibleModTemplates ?? null) ? $eligibleModTemplates : [];
  $allForumsMap = [];
  foreach (($allForums ?? []) as $afRow) {
    $allForumsMap[(int) ($afRow['id'] ?? 0)] = (string) ($afRow['name'] ?? '');
  }
  $prefixesMap = [];
  foreach (($prefixes ?? []) as $pxRow) {
    $prefixesMap[(int) ($pxRow['id'] ?? 0)] = (string) ($pxRow['label'] ?? '');
  }
  $isTopicLocked = (int) $topic['is_locked'] === 1 || (int) ($topic['forum_is_locked'] ?? 0) === 1;
  $isTopicOwner = !empty($currentUser) && (int) ($topic['author_id'] ?? 0) === (int) $currentUser['id'];
  $canEditTopicMeta = !empty($currentUser) && ($isModInForum || ($isTopicOwner && !empty($forumPerms['can_edit_own'])));
  $totalTopicWords = 0;
  foreach ($posts as $wp) {
    $plainWp = trim(strip_tags((string) ($wp['content_html'] ?? '')));
    if ($plainWp !== '') {
      $totalTopicWords += count(preg_split('/\s+/u', $plainWp) ?: []);
    }
  }
  $readMinutes = max(1, (int) ceil($totalTopicWords / 200));
  $tagLabelsCsv = implode(', ', array_map(static fn (array $tg): string => (string) $tg['tag_label'], $tags ?? []));
  $topicCreatedAt = (int) ($topic['created_at'] ?? 0);
?>

<?php
  $recentTopicPayload = json_encode([
    'id'         => (int) $topic['id'],
    'title'      => (string) ($topic['title'] ?? ''),
    'forum_name' => (string) ($topic['forum_name'] ?? 'Forum'),
    'url'        => '/topic/' . (int) $topic['id'] . '-' . rawurlencode((string) ($topic['slug'] ?? 'temat')),
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
?>
<section class="vf-card vf-surface-card vf-topic-header-card" data-vf-recent-topic="<?= View::e($recentTopicPayload) ?>">
  <div class="vf-topic-header-main">
    <div class="vf-topic-title-wrap">
      <h1 class="vf-topic-h1 vf-topic-h1-with-flags">
        <?php if ((int) ($topic['is_pinned'] ?? 0) === 1): ?>
          <span class="vf-topic-flag is-pinned is-icon-only" title="Temat przypięty" aria-label="Temat przypięty">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
          </span>
        <?php endif; ?>
        <?php if ((int) ($topic['is_featured'] ?? 0) === 1): ?>
          <span class="vf-topic-flag is-featured is-icon-only" title="Temat wyróżniony" aria-label="Temat wyróżniony">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          </span>
        <?php endif; ?>
        <?php if ($isTopicLocked): ?>
          <span class="vf-topic-flag is-locked is-icon-only" title="Temat zamknięty" aria-label="Temat zamknięty">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
          </span>
        <?php endif; ?>
        <?php if (!empty($topic['best_answer_post_id'])): ?>
          <a href="#post-<?= (int) $topic['best_answer_post_id'] ?>" class="vf-topic-flag is-solved is-icon-only" title="Temat rozwiązany — przejdź do najlepszej odpowiedzi" aria-label="Temat rozwiązany — przejdź do najlepszej odpowiedzi">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
          </a>
        <?php endif; ?>
        <?php if (!empty($topic['prefix_label'])): ?>
          <span class="vf-prefix vf-topic-prefix-pill" data-vf-style="--vf-pfx-color:<?= View::e((string) ($topic['prefix_color'] ?? '#2563eb')) ?>;color:<?= View::e((string) ($topic['prefix_color'] ?? '#2563eb')) ?>;"><?= View::e((string) $topic['prefix_label']) ?></span>
        <?php endif; ?>
        <span class="vf-topic-h1-text"><?= View::e($topic['title']) ?></span>
      </h1>
      <p class="vf-muted vf-topic-meta-line">
        <span>
          <?php if (!empty($topic['author_id'])): ?>
            <a href="/member/<?= (int) $topic['author_id'] ?>-<?= View::e((string) ($topic['author_slug'] ?? 'profil')) ?>">
              <?= View::formatUsername((string) $topic['author_name'], $topic['author_group_color'] ?? null, $topic['author_group_prefix'] ?? null, $topic['author_group_suffix'] ?? null, $topic['author_group_name'] ?? null) ?>
            </a>
          <?php else: ?>
            <?= View::formatUsername((string) $topic['author_name'], $topic['author_group_color'] ?? null, $topic['author_group_prefix'] ?? null, $topic['author_group_suffix'] ?? null, $topic['author_group_name'] ?? null) ?>
          <?php endif; ?>
        </span>
        <span aria-hidden="true">·</span>
        <span title="<?= date('d.m.Y H:i', $topicCreatedAt) ?>"><?= View::e(View::formatRelativeTime($topicCreatedAt)) ?></span>
        <span aria-hidden="true">·</span>
        <span><?= (int) $topic['views_count'] ?> wyświetleń</span>
        <span aria-hidden="true">·</span>
        <span>~<?= $readMinutes ?> min czytania</span>
        <?php if (!empty($tags)): ?>
          <?php foreach ($tags as $tg): ?>
            <span aria-hidden="true">·</span>
            <a href="/tag/<?= View::e($tg['tag_slug']) ?>" class="vf-topic-tag-link">#<?= View::e($tg['tag_label']) ?></a>
          <?php endforeach; ?>
        <?php endif; ?>
      </p>
    </div>
  </div>

  <div class="vf-read-progress" data-vf-read-progress aria-hidden="true"><span></span></div>
  <div class="vf-topic-command-bar is-unified-bar">
    <div class="vf-topic-cmd-group is-unified-group">
      <div class="vf-topic-cmd-primary">
        <?php if (!empty($currentUser) && !empty($forumPerms['can_reply']) && (!$isTopicLocked || $isModInForum)): ?>
          <a href="#reply-box" class="vf-topic-tool is-primary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span>Odpowiedz</span>
          </a>
        <?php endif; ?>
        <button type="button" class="vf-topic-tool vf-topic-actions-mobile-toggle" data-vf-topic-actions-toggle aria-expanded="false" aria-controls="vf-topic-actions-dock">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
          <span>Akcje</span>
          <svg class="vf-topic-mod-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>
        <?php if ($isModInForum): ?>
          <button type="button" class="vf-topic-tool vf-topic-mod-mobile-toggle" data-vf-topic-mod-toggle aria-expanded="false" aria-controls="vf-topic-mod-dock">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>Moderacja</span>
            <svg class="vf-topic-mod-chev" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        <?php endif; ?>
      </div>
      <div class="vf-topic-cmd-secondary" id="vf-topic-actions-dock" data-vf-topic-actions-dock aria-label="Akcje tematu">
        <?php if ($eligibleModTemplates !== []): ?>
          <button type="button" class="vf-topic-tool is-modtpl" data-vf-toggle-target="vf-modtpl-panel" aria-expanded="false">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/><line x1="9" y1="11" x2="15" y2="11"/></svg>
            <span>Szablony moderacji</span>
            <span class="vf-topic-tool-count"><?= count($eligibleModTemplates) ?></span>
          </button>
        <?php endif; ?>
        <?php if (count($posts) > 1): ?>
          <?php $lastPostInPage = $posts[count($posts) - 1]; ?>
          <a href="#post-<?= (int) ($lastPostInPage['id'] ?? 0) ?>" class="vf-topic-tool" title="Przejdź szybko do ostatniej odpowiedzi">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
            <span>Ostatni post</span>
          </a>
        <?php endif; ?>
        <?php $readersCount = count($topicReaders ?? []); ?>
        <button type="button" class="vf-topic-tool" data-vf-readers-open aria-haspopup="dialog" aria-expanded="false" aria-controls="vf-topic-readers-modal" title="Zobacz kto przeczytał ten temat">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          <span>Przeczytali</span>
          <span class="vf-topic-tool-count" data-vf-readers-count><?= $readersCount ?></span>
        </button>
        <div class="vf-share-wrap" data-vf-share-wrap data-topic-title="<?= View::e((string) $topic['title']) ?>">
          <button type="button" class="vf-topic-tool" data-vf-share-trigger aria-expanded="false" aria-haspopup="menu" title="Udostępnij link do tematu">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
            <span>Udostępnij</span>
          </button>
          <div class="vf-share-menu vf-popover-enter" data-vf-share-menu role="menu" hidden>
            <button type="button" class="vf-share-item" role="menuitem" data-vf-share-action="link">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
              <span><strong>Kopiuj link do tematu</strong><small>Bezpośredni adres URL</small></span>
            </button>
            <button type="button" class="vf-share-item" role="menuitem" data-vf-share-action="title-link">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/></svg>
              <span><strong>Kopiuj tytuł i link</strong><small>Tytuł wątku z adresem</small></span>
            </button>
            <button type="button" class="vf-share-item" role="menuitem" data-vf-share-action="markdown">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
              <span><strong>Kopiuj jako Markdown</strong><small>Format [Tytuł](link)</small></span>
            </button>
          </div>
        </div>
        <?php if (!empty($currentUser)): ?>
          <form method="post" action="/topic/<?= (int) $topic['id'] ?>/follow" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-topic-tool<?= !empty($isFollowing) ? ' is-active' : '' ?>">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
              <span><?= !empty($isFollowing) ? 'Obserwujesz' : 'Obserwuj' ?></span>
              <span class="vf-topic-tool-count"><?= (int) ($followCount ?? 0) ?></span>
            </button>
          </form>
          <form method="post" action="/topic/<?= (int) $topic['id'] ?>/bookmark" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-topic-tool<?= !empty($isBookmarked) ? ' is-active' : '' ?>">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
              <span><?= !empty($isBookmarked) ? 'Zapisano' : 'Zapisz' ?></span>
            </button>
          </form>
        <?php endif; ?>
        <?php if ($canEditTopicMeta): ?>
          <button type="button" class="vf-topic-tool" data-vf-toggle-target="vf-edit-topic-panel" aria-expanded="false">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg>
            <span>Edytuj</span>
          </button>
        <?php endif; ?>
      </div>
      <?php if ($isModInForum): ?>
        <span class="vf-topic-cmd-divider" aria-hidden="true"></span>
        <div class="vf-topic-mod-dock" id="vf-topic-mod-dock" data-vf-topic-mod-dock aria-label="Narzędzia moderacji tematu">
          <form method="post" action="/topic/<?= (int) $topic['id'] ?>/feature" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-topic-tool is-mod-item<?= (int) ($topic['is_featured'] ?? 0) === 1 ? ' is-warn' : '' ?>" title="Wyróżnij na stronie głównej">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
              <span><?= (int) ($topic['is_featured'] ?? 0) === 1 ? 'Wyróżniony' : 'Wyróżnij' ?></span>
            </button>
          </form>
          <form method="post" action="/topic/<?= (int) $topic['id'] ?>/pin" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-topic-tool is-mod-item<?= (int) $topic['is_pinned'] === 1 ? ' is-active' : '' ?>">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
              <span><?= (int) $topic['is_pinned'] === 1 ? 'Odepnij' : 'Przypnij' ?></span>
            </button>
          </form>
          <form method="post" action="/topic/<?= (int) $topic['id'] ?>/lock" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-topic-tool is-mod-item<?= (int) $topic['is_locked'] === 1 ? ' is-danger' : '' ?>">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <span><?= (int) $topic['is_locked'] === 1 ? 'Otwórz' : 'Zamknij' ?></span>
            </button>
          </form>
          <button type="button" class="vf-topic-tool is-mod-item" data-vf-toggle-target="vf-move-topic-panel" aria-expanded="false">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/></svg>
            <span>Przenieś</span>
          </button>
          <a href="/mod?tab=topics" class="vf-topic-tool is-mod-item" title="Panel Moderatora">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>ModCP</span>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($isModInForum): ?>
  <?php
    $forumsByIdPhp = [];
    foreach (($allForums ?? []) as $afItem) {
      $forumsByIdPhp[(int) ($afItem['id'] ?? 0)] = $afItem;
    }
    $movableGroupsPhp = [];
    $movableTotalPhp = 0;
    foreach (($allForums ?? []) as $afItem) {
      if ((int) ($afItem['is_category'] ?? 0) === 1 || trim((string) ($afItem['redirect_url'] ?? '')) !== '') {
        continue;
      }
      $catTitle = 'Działy główne';
      $parentIdCur = !empty($afItem['parent_id']) ? (int) $afItem['parent_id'] : 0;
      $guard = 0;
      while ($parentIdCur > 0 && isset($forumsByIdPhp[$parentIdCur]) && $guard < 6) {
        $guard++;
        $pNode = $forumsByIdPhp[$parentIdCur];
        if ((int) ($pNode['is_category'] ?? 0) === 1 || empty($pNode['parent_id'])) {
          $catTitle = (string) ($pNode['name'] ?? 'Działy główne');
          break;
        }
        $parentIdCur = (int) ($pNode['parent_id'] ?? 0);
      }
      $movableGroupsPhp[$catTitle][] = $afItem;
      $movableTotalPhp++;
    }
    $currentTopicForumId = (int) ($topic['forum_id'] ?? 0);
    $currentTopicForumName = (string) ($topic['forum_name'] ?? ($allForumsMap[$currentTopicForumId] ?? 'Obecny dział'));
    $topicBackUrl = '/topic/' . (int) $topic['id'] . '-' . rawurlencode((string) ($topic['slug'] ?? 'temat'));
  ?>
  <section class="vf-card vf-surface-card vf-inline-panel vf-move-panel" id="vf-move-topic-panel" data-vf-move-panel hidden>
    <div class="vf-card-head vf-card-head-flex">
      <div class="vf-u-s37">
        <span class="vf-move-head-ico" aria-hidden="true">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m16 3 4 4-4 4"/><path d="M20 7H4"/><path d="m8 21-4-4 4-4"/><path d="M4 17h16"/></svg>
        </span>
        <span>Przenieś temat do innego działu</span>
      </div>
    </div>
    <form method="post" action="/mod/topic/move" class="vf-move-form">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
      <input type="hidden" name="topic_id" value="<?= (int) $topic['id'] ?>">
      <input type="hidden" name="redirect" value="<?= View::e($topicBackUrl) ?>">
      <div class="vf-move-transfer-bar">
        <span class="vf-muted">Z działu:</span>
        <strong><?= View::e($currentTopicForumName) ?></strong>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="vf-u-s506"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
        <span class="vf-muted">Do:</span>
        <strong class="vf-move-target-label" data-vf-move-target-label>wybierz dział z listy</strong>
      </div>
      <div class="vf-move-select-wrap">
        <label class="vf-move-select-label" for="vf-move-target-forum">Dział docelowy</label>
        <select id="vf-move-target-forum" name="target_forum_id" class="vf-input vf-move-select" data-vf-move-select required>
          <option value="" selected disabled>— Wybierz dział docelowy —</option>
          <?php foreach ($movableGroupsPhp as $catLabel => $catItems): ?>
            <optgroup label="<?= View::e($catLabel) ?>">
              <?php foreach ($catItems as $mf): ?>
                <?php
                  $mfId = (int) $mf['id'];
                  $mfIsCurrent = $mfId === $currentTopicForumId;
                  $mfName = (string) ($mf['name'] ?? '');
                  $mfDepth = (int) ($mf['depth'] ?? 1);
                  $mfPrefix = $mfDepth > 1 ? '↳ ' : '';
                ?>
                <option
                  value="<?= $mfId ?>"
                  data-forum-name="<?= View::e($mfName) ?>"
                  <?= $mfIsCurrent ? 'disabled' : '' ?>
                ><?= View::e($mfPrefix . $mfName . ($mfIsCurrent ? ' (Obecny dział)' : '')) ?></option>
              <?php endforeach; ?>
            </optgroup>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="vf-move-foot">
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-toggle-target="vf-move-topic-panel">Anuluj</button>
        <button type="submit" class="vf-btn vf-btn-sm" data-vf-move-submit disabled>Przenieś temat</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php if (!empty($topicFlash)): ?>
  <div class="vf-u-s96 vf-alert-info" role="status">
    <?= View::e((string) $topicFlash) ?>
  </div>
<?php endif; ?>

<?php if ($eligibleModTemplates !== []): ?>
  <section class="vf-card vf-surface-card vf-inline-panel vf-modtpl-panel" id="vf-modtpl-panel" hidden>
    <div class="vf-card-head vf-card-head-flex">
      <div class="vf-u-s507">
        <span class="vf-modtpl-head-ico" aria-hidden="true">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/><line x1="9" y1="11" x2="15" y2="11"/></svg>
        </span>
        <span>Szablony moderacyjne (<?= count($eligibleModTemplates) ?>)</span>
      </div>
      <div class="vf-u-s225">
        <?php if (count($eligibleModTemplates) > 3): ?>
          <input type="search" class="vf-input vf-modtpl-filter-input" data-vf-modtpl-filter placeholder="Filtruj szablony..." autocomplete="off">
        <?php endif; ?>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-toggle-target="vf-modtpl-panel" aria-label="Zamknij szablony">Zamknij</button>
      </div>
    </div>
    <div class="vf-modtpl-grid" data-vf-modtpl-grid>
      <?php foreach ($eligibleModTemplates as $mt): ?>
        <?php
          $mtColor = preg_match('/^#[0-9a-f]{6}$/i', (string) ($mt['color_hex'] ?? '')) ? (string) $mt['color_hex'] : '#2563eb';
          $mtResolvedHtml = \VeloForum\Repository\ModTemplateRepository::renderHtml((string) ($mt['content_html'] ?? ''), [
            'topic_title'    => (string) ($topic['title'] ?? ''),
            'topic_author'   => (string) ($topic['author_name'] ?? 'Użytkownik'),
            'moderator_name' => (string) ($currentUser['username'] ?? 'Moderator'),
            'forum_name'     => (string) ($topic['forum_name'] ?? 'Forum'),
            'date'           => date('d.m.Y'),
          ]);
          $mtHasReply = trim(strip_tags($mtResolvedHtml)) !== '';
          $mtActions = [];
          if ($mtHasReply) { $mtActions[] = 'Dodaj odpowiedź'; }
          if (($mt['lock_action'] ?? 'none') === 'lock') { $mtActions[] = 'Zamknij temat'; }
          elseif (($mt['lock_action'] ?? 'none') === 'unlock') { $mtActions[] = 'Otwórz temat'; }
          if (($mt['pin_action'] ?? 'none') === 'pin') { $mtActions[] = 'Przypnij temat'; }
          elseif (($mt['pin_action'] ?? 'none') === 'unpin') { $mtActions[] = 'Odepnij temat'; }
          if (!empty($mt['move_to_forum_id'])) {
            $mtActions[] = 'Przenieś → ' . ($allForumsMap[(int) $mt['move_to_forum_id']] ?? ('#' . (int) $mt['move_to_forum_id']));
          }
          if (!empty($mt['set_prefix_id'])) {
            $mtActions[] = 'Prefiks: ' . ($prefixesMap[(int) $mt['set_prefix_id']] ?? ('#' . (int) $mt['set_prefix_id']));
          }
          if (trim((string) ($mt['title_prefix'] ?? '')) !== '') {
            $mtActions[] = 'Przed tytułem: ' . trim((string) $mt['title_prefix']);
          }
          if (trim((string) ($mt['title_suffix'] ?? '')) !== '') {
            $mtActions[] = 'Po tytule: ' . trim((string) $mt['title_suffix']);
          }
          $mtCanInsertReply = $mtHasReply && !empty($currentUser) && !empty($forumPerms['can_reply']) && (!$isTopicLocked || $isModInForum);
        ?>
        <article class="vf-modtpl-item" data-vf-modtpl-card data-search-text="<?= View::e(mb_strtolower((string) $mt['title'] . ' ' . (string) ($mt['description'] ?? ''))) ?>" data-vf-style="--vf-modtpl-accent:<?= View::e($mtColor) ?>;">
          <div class="vf-modtpl-item-head">
            <div class="vf-u-s507">
              <span class="vf-modtpl-swatch" data-vf-style="background:<?= View::e($mtColor) ?>;" aria-hidden="true"></span>
              <strong class="vf-modtpl-title"><?= View::e((string) $mt['title']) ?></strong>
            </div>
            <span class="vf-u-s508 vf-muted">Użyto <?= (int) ($mt['used_count'] ?? 0) ?>×</span>
          </div>
          <?php if (trim((string) ($mt['description'] ?? '')) !== ''): ?>
            <p class="vf-modtpl-desc"><?= View::e((string) $mt['description']) ?></p>
          <?php endif; ?>
          <?php if ($mtActions !== []): ?>
            <div class="vf-modtpl-actions-list">
              <?php foreach ($mtActions as $actLabel): ?>
                <span class="vf-modtpl-act-tag"><?= View::e($actLabel) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
          <?php if ($mtHasReply): ?>
            <div class="vf-modtpl-preview" data-vf-modtpl-preview="<?= (int) $mt['id'] ?>" hidden>
              <div class="vf-post-content"><?= $mtResolvedHtml ?></div>
            </div>
          <?php endif; ?>
          <div class="vf-modtpl-item-foot">
            <form method="post" action="/topic/<?= (int) $topic['id'] ?>/apply-mod-template" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="template_id" value="<?= (int) $mt['id'] ?>">
              <button type="submit" class="vf-btn vf-btn-sm">Zastosuj szablon</button>
            </form>
            <?php if ($mtCanInsertReply): ?>
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-modtpl-into-reply data-html="<?= View::e($mtResolvedHtml) ?>" data-title="<?= View::e((string) $mt['title']) ?>">Wstaw do edytora</button>
            <?php endif; ?>
            <?php if ($mtHasReply): ?>
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-modtpl-preview-toggle="<?= (int) $mt['id'] ?>" aria-expanded="false">Podgląd</button>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ($canEditTopicMeta): ?>
  <section class="vf-card vf-surface-card vf-inline-panel" id="vf-edit-topic-panel" hidden>
    <div class="vf-card-head">Edycja tytułu, prefiksu i tagów tematu</div>
    <form method="post" action="/topic/<?= (int) $topic['id'] ?>/edit" class="vf-u-s509">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
      <div class="vf-u-s223">
        <?php if (!empty($prefixes)): ?>
          <select name="prefix_id" class="vf-u-s334 vf-input">
            <option value="0">— Bez prefiksu —</option>
            <?php foreach ($prefixes as $px): ?>
              <option value="<?= (int) $px['id'] ?>"<?= (int) ($topic['prefix_id'] ?? 0) === (int) $px['id'] ? ' selected' : '' ?>>
                <?= View::e((string) $px['label']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <input type="text" name="title" maxlength="250" class="vf-u-s335 vf-input" value="<?= View::e((string) $topic['title']) ?>" required>
      </div>
      <input type="text" name="tags" maxlength="160" class="vf-input" value="<?= View::e($tagLabelsCsv) ?>" placeholder="Tagi po przecinku (np. Dyskusja, Pomoc, Aktualizacja)">
      <div class="vf-u-s8">
        <button type="submit" class="vf-btn vf-btn-sm">Zapisz zmiany tematu</button>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-toggle-target="vf-edit-topic-panel">Anuluj</button>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php if (!empty($poll)): ?>
  <section class="vf-card vf-surface-card">
    <div class="vf-u-s510 vf-card-head">
      <span class="vf-head-icon-title">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        <span>Ankieta: <?= View::e($poll['question']) ?></span>
      </span>
      <span class="vf-muted">Łącznie głosów: <?= (int) $poll['total_votes'] ?></span>
    </div>
    <div class="vf-u-s511">
      <?php foreach ($poll['options'] as $opt): ?>
        <?php
          $votes = (int) $opt['votes_count'];
          $totalV = max(0, (int) $poll['total_votes']);
          $pct = $totalV > 0 ? (int) round(($votes / $totalV) * 100) : 0;
          $isMine = (int) ($poll['my_option_id'] ?? 0) === (int) $opt['id'];
        ?>
        <form method="post" action="/topic/<?= (int) $topic['id'] ?>/vote" class="vf-u-s14">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="option_id" value="<?= (int) $opt['id'] ?>">
          <button type="submit" class="vf-poll-opt<?= $isMine ? ' is-selected' : '' ?>" <?= empty($currentUser) ? 'disabled' : '' ?>>
            <span class="vf-poll-bar" data-vf-style="width:<?= $pct ?>%;"></span>
            <span class="vf-poll-row">
              <span class="vf-u-s512"><?php if ($isMine): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><?php endif; ?><?= View::e($opt['label']) ?></span>
              <span><?= $pct ?>% (<?= $votes ?>)</span>
            </span>
          </button>
        </form>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php
  $liveTopicMembers = $topicPresence['topic_members'] ?? [];
  $liveTopicGuests = (int) ($topicPresence['topic_guests_count'] ?? 0);
?>
<div
  class="vf-topic-live-bar"
  data-vf-topic-presence
  data-topic-id="<?= (int) $topic['id'] ?>"
  data-last-post-id="<?= (int) ($topic['last_post_id'] ?? 0) ?>"
  data-posts-count="<?= (int) ($topic['posts_count'] ?? 0) ?>"
>
  <div class="vf-u-s513">
    <span class="vf-presence-inline">
      <span class="vf-presence-dot is-online" aria-hidden="true"></span>
      <span>Aktualnie w temacie</span>
    </span>
    <span class="vf-muted" aria-hidden="true">·</span>
    <div class="vf-participants-avatars" data-vf-topic-viewers>
      <?php foreach ($liveTopicMembers as $tm): ?>
        <?php
          $tmName = (string) ($tm['username'] ?? 'Użytkownik');
          $tmInit = View::avatarInitial($tmName);
          $tmBg = View::avatarBgColor($tm['group_color'] ?? null, $tmName);
          $tmAvStyle = View::avatarBgStyle($tm['avatar_url'] ?? null, $tm['group_color'] ?? null, $tmName);
        ?>
        <a href="/member/<?= (int) $tm['id'] ?>-<?= View::e((string) ($tm['slug'] ?? 'profil')) ?>" class="vf-participant-chip">
          <span class="vf-avatar" data-vf-style="width:20px;height:20px;border-radius:6px;font-size:0.64rem;<?= $tmAvStyle ?>" data-vf-avatar-color="<?= View::e($tmBg) ?>">
            <?php if (!empty($tm['avatar_url'])): ?>
              <img src="<?= View::e((string) $tm['avatar_url']) ?>" alt="<?= View::e($tmName) ?>" data-vf-initials="<?= View::e($tmInit) ?>" loading="lazy" decoding="async">
            <?php else: ?>
              <?= View::e($tmInit) ?>
            <?php endif; ?>
          </span>
          <span><?= View::formatUsername($tmName, $tm['group_color'] ?? null, $tm['group_prefix'] ?? null, $tm['group_suffix'] ?? null, $tm['group_name'] ?? null) ?></span>
        </a>
      <?php endforeach; ?>
      <?php if ($liveTopicGuests > 0): ?>
        <span class="vf-u-s116 vf-muted">+ <?= $liveTopicGuests ?> gości</span>
      <?php elseif (empty($liveTopicMembers)): ?>
        <span class="vf-u-s116 vf-muted">Tylko Ty przeglądasz ten temat</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="vf-quick-modal vf-readers-modal" id="vf-topic-readers-modal" data-vf-readers-modal role="dialog" aria-modal="true" aria-labelledby="vf-readers-modal-title" hidden>
  <div class="vf-quick-dialog vf-readers-dialog">
    <div class="vf-u-s410 vf-quick-head">
      <div class="vf-u-s514">
        <span class="vf-readers-modal-ico" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
        </span>
        <div class="vf-u-s1">
          <strong id="vf-readers-modal-title" class="vf-u-s515">Kto przeczytał ten temat</strong>
          <span class="vf-u-s516 vf-muted" data-vf-readers-modal-count><?= count($topicReaders ?? []) ?> <?= count($topicReaders ?? []) === 1 ? 'użytkownik' : 'użytkowników' ?></span>
        </div>
      </div>
      <button type="button" class="vf-icon-btn" data-vf-readers-close aria-label="Zamknij okno czytelników"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
    </div>
    <div class="vf-readers-search-bar" data-vf-readers-search-wrap<?= count($topicReaders ?? []) > 3 ? '' : ' hidden' ?>>
      <input type="search" class="vf-input vf-readers-filter-input" data-vf-readers-filter placeholder="Filtruj po nazwie użytkownika..." autocomplete="off">
    </div>
    <div class="vf-readers-modal-body">
      <div class="vf-readers-grid" data-vf-readers-grid>
        <?php if (empty($topicReaders)): ?>
          <div class="vf-u-s517 vf-muted vf-readers-none">Brak zarejestrowanych odczytów tego wątku.</div>
        <?php else: ?>
          <?php foreach ($topicReaders as $rd): ?>
            <?php
              $rId = (int) ($rd['member_id'] ?? $rd['id'] ?? 0);
              $rName = (string) ($rd['username'] ?? 'Użytkownik');
              $rSlug = (string) ($rd['slug'] ?? 'profil');
              $rInit = View::avatarInitial($rName);
              $rBg = View::avatarBgColor($rd['group_color'] ?? null, $rName);
              $rAvStyle = View::avatarBgStyle($rd['avatar_url'] ?? null, $rd['group_color'] ?? null, $rName);
              $rAt = (int) ($rd['read_at'] ?? 0);
              $rOnline = View::isOnline(isset($rd['last_activity_at']) && $rd['last_activity_at'] !== null ? (int) $rd['last_activity_at'] : null);
            ?>
            <a
              href="/member/<?= $rId ?>-<?= View::e($rSlug) ?>"
              class="vf-reader-item"
              data-vf-reader-item
              data-reader-name="<?= View::e(mb_strtolower($rName)) ?>"
            >
              <span class="vf-avatar" data-vf-style="width:32px;height:32px;border-radius:9px;flex-shrink:0;font-size:0.78rem;<?= $rAvStyle ?>" data-vf-avatar-color="<?= View::e($rBg) ?>">
                <?php if (!empty($rd['avatar_url'])): ?>
                  <img src="<?= View::e((string) $rd['avatar_url']) ?>" alt="<?= View::e($rName) ?>" data-vf-initials="<?= View::e($rInit) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($rInit) ?>
                <?php endif; ?>
                <?php if ($rOnline): ?>
                  <span class="vf-u-s518 vf-avatar-online" title="Aktywny teraz"></span>
                <?php endif; ?>
              </span>
              <span class="vf-reader-meta">
                <span class="vf-reader-name">
                  <?= View::formatUsername($rName, $rd['group_color'] ?? null, $rd['group_prefix'] ?? null, $rd['group_suffix'] ?? null, $rd['group_name'] ?? null) ?>
                </span>
                <span class="vf-reader-date" title="<?= $rAt > 0 ? date('d.m.Y H:i:s', $rAt) : '' ?>">
                  <?= $rAt > 0 ? date('d.m.Y H:i', $rAt) . ' · ' . View::e(View::formatRelativeTime($rAt)) : '—' ?>
                </span>
              </span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
      <div class="vf-muted vf-readers-empty" data-vf-readers-empty hidden>Brak czytelników pasujących do wpisanej frazy.</div>
    </div>
  </div>
</div>

<div class="vf-live-new-banner" data-vf-topic-new-banner hidden>
  <span data-vf-topic-new-text>Pojawiły się nowe odpowiedzi w tym wątku.</span>
  <div class="vf-live-new-actions">
    <button type="button" class="vf-btn vf-btn-sm" data-vf-load-live-posts data-topic-id="<?= (int) $topic['id'] ?>">Załaduj nowe odpowiedzi</button>
    <a href="/topic/<?= (int) $topic['id'] ?>-<?= View::e($topic['slug']) ?>?page=<?= (int) $totalPages ?>" class="vf-btn vf-btn-sm vf-btn-muted">Odśwież stronę</a>
  </div>
</div>

<?php
  $topicPaginationHtml = View::renderPagination(
    (int) ($page ?? 1),
    (int) ($totalPosts ?? count($posts)),
    (int) ($perPage ?? 20),
    '/topic/' . (int) $topic['id'] . '-' . urlencode((string) $topic['slug']),
    'postów'
  );
?>
<?php if ($topicPaginationHtml !== ''): ?>
  <?= $topicPaginationHtml ?>
<?php endif; ?>

<section class="vf-posts-stream" data-vf-posts-container>
  <?php
    $topicAuthorIdInt = (int) ($topic['author_id'] ?? 0);
    $isTopicOwner = !empty($currentUser) && $topicAuthorIdInt > 0 && $topicAuthorIdInt === (int) $currentUser['id'];
    $allowBestAnswer = (int) ($topic['forum_allow_best_answer'] ?? 1) === 1;
    $topicPageNum = max(1, (int) ($page ?? 1));
    $topicPerPageNum = max(1, (int) ($perPage ?? 20));
  ?>
  <?php foreach ($posts as $postIndex => $post): ?>
    <?php
      $pid = (int) $post['id'];
      $postOrdinal = (($topicPageNum - 1) * $topicPerPageNum) + $postIndex + 1;
      $aid = (int) ($post['author_id'] ?? 0);
      $pReact = $postReactions[$pid] ?? ['counts' => [], 'user_reaction' => null];
      $authorName = (string) ($post['member_username'] ?? $post['author_name']);
      $authorInitials = View::avatarInitial($authorName);
      $authorAvBg = View::avatarBgColor($post['group_color'] ?? null, $authorName);
      $authorAvStyle = View::avatarBgStyle($post['avatar_url'] ?? null, $post['group_color'] ?? null, $authorName);
      $authorSlug = (string) ($post['member_slug'] ?? 'profil');
      $isBest = (int) ($topic['best_answer_post_id'] ?? 0) === $pid;
      $authorLast = isset($post['member_last_activity']) ? (int) $post['member_last_activity'] : null;
      $authorJoined = isset($post['member_joined']) ? (int) $post['member_joined'] : null;
      $authorOnline = View::isOnline($authorLast);
      $authorRep = (int) ($post['member_reputation'] ?? 0);
      $authorSolved = (int) ($solvedByAuthor[$aid] ?? 0);
      $authorRank = View::reputationRank($authorRep);
      $isLocalAuthorMod = $aid > 0 && !empty($localModAuthorIds[$aid]) && (int) ($post['member_is_admin'] ?? 0) === 0 && (int) ($post['member_is_moderator'] ?? 0) === 0;
      $authorCover = View::safeMediaUrl($post['member_cover_url'] ?? null);
      $authorBadges = $achievementsByAuthor[$aid] ?? [];
      $authorGroupColor = View::safeGroupColor($post['group_color'] ?? null, '#2563eb');
      $authorStyle = '--vf-group-color:' . View::e($authorGroupColor) . ';';
      if ($authorCover) {
        $authorStyle .= '--vf-cover:url(\'' . View::e($authorCover) . '\');';
      }
      $isOpPost = (int) ($post['is_first_post'] ?? 0) === 1 || ($topicAuthorIdInt > 0 && $aid === $topicAuthorIdInt);
      $isOpReply = (int) ($post['is_first_post'] ?? 0) === 0 && $topicAuthorIdInt > 0 && $aid === $topicAuthorIdInt;
    ?>
    <article class="vf-post vf-post-card vf-surface-card<?= $isBest ? ' vf-best-answer' : '' ?><?= (int) ($post['is_first_post'] ?? 0) === 1 ? ' is-first-post' : '' ?>" id="post-<?= $pid ?>" data-vf-post-item data-post-ordinal="<?= $postOrdinal ?>" data-vf-is-op="<?= $isOpPost ? '1' : '0' ?>" data-post-author-id="<?= $aid ?>" data-post-author-name="<?= View::e($authorName) ?>">
      <div class="vf-post-author<?= $authorCover ? ' has-cover' : ' has-tint' ?>" data-vf-style="<?= $authorStyle ?>">
        <div class="vf-author-cover-band<?= $authorCover ? '' : ' is-tint' ?>" aria-hidden="true"><?php if (!$authorCover): ?><span class="vf-author-cover-dots"></span><?php endif; ?></div>
        <div class="vf-author-inner">
          <div class="vf-author-card-top">
            <div class="vf-author-avatar-wrap">
              <a<?= $aid > 0 ? ' href="/member/' . $aid . '-' . View::e($authorSlug) . '"' : '' ?> class="vf-avatar vf-author-avatar-lg"<?= $authorAvStyle !== '' ? ' data-vf-style="' . $authorAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($authorAvBg) ?>">
                <?php if (!empty($post['avatar_url'])): ?>
                  <img src="<?= View::e((string) $post['avatar_url']) ?>" alt="<?= View::e($authorName) ?>" data-vf-initials="<?= View::e($authorInitials) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($authorInitials) ?>
                <?php endif; ?>
              </a>
              <?php if ($authorOnline): ?>
                <span class="vf-avatar-online" title="Aktywny teraz" aria-label="Aktywny teraz"></span>
              <?php endif; ?>
            </div>
            <div class="vf-author-identity">
              <?php if ($aid > 0): ?>
                <a href="/member/<?= $aid ?>-<?= View::e($authorSlug) ?>" class="vf-author-nick">
                  <?= View::formatUsername($authorName, $post['group_color'] ?? null, $post['group_prefix'] ?? null, $post['group_suffix'] ?? null, $post['group_name'] ?? null) ?>
                </a>
              <?php else: ?>
                <div class="vf-author-nick"><?= View::formatUsername($authorName, $post['group_color'] ?? null, $post['group_prefix'] ?? null, $post['group_suffix'] ?? null, $post['group_name'] ?? null) ?></div>
              <?php endif; ?>
              <div class="vf-author-group-line">
                <span class="vf-author-primary-group">
                  <?= View::formatGroupName(
                    (string) ($post['group_name'] ?? 'Użytkownik'),
                    $post['group_color'] ?? null,
                    $post['group_prefix'] ?? null,
                    $post['group_suffix'] ?? null
                  ) ?>
                </span>
                <?php if ($isLocalAuthorMod): ?>
                  <span class="vf-meta-sep" aria-hidden="true">·</span>
                  <span class="vf-author-local-mod">Mod działu</span>
                <?php endif; ?>
                <span class="vf-author-mob-rank-inline">
                  <span class="vf-meta-sep" aria-hidden="true">·</span>
                  <span data-vf-style="color:<?= View::e($authorRank['color']) ?>;"><?= View::e($authorRank['label']) ?></span>
                </span>
              </div>
              <?php
                $postSecGroups = is_array($authorSecondaryGroups[$aid] ?? null) ? $authorSecondaryGroups[$aid] : [];
              ?>
              <?php if ($postSecGroups !== []): ?>
                <div class="vf-author-sec-groups" aria-label="Inne grupy użytkownika">
                  <?php foreach ($postSecGroups as $psg): ?>
                    <span class="vf-author-sec-group-item">
                      <?= View::formatGroupName(
                        (string) ($psg['name'] ?? ''),
                        $psg['color_hex'] ?? null,
                        $psg['prefix_html'] ?? null,
                        $psg['suffix_html'] ?? null
                      ) ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <?php if (!empty($post['member_title'])): ?>
                <div class="vf-author-subtitle"><?= View::e((string) $post['member_title']) ?></div>
              <?php endif; ?>
            </div>
            <?php
              $authorOnlineSec = $aid > 0 ? (int) (($onlineTimeByAuthor ?? [])[$aid] ?? 0) : 0;
              $authorOnlineFmt = OnlineTimeRepository::formatDuration($authorOnlineSec);
            ?>
            <div class="vf-author-mobile-right">
              <div class="vf-author-mobile-stats">
                <div class="vf-author-mob-stat-posts"><strong><?= (int) ($post['member_posts'] ?? 0) ?></strong> <span>post.</span></div>
                <div class="vf-author-mob-stat-rep"><strong data-vf-author-rep="<?= $aid ?>"><?= $authorRep ?></strong> <span>rep.</span></div>
                <?php if ($aid > 0): ?>
                  <div class="vf-author-mob-stat-time" title="Łączny czas online na forum"><strong><?= View::e($authorOnlineFmt) ?></strong> <span>online</span></div>
                <?php endif; ?>
              </div>
              <?php if ($aid > 0): ?>
                <div class="vf-author-mobile-quick">
                  <a href="/member/<?= $aid ?>-<?= View::e($authorSlug) ?>" class="vf-author-mob-ico" title="Profil użytkownika" aria-label="Profil użytkownika">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                  </a>
                  <?php if (!empty($currentUser) && (int) $currentUser['id'] !== $aid): ?>
                    <a href="/messages/compose/<?= $aid ?>" class="vf-author-mob-ico" title="Wyślij prywatną wiadomość" aria-label="Wyślij prywatną wiadomość">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                    </a>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="vf-author-rank-block">
            <div class="vf-author-meta-row is-centered">
              <span class="vf-author-rank" data-vf-style="color:<?= View::e($authorRank['color']) ?>;">
                <?= View::e($authorRank['label']) ?>
              </span>
              <?php if (!$authorOnline): ?>
                <span class="vf-meta-sep" aria-hidden="true">·</span>
                <span class="vf-author-presence" title="<?= View::e(View::presenceText($authorLast, $authorJoined)) ?>">
                  <span><?= View::e(View::formatRelativeTime($authorLast ?: $authorJoined)) ?></span>
                </span>
              <?php endif; ?>
            </div>
            <div class="vf-author-rank-bar" title="<?= $authorRank['next_at'] !== null ? ('Postęp do kolejnej rangi (' . $authorRep . '/' . $authorRank['next_at'] . ' pkt)') : 'Najwyższa ranga społeczności' ?>">
              <span data-vf-style="width:<?= (int) ($authorRank['pct'] ?? 100) ?>%;background:<?= View::e($authorRank['color']) ?>;"></span>
            </div>
          </div>

          <div class="vf-author-stat-strip">
            <div class="vf-author-stat-col">
              <strong><?= (int) ($post['member_posts'] ?? 0) ?></strong>
              <span>Posty</span>
            </div>
            <div class="vf-author-stat-col">
              <strong class="is-accent" data-vf-author-rep="<?= $aid ?>"><?= $authorRep ?></strong>
              <span>Rep.</span>
            </div>
            <div class="vf-author-stat-col">
              <strong class="is-solved"><?= $authorSolved ?></strong>
              <span>Rozw.</span>
            </div>
          </div>

          <?php if ($aid > 0): ?>
            <div class="vf-author-online-pill" title="Łączny aktywny czas spędzony na forum">
              <span class="vf-author-online-pill-lbl">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Czas online</span>
              </span>
              <strong class="vf-mono"><?= View::e($authorOnlineFmt) ?></strong>
            </div>
          <?php endif; ?>

          <?php if ($authorBadges !== []): ?>
            <div class="vf-author-badges" aria-label="Odblokowane osiągnięcia">
              <?php foreach (array_slice($authorBadges, 0, 5) as $aBadge): ?>
                <?php
                  $aBadgeColor = View::safeGroupColor($aBadge['color_hex'] ?? null, '#2563eb');
                  $aBadgeRuleType = (string) ($aBadge['rule_type'] ?? 'manual');
                  $aBadgeThresh = (int) ($aBadge['rule_threshold'] ?? 1);
                  $aBadgeRuleLabel = match ($aBadgeRuleType) {
                    'posts_count'       => 'Próg: min. ' . $aBadgeThresh . ' postów',
                    'topics_count'      => 'Próg: min. ' . $aBadgeThresh . ' tematów',
                    'reputation_points' => 'Próg: min. ' . $aBadgeThresh . ' pkt reputacji',
                    'solved_count'      => 'Próg: min. ' . $aBadgeThresh . ' rozwiązań',
                    default             => !empty($aBadge['awarded_by_name'])
                      ? ('Przyznane przez ' . (string) $aBadge['awarded_by_name'])
                      : 'Odznaka specjalna',
                  };
                  $aBadgeDate = !empty($aBadge['awarded_at']) ? date('d.m.Y', (int) $aBadge['awarded_at']) : '';
                ?>
                <span
                  class="vf-author-badge-ico"
                  tabindex="0"
                  data-vf-ach-badge="1"
                  data-ach-title="<?= View::e((string) $aBadge['title']) ?>"
                  data-ach-desc="<?= View::e((string) ($aBadge['description'] ?? '')) ?>"
                  data-ach-note="<?= View::e((string) ($aBadge['note'] ?? '')) ?>"
                  data-ach-rule="<?= View::e($aBadgeRuleLabel) ?>"
                  data-ach-date="<?= View::e($aBadgeDate) ?>"
                  data-ach-color="<?= View::e($aBadgeColor) ?>"
                  data-vf-style="--badge-c:<?= View::e($aBadgeColor) ?>;color:<?= View::e($aBadgeColor) ?>;background:color-mix(in srgb, <?= View::e($aBadgeColor) ?> 14%, transparent);"
                  aria-label="Osiągnięcie: <?= View::e((string) $aBadge['title']) ?>"
                ><?= View::achievementIconSvg((string) ($aBadge['icon'] ?? 'trophy')) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php
            $mCustom = json_decode((string) ($post['member_custom_fields'] ?? '{}'), true);
            if (!is_array($mCustom)) { $mCustom = []; }
            $postVisibleFields = [];
            foreach (($profileFields ?? []) as $pf) {
              if ((int) ($pf['show_in_post'] ?? 0) === 1) {
                $val = trim((string) ($mCustom[$pf['field_key']] ?? ''));
                if ($val !== '') {
                  $postVisibleFields[] = ['label' => (string) $pf['label'], 'value' => $val];
                }
              }
            }
          ?>
          <?php if ($postVisibleFields !== []): ?>
            <div class="vf-author-custom-fields">
              <?php foreach ($postVisibleFields as $pvf): ?>
                <div><span><?= View::e($pvf['label']) ?></span><strong><?= View::e($pvf['value']) ?></strong></div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($aid > 0): ?>
            <div class="vf-author-footer-links">
              <a href="/member/<?= $aid ?>-<?= View::e($authorSlug) ?>" title="Otwórz profil użytkownika">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Profil</span>
              </a>
              <?php if (!empty($currentUser) && (int) $currentUser['id'] !== $aid): ?>
                <span class="vf-meta-sep" aria-hidden="true">·</span>
                <a href="/messages/compose/<?= $aid ?>" title="Wyślij wiadomość prywatną">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                  <span>Wiadomość</span>
                </a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <div class="vf-post-body">
        <?php $pCreatedAt = (int) ($post['created_at'] ?? 0); ?>
        <div class="vf-post-head-bar">
          <span class="vf-post-head-meta">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            <span title="Opublikowano: <?= date('d.m.Y H:i', $pCreatedAt) ?>"><?= View::e(View::formatRelativeTime($pCreatedAt)) ?></span>
            <?php if ($isOpReply): ?>
              <span class="vf-op-badge">Autor wątku</span>
            <?php endif; ?>
            <?php if (!empty($post['edited_at'])): ?>
              <span class="vf-post-edited-meta" title="Edytowano: <?= date('d.m.Y H:i', (int) $post['edited_at']) ?>" aria-label="Edytowano <?= View::e(View::formatRelativeTime((int) $post['edited_at'])) ?>">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
                <span><?= View::e(View::formatRelativeTime((int) $post['edited_at'])) ?></span>
              </span>
            <?php endif; ?>
            <?php if ($isBest): ?>
              <span class="vf-u-s519 vf-solved-badge"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span>Najlepsza odpowiedź</span></span>
            <?php endif; ?>
          </span>
          <span class="vf-post-head-right">
            <?php if ($allowBestAnswer && (int) $post['is_first_post'] === 0 && ($isTopicOwner || $isModInForum)): ?>
              <form method="post" action="/topic/<?= (int) $topic['id'] ?>/best-answer" class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="post_id" value="<?= $pid ?>">
                <button type="submit" class="vf-post-solve-btn<?= $isBest ? ' is-solved' : '' ?>">
                  <?= $isBest ? 'Cofnij rozwiązanie' : 'Oznacz jako rozwiązanie' ?>
                </button>
              </form>
            <?php endif; ?>
            <a href="#post-<?= $pid ?>" class="vf-permalink-link" data-vf-copy-link="#post-<?= $pid ?>" title="Kliknij, aby skopiować link do posta #<?= $postOrdinal ?>">#<?= $postOrdinal ?></a>
          </span>
        </div>
        <div class="vf-post-content" data-vf-post-content="<?= $pid ?>"><?= View::renderCustomEmojis(HtmlSanitizer::clean((string) $post['content_html']), $customEmojis ?? []) ?></div>

        <?php $pAttachments = $postAttachments[$pid] ?? []; ?>
        <?php if ($pAttachments !== []): ?>
          <?php
            $imgAtts = array_values(array_filter($pAttachments, static fn (array $a): bool => (int) ($a['is_image'] ?? 0) === 1));
            $fileAtts = array_values(array_filter($pAttachments, static fn (array $a): bool => (int) ($a['is_image'] ?? 0) === 0));
          ?>
          <div class="vf-attachments-block">
            <?php if ($imgAtts !== []): ?>
              <div class="vf-attach-images">
                <?php foreach ($imgAtts as $imgA): ?>
                  <button type="button" class="vf-attach-img-btn" data-vf-lightbox-src="/attachment/<?= (int) $imgA['id'] ?>/download" data-vf-lightbox-alt="<?= View::e((string) $imgA['original_name']) ?>" title="<?= View::e((string) $imgA['original_name']) ?>">
                    <img src="/attachment/<?= (int) $imgA['id'] ?>/download" alt="<?= View::e((string) $imgA['original_name']) ?>" class="vf-attach-img" loading="lazy" decoding="async">
                  </button>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <?php if ($fileAtts !== []): ?>
              <div class="vf-attach-files">
                <?php foreach ($fileAtts as $fileA): ?>
                  <?php
                    $fBytes = (int) ($fileA['file_size'] ?? 0);
                    $fSize = $fBytes >= 1048576 ? number_format($fBytes / 1048576, 1, ',', ' ') . ' MB' : max(1, (int) round($fBytes / 1024)) . ' KB';
                  ?>
                  <a href="/attachment/<?= (int) $fileA['id'] ?>/download" class="vf-attach-file-card">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                    <span class="vf-attach-file-name"><?= View::e((string) $fileA['original_name']) ?></span>
                    <span class="vf-u-s520 vf-muted"><?= View::e($fSize) ?> · <?= (int) $fileA['downloads_count'] ?> pobr.</span>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php
          $mnPerms = is_array($modNotePerms ?? null)
            ? $modNotePerms
            : ['can_add' => !empty($isModInForum), 'can_edit' => !empty($isModInForum), 'can_delete' => !empty($isModInForum)];
          $hasModNote = !empty($post['mod_note']);
          $canToggleModNote = $hasModNote
            ? (!empty($mnPerms['can_edit']) || !empty($mnPerms['can_delete']))
            : !empty($mnPerms['can_add']);
          $canSubmitModNote = $hasModNote ? !empty($mnPerms['can_edit']) : !empty($mnPerms['can_add']);
        ?>
        <?php if ($hasModNote): ?>
          <?php $mnMeta = View::modNoteMeta($post['mod_note_type'] ?? 'warning'); ?>
          <div class="vf-mod-note is-<?= View::e($mnMeta['type']) ?>" role="note" aria-label="<?= View::e($mnMeta['label']) ?>">
            <div class="vf-mod-note-head">
              <span class="vf-mod-note-title">
                <?= $mnMeta['icon_svg'] ?>
                <span><?= View::e($mnMeta['label']) ?></span>
              </span>
              <span class="vf-mod-note-meta">
                <?= View::e((string) ($post['mod_note_author'] ?? 'Moderator')) ?>
                <?php if (!empty($post['mod_note_at'])): ?>
                  · <?= View::e(View::formatRelativeTime((int) $post['mod_note_at'])) ?>
                <?php endif; ?>
                <?php if (!empty($mnPerms['can_edit']) || !empty($mnPerms['can_delete'])): ?>
                  <span class="vf-mod-note-actions">
                    <?php if (!empty($mnPerms['can_edit'])): ?>
                      <button
                        type="button"
                        class="vf-mod-note-act-btn"
                        data-vf-toggle-target="vf-mod-note-<?= $pid ?>"
                        title="Edytuj notatkę moderatora"
                      >Edytuj</button>
                    <?php endif; ?>
                    <?php if (!empty($mnPerms['can_delete'])): ?>
                      <form method="post" action="/post/<?= $pid ?>/mod-note" class="vf-u-s62">
                        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                        <input type="hidden" name="clear_note" value="1">
                        <button type="submit" class="vf-mod-note-act-btn is-danger" title="Usuń notatkę moderatora">Usuń</button>
                      </form>
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
              </span>
            </div>
            <div class="vf-mod-note-body"><?= nl2br(View::e((string) $post['mod_note'])) ?></div>
          </div>
        <?php endif; ?>

        <?php $sigText = trim((string) ($post['member_signature'] ?? '')); ?>
        <?php if ($sigText !== ''): ?>
          <div class="vf-post-signature"><?= View::e($sigText) ?></div>
        <?php endif; ?>

        <?php
          $userReactionId = $pReact['user_reaction'] ?? null;
          $activeDef = null;
          $totalReactions = 0;
          $summaryIcons = [];
          $summaryColor = '';
          $dominantCount = 0;
          foreach (($reactionDefs ?? []) as $rDef) {
            $rid = (int) $rDef['id'];
            $cnt = (int) ($pReact['counts'][$rid] ?? 0);
            $totalReactions += $cnt;
            if ($cnt > 0) {
              $summaryIcons[] = View::renderReactionIcon($rDef, 16);
              if ($cnt > $dominantCount) {
                $dominantCount = $cnt;
                $summaryColor = View::reactionColorHex($rDef);
              }
            }
            if ($userReactionId === $rid) {
              $activeDef = $rDef;
            }
          }
          $firstDef = $reactionDefs[0] ?? ['code' => 'like', 'label' => 'Lubię to', 'emoji' => '👍'];
          $activeReactColor = $activeDef ? View::reactionColorHex($activeDef) : View::reactionColorHex($firstDef);
          if ($activeDef !== null) {
            $summaryColor = $activeReactColor;
          } elseif ($summaryColor === '') {
            $summaryColor = View::reactionColorHex($firstDef);
          }
          $btnIconHtml = $activeDef ? View::renderReactionIcon($activeDef, 14) : View::renderReactionIcon($firstDef, 14);
          $btnLabel = $activeDef ? (string) $activeDef['label'] : (string) ($firstDef['label'] ?? 'Lubię to');
        ?>
        <?php
          $isOwnPost = !empty($currentUser) && (int) $currentUser['id'] === $aid;
          $canEdit = !empty($currentUser) && (
              ((int) $post['author_id'] === (int) $currentUser['id'] && !empty($forumPerms['can_edit_own']))
              || $isModInForum
          );
          $canReport = !empty($currentUser) && !empty($forumPerms['can_report']);
          $canModPost = $isModInForum && (int) $post['is_first_post'] === 0;
        ?>
        <div class="vf-post-footer-bar" data-vf-react-widget="<?= $pid ?>">
          <div class="vf-post-footer-left">
            <?php if (!empty($currentUser) && !$isOwnPost): ?>
              <?php $activePts = $activeDef ? (int) ($activeDef['points'] ?? 0) : 0; ?>
              <div class="vf-react-picker-wrap">
                <button
                  type="button"
                  class="vf-react-trigger<?= $activeDef ? ' is-active' : '' ?>"
                  data-vf-react-trigger
                  data-vf-style="--vf-react-color:<?= View::e($activeReactColor) ?>;"
                  aria-expanded="false"
                  aria-haspopup="true"
                >
                  <span class="vf-react-trigger-ico" data-vf-react-emoji><?= $btnIconHtml ?></span>
                  <span class="vf-react-trigger-label" data-vf-react-label><?= View::e($btnLabel) ?></span>
                  <span class="vf-react-trigger-pts" data-vf-react-pts<?= (!$activeDef || $activePts <= 0) ? ' hidden' : '' ?>>+<?= $activePts ?></span>
                </button>

                <div class="vf-react-popover" data-vf-react-popover role="menu" aria-label="Wybierz reakcję">
                  <?php foreach (($reactionDefs ?? []) as $rDef): ?>
                    <?php
                      $rid = (int) $rDef['id'];
                      $rPts = (int) ($rDef['points'] ?? 0);
                      $rIconHtml = View::renderReactionIcon($rDef, 19);
                      $rIconUrl = View::safeMediaUrl($rDef['icon_url'] ?? null) ?? '';
                      $rEmojiText = trim((string) ($rDef['emoji'] ?? '')) !== '' ? (string) $rDef['emoji'] : '👍';
                      $rColorHex = View::reactionColorHex($rDef);
                      $isMine = $userReactionId === $rid;
                      $rTipText = (string) $rDef['label'];
                    ?>
                    <form method="post" action="/post/<?= $pid ?>/react" data-vf-react-form class="vf-react-option-form">
                      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                      <input type="hidden" name="reaction_id" value="<?= $rid ?>">
                      <button
                        type="submit"
                        class="vf-react-option<?= $isMine ? ' is-selected' : '' ?>"
                        data-reaction-id="<?= $rid ?>"
                        data-reaction-emoji="<?= View::e($rEmojiText) ?>"
                        data-reaction-icon-url="<?= View::e($rIconUrl) ?>"
                        data-reaction-label="<?= View::e($rDef['label']) ?>"
                        data-reaction-points="<?= $rPts ?>"
                        data-reaction-color="<?= View::e($rColorHex) ?>"
                        data-vf-style="--vf-react-color:<?= View::e($rColorHex) ?>;"
                        title="<?= View::e($rTipText) ?>"
                        aria-label="<?= View::e($rTipText) ?>"
                      >
                        <span class="vf-react-option-ico"><?= $rIconHtml ?></span>
                        <span class="vf-react-option-label"><?= View::e($rDef['label']) ?></span>
                      </button>
                    </form>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php elseif (empty($currentUser)): ?>
              <span class="vf-u-s17 vf-muted">Zaloguj się, aby zareagować</span>
            <?php endif; ?>

            <?php if (!$isOwnPost || $totalReactions > 0): ?>
              <div class="vf-u-s359">
                <button
                  type="button"
                  class="vf-react-summary<?= $activeDef ? ' is-mine' : '' ?>"
                  data-vf-react-summary
                  data-post-id="<?= $pid ?>"
                  title="Kliknij, aby zobaczyć kto zareagował"
                  data-vf-style="--vf-react-color:<?= View::e($summaryColor) ?>;"<?= $totalReactions === 0 ? ' hidden' : '' ?>
                >
                  <span class="vf-react-summary-icons" data-vf-react-summary-icons><?= implode('', array_slice($summaryIcons, 0, 3)) ?></span>
                  <span class="vf-react-summary-count" data-vf-react-summary-count><?= $totalReactions ?></span>
                </button>
                <div class="vf-reactors-popover" data-vf-reactors-popover="<?= $pid ?>"></div>
              </div>
            <?php endif; ?>
          </div>

          <div class="vf-post-actions-compact">
            <?php if (!empty($currentUser)): ?>
              <button
                type="button"
                class="vf-post-ico-btn"
                data-vf-quote-btn
                data-quote-author="<?= View::e($authorName) ?>"
                data-quote-post-id="<?= $pid ?>"
                data-tooltip="Cytuj wypowiedź"
                aria-label="Cytuj wypowiedź"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/></svg>
              </button>
              <button
                type="button"
                class="vf-post-ico-btn vf-mq-btn"
                data-vf-multiquote-btn
                data-quote-author="<?= View::e($authorName) ?>"
                data-quote-post-id="<?= $pid ?>"
                aria-pressed="false"
                data-tooltip="Dodaj do multi-cytatu"
                aria-label="Dodaj wypowiedź do multi-cytatu"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8Z"/><path d="M15 3v4a2 2 0 0 0 2 2h4"/><path d="M12 12v6"/><path d="M9 15h6"/></svg>
              </button>
              <?php if ($aid > 0): ?>
                <button
                  type="button"
                  class="vf-post-ico-btn"
                  data-vf-mention-btn
                  data-mention-id="<?= $aid ?>"
                  data-mention-username="<?= View::e($authorName) ?>"
                  data-mention-slug="<?= View::e($authorSlug) ?>"
                  data-mention-color="<?= View::e(View::safeGroupColor($post['group_color'] ?? null)) ?>"
                  data-tooltip="Oznacz @<?= View::e($authorName) ?>"
                  aria-label="Wspomnij @<?= View::e($authorName) ?> w odpowiedzi"
                >
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg>
                </button>
              <?php endif; ?>
            <?php endif; ?>
            <?php if ($canEdit): ?>
              <button
                type="button"
                class="vf-post-ico-btn"
                data-vf-toggle-target="vf-edit-post-<?= $pid ?>"
                aria-expanded="false"
                data-tooltip="Edytuj post"
                aria-label="Edytuj post"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
              </button>
            <?php endif; ?>
            <button
              type="button"
              class="vf-post-ico-btn"
              data-vf-copy-link="#post-<?= $pid ?>"
              data-tooltip="Kopiuj link do posta"
              aria-label="Kopiuj link do posta"
            >
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
            </button>
            <?php if ($canReport): ?>
              <button
                type="button"
                class="vf-post-ico-btn"
                data-vf-toggle-target="vf-report-post-<?= $pid ?>"
                aria-expanded="false"
                data-tooltip="Zgłoś post"
                aria-label="Zgłoś post"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" x2="4" y1="22" y2="15"/></svg>
              </button>
            <?php endif; ?>
            <?php if ($canToggleModNote): ?>
              <button
                type="button"
                class="vf-post-ico-btn<?= $hasModNote ? ' is-accent' : '' ?>"
                data-vf-toggle-target="vf-mod-note-<?= $pid ?>"
                aria-expanded="false"
                data-tooltip="<?= $hasModNote ? (!empty($mnPerms['can_edit']) ? 'Edytuj notatkę moderatora' : 'Usuń notatkę moderatora') : 'Dodaj notatkę moderatora' ?>"
                aria-label="Notatka moderatora"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
              </button>
            <?php endif; ?>
            <?php if ($canModPost): ?>
              <form method="post" action="/mod/post/toggle-approve" class="vf-u-s521">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="post_id" value="<?= $pid ?>">
                <input type="hidden" name="action" value="hide">
                <input type="hidden" name="redirect" value="/topic/<?= (int) $topic['id'] ?>">
                <button type="submit" class="vf-post-ico-btn" data-tooltip="Ukryj post (Mod)" aria-label="Ukryj post (Mod)">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/></svg>
                </button>
              </form>
              <form method="post" action="/post/<?= $pid ?>/delete" data-vf-confirm-delete class="vf-u-s521">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <button type="submit" class="vf-post-ico-btn is-danger" data-tooltip="Usuń post (Mod)" data-confirm-label="Potwierdź?" aria-label="Usuń post (Mod)">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                </button>
              </form>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($canToggleModNote): ?>
          <?php
            $curNoteType = (string) ($post['mod_note_type'] ?? 'warning');
            $allNoteTypes = View::allModNoteTypes();
            $modPresets = [
              ['type' => 'info',    'label' => 'Info: trzymajmy się tematu', 'text' => 'Prosimy o utrzymanie dyskusji w temacie wątku oraz stosowanie precyzyjnych przykładów.'],
              ['type' => 'warning', 'label' => 'Ostrzeżenie: kultura',        'text' => 'Upomnienie moderatorskie: prosimy o zachowanie kultury wypowiedzi i wzajemnego szacunku.'],
              ['type' => 'danger',  'label' => 'Naruszenie: edycja treści',  'text' => 'Treść posta została zmodyfikowana przez moderację z powodu naruszenia regulaminu społeczności.'],
              ['type' => 'success', 'label' => 'Zweryfikowano',              'text' => 'Informacje oraz załączniki w tym poście zostały zweryfikowane i zatwierdzone przez moderację.'],
              ['type' => 'rule',    'label' => 'Decyzja regulaminowa',       'text' => 'Decyzja moderacji zgodna z regulaminem forum. Wszelkie odwołania prosimy kierować przez prywatną wiadomość.'],
            ];
          ?>
          <div class="vf-u-s522 vf-inline-panel vf-subbox" id="vf-mod-note-<?= $pid ?>" hidden>
            <form method="post" action="/post/<?= $pid ?>/mod-note" class="vf-u-s172">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <label class="vf-u-s523">Oficjalna notatka moderacyjna widoczna pod tym postem</label>
              <?php if ($canSubmitModNote): ?>
                <div class="vf-mod-note-type-grid" role="radiogroup" aria-label="Typ notatki moderacyjnej">
                  <?php foreach ($allNoteTypes as $ntKey => $ntMeta): ?>
                    <label class="vf-mod-type-opt is-<?= View::e($ntKey) ?>">
                      <input type="radio" name="mod_note_type" value="<?= View::e($ntKey) ?>"<?= $curNoteType === $ntKey ? ' checked' : '' ?>>
                      <span class="vf-mod-type-pill">
                        <?= $ntMeta['icon_svg'] ?>
                        <span><?= View::e($ntMeta['short']) ?></span>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </div>
                <div class="vf-mod-preset-row">
                  <span class="vf-u-s115 vf-muted">Szablony:</span>
                  <?php foreach ($modPresets as $mp): ?>
                    <button
                      type="button"
                      class="vf-mod-preset-btn"
                      data-vf-mod-preset
                      data-preset-type="<?= View::e($mp['type']) ?>"
                      data-preset-text="<?= View::e($mp['text']) ?>"
                    ><?= View::e($mp['label']) ?></button>
                  <?php endforeach; ?>
                </div>
                <textarea name="mod_note" rows="2" maxlength="1000" class="vf-textarea" placeholder="Wpisz treść notatki moderacyjnej lub wybierz szybki szablon powyżej..."><?= View::e((string) ($post['mod_note'] ?? '')) ?></textarea>
              <?php else: ?>
                <p class="vf-u-s524 vf-muted">Twoja grupa ma uprawnienie wyłącznie do usuwania istniejących notatek moderacyjnych.</p>
              <?php endif; ?>
              <div class="vf-u-s8">
                <?php if ($canSubmitModNote): ?>
                  <button type="submit" class="vf-btn vf-btn-sm">Zapisz notatkę</button>
                <?php endif; ?>
                <?php if ($hasModNote && !empty($mnPerms['can_delete'])): ?>
                  <button type="submit" name="clear_note" value="1" class="vf-btn vf-btn-sm vf-btn-danger">Usuń notatkę</button>
                <?php endif; ?>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-toggle-target="vf-mod-note-<?= $pid ?>">Anuluj</button>
              </div>
            </form>
          </div>
        <?php endif; ?>

        <?php if ($canEdit): ?>
          <div class="vf-u-s522 vf-inline-panel vf-subbox" id="vf-edit-post-<?= $pid ?>" hidden>
            <form method="post" action="/post/<?= $pid ?>/edit" enctype="multipart/form-data" class="vf-u-s172">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <textarea name="content" rows="4" class="vf-textarea" data-vf-wysiwyg required><?= View::e((string) $post['content_html']) ?></textarea>
              <div class="vf-attach-picker">
                <label class="vf-attach-drop">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                  <span>Dodaj nowe załączniki</span>
                  <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.cfg,.ini,.json,.xml,.zip,.sql" data-vf-attach-input hidden>
                </label>
                <div class="vf-attach-preview-list" data-vf-attach-preview hidden></div>
              </div>
              <div class="vf-u-s8">
                <button type="submit" class="vf-btn vf-btn-sm">Zapisz zmiany</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-toggle-target="vf-edit-post-<?= $pid ?>">Anuluj</button>
              </div>
            </form>
            <?php if (!empty($pAttachments)): ?>
              <div class="vf-u-s525">
                <span class="vf-u-s526 vf-muted">Obecne załączniki tego posta:</span>
                <?php foreach ($pAttachments as $attRow): ?>
                  <form method="post" action="/attachment/<?= (int) $attRow['id'] ?>/delete" class="vf-u-s527">
                    <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                    <span class="vf-u-s454"><?= View::e((string) $attRow['original_name']) ?></span>
                    <button type="submit" class="vf-u-s528 vf-btn vf-btn-sm vf-btn-danger">Usuń plik</button>
                  </form>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($canReport): ?>
          <div class="vf-u-s529 vf-inline-panel vf-subbox" id="vf-report-post-<?= $pid ?>" hidden>
            <form method="post" action="/post/<?= $pid ?>/report" class="vf-u-s186">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <select name="category" class="vf-input">
                <option value="spam">Spam / reklama</option>
                <option value="harassment">Naruszenie kultury / obraźliwa treść</option>
                <option value="offtopic">Niezgodne z działem</option>
                <option value="other">Inny powód</option>
              </select>
              <input type="text" name="reason" maxlength="500" class="vf-input" placeholder="Opisz powód zgłoszenia..." required>
              <div class="vf-u-s8">
                <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger-solid">Wyślij zgłoszenie</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-toggle-target="vf-report-post-<?= $pid ?>">Anuluj</button>
              </div>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
</section>

<?php
  $prevAdjTopic = is_array($adjacentTopics['prev'] ?? null) ? $adjacentTopics['prev'] : null;
  $nextAdjTopic = is_array($adjacentTopics['next'] ?? null) ? $adjacentTopics['next'] : null;
?>
<?php if ($prevAdjTopic !== null || $nextAdjTopic !== null): ?>
  <nav class="vf-topic-adjacent-nav" aria-label="Nawigacja między tematami w dziale">
    <?php if ($prevAdjTopic !== null): ?>
      <a href="/topic/<?= (int) $prevAdjTopic['id'] ?>-<?= urlencode((string) ($prevAdjTopic['slug'] ?? 'temat')) ?>" class="vf-card vf-surface-card vf-glow-card vf-pressable vf-topic-adj-card is-prev">
        <span class="vf-topic-adj-dir">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
          <span>Poprzedni temat w dziale</span>
        </span>
        <strong class="vf-topic-adj-title"><?= View::e((string) $prevAdjTopic['title']) ?></strong>
      </a>
    <?php else: ?>
      <div class="vf-topic-adj-spacer" aria-hidden="true"></div>
    <?php endif; ?>
    <?php if ($nextAdjTopic !== null): ?>
      <a href="/topic/<?= (int) $nextAdjTopic['id'] ?>-<?= urlencode((string) ($nextAdjTopic['slug'] ?? 'temat')) ?>" class="vf-card vf-surface-card vf-glow-card vf-pressable vf-topic-adj-card is-next">
        <span class="vf-topic-adj-dir">
          <span>Następny temat w dziale</span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
        </span>
        <strong class="vf-topic-adj-title"><?= View::e((string) $nextAdjTopic['title']) ?></strong>
      </a>
    <?php endif; ?>
  </nav>
<?php endif; ?>

<?php if ($topicPaginationHtml !== ''): ?>
  <?= $topicPaginationHtml ?>
<?php endif; ?>

<?php if (!empty($currentUser) && !empty($forumPerms['can_reply']) && (!$isTopicLocked || $isModInForum)): ?>
  <?php
    $replyUserName = (string) ($currentUser['username'] ?? 'Użytkownik');
    $replyUserInit = View::avatarInitial($replyUserName);
    $replyUserColor = $currentUser['color_hex'] ?? $currentUser['group_color'] ?? null;
    $replyUserBg = View::avatarBgColor($replyUserColor, $replyUserName);
    $replyUserAvStyle = View::avatarBgStyle($currentUser['avatar_url'] ?? null, $replyUserColor, $replyUserName);
  ?>
  <section class="vf-card vf-surface-card vf-reply-composer-card" id="reply-box" data-vf-draft-topic="<?= (int) $topic['id'] ?>">
    <div class="vf-card-head vf-card-head-flex vf-reply-composer-head">
      <div class="vf-reply-composer-author">
        <div>
          <strong class="vf-u-s530">Dodaj odpowiedź</strong>
          <?php if ((int) ($topic['forum_require_approval'] ?? 0) === 1 && !$isModInForum): ?>
            <span class="vf-u-s531 vf-muted">Wymaga akceptacji moderatora</span>
          <?php endif; ?>
        </div>
      </div>
      <div class="vf-u-s225">
        <?php if ($eligibleModTemplates !== []): ?>
          <button type="button" class="vf-u-s532 vf-topic-tool is-modtpl" data-vf-open-modtpl="vf-modtpl-panel">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="15" x2="15" y2="15"/><line x1="9" y1="11" x2="15" y2="11"/></svg>
            <span>Wszystkie szablony (<?= count($eligibleModTemplates) ?>)</span>
          </button>
        <?php endif; ?>
        <span class="vf-draft-status" data-vf-draft-status hidden>
          <span data-vf-draft-label>Zapisano szkic</span>
          <button type="button" class="vf-draft-clear-btn" data-vf-draft-clear>Wyczyść</button>
        </span>
      </div>
    </div>

    <?php if ($eligibleModTemplates !== []): ?>
      <div class="vf-reply-quick-tpls" aria-label="Szybkie szablony odpowiedzi">
        <span class="vf-reply-quick-tpls-label">Szybkie szablony:</span>
        <?php foreach (array_slice($eligibleModTemplates, 0, 6) as $qMt): ?>
          <?php
            $qMtColor = preg_match('/^#[0-9a-f]{6}$/i', (string) ($qMt['color_hex'] ?? '')) ? (string) $qMt['color_hex'] : '#2563eb';
            $qMtResolvedHtml = \VeloForum\Repository\ModTemplateRepository::renderHtml((string) ($qMt['content_html'] ?? ''), [
              'topic_title'    => (string) ($topic['title'] ?? ''),
              'topic_author'   => (string) ($topic['author_name'] ?? 'Użytkownik'),
              'moderator_name' => (string) ($currentUser['username'] ?? 'Moderator'),
              'forum_name'     => (string) ($topic['forum_name'] ?? 'Forum'),
              'date'           => date('d.m.Y'),
            ]);
            $qMtHasReply = trim(strip_tags($qMtResolvedHtml)) !== '';
          ?>
          <?php if ($qMtHasReply): ?>
            <button
              type="button"
              class="vf-reply-tpl-chip"
              data-vf-modtpl-into-reply
              data-html="<?= View::e($qMtResolvedHtml) ?>"
              data-title="<?= View::e((string) $qMt['title']) ?>"
              title="Wstaw treść szablonu do edytora"
            >
              <span class="vf-reply-tpl-dot" data-vf-style="background:<?= View::e($qMtColor) ?>;"></span>
              <span><?= View::e((string) $qMt['title']) ?></span>
            </button>
          <?php else: ?>
            <form method="post" action="/topic/<?= (int) $topic['id'] ?>/apply-mod-template" class="vf-u-s521">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="template_id" value="<?= (int) $qMt['id'] ?>">
              <button type="submit" class="vf-reply-tpl-chip" title="Zastosuj akcję szablonu">
                <span class="vf-reply-tpl-dot" data-vf-style="background:<?= View::e($qMtColor) ?>;"></span>
                <span><?= View::e((string) $qMt['title']) ?></span>
              </button>
            </form>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="/topic/<?= (int) $topic['id'] ?>/reply" enctype="multipart/form-data" data-vf-reply-form class="vf-reply-composer-form">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
      <textarea name="content" rows="5" class="vf-textarea" data-vf-wysiwyg data-vf-reply-editor placeholder="Napisz odpowiedź... (wpisz / dla bloków, @ dla wzmianek lub wklej zrzut ekranu Ctrl+V)" required></textarea>
      <div class="vf-attach-picker">
        <label class="vf-attach-drop">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
          <span>Dodaj załączniki lub wklej zrzut ekranu Ctrl+V (maks. 5 plików, do 5 MB)</span>
          <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.cfg,.ini,.json,.xml,.zip,.sql" data-vf-attach-input hidden>
        </label>
        <div class="vf-u-s336">
          <a href="/my-attachments" class="vf-u-s237 vf-muted">Zarządzaj moimi załącznikami →</a>
        </div>
        <div class="vf-attach-preview-list" data-vf-attach-preview hidden></div>
      </div>
      <div class="vf-reply-composer-foot">
        <span class="vf-u-s17 vf-muted">Skrót <kbd class="vf-kbd">Ctrl</kbd> + <kbd class="vf-kbd">Enter</kbd> wysyła odpowiedź · <kbd class="vf-kbd">Ctrl</kbd> + <kbd class="vf-kbd">V</kbd> wkleja zrzut ekranu</span>
        <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
          <span>Wyślij odpowiedź</span>
        </button>
      </div>
    </form>
  </section>
<?php elseif (empty($currentUser) && !$isTopicLocked): ?>
  <div class="vf-u-s533 vf-card vf-surface-card">
    <span class="vf-u-s378 vf-muted">Zaloguj się lub utwórz konto, aby odpowiedzieć w tym wątku i dodawać reakcje.</span>
    <div class="vf-u-s8">
      <a href="/login" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable" data-vf-auth-open="login">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 18v3c0 .6.4 1 1 1h4v-3h3v-3h2l1.4-1.4a6.5 6.5 0 1 0-4-4Z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/></svg>
        <span>Zaloguj się</span>
      </a>
      <a href="/login" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-auth-open="register">Rejestracja</a>
    </div>
  </div>
<?php elseif (!empty($currentUser) && $isTopicLocked): ?>
  <div class="vf-u-s534 vf-card vf-surface-card">
    <span class="vf-muted">Ten temat lub dział jest zamknięty — dodawanie nowych odpowiedzi zostało zablokowane.</span>
  </div>
<?php endif; ?>

<?php if (!empty($currentUser) && !empty($forumPerms['can_reply']) && (!$isTopicLocked || $isModInForum)): ?>
  <button type="button" class="vf-topic-quick-reply-float" data-vf-jump-reply aria-label="Przejdź do odpowiedzi" hidden>
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
    <span>Odpowiedz</span>
  </button>
<?php endif; ?>

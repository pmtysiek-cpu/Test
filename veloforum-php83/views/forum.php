<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<?php
  $chevronRightSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
  $msgIconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
  $lockIconSvg = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
  $pinSvg = '<span class="vf-status-icon-badge is-pinned vf-topic-row-flag" title="Temat przypięty" aria-label="Temat przypięty"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg></span>';
  $featuredSvg = '<span class="vf-status-icon-badge is-featured vf-topic-row-flag" title="Temat wyróżniony" aria-label="Temat wyróżniony"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span>';
  $topicLockSvg = '<span class="vf-status-icon-badge is-locked vf-topic-row-flag" title="Temat zamknięty" aria-label="Temat zamknięty"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>';
  $solvedSvg = '<span class="vf-status-icon-badge is-solved vf-topic-row-flag" title="Temat rozwiązany" aria-label="Temat rozwiązany"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg></span>';

  $canCreateHere = !empty($currentUser)
    && (int) $forum['is_category'] === 0
    && !empty($forumPerms['can_create_topic'])
    && ((int) ($forum['is_locked'] ?? 0) === 0 || !empty($forumPerms['can_moderate']));
  $canPollsHere = (int) ($forum['allow_polls'] ?? 1) === 1 && !empty($forumPerms['can_create_polls']);
  $openCompose = ($_GET['compose'] ?? '') === '1';
?>

<nav class="vf-breadcrumb" aria-label="Ścieżka nawigacji">
  <a href="/">Forum</a>
  <?php foreach ($breadcrumbs as $bIdx => $crumb): ?>
    <?= $chevronRightSvg ?>
    <?php if ($bIdx === count($breadcrumbs) - 1): ?>
      <span class="vf-breadcrumb-cur"><?= View::e($crumb['name']) ?></span>
    <?php else: ?>
      <a href="/forum/<?= (int) $crumb['id'] ?>-<?= View::e($crumb['slug']) ?>"><?= View::e($crumb['name']) ?></a>
    <?php endif; ?>
  <?php endforeach; ?>
</nav>

<div class="vf-u-s330">
  <div class="vf-u-s1">
    <h1 class="vf-u-s331">
      <span><?= View::e($forum['name']) ?></span>
      <?php if ((int) ($forum['is_locked'] ?? 0) === 1): ?>
        <span class="vf-status-icon-badge is-locked" title="Dział zamknięty" aria-label="Dział zamknięty"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
      <?php endif; ?>
    </h1>
    <?php if (!empty($forum['description'])): ?>
      <p class="vf-u-s332 vf-desc"><?= View::e($forum['description']) ?></p>
    <?php endif; ?>
    <?php if (!empty($categoryModGroups)): ?>
      <div class="vf-muted">
        Moderatorzy kategorii:
        <?php foreach ($categoryModGroups as $mIdx => $mg): ?>
          <?= $mIdx > 0 ? ', ' : '' ?><?= View::formatGroupName((string) ($mg['name'] ?? ''), $mg['color_hex'] ?? null, $mg['prefix_html'] ?? null, $mg['suffix_html'] ?? null) ?>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <div class="vf-u-s154">
    <?php if (!empty($currentUser)): ?>
      <form method="post" action="/forum/<?= (int) $forum['id'] ?>/follow" class="vf-u-s14">
        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
        <button type="submit" class="vf-react-trigger vf-pressable<?= !empty($isFollowing) ? ' is-active' : '' ?>">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
          <span><?= !empty($isFollowing) ? 'Obserwujesz dział' : 'Obserwuj dział' ?> (<?= (int) ($followCount ?? 0) ?>)</span>
        </button>
      </form>
      <?php if ($canCreateHere): ?>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable" data-vf-toggle-target="vf-new-topic-panel" aria-expanded="<?= $openCompose ? 'true' : 'false' ?>">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
          <span>Nowy temat</span>
        </button>
      <?php endif; ?>
    <?php else: ?>
      <span class="vf-muted">Obserwujących: <?= (int) ($followCount ?? 0) ?></span>
      <?php if ((int) $forum['is_category'] === 0): ?>
        <a href="/login" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-auth-open="login">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 18v3c0 .6.4 1 1 1h4v-3h3v-3h2l1.4-1.4a6.5 6.5 0 1 0-4-4Z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/></svg>
          <span>Zaloguj się, aby pisać</span>
        </a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($queuedNotice)): ?>
  <div class="vf-alert-success">
    Twój temat został zapisany i oczekuje w kolejce na akceptację moderatora działu.
  </div>
<?php endif; ?>

<?php if ($canCreateHere): ?>
  <section class="vf-card vf-surface-card vf-inline-panel" id="vf-new-topic-panel"<?= $openCompose ? '' : ' hidden' ?>>
    <div class="vf-card-head vf-card-head-flex">
      <span class="vf-head-icon-title">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
        <span>
          Nowy temat w: <?= View::e($forum['name']) ?>
          <?= (int) ($forum['require_approval'] ?? 0) === 1 && empty($forumPerms['can_moderate']) ? ' (wymaga akceptacji moderatora)' : '' ?>
        </span>
      </span>
      <button type="button" class="vf-icon-btn" data-vf-toggle-target="vf-new-topic-panel" aria-label="Zamknij formularz"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
    </div>
    <form method="post" action="/forum/<?= (int) $forum['id'] ?>/topic" enctype="multipart/form-data" class="vf-u-s333">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
      <div class="vf-u-s223">
        <?php if (!empty($prefixes)): ?>
          <select name="prefix_id" class="vf-u-s334 vf-input">
            <option value="0">— Bez prefiksu —</option>
            <?php foreach ($prefixes as $px): ?>
              <option value="<?= (int) $px['id'] ?>"><?= View::e((string) $px['label']) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <input type="text" name="title" maxlength="250" class="vf-u-s335 vf-input" placeholder="Tytuł tematu" required>
      </div>
      <input type="text" name="tags" maxlength="160" class="vf-input" placeholder="Tagi po przecinku (opcjonalnie, np. PHP 8.3, IC5, MySQL)">
      <textarea name="content" rows="5" class="vf-textarea" data-vf-wysiwyg placeholder="Treść pierwszego posta... (wpisz / dla bloków lub @ aby wspomnieć użytkownika)" required></textarea>
      <div class="vf-attach-picker">
        <label class="vf-attach-drop">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
          <span>Dodaj załączniki lub obrazy (maks. 5 plików, do 5 MB każdy)</span>
          <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.txt,.log,.cfg,.ini,.json,.xml,.zip,.sql" data-vf-attach-input hidden>
        </label>
        <div class="vf-u-s336">
          <a href="/my-attachments" class="vf-u-s237 vf-muted">Zarządzaj moimi załącznikami →</a>
        </div>
        <div class="vf-attach-preview-list" data-vf-attach-preview hidden></div>
      </div>
      <?php if ($canPollsHere): ?>
        <details>
          <summary class="vf-u-s337 vf-muted">+ Dołącz ankietę do tematu (opcjonalnie)</summary>
          <div class="vf-u-s338 vf-subbox">
            <input type="text" name="poll_question" maxlength="250" class="vf-input" placeholder="Pytanie ankiety">
            <textarea name="poll_options" rows="3" class="vf-textarea" placeholder="Opcje odpowiedzi — każda w nowej linii (min. 2, maks. 5)"></textarea>
          </div>
        </details>
      <?php endif; ?>
      <div class="vf-u-s8">
        <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
          <span>Opublikuj temat</span>
        </button>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-toggle-target="vf-new-topic-panel">Anuluj</button>
      </div>
    </form>
  </section>
<?php elseif (!empty($currentUser) && (int) $forum['is_category'] === 0): ?>
  <div class="vf-u-s339 vf-card vf-surface-card">
    <span class="vf-muted">
      <?= (int) ($forum['is_locked'] ?? 0) === 1 ? 'Ten dział jest obecnie zamknięty dla nowych tematów.' : 'Twoja grupa nie posiada uprawnień do tworzenia nowych tematów w tym dziale.' ?>
    </span>
  </div>
<?php endif; ?>

<?php if (!empty($subforums)): ?>
  <section class="vf-card vf-surface-card">
    <div class="vf-card-head vf-card-head-flex">
      <span class="vf-head-icon-title">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
        <span>Podkategorie i działy</span>
      </span>
    </div>
    <div class="vf-subcat-grid">
      <?php foreach ($subforums as $sub): ?>
        <?php
          $subId = (int) $sub['id'];
          $subLocked = (int) ($sub['is_locked'] ?? 0) === 1;
          $subUnread = !empty($unreadForumsMap[$subId]);
          $subIconClass = $subLocked ? 'is-locked' : ($subUnread ? 'is-unread' : '');
        ?>
        <div class="vf-subcat-card vf-glow-card">
          <div class="vf-forum-main">
            <span class="vf-u-s340 vf-forum-icon <?= $subIconClass ?>" aria-hidden="true"><?= $subLocked ? $lockIconSvg : $msgIconSvg ?></span>
            <div class="vf-u-s131">
              <div class="vf-forum-title-row">
                <a href="/forum/<?= $subId ?>-<?= View::e($sub['slug']) ?>" class="vf-forum-link">
                  <?= View::e($sub['name']) ?>
                </a>
                <?php if ($subUnread): ?><span class="vf-unread-dot" title="Nowe posty"></span><?php endif; ?>
              </div>
              <?php if (!empty($sub['description'])): ?>
                <div class="vf-u-s341 vf-desc"><?= View::e($sub['description']) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="vf-subcat-foot">
            <?php if (!empty($sub['last_topic_id']) && !empty($sub['last_topic_title'])): ?>
              <?php
                $subLp = (string) ($sub['last_poster_name'] ?? 'U');
                $subLpAt = (int) ($sub['last_post_at'] ?? 0);
              ?>
              <div class="vf-u-s131">
                <a class="vf-u-s116 vf-last-post-title" href="/topic/<?= (int) $sub['last_topic_id'] ?>-<?= View::e((string) ($sub['last_topic_slug'] ?? 'temat')) ?>" title="<?= View::e((string) $sub['last_topic_title']) ?>">
                  <?= View::e((string) $sub['last_topic_title']) ?>
                </a>
                <div class="vf-u-s50 vf-last-post-sub">
                  <?php if (!empty($sub['last_poster_id'])): ?>
                    <a href="/member/<?= (int) $sub['last_poster_id'] ?>-<?= View::e((string) ($sub['last_poster_slug'] ?? 'profil')) ?>">
                      <?= View::formatUsername($subLp, $sub['last_poster_color'] ?? null, $sub['last_poster_prefix'] ?? null, $sub['last_poster_suffix'] ?? null, $sub['last_poster_group'] ?? null) ?>
                    </a>
                  <?php else: ?>
                    <?= View::formatUsername($subLp, $sub['last_poster_color'] ?? null, $sub['last_poster_prefix'] ?? null, $sub['last_poster_suffix'] ?? null, $sub['last_poster_group'] ?? null) ?>
                  <?php endif; ?>
                  <?php if ($subLpAt > 0): ?> · <span title="<?= date('d.m.Y H:i', $subLpAt) ?>"><?= View::e(View::formatRelativeTime($subLpAt)) ?></span><?php endif; ?>
                </div>
              </div>
            <?php else: ?>
              <span class="vf-u-s17 vf-muted">Brak tematów</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php if ((int) $forum['is_category'] === 0): ?>
<?php
  $curSort = $sort ?? 'activity';
  $curFilter = $filter ?? 'all';
  $curPrefix = (int) ($prefixFilter ?? 0);
  $baseUrl = '/forum/' . (int) $forum['id'] . '-' . View::e($forum['slug']);
?>
<section class="vf-card vf-surface-card">
  <div class="vf-card-head vf-card-head-flex vf-forum-topics-head">
    <span class="vf-u-s342">Tematy <span class="vf-forum-topics-count"><?= (int) ($totalTopics ?? count($topics)) ?></span></span>
    <div class="vf-u-s343">
      <div class="vf-forum-filter-search">
        <svg class="vf-forum-filter-search-ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" class="vf-input vf-forum-search-inline" data-vf-filter-input="forum-topics" placeholder="Filtruj tematy..." aria-label="Filtruj tematy w dziale">
      </div>
      <div class="vf-forum-filter-tabs" role="group" aria-label="Filtruj listę tematów">
        <a href="<?= $baseUrl ?>?filter=all&amp;sort=<?= View::e($curSort) ?>&amp;prefix=<?= $curPrefix ?>" class="vf-tab<?= $curFilter === 'all' ? ' is-active' : '' ?>">Wszystkie</a>
        <a href="<?= $baseUrl ?>?filter=solved&amp;sort=<?= View::e($curSort) ?>&amp;prefix=<?= $curPrefix ?>" class="vf-tab<?= $curFilter === 'solved' ? ' is-active' : '' ?>">Rozwiązane</a>
        <a href="<?= $baseUrl ?>?filter=polls&amp;sort=<?= View::e($curSort) ?>&amp;prefix=<?= $curPrefix ?>" class="vf-tab<?= $curFilter === 'polls' ? ' is-active' : '' ?>">Z ankietą</a>
        <button type="button" class="vf-tab" data-vf-quick-status="unanswered" data-vf-quick-target="forum-topics" aria-pressed="false">Bez odpowiedzi</button>
      </div>
      <form method="get" action="<?= $baseUrl ?>" class="vf-u-s344">
        <input type="hidden" name="filter" value="<?= View::e($curFilter) ?>">
        <?php if (!empty($prefixes)): ?>
          <select name="prefix" class="vf-u-s345 vf-input" data-vf-auto-submit aria-label="Filtruj po prefiksie">
            <option value="0">Wszystkie prefiksy</option>
            <?php foreach ($prefixes as $px): ?>
              <option value="<?= (int) $px['id'] ?>"<?= $curPrefix === (int) $px['id'] ? ' selected' : '' ?>><?= View::e((string) $px['label']) ?></option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <select name="sort" class="vf-u-s345 vf-input" data-vf-auto-submit aria-label="Sortuj tematy">
          <option value="activity"<?= $curSort === 'activity' ? ' selected' : '' ?>>Ostatnia aktywność</option>
          <option value="newest"<?= $curSort === 'newest' ? ' selected' : '' ?>>Najnowsze tematy</option>
          <option value="replies"<?= $curSort === 'replies' ? ' selected' : '' ?>>Najwięcej odpowiedzi</option>
          <option value="views"<?= $curSort === 'views' ? ' selected' : '' ?>>Najpopularniejsze</option>
        </select>
      </form>
    </div>
  </div>
  <?php if (empty($topics)): ?>
    <div class="vf-empty-state">
      <div class="vf-empty-ico" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      </div>
      <div class="vf-empty-title">Brak tematów w tym dziale</div>
      <p class="vf-empty-desc">Nie znaleziono wątków spełniających wybrane kryteria. Zmień filtry albo rozpocznij nową dyskusję.</p>
    </div>
  <?php endif; ?>
  <div data-vf-filter-list="forum-topics">
  <?php foreach ($topics as $t): ?>
    <?php
      $tid = (int) $t['id'];
      $tags = $topicTags[$tid] ?? [];
      $lpName = (string) ($t['last_poster_name'] ?? 'U');
      $lpInit = View::avatarInitial($lpName);
      $lpBg = View::avatarBgColor($t['last_poster_color'] ?? null, $lpName);
      $lpAvStyle = View::avatarBgStyle($t['last_poster_avatar'] ?? null, $t['last_poster_color'] ?? null, $lpName);
      $isUnread = !empty($unreadTopicsMap[$tid]);
      $tCreated = (int) ($t['created_at'] ?? 0);
      $tLast = (int) ($t['last_post_at'] ?? $tCreated);
      $tagSearchHay = implode(' ', array_map(static fn (array $tg): string => (string) $tg['tag_label'], $tags));
    ?>
    <div class="vf-forum-row vf-topic-row-perf" data-vf-filter-item="<?= View::e((string) $t['title'] . ' ' . (string) $t['author_name'] . ' ' . $lpName . ' ' . $tagSearchHay) ?>" data-vf-replies="<?= max(0, (int) $t['posts_count'] - 1) ?>">
      <div class="vf-u-s1">
        <div class="vf-topic-title-line">
          <?php if ((int) $t['is_pinned'] === 1): ?><?= $pinSvg ?><?php endif; ?>
          <?php if ((int) ($t['is_featured'] ?? 0) === 1): ?><?= $featuredSvg ?><?php endif; ?>
          <?php if ((int) $t['is_locked'] === 1): ?><?= $topicLockSvg ?><?php endif; ?>
          <?php if (!empty($t['best_answer_post_id'])): ?><?= $solvedSvg ?><?php endif; ?>
          <?php if (!empty($t['prefix_label'])): ?>
            <span class="vf-prefix" data-vf-style="color:<?= View::e((string) ($t['prefix_color'] ?? '#2563eb')) ?>;"><?= View::e((string) $t['prefix_label']) ?></span>
          <?php endif; ?>
          <a href="/topic/<?= $tid ?>-<?= View::e($t['slug']) ?>" class="vf-topic-link<?= $isUnread ? ' is-unread' : '' ?>">
            <?= View::e($t['title']) ?>
          </a>
          <?php if (!empty($hotTopicsMap[$tid])): ?>
            <span class="vf-hot-flag" title="Gorący temat — min. 3 wpisy w ciągu 1 godz. (aktywny 24h)">· Gorący</span>
          <?php endif; ?>
          <button
            type="button"
            class="vf-topic-preview-btn"
            data-vf-topic-preview
            data-preview-title="<?= View::e((string) $t['title']) ?>"
            data-preview-url="/topic/<?= $tid ?>-<?= View::e($t['slug']) ?>"
            data-preview-author="<?= View::e((string) $t['author_name']) ?>"
            data-preview-date="<?= View::e(date('d.m.Y H:i', $tCreated)) ?>"
            data-preview-replies="<?= max(0, (int) $t['posts_count'] - 1) ?>"
            data-preview-views="<?= (int) $t['views_count'] ?>"
            data-preview-prefix="<?= View::e((string) ($t['prefix_label'] ?? '')) ?>"
            data-preview-solved="<?= !empty($t['best_answer_post_id']) ? '1' : '0' ?>"
            data-preview-pinned="<?= (int) $t['is_pinned'] === 1 ? '1' : '0' ?>"
            data-preview-locked="<?= (int) $t['is_locked'] === 1 ? '1' : '0' ?>"
            data-preview-poll="<?= !empty($t['has_poll']) ? '1' : '0' ?>"
            data-preview-tags="<?= View::e($tagSearchHay) ?>"
            title="Szybki podgląd tematu"
            aria-label="Szybki podgląd tematu: <?= View::e((string) $t['title']) ?>"
          >
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
        <div class="vf-u-s2 vf-muted">
          <span>
            <?php if (!empty($t['author_id'])): ?>
              <a href="/member/<?= (int) $t['author_id'] ?>-<?= View::e((string) ($t['author_slug'] ?? 'profil')) ?>">
                <?= View::formatUsername((string) $t['author_name'], $t['author_group_color'] ?? null, $t['author_group_prefix'] ?? null, $t['author_group_suffix'] ?? null, $t['author_group_name'] ?? null) ?>
              </a>
            <?php else: ?>
              <?= View::formatUsername((string) $t['author_name'], $t['author_group_color'] ?? null, $t['author_group_prefix'] ?? null, $t['author_group_suffix'] ?? null, $t['author_group_name'] ?? null) ?>
            <?php endif; ?>
          </span>
          <span aria-hidden="true">·</span>
          <span title="<?= date('d.m.Y H:i', $tCreated) ?>"><?= View::e(View::formatRelativeTime($tCreated)) ?></span>
          <?php if ($isUnread): ?>
            <span aria-hidden="true">·</span>
            <span class="vf-unread-label">Nieprzeczytany</span>
          <?php endif; ?>
          <?php if (!empty($t['has_poll'])): ?>
            <span aria-hidden="true">·</span>
            <span class="vf-unread-label">Ankieta</span>
          <?php endif; ?>
          <?php $tAttCount = (int) (($topicAttachmentCounts ?? [])[$tid] ?? 0); ?>
          <?php if ($tAttCount > 0): ?>
            <span aria-hidden="true">·</span>
            <span class="vf-topic-att-ind" title="<?= $tAttCount === 1 ? '1 załącznik w wątku' : ($tAttCount . ' załączników w wątku') ?>">
              <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
              <span><?= $tAttCount ?></span>
            </span>
          <?php endif; ?>
          <?php if (!empty($tags)): ?>
            <?php foreach ($tags as $tg): ?>
              <span aria-hidden="true">·</span>
              <a href="/tag/<?= View::e($tg['tag_slug']) ?>">#<?= View::e($tg['tag_label']) ?></a>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <div class="vf-forum-stats">
        <div><strong><?= max(0, (int) $t['posts_count'] - 1) ?></strong><span>odp.</span></div>
        <div><strong><?= (int) $t['views_count'] ?></strong><span>wyśw.</span></div>
      </div>
      <div class="vf-last-post">
        <span class="vf-avatar"<?= $lpAvStyle !== '' ? ' data-vf-style="' . $lpAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($lpBg) ?>">
          <?php if (!empty($t['last_poster_avatar'])): ?>
            <img src="<?= View::e((string) $t['last_poster_avatar']) ?>" alt="<?= View::e($lpName) ?>" data-vf-initials="<?= View::e($lpInit) ?>" loading="lazy" decoding="async">
          <?php else: ?>
            <?= View::e($lpInit) ?>
          <?php endif; ?>
        </span>
        <div class="vf-last-post-meta">
          <div class="vf-u-s3 vf-last-post-title">
            <?php if (!empty($t['last_poster_id'])): ?>
              <a href="/member/<?= (int) $t['last_poster_id'] ?>-<?= View::e((string) ($t['last_poster_slug'] ?? 'profil')) ?>">
                <?= View::formatUsername($lpName, $t['last_poster_color'] ?? null, $t['last_poster_prefix'] ?? null, $t['last_poster_suffix'] ?? null, $t['last_poster_group'] ?? null) ?>
              </a>
            <?php else: ?>
              <?= View::formatUsername($lpName, $t['last_poster_color'] ?? null, $t['last_poster_prefix'] ?? null, $t['last_poster_suffix'] ?? null, $t['last_poster_group'] ?? null) ?>
            <?php endif; ?>
          </div>
          <div class="vf-last-post-sub" title="<?= date('d.m.Y H:i', $tLast) ?>">
            <?= View::e(View::formatRelativeTime($tLast)) ?>
            <?php if (!empty($t['last_post_id'])): ?>
              · <a href="/topic/<?= $tid ?>-<?= View::e($t['slug']) ?>#post-<?= (int) $t['last_post_id'] ?>">Ostatni →</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ((int) $forum['is_category'] === 0): ?>
  <?= View::renderPagination(
    (int) ($page ?? 1),
    (int) ($totalTopics ?? count($topics)),
    (int) ($perPage ?? 25),
    $baseUrl . '?filter=' . urlencode($curFilter) . '&sort=' . urlencode($curSort) . '&prefix=' . $curPrefix,
    'tematów'
  ) ?>

  <div class="vf-quick-modal" data-vf-topic-preview-modal role="dialog" aria-modal="true" aria-label="Szybki podgląd tematu" hidden>
    <div class="vf-u-s346 vf-quick-dialog">
      <div class="vf-u-s347 vf-quick-head">
        <div class="vf-u-s1">
          <div data-vf-tp-badges class="vf-u-s348"></div>
          <strong data-vf-tp-title class="vf-u-s349">Podgląd tematu</strong>
          <div class="vf-u-s350 vf-muted" data-vf-tp-meta></div>
        </div>
        <button type="button" class="vf-icon-btn" data-vf-tp-close aria-label="Zamknij podgląd"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      </div>
      <div class="vf-u-s351">
        <div class="vf-tp-stats" data-vf-tp-stats></div>
        <div data-vf-tp-tags class="vf-u-s29"></div>
        <div class="vf-u-s352">
          <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-tp-close>Zamknij</button>
          <a href="#" class="vf-btn vf-btn-sm vf-pressable" data-vf-tp-open>
            <span>Przejdź do tematu</span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
          </a>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>

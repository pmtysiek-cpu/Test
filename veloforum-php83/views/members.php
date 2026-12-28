<?php use VeloForum\Core\View; ?>
<nav class="vf-breadcrumb" aria-label="Ścieżka nawigacji">
  <a href="/">Forum</a>
  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
  <span class="vf-breadcrumb-cur">Ludzie społeczności</span>
</nav>

<?php
  $allGroups = is_array($groups ?? null) ? $groups : [];
  $curGroupId = max(0, (int) ($selectedGroupId ?? 0));
  $activeGroupRow = null;
  foreach ($allGroups as $gr) {
    if ((int) ($gr['id'] ?? 0) === $curGroupId) {
      $activeGroupRow = $gr;
      break;
    }
  }
?>
<section class="vf-card vf-surface-card">
  <div class="vf-card-head vf-card-head-flex">
    <span class="vf-head-icon-title">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span>Ludzie społeczności (<?= (int) ($totalMembers ?? count($members)) ?>)</span>
    </span>
    <form method="get" action="/members" class="vf-members-filter-form">
      <input type="search" name="q" value="<?= View::e($query) ?>" class="vf-input vf-members-filter-search" placeholder="Szukaj nicku...">
      <?php if ($allGroups !== []): ?>
        <select name="group" class="vf-input vf-members-filter-select" data-vf-auto-submit aria-label="Filtruj według grupy">
          <option value="0">Wszystkie grupy</option>
          <?php foreach ($allGroups as $gr): ?>
            <?php $grId = (int) $gr['id']; $grParent = (int) ($gr['parent_group_id'] ?? 0); ?>
            <option value="<?= $grId ?>" <?= $curGroupId === $grId ? 'selected' : '' ?>>
              <?= $grParent > 0 ? '↳ ' : '' ?><?= View::e((string) $gr['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <select name="sort" class="vf-input vf-members-filter-select" data-vf-auto-submit>
        <option value="reputation" <?= $sort === 'reputation' ? 'selected' : '' ?>>Najwyższa reputacja</option>
        <option value="posts" <?= $sort === 'posts' ? 'selected' : '' ?>>Najwięcej postów</option>
        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Najnowsi użytkownicy</option>
      </select>
      <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable vf-members-filter-submit">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <span>Filtruj</span>
      </button>
    </form>
  </div>

  <?php if ($activeGroupRow !== null): ?>
    <div class="vf-members-group-banner">
      <div class="vf-u-s225">
        <span>Filtr grupy: <strong data-vf-style="color:<?= View::e(View::safeGroupColor($activeGroupRow['color_hex'] ?? null)) ?>;"><?= View::e((string) $activeGroupRow['name']) ?></strong></span>
        <?php if (!empty($activeGroupRow['description'])): ?>
          <span class="vf-muted">· <?= View::e((string) $activeGroupRow['description']) ?></span>
        <?php endif; ?>
      </div>
      <a href="/members<?= $query !== '' ? ('?q=' . urlencode((string) $query) . '&amp;sort=' . urlencode((string) ($sort ?? 'reputation'))) : ('?sort=' . urlencode((string) ($sort ?? 'reputation'))) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Pokaż wszystkich</a>
    </div>
  <?php endif; ?>

  <?php if (empty($members)): ?>
    <div class="vf-row"><span class="vf-muted">Brak użytkowników pasujących do zapytania.</span></div>
  <?php else: ?>
    <div class="vf-members-grid">
      <?php foreach ($members as $m): ?>
        <?php
          $mid = (int) $m['id'];
          $initials = View::avatarInitial((string) $m['username']);
          $mAvBg = View::avatarBgColor($m['group_color'] ?? null, (string) $m['username']);
          $mAvStyle = View::avatarBgStyle($m['avatar_url'] ?? null, $m['group_color'] ?? null, (string) $m['username']);
          $mLast = isset($m['last_activity_at']) ? (int) $m['last_activity_at'] : null;
          $mJoined = isset($m['joined_at']) ? (int) $m['joined_at'] : null;
          $mAct = isset($memberActivityMap[$mid]) && is_array($memberActivityMap[$mid]) ? $memberActivityMap[$mid] : null;
          $mOnline = $mAct !== null || View::isOnline($mLast);
          $mCover = View::safeMediaUrl($m['cover_url'] ?? null);
          $mTopics = (int) ($topicsCountMap[$mid] ?? 0);
          $mBadges = $achievementsByMember[$mid] ?? [];
          $profileUrl = '/member/' . $mid . '-' . View::e((string) $m['slug']);
          $mGroupColor = View::safeGroupColor($m['group_color'] ?? null, '#2563eb');
          $mCoverStyle = '--vf-group-color:' . View::e($mGroupColor) . ';';
          if ($mCover) {
            $mCoverStyle .= '--vf-cover:url(\'' . View::e($mCover) . '\');';
          }
        ?>
        <article class="vf-member-card vf-surface-card vf-glow-card">
          <div class="vf-member-card-cover<?= $mCover ? ' has-cover' : ' is-group-tint' ?>" data-vf-style="<?= $mCoverStyle ?>">
            <?php if (!$mCover): ?><span class="vf-member-card-cover-dots" aria-hidden="true"></span><?php endif; ?>
          </div>
          <div class="vf-member-card-body">
            <div class="vf-member-card-avatar-row">
              <a href="<?= $profileUrl ?>" class="vf-avatar vf-member-card-avatar"<?= $mAvStyle !== '' ? ' data-vf-style="' . $mAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($mAvBg) ?>">
                <?php if (!empty($m['avatar_url'])): ?>
                  <img src="<?= View::e((string) $m['avatar_url']) ?>" alt="<?= View::e($m['username']) ?>" data-vf-initials="<?= View::e($initials) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($initials) ?>
                <?php endif; ?>
                <?php if ($mOnline): ?>
                  <span class="vf-avatar-online" title="Aktywny teraz"></span>
                <?php endif; ?>
              </a>
              <span class="vf-presence-badge<?= $mOnline ? ' is-online' : '' ?>">
                <span class="vf-presence-dot<?= $mOnline ? ' is-online' : ' is-offline' ?>" aria-hidden="true"></span>
                <span><?= $mOnline ? 'Online' : View::e(View::presenceText($mLast, $mJoined)) ?></span>
              </span>
            </div>

            <div class="vf-u-s1">
              <a href="<?= $profileUrl ?>" class="vf-u-s461">
                <?= View::formatUsername(
                  (string) $m['username'],
                  $m['group_color'] ?? null,
                  $m['group_prefix'] ?? null,
                  $m['group_suffix'] ?? null,
                  $m['group_name'] ?? null
                ) ?>
              </a>
              <div class="vf-member-card-group-row">
                <?= View::formatGroupName(
                  (string) ($m['group_name'] ?? 'Użytkownik'),
                  $m['group_color'] ?? null,
                  $m['group_prefix'] ?? null,
                  $m['group_suffix'] ?? null
                ) ?>
                <?php if (!empty($m['member_title'])): ?>
                  <span class="vf-u-s3 vf-muted"> · <?= View::e((string) $m['member_title']) ?></span>
                <?php endif; ?>
              </div>
              <?php if ($mOnline && $mAct !== null && !empty($mAct['text'])): ?>
                <div class="vf-member-card-viewing" title="<?= View::e((string) $mAct['text']) ?>">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                  <span class="vf-member-card-viewing-txt">
                    <?php if (!empty($mAct['target']) && !empty($mAct['url'])): ?>
                      <span><?= View::e((string) $mAct['prefix']) ?></span>
                      <a href="<?= View::e((string) $mAct['url']) ?>"><?= View::e((string) $mAct['target']) ?></a>
                    <?php elseif (!empty($mAct['url'])): ?>
                      <a href="<?= View::e((string) $mAct['url']) ?>"><?= View::e((string) $mAct['text']) ?></a>
                    <?php else: ?>
                      <span><?= View::e((string) $mAct['text']) ?></span>
                    <?php endif; ?>
                  </span>
                </div>
              <?php endif; ?>
            </div>

            <?php if ($mBadges !== []): ?>
              <div class="vf-u-s462">
                <?php foreach (array_slice($mBadges, 0, 4) as $mb): ?>
                  <span
                    class="vf-author-badge-ico"
                    data-vf-style="background:<?= View::e(View::safeGroupColor($mb['color_hex'] ?? null, '#2563eb')) ?>;"
                    title="<?= View::e((string) $mb['title']) ?>"
                  ><?= View::achievementIconSvg((string) ($mb['icon'] ?? 'trophy')) ?></span>
                <?php endforeach; ?>
                <span class="vf-u-s115 vf-muted"><?= count($mBadges) ?> osiągn.</span>
              </div>
            <?php endif; ?>

            <div class="vf-member-card-kpis">
              <div><strong><?= (int) $m['posts_count'] ?></strong><span>Postów</span></div>
              <div><strong><?= $mTopics ?></strong><span>Tematów</span></div>
              <div><strong class="vf-u-s387"><?= (int) $m['reputation_points'] ?></strong><span>Reputacji</span></div>
            </div>

            <div class="vf-member-card-actions">
              <a href="<?= $profileUrl ?>" class="vf-u-s463 vf-btn vf-btn-sm vf-pressable">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Zobacz profil</span>
              </a>
              <?php if (!empty($currentUser) && (int) $currentUser['id'] !== $mid): ?>
                <a href="/messages/compose/<?= $mid ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" title="Wyślij prywatną wiadomość">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
                  <span>Wiadomość</span>
                </a>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?= View::renderPagination(
      (int) ($page ?? 1),
      (int) ($totalMembers ?? count($members)),
      (int) ($perPage ?? 12),
      '/members?sort=' . urlencode((string) ($sort ?? 'reputation')) . ($curGroupId > 0 ? '&group=' . $curGroupId : '') . ($query !== '' ? '&q=' . urlencode((string) $query) : ''),
      'użytkowników'
    ) ?>
  <?php endif; ?>
</section>

<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<?php
  $isOwn = !empty($currentUser) && (int) $currentUser['id'] === (int) $member['id'];
  $baseUrl = '/member/' . (int) $member['id'] . '-' . View::e((string) $member['slug']);
  $initials = View::avatarInitial((string) $member['username']);
  $memberAvBg = View::avatarBgColor($member['group_color'] ?? null, (string) $member['username']);
  $memberAvStyle = View::avatarBgStyle($member['avatar_url'] ?? null, $member['group_color'] ?? null, (string) $member['username']);
  $chevronRightSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';

  $mLast = isset($member['last_activity_at']) ? (int) $member['last_activity_at'] : null;
  $mJoined = (int) $member['joined_at'];
  $mActivity = is_array($memberCurrentActivity ?? null) ? $memberCurrentActivity : null;
  $mOnline = $mActivity !== null || View::isOnline($mLast);
  $mPosts = (int) ($member['posts_count'] ?? 0);
  $mRep = (int) ($member['reputation_points'] ?? 0);
  $mSolved = (int) ($solvedCount ?? 0);
  $mRank = View::reputationRank($mRep);
  $mStaff = ((int) ($member['is_admin'] ?? 0) === 1 || (int) ($member['is_moderator'] ?? 0) === 1 || !empty($supervisedForums));

  $achievements = $achievementShowcase ?? [];
  $unlockedAchCount = 0;
  foreach ($achievements as $achItem) {
    if (!empty($achItem['unlocked'])) { $unlockedAchCount++; }
  }
  $achPct = (int) round(($unlockedAchCount / max(1, count($achievements))) * 100);
  $safeCover = View::safeMediaUrl($member['cover_url'] ?? null);

  $emojiByCode = ['like' => '👍', 'thanks' => '❤️', 'helpful' => '🙌', 'insightful' => '💡'];
  $totalReactReceived = 0;
  $maxReactCount = 1;
  foreach ($reactionStats ?? [] as $rsRow) {
    $cnt = (int) $rsRow['total'];
    $totalReactReceived += $cnt;
    if ($cnt > $maxReactCount) {
      $maxReactCount = $cnt;
    }
  }
?>
<div class="vf-profile-topbar">
  <a href="/" class="vf-btn vf-btn-sm vf-btn-secondary">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
    <span>Powrót do forum</span>
  </a>
  <span class="vf-profile-slug"><?= View::e($baseUrl) ?></span>
</div>

<?php if (!empty($saved)): ?>
  <div class="vf-alert-success">
    Zapisano zmiany w Twoim profilu użytkownika.
  </div>
<?php endif; ?>

<?php if (!empty($profileError)): ?>
  <div class="vf-u-s424 vf-alert-danger">
    <?= View::e((string) $profileError) ?>
  </div>
<?php endif; ?>

<?php
  $groupAccent = View::safeGroupColor($member['group_color'] ?? null, '#2563eb');
  $heroStyle = '--vf-group-color:' . View::e($groupAccent) . ';';
  if ($safeCover) {
    $heroStyle .= '--vf-cover:url(\'' . View::e($safeCover) . '\');';
  }
?>
<section class="vf-card vf-surface-card vf-profile-shell" data-vf-style="<?= $heroStyle ?>">
  <div class="vf-profile-cover-canvas<?= $safeCover ? ' has-cover' : '' ?>">
    <?php if (!$safeCover): ?>
      <div class="vf-profile-cover-dots" aria-hidden="true"></div>
    <?php endif; ?>
    <div class="vf-profile-cover-scrim" aria-hidden="true"></div>
    <?php if ((int) ($member['is_banned'] ?? 0) === 1): ?>
      <span class="vf-profile-cover-ban-badge">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>
        <span>Konto zablokowane</span>
      </span>
    <?php endif; ?>
  </div>

  <div class="vf-profile-header-body">
    <div class="vf-profile-identity-row">
      <div class="vf-profile-identity-left">
        <div class="vf-profile-avatar-lift">
          <span class="vf-avatar vf-profile-avatar-xl"<?= $memberAvStyle !== '' ? ' data-vf-style="' . $memberAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($memberAvBg) ?>">
            <?php if (!empty($member['avatar_url'])): ?>
              <img src="<?= View::e((string) $member['avatar_url']) ?>" alt="<?= View::e($member['username']) ?>" data-vf-initials="<?= View::e($initials) ?>" loading="lazy" decoding="async">
            <?php else: ?>
              <?= View::e($initials) ?>
            <?php endif; ?>
          </span>
          <?php if ($mOnline): ?>
            <span class="vf-avatar-online vf-profile-online-dot" title="Aktywny teraz"></span>
          <?php endif; ?>
        </div>

        <div class="vf-profile-title-block">
          <?php
            $donSum = $memberDonationSummary ?? ['total' => 0.0, 'count' => 0, 'currency' => 'PLN', 'last_at' => null];
            $donCount = (int) ($donSum['count'] ?? 0);
            $donTotal = (float) ($donSum['total'] ?? 0.0);
            $donCur = (string) ($donSum['currency'] ?? 'PLN');
            $secGroupsList = is_array($secondaryGroups ?? null) ? $secondaryGroups : [];
            $secGroupNames = array_values(array_filter(array_map(static fn (array $g): string => trim((string) ($g['name'] ?? '')), $secGroupsList)));
          ?>
          <div class="vf-profile-name-line">
            <h1 class="vf-profile-h1"><?= View::formatUsername(
              (string) $member['username'],
              $member['group_color'] ?? null,
              $member['group_prefix'] ?? null,
              $member['group_suffix'] ?? null,
              $member['group_name'] ?? null
            ) ?></h1>
            <?php if ($donCount > 0): ?>
              <a href="<?= $baseUrl ?>?tab=donations" class="vf-supporter-badge" data-vf-tab-jump="donations" data-vf-tabs-scope="member-profile" title="Wspiera społeczność dotacjami (<?= number_format($donTotal, 2, ',', ' ') ?> <?= View::e($donCur) ?>)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>
                <span>Wspierający</span>
              </a>
            <?php endif; ?>
          </div>

          <div class="vf-profile-meta-line">
            <span class="vf-profile-group-label">
              <?= View::formatGroupName(
                (string) ($member['group_name'] ?? 'Użytkownik'),
                $member['group_color'] ?? null,
                $member['group_prefix'] ?? null,
                $member['group_suffix'] ?? null
              ) ?>
            </span>
            <?php if ($secGroupsList !== []): ?>
              <span class="vf-meta-sep" aria-hidden="true">·</span>
              <span class="vf-sec-groups-wrap" data-vf-sec-groups-wrap>
                <button
                  type="button"
                  class="vf-sec-groups-toggle"
                  data-vf-sec-groups-toggle
                  aria-expanded="false"
                  aria-haspopup="true"
                  title="Pokaż rangi podrzędne"
                >
                  <span>Rangi podrzędne (<?= count($secGroupsList) ?>)</span>
                  <svg class="vf-sec-groups-toggle-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="vf-sec-groups-panel is-popover" data-vf-sec-groups-panel role="region" aria-label="Rangi podrzędne" hidden>
                  <div class="vf-sec-groups-panel-head">Rangi podrzędne (<?= count($secGroupsList) ?>)</div>
                  <div class="vf-sec-groups-panel-list">
                    <?php foreach ($secGroupsList as $sgRow): ?>
                      <span class="vf-sec-group-chip">
                        <?= View::formatGroupName(
                          (string) ($sgRow['name'] ?? ''),
                          $sgRow['color_hex'] ?? null,
                          $sgRow['prefix_html'] ?? null,
                          $sgRow['suffix_html'] ?? null
                        ) ?>
                      </span>
                    <?php endforeach; ?>
                  </div>
                </div>
              </span>
            <?php endif; ?>
            <span class="vf-profile-rank-wrap">
              <span class="vf-meta-sep" aria-hidden="true">·</span>
              <span class="vf-profile-rank-text" data-vf-style="color:<?= View::e($mRank['color']) ?>;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                <span><?= View::e($mRank['label']) ?></span>
              </span>
            </span>
            <?php if (!empty($member['member_title'])): ?>
              <span class="vf-meta-sep" aria-hidden="true">·</span>
              <span class="vf-profile-member-title"><?= View::e((string) $member['member_title']) ?></span>
            <?php endif; ?>
          </div>

          <div class="vf-profile-submeta-line">
            <span class="vf-profile-presence<?= $mOnline ? ' is-online' : '' ?>" title="Ostatnia aktywność: <?= date('d.m.Y H:i', $mLast ?: $mJoined) ?>">
              <span class="vf-presence-dot<?= $mOnline ? ' is-online' : ' is-offline' ?>" aria-hidden="true"></span>
              <span><?= $mOnline ? 'Online teraz' : ('Ostatnio: ' . View::e(View::formatRelativeTime($mLast ?: $mJoined))) ?></span>
            </span>
            <span class="vf-meta-sep" aria-hidden="true">·</span>
            <span>Dołączył <?= date('d.m.Y', $mJoined) ?></span>
            <?php if (!empty($supervisedForums)): ?>
              <span class="vf-meta-sep" aria-hidden="true">·</span>
              <span class="vf-profile-supervisor-tag">Opiekun (<?= count($supervisedForums) ?> <?= count($supervisedForums) === 1 ? 'działu' : 'działów' ?>)</span>
            <?php endif; ?>
          </div>
          <?php if ($mOnline && $mActivity !== null && !empty($mActivity['text'])): ?>
            <div class="vf-profile-viewing-line" title="<?= View::e((string) $mActivity['text']) ?>">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              <span class="vf-profile-viewing-kicker">Aktualnie:</span>
              <?php if (!empty($mActivity['target']) && !empty($mActivity['url'])): ?>
                <span class="vf-profile-viewing-prefix"><?= View::e((string) $mActivity['prefix']) ?></span>
                <a href="<?= View::e((string) $mActivity['url']) ?>" class="vf-profile-viewing-link"><?= View::e((string) $mActivity['target']) ?></a>
              <?php elseif (!empty($mActivity['url'])): ?>
                <a href="<?= View::e((string) $mActivity['url']) ?>" class="vf-profile-viewing-link"><?= View::e((string) $mActivity['text']) ?></a>
              <?php else: ?>
                <span class="vf-profile-viewing-text"><?= View::e((string) $mActivity['text']) ?></span>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="vf-profile-actions">
        <?php if ($isOwn): ?>
          <a href="/my-attachments" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" title="Zarządzaj swoimi plikami i obrazami na forum">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
            <span>Moje załączniki</span>
          </a>
          <button type="button" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable" data-vf-edit-profile-open aria-haspopup="dialog" aria-controls="vf-edit-profile-modal">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
            <span>Edytuj profil</span>
          </button>
        <?php elseif (!empty($currentUser) && (int) ($member['is_banned'] ?? 0) === 0): ?>
          <a href="/messages/compose/<?= (int) $member['id'] ?>" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            <span>Wyślij wiadomość</span>
          </a>
        <?php endif; ?>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable vf-profile-share-btn" data-vf-copy-profile-url="<?= View::e($baseUrl) ?>" title="Skopiuj link do profilu">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
          <span class="vf-hide-xs">Udostępnij</span>
        </button>
      </div>
    </div>
  </div>

  <div class="vf-profile-stat-rail">
    <div class="vf-profile-stat-cell">
      <span class="vf-profile-stat-label">Posty</span>
      <strong class="vf-profile-stat-val"><?= $mPosts ?></strong>
    </div>
    <div class="vf-profile-stat-cell">
      <span class="vf-profile-stat-label">Tematy</span>
      <strong class="vf-profile-stat-val"><?= (int) ($topicsCount ?? 0) ?></strong>
    </div>
    <div class="vf-profile-stat-cell">
      <span class="vf-profile-stat-label vf-profile-stat-label-row">
        <span>Reputacja</span>
        <?php if ($mRank['next_at'] !== null): ?>
          <span class="vf-profile-stat-pct"><?= (int) $mRank['pct'] ?>%</span>
        <?php endif; ?>
      </span>
      <strong class="vf-profile-stat-val is-accent"><?= $mRep ?> <small>pkt</small></strong>
      <div class="vf-profile-stat-track" title="<?= $mRank['next_at'] !== null ? ('Do kolejnej rangi: ' . max(0, $mRank['next_at'] - $mRep) . ' pkt') : 'Najwyższa ranga' ?>">
        <span data-vf-style="width:<?= (int) $mRank['pct'] ?>%;background:<?= View::e($mRank['color']) ?>;"></span>
      </div>
    </div>
    <div class="vf-profile-stat-cell">
      <span class="vf-profile-stat-label">Rozwiązania</span>
      <strong class="vf-profile-stat-val is-solved"><?= $mSolved ?></strong>
    </div>
    <div class="vf-profile-stat-cell">
      <span class="vf-profile-stat-label">Osiągnięcia</span>
      <strong class="vf-profile-stat-val"><?= $unlockedAchCount ?></strong>
    </div>
    <a href="<?= $baseUrl ?>?tab=donations" class="vf-profile-stat-cell is-link" data-vf-tab-jump="donations" data-vf-tabs-scope="member-profile">
      <span class="vf-profile-stat-label vf-profile-stat-label-heart">
        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
        <span>Dotacje</span>
      </span>
      <strong class="vf-profile-stat-val is-donor"><?= $donCount > 0 ? (number_format($donTotal, 0, ',', ' ') . ' <small>' . View::e($donCur) . '</small>') : '0' ?></strong>
    </a>
  </div>
</section>

<?php
  $hasSteamLinked = trim((string) ($member['steam_id64'] ?? '')) !== '';
  $steamBansList = is_array($steamBans ?? null) ? $steamBans : [];
  $steamAmxLinksList = is_array($steamAmxLinks ?? null) ? $steamAmxLinks : [];
  $steamCountryCatalog = is_array($countryCatalog ?? null) ? $countryCatalog : \VeloForum\Service\AmxBansService::COUNTRY_CATALOG;
  $activeSteamBansCount = 0;
  foreach ($steamBansList as $sbRow) {
    $sbSt = \VeloForum\Service\AmxBansService::banStatus($sbRow);
    if ($sbSt === 'active' || $sbSt === 'permanent') {
      $activeSteamBansCount++;
    }
  }
?>
<?php if ($isOwn && !$hasSteamLinked): ?>
  <div class="vf-steam-prompt" data-vf-steam-prompt data-member-id="<?= (int) $member['id'] ?>">
    <div class="vf-steam-prompt-left">
      <div class="vf-steam-logo-badge" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-9.96 9.08l5.35 2.21a2.86 2.86 0 0 1 1.62-.5c.09 0 .18.01.27.02l2.38-3.45v-.05a3.85 3.85 0 1 1 3.85 3.85h-.09l-3.4 2.43c.01.07.01.14.01.21a2.88 2.88 0 0 1-5.73.44l-3.83-1.59A10 10 0 1 0 12 2zm-3.09 14.37-1.22-.5a2.16 2.16 0 0 0 3.96-.83 2.16 2.16 0 0 0-2.16-2.16c-.11 0-.22.01-.32.03l1.26.52a1.59 1.59 0 1 1-1.52 2.94zm6.6-4.49a2.57 2.57 0 1 0-2.57-2.57 2.57 2.57 0 0 0 2.57 2.57zm0-4.21a1.64 1.64 0 1 1-1.64 1.64 1.64 1.64 0 0 1 1.64-1.64z"/></svg>
      </div>
      <div class="vf-u-s1">
        <div class="vf-steam-prompt-kicker">Integracja konta gracza</div>
        <strong class="vf-steam-prompt-title">Dodaj swój profil Steam i połącz konto z serwerami CS 1.6</strong>
        <p class="vf-steam-prompt-desc">
          Pokaż swój SteamID, godziny gry i status konta w profilu oraz sprawdź automatycznie historię w AMXBans.
        </p>
      </div>
    </div>
    <div class="vf-steam-prompt-actions">
      <a href="<?= $baseUrl ?>?tab=steam" class="vf-steam-prompt-cta vf-pressable" data-vf-tab-jump="steam" data-vf-tabs-scope="member-profile">Połącz profil Steam</a>
      <button type="button" class="vf-steam-prompt-close" data-vf-steam-prompt-dismiss title="Ukryj tę podpowiedź" aria-label="Ukryj podpowiedź Steam">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>
  </div>
<?php endif; ?>

<div class="vf-profile-layout">
  <section class="vf-card vf-surface-card" data-vf-tabs="member-profile">
    <?php $stCountProfile = (int) ($memberStatusesCount ?? count($memberStatuses ?? [])); ?>
    <div class="vf-profile-tabbar-wrap">
      <nav class="vf-profile-tabbar" role="tablist" aria-label="Zakładki profilu">
        <a class="vf-profile-tab<?= $tab === 'posts' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=posts" role="tab" aria-selected="<?= $tab === 'posts' ? 'true' : 'false' ?>" data-vf-tab-target="posts">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <span>Posty</span>
          <span class="vf-profile-tab-cnt"><?= (int) ($postsTotalCount ?? count($recentPosts ?? [])) ?></span>
        </a>
        <a class="vf-profile-tab<?= $tab === 'topics' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=topics" role="tab" aria-selected="<?= $tab === 'topics' ? 'true' : 'false' ?>" data-vf-tab-target="topics">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
          <span>Tematy</span>
          <span class="vf-profile-tab-cnt"><?= (int) ($topicsCount ?? 0) ?></span>
        </a>
        <a class="vf-profile-tab<?= $tab === 'statuses' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=statuses" role="tab" aria-selected="<?= $tab === 'statuses' ? 'true' : 'false' ?>" data-vf-tab-target="statuses">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
          <span>Statusy</span>
          <span class="vf-profile-tab-cnt" data-vf-profile-status-count><?= $stCountProfile ?></span>
        </a>
        <a class="vf-profile-tab<?= $tab === 'reactions' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=reactions" role="tab" aria-selected="<?= $tab === 'reactions' ? 'true' : 'false' ?>" data-vf-tab-target="reactions">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
          <span>Reakcje</span>
          <span class="vf-profile-tab-cnt"><?= $totalReactReceived ?></span>
        </a>
        <a class="vf-profile-tab<?= $tab === 'donations' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=donations" role="tab" aria-selected="<?= $tab === 'donations' ? 'true' : 'false' ?>" data-vf-tab-target="donations">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 18V6"/></svg>
          <span>Dotacje</span>
          <span class="vf-profile-tab-cnt"><?= $donCount ?></span>
        </a>
        <a class="vf-profile-tab<?= $tab === 'steam' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=steam" role="tab" aria-selected="<?= $tab === 'steam' ? 'true' : 'false' ?>" data-vf-tab-target="steam">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-9.96 9.08l5.35 2.21a2.86 2.86 0 0 1 1.62-.5c.09 0 .18.01.27.02l2.38-3.45v-.05a3.85 3.85 0 1 1 3.85 3.85h-.09l-3.4 2.43c.01.07.01.14.01.21a2.88 2.88 0 0 1-5.73.44l-3.83-1.59A10 10 0 1 0 12 2zm-3.09 14.37-1.22-.5a2.16 2.16 0 0 0 3.96-.83 2.16 2.16 0 0 0-2.16-2.16c-.11 0-.22.01-.32.03l1.26.52a1.59 1.59 0 1 1-1.52 2.94zm6.6-4.49a2.57 2.57 0 1 0-2.57-2.57 2.57 2.57 0 0 0 2.57 2.57zm0-4.21a1.64 1.64 0 1 1-1.64 1.64 1.64 1.64 0 0 1 1.64-1.64z"/></svg>
          <span>Steam</span>
          <?php if ($hasSteamLinked): ?>
            <span class="vf-steam-tab-dot" title="Konto Steam połączone"></span>
          <?php endif; ?>
        </a>
        <a class="vf-profile-tab<?= $tab === 'about' ? ' is-active' : '' ?>" href="<?= $baseUrl ?>?tab=about" role="tab" aria-selected="<?= $tab === 'about' ? 'true' : 'false' ?>" data-vf-tab-target="about">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
          <span>O mnie</span>
        </a>
      </nav>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="posts" role="tabpanel"<?= $tab !== 'posts' ? ' hidden' : '' ?>>
      <?php if (empty($recentPosts)): ?>
        <div class="vf-profile-empty-state">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <p>Ten użytkownik nie opublikował jeszcze żadnych postów.</p>
        </div>
      <?php else: ?>
        <div class="vf-profile-post-list">
          <?php foreach ($recentPosts as $p): ?>
            <?php
              $pAt = (int) ($p['created_at'] ?? 0);
              $isStarter = (int) ($p['is_first_post'] ?? 0) === 1;
              $isBestPost = !empty($p['is_best_answer']);
              $pReacts = (int) ($p['reactions_count'] ?? 0);
              $pRep = (int) ($p['reputation_points'] ?? 0);
              $pTopReacts = is_array($p['top_reactions'] ?? null) ? $p['top_reactions'] : [];
              $pUrl = '/topic/' . (int) $p['topic_id'] . '-' . View::e((string) $p['topic_slug']) . '#post-' . (int) $p['id'];
              $pForumUrl = '/forum/' . (int) ($p['forum_id'] ?? 0) . '-' . View::e((string) ($p['forum_slug'] ?? 'dzial'));
              $rawPlain = html_entity_decode(trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) ($p['content_html'] ?? '')))), ENT_QUOTES | ENT_HTML5, 'UTF-8');
              $excerpt = mb_strlen($rawPlain) > 260 ? (mb_substr($rawPlain, 0, 257) . '…') : $rawPlain;
              $icoVariant = $isBestPost ? 'is-solved' : ($isStarter ? 'is-starter' : 'is-reply');
              $prefColor = preg_match('/^#[0-9a-f]{3,6}$/i', (string) ($p['prefix_color'] ?? '')) ? (string) $p['prefix_color'] : '#2563eb';
            ?>
            <article class="vf-profile-post-item<?= $isBestPost ? ' is-best' : ($isStarter ? ' is-starter' : '') ?>">
              <div class="vf-profile-entry-row">
                <span class="vf-profile-entry-ico <?= $icoVariant ?>" aria-hidden="true">
                  <?php if ($isBestPost): ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                  <?php elseif ($isStarter): ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>
                  <?php else: ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 17 4 12 9 7"/><path d="M20 18v-2a4 4 0 0 0-4-4H4"/></svg>
                  <?php endif; ?>
                </span>

                <div class="vf-profile-entry-body">
                  <div class="vf-profile-post-top">
                    <div class="vf-profile-post-kicker">
                      <span class="vf-profile-post-kind <?= $icoVariant ?>">
                        <?= $isBestPost ? 'Rozwiązanie' : ($isStarter ? 'Nowy temat' : 'Odpowiedź') ?>
                      </span>
                      <a href="<?= $pForumUrl ?>" class="vf-profile-post-forum">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/></svg>
                        <span><?= View::e((string) $p['forum_name']) ?></span>
                      </a>
                    </div>
                    <time class="vf-profile-post-time" datetime="<?= $pAt > 0 ? date('c', $pAt) : '' ?>" title="<?= date('d.m.Y H:i', $pAt) ?>">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                      <span><?= View::e(View::formatRelativeTime($pAt)) ?></span>
                    </time>
                  </div>

                  <h3 class="vf-profile-post-title">
                    <?php if (!empty($p['prefix_label'])): ?>
                      <span class="vf-profile-prefix" data-vf-style="--pref-c:<?= View::e($prefColor) ?>;"><?= View::e((string) $p['prefix_label']) ?></span>
                    <?php endif; ?>
                    <a href="<?= $pUrl ?>"><?= View::e((string) $p['topic_title']) ?></a>
                  </h3>

                  <?php if ($excerpt !== ''): ?>
                    <p class="vf-profile-post-excerpt <?= $icoVariant ?>"><?= View::e($excerpt) ?></p>
                  <?php endif; ?>

                  <div class="vf-profile-post-foot">
                    <div class="vf-profile-post-stats">
                      <?php if ($pTopReacts !== []): ?>
                        <span class="vf-profile-rx-cluster" title="Otrzymane reakcje">
                          <?php foreach ($pTopReacts as $rx): ?>
                            <span class="vf-profile-rx-pill" title="<?= View::e((string) ($rx['label'] ?? 'Reakcja')) ?>">
                              <?= View::renderReactionIcon($rx, 13) ?>
                              <span><?= (int) ($rx['count'] ?? 1) ?></span>
                            </span>
                          <?php endforeach; ?>
                        </span>
                      <?php elseif ($pReacts > 0): ?>
                        <span class="vf-profile-post-stat is-react" title="Otrzymane reakcje">
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                          <span><?= $pReacts ?> <?= $pReacts === 1 ? 'reakcja' : ($pReacts < 5 ? 'reakcje' : 'reakcji') ?></span>
                        </span>
                      <?php endif; ?>

                      <?php if ($pRep > 0): ?>
                        <span class="vf-profile-rep-tag is-pos" title="Zdobyta reputacja z tego posta">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                          <span>+<?= $pRep ?> pkt rep.</span>
                        </span>
                      <?php elseif ($pReacts === 0): ?>
                        <span class="vf-profile-post-stat is-muted" title="Opublikowano: <?= date('d.m.Y, H:i', $pAt) ?>">
                          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                          <span><?= date('d.m.Y, H:i', $pAt) ?></span>
                        </span>
                      <?php endif; ?>
                    </div>
                    <a href="<?= $pUrl ?>" class="vf-profile-post-go">
                      <span>Zobacz post</span>
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?= View::renderPagination(
        $tab === 'posts' ? (int) ($page ?? 1) : 1,
        (int) ($postsTotalCount ?? count($recentPosts ?? [])),
        (int) ($perPage ?? 10),
        $baseUrl . '?tab=posts',
        'postów'
      ) ?>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="topics" role="tabpanel"<?= $tab !== 'topics' ? ' hidden' : '' ?>>
      <?php if (empty($recentTopics)): ?>
        <div class="vf-profile-empty-state">
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          <p>Brak założonych tematów przez tego użytkownika.</p>
        </div>
      <?php else: ?>
        <div class="vf-profile-topic-list">
          <?php foreach ($recentTopics as $t): ?>
            <?php
              $tAt = (int) ($t['created_at'] ?? 0);
              $tReplies = max(0, (int) $t['posts_count'] - 1);
              $tViews = (int) $t['views_count'];
              $tPinned = !empty($t['is_pinned']);
              $tLocked = !empty($t['is_locked']);
              $tSolved = !empty($t['best_answer_post_id']);
              $tReacts = (int) ($t['reactions_count'] ?? 0);
              $tRep = (int) ($t['reputation_points'] ?? 0);
              $tTopReacts = is_array($t['top_reactions'] ?? null) ? $t['top_reactions'] : [];
              $tForumUrl = '/forum/' . (int) ($t['forum_id'] ?? 0) . '-' . View::e((string) ($t['forum_slug'] ?? 'dzial'));
              $tIcoCls = $tLocked ? 'is-locked' : ($tPinned ? 'is-pinned' : ($tSolved ? 'is-solved' : 'is-starter'));
              $tPrefColor = preg_match('/^#[0-9a-f]{3,6}$/i', (string) ($t['prefix_color'] ?? '')) ? (string) $t['prefix_color'] : '#2563eb';
            ?>
            <article class="vf-profile-topic-item<?= $tSolved ? ' is-solved' : ($tPinned ? ' is-pinned' : '') ?>">
              <div class="vf-profile-topic-left">
                <span class="vf-profile-entry-ico <?= $tIcoCls ?>" aria-hidden="true">
                  <?php if ($tLocked): ?>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  <?php elseif ($tPinned): ?>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                  <?php elseif ($tSolved): ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                  <?php else: ?>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>
                  <?php endif; ?>
                </span>

                <div class="vf-profile-topic-main">
                  <div class="vf-profile-topic-title-row">
                    <?php if ($tPinned): ?>
                      <span class="vf-profile-topic-flag is-pinned is-icon-only" title="Temat przypięty" aria-label="Temat przypięty">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>
                      </span>
                    <?php endif; ?>
                    <?php if ($tLocked): ?>
                      <span class="vf-profile-topic-flag is-locked is-icon-only" title="Temat zamknięty" aria-label="Temat zamknięty">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                      </span>
                    <?php endif; ?>
                    <?php if ($tSolved): ?>
                      <span class="vf-profile-post-solved is-icon-only" title="Temat rozwiązany" aria-label="Temat rozwiązany">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                      </span>
                    <?php endif; ?>
                    <?php if (!empty($t['prefix_label'])): ?>
                      <span class="vf-profile-prefix" data-vf-style="--pref-c:<?= View::e($tPrefColor) ?>;"><?= View::e((string) $t['prefix_label']) ?></span>
                    <?php endif; ?>
                    <a href="/topic/<?= (int) $t['id'] ?>-<?= View::e((string) $t['slug']) ?>" class="vf-profile-topic-title">
                      <?= View::e((string) $t['title']) ?>
                    </a>
                  </div>

                  <div class="vf-profile-topic-meta">
                    <a href="<?= $tForumUrl ?>" class="vf-profile-post-forum">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.93a2 2 0 0 1-1.66-.9l-.82-1.2A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13c0 1.1.9 2 2 2Z"/></svg>
                      <span><?= View::e((string) $t['forum_name']) ?></span>
                    </a>
                    <span class="vf-profile-topic-time" title="<?= date('d.m.Y H:i', $tAt) ?>">
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                      <span><?= View::e(View::formatRelativeTime($tAt)) ?></span>
                    </span>
                  </div>

                  <?php if ($tTopReacts !== []): ?>
                    <div class="vf-profile-topic-rep-row">
                      <span class="vf-profile-rx-cluster">
                        <?php foreach ($tTopReacts as $rx): ?>
                          <span class="vf-profile-rx-pill" title="<?= View::e((string) ($rx['label'] ?? 'Reakcja')) ?>">
                            <?= View::renderReactionIcon($rx, 12) ?>
                            <span><?= (int) ($rx['count'] ?? 1) ?></span>
                          </span>
                        <?php endforeach; ?>
                      </span>
                    </div>
                  <?php endif; ?>
                </div>
              </div>

              <div class="vf-profile-topic-nums">
                <?php if ($tRep > 0 || $tReacts > 0): ?>
                  <div class="vf-profile-topic-num is-rep" title="Reputacja tematu">
                    <strong>
                      <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                      +<?= $tRep ?>
                    </strong>
                    <span>rep.</span>
                  </div>
                <?php endif; ?>
                <div class="vf-profile-topic-num" title="Odpowiedzi">
                  <strong>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                    <?= $tReplies ?>
                  </strong>
                  <span>odp.</span>
                </div>
                <div class="vf-profile-topic-num" title="Wyświetlenia">
                  <strong>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <?= $tViews ?>
                  </strong>
                  <span>wyśw.</span>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?= View::renderPagination(
        $tab === 'topics' ? (int) ($page ?? 1) : 1,
        (int) ($topicsCount ?? count($recentTopics ?? [])),
        (int) ($perPage ?? 10),
        $baseUrl . '?tab=topics',
        'tematów'
      ) ?>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="statuses" role="tabpanel"<?= $tab !== 'statuses' ? ' hidden' : '' ?>>
      <?php
        $profStatuses = is_array($memberStatuses ?? null) ? $memberStatuses : [];
        $stViewerId = !empty($currentUser) ? (int) $currentUser['id'] : 0;
        $stIsStaff = !empty($isStaffViewer) || (!empty($currentUser) && ((int) ($currentUser['is_moderator'] ?? 0) === 1 || (int) ($currentUser['is_admin'] ?? 0) === 1));
        $stCanInteract = $stViewerId > 0 && (int) ($currentUser['is_banned'] ?? 0) === 0;
        $stCanComposeOwn = $isOwn && $stCanInteract;
        $stDailyLimit = max(0, (int) ($statusDailyLimit ?? 5));
        $stDailyUsed = max(0, (int) ($statusDailyUsed ?? 0));
        $stLimitReached = $stDailyLimit > 0 && $stDailyUsed >= $stDailyLimit;
        $profStInitJson = json_encode($profStatuses, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]';
        $emptyStatusMsg = $isOwn
          ? 'Nie masz jeszcze żadnych statusów. Napisz krótki wpis powyżej!'
          : ('Użytkownik ' . (string) $member['username'] . ' nie opublikował jeszcze żadnych statusów.');
      ?>
      <div
        class="vf-profile-statuses-box"
        data-vf-statuses
        data-member-id="<?= (int) $member['id'] ?>"
        data-max-items="15"
        data-per-page="5"
        data-max-pages="3"
        data-csrf="<?= View::e(Csrf::token()) ?>"
        data-viewer-id="<?= $stViewerId ?>"
        data-is-staff="<?= $stIsStaff ? '1' : '0' ?>"
        data-can-post="<?= $stCanInteract ? '1' : '0' ?>"
        data-daily-limit="<?= $stDailyLimit ?>"
        data-daily-used="<?= $stDailyUsed ?>"
        data-empty-message="<?= View::e($emptyStatusMsg) ?>"
      >
        <script type="application/json" data-vf-statuses-init><?= $profStInitJson ?></script>
        <?php if ($stCanComposeOwn): ?>
          <form class="vf-status-composer vf-profile-status-composer<?= $stLimitReached ? ' is-limit-reached' : '' ?>" data-vf-status-form>
            <textarea
              name="content"
              rows="2"
              maxlength="280"
              class="vf-textarea vf-status-input"
              data-default-placeholder="Co u Ciebie słychać, <?= View::e((string) $currentUser['username']) ?>? Dodaj aktualizację statusu na swój profil..."
              placeholder="<?= $stLimitReached ? ('Osiągnięto dzienny limit statusów (' . $stDailyUsed . '/' . $stDailyLimit . '). Kolejny dodasz jutro.') : ('Co u Ciebie słychać, ' . View::e((string) $currentUser['username']) . '? Dodaj aktualizację statusu na swój profil...') ?>"
              <?= $stLimitReached ? 'disabled' : '' ?>
              required
            ></textarea>
            <div class="vf-status-composer-bar">
              <div class="vf-status-composer-left">
                <select name="mood" class="vf-input vf-status-mood-select" aria-label="Nastrój lub aktywność"<?= $stLimitReached ? ' disabled' : '' ?>>
                  <option value="none" data-icon="mood_none" data-color="#64748b">Bez nastroju</option>
                  <option value="gaming" data-icon="mood_gaming" data-color="#10b981">Gra teraz</option>
                  <option value="coding" data-icon="mood_coding" data-color="#3b82f6">Koduje</option>
                  <option value="music" data-icon="mood_music" data-color="#8b5cf6">Słucha muzyki</option>
                  <option value="chill" data-icon="mood_chill" data-color="#f59e0b">Relaks</option>
                  <option value="idea" data-icon="mood_idea" data-color="#f43f5e">Nowy pomysł</option>
                </select>
                <button
                  type="button"
                  class="vf-status-emoji-btn"
                  data-vf-status-emoji-btn
                  aria-haspopup="dialog"
                  aria-expanded="false"
                  title="Wstaw emotkę / emoji"
                  aria-label="Wstaw emotkę / emoji"
                  <?= $stLimitReached ? 'disabled' : '' ?>
                >
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>
                </button>
              </div>
              <div class="vf-status-composer-right">
                <?php if ($stDailyLimit > 0): ?>
                  <span class="vf-status-daily-quota<?= $stLimitReached ? ' is-full' : '' ?>" data-vf-status-daily-quota title="Dzienny limit dodawania statusów">
                    Dziś: <?= $stDailyUsed ?>/<?= $stDailyLimit ?>
                  </span>
                <?php endif; ?>
                <span class="vf-status-char-count" data-vf-status-char-count aria-live="polite">0/280</span>
                <button type="submit" class="vf-btn vf-btn-sm"<?= $stLimitReached ? ' disabled' : '' ?>>Opublikuj status</button>
              </div>
            </div>
          </form>
        <?php endif; ?>
        <div class="vf-status-feed vf-profile-status-feed" data-vf-status-feed>
          <?php if ($profStatuses === []): ?>
            <div class="vf-u-s425 vf-muted"><?= View::e($emptyStatusMsg) ?></div>
          <?php else: ?>
            <?php
              $moodMetaProf = [
                'gaming' => ['label' => 'Gra teraz', 'color' => '#10b981', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/></svg>'],
                'coding' => ['label' => 'Koduje', 'color' => '#3b82f6', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>'],
                'music'  => ['label' => 'Słucha muzyki', 'color' => '#8b5cf6', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>'],
                'chill'  => ['label' => 'Relaks', 'color' => '#f59e0b', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>'],
                'idea'   => ['label' => 'Pomysł', 'color' => '#f43f5e', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>'],
              ];
            ?>
            <?php foreach (array_slice($profStatuses, 0, 5) as $stItem): ?>
              <?php
                $sid = (int) $stItem['id'];
                $sReplies = is_array($stItem['replies'] ?? null) ? $stItem['replies'] : [];
                $sReacts = is_array($stItem['reactions'] ?? null) ? $stItem['reactions'] : [];
                $sMood = (string) ($stItem['mood'] ?? 'none');
                $sAuthorUrl = '/member/' . (int) $stItem['member_id'] . '-' . urlencode((string) ($stItem['author_slug'] ?? 'uzytkownik'));
                $stIsOwnProf = $stViewerId > 0 && $stViewerId === (int) $stItem['member_id'];
                $stCanReactProf = $stCanInteract && !$stIsOwnProf;
              ?>
              <article class="vf-status-item" data-status-id="<?= $sid ?>">
                <div class="vf-status-item-head">
                  <div class="vf-status-author">
                    <a href="<?= View::e($sAuthorUrl) ?>" class="vf-status-author-link"><?= View::formatUsername((string) $stItem['author_name'], $stItem['author_color'] ?? null, $stItem['author_prefix'] ?? null, $stItem['author_suffix'] ?? null, $stItem['author_group_name'] ?? null) ?></a>
                    <?php if (isset($moodMetaProf[$sMood])): ?>
                      <span class="vf-status-mood" data-vf-style="color:<?= View::e($moodMetaProf[$sMood]['color']) ?>;">· <?= $moodMetaProf[$sMood]['svg'] ?><span><?= View::e($moodMetaProf[$sMood]['label']) ?></span></span>
                    <?php endif; ?>
                  </div>
                  <span class="vf-status-time"><?= View::e(View::timeAgo((int) $stItem['created_at'])) ?></span>
                </div>
                <p class="vf-status-body"><?= View::renderCustomEmojis(nl2br(View::e((string) $stItem['content'])), $customEmojis ?? []) ?></p>
                <div class="vf-status-actions-row">
                  <div class="vf-chat-reactions vf-status-reacts">
                    <?php
                      $sTotalReactsProf = 0;
                      foreach ($sReacts as $rxCntRow) {
                        $sTotalReactsProf += (int) ($rxCntRow['count'] ?? 0);
                      }
                    ?>
                    <?php foreach ($sReacts as $rx): ?>
                      <?php $rxColorHex = (string) ($rx['color_hex'] ?? View::reactionColorHex($rx)); ?>
                      <button type="button" class="vf-chat-react-chip vf-status-rx-chip<?= ((int) ($stItem['viewer_reaction_id'] ?? 0) === (int) $rx['reaction_id']) ? ' is-mine' : '' ?>" data-vf-status-react="<?= $sid ?>" data-reaction-id="<?= (int) $rx['reaction_id'] ?>" data-vf-style="--vf-react-color:<?= View::e($rxColorHex) ?>;" title="<?= View::e((string) ($rx['label'] ?? 'Reakcja')) ?>"<?= !$stCanReactProf ? ' disabled' : '' ?>>
                        <span class="vf-chat-react-ico"><?= View::renderReactionIcon($rx, 14) ?></span>
                        <span><?= (int) $rx['count'] ?></span>
                      </button>
                    <?php endforeach; ?>
                    <?php if ($sTotalReactsProf > 0): ?>
                      <button type="button" class="vf-chat-reactors-btn vf-status-reactors-btn" data-vf-status-reactors-open="<?= $sid ?>" aria-haspopup="dialog" aria-expanded="false" title="Zobacz, kto zareagował na ten status">Kto? (<?= $sTotalReactsProf ?>)</button>
                    <?php endif; ?>
                    <?php if ($stCanReactProf): ?>
                      <button
                        type="button"
                        class="vf-chat-react-plus"
                        data-vf-status-react-toggle="<?= $sid ?>"
                        aria-haspopup="true"
                        aria-expanded="false"
                        title="Dodaj lub zmień reakcję"
                        aria-label="Dodaj reakcję"
                      ><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11v1a10 10 0 1 1-9-10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/><path d="M16 5h6"/><path d="M19 2v6"/></svg></button>
                    <?php endif; ?>
                  </div>
                  <?php if ($stCanInteract || count($sReplies) > 0): ?>
                    <button type="button" class="vf-status-action-btn" data-vf-status-replies-toggle="<?= $sid ?>">
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                      <span><?= count($sReplies) > 0 ? ('Odpowiedzi (' . count($sReplies) . ')') : 'Odpowiedz' ?></span>
                    </button>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
        <nav class="vf-status-pager" data-vf-status-pager aria-label="Stronicowanie statusów" hidden></nav>
      </div>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="steam" role="tabpanel"<?= $tab !== 'steam' ? ' hidden' : '' ?>>
      <div class="vf-u-s157">
        <?php if (!empty($steamFlash)): ?>
          <div class="vf-u-s14 vf-alert-success"><?= View::e((string) $steamFlash) ?></div>
        <?php endif; ?>
        <?php if (!empty($steamError)): ?>
          <div class="vf-u-s426 vf-alert-danger">
            <?= View::e((string) $steamError) ?>
          </div>
        <?php endif; ?>

        <?php if ($hasSteamLinked):
          $sPersona = trim((string) ($member['steam_persona'] ?? $member['steam_persona_name'] ?? '')) ?: (string) $member['username'];
          $sAvatar = View::safeMediaUrl($member['steam_avatar_url'] ?? null);
          $sUrl = \VeloForum\Service\SteamService::sanitizeProfileUrl((string) ($member['steam_profile_url'] ?? ''))
            ?: ('https://steamcommunity.com/profiles/' . (string) $member['steam_id64']);
          $sCountry = (string) ($member['steam_country'] ?? $member['steam_country_code'] ?? 'PL');
          $sLevel = (int) ($member['steam_level'] ?? 0);
          $sVacBanned = (int) ($member['steam_vac_banned'] ?? 0) === 1;
          $sCs16Hrs = (int) ($member['steam_cs16_hours'] ?? 0);
          $sCs2Hrs = (int) ($member['steam_cs2_hours'] ?? 0);
          $sLinkedAt = (int) ($member['steam_linked_at'] ?? 0);
        ?>
          <div class="vf-steam-card">
            <div class="vf-steam-card-head">
              <div class="vf-steam-identity">
                <div class="vf-steam-avatar">
                  <?php if ($sAvatar): ?>
                    <img src="<?= View::e($sAvatar) ?>" alt="<?= View::e($sPersona) ?>" loading="lazy" decoding="async">
                  <?php else: ?>
                    <span><?= View::e(View::avatarInitial($sPersona)) ?></span>
                  <?php endif; ?>
                </div>
                <div>
                  <div class="vf-u-s225">
                    <strong class="vf-u-s395"><?= View::e($sPersona) ?></strong>
                    <?= \VeloForum\Service\AmxBansService::renderCountryFlagSvg($sCountry, 'vf-flag-svg') ?>
                    <?php if ($sLevel > 0): ?>
                      <span class="vf-steam-level-tag vf-tabular">Poziom <?= $sLevel ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="vf-u-s283 vf-muted">
                    Połączono <?= $sLinkedAt > 0 ? date('d.m.Y', $sLinkedAt) : 'niedawno' ?>
                    · Status VAC: <strong data-vf-style="color:<?= $sVacBanned ? '#dc2626' : '#059669' ?>;"><?= $sVacBanned ? 'Wykryto blokadę VAC' : 'Czyste konto (Brak VAC)' ?></strong>
                  </div>
                </div>
              </div>
              <div class="vf-u-s225">
                <?php if ($isOwn): ?>
                  <form method="post" action="/member/steam/refresh" class="vf-u-s14">
                    <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                    <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Odśwież ze Steam</button>
                  </form>
                <?php endif; ?>
                <a href="<?= View::e($sUrl) ?>" target="_blank" rel="noopener noreferrer" class="vf-btn vf-btn-sm">
                  Otwórz profil Steam ↗
                </a>
              </div>
            </div>

            <div class="vf-steam-ids-grid">
              <div class="vf-steam-id-cell">
                <span>SteamID (CS 1.6 / AMXX)</span>
                <div class="vf-steam-id-row">
                  <code><?= View::e((string) ($member['steam_id2'] ?? '')) ?></code>
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-copy-text="<?= View::e((string) ($member['steam_id2'] ?? '')) ?>">Kopiuj</button>
                </div>
              </div>
              <div class="vf-steam-id-cell">
                <span>SteamID64</span>
                <div class="vf-steam-id-row">
                  <code><?= View::e((string) ($member['steam_id64'] ?? '')) ?></code>
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-copy-text="<?= View::e((string) ($member['steam_id64'] ?? '')) ?>">Kopiuj</button>
                </div>
              </div>
              <div class="vf-steam-id-cell">
                <span>SteamID3</span>
                <div class="vf-steam-id-row">
                  <code><?= View::e((string) ($member['steam_id3'] ?? '')) ?></code>
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-copy-text="<?= View::e((string) ($member['steam_id3'] ?? '')) ?>">Kopiuj</button>
                </div>
              </div>
            </div>

            <div class="vf-steam-metrics-grid vf-tabular">
              <div class="vf-steam-metric">
                <span>Counter-Strike 1.6</span>
                <strong><?= $sCs16Hrs > 0 ? ($sCs16Hrs . ' godz.') : '—' ?></strong>
              </div>
              <div class="vf-steam-metric">
                <span>Counter-Strike 2</span>
                <strong><?= $sCs2Hrs > 0 ? ($sCs2Hrs . ' godz.') : '—' ?></strong>
              </div>
              <div class="vf-steam-metric">
                <span>Status AMXBans CS 1.6</span>
                <strong data-vf-style="color:<?= $activeSteamBansCount > 0 ? '#dc2626' : '#059669' ?>;">
                  <?= $activeSteamBansCount > 0 ? ('Aktywny ban (' . $activeSteamBansCount . ')') : (count($steamBansList) > 0 ? ('Czysty (' . count($steamBansList) . ' hist.)') : 'Czysty (0 banów)') ?>
                </strong>
              </div>
              <div class="vf-steam-metric">
                <span>Usługi / Admin AMXX</span>
                <strong><?= count($steamAmxLinksList) ?></strong>
              </div>
            </div>

            <?php if ($steamAmxLinksList !== []): ?>
              <div class="vf-u-s186 vf-subbox">
                <div class="vf-u-s276">Przypisane uprawnienia i usługi AMX Mod X</div>
                <?php foreach ($steamAmxLinksList as $lnk):
                  $lnkComment = trim((string) ($lnk['service_comment'] ?? ''));
                  if ($lnkComment === '') {
                    $lnkComment = trim((string) ($lnk['service_label'] ?? ''));
                  }
                  $lnkPfxName = trim((string) ($lnk['service_prefix_name'] ?? ''));
                  $lnkPfxColor = View::safeGroupColor($lnk['service_prefix_color'] ?? null, '#2563eb');
                ?>
                  <div class="vf-u-s427">
                    <div>
                      <span class="vf-amx-admin-title-row">
                        <?php if ($lnkPfxName !== ''): ?>
                          <span class="vf-amx-service-prefix" data-vf-style="--amx-pfx:<?= View::e($lnkPfxColor) ?>;"><?= View::e($lnkPfxName) ?></span>
                        <?php endif; ?>
                        <strong><?= View::e((string) ($lnk['nickname'] ?: ($lnk['steamid'] ?? 'Usługa AMXX'))) ?></strong>
                      </span>
                      <?php if ($lnkComment !== ''): ?>
                        <span class="vf-muted">· <?= View::e($lnkComment) ?></span>
                      <?php endif; ?>
                      <?php if (!empty($lnk['assigned_server_names'])): ?>
                        <div class="vf-u-s74 vf-muted">Serwery: <?= View::e(implode(', ', $lnk['assigned_server_names'])) ?></div>
                      <?php endif; ?>
                    </div>
                    <?php if (!empty($lnk['access'])): ?>
                      <code class="vf-u-s17"><?= View::e((string) $lnk['access']) ?></code>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if ($steamBansList !== []): ?>
              <div class="vf-u-s186 vf-subbox">
                <div class="vf-u-s267">
                  <span class="vf-u-s276">Historia AMXBans dla <?= View::e((string) ($member['steam_id2'] ?? '')) ?></span>
                  <a href="/bans?q=<?= urlencode((string) ($member['steam_id2'] ?? '')) ?>" class="vf-u-s28">Zobacz w /bans →</a>
                </div>
                <?php foreach ($steamBansList as $sb):
                  $sbSt = \VeloForum\Service\AmxBansService::banStatus($sb);
                ?>
                  <div class="vf-u-s428">
                    <div>
                      <strong>#<?= (int) $sb['bid'] ?> <?= View::e((string) $sb['ban_reason']) ?></strong>
                      <div class="vf-u-s270 vf-muted">
                        <?= date('d.m.Y H:i', (int) $sb['ban_created']) ?> · <?= View::e((string) $sb['server_name']) ?> · Admin: <?= View::e((string) $sb['admin_nick']) ?>
                      </div>
                    </div>
                    <span class="vf-amx-status is-<?= View::e($sbSt) ?>">
                      <span class="vf-amx-dot"></span>
                      <?= View::e(\VeloForum\Service\AmxBansService::formatDuration((int) $sb['ban_length'])) ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="vf-u-s429 vf-subbox">
            <strong class="vf-u-s415">Brak połączonego profilu Steam</strong>
            <p class="vf-u-s430 vf-muted">
              <?= $isOwn
                ? 'Dodaj swój link Steam lub SteamID poniżej, aby aktywować wizytówkę gracza i weryfikację AMXBans CS 1.6.'
                : ('Użytkownik ' . View::e((string) $member['username']) . ' nie połączył jeszcze swojego konta Steam.') ?>
            </p>
          </div>
        <?php endif; ?>

        <?php if ($isOwn): ?>
          <form method="post" action="/member/steam/save" class="vf-u-s166 vf-subbox" data-vf-steam-form>
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <div class="vf-u-s173">
              <strong class="vf-u-s268"><?= $hasSteamLinked ? 'Zaktualizuj powiązanie konta Steam' : 'Połącz konto Steam z profilem' ?></strong>
              <span class="vf-u-s17 vf-muted">Obsługuje URL, STEAM_0:X:Y, SteamID64 i [U:1:Z]</span>
            </div>
            <label class="vf-field">
              <span>Link do profilu Steam lub SteamID *</span>
              <input
                type="text"
                name="steam_input"
                class="vf-input"
                required
                data-vf-steam-input
                value="<?= View::e((string) ($member['steam_id2'] ?: ($member['steam_profile_url'] ?? ''))) ?>"
                placeholder="np. STEAM_0:1:45219804 lub https://steamcommunity.com/profiles/76561198050705337"
              >
            </label>
            <div class="vf-steam-live-preview" data-vf-steam-preview hidden></div>

            <div class="vf-u-s431 vf-muted">
              Nick, awatar, kraj, poziom Steam, status VAC oraz przegrane godziny w <strong>CS 1.6</strong> i <strong>CS2</strong> są pobierane automatycznie ze Steam po zapisaniu linku lub SteamID (upewnij się, że szczegóły gier na profilu Steam są publiczne).
            </div>
            <div class="vf-u-s432">
              <button type="submit" class="vf-btn"><?= $hasSteamLinked ? 'Zaktualizuj i pobierz dane ze Steam' : 'Połącz konto Steam i pobierz dane' ?></button>
            </div>
          </form>
          <?php if ($hasSteamLinked): ?>
            <form method="post" action="/member/steam/unlink" data-vf-confirm-delete>
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger" data-confirm-label="Potwierdź odłączenie">Odłącz konto Steam</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="reactions" role="tabpanel"<?= $tab !== 'reactions' ? ' hidden' : '' ?>>
      <div class="vf-u-s433">
        <span class="vf-muted">Łącznie otrzymanych reakcji: <strong class="vf-u-s310"><?= $totalReactReceived ?></strong></span>
        <span class="vf-muted">Bilans reputacji: <strong class="vf-u-s387"><?= $mRep ?> pkt</strong></span>
      </div>
      <?php foreach ($reactionStats ?? [] as $rs): ?>
        <?php
          $cnt = (int) $rs['total'];
          $pct = $totalReactReceived > 0 ? (int) round(($cnt / $maxReactCount) * 100) : 0;
          $iconHtml = View::renderReactionIcon($rs, 20);
        ?>
        <div class="vf-u-s434 vf-row">
          <div class="vf-u-s435">
            <span class="vf-u-s436"><?= $iconHtml ?></span>
            <div>
              <strong><?= View::e((string) $rs['label']) ?></strong>
              <div class="vf-u-s17 vf-muted"><?= (int) $rs['points'] >= 0 ? '+' . (int) $rs['points'] : (int) $rs['points'] ?> pkt reputacji</div>
            </div>
          </div>
          <div class="vf-react-meter" aria-hidden="true">
            <span data-vf-style="width:<?= $pct ?>%;"></span>
          </div>
          <strong class="vf-u-s437"><?= $cnt ?>×</strong>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="donations" role="tabpanel"<?= $tab !== 'donations' ? ' hidden' : '' ?>>
      <div class="vf-u-s433">
        <div class="vf-u-s438">
          <span class="vf-muted">Łączne wsparcie: <strong class="vf-u-s310"><?= number_format($donTotal, 2, ',', ' ') ?> <?= View::e($donCur) ?></strong></span>
          <span class="vf-muted">Wpłaty: <strong class="vf-u-s387"><?= $donCount ?></strong></span>
        </div>
        <a href="/donations" class="vf-btn vf-btn-sm">Wesprzyj forum</a>
      </div>
      <?php if (empty($memberDonations)): ?>
        <div class="vf-row">
          <span class="vf-muted">Brak publicznych dotacji powiązanych z tym profilem.</span>
        </div>
      <?php else: ?>
        <?php foreach ($memberDonations as $md): ?>
          <?php
            $mdAt = (int) ($md['completed_at'] ?? $md['created_at'] ?? time());
            $mdAmt = number_format((float) ($md['amount'] ?? 0), 2, ',', ' ');
            $mdCur = (string) ($md['currency'] ?? 'PLN');
            $mdAnon = (int) ($md['is_anonymous'] ?? 0) === 1;
          ?>
          <div class="vf-u-s439 vf-row">
            <div class="vf-u-s131">
              <div class="vf-u-s225">
                <strong class="vf-u-s440"><?= View::e($mdAmt . ' ' . $mdCur) ?></strong>
                <span class="vf-post-type-tag"><?= ($md['source'] ?? 'paypal') === 'manual' ? 'Wpłata ręczna' : 'PayPal' ?></span>
                <?php if ($mdAnon): ?>
                  <span class="vf-post-type-tag" title="Widoczne tylko dla Ciebie oraz administratora">Anonimowa (prywatna)</span>
                <?php endif; ?>
              </div>
              <?php if (!empty($md['message'])): ?>
                <p class="vf-u-s441">„<?= View::e((string) $md['message']) ?>”</p>
              <?php endif; ?>
              <div class="vf-u-s442 vf-muted">
                <span title="<?= date('d.m.Y H:i', $mdAt) ?>"><?= View::e(View::formatRelativeTime($mdAt)) ?></span>
                <?php if (!empty($md['topic_id'])): ?>
                  <span>·</span>
                  <a href="/topic/<?= (int) $md['topic_id'] ?>-<?= View::e((string) ($md['topic_slug'] ?? 'dotacja')) ?>">Zobacz temat podziękowania →</a>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="vf-tab-panel" data-vf-tab-panel="about" role="tabpanel"<?= $tab !== 'about' ? ' hidden' : '' ?>>
      <?php
        $memberCustom = json_decode((string) ($member['custom_fields'] ?? '{}'), true);
        if (!is_array($memberCustom)) { $memberCustom = []; }
      ?>
      <div class="vf-u-s443">
        <div>
          <div class="vf-u-s444 vf-muted">O użytkowniku</div>
          <p class="vf-u-s14"><?= !empty($member['bio']) ? nl2br(View::e((string) $member['bio'])) : '<span class="vf-muted">Użytkownik nie uzupełnił jeszcze opisu.</span>' ?></p>
        </div>
        <?php if (!empty($profileFields)): ?>
          <div class="vf-u-s445 vf-subbox">
            <?php foreach ($profileFields as $pf): ?>
              <?php $pfVal = trim((string) ($memberCustom[$pf['field_key']] ?? '')); ?>
              <div>
                <div class="vf-u-s17 vf-muted"><?= View::e((string) $pf['label']) ?></div>
                <div class="vf-u-s446"><?= $pfVal !== '' ? View::e($pfVal) : '<span class="vf-muted">Nie podano</span>' ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php $memberSigText = trim((string) ($member['signature'] ?? '')); ?>
        <?php if ($memberSigText !== ''): ?>
          <div class="vf-u-s447">
            <div class="vf-u-s448 vf-muted">Sygnatura pod postami</div>
            <div class="vf-muted"><?= View::e($memberSigText) ?></div>
          </div>
        <?php endif; ?>

        <?php if ($isOwn): ?>
          <div class="vf-about-edit-cta">
            <span class="vf-muted">Chcesz zmienić awatar, tło, opis, sygnaturę lub muzykę profilową?</span>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-edit-profile-open aria-haspopup="dialog" aria-controls="vf-edit-profile-modal">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
              <span>Otwórz edycję profilu</span>
            </button>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <aside class="vf-profile-sidebar">
    <?php if (!empty($youtubeVideoId)): ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-head-icon-title">
            <span>Muzyka profilowa</span>
          </span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f43f5e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="18" r="4"/><path d="M12 18V2l7 4"/></svg>
        </div>
        <div class="vf-u-s453">
          <div class="vf-profile-music-frame">
            <iframe
              src="https://www.youtube-nocookie.com/embed/<?= View::e($youtubeVideoId) ?>?rel=0"
              title="Muzyka profilowa użytkownika <?= View::e($member['username']) ?>"
              allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
              loading="lazy"
              allowfullscreen
            ></iframe>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <?php
      $hmData = is_array($activityHeatmap ?? null) ? $activityHeatmap : ['cells' => [], 'total' => 0, 'total_online_seconds' => 0, 'active_days' => 0];
      $hmCells = is_array($hmData['cells'] ?? null) ? $hmData['cells'] : [];
      $hmTotal = (int) ($hmData['total'] ?? 0);
      $hmOnlineSec = (int) ($hmData['total_online_seconds'] ?? 0);
      $hmOnlineFmt = $hmOnlineSec >= 60 ? \VeloForum\Repository\OnlineTimeRepository::formatDuration($hmOnlineSec) : '';
      $hmActiveDays = (int) ($hmData['active_days'] ?? 0);
    ?>
    <?php if ($hmCells !== []): ?>
      <section class="vf-card vf-surface-card vf-heatmap-card">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-head-icon-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/></svg>
            <span>Mapa aktywności (12 tyg.)</span>
          </span>
          <strong class="vf-heatmap-total">
            <?= $hmTotal ?> wpisów<?php if ($hmOnlineFmt !== ''): ?> · <?= View::e($hmOnlineFmt) ?> online<?php endif; ?>
          </strong>
        </div>
        <div class="vf-heatmap-body">
          <div class="vf-heatmap-grid" role="img" aria-label="Mapa aktywności za ostatnie 12 tygodni: <?= $hmTotal ?> wpisów<?= $hmOnlineFmt !== '' ? ' oraz ' . View::e($hmOnlineFmt) . ' online' : '' ?> w ciągu <?= $hmActiveDays ?> aktywnych dni">
            <?php foreach ($hmCells as $cell): ?>
              <?php
                $cLvl = max(0, min(4, (int) ($cell['level'] ?? 0)));
                $cCnt = (int) ($cell['count'] ?? 0);
                $cLbl = (string) ($cell['label'] ?? '');
                $cOnLbl = (string) ($cell['online_label'] ?? '');
                $cParts = [];
                if ($cCnt > 0) {
                  $cParts[] = $cCnt === 1 ? '1 wpis' : ($cCnt . ' wpisów');
                }
                if ($cOnLbl !== '') {
                  $cParts[] = $cOnLbl . ' online';
                }
                $cTip = $cLbl . ' — ' . ($cParts !== [] ? implode(' · ', $cParts) : 'brak aktywności');
              ?>
              <span class="vf-heatmap-cell is-lvl-<?= $cLvl ?>" tabindex="0" data-tooltip="<?= View::e($cTip) ?>"></span>
            <?php endforeach; ?>
          </div>
          <div class="vf-heatmap-foot">
            <span class="vf-muted">Aktywne dni: <strong class="vf-u-s310"><?= $hmActiveDays ?></strong> / 84</span>
            <div class="vf-heatmap-legend" aria-hidden="true">
              <span>Mniej</span>
              <span class="vf-heatmap-cell is-lvl-0"></span>
              <span class="vf-heatmap-cell is-lvl-1"></span>
              <span class="vf-heatmap-cell is-lvl-2"></span>
              <span class="vf-heatmap-cell is-lvl-3"></span>
              <span class="vf-heatmap-cell is-lvl-4"></span>
              <span>Więcej</span>
            </div>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <?php
      $pVisitors = is_array($profileVisitors ?? null) ? $profileVisitors : [];
      $pVisitorsTotal = (int) ($profileVisitorsCount ?? count($pVisitors));
    ?>
    <section class="vf-card vf-surface-card vf-profile-visitors-card">
      <div class="vf-card-head vf-card-head-flex">
        <span class="vf-head-icon-title">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          <span>Ostatni odwiedzający</span>
        </span>
        <span class="vf-profile-visitors-count" title="Łączna liczba unikalnych użytkowników, którzy odwiedzili ten profil"><?= $pVisitorsTotal ?></span>
      </div>
      <?php if ($pVisitors === []): ?>
        <div class="vf-profile-visitors-empty">
          <span class="vf-muted">Brak ostatnich odwiedzin profilu.</span>
        </div>
      <?php else: ?>
        <div class="vf-profile-visitors-list">
          <?php foreach ($pVisitors as $pv): ?>
            <?php
              $pvId = (int) ($pv['id'] ?? 0);
              $pvName = (string) ($pv['username'] ?? 'Użytkownik');
              $pvSlug = (string) ($pv['slug'] ?? strtolower($pvName));
              $pvUrl = '/member/' . $pvId . '-' . View::e($pvSlug);
              $pvInit = View::avatarInitial($pvName);
              $pvBg = View::avatarBgColor($pv['group_color'] ?? null, $pvName);
              $pvAvStyle = View::avatarBgStyle($pv['avatar_url'] ?? null, $pv['group_color'] ?? null, $pvName);
              $pvOnline = View::isOnline(isset($pv['last_activity_at']) ? (int) $pv['last_activity_at'] : null);
              $pvAt = (int) ($pv['visited_at'] ?? time());
              $pvVisits = max(1, (int) ($pv['visits_count'] ?? 1));
              $pvTip = 'Odwiedzono: ' . date('d.m.Y H:i', $pvAt) . ($pvVisits > 1 ? (' · Wizyt: ' . $pvVisits) : '');
            ?>
            <div class="vf-profile-visitor-row">
              <a href="<?= $pvUrl ?>" class="vf-profile-visitor-user">
                <span class="vf-avatar vf-profile-visitor-ava"<?= $pvAvStyle !== '' ? ' data-vf-style="' . $pvAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($pvBg) ?>">
                  <?php if (!empty($pv['avatar_url'])): ?>
                    <img src="<?= View::e((string) $pv['avatar_url']) ?>" alt="<?= View::e($pvName) ?>" data-vf-initials="<?= View::e($pvInit) ?>" loading="lazy" decoding="async">
                  <?php else: ?>
                    <?= View::e($pvInit) ?>
                  <?php endif; ?>
                  <?php if ($pvOnline): ?>
                    <span class="vf-avatar-online" aria-hidden="true"></span>
                  <?php endif; ?>
                </span>
                <span class="vf-profile-visitor-name">
                  <?= View::formatUsername($pvName, $pv['group_color'] ?? null, $pv['group_prefix'] ?? null, $pv['group_suffix'] ?? null, $pv['group_name'] ?? null) ?>
                </span>
              </a>
              <time class="vf-profile-visitor-time" datetime="<?= date('c', $pvAt) ?>" data-tooltip="<?= View::e($pvTip) ?>">
                <?= View::e(View::formatRelativeTime($pvAt)) ?>
              </time>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <?php if (!empty($ownedServers) && is_array($ownedServers)): ?>
      <section class="vf-card vf-surface-card vf-member-servers-card">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-head-icon-title">
            <span>Zarządzane serwery (<?= count($ownedServers) ?>)</span>
          </span>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"/><rect x="2" y="14" width="20" height="8" rx="2" ry="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/></svg>
        </div>
        <div class="vf-member-servers-list">
          <?php foreach ($ownedServers as $osrv): ?>
            <?php
              $oOn = !empty($osrv['is_online']);
              $oCur = $oOn ? (int) ($osrv['current_players'] ?? 0) : 0;
              $oMax = (int) ($osrv['max_players'] ?? 0);
              $oAddr = (string) ($osrv['address'] ?? '');
              $oColor = View::safeGroupColor($osrv['color_hex'] ?? null, '#2563eb');
            ?>
            <div class="vf-member-server-row" data-vf-style="--srv-color:<?= View::e($oColor) ?>;">
              <div class="vf-member-server-top">
                <span class="vf-member-server-title">
                  <span class="vf-srv-occ-dot<?= $oOn ? ' is-on' : '' ?>" data-tooltip="<?= $oOn ? 'Online' : 'Offline' ?>"></span>
                  <span class="vf-member-server-name" title="<?= View::e((string) $osrv['name']) ?>"><?= View::e((string) $osrv['name']) ?></span>
                </span>
                <strong class="vf-member-server-pl"><?= $oCur ?>/<?= $oMax ?></strong>
              </div>
              <div class="vf-member-server-meta">
                <span class="vf-u-s454 vf-muted"><?= View::e((string) ($osrv['map_name'] ?: '—')) ?></span>
                <?php if ($oAddr !== ''): ?>
                  <button type="button" class="vf-member-server-ip" data-vf-copy-ip="<?= View::e($oAddr) ?>" data-tooltip="Kopiuj adres IP">
                    <code><?= View::e($oAddr) ?></code>
                  </button>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php
      $unlockedAchievements = array_values(array_filter(
        $achievements,
        static fn (array $achRow): bool => !empty($achRow['unlocked'])
      ));
    ?>
    <?php if ($unlockedAchievements !== []): ?>
      <section class="vf-card vf-surface-card vf-profile-ach-sidebar" id="vf-profile-achievements">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-head-icon-title">
            <span>Osiągnięcia i odznaki (<?= count($unlockedAchievements) ?>)</span>
          </span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
        </div>
        <div class="vf-profile-ach-list">
          <?php foreach ($unlockedAchievements as $ach): ?>
            <?php
              $achColor = View::safeGroupColor($ach['color_hex'] ?? null, '#2563eb');
              $achIcon = (string) ($ach['icon'] ?? 'trophy');
              $achRuleType = (string) ($ach['rule_type'] ?? 'manual');
              $achThresh = (int) ($ach['rule_threshold'] ?? 1);
              $achRuleLabel = match ($achRuleType) {
                'posts_count'       => 'Próg: min. ' . $achThresh . ' postów',
                'topics_count'      => 'Próg: min. ' . $achThresh . ' tematów',
                'reputation_points' => 'Próg: min. ' . $achThresh . ' pkt reputacji',
                'solved_count'      => 'Próg: min. ' . $achThresh . ' rozwiązań',
                default             => !empty($ach['awarded_by_name'])
                  ? ('Przyznane przez ' . (string) $ach['awarded_by_name'])
                  : 'Odznaka specjalna',
              };
              $achDate = !empty($ach['awarded_at']) ? date('d.m.Y', (int) $ach['awarded_at']) : '';
            ?>
            <div
              class="vf-profile-ach-item is-unlocked"
              tabindex="0"
              data-vf-ach-badge="1"
              data-ach-title="<?= View::e((string) $ach['title']) ?>"
              data-ach-desc="<?= View::e((string) ($ach['description'] ?? '')) ?>"
              data-ach-note="<?= View::e((string) ($ach['note'] ?? '')) ?>"
              data-ach-rule="<?= View::e($achRuleLabel) ?>"
              data-ach-date="<?= View::e($achDate) ?>"
              data-ach-color="<?= View::e($achColor) ?>"
            >
              <span
                class="vf-profile-ach-ico"
                data-vf-style="background:color-mix(in srgb, <?= View::e($achColor) ?> 14%, transparent);border-color:color-mix(in srgb, <?= View::e($achColor) ?> 38%, transparent);color:<?= View::e($achColor) ?>;"
                aria-hidden="true"
              ><?= View::achievementIconSvg($achIcon) ?></span>
              <div class="vf-profile-ach-body">
                <div class="vf-profile-ach-top">
                  <strong><?= View::e((string) $ach['title']) ?></strong>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                </div>
                <?php if (!empty($ach['description'])): ?>
                  <div class="vf-profile-ach-desc"><?= View::e((string) $ach['description']) ?></div>
                <?php endif; ?>
                <?php if (!empty($ach['note'])): ?>
                  <div class="vf-profile-ach-note">„<?= View::e((string) $ach['note']) ?>”</div>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <section class="vf-card vf-surface-card vf-profile-info-card">
      <div class="vf-card-head vf-card-head-flex">
        <span class="vf-head-icon-title">
          <span>Informacje o koncie</span>
        </span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
      </div>
      <?php
        $daysSinceJoin = max(1, (int) floor((time() - $mJoined) / 86400));
        $postsPerDay = $mPosts / $daysSinceJoin;
        $rateLabel = $postsPerDay >= 0.5
          ? number_format($postsPerDay, 1, ',', ' ') . ' / dzień'
          : number_format($postsPerDay * 30, 1, ',', ' ') . ' / mies.';
        $memberCustomSide = json_decode((string) ($member['custom_fields'] ?? '{}'), true);
        if (!is_array($memberCustomSide)) { $memberCustomSide = []; }
      ?>
      <div class="vf-profile-info-list vf-tabular">
        <div class="vf-profile-info-row">
          <span class="vf-muted">ID użytkownika</span>
          <strong class="vf-mono">#<?= (int) $member['id'] ?></strong>
        </div>
        <div class="vf-profile-info-row">
          <span class="vf-muted">Grupa główna</span>
          <strong class="vf-profile-group-formatted"><?= View::formatGroupName(
            (string) ($member['group_name'] ?? 'Użytkownik'),
            $member['group_color'] ?? null,
            $member['group_prefix'] ?? null,
            $member['group_suffix'] ?? null
          ) ?></strong>
        </div>
        <?php if ($secGroupsList !== []): ?>
          <div class="vf-profile-info-row vf-profile-info-row-secgroups" data-vf-sec-groups-wrap>
            <span class="vf-muted">Rangi podrzędne</span>
            <div class="vf-sec-groups-inline-wrap">
              <button
                type="button"
                class="vf-sec-groups-toggle"
                data-vf-sec-groups-toggle
                aria-expanded="false"
              >
                <span>Pokaż (<?= count($secGroupsList) ?>)</span>
                <svg class="vf-sec-groups-toggle-chevron" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
              </button>
              <div class="vf-sec-groups-panel is-inline" data-vf-sec-groups-panel hidden>
                <div class="vf-sec-groups-panel-list">
                  <?php foreach ($secGroupsList as $sgRow): ?>
                    <span class="vf-sec-group-chip">
                      <?= View::formatGroupName(
                        (string) ($sgRow['name'] ?? ''),
                        $sgRow['color_hex'] ?? null,
                        $sgRow['prefix_html'] ?? null,
                        $sgRow['suffix_html'] ?? null
                      ) ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>
        <div class="vf-profile-info-row">
          <span class="vf-muted">Ranga społeczności</span>
          <strong data-vf-style="color:<?= View::e($mRank['color']) ?>;"><?= View::e($mRank['label']) ?></strong>
        </div>
        <div class="vf-profile-info-row">
          <span class="vf-muted">Średnia aktywność</span>
          <strong><?= View::e($rateLabel) ?></strong>
        </div>
        <div class="vf-profile-info-row">
          <span class="vf-muted">Czas online na forum</span>
          <strong class="vf-mono" data-tooltip="Aktywny czas spędzony na forum (z ochroną anty-AFK)"><?= View::e(\VeloForum\Repository\OnlineTimeRepository::formatDuration((int) ($memberOnlineSeconds ?? 0))) ?></strong>
        </div>
        <?php if ($mOnline && $mActivity !== null && !empty($mActivity['text'])): ?>
          <div class="vf-profile-info-row vf-profile-info-row-viewing">
            <span class="vf-muted">Aktualnie przegląda</span>
            <span class="vf-profile-info-viewing-val" title="<?= View::e((string) $mActivity['text']) ?>">
              <?php if (!empty($mActivity['url'])): ?>
                <a href="<?= View::e((string) $mActivity['url']) ?>"><?= View::e((string) $mActivity['text']) ?></a>
              <?php else: ?>
                <span><?= View::e((string) $mActivity['text']) ?></span>
              <?php endif; ?>
            </span>
          </div>
        <?php endif; ?>
        <div class="vf-profile-info-row">
          <span class="vf-muted">Ostrzeżenia</span>
          <strong class="vf-mono"><?= (int) ($member['warning_points'] ?? 0) ?>/10</strong>
        </div>
        <div class="vf-profile-info-row">
          <span class="vf-muted">Otrzymane reakcje</span>
          <strong class="vf-mono"><?= $totalReactReceived ?></strong>
        </div>
        <?php foreach ($profileFields ?? [] as $pfSide): ?>
          <?php $pfSideVal = trim((string) ($memberCustomSide[$pfSide['field_key']] ?? '')); ?>
          <?php if ($pfSideVal !== ''): ?>
            <div class="vf-profile-info-row">
              <span class="vf-muted"><?= View::e((string) $pfSide['label']) ?></span>
              <strong class="vf-u-s455"><?= View::e($pfSideVal) ?></strong>
            </div>
          <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!empty($supervisedForums)): ?>
          <div class="vf-profile-info-block">
            <div class="vf-u-s456 vf-muted">Moderowane kategorie i działy</div>
            <div class="vf-u-s457">
              <?php foreach ($supervisedForums as $sfIdx => $sf): ?>
                <?php if ($sfIdx > 0): ?><span class="vf-meta-sep" aria-hidden="true">·</span><?php endif; ?>
                <a href="/forum/<?= (int) $sf['id'] ?>-<?= View::e($sf['slug']) ?>" class="vf-u-s458"><?= View::e($sf['name']) ?></a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </aside>
</div>

<?php if ($isOwn): ?>
  <?php
    $memberCustomModal = json_decode((string) ($member['custom_fields'] ?? '{}'), true);
    if (!is_array($memberCustomModal)) { $memberCustomModal = []; }
    $autoOpenEditModal = !empty($profileError) || (isset($_GET['edit']) && (string) $_GET['edit'] === '1');
  ?>
  <div
    class="vf-modal-backdrop vf-edit-profile-modal"
    id="vf-edit-profile-modal"
    data-vf-edit-profile-modal
    data-auto-open="<?= $autoOpenEditModal ? '1' : '0' ?>"
    role="dialog"
    aria-modal="true"
    aria-labelledby="vf-edit-profile-modal-title"
    hidden
  >
    <div class="vf-edit-profile-dialog">
      <div class="vf-edit-profile-head">
        <div class="vf-edit-profile-head-title">
          <span class="vf-edit-profile-head-ico" aria-hidden="true">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
          </span>
          <div>
            <h2 id="vf-edit-profile-modal-title">Edytuj mój profil</h2>
            <p class="vf-muted">Dostosuj swój wygląd, awatar, tło oraz informacje publiczne.</p>
          </div>
        </div>
        <button type="button" class="vf-icon-btn vf-pressable" data-vf-edit-profile-close aria-label="Zamknij okno edycji">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>

      <form method="post" action="/member/profile" enctype="multipart/form-data" id="vf-edit-profile-form" class="vf-edit-profile-form">
        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">

        <div class="vf-edit-profile-body">
          <?php if (!empty($profileError)): ?>
            <div class="vf-alert-danger"><?= View::e((string) $profileError) ?></div>
          <?php endif; ?>

          <div class="vf-edit-profile-field">
            <label for="vf-ep-title">Tytuł użytkownika</label>
            <input id="vf-ep-title" type="text" name="member_title" maxlength="120" class="vf-input" value="<?= View::e((string) ($member['member_title'] ?? '')) ?>" placeholder="Np. Gracz CS 1.6, Grafik, Fan e-sportu...">
          </div>

          <div class="vf-edit-profile-box vf-subbox">
            <span class="vf-edit-profile-box-lbl">Awatar profilu</span>
            <div class="vf-edit-profile-avatar-row">
              <span class="vf-avatar vf-avatar-md" data-vf-avatar-preview data-vf-style="width:54px;height:54px;border-radius:14px;flex-shrink:0;<?= $memberAvStyle ?>" data-vf-avatar-color="<?= View::e($memberAvBg) ?>">
                <?php if (!empty($member['avatar_url'])): ?>
                  <img src="<?= View::e((string) $member['avatar_url']) ?>" alt="<?= View::e($member['username']) ?>" data-vf-initials="<?= View::e($initials) ?>">
                <?php else: ?>
                  <?= View::e($initials) ?>
                <?php endif; ?>
              </span>
              <div class="vf-edit-profile-avatar-ctrl">
                <div class="vf-u-s225">
                  <label class="vf-u-s452 vf-btn vf-btn-sm vf-btn-secondary">
                    <span>Wybierz plik awatara</span>
                    <input type="file" name="avatar_file" accept="image/jpeg,image/png,image/webp,image/gif" data-vf-avatar-input hidden>
                  </label>
                  <span class="vf-u-s17 vf-muted" data-vf-avatar-filename>JPG, PNG, WebP, GIF · maks. 2 MB</span>
                </div>
                <?php if (!empty($member['avatar_url'])): ?>
                  <label class="vf-u-s47">
                    <input type="checkbox" name="remove_avatar" value="1">
                    <span>Usuń obecny awatar i wróć do inicjałów</span>
                  </label>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <?php if (!empty($canSetCover)): ?>
            <div class="vf-edit-profile-box vf-subbox">
              <span class="vf-edit-profile-box-lbl">Tło profilowe i baner autora</span>
              <div
                class="vf-cover-preview"
                data-vf-cover-preview
                <?= $safeCover ? 'data-vf-style="background-image:linear-gradient(135deg, rgba(15,23,42,0.55), rgba(15,23,42,0.85)), url(\'' . View::e($safeCover) . '\');"' : '' ?>
              >
                <span>Podgląd banera i tła profilowego</span>
              </div>
              <div class="vf-u-s225">
                <label class="vf-u-s452 vf-btn vf-btn-sm vf-btn-secondary">
                  <span>Wgraj własne tło</span>
                  <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif" data-vf-cover-input hidden>
                </label>
                <span class="vf-u-s17 vf-muted" data-vf-cover-filename>JPG, PNG, WebP, GIF · maks. 4 MB</span>
              </div>
              <?php if ($safeCover !== ''): ?>
                <label class="vf-u-s47">
                  <input type="checkbox" name="remove_cover" value="1">
                  <span>Usuń obecne tło profilowe</span>
                </label>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="vf-u-s248 vf-subbox vf-muted">
              Własne tło profilowe (Cover) jest dostępne dla grup z odpowiednim uprawnieniem w ACP.
            </div>
          <?php endif; ?>

          <?php if (!empty($canSetMusic)): ?>
            <div class="vf-edit-profile-box vf-subbox">
              <label for="vf-ep-music" class="vf-edit-profile-box-lbl">Muzyka profilowa (YouTube)</label>
              <input
                id="vf-ep-music"
                type="url"
                name="music_url"
                maxlength="500"
                class="vf-input"
                value="<?= View::e((string) ($member['music_url'] ?? '')) ?>"
                placeholder="https://www.youtube.com/watch?v=... lub https://youtu.be/..."
              >
              <span class="vf-u-s17 vf-muted">Wklej link do utworu z YouTube (pozostaw puste, aby usunąć muzykę).</span>
            </div>
          <?php endif; ?>

          <div class="vf-edit-profile-field">
            <label for="vf-ep-bio">O mnie (Bio)</label>
            <textarea id="vf-ep-bio" name="bio" rows="3" maxlength="1200" class="vf-textarea" placeholder="Napisz kilka słów o sobie..."><?= View::e((string) ($member['bio'] ?? '')) ?></textarea>
          </div>

          <div class="vf-edit-profile-field">
            <label for="vf-ep-sig">Sygnatura pod postami</label>
            <input id="vf-ep-sig" type="text" name="signature" maxlength="400" class="vf-input" value="<?= View::e((string) ($member['signature'] ?? '')) ?>" placeholder="Krótki podpis pod Twoimi postami...">
          </div>

          <?php if (!empty($profileFields)): ?>
            <div class="vf-edit-profile-custom-grid">
              <?php foreach ($profileFields as $pf): ?>
                <?php $fKey = (string) $pf['field_key']; ?>
                <div class="vf-edit-profile-field">
                  <label><?= View::e((string) $pf['label']) ?></label>
                  <input type="text" name="custom_fields[<?= View::e($fKey) ?>]" maxlength="200" class="vf-input" value="<?= View::e((string) ($memberCustomModal[$fKey] ?? '')) ?>" placeholder="<?= View::e((string) ($pf['placeholder'] ?? '')) ?>">
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="vf-edit-profile-foot">
          <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-edit-profile-close>Anuluj</button>
          <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            <span>Zapisz zmiany</span>
          </button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>


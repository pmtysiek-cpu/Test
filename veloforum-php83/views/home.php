<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<?php
  $s = $siteSettings ?? [];
  $heroEnabled = ($s['hero_enabled'] ?? '1') === '1';
  $heroTitle = trim((string) ($s['hero_title'] ?? '')) !== '' ? (string) $s['hero_title'] : ($seo['title'] ?? 'VeloForum');
  $heroSubtitle = trim((string) ($s['hero_subtitle'] ?? '')) !== '' ? (string) $s['hero_subtitle'] : ($seo['description'] ?? 'Nowoczesna społeczność dyskusyjna.');
  $heroStyleClass = match ((string) ($s['hero_style'] ?? 'dark-gradient')) {
    'ocean' => ' vf-hero-ocean',
    'clean' => ' vf-hero-clean',
    default => '',
  };
  $sidebarPos = (string) ($s['sidebar_position'] ?? 'right');
  $gridClass = 'vf-home-grid' . ($sidebarPos === 'left' ? ' is-sidebar-left' : ($sidebarPos === 'none' ? ' is-no-sidebar' : ''));
  $curLayout = $layout ?? ($s['forum_layout'] ?? 'list');

  $defaultWidgets = [
    ['id' => 'statuses', 'enabled' => true],
    ['id' => 'staff_contact', 'enabled' => true],
    ['id' => 'donations', 'enabled' => true],
    ['id' => 'custom', 'enabled' => true],
    ['id' => 'activity', 'enabled' => true],
    ['id' => 'online_time', 'enabled' => true],
    ['id' => 'reputation', 'enabled' => true],
    ['id' => 'tags', 'enabled' => true],
    ['id' => 'reactions', 'enabled' => true],
    ['id' => 'stats', 'enabled' => true],
  ];
  $widgets = json_decode((string) ($s['sidebar_widgets_json'] ?? ''), true);
  if (!is_array($widgets) || $widgets === []) {
    $widgets = $defaultWidgets;
  } else {
    $existingWidgetIds = array_map(static fn (array $w): string => (string) ($w['id'] ?? ''), $widgets);
    if (!in_array('online_time', $existingWidgetIds, true)) {
      $repIdx = array_search('reputation', $existingWidgetIds, true);
      if ($repIdx !== false) {
        array_splice($widgets, (int) $repIdx, 0, [['id' => 'online_time', 'enabled' => true]]);
      } else {
        $widgets[] = ['id' => 'online_time', 'enabled' => true];
      }
    }
    if (!in_array('donations', $existingWidgetIds, true)) {
      array_unshift($widgets, ['id' => 'donations', 'enabled' => true]);
    }
    if (!in_array('staff_contact', $existingWidgetIds, true)) {
      array_unshift($widgets, ['id' => 'staff_contact', 'enabled' => true]);
    }
    if (!in_array('statuses', $existingWidgetIds, true)) {
      array_unshift($widgets, ['id' => 'statuses', 'enabled' => true]);
    }
  }

  $chevronSvg = '<svg class="vf-cat-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>';
  $msgIconSvg = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
  $lockIconSvg = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
  $extIconSvg = '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>';
  $pinSvg = '<svg class="vf-status-icon is-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="17" x2="12" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg>';
  $starSvg = '<svg class="vf-status-icon is-featured" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
  $solvedSvg = '<svg class="vf-status-icon is-solved" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>';

  $chatEnabled = ($s['chat_enabled'] ?? '1') === '1';
  $chatPos = (string) ($s['chat_position'] ?? 'top');
  $chatTitle = trim((string) ($s['chat_title'] ?? '')) !== '' ? (string) $s['chat_title'] : 'Czat społeczności';
  $chatAnnouncement = trim((string) ($s['chat_announcement'] ?? ''));
  $chatMaxLen = max(80, min(1000, (int) ($s['chat_max_length'] ?? 400)));
  $chatAllowGuests = ($s['chat_allow_guests'] ?? '1') === '1';
  $chatAllowGif = ($s['chat_allow_gif'] ?? '1') === '1';
  $chatAllowReactions = ($s['chat_allow_reactions'] ?? '1') === '1';
  $chatEmojis = ['👍', '❤️', '😂', '🔥', '🙌', '😮', '🎉', '😢'];

  $customEmojiByCode = [];
  foreach (($customEmojis ?? []) as $ce) {
    $cKey = strtolower(trim((string) ($ce['code'] ?? '')));
    if ($cKey !== '') {
      $customEmojiByCode[$cKey] = $ce;
    }
  }

  $serversEnabled = ($s['servers_enabled'] ?? '1') === '1';
  $serversPos = (string) ($s['servers_position'] ?? 'top');
  $serversTitle = trim((string) ($s['servers_title'] ?? '')) !== '' ? (string) $s['servers_title'] : 'Lista serwerów społeczności';
  $serversShowPlayers = ($s['servers_show_players_modal'] ?? '1') === '1';
  $serversList = is_array($gameServers ?? null) ? $gameServers : [];
  $srvSummary = is_array($gameServerSummary ?? null) ? $gameServerSummary : ['online_servers' => 0, 'total_servers' => 0, 'total_players' => 0, 'total_slots' => 0, 'fill_percent' => 0];
  $serverListHtml = '';
  if ($serversEnabled && $serversList !== []) {
    ob_start();
    $srvFillTotal = max(0, min(100, (int) ($srvSummary['fill_percent'] ?? 0)));
    $srvInitJson = json_encode($serversList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]';
    $canManageSrvAcp = !empty($canManageServersAcp) || (!empty($currentUser) && (int) ($currentUser['is_admin'] ?? 0) === 1);
    $busiestSrvId = 0;
    $busiestPlayers = 0;
    foreach ($serversList as $candSrv) {
      $candPl = (int) ($candSrv['current_players'] ?? 0);
      if (!empty($candSrv['is_online']) && $candPl > $busiestPlayers) {
        $busiestPlayers = $candPl;
        $busiestSrvId = (int) ($candSrv['id'] ?? 0);
      }
    }
?>
<section
  class="vf-card vf-surface-card vf-servers-card vf-stagger-in"
  data-vf-servers
  data-show-players="<?= $serversShowPlayers ? '1' : '0' ?>"
  data-is-admin="<?= $canManageSrvAcp ? '1' : '0' ?>"
>
  <script type="application/json" data-vf-servers-init><?= $srvInitJson ?></script>
  <div class="vf-card-head vf-servers-showcase-head">
    <div class="vf-servers-head-row">
      <div class="vf-head-icon-title">
        <span class="vf-srv-head-ico" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="8" x="2" y="2" rx="2" ry="2"/><rect width="20" height="8" x="2" y="14" rx="2" ry="2"/><line x1="6" x2="6.01" y1="6" y2="6"/><line x1="6" x2="6.01" y1="18" y2="18"/></svg>
        </span>
        <div class="vf-srv-head-text">
          <div class="vf-srv-head-top">
            <span class="vf-srv-head-title"><?= View::e($serversTitle) ?></span>
            <span class="vf-srv-online-count" data-vf-servers-online>
              <span class="vf-srv-live-dot" aria-hidden="true"></span>
              <span><?= (int) $srvSummary['online_servers'] ?>/<?= (int) $srvSummary['total_servers'] ?> online</span>
            </span>
          </div>
          <div class="vf-servers-summary-row">
            <span class="vf-servers-summary" data-vf-servers-summary>
              <strong><?= (int) $srvSummary['total_players'] ?></strong> / <?= (int) $srvSummary['total_slots'] ?> graczy (<?= $srvFillTotal ?>%)
            </span>
            <span class="vf-srv-agg-track" aria-hidden="true">
              <span class="vf-srv-agg-fill vf-srv-bar-fill" data-vf-servers-agg-fill data-vf-style="--vf-fill:<?= number_format($srvFillTotal / 100, 3, '.', '') ?>;"></span>
            </span>
          </div>
        </div>
      </div>
      <?php if ($canManageSrvAcp): ?>
        <div class="vf-srv-head-controls">
          <a href="/admin?tab=servers" class="vf-post-ico-btn" data-tooltip="Zarządzaj serwerami w ACP" aria-label="Zarządzaj serwerami w ACP">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
  <div class="vf-srv-showcase-grid" data-vf-servers-list>
    <?php foreach ($serversList as $srvIdx => $srv): ?>
      <?php
        $srvOnline = !empty($srv['is_online']);
        $srvFill = max(0, min(100, (int) ($srv['fill_percent'] ?? 0)));
        $srvColorRaw = (string) ($srv['color_hex'] ?? '#2563eb');
        $srvColor = View::e($srvColorRaw);
        $srvBarColor = !$srvOnline ? '#94a3b8' : ($srvFill >= 88 ? '#f43f5e' : ($srvFill >= 65 ? '#f59e0b' : $srvColorRaw));
        $srvPing = (int) ($srv['ping_ms'] ?? 0);
        $srvSigBars = !$srvOnline ? 0 : ($srvPing <= 28 ? 4 : ($srvPing <= 55 ? 3 : ($srvPing <= 90 ? 2 : 1)));
        $srvSigClass = !$srvOnline ? 'is-off' : ($srvPing <= 35 ? 'is-good' : ($srvPing <= 80 ? 'is-mid' : 'is-slow'));
        $srvPlayersJson = htmlspecialchars(json_encode($srv['players'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]', ENT_QUOTES, 'UTF-8');
        $srvIsPopular = $busiestSrvId > 0 && count($serversList) > 1 && (int) ($srv['id'] ?? 0) === $busiestSrvId;
        $srvMotd = trim((string) ($srv['motd'] ?? ''));
        $srvDelay = min($srvIdx, 6) * 45;
        $srvOwners = is_array($srv['owners'] ?? null) ? $srv['owners'] : [];
        if ($srvOwners === [] && !empty($srv['owner_user_id']) && !empty($srv['owner_username'])) {
          $srvOwners[] = [
            'id'           => (int) $srv['owner_user_id'],
            'username'     => (string) $srv['owner_username'],
            'slug'         => (string) ($srv['owner_slug'] ?? 'profil'),
            'avatar_url'   => (string) ($srv['owner_avatar'] ?? ''),
            'group_color'  => (string) ($srv['owner_group_color'] ?? '#2563eb'),
            'group_name'   => (string) ($srv['owner_group_name'] ?? 'Użytkownik'),
            'group_prefix' => $srv['owner_group_prefix'] ?? null,
            'group_suffix' => $srv['owner_group_suffix'] ?? null,
          ];
        }
        $srvOwnersPayload = [];
        foreach ($srvOwners as $ow) {
          $owId = (int) ($ow['id'] ?? 0);
          $owName = trim((string) ($ow['username'] ?? ''));
          if ($owId <= 0 || $owName === '') { continue; }
          $owColor = View::safeGroupColor($ow['group_color'] ?? null);
          $owGroup = trim((string) ($ow['group_name'] ?? ''));
          $owPrefix = $ow['group_prefix'] ?? null;
          $owSuffix = $ow['group_suffix'] ?? null;
          $owFormatted = !empty($ow['formatted_html'])
            ? (string) $ow['formatted_html']
            : View::formatUsername($owName, $owColor, $owPrefix, $owSuffix, $owGroup !== '' ? $owGroup : null);
          $srvOwnersPayload[] = [
            'id'             => $owId,
            'username'       => $owName,
            'url'            => '/member/' . $owId . '-' . urlencode((string) ($ow['slug'] ?? 'profil')),
            'avatar_url'     => View::safeMediaUrl($ow['avatar_url'] ?? null) ?? '',
            'group_color'    => $owColor,
            'group_name'     => $owGroup,
            'group_prefix'   => $owPrefix,
            'group_suffix'   => $owSuffix,
            'formatted_html' => $owFormatted,
          ];
        }
        $srvOwnersJson = htmlspecialchars(json_encode($srvOwnersPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]', ENT_QUOTES, 'UTF-8');
        $ownerName = $srvOwnersPayload[0]['username'] ?? '';
        $ownerUrl = $srvOwnersPayload[0]['url'] ?? '';
        $ownerColor = $srvOwnersPayload[0]['group_color'] ?? '#2563eb';
        $curPl = $srvOnline ? (int) ($srv['current_players'] ?? 0) : 0;
        $maxPl = (int) ($srv['max_players'] ?? 0);
      ?>
      <article
        class="vf-srv-showcase-card vf-glow-card<?= $srvOnline ? '' : ' is-offline' ?>"
        data-vf-style="--srv-color:<?= $srvColor ?>;--vf-glow-rgb:<?= View::e(View::hexToRgbString($srvColorRaw)) ?>;--srv-bar:<?= View::e($srvBarColor) ?>;--srv-delay:<?= $srvDelay ?>ms;"
        data-srv-id="<?= (int) $srv['id'] ?>"
      >
        <div class="vf-srv-showcase-banner">
          <div class="vf-srv-banner-mesh" aria-hidden="true"></div>
          <div class="vf-srv-banner-glow" aria-hidden="true"></div>
          <div class="vf-srv-banner-top">
            <div class="vf-srv-banner-ident">
              <div class="vf-srv-monogram" title="<?= View::e((string) ($srv['game_label'] ?? $srv['game_short'] ?? 'Serwer')) ?>">
                <?= View::e((string) ($srv['game_short'] ?? 'SRV')) ?>
              </div>
              <div class="vf-srv-banner-titles">
                <div class="vf-srv-banner-kicker">
                  <span><?= View::e((string) ($srv['game_label'] ?? 'Serwer')) ?></span>
                  <?php if (!empty($srv['badge_label'])): ?>
                    <span>· <?= View::e((string) $srv['badge_label']) ?></span>
                  <?php endif; ?>
                  <?php if ($srvIsPopular): ?>
                    <span class="vf-srv-banner-top-tag" title="Najwięcej graczy online"><svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg><span>Top</span></span>
                  <?php endif; ?>
                </div>
                <h3 class="vf-srv-banner-name" title="<?= View::e((string) $srv['name']) ?>"><?= View::e((string) $srv['name']) ?></h3>
              </div>
            </div>
            <div class="vf-srv-signal-box <?= $srvSigClass ?>" title="<?= $srvOnline ? ($srvPing > 0 ? 'Ping: ' . $srvPing . ' ms' : 'Serwer online') : 'Serwer offline' ?>">
              <div class="vf-srv-signal-bars" aria-hidden="true">
                <?php for ($b = 1; $b <= 4; $b++): ?>
                  <span class="vf-srv-sig-bar<?= $b <= $srvSigBars ? ' is-lit' : '' ?>" data-vf-style="height:<?= 4 + ($b * 3) ?>px;"></span>
                <?php endfor; ?>
              </div>
              <span class="vf-srv-signal-val"><?= $srvOnline ? ($srvPing > 0 ? $srvPing . ' ms' : 'LIVE') : 'OFF' ?></span>
            </div>
          </div>
        </div>

        <div class="vf-srv-showcase-body">
          <div class="vf-srv-occ-block">
            <div class="vf-srv-occ-head">
              <div class="vf-srv-occ-players">
                <span class="vf-srv-occ-dot<?= $srvOnline ? ' is-on' : '' ?>" aria-hidden="true"></span>
                <strong><?= $curPl ?></strong>
                <span>/ <?= $maxPl ?> graczy</span>
              </div>
              <span class="vf-srv-occ-pct"><?= $srvOnline ? ($srvFill . '%') : 'Offline' ?></span>
            </div>
            <div class="vf-srv-occ-track" role="progressbar" aria-valuenow="<?= $srvOnline ? $srvFill : 0 ?>" aria-valuemin="0" aria-valuemax="100">
              <span class="vf-srv-occ-fill vf-srv-bar-fill" data-vf-style="--vf-fill:<?= number_format(($srvOnline ? $srvFill : 0) / 100, 3, '.', '') ?>;"></span>
            </div>
          </div>

          <div class="vf-srv-telemetry-grid">
            <div class="vf-srv-telemetry-cell">
              <span class="vf-srv-telemetry-lbl">Aktualna mapa</span>
              <strong class="vf-srv-telemetry-val" data-srv-map title="<?= View::e((string) ($srv['map_name'] ?: '—')) ?>"><?= View::e((string) ($srv['map_name'] ?: '—')) ?></strong>
            </div>
            <div class="vf-srv-telemetry-cell">
              <span class="vf-srv-telemetry-lbl"><?= count($srvOwnersPayload) > 1 ? ('Właściciele (' . count($srvOwnersPayload) . ')') : 'Właściciel' ?></span>
              <?php if ($srvOwnersPayload !== []): ?>
                <div class="vf-srv-owners-list">
                  <?php foreach (array_slice($srvOwnersPayload, 0, 3) as $ow): ?>
                    <?php
                      $owInit = mb_strtoupper(mb_substr((string) $ow['username'], 0, 1));
                      $owTip = 'Profil właściciela: ' . (string) $ow['username'] . (!empty($ow['group_name']) ? (' (' . (string) $ow['group_name'] . ')') : '');
                    ?>
                    <a href="<?= View::e((string) $ow['url']) ?>" class="vf-srv-owner-link" data-tooltip="<?= View::e($owTip) ?>">
                      <span class="vf-srv-owner-ava" data-vf-style="<?= $ow['avatar_url'] === '' ? ('background:' . View::e((string) $ow['group_color']) . ';') : '' ?>">
                        <?php if ($ow['avatar_url'] !== ''): ?>
                          <img src="<?= View::e((string) $ow['avatar_url']) ?>" alt="" loading="lazy" decoding="async">
                        <?php else: ?>
                          <?= View::e($owInit) ?>
                        <?php endif; ?>
                      </span>
                      <span class="vf-srv-owner-name"><?= $ow['formatted_html'] ?></span>
                    </a>
                  <?php endforeach; ?>
                  <?php if (count($srvOwnersPayload) > 3): ?>
                    <?php $extraNames = implode(', ', array_map(static fn (array $o): string => (string) $o['username'], array_slice($srvOwnersPayload, 3))); ?>
                    <span class="vf-srv-owners-more" data-tooltip="<?= View::e($extraNames) ?>">+<?= count($srvOwnersPayload) - 3 ?></span>
                  <?php endif; ?>
                </div>
              <?php else: ?>
                <span class="vf-srv-owner-empty">Nieprzypisany</span>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($srvMotd !== ''): ?>
            <div class="vf-srv-showcase-motd" title="<?= View::e($srvMotd) ?>"><?= View::e($srvMotd) ?></div>
          <?php endif; ?>
        </div>

        <div class="vf-srv-showcase-foot">
          <button type="button" class="vf-srv-showcase-ip" data-vf-copy-ip="<?= View::e((string) $srv['address']) ?>" data-tooltip="Kliknij, aby skopiować adres IP">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
            <code class="vf-srv-ip-code"><?= View::e((string) $srv['address']) ?></code>
            <span class="vf-srv-ip-label">Kopiuj</span>
          </button>
          <div class="vf-srv-showcase-actions">
            <?php if (!empty($srv['shop_url'])): ?>
              <a href="<?= View::e((string) $srv['shop_url']) ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Sklep</a>
            <?php endif; ?>
            <?php if (!empty($srv['amxbans_connected']) && ($siteSettings['amxbans_enabled'] ?? '1') === '1'): ?>
              <a href="/bans?server=<?= urlencode((string) $srv['name']) ?>" class="vf-btn vf-btn-sm vf-btn-secondary" title="Lista banów tego serwera">Bany</a>
            <?php elseif (!empty($srv['bans_url'])): ?>
              <a href="<?= View::e((string) $srv['bans_url']) ?>" target="_blank" rel="noopener noreferrer" class="vf-btn vf-btn-sm vf-btn-secondary">Bany</a>
            <?php endif; ?>
            <?php if (!empty($srv['connect_url'])): ?>
              <a href="<?= View::e((string) $srv['connect_url']) ?>" class="vf-btn vf-btn-sm vf-srv-showcase-connect">
                <span>Połącz</span>
                <svg class="vf-srv-connect-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <div class="vf-quick-modal" data-vf-srv-modal role="dialog" aria-modal="true" aria-label="Gracze online na serwerze" hidden>
    <div class="vf-u-s353 vf-quick-dialog">
      <div class="vf-u-s354 vf-quick-head">
        <div>
          <strong data-vf-srv-modal-title class="vf-u-s99">Gracze online</strong>
          <div class="vf-u-s17 vf-muted" data-vf-srv-modal-sub></div>
          <div class="vf-srv-modal-owner" data-vf-srv-modal-owner hidden></div>
        </div>
        <button type="button" class="vf-icon-btn vf-pressable" data-vf-srv-modal-close aria-label="Zamknij"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      </div>
      <div class="vf-srv-modal-tools">
        <input type="search" class="vf-input vf-srv-player-search" data-vf-srv-player-search placeholder="Szukaj gracza po nicku..." autocomplete="off">
        <select class="vf-input vf-srv-player-sort" data-vf-srv-player-sort aria-label="Sortuj listę graczy">
          <option value="score">Wynik</option>
          <option value="duration">Czas gry</option>
          <option value="name">Nick A–Z</option>
        </select>
      </div>
      <div class="vf-srv-modal-body" data-vf-srv-modal-body></div>
    </div>
  </div>
</section>
<?php
    $serverListHtml = (string) ob_get_clean();
  }

  $chatBoxHtml = '';
  if ($chatEnabled && $chatPos !== 'hidden') {
    ob_start();
    $viewerId = !empty($currentUser) ? (int) $currentUser['id'] : 0;
    $viewerIsAdmin = !empty($currentUser) && (int) ($currentUser['is_admin'] ?? 0) === 1;
    $lastChatId = !empty($chatMessages) ? (int) ($chatMessages[count($chatMessages) - 1]['id'] ?? 0) : 0;
    $oldestChatId = !empty($chatMessages) ? (int) ($chatMessages[0]['id'] ?? 0) : 0;
    $cp = is_array($chatPerms ?? null) ? $chatPerms : [
      'can_use' => !empty($canUseChat),
      'can_edit_own' => !empty($canUseChat),
      'can_edit_any' => !empty($canModerateChat),
      'can_delete_own' => !empty($canUseChat),
      'can_delete_any' => !empty($canModerateChat),
      'can_ban' => !empty($canModerateChat),
      'can_unban' => !empty($canModerateChat),
      'can_pin' => !empty($canModerateChat),
      'can_clear' => !empty($canModerateChat),
      'can_moderate_panel' => !empty($canModerateChat),
    ];
    $canOpenChatModPanel = !empty($cp['can_moderate_panel']) || !empty($cp['can_ban']) || !empty($cp['can_unban']) || !empty($cp['can_clear']);
    $canManageChatSettings = !empty($canManageChatAcp) || $viewerIsAdmin;
    $chatMonthlyKingId = (int) (($chatLeaderboard['monthly_king']['member_id'] ?? 0));
    $chatMonthlyLabel = (string) ($chatLeaderboard['month_label'] ?? '');
?>
<section
  id="vf-community-chat"
  class="vf-card vf-surface-card vf-chatbox"
  data-vf-chatbox
  data-csrf="<?= View::e(Csrf::token()) ?>"
  data-last-id="<?= $lastChatId ?>"
  data-oldest-id="<?= $oldestChatId ?>"
  data-has-older="<?= !empty($chatHasOlder) ? '1' : '0' ?>"
  data-max-len="<?= $chatMaxLen ?>"
  data-allow-gif="<?= $chatAllowGif ? '1' : '0' ?>"
  data-allow-reactions="<?= $chatAllowReactions ? '1' : '0' ?>"
  data-can-use="<?= !empty($cp['can_use']) ? '1' : '0' ?>"
  data-can-moderate="<?= $canOpenChatModPanel ? '1' : '0' ?>"
  data-can-edit-own="<?= !empty($cp['can_edit_own']) ? '1' : '0' ?>"
  data-can-edit-any="<?= !empty($cp['can_edit_any']) ? '1' : '0' ?>"
  data-can-delete-own="<?= !empty($cp['can_delete_own']) ? '1' : '0' ?>"
  data-can-delete-any="<?= !empty($cp['can_delete_any']) ? '1' : '0' ?>"
  data-can-ban="<?= !empty($cp['can_ban']) ? '1' : '0' ?>"
  data-can-unban="<?= !empty($cp['can_unban']) ? '1' : '0' ?>"
  data-can-pin="<?= !empty($cp['can_pin']) ? '1' : '0' ?>"
  data-can-clear="<?= !empty($cp['can_clear']) ? '1' : '0' ?>"
  data-viewer-id="<?= $viewerId ?>"
  data-monthly-king-id="<?= $chatMonthlyKingId ?>"
>
  <div class="vf-card-head vf-card-head-flex vf-chat-head">
    <span class="vf-head-icon-title">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
      <span><?= View::e($chatTitle) ?></span>
      <button
        type="button"
        class="vf-live-pill vf-chat-online-toggle"
        data-vf-chat-online-toggle
        aria-expanded="false"
        title="Kliknij, aby rozwinąć listę dostępnych osób na czacie"
      >
        <span class="vf-presence-dot is-online is-pulse" aria-hidden="true"></span>
        <span class="vf-chat-online-stack" data-vf-chat-online-stack aria-hidden="true">
          <?php foreach (array_slice($chatOnlineUsers ?? [], 0, 3) as $cu): ?>
            <?php
              $cuStackName = (string) ($cu['username'] ?? 'U');
              $cuStackInit = View::avatarInitial($cuStackName);
              $cuStackBg = View::avatarBgColor($cu['group_color'] ?? null, $cuStackName);
            ?>
            <?php if (!empty($cu['avatar_url'])): ?>
              <img src="<?= View::e((string) $cu['avatar_url']) ?>" alt="<?= View::e($cuStackName) ?>" data-vf-initials="<?= View::e($cuStackInit) ?>" data-vf-avatar-color="<?= View::e($cuStackBg) ?>" class="vf-chat-stack-ava" loading="lazy" decoding="async">
            <?php else: ?>
              <span class="vf-chat-stack-txt" data-vf-style="background:<?= View::e($cuStackBg) ?>;color:#fff;" data-vf-avatar-color="<?= View::e($cuStackBg) ?>"><?= View::e($cuStackInit) ?></span>
            <?php endif; ?>
          <?php endforeach; ?>
        </span>
        <span data-vf-chat-online-count><?= count($chatOnlineUsers ?? []) ?> online</span>
        <svg class="vf-chat-online-chev" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      </button>
    </span>
    <div class="vf-u-s55">
      <?php if ($canOpenChatModPanel): ?>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-chat-mod-trigger" data-vf-chat-mod-open>
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
          <span>Blokady i historia</span>
        </button>
      <?php endif; ?>
      <?php if ($canManageChatSettings): ?>
        <a href="/admin?tab=chat" class="vf-post-ico-btn" data-tooltip="Ustawienia czatu (ACP)" aria-label="Ustawienia czatu w ACP">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
        </a>
      <?php endif; ?>
    </div>
  </div>

  <div class="vf-chat-online-bar is-collapsed" data-vf-chat-online-bar>
    <span class="vf-chat-online-label">Dostępni:</span>
    <div class="vf-chat-online-list" data-vf-chat-online-list>
      <?php if (empty($chatOnlineUsers)): ?>
        <span class="vf-u-s74 vf-muted">Brak dostępnych członków</span>
      <?php else: ?>
        <?php foreach (array_slice($chatOnlineUsers, 0, 18) as $cu): ?>
          <?php
            $cuUname = (string) ($cu['username'] ?? 'U');
            $cuInit = View::avatarInitial($cuUname);
            $cuBg = View::avatarBgColor($cu['group_color'] ?? null, $cuUname);
          ?>
          <a href="<?= View::e((string) $cu['profile_url']) ?>" class="vf-chat-online-chip" title="<?= View::e($cuUname) ?> · Online">
            <span class="vf-chat-online-dot" aria-hidden="true"></span>
            <?php if (!empty($cu['avatar_url'])): ?>
              <img src="<?= View::e((string) $cu['avatar_url']) ?>" alt="<?= View::e($cuUname) ?>" data-vf-initials="<?= View::e($cuInit) ?>" data-vf-avatar-color="<?= View::e($cuBg) ?>" class="vf-chat-online-ava" loading="lazy" decoding="async">
            <?php else: ?>
              <span class="vf-chat-online-ava-txt" data-vf-style="background:<?= View::e($cuBg) ?>;color:#fff;" data-vf-avatar-color="<?= View::e($cuBg) ?>"><?= View::e($cuInit) ?></span>
            <?php endif; ?>
            <span><?= (string) $cu['formatted_html'] ?></span>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($chatAnnouncement !== ''): ?>
    <div class="vf-chat-announcement">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
      <span><?= View::e($chatAnnouncement) ?></span>
    </div>
  <?php endif; ?>

  <div class="vf-chat-pinned" data-vf-chat-pinned<?= empty($chatPinned) ? ' hidden' : '' ?>>
    <?php if (!empty($chatPinned)): ?>
      <span class="vf-chat-pinned-tag">Przypięte</span>
      <strong class="vf-u-s355"><?= View::e((string) $chatPinned['username']) ?>:</strong>
      <span class="vf-chat-pinned-text"><?= strip_tags((string) $chatPinned['body_html']) ?></span>
      <?php if (!empty($cp['can_pin'])): ?>
        <button type="button" class="vf-chat-unpin-btn" data-vf-chat-pin="<?= (int) $chatPinned['id'] ?>" title="Odepnij wiadomość" aria-label="Odepnij wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <?php if (empty($currentUser) && !$chatAllowGuests): ?>
    <div class="vf-u-s356">
      <span class="vf-muted">Czat społeczności jest widoczny wyłącznie dla zalogowanych użytkowników.</span>
      <a href="/login" class="vf-btn vf-btn-sm">Zaloguj się</a>
    </div>
  <?php else: ?>
    <div class="vf-chat-stream-wrap">
    <div class="vf-chat-stream" data-vf-chat-list>
      <div class="vf-chat-older-wrap" data-vf-chat-older-wrap<?= empty($chatHasOlder) ? ' hidden' : '' ?>>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-chat-load-older>
          Załaduj starsze wiadomości
        </button>
      </div>
      <?php if (empty($chatMessages)): ?>
        <div class="vf-chat-empty" data-vf-chat-empty>Brak wiadomości na czacie. Przywitaj się jako pierwszy!</div>
      <?php else: ?>
        <?php foreach ($chatMessages as $cm): ?>
          <?php
            $cmId = (int) $cm['id'];
            $cmUid = (int) $cm['member_id'];
            $cmName = (string) ($cm['username'] ?? 'Użytkownik');
            $cmSlug = (string) ($cm['slug'] ?? strtolower($cmName));
            $cmInit = View::avatarInitial($cmName);
            $cmAvBg = View::avatarBgColor($cm['group_color'] ?? null, $cmName);
            $cmAvStyle = View::avatarBgStyle($cm['avatar_url'] ?? null, $cm['group_color'] ?? null, $cmName);
            $cmAtt = View::safeMediaUrl($cm['attachment_url'] ?? null);
            $cmIsOwn = $viewerId > 0 && $viewerId === $cmUid;
            $cmTargetIsAdmin = (int) ($cm['author_is_admin'] ?? 0) === 1;
            $cmCanTarget = $cmIsOwn || $viewerIsAdmin || !$cmTargetIsAdmin;
            $cmCanEdit = ($cmIsOwn && !empty($cp['can_edit_own'])) || (!$cmIsOwn && !empty($cp['can_edit_any']) && $cmCanTarget);
            $cmCanDel = ($cmIsOwn && !empty($cp['can_delete_own'])) || (!$cmIsOwn && !empty($cp['can_delete_any']) && $cmCanTarget);
            $cmCanPin = !empty($cp['can_pin']);
            $cmPlainText = \VeloForum\Repository\ChatRepository::htmlToPlainText((string) ($cm['body_html'] ?? ''), (int) ($cm['is_action'] ?? 0) === 1);
            $cmEditedAt = (int) ($cm['edited_at'] ?? 0);
            $cmEditedBy = trim((string) ($cm['edited_by'] ?? ''));
            $cmAt = (int) ($cm['created_at'] ?? time());
            $cmReacts = $cm['reactions'] ?? [];
            $cmMentionsMe = false;
            if (!$cmIsOwn && !empty($currentUser['username'])) {
              $meName = trim((string) $currentUser['username']);
              $repName = trim((string) ($cm['reply_to_username'] ?? ''));
              if ($repName !== '' && mb_strtolower($repName) === mb_strtolower($meName)) {
                $cmMentionsMe = true;
              } else {
                $plainMsg = html_entity_decode(strip_tags((string) ($cm['body_html'] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if ($meName !== '' && preg_match('/(?<![A-Za-z0-9_])@' . preg_quote($meName, '/') . '(?![A-Za-z0-9_.-])/iu', $plainMsg)) {
                  $cmMentionsMe = true;
                }
              }
            }
            $cmIsMonthlyKing = $chatMonthlyKingId > 0 && $cmUid === $chatMonthlyKingId;
          ?>
          <div id="vf-chat-msg-<?= $cmId ?>" class="vf-chat-msg<?= (int) ($cm['is_action'] ?? 0) === 1 ? ' is-action' : '' ?><?= $cmMentionsMe ? ' is-mentioned-me' : '' ?>" data-chat-msg-id="<?= $cmId ?>" data-chat-member-id="<?= $cmUid ?>" data-plain-text="<?= View::e($cmPlainText) ?>" data-edited-at="<?= $cmEditedAt ?>">
            <span class="vf-chat-avatar-wrap<?= $cmIsMonthlyKing ? ' is-chat-king' : '' ?>"<?= $cmIsMonthlyKing ? (' title="Król czatu miesiąca' . ($chatMonthlyLabel !== '' ? (' (' . View::e($chatMonthlyLabel) . ')') : '') . '"') : '' ?>>
              <a href="/member/<?= $cmUid ?>-<?= View::e($cmSlug) ?>" class="vf-avatar vf-chat-avatar"<?= $cmAvStyle !== '' ? ' data-vf-style="' . $cmAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($cmAvBg) ?>">
                <?php if (!empty($cm['avatar_url'])): ?>
                  <img src="<?= View::e((string) $cm['avatar_url']) ?>" alt="<?= View::e($cmName) ?>" data-vf-initials="<?= View::e($cmInit) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($cmInit) ?>
                <?php endif; ?>
              </a>
              <?php if ($cmIsMonthlyKing): ?>
                <span class="vf-chat-king-crown" aria-label="Król czatu miesiąca"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5z"/></svg></span>
              <?php endif; ?>
            </span>
            <div class="vf-chat-msg-body">
              <div class="vf-chat-msg-meta">
                <a href="/member/<?= $cmUid ?>-<?= View::e($cmSlug) ?>" class="vf-chat-author"><?= View::formatUsername($cmName, $cm['group_color'] ?? null, $cm['group_prefix'] ?? null, $cm['group_suffix'] ?? null, $cm['group_name'] ?? null) ?></a>
                <?php if ($cmMentionsMe): ?>
                  <span class="vf-chat-mention-badge" title="Ta wiadomość zawiera oznaczenie do Ciebie">@Wzmianka</span>
                <?php endif; ?>
                <?php if (!empty($cm['reply_to_username'])): ?>
                  <span class="vf-chat-reply-tag">↪ <span class="vf-chat-mention-at">@</span><?= !empty($cm['reply_to_html']) ? (string) $cm['reply_to_html'] : View::e((string) $cm['reply_to_username']) ?></span>
                <?php endif; ?>
                <span class="vf-chat-time" title="<?= date('d.m.Y H:i', $cmAt) ?>"><?= View::e(View::formatRelativeTime($cmAt)) ?></span>
                <?php if ($cmEditedAt > 0): ?>
                  <span class="vf-chat-edited-tag" title="Edytowano <?= date('d.m.Y H:i', $cmEditedAt) ?><?= $cmEditedBy !== '' ? (' przez ' . View::e($cmEditedBy)) : '' ?>">(edytowano)</span>
                <?php endif; ?>
                <div class="vf-chat-msg-tools">
                  <?php if (!empty($cp['can_use'])): ?>
                    <button type="button" class="vf-chat-tool-btn" data-vf-chat-reply="<?= View::e($cmName) ?>" title="Odpowiedz @<?= View::e($cmName) ?>" aria-label="Odpowiedz @<?= View::e($cmName) ?>"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg></button>
                  <?php endif; ?>
                  <?php if ($cmCanEdit): ?>
                    <button type="button" class="vf-chat-tool-btn" data-vf-chat-edit="<?= $cmId ?>" title="Edytuj wiadomość" aria-label="Edytuj wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>
                  <?php endif; ?>
                  <?php if ($cmCanPin): ?>
                    <button type="button" class="vf-chat-tool-btn" data-vf-chat-pin="<?= $cmId ?>" title="Przypnij / Odepnij wiadomość" aria-label="Przypnij lub odepnij wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg></button>
                  <?php endif; ?>
                  <?php if ($cmCanDel): ?>
                    <button type="button" class="vf-chat-tool-btn is-danger" data-vf-chat-delete="<?= $cmId ?>" title="Usuń wiadomość" aria-label="Usuń wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
                  <?php endif; ?>
                </div>
              </div>
              <?php if (trim((string) ($cm['body_html'] ?? '')) !== ''): ?>
                <div class="vf-chat-msg-text"><?php if ((int) ($cm['is_action'] ?? 0) === 1): ?><span class="vf-chat-me-star" aria-hidden="true">*</span> <?php endif; ?><?= View::renderCustomEmojis((string) $cm['body_html'], $customEmojis ?? []) ?></div>
              <?php endif; ?>
              <?php if ($cmAtt !== null && $cmAtt !== ''): ?>
                <div class="vf-chat-media">
                  <?php if (preg_match('/\.(mp4|webm)(\?|$)/i', $cmAtt)): ?>
                    <video src="<?= View::e($cmAtt) ?>" autoplay loop muted playsinline controls></video>
                  <?php else: ?>
                    <img src="<?= View::e($cmAtt) ?>" alt="Klip z Klipy.com" loading="eager">
                  <?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($chatAllowReactions): ?>
                <?php
                  $cmCanReact = !empty($canUseChat) && !$cmIsOwn;
                  $cmTotalReactors = 0;
                  foreach ($cmReacts as $rCntItem) {
                    $cmTotalReactors += (int) ($rCntItem['count'] ?? 0);
                  }
                  $cmReactsJson = json_encode($cmReacts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
                ?>
                <div class="vf-chat-reactions" data-vf-chat-reactions="<?= $cmId ?>" data-own-msg="<?= $cmIsOwn ? '1' : '0' ?>" data-reactors-json="<?= View::e($cmReactsJson) ?>">
                  <?php foreach ($cmReacts as $rItem): ?>
                    <?php
                      $rCode = (string) ($rItem['code'] ?? $rItem['emoji'] ?? '');
                      $rLabel = (string) ($rItem['label'] ?? $rCode);
                      $rPts = (int) ($rItem['points'] ?? 0);
                      $rEmHtml = (string) ($rItem['icon_html'] ?? '');
                      if ($rEmHtml === '') {
                        $rEmHtml = View::e($rCode);
                      }
                      $rNames = array_map(static fn (array $u): string => (string) ($u['username'] ?? ''), (array) ($rItem['reactors'] ?? []));
                      $rNames = array_values(array_filter($rNames, static fn (string $n): bool => $n !== ''));
                      $rPtsLabel = $rPts > 0 ? (' (+' . $rPts . ' pkt)') : ($rPts < 0 ? (' (' . $rPts . ' pkt)') : '');
                      $rColorHex = (string) ($rItem['color_hex'] ?? View::reactionColorHex($rItem));
                      $rTitle = $rLabel . $rPtsLabel . ($rNames !== []
                        ? (': ' . implode(', ', array_slice($rNames, 0, 6)) . (count($rNames) > 6 ? ' +' . (count($rNames) - 6) : ''))
                        : ($cmIsOwn ? ' — własna wiadomość' : ' — kliknij, aby dodać lub zmienić reakcję'));
                    ?>
                    <button
                      type="button"
                      class="vf-chat-react-chip<?= !empty($rItem['reacted']) ? ' is-mine' : '' ?>"
                      data-vf-chat-react="<?= $cmId ?>"
                      data-emoji="<?= View::e($rCode) ?>"
                      data-vf-style="--vf-react-color:<?= View::e($rColorHex) ?>;"
                      title="<?= View::e($rTitle) ?>"
                      <?= !$cmCanReact ? 'disabled' : '' ?>
                    >
                      <span class="vf-chat-react-ico"><?= $rEmHtml ?></span>
                      <span><?= (int) $rItem['count'] ?></span>
                    </button>
                  <?php endforeach; ?>
                  <?php if ($cmTotalReactors > 0): ?>
                    <button
                      type="button"
                      class="vf-chat-reactors-btn"
                      data-vf-chat-reactors-open="<?= $cmId ?>"
                      aria-haspopup="dialog"
                      aria-expanded="false"
                      title="Zobacz, kto zareagował pod tą wiadomością"
                    >Kto? (<?= $cmTotalReactors ?>)</button>
                  <?php endif; ?>
                  <?php if ($cmCanReact): ?>
                    <button
                      type="button"
                      class="vf-chat-react-plus"
                      data-vf-chat-react-open="<?= $cmId ?>"
                      aria-haspopup="true"
                      aria-expanded="false"
                      title="Dodaj lub zmień reakcję (1 na wpis)"
                      aria-label="Dodaj reakcję"
                    ><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11v1a10 10 0 1 1-9-10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/><path d="M16 5h6"/><path d="M19 2v6"/></svg></button>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <button type="button" class="vf-chat-jump-bottom" data-vf-chat-jump hidden aria-label="Przewiń do najnowszych wiadomości">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
      <span data-vf-chat-jump-label>Nowe wiadomości</span>
    </button>
    </div>

    <div class="vf-chat-typing-bar" data-vf-chat-typing hidden aria-live="polite">
      <span class="vf-typing-dots" aria-hidden="true"><i></i><i></i><i></i></span>
      <span data-vf-chat-typing-text></span>
    </div>

    <?php if (!empty($isChatMuted)): ?>
      <div class="vf-chat-notice is-warn">Twoje konto posiada aktywną blokadę pisania na czacie nałożoną przez moderację.</div>
    <?php elseif (!empty($canUseChat)): ?>
      <div class="vf-chat-composer-wrap">
        <div class="vf-chat-reply-banner" data-vf-chat-reply-banner hidden>
          <span>Odpowiadasz do <strong data-vf-chat-reply-name></strong></span>
          <button type="button" class="vf-chat-tool-btn" data-vf-chat-reply-clear title="Anuluj odpowiedź" aria-label="Anuluj odpowiedź"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
        </div>
        <div class="vf-chat-popover" data-vf-chat-emoji-pop hidden></div>
        <div class="vf-chat-popover" data-vf-chat-gif-pop hidden></div>
        <div class="vf-chat-mention-menu" data-vf-chat-mention-menu role="listbox" aria-label="Podpowiedzi użytkowników @mention" hidden></div>
        <form class="vf-chat-composer" data-vf-chat-form>
          <button type="button" class="vf-post-ico-btn vf-pressable" data-vf-chat-emoji-btn data-tooltip="Wstaw emoji" aria-label="Wstaw emoji"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg></button>
          <button type="button" class="vf-post-ico-btn vf-pressable" data-vf-chat-mention-btn data-tooltip="Oznacz użytkownika (@)" aria-label="Oznacz użytkownika">@</button>
          <?php if ($chatAllowGif): ?>
            <button type="button" class="vf-post-ico-btn vf-chat-gif-btn" data-vf-chat-gif-btn data-tooltip="GIF z Klipy.com" aria-label="Wstaw GIF z Klipy.com">GIF</button>
          <?php endif; ?>
          <input
            type="text"
            class="vf-input vf-chat-input"
            data-vf-chat-input
            maxlength="<?= $chatMaxLen ?>"
            placeholder="Napisz na czacie... (wpisz @ aby oznaczyć użytkownika lub /me)"
            autocomplete="off"
          >
          <button type="submit" class="vf-btn vf-btn-sm vf-pressable">Wyślij</button>
        </form>
      </div>
    <?php elseif (empty($currentUser)): ?>
      <div class="vf-chat-notice">
        <span><a href="/login" data-vf-auth-open="login" class="vf-u-s76">Zaloguj się</a>, aby pisać na czacie i dodawać reakcje.</span>
      </div>
    <?php else: ?>
      <div class="vf-chat-notice">Twoja grupa nie ma obecnie uprawnień do pisania na czacie.</div>
    <?php endif; ?>

    <?php
      $chatLb = is_array($chatLeaderboard ?? null) ? $chatLeaderboard : [
        'month_label'    => date('m.Y'),
        'total_messages' => 0,
        'top5'           => [],
        'monthly_king'   => null,
        'viewer'         => null,
      ];
      $fmtPlEntries = static function (int $n): string {
        $abs = abs($n);
        $mod10 = $abs % 10;
        $mod100 = $abs % 100;
        if ($abs === 1) return '1 wpis';
        if ($mod10 >= 2 && $mod10 <= 4 && !($mod100 >= 12 && $mod100 <= 14)) return $n . ' wpisy';
        return $n . ' wpisów';
      };
      $chatLbTop5 = is_array($chatLb['top5'] ?? null) ? $chatLb['top5'] : [];
      $chatLbKing = is_array($chatLb['monthly_king'] ?? null) ? $chatLb['monthly_king'] : null;
      $chatLbViewer = is_array($chatLb['viewer'] ?? null) ? $chatLb['viewer'] : null;
      $chatLbMonth = (string) ($chatLb['month_label'] ?? date('m.Y'));
      $chatLbTotal = (int) ($chatLb['total_messages'] ?? 0);
    ?>
    <div class="vf-chat-lb-footer" data-vf-chat-leaderboard>
      <div class="vf-chat-lb-grid">
        <div class="vf-chat-lb-col">
          <div class="vf-chat-lb-head">
            <span class="vf-chat-lb-title">
              <span class="vf-chat-lb-title-ico" aria-hidden="true">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
              </span>
              <span>Top 5 najwięcej wpisów na czacie</span>
            </span>
            <span class="vf-chat-lb-meta" data-vf-chat-lb-total>Łącznie: <?= View::e($fmtPlEntries($chatLbTotal)) ?></span>
          </div>

          <div class="vf-chat-lb-list" data-vf-chat-lb-top5>
            <?php if ($chatLbTop5 === []): ?>
              <div class="vf-u-s357 vf-muted">Brak jeszcze wpisów w rankingu czatu.</div>
            <?php else: ?>
              <?php $top5LeaderCount = max(1, (int) ($chatLbTop5[0]['count'] ?? 1)); ?>
              <?php foreach ($chatLbTop5 as $row): ?>
                <?php
                  $rRank = (int) ($row['rank'] ?? 0);
                  $rMid = (int) ($row['member_id'] ?? 0);
                  $rName = (string) ($row['username'] ?? '');
                  $rGroup = (string) ($row['group_name'] ?? 'Użytkownik');
                  $rUrl = (string) ($row['profile_url'] ?? '#');
                  $rAv = $row['avatar_url'] ?? null;
                  $rCnt = (int) ($row['count'] ?? 0);
                  $rIsMe = !empty($currentUser) && (int) $currentUser['id'] === $rMid;
                  $rankClass = match ($rRank) {
                    1 => ' is-gold',
                    2 => ' is-silver',
                    3 => ' is-bronze',
                    default => '',
                  };
                  $rInit = View::avatarInitial($rName);
                  $rBg = View::avatarBgColor($row['group_color'] ?? null, $rName);
                  $rBarPct = max(8, min(100, (int) round(($rCnt / $top5LeaderCount) * 100)));
                  $rSharePct = $chatLbTotal > 0 ? max(1, (int) round(($rCnt / $chatLbTotal) * 100)) : 0;
                ?>
                <a href="<?= View::e($rUrl) ?>" class="vf-chat-lb-item<?= $rIsMe ? ' is-me' : '' ?><?= $rRank === 1 ? ' is-leader' : '' ?>" data-vf-hover-member="<?= $rMid ?>" title="Miejsce #<?= $rRank ?> — <?= View::e($rName) ?> (<?= View::e($fmtPlEntries($rCnt)) ?>)">
                  <span class="vf-chat-lb-rank<?= $rankClass ?>" aria-label="Pozycja #<?= $rRank ?>">
                    <?php if ($rRank === 1): ?>
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
                    <?php elseif ($rRank === 2): ?>
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg>
                    <?php elseif ($rRank === 3): ?>
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                    <?php else: ?>
                      #<?= $rRank ?>
                    <?php endif; ?>
                  </span>
                  <span class="vf-avatar vf-chat-lb-avatar" data-vf-style="<?= View::e(View::avatarBgStyle($rAv, $row['group_color'] ?? null, $rName)) ?>">
                    <?php if (!empty($rAv)): ?>
                      <img src="<?= View::e((string) $rAv) ?>" alt="" loading="lazy" data-vf-initials="<?= View::e($rInit) ?>" data-vf-avatar-color="<?= View::e($rBg) ?>">
                    <?php else: ?>
                      <?= View::e($rInit) ?>
                    <?php endif; ?>
                  </span>
                  <span class="vf-chat-lb-card-info">
                    <span class="vf-chat-lb-name-row">
                      <span class="vf-chat-lb-name"><?= $row['formatted_html'] ?? View::e($rName) ?></span>
                      <?php if ($rIsMe): ?><span class="vf-chat-lb-you">Ty</span><?php endif; ?>
                      <span class="vf-chat-lb-group"><?= View::e($rGroup) ?></span>
                    </span>
                    <span class="vf-chat-lb-bar" aria-hidden="true">
                      <span class="vf-chat-lb-bar-fill<?= $rankClass ?>" data-vf-style="width:<?= $rBarPct ?>%;"></span>
                    </span>
                  </span>
                  <span class="vf-chat-lb-metrics">
                    <strong class="vf-chat-lb-count"><?= View::e($fmtPlEntries($rCnt)) ?></strong>
                    <?php if ($rSharePct > 0): ?>
                      <span class="vf-chat-lb-share"><?= $rSharePct ?>% czatu</span>
                    <?php endif; ?>
                  </span>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="vf-chat-lb-me" data-vf-chat-lb-viewer<?= $chatLbViewer ? '' : ' hidden' ?>>
            <?php if ($chatLbViewer): ?>
              <?php
                $vMid = (int) ($chatLbViewer['member_id'] ?? 0);
                $vName = (string) ($chatLbViewer['username'] ?? '');
                $vUrl = (string) ($chatLbViewer['profile_url'] ?? '#');
                $vAv = $chatLbViewer['avatar_url'] ?? null;
                $vRank = $chatLbViewer['rank'] ?? null;
                $vCount = (int) ($chatLbViewer['count'] ?? 0);
                $vMonthCount = (int) ($chatLbViewer['monthly_count'] ?? 0);
                $vNeed = (int) ($chatLbViewer['needed_for_top5'] ?? 0);
                $vInit = View::avatarInitial($vName);
                $vBg = View::avatarBgColor($chatLbViewer['group_color'] ?? null, $vName);
                $vInTop5 = $vRank !== null && (int) $vRank <= 5;
              ?>
              <div class="vf-chat-lb-me-left">
                <span class="vf-avatar vf-chat-lb-me-avatar" data-vf-style="<?= View::e(View::avatarBgStyle($vAv, $chatLbViewer['group_color'] ?? null, $vName)) ?>">
                  <?php if (!empty($vAv)): ?>
                    <img src="<?= View::e((string) $vAv) ?>" alt="" loading="lazy" data-vf-initials="<?= View::e($vInit) ?>" data-vf-avatar-color="<?= View::e($vBg) ?>">
                  <?php else: ?>
                    <?= View::e($vInit) ?>
                  <?php endif; ?>
                </span>
                <a href="<?= View::e($vUrl) ?>" class="vf-chat-lb-me-name" data-vf-hover-member="<?= $vMid ?>"><?= $chatLbViewer['formatted_html'] ?? View::e($vName) ?></a>
                <span class="vf-chat-lb-me-rank"><?= $vRank !== null ? ('#' . (int) $vRank) : 'Poza rankingiem' ?></span>
                <?php if ($vInTop5): ?>
                  <span class="vf-chat-lb-me-badge is-top5">Top 5</span>
                <?php elseif ($vNeed > 0): ?>
                  <span class="vf-chat-lb-me-badge is-need">Do Top 5: +<?= $vNeed ?></span>
                <?php endif; ?>
              </div>
              <div class="vf-chat-lb-me-metrics">
                <div class="vf-chat-lb-me-metric">
                  <span>Łącznie</span>
                  <strong><?= View::e($fmtPlEntries($vCount)) ?></strong>
                </div>
                <div class="vf-chat-lb-me-metric">
                  <span>Ten miesiąc</span>
                  <strong><?= View::e($fmtPlEntries($vMonthCount)) ?></strong>
                </div>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="vf-chat-lb-king" data-vf-chat-lb-king>
          <div class="vf-chat-lb-king-head">
            <span class="vf-chat-lb-king-badge">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>
              <span>Król czatu miesiąca</span>
            </span>
            <span class="vf-chat-lb-king-month" data-vf-chat-lb-month><?= View::e($chatLbMonth) ?></span>
          </div>
          <div class="vf-chat-lb-king-body" data-vf-chat-lb-king-body>
            <?php if ($chatLbKing): ?>
              <?php
                $kMid = (int) ($chatLbKing['member_id'] ?? 0);
                $kName = (string) ($chatLbKing['username'] ?? '');
                $kGroup = (string) ($chatLbKing['group_name'] ?? 'Użytkownik');
                $kUrl = (string) ($chatLbKing['profile_url'] ?? '#');
                $kAv = $chatLbKing['avatar_url'] ?? null;
                $kCnt = (int) ($chatLbKing['count'] ?? 0);
                $kShare = $chatLbTotal > 0 ? max(1, (int) round(($kCnt / $chatLbTotal) * 100)) : 0;
              ?>
              <a href="<?= View::e($kUrl) ?>" class="vf-chat-lb-king-user" data-vf-hover-member="<?= $kMid ?>">
                <span class="vf-chat-lb-king-av-wrap">
                  <?php $kInit = View::avatarInitial($kName); $kBg = View::avatarBgColor($chatLbKing['group_color'] ?? null, $kName); ?>
                  <span class="vf-avatar vf-chat-lb-king-avatar" data-vf-style="<?= View::e(View::avatarBgStyle($kAv, $chatLbKing['group_color'] ?? null, $kName)) ?>">
                    <?php if (!empty($kAv)): ?>
                      <img src="<?= View::e((string) $kAv) ?>" alt="" loading="lazy" data-vf-initials="<?= View::e($kInit) ?>" data-vf-avatar-color="<?= View::e($kBg) ?>">
                    <?php else: ?>
                      <?= View::e($kInit) ?>
                    <?php endif; ?>
                  </span>
                  <span class="vf-chat-lb-king-crown" aria-hidden="true">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5z"/></svg>
                  </span>
                </span>
                <div class="vf-chat-lb-king-info">
                  <div class="vf-chat-lb-king-name"><?= $chatLbKing['formatted_html'] ?? View::e($kName) ?></div>
                  <div class="vf-chat-lb-king-role"><?= View::e($kGroup) ?></div>
                </div>
              </a>
              <div class="vf-chat-lb-king-score-box">
                <div class="vf-chat-lb-king-score-val">
                  <strong><?= View::e($fmtPlEntries($kCnt)) ?></strong>
                  <span>w tym miesiącu</span>
                </div>
                <?php if ($kShare > 0): ?>
                  <span class="vf-chat-lb-king-share"><?= $kShare ?>% aktywności</span>
                <?php endif; ?>
              </div>
              <div class="vf-chat-lb-king-note">Korona przy awatarze na czacie odświeża się automatycznie co miesiąc.</div>
            <?php else: ?>
              <div class="vf-chat-lb-king-empty">
                <div class="vf-u-s116 vf-muted">Brak wpisów w tym miesiącu — napisz pierwszą wiadomość, aby zdobyć koronę!</div>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($canOpenChatModPanel): ?>
    <div class="vf-chat-mod-modal" data-vf-chat-mod-modal role="dialog" aria-modal="true" aria-label="Zarządzanie blokadami i historią czatu" hidden>
      <div class="vf-chat-mod-backdrop" data-vf-chat-mod-close></div>
      <div class="vf-chat-mod-dialog">
        <div class="vf-chat-mod-head">
          <div>
            <h3>Blokady i historia czatu</h3>
            <p class="vf-u-s358 vf-muted">Panel moderacji dostępny wyłącznie dla uprawnionej kadry.</p>
          </div>
          <button type="button" class="vf-icon-btn vf-pressable" data-vf-chat-mod-close aria-label="Zamknij panel"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
        </div>

        <div class="vf-chat-mod-body">
          <div class="vf-chat-mod-flash" data-vf-chat-mod-flash hidden></div>

          <?php if (!empty($cp['can_ban']) || !empty($cp['can_clear'])): ?>
          <form class="vf-chat-mod-form" data-vf-chat-ban-form>
            <?php if (!empty($cp['can_ban'])): ?>
            <div class="vf-chat-mod-form-title">Nałóż nową blokadę czatu</div>
            <div class="vf-chat-mod-grid">
              <div class="vf-u-s359">
                <label class="vf-u-s360 vf-muted">Użytkownik</label>
                <input type="hidden" name="member_id" data-vf-chat-ban-member-id value="">
                <input type="text" class="vf-input" data-vf-chat-ban-search placeholder="Wpisz nick użytkownika..." autocomplete="off">
                <div class="vf-chat-ban-suggest" data-vf-chat-ban-suggest hidden></div>
              </div>
              <div>
                <label class="vf-u-s360 vf-muted">Czas trwania</label>
                <select name="minutes" class="vf-input" data-vf-chat-ban-minutes>
                  <option value="15">15 minut</option>
                  <option value="30" selected>30 minut</option>
                  <option value="60">1 godzina</option>
                  <option value="360">6 godzin</option>
                  <option value="1440">24 godziny</option>
                  <option value="10080">7 dni</option>
                </select>
              </div>
              <div>
                <label class="vf-u-s360 vf-muted">Powód (opcjonalnie)</label>
                <input type="text" name="reason" maxlength="200" class="vf-input" data-vf-chat-ban-reason placeholder="np. Spam / obraźliwy język">
              </div>
            </div>
            <?php endif; ?>
            <div class="vf-u-s361">
              <?php if (!empty($cp['can_ban'])): ?>
                <button type="submit" class="vf-btn vf-btn-sm">Nałóż blokadę</button>
              <?php else: ?>
                <span></span>
              <?php endif; ?>
              <?php if (!empty($cp['can_clear'])): ?>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-chat-clear-history>Wyczyść historię czatu</button>
              <?php endif; ?>
            </div>
          </form>
          <?php endif; ?>

          <div class="vf-chat-mod-section">
            <div class="vf-chat-mod-section-title">Aktywne blokady</div>
            <div data-vf-chat-active-bans class="vf-chat-mod-list">
              <div class="vf-u-s90 vf-muted">Ładowanie...</div>
            </div>
          </div>

          <div class="vf-chat-mod-section">
            <div class="vf-chat-mod-section-title">Historia blokad i działań</div>
            <div data-vf-chat-ban-history class="vf-chat-mod-list">
              <div class="vf-u-s90 vf-muted">Ładowanie...</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>
<?php
    $chatBoxHtml = (string) ob_get_clean();
  }
?>

<?php if (($_GET['marked'] ?? '') === '1'): ?>
  <div class="vf-alert-success">
    Wszystkie działy i wątki zostały oznaczone jako przeczytane.
  </div>
<?php endif; ?>

<?php foreach (($globalAnnouncements ?? []) as $ann): ?>
  <?php if (($ann['placement'] ?? 'home') === 'home'): ?>
    <?php $toneClass = match ($ann['tone'] ?? 'info') { 'success' => ' is-success', 'warning' => ' is-warning', default => '' }; ?>
    <div class="vf-announcement<?= $toneClass ?>" data-vf-announcement-id="<?= (int) ($ann['id'] ?? 0) ?>" role="status">
      <div>
        <div class="vf-announcement-title"><?= View::e((string) $ann['title']) ?></div>
        <div class="vf-announcement-body"><?= View::e((string) $ann['content']) ?></div>
      </div>
      <div class="vf-u-s362">
        <?php if (!empty($ann['link_url']) && !empty($ann['link_label'])): ?>
          <a href="<?= View::e((string) $ann['link_url']) ?>" class="vf-btn vf-btn-sm"><?= View::e((string) $ann['link_label']) ?></a>
        <?php endif; ?>
        <button type="button" class="vf-icon-btn" data-vf-announcement-close aria-label="Zamknij ogłoszenie"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      </div>
    </div>
  <?php endif; ?>
<?php endforeach; ?>

<?php if ($heroEnabled): ?>
<?php
  $heroCtaLabel = trim((string) ($s['hero_cta_label'] ?? '')) !== '' ? (string) $s['hero_cta_label'] : 'Co nowego';
  $heroCtaUrl = trim((string) ($s['hero_cta_url'] ?? '')) !== '' ? (string) $s['hero_cta_url'] : '/activity';
  $heroTagline = trim((string) ($s['site_tagline'] ?? ''));
?>
<section class="vf-hero vf-glow-card vf-hero-glow<?= $heroStyleClass ?>">
  <div class="vf-hero-aura" aria-hidden="true"></div>
  <div class="vf-u-s363">
    <?php if ($heroTagline !== ''): ?>
      <div class="vf-u-s364"><?= View::e($heroTagline) ?></div>
    <?php endif; ?>
    <h1 class="vf-u-s365"><?= View::e($heroTitle) ?></h1>
    <p class="vf-u-s366">
      <?= View::e($heroSubtitle) ?>
    </p>
    <div class="vf-u-s70">
      <a href="<?= View::e($heroCtaUrl) ?>" class="vf-btn vf-btn-glow vf-pressable">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        <span><?= View::e($heroCtaLabel) ?></span>
      </a>
      <button type="button" class="vf-btn vf-btn-muted vf-pressable" data-vf-quick-jump>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <span>Szybki skok (Ctrl+K)</span>
      </button>
    </div>
  </div>
  <div class="vf-u-s321 vf-hero-kpis">
    <div class="vf-hero-kpi-tile"><span>Tematy</span><strong data-vf-stat="topics" data-vf-countup="<?= (int) $stats['topics'] ?>"><?= (int) $stats['topics'] ?></strong></div>
    <div class="vf-hero-kpi-tile"><span>Posty</span><strong data-vf-stat="posts" data-vf-countup="<?= (int) $stats['posts'] ?>"><?= (int) $stats['posts'] ?></strong></div>
    <div class="vf-hero-kpi-tile"><span>Użytkownicy</span><strong data-vf-stat="members" data-vf-countup="<?= (int) $stats['members'] ?>"><?= (int) $stats['members'] ?></strong></div>
  </div>
</section>
<?php endif; ?>

<?php if ($serverListHtml !== ''): ?>
  <div class="vf-servers-fullwidth">
    <?= $serverListHtml ?>
  </div>
<?php endif; ?>

<div class="<?= $gridClass ?>">
  <div class="vf-u-s1">
    <div class="vf-layout-toolbar is-actions-only">
      <div class="vf-u-s225">
        <?php $unreadForumsTotal = count(array_filter($unreadForumsMap ?? [])); ?>
        <button type="button" class="vf-react-trigger vf-unread-filter-btn" data-vf-unread-only-btn aria-pressed="false" title="Pokaż wyłącznie działy z nieprzeczytanymi tematami">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
          <span>Nieprzeczytane (<?= $unreadForumsTotal ?>)</span>
        </button>
        <form method="post" action="/mark-all-read" class="vf-u-s14">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <button type="submit" class="vf-react-trigger" title="Oznacz wszystkie działy jako przeczytane">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>
            <span>Oznacz jako przeczytane</span>
          </button>
        </form>
        <div class="vf-layout-switcher" aria-label="Widok działów">
          <a href="/?layout=list" class="<?= $curLayout === 'list' ? 'is-active' : '' ?>" title="Widok listy">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
            <span>Lista</span>
          </a>
          <a href="/?layout=grid" class="<?= $curLayout === 'grid' ? 'is-active' : '' ?>" title="Widok siatki">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
            <span>Siatka</span>
          </a>
          <a href="/?layout=compact" class="<?= $curLayout === 'compact' ? 'is-active' : '' ?>" title="Widok kompaktowy">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            <span>Kompakt</span>
          </a>
        </div>
      </div>
    </div>

    <?php if ($chatPos === 'top' && $chatBoxHtml !== ''): ?>
      <?= $chatBoxHtml ?>
    <?php endif; ?>

    <?php if (!empty($dailyChallenges)): ?>
      <?php
        $commStats = $communityDailyStats ?? ['completed_today' => 0, 'community_goal' => 30, 'participants' => 0];
        $commDone = (int) ($commStats['today_actions'] ?? $commStats['completed_today'] ?? 0);
        $commGoal = max(1, (int) ($commStats['daily_goal'] ?? $commStats['community_goal'] ?? 30));
        $commParticipants = (int) ($commStats['active_challengers'] ?? $commStats['participants'] ?? 0);
        $commPct = min(100, (int) round(($commDone / $commGoal) * 100));
        $userStreak = (int) ($currentUser['daily_streak'] ?? 0);
        $completedByMe = count(array_filter($dailyChallenges, static fn (array $ch): bool => !empty($ch['is_claimed']) || !empty($ch['reward_claimed'])));
      ?>
      <section class="vf-card vf-surface-card vf-challenges-card vf-stagger-in" id="daily-challenges">
        <div class="vf-card-head vf-card-head-flex vf-challenges-head">
          <div class="vf-challenges-head-left">
            <span class="vf-challenges-trophy-ico" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
            </span>
            <div class="vf-challenges-head-titles">
              <span class="vf-challenges-head-title">Wyzwania codzienne społeczności</span>
              <span class="vf-challenges-head-sub">Zbieraj punkty reputacji i buduj serię aktywności</span>
            </div>
          </div>
          <div class="vf-challenges-head-meta">
            <span class="vf-challenge-pill" data-vf-challenges-done-pill data-vf-challenges-total="<?= count($dailyChallenges) ?>"><?= $completedByMe ?>/<?= count($dailyChallenges) ?> dziś</span>
            <?php if (!empty($currentUser)): ?>
              <span class="vf-streak-badge" title="Twoja aktualna seria dni z ukończonym wyzwaniem">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
                <span>Seria: <strong data-vf-user-streak><?= $userStreak ?></strong> dni</span>
              </span>
            <?php endif; ?>
            <span class="vf-challenges-goal-label" data-vf-challenges-goal-text>
              Cel społeczności: <strong><?= $commDone ?>/<?= $commGoal ?></strong> (<?= $commParticipants ?> graczy)
            </span>
          </div>
        </div>
        <div class="vf-challenges-goal-bar">
          <div class="vf-challenges-goal-track">
            <div class="vf-challenges-goal-fill" data-vf-challenges-goal-fill data-vf-style="width:<?= $commPct ?>%;"></div>
          </div>
        </div>
        <?php if (!empty($challengeFlash)): ?>
          <div class="vf-challenges-flash-wrap">
            <div class="vf-alert-success vf-m-0"><?= View::e((string) $challengeFlash) ?></div>
          </div>
        <?php endif; ?>
        <div class="vf-challenges-grid">
          <?php foreach ($dailyChallenges as $ch): ?>
            <?php
              $chId = (int) $ch['id'];
              $chTarget = max(1, (int) ($ch['target_count'] ?? 1));
              $chClaimed = !empty($ch['is_claimed']) || !empty($ch['reward_claimed']);
              $chAction = (string) ($ch['action_type'] ?? '');
              $chIsVisit = $chAction === 'visit_forum';
              $chProg = $chClaimed
                ? $chTarget
                : max((int) ($ch['progress'] ?? 0), (!empty($currentUser) && $chIsVisit ? $chTarget : 0));
              $chPct = min(100, (int) round(($chProg / $chTarget) * 100));
              $chReady = !$chClaimed && ($chProg >= $chTarget || $chIsVisit);
              $chColor = View::safeGroupColor($ch['color_hex'] ?? '#2563eb', '#2563eb');
              $chReward = (int) ($ch['reward_points'] ?? 2);
              $chIconSvg = match ($chAction) {
                'post_reply', 'create_topic' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
                'give_reaction' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
                'chat_message' => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>',
                default => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>',
              };
            ?>
            <div class="vf-challenge-item<?= $chClaimed ? ' is-claimed' : ($chReady ? ' is-ready' : '') ?>" data-vf-challenge-card="<?= $chId ?>" data-vf-challenge-target="<?= $chTarget ?>" data-vf-spotlight>
              <div class="vf-challenge-top">
                <div class="vf-challenge-badge" data-vf-style="background:<?= View::e($chColor) ?>1a;color:<?= View::e($chColor) ?>;border-color:<?= View::e($chColor) ?>40;">
                  <?= $chIconSvg ?>
                </div>
                <div class="vf-challenge-copy">
                  <div class="vf-challenge-title"><?= View::e((string) $ch['title']) ?></div>
                  <?php if (!empty($ch['description'])): ?>
                    <div class="vf-challenge-desc"><?= View::e((string) $ch['description']) ?></div>
                  <?php endif; ?>
                </div>
                <span class="vf-challenge-pts">+<?= $chReward ?> pkt</span>
              </div>
              <div class="vf-challenge-foot">
                <div class="vf-challenge-prog-wrap">
                  <div class="vf-challenge-prog-track">
                    <span data-vf-style="width:<?= $chClaimed ? 100 : $chPct ?>%;background:<?= View::e($chColor) ?>;"></span>
                  </div>
                  <span class="vf-challenge-prog-text" data-vf-challenge-prog-text><?= min($chProg, $chTarget) ?>/<?= $chTarget ?></span>
                </div>
                <?php if (empty($currentUser)): ?>
                  <a href="/login" class="vf-btn vf-btn-sm vf-btn-secondary">Zaloguj</a>
                <?php elseif ($chClaimed): ?>
                  <span class="vf-challenge-done"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span>Odebrano</span></span>
                <?php elseif ($chReady): ?>
                  <form method="post" action="/challenges/claim" data-vf-claim-challenge class="vf-m-0">
                    <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                    <input type="hidden" name="challenge_id" value="<?= $chId ?>">
                    <button type="submit" class="vf-btn vf-btn-sm vf-challenge-claim-btn">
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/></svg>
                      <span><?= $chIsVisit ? 'Zamelduj się' : 'Odbierz +' . $chReward . ' pkt' ?></span>
                    </button>
                  </form>
                <?php else: ?>
                  <span class="vf-challenge-inprog">W toku</span>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if (!empty($featuredTopics)): ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-head-icon-title">
            <?= $starSvg ?>
            <span>Wyróżnione tematy</span>
          </span>
          <?php $ftCnt = count($featuredTopics); ?>
          <span class="vf-cat-count"><?= $ftCnt ?> <?= $ftCnt === 1 ? 'wątek' : (($ftCnt % 10 >= 2 && $ftCnt % 10 <= 4 && ($ftCnt % 100 < 12 || $ftCnt % 100 > 14)) ? 'wątki' : 'wątków') ?></span>
        </div>
        <?php foreach ($featuredTopics as $pt): ?>
          <?php
            $ptId = (int) $pt['id'];
            $ptLast = (int) ($pt['last_post_at'] ?? $pt['created_at']);
          ?>
          <div class="vf-forum-row">
            <div class="vf-u-s1">
              <div class="vf-topic-title-line">
                <?= $pinSvg ?>
                <?php if (!empty($pt['best_answer_post_id'])): ?><?= $solvedSvg ?><?php endif; ?>
                <?php if (!empty($pt['prefix_label'])): ?>
                  <span class="vf-prefix" data-vf-style="color:<?= View::e((string) ($pt['prefix_color'] ?? '#2563eb')) ?>;"><?= View::e((string) $pt['prefix_label']) ?></span>
                <?php endif; ?>
                <a href="/topic/<?= $ptId ?>-<?= View::e((string) $pt['slug']) ?>" class="vf-topic-link">
                  <?= View::e((string) $pt['title']) ?>
                </a>
                <?php if (!empty($hotTopicsMap[$ptId])): ?>
                  <span class="vf-hot-flag" title="Gorący temat — min. 3 wpisy w ciągu 1 godz. (aktywny 24h)">· Gorący</span>
                <?php endif; ?>
              </div>
              <div class="vf-u-s371 vf-muted">
                <a href="/forum/<?= (int) $pt['forum_id'] ?>-<?= View::e((string) $pt['forum_slug']) ?>"><?= View::e((string) $pt['forum_name']) ?></a>
                ·
                <?php if (!empty($pt['author_id'])): ?>
                  <a href="/member/<?= (int) $pt['author_id'] ?>-<?= View::e((string) ($pt['author_slug'] ?? 'profil')) ?>">
                    <?= View::formatUsername((string) $pt['author_name'], $pt['author_group_color'] ?? null, $pt['author_group_prefix'] ?? null, $pt['author_group_suffix'] ?? null, $pt['author_group_name'] ?? null) ?>
                  </a>
                <?php else: ?>
                  <?= View::formatUsername((string) $pt['author_name'], $pt['author_group_color'] ?? null, $pt['author_group_prefix'] ?? null, $pt['author_group_suffix'] ?? null, $pt['author_group_name'] ?? null) ?>
                <?php endif; ?>
                · <span title="<?= date('d.m.Y H:i', $ptLast) ?>"><?= View::e(View::formatRelativeTime($ptLast)) ?></span>
              </div>
            </div>
            <div class="vf-forum-stats">
              <div><strong><?= max(0, (int) $pt['posts_count'] - 1) ?></strong><span>Odp.</span></div>
              <div><strong><?= (int) $pt['views_count'] ?></strong><span>Wyśw.</span></div>
            </div>
            <div class="vf-last-post">
              <?php
                $ptLp = (string) ($pt['last_poster_name'] ?? 'Użytkownik');
                $ptLpInit = View::avatarInitial($ptLp);
                $ptLpBg = View::avatarBgColor($pt['last_poster_color'] ?? null, $ptLp);
                $ptLpStyle = View::avatarBgStyle($pt['last_poster_avatar'] ?? null, $pt['last_poster_color'] ?? null, $ptLp);
              ?>
              <span class="vf-avatar"<?= $ptLpStyle !== '' ? ' data-vf-style="' . $ptLpStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($ptLpBg) ?>">
                <?php if (!empty($pt['last_poster_avatar'])): ?>
                  <img src="<?= View::e((string) $pt['last_poster_avatar']) ?>" alt="<?= View::e($ptLp) ?>" data-vf-initials="<?= View::e($ptLpInit) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($ptLpInit) ?>
                <?php endif; ?>
              </span>
              <div class="vf-last-post-meta">
                <div class="vf-u-s3 vf-last-post-title">
                  <?php if (!empty($pt['last_poster_id'])): ?>
                    <a href="/member/<?= (int) $pt['last_poster_id'] ?>-<?= View::e((string) ($pt['last_poster_slug'] ?? 'profil')) ?>">
                      <?= View::formatUsername($ptLp, $pt['last_poster_color'] ?? null, $pt['last_poster_prefix'] ?? null, $pt['last_poster_suffix'] ?? null, $pt['last_poster_group'] ?? null) ?>
                    </a>
                  <?php else: ?>
                    <?= View::formatUsername($ptLp, $pt['last_poster_color'] ?? null, $pt['last_poster_prefix'] ?? null, $pt['last_poster_suffix'] ?? null, $pt['last_poster_group'] ?? null) ?>
                  <?php endif; ?>
                </div>
                <div class="vf-last-post-sub" title="<?= date('d.m.Y H:i', $ptLast) ?>"><?= View::e(View::formatRelativeTime($ptLast)) ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php if (empty($categories)): ?>
      <div class="vf-card vf-surface-card">
        <div class="vf-card-head">Brak działów</div>
        <div class="vf-row">
          <span class="vf-muted">Baza jest pusta. Przejdź do <a href="/migrate">Migratora IC5</a>, aby zaimportować działy, tematy, posty i użytkowników.</span>
        </div>
      </div>
    <?php endif; ?>

    <?php foreach ($categories as $category): ?>
      <?php
        $catId = (int) $category['id'];
        $rowsToRender = !empty($category['children'])
          ? $category['children']
          : ((int) ($category['is_category'] ?? 1) === 0 ? [$category] : []);
        $catMods = $forumModGroups[$catId] ?? [];
      ?>
      <section class="vf-card vf-surface-card vf-cat-card vf-list-perf<?= $curLayout === 'compact' ? ' vf-forum-compact' : '' ?>" data-vf-cat-card data-vf-cat-text="<?= View::e(mb_strtolower(trim((string) $category['name'] . ' ' . (string) ($category['description'] ?? '')))) ?>">
        <div class="vf-cat-header">
          <div class="vf-cat-head-main">
            <button type="button" class="vf-cat-title-btn" data-vf-cat-toggle="<?= $catId ?>" aria-expanded="true">
              <?= $chevronSvg ?>
              <span><?= View::e($category['name']) ?></span>
            </button>
            <?php if (!empty($category['description']) || !empty($catMods)): ?>
              <div class="vf-cat-sub">
                <?php if (!empty($category['description'])): ?>
                  <span><?= View::e((string) $category['description']) ?></span>
                <?php endif; ?>
                <?php if (!empty($catMods)): ?>
                  <span><?= !empty($category['description']) ? ' · ' : '' ?>Mod.: <?php foreach ($catMods as $cmIdx => $cm): ?><?= $cmIdx > 0 ? ', ' : '' ?><strong data-vf-style="color:<?= View::e((string) ($cm['color_hex'] ?? '#7c3aed')) ?>;"><?= View::e((string) $cm['name']) ?></strong><?php endforeach; ?></span>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <div class="vf-cat-body"><div class="vf-cat-body-inner">
          <?php if ($curLayout === 'grid'): ?>
            <div class="vf-forum-grid">
              <?php foreach ($rowsToRender as $forum): ?>
                <?php
                  $fid = (int) $forum['id'];
                  $isLocked = (int) ($forum['is_locked'] ?? 0) === 1;
                  $isRedirect = !empty($forum['redirect_url']);
                  $isUnread = !empty($unreadForumsMap[$fid]);
                  $iconClass = $isRedirect ? 'is-redirect' : ($isLocked ? 'is-locked' : ($isUnread ? 'is-unread' : ''));
                  $iconSvg = $isRedirect ? $extIconSvg : ($isLocked ? $lockIconSvg : $msgIconSvg);
                ?>
                <div class="vf-forum-grid-card vf-glow-card" data-vf-forum-item data-vf-forum-unread="<?= ($isUnread && !$isRedirect) ? '1' : '0' ?>" data-vf-forum-text="<?= View::e(mb_strtolower(trim((string) $forum['name'] . ' ' . (string) ($forum['description'] ?? '')))) ?>">
                  <div class="vf-forum-main">
                    <span class="vf-forum-icon <?= $iconClass ?>" aria-hidden="true"><?= $iconSvg ?></span>
                    <div class="vf-u-s131">
                      <div class="vf-forum-title-row">
                        <?php if ($isRedirect): ?>
                          <a href="<?= View::e((string) $forum['redirect_url']) ?>" target="_blank" rel="noopener noreferrer" class="vf-forum-link"><?= View::e($forum['name']) ?> ↗</a>
                        <?php else: ?>
                          <a href="/forum/<?= $fid ?>-<?= View::e($forum['slug']) ?>" class="vf-forum-link"><?= View::e($forum['name']) ?></a>
                        <?php endif; ?>
                        <?php if ($isUnread && !$isRedirect): ?>
                          <span class="vf-unread-dot" title="Nowe posty"></span>
                        <?php endif; ?>
                        <?php if ($isLocked): ?>
                          <span class="vf-status-icon-badge is-locked" title="Dział zamknięty" aria-label="Dział zamknięty"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
                        <?php endif; ?>
                      </div>
                      <?php if (!empty($forum['description'])): ?>
                        <div class="vf-u-s372 vf-desc"><?= View::e($forum['description']) ?></div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="vf-u-s373">
                    <span class="vf-muted"><strong><?= (int) $forum['topics_count'] ?></strong> tematów · <strong><?= (int) $forum['posts_count'] ?></strong> postów</span>
                    <?php if (!empty($forum['last_topic_id']) && !empty($forum['last_topic_title'])): ?>
                      <a href="/topic/<?= (int) $forum['last_topic_id'] ?>-<?= View::e((string) ($forum['last_topic_slug'] ?? 'temat')) ?>" class="vf-u-s374" title="<?= View::e((string) $forum['last_topic_title']) ?>">
                        <?= View::e((string) $forum['last_topic_title']) ?>
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php else: ?>
            <?php foreach ($rowsToRender as $forum): ?>
              <?php
                $fid = (int) $forum['id'];
                $isLocked = (int) ($forum['is_locked'] ?? 0) === 1;
                $isRedirect = !empty($forum['redirect_url']);
                $isUnread = !empty($unreadForumsMap[$fid]);
                $iconClass = $isRedirect ? 'is-redirect' : ($isLocked ? 'is-locked' : ($isUnread ? 'is-unread' : ''));
                $iconSvg = $isRedirect ? $extIconSvg : ($isLocked ? $lockIconSvg : $msgIconSvg);
              ?>
              <div class="vf-forum-row" data-vf-forum-item data-vf-forum-unread="<?= ($isUnread && !$isRedirect) ? '1' : '0' ?>" data-vf-forum-text="<?= View::e(mb_strtolower(trim((string) $forum['name'] . ' ' . (string) ($forum['description'] ?? '')))) ?>">
                <div class="vf-forum-main">
                  <span class="vf-forum-icon <?= $iconClass ?>" aria-hidden="true"><?= $iconSvg ?></span>
                  <div class="vf-u-s131">
                    <div class="vf-forum-title-row">
                      <?php if ($isRedirect): ?>
                        <a href="<?= View::e((string) $forum['redirect_url']) ?>" target="_blank" rel="noopener noreferrer" class="vf-forum-link">
                          <?= View::e($forum['name']) ?> ↗
                        </a>
                        <span class="vf-muted">Link zewnętrzny</span>
                      <?php else: ?>
                        <a href="/forum/<?= $fid ?>-<?= View::e($forum['slug']) ?>" class="vf-forum-link">
                          <?= View::e($forum['name']) ?>
                        </a>
                      <?php endif; ?>
                      <?php if ($isUnread && !$isRedirect): ?>
                        <span class="vf-unread-dot" title="Nowe posty w dziale"></span>
                      <?php endif; ?>
                      <?php if ($isLocked): ?>
                        <span class="vf-status-icon-badge is-locked" title="Dział zamknięty" aria-label="Dział zamknięty"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>
                      <?php endif; ?>
                    </div>
                    <?php if ($curLayout !== 'compact' && !empty($forum['description'])): ?>
                      <div class="vf-u-s375 vf-desc"><?= View::e($forum['description']) ?></div>
                    <?php endif; ?>
                    <?php $fMods = $forumModGroups[$fid] ?? []; ?>
                    <?php if (!empty($fMods)): ?>
                      <div class="vf-u-s372 vf-muted">
                        Opiekun:
                        <?php foreach ($fMods as $mIdx => $mg): ?>
                          <?= $mIdx > 0 ? ', ' : '' ?><?= View::formatGroupName((string) ($mg['name'] ?? ''), $mg['color_hex'] ?? null, $mg['prefix_html'] ?? null, $mg['suffix_html'] ?? null) ?>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($forum['children'])): ?>
                      <?php $miniSubIcon = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'; ?>
                      <div class="vf-subforums-wrap">
                        <div class="vf-subforums-2col">
                          <?php foreach ($forum['children'] as $sub): ?>
                            <?php
                              $subId = (int) $sub['id'];
                              $subUnread = !empty($unreadForumsMap[$subId]);
                            ?>
                            <a href="/forum/<?= $subId ?>-<?= View::e($sub['slug']) ?>" class="vf-subforum-chip<?= $subUnread ? ' is-unread' : '' ?>">
                              <span class="vf-subforum-chip-main">
                                <span class="vf-subforum-mini-ico" aria-hidden="true"><?= $miniSubIcon ?></span>
                                <span class="vf-subforum-name"><?= View::e($sub['name']) ?></span>
                              </span>
                            </a>
                          <?php endforeach; ?>
                        </div>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="vf-forum-stats">
                  <div><strong><?= (int) $forum['topics_count'] ?></strong><span>Tematów</span></div>
                  <div><strong><?= (int) $forum['posts_count'] ?></strong><span>Postów</span></div>
                </div>

                <div>
                  <?php if (!empty($forum['last_topic_id']) && !empty($forum['last_topic_title'])): ?>
                    <?php
                      $lpName = (string) ($forum['last_poster_name'] ?? 'Użytkownik');
                      $lpInitials = View::avatarInitial($lpName);
                      $lpBg = View::avatarBgColor($forum['last_poster_color'] ?? null, $lpName);
                      $lpAvStyle = View::avatarBgStyle($forum['last_poster_avatar'] ?? null, $forum['last_poster_color'] ?? null, $lpName);
                      $lpAt = (int) ($forum['last_post_at'] ?? 0);
                    ?>
                    <div class="vf-last-post">
                      <span class="vf-avatar"<?= $lpAvStyle !== '' ? ' data-vf-style="' . $lpAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($lpBg) ?>">
                        <?php if (!empty($forum['last_poster_avatar'])): ?>
                          <img src="<?= View::e((string) $forum['last_poster_avatar']) ?>" alt="<?= View::e($lpName) ?>" data-vf-initials="<?= View::e($lpInitials) ?>" loading="lazy" decoding="async">
                        <?php else: ?>
                          <?= View::e($lpInitials) ?>
                        <?php endif; ?>
                      </span>
                      <div class="vf-last-post-meta">
                        <a class="vf-last-post-title" href="/topic/<?= (int) $forum['last_topic_id'] ?>-<?= View::e((string) ($forum['last_topic_slug'] ?? 'temat')) ?>" title="<?= View::e((string) $forum['last_topic_title']) ?>">
                          <?= View::e((string) $forum['last_topic_title']) ?>
                        </a>
                        <div class="vf-last-post-sub">
                          <?php if (!empty($forum['last_poster_id'])): ?>
                            <a href="/member/<?= (int) $forum['last_poster_id'] ?>-<?= View::e((string) ($forum['last_poster_slug'] ?? 'profil')) ?>">
                              <?= View::formatUsername($lpName, $forum['last_poster_color'] ?? null, $forum['last_poster_prefix'] ?? null, $forum['last_poster_suffix'] ?? null, $forum['last_poster_group'] ?? null) ?>
                            </a>
                          <?php else: ?>
                            <?= View::formatUsername($lpName, $forum['last_poster_color'] ?? null, $forum['last_poster_prefix'] ?? null, $forum['last_poster_suffix'] ?? null, $forum['last_poster_group'] ?? null) ?>
                          <?php endif; ?>
                          <?php if ($lpAt > 0): ?>
                            · <span title="<?= date('d.m.Y H:i', $lpAt) ?>"><?= View::e(View::formatRelativeTime($lpAt)) ?></span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                  <?php else: ?>
                    <div class="vf-muted">Brak tematów w dziale</div>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div></div>
      </section>
    <?php endforeach; ?>

    <section class="vf-card vf-surface-card" data-vf-forum-filter-empty hidden>
      <div class="vf-u-s376 vf-row">
        <strong class="vf-u-s377" data-vf-forum-filter-empty-title>Wszystkie działy są już przeczytane</strong>
        <span class="vf-u-s248 vf-muted" data-vf-forum-filter-empty-desc>Jesteś na bieżąco ze wszystkimi tematami na forum.</span>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-forum-filter-reset>Pokaż wszystkie działy</button>
      </div>
    </section>

    <?php if ($chatPos === 'bottom' && $chatBoxHtml !== ''): ?>
      <?= $chatBoxHtml ?>
    <?php endif; ?>

    <?php
      $oMemCount = (int) ($onlineCount ?? count($onlineMembers ?? []));
      $oGuests = (int) ($onlineGuestsCount ?? 0);
      $visibleLegendGroups = array_values(array_filter(
        $forumGroups ?? [],
        static fn (array $fg): bool => (int) ($fg['show_in_legend'] ?? 1) === 1
      ));
      usort($visibleLegendGroups, static function (array $a, array $b): int {
        $ord = (int) ($a['legend_order'] ?? 0) <=> (int) ($b['legend_order'] ?? 0);
        return $ord !== 0 ? $ord : ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
      });
    ?>
    <section class="vf-card vf-surface-card vf-online-footer-card" data-vf-online-widget>
      <div class="vf-card-head vf-card-head-flex">
        <span class="vf-head-icon-title">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          <span>Kto jest online w społeczności</span>
        </span>
        <div class="vf-online-head-right">
          <span class="vf-presence-badge is-online" data-vf-online-summary>
            <span data-vf-online-count-text class="vf-u-s10"><?= ($oMemCount + $oGuests) ?> online · <?= $oMemCount ?> użytkowników · <?= $oGuests ?> gości</span>
          </span>
          <a href="/online" class="vf-online-all-link">
            <span>Pokaż wszystkich</span>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
          </a>
        </div>
      </div>
      <div class="vf-online-chips" data-vf-online-list>
        <?php if (empty($onlineMembers) && $oGuests === 0): ?>
          <span class="vf-u-s378 vf-muted">Brak aktywnych użytkowników i gości w ostatnich 20 minutach.</span>
        <?php else: ?>
          <?php foreach ($onlineMembers as $om): ?>
            <?php
              $omLast = isset($om['last_seen']) ? (int) $om['last_seen'] : (isset($om['last_activity_at']) ? (int) $om['last_activity_at'] : time());
              $omName = (string) ($om['username'] ?? 'Użytkownik');
              $omInit = View::avatarInitial($omName);
              $omBg = View::avatarBgColor($om['group_color'] ?? null, $omName);
              $omAvStyle = View::avatarBgStyle($om['avatar_url'] ?? null, $om['group_color'] ?? null, $omName);
              $omTitle = !empty($om['viewing_text'])
                ? (string) $om['viewing_text']
                : ((!empty($om['topic_id']) && !empty($om['topic_title']))
                  ? ('Czyta temat: ' . (string) $om['topic_title'])
                  : View::presenceText($omLast, $omLast));
            ?>
            <a href="/member/<?= (int) $om['id'] ?>-<?= View::e((string) $om['slug']) ?>" class="vf-online-chip" title="<?= View::e($omTitle) ?>">
              <span class="vf-avatar" data-vf-style="width:24px;height:24px;border-radius:7px;font-size:0.68rem;<?= $omAvStyle ?>" data-vf-avatar-color="<?= View::e($omBg) ?>">
                <?php if (!empty($om['avatar_url'])): ?>
                  <img src="<?= View::e((string) $om['avatar_url']) ?>" alt="<?= View::e($omName) ?>" data-vf-initials="<?= View::e($omInit) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($omInit) ?>
                <?php endif; ?>
                <span class="vf-u-s379 vf-avatar-online" aria-hidden="true"></span>
              </span>
              <span><?= View::formatUsername($omName, $om['group_color'] ?? null, $om['group_prefix'] ?? null, $om['group_suffix'] ?? null, $om['group_name'] ?? null) ?></span>
            </a>
          <?php endforeach; ?>
          <?php if ($oGuests > 0): ?>
            <a href="/online?filter=guests" class="vf-online-guests-chip" title="Zobacz co przeglądają goście online">+ <?= $oGuests ?> <?= $oGuests === 1 ? 'gość' : 'gości' ?></a>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </section>

    <?php
      $r24 = is_array($recentOnline24h ?? null) ? $recentOnline24h : [];
    ?>
    <section class="vf-card vf-surface-card vf-recent-online-card">
      <div class="vf-card-head vf-card-head-flex">
        <span class="vf-head-icon-title">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
          <span>Kto był online (ostatnie 24h)</span>
        </span>
        <span class="vf-recent-count-pill" data-vf-recent-24h-count><?= count($r24) ?> osób</span>
      </div>

      <div class="vf-online-chips">
        <?php if (empty($r24)): ?>
          <span class="vf-u-s378 vf-muted">Brak zalogowanych użytkowników w ciągu ostatnich 24 godzin.</span>
        <?php else: ?>
          <?php foreach ($r24 as $rm): ?>
            <?php
              $rmName = (string) ($rm['username'] ?? 'Użytkownik');
              $rmInit = View::avatarInitial($rmName);
              $rmBg = View::avatarBgColor($rm['group_color'] ?? null, $rmName);
              $rmAvStyle = View::avatarBgStyle($rm['avatar_url'] ?? null, $rm['group_color'] ?? null, $rmName);
              $rmLast = (int) ($rm['last_seen'] ?? time());
              $rmIsNow = View::isOnline($rmLast);
            ?>
            <a href="/member/<?= (int) $rm['id'] ?>-<?= View::e((string) $rm['slug']) ?>" class="vf-online-chip">
              <span class="vf-avatar" data-vf-style="width:22px;height:22px;border-radius:7px;font-size:0.66rem;<?= $rmAvStyle ?>" data-vf-avatar-color="<?= View::e($rmBg) ?>">
                <?php if (!empty($rm['avatar_url'])): ?>
                  <img src="<?= View::e((string) $rm['avatar_url']) ?>" alt="<?= View::e($rmName) ?>" data-vf-initials="<?= View::e($rmInit) ?>" loading="lazy" decoding="async">
                <?php else: ?>
                  <?= View::e($rmInit) ?>
                <?php endif; ?>
                <?php if ($rmIsNow): ?>
                  <span class="vf-u-s380 vf-avatar-online" aria-hidden="true"></span>
                <?php endif; ?>
              </span>
              <span><?= View::formatUsername($rmName, $rm['group_color'] ?? null, $rm['group_prefix'] ?? null, $rm['group_suffix'] ?? null, $rm['group_name'] ?? null) ?></span>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

    <?php if (!empty($visibleLegendGroups)): ?>
      <?php
        $legendById = [];
        foreach ($visibleLegendGroups as $lg) {
          $legendById[(int) $lg['id']] = $lg;
        }
        $legendTop = [];
        $legendChildren = [];
        foreach ($visibleLegendGroups as $lg) {
          $pid = (int) ($lg['parent_group_id'] ?? 0);
          if ($pid > 0 && isset($legendById[$pid]) && $pid !== (int) $lg['id']) {
            $legendChildren[$pid][] = $lg;
          } else {
            $legendTop[] = $lg;
          }
        }
        $hasAnySubgroups = $legendChildren !== [];
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-head-icon-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            <span>Legenda grup społeczności</span>
            <?php if ($hasAnySubgroups): ?>
              <span class="vf-u-s381 vf-muted">· kliknij grupę z podgrupami, aby rozwinąć</span>
            <?php endif; ?>
          </span>
          <a href="/members" class="vf-u-s15">Katalog użytkowników →</a>
        </div>
        <div class="vf-group-legend">
          <?php foreach ($legendTop as $fg): ?>
            <?php
              $fgId = (int) $fg['id'];
              $fgSubs = $legendChildren[$fgId] ?? [];
              $fgColor = View::safeGroupColor($fg['color_hex'] ?? null);
            ?>
            <?php if ($fgSubs !== []): ?>
              <button
                type="button"
                class="vf-group-chip is-expandable"
                data-vf-legend-toggle="<?= $fgId ?>"
                aria-expanded="false"
                aria-controls="vf-legend-sub-<?= $fgId ?>"
              >
                <span><?= View::formatUsername((string) $fg['name'], $fg['color_hex'] ?? null, $fg['prefix_html'] ?? null, $fg['suffix_html'] ?? null, $fg['name'] ?? null) ?></span>
                <span class="vf-legend-subcount">+<?= count($fgSubs) ?></span>
                <svg class="vf-legend-chevron" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
              </button>
            <?php else: ?>
              <a href="/members?group=<?= $fgId ?>" class="vf-group-chip is-link" title="Pokaż członków grupy <?= View::e((string) $fg['name']) ?>">
                <span><?= View::formatUsername((string) $fg['name'], $fg['color_hex'] ?? null, $fg['prefix_html'] ?? null, $fg['suffix_html'] ?? null, $fg['name'] ?? null) ?></span>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
        <?php foreach ($legendTop as $fg): ?>
          <?php
            $fgId = (int) $fg['id'];
            $fgSubs = $legendChildren[$fgId] ?? [];
            if ($fgSubs === []) { continue; }
            $fgColor = View::safeGroupColor($fg['color_hex'] ?? null);
          ?>
          <div class="vf-legend-subpanel vf-legend-subpanel-min" id="vf-legend-sub-<?= $fgId ?>" data-vf-legend-panel="<?= $fgId ?>" hidden>
            <a href="/members?group=<?= $fgId ?>" class="vf-legend-min-parent" title="Zobacz członków grupy <?= View::e((string) $fg['name']) ?>" data-vf-style="color:<?= View::e($fgColor) ?>;">
              <span class="vf-muted" aria-hidden="true">↳</span>
              <span><?= View::e((string) $fg['name']) ?></span>
            </a>
            <span class="vf-legend-min-sep" aria-hidden="true">|</span>
            <?php foreach ($fgSubs as $sg): ?>
              <?php $sgId = (int) $sg['id']; $sgColor = View::safeGroupColor($sg['color_hex'] ?? null); ?>
              <a href="/members?group=<?= $sgId ?>" class="vf-legend-min-item" title="<?= View::e((string) ($sg['description'] ?: $sg['name'])) ?>">
                <span><?= View::formatUsername((string) $sg['name'], $sg['color_hex'] ?? null, $sg['prefix_html'] ?? null, $sg['suffix_html'] ?? null, $sg['name'] ?? null) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <?php
      $topicsTotalBottom = max(0, (int) ($stats['topics'] ?? 0));
      $solvedTotalBottom = max(0, (int) ($solvedTopicsCount ?? 0));
      $solveRateBottom = $topicsTotalBottom > 0 ? (int) round(($solvedTotalBottom / $topicsTotalBottom) * 100) : 0;
      $newestMember = is_array($stats['newest'] ?? null) ? $stats['newest'] : null;
    ?>
    <section class="vf-card vf-surface-card vf-comm-stats-card">
      <div class="vf-card-head vf-card-head-flex vf-comm-stats-head">
        <span class="vf-head-icon-title">
          <span class="vf-comm-stats-head-ico" aria-hidden="true">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
          </span>
          <span>Statystyki społeczności</span>
        </span>
        <a href="/members" class="vf-u-s15">Lista użytkowników →</a>
      </div>
      <div class="vf-comm-stats-grid">
        <div class="vf-comm-stat-tile is-blue vf-glow-card vf-glow-blue">
          <span class="vf-comm-stat-ico" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
          <div class="vf-comm-stat-meta">
            <strong class="vf-comm-stat-val" data-vf-stat="members"><?= (int) ($stats['members'] ?? 0) ?></strong>
            <span class="vf-comm-stat-lbl">Użytkownicy</span>
          </div>
        </div>
        <div class="vf-comm-stat-tile is-indigo vf-glow-card vf-glow-indigo">
          <span class="vf-comm-stat-ico" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" x2="8" y1="13" y2="13"/><line x1="16" x2="8" y1="17" y2="17"/></svg>
          </span>
          <div class="vf-comm-stat-meta">
            <strong class="vf-comm-stat-val" data-vf-stat="topics"><?= $topicsTotalBottom ?></strong>
            <span class="vf-comm-stat-lbl">Tematy</span>
          </div>
        </div>
        <div class="vf-comm-stat-tile is-violet vf-glow-card vf-glow-violet">
          <span class="vf-comm-stat-ico" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </span>
          <div class="vf-comm-stat-meta">
            <strong class="vf-comm-stat-val" data-vf-stat="posts"><?= (int) ($stats['posts'] ?? 0) ?></strong>
            <span class="vf-comm-stat-lbl">Posty</span>
          </div>
        </div>
        <div class="vf-comm-stat-tile is-emerald vf-glow-card vf-glow-emerald">
          <span class="vf-comm-stat-ico" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9a2 2 0 0 1-2 2H6l-4 4V4c0-1.1.9-2 2-2h8a2 2 0 0 1 2 2z"/><path d="M18 9h2a2 2 0 0 1 2 2v11l-4-4h-6a2 2 0 0 1-2-2v-1"/></svg>
          </span>
          <div class="vf-comm-stat-meta">
            <strong class="vf-comm-stat-val" data-vf-stat="chat-messages"><?= number_format((int) ($totalChatMessages ?? 0), 0, ',', ' ') ?></strong>
            <span class="vf-comm-stat-lbl">Wpisy na czacie</span>
          </div>
        </div>
        <div class="vf-comm-stat-tile is-rose vf-glow-card vf-glow-rose">
          <span class="vf-comm-stat-ico" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
          </span>
          <div class="vf-comm-stat-meta">
            <strong class="vf-comm-stat-val"><?= (int) ($totalReactions ?? 0) ?></strong>
            <span class="vf-comm-stat-lbl">Reakcje na postach</span>
          </div>
        </div>
        <?php if (!empty($newestMember['username'])): ?>
          <?php
            $nmId = (int) ($newestMember['id'] ?? 0);
            $nmName = (string) $newestMember['username'];
            $nmSlug = (string) ($newestMember['slug'] ?? 'profil');
          ?>
          <a href="/member/<?= $nmId ?>-<?= View::e($nmSlug) ?>" class="vf-comm-stat-tile is-amber vf-comm-stat-newest vf-glow-card vf-glow-amber" data-vf-hover-member="<?= $nmId ?>">
            <span class="vf-comm-stat-ico" aria-hidden="true">
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
            </span>
            <div class="vf-comm-stat-meta">
              <strong class="vf-comm-stat-val is-name"><?= View::formatUsername($nmName, $newestMember['group_color'] ?? null, $newestMember['group_prefix'] ?? null, $newestMember['group_suffix'] ?? null, $newestMember['group_name'] ?? null) ?></strong>
              <span class="vf-comm-stat-lbl">Najnowszy użytkownik</span>
            </div>
          </a>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <?php if ($sidebarPos !== 'none'): ?>
  <aside class="vf-sidebar-animated" data-vf-sidebar-animated>
    <?php if (!empty($currentUser)): ?>
      <?php
        $cuName = (string) $currentUser['username'];
        $cuInit = View::avatarInitial($cuName);
        $cuBg = View::avatarBgColor($currentUser['color_hex'] ?? $currentUser['group_color'] ?? null, $cuName);
        $cuAvStyle = View::avatarBgStyle($currentUser['avatar_url'] ?? null, $currentUser['color_hex'] ?? $currentUser['group_color'] ?? null, $cuName);
        $cuRep = (int) ($currentUser['reputation_points'] ?? 0);
        $cuRank = View::reputationRank($cuRep);
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-u-s382">
          <span class="vf-avatar vf-avatar-md"<?= $cuAvStyle !== '' ? ' data-vf-style="' . $cuAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($cuBg) ?>">
            <?php if (!empty($currentUser['avatar_url'])): ?>
              <img src="<?= View::e((string) $currentUser['avatar_url']) ?>" alt="<?= View::e($cuName) ?>" data-vf-initials="<?= View::e($cuInit) ?>" loading="lazy" decoding="async">
            <?php else: ?>
              <?= View::e($cuInit) ?>
            <?php endif; ?>
            <span class="vf-avatar-online" title="Aktywny teraz"></span>
          </span>
          <div class="vf-u-s131">
            <a href="/member/<?= (int) $currentUser['id'] ?>-<?= View::e((string) ($currentUser['slug'] ?? 'profil')) ?>" class="vf-u-s383">
              <?= View::formatUsername($cuName, $currentUser['color_hex'] ?? null, $currentUser['group_prefix'] ?? null, $currentUser['group_suffix'] ?? null, $currentUser['group_name'] ?? null) ?>
            </a>
            <div class="vf-sidebar-user-meta">
              <?= View::formatGroupName(
                (string) ($currentUser['group_name'] ?? 'Użytkownik'),
                $currentUser['color_hex'] ?? $currentUser['group_color'] ?? null,
                $currentUser['group_prefix'] ?? null,
                $currentUser['group_suffix'] ?? null
              ) ?>
              <span class="vf-meta-sep" aria-hidden="true">·</span>
              <span data-vf-style="color:<?= View::e($cuRank['color']) ?>;"><?= View::e($cuRank['label']) ?></span>
            </div>
          </div>
        </div>
        <div class="vf-u-s384">
          <div class="vf-u-s385 vf-rep-bar" aria-hidden="true">
            <span data-vf-style="width:<?= (int) $cuRank['pct'] ?>%;"></span>
          </div>
          <div class="vf-u-s386">
            <span><strong><?= (int) ($currentUser['posts_count'] ?? 0) ?></strong> postów · <strong class="vf-u-s387"><?= $cuRep ?> pkt</strong></span>
            <a href="/member/<?= (int) $currentUser['id'] ?>-<?= View::e((string) ($currentUser['slug'] ?? 'profil')) ?>" class="vf-u-s180">Mój profil →</a>
          </div>
          <div class="vf-u-s388">
            <a href="/my-attachments" class="vf-u-s389">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
              <span>Moje załączniki</span>
            </a>
            <a href="/bookmarks" class="vf-u-s389">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
              <span>Zapisane</span>
            </a>
          </div>
        </div>
      </section>
    <?php endif; ?>
    <?php foreach ($widgets as $w): ?>
      <?php if (empty($w['enabled'])) { continue; } ?>
      <?php $wid = (string) ($w['id'] ?? ''); ?>

      <?php if ($wid === 'statuses'): ?>
        <?php
          $stList = is_array($statusUpdates ?? null) ? $statusUpdates : [];
          $stViewerId = !empty($currentUser) ? (int) $currentUser['id'] : 0;
          $stIsStaff = !empty($currentUser) && (!empty($canAccessModCp) || (int) ($currentUser['is_moderator'] ?? 0) === 1 || (int) ($currentUser['is_admin'] ?? 0) === 1);
          $stCanPost = $stViewerId > 0 && (int) ($currentUser['is_banned'] ?? 0) === 0;
          $stDailyLimit = max(0, (int) ($statusDailyLimit ?? 5));
          $stDailyUsed = max(0, (int) ($statusDailyUsed ?? 0));
          $stLimitReached = $stDailyLimit > 0 && $stDailyUsed >= $stDailyLimit;
          $stInitJson = json_encode($stList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?: '[]';
        ?>
        <section
          id="vf-status-widget"
          class="vf-card vf-surface-card vf-status-widget"
          data-vf-statuses
          data-max-items="15"
          data-per-page="5"
          data-max-pages="3"
          data-csrf="<?= View::e(Csrf::token()) ?>"
          data-viewer-id="<?= $stViewerId ?>"
          data-is-staff="<?= $stIsStaff ? '1' : '0' ?>"
          data-can-post="<?= $stCanPost ? '1' : '0' ?>"
          data-daily-limit="<?= $stDailyLimit ?>"
          data-daily-used="<?= $stDailyUsed ?>"
        >
          <script type="application/json" data-vf-statuses-init><?= $stInitJson ?></script>
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
              <span>Aktualizacje statusów</span>
            </span>
            <?php if ($stCanPost && $stDailyLimit > 0): ?>
              <span class="vf-status-daily-quota<?= $stLimitReached ? ' is-full' : '' ?>" data-vf-status-daily-quota title="Dzienny limit dodawania statusów">
                Dziś: <?= $stDailyUsed ?>/<?= $stDailyLimit ?>
              </span>
            <?php endif; ?>
          </div>
          <?php if ($stCanPost): ?>
            <form class="vf-status-composer<?= $stLimitReached ? ' is-limit-reached' : '' ?>" data-vf-status-form>
              <textarea
                name="content"
                rows="2"
                maxlength="280"
                class="vf-textarea vf-status-input"
                data-default-placeholder="Co słychać, <?= View::e((string) $currentUser['username']) ?>? Podziel się statusem..."
                placeholder="<?= $stLimitReached ? ('Osiągnięto dzienny limit statusów (' . $stDailyUsed . '/' . $stDailyLimit . '). Kolejny dodasz jutro.') : ('Co słychać, ' . View::e((string) $currentUser['username']) . '? Podziel się statusem...') ?>"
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
                  <span class="vf-status-char-count" data-vf-status-char-count aria-live="polite">0/280</span>
                  <button type="submit" class="vf-btn vf-btn-sm"<?= $stLimitReached ? ' disabled' : '' ?>>Opublikuj</button>
                </div>
              </div>
            </form>
          <?php endif; ?>
          <div class="vf-status-feed" data-vf-status-feed>
            <?php if ($stList === []): ?>
              <div class="vf-u-s391 vf-muted">Brak aktualizacji statusów. Dodaj pierwszy wpis społeczności!</div>
            <?php else: ?>
              <?php
                $moodMetaHome = [
                  'gaming' => ['label' => 'Gra teraz', 'color' => '#10b981', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/></svg>'],
                  'coding' => ['label' => 'Koduje', 'color' => '#3b82f6', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>'],
                  'music'  => ['label' => 'Słucha muzyki', 'color' => '#8b5cf6', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>'],
                  'chill'  => ['label' => 'Relaks', 'color' => '#f59e0b', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>'],
                  'idea'   => ['label' => 'Pomysł', 'color' => '#f43f5e', 'svg' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>'],
                ];
              ?>
              <?php foreach (array_slice($stList, 0, 5) as $stItem): ?>
                <?php
                  $sid = (int) $stItem['id'];
                  $sReplies = is_array($stItem['replies'] ?? null) ? $stItem['replies'] : [];
                  $sReacts = is_array($stItem['reactions'] ?? null) ? $stItem['reactions'] : [];
                  $sMood = (string) ($stItem['mood'] ?? 'none');
                  $sAuthorUrl = '/member/' . (int) $stItem['member_id'] . '-' . urlencode((string) ($stItem['author_slug'] ?? 'uzytkownik'));
                  $stViewerIdHome = !empty($currentUser) ? (int) $currentUser['id'] : 0;
                  $stIsOwnHome = $stViewerIdHome > 0 && $stViewerIdHome === (int) $stItem['member_id'];
                  $stCanReactHome = $stCanPost && !$stIsOwnHome;
                ?>
                <article id="vf-status-<?= $sid ?>" class="vf-status-item" data-status-id="<?= $sid ?>">
                  <div class="vf-status-item-head">
                    <div class="vf-status-author">
                      <a href="<?= View::e($sAuthorUrl) ?>" class="vf-status-author-link"><?= View::formatUsername((string) $stItem['author_name'], $stItem['author_color'] ?? null, $stItem['author_prefix'] ?? null, $stItem['author_suffix'] ?? null, $stItem['author_group_name'] ?? null) ?></a>
                      <?php if (isset($moodMetaHome[$sMood])): ?>
                        <span class="vf-status-mood" data-vf-style="color:<?= View::e($moodMetaHome[$sMood]['color']) ?>;">· <?= $moodMetaHome[$sMood]['svg'] ?><span><?= View::e($moodMetaHome[$sMood]['label']) ?></span></span>
                      <?php endif; ?>
                    </div>
                    <span class="vf-status-time"><?= View::e(View::timeAgo((int) $stItem['created_at'])) ?></span>
                  </div>
                  <p class="vf-status-body"><?= View::renderCustomEmojis(nl2br(View::e((string) $stItem['content'])), $customEmojis ?? []) ?></p>
                  <div class="vf-status-actions-row">
                    <div class="vf-chat-reactions vf-status-reacts">
                      <?php
                        $sTotalReactsHome = 0;
                        foreach ($sReacts as $rxCntRow) {
                          $sTotalReactsHome += (int) ($rxCntRow['count'] ?? 0);
                        }
                      ?>
                      <?php foreach ($sReacts as $rx): ?>
                        <?php $rxColorHex = (string) ($rx['color_hex'] ?? View::reactionColorHex($rx)); ?>
                        <button type="button" class="vf-chat-react-chip vf-status-rx-chip<?= ((int) ($stItem['viewer_reaction_id'] ?? 0) === (int) $rx['reaction_id']) ? ' is-mine' : '' ?>" data-vf-status-react="<?= $sid ?>" data-reaction-id="<?= (int) $rx['reaction_id'] ?>" data-vf-style="--vf-react-color:<?= View::e($rxColorHex) ?>;" title="<?= View::e((string) ($rx['label'] ?? 'Reakcja')) ?>"<?= !$stCanReactHome ? ' disabled' : '' ?>>
                          <span class="vf-chat-react-ico"><?= View::renderReactionIcon($rx, 14) ?></span>
                          <span><?= (int) $rx['count'] ?></span>
                        </button>
                      <?php endforeach; ?>
                      <?php if ($sTotalReactsHome > 0): ?>
                        <button type="button" class="vf-chat-reactors-btn vf-status-reactors-btn" data-vf-status-reactors-open="<?= $sid ?>" aria-haspopup="dialog" aria-expanded="false" title="Zobacz, kto zareagował na ten status">Kto? (<?= $sTotalReactsHome ?>)</button>
                      <?php endif; ?>
                      <?php if ($stCanReactHome): ?>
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
                    <div class="vf-status-right-tools">
                      <?php if ($stCanPost || count($sReplies) > 0): ?>
                        <button type="button" class="vf-status-action-btn" data-vf-status-replies-toggle="<?= $sid ?>">
                          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
                          <span><?= count($sReplies) > 0 ? ('Odpowiedzi (' . count($sReplies) . ')') : 'Odpowiedz' ?></span>
                        </button>
                      <?php endif; ?>
                      <button type="button" class="vf-status-copy-btn" data-vf-copy-link="#vf-status-<?= $sid ?>" title="Skopiuj link do tego statusu" aria-label="Skopiuj link do statusu">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                      </button>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <nav class="vf-status-pager" data-vf-status-pager aria-label="Stronicowanie statusów" hidden></nav>
        </section>

      <?php elseif ($wid === 'staff_contact' && ($s['staff_contact_enabled'] ?? '1') === '1'): ?>
        <?php
          $scWidgetList = is_array($staffContacts ?? null) ? $staffContacts : [];
          $scWidgetTitle = trim((string) ($s['staff_contact_title'] ?? '')) !== '' ? (string) $s['staff_contact_title'] : 'Kontakt z administracją';
          $scWidgetSub = trim((string) ($s['staff_contact_subtitle'] ?? ''));
          $scCtaLabel = trim((string) ($s['staff_contact_cta_label'] ?? ''));
          $scCtaUrlRaw = trim((string) ($s['staff_contact_cta_url'] ?? ''));
          $scCtaUrl = (preg_match('#^https?://#i', $scCtaUrlRaw) || (str_starts_with($scCtaUrlRaw, '/') && !str_starts_with($scCtaUrlRaw, '//'))) ? $scCtaUrlRaw : '';
          $scOnlineCount = 0;
          foreach ($scWidgetList as $scRowCheck) {
            if (!empty($scRowCheck['is_online'])) {
              $scOnlineCount++;
            }
          }
        ?>
        <?php if ($scWidgetList !== []): ?>
          <section class="vf-card vf-surface-card vf-staff-contact-card" data-vf-staff-contact-card>
            <div class="vf-card-head vf-card-head-flex">
              <span class="vf-head-icon-title">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 14h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a9 9 0 0 1 18 0v7a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3"/></svg>
                <span><?= View::e($scWidgetTitle) ?></span>
              </span>
              <?php if ($scOnlineCount > 0): ?>
                <button type="button" class="vf-sc-online-meta vf-sc-online-filter-btn" data-vf-sc-filter-online aria-pressed="false" data-tooltip="Kliknij, aby filtrować opiekunów online">
                  <span class="vf-sc-online-dot" aria-hidden="true"></span>
                  <span><?= $scOnlineCount ?> online</span>
                </button>
              <?php endif; ?>
            </div>
            <?php if ($scWidgetSub !== ''): ?>
              <p class="vf-sc-subtitle"><?= View::e($scWidgetSub) ?></p>
            <?php endif; ?>
            <div class="vf-sc-list" data-vf-sc-list>
              <?php foreach ($scWidgetList as $scIdx => $scItem): ?>
                <?php
                  $scMem = is_array($scItem['member'] ?? null) ? $scItem['member'] : null;
                  $scMid = $scMem !== null ? (int) ($scMem['id'] ?? 0) : 0;
                  $scHasCustomName = trim((string) ($scItem['custom_name'] ?? '')) !== '';
                  $scNamePlain = $scHasCustomName
                    ? (string) $scItem['custom_name']
                    : (string) ($scMem['username'] ?? 'Administrator');
                  $scProfileUrl = $scMid > 0
                    ? ('/member/' . $scMid . '-' . urlencode((string) ($scMem['slug'] ?? 'profil')))
                    : '';
                  $scRole = trim((string) ($scItem['role_label'] ?? '')) !== ''
                    ? (string) $scItem['role_label']
                    : (string) ($scMem['group_name'] ?? 'Administracja');
                  $scSpec = trim((string) ($scItem['specialty'] ?? ''));
                  $scAccent = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($scItem['accent_color'] ?? ''))
                    ? (string) $scItem['accent_color']
                    : (string) ($scMem['group_color'] ?? '#3b82f6');
                  $scAvUrl = $scMem !== null ? View::safeMediaUrl($scMem['avatar_url'] ?? null) : null;
                  $scInit = View::avatarInitial($scNamePlain);
                  $scAvBg = View::avatarBgColor($scMem['group_color'] ?? $scAccent, $scNamePlain);
                  $scAvStyle = View::avatarBgStyle($scAvUrl, $scMem['group_color'] ?? $scAccent, $scNamePlain);
                  $scOnline = !empty($scItem['is_online']);
                  $scDiscordHandle = trim((string) ($scItem['discord_handle'] ?? ''));
                  $scDiscordUrlRaw = trim((string) ($scItem['discord_url'] ?? ''));
                  $scDiscordUrl = preg_match('#^https?://#i', $scDiscordUrlRaw) ? $scDiscordUrlRaw : '';
                  $scSteamUrlRaw = trim((string) ($scItem['steam_url'] ?? ''));
                  $scSteamUrl = preg_match('#^https?://#i', $scSteamUrlRaw) ? $scSteamUrlRaw : '';
                  $scEmailRaw = trim((string) ($scItem['email'] ?? ''));
                  $scEmail = ($scEmailRaw !== '' && filter_var($scEmailRaw, FILTER_VALIDATE_EMAIL)) ? $scEmailRaw : '';
                  $scCustomUrlRaw = trim((string) ($scItem['custom_url'] ?? ''));
                  $scCustomUrl = (preg_match('#^https?://#i', $scCustomUrlRaw) || (str_starts_with($scCustomUrlRaw, '/') && !str_starts_with($scCustomUrlRaw, '//'))) ? $scCustomUrlRaw : '';
                  $scCustomLbl = trim((string) ($scItem['custom_label'] ?? '')) !== '' ? (string) $scItem['custom_label'] : 'Kontakt';
                  $scShowPm = !empty($scItem['show_pm']) && $scMid > 0;
                ?>
                <article class="vf-sc-row vf-sc-classic<?= $scOnline ? ' is-online' : '' ?>" data-vf-sc-row data-sc-online="<?= $scOnline ? '1' : '0' ?>" data-vf-style="--sc-accent:<?= View::e($scAccent) ?>;">
                  <div class="vf-sc-row-main">
                    <div class="vf-sc-avatar-wrap<?= $scOnline ? ' is-online' : '' ?>">
                      <?php if ($scProfileUrl !== ''): ?>
                        <a href="<?= View::e($scProfileUrl) ?>" class="vf-avatar vf-sc-avatar"<?= $scAvStyle !== '' ? ' data-vf-style="' . $scAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($scAvBg) ?>" aria-label="<?= View::e($scNamePlain) ?>">
                          <?php if ($scAvUrl !== null): ?>
                            <img src="<?= View::e($scAvUrl) ?>" alt="<?= View::e($scNamePlain) ?>" data-vf-initials="<?= View::e($scInit) ?>" data-vf-avatar-color="<?= View::e($scAvBg) ?>" loading="lazy" decoding="async">
                          <?php else: ?>
                            <?= View::e($scInit) ?>
                          <?php endif; ?>
                        </a>
                      <?php else: ?>
                        <span class="vf-avatar vf-sc-avatar"<?= $scAvStyle !== '' ? ' data-vf-style="' . $scAvStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($scAvBg) ?>" aria-hidden="true">
                          <?= View::e($scInit) ?>
                        </span>
                      <?php endif; ?>
                      <span class="vf-sc-ava-dot<?= $scOnline ? ' is-online' : '' ?>" title="<?= $scOnline ? 'Online teraz' : 'Offline' ?>" aria-hidden="true"></span>
                    </div>
                    <div class="vf-sc-ident">
                      <div class="vf-sc-name-line">
                        <?php if ($scProfileUrl !== ''): ?>
                          <a href="<?= View::e($scProfileUrl) ?>" class="vf-sc-name">
                            <?php if (!$scHasCustomName && $scMem !== null): ?>
                              <?= View::formatUsername((string) $scMem['username'], $scMem['group_color'] ?? null, $scMem['group_prefix'] ?? null, $scMem['group_suffix'] ?? null, $scMem['group_name'] ?? null) ?>
                            <?php else: ?>
                              <?= View::e($scNamePlain) ?>
                            <?php endif; ?>
                          </a>
                        <?php else: ?>
                          <strong class="vf-sc-name"><?= View::e($scNamePlain) ?></strong>
                        <?php endif; ?>
                        <span class="vf-sc-presence-txt<?= $scOnline ? ' is-live' : '' ?>">
                          <span class="vf-sc-presence-dot" aria-hidden="true"></span>
                          <span><?= $scOnline ? 'Online' : 'Offline' ?></span>
                        </span>
                      </div>
                      <div class="vf-sc-role-line">
                        <span class="vf-sc-role-badge"><?= View::e($scRole) ?></span>
                        <?php if ($scSpec !== ''): ?>
                          <span class="vf-sc-spec-txt"><?= View::e($scSpec) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                  <?php if ($scShowPm || $scDiscordHandle !== '' || $scDiscordUrl !== '' || $scSteamUrl !== '' || $scEmail !== '' || $scCustomUrl !== ''): ?>
                    <div class="vf-sc-actions">
                      <?php if ($scShowPm): ?>
                        <a href="/messages?to=<?= $scMid ?>" class="vf-sc-btn is-pm" title="Wyślij prywatną wiadomość na forum">
                          <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                          <span>Wiadomość</span>
                        </a>
                      <?php endif; ?>
                      <?php if ($scDiscordHandle !== ''): ?>
                        <button type="button" class="vf-sc-btn is-discord" data-vf-copy-contact="<?= View::e($scDiscordHandle) ?>" data-vf-copy-label="Discord" title="Kliknij, aby skopiować nick Discord: <?= View::e($scDiscordHandle) ?>">
                          <i class="fa-brands fa-discord" aria-hidden="true"></i>
                          <span><?= View::e($scDiscordHandle) ?></span>
                          <i class="fa-regular fa-copy vf-sc-copy-ico" aria-hidden="true"></i>
                        </button>
                      <?php elseif ($scDiscordUrl !== ''): ?>
                        <a href="<?= View::e($scDiscordUrl) ?>" target="_blank" rel="noopener noreferrer" class="vf-sc-btn is-discord">
                          <i class="fa-brands fa-discord" aria-hidden="true"></i>
                          <span>Discord</span>
                        </a>
                      <?php endif; ?>
                      <?php if ($scSteamUrl !== ''): ?>
                        <a href="<?= View::e($scSteamUrl) ?>" target="_blank" rel="noopener noreferrer" class="vf-sc-btn is-steam" title="Profil Steam">
                          <i class="fa-brands fa-steam" aria-hidden="true"></i>
                          <span>Steam</span>
                        </a>
                      <?php endif; ?>
                      <?php if ($scEmail !== ''): ?>
                        <a href="mailto:<?= View::e($scEmail) ?>" class="vf-sc-btn is-mail" title="Napisz e-mail: <?= View::e($scEmail) ?>">
                          <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                          <span>E-mail</span>
                        </a>
                      <?php endif; ?>
                      <?php if ($scCustomUrl !== ''): ?>
                        <a href="<?= View::e($scCustomUrl) ?>"<?= str_starts_with($scCustomUrl, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="vf-sc-btn is-custom">
                          <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                          <span><?= View::e($scCustomLbl) ?></span>
                        </a>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </article>
              <?php endforeach; ?>
            </div>
            <?php if ($scCtaLabel !== '' && $scCtaUrl !== ''): ?>
              <div class="vf-sc-foot">
                <a href="<?= View::e($scCtaUrl) ?>"<?= str_starts_with($scCtaUrl, 'http') ? ' target="_blank" rel="noopener noreferrer"' : '' ?> class="vf-sc-cta-link">
                  <span><?= View::e($scCtaLabel) ?></span>
                  <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
              </div>
            <?php endif; ?>
          </section>
        <?php endif; ?>

      <?php elseif ($wid === 'donations' && ($s['donations_enabled'] ?? '1') === '1'): ?>
        <?php
          $donGoal = max(10.0, (float) ($s['donation_monthly_goal'] ?? 500));
          $donCurr = strtoupper((string) ($s['donation_currency'] ?? 'PLN'));
          $donRaised = (float) ($donationSummary['raised'] ?? 0);
          $donCount = (int) ($donationSummary['count'] ?? 0);
          $donPct = (int) min(100, round(($donRaised / $donGoal) * 100));
          $donRaisedFmt = rtrim(rtrim(number_format($donRaised, 2, '.', ''), '0'), '.');
          $donGoalFmt = rtrim(rtrim(number_format($donGoal, 2, '.', ''), '0'), '.');
        ?>
        <section class="vf-card vf-surface-card vf-sidebar-donations">
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
              <span>Wsparcie forum</span>
            </span>
            <strong class="vf-u-s392"><?= $donPct ?>%</strong>
          </div>
          <div class="vf-u-s393">
            <div class="vf-u-s394">
              <strong class="vf-u-s395"><?= View::e($donRaisedFmt . ' ' . $donCurr) ?></strong>
              <span class="vf-u-s28 vf-muted">z <?= View::e($donGoalFmt . ' ' . $donCurr) ?> / mies.</span>
            </div>
            <div class="vf-donations-progress vf-donations-progress-sm" role="progressbar" aria-valuenow="<?= $donPct ?>" aria-valuemin="0" aria-valuemax="100">
              <div class="vf-donations-progress-bar" data-vf-style="width:<?= $donPct ?>%;"></div>
            </div>
            <div class="vf-u-s396 vf-muted">
              <span><?= $donCount ?> wpłat (30 dni)</span>
              <span>PayPal API</span>
            </div>
            <a href="/donations" class="vf-paypal-btn vf-paypal-btn-sm">
              <strong>PayPal</strong>
              <span>·</span>
              <span>Wesprzyj forum</span>
            </a>
          </div>
        </section>

      <?php elseif ($wid === 'custom' && trim((string) ($s['custom_widget_title'] ?? '')) !== ''): ?>
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s397 vf-card-head vf-head-icon-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
            <span><?= View::e((string) $s['custom_widget_title']) ?></span>
          </div>
          <div class="vf-u-s398">
            <?php if (!empty($s['custom_widget_body'])): ?>
              <div class="vf-desc"><?= nl2br(View::e((string) $s['custom_widget_body'])) ?></div>
            <?php endif; ?>
            <?php if (!empty($s['custom_widget_link_url']) && !empty($s['custom_widget_link_label'])): ?>
              <div>
                <a href="<?= View::e((string) $s['custom_widget_link_url']) ?>" class="vf-btn vf-btn-sm">
                  <?= View::e((string) $s['custom_widget_link_label']) ?>
                </a>
              </div>
            <?php endif; ?>
          </div>
        </section>

      <?php elseif ($wid === 'activity'): ?>
        <section class="vf-card vf-surface-card vf-activity-card">
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
              <span>Ostatnia aktywność</span>
            </span>
            <a href="/activity" class="vf-activity-more-link">Wszystko →</a>
          </div>
          <div class="vf-activity-list" data-vf-live-activity>
          <?php if (empty($latestTopics)): ?>
            <div class="vf-activity-empty"><span class="vf-muted">Brak ostatnich wpisów.</span></div>
          <?php else: ?>
            <?php foreach ($latestTopics as $t): ?>
              <?php
                $tAt = (int) ($t['last_post_at'] ?? $t['created_at'] ?? 0);
                $actLpName = (string) ($t['last_poster_name'] ?? $t['author_name'] ?? 'Gość');
                $actLpInit = View::avatarInitial($actLpName);
                $actLpBg = View::avatarBgColor($t['last_poster_color'] ?? null, $actLpName);
                $actLpAvUrl = View::safeMediaUrl($t['last_poster_avatar'] ?? null);
                $actLpStyle = View::avatarBgStyle($actLpAvUrl, $t['last_poster_color'] ?? null, $actLpName);
                $actReplies = max(0, (int) ($t['posts_count'] ?? 1) - 1);
              ?>
              <div class="vf-activity-item" data-topic-id="<?= (int) $t['id'] ?>" data-last-post-at="<?= $tAt ?>">
                <?php if (!empty($t['last_poster_id'])): ?>
                  <a href="/member/<?= (int) $t['last_poster_id'] ?>-<?= View::e((string) ($t['last_poster_slug'] ?? 'profil')) ?>" class="vf-avatar vf-activity-avatar"<?= $actLpStyle !== '' ? ' data-vf-style="' . $actLpStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($actLpBg) ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($actLpAvUrl !== null): ?>
                      <img src="<?= View::e($actLpAvUrl) ?>" alt="<?= View::e($actLpName) ?>" data-vf-initials="<?= View::e($actLpInit) ?>" data-vf-avatar-color="<?= View::e($actLpBg) ?>" loading="lazy" decoding="async">
                    <?php else: ?>
                      <?= View::e($actLpInit) ?>
                    <?php endif; ?>
                  </a>
                <?php else: ?>
                  <span class="vf-avatar vf-activity-avatar"<?= $actLpStyle !== '' ? ' data-vf-style="' . $actLpStyle . '"' : '' ?> data-vf-avatar-color="<?= View::e($actLpBg) ?>" aria-hidden="true">
                    <?php if ($actLpAvUrl !== null): ?>
                      <img src="<?= View::e($actLpAvUrl) ?>" alt="<?= View::e($actLpName) ?>" data-vf-initials="<?= View::e($actLpInit) ?>" data-vf-avatar-color="<?= View::e($actLpBg) ?>" loading="lazy" decoding="async">
                    <?php else: ?>
                      <?= View::e($actLpInit) ?>
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
                <div class="vf-activity-body">
                  <div class="vf-activity-item-head">
                    <div class="vf-activity-item-title">
                      <?php if (!empty($t['prefix_label'])): ?>
                        <span class="vf-prefix" data-vf-style="color:<?= View::e((string) ($t['prefix_color'] ?? '#2563eb')) ?>;"><?= View::e((string) $t['prefix_label']) ?></span>
                      <?php endif; ?>
                      <a href="/topic/<?= (int) $t['id'] ?>-<?= View::e($t['slug']) ?>"><?= View::e($t['title']) ?></a>
                    </div>
                    <?php if ($actReplies > 0): ?>
                      <span class="vf-activity-replies" title="<?= $actReplies ?> odpowiedzi">
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                        <span><?= $actReplies ?></span>
                      </span>
                    <?php endif; ?>
                  </div>
                  <div class="vf-activity-item-meta">
                    <?php if (!empty($t['last_poster_id'])): ?>
                      <a href="/member/<?= (int) $t['last_poster_id'] ?>-<?= View::e((string) ($t['last_poster_slug'] ?? 'profil')) ?>" class="vf-activity-author">
                        <?= View::formatUsername($actLpName, $t['last_poster_color'] ?? null, $t['last_poster_prefix'] ?? null, $t['last_poster_suffix'] ?? null, $t['last_poster_group'] ?? null) ?>
                      </a>
                    <?php else: ?>
                      <span class="vf-activity-author"><?= View::formatUsername($actLpName, $t['last_poster_color'] ?? null, $t['last_poster_prefix'] ?? null, $t['last_poster_suffix'] ?? null, $t['last_poster_group'] ?? null) ?></span>
                    <?php endif; ?>
                    <span class="vf-meta-sep" aria-hidden="true">·</span>
                    <a href="/forum/<?= (int) ($t['forum_id'] ?? 0) ?>-<?= View::e((string) ($t['forum_slug'] ?? 'dzial')) ?>" class="vf-activity-forum"><?= View::e($t['forum_name']) ?></a>
                    <?php if ($tAt > 0): ?>
                      <span class="vf-meta-sep" aria-hidden="true">·</span>
                      <span class="vf-activity-time" title="<?= date('d.m.Y H:i', $tAt) ?>"><?= View::e(View::formatRelativeTime($tAt)) ?></span>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
          </div>
        </section>

      <?php elseif ($wid === 'reputation'): ?>
        <?php
          $lbRows = $topReputation ?? [];
          $topScore = max(1, (int) ($lbRows[0]['score'] ?? $lbRows[0]['reputation_points'] ?? 1));
        ?>
        <section class="vf-card vf-surface-card" data-vf-leaderboard data-metric="reputation" data-period="all">
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
              <span>Rankingi społeczności</span>
            </span>
          </div>
          <div class="vf-lb-controls">
            <div class="vf-lb-tabs" role="tablist" aria-label="Metryka rankingu">
              <button type="button" class="vf-lb-tab is-active" data-vf-lb-metric="reputation">Reputacja</button>
              <button type="button" class="vf-lb-tab" data-vf-lb-metric="posts">Posty</button>
              <button type="button" class="vf-lb-tab" data-vf-lb-metric="topics">Tematy</button>
            </div>
            <div class="vf-lb-periods" role="group" aria-label="Okres rankingu">
              <button type="button" class="vf-lb-period" data-vf-lb-period="week">Tydzień</button>
              <button type="button" class="vf-lb-period" data-vf-lb-period="month">Miesiąc</button>
              <button type="button" class="vf-lb-period" data-vf-lb-period="year">Rok</button>
              <button type="button" class="vf-lb-period is-active" data-vf-lb-period="all">Ogólnie</button>
            </div>
          </div>
          <div class="vf-lb-list" data-vf-lb-list>
            <?php if (empty($lbRows)): ?>
              <div class="vf-row"><span class="vf-muted">Brak danych do wyświetlenia.</span></div>
            <?php else: ?>
              <?php foreach ($lbRows as $idx => $rm): ?>
                <?php
                  $repPts = (int) ($rm['score'] ?? $rm['reputation_points'] ?? 0);
                  $barPct = max(8, (int) round(($repPts / $topScore) * 100));
                  $rmName = (string) ($rm['username'] ?? 'Użytkownik');
                  $rmInit = View::avatarInitial($rmName);
                  $rmBg = View::avatarBgColor($rm['group_color'] ?? null, $rmName);
                  $rmAvStyle = View::avatarBgStyle($rm['avatar_url'] ?? null, $rm['group_color'] ?? null, $rmName);
                ?>
                <div class="vf-rep-row">
                  <div class="vf-rep-top">
                    <div class="vf-rep-user">
                      <?php
                        $rankTitle = match ($idx) {
                          0 => '1. miejsce (Złoto)',
                          1 => '2. miejsce (Srebro)',
                          2 => '3. miejsce (Brąz)',
                          default => 'Miejsce ' . ($idx + 1),
                        };
                      ?>
                      <span class="vf-donor-rank is-rank-<?= $idx + 1 ?><?= $idx === 0 ? ' vf-podium-sheen' : '' ?>" title="<?= $rankTitle ?>" aria-label="<?= $rankTitle ?>"><?php if ($idx === 0): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg><?php elseif ($idx === 1 || $idx === 2): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg><?php else: ?>#<?= $idx + 1 ?><?php endif; ?></span>
                      <span class="vf-avatar" data-vf-style="width:32px;height:32px;border-radius:9px;<?= $rmAvStyle ?>" data-vf-avatar-color="<?= View::e($rmBg) ?>">
                        <?php if (!empty($rm['avatar_url'])): ?>
                          <img src="<?= View::e((string) $rm['avatar_url']) ?>" alt="<?= View::e($rmName) ?>" data-vf-initials="<?= View::e($rmInit) ?>" loading="lazy" decoding="async">
                        <?php else: ?>
                          <?= View::e($rmInit) ?>
                        <?php endif; ?>
                      </span>
                      <div class="vf-u-s1">
                        <a href="/member/<?= (int) $rm['id'] ?>-<?= View::e((string) $rm['slug']) ?>" class="vf-u-s399">
                          <?= View::formatUsername($rmName, $rm['group_color'] ?? null, $rm['group_prefix'] ?? null, $rm['group_suffix'] ?? null, $rm['group_name'] ?? null) ?>
                        </a>
                        <div class="vf-lb-group-meta">
                          <?= View::formatGroupName(
                            (string) ($rm['group_name'] ?? 'Użytkownik'),
                            $rm['group_color'] ?? null,
                            $rm['group_prefix'] ?? null,
                            $rm['group_suffix'] ?? null
                          ) ?>
                        </div>
                      </div>
                    </div>
                    <strong class="vf-u-s400"><?= $repPts ?> pkt</strong>
                  </div>
                  <div class="vf-rep-bar" aria-hidden="true">
                    <span data-vf-style="width:<?= $barPct ?>%;"></span>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

      <?php elseif ($wid === 'online_time'): ?>
        <?php
          $otRows = is_array($topOnlineTime ?? null) ? $topOnlineTime : [];
          $otMaxSec = 1;
          foreach ($otRows as $otR) {
            $otMaxSec = max($otMaxSec, (int) ($otR['seconds'] ?? 0));
          }
        ?>
        <section class="vf-card vf-surface-card vf-online-top-card" data-vf-online-top>
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
              <span>Top czasu online</span>
            </span>
            <span class="vf-ot-shield" data-tooltip="Ochrona anty-AFK: nalicza wyłącznie aktywny czas (1 karta, limit 16h/dobę)" aria-label="Ochrona anty-AFK">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            </span>
          </div>
          <div class="vf-lb-controls">
            <div class="vf-lb-periods" role="group" aria-label="Okres rankingu czasu online">
              <button type="button" class="vf-lb-period is-active" data-vf-ot-period="week">Tydzień</button>
              <button type="button" class="vf-lb-period" data-vf-ot-period="month">Miesiąc</button>
              <button type="button" class="vf-lb-period" data-vf-ot-period="year">Rok</button>
              <button type="button" class="vf-lb-period" data-vf-ot-period="all">Ogólnie</button>
            </div>
          </div>
          <div class="vf-lb-list" data-vf-ot-list>
            <?php if ($otRows === []): ?>
              <div class="vf-row"><span class="vf-muted">Brak zarejestrowanego czasu online w tym okresie.</span></div>
            <?php else: ?>
              <?php foreach ($otRows as $otIdx => $om): ?>
                <?php
                  $omSec = (int) ($om['seconds'] ?? 0);
                  $omBarPct = max(8, (int) round(($omSec / $otMaxSec) * 100));
                  $omName = (string) ($om['username'] ?? 'Użytkownik');
                  $omInit = View::avatarInitial($omName);
                  $omBg = View::avatarBgColor($om['group_color'] ?? null, $omName);
                  $omAvStyle = View::avatarBgStyle($om['avatar_url'] ?? null, $om['group_color'] ?? null, $omName);
                  $otRankTitle = match ($otIdx) {
                    0 => '1. miejsce (Złoto)',
                    1 => '2. miejsce (Srebro)',
                    2 => '3. miejsce (Brąz)',
                    default => 'Miejsce ' . ($otIdx + 1),
                  };
                ?>
                <div class="vf-rep-row vf-ot-row">
                  <div class="vf-rep-top">
                    <div class="vf-rep-user">
                      <span class="vf-donor-rank is-rank-<?= $otIdx + 1 ?><?= $otIdx === 0 ? ' vf-podium-sheen' : '' ?>" title="<?= $otRankTitle ?>" aria-label="<?= $otRankTitle ?>"><?php if ($otIdx === 0): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg><?php elseif ($otIdx === 1 || $otIdx === 2): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg><?php else: ?>#<?= $otIdx + 1 ?><?php endif; ?></span>
                      <span class="vf-avatar" data-vf-style="width:32px;height:32px;border-radius:9px;<?= $omAvStyle ?>" data-vf-avatar-color="<?= View::e($omBg) ?>">
                        <?php if (!empty($om['avatar_url'])): ?>
                          <img src="<?= View::e((string) $om['avatar_url']) ?>" alt="<?= View::e($omName) ?>" data-vf-initials="<?= View::e($omInit) ?>" loading="lazy" decoding="async">
                        <?php else: ?>
                          <?= View::e($omInit) ?>
                        <?php endif; ?>
                      </span>
                      <div class="vf-u-s1">
                        <a href="/member/<?= (int) $om['id'] ?>-<?= View::e((string) $om['slug']) ?>" class="vf-u-s399">
                          <?= View::formatUsername($omName, $om['group_color'] ?? null, $om['group_prefix'] ?? null, $om['group_suffix'] ?? null, $om['group_name'] ?? null) ?>
                        </a>
                        <div class="vf-lb-group-meta">
                          <?= View::formatGroupName(
                            (string) ($om['group_name'] ?? 'Użytkownik'),
                            $om['group_color'] ?? null,
                            $om['group_prefix'] ?? null,
                            $om['group_suffix'] ?? null
                          ) ?>
                        </div>
                      </div>
                    </div>
                    <strong class="vf-ot-time-val vf-mono"><?= View::e((string) ($om['formatted_time'] ?? '0m')) ?></strong>
                  </div>
                  <div class="vf-rep-bar vf-ot-bar" aria-hidden="true">
                    <span data-vf-style="width:<?= $omBarPct ?>%;"></span>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

      <?php elseif ($wid === 'tags' && !empty($popularTags)): ?>
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s397 vf-card-head vf-head-icon-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2H2v10l9.29 9.29c.94.94 2.48.94 3.42 0l6.58-6.58c.94-.94.94-2.48 0-3.42L12 2Z"/><path d="M7 7h.01"/></svg>
            <span>Popularne tagi</span>
          </div>
          <div class="vf-tag-cloud">
            <?php foreach ($popularTags as $tg): ?>
              <a href="/tag/<?= View::e((string) $tg['tag_slug']) ?>" class="vf-tag-pill">
                #<?= View::e((string) $tg['tag_label']) ?>
                <span class="vf-muted">(<?= (int) $tg['total'] ?>)</span>
              </a>
            <?php endforeach; ?>
          </div>
        </section>

      <?php elseif ($wid === 'online'): ?>
        <?php continue; ?>

      <?php elseif ($wid === 'reactions' && !empty($reactionPulse)): ?>
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s397 vf-card-head vf-head-icon-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            <span>Ostatnie reakcje społeczności</span>
          </div>
          <?php foreach ($reactionPulse as $rp): ?>
            <?php $rpAt = (int) ($rp['created_at'] ?? 0); ?>
            <div class="vf-pulse-row">
              <span class="vf-pulse-emoji" aria-hidden="true"><?= View::renderReactionIcon([
                'code'     => $rp['reaction_code'] ?? 'like',
                'label'    => $rp['reaction_label'] ?? 'Reakcja',
                'emoji'    => $rp['reaction_emoji'] ?? null,
                'icon_url' => $rp['reaction_icon_url'] ?? null,
              ], 18) ?></span>
              <div class="vf-u-s131">
                <div class="vf-u-s401">
                  <a href="/member/<?= (int) $rp['actor_id'] ?>-<?= View::e((string) ($rp['actor_slug'] ?? 'profil')) ?>">
                    <?= View::formatUsername((string) $rp['actor_name'], $rp['actor_group_color'] ?? null, $rp['actor_group_prefix'] ?? null, $rp['actor_group_suffix'] ?? null, $rp['actor_group_name'] ?? null) ?>
                  </a>
                  <span class="vf-muted">zareagował(a) w</span>
                  <a href="/topic/<?= (int) $rp['topic_id'] ?>-<?= View::e((string) $rp['topic_slug']) ?>#post-<?= (int) $rp['post_id'] ?>" class="vf-u-s180">
                    <?= View::e((string) $rp['topic_title']) ?>
                  </a>
                </div>
                <div class="vf-u-s402 vf-muted">
                  <?= View::e((string) $rp['reaction_label']) ?>
                  <?php if ($rpAt > 0): ?> · <span title="<?= date('d.m.Y H:i', $rpAt) ?>"><?= View::e(View::formatRelativeTime($rpAt)) ?></span><?php endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </section>

      <?php elseif ($wid === 'stats'): ?>
        <?php /* Statystyki społeczności przeniesione na dół strony obok Legendy grup */ ?>
      <?php endif; ?>
    <?php endforeach; ?>
  </aside>
  <?php endif; ?>
</div>

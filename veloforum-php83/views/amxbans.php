<?php
/**
 * @var VeloForum\Core\View $this
 * @var array<string, mixed> $amxCfg
 * @var array{total: int, active: int, permanent: int, expired_or_ub: int, admins: int} $stats
 * @var string $section
 * @var string $query
 * @var string $status
 * @var string $server
 * @var string[] $serverNames
 * @var array<int, array<string, mixed>> $connectedServers
 * @var array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int} $bansData
 * @var array<int, array<string, mixed>> $adminsList
 * @var array{top_admins: array<int, array<string, mixed>>, top_countries: array<int, array<string, mixed>>, top_reasons: array<int, array<string, mixed>>, by_server: array<int, array<string, mixed>>} $analytics
 * @var array<string, array<int, array<string, mixed>>> $steamHistoryMap
 * @var array<string, string> $countryCatalog
 * @var string $appealForumUrl
 * @var bool $canManage
 * @var bool $canOpenAcp
 * @var bool $showFullIp
 * @var string|null $connectionError
 * @var string|null $flash
 * @var string $flashType
 */
use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Service\AmxBansService;

$csrf = Csrf::token();
$nowTs = time();
$connectedServers = is_array($connectedServers ?? null) ? $connectedServers : [];
$analytics = is_array($analytics ?? null) ? $analytics : ['top_admins' => [], 'top_countries' => [], 'top_reasons' => [], 'by_server' => []];
$steamHistoryMap = is_array($steamHistoryMap ?? null) ? $steamHistoryMap : [];
$countryCatalog = is_array($countryCatalog ?? null) ? $countryCatalog : AmxBansService::COUNTRY_CATALOG;
$appealForumUrl = (string) ($appealForumUrl ?? '');
$sort = (string) ($sort ?? 'newest');
$checkQuery = (string) ($checkQuery ?? '');
$checkResult = is_array($checkResult ?? null) ? $checkResult : null;
$currentUserSteamId2 = trim((string) (($currentUser['steam_id2'] ?? '') ?: ''));
$reasonPresets = [
    'Wstaw screeny (SS) na forum',
    'Czitowanie (Aimbot / WH)',
    'Kultura osobista / Obraza gracza',
    'Nadużywanie mikrofonu',
    'Cele mapy / Kampienie na respie',
    'Reklama / Spam na czacie',
];
$durationPresets = [
    ['label' => '15 min', 'min' => 15],
    ['label' => '30 min', 'min' => 30],
    ['label' => '1 godz.', 'min' => 60],
    ['label' => '3 godz.', 'min' => 180],
    ['label' => '24 godz.', 'min' => 1440],
    ['label' => '7 dni', 'min' => 10080],
    ['label' => '30 dni', 'min' => 43200],
    ['label' => 'Permanentny', 'min' => 0],
];
$buildFilterUrl = static function (string $nextStatus) use ($query, $server, $sort): string {
    $qs = http_build_query(array_filter([
        'q'      => $query,
        'status' => $nextStatus !== 'all' ? $nextStatus : '',
        'server' => $server,
        'sort'   => $sort !== 'newest' ? $sort : '',
    ]));
    return $qs !== '' ? ('/bans?' . $qs) : '/bans';
};
$statusStrip = [
    ['key' => 'all',       'label' => 'Wszystkie',    'count' => (int) $stats['total']],
    ['key' => 'active',    'label' => 'Aktywne',      'count' => (int) $stats['active']],
    ['key' => 'permanent', 'label' => 'Permanentne',  'count' => (int) $stats['permanent']],
    ['key' => 'timed',     'label' => 'Czasowe',      'count' => max(0, (int) $stats['active'] - (int) $stats['permanent'])],
    ['key' => 'expired',   'label' => 'Wygasłe / UB', 'count' => (int) $stats['expired_or_ub']],
];
$ratioTotal = max(1, (int) $stats['total']);
$ratioPermPct = (int) round(((int) $stats['permanent'] / $ratioTotal) * 100);
$ratioTimedCount = max(0, (int) $stats['active'] - (int) $stats['permanent']);
$ratioTimedPct = (int) round(($ratioTimedCount / $ratioTotal) * 100);
$ratioUbPct = max(0, 100 - $ratioPermPct - $ratioTimedPct);
?>

<section class="vf-amx-shell">
  <?php if (!empty($flash)): ?>
    <div class="vf-alert <?= $flashType === 'error' ? 'vf-alert-danger' : ($flashType === 'success' ? 'vf-alert-success' : 'vf-alert-info') ?>" role="status">
      <?= View::e((string) $flash) ?>
    </div>
  <?php endif; ?>

  <div class="vf-card vf-surface-card vf-amx-hero vf-glow-card vf-glow-rose vf-hero-glow">
    <div class="vf-amx-aura" aria-hidden="true"></div>
    <div class="vf-amx-hero-top">
      <div class="vf-amx-hero-title">
        <div class="vf-amx-hero-icon" aria-hidden="true">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m4.243 5.21 14.39 12.472"/></svg>
        </div>
        <div>
          <h1><?= View::e((string) ($amxCfg['page_title'] ?? 'AMXBans CS 1.6')) ?></h1>
          <p class="vf-muted"><?= View::e((string) ($amxCfg['page_subtitle'] ?? 'Centralna lista banów i administracji serwerów Counter-Strike 1.6')) ?></p>
        </div>
      </div>
      <div class="vf-amx-hero-actions">
        <?php if ($appealForumUrl !== ''): ?>
          <a href="<?= View::e($appealForumUrl) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/></svg>
            <span>Złóż odwołanie (UB)</span>
          </a>
        <?php endif; ?>
        <?php if ($canOpenAcp): ?>
          <a href="/admin?tab=amxbans" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></svg>
            <span>Konfiguracja ACP</span>
          </a>
        <?php endif; ?>
        <?php if ($canManage && !empty($amxCfg['is_configured']) && $connectionError === null): ?>
          <button type="button" class="vf-btn vf-btn-sm vf-btn-danger vf-btn-glow vf-glow-rose vf-pressable" data-vf-amx-open-add>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            <span>Dodaj bana</span>
          </button>
        <?php endif; ?>
      </div>
    </div>

    <?php if (!empty($amxCfg['is_configured']) && $connectionError === null): ?>
      <form method="get" action="/bans" class="vf-amx-checker" role="search" aria-label="Sprawdź, czy mam bana">
        <div class="vf-amx-checker-head">
          <strong class="vf-u-s39 vf-amx-checker-title">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <span>Sprawdź, czy mam bana</span>
          </strong>
          <span class="vf-u-s28 vf-muted">Wpisz STEAM_0:X:Y, SteamID64, [U:1:Z], link Steam lub nick z gry</span>
        </div>
        <div class="vf-amx-checker-row">
          <input
            type="search"
            name="check"
            class="vf-input vf-amx-checker-input"
            value="<?= View::e($checkQuery) ?>"
            placeholder="np. STEAM_0:1:12345678, 76561198..., lub nick..."
          >
          <button type="submit" class="vf-btn vf-btn-sm vf-btn-primary vf-pressable">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <span>Sprawdź</span>
          </button>
          <?php if ($currentUserSteamId2 !== ''): ?>
            <a href="/bans?check=<?= urlencode($currentUserSteamId2) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" title="Sprawdź powiązany SteamID <?= View::e($currentUserSteamId2) ?>">
              Sprawdź moje konto
            </a>
          <?php endif; ?>
          <?php if ($checkQuery !== ''): ?>
            <a href="/bans" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Wyczyść</a>
          <?php endif; ?>
        </div>

        <?php if ($checkResult !== null):
          $cActive = is_array($checkResult['active_ban'] ?? null) ? $checkResult['active_ban'] : null;
          $cMatches = (int) ($checkResult['total_matches'] ?? 0);
          $cNorm = (string) ($checkResult['normalized'] ?? $checkQuery);
          if ($cActive !== null) {
            $cBid = (int) ($cActive['bid'] ?? 0);
            $cRawIp = (string) ($cActive['player_ip'] ?? '');
            $cAdminForum = is_array($cActive['admin_forum_member'] ?? null) ? $cActive['admin_forum_member'] : null;
            $cPayload = [
              'bid'                => $cBid,
              'player_nick'        => (string) ($cActive['player_nick'] ?? ''),
              'player_id'          => (string) ($cActive['player_id'] ?? ''),
              'player_ip'          => $showFullIp ? $cRawIp : AmxBansService::maskIp($cRawIp),
              'country_code'       => (string) ($cActive['player_country_code'] ?? 'XX'),
              'country_name'       => (string) ($cActive['country_name'] ?? 'Nieznany'),
              'admin_nick'         => (string) ($cActive['admin_nick'] ?? ''),
              'admin_forum_member' => $cAdminForum ? [
                'id'        => (int) $cAdminForum['id'],
                'username'  => (string) $cAdminForum['username'],
                'slug'      => (string) ($cAdminForum['slug'] ?: 'uzytkownik'),
                'color_hex' => View::safeGroupColor($cAdminForum['color_hex'] ?? null, '#2563eb'),
              ] : null,
              'ban_type'           => (string) ($cActive['ban_type'] ?? 'S'),
              'ban_reason'         => (string) ($cActive['ban_reason'] ?? ''),
              'ban_created'        => date('d.m.Y H:i', (int) ($cActive['ban_created'] ?? 0)),
              'ban_length'         => (int) ($cActive['ban_length'] ?? 0),
              'duration_lbl'       => AmxBansService::formatDuration((int) ($cActive['ban_length'] ?? 0)),
              'server_name'        => (string) ($cActive['server_name'] ?? ''),
              'server_ip'          => (string) ($cActive['server_ip'] ?? ''),
              'ban_kicks'          => (int) ($cActive['ban_kicks'] ?? 0),
              'status'             => AmxBansService::banStatus($cActive, $nowTs),
              'recidivism_count'   => (int) ($cActive['recidivism_count'] ?? 1),
              'history'            => [],
              'appeal_forum_url'   => $appealForumUrl,
            ];
            $cRem = AmxBansService::remainingBanMeta($cActive, $nowTs);
          }
        ?>
          <div class="vf-amx-verdict <?= $cActive !== null ? 'is-banned vf-verdict-glow-rose' : 'is-clean vf-verdict-glow-emerald' ?>" role="status">
            <?php if ($cActive !== null): ?>
              <div class="vf-amx-verdict-main">
                <strong>Aktywny ban #<?= (int) $cActive['bid'] ?> dla „<?= View::e((string) $cActive['player_nick']) ?>”</strong>
                <div class="vf-amx-verdict-sub">
                  Powód: <strong><?= View::e((string) $cActive['ban_reason']) ?></strong> ·
                  Czas: <?= View::e(AmxBansService::formatDuration((int) ($cActive['ban_length'] ?? 0))) ?>
                  <?= $cRem !== null ? (' (' . View::e($cRem['label']) . ')') : '' ?> ·
                  Serwer: <?= View::e((string) ($cActive['server_name'] ?? '')) ?>
                </div>
              </div>
              <div class="vf-amx-verdict-actions">
                <button type="button" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable" data-vf-amx-open-ban-json="<?= View::e((string) json_encode($cPayload, JSON_UNESCAPED_UNICODE)) ?>">
                  Szczegóły i odwołanie
                </button>
              </div>
            <?php else: ?>
              <div class="vf-amx-verdict-main">
                <strong>Brak aktywnego bana dla „<?= View::e($cNorm) ?>”</strong>
                <div class="vf-amx-verdict-sub">
                  <?php if ($cMatches > 0): ?>
                    Znaleziono <?= $cMatches ?> archiwalnych / wygasłych wpisów w bazie, ale żadna blokada nie jest obecnie aktywna.
                  <?php else: ?>
                    Konto jest czyste — możesz bez przeszkód dołączyć na nasze serwery CS 1.6.
                  <?php endif; ?>
                </div>
              </div>
              <?php if ($cMatches > 0): ?>
                <div class="vf-amx-verdict-actions">
                  <a href="/bans?q=<?= urlencode($cNorm) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Pokaż historię</a>
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </form>
    <?php endif; ?>

    <div class="vf-amx-kpi-grid">
      <a href="/bans?status=active" class="vf-amx-kpi vf-amx-kpi-link vf-glow-card vf-glow-rose vf-pressable<?= $section === 'bans' && $status === 'active' ? ' is-selected' : '' ?>">
        <span class="vf-amx-kpi-label">Aktywne bany</span>
        <strong class="vf-amx-kpi-val"><?= (int) $stats['active'] ?></strong>
        <span class="vf-amx-kpi-sub">z <?= (int) $stats['total'] ?> wszystkich · Filtruj →</span>
      </a>
      <a href="/bans?status=permanent" class="vf-amx-kpi vf-amx-kpi-link vf-glow-card vf-glow-amber vf-pressable<?= $section === 'bans' && $status === 'permanent' ? ' is-selected' : '' ?>">
        <span class="vf-amx-kpi-label">Bany permanentne</span>
        <strong class="vf-amx-kpi-val"><?= (int) $stats['permanent'] ?></strong>
        <span class="vf-amx-kpi-sub">Blokady bezterminowe · Filtruj →</span>
      </a>
      <a href="/bans?status=expired" class="vf-amx-kpi vf-amx-kpi-link vf-glow-card vf-glow-emerald vf-pressable<?= $section === 'bans' && $status === 'expired' ? ' is-selected' : '' ?>">
        <span class="vf-amx-kpi-label">Wygasłe / UB</span>
        <strong class="vf-amx-kpi-val"><?= (int) $stats['expired_or_ub'] ?></strong>
        <span class="vf-amx-kpi-sub">Zakończone lub zdjęte · Filtruj →</span>
      </a>
      <a href="<?= !empty($amxCfg['show_admins_tab']) ? '/bans?view=admins' : '/bans?view=stats' ?>" class="vf-amx-kpi vf-amx-kpi-link vf-glow-card vf-pressable<?= $section === 'admins' ? ' is-selected' : '' ?>">
        <span class="vf-amx-kpi-label">Admini AMXX</span>
        <strong class="vf-amx-kpi-val"><?= (int) $stats['admins'] ?></strong>
        <span class="vf-amx-kpi-sub">Podłączone serwery: <?= count($connectedServers) ?> · Podgląd →</span>
      </a>
    </div>

    <?php if ((int) $stats['total'] > 0): ?>
      <div class="vf-amx-ratio-wrap" aria-label="Struktura banów">
        <div class="vf-amx-ratio-bar vf-ratio-glow">
          <?php if ($ratioPermPct > 0): ?>
            <span class="vf-amx-ratio-seg is-perm vf-progress-grow" data-vf-style="width:<?= $ratioPermPct ?>%;" title="Permanentne: <?= $ratioPermPct ?>%"></span>
          <?php endif; ?>
          <?php if ($ratioTimedPct > 0): ?>
            <span class="vf-amx-ratio-seg is-timed vf-progress-grow" data-vf-style="width:<?= $ratioTimedPct ?>%;" title="Czasowe aktywne: <?= $ratioTimedPct ?>%"></span>
          <?php endif; ?>
          <?php if ($ratioUbPct > 0): ?>
            <span class="vf-amx-ratio-seg is-ub vf-progress-grow" data-vf-style="width:<?= $ratioUbPct ?>%;" title="Wygasłe / UB: <?= $ratioUbPct ?>%"></span>
          <?php endif; ?>
        </div>
        <div class="vf-amx-ratio-legend vf-tabular">
          <span><i class="vf-amx-legend-dot is-perm"></i>Permanentne <?= $ratioPermPct ?>%</span>
          <span><i class="vf-amx-legend-dot is-timed"></i>Czasowe <?= $ratioTimedPct ?>%</span>
          <span><i class="vf-amx-legend-dot is-ub"></i>Wygasłe / UB <?= $ratioUbPct ?>%</span>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($connectedServers !== []): ?>
      <div class="vf-amx-connected-strip">
        <span class="vf-amx-strip-label">Podłączone serwery:</span>
        <a href="/bans" class="vf-amx-srv-btn<?= $server === '' && $section === 'bans' ? ' is-active' : '' ?>">Wszystkie</a>
        <?php foreach ($connectedServers as $cs):
          $csName = (string) ($cs['name'] ?? '');
          $csActive = ($server === $csName && $section === 'bans');
        ?>
          <a href="/bans?server=<?= urlencode($csName) ?>" class="vf-amx-srv-btn<?= $csActive ? ' is-active' : '' ?>" title="<?= View::e((string) ($cs['host'] . ':' . $cs['port'])) ?>">
            <span class="vf-srv-status-dot<?= !empty($cs['is_online']) ? ' is-online' : ' is-offline' ?>"></span>
            <span><?= View::e($csName) ?></span>
            <span class="vf-tabular vf-muted"><?= (int) ($cs['current_players'] ?? 0) ?>/<?= (int) ($cs['max_players'] ?? 32) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if (empty($amxCfg['is_configured'])): ?>
    <div class="vf-card vf-surface-card vf-amx-empty-box">
      <h3>Baza danych AMXBans nie jest jeszcze skonfigurowana</h3>
      <p class="vf-muted">
        Przejdź do <strong>Panelu Administratora (ACP) → AMXBans CS 1.6</strong>, wpisz dane dostępowe zewnętrznej bazy MySQL AMXBans i kliknij „Testuj połączenie z bazą”.
      </p>
      <?php if ($canOpenAcp): ?>
        <a href="/admin?tab=amxbans" class="vf-btn vf-btn-sm vf-btn-primary vf-btn-glow vf-pressable">Skonfiguruj bazę AMXBans w ACP</a>
      <?php endif; ?>
    </div>
  <?php elseif ($connectionError !== null): ?>
    <div class="vf-card vf-surface-card vf-amx-empty-box">
      <h3>Brak połączenia z bazą danych AMXBans</h3>
      <p class="vf-muted"><?= View::e($connectionError) ?></p>
      <?php if ($canOpenAcp): ?>
        <a href="/admin?tab=amxbans" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Sprawdź konfigurację w ACP</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="vf-card vf-surface-card vf-amx-panel">
      <div class="vf-amx-toolbar">
        <div class="vf-amx-tabs" role="tablist">
          <a href="/bans" class="vf-u-s39 vf-amx-tab vf-pressable <?= $section === 'bans' ? 'is-active' : '' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m4.243 5.21 14.39 12.472"/></svg>
            <span>Lista banów (<?= (int) $stats['total'] ?>)</span>
          </a>
          <?php if (!empty($amxCfg['show_admins_tab'])): ?>
            <a href="/bans?view=admins" class="vf-u-s39 vf-amx-tab vf-pressable <?= $section === 'admins' ? 'is-active' : '' ?>">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <span>Admini serwerów (<?= (int) $stats['admins'] ?>)</span>
            </a>
          <?php endif; ?>
          <a href="/bans?view=stats" class="vf-u-s39 vf-amx-tab vf-pressable <?= $section === 'stats' ? 'is-active' : '' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
            <span>Statystyki i Serwery</span>
          </a>
        </div>

        <?php if ($section !== 'stats'): ?>
          <form method="get" action="/bans" class="vf-amx-filters">
            <input type="hidden" name="view" value="<?= View::e($section) ?>">
            <input
              type="search"
              name="q"
              class="vf-input vf-amx-search"
              value="<?= View::e($query) ?>"
              placeholder="<?= $section === 'admins' ? 'Szukaj admina, SteamID, flag...' : 'Szukaj nick, SteamID, powód, admin...' ?>"
            >
            <?php if ($section === 'bans'): ?>
              <select name="status" class="vf-select">
                <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>Wszystkie statusy</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Tylko aktywne</option>
                <option value="permanent" <?= $status === 'permanent' ? 'selected' : '' ?>>Permanentne</option>
                <option value="timed" <?= $status === 'timed' ? 'selected' : '' ?>>Czasowe (aktywne)</option>
                <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Wygasłe / UB</option>
              </select>
              <?php if ($serverNames !== []): ?>
                <select name="server" class="vf-select">
                  <option value="">Wszystkie serwery</option>
                  <?php foreach ($serverNames as $srv): ?>
                    <option value="<?= View::e($srv) ?>" <?= $server === $srv ? 'selected' : '' ?>><?= View::e($srv) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
              <select name="sort" class="vf-select" aria-label="Sortowanie banów">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Najnowsze</option>
                <option value="longest" <?= $sort === 'longest' ? 'selected' : '' ?>>Najdłuższe</option>
                <option value="kicks" <?= $sort === 'kicks' ? 'selected' : '' ?>>Najwięcej prób wejścia</option>
              </select>
            <?php endif; ?>
            <button type="submit" class="vf-btn vf-btn-primary vf-btn-sm vf-pressable">Filtruj</button>
            <?php if ($query !== '' || $status !== 'all' || $server !== '' || $sort !== 'newest'): ?>
              <a href="/bans<?= $section === 'admins' ? '?view=admins' : '' ?>" class="vf-btn vf-btn-secondary vf-btn-sm vf-pressable">Reset</a>
            <?php endif; ?>
          </form>
        <?php endif; ?>
      </div>

      <?php if ($section === 'bans'): ?>
        <div class="vf-amx-status-bar" role="navigation" aria-label="Szybki filtr statusu banów">
          <?php foreach ($statusStrip as $sf): ?>
            <a
              href="<?= View::e($buildFilterUrl($sf['key'])) ?>"
              class="vf-amx-status-btn<?= $status === $sf['key'] ? ' is-active' : '' ?>"
            >
              <span><?= View::e($sf['label']) ?></span>
              <span class="vf-amx-status-cnt vf-tabular"><?= (int) $sf['count'] ?></span>
            </a>
          <?php endforeach; ?>
        </div>
        <div class="vf-table-wrap">
          <table class="vf-table vf-amx-table">
            <thead>
              <tr>
                <th>Data</th>
                <th>Gracz / Kraj / SteamID</th>
                <th>Admin (Forum) / Serwer</th>
                <th>Powód</th>
                <th>Czas / Status</th>
                <?php if ($canManage): ?>
                  <th class="vf-u-s54">Akcje</th>
                <?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($bansData['items'])): ?>
                <tr>
                  <td colspan="<?= $canManage ? 6 : 5 ?>" class="vf-u-s305">
                    <div class="vf-empty-state">
                      <div class="vf-empty-ico" aria-hidden="true">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m4.243 5.21 14.39 12.472"/></svg>
                      </div>
                      <div class="vf-empty-title">Brak banów spełniających wybrane kryteria</div>
                      <p class="vf-empty-desc">Wyczyść wyszukiwarkę lub przełącz filtr statusu, aby zobaczyć pozostałe wpisy AMXBans.</p>
                    </div>
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($bansData['items'] as $ban):
                  $bid = (int) $ban['bid'];
                  $st = AmxBansService::banStatus($ban, $nowTs);
                  $isActive = ($st === 'active' || $st === 'permanent');
                  $rawIp = (string) ($ban['player_ip'] ?? '');
                  $displayIp = $showFullIp ? $rawIp : AmxBansService::maskIp($rawIp);
                  $countryCode = (string) ($ban['player_country_code'] ?? 'XX');
                  $countryName = (string) ($ban['country_name'] ?? 'Nieznany');
                  $adminForum = is_array($ban['admin_forum_member'] ?? null) ? $ban['admin_forum_member'] : null;
                  $recCount = (int) ($ban['recidivism_count'] ?? 1);
                  $sidKey = trim((string) ($ban['player_id'] ?? ''));
                  $historyRows = [];
                  if ($sidKey !== '' && isset($steamHistoryMap[$sidKey]) && is_array($steamHistoryMap[$sidKey])) {
                    foreach ($steamHistoryMap[$sidKey] as $hRow) {
                      $historyRows[] = [
                        'bid'        => (int) ($hRow['bid'] ?? 0),
                        'date'       => date('d.m.Y H:i', (int) ($hRow['ban_created'] ?? 0)),
                        'reason'     => (string) ($hRow['ban_reason'] ?? ''),
                        'duration'   => AmxBansService::formatDuration((int) ($hRow['ban_length'] ?? 0)),
                        'server'     => (string) ($hRow['server_name'] ?? ''),
                        'status'     => AmxBansService::banStatus($hRow, $nowTs),
                      ];
                    }
                  }
                  $banPayload = [
                    'bid'                => $bid,
                    'player_nick'        => (string) ($ban['player_nick'] ?? ''),
                    'player_id'          => $sidKey,
                    'player_ip'          => $displayIp,
                    'country_code'       => $countryCode,
                    'country_name'       => $countryName,
                    'admin_nick'         => (string) ($ban['admin_nick'] ?? ''),
                    'admin_forum_member' => $adminForum ? [
                      'id'        => (int) $adminForum['id'],
                      'username'  => (string) $adminForum['username'],
                      'url'       => '/member/' . (int) $adminForum['id'] . '-' . urlencode((string) ($adminForum['slug'] ?: 'uzytkownik')),
                      'color_hex' => View::safeGroupColor($adminForum['color_hex'] ?? null, '#2563eb'),
                    ] : null,
                    'ban_type'           => (string) ($ban['ban_type'] ?? 'S'),
                    'ban_reason'         => (string) ($ban['ban_reason'] ?? ''),
                    'ban_created'        => date('d.m.Y H:i', (int) ($ban['ban_created'] ?? 0)),
                    'ban_length'         => (int) ($ban['ban_length'] ?? 0),
                    'duration_lbl'       => AmxBansService::formatDuration((int) ($ban['ban_length'] ?? 0)),
                    'server_name'        => (string) ($ban['server_name'] ?? ''),
                    'server_ip'          => (string) ($ban['server_ip'] ?? ''),
                    'ban_kicks'          => (int) ($ban['ban_kicks'] ?? 0),
                    'status'             => $st,
                    'recidivism_count'   => $recCount,
                    'history'            => $historyRows,
                    'appeal_forum_url'   => $appealForumUrl,
                  ];
                  $remMeta = ($st === 'active') ? AmxBansService::remainingBanMeta($ban, $nowTs) : null;
                  $kicksCnt = (int) ($ban['ban_kicks'] ?? 0);
                ?>
                  <tr class="vf-amx-row is-<?= View::e($st) ?>" data-vf-amx-ban="<?= View::e((string) json_encode($banPayload, JSON_UNESCAPED_UNICODE)) ?>">
                    <td class="vf-tabular" data-label="Data">
                      <div class="vf-amx-date"><?= View::e(date('d.m.Y H:i', (int) ($ban['ban_created'] ?? 0))) ?></div>
                      <div class="vf-amx-sub">BID #<?= $bid ?><?= $kicksCnt > 0 ? (' · Próby: ' . $kicksCnt . '×') : '' ?></div>
                    </td>
                    <td data-label="Gracz / SteamID">
                      <div class="vf-amx-player-line">
                        <?= AmxBansService::renderCountryFlagSvg($countryCode, 'vf-flag-svg') ?>
                        <span class="vf-amx-nick"><?= View::e((string) ($ban['player_nick'] ?? '')) ?></span>
                        <?php if ($recCount > 1): ?>
                          <span class="vf-amx-recidivism" title="Recydywa — ten SteamID ma łącznie <?= $recCount ?> banów w bazie">×<?= $recCount ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="vf-amx-mono-row">
                        <span class="vf-amx-mono"><?= View::e($sidKey) ?></span>
                        <?php if ($sidKey !== ''): ?>
                          <button
                            type="button"
                            class="vf-amx-copy-inline"
                            data-vf-copy-text="<?= View::e($sidKey) ?>"
                            data-vf-stop-row
                            title="Kopiuj SteamID"
                          >Kopiuj</button>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td data-label="Admin / Serwer">
                      <div class="vf-amx-admin">
                        <span><?= View::e((string) ($ban['admin_nick'] ?? '')) ?></span>
                        <?php if ($adminForum): ?>
                          <span class="vf-amx-forum-paren" data-vf-stop-row>
                            (<a href="/member/<?= (int) $adminForum['id'] ?>-<?= View::e((string) ($adminForum['slug'] ?: 'uzytkownik')) ?>" data-vf-style="color:<?= View::e(View::safeGroupColor($adminForum['color_hex'] ?? null, '#2563eb')) ?>;font-weight:700;text-decoration:none;"><?= View::e((string) $adminForum['username']) ?></a>)
                          </span>
                        <?php endif; ?>
                      </div>
                      <div class="vf-u-s306 vf-amx-sub vf-truncate" title="<?= View::e((string) ($ban['server_name'] ?? '')) ?>">
                        <?= View::e((string) ($ban['server_name'] ?? '')) ?>
                      </div>
                    </td>
                    <td class="vf-u-s307" data-label="Powód">
                      <div class="vf-amx-reason"><?= View::e((string) ($ban['ban_reason'] ?? '')) ?></div>
                    </td>
                    <td class="vf-tabular" data-label="Czas / Status">
                      <span class="vf-amx-status is-<?= View::e($st) ?>">
                        <span class="vf-amx-dot"></span>
                        <?= View::e(AmxBansService::formatDuration((int) ($ban['ban_length'] ?? 0))) ?>
                      </span>
                      <div class="vf-amx-sub">
                        <?php if ($st === 'permanent'): ?>
                          Aktywny
                        <?php elseif ($st === 'active'): ?>
                          <?= $remMeta !== null ? View::e($remMeta['label']) : ('Wygasa: ' . View::e(date('d.m.Y H:i', (int) $ban['ban_created'] + (int) $ban['ban_length'] * 60))) ?>
                        <?php elseif ($st === 'unbanned'): ?>
                          Zdjęty (UB)
                        <?php else: ?>
                          Wygasły
                        <?php endif; ?>
                      </div>
                      <?php if ($remMeta !== null): ?>
                        <div class="vf-amx-rem-track" title="Upłynęło <?= (int) $remMeta['progress_pct'] ?>% kary">
                          <span data-vf-style="width:<?= (int) $remMeta['progress_pct'] ?>%;"></span>
                        </div>
                      <?php endif; ?>
                    </td>
                    <?php if ($canManage): ?>
                      <td class="vf-u-s61" data-vf-stop-row data-label="Akcje">
                        <div class="vf-amx-row-actions">
                          <?php if ($isActive): ?>
                            <form method="post" action="/bans/unban" class="vf-u-s280">
                              <input type="hidden" name="_csrf" value="<?= View::e($csrf) ?>">
                              <input type="hidden" name="bid" value="<?= $bid ?>">
                              <button type="submit" class="vf-btn vf-btn-sm vf-amx-btn-ub" title="Odbanuj gracza (UB)">UB</button>
                            </form>
                          <?php else: ?>
                            <form method="post" action="/bans/reban" class="vf-u-s280">
                              <input type="hidden" name="_csrf" value="<?= View::e($csrf) ?>">
                              <input type="hidden" name="bid" value="<?= $bid ?>">
                              <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary" title="Przywróć bana">Przywróć</button>
                            </form>
                          <?php endif; ?>
                          <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-amx-edit-btn>Edytuj</button>
                          <form method="post" action="/bans/delete" class="vf-u-s280" data-vf-confirm-delete>
                            <input type="hidden" name="_csrf" value="<?= View::e($csrf) ?>">
                            <input type="hidden" name="bid" value="<?= $bid ?>">
                            <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger" data-confirm-label="Potwierdź" title="Usuń wpis">Usuń</button>
                          </form>
                        </div>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="vf-amx-footer">
          <span class="vf-muted vf-tabular">
            Wyświetlono <?= count($bansData['items']) ?> z <?= (int) $bansData['total'] ?> banów
            <?= !$showFullIp ? ' · Adresy IP graczy są zamaskowane publicznie' : '' ?>
          </span>
          <?php if (($bansData['pages'] ?? 1) > 1): ?>
            <div class="vf-amx-pager">
              <?php
                $curP = (int) $bansData['page'];
                $maxP = (int) $bansData['pages'];
                $qsBase = http_build_query(array_filter([
                  'q'      => $query,
                  'status' => $status !== 'all' ? $status : '',
                  'server' => $server,
                  'sort'   => $sort !== 'newest' ? $sort : '',
                ]));
                $qsPrefix = $qsBase !== '' ? ('/bans?' . $qsBase . '&page=') : '/bans?page=';
              ?>
              <?php if ($curP > 1): ?>
                <a class="vf-btn vf-btn-sm vf-btn-secondary" href="<?= View::e($qsPrefix . ($curP - 1)) ?>">Poprzednia</a>
              <?php endif; ?>
              <span class="vf-u-s308 vf-tabular"><?= $curP ?> / <?= $maxP ?></span>
              <?php if ($curP < $maxP): ?>
                <a class="vf-btn vf-btn-sm vf-btn-secondary" href="<?= View::e($qsPrefix . ($curP + 1)) ?>">Następna</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>

      <?php elseif ($section === 'admins'): ?>
        <?php
          $svcPrefixes = is_array($servicePrefixes ?? null) ? $servicePrefixes : [];
          $activePfxId = (int) ($prefixFilterId ?? 0);
        ?>
        <?php if ($svcPrefixes !== []): ?>
          <div class="vf-amx-prefix-filter-bar">
            <span class="vf-amx-prefix-filter-lbl">Usługa:</span>
            <a href="<?= View::e('/bans?view=admins' . ($query !== '' ? '&q=' . urlencode($query) : '')) ?>" class="vf-amx-prefix-filter-btn<?= $activePfxId === 0 ? ' is-active' : '' ?>">Wszystkie</a>
            <?php foreach ($svcPrefixes as $sp):
              $spId = (int) ($sp['id'] ?? 0);
              $spColor = View::safeGroupColor($sp['color_hex'] ?? null, '#2563eb');
              $pfxHref = '/bans?view=admins&prefix=' . $spId . ($query !== '' ? '&q=' . urlencode($query) : '');
            ?>
              <a
                href="<?= View::e($pfxHref) ?>"
                class="vf-amx-prefix-filter-btn<?= $activePfxId === $spId ? ' is-active' : '' ?>"
                data-vf-style="--amx-pfx:<?= View::e($spColor) ?>;"
              >
                <span class="vf-amx-prefix-dot" aria-hidden="true"></span>
                <?= View::e((string) ($sp['name'] ?? '')) ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="vf-table-wrap">
          <table class="vf-table vf-amx-table">
            <thead>
              <tr>
                <th>Usługa / Admin / Konto forum</th>
                <th>SteamID</th>
                <th>Flagi AMXX</th>
                <th>Komentarz do usługi</th>
                <th>Serwery</th>
                <th class="vf-u-s54">Ważność</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($adminsList === []): ?>
                <tr>
                  <td colspan="6" class="vf-u-s309 vf-muted">
                    Brak widocznych adminów i usług AMXX.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($adminsList as $adm):
                  $acc = strtolower((string) ($adm['access'] ?? ''));
                  $fl = strtolower((string) ($adm['flags'] ?? 'ce'));
                  $authDesc = str_contains($fl, 'c') ? 'SteamID (ce)' : (str_contains($fl, 'd') ? 'Adres IP (de)' : 'Nick + Hasło (a)');
                  $expTs = (int) ($adm['expired'] ?? 0);
                  $srvAssigned = is_array($adm['assigned_server_names'] ?? null) ? $adm['assigned_server_names'] : [];
                  $admComment = trim((string) ($adm['service_comment'] ?? ''));
                  if ($admComment === '') {
                    $admComment = trim((string) ($adm['service_label'] ?? ''));
                  }
                  $admPfxName = trim((string) ($adm['service_prefix_name'] ?? ''));
                  $admPfxColor = View::safeGroupColor($adm['service_prefix_color'] ?? null, '#2563eb');
                  $admSid = (string) ($adm['steamid'] ?: $adm['username']);
                ?>
                  <tr>
                    <td data-label="Usługa / Admin">
                      <div class="vf-u-s55 vf-amx-admin-title-row">
                        <?php if ($admPfxName !== ''): ?>
                          <span class="vf-amx-service-prefix" data-vf-style="--amx-pfx:<?= View::e($admPfxColor) ?>;"><?= View::e($admPfxName) ?></span>
                        <?php endif; ?>
                        <strong><?= View::e((string) ($adm['nickname'] ?: $adm['username'])) ?></strong>
                        <?php if (!empty($adm['forum_member_id']) && !empty($adm['forum_username'])): ?>
                          <span class="vf-amx-forum-paren">
                            (<a href="/member/<?= (int) $adm['forum_member_id'] ?>-<?= View::e((string) ($adm['forum_slug'] ?: 'uzytkownik')) ?>" data-vf-style="font-weight:700;color:<?= View::e(View::safeGroupColor($adm['forum_group_color'] ?? null, '#2563eb')) ?>;text-decoration:none;"><?= View::e((string) $adm['forum_username']) ?></a>)
                          </span>
                        <?php endif; ?>
                      </div>
                      <div class="vf-amx-sub"><?= View::e($authDesc) ?></div>
                    </td>
                    <td data-label="SteamID">
                      <div class="vf-amx-mono-row">
                        <span class="vf-amx-mono"><?= View::e($admSid) ?></span>
                        <?php if ($admSid !== ''): ?>
                          <button type="button" class="vf-amx-copy-inline" data-vf-copy-text="<?= View::e($admSid) ?>" title="Kopiuj SteamID">Kopiuj</button>
                        <?php endif; ?>
                      </div>
                    </td>
                    <td data-label="Flagi AMXX">
                      <code class="vf-amx-flags-code"><?= View::e($acc ?: '—') ?></code>
                    </td>
                    <td class="vf-u-s59" data-label="Komentarz">
                      <?php if ($admComment !== ''): ?>
                        <div class="vf-amx-comment-cell"><?= View::e($admComment) ?></div>
                      <?php else: ?>
                        <span class="vf-muted">—</span>
                      <?php endif; ?>
                    </td>
                    <td data-label="Serwery">
                      <?php if ($srvAssigned !== []): ?>
                        <div class="vf-u-s310 vf-amx-sub"><?= View::e(implode(', ', $srvAssigned)) ?></div>
                      <?php else: ?>
                        <span class="vf-muted">Wszystkie</span>
                      <?php endif; ?>
                    </td>
                    <td class="vf-u-s54 vf-tabular" data-label="Ważność">
                      <?php if ($expTs === 0): ?>
                        <span class="vf-u-s311">Bezterminowo</span>
                      <?php elseif ($expTs <= $nowTs): ?>
                        <span class="vf-u-s312">Wygasł: <?= View::e(date('d.m.Y', $expTs)) ?></span>
                      <?php else: ?>
                        Do: <?= View::e(date('d.m.Y', $expTs)) ?>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

      <?php else: ?>
        <div class="vf-amx-stats-grid">
          <div class="vf-amx-stat-box vf-glow-card">
            <h3>Najaktywniejsi admini (ostatnie 500 banów)</h3>
            <?php if (empty($analytics['top_admins'])): ?>
              <p class="vf-muted">Brak danych do wyświetlenia.</p>
            <?php else: ?>
              <?php $maxAdm = max(1, (int) ($analytics['top_admins'][0]['count'] ?? 1)); ?>
              <div class="vf-amx-bar-list">
                <?php foreach ($analytics['top_admins'] as $ta):
                  $pct = (int) round(((int) $ta['count'] / $maxAdm) * 100);
                  $af = is_array($ta['admin_forum_member'] ?? null) ? $ta['admin_forum_member'] : null;
                ?>
                  <div class="vf-amx-bar-item vf-amx-bar-link-wrap">
                    <div class="vf-amx-bar-meta">
                      <span>
                        <a href="/bans?q=<?= urlencode((string) $ta['admin_nick']) ?>" class="vf-amx-bar-anchor" title="Pokaż bany admina <?= View::e((string) $ta['admin_nick']) ?>">
                          <strong><?= View::e((string) $ta['admin_nick']) ?></strong>
                        </a>
                        <?php if ($af): ?>
                          <span class="vf-amx-forum-paren">(<a href="/member/<?= (int) $af['id'] ?>-<?= View::e((string) ($af['slug'] ?: 'uzytkownik')) ?>" data-vf-style="color:<?= View::e(View::safeGroupColor($af['color_hex'] ?? null, '#2563eb')) ?>;font-weight:700;text-decoration:none;"><?= View::e((string) $af['username']) ?></a>)</span>
                        <?php endif; ?>
                      </span>
                      <strong class="vf-tabular"><?= (int) $ta['count'] ?></strong>
                    </div>
                    <div class="vf-amx-bar-track"><span class="vf-progress-grow" data-vf-style="width:<?= $pct ?>%;"></span></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="vf-amx-stat-box vf-glow-card vf-glow-violet">
            <h3>Kraje zbanowanych graczy</h3>
            <?php if (empty($analytics['top_countries'])): ?>
              <p class="vf-muted">Brak danych do wyświetlenia.</p>
            <?php else: ?>
              <?php $maxCc = max(1, (int) ($analytics['top_countries'][0]['count'] ?? 1)); ?>
              <div class="vf-amx-bar-list">
                <?php foreach ($analytics['top_countries'] as $tc):
                  $pct = (int) round(((int) $tc['count'] / $maxCc) * 100);
                ?>
                  <div class="vf-amx-bar-item">
                    <div class="vf-amx-bar-meta">
                      <span class="vf-amx-player-line">
                        <?= AmxBansService::renderCountryFlagSvg((string) $tc['code'], 'vf-flag-svg') ?>
                        <strong><?= View::e((string) $tc['name']) ?></strong>
                        <span class="vf-muted">(<?= View::e((string) $tc['code']) ?>)</span>
                      </span>
                      <strong class="vf-tabular"><?= (int) $tc['count'] ?></strong>
                    </div>
                    <div class="vf-amx-bar-track"><span class="vf-progress-grow" data-vf-style="width:<?= $pct ?>%;background:#0ea5e9;"></span></div>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="vf-amx-stat-box vf-glow-card vf-glow-rose">
            <h3>Najczęstsze powody banów</h3>
            <?php if (empty($analytics['top_reasons'])): ?>
              <p class="vf-muted">Brak danych do wyświetlenia.</p>
            <?php else: ?>
              <?php $maxRs = max(1, (int) ($analytics['top_reasons'][0]['count'] ?? 1)); ?>
              <div class="vf-amx-bar-list">
                <?php foreach ($analytics['top_reasons'] as $tr):
                  $pct = (int) round(((int) $tr['count'] / $maxRs) * 100);
                ?>
                  <a href="/bans?q=<?= urlencode((string) $tr['reason']) ?>" class="vf-amx-bar-item vf-amx-bar-link" title="Filtruj bany po powodzie: <?= View::e((string) $tr['reason']) ?>">
                    <div class="vf-amx-bar-meta">
                      <span class="vf-truncate"><?= View::e((string) $tr['reason']) ?></span>
                      <strong class="vf-tabular"><?= (int) $tr['count'] ?></strong>
                    </div>
                    <div class="vf-amx-bar-track"><span class="vf-progress-grow" data-vf-style="width:<?= $pct ?>%;background:#dc2626;"></span></div>
                  </a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="vf-amx-stat-box vf-glow-card vf-glow-emerald">
            <h3>Podłączone serwery AMXBans (<?= count($connectedServers) ?>)</h3>
            <?php if ($connectedServers === []): ?>
              <p class="vf-muted">Żaden serwer z listy GameQ nie został jeszcze oznaczony jako podłączony do AMXBans (możesz to włączyć w ACP → Lista serwerów lub ACP → AMXBans).</p>
            <?php else: ?>
              <div class="vf-u-s186">
                <?php foreach ($connectedServers as $cs): ?>
                  <div class="vf-amx-srv-stat-row">
                    <div>
                      <div class="vf-u-s313">
                        <span class="vf-srv-status-dot<?= !empty($cs['is_online']) ? ' is-online' : ' is-offline' ?>"></span>
                        <span><?= View::e((string) $cs['name']) ?></span>
                      </div>
                      <div class="vf-u-s74 vf-muted vf-tabular">
                        <code><?= View::e((string) ($cs['host'] . ':' . $cs['port'])) ?></code> · Mapa: <?= View::e((string) ($cs['map_name'] ?: '—')) ?> · <?= (int) ($cs['current_players'] ?? 0) ?>/<?= (int) ($cs['max_players'] ?? 32) ?>
                      </div>
                    </div>
                    <a href="/bans?server=<?= urlencode((string) $cs['name']) ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Bany serwera</a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Modal: Szczegóły bana -->
<div class="vf-modal-backdrop" id="vf-amx-detail-modal" hidden role="dialog" aria-modal="true" aria-labelledby="vf-amx-d-title">
  <div class="vf-modal-card vf-amx-modal">
    <div class="vf-modal-head">
      <div>
        <h3 id="vf-amx-d-title">Szczegóły bana</h3>
        <div class="vf-u-s248 vf-muted" id="vf-amx-d-sub"></div>
      </div>
      <button type="button" class="vf-icon-btn vf-pressable" data-vf-amx-close aria-label="Zamknij">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>
    <div class="vf-amx-detail-grid" id="vf-amx-d-body"></div>
    <div class="vf-u-s314 vf-modal-foot" id="vf-amx-d-foot">
      <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" id="vf-amx-copy-appeal">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>
        <span>Kopiuj wzór odwołania</span>
      </button>
      <a href="<?= View::e($appealForumUrl ?: '#') ?>" id="vf-amx-appeal-link" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable"<?= $appealForumUrl === '' ? ' hidden' : '' ?>>Złóż odwołanie na forum →</a>
    </div>
  </div>
</div>

<?php if ($canManage): ?>
<!-- Modal: Dodaj / Edytuj bana -->
<div class="vf-modal-backdrop" id="vf-amx-form-modal" hidden role="dialog" aria-modal="true" aria-labelledby="vf-amx-f-title">
  <form method="post" action="/bans/add" class="vf-modal-card vf-amx-modal" id="vf-amx-ban-form">
    <input type="hidden" name="_csrf" value="<?= View::e($csrf) ?>">
    <input type="hidden" name="bid" id="vf-amx-f-bid" value="">
    <div class="vf-modal-head">
      <h3 id="vf-amx-f-title">Dodaj nowego bana CS 1.6</h3>
      <button type="button" class="vf-icon-btn vf-pressable" data-vf-amx-close aria-label="Zamknij">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>
    <div class="vf-amx-form-grid">
      <label class="vf-field">
        <span>Nick gracza *</span>
        <input type="text" name="player_nick" id="vf-amx-f-nick" class="vf-input" required placeholder="np. AimBot_PL">
      </label>
      <label class="vf-field">
        <span>Kraj gracza</span>
        <select name="player_country_code" id="vf-amx-f-country" class="vf-select">
          <option value="">Auto (z adresu IP)</option>
          <?php foreach ($countryCatalog as $cCode => $cName): ?>
            <option value="<?= View::e($cCode) ?>"><?= View::e($cName) ?> (<?= View::e($cCode) ?>)</option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="vf-field">
        <span>SteamID</span>
        <input type="text" name="player_id" id="vf-amx-f-steam" class="vf-input" placeholder="STEAM_0:1:12345678">
      </label>
      <label class="vf-field">
        <span>Adres IP gracza</span>
        <input type="text" name="player_ip" id="vf-amx-f-ip" class="vf-input" placeholder="np. 185.24.112.48">
      </label>
      <label class="vf-field">
        <span>Typ bana (AMXBans)</span>
        <select name="ban_type" id="vf-amx-f-type" class="vf-select">
          <option value="S">SteamID (S)</option>
          <option value="SI">SteamID + IP (SI)</option>
        </select>
      </label>
      <label class="vf-field">
        <span>Serwer CS 1.6</span>
        <input type="text" name="server_name" id="vf-amx-f-server" class="vf-input" list="vf-amx-srv-datalist" placeholder="Nazwa serwera CS 1.6">
        <datalist id="vf-amx-srv-datalist">
          <?php foreach ($serverNames as $srv): ?>
            <option value="<?= View::e($srv) ?>">
          <?php endforeach; ?>
        </datalist>
      </label>
      <div class="vf-field vf-amx-col-span-2">
        <span>Powód bana *</span>
        <div class="vf-u-s315 vf-amx-preset-row vf-amx-reason-presets">
          <?php foreach ($reasonPresets as $rp): ?>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-amx-reason-preset="<?= View::e($rp) ?>"><?= View::e($rp) ?></button>
          <?php endforeach; ?>
        </div>
        <input type="text" name="ban_reason" id="vf-amx-f-reason" class="vf-input" required placeholder="np. Czitowanie / Wstaw screeny na forum">
      </div>
      <div class="vf-field vf-amx-col-span-2">
        <span>Czas trwania (minuty, 0 = Permanentny)</span>
        <div class="vf-amx-preset-row">
          <?php foreach ($durationPresets as $p): ?>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-amx-preset="<?= (int) $p['min'] ?>"><?= View::e($p['label']) ?></button>
          <?php endforeach; ?>
        </div>
        <input type="number" name="ban_length" id="vf-amx-f-length" class="vf-u-s316 vf-input" min="0" value="0">
      </div>
    </div>
    <div class="vf-modal-foot">
      <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-amx-close>Anuluj</button>
      <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger vf-btn-glow vf-glow-rose vf-pressable" id="vf-amx-f-submit">Zapisz bana</button>
    </div>
  </form>
</div>
<?php endif; ?>

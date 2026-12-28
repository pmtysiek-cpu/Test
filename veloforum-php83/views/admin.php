<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<div class="vf-u-s4">
  <div>
    <h1 class="vf-u-s5">
      <span class="vf-u-s6 vf-modtpl-head-ico" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></svg>
      </span>
      <span>Panel Administracyjny (ACP)</span>
    </h1>
    <p class="vf-u-s7 vf-muted">Zarządzanie strukturą działów, kontami użytkowników, grupami, reakcjami i widocznością SEO.</p>
  </div>
  <div class="vf-u-s8">
    <?php if (!empty($canAccessModCp) || !empty($isSuperAdmin)): ?>
      <a href="/mod" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
        <span>Panel Moderatora</span>
      </a>
    <?php endif; ?>
    <?php if (!empty($isSuperAdmin)): ?>
      <a href="/migrate" class="vf-btn vf-btn-sm vf-pressable">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
        <span>Migrator IC5</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($flash)): ?>
  <div class="vf-alert-success">
    <?= View::e($flash) ?>
  </div>
<?php endif; ?>

<?php
$navMenuList = is_array($navMenuItems ?? null) ? $navMenuItems : [];
$enabledNavCount = count(array_filter($navMenuList, static fn (array $m): bool => !empty($m['enabled'])));
$activeChallengesCount = count(array_filter($dailyChallenges ?? [], static fn (array $c): bool => (int) ($c['is_active'] ?? 1) === 1));
$completedDonationsCount = $tab === 'donations'
  ? count(array_filter($donationsList ?? [], static fn (array $d): bool => (string) ($d['status'] ?? '') === 'completed'))
  : (int) ($donationSummary['count'] ?? 0);
$customEmojisCount = (int) ($customEmojisTotal ?? count($customEmojiList ?? []));
$tabCounts = [
  'overview'      => $tab === 'overview' ? count($migrationLogs) : null,
  'forums'        => (int) ($stats['forums'] ?? count($forums)),
  'members'       => (int) $stats['members'],
  'groups'        => count($groups),
  'group_legend'  => count(array_filter($groups, static fn (array $g): bool => (int) ($g['show_in_legend'] ?? 1) === 1)),
  'menu'          => in_array($tab, ['menu', 'overview'], true) ? $enabledNavCount : null,
  'servers'       => in_array($tab, ['servers', 'amxbans', 'overview'], true) ? count($gameServers ?? []) : null,
  'donations'     => in_array($tab, ['donations', 'overview'], true) ? $completedDonationsCount : null,
  'staff_contact' => in_array($tab, ['staff_contact', 'overview'], true) ? count($staffContactItems ?? []) : null,
  'achievements'  => $tab === 'achievements' ? count($achievements ?? []) : null,
  'challenges'    => in_array($tab, ['challenges', 'overview'], true) ? count($dailyChallenges ?? []) : null,
  'reactions'     => $tab === 'reactions' ? count($reactionDefs) : null,
  'emojis'        => in_array($tab, ['emojis', 'overview'], true) ? $customEmojisCount : null,
  'mod_templates' => $tab === 'mod_templates' ? count($modTemplates ?? []) : null,
  'amxbans'       => $tab === 'amxbans' ? (int) ($amxBansStats['total'] ?? 0) : null,
  'customize'     => $tab === 'customize' ? (count($announcements ?? []) + count($prefixes ?? []) + count($profileFields ?? [])) : null,
  'chat'          => $tab === 'chat' ? (int) ($chatStats['messages'] ?? 0) : null,
  'security'      => $tab === 'security' ? count($securityIpBans ?? []) : null,
  'settings'      => null,
];
$allowedModsList = is_array($allowedAcpModules ?? null) ? $allowedAcpModules : array_keys($tabCounts);
$allTabGroups = [
  'Struktura' => [
    'overview' => ['label' => 'Przegląd i Logi', 'kw' => 'dashboard statystyki start logi'],
    'forums'   => ['label' => 'Działy i Podkategorie', 'kw' => 'kategorie forum drzewko uprawnienia'],
    'members'  => ['label' => 'Użytkownicy', 'kw' => 'konta bany ostrzeżenia'],
    'groups'       => ['label' => 'Grupy, Role i Uprawnienia', 'kw' => 'role rangi kolory rbac uprawnienia moduly acp czat notatki dostep'],
    'group_legend' => ['label' => 'Legenda grup', 'kw' => 'legenda kolejność pozycja grupy podgrupy sortowanie widoczność'],
  ],
  'Społeczność i Moduły' => [
    'mod_templates' => ['label' => 'Szablony moderacyjne', 'kw' => 'moderacja szablony odpowiedzi edytor dzialy grupy akcje zamknij przenies'],
    'amxbans'       => ['label' => 'AMXBans CS 1.6', 'kw' => 'amxbans bany cs 1.6 counter strike amxmodx admini mysql ub'],
    'servers'       => ['label' => 'Serwery (GameQ)', 'kw' => 'cs2 minecraft fivem rust gameq ip'],
    'donations'     => ['label' => 'Dotacje i PayPal', 'kw' => 'paypal wpłaty cel wsparcie'],
    'staff_contact' => ['label' => 'Kontakt z administracją', 'kw' => 'kontakt administracja ekipa opiekun discord steam email panel boczny'],
    'chat'          => ['label' => 'Czat na żywo', 'kw' => 'shoutbox wiadomości blokady'],
    'reactions'     => ['label' => 'Reakcje', 'kw' => 'lajki reputacja'],
    'emojis'        => ['label' => 'Własne Emoji', 'kw' => 'emotki naklejki'],
    'challenges'    => ['label' => 'Wyzwania codzienne', 'kw' => 'zadania cele'],
    'achievements'  => ['label' => 'Osiągnięcia i Nagrody', 'kw' => 'odznaki trofea'],
  ],
  'Wygląd i System' => [
    'menu'      => ['label' => 'Menu (Desktop + Mobile)', 'kw' => 'nawigacja linki pasek dolny'],
    'customize' => ['label' => 'Wygląd i Moduły', 'kw' => 'motyw kolory widżety css'],
    'security'  => ['label' => 'Podgląd IP i bezpieczeństwo', 'kw' => 'ip bany bezpieczeństwo multikonta logi audyt włamania'],
    'settings'  => ['label' => 'Ustawienia i SEO', 'kw' => 'seo metatagi konserwacja'],
  ],
];
$tabGroups = [];
foreach ($allTabGroups as $gLabel => $gItems) {
  $filtered = [];
  foreach ($gItems as $k => $meta) {
    if (in_array($k, $allowedModsList, true)) {
      $filtered[$k] = $meta;
    }
  }
  if ($filtered !== []) {
    $tabGroups[$gLabel] = $filtered;
  }
}
$onlineGameServersCount = count(array_filter($gameServers ?? [], static fn (array $gs): bool => !empty($gs['is_active']) && !empty($gs['is_online'])));
$enabledGameServersCount = count(array_filter($gameServers ?? [], static fn (array $gs): bool => !empty($gs['is_active'])));
?>

<div class="vf-acp-shell">
  <div class="vf-acp-mobile-select-wrap">
    <label for="vf-acp-mobile-select" class="vf-u-s9 vf-muted">Szybki wybór sekcji ACP</label>
    <select id="vf-acp-mobile-select" class="vf-input vf-acp-mobile-select" data-vf-acp-mobile-select aria-label="Przejdź do sekcji ACP">
      <?php foreach ($tabGroups as $groupLabel => $groupItems): ?>
        <optgroup label="<?= View::e($groupLabel) ?>">
          <?php foreach ($groupItems as $key => $meta): ?>
            <option value="/admin?tab=<?= $key ?>"<?= $tab === $key ? ' selected' : '' ?>>
              <?= View::e($meta['label']) ?><?= ($tabCounts[$key] ?? null) !== null ? ' (' . (int) $tabCounts[$key] . ')' : '' ?>
            </option>
          <?php endforeach; ?>
        </optgroup>
      <?php endforeach; ?>
    </select>
  </div>
  <nav class="vf-acp-nav" aria-label="Nawigacja ACP" data-vf-acp-nav>
    <div class="vf-acp-nav-search-wrap">
      <input
        type="search"
        class="vf-input vf-acp-nav-search"
        data-vf-acp-nav-search
        placeholder="Szukaj sekcji (/)..."
        aria-label="Szukaj sekcji ACP"
        autocomplete="off"
      >
    </div>
    <?php
      $acpNavIcons = [
        'overview'      => 'fa-solid fa-gauge-high',
        'forums'        => 'fa-solid fa-folder-tree',
        'members'       => 'fa-solid fa-users',
        'groups'        => 'fa-solid fa-user-shield',
        'group_legend'  => 'fa-solid fa-tags',
        'mod_templates' => 'fa-solid fa-file-signature',
        'amxbans'       => 'fa-solid fa-gavel',
        'servers'       => 'fa-solid fa-server',
        'donations'     => 'fa-solid fa-hand-holding-heart',
        'staff_contact' => 'fa-solid fa-headset',
        'chat'          => 'fa-solid fa-comments',
        'reactions'     => 'fa-solid fa-heart',
        'emojis'        => 'fa-solid fa-face-smile',
        'challenges'    => 'fa-solid fa-bolt',
        'achievements'  => 'fa-solid fa-trophy',
        'menu'          => 'fa-solid fa-bars',
        'customize'     => 'fa-solid fa-palette',
        'security'      => 'fa-solid fa-shield-halved',
        'settings'      => 'fa-solid fa-sliders',
      ];
    ?>
    <?php foreach ($tabGroups as $groupLabel => $groupItems): ?>
      <div class="vf-acp-nav-group" data-vf-acp-nav-group>
        <div class="vf-acp-nav-group-label"><?= View::e($groupLabel) ?></div>
        <?php foreach ($groupItems as $key => $meta): ?>
          <a
            href="/admin?tab=<?= $key ?>"
            class="vf-acp-nav-link<?= $tab === $key ? ' is-active' : '' ?>"
            data-vf-acp-nav-item="<?= View::e(mb_strtolower($meta['label'] . ' ' . $groupLabel . ' ' . $meta['kw'])) ?>"
          >
            <span class="vf-acp-nav-main">
              <span class="vf-acp-nav-ico" aria-hidden="true">
                <i class="<?= View::e($acpNavIcons[$key] ?? 'fa-solid fa-circle-dot') ?>"></i>
              </span>
              <span class="vf-acp-nav-txt"><?= View::e($meta['label']) ?></span>
            </span>
            <?php if (($tabCounts[$key] ?? null) !== null): ?>
              <span class="vf-acp-nav-count vf-u-s10 vf-muted"><?= (int) $tabCounts[$key] ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
    <div class="vf-muted vf-acp-nav-empty" data-vf-acp-nav-empty hidden>Brak pasujących sekcji.</div>
  </nav>

  <div class="vf-u-s1">
    <?php if ($tab === 'overview'): ?>
      <div class="vf-kpi-grid vf-acp-kpi-grid">
        <a href="/admin?tab=members" class="vf-kpi-card vf-acp-kpi-card vf-surface-card vf-glow-card vf-pressable" data-vf-style="--vf-glow-rgb:37,99,235;">
          <div class="vf-acp-kpi-top">
            <span class="vf-acp-kpi-icon is-blue" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            <span class="vf-acp-kpi-arrow" aria-hidden="true">→</span>
          </div>
          <span class="vf-acp-kpi-label">Użytkownicy</span>
          <strong class="vf-acp-kpi-val"><?= number_format((int) $stats['members'], 0, ',', ' ') ?></strong>
        </a>
        <a href="/admin?tab=forums" class="vf-kpi-card vf-acp-kpi-card vf-surface-card vf-glow-card vf-pressable" data-vf-style="--vf-glow-rgb:99,102,241;">
          <div class="vf-acp-kpi-top">
            <span class="vf-acp-kpi-icon is-indigo" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
            </span>
            <span class="vf-acp-kpi-arrow" aria-hidden="true">→</span>
          </div>
          <span class="vf-acp-kpi-label">Działy</span>
          <strong class="vf-acp-kpi-val"><?= number_format((int) $stats['forums'], 0, ',', ' ') ?></strong>
        </a>
        <div class="vf-kpi-card vf-acp-kpi-card vf-surface-card vf-glow-card" data-vf-style="--vf-glow-rgb:16,185,129;">
          <div class="vf-acp-kpi-top">
            <span class="vf-acp-kpi-icon is-emerald" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
          </div>
          <span class="vf-acp-kpi-label">Tematy</span>
          <strong class="vf-acp-kpi-val"><?= number_format((int) $stats['topics'], 0, ',', ' ') ?></strong>
        </div>
        <div class="vf-kpi-card vf-acp-kpi-card vf-surface-card vf-glow-card" data-vf-style="--vf-glow-rgb:14,165,233;">
          <div class="vf-acp-kpi-top">
            <span class="vf-acp-kpi-icon is-sky" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 6.1H3"/><path d="M21 12.1H3"/><path d="M15.1 18H3"/></svg>
            </span>
          </div>
          <span class="vf-acp-kpi-label">Posty</span>
          <strong class="vf-acp-kpi-val"><?= number_format((int) $stats['posts'], 0, ',', ' ') ?></strong>
        </div>
        <a href="/admin?tab=reactions" class="vf-kpi-card vf-acp-kpi-card vf-surface-card vf-glow-card vf-pressable" data-vf-style="--vf-glow-rgb:245,158,11;">
          <div class="vf-acp-kpi-top">
            <span class="vf-acp-kpi-icon is-amber" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            </span>
            <span class="vf-acp-kpi-arrow" aria-hidden="true">→</span>
          </div>
          <span class="vf-acp-kpi-label">Reakcje</span>
          <strong class="vf-acp-kpi-val"><?= number_format((int) $stats['reactions'], 0, ',', ' ') ?></strong>
        </a>
        <a href="/admin?tab=members&filter=banned" class="vf-kpi-card vf-acp-kpi-card vf-surface-card vf-glow-card vf-pressable" data-vf-style="--vf-glow-rgb:225,29,72;">
          <div class="vf-acp-kpi-top">
            <span class="vf-acp-kpi-icon is-rose" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>
            </span>
            <span class="vf-acp-kpi-arrow" aria-hidden="true">→</span>
          </div>
          <span class="vf-acp-kpi-label">Zbanowani</span>
          <strong class="vf-acp-kpi-val<?= (int) $stats['banned'] > 0 ? ' vf-status-danger' : '' ?>"><?= number_format((int) $stats['banned'], 0, ',', ' ') ?></strong>
        </a>
      </div>

      <section class="vf-card vf-surface-card vf-acp-shortcuts-card">
        <div class="vf-u-s12 vf-card-head">
          <span class="vf-acp-head-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            <span>Szybkie skróty administracyjne</span>
          </span>
          <span class="vf-u-s3 vf-muted">Najczęstsze operacje ACP</span>
        </div>
        <div class="vf-acp-shortcuts-grid">
          <a href="/admin?tab=customize" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Studio Wyglądu i Presetów</a>
          <a href="/admin?tab=forums" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Drzewo działów i uprawnienia</a>
          <a href="/admin?tab=groups" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Grupy i role RBAC</a>
          <a href="/admin?tab=members" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Użytkownicy i bany</a>
          <a href="/admin?tab=mod_templates" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Szablony moderacyjne</a>
          <a href="/admin?tab=security" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Logi bezpieczeństwa i IP</a>
          <a href="/admin?tab=menu" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Menu nawigacji</a>
          <a href="/admin?tab=settings" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">SEO i ustawienia</a>
          <a href="/sitemap.xml" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">sitemap.xml</a>
          <form method="post" action="/admin/maintenance/recount" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Przelicz liczniki forum</button>
          </form>
        </div>
      </section>

      <div class="vf-acp-overview-bento">
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s12 vf-card-head">
            <span class="vf-acp-head-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
              <span>Diagnostyka modułów</span>
            </span>
            <span class="vf-u-s3 vf-muted">Stan funkcji</span>
          </div>
          <div class="vf-diag-grid vf-acp-diag-grid">
            <a href="/admin?tab=menu" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:37,99,235;">
              <span class="vf-muted">Menu nawigacji</span>
              <strong><?= $enabledNavCount ?> / <?= count($navMenuList) ?> aktywnych</strong>
            </a>
            <a href="/admin?tab=emojis" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:236,72,153;">
              <span class="vf-muted">Biblioteka emoji</span>
              <strong>180 std + <?= $customEmojisCount ?> własnych</strong>
            </a>
            <a href="/admin?tab=challenges" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:245,158,11;">
              <span class="vf-muted">Wyzwania codzienne</span>
              <strong><?= $activeChallengesCount ?> aktywnych</strong>
            </a>
            <a href="/admin?tab=servers" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:16,185,129;">
              <span class="vf-muted">Serwery GameQ</span>
              <strong class="<?= $onlineGameServersCount > 0 ? 'vf-status-ok' : '' ?>"><?= $onlineGameServersCount ?> / <?= $enabledGameServersCount ?> online</strong>
            </a>
            <a href="/admin?tab=donations" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:99,102,241;">
              <span class="vf-muted">Dotacje PayPal</span>
              <strong><?= $completedDonationsCount ?> wpłat · <?= number_format((float) ($donationSummary['total_all_time'] ?? 0), 0, ',', ' ') ?> PLN</strong>
            </a>
            <a href="/admin?tab=customize" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:14,165,233;">
              <span class="vf-muted">Motyw i Custom CSS</span>
              <strong><?= View::e(strtoupper((string) ($settings['accent_color'] ?? 'blue'))) ?> · <?= trim((string) ($settings['custom_css'] ?? '')) !== '' ? 'CSS aktywny' : 'Domyślny' ?></strong>
            </a>
            <a href="/admin?tab=settings" class="vf-diag-cell vf-glow-card" data-vf-style="--vf-glow-rgb:16,185,129;">
              <span class="vf-muted">Tryb konserwacji</span>
              <strong class="<?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'vf-status-danger' : 'vf-status-ok' ?>"><?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'Włączony' : 'Forum online' ?></strong>
            </a>
          </div>
        </section>

        <?php
          $bdItems = [
            ['label' => 'Posty w tematach', 'val' => (int) ($stats['posts'] ?? 0), 'color' => 'var(--accent)'],
            ['label' => 'Wątki dyskusyjne', 'val' => (int) ($stats['topics'] ?? 0), 'color' => '#10b981'],
            ['label' => 'Reakcje społeczności', 'val' => (int) ($stats['reactions'] ?? 0), 'color' => '#f59e0b'],
            ['label' => 'Zarejestrowani użytkownicy', 'val' => (int) ($stats['members'] ?? 0), 'color' => '#6366f1'],
            ['label' => 'Własne emoji (SVG)', 'val' => $customEmojisCount, 'color' => '#ec4899'],
          ];
          $bdMax = max(1, ...array_map(static fn (array $r): int => $r['val'], $bdItems));
        ?>
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s12 vf-card-head">
            <span class="vf-acp-head-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/></svg>
              <span>Rozkład aktywności forum</span>
            </span>
            <a href="/admin?tab=mod_templates" class="vf-u-s15 vf-muted">Szablony moderacji →</a>
          </div>
          <div class="vf-acp-breakdown-grid">
            <?php foreach ($bdItems as $bdi): ?>
              <?php
                $bdPct = min(100, max(3, (int) round(($bdi['val'] / $bdMax) * 100)));
              ?>
              <div class="vf-acp-breakdown-row">
                <div class="vf-acp-breakdown-head">
                  <span class="vf-acp-breakdown-label">
                    <span class="vf-acp-breakdown-dot" data-vf-style="background:<?= View::e($bdi['color']) ?>;"></span>
                    <?= View::e($bdi['label']) ?>
                  </span>
                  <strong class="vf-acp-breakdown-num"><?= number_format($bdi['val'], 0, ',', ' ') ?></strong>
                </div>
                <div class="vf-acp-breakdown-track" aria-hidden="true">
                  <div class="vf-acp-breakdown-fill" data-vf-style="width:<?= $bdPct ?>%;background:<?= View::e($bdi['color']) ?>;"></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      </div>

      <?php
        $hs = $healthStats ?? ['files' => 0, 'total_bytes' => 0, 'active_presence' => 0, 'open_reports' => 0];
        $hsBytes = (int) ($hs['total_bytes'] ?? 0);
        $hsSize = $hsBytes >= 1048576 ? number_format($hsBytes / 1048576, 1, ',', ' ') . ' MB' : max(0, (int) round($hsBytes / 1024)) . ' KB';
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-u-s12 vf-card-head">
          <span class="vf-acp-head-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
            <span>Zdrowie systemu i konserwacja</span>
          </span>
          <span class="vf-acp-env-tag">PHP <?= View::e(PHP_VERSION) ?></span>
        </div>
        <div class="vf-u-s16">
          <div class="vf-health-grid">
            <div class="vf-subbox vf-acp-health-box vf-glow-card" data-vf-style="--vf-glow-rgb:37,99,235;">
              <div class="vf-acp-health-label">Pliki w /uploads</div>
              <strong class="vf-acp-health-val"><?= number_format((int) ($hs['files'] ?? 0), 0, ',', ' ') ?> <span class="vf-u-s19 vf-muted">(<?= View::e($hsSize) ?>)</span></strong>
            </div>
            <div class="vf-subbox vf-acp-health-box vf-glow-card" data-vf-style="--vf-glow-rgb:16,185,129;">
              <div class="vf-acp-health-label">Aktywne sesje (20 min)</div>
              <strong class="vf-acp-health-val"><?= number_format((int) ($hs['active_presence'] ?? 0), 0, ',', ' ') ?></strong>
            </div>
            <div class="vf-subbox vf-acp-health-box vf-glow-card" data-vf-style="--vf-glow-rgb:245,158,11;">
              <div class="vf-acp-health-label">Otwarte zgłoszenia</div>
              <strong class="vf-acp-health-val <?= (int) ($hs['open_reports'] ?? 0) > 0 ? 'vf-status-danger' : 'vf-status-ok' ?>"><?= (int) ($hs['open_reports'] ?? 0) ?></strong>
            </div>
          </div>
          <div class="vf-u-s20">
            <form method="post" action="/admin/maintenance/prune-presence" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Wyczyść wygasłe sesje obecności</button>
            </form>
            <a href="/admin/maintenance/export-json" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Eksportuj strukturę forum (JSON)</a>
          </div>
          <div class="vf-u-s21">
            <div class="vf-u-s22 vf-muted">Podgląd dedykowanych stron błędów HTTP</div>
            <div class="vf-u-s8">
              <a href="/admin/error-preview?code=403" class="vf-btn vf-btn-sm vf-btn-secondary">403 Brak uprawnień</a>
              <a href="/admin/error-preview?code=404" class="vf-btn vf-btn-sm vf-btn-secondary">404 Nie znaleziono</a>
              <a href="/admin/error-preview?code=429" class="vf-btn vf-btn-sm vf-btn-secondary">429 Zbyt wiele żądań</a>
              <a href="/admin/error-preview?code=500" class="vf-btn vf-btn-sm vf-btn-secondary">500 Błąd serwera</a>
              <a href="/admin/error-preview?code=503" class="vf-btn vf-btn-sm vf-btn-secondary">503 Konserwacja</a>
            </div>
          </div>
        </div>
      </section>

      <section class="vf-card vf-surface-card vf-acp-logs-card">
        <div class="vf-u-s12 vf-card-head">
          <span class="vf-acp-head-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/></svg>
            <span>Logi migracji i zdarzeń systemu</span>
          </span>
          <a href="/admin?tab=security" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Dziennik bezpieczeństwa →</a>
        </div>
        <?php if (empty($migrationLogs)): ?>
          <div class="vf-acp-log-empty">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            <span>Brak zapisanych logów migracji (vf_migration_logs). Uruchom Migrator IC5, aby zaimportować dane.</span>
          </div>
        <?php else: ?>
          <div class="vf-table-wrap">
            <table class="vf-table vf-acp-log-table">
              <thead>
                <tr>
                  <th>Silnik źródłowy</th>
                  <th>Status</th>
                  <th>Zaimportowane dane</th>
                  <th>Data wykonania</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($migrationLogs as $log): ?>
                  <?php
                    $stRaw = strtolower(trim((string) ($log['status'] ?? 'completed')));
                    $stTone = str_contains($stRaw, 'fail') || str_contains($stRaw, 'err')
                      ? 'is-danger'
                      : (str_contains($stRaw, 'warn') || str_contains($stRaw, 'part') ? 'is-warn' : 'is-ok');
                  ?>
                  <tr>
                    <td><strong><?= View::e((string) $log['source_engine']) ?></strong></td>
                    <td><span class="vf-acp-log-pill <?= $stTone ?>"><?= View::e((string) $log['status']) ?></span></td>
                    <td>
                      <div class="vf-acp-log-metrics">
                        <span>Działy: <strong><?= (int) $log['forums_migrated'] ?></strong></span>
                        <span>Tematy: <strong><?= (int) $log['topics_migrated'] ?></strong></span>
                        <span>Posty: <strong><?= (int) $log['posts_migrated'] ?></strong></span>
                        <span>Reakcje: <strong><?= (int) ($log['reactions_migrated'] ?? 0) ?></strong></span>
                        <span>Uprawnienia: <strong><?= (int) ($log['permissions_migrated'] ?? 0) ?></strong></span>
                      </div>
                    </td>
                    <td class="vf-muted vf-acp-log-time"><?= date('d.m.Y H:i', (int) $log['executed_at']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'forums'): ?>
      <?php if (!empty($editingForum)): ?>
        <?php $efid = (int) $editingForum['id']; ?>
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s23 vf-card-head">
            <span>Zaawansowana edycja działu / kategorii (IC5): <?= View::e($editingForum['name']) ?> (#<?= $efid ?>)</span>
            <a href="/admin?tab=forums" class="vf-muted">← Wróć do drzewa działów</a>
          </div>
          <form method="post" action="/admin/forums/save" class="vf-u-s24">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= $efid ?>">
            <label>Nazwa działu / kategorii
              <input type="text" name="name" class="vf-input" value="<?= View::e($editingForum['name']) ?>" required>
            </label>
            <label>Dział nadrzędny (przenoszenie w drzewie)
              <select name="parent_id" class="vf-input">
                <option value="0">— Kategoria główna —</option>
                <?php foreach ($forums as $pf): ?>
                  <?php if ((int) $pf['id'] !== $efid): ?>
                    <option value="<?= (int) $pf['id'] ?>" <?= (int) ($editingForum['parent_id'] ?? 0) === (int) $pf['id'] ? 'selected' : '' ?>>
                      <?= str_repeat('— ', (int) $pf['depth']) . View::e($pf['name']) ?>
                    </option>
                  <?php endif; ?>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Typ węzła
              <select name="is_category" class="vf-input">
                <option value="0" <?= (int) $editingForum['is_category'] === 0 ? 'selected' : '' ?>>Dział / Podkategoria (z tematami)</option>
                <option value="1" <?= (int) $editingForum['is_category'] === 1 ? 'selected' : '' ?>>Kategoria (tylko kontener)</option>
              </select>
            </label>
            <label>Kolejność wyświetlania
              <input type="number" name="position" class="vf-input" value="<?= (int) $editingForum['position'] ?>">
            </label>
            <label class="vf-u-s25">Przekierowanie URL (opcjonalnie, forum typu link zewnętrzny)
              <input type="url" name="redirect_url" class="vf-input" value="<?= View::e($editingForum['redirect_url'] ?? '') ?>" placeholder="https://...">
            </label>
            <label class="vf-u-s25">Opis działu
              <input type="text" name="description" class="vf-input" value="<?= View::e($editingForum['description'] ?? '') ?>">
            </label>
            <label>Tytuł SEO (opcjonalnie)
              <input type="text" name="seo_title" class="vf-input" value="<?= View::e($editingForum['seo_title'] ?? '') ?>">
            </label>
            <label>Opis meta SEO (opcjonalnie)
              <input type="text" name="seo_description" class="vf-input" value="<?= View::e($editingForum['seo_description'] ?? '') ?>">
            </label>
            <div class="vf-u-s26 vf-subbox">
              <label class="vf-muted">
                <input type="hidden" name="is_locked" value="0">
                <input type="checkbox" name="is_locked" value="1" <?= (int) ($editingForum['is_locked'] ?? 0) === 1 ? 'checked' : '' ?>>
                Dział zamknięty (tylko odczyt)
              </label>
              <label class="vf-muted">
                <input type="hidden" name="allow_polls" value="0">
                <input type="checkbox" name="allow_polls" value="1" <?= (int) ($editingForum['allow_polls'] ?? 1) === 1 ? 'checked' : '' ?>>
                Zezwalaj na ankiety
              </label>
              <label class="vf-muted">
                <input type="hidden" name="allow_best_answer" value="0">
                <input type="checkbox" name="allow_best_answer" value="1" <?= (int) ($editingForum['allow_best_answer'] ?? 1) === 1 ? 'checked' : '' ?>>
                Tryb Q&amp;A (Najlepsza odpowiedź)
              </label>
              <label class="vf-muted">
                <input type="hidden" name="require_approval" value="0">
                <input type="checkbox" name="require_approval" value="1" <?= (int) ($editingForum['require_approval'] ?? 0) === 1 ? 'checked' : '' ?>>
                Kolejka akceptacji nowych postów
              </label>
            </div>
            <div class="vf-u-s25">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz ustawienia działu</button>
            </div>
          </form>

          <div class="vf-card-head">Macierz uprawnień grup i delegacja moderacji kategorii (IC5)</div>
          <form method="post" action="/admin/forums/permissions" class="vf-u-s27">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="forum_id" value="<?= $efid ?>">
            <p class="vf-u-s14 vf-muted">
              Zaznaczenie <strong>Moderacja kategorii</strong> dla wybranej grupy odblokowuje jej członkom Panel Moderatora (ModCP) oraz moderację liniową wyłącznie dla tej kategorii i jej poddziałów.
            </p>
            <div class="vf-perm-matrix-bar" data-vf-perm-matrix-wrap>
              <span class="vf-u-s28 vf-muted">Kliknij nazwę kolumny lub wiersza, aby zaznaczyć / odznaczyć wszystkie pola naraz.</span>
              <div class="vf-u-s29">
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-perm-table-all>Zaznacz wszystko</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-perm-table-none>Odznacz wszystko</button>
              </div>
            </div>
            <div class="vf-u-s30">
              <table class="vf-u-s31 vf-perm-matrix-table" data-vf-perm-matrix>
                <thead>
                  <tr class="vf-u-s32">
                    <th class="vf-u-s33">Grupa użytkowników</th>
                    <th class="vf-u-s34"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_view" title="Kliknij, aby zaznaczyć lub odznaczyć całą kolumnę">Widzi dział</button></th>
                    <th class="vf-u-s34"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_read" title="Kliknij, aby zaznaczyć lub odznaczyć całą kolumnę">Czyta tematy</button></th>
                    <th class="vf-u-s34"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_create_topic" title="Kliknij, aby zaznaczyć lub odznaczyć całą kolumnę">Tworzy tematy</button></th>
                    <th class="vf-u-s34"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_reply" title="Kliknij, aby zaznaczyć lub odznaczyć całą kolumnę">Odpowiada</button></th>
                    <th class="vf-u-s34"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_moderate" title="Kliknij, aby zaznaczyć lub odznaczyć całą kolumnę">Moderacja kategorii</button></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($groups as $g): ?>
                    <?php
                      $gid = (int) $g['id'];
                      $row = $permissionsMatrix[$efid][$gid] ?? null;
                      $gStaff = (int) $g['is_admin'] === 1 || (int) $g['is_moderator'] === 1;
                      $gPost = (int) $g['can_post'] === 1;
                      $cView = $row ? (int) $row['can_view'] === 1 : true;
                      $cRead = $row ? (int) $row['can_read'] === 1 : true;
                      $cTopic = $row ? (int) $row['can_create_topic'] === 1 : $gPost;
                      $cReply = $row ? (int) $row['can_reply'] === 1 : $gPost;
                      $cMod = $row ? (int) $row['can_moderate'] === 1 : $gStaff;
                    ?>
                    <tr data-vf-perm-tr class="vf-u-s35">
                      <td class="vf-u-s33">
                        <button type="button" class="vf-perm-row-btn" data-vf-perm-row title="Kliknij, aby zaznaczyć lub odznaczyć cały wiersz" data-vf-style="color:<?= View::e($g['color_hex']) ?>;">
                          <?= View::e($g['name']) ?>
                        </button>
                      </td>
                      <td class="vf-u-s36">
                        <input type="checkbox" data-vf-perm-key="can_view" name="perms[<?= $gid ?>][can_view]" value="1" <?= $cView ? 'checked' : '' ?>>
                      </td>
                      <td class="vf-u-s36">
                        <input type="checkbox" data-vf-perm-key="can_read" name="perms[<?= $gid ?>][can_read]" value="1" <?= $cRead ? 'checked' : '' ?>>
                      </td>
                      <td class="vf-u-s36">
                        <input type="checkbox" data-vf-perm-key="can_create_topic" name="perms[<?= $gid ?>][can_create_topic]" value="1" <?= $cTopic ? 'checked' : '' ?>>
                      </td>
                      <td class="vf-u-s36">
                        <input type="checkbox" data-vf-perm-key="can_reply" name="perms[<?= $gid ?>][can_reply]" value="1" <?= $cReply ? 'checked' : '' ?>>
                      </td>
                      <td class="vf-u-s36">
                        <input type="checkbox" data-vf-perm-key="can_moderate" name="perms[<?= $gid ?>][can_moderate]" value="1" <?= $cMod ? 'checked' : '' ?>>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
            <label class="vf-u-s37 vf-muted">
              <input type="hidden" name="cascade_children" value="0">
              <input type="checkbox" name="cascade_children" value="1" checked>
              Zastosuj uprawnienia kaskadowo również do wszystkich podkategorii i poddziałów
            </label>
            <div>
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz macierz uprawnień</button>
            </div>
          </form>
        </section>
      <?php endif; ?>

      <?php
        $groupsById = [];
        foreach ($groups as $gItem) {
          $groupsById[(int) $gItem['id']] = $gItem;
        }
        $childCountByParent = [];
        $siblingsByParent = [];
        foreach ($forums as $fCountRow) {
          $pidKey = (int) ($fCountRow['parent_id'] ?? 0);
          $siblingsByParent[$pidKey][] = (int) $fCountRow['id'];
          if ($pidKey > 0) {
            $childCountByParent[$pidKey] = ($childCountByParent[$pidKey] ?? 0) + 1;
          }
        }
        $forumsCompactJson = [];
        $catTotalCount = 0;
        foreach ($forums as $fj) {
          $isCatItem = (int) ($fj['is_category'] ?? 0) === 1;
          if ($isCatItem) {
            $catTotalCount++;
          }
          $forumsCompactJson[] = [
            'id'        => (int) $fj['id'],
            'parent_id' => (int) ($fj['parent_id'] ?? 0),
            'name'      => (string) ($fj['name'] ?? ''),
            'depth'     => (int) ($fj['depth'] ?? 0),
            'is_cat'    => $isCatItem,
            'topics'    => (int) ($fj['topics_count'] ?? 0),
            'path'      => (string) ($fj['materialized_path'] ?? ('/' . (int) $fj['id'] . '/')),
          ];
        }
        $csrfTok = Csrf::token();
      ?>

      <section class="vf-card vf-surface-card vf-acp-forums-card">
        <div class="vf-card-head vf-acp-forums-toolbar">
          <div class="vf-acp-forums-toolbar-left">
            <span class="vf-acp-forums-heading">Drzewo działów i kategorii</span>
            <span class="vf-muted vf-acp-forums-summary"><?= count($forums) ?> łącznie · <?= $catTotalCount ?> kat.</span>
          </div>
          <div class="vf-acp-forums-toolbar-right">
            <div class="vf-acp-search-wrap">
              <svg class="vf-acp-search-ico" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
              <input type="search" class="vf-input vf-acp-search-input" data-vf-filter-input="acp-forums" placeholder="Szukaj działu lub #ID...">
            </div>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-forums-toggle-all title="Zwiń lub rozwiń wszystkie kategorie">
              Zwiń kategorie
            </button>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-forum-create-toggle aria-expanded="false">
              + Nowy dział
            </button>
          </div>
        </div>

        <div class="vf-acp-forum-create-drawer" id="vf-acp-forum-create-drawer" hidden>
          <div class="vf-acp-drawer-head">
            <strong>Dodaj nową kategorię, dział lub poddział</strong>
            <button type="button" class="vf-icon-btn" data-vf-forum-create-toggle aria-label="Zamknij formularz"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
          </div>
          <form method="post" action="/admin/forums/save" class="vf-acp-forum-create-form">
            <input type="hidden" name="_csrf" value="<?= View::e($csrfTok) ?>">
            <label>Nazwa
              <input type="text" name="name" class="vf-input" placeholder="np. Propozycje zmian" required>
            </label>
            <label>Dział nadrzędny
              <select name="parent_id" class="vf-input">
                <option value="0">— Kategoria / poziom główny —</option>
                <?php foreach ($forums as $fOpt): ?>
                  <option value="<?= (int) $fOpt['id'] ?>"><?= str_repeat('— ', (int) $fOpt['depth']) . View::e($fOpt['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Typ węzła
              <select name="is_category" class="vf-input">
                <option value="0" data-icon="forum">Dział / Poddział (z tematami)</option>
                <option value="1" data-icon="folder">Kategoria (tylko kontener)</option>
              </select>
            </label>
            <label>Kolejność
              <input type="number" name="position" class="vf-input" value="1">
            </label>
            <label class="vf-span-2">Opis działu
              <input type="text" name="description" class="vf-input" placeholder="Krótki opis wyświetlany pod nazwą działu...">
            </label>
            <label class="vf-span-2">Przekierowanie URL (opcjonalnie)
              <input type="url" name="redirect_url" class="vf-input" placeholder="https://...">
            </label>
            <div class="vf-u-s38 vf-subbox vf-span-full">
              <label class="vf-u-s39 vf-muted"><input type="hidden" name="is_locked" value="0"><input type="checkbox" name="is_locked" value="1"> Zamknięty</label>
              <label class="vf-u-s39 vf-muted"><input type="hidden" name="allow_polls" value="0"><input type="checkbox" name="allow_polls" value="1" checked> Ankiety</label>
              <label class="vf-u-s39 vf-muted"><input type="hidden" name="allow_best_answer" value="0"><input type="checkbox" name="allow_best_answer" value="1" checked> Tryb Q&amp;A</label>
              <label class="vf-u-s39 vf-muted"><input type="hidden" name="require_approval" value="0"><input type="checkbox" name="require_approval" value="1"> Akceptacja postów</label>
            </div>
            <div class="vf-u-s40 vf-span-full">
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-forum-create-toggle>Anuluj</button>
              <button type="submit" class="vf-btn vf-btn-sm">Utwórz dział</button>
            </div>
          </form>
        </div>

        <div class="vf-acp-tree" data-vf-filter-list="acp-forums">
        <?php foreach ($forums as $f): ?>
          <?php
            $fid = (int) $f['id'];
            $fParentId = (int) ($f['parent_id'] ?? 0);
            $fIsCat = (int) ($f['is_category'] ?? 0) === 1;
            $fIsLocked = (int) ($f['is_locked'] ?? 0) === 1;
            $fHasRedirect = !empty($f['redirect_url']);
            $fDepth = (int) ($f['depth'] ?? 0);
            $fTopicsCnt = (int) ($f['topics_count'] ?? 0);
            $fChildCnt = (int) ($childCountByParent[$fid] ?? 0);
            $fPath = (string) ($f['materialized_path'] ?? ('/' . $fid . '/'));
            $sibs = $siblingsByParent[$fParentId] ?? [];
            $sibPos = array_search($fid, $sibs, true);
            $isFirstSib = $sibPos === 0;
            $isLastSib = $sibPos === (count($sibs) - 1);
            $modLabels = [];
            foreach ($permissionsMatrix[$fid] ?? [] as $gid => $permRow) {
              if ((int) ($permRow['can_moderate'] ?? 0) === 1 && isset($groupsById[$gid])) {
                $gRow = $groupsById[$gid];
                if ((int) $gRow['is_admin'] === 0 && (int) $gRow['is_moderator'] === 0) {
                  $modLabels[] = $gRow['name'];
                }
              }
            }
            $iconTone = $fIsCat ? 'is-cat' : ($fIsLocked ? 'is-locked' : ($fHasRedirect ? 'is-link' : ($fDepth > 1 ? 'is-sub' : 'is-forum')));
          ?>
          <div
            class="vf-acp-tree-row<?= $fIsCat ? ' is-category' : '' ?>"
            data-vf-filter-item="<?= View::e(mb_strtolower($f['name'] . ' ' . ($f['description'] ?? '') . ' #' . $fid)) ?>"
            data-forum-id="<?= $fid ?>"
            data-parent-id="<?= $fParentId ?>"
            data-forum-path="<?= View::e($fPath) ?>"
            data-depth="<?= $fDepth ?>"
          >
            <div class="vf-acp-tree-main" data-vf-style="padding-left:<?= min($fDepth, 5) * 20 ?>px;">
              <?php if ($fChildCnt > 0): ?>
                <button
                  type="button"
                  class="vf-acp-tree-chevron"
                  data-vf-tree-collapse="<?= $fid ?>"
                  aria-expanded="true"
                  title="Zwiń lub rozwiń poddziały"
                >
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
              <?php else: ?>
                <span class="vf-acp-tree-spacer" aria-hidden="true"><?= $fDepth > 0 ? '↳' : '' ?></span>
              <?php endif; ?>

              <span class="vf-acp-tree-icon <?= $iconTone ?>" aria-hidden="true">
                <?php if ($fIsCat): ?>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
                <?php elseif ($fIsLocked): ?>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                <?php elseif ($fHasRedirect): ?>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
                <?php else: ?>
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                <?php endif; ?>
              </span>

              <div class="vf-acp-tree-text">
                <div class="vf-acp-tree-title-line">
                  <a href="/admin?tab=forums&edit_forum=<?= $fid ?>" class="vf-acp-tree-name"><?= View::e($f['name']) ?></a>
                  <span class="vf-acp-tree-meta">
                    #<?= $fid ?> · <?= $fIsCat ? 'Kategoria' : ($fTopicsCnt . ' tem.') ?><?php if ($fChildCnt > 0): ?> · <?= $fChildCnt ?> poddz.<?php endif; ?>
                    <?php if ($fIsLocked): ?> · <span class="vf-status-danger">Zamknięty</span><?php endif; ?>
                    <?php if ((int) ($f['require_approval'] ?? 0) === 1): ?> · <span class="vf-status-warn">Moderacja</span><?php endif; ?>
                    <?php if (!empty($modLabels)): ?> · Mod: <?= View::e(implode(', ', $modLabels)) ?><?php endif; ?>
                  </span>
                </div>
              </div>
            </div>

            <div class="vf-acp-tree-actions">
              <button
                type="button"
                class="vf-acp-icon-act is-perms"
                data-vf-forum-perms-open
                data-forum-id="<?= $fid ?>"
                data-forum-name="<?= View::e($f['name']) ?>"
                data-forum-is-cat="<?= $fIsCat ? '1' : '0' ?>"
                title="Zarządzaj uprawnieniami grup dla tego działu"
                aria-label="Uprawnienia grup: <?= View::e($f['name']) ?>"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span class="vf-acp-act-lbl">Uprawnienia</span>
              </button>
              <button
                type="button"
                class="vf-acp-icon-act"
                data-vf-forum-move-open
                data-forum-id="<?= $fid ?>"
                data-forum-name="<?= View::e($f['name']) ?>"
                data-forum-parent="<?= $fParentId ?>"
                data-forum-path="<?= View::e($fPath) ?>"
                title="Przenieś dział do innej kategorii"
                aria-label="Przenieś <?= View::e($f['name']) ?>"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/><path d="M12 10v6"/><path d="m15 13-3-3-3 3"/></svg>
                <span class="vf-acp-act-lbl">Przenieś</span>
              </button>
              <div class="vf-acp-tree-order-group">
                <button
                  type="button"
                  class="vf-acp-icon-act is-square"
                  data-vf-forum-reorder="up"
                  data-forum-id="<?= $fid ?>"
                  <?= $isFirstSib ? 'disabled' : '' ?>
                  title="Przesuń wyżej"
                  aria-label="Przesuń wyżej"
                >
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
                </button>
                <button
                  type="button"
                  class="vf-acp-icon-act is-square"
                  data-vf-forum-reorder="down"
                  data-forum-id="<?= $fid ?>"
                  <?= $isLastSib ? 'disabled' : '' ?>
                  title="Przesuń niżej"
                  aria-label="Przesuń niżej"
                >
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
              </div>
              <?php if (!$fIsCat): ?>
                <button
                  type="button"
                  class="vf-acp-icon-act is-square<?= $fIsLocked ? ' is-warn' : '' ?>"
                  data-vf-forum-toggle-lock
                  data-forum-id="<?= $fid ?>"
                  title="<?= $fIsLocked ? 'Otwórz dział' : 'Zamknij dział' ?>"
                  aria-label="<?= $fIsLocked ? 'Otwórz dział' : 'Zamknij dział' ?>"
                >
                  <?php if ($fIsLocked): ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/></svg>
                  <?php else: ?>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                  <?php endif; ?>
                </button>
              <?php endif; ?>
              <a href="/admin?tab=forums&edit_forum=<?= $fid ?>" class="vf-acp-icon-act is-primary" title="Edytuj ustawienia działu">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.376 3.622a1 1 0 0 1 3.002 3.002L7.368 18.635a2 2 0 0 1-.855.506l-2.872.838a.5.5 0 0 1-.62-.62l.838-2.872a2 2 0 0 1 .506-.854z"/></svg>
                <span class="vf-acp-act-lbl">Edytuj</span>
              </a>
              <button
                type="button"
                class="vf-acp-icon-act is-danger is-square"
                data-vf-forum-delete-open
                data-forum-id="<?= $fid ?>"
                data-forum-name="<?= View::e($f['name']) ?>"
                data-forum-topics="<?= $fTopicsCnt ?>"
                data-forum-children="<?= $fChildCnt ?>"
                data-forum-is-cat="<?= $fIsCat ? '1' : '0' ?>"
                title="Usuń dział (z opcją przeniesienia tematów)"
                aria-label="Usuń <?= View::e($f['name']) ?>"
              >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
              </button>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
      </section>

      <?php
        $permGroupsCompact = [];
        foreach ($groups as $gItem) {
          $permGroupsCompact[] = [
            'id'           => (int) $gItem['id'],
            'name'         => (string) ($gItem['name'] ?? ''),
            'color'        => View::safeGroupColor($gItem['color_hex'] ?? null),
            'is_admin'     => (int) ($gItem['is_admin'] ?? 0) === 1,
            'is_moderator' => (int) ($gItem['is_moderator'] ?? 0) === 1,
            'can_post'     => (int) ($gItem['can_post'] ?? 1) === 1,
          ];
        }
        $permMatrixCompact = [];
        foreach ($permissionsMatrix as $mFid => $mGroupRows) {
          $mOut = [];
          foreach ($mGroupRows as $mGid => $mRow) {
            $mOut[(string) $mGid] = [
              (int) ($mRow['can_view'] ?? 1),
              (int) ($mRow['can_read'] ?? 1),
              (int) ($mRow['can_create_topic'] ?? 0),
              (int) ($mRow['can_reply'] ?? 0),
              (int) ($mRow['can_moderate'] ?? 0),
            ];
          }
          $permMatrixCompact[(string) $mFid] = $mOut;
        }
        $forumPermsPayload = [
          'groups' => $permGroupsCompact,
          'matrix' => $permMatrixCompact,
        ];
      ?>
      <script type="application/json" id="vf-acp-forums-data"><?= str_replace('</', '<\/', json_encode($forumsCompactJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]') ?></script>
      <script type="application/json" id="vf-acp-forum-perms-data"><?= str_replace('</', '<\/', json_encode($forumPermsPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}') ?></script>

      <form id="vf-forum-quick-reorder-form" method="post" action="/admin/forums/reorder" hidden>
        <input type="hidden" name="_csrf" value="<?= View::e($csrfTok) ?>">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="direction" value="up">
      </form>
      <form id="vf-forum-quick-lock-form" method="post" action="/admin/forums/toggle-lock" hidden>
        <input type="hidden" name="_csrf" value="<?= View::e($csrfTok) ?>">
        <input type="hidden" name="id" value="">
      </form>

      <div id="vf-forum-perms-modal" class="vf-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="vf-forum-perms-title">
        <div class="vf-modal vf-forum-perms-modal">
          <div class="vf-modal-head">
            <h3 id="vf-forum-perms-title" class="vf-u-s41">
              <span>Uprawnienia grup: </span><strong data-vf-forum-perms-name>—</strong>
            </h3>
            <button type="button" class="vf-icon-btn vf-pressable" data-vf-forum-perms-close aria-label="Zamknij"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
          </div>
          <form method="post" action="/admin/forums/permissions" class="vf-forum-perms-form" data-vf-forum-perms-form>
            <input type="hidden" name="_csrf" value="<?= View::e($csrfTok) ?>">
            <input type="hidden" name="forum_id" value="" data-vf-forum-perms-id>
            <input type="hidden" name="return_to" value="tree">
            <div class="vf-perm-matrix-bar">
              <span class="vf-muted vf-forum-perms-hint">Kliknij nazwę kolumny lub grupy, aby przełączyć wszystkie uprawnienia naraz.</span>
              <div class="vf-u-s29">
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-perm-table-all>Zaznacz wszystko</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-perm-table-none>Odznacz wszystko</button>
              </div>
            </div>
            <div class="vf-table-wrap vf-forum-perms-table-wrap">
              <table class="vf-table vf-perm-matrix-table" data-vf-perm-matrix data-vf-forum-perms-table>
                <thead>
                  <tr>
                    <th>Grupa użytkowników</th>
                    <th class="vf-text-center"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_view">Widzi</button></th>
                    <th class="vf-text-center"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_read">Czyta</button></th>
                    <th class="vf-text-center"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_create_topic">Nowe tematy</button></th>
                    <th class="vf-text-center"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_reply">Odpowiedzi</button></th>
                    <th class="vf-text-center"><button type="button" class="vf-perm-col-btn" data-vf-perm-col="can_moderate">Moderuje</button></th>
                  </tr>
                </thead>
                <tbody data-vf-forum-perms-tbody></tbody>
              </table>
            </div>
            <label class="vf-forum-perms-cascade">
              <input type="hidden" name="cascade_children" value="0">
              <input type="checkbox" name="cascade_children" value="1" checked>
              <span>Zastosuj kaskadowo również do wszystkich podkategorii i poddziałów</span>
            </label>
            <div class="vf-forum-del-foot">
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-forum-perms-close>Anuluj</button>
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz uprawnienia grup</button>
            </div>
          </form>
        </div>
      </div>

      <div id="vf-forum-move-modal" class="vf-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="vf-forum-move-title">
        <div class="vf-modal vf-forum-del-modal">
          <div class="vf-modal-head">
            <h3 id="vf-forum-move-title" class="vf-u-s41">Przenieś dział w drzewie</h3>
            <button type="button" class="vf-icon-btn vf-pressable" data-vf-forum-move-close aria-label="Zamknij"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
          </div>
          <form method="post" action="/admin/forums/move-parent" class="vf-forum-del-form">
            <input type="hidden" name="_csrf" value="<?= View::e($csrfTok) ?>">
            <input type="hidden" name="id" value="" data-vf-forum-move-id>
            <input type="hidden" name="parent_id" value="0" data-vf-forum-move-parent>
            <p class="vf-forum-del-lead">
              Przenosisz: <strong data-vf-forum-move-name>—</strong>
            </p>
            <input type="search" class="vf-input" placeholder="Filtruj docelową kategorię lub dział..." data-vf-forum-move-search>
            <div class="vf-forum-picker-list" data-vf-forum-move-list role="listbox" aria-label="Wybierz nowy dział nadrzędny"></div>
            <div class="vf-forum-del-foot">
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-forum-move-close>Anuluj</button>
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz nową pozycję</button>
            </div>
          </form>
        </div>
      </div>

      <div id="vf-forum-delete-modal" class="vf-modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="vf-forum-del-title">
        <div class="vf-modal vf-forum-del-modal">
          <div class="vf-modal-head">
            <h3 id="vf-forum-del-title" class="vf-u-s41">Usuwanie działu</h3>
            <button type="button" class="vf-icon-btn vf-pressable" data-vf-forum-delete-close aria-label="Zamknij"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
          </div>
          <form method="post" action="/admin/forums/delete" class="vf-forum-del-form">
            <input type="hidden" name="_csrf" value="<?= View::e($csrfTok) ?>">
            <input type="hidden" name="id" value="" data-vf-forum-del-id>
            <input type="hidden" name="target_forum_id" value="" data-vf-forum-del-target>
            <p class="vf-forum-del-lead">
              Usuwasz: <strong data-vf-forum-del-name>—</strong>
              <span class="vf-muted" data-vf-forum-del-meta></span>
            </p>

            <div class="vf-forum-del-choices">
              <label class="vf-forum-del-option is-move">
                <input type="radio" name="delete_mode" value="move" checked data-vf-forum-del-mode>
                <div class="vf-forum-del-option-body">
                  <strong>Przenieś tematy do wybranego działu (zalecane)</strong>
                  <span class="vf-muted">Wszystkie tematy trafią do wskazanego działu docelowego, a ewentualne poddziały zostaną zachowane poziom wyżej.</span>
                  <div class="vf-forum-del-select-wrap" data-vf-forum-del-target-wrap>
                    <input type="search" class="vf-u-s42 vf-input" placeholder="Szukaj działu docelowego..." data-vf-forum-del-search>
                    <div class="vf-forum-picker-list is-compact" data-vf-forum-del-list role="listbox" aria-label="Wybierz dział docelowy dla tematów"></div>
                  </div>
                </div>
              </label>

              <label class="vf-forum-del-option is-purge">
                <input type="radio" name="delete_mode" value="purge" data-vf-forum-del-mode>
                <div class="vf-forum-del-option-body">
                  <strong class="vf-u-s43">Usuń bezpowrotnie razem z tematami i poddziałami</strong>
                  <span class="vf-muted">Wszystkie wątki, odpowiedzi oraz poddziały w tej gałęzi zostaną trwale skasowane z bazy danych.</span>
                </div>
              </label>
            </div>

            <div class="vf-forum-del-foot">
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-forum-delete-close>Anuluj</button>
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable" data-vf-forum-del-submit>Usuń i przenieś tematy</button>
            </div>
          </form>
        </div>
      </div>

    <?php elseif ($tab === 'members'): ?>
      <?php if (!empty($editingMember)): ?>
        <?php
          $secIds = json_decode((string) ($editingMember['secondary_group_ids'] ?? '[]'), true);
          if (!is_array($secIds)) { $secIds = []; }
          $bannedUntilVal = !empty($editingMember['banned_until']) ? date('Y-m-d\TH:i', (int) $editingMember['banned_until']) : '';
        ?>
        <section class="vf-card vf-surface-card">
          <div class="vf-u-s23 vf-card-head">
            <span>Zaawansowana edycja użytkownika: <?= View::e($editingMember['username']) ?> (#<?= (int) $editingMember['id'] ?>)</span>
            <a href="/admin?tab=members" class="vf-muted">← Wróć do listy</a>
          </div>
          <form method="post" action="/admin/members/update" class="vf-u-s44">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="member_id" value="<?= (int) $editingMember['id'] ?>">

            <label>Nazwa użytkownika
              <input type="text" name="username" class="vf-input" value="<?= View::e($editingMember['username']) ?>" required>
            </label>
            <label>Adres e-mail
              <input type="email" name="email" class="vf-input" value="<?= View::e($editingMember['email']) ?>" required>
            </label>
            <label>Tytuł / ranga własna
              <input type="text" name="member_title" class="vf-input" value="<?= View::e($editingMember['member_title'] ?? '') ?>">
            </label>
            <div class="vf-u-s45 vf-subbox">
              <span class="vf-u-s46">Awatar i tło profilu (tylko pliki)</span>
              <label class="vf-u-s47">
                <input type="checkbox" name="remove_avatar" value="1"<?= empty($editingMember['avatar_url']) ? ' disabled' : '' ?>>
                <span><?= !empty($editingMember['avatar_url']) ? 'Usuń wgrany awatar użytkownika' : 'Brak wgranego awatara' ?></span>
              </label>
              <label class="vf-u-s47">
                <input type="checkbox" name="remove_cover" value="1"<?= empty($editingMember['cover_url']) ? ' disabled' : '' ?>>
                <span><?= !empty($editingMember['cover_url']) ? 'Usuń wgrane tło profilowe' : 'Brak wgranego tła profilowego' ?></span>
              </label>
            </div>
            <label>Muzyka profilowa (YouTube URL)
              <input type="url" name="music_url" class="vf-input" value="<?= View::e($editingMember['music_url'] ?? '') ?>" placeholder="https://www.youtube.com/watch?v=...">
            </label>

            <label>Grupa główna
              <select name="primary_group_id" class="vf-input">
                <?php foreach ($groups as $g): ?>
                  <option value="<?= (int) $g['id'] ?>" <?= (int) $editingMember['primary_group_id'] === (int) $g['id'] ? 'selected' : '' ?>>
                    <?= View::e($g['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>

            <div class="vf-u-s25">
              <details class="vf-check-dropdown" data-vf-check-dropdown>
                <summary class="vf-check-dropdown-trigger">
                  <span class="vf-check-dropdown-title">Dodatkowe grupy</span>
                  <span class="vf-check-dropdown-meta">
                    <span class="vf-check-dropdown-count">Wybrano: <strong data-vf-sec-groups-count data-vf-check-dropdown-count><?= count($secIds) ?></strong></span>
                    <i class="fa-solid fa-chevron-down vf-check-dropdown-caret" aria-hidden="true"></i>
                  </span>
                </summary>
                <div class="vf-check-dropdown-body">
                  <div class="vf-sec-groups-compact">
                    <?php foreach ($groups as $g): ?>
                      <?php
                        $gIdInt = (int) $g['id'];
                        $gHex = View::safeGroupColor($g['color_hex'] ?? null, '#64748b');
                        $isChecked = in_array($gIdInt, $secIds, true);
                      ?>
                      <label class="vf-sec-group-chip<?= $isChecked ? ' is-checked' : '' ?>">
                        <input type="checkbox" name="secondary_group_ids[]" value="<?= $gIdInt ?>" <?= $isChecked ? 'checked' : '' ?> data-vf-sec-group-check>
                        <span class="vf-sec-group-dot" data-vf-style="background:<?= View::e($gHex) ?>;" aria-hidden="true"></span>
                        <span class="vf-sec-group-name"><?= View::e($g['name']) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>
              </details>
            </div>

            <label>Liczba postów
              <input type="number" name="posts_count" class="vf-input" value="<?= (int) $editingMember['posts_count'] ?>">
            </label>
            <label>Punkty reputacji
              <input type="number" name="reputation_points" class="vf-input" value="<?= (int) $editingMember['reputation_points'] ?>">
            </label>
            <label>Punkty ostrzeżeń (0–10)
              <input type="number" min="0" max="10" name="warning_points" class="vf-input" value="<?= (int) ($editingMember['warning_points'] ?? 0) ?>">
            </label>
            <label>Nowe hasło (opcjonalnie, Argon2id)
              <input type="password" name="new_password" class="vf-input" placeholder="Pozostaw puste, aby nie zmieniać">
            </label>

            <label class="vf-u-s25">O mnie / Bio
              <textarea name="bio" rows="2" class="vf-textarea"><?= View::e($editingMember['bio'] ?? '') ?></textarea>
            </label>
            <label class="vf-u-s25">Sygnatura pod postami
              <input type="text" name="signature" class="vf-input" value="<?= View::e($editingMember['signature'] ?? '') ?>">
            </label>

            <?php if (!empty($profileFields)): ?>
              <?php
                $emCustom = json_decode((string) ($editingMember['custom_fields'] ?? '{}'), true);
                if (!is_array($emCustom)) { $emCustom = []; }
              ?>
              <?php foreach ($profileFields as $pf): ?>
                <?php $fKey = (string) $pf['field_key']; ?>
                <label><?= View::e((string) $pf['label']) ?>
                  <input type="text" name="custom_fields[<?= View::e($fKey) ?>]" class="vf-input" value="<?= View::e((string) ($emCustom[$fKey] ?? '')) ?>" placeholder="<?= View::e((string) ($pf['placeholder'] ?? '')) ?>">
                </label>
              <?php endforeach; ?>
            <?php endif; ?>

            <?php $isSelfMember = !empty($currentUser) && (int) $currentUser['id'] === (int) $editingMember['id']; ?>
            <div class="vf-u-s51 vf-subbox">
              <label class="<?= (int) $editingMember['is_banned'] === 1 ? 'vf-status-danger' : 'vf-muted' ?>">
                <input type="checkbox" name="is_banned" value="1" <?= (int) $editingMember['is_banned'] === 1 ? 'checked' : '' ?><?= $isSelfMember ? ' disabled' : '' ?>>
                Konto zablokowane (Ban)<?= $isSelfMember ? ' (ochrona własnego konta)' : '' ?>
              </label>
              <label>Powód blokady
                <input type="text" name="ban_reason" class="vf-input" value="<?= View::e($editingMember['ban_reason'] ?? '') ?>"<?= $isSelfMember ? ' disabled' : '' ?>>
              </label>
              <label>Wygasa (opcjonalnie)
                <input type="datetime-local" name="banned_until" class="vf-input" value="<?= View::e($bannedUntilVal) ?>"<?= $isSelfMember ? ' disabled' : '' ?>>
              </label>
            </div>

            <div class="vf-u-s25">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz pełny profil użytkownika</button>
            </div>
          </form>
        </section>

        <?php
          $ipHist = is_array($editingMemberIpHistory ?? null)
            ? $editingMemberIpHistory
            : ['entries' => [], 'unique_ips' => [], 'shared_by_ip' => []];
          $ipEntries = is_array($ipHist['entries'] ?? null) ? $ipHist['entries'] : [];
          $ipUnique = is_array($ipHist['unique_ips'] ?? null) ? $ipHist['unique_ips'] : [];
          $ipSharedMap = is_array($ipHist['shared_by_ip'] ?? null) ? $ipHist['shared_by_ip'] : [];
          $bannedIpLookup = [];
          foreach (($ipBans ?? []) as $ibRow) {
            $ibVal = trim((string) ($ibRow['ip_address'] ?? ''));
            if ($ibVal !== '') { $bannedIpLookup[$ibVal] = true; }
          }
          $ipEventLabels = [
            'register' => ['label' => 'Rejestracja', 'cls' => 'is-info'],
            'login'    => ['label' => 'Logowanie',   'cls' => 'is-ok'],
            'post'     => ['label' => 'Post / Temat','cls' => 'is-warn'],
            'session'  => ['label' => 'Sesja',       'cls' => 'is-info'],
          ];
          $regIpStr = trim((string) ($editingMember['registration_ip'] ?? ''));
          $lastIpStr = trim((string) ($editingMember['last_ip'] ?? ''));
          $loginCntVal = (int) ($editingMember['login_count'] ?? 0);
        ?>
        <section class="vf-u-s52 vf-card vf-surface-card vf-ip-history-card" id="vf-member-ip-history">
          <div class="vf-u-s53 vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
              <span>Historia adresów IP użytkownika: <?= View::e((string) $editingMember['username']) ?></span>
            </span>
            <a href="/admin?tab=security" class="vf-u-s15 vf-muted">Centrum bezpieczeństwa i blokad IP →</a>
          </div>

          <div class="vf-ip-history-kpis">
            <div class="vf-ip-kpi-box">
              <div class="vf-sec-kpi-label">IP rejestracji</div>
              <div class="vf-ip-kpi-val"><?= $regIpStr !== '' ? View::e($regIpStr) : '—' ?></div>
            </div>
            <div class="vf-ip-kpi-box">
              <div class="vf-sec-kpi-label">Ostatnie IP</div>
              <div class="vf-ip-kpi-val"><?= $lastIpStr !== '' ? View::e($lastIpStr) : '—' ?></div>
            </div>
            <div class="vf-ip-kpi-box">
              <div class="vf-sec-kpi-label">Unikalne adresy IP</div>
              <div class="vf-ip-kpi-val"><?= count($ipUnique) ?></div>
            </div>
            <div class="vf-ip-kpi-box">
              <div class="vf-sec-kpi-label">Liczba logowań</div>
              <div class="vf-ip-kpi-val"><?= $loginCntVal ?></div>
            </div>
          </div>

          <?php if ($ipSharedMap !== []): ?>
            <div class="vf-ip-shared-box" role="alert">
              <div class="vf-ip-shared-head">
                <strong>Wykryto współdzielone adresy IP z innymi kontami (możliwe multikonto lub wspólna sieć)</strong>
              </div>
              <div class="vf-ip-shared-list">
                <?php foreach ($ipSharedMap as $shIp => $others): ?>
                  <div class="vf-ip-shared-row">
                    <code class="vf-sec-ip-code"><?= View::e((string) $shIp) ?></code>
                    <span class="vf-muted">współdzielone z:</span>
                    <span class="vf-ip-shared-links">
                      <?php foreach ($others as $oAcc): ?>
                        <a href="/admin?tab=members&amp;edit=<?= (int) $oAcc['id'] ?>#vf-member-ip-history" class="vf-ip-shared-link">
                          <?= View::e((string) $oAcc['username']) ?> (#<?= (int) $oAcc['id'] ?>)
                        </a>
                      <?php endforeach; ?>
                    </span>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($ipEntries === []): ?>
            <div class="vf-row"><span class="vf-muted">Brak zarejestrowanej historii adresów IP dla tego konta. Wpisy pojawią się automatycznie przy kolejnym logowaniu lub publikacji treści.</span></div>
          <?php else: ?>
            <div class="vf-sec-table-wrap">
              <table class="vf-table vf-ip-history-table">
                <thead>
                  <tr>
                    <th>Adres IP</th>
                    <th>Zdarzenie</th>
                    <th>Wystąpienia</th>
                    <th>Pierwsze / ostatnie użycie</th>
                    <th>Przeglądarka (User-Agent)</th>
                    <th class="vf-u-s54">Akcje</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($ipEntries as $ipe): ?>
                    <?php
                      $eIp = trim((string) ($ipe['ip_address'] ?? ''));
                      $eType = (string) ($ipe['event_type'] ?? 'login');
                      $eMeta = $ipEventLabels[$eType] ?? ['label' => $eType, 'cls' => 'is-info'];
                      $eCount = max(1, (int) ($ipe['seen_count'] ?? 1));
                      $eFirst = (int) ($ipe['first_seen_at'] ?? 0);
                      $eLast = (int) ($ipe['last_seen_at'] ?? 0);
                      $eUa = trim((string) ($ipe['user_agent'] ?? ''));
                      $eShared = $ipSharedMap[$eIp] ?? [];
                      $eIsBanned = isset($bannedIpLookup[$eIp]);
                    ?>
                    <tr>
                      <td>
                        <div class="vf-u-s55">
                          <code class="vf-sec-ip-code"><?= View::e($eIp) ?></code>
                          <button type="button" class="vf-u-s56 vf-btn vf-btn-sm vf-btn-secondary" data-vf-copy-ip="<?= View::e($eIp) ?>">Kopiuj</button>
                          <?php if ($eShared !== []): ?>
                            <span class="vf-sec-shared-badge" title="Adres IP wykryty również na innych kontach">Wspólne (<?= count($eShared) ?>)</span>
                          <?php endif; ?>
                          <?php if ($eIsBanned): ?>
                            <span class="vf-sec-badge is-danger">Zbanowane</span>
                          <?php endif; ?>
                        </div>
                      </td>
                      <td>
                        <span class="vf-sec-badge <?= View::e($eMeta['cls']) ?>"><?= View::e($eMeta['label']) ?></span>
                      </td>
                      <td class="vf-u-s57"><?= $eCount ?>×</td>
                      <td class="vf-u-s58">
                        <div><?= $eLast > 0 ? date('d.m.Y H:i', $eLast) : '—' ?></div>
                        <?php if ($eFirst > 0 && $eFirst !== $eLast): ?>
                          <div class="vf-muted">od <?= date('d.m.Y H:i', $eFirst) ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="vf-u-s59">
                        <span class="vf-u-s60 vf-muted" title="<?= View::e($eUa) ?>">
                          <?= $eUa !== '' ? View::e($eUa) : '—' ?>
                        </span>
                      </td>
                      <td class="vf-u-s61">
                        <?php if (!$eIsBanned && !$isSelfMember && $eIp !== ''): ?>
                          <form method="post" action="/admin/security/ban-ip" class="vf-u-s62">
                            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                            <input type="hidden" name="ip_address" value="<?= View::e($eIp) ?>">
                            <input type="hidden" name="reason" value="Blokada IP z historii użytkownika <?= View::e((string) $editingMember['username']) ?>">
                            <input type="hidden" name="duration" value="0">
                            <button type="submit" class="vf-u-s63 vf-btn vf-btn-sm vf-btn-danger">Zbanuj IP</button>
                          </form>
                        <?php elseif ($eIsBanned): ?>
                          <a href="/admin?tab=security#vf-ip-ban-section" class="vf-u-s64 vf-muted">Zarządzaj banem</a>
                        <?php else: ?>
                          <span class="vf-u-s50 vf-muted">—</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Utwórz nowe konto użytkownika</div>
        <form method="post" action="/admin/members/create" class="vf-u-s65">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Nazwa <input type="text" name="username" class="vf-input" required></label>
          <label>E-mail <input type="email" name="email" class="vf-input" required></label>
          <label>Hasło (min. 8 zn.) <input type="password" name="password" class="vf-input" required></label>
          <label>Grupa
            <select name="primary_group_id" class="vf-input">
              <?php foreach ($groups as $g): ?>
                <option value="<?= (int) $g['id'] ?>"><?= View::e($g['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Tytuł <input type="text" name="member_title" class="vf-input"></label>
          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Dodaj konto</button></div>
        </form>
      </section>

      <?php
        $mCounts = $memberCounts ?? ['all' => count($members), 'staff' => 0, 'warned' => 0, 'banned' => 0];
        $curMFilter = (string) ($memberFilter ?? 'all');
        $mFilterTabs = [
          'all'    => 'Wszyscy (' . (int) ($mCounts['all'] ?? 0) . ')',
          'staff'  => 'Ekipa (' . (int) ($mCounts['staff'] ?? 0) . ')',
          'warned' => 'Ostrzeżeni (' . (int) ($mCounts['warned'] ?? 0) . ')',
          'banned' => 'Zbanowani (' . (int) ($mCounts['banned'] ?? 0) . ')',
        ];
      ?>
      <div class="vf-u-s66">
        <div class="vf-u-s29">
          <?php foreach ($mFilterTabs as $fKey => $fLbl): ?>
            <a href="/admin?tab=members&amp;filter=<?= View::e($fKey) ?>&amp;q=<?= urlencode((string) $memberQuery) ?>" class="vf-u-s67 vf-tab<?= $curMFilter === $fKey ? ' is-active' : '' ?>">
              <?= View::e($fLbl) ?>
            </a>
          <?php endforeach; ?>
        </div>
        <form method="get" action="/admin" class="vf-u-s68">
          <input type="hidden" name="tab" value="members">
          <input type="hidden" name="filter" value="<?= View::e($curMFilter) ?>">
          <input type="search" name="q" class="vf-input" value="<?= View::e($memberQuery) ?>" placeholder="Szukaj po nazwie lub e-mailu...">
          <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Szukaj</button>
        </form>
      </div>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Konta użytkowników (<?= (int) ($membersTotal ?? count($members)) ?>)</div>
        <?php if (empty($members)): ?>
          <div class="vf-row"><span class="vf-muted">Brak użytkowników pasujących do wybranego filtra.</span></div>
        <?php endif; ?>
        <?php foreach ($members as $m): ?>
          <?php
            $warnPts = (int) ($m['warning_points'] ?? 0);
            $isBanned = (int) $m['is_banned'] === 1;
            $isEmailUnverified = (int) ($m['email_verified'] ?? 1) !== 1;
          ?>
          <div class="vf-u-s69 vf-row">
            <div>
              <strong><?= View::formatUsername((string) $m['username'], $m['color_hex'] ?? null, $m['group_prefix'] ?? null, $m['group_suffix'] ?? null, $m['group_name'] ?? null) ?></strong>
              <span class="vf-muted">(<?= View::e($m['email']) ?>)</span>
              <?php if ($isEmailUnverified): ?>
                <span class="vf-unverified-badge">Niezweryfikowany e-mail</span>
              <?php endif; ?>
              <div class="vf-muted">
                ID #<?= (int) $m['id'] ?> · Grupa: <strong data-vf-style="color:<?= View::e(View::safeGroupColor($m['color_hex'] ?? null)) ?>;"><?= View::e($m['group_name'] ?? '') ?></strong> ·
                Hash: <?= View::e($m['legacy_algo']) ?> ·
                <span class="<?= $warnPts > 0 ? 'vf-status-warn' : '' ?>">Ostrzeżenia: <?= $warnPts ?>/10</span>
                <?php if ($isBanned): ?>
                  · <span class="vf-status-danger">ZBANOWANY</span>
                <?php endif; ?>
              </div>
            </div>
            <div class="vf-u-s70">
              <?php if ($isEmailUnverified): ?>
                <form method="post" action="/admin/members/verify-email" class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="member_id" value="<?= (int) $m['id'] ?>">
                  <button type="submit" class="vf-btn vf-btn-verify">Aktywuj e-mail</button>
                </form>
              <?php endif; ?>
              <a href="/member/<?= (int) $m['id'] ?>-<?= View::e((string) ($m['slug'] ?? 'profil')) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Profil</a>
              <a href="/admin?tab=members&amp;edit=<?= (int) $m['id'] ?>#vf-member-ip-history" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Historia IP</a>
              <a href="/admin?tab=members&amp;edit=<?= (int) $m['id'] ?>" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zaawansowana edycja</a>
            </div>
          </div>
        <?php endforeach; ?>
        <?= View::renderPagination(
          (int) ($membersPage ?? 1),
          (int) ($membersTotal ?? count($members)),
          (int) ($membersPerPage ?? 15),
          '/admin?tab=members&filter=' . urlencode($curMFilter) . ($memberQuery !== '' ? '&q=' . urlencode((string) $memberQuery) : ''),
          'kont'
        ) ?>
      </section>

    <?php elseif ($tab === 'groups'): ?>
      <?php
        $modCatalog = is_array($acpModuleCatalog ?? null) ? $acpModuleCatalog : \VeloForum\Service\PermissionService::acpModuleCatalog();
        $parseGroupMods = static function (array $grp) use ($permissionService): array {
          if (isset($permissionService) && $permissionService instanceof \VeloForum\Service\PermissionService) {
            return $permissionService->parseGroupAcpModules($grp);
          }
          if ((int) ($grp['is_admin'] ?? 0) === 1 || trim((string) ($grp['acp_modules'] ?? '')) === '*') {
            return \VeloForum\Service\PermissionService::ACP_MODULES;
          }
          $raw = trim((string) ($grp['acp_modules'] ?? ''));
          if ($raw === '') {
            return [];
          }
          $decoded = json_decode($raw, true);
          if (!is_array($decoded)) {
            return [];
          }
          return array_values(array_intersect(\VeloForum\Service\PermissionService::ACP_MODULES, array_map('strval', $decoded)));
        };

        $activeGrp = !empty($editingGroup) ? $editingGroup : ($groups[0] ?? null);
        $activeGid = $activeGrp !== null ? (int) $activeGrp['id'] : 0;
        $isTargetAdminGroup = $activeGrp !== null && (int) ($activeGrp['is_admin'] ?? 0) === 1;
        $canEditTargetGroup = !empty($isSuperAdmin) || !$isTargetAdminGroup;
        $targetAcpModules = $activeGrp !== null ? $parseGroupMods($activeGrp) : [];
        $targetIsSuperWildcard = $isTargetAdminGroup || ($activeGrp !== null && trim((string) ($activeGrp['acp_modules'] ?? '')) === '*');
        $targetHasAcpAccess = $isTargetAdminGroup || $targetIsSuperWildcard || $targetAcpModules !== [];
      ?>

      <!-- Pasek wyboru grupy + zwijany kreator nowej grupy -->
      <section class="vf-card vf-surface-card">
        <div class="vf-u-s53 vf-card-head vf-card-head-flex">
          <div>
            <span>Grupy, Role i Uprawnienia (<?= count($groups) ?>)</span>
            <div class="vf-u-s71 vf-muted">Jedno miejsce do zarządzania profilami grup, dostępem do modułów ACP, uprawnieniami czatu, notatek i działów.</div>
          </div>
          <button type="button" class="vf-btn vf-btn-sm vf-pressable" data-vf-toggle-panel="vf-new-group-box" aria-expanded="false" aria-controls="vf-new-group-box">+ Nowa grupa</button>
        </div>

        <div class="vf-u-s72 vf-row">
          <?php
            $subCountByParent = [];
            $groupNameById = [];
            foreach ($groups as $gMeta) {
              $gMetaId = (int) $gMeta['id'];
              $groupNameById[$gMetaId] = (string) $gMeta['name'];
              $gParentId = (int) ($gMeta['parent_group_id'] ?? 0);
              if ($gParentId > 0) {
                $subCountByParent[$gParentId] = ($subCountByParent[$gParentId] ?? 0) + 1;
              }
            }
          ?>
          <div class="vf-acp-group-picker-bar">
            <label class="vf-acp-group-picker-field">
              <span class="vf-u-s73 vf-muted">Wybierz grupę do konfiguracji</span>
              <select class="vf-input" data-vf-group-switcher aria-label="Wybierz grupę do edycji">
                <?php foreach ($groups as $gTab): ?>
                  <?php
                    $gid = (int) $gTab['id'];
                    $gMods = $parseGroupMods($gTab);
                    $gIsAdm = (int) ($gTab['is_admin'] ?? 0) === 1;
                    $gParentId = (int) ($gTab['parent_group_id'] ?? 0);
                    $gSubCount = (int) ($subCountByParent[$gid] ?? 0);
                    $gAcpLabel = $gIsAdm ? 'ACP *' : (count($gMods) > 0 ? (count($gMods) . '/' . count($modCatalog) . ' ACP') : 'Bez ACP');
                  ?>
                  <option value="/admin?tab=groups&edit_group=<?= $gid ?>"<?= $gid === $activeGid ? ' selected' : '' ?>>
                    <?= $gParentId > 0 ? '↳ ' : '' ?><?= View::e((string) $gTab['name']) ?><?= $gSubCount > 0 ? (' (+' . $gSubCount . ' podgr.)') : '' ?> · <?= View::e($gAcpLabel) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <?php if ($activeGrp !== null): ?>
              <div class="vf-acp-group-picker-preview">
                <span class="vf-u-s74 vf-muted">Aktywna grupa:</span>
                <span><?= View::formatUsername((string) $activeGrp['name'], $activeGrp['color_hex'] ?? null, $activeGrp['prefix_html'] ?? null, $activeGrp['suffix_html'] ?? null, $activeGrp['name'] ?? null) ?></span>
              </div>
            <?php endif; ?>
          </div>

          <div id="vf-new-group-box" class="vf-u-s75 vf-gc-advanced vf-new-group-panel" data-vf-group-creator hidden>
            <div class="vf-new-group-panel-head">
              <strong>Nowa grupa użytkowników</strong>
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-close-panel="vf-new-group-box">Zamknij</button>
            </div>
            <form method="post" action="/admin/groups/save" class="vf-u-s77 vf-group-creator-form">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="id" value="0">
              <input type="hidden" name="can_create_polls" value="1">
              <input type="hidden" name="can_edit_own" value="1">
              <input type="hidden" name="can_report" value="1">
              <input type="hidden" name="flood_seconds" value="15">

              <div class="vf-group-creator-top">
                <div class="vf-group-creator-fields">
                  <label>Nazwa grupy
                    <input type="text" name="name" class="vf-input" data-vf-gc-name placeholder="np. VIP, Redaktorzy, Opiekun Serwerów" required>
                  </label>
                  <label>Krótki opis i rola
                    <input type="text" name="description" class="vf-input" placeholder="np. Wyróżnieni członkowie wspierający społeczność">
                  </label>
                  <div>
                    <div class="vf-gc-label">Kolor identyfikacyjny grupy</div>
                    <div class="vf-gc-color-row">
                      <input type="color" class="vf-gc-color-picker" data-vf-gc-color-picker value="#0f766e" aria-label="Wybierz kolor grupy">
                      <input type="text" name="color_hex" class="vf-u-s78 vf-input" data-vf-gc-color-hex value="#0f766e">
                      <div class="vf-gc-swatches">
                        <?php foreach (['#dc2626', '#7c3aed', '#2563eb', '#0f766e', '#059669', '#d97706', '#db2777', '#475569'] as $swHex): ?>
                          <button type="button" class="vf-gc-swatch" data-vf-gc-swatch="<?= $swHex ?>" data-vf-style="background:<?= $swHex ?>;" title="<?= $swHex ?>" aria-label="Kolor <?= $swHex ?>"></button>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  </div>
                  <div class="vf-u-s79">
                    <label>Prefix HTML (przed nickiem)
                      <input type="text" name="prefix_html" class="vf-u-s80 vf-input" data-vf-gc-prefix placeholder='<span style="color:#0f766e;font-weight:700">[VIP] '>
                    </label>
                    <label>Suffix HTML (za nickiem)
                      <input type="text" name="suffix_html" class="vf-u-s80 vf-input" data-vf-gc-suffix placeholder=" ★</span>">
                    </label>
                  </div>
                  <div class="vf-u-s79">
                    <label>Limit antyspamowy (sekundy)
                      <input type="number" name="flood_seconds" min="0" max="3600" class="vf-input" value="30">
                    </label>
                    <label>Maks. reakcji na dzień (0 = bez limitu)
                      <input type="number" name="daily_reaction_limit" min="0" max="10000" class="vf-input" value="0">
                    </label>
                  </div>
                  <label>Kopia uprawnień dostępu do działów przy tworzeniu
                    <select name="copy_permissions_from" class="vf-input">
                      <option value="0">— Domyślne uprawnienia dla działów —</option>
                      <?php foreach ($groups as $tplG): ?>
                        <option value="<?= (int) $tplG['id'] ?>">Skopiuj dostęp do działów z: <?= View::e($tplG['name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </label>
                </div>

                <div class="vf-group-creator-preview" data-vf-gc-preview>
                  <div class="vf-gc-preview-kicker">Podgląd na forum</div>
                  <div class="vf-gc-preview-nick">
                    <span data-vf-gc-preview-name class="vf-u-s81">PrzykładowyNick</span>
                  </div>
                  <div class="vf-gc-preview-badge-wrap">
                    <span class="vf-u-s82 vf-author-group-pill" data-vf-gc-preview-pill>
                      <span data-vf-gc-preview-label>Nowa grupa</span>
                    </span>
                  </div>
                  <div class="vf-u-s83 vf-muted">
                    Po utworzeniu grupy od razu możesz ustawić jej dostęp do ACP, czatu i notatek powyżej.
                  </div>
                </div>
              </div>

              <div class="vf-perm-toggle-section">
                <div class="vf-gc-label">Podstawowe funkcje społeczności</div>
                <div class="vf-perm-toggle-grid">
                  <label class="vf-perm-toggle-card">
                    <input type="hidden" name="can_post" value="0">
                    <input type="checkbox" name="can_post" value="1" checked>
                    <span><strong>Pisanie treści</strong><small>Zakładanie tematów i odpowiedzi</small></span>
                  </label>
                  <label class="vf-perm-toggle-card">
                    <input type="hidden" name="show_in_legend" value="0">
                    <input type="checkbox" name="show_in_legend" value="1" checked>
                    <span><strong>Legenda grup</strong><small>Widoczna na dole strony głównej</small></span>
                  </label>
                  <label class="vf-perm-toggle-card">
                    <input type="hidden" name="can_use_chat" value="0">
                    <input type="checkbox" name="can_use_chat" value="1" checked>
                    <span><strong>Czat na żywo</strong><small>Pisanie wiadomości i reakcji</small></span>
                  </label>
                  <label class="vf-perm-toggle-card">
                    <input type="hidden" name="can_set_profile_cover" value="0">
                    <input type="checkbox" name="can_set_profile_cover" value="1">
                    <span><strong>Tło profilu (Cover)</strong><small>Własny baner na profilu</small></span>
                  </label>
                  <label class="vf-perm-toggle-card">
                    <input type="hidden" name="can_set_profile_music" value="0">
                    <input type="checkbox" name="can_set_profile_music" value="1">
                    <span><strong>Muzyka profilowa</strong><small>Odtwarzacz YouTube na profilu</small></span>
                  </label>
                  <label class="vf-perm-toggle-card">
                    <input type="hidden" name="is_moderator" value="0">
                    <input type="checkbox" name="is_moderator" value="1">
                    <span><strong>Moderator globalny</strong><small>Dostęp do ModCP</small></span>
                  </label>
                </div>
              </div>

              <div class="vf-u-s84">
                <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">+ Utwórz grupę</button>
              </div>
            </form>
          </div>
        </div>
      </section>

      <?php if ($activeGrp !== null): ?>
        <?php $activeColor = View::safeGroupColor($activeGrp['color_hex'] ?? null); ?>

        <!-- 1. Profil i tożsamość wybranej grupy -->
        <section class="vf-u-s52 vf-card vf-surface-card">
          <div class="vf-u-s53 vf-card-head vf-card-head-flex">
            <span class="vf-u-s85">
              <span>1. Profil i ustawienia grupy: <span data-vf-style="color:<?= View::e($activeColor) ?>;"><?= View::e((string) $activeGrp['name']) ?></span> (#<?= $activeGid ?>)</span>
            </span>
            <span class="vf-author-group-pill" data-vf-style="--vf-group-color:<?= View::e($activeColor) ?>;">
              <span><?= View::e((string) $activeGrp['name']) ?></span>
            </span>
          </div>

          <form method="post" action="/admin/groups/save" class="vf-u-s86">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="id" value="<?= $activeGid ?>">
            <label>Nazwa grupy
              <input type="text" name="name" class="vf-input" value="<?= View::e((string) $activeGrp['name']) ?>" required>
            </label>
            <label>Kolor rangi (HEX)
              <input type="text" name="color_hex" class="vf-u-s87 vf-input" value="<?= View::e((string) $activeGrp['color_hex']) ?>">
            </label>
            <label>Limit antyspamowy (sekundy)
              <input type="number" name="flood_seconds" min="0" max="3600" class="vf-input" value="<?= (int) ($activeGrp['flood_seconds'] ?? 30) ?>">
            </label>
            <label>Maks. reakcji na dzień (0 = bez limitu)
              <input type="number" name="daily_reaction_limit" min="0" max="10000" class="vf-input" value="<?= (int) ($activeGrp['daily_reaction_limit'] ?? 0) ?>">
            </label>
            <label class="vf-u-s25">Opis grupy
              <input type="text" name="description" class="vf-input" value="<?= View::e((string) ($activeGrp['description'] ?? '')) ?>">
            </label>
            <div class="vf-u-s88 vf-subbox" data-vf-affix-editor>
              <div class="vf-u-s89">
                <strong class="vf-u-s90">Formatowanie nicku (Prefix HTML / Suffix HTML)</strong>
                <span class="vf-u-s90">
                  <span class="vf-muted">Podgląd:</span>
                  <span data-vf-affix-preview class="vf-u-s91">
                    <?= View::formatUsername('PrzykładowyNick', $activeGrp['color_hex'] ?? null, $activeGrp['prefix_html'] ?? null, $activeGrp['suffix_html'] ?? null, $activeGrp['name'] ?? null) ?>
                  </span>
                </span>
              </div>
              <div class="vf-u-s92">
                <label>Prefix HTML formatowania (IC5)
                  <input type="text" name="prefix_html" data-vf-affix-prefix class="vf-u-s80 vf-input" value="<?= View::e((string) ($activeGrp['prefix_html'] ?? '')) ?>" placeholder='<span style="color:#2563eb;font-weight:700">'>
                </label>
                <label>Suffix HTML formatowania (IC5)
                  <input type="text" name="suffix_html" data-vf-affix-suffix class="vf-u-s80 vf-input" value="<?= View::e((string) ($activeGrp['suffix_html'] ?? '')) ?>" placeholder="</span>">
                </label>
              </div>
              <div class="vf-u-s55">
                <span class="vf-u-s74 vf-muted">Gotowe wzory:</span>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="bold">Kolor + Bold</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="glow">Neon Glow</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="gradient">Gradient</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="tag">[TAG] przed nickiem</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="star">★ Gwiazdka</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="fa">FA Ikona</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="bg">Tło / Badge</button>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-affix-preset="clear">Wyczyść</button>
              </div>
            </div>
            <div class="vf-u-s93 vf-subbox">
              <label class="vf-muted"><input type="hidden" name="is_admin" value="0"><input type="checkbox" name="is_admin" value="1" <?= (int) $activeGrp['is_admin'] === 1 ? 'checked' : '' ?><?= empty($isSuperAdmin) ? ' disabled' : '' ?>> Globalny Administrator</label>
              <label class="vf-muted"><input type="hidden" name="is_moderator" value="0"><input type="checkbox" name="is_moderator" value="1" <?= (int) $activeGrp['is_moderator'] === 1 ? 'checked' : '' ?>> Globalny Moderator (ModCP)</label>
              <label class="vf-muted"><input type="hidden" name="can_post" value="0"><input type="checkbox" name="can_post" value="1" <?= (int) $activeGrp['can_post'] === 1 ? 'checked' : '' ?>> Pisanie postów</label>
              <label class="vf-muted"><input type="hidden" name="can_create_polls" value="0"><input type="checkbox" name="can_create_polls" value="1" <?= (int) ($activeGrp['can_create_polls'] ?? 1) === 1 ? 'checked' : '' ?>> Ankiety</label>
              <label class="vf-muted"><input type="hidden" name="can_edit_own" value="0"><input type="checkbox" name="can_edit_own" value="1" <?= (int) ($activeGrp['can_edit_own'] ?? 1) === 1 ? 'checked' : '' ?>> Edycja własnych postów</label>
              <label class="vf-muted"><input type="hidden" name="can_report" value="0"><input type="checkbox" name="can_report" value="1" <?= (int) ($activeGrp['can_report'] ?? 1) === 1 ? 'checked' : '' ?>> Zgłaszanie treści</label>
              <label class="vf-muted"><input type="hidden" name="bypass_flood" value="0"><input type="checkbox" name="bypass_flood" value="1" <?= (int) ($activeGrp['bypass_flood'] ?? 0) === 1 ? 'checked' : '' ?>> Omija antyspam</label>
              <label class="vf-muted"><input type="hidden" name="show_in_legend" value="0"><input type="checkbox" name="show_in_legend" value="1" <?= (int) ($activeGrp['show_in_legend'] ?? 1) === 1 ? 'checked' : '' ?>> Widoczna w legendzie</label>
              <label class="vf-muted"><input type="hidden" name="can_set_profile_cover" value="0"><input type="checkbox" name="can_set_profile_cover" value="1" <?= (int) ($activeGrp['can_set_profile_cover'] ?? 0) === 1 ? 'checked' : '' ?>> Tło profilu (Cover)</label>
              <label class="vf-muted"><input type="hidden" name="can_set_profile_music" value="0"><input type="checkbox" name="can_set_profile_music" value="1" <?= (int) ($activeGrp['can_set_profile_music'] ?? 0) === 1 ? 'checked' : '' ?>> Muzyka na profilu</label>
              <input type="hidden" name="can_use_chat" value="<?= (int) ($activeGrp['can_use_chat'] ?? 1) ?>">
              <input type="hidden" name="can_moderate_chat" value="<?= (int) ($activeGrp['can_moderate_chat'] ?? 0) ?>">
            </div>
            <div class="vf-u-s94">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz profil grupy</button>
            </div>
          </form>
        </section>

        <!-- 2. Zintegrowane Uprawnienia ACP, Czatu i Notatek Moderacyjnych -->
        <section class="vf-u-s52 vf-card vf-surface-card">
          <div class="vf-u-s53 vf-card-head vf-card-head-flex">
            <span>2. Uprawnienia dostępu do ACP, Czatu i Notatek — „<?= View::e((string) $activeGrp['name']) ?>”</span>
            <span class="vf-u-s95 vf-muted">Włącz przełącznik ACP, aby wybrać konkretne moduły dla tej grupy</span>
          </div>

          <div class="vf-u-s72 vf-row">
            <?php if (!$canEditTargetGroup): ?>
              <div class="vf-u-s96 vf-alert-error">
                Ta grupa posiada status Administratora — jej szczegółowe uprawnienia może modyfikować wyłącznie Super Administrator.
              </div>
            <?php endif; ?>

            <form method="post" action="/admin/permissions/save" data-vf-rbac-form class="vf-u-s97">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="group_id" value="<?= $activeGid ?>">

              <!-- Główny przełącznik dostępu do ACP -->
              <div class="vf-rbac-section vf-acp-master-box">
                <div class="vf-acp-master-head">
                  <label class="vf-acp-master-label">
                    <input
                      type="checkbox"
                      name="acp_access_enabled"
                      value="1"
                      data-vf-acp-master-toggle
                      <?= $targetHasAcpAccess ? 'checked' : '' ?>
                      <?= (!$canEditTargetGroup || $isTargetAdminGroup) ? 'disabled' : '' ?>
                    >
                    <div>
                      <strong class="vf-u-s99">Dostęp do Panelu Administratora (ACP)</strong>
                      <span class="vf-u-s100 vf-muted">
                        Gdy zaznaczone, grupa widzi przycisk ACP i ma dostęp wyłącznie do wybranych poniżej modułów. Odznaczenie ukrywa cały ACP dla tej grupy.
                      </span>
                    </div>
                  </label>
                  <?php if ($isTargetAdminGroup): ?>
                    <span class="vf-badge">Administrator (pełny dostęp *)</span>
                  <?php endif; ?>
                </div>

                <div data-vf-acp-modules-wrap<?= $targetHasAcpAccess ? '' : ' hidden' ?>>
                  <?php
                    $acpCheckedCnt = 0;
                    foreach ($modCatalog as $mMetaCount) {
                      $mkc = (string) ($mMetaCount['key'] ?? '');
                      if ($mkc !== '' && ($targetIsSuperWildcard || in_array($mkc, $targetAcpModules, true))) {
                        $acpCheckedCnt++;
                      }
                    }
                  ?>
                  <details class="vf-check-dropdown" data-vf-check-dropdown>
                    <summary class="vf-check-dropdown-trigger">
                      <span class="vf-check-dropdown-title">Rozwiń listę modułów ACP dla tej grupy</span>
                      <span class="vf-check-dropdown-meta">
                        <span class="vf-check-dropdown-count">Aktywne: <strong data-vf-check-dropdown-count><?= $acpCheckedCnt ?></strong> / <?= count($modCatalog) ?></span>
                        <i class="fa-solid fa-chevron-down vf-check-dropdown-caret" aria-hidden="true"></i>
                      </span>
                    </summary>
                    <div class="vf-check-dropdown-body">
                      <div class="vf-rbac-modules-grid">
                        <?php foreach ($modCatalog as $mMeta): ?>
                          <?php
                            $mKey = (string) ($mMeta['key'] ?? '');
                            if ($mKey === '') { continue; }
                            $mChecked = $targetIsSuperWildcard || in_array($mKey, $targetAcpModules, true);
                            $mLocked = !$canEditTargetGroup || $isTargetAdminGroup || (empty($isSuperAdmin) && !in_array($mKey, $allowedModsList, true));
                          ?>
                          <label class="vf-rbac-check-card<?= $mChecked ? ' is-checked' : '' ?><?= $mLocked ? ' is-locked' : '' ?>">
                            <input
                              type="checkbox"
                              name="acp_modules[]"
                              value="<?= View::e($mKey) ?>"
                              data-vf-rbac-mod="<?= View::e($mKey) ?>"
                              <?= $mChecked ? 'checked' : '' ?>
                              <?= $mLocked ? 'disabled' : '' ?>
                            >
                            <div>
                              <strong><?= View::e((string) ($mMeta['label'] ?? $mKey)) ?></strong>
                              <span class="vf-u-s101 vf-muted"><?= View::e((string) ($mMeta['group'] ?? '')) ?></span>
                            </div>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  </details>
                </div>
              </div>

              <!-- Czat + Notatki moderacyjne -->
              <div class="vf-rbac-two-col">
                <div class="vf-rbac-section">
                  <div class="vf-rbac-section-head">
                    <div>
                      <h3 class="vf-u-s102">Uprawnienia Czatu Społeczności</h3>
                      <p class="vf-u-s103 vf-muted">Niezależna kontrola pisania, edycji, usuwania, przypinania oraz blokad na czacie.</p>
                    </div>
                  </div>
                  <div class="vf-rbac-toggles">
                    <?php
                      $chatPermItems = [
                        'can_use_chat'        => ['Pisanie i reakcje na czacie', 'Wysyłanie wiadomości, GIF-ów i dodawanie reakcji'],
                        'can_edit_own_chat'   => ['Edycja własnych wiadomości', 'Poprawianie treści własnych wpisów z oznaczeniem (edytowano)'],
                        'can_edit_any_chat'   => ['Edycja cudzych wiadomości', 'Moderacyjna korekta wpisów innych użytkowników'],
                        'can_delete_own_chat' => ['Usuwanie własnych wiadomości', 'Możliwość skasowania własnego wpisu na czacie'],
                        'can_delete_any_chat' => ['Usuwanie cudzych wiadomości', 'Usuwanie wpisów innych osób (chroni konta Adminów)'],
                        'can_ban_chat'        => ['Banowanie na czacie', 'Nakładanie czasowych blokad pisania na czacie'],
                        'can_unban_chat'      => ['Odbanowywanie na czacie', 'Zdejmowanie aktywnych blokad i podgląd historii'],
                        'can_pin_chat'        => ['Przypinanie wiadomości i czyszczenie', 'Przypinanie/odpinanie wpisów na górze czatu'],
                      ];
                    ?>
                    <?php foreach ($chatPermItems as $cCol => [$cTitle, $cDesc]): ?>
                      <?php $cVal = $isTargetAdminGroup || (int) ($activeGrp[$cCol] ?? 0) === 1; ?>
                      <label class="vf-rbac-toggle-row">
                        <input
                          type="checkbox"
                          name="<?= $cCol ?>"
                          value="1"
                          data-vf-rbac-flag="<?= $cCol ?>"
                          <?= $cVal ? 'checked' : '' ?>
                          <?= !$canEditTargetGroup ? 'disabled' : '' ?>
                        >
                        <div>
                          <strong><?= View::e($cTitle) ?></strong>
                          <span class="vf-u-s104 vf-muted"><?= View::e($cDesc) ?></span>
                        </div>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>

                <div class="vf-rbac-section">
                  <div class="vf-rbac-section-head">
                    <div>
                      <h3 class="vf-u-s102">Uprawnienia Notatek Moderacyjnych</h3>
                      <p class="vf-u-s103 vf-muted">Określ, kto może dodawać, edytować i usuwać oficjalne notatki pod postami na forum.</p>
                    </div>
                  </div>
                  <div class="vf-rbac-toggles">
                    <?php
                      $notePermItems = [
                        'can_add_mod_note'    => ['Dodawanie notatek moderatora', 'Tworzenie nowej oficjalnej notatki pod dowolnym postem'],
                        'can_edit_mod_note'   => ['Edycja notatek moderatora', 'Zmiana treści i typu istniejącej notatki moderacyjnej'],
                        'can_delete_mod_note' => ['Usuwanie notatek moderatora', 'Szybkie usuwanie (1 kliknięcie) notatki z posta'],
                        'can_manage_amxbans'  => ['Zarządzanie banami AMXBans CS 1.6 (/bans)', 'Dodawanie, edycja, UB i usuwanie banów na /bans oraz podgląd IP bez dostępu do bazy w ACP'],
                      ];
                    ?>
                    <?php foreach ($notePermItems as $nCol => [$nTitle, $nDesc]): ?>
                      <?php $nVal = $isTargetAdminGroup || (int) ($activeGrp[$nCol] ?? 0) === 1; ?>
                      <label class="vf-rbac-toggle-row">
                        <input
                          type="checkbox"
                          name="<?= $nCol ?>"
                          value="1"
                          data-vf-rbac-flag="<?= $nCol ?>"
                          <?= $nVal ? 'checked' : '' ?>
                          <?= !$canEditTargetGroup ? 'disabled' : '' ?>
                        >
                        <div>
                          <strong><?= View::e($nTitle) ?></strong>
                          <span class="vf-u-s104 vf-muted"><?= View::e($nDesc) ?></span>
                        </div>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>
              </div>

              <?php if ($canEditTargetGroup): ?>
                <div class="vf-u-s105 vf-acp-rbac-save-row">
                  <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz uprawnienia grupy „<?= View::e((string) $activeGrp['name']) ?>”</button>
                  <a href="/admin?tab=forums" class="vf-btn vf-btn-sm vf-btn-secondary">Uprawnienia działów w Drzewie działów →</a>
                </div>
              <?php endif; ?>
            </form>
          </div>
        </section>
      <?php endif; ?>

      <!-- 4. Opcjonalna macierz porównawcza (zwinięta domyślnie) -->
      <details class="vf-u-s52 vf-card vf-surface-card">
        <summary class="vf-u-s111 vf-card-head vf-card-head-flex">
          <span>Porównanie uprawnień wszystkich grup (<?= count($groups) ?>)</span>
          <span class="vf-u-s95 vf-muted">Rozwiń podgląd zbiorczy ▾</span>
        </summary>
        <div class="vf-u-s30">
          <table class="vf-table">
            <thead>
              <tr>
                <th>Grupa</th>
                <th>Dostęp do ACP</th>
                <th>Edycja czatu</th>
                <th>Usuwanie czatu</th>
                <th>Bany / Odban.</th>
                <th>Notatki mod.</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($groups as $gRow): ?>
                <?php
                  $gRowId = (int) $gRow['id'];
                  $gRowAdm = (int) ($gRow['is_admin'] ?? 0) === 1;
                  $gRowMods = $parseGroupMods($gRow);
                  $eOwn = $gRowAdm || (int) ($gRow['can_edit_own_chat'] ?? 0) === 1;
                  $eAny = $gRowAdm || (int) ($gRow['can_edit_any_chat'] ?? 0) === 1;
                  $dOwn = $gRowAdm || (int) ($gRow['can_delete_own_chat'] ?? 0) === 1;
                  $dAny = $gRowAdm || (int) ($gRow['can_delete_any_chat'] ?? 0) === 1;
                  $bBan = $gRowAdm || (int) ($gRow['can_ban_chat'] ?? 0) === 1;
                  $bUnban = $gRowAdm || (int) ($gRow['can_unban_chat'] ?? 0) === 1;
                  $mnAdd = $gRowAdm || (int) ($gRow['can_add_mod_note'] ?? 0) === 1;
                  $mnEdit = $gRowAdm || (int) ($gRow['can_edit_mod_note'] ?? 0) === 1;
                  $mnDel = $gRowAdm || (int) ($gRow['can_delete_mod_note'] ?? 0) === 1;
                ?>
                <tr<?= $gRowId === $activeGid ? ' data-vf-style="background:var(--accent-soft);"' : '' ?>>
                  <td>
                    <?= View::formatUsername((string) $gRow['name'], $gRow['color_hex'] ?? null, $gRow['prefix_html'] ?? null, $gRow['suffix_html'] ?? null, $gRow['name'] ?? null) ?>
                  </td>
                  <td><?= $gRowAdm ? '<strong>Wszystkie (*)</strong>' : (count($gRowMods) > 0 ? (count($gRowMods) . ' / ' . count($modCatalog)) : '<span class="vf-muted">Brak</span>') ?></td>
                  <td><?= $eAny ? 'Wszystkie' : ($eOwn ? 'Własne' : '—') ?></td>
                  <td><?= $dAny ? 'Wszystkie' : ($dOwn ? 'Własne' : '—') ?></td>
                  <td><?= ($bBan ? 'Ban' : '—') . ' / ' . ($bUnban ? 'Odban' : '—') ?></td>
                  <td><?= implode(', ', array_filter([$mnAdd ? 'Dodaj' : '', $mnEdit ? 'Edytuj' : '', $mnDel ? 'Usuń' : ''])) ?: '—' ?></td>
                  <td class="vf-u-s54">
                    <a href="/admin?tab=groups&edit_group=<?= $gRowId ?>" class="vf-btn vf-btn-sm vf-btn-secondary"><?= $gRowId === $activeGid ? 'Edytowana' : 'Konfiguruj' ?></a>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </details>

    <?php elseif ($tab === 'group_legend'): ?>
      <?php
        $legendGroupsSorted = $groups;
        usort($legendGroupsSorted, static function (array $a, array $b): int {
          $ord = (int) ($a['legend_order'] ?? 0) <=> (int) ($b['legend_order'] ?? 0);
          return $ord !== 0 ? $ord : ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0));
        });
        $activeLegendGroups = array_values(array_filter($legendGroupsSorted, static fn (array $g): bool => (int) ($g['show_in_legend'] ?? 1) === 1));
        $inactiveLegendGroups = array_values(array_filter($legendGroupsSorted, static fn (array $g): bool => (int) ($g['show_in_legend'] ?? 1) !== 1));
        $visibleLegendCnt = count($activeLegendGroups);
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <div>
            <span>Podgląd na żywo — Legenda grup na stronie głównej</span>
          </div>
          <span class="vf-u-s19 vf-muted" data-vf-legend-preview-meta><?= $visibleLegendCnt ?> widocznych grup</span>
        </div>
        <div class="vf-u-s112">
          <div class="vf-legend-preview-box" data-vf-legend-preview></div>
          <p class="vf-u-s113 vf-muted">Kliknij grupę z podgrupami (▾), aby przetestować rozwijanie listy dokładnie tak, jak widzą ją użytkownicy na stronie głównej.</p>
        </div>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-u-s53 vf-card-head vf-card-head-flex">
          <span>Grupy wyświetlane w Legendzie</span>
          <div class="vf-u-s70">
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-legend-sort-rank>Sortuj wg rangi</button>
          </div>
        </div>
        <form method="post" action="/admin/groups/legend" class="vf-legend-mgr-form" data-vf-legend-mgr-form>
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">

          <div class="vf-legend-add-bar">
            <select class="vf-input" data-vf-legend-add-select aria-label="Wybierz grupę do dodania do legendy">
              <option value=""><?= $inactiveLegendGroups === [] ? 'Wszystkie grupy są już w legendzie' : '— Wybierz grupę, aby dodać ją do legendy —' ?></option>
              <?php foreach ($inactiveLegendGroups as $ig): ?>
                <option value="<?= (int) $ig['id'] ?>"><?= View::e((string) ($ig['name'] ?? 'Grupa')) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-legend-add-btn<?= $inactiveLegendGroups === [] ? ' disabled' : '' ?>>+ Dodaj grupę do legendy</button>
          </div>

          <div class="vf-u-s114 vf-muted">
            Wyświetlane są wyłącznie grupy dodane do legendy. Przeciągnij wiersze za uchwyt (⋮⋮) lub użyj przycisków <strong>↑ / ↓</strong>, ustaw podgrupy albo usuń zbędną pozycję z legendy.
          </div>

          <div class="vf-legend-mgr-list" data-vf-legend-mgr-list>
            <?php foreach ($activeLegendGroups as $idx => $lg): ?>
              <?php
                $lgId = (int) $lg['id'];
                $lgName = (string) ($lg['name'] ?? 'Grupa');
                $lgColor = (string) ($lg['color_hex'] ?? '#2563eb');
                $lgPrefix = (string) ($lg['prefix_html'] ?? '');
                $lgSuffix = (string) ($lg['suffix_html'] ?? '');
                $lgParentId = !empty($lg['parent_group_id']) ? (int) $lg['parent_group_id'] : 0;
                $lgPos = $idx + 1;
              ?>
              <div
                class="vf-legend-mgr-row"
                draggable="true"
                data-vf-legend-row
                data-group-id="<?= $lgId ?>"
                data-group-name="<?= View::e($lgName) ?>"
                data-group-color="<?= View::e($lgColor) ?>"
                data-group-prefix="<?= View::e($lgPrefix) ?>"
                data-group-suffix="<?= View::e($lgSuffix) ?>"
                data-is-admin="<?= (int) ($lg['is_admin'] ?? 0) ?>"
                data-is-mod="<?= (int) ($lg['is_moderator'] ?? 0) ?>"
              >
                <input type="hidden" name="legend[<?= $lgId ?>][legend_order]" value="<?= $lgPos ?>" data-vf-legend-order>
                <input type="hidden" name="legend[<?= $lgId ?>][show_in_legend]" value="1" data-vf-legend-visible-input>
                <span class="vf-legend-mgr-handle" title="Przeciągnij, aby zmienić pozycję" aria-hidden="true">⋮⋮</span>
                <span class="vf-legend-mgr-pos" data-vf-legend-pos>#<?= $lgPos ?></span>
                <div class="vf-legend-mgr-arrows">
                  <button type="button" class="vf-icon-btn" data-vf-legend-move="up" title="Przesuń wyżej" aria-label="Przesuń grupę wyżej">↑</button>
                  <button type="button" class="vf-icon-btn" data-vf-legend-move="down" title="Przesuń niżej" aria-label="Przesuń grupę niżej">↓</button>
                </div>
                <div class="vf-legend-mgr-info">
                  <span class="vf-legend-mgr-name">
                    <?= View::formatUsername($lgName, $lgColor, $lgPrefix, $lgSuffix, $lgName) ?>
                  </span>
                  <?php if ((int) ($lg['is_admin'] ?? 0) === 1): ?>
                    <span class="vf-u-s115 vf-muted">· Admin</span>
                  <?php elseif ((int) ($lg['is_moderator'] ?? 0) === 1): ?>
                    <span class="vf-u-s115 vf-muted">· Mod</span>
                  <?php endif; ?>
                </div>
                <label class="vf-legend-mgr-parent">
                  <span class="vf-u-s50 vf-muted">Poziom:</span>
                  <select name="legend[<?= $lgId ?>][parent_group_id]" class="vf-input vf-legend-mgr-select" data-vf-legend-parent>
                    <option value="0"<?= $lgParentId === 0 ? ' selected' : '' ?>>Główna grupa</option>
                    <?php foreach ($legendGroupsSorted as $pg): ?>
                      <?php if ((int) $pg['id'] === $lgId) { continue; } ?>
                      <option value="<?= (int) $pg['id'] ?>"<?= $lgParentId === (int) $pg['id'] ? ' selected' : '' ?>>
                        Podgrupa: <?= View::e((string) $pg['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-legend-remove-btn" data-vf-legend-remove title="Usuń grupę z legendy">Usuń</button>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="vf-legend-empty-note" data-vf-legend-empty<?= $activeLegendGroups !== [] ? ' hidden' : '' ?>>
            Brak grup w legendzie. Wybierz grupę powyżej i kliknij „+ Dodaj grupę do legendy”.
          </div>

          <div data-vf-legend-hidden-pool hidden>
            <?php foreach ($inactiveLegendGroups as $ig): ?>
              <?php
                $igId = (int) $ig['id'];
                $igName = (string) ($ig['name'] ?? 'Grupa');
                $igColor = (string) ($ig['color_hex'] ?? '#2563eb');
                $igPrefix = (string) ($ig['prefix_html'] ?? '');
                $igSuffix = (string) ($ig['suffix_html'] ?? '');
                $igParentId = !empty($ig['parent_group_id']) ? (int) $ig['parent_group_id'] : 0;
              ?>
              <div
                class="vf-legend-mgr-row"
                draggable="true"
                data-vf-legend-row
                data-group-id="<?= $igId ?>"
                data-group-name="<?= View::e($igName) ?>"
                data-group-color="<?= View::e($igColor) ?>"
                data-group-prefix="<?= View::e($igPrefix) ?>"
                data-group-suffix="<?= View::e($igSuffix) ?>"
                data-is-admin="<?= (int) ($ig['is_admin'] ?? 0) ?>"
                data-is-mod="<?= (int) ($ig['is_moderator'] ?? 0) ?>"
              >
                <input type="hidden" name="legend[<?= $igId ?>][legend_order]" value="999" data-vf-legend-order>
                <input type="hidden" name="legend[<?= $igId ?>][show_in_legend]" value="0" data-vf-legend-visible-input>
                <span class="vf-legend-mgr-handle" title="Przeciągnij, aby zmienić pozycję" aria-hidden="true">⋮⋮</span>
                <span class="vf-legend-mgr-pos" data-vf-legend-pos>#</span>
                <div class="vf-legend-mgr-arrows">
                  <button type="button" class="vf-icon-btn" data-vf-legend-move="up" title="Przesuń wyżej" aria-label="Przesuń grupę wyżej">↑</button>
                  <button type="button" class="vf-icon-btn" data-vf-legend-move="down" title="Przesuń niżej" aria-label="Przesuń grupę niżej">↓</button>
                </div>
                <div class="vf-legend-mgr-info">
                  <span class="vf-legend-mgr-name">
                    <?= View::formatUsername($igName, $igColor, $igPrefix, $igSuffix, $igName) ?>
                  </span>
                  <?php if ((int) ($ig['is_admin'] ?? 0) === 1): ?>
                    <span class="vf-u-s115 vf-muted">· Admin</span>
                  <?php elseif ((int) ($ig['is_moderator'] ?? 0) === 1): ?>
                    <span class="vf-u-s115 vf-muted">· Mod</span>
                  <?php endif; ?>
                </div>
                <label class="vf-legend-mgr-parent">
                  <span class="vf-u-s50 vf-muted">Poziom:</span>
                  <select name="legend[<?= $igId ?>][parent_group_id]" class="vf-input vf-legend-mgr-select" data-vf-legend-parent>
                    <option value="0"<?= $igParentId === 0 ? ' selected' : '' ?>>Główna grupa</option>
                    <?php foreach ($legendGroupsSorted as $pg): ?>
                      <?php if ((int) $pg['id'] === $igId) { continue; } ?>
                      <option value="<?= (int) $pg['id'] ?>"<?= $igParentId === (int) $pg['id'] ? ' selected' : '' ?>>
                        Podgrupa: <?= View::e((string) $pg['name']) ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-legend-remove-btn" data-vf-legend-remove title="Usuń grupę z legendy">Usuń</button>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="vf-legend-mgr-foot">
            <span class="vf-u-s116 vf-muted">Zmiany zostaną zapisane w bazie danych i natychmiast zaktualizują legendę na stronie głównej.</span>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz układ Legendy grup</button>
          </div>
        </form>
      </section>

    <?php elseif ($tab === 'reactions'): ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Dodaj własną reakcję (Emoji lub własna grafika PNG/WebP/GIF)</div>
        <form method="post" action="/admin/reactions/create" enctype="multipart/form-data" class="vf-u-s117">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Kod reakcji (np. fire_pro)
            <input type="text" name="code" class="vf-input" placeholder="fire_pro" required>
          </label>
          <label>Etykieta wyświetlana
            <input type="text" name="label" class="vf-input" placeholder="Ogień!" required>
          </label>
          <label>Emoji (np. 🔥)
            <input type="text" name="emoji" class="vf-input" placeholder="🔥" maxlength="16">
          </label>
          <label>Punkty reputacji
            <input type="number" name="points" class="vf-input" value="1" min="-10" max="50">
          </label>
          <label>Link do własnej ikony (opcjonalnie)
            <input type="url" name="icon_url" class="vf-input" placeholder="https://.../ikona.png">
          </label>
          <label>Lub prześlij grafikę (max 512 KB)
            <input type="file" name="icon_file" class="vf-input" accept="image/png,image/webp,image/gif,image/jpeg">
          </label>
          <div class="vf-u-s118">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">+ Dodaj własną reakcję</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span class="vf-acp-head-title">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
            <span>Aktywne reakcje społeczności (<?= count($reactionDefs) ?>)</span>
          </span>
          <span class="vf-u-s3 vf-muted">Edytuj etykiety, ikony i punktację reputacji</span>
        </div>
        <div class="vf-acp-reactions-grid">
          <?php foreach ($reactionDefs as $r): ?>
            <?php
              $rColor = View::reactionColorHex($r);
              $rPts = (int) ($r['points'] ?? 0);
            ?>
            <article class="vf-acp-reaction-card" data-vf-style="--vf-react-color:<?= View::e($rColor) ?>;">
              <div class="vf-acp-reaction-card-head">
                <div class="vf-acp-reaction-head-left">
                  <span class="vf-acp-reaction-preview" aria-hidden="true"><?= View::renderReactionIcon($r, 24) ?></span>
                  <div class="vf-acp-reaction-meta">
                    <strong><?= View::e((string) $r['label']) ?></strong>
                    <code><?= View::e((string) $r['code']) ?></code>
                  </div>
                </div>
                <span class="vf-acp-reaction-pts<?= $rPts < 0 ? ' is-neg' : ($rPts > 0 ? ' is-pos' : '') ?>">
                  <?= $rPts > 0 ? ('+' . $rPts) : $rPts ?> pkt
                </span>
              </div>

              <form method="post" action="/admin/reactions/save" enctype="multipart/form-data" class="vf-acp-reaction-form" id="vf-rx-save-<?= (int) $r['id'] ?>">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <div class="vf-acp-reaction-fields">
                  <label>Etykieta
                    <input type="text" name="label" class="vf-input" value="<?= View::e((string) $r['label']) ?>" required>
                  </label>
                  <label>Emoji
                    <input type="text" name="emoji" class="vf-input" value="<?= View::e((string) ($r['emoji'] ?? '')) ?>" placeholder="👍" maxlength="16">
                  </label>
                  <label>Punkty reputacji
                    <input type="number" name="points" class="vf-input" value="<?= $rPts ?>" min="-10" max="50">
                  </label>
                  <label>URL grafiki (opcjonalnie)
                    <input type="text" name="icon_url" class="vf-input" value="<?= View::e((string) ($r['icon_url'] ?? '')) ?>" placeholder="https://.../ikona.png">
                  </label>
                  <label class="vf-acp-reaction-file-field">Nowy plik ikony (PNG/WebP/GIF)
                    <input type="file" name="icon_file" class="vf-input" accept="image/png,image/webp,image/gif,image/jpeg">
                  </label>
                </div>
              </form>

              <div class="vf-acp-reaction-foot">
                <button type="submit" form="vf-rx-save-<?= (int) $r['id'] ?>" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz zmiany</button>
                <?php if (count($reactionDefs) > 1): ?>
                  <form method="post" action="/admin/reactions/delete" class="vf-u-s14">
                    <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                    <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-status-danger">Usuń</button>
                  </form>
                <?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

    <?php elseif ($tab === 'emojis'): ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Dodaj własne emoji społeczności (działa w czacie, wiadomościach i edytorze jako :kod:)</div>
        <form method="post" action="/admin/emojis/save" enctype="multipart/form-data" class="vf-u-s129">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Kod shortcode (np. gg lub fire_pro)
            <input type="text" name="code" class="vf-input" placeholder="gg" pattern="[A-Za-z0-9_]{2,32}" required>
          </label>
          <label>Nazwa opisowa
            <input type="text" name="label" class="vf-input" placeholder="Good Game" required>
          </label>
          <label>Kategoria
            <input type="text" name="category" class="vf-input" value="Społeczność" placeholder="Społeczność / Gaming">
          </label>
          <label>Adres obrazka (PNG/WebP/GIF)
            <input type="url" name="image_url" class="vf-input" placeholder="https://.../emoji.png">
          </label>
          <label>Lub prześlij plik z dysku (max 512 KB)
            <input type="file" name="emoji_file" class="vf-input" accept="image/png,image/webp,image/gif,image/jpeg">
          </label>
          <div class="vf-u-s130">
            <span class="vf-u-s116 vf-muted">Użytkownicy mogą wstawiać emoji przez selektor „Własne” albo wpisując <code>:kod:</code> w czacie, postach i PW.</span>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">+ Dodaj własne emoji</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Biblioteka własnych emoji (<?= (int) ($customEmojisTotal ?? count($customEmojiList ?? [])) ?>)</div>
        <?php if (empty($customEmojiList)): ?>
          <div class="vf-row"><span class="vf-muted">Brak własnych emoji. Dodaj pierwsze powyżej, aby pojawiło się w selektorach społeczności.</span></div>
        <?php else: ?>
          <div class="vf-admin-emoji-grid">
            <?php foreach ($customEmojiList as $ce): ?>
              <?php $ceImg = View::safeMediaUrl($ce['image_url'] ?? null); ?>
              <div class="vf-admin-emoji-card">
                <div class="vf-admin-emoji-preview">
                  <?php if ($ceImg !== null): ?>
                    <img src="<?= View::e($ceImg) ?>" alt=":<?= View::e((string) $ce['code']) ?>:" loading="lazy">
                  <?php endif; ?>
                </div>
                <div class="vf-u-s131">
                  <div class="vf-u-s132"><code>:<?= View::e((string) $ce['code']) ?>:</code></div>
                  <div class="vf-u-s133 vf-muted"><?= View::e((string) $ce['label']) ?> · <?= View::e((string) ($ce['category'] ?? 'Społeczność')) ?></div>
                </div>
                <form method="post" action="/admin/emojis/delete" class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $ce['id'] ?>">
                  <button type="submit" class="vf-u-s43 vf-btn vf-btn-sm vf-btn-secondary">Usuń</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
          <?= View::renderPagination(
            (int) ($emojisPage ?? 1),
            (int) ($customEmojisTotal ?? count($customEmojiList ?? [])),
            (int) ($emojisPerPage ?? 18),
            '/admin?tab=emojis',
            'emoji'
          ) ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'challenges'): ?>
      <?php
        $actionLabels = [
          'visit_forum'   => 'Codzienne zameldowanie (1 klik)',
          'post_reply'    => 'Napisanie odpowiedzi w tematach',
          'create_topic'  => 'Założenie nowego tematu',
          'give_reaction' => 'Przyznanie reakcji na poście',
          'chat_message'  => 'Wiadomość na czacie na żywo',
        ];
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Dodaj codzienne wyzwanie społeczności</div>
        <form method="post" action="/admin/challenges/save" class="vf-u-s129">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Tytuł wyzwania
            <input type="text" name="title" class="vf-input" placeholder="Np. Pomocna dłoń" required>
          </label>
          <label>Typ aktywności
            <select name="action_type" class="vf-input">
              <?php foreach ($actionLabels as $ak => $al): ?>
                <option value="<?= View::e($ak) ?>"><?= View::e($al) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Cel liczbowy (ile razy)
            <input type="number" name="target_count" class="vf-input" value="1" min="1" max="100">
          </label>
          <label>Nagroda (punkty reputacji)
            <input type="number" name="reward_points" class="vf-input" value="3" min="1" max="100">
          </label>
          <label>Kolor akcentu
            <input type="color" name="color_hex" class="vf-u-s134 vf-input" value="#2563eb">
          </label>
          <label>Kolejność
            <input type="number" name="position" class="vf-input" value="10" min="0" max="999">
          </label>
          <label class="vf-u-s135">Opis wyzwania
            <input type="text" name="description" class="vf-input" placeholder="Krótka zachęta wyświetlona użytkownikom na stronie głównej">
          </label>
          <div class="vf-u-s136">
            <label class="vf-u-s137">
              <input type="checkbox" name="is_active" value="1" checked> Aktywne wyzwanie
            </label>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">+ Zapisz wyzwanie</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Skonfigurowane wyzwania codzienne (<?= count($dailyChallenges ?? []) ?>)</div>
        <?php if (empty($dailyChallenges)): ?>
          <div class="vf-row"><span class="vf-muted">Brak zdefiniowanych wyzwań codziennych.</span></div>
        <?php else: ?>
          <?php foreach ($dailyChallenges as $ch): ?>
            <div class="vf-u-s119 vf-row">
              <form method="post" action="/admin/challenges/save" class="vf-u-s138">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $ch['id'] ?>">
                <input type="hidden" name="icon" value="<?= View::e((string) ($ch['icon'] ?? 'flame')) ?>">
                <input type="color" name="color_hex" class="vf-u-s139 vf-input" value="<?= View::e(View::safeGroupColor($ch['color_hex'] ?? '#2563eb', '#2563eb')) ?>">
                <input type="text" name="title" class="vf-u-s126 vf-input" value="<?= View::e((string) $ch['title']) ?>" required>
                <input type="text" name="description" class="vf-u-s140 vf-input" value="<?= View::e((string) ($ch['description'] ?? '')) ?>" placeholder="Opis">
                <select name="action_type" class="vf-u-s141 vf-input">
                  <?php foreach ($actionLabels as $ak => $al): ?>
                    <option value="<?= View::e($ak) ?>"<?= ($ch['action_type'] ?? '') === $ak ? ' selected' : '' ?>><?= View::e($al) ?></option>
                  <?php endforeach; ?>
                </select>
                <label class="vf-u-s17 vf-muted">Cel:<input type="number" name="target_count" class="vf-u-s142 vf-input" value="<?= (int) $ch['target_count'] ?>" min="1" max="100"></label>
                <label class="vf-u-s17 vf-muted">Pkt:<input type="number" name="reward_points" class="vf-u-s142 vf-input" value="<?= (int) $ch['reward_points'] ?>" min="1" max="100"></label>
                <input type="hidden" name="position" value="<?= (int) ($ch['position'] ?? 0) ?>">
                <label class="vf-u-s116 vf-muted"><input type="checkbox" name="is_active" value="1"<?= (int) ($ch['is_active'] ?? 1) === 1 ? ' checked' : '' ?>> Aktywne</label>
                <button type="submit" class="vf-btn vf-btn-sm">Zapisz</button>
              </form>
              <form method="post" action="/admin/challenges/delete" class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= (int) $ch['id'] ?>">
                <button type="submit" class="vf-u-s43 vf-btn vf-btn-sm vf-btn-secondary">Usuń</button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'menu'): ?>
      <?php
        $visOptions = [
          'all'     => 'Wszyscy',
          'members' => 'Tylko zalogowani',
          'guests'  => 'Tylko goście',
          'staff'   => 'Tylko kadra (Mod/Admin)',
        ];
        $iconOptions = [
          'forum'     => 'Forum (Dymek)',
          'bans'      => 'Bany CS 1.6 (AMXBans)',
          'donations' => 'Dotacje (Serce)',
          'activity'  => 'Aktywność (Puls)',
          'members'   => 'Użytkownicy',
          'bookmarks' => 'Zapisane (Zakładka)',
          'mod'       => 'ModCP (Tarcza)',
          'acp'       => 'ACP (Koło zębate)',
          'migrator'  => 'Migrator (Baza)',
          'star'      => 'Gwiazda',
          'trophy'    => 'Puchar',
          'heart'     => 'Serce',
          'link'      => 'Link zewnętrzny',
        ];
        $previewDesktop = array_values(array_filter($navMenuList, static fn (array $it): bool => !empty($it['enabled'])));
        $previewMobile = array_slice(
          array_values(array_filter($previewDesktop, static fn (array $it): bool => !empty($it['show_on_mobile']))),
          0,
          4
        );
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-u-s12 vf-card-head">
          <span>Podgląd ujednoliconego menu (Desktop + dolny pasek Mobile)</span>
          <form method="post" action="/admin/menu/save" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <input type="hidden" name="menu_action" value="reset">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Przywróć domyślne menu</button>
          </form>
        </div>
        <div class="vf-u-s16">
          <div>
            <div class="vf-u-s143 vf-muted">Pasek górny (Desktop)</div>
            <div class="vf-menu-preview-bar">
              <?php foreach ($previewDesktop as $pvItem): ?>
                <span class="vf-menu-preview-link">
                  <span><?= View::e((string) ($pvItem['label'] ?? 'Link')) ?></span>
                  <?php if (trim((string) ($pvItem['badge'] ?? '')) !== ''): ?>
                    <span class="vf-nav-badge"><?= View::e((string) $pvItem['badge']) ?></span>
                  <?php endif; ?>
                </span>
              <?php endforeach; ?>
            </div>
          </div>
          <div>
            <div class="vf-u-s143 vf-muted">Dolny pasek ekranu (Mobile — max 4 przypięte + „Więcej”)</div>
            <div class="vf-mobile-preview-bar">
              <?php foreach ($previewMobile as $pmItem): ?>
                <span class="vf-mobile-preview-tab">
                  <strong><?= View::e((string) ($pmItem['label'] ?? 'Link')) ?></strong>
                  <small class="vf-muted"><?= View::e((string) ($pmItem['href'] ?? $pmItem['url'] ?? '/')) ?></small>
                </span>
              <?php endforeach; ?>
              <span class="vf-mobile-preview-tab is-more">
                <strong>••• Więcej</strong>
                <small class="vf-muted">szuflada</small>
              </span>
            </div>
          </div>
        </div>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Dodaj nową pozycję do menu (Desktop + Mobile)</div>
        <form method="post" action="/admin/menu/save" class="vf-u-s144">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="menu_action" value="add">
          <label>Etykieta linku
            <input type="text" name="label" class="vf-input" maxlength="40" required placeholder="np. Regulamin / Discord">
          </label>
          <label>Adres URL (wewnętrzny lub https://)
            <input type="text" name="href" class="vf-input" maxlength="220" required placeholder="np. /donations lub https://discord.gg/...">
          </label>
          <label>Ikona
            <select name="icon" class="vf-input">
              <?php foreach ($iconOptions as $ik => $il): ?>
                <option value="<?= View::e($ik) ?>"><?= View::e($il) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Widoczność
            <select name="visibility" class="vf-input">
              <?php foreach ($visOptions as $vk => $vl): ?>
                <option value="<?= View::e($vk) ?>"><?= View::e($vl) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Krótka plakietka (opcjonalnie)
            <input type="text" name="badge" class="vf-input" maxlength="14" placeholder="np. NOWE / VIP">
          </label>
          <label class="vf-u-s145 vf-muted">
            <input type="checkbox" name="show_on_mobile" value="1" checked> Przypnij na dole (Mobile)
          </label>
          <label class="vf-u-s145 vf-muted">
            <input type="checkbox" name="new_tab" value="1"> Otwórz w nowej karcie
          </label>
          <div>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">+ Dodaj do menu</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-u-s12 vf-card-head">
          <span>Zarządzanie kolejnością i pozycjami menu (<?= count($navMenuList) ?>)</span>
          <span class="vf-u-s3 vf-muted">Jedna lista steruje paskiem górnym Desktop oraz dolnym paskiem Mobile</span>
        </div>
        <form method="post" action="/admin/menu/save" class="vf-u-s146">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="menu_action" value="save_all" data-vf-menu-action>
          <?php foreach ($navMenuList as $idx => $mItem): ?>
            <?php
              $mid = (string) ($mItem['id'] ?? ('nav_' . $idx));
              $mHrefVal = (string) ($mItem['href'] ?? $mItem['url'] ?? '/');
              $mIconVal = (string) ($mItem['icon'] ?? 'link');
            ?>
            <div class="vf-menu-editor-row<?= empty($mItem['enabled']) ? ' is-disabled' : '' ?>">
              <input type="hidden" name="items[<?= $idx ?>][id]" value="<?= View::e($mid) ?>">
              <div class="vf-menu-order-btns">
                <button type="submit" name="menu_action" value="move_up" class="vf-icon-btn" data-vf-menu-btn="move_up" data-vf-menu-item-id="<?= View::e($mid) ?>" <?= $idx === 0 ? 'disabled' : '' ?> title="Przesuń wyżej" aria-label="Przesuń wyżej"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg></button>
                <button type="submit" name="menu_action" value="move_down" class="vf-icon-btn" data-vf-menu-btn="move_down" data-vf-menu-item-id="<?= View::e($mid) ?>" <?= $idx === count($navMenuList) - 1 ? 'disabled' : '' ?> title="Przesuń niżej" aria-label="Przesuń niżej"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></button>
              </div>
              <input type="text" name="items[<?= $idx ?>][label]" class="vf-u-s147 vf-input" value="<?= View::e((string) ($mItem['label'] ?? '')) ?>" placeholder="Etykieta" required>
              <input type="text" name="items[<?= $idx ?>][href]" class="vf-u-s148 vf-input" value="<?= View::e($mHrefVal) ?>" placeholder="/sciezka lub https://" required>
              <select name="items[<?= $idx ?>][icon]" class="vf-u-s149 vf-input" aria-label="Ikona">
                <?php foreach ($iconOptions as $ik => $il): ?>
                  <option value="<?= View::e($ik) ?>"<?= $mIconVal === $ik ? ' selected' : '' ?>><?= View::e($il) ?></option>
                <?php endforeach; ?>
              </select>
              <input type="text" name="items[<?= $idx ?>][badge]" class="vf-u-s150 vf-input" value="<?= View::e((string) ($mItem['badge'] ?? '')) ?>" placeholder="Plakietka">
              <select name="items[<?= $idx ?>][visibility]" class="vf-u-s151 vf-input">
                <?php foreach ($visOptions as $vk => $vl): ?>
                  <option value="<?= View::e($vk) ?>"<?= (string) ($mItem['visibility'] ?? 'all') === $vk ? ' selected' : '' ?>><?= View::e($vl) ?></option>
                <?php endforeach; ?>
              </select>
              <label class="vf-u-s152 vf-muted" title="Pokaż na dolnym pasku ekranu na telefonach">
                <input type="checkbox" name="items[<?= $idx ?>][show_on_mobile]" value="1"<?= !empty($mItem['show_on_mobile']) ? ' checked' : '' ?>> Mobile
              </label>
              <label class="vf-u-s152 vf-muted">
                <input type="checkbox" name="items[<?= $idx ?>][new_tab]" value="1"<?= !empty($mItem['new_tab']) ? ' checked' : '' ?>> _blank
              </label>
              <label class="vf-u-s152 vf-muted">
                <input type="checkbox" name="items[<?= $idx ?>][enabled]" value="1"<?= !empty($mItem['enabled']) ? ' checked' : '' ?>> Aktywny
              </label>
              <button type="submit" name="menu_action" value="delete" class="vf-u-s43 vf-btn vf-btn-sm vf-btn-secondary" data-vf-menu-btn="delete" data-vf-menu-item-id="<?= View::e($mid) ?>">Usuń</button>
            </div>
          <?php endforeach; ?>
          <input type="hidden" name="item_id" value="" data-vf-menu-target-id>
          <div class="vf-u-s153">
            <button type="submit" name="menu_action" value="save_all" data-vf-menu-btn="save_all" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz zmiany w menu</button>
          </div>
        </form>
      </section>

    <?php elseif ($tab === 'donations'): ?>
      <?php
        $donEnabled = ($settings['donations_enabled'] ?? '1') === '1';
        $donMode = (string) ($settings['paypal_mode'] ?? 'sandbox');
        $donClientId = (string) ($settings['paypal_client_id'] ?? '');
        $donCurrency = strtoupper((string) ($settings['donation_currency'] ?? 'PLN'));
        $donGoal = (int) ($settings['donation_monthly_goal'] ?? 500);
        $donPresets = (string) ($settings['donation_presets'] ?? '10,25,50,100');
        $donMinAmt = (int) ($settings['donation_min_amount'] ?? 5);
        $donRepBonus = (int) ($settings['donation_rep_bonus'] ?? 15);
        $donAllowAnon = ($settings['donation_allow_anonymous'] ?? '1') === '1';
        $donAutoTopic = ($settings['donation_auto_topic'] ?? '1') === '1';
        $donForumId = (int) ($settings['donation_forum_id'] ?? 0);
        $donTopicTitle = (string) ($settings['donation_topic_title'] ?? 'Dziękujemy za dotację: {donor} ({amount} {currency})!');
        $donTopicBody = (string) ($settings['donation_topic_body'] ?? '<p><strong>{donor}</strong> wsparł(a) forum kwotą <strong>{amount} {currency}</strong> przez PayPal!</p><p>Wiadomość: <em>{message}</em></p><p>Dziękujemy za wsparcie rozwoju społeczności!</p>');
        $donDesc = (string) ($settings['donation_description'] ?? 'Każda wpłata pomaga utrzymać szybki serwer, kopie zapasowe i rozwój nowych funkcji społeczności.');
        $donSummaryRaised = (float) ($donationSummary['raised'] ?? 0);
        $donSummaryCount = (int) ($donationSummary['count'] ?? 0);
        $donSummaryTotal = (float) ($donationSummary['total_all_time'] ?? 0);
        $nonCategoryForums = array_values(array_filter($forums, static fn (array $f): bool => empty($f['is_category'])));
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-u-s12 vf-card-head">
          <span>Konfiguracja API PayPal Orders v2 i Panelu Dotacji</span>
          <div class="vf-u-s154">
            <a href="/donations" class="vf-btn vf-btn-sm vf-btn-secondary">Otwórz Panel Dotacji →</a>
            <form method="post" action="/admin/donations/test" class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <button type="submit" class="vf-btn vf-btn-sm">Testuj połączenie z API PayPal</button>
            </form>
          </div>
        </div>
        <div class="vf-u-s155">
          <div>
            <div class="vf-u-s17 vf-muted">Zebrano (30 dni)</div>
            <strong class="vf-u-s156"><?= View::e(number_format($donSummaryRaised, 2, '.', '') . ' ' . $donCurrency) ?></strong>
          </div>
          <div>
            <div class="vf-u-s17 vf-muted">Cel miesięczny</div>
            <strong class="vf-u-s156"><?= (int) $donGoal ?> <?= View::e($donCurrency) ?></strong>
          </div>
          <div>
            <div class="vf-u-s17 vf-muted">Wpłat (30 dni)</div>
            <strong class="vf-u-s156"><?= $donSummaryCount ?></strong>
          </div>
          <div>
            <div class="vf-u-s17 vf-muted">Łącznie od początku</div>
            <strong class="vf-u-s156"><?= View::e(number_format($donSummaryTotal, 2, '.', '') . ' ' . $donCurrency) ?></strong>
          </div>
        </div>

        <form method="post" action="/admin/donations/save" class="vf-u-s157">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">

          <?php if (!empty($paypalEnvOverride)): ?>
            <div class="vf-u-s14 vf-alert-success">
              Wykryto aktywne zmienne środowiskowe <code>PAYPAL_CLIENT_ID</code> / <code>PAYPAL_CLIENT_SECRET</code> w pliku <code>.env</code> — mają one priorytet nad polami poniżej.
            </div>
          <?php endif; ?>

          <div class="vf-u-s158">
            <label class="vf-u-s159">
              <input type="checkbox" name="donations_enabled" value="1"<?= $donEnabled ? ' checked' : '' ?>> Włącz moduł dotacji na forum
            </label>
            <label>Tryb API PayPal
              <select name="paypal_mode" class="vf-input">
                <option value="sandbox"<?= $donMode === 'sandbox' ? ' selected' : '' ?>>Sandbox (testowy — api-m.sandbox.paypal.com)</option>
                <option value="live"<?= $donMode === 'live' ? ' selected' : '' ?>>Live (produkcyjny — api-m.paypal.com)</option>
              </select>
            </label>
            <label>Waluta dotacji
              <select name="donation_currency" class="vf-input">
                <?php foreach (['PLN', 'EUR', 'USD', 'GBP'] as $curOpt): ?>
                  <option value="<?= $curOpt ?>"<?= $donCurrency === $curOpt ? ' selected' : '' ?>><?= $curOpt ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <div class="vf-u-s160">
            <label>PayPal Client ID
              <input type="text" name="paypal_client_id" class="vf-input" value="<?= View::e($donClientId) ?>" placeholder="A21AA... (z developer.paypal.com)">
            </label>
            <div>
              <label class="vf-u-s72">
                PayPal Client Secret
                <?php if (!empty($paypalSecretSet)): ?>
                  <span class="vf-u-s161">● Zapisany (ukryty)</span>
                <?php else: ?>
                  <span class="vf-u-s162">● Brak sekretu</span>
                <?php endif; ?>
                <input type="password" name="paypal_client_secret" class="vf-input" value="" autocomplete="new-password" placeholder="<?= !empty($paypalSecretSet) ? 'Zostaw puste, aby zachować obecny sekret' : 'Wklej PayPal Client Secret' ?>">
              </label>
              <?php if (!empty($paypalSecretSet)): ?>
                <label class="vf-u-s163 vf-muted">
                  <input type="checkbox" name="clear_paypal_secret" value="1"> Wyczyść zapisany sekret
                </label>
              <?php endif; ?>
            </div>
          </div>

          <div class="vf-u-s164">
            <label>Cel miesięczny (<?= View::e($donCurrency) ?>)
              <input type="number" name="donation_monthly_goal" class="vf-input" min="10" max="1000000" value="<?= $donGoal ?>">
            </label>
            <label>Szybkie kwoty (CSV)
              <input type="text" name="donation_presets" class="vf-input" value="<?= View::e($donPresets) ?>" placeholder="10,25,50,100">
            </label>
            <label>Minimalna kwota
              <input type="number" name="donation_min_amount" class="vf-input" min="1" max="1000" value="<?= $donMinAmt ?>">
            </label>
            <label>Domyślny bonus rep (+pkt, gdy brak progów)
              <input type="number" name="donation_rep_bonus" class="vf-input" min="0" max="5000" value="<?= $donRepBonus ?>">
            </label>
          </div>

          <?php
            $donRepTiers = \VeloForum\Controller\DonationController::parseReputationTiers($settings);
          ?>
          <div class="vf-subbox vf-don-tiers-acp" data-vf-don-tiers-editor data-currency="<?= View::e($donCurrency) ?>">
            <div class="vf-don-tiers-acp-head">
              <div>
                <strong>Progi reputacji za wpłaty</strong>
                <div class="vf-u-s74 vf-muted">Ustaw ile punktów reputacji otrzyma użytkownik od danej kwoty (system wybiera najwyższy spełniony próg; gdy lista jest pusta, działa domyślny bonus powyżej).</div>
              </div>
              <div class="vf-don-tiers-acp-actions">
                <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-don-tier-defaults>Wczytaj przykładowe</button>
                <button type="button" class="vf-btn vf-btn-sm" data-vf-don-tier-add>+ Dodaj próg</button>
              </div>
            </div>
            <div class="vf-don-tiers-rows" data-vf-don-tiers-rows>
              <?php if (empty($donRepTiers)): ?>
                <div class="vf-muted vf-u-s74" data-vf-don-tiers-empty>Brak skonfigurowanych progów — aktualnie każda wpłata daje stałe +<?= $donRepBonus ?> pkt reputacji. Kliknij „+ Dodaj próg” lub „Wczytaj przykładowe”.</div>
              <?php else: ?>
                <?php foreach ($donRepTiers as $tier): ?>
                  <?php $tMinStr = rtrim(rtrim(number_format((float) $tier['min_amount'], 2, '.', ''), '0'), '.'); ?>
                  <div class="vf-don-tier-row" data-vf-don-tier-row>
                    <label>Od kwoty (<?= View::e($donCurrency) ?>)
                      <input type="number" step="0.01" min="1" max="10000" name="rep_tier_min[]" class="vf-input" value="<?= View::e($tMinStr) ?>" required>
                    </label>
                    <label>Reputacja (+pkt)
                      <input type="number" min="0" max="10000" name="rep_tier_pts[]" class="vf-input" value="<?= (int) $tier['rep'] ?>" required>
                    </label>
                    <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-don-tier-del" data-vf-don-tier-del aria-label="Usuń próg">Usuń</button>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <label>Opis zachęcający na stronie dotacji
            <textarea name="donation_description" rows="2" maxlength="500" class="vf-input"><?= View::e($donDesc) ?></textarea>
          </label>

          <label class="vf-u-s165 vf-muted">
            <input type="checkbox" name="donation_allow_anonymous" value="1"<?= $donAllowAnon ? ' checked' : '' ?>> Pozwól darczyńcom ukryć swój nick („Anonimowy darczyńca”)
          </label>

          <div class="vf-u-s166 vf-subbox">
            <div class="vf-u-s12">
              <strong>Automatyczny temat po każdej potwierdzonej dotacji</strong>
              <label class="vf-u-s167">
                <input type="checkbox" name="donation_auto_topic" value="1"<?= $donAutoTopic ? ' checked' : '' ?>> Twórz temat automatycznie
              </label>
            </div>
            <label>Docelowy dział, w którym pojawi się temat z podziękowaniem
              <select name="donation_forum_id" class="vf-input">
                <option value="0">— Wybierz dział (lub pierwszy dostępny) —</option>
                <?php foreach ($nonCategoryForums as $fOpt): ?>
                  <option value="<?= (int) $fOpt['id'] ?>"<?= $donForumId === (int) $fOpt['id'] ? ' selected' : '' ?>>
                    <?= View::e((string) $fOpt['name']) ?> (#<?= (int) $fOpt['id'] ?>)
                  </option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Szablon tytułu tematu <span class="vf-u-s168 vf-muted">(zmienne: <code>{donor}</code>, <code>{amount}</code>, <code>{currency}</code>, <code>{order_id}</code>)</span>
              <input type="text" name="donation_topic_title" class="vf-input" maxlength="200" value="<?= View::e($donTopicTitle) ?>">
            </label>
            <label>Szablon treści pierwszego posta (HTML) <span class="vf-u-s168 vf-muted">(dodatkowo <code>{message}</code>)</span>
              <textarea name="donation_topic_body" rows="4" maxlength="2500" class="vf-input"><?= View::e($donTopicBody) ?></textarea>
            </label>
          </div>

          <div class="vf-u-s84">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz ustawienia Dotacji i PayPal</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Dodaj ręczną dotację (np. przelew / BLIK / gotówka)</div>
        <form method="post" action="/admin/donations/manual" class="vf-u-s65">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Nick darczyńcy
            <input type="text" name="donor_name" class="vf-input" required maxlength="60" placeholder="np. Marek_Dev">
          </label>
          <label>Kwota (<?= View::e($donCurrency) ?>)
            <input type="number" name="amount" class="vf-input" step="0.01" min="1" max="10000" required placeholder="50">
          </label>
          <label>Wiadomość (opcjonalna)
            <input type="text" name="message" class="vf-input" maxlength="240" placeholder="Na utrzymanie serwera">
          </label>
          <label class="vf-u-s145 vf-muted">
            <input type="checkbox" name="create_topic" value="1" checked> Utwórz temat w wybranym dziale
          </label>
          <div>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">+ Zapisz wpłatę</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Rejestr dotacji (<?= count($donationsList ?? []) ?>)</div>
        <div class="vf-u-s30">
          <table class="vf-table">
            <thead>
              <tr>
                <th>ID / PayPal Order</th>
                <th>Darczyńca</th>
                <th>Kwota</th>
                <th>Status</th>
                <th>Wiadomość</th>
                <th>Utworzony temat</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($donationsList)): ?>
                <tr><td colspan="6" class="vf-u-s169 vf-muted">Brak zapisanych dotacji.</td></tr>
              <?php else: ?>
                <?php foreach ($donationsList as $donRow): ?>
                  <tr>
                    <td><code><?= View::e((string) ($donRow['paypal_order_id'] ?? ('#' . (int) $donRow['id']))) ?></code></td>
                    <td>
                      <strong><?= View::e((string) ($donRow['donor_name'] ?? 'Gość')) ?></strong>
                      <?php if (!empty($donRow['is_anonymous'])): ?>
                        <span class="vf-u-s74 vf-muted">(anonimowo)</span>
                      <?php endif; ?>
                    </td>
                    <td class="vf-u-s170">
                      <?= View::e(number_format((float) $donRow['amount'], 2, '.', '') . ' ' . (string) $donRow['currency']) ?>
                    </td>
                    <td>
                      <?php $st = (string) ($donRow['status'] ?? 'pending'); ?>
                      <span class="vf-badge<?= $st === 'completed' ? ' is-status-ok' : ($st === 'cancelled' ? ' is-status-err' : '') ?>">
                        <?= View::e($st === 'completed' ? 'Potwierdzona' : ($st === 'cancelled' ? 'Anulowana' : 'Oczekująca')) ?>
                      </span>
                    </td>
                    <td class="vf-u-s171 vf-muted"><?= View::e((string) ($donRow['message'] ?? '—')) ?></td>
                    <td>
                      <?php if (!empty($donRow['topic_id'])): ?>
                        <a href="/topic/<?= (int) $donRow['topic_id'] ?>-<?= View::e((string) ($donRow['topic_slug'] ?? 'dotacja')) ?>">Temat #<?= (int) $donRow['topic_id'] ?> →</a>
                      <?php else: ?>
                        <span class="vf-muted">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($tab === 'staff_contact'): ?>
      <?php
        $scEnabled = ($settings['staff_contact_enabled'] ?? '1') === '1';
        $scTitle = trim((string) ($settings['staff_contact_title'] ?? '')) !== '' ? (string) $settings['staff_contact_title'] : 'Kontakt z administracją';
        $scSubtitle = (string) ($settings['staff_contact_subtitle'] ?? '');
        $scCtaLabel = (string) ($settings['staff_contact_cta_label'] ?? '');
        $scCtaUrl = (string) ($settings['staff_contact_cta_url'] ?? '');
        $scItems = is_array($staffContactItems ?? null) ? $staffContactItems : [];
        $editSc = is_array($editingStaffContact ?? null) ? $editingStaffContact : null;
        $membersByIdSc = is_array($staffContactMembersMap ?? null) ? $staffContactMembersMap : [];
        foreach (($allMembersBrief ?? []) as $mbRow) {
          $mbRowId = (int) ($mbRow['id'] ?? 0);
          if ($mbRowId > 0 && !isset($membersByIdSc[$mbRowId])) {
            $membersByIdSc[$mbRowId] = $mbRow;
          }
        }
        $scStaffSeed = [];
        foreach (($staffContactStaffList ?? []) as $stM) {
          $scStaffSeed[] = [
            'id'         => (int) ($stM['id'] ?? 0),
            'username'   => (string) ($stM['username'] ?? ''),
            'group_name' => (string) ($stM['group_name'] ?? ''),
            'color_hex'  => View::safeGroupColor($stM['color_hex'] ?? null, '#64748b'),
          ];
        }
        $editScMid = (int) ($editSc['member_id'] ?? 0);
        $editScMem = $editScMid > 0 ? ($membersByIdSc[$editScMid] ?? null) : null;
        $editScNick = $editScMem ? (string) ($editScMem['username'] ?? '') : '';
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <div>
            <span>Moduł „Kontakt z administracją” (Panel boczny)</span>
            <div class="vf-u-s71 vf-muted">Skonfiguruj widget szybkiego kontaktu z ekipą w panelu bocznym forum. Kolejność widżetu ustawisz też w sekcji Wygląd i Moduły.</div>
          </div>
          <a href="/admin?tab=customize" class="vf-btn vf-btn-sm vf-btn-secondary">Kolejność widżetów →</a>
        </div>
        <form method="post" action="/admin/staff-contact/settings" class="vf-u-s27">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div class="vf-acp-form-grid">
            <label class="vf-field">
              <span class="vf-label">Tytuł modułu w panelu bocznym</span>
              <input type="text" name="staff_contact_title" class="vf-input" maxlength="90" value="<?= View::e($scTitle) ?>" placeholder="Kontakt z administracją">
            </label>
            <label class="vf-field">
              <span class="vf-label">Podtytuł / czas odpowiedzi (opcjonalny)</span>
              <input type="text" name="staff_contact_subtitle" class="vf-input" maxlength="180" value="<?= View::e($scSubtitle) ?>" placeholder="np. Masz pytanie lub zgłoszenie? Napisz do opiekuna.">
            </label>
            <label class="vf-field">
              <span class="vf-label">Tekst przycisku CTA na dole modułu (opcjonalny)</span>
              <input type="text" name="staff_contact_cta_label" class="vf-input" maxlength="60" value="<?= View::e($scCtaLabel) ?>" placeholder="np. Dołącz na nasz Discord / Napisz zgłoszenie">
            </label>
            <label class="vf-field">
              <span class="vf-label">Link przycisku CTA (https:// lub /sciezka)</span>
              <input type="text" name="staff_contact_cta_url" class="vf-input" maxlength="260" value="<?= View::e($scCtaUrl) ?>" placeholder="https://discord.gg/... lub /forum/...">
            </label>
          </div>
          <div class="vf-u-s178">
            <label class="vf-checkbox-row">
              <input type="checkbox" name="staff_contact_enabled" value="1"<?= $scEnabled ? ' checked' : '' ?>>
              <span>Włącz widżet „Kontakt z administracją” w panelu bocznym strony głównej</span>
            </label>
            <button type="submit" class="vf-btn">Zapisz ustawienia modułu</button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span><?= $editSc ? 'Edytuj kontakt z administracją' : 'Dodaj opiekuna / kanał kontaktu' ?></span>
          <?php if ($editSc): ?>
            <a href="/admin?tab=staff_contact" class="vf-btn vf-btn-sm vf-btn-secondary">Anuluj edycję</a>
          <?php endif; ?>
        </div>
        <form method="post" action="/admin/staff-contact/save" class="vf-u-s27">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="entry_id" value="<?= View::e((string) ($editSc['id'] ?? '')) ?>">
          <div class="vf-acp-form-grid">
            <div
              class="vf-field vf-sc-picker"
              data-vf-sc-member-picker
              data-vf-sc-staff-seed="<?= View::e(json_encode($scStaffSeed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]') ?>"
            >
              <span class="vf-label">Powiąż konto z forum (wyszukuje wszystkich użytkowników)</span>
              <input type="hidden" name="member_id" value="<?= $editScMid ?>" data-vf-sc-member-id>
              <div class="vf-sc-picker-input-wrap">
                <input
                  type="text"
                  name="member_username"
                  class="vf-input"
                  value="<?= View::e($editScNick) ?>"
                  placeholder="Wpisz nick lub ID (np. Tysiek)..."
                  autocomplete="off"
                  data-vf-sc-member-input
                >
                <button
                  type="button"
                  class="vf-sc-picker-clear"
                  data-vf-sc-member-clear
                  title="Odłącz konto"
                  aria-label="Odłącz konto"
                  <?= $editScMid > 0 ? '' : ' hidden' ?>
                >×</button>
              </div>
              <div class="vf-sc-picker-selected" data-vf-sc-member-badge<?= $editScMid > 0 ? '' : ' hidden' ?>>
                <i class="fa-solid fa-link" aria-hidden="true"></i>
                <span data-vf-sc-member-badge-text>
                  <?php if ($editScMid > 0): ?>
                    Powiązano: <?= View::e($editScNick !== '' ? $editScNick : ('#' . $editScMid)) ?> (#<?= $editScMid ?>)
                  <?php endif; ?>
                </span>
              </div>
              <div class="vf-sc-picker-menu" data-vf-sc-member-results hidden></div>
            </div>
            <label class="vf-field">
              <span class="vf-label">Własna nazwa (gdy nie wybierasz konta lub chcesz nadpisać)</span>
              <input type="text" name="custom_name" class="vf-input" maxlength="80" value="<?= View::e((string) ($editSc['custom_name'] ?? '')) ?>" placeholder="np. Pomoc Techniczna / Tysiek">
            </label>
            <label class="vf-field">
              <span class="vf-label">Rola / stanowisko (opcjonalne)</span>
              <input type="text" name="role_label" class="vf-input" maxlength="60" value="<?= View::e((string) ($editSc['role_label'] ?? '')) ?>" placeholder="np. Właściciel, Opiekun CS 1.6, Moderator">
            </label>
            <label class="vf-field">
              <span class="vf-label">Zakres spraw / specjalizacja</span>
              <input type="text" name="specialty" class="vf-input" maxlength="110" value="<?= View::e((string) ($editSc['specialty'] ?? '')) ?>" placeholder="np. Sprawy VIP, reklamacje, błędy techniczne">
            </label>
            <label class="vf-field">
              <span class="vf-label">Discord (nick do kopiowania 1 kliknięciem)</span>
              <input type="text" name="discord_handle" class="vf-input" maxlength="64" value="<?= View::e((string) ($editSc['discord_handle'] ?? '')) ?>" placeholder="np. tysiek.dev">
            </label>
            <label class="vf-field">
              <span class="vf-label">Link Discord (opcjonalny URL https://...)</span>
              <input type="url" name="discord_url" class="vf-input" maxlength="260" value="<?= View::e((string) ($editSc['discord_url'] ?? '')) ?>" placeholder="https://discord.com/users/...">
            </label>
            <label class="vf-field">
              <span class="vf-label">Profil Steam (URL https://steamcommunity.com/...)</span>
              <input type="url" name="steam_url" class="vf-input" maxlength="260" value="<?= View::e((string) ($editSc['steam_url'] ?? '')) ?>" placeholder="https://steamcommunity.com/id/...">
            </label>
            <label class="vf-field">
              <span class="vf-label">Adres e-mail (opcjonalny)</span>
              <input type="email" name="email" class="vf-input" maxlength="120" value="<?= View::e((string) ($editSc['email'] ?? '')) ?>" placeholder="kontakt@domena.pl">
            </label>
            <label class="vf-field">
              <span class="vf-label">Własny przycisk — etykieta (np. GG, Ticket, TS3)</span>
              <input type="text" name="custom_label" class="vf-input" maxlength="40" value="<?= View::e((string) ($editSc['custom_label'] ?? '')) ?>" placeholder="np. Zgłoś błąd">
            </label>
            <label class="vf-field">
              <span class="vf-label">Własny przycisk — link (https:// lub /sciezka)</span>
              <input type="text" name="custom_url" class="vf-input" maxlength="260" value="<?= View::e((string) ($editSc['custom_url'] ?? '')) ?>" placeholder="https://... lub /messages">
            </label>
            <label class="vf-field">
              <span class="vf-label">Kolor akcentu karty</span>
              <input type="color" name="accent_color" class="vf-input vf-color-input" value="<?= View::e((string) ($editSc['accent_color'] ?? '#2563eb')) ?>">
            </label>
            <div class="vf-field vf-sc-checks-col">
              <label class="vf-checkbox-row">
                <input type="checkbox" name="show_pm" value="1"<?= ($editSc === null || !empty($editSc['show_pm'])) ? ' checked' : '' ?>>
                <span>Pokaż przycisk „PW” (prywatna wiadomość na forum)</span>
              </label>
              <label class="vf-checkbox-row">
                <input type="checkbox" name="is_active" value="1"<?= ($editSc === null || !empty($editSc['is_active'])) ? ' checked' : '' ?>>
                <span>Aktywny (widoczny w panelu bocznym)</span>
              </label>
            </div>
          </div>
          <div class="vf-u-s178">
            <button type="submit" class="vf-btn"><?= $editSc ? 'Zapisz zmiany kontaktu' : '+ Dodaj kontakt do panelu bocznego' ?></button>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Lista kontaktów w panelu bocznym (<?= count($scItems) ?>)</div>
        <?php if ($scItems === []): ?>
          <div class="vf-row"><span class="vf-muted">Nie dodano jeszcze żadnego kontaktu. Użyj formularza powyżej, aby dodać administratorów lub kanały wsparcia.</span></div>
        <?php else: ?>
          <div class="vf-u-s30">
            <table class="vf-table">
              <thead>
                <tr>
                  <th>Osoba / Kanał</th>
                  <th>Rola i zakres</th>
                  <th>Aktywne kanały</th>
                  <th>Status</th>
                  <th>Akcje</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($scItems as $idx => $item): ?>
                  <?php
                    $scMid = (int) ($item['member_id'] ?? 0);
                    $scMem = $scMid > 0 ? ($membersByIdSc[$scMid] ?? null) : null;
                    $scDispName = trim((string) ($item['custom_name'] ?? '')) !== ''
                      ? (string) $item['custom_name']
                      : (string) ($scMem['username'] ?? ('Użytkownik #' . $scMid));
                    $scRole = trim((string) ($item['role_label'] ?? '')) !== ''
                      ? (string) $item['role_label']
                      : (string) ($scMem['group_name'] ?? 'Administracja');
                    $scColor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($item['accent_color'] ?? '')) ? (string) $item['accent_color'] : '#2563eb';
                    $channels = [];
                    if (!empty($item['show_pm']) && $scMid > 0) { $channels[] = 'PW'; }
                    if (!empty($item['discord_handle']) || !empty($item['discord_url'])) { $channels[] = 'Discord'; }
                    if (!empty($item['steam_url'])) { $channels[] = 'Steam'; }
                    if (!empty($item['email'])) { $channels[] = 'E-mail'; }
                    if (!empty($item['custom_url'])) { $channels[] = (string) ($item['custom_label'] ?: 'Link'); }
                  ?>
                  <tr>
                    <td>
                      <div class="vf-sc-acp-ident">
                        <span class="vf-sc-acp-swatch" data-vf-style="background:<?= View::e($scColor) ?>;"></span>
                        <div>
                          <strong><?= View::e($scDispName) ?></strong>
                          <?php if ($scMem !== null): ?>
                            <div class="vf-muted vf-u-s17">Konto forum: #<?= $scMid ?></div>
                          <?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div><strong><?= View::e($scRole) ?></strong></div>
                      <?php if (!empty($item['specialty'])): ?>
                        <div class="vf-muted vf-u-s17"><?= View::e((string) $item['specialty']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td><?= $channels !== [] ? View::e(implode(' · ', $channels)) : '<span class="vf-muted">Brak</span>' ?></td>
                    <td>
                      <span class="vf-badge<?= !empty($item['is_active']) ? ' is-status-ok' : '' ?>">
                        <?= !empty($item['is_active']) ? 'Widoczny' : 'Ukryty' ?>
                      </span>
                    </td>
                    <td>
                      <div class="vf-u-s70">
                        <?php if ($idx > 0): ?>
                          <form method="post" action="/admin/staff-contact/move" class="vf-u-s14">
                            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                            <input type="hidden" name="entry_id" value="<?= View::e((string) ($item['id'] ?? '')) ?>">
                            <input type="hidden" name="direction" value="up">
                            <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary" title="Przesuń wyżej">↑</button>
                          </form>
                        <?php endif; ?>
                        <?php if ($idx < count($scItems) - 1): ?>
                          <form method="post" action="/admin/staff-contact/move" class="vf-u-s14">
                            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                            <input type="hidden" name="entry_id" value="<?= View::e((string) ($item['id'] ?? '')) ?>">
                            <input type="hidden" name="direction" value="down">
                            <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary" title="Przesuń niżej">↓</button>
                          </form>
                        <?php endif; ?>
                        <a href="/admin?tab=staff_contact&amp;edit_contact=<?= urlencode((string) ($item['id'] ?? '')) ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Edytuj</a>
                        <form method="post" action="/admin/staff-contact/delete" class="vf-u-s14">
                          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                          <input type="hidden" name="entry_id" value="<?= View::e((string) ($item['id'] ?? '')) ?>">
                          <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger">Usuń</button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'customize'): ?>
      <?php
        $curAccent = (string) ($settings['accent_color'] ?? 'blue');
        $curAccentCustomEnabled = ($settings['accent_custom_enabled'] ?? '0') === '1';
        $curAccentCustomHex = (string) ($settings['accent_custom_hex'] ?? '#2563eb');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $curAccentCustomHex)) {
          $curAccentCustomHex = '#2563eb';
        }
        $curDefaultTheme = (string) ($settings['default_theme'] ?? 'light');
        $curCardRadius = (string) ($settings['card_radius'] ?? 'rounded');
        $curSurfaceStyle = (string) ($settings['surface_style'] ?? 'classic');
        $curAvatarShape = (string) ($settings['avatar_shape'] ?? 'default');
        $curForumMaxWidth = (string) ($settings['forum_max_width'] ?? 'default');
        $curHeaderStyle = (string) ($settings['header_style'] ?? 'sticky');
        $curFontScale = (string) ($settings['font_scale'] ?? 'normal');
        $curCatHeaderStyle = (string) ($settings['cat_header_style'] ?? 'default');
        $curMotionLevel = (string) ($settings['motion_level'] ?? 'full');
        $curLogoHeight = max(20, min(44, (int) ($settings['site_logo_height'] ?? 28)));
        $curLogoHideText = ($settings['site_logo_hide_text'] ?? '0') === '1';
        $curLayout = (string) ($settings['forum_layout'] ?? 'list');
        $curSidebarPos = (string) ($settings['sidebar_position'] ?? 'right');
        $curHeroEnabled = ($settings['hero_enabled'] ?? '1') === '1';
        $curHeroStyle = (string) ($settings['hero_style'] ?? 'dark-gradient');
        $defaultWidgets = [
          ['id' => 'statuses', 'label' => 'Aktualizacje statusów', 'enabled' => true],
          ['id' => 'staff_contact', 'label' => 'Kontakt z administracją', 'enabled' => true],
          ['id' => 'donations', 'label' => 'Wsparcie forum (Dotacje)', 'enabled' => true],
          ['id' => 'custom', 'label' => 'Blok własny HTML/CTA', 'enabled' => true],
          ['id' => 'activity', 'label' => 'Ostatnia aktywność', 'enabled' => true],
          ['id' => 'online_time', 'label' => 'Top czasu online', 'enabled' => true],
          ['id' => 'reputation', 'label' => 'Liderzy reputacji', 'enabled' => true],
          ['id' => 'tags', 'label' => 'Popularne tagi', 'enabled' => true],
          ['id' => 'reactions', 'label' => 'Statystyka reakcji', 'enabled' => true],
          ['id' => 'stats', 'label' => 'Statystyki forum', 'enabled' => true],
        ];
        $widgetConfig = json_decode((string) ($settings['sidebar_widgets_json'] ?? ''), true);
        if (!is_array($widgetConfig) || $widgetConfig === []) {
          $widgetConfig = $defaultWidgets;
        } else {
          $widgetConfig = array_values(array_filter(
            $widgetConfig,
            static fn (array $w): bool => (string) ($w['id'] ?? '') !== 'online'
          ));
          $existingIds = array_map(static fn (array $w): string => (string) ($w['id'] ?? ''), $widgetConfig);
          foreach ($defaultWidgets as $dw) {
            if (!in_array($dw['id'], $existingIds, true)) {
              array_unshift($widgetConfig, $dw);
            }
          }
        }
        $themeQuickPresets = [
          ['id' => 'modern-blue',     'name' => 'Nowoczesny Błękit',    'desc' => 'Czytelna lista + grafitowy Hero',   'swatch' => '#2563eb', 'accent' => 'blue',    'radius' => 'rounded', 'layout' => 'list',    'sidebar' => 'right', 'hero' => 'dark-gradient'],
          ['id' => 'obsidian-teal',   'name' => 'Obsidian Teal',        'desc' => 'Morski akcent + grafitowy Hero',    'swatch' => '#0d9488', 'accent' => 'teal',    'radius' => 'rounded', 'layout' => 'list',    'sidebar' => 'right', 'hero' => 'dark-gradient'],
          ['id' => 'emerald-minimal', 'name' => 'Szmaragdowy Minimal',  'desc' => 'Czysta karta + miękkie rogi',       'swatch' => '#059669', 'accent' => 'emerald', 'radius' => 'soft',    'layout' => 'list',    'sidebar' => 'right', 'hero' => 'clean'],
          ['id' => 'indigo-grid',     'name' => 'Indygo Kafelki',       'desc' => 'Siatka 2 kolumn + oceaniczny Hero', 'swatch' => '#4f46e5', 'accent' => 'indigo',  'radius' => 'rounded', 'layout' => 'grid',    'sidebar' => 'right', 'hero' => 'ocean'],
          ['id' => 'amber-editorial', 'name' => 'Bursztynowy Editorial','desc' => 'Lewy panel + ciepły akcent',        'swatch' => '#d97706', 'accent' => 'amber',   'radius' => 'sharp',   'layout' => 'compact', 'sidebar' => 'left',  'hero' => 'clean'],
          ['id' => 'slate-pro',       'name' => 'Grafitowy Pro',        'desc' => 'Techniczny minimalizm',             'swatch' => '#334155', 'accent' => 'slate',   'radius' => 'sharp',   'layout' => 'list',    'sidebar' => 'right', 'hero' => 'dark-gradient'],
        ];
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Studio Wyglądu, Presetów, Układu, Stopki i Własnego CSS</div>
        <form method="post" action="/admin/customize/save" enctype="multipart/form-data" data-vf-customize-form class="vf-u-s27">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">

          <div class="vf-u-s172 vf-subbox">
            <div class="vf-u-s173">
              <div class="vf-u-s174">Szybkie presety stylu (1 kliknięcie)</div>
              <span class="vf-u-s17 vf-muted">Wybierz zestaw i kliknij „Zapisz wygląd i moduły”</span>
            </div>
            <div class="vf-preset-grid">
              <?php foreach ($themeQuickPresets as $pr): ?>
                <?php $isPrActive = $curAccent === $pr['accent'] && $curLayout === $pr['layout'] && $curHeroStyle === $pr['hero']; ?>
                <button
                  type="button"
                  class="vf-preset-card<?= $isPrActive ? ' is-active' : '' ?>"
                  data-vf-theme-preset
                  data-accent="<?= View::e($pr['accent']) ?>"
                  data-radius="<?= View::e($pr['radius']) ?>"
                  data-layout="<?= View::e($pr['layout']) ?>"
                  data-sidebar="<?= View::e($pr['sidebar']) ?>"
                  data-hero="<?= View::e($pr['hero']) ?>"
                >
                  <span class="vf-preset-dot" data-vf-style="background:<?= View::e($pr['swatch']) ?>;" aria-hidden="true"></span>
                  <span class="vf-u-s175">
                    <strong class="vf-u-s176"><?= View::e($pr['name']) ?></strong>
                    <span class="vf-u-s101 vf-muted"><?= View::e($pr['desc']) ?></span>
                  </span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="vf-u-s177">
            <label>Paleta akcentu
              <select name="accent_color" class="vf-input">
                <option value="blue"<?= $curAccent === 'blue' ? ' selected' : '' ?>>Błękit (Klasyczny)</option>
                <option value="teal"<?= $curAccent === 'teal' ? ' selected' : '' ?>>Morski Teal</option>
                <option value="emerald"<?= $curAccent === 'emerald' ? ' selected' : '' ?>>Szmaragd (Zielony)</option>
                <option value="violet"<?= $curAccent === 'violet' ? ' selected' : '' ?>>Fiolet (Ametyst)</option>
                <option value="indigo"<?= $curAccent === 'indigo' ? ' selected' : '' ?>>Indygo (Premium)</option>
                <option value="amber"<?= $curAccent === 'amber' ? ' selected' : '' ?>>Bursztyn (Ciepły)</option>
                <option value="rose"<?= $curAccent === 'rose' ? ' selected' : '' ?>>Rubin (Wyrazisty)</option>
                <option value="slate"<?= $curAccent === 'slate' ? ' selected' : '' ?>>Grafit (Minimalistyczny)</option>
              </select>
            </label>
            <label>Domyślny motyw (nowi goście)
              <select name="default_theme" class="vf-input">
                <option value="light"<?= $curDefaultTheme === 'light' ? ' selected' : '' ?>>Jasny (Domyślny)</option>
                <option value="dark"<?= $curDefaultTheme === 'dark' ? ' selected' : '' ?>>Ciemny (Dark Mode)</option>
              </select>
            </label>
            <label>Zaokrąglenie kart
              <select name="card_radius" class="vf-input">
                <option value="rounded"<?= $curCardRadius === 'rounded' ? ' selected' : '' ?>>Standardowe (14px)</option>
                <option value="sharp"<?= $curCardRadius === 'sharp' ? ' selected' : '' ?>>Techniczne (8px)</option>
                <option value="soft"<?= $curCardRadius === 'soft' ? ' selected' : '' ?>>Miękkie (20px)</option>
              </select>
            </label>
            <label>Styl powierzchni kart
              <select name="surface_style" class="vf-input">
                <option value="classic"<?= $curSurfaceStyle === 'classic' ? ' selected' : '' ?>>Klasyczny (ramka i lekki cień)</option>
                <option value="glass"<?= $curSurfaceStyle === 'glass' ? ' selected' : '' ?>>Szkło / Glass (rozmycie tła)</option>
                <option value="flat"<?= $curSurfaceStyle === 'flat' ? ' selected' : '' ?>>Minimalistyczny płaski</option>
              </select>
            </label>
            <label>Domyślny układ działów
              <select name="forum_layout" class="vf-input">
                <option value="list"<?= $curLayout === 'list' ? ' selected' : '' ?>>Lista klasyczna</option>
                <option value="grid"<?= $curLayout === 'grid' ? ' selected' : '' ?>>Siatka kart (2 kolumny)</option>
                <option value="compact"<?= $curLayout === 'compact' ? ' selected' : '' ?>>Widok kompaktowy</option>
              </select>
            </label>
            <label>Pozycja panelu bocznego
              <select name="sidebar_position" class="vf-input">
                <option value="right"<?= $curSidebarPos === 'right' ? ' selected' : '' ?>>Po prawej</option>
                <option value="left"<?= $curSidebarPos === 'left' ? ' selected' : '' ?>>Po lewej</option>
                <option value="none"<?= $curSidebarPos === 'none' ? ' selected' : '' ?>>Ukryty (pełna szerokość)</option>
              </select>
            </label>
            <label>Styl banera Hero
              <select name="hero_style" class="vf-input">
                <option value="dark-gradient"<?= $curHeroStyle === 'dark-gradient' ? ' selected' : '' ?>>Ciemny gradient (Obsidian)</option>
                <option value="ocean"<?= $curHeroStyle === 'ocean' ? ' selected' : '' ?>>Oceaniczny błękit</option>
                <option value="clean"<?= $curHeroStyle === 'clean' ? ' selected' : '' ?>>Czysta karta jasna/ciemna</option>
              </select>
            </label>
          </div>

          <div class="vf-subbox vf-acp-custom-mods-box">
            <div class="vf-u-s173">
              <div class="vf-u-s180">Zaawansowane modyfikacje wyglądu i układu</div>
              <span class="vf-u-s17 vf-muted">Opcjonalne ustawienia — wartości domyślne zachowują oryginalny wygląd forum</span>
            </div>

            <div class="vf-acp-accent-custom-row">
              <label class="vf-acp-accent-toggle">
                <input type="checkbox" name="accent_custom_enabled" value="1" data-vf-custom-accent-toggle<?= $curAccentCustomEnabled ? ' checked' : '' ?>>
                <span>Użyj własnego koloru akcentu (HEX) zamiast gotowej palety</span>
              </label>
              <div class="vf-acp-accent-picker-wrap">
                <input type="color" name="accent_custom_hex" value="<?= View::e($curAccentCustomHex) ?>" class="vf-acp-color-swatch" data-vf-custom-accent-picker aria-label="Wybierz własny kolor akcentu">
                <code class="vf-acp-color-hex" data-vf-custom-accent-hex><?= View::e(strtoupper($curAccentCustomHex)) ?></code>
              </div>
            </div>

            <div class="vf-u-s177">
              <label>Kształt avatarów
                <select name="avatar_shape" class="vf-input" data-vf-live-attr="data-vf-avatar-shape" data-vf-live-default="default">
                  <option value="default"<?= $curAvatarShape === 'default' ? ' selected' : '' ?>>Domyślny (oryginalny)</option>
                  <option value="circle"<?= $curAvatarShape === 'circle' ? ' selected' : '' ?>>Okrągłe (100%)</option>
                  <option value="squircle"<?= $curAvatarShape === 'squircle' ? ' selected' : '' ?>>Zaokrąglony kwadrat (Squircle)</option>
                  <option value="square"<?= $curAvatarShape === 'square' ? ' selected' : '' ?>>Techniczne narożniki (6px)</option>
                </select>
              </label>
              <label>Szerokość kontenera forum
                <select name="forum_max_width" class="vf-input" data-vf-live-attr="data-vf-width" data-vf-live-default="default">
                  <option value="default"<?= $curForumMaxWidth === 'default' ? ' selected' : '' ?>>Standardowa (1280 px)</option>
                  <option value="compact"<?= $curForumMaxWidth === 'compact' ? ' selected' : '' ?>>Kompaktowa (1140 px)</option>
                  <option value="comfort"<?= $curForumMaxWidth === 'comfort' ? ' selected' : '' ?>>Komfortowa (1360 px)</option>
                  <option value="wide"<?= $curForumMaxWidth === 'wide' ? ' selected' : '' ?>>Szeroka (1460 px)</option>
                </select>
              </label>
              <label>Zachowanie górnego nagłówka
                <select name="header_style" class="vf-input" data-vf-live-attr="data-vf-header-style" data-vf-live-default="sticky">
                  <option value="sticky"<?= $curHeaderStyle === 'sticky' ? ' selected' : '' ?>>Przyklejony (Sticky — domyślny)</option>
                  <option value="compact"<?= $curHeaderStyle === 'compact' ? ' selected' : '' ?>>Przyklejony kompaktowy (niższy)</option>
                  <option value="static"<?= $curHeaderStyle === 'static' ? ' selected' : '' ?>>Statyczny (przewija się ze stroną)</option>
                </select>
              </label>
              <label>Skala rozmiaru tekstu
                <select name="font_scale" class="vf-input" data-vf-live-attr="data-vf-font-scale" data-vf-live-default="normal">
                  <option value="normal"<?= $curFontScale === 'normal' ? ' selected' : '' ?>>Standardowa (100%)</option>
                  <option value="compact"<?= $curFontScale === 'compact' ? ' selected' : '' ?>>Kompaktowa (94%)</option>
                  <option value="large"<?= $curFontScale === 'large' ? ' selected' : '' ?>>Większa czytelność (105%)</option>
                </select>
              </label>
              <label>Akcent nagłówków kategorii
                <select name="cat_header_style" class="vf-input" data-vf-live-attr="data-vf-cat-style" data-vf-live-default="default">
                  <option value="default"<?= $curCatHeaderStyle === 'default' ? ' selected' : '' ?>>Domyślny (bez zmian)</option>
                  <option value="accent-bar"<?= $curCatHeaderStyle === 'accent-bar' ? ' selected' : '' ?>>Pionowy pasek akcentu z lewej</option>
                  <option value="accent-underline"<?= $curCatHeaderStyle === 'accent-underline' ? ' selected' : '' ?>>Dolna linia akcentu</option>
                </select>
              </label>
              <label>Animacje i przejścia interfejsu
                <select name="motion_level" class="vf-input" data-vf-live-attr="data-vf-motion" data-vf-live-default="full">
                  <option value="full"<?= $curMotionLevel === 'full' ? ' selected' : '' ?>>Pełne (domyślne)</option>
                  <option value="reduced"<?= $curMotionLevel === 'reduced' ? ' selected' : '' ?>>Ograniczone (szybszy, statyczny UI)</option>
                </select>
              </label>
            </div>
          </div>

          <?php
            $curLogoUrl = View::safeMediaUrl($settings['site_logo_url'] ?? null);
            $curLogoSrc = $curLogoUrl !== null
              ? (str_starts_with($curLogoUrl, '/') ? View::url($curLogoUrl) : $curLogoUrl)
              : null;
          ?>
          <div class="vf-subbox vf-acp-favicon-box">
            <div class="vf-acp-favicon-head">
              <div class="vf-acp-favicon-preview vf-acp-logo-preview" aria-label="Podgląd aktualnego logo witryny">
                <?php if ($curLogoSrc !== null): ?>
                  <img src="<?= View::e($curLogoSrc) ?>" alt="Aktualne logo witryny">
                <?php else: ?>
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                <?php endif; ?>
              </div>
              <div class="vf-acp-favicon-copy">
                <strong class="vf-acp-favicon-title">Własne logo graficzne w nagłówku</strong>
                <span class="vf-muted vf-acp-favicon-desc">Wgraj plik <strong>.png</strong>, <strong>.webp</strong>, <strong>.svg</strong>, <strong>.gif</strong> lub <strong>.jpg</strong> (maks. 1 MB) albo podaj adres URL.</span>
              </div>
            </div>
            <div class="vf-acp-favicon-grid">
              <label>Wgraj plik logo
                <input type="file" name="site_logo_file" accept=".png,.webp,.gif,.jpg,.jpeg,.svg,image/png,image/webp,image/gif,image/jpeg,image/svg+xml" class="vf-input">
              </label>
              <label>lub adres URL logo
                <input type="text" name="site_logo_url" class="vf-input" value="<?= View::e((string) ($settings['site_logo_url'] ?? '')) ?>" placeholder="/uploads/branding/logo.png lub https://...">
              </label>
              <label>Wysokość logo (20–44 px)
                <input type="number" name="site_logo_height" min="20" max="44" value="<?= $curLogoHeight ?>" class="vf-input">
              </label>
              <label class="vf-acp-logo-hide-opt">
                <input type="checkbox" name="site_logo_hide_text" value="1"<?= $curLogoHideText ? ' checked' : '' ?>>
                <span>Ukryj tekst nazwy forum obok logo</span>
              </label>
            </div>
            <?php if ($curLogoSrc !== null): ?>
              <label class="vf-acp-favicon-remove">
                <input type="checkbox" name="remove_site_logo" value="1">
                <span>Usuń obecne własne logo</span>
              </label>
            <?php endif; ?>
          </div>

          <?php
            $curFaviconUrl = View::safeMediaUrl($settings['site_favicon_url'] ?? null);
            $curFaviconSrc = $curFaviconUrl !== null
              ? (str_starts_with($curFaviconUrl, '/') ? View::url($curFaviconUrl) : $curFaviconUrl)
              : null;
          ?>
          <div class="vf-subbox vf-acp-favicon-box">
            <div class="vf-acp-favicon-head">
              <div class="vf-acp-favicon-preview" aria-label="Podgląd aktualnej favicony">
                <?php if ($curFaviconSrc !== null): ?>
                  <img src="<?= View::e($curFaviconSrc) ?>" alt="Aktualna favicona witryny" width="32" height="32">
                <?php else: ?>
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                <?php endif; ?>
              </div>
              <div class="vf-acp-favicon-copy">
                <strong class="vf-acp-favicon-title">Favicon strony (ikona w karcie przeglądarki)</strong>
                <span class="vf-muted vf-acp-favicon-desc">Wgraj plik <strong>.ico</strong>, <strong>.png</strong>, <strong>.webp</strong>, <strong>.gif</strong> lub <strong>.svg</strong> (maks. 512 KB) albo podaj adres URL.</span>
              </div>
            </div>
            <div class="vf-acp-favicon-grid">
              <label>Wgraj plik favicony
                <input type="file" name="site_favicon_file" accept=".ico,.png,.webp,.gif,.svg,image/x-icon,image/png,image/webp,image/gif,image/svg+xml" class="vf-input">
              </label>
              <label>lub adres URL favicony
                <input type="text" name="site_favicon_url" class="vf-input" value="<?= View::e((string) ($settings['site_favicon_url'] ?? '')) ?>" placeholder="/uploads/branding/favicon.png lub https://...">
              </label>
            </div>
            <?php if ($curFaviconSrc !== null): ?>
              <label class="vf-acp-favicon-remove">
                <input type="checkbox" name="remove_site_favicon" value="1">
                <span>Usuń obecną własną faviconę</span>
              </label>
            <?php endif; ?>
          </div>

          <div class="vf-u-s166 vf-subbox">
            <label class="vf-u-s178">
              <input type="checkbox" name="hero_enabled" value="1"<?= $curHeroEnabled ? ' checked' : '' ?>>
              Wyświetlaj sekcję powitalną Hero na stronie głównej
            </label>
            <div class="vf-u-s179">
              <label>Slogan (nad tytułem Hero i w stopce)
                <input type="text" name="site_tagline" class="vf-input" value="<?= View::e((string) ($settings['site_tagline'] ?? '')) ?>" placeholder="np. Społeczność serwerów i graczy">
              </label>
              <label>Nagłówek Hero
                <input type="text" name="hero_title" class="vf-input" value="<?= View::e((string) ($settings['hero_title'] ?? '')) ?>">
              </label>
              <label>Podtytuł Hero
                <input type="text" name="hero_subtitle" class="vf-input" value="<?= View::e((string) ($settings['hero_subtitle'] ?? '')) ?>">
              </label>
              <label>Przycisk CTA w Hero (etykieta)
                <input type="text" name="hero_cta_label" class="vf-input" value="<?= View::e((string) ($settings['hero_cta_label'] ?? '')) ?>" placeholder="Domyślnie: Co nowego">
              </label>
              <label>Link CTA w Hero (URL)
                <input type="text" name="hero_cta_url" class="vf-input" value="<?= View::e((string) ($settings['hero_cta_url'] ?? '')) ?>" placeholder="/activity">
              </label>
              <label>Własny tekst w stopce forum
                <input type="text" name="footer_text" class="vf-input" value="<?= View::e((string) ($settings['footer_text'] ?? '')) ?>" placeholder="np. © 2026 Twoja Sieć Serwerów">
              </label>
            </div>
          </div>

          <div class="vf-u-s172 vf-subbox">
            <div class="vf-u-s180">Kolejność i widoczność widżetów bocznych</div>
            <div class="vf-u-s181">
              <?php foreach ($widgetConfig as $idx => $w): ?>
                <?php $wid = (string) ($w['id'] ?? ''); ?>
                <div class="vf-u-s182">
                  <label class="vf-u-s183">
                    <input type="checkbox" name="widgets[<?= View::e($wid) ?>][enabled]" value="1"<?= !empty($w['enabled']) ? ' checked' : '' ?>>
                    <?= View::e((string) ($w['label'] ?? $wid)) ?>
                  </label>
                  <input type="number" name="widgets[<?= View::e($wid) ?>][order]" value="<?= $idx + 1 ?>" min="1" max="20" class="vf-u-s184 vf-input" title="Kolejność">
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="vf-u-s166 vf-subbox">
            <div class="vf-u-s180">Kreator własnego bloku w panelu bocznym</div>
            <div class="vf-u-s179">
              <label>Tytuł bloku <input type="text" name="custom_widget_title" class="vf-input" value="<?= View::e((string) ($settings['custom_widget_title'] ?? '')) ?>"></label>
              <label>Etykieta przycisku <input type="text" name="custom_widget_link_label" class="vf-input" value="<?= View::e((string) ($settings['custom_widget_link_label'] ?? '')) ?>"></label>
              <label>Adres URL przycisku <input type="text" name="custom_widget_link_url" class="vf-input" value="<?= View::e((string) ($settings['custom_widget_link_url'] ?? '')) ?>"></label>
            </div>
            <label>Treść bloku
              <textarea name="custom_widget_body" rows="2" class="vf-textarea"><?= View::e((string) ($settings['custom_widget_body'] ?? '')) ?></textarea>
            </label>
          </div>

          <div class="vf-u-s166 vf-subbox">
            <div class="vf-u-s180">Linki społecznościowe w stopce forum</div>
            <div class="vf-u-s185">
              <label>Discord (https://...) <input type="url" name="social_discord" class="vf-input" value="<?= View::e((string) ($settings['social_discord'] ?? '')) ?>" placeholder="https://discord.gg/..."></label>
              <label>YouTube (https://...) <input type="url" name="social_youtube" class="vf-input" value="<?= View::e((string) ($settings['social_youtube'] ?? '')) ?>" placeholder="https://youtube.com/@..."></label>
              <label>X / Twitter (https://...) <input type="url" name="social_x" class="vf-input" value="<?= View::e((string) ($settings['social_x'] ?? '')) ?>" placeholder="https://x.com/..."></label>
              <label>GitHub (https://...) <input type="url" name="social_github" class="vf-input" value="<?= View::e((string) ($settings['social_github'] ?? '')) ?>" placeholder="https://github.com/..."></label>
              <label>Facebook (https://...) <input type="url" name="social_facebook" class="vf-input" value="<?= View::e((string) ($settings['social_facebook'] ?? '')) ?>" placeholder="https://facebook.com/..."></label>
              <label>TikTok (https://...) <input type="url" name="social_tiktok" class="vf-input" value="<?= View::e((string) ($settings['social_tiktok'] ?? '')) ?>" placeholder="https://tiktok.com/@..."></label>
            </div>
          </div>

          <div class="vf-u-s186 vf-subbox">
            <div class="vf-u-s173">
              <div class="vf-u-s180">Własny CSS (Custom CSS)</div>
              <span class="vf-u-s17 vf-muted">Wstrzykiwany bezpiecznie w &lt;head&gt; bez edycji plików stylu</span>
            </div>
            <textarea name="custom_css" rows="5" class="vf-u-s187 vf-textarea" placeholder="/* Np. .vf-brand { letter-spacing: -0.02em; } */"><?= View::e((string) ($settings['custom_css'] ?? '')) ?></textarea>
          </div>

          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz wygląd i moduły</button></div>
        </form>
      </section>

      <section class="vf-card vf-surface-card" id="announcements">
        <div class="vf-card-head">Ogłoszenia globalne i komunikaty społeczności</div>
        <form method="post" action="/admin/announcements/save" class="vf-u-s188">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div class="vf-u-s189">
            <label>Tytuł ogłoszenia <input type="text" name="title" class="vf-input" required placeholder="np. Nowa aktualizacja forum"></label>
            <label>Styl komunikatu
              <select name="tone" class="vf-input">
                <option value="info">Informacja (Akcent)</option>
                <option value="success">Sukces (Zielony)</option>
                <option value="warning">Uwaga (Bursztynowy)</option>
              </select>
            </label>
            <label>Miejsce wyświetlania
              <select name="placement" class="vf-input">
                <option value="home">Tylko strona główna</option>
                <option value="all">Wszystkie podstrony</option>
              </select>
            </label>
          </div>
          <label>Treść komunikatu <input type="text" name="content" class="vf-input" required placeholder="Krótki opis dla użytkowników..."></label>
          <div class="vf-u-s190">
            <label>Przycisk CTA (opcjonalnie) <input type="text" name="link_label" class="vf-input" placeholder="np. Sprawdź zmiany"></label>
            <label>Link CTA (opcjonalnie) <input type="text" name="link_url" class="vf-input" placeholder="/activity"></label>
            <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Dodaj ogłoszenie</button></div>
          </div>
        </form>
        <?php foreach (($announcements ?? []) as $ann): ?>
          <?php $annId = (int) $ann['id']; ?>
          <div class="vf-u-s191 vf-row">
            <div class="vf-u-s192">
              <strong><?= View::e((string) $ann['title']) ?></strong>
              <span class="vf-muted"> · <?= View::e((string) $ann['tone']) ?> · <?= ($ann['placement'] ?? 'home') === 'all' ? 'Wszystkie strony' : 'Strona główna' ?> · <?= (int) $ann['is_active'] === 1 ? 'Aktywne' : 'Ukryte' ?></span>
              <div class="vf-muted"><?= View::e((string) $ann['content']) ?></div>
              <div class="vf-u-s193 vf-subbox" id="vf-edit-ann-<?= $annId ?>" hidden>
                <form method="post" action="/admin/announcements/save" class="vf-u-s172">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="id" value="<?= $annId ?>">
                  <div class="vf-u-s194">
                    <input type="text" name="title" class="vf-input" value="<?= View::e((string) $ann['title']) ?>" required>
                    <select name="tone" class="vf-input">
                      <option value="info"<?= ($ann['tone'] ?? 'info') === 'info' ? ' selected' : '' ?>>Informacja</option>
                      <option value="success"<?= ($ann['tone'] ?? '') === 'success' ? ' selected' : '' ?>>Sukces</option>
                      <option value="warning"<?= ($ann['tone'] ?? '') === 'warning' ? ' selected' : '' ?>>Uwaga</option>
                    </select>
                    <select name="placement" class="vf-input">
                      <option value="home"<?= ($ann['placement'] ?? 'home') === 'home' ? ' selected' : '' ?>>Strona główna</option>
                      <option value="all"<?= ($ann['placement'] ?? '') === 'all' ? ' selected' : '' ?>>Wszystkie podstrony</option>
                    </select>
                  </div>
                  <input type="text" name="content" class="vf-input" value="<?= View::e((string) $ann['content']) ?>" required>
                  <div class="vf-u-s8">
                    <input type="text" name="link_label" class="vf-u-s195 vf-input" value="<?= View::e((string) ($ann['link_label'] ?? '')) ?>" placeholder="Przycisk CTA">
                    <input type="text" name="link_url" class="vf-u-s195 vf-input" value="<?= View::e((string) ($ann['link_url'] ?? '')) ?>" placeholder="Link CTA">
                    <button type="submit" class="vf-btn vf-btn-sm">Zapisz</button>
                  </div>
                </form>
              </div>
            </div>
            <div class="vf-u-s8">
              <button type="button" class="vf-btn vf-btn-secondary vf-btn-sm" data-vf-toggle-target="vf-edit-ann-<?= $annId ?>" aria-expanded="false">Edytuj</button>
              <form method="post" action="/admin/announcements/toggle" class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= $annId ?>">
                <button type="submit" class="vf-btn vf-btn-secondary vf-btn-sm"><?= (int) $ann['is_active'] === 1 ? 'Ukryj' : 'Aktywuj' ?></button>
              </form>
              <form method="post" action="/admin/announcements/delete" data-vf-confirm-delete class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= $annId ?>">
                <button type="submit" class="vf-btn vf-btn-danger vf-btn-sm" data-confirm-label="Potwierdź">Usuń</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </section>

      <section class="vf-card vf-surface-card" id="prefixes">
        <div class="vf-card-head">Prefiksy tematów (Dodawanie i Edycja)</div>
        <form method="post" action="/admin/prefixes/save" class="vf-u-s196">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Etykieta prefiksu <input type="text" name="label" class="vf-input" required placeholder="np. Pytanie"></label>
          <label>Kolor HEX <input type="color" name="color_hex" class="vf-u-s197 vf-input" value="#2563eb"></label>
          <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Dodaj prefiks</button>
        </form>
        <?php foreach (($prefixes ?? []) as $px): ?>
          <div class="vf-u-s53 vf-row">
            <form method="post" action="/admin/prefixes/save" class="vf-u-s198">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="id" value="<?= (int) $px['id'] ?>">
              <span class="vf-prefix" data-vf-style="color:<?= View::e((string) $px['color_hex']) ?>;"><?= View::e((string) $px['label']) ?></span>
              <input type="text" name="label" class="vf-u-s199 vf-input" value="<?= View::e((string) $px['label']) ?>" required>
              <input type="color" name="color_hex" class="vf-u-s200 vf-input" value="<?= View::e((string) $px['color_hex']) ?>">
              <input type="number" name="position" class="vf-u-s201 vf-input" value="<?= (int) ($px['position'] ?? 0) ?>" title="Kolejność">
              <button type="submit" class="vf-btn vf-btn-sm">Zapisz</button>
            </form>
            <form method="post" action="/admin/prefixes/delete" data-vf-confirm-delete class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="id" value="<?= (int) $px['id'] ?>">
              <button type="submit" class="vf-btn vf-btn-danger vf-btn-sm" data-confirm-label="Potwierdź">Usuń</button>
            </form>
          </div>
        <?php endforeach; ?>
      </section>

      <section class="vf-card vf-surface-card" id="profile-fields">
        <div class="vf-card-head">Dodatkowe pola profilu użytkowników (Dodawanie i Edycja)</div>
        <form method="post" action="/admin/profile-fields/save" class="vf-u-s202">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Nazwa pola <input type="text" name="label" class="vf-input" required placeholder="np. Discord"></label>
          <label>Klucz techniczny <input type="text" name="field_key" class="vf-input" placeholder="np. discord"></label>
          <label>Podpowiedź (placeholder) <input type="text" name="placeholder" class="vf-input" placeholder="np. nick#0001"></label>
          <label class="vf-u-s203 vf-muted">
            <input type="checkbox" name="show_in_post" value="1" checked> Pokazuj przy postach
          </label>
          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Dodaj pole profilu</button></div>
        </form>
        <?php foreach (($profileFields ?? []) as $pf): ?>
          <div class="vf-u-s53 vf-row">
            <form method="post" action="/admin/profile-fields/save" class="vf-u-s198">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="id" value="<?= (int) $pf['id'] ?>">
              <input type="text" name="label" class="vf-u-s123 vf-input" value="<?= View::e((string) $pf['label']) ?>" required title="Nazwa pola">
              <input type="text" name="field_key" class="vf-u-s204 vf-input" value="<?= View::e((string) $pf['field_key']) ?>" required title="Klucz">
              <input type="text" name="placeholder" class="vf-u-s123 vf-input" value="<?= View::e((string) ($pf['placeholder'] ?? '')) ?>" placeholder="Placeholder">
              <input type="number" name="position" class="vf-u-s205 vf-input" value="<?= (int) ($pf['position'] ?? 0) ?>" title="Kolejność">
              <label class="vf-u-s206 vf-muted">
                <input type="checkbox" name="show_in_post" value="1"<?= (int) ($pf['show_in_post'] ?? 0) === 1 ? ' checked' : '' ?>> Przy postach
              </label>
              <button type="submit" class="vf-btn vf-btn-sm">Zapisz</button>
            </form>
            <form method="post" action="/admin/profile-fields/delete" data-vf-confirm-delete class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="id" value="<?= (int) $pf['id'] ?>">
              <button type="submit" class="vf-btn vf-btn-danger vf-btn-sm" data-confirm-label="Potwierdź">Usuń</button>
            </form>
          </div>
        <?php endforeach; ?>
      </section>

    <?php elseif ($tab === 'achievements'): ?>
      <?php
        $achIcons = [
          'trophy' => 'Puchar (Trophy)',
          'star'   => 'Gwiazda (Star)',
          'shield' => 'Tarcza (Shield)',
          'flame'  => 'Płomień (Flame)',
          'zap'    => 'Błyskawica (Zap)',
          'award'  => 'Medal (Award)',
          'heart'  => 'Serce (Heart)',
          'crown'  => 'Korona (Crown)',
        ];
        $achRules = [
          'manual'            => 'Nagroda ręczna (nadawana w ACP)',
          'posts_count'       => 'Liczba postów ≥ próg',
          'topics_count'      => 'Liczba tematów ≥ próg',
          'reputation_points' => 'Punkty reputacji ≥ próg',
          'solved_count'      => 'Najlepsze odpowiedzi ≥ próg',
        ];
      ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Dodaj nowe osiągnięcie lub nagrodę</div>
        <form method="post" action="/admin/achievements/save" class="vf-u-s207">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="id" value="0">
          <label>Tytuł osiągnięcia <input type="text" name="title" class="vf-input" required placeholder="np. Mistrz Pomocy"></label>
          <label>Ikona
            <select name="icon" class="vf-input">
              <?php foreach ($achIcons as $ik => $il): ?>
                <option value="<?= View::e($ik) ?>"><?= View::e($il) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Kolor akcentu <input type="color" name="color_hex" class="vf-u-s208 vf-input" value="#2563eb"></label>
          <label>Warunek odblokowania
            <select name="rule_type" class="vf-input">
              <?php foreach ($achRules as $rk => $rl): ?>
                <option value="<?= View::e($rk) ?>"><?= View::e($rl) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Próg (dla automatycznych) <input type="number" name="rule_threshold" class="vf-input" min="1" value="1"></label>
          <label>Kolejność <input type="number" name="position" class="vf-input" value="<?= count($achievements ?? []) + 1 ?>"></label>
          <label class="vf-u-s25">Opis osiągnięcia <input type="text" name="description" class="vf-input" placeholder="Za co przyznawana jest odznaka..."></label>
          <label class="vf-muted"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" checked> Aktywne</label>
          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Dodaj osiągnięcie</button></div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Lista osiągnięć i nagród (<?= count($achievements ?? []) ?>)</div>
        <?php if (empty($achievements)): ?>
          <div class="vf-row"><span class="vf-muted">Brak zdefiniowanych osiągnięć.</span></div>
        <?php endif; ?>
        <?php foreach (($achievements ?? []) as $ach): ?>
          <?php $achId = (int) $ach['id']; ?>
          <div class="vf-u-s191 vf-row">
            <div class="vf-u-s209">
              <span class="vf-achievement-icon" data-vf-style="background:<?= View::e(View::safeGroupColor($ach['color_hex'] ?? null, '#2563eb')) ?>;color:#fff;border-color:transparent;">
                <?= View::achievementIconSvg((string) ($ach['icon'] ?? 'trophy')) ?>
              </span>
              <div class="vf-u-s131">
                <div class="vf-u-s76">
                  <?= View::e((string) $ach['title']) ?>
                  <span class="vf-u-s3 vf-muted"> · <?= View::e($achRules[$ach['rule_type']] ?? (string) $ach['rule_type']) ?><?= ($ach['rule_type'] ?? 'manual') !== 'manual' ? ' (' . (int) $ach['rule_threshold'] . ')' : '' ?> · <?= (int) $ach['is_active'] === 1 ? 'Aktywne' : 'Ukryte' ?></span>
                </div>
                <?php if (!empty($ach['description'])): ?>
                  <div class="vf-muted"><?= View::e((string) $ach['description']) ?></div>
                <?php endif; ?>
                <div class="vf-u-s193 vf-subbox" id="vf-edit-ach-<?= $achId ?>" hidden>
                  <form method="post" action="/admin/achievements/save" class="vf-u-s210">
                    <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                    <input type="hidden" name="id" value="<?= $achId ?>">
                    <label>Tytuł <input type="text" name="title" class="vf-input" value="<?= View::e((string) $ach['title']) ?>" required></label>
                    <label>Ikona
                      <select name="icon" class="vf-input">
                        <?php foreach ($achIcons as $ik => $il): ?>
                          <option value="<?= View::e($ik) ?>"<?= ($ach['icon'] ?? 'trophy') === $ik ? ' selected' : '' ?>><?= View::e($il) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <label>Kolor <input type="color" name="color_hex" class="vf-u-s211 vf-input" value="<?= View::e(View::safeGroupColor($ach['color_hex'] ?? null, '#2563eb')) ?>"></label>
                    <label>Reguła
                      <select name="rule_type" class="vf-input">
                        <?php foreach ($achRules as $rk => $rl): ?>
                          <option value="<?= View::e($rk) ?>"<?= ($ach['rule_type'] ?? 'manual') === $rk ? ' selected' : '' ?>><?= View::e($rl) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </label>
                    <label>Próg <input type="number" name="rule_threshold" class="vf-input" min="1" value="<?= (int) ($ach['rule_threshold'] ?? 1) ?>"></label>
                    <label>Pozycja <input type="number" name="position" class="vf-input" value="<?= (int) ($ach['position'] ?? 0) ?>"></label>
                    <label class="vf-u-s25">Opis <input type="text" name="description" class="vf-input" value="<?= View::e((string) ($ach['description'] ?? '')) ?>"></label>
                    <input type="hidden" name="is_active" value="<?= (int) ($ach['is_active'] ?? 1) ?>">
                    <div><button type="submit" class="vf-btn vf-btn-sm">Zapisz zmiany</button></div>
                  </form>
                </div>
              </div>
            </div>
            <div class="vf-u-s8">
              <button type="button" class="vf-btn vf-btn-secondary vf-btn-sm" data-vf-toggle-target="vf-edit-ach-<?= $achId ?>" aria-expanded="false">Edytuj</button>
              <form method="post" action="/admin/achievements/toggle" class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= $achId ?>">
                <button type="submit" class="vf-btn vf-btn-secondary vf-btn-sm"><?= (int) $ach['is_active'] === 1 ? 'Wyłącz' : 'Włącz' ?></button>
              </form>
              <form method="post" action="/admin/achievements/delete" data-vf-confirm-delete class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= $achId ?>">
                <button type="submit" class="vf-btn vf-btn-danger vf-btn-sm" data-confirm-label="Potwierdź">Usuń</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </section>

      <section class="vf-card vf-surface-card" id="grant-award">
        <div class="vf-card-head">Przyznaj nagrodę lub osiągnięcie użytkownikowi</div>
        <form method="post" action="/admin/achievements/grant" class="vf-u-s212">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div>
            <label class="vf-u-s213 vf-muted">Użytkownik (wpisz nick)</label>
            <?= View::renderMemberPicker('member_id', [
              'required'    => true,
              'show_stats'  => true,
              'placeholder' => 'Wpisz pierwsze litery nicku…',
            ]) ?>
          </div>
          <label>Osiągnięcie / Nagroda
            <select name="achievement_id" class="vf-input" required>
              <?php foreach (($achievements ?? []) as $ach): ?>
                <option value="<?= (int) $ach['id'] ?>"><?= View::e((string) $ach['title']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label>Powód / dedykacja (opcjonalnie) <input type="text" name="note" maxlength="200" class="vf-input" placeholder="np. Zwycięzca konkursu wiosennego"></label>
          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Przyznaj odznakę</button></div>
        </form>
        <div class="vf-card-head">Ostatnio przyznane ręczne nagrody (<?= (int) ($recentAwardsTotal ?? count($recentAwards ?? [])) ?>)</div>
        <?php if (empty($recentAwards)): ?>
          <div class="vf-row"><span class="vf-muted">Brak ręcznie przyznanych nagród.</span></div>
        <?php else: ?>
          <?php foreach ($recentAwards as $aw): ?>
            <div class="vf-u-s53 vf-row">
              <div>
                <strong><?= View::e((string) ($aw['member_name'] ?? 'Użytkownik')) ?></strong>
                <span class="vf-muted">otrzymał(a)</span>
                <strong data-vf-style="color:<?= View::e(View::safeGroupColor($aw['color_hex'] ?? null, '#2563eb')) ?>;"><?= View::e((string) ($aw['achievement_title'] ?? '')) ?></strong>
                <span class="vf-muted">· od <?= View::e((string) ($aw['awarded_by_name'] ?? 'Admin')) ?> · <?= View::e(View::formatRelativeTime((int) ($aw['awarded_at'] ?? time()))) ?></span>
                <?php if (!empty($aw['note'])): ?>
                  <div class="vf-muted">Notatka: „<?= View::e((string) $aw['note']) ?>”</div>
                <?php endif; ?>
              </div>
              <form method="post" action="/admin/achievements/revoke" class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="achievement_id" value="<?= (int) $aw['achievement_id'] ?>">
                <input type="hidden" name="member_id" value="<?= (int) $aw['member_id'] ?>">
                <button type="submit" class="vf-btn vf-btn-danger vf-btn-sm">Cofnij</button>
              </form>
            </div>
          <?php endforeach; ?>
          <?= View::renderPagination(
            (int) ($awardsPage ?? 1),
            (int) ($recentAwardsTotal ?? count($recentAwards ?? [])),
            (int) ($awardsPerPage ?? 12),
            '/admin?tab=achievements#grant-award',
            'nagród'
          ) ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'chat'): ?>
      <?php
        $chatEnabledVal = ($settings['chat_enabled'] ?? '1') === '1';
        $chatTitleVal = (string) ($settings['chat_title'] ?? 'Czat społeczności');
        $chatAnnouncementVal = (string) ($settings['chat_announcement'] ?? '');
        $chatPosVal = (string) ($settings['chat_position'] ?? 'top');
        $chatMaxLenVal = (int) ($settings['chat_max_length'] ?? 400);
        $chatFloodVal = (int) ($settings['chat_flood_seconds'] ?? 3);
        $chatGuestsVal = ($settings['chat_allow_guests'] ?? '1') === '1';
        $chatGifVal = ($settings['chat_allow_gif'] ?? '1') === '1';
        $chatReactsVal = ($settings['chat_allow_reactions'] ?? '1') === '1';
        $cStats = $chatStats ?? ['messages' => 0, 'muted' => 0];
      ?>
      <div class="vf-kpi-grid">
        <div class="vf-kpi-card">
          <span>Wiadomości na czacie</span>
          <strong><?= (int) ($cStats['messages'] ?? 0) ?></strong>
        </div>
        <div class="vf-kpi-card">
          <span>Wyciszeni użytkownicy</span>
          <strong><?= (int) ($cStats['muted'] ?? 0) ?></strong>
        </div>
        <div class="vf-kpi-card">
          <span>Status modułu</span>
          <strong class="<?= $chatEnabledVal ? 'vf-status-ok' : 'vf-status-danger' ?>"><?= $chatEnabledVal ? 'Włączony' : 'Wyłączony' ?></strong>
        </div>
      </div>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Konfiguracja modułu Czatu na żywo</div>
        <form method="post" action="/admin/chat/save" class="vf-u-s27">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div class="vf-u-s179">
            <label>Nagłówek czatu
              <input type="text" name="chat_title" class="vf-input" maxlength="80" value="<?= View::e($chatTitleVal) ?>" required>
            </label>
            <label>Umiejscowienie na stronie głównej
              <select name="chat_position" class="vf-input">
                <option value="top"<?= $chatPosVal === 'top' ? ' selected' : '' ?>>Góra strony (nad działami)</option>
                <option value="bottom"<?= $chatPosVal === 'bottom' ? ' selected' : '' ?>>Dół strony (pod działami)</option>
                <option value="hidden"<?= $chatPosVal === 'hidden' ? ' selected' : '' ?>>Ukryty na stronie głównej</option>
              </select>
            </label>
            <label>Maks. długość wiadomości (znaki)
              <input type="number" name="chat_max_length" class="vf-input" min="80" max="1000" value="<?= $chatMaxLenVal ?>">
            </label>
            <label>Limit antyspamowy (sekundy)
              <input type="number" name="chat_flood_seconds" class="vf-input" min="0" max="60" value="<?= $chatFloodVal ?>">
            </label>
          </div>
          <label>Ogłoszenie przypięte nad czatem (opcjonalnie)
            <input type="text" name="chat_announcement" class="vf-input" maxlength="320" value="<?= View::e($chatAnnouncementVal) ?>" placeholder="np. Zachowaj kulturę na czacie! Użyj /me lub wklejaj GIF z Klipy.com.">
          </label>
          <div class="vf-u-s214 vf-subbox">
            <label class="vf-muted"><input type="checkbox" name="chat_enabled" value="1"<?= $chatEnabledVal ? ' checked' : '' ?>> Moduł czatu aktywny</label>
            <label class="vf-muted"><input type="checkbox" name="chat_allow_guests" value="1"<?= $chatGuestsVal ? ' checked' : '' ?>> Widoczny dla gości (tylko podgląd)</label>
            <label class="vf-muted"><input type="checkbox" name="chat_allow_gif" value="1"<?= $chatGifVal ? ' checked' : '' ?>> Integracja GIF z Klipy.com</label>
            <label class="vf-muted"><input type="checkbox" name="chat_allow_reactions" value="1"<?= $chatReactsVal ? ' checked' : '' ?>> Reakcje emoji na wiadomości</label>
          </div>
          <div class="vf-u-s20">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz konfigurację czatu</button>
            <a href="/admin?tab=groups" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Uprawnienia grup na czacie →</a>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-u-s12 vf-card-head">
          <span>Moderacja i konserwacja czatu</span>
          <form method="post" action="/admin/chat/clear" data-vf-confirm-delete class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-btn vf-btn-danger vf-btn-sm" data-confirm-label="Potwierdź wyczyszczenie czatu">Wyczyść całą historię czatu</button>
          </form>
        </div>
        <?php if (empty($chatMutedMembers)): ?>
          <div class="vf-row"><span class="vf-muted">Brak aktualnie wyciszonych użytkowników na czacie.</span></div>
        <?php else: ?>
          <?php foreach ($chatMutedMembers as $mm): ?>
            <div class="vf-u-s53 vf-row">
              <div>
                <strong><?= View::e((string) $mm['username']) ?></strong>
                <span class="vf-muted"> · wyciszenie do <?= date('d.m.Y H:i', (int) $mm['chat_muted_until']) ?></span>
              </div>
              <form method="post" action="/admin/chat/mute" class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="member_id" value="<?= (int) $mm['id'] ?>">
                <input type="hidden" name="minutes" value="0">
                <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Zdejmij wyciszenie</button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'servers'): ?>
      <?php
        $srvList = is_array($gameServers ?? null) ? $gameServers : [];
        $editSrv = is_array($editingServer ?? null) ? $editingServer : null;
        $protoMap = is_array($gameQProtocols ?? null) ? $gameQProtocols : [];
        $srvOnlineCnt = count(array_filter($srvList, static fn (array $r): bool => !empty($r['is_online'])));
        $srvPlayersSum = array_sum(array_map(static fn (array $r): int => !empty($r['is_online']) ? (int) ($r['current_players'] ?? 0) : 0, $srvList));
        $srvSlotsSum = array_sum(array_map(static fn (array $r): int => (int) ($r['max_players'] ?? 0), $srvList));
        $gameqEngine = \VeloForum\Service\GameQService::engineInfo();
      ?>
      <div class="vf-u-s215 vf-kpi-grid">
        <div class="vf-kpi-card">
          <span>Wszystkie serwery</span>
          <strong><?= count($srvList) ?></strong>
        </div>
        <div class="vf-kpi-card">
          <span>Serwery Online</span>
          <strong class="vf-status-ok"><?= $srvOnlineCnt ?></strong>
        </div>
        <div class="vf-kpi-card">
          <span>Graczy online</span>
          <strong><?= $srvPlayersSum ?> / <?= $srvSlotsSum ?></strong>
        </div>
        <div class="vf-kpi-card">
          <span>Cache GameQ</span>
          <strong><?= (int) ($settings['servers_refresh_seconds'] ?? 60) ?> s</strong>
        </div>
      </div>

      <div class="vf-gameq-engine-banner">
        <div class="vf-gameq-engine-title">
          <span class="vf-srv-live-dot" aria-hidden="true"></span>
          <strong>Wbudowany silnik GameQ działa od razu — wystarczy wpisać adres IP:PORT i wybrać grę</strong>
        </div>
        <p class="vf-u-s216 vf-muted">
          Aktywny silnik: <strong><?= View::e((string) ($gameqEngine['label'] ?? 'VeloForum Native GameQ (PHP 8.3)')) ?></strong>.
          Natywne odpytywanie binarne UDP/TCP (Source/GoldSrc A2S_INFO + A2S_PLAYER, Minecraft SLP + rekordy DNS SRV, Bedrock RakNet, FiveM JSON, SA-MP, TeamSpeak 3) pobiera rzeczywistą mapę, graczy, sloty i ping bez instalowania zewnętrznych skryptów z GitHuba. Opcjonalnie możesz też doinstalować pakiet <code>austinb/gameq</code> przez Composer — zostanie wykryty automatycznie.
        </p>
      </div>

      <section class="vf-card vf-surface-card vf-acp-server-form-card">
        <div class="vf-u-s12 vf-card-head">
          <span><?= $editSrv ? 'Edytuj serwer GameQ: ' . View::e((string) $editSrv['name']) : 'Dodaj nowy serwer gry (GameQ)' ?></span>
          <?php if ($editSrv): ?>
            <a href="/admin?tab=servers" class="vf-btn vf-btn-sm vf-btn-secondary">Anuluj edycję</a>
          <?php endif; ?>
        </div>
        <form method="post" action="/admin/servers/save" class="vf-u-s27">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="server_id" value="<?= $editSrv ? (int) $editSrv['id'] : 0 ?>">

          <div class="vf-u-s217">
            <label>Nazwa wyświetlana (opcjonalnie — auto z GameQ)
              <input type="text" name="name" class="vf-input" maxlength="120" value="<?= View::e((string) ($editSrv['name'] ?? '')) ?>" placeholder="Zostaw puste, aby pobrać nazwę z serwera">
            </label>
            <label>Gra / Protokół GameQ *
              <select name="game_type" class="vf-input" data-vf-gameq-proto>
                <?php foreach ($protoMap as $pKey => $pMeta): ?>
                  <option
                    value="<?= View::e($pKey) ?>"
                    data-default-port="<?= (int) $pMeta['default_port'] ?>"
                    data-default-color="<?= View::e((string) $pMeta['color']) ?>"
                    <?= ((string) ($editSrv['game_type'] ?? 'cs2')) === $pKey ? 'selected' : '' ?>
                  ><?= View::e((string) $pMeta['label']) ?> (<?= View::e((string) $pMeta['short']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>

          <div class="vf-acp-srv-addr-grid">
            <label>Adres IP:PORT lub domena *
              <input type="text" name="host" class="vf-input" data-vf-gameq-host required maxlength="253" value="<?= View::e((string) ($editSrv['host'] ?? '')) ?>" placeholder="np. 145.239.23.140:27015 lub play.mojserwer.pl">
            </label>
            <label>Port gry *
              <input type="number" name="port" class="vf-input" data-vf-gameq-port required min="1024" max="65535" value="<?= (int) ($editSrv['port'] ?? 27015) ?>">
            </label>
            <label>Port Query (GameQ)
              <input type="number" name="query_port" class="vf-input" data-vf-gameq-qport min="1024" max="65535" value="<?= (int) ($editSrv['query_port'] ?? ($editSrv['port'] ?? 27015)) ?>" placeholder="Domyślnie = port gry">
            </label>
            <label>Maks. slotów
              <input type="number" name="max_players" class="vf-input" min="1" max="2048" value="<?= (int) ($editSrv['max_players'] ?? 32) ?>">
            </label>
          </div>

          <div class="vf-u-s218">
            <label>Etykieta / Tag (opcjonalnie)
              <input type="text" name="badge_label" class="vf-input" maxlength="32" value="<?= View::e((string) ($editSrv['badge_label'] ?? '')) ?>" placeholder="np. 128TR, VIP FREE, 1.21">
            </label>
            <label>Domyślna nazwa mapy / trybu
              <input type="text" name="map_name" class="vf-input" maxlength="64" value="<?= View::e((string) ($editSrv['map_name'] ?? '')) ?>" placeholder="np. de_mirage (nadpisywane przez GameQ)">
            </label>
            <label>Kolor akcentu
              <input type="color" name="color_hex" class="vf-u-s134 vf-input" data-vf-gameq-color value="<?= View::e((string) ($editSrv['color_hex'] ?? '#ea580c')) ?>">
            </label>
            <label>Kolejność wyświetlania
              <input type="number" name="position" class="vf-input" min="0" max="999" value="<?= (int) ($editSrv['position'] ?? (count($srvList) + 1)) ?>">
            </label>
          </div>

          <?php
            $editOwners = is_array($editSrv['owners'] ?? null) ? $editSrv['owners'] : [];
            $editOwnersPayload = [];
            foreach ($editOwners as $eo) {
              $eoid = (int) ($eo['id'] ?? 0);
              if ($eoid <= 0) { continue; }
              $editOwnersPayload[] = [
                'id'          => $eoid,
                'username'    => (string) ($eo['username'] ?? ''),
                'avatar_url'  => View::safeMediaUrl($eo['avatar_url'] ?? null) ?? '',
                'group_color' => View::safeGroupColor($eo['group_color'] ?? null, '#2563eb'),
                'group_name'  => (string) ($eo['group_name'] ?? 'Użytkownik'),
              ];
            }
            $editOwnersJson = htmlspecialchars(json_encode($editOwnersPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]', ENT_QUOTES, 'UTF-8');
          ?>
          <div class="vf-owner-picker-field" data-vf-owner-picker data-max-owners="8" data-initial-owners="<?= $editOwnersJson ?>">
            <div class="vf-owner-picker-head">
              <label for="vf-acp-owner-search">Właściciele serwera (wpisz nick, aby wyszukać i dodać)</label>
              <span class="vf-muted vf-owner-picker-count" data-vf-owner-count><?= count($editOwnersPayload) ?>/8</span>
            </div>
            <div class="vf-owner-picker-box" data-vf-owner-box>
              <div class="vf-owner-picker-chips" data-vf-owner-chips></div>
              <input
                type="text"
                id="vf-acp-owner-search"
                class="vf-owner-picker-input"
                data-vf-owner-input
                placeholder="Wpisz nick użytkownika (np. Marek, Anna)..."
                autocomplete="off"
                spellcheck="false"
              >
              <div class="vf-owner-picker-hidden" data-vf-owner-hidden>
                <?php foreach ($editOwnersPayload as $eo): ?>
                  <input type="hidden" name="owner_user_ids[]" value="<?= (int) $eo['id'] ?>">
                <?php endforeach; ?>
              </div>
              <div class="vf-owner-picker-dropdown" data-vf-owner-dropdown role="listbox" aria-label="Podpowiedzi użytkowników" hidden></div>
            </div>
            <div class="vf-u-s219 vf-muted">
              Możesz dodać od 1 do 8 właścicieli serwera — wszyscy będą widoczni na karcie serwera oraz otrzymają kartę „Zarządzane serwery” na swoim profilu.
            </div>
          </div>

          <div class="vf-u-s220">
            <label>Własny link „Połącz” (opcjonalnie)
              <input type="text" name="connect_url" class="vf-input" maxlength="300" value="<?= View::e((string) ($editSrv['custom_connect'] ?? '')) ?>" placeholder="Auto: steam://connect/IP:PORT lub fivem://...">
            </label>
            <label>Link do Sklepu / VIP (opcjonalnie)
              <input type="text" name="shop_url" class="vf-input" maxlength="300" value="<?= View::e((string) ($editSrv['shop_url'] ?? '')) ?>" placeholder="/donations lub https://sklep...">
            </label>
            <label>Link do listy banów (opcjonalnie)
              <input type="text" name="bans_url" class="vf-input" maxlength="300" value="<?= View::e((string) ($editSrv['bans_url'] ?? '')) ?>" placeholder="https://bany.twojadomena.pl">
            </label>
          </div>

          <div class="vf-u-s221">
            <label class="vf-u-s222">
              <input type="checkbox" name="is_active" value="1"<?= ($editSrv === null || !empty($editSrv['is_active'])) ? ' checked' : '' ?>>
              Widoczny na stronie głównej forum
            </label>
            <label class="vf-u-s222">
              <input type="checkbox" name="amxbans_connected" value="1"<?= ($editSrv !== null && !empty($editSrv['amxbans_connected'])) ? ' checked' : '' ?>>
              Podłącz serwer do modułu AMXBans CS 1.6
            </label>
            <label class="vf-u-s222">
              <input type="checkbox" name="query_now" value="1" checked>
              Odpytaj serwer przez GameQ natychmiast po zapisie
            </label>
          </div>

          <div class="vf-u-s223">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable"><?= $editSrv ? 'Zapisz zmiany serwera' : 'Dodaj serwer do listy' ?></button>
            <?php if ($editSrv): ?>
              <a href="/admin?tab=servers" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Powrót do dodawania</a>
            <?php endif; ?>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-u-s12 vf-card-head">
          <span>Skonfigurowane serwery (<?= count($srvList) ?>)</span>
          <form method="post" action="/admin/servers/refresh" class="vf-u-s14">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Odśwież wszystkie (GameQ)</button>
          </form>
        </div>
        <?php if ($srvList === []): ?>
          <div class="vf-row"><span class="vf-muted">Brak dodanych serwerów. Użyj formularza powyżej, aby dodać pierwszy serwer gry.</span></div>
        <?php else: ?>
          <?php foreach ($srvList as $sRow): ?>
            <div class="vf-u-s119 vf-row">
              <div class="vf-u-s224">
                <div class="vf-u-s225">
                  <span class="vf-srv-status-dot<?= !empty($sRow['is_online']) ? ' is-online' : ' is-offline' ?>"></span>
                  <span class="vf-srv-game" data-vf-style="--srv-color:<?= View::e((string) $sRow['color_hex']) ?>;"><?= View::e((string) $sRow['game_short']) ?></span>
                  <strong><?= View::e((string) $sRow['name']) ?></strong>
                  <?php if (empty($sRow['is_active'])): ?>
                    <span class="vf-muted">(Ukryty)</span>
                  <?php endif; ?>
                </div>
                <div class="vf-u-s226 vf-muted">
                  <code><?= View::e((string) $sRow['address']) ?></code>
                  <?php if ((int) $sRow['query_port'] !== (int) $sRow['port']): ?>
                    (query: <?= (int) $sRow['query_port'] ?>)
                  <?php endif; ?>
                  · Mapa: <strong><?= View::e((string) $sRow['map_name']) ?></strong>
                  · Gracze: <strong><?= (int) $sRow['current_players'] ?>/<?= (int) $sRow['max_players'] ?></strong>
                  <?php if (!empty($sRow['is_online']) && (int) $sRow['ping_ms'] > 0): ?>
                    · <?= (int) $sRow['ping_ms'] ?> ms
                  <?php endif; ?>
                  <?php
                    $rowOwners = is_array($sRow['owners'] ?? null) ? $sRow['owners'] : [];
                    if ($rowOwners !== []):
                  ?>
                    · <?= count($rowOwners) > 1 ? 'Właściciele:' : 'Właściciel:' ?>
                    <?php foreach ($rowOwners as $roIdx => $ro): ?>
                      <?= $roIdx > 0 ? ', ' : '' ?><?= !empty($ro['formatted_html'])
                        ? (string) $ro['formatted_html']
                        : View::formatUsername((string) ($ro['username'] ?? ''), $ro['group_color'] ?? null, $ro['group_prefix'] ?? null, $ro['group_suffix'] ?? null, $ro['group_name'] ?? null) ?>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </div>
              </div>
              <div class="vf-u-s55">
                <form method="post" action="/admin/servers/toggle-amxbans" class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="server_id" value="<?= (int) $sRow['id'] ?>">
                  <input type="hidden" name="redirect_tab" value="servers">
                  <button
                    type="submit"
                    class="vf-btn vf-btn-sm <?= !empty($sRow['amxbans_connected']) ? 'vf-amx-btn-ub' : 'vf-btn-secondary' ?>"
                    title="Przełącz podłączenie tego serwera do listy banów"
                  >Bany: <?= !empty($sRow['amxbans_connected']) ? 'ON' : 'OFF' ?></button>
                </form>
                <form method="post" action="/admin/servers/refresh" class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="server_id" value="<?= (int) $sRow['id'] ?>">
                  <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Testuj GameQ</button>
                </form>
                <a href="/admin?tab=servers&amp;edit_server=<?= (int) $sRow['id'] ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Edytuj</a>
                <form method="post" action="/admin/servers/toggle" class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="server_id" value="<?= (int) $sRow['id'] ?>">
                  <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary"><?= !empty($sRow['is_active']) ? 'Ukryj' : 'Pokaż' ?></button>
                </form>
                <form method="post" action="/admin/servers/delete" data-vf-confirm-delete class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <input type="hidden" name="server_id" value="<?= (int) $sRow['id'] ?>">
                  <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger" data-confirm-label="Na pewno usunąć?">Usuń</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Ustawienia modułu listy serwerów (GameQ)</div>
        <form method="post" action="/admin/servers/settings" class="vf-u-s227">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label class="vf-u-s228">
            <input type="checkbox" name="servers_enabled" value="1"<?= ($settings['servers_enabled'] ?? '1') === '1' ? ' checked' : '' ?>>
            Wyświetlaj moduł listy serwerów na stronie głównej forum
          </label>
          <label>Nagłówek modułu
            <input type="text" name="servers_title" class="vf-input" maxlength="90" value="<?= View::e((string) ($settings['servers_title'] ?? 'Lista serwerów społeczności')) ?>" required>
          </label>
          <div class="vf-u-s229">
            <label>Pozycja na stronie głównej
              <select name="servers_position" class="vf-input">
                <option value="top"<?= ($settings['servers_position'] ?? 'top') === 'top' ? ' selected' : '' ?>>Na samej górze (nad czatem i działami)</option>
                <option value="below_chat"<?= ($settings['servers_position'] ?? 'top') === 'below_chat' ? ' selected' : '' ?>>Pod czatem społeczności</option>
                <option value="bottom"<?= ($settings['servers_position'] ?? 'top') === 'bottom' ? ' selected' : '' ?>>Pod listą działów forum</option>
              </select>
            </label>
            <label>Czas cache odpytywania GameQ (sekundy)
              <input type="number" name="servers_refresh_seconds" class="vf-input" min="15" max="600" value="<?= (int) ($settings['servers_refresh_seconds'] ?? 60) ?>">
            </label>
          </div>
          <label class="vf-u-s222">
            <input type="checkbox" name="servers_show_players_modal" value="1"<?= ($settings['servers_show_players_modal'] ?? '1') === '1' ? ' checked' : '' ?>>
            Pokaż przycisk „Gracze” z podglądem listy graczy online
          </label>
          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz ustawienia modułu</button></div>
        </form>
      </section>

    <?php elseif ($tab === 'mod_templates'): ?>
      <?php
        $mtList = is_array($modTemplates ?? null) ? $modTemplates : [];
        $mtEdit = is_array($editingModTemplate ?? null) ? $editingModTemplate : null;
        $mtActiveCount = count(array_filter($mtList, static fn (array $t): bool => (int) ($t['is_active'] ?? 0) === 1));
        $mtTotalUses = array_sum(array_map(static fn (array $t): int => (int) ($t['used_count'] ?? 0), $mtList));
        $mtScopedCount = count(array_filter($mtList, static fn (array $t): bool => is_array($t['allowed_forum_ids'] ?? null) && $t['allowed_forum_ids'] !== []));

        $mtGroupMap = [];
        foreach ($groups as $gRow) {
          $mtGroupMap[(int) $gRow['id']] = $gRow;
        }
        $mtForumMap = [];
        foreach ($forums as $fRow) {
          $mtForumMap[(int) $fRow['id']] = $fRow;
        }
        $mtPrefixMap = [];
        foreach (($prefixes ?? []) as $pRow) {
          $mtPrefixMap[(int) $pRow['id']] = (string) ($pRow['label'] ?? '');
        }

        // Domyślne uprawnione grupy dla nowego szablonu: Administratorzy i Moderatorzy
        $defaultStaffGroupIds = [];
        foreach ($groups as $gRow) {
          if ((int) ($gRow['is_admin'] ?? 0) === 1 || (int) ($gRow['is_moderator'] ?? 0) === 1) {
            $defaultStaffGroupIds[] = (int) $gRow['id'];
          }
        }
        $editAllowedGroups = $mtEdit !== null
          ? (is_array($mtEdit['allowed_group_ids'] ?? null) ? $mtEdit['allowed_group_ids'] : [])
          : $defaultStaffGroupIds;
        $editAllowedForums = $mtEdit !== null && is_array($mtEdit['allowed_forum_ids'] ?? null)
          ? $mtEdit['allowed_forum_ids']
          : [];
        $editForumScope = $editAllowedForums === [] ? 'all' : 'selected';
        $editColor = ($mtEdit !== null && preg_match('/^#[0-9a-f]{6}$/i', (string) ($mtEdit['color_hex'] ?? '')))
          ? (string) $mtEdit['color_hex']
          : '#2563eb';
        $mtPlaceholders = [
          '{{topic_title}}'    => 'Tytuł tematu',
          '{{topic_author}}'   => 'Autor tematu',
          '{{moderator_name}}' => 'Nick moderatora',
          '{{forum_name}}'     => 'Nazwa działu',
          '{{date}}'           => 'Dzisiejsza data',
        ];
        // Spłaszczone drzewko działów z głębokością wcięcia
        $forumsByParent = [];
        foreach ($forums as $fRow) {
          $pid = (int) ($fRow['parent_id'] ?? 0);
          $forumsByParent[$pid][] = $fRow;
        }
        $flatForumTree = [];
        $walkForums = static function (int $parentId, int $depth) use (&$walkForums, &$forumsByParent, &$flatForumTree): void {
          foreach ($forumsByParent[$parentId] ?? [] as $node) {
            $node['_depth'] = $depth;
            $flatForumTree[] = $node;
            $walkForums((int) $node['id'], $depth + 1);
          }
        };
        $walkForums(0, 0);
      ?>
      <div class="vf-sec-kpi-grid">
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Wszystkie szablony</div>
          <div class="vf-sec-kpi-val"><?= count($mtList) ?></div>
        </div>
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Aktywne szablony</div>
          <div class="vf-sec-kpi-val"><?= $mtActiveCount ?></div>
        </div>
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Łączna liczba użyć</div>
          <div class="vf-sec-kpi-val"><?= number_format($mtTotalUses, 0, ',', ' ') ?></div>
        </div>
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Przypisane do wybranych działów</div>
          <div class="vf-sec-kpi-val"><?= $mtScopedCount ?></div>
        </div>
      </div>

      <section class="vf-u-s230 vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span><?= $mtEdit !== null ? ('Edycja szablonu moderacyjnego: ' . View::e((string) $mtEdit['title'])) : 'Nowy szablon moderacyjny' ?></span>
          <?php if ($mtEdit !== null): ?>
            <a href="/admin?tab=mod_templates" class="vf-btn vf-btn-sm vf-btn-secondary">Anuluj edycję</a>
          <?php endif; ?>
        </div>
        <form method="post" action="/admin/mod-templates/save" class="vf-u-s157" data-vf-modtpl-form>
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="id" value="<?= $mtEdit !== null ? (int) $mtEdit['id'] : 0 ?>">

          <div class="vf-u-s217">
            <label>Nazwa szablonu
              <input type="text" name="title" class="vf-input" maxlength="120" value="<?= View::e((string) ($mtEdit['title'] ?? '')) ?>" placeholder="np. Zamykam — sprawa rozwiązana" required>
            </label>
            <label>Krótki opis (widoczny dla moderatora)
              <input type="text" name="description" class="vf-input" maxlength="220" value="<?= View::e((string) ($mtEdit['description'] ?? '')) ?>" placeholder="np. Dodaje notkę podsumowującą i zamyka wątek">
            </label>
          </div>

          <div class="vf-u-s231">
            <label>Kolor akcentu szablonu
              <div class="vf-u-s232">
                <input type="color" name="color_hex" value="<?= View::e($editColor) ?>" class="vf-u-s233">
                <span class="vf-u-s116 vf-muted">Oznaczenie na liście szablonów</span>
              </div>
            </label>
            <label>Kolejność wyświetlania
              <input type="number" name="position" min="1" max="999" class="vf-input" value="<?= (int) ($mtEdit['position'] ?? (count($mtList) + 1)) ?>">
            </label>
            <label class="vf-u-s234">
              <input type="checkbox" name="is_active" value="1"<?= ($mtEdit === null || (int) ($mtEdit['is_active'] ?? 1) === 1) ? ' checked' : '' ?>>
              <span>Szablon aktywny (dostępny w tematach)</span>
            </label>
          </div>

          <div class="vf-modtpl-editor-block">
            <div class="vf-u-s235">
              <strong class="vf-u-s236">Treść odpowiedzi szablonu (edytor taki jak w postach)</strong>
              <span class="vf-u-s28 vf-muted">Pozostaw puste, jeśli szablon ma wykonać wyłącznie akcje na temacie</span>
            </div>
            <div class="vf-modtpl-vars-bar">
              <span class="vf-u-s237 vf-muted">Wstaw zmienną:</span>
              <?php foreach ($mtPlaceholders as $varToken => $varLabel): ?>
                <button type="button" class="vf-modtpl-var-btn" data-vf-modtpl-insert-var="<?= View::e($varToken) ?>" title="Wstaw <?= View::e($varToken) ?> do edytora">
                  <code><?= View::e($varToken) ?></code>
                  <span><?= View::e($varLabel) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
            <textarea
              name="content_html"
              rows="6"
              class="vf-textarea"
              data-vf-wysiwyg
              data-vf-modtpl-editor
              placeholder="Sformatuj treść odpowiedzi moderatora... Możesz użyć kolorów, cytatów, list, obrazków oraz zmiennych powyżej."
            ><?= View::e((string) ($mtEdit['content_html'] ?? '')) ?></textarea>
          </div>

          <div class="vf-modtpl-perms-grid">
            <div class="vf-modtpl-box">
              <div class="vf-modtpl-box-head">
                <strong>Kto może używać tego szablonu (Grupy)</strong>
                <div class="vf-u-s29">
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-modtpl-group-preset="staff">Zespół</button>
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-modtpl-group-preset="all">Wszystkie</button>
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-modtpl-group-preset="none">Wyczyść</button>
                </div>
              </div>
              <p class="vf-u-s238 vf-muted">
                Sprawdzana jest grupa główna i grupy dodatkowe użytkownika. Brak zaznaczenia ogranicza użycie wyłącznie do głównych administratorów.
              </p>
              <details class="vf-check-dropdown" data-vf-check-dropdown>
                <summary class="vf-check-dropdown-trigger">
                  <span class="vf-check-dropdown-title">Wybierz uprawnione grupy</span>
                  <span class="vf-check-dropdown-meta">
                    <span class="vf-check-dropdown-count">Wybrano: <strong data-vf-check-dropdown-count><?= count($editAllowedGroups) ?></strong> / <?= count($groups) ?></span>
                    <i class="fa-solid fa-chevron-down vf-check-dropdown-caret" aria-hidden="true"></i>
                  </span>
                </summary>
                <div class="vf-check-dropdown-body">
                  <div class="vf-modtpl-check-list" data-vf-modtpl-groups-grid>
                    <?php foreach ($groups as $grp): ?>
                      <?php
                        $gid = (int) $grp['id'];
                        $isChecked = in_array($gid, $editAllowedGroups, true);
                        $isStaffGrp = (int) ($grp['is_admin'] ?? 0) === 1 || (int) ($grp['is_moderator'] ?? 0) === 1;
                        $gCol = preg_match('/^#[0-9a-f]{6}$/i', (string) ($grp['color_hex'] ?? '')) ? (string) $grp['color_hex'] : '#64748b';
                      ?>
                      <label class="vf-modtpl-check-item">
                        <input type="checkbox" name="allowed_group_ids[]" value="<?= $gid ?>" data-is-staff="<?= $isStaffGrp ? '1' : '0' ?>"<?= $isChecked ? ' checked' : '' ?>>
                        <span class="vf-modtpl-swatch" data-vf-style="background:<?= View::e($gCol) ?>;" aria-hidden="true"></span>
                        <span><?= View::e((string) $grp['name']) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>
              </details>
            </div>

            <div class="vf-modtpl-box">
              <div class="vf-modtpl-box-head">
                <strong>W jakich działach szablon jest aktywny</strong>
              </div>
              <div class="vf-u-s239">
                <label class="vf-u-s240">
                  <input type="radio" name="forum_scope" value="all" data-vf-modtpl-forum-mode<?= $editForumScope === 'all' ? ' checked' : '' ?>>
                  <span>Wszystkie działy forum</span>
                </label>
                <label class="vf-u-s240">
                  <input type="radio" name="forum_scope" value="selected" data-vf-modtpl-forum-mode<?= $editForumScope === 'selected' ? ' checked' : '' ?>>
                  <span>Tylko wybrane działy i kategorie</span>
                </label>
              </div>
              <div data-vf-modtpl-forum-list<?= $editForumScope === 'all' ? ' hidden' : '' ?>>
                <p class="vf-u-s241 vf-muted">
                  Zaznaczenie kategorii nadrzędnej automatycznie aktywuje szablon we wszystkich jej poddziałach.
                </p>
                <details class="vf-check-dropdown" data-vf-check-dropdown>
                  <summary class="vf-check-dropdown-trigger">
                    <span class="vf-check-dropdown-title">Wybierz działy i kategorie</span>
                    <span class="vf-check-dropdown-meta">
                      <span class="vf-check-dropdown-count">Wybrano: <strong data-vf-check-dropdown-count><?= count($editAllowedForums) ?></strong> / <?= count($flatForumTree) ?></span>
                      <i class="fa-solid fa-chevron-down vf-check-dropdown-caret" aria-hidden="true"></i>
                    </span>
                  </summary>
                  <div class="vf-check-dropdown-body">
                    <div class="vf-modtpl-forum-tree">
                      <?php foreach ($flatForumTree as $fNode): ?>
                        <?php
                          $fid = (int) $fNode['id'];
                          $fDepth = (int) ($fNode['_depth'] ?? 0);
                          $fIsCat = (int) ($fNode['is_category'] ?? 0) === 1;
                        ?>
                        <label class="vf-modtpl-check-item" data-vf-style="padding-left:<?= 8 + $fDepth * 16 ?>px;">
                          <input type="checkbox" name="allowed_forum_ids[]" value="<?= $fid ?>"<?= in_array($fid, $editAllowedForums, true) ? ' checked' : '' ?>>
                          <span data-vf-style="font-weight:<?= $fIsCat ? '600' : '400' ?>;"><?= View::e((string) $fNode['name']) ?></span>
                          <?php if ($fIsCat): ?>
                            <span class="vf-u-s242 vf-muted">(kategoria)</span>
                          <?php endif; ?>
                        </label>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </details>
              </div>
            </div>
          </div>

          <div class="vf-modtpl-box">
            <div class="vf-modtpl-box-head">
              <strong>Dodatkowe akcje wykonywane automatycznie na temacie</strong>
            </div>
            <div class="vf-u-s243">
              <label>Status zamknięcia tematu
                <select name="lock_action" class="vf-select">
                  <?php $la = (string) ($mtEdit['lock_action'] ?? 'none'); ?>
                  <option value="none"<?= $la === 'none' ? ' selected' : '' ?>>Bez zmian</option>
                  <option value="lock"<?= $la === 'lock' ? ' selected' : '' ?>>Zamknij temat</option>
                  <option value="unlock"<?= $la === 'unlock' ? ' selected' : '' ?>>Otwórz temat</option>
                </select>
              </label>
              <label>Przypięcie tematu
                <select name="pin_action" class="vf-select">
                  <?php $pa = (string) ($mtEdit['pin_action'] ?? 'none'); ?>
                  <option value="none"<?= $pa === 'none' ? ' selected' : '' ?>>Bez zmian</option>
                  <option value="pin"<?= $pa === 'pin' ? ' selected' : '' ?>>Przypnij temat</option>
                  <option value="unpin"<?= $pa === 'unpin' ? ' selected' : '' ?>>Odepnij temat</option>
                </select>
              </label>
              <label>Przenieś temat do działu
                <select name="move_to_forum_id" class="vf-select">
                  <?php $mv = (int) ($mtEdit['move_to_forum_id'] ?? 0); ?>
                  <option value="0">— Nie przenoś —</option>
                  <?php foreach ($flatForumTree as $fNode): ?>
                    <?php if ((int) ($fNode['is_category'] ?? 0) === 1) { continue; } ?>
                    <option value="<?= (int) $fNode['id'] ?>"<?= $mv === (int) $fNode['id'] ? ' selected' : '' ?>>
                      <?= str_repeat('— ', (int) ($fNode['_depth'] ?? 0)) . View::e((string) $fNode['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Ustaw prefiks tematu
                <select name="set_prefix_id" class="vf-select">
                  <?php $sp = (int) ($mtEdit['set_prefix_id'] ?? 0); ?>
                  <option value="0">— Bez zmian —</option>
                  <?php foreach (($prefixes ?? []) as $px): ?>
                    <option value="<?= (int) $px['id'] ?>"<?= $sp === (int) $px['id'] ? ' selected' : '' ?>>
                      <?= View::e((string) $px['label']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label>Dopisek przed tytułem
                <input type="text" name="title_prefix" class="vf-input" maxlength="40" value="<?= View::e((string) ($mtEdit['title_prefix'] ?? '')) ?>" placeholder="np. [Rozwiązane]">
              </label>
              <label>Dopisek po tytule
                <input type="text" name="title_suffix" class="vf-input" maxlength="40" value="<?= View::e((string) ($mtEdit['title_suffix'] ?? '')) ?>" placeholder="np. [Archiwum]">
              </label>
            </div>
          </div>

          <div class="vf-u-s223">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable"><?= $mtEdit !== null ? 'Zapisz zmiany szablonu' : 'Dodaj szablon moderacyjny' ?></button>
            <?php if ($mtEdit !== null): ?>
              <a href="/admin?tab=mod_templates" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Anuluj</a>
            <?php endif; ?>
          </div>
        </form>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span>Zapisane szablony moderacyjne (<?= count($mtList) ?>)</span>
          <input type="search" class="vf-u-s244 vf-input" data-vf-modtpl-filter placeholder="Filtruj szablony po nazwie...">
        </div>
        <div class="vf-sec-table-wrap">
          <table class="vf-table">
            <thead>
              <tr>
                <th>Szablon</th>
                <th>Uprawnione grupy</th>
                <th>Aktywne działy</th>
                <th>Akcje tematu</th>
                <th class="vf-u-s245">Użycia</th>
                <th class="vf-u-s54">Zarządzanie</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($mtList === []): ?>
                <tr><td colspan="6" class="vf-u-s246 vf-muted">Brak zdefiniowanych szablonów moderacyjnych. Utwórz pierwszy szablon powyżej.</td></tr>
              <?php else: ?>
                <?php foreach ($mtList as $mt): ?>
                  <?php
                    $mtCol = preg_match('/^#[0-9a-f]{6}$/i', (string) ($mt['color_hex'] ?? '')) ? (string) $mt['color_hex'] : '#2563eb';
                    $mtActive = (int) ($mt['is_active'] ?? 1) === 1;
                    $mtGrps = is_array($mt['allowed_group_ids'] ?? null) ? $mt['allowed_group_ids'] : [];
                    $mtFrms = is_array($mt['allowed_forum_ids'] ?? null) ? $mt['allowed_forum_ids'] : [];
                    $mtActs = [];
                    if (trim(strip_tags((string) ($mt['content_html'] ?? ''))) !== '') { $mtActs[] = 'Odpowiedź'; }
                    if (($mt['lock_action'] ?? 'none') === 'lock') { $mtActs[] = 'Zamknij'; }
                    elseif (($mt['lock_action'] ?? 'none') === 'unlock') { $mtActs[] = 'Otwórz'; }
                    if (($mt['pin_action'] ?? 'none') === 'pin') { $mtActs[] = 'Przypnij'; }
                    elseif (($mt['pin_action'] ?? 'none') === 'unpin') { $mtActs[] = 'Odepnij'; }
                    if (!empty($mt['move_to_forum_id'])) {
                      $mvName = $mtForumMap[(int) $mt['move_to_forum_id']]['name'] ?? ('#' . (int) $mt['move_to_forum_id']);
                      $mtActs[] = 'Przenieś → ' . $mvName;
                    }
                    if (!empty($mt['set_prefix_id'])) {
                      $mtActs[] = 'Prefiks: ' . ($mtPrefixMap[(int) $mt['set_prefix_id']] ?? ('#' . (int) $mt['set_prefix_id']));
                    }
                    if (trim((string) ($mt['title_prefix'] ?? '')) !== '') { $mtActs[] = 'Przed: ' . trim((string) $mt['title_prefix']); }
                    if (trim((string) ($mt['title_suffix'] ?? '')) !== '') { $mtActs[] = 'Po: ' . trim((string) $mt['title_suffix']); }
                  ?>
                  <tr data-vf-modtpl-row="<?= View::e(mb_strtolower((string) $mt['title'] . ' ' . (string) ($mt['description'] ?? ''))) ?>">
                    <td>
                      <div class="vf-u-s225">
                        <span class="vf-modtpl-swatch" data-vf-style="background:<?= View::e($mtCol) ?>;" aria-hidden="true"></span>
                        <strong><?= View::e((string) $mt['title']) ?></strong>
                        <span class="vf-sec-badge <?= $mtActive ? 'is-ok' : 'is-warn' ?>"><?= $mtActive ? 'Aktywny' : 'Wyłączony' ?></span>
                      </div>
                      <?php if (trim((string) ($mt['description'] ?? '')) !== ''): ?>
                        <div class="vf-u-s247 vf-muted"><?= View::e((string) $mt['description']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($mtGrps === []): ?>
                        <span class="vf-u-s248 vf-muted">Tylko Główny Admin</span>
                      <?php else: ?>
                        <div class="vf-u-s249">
                          <?php foreach ($mtGrps as $gid): ?>
                            <?php $gInfo = $mtGroupMap[(int) $gid] ?? null; ?>
                            <?php if ($gInfo): ?>
                              <span class="vf-modtpl-act-tag"><?= View::e((string) $gInfo['name']) ?></span>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?php if ($mtFrms === []): ?>
                        <span class="vf-u-s248 vf-muted">Wszystkie działy</span>
                      <?php else: ?>
                        <div class="vf-u-s249">
                          <?php foreach (array_slice($mtFrms, 0, 3) as $fid): ?>
                            <?php $fInfo = $mtForumMap[(int) $fid] ?? null; ?>
                            <?php if ($fInfo): ?>
                              <span class="vf-modtpl-act-tag"><?= View::e((string) $fInfo['name']) ?></span>
                            <?php endif; ?>
                          <?php endforeach; ?>
                          <?php if (count($mtFrms) > 3): ?>
                            <span class="vf-u-s28 vf-muted">+<?= count($mtFrms) - 3 ?></span>
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td>
                      <div class="vf-u-s249">
                        <?php foreach ($mtActs as $act): ?>
                          <span class="vf-modtpl-act-tag"><?= View::e($act) ?></span>
                        <?php endforeach; ?>
                      </div>
                    </td>
                    <td class="vf-u-s250"><?= (int) ($mt['used_count'] ?? 0) ?></td>
                    <td class="vf-u-s61">
                      <a href="/admin?tab=mod_templates&edit_mod_template=<?= (int) $mt['id'] ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Edytuj</a>
                      <form method="post" action="/admin/mod-templates/toggle" class="vf-u-s251">
                        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $mt['id'] ?>">
                        <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary"><?= $mtActive ? 'Wyłącz' : 'Włącz' ?></button>
                      </form>
                      <form method="post" action="/admin/mod-templates/delete" class="vf-u-s62" data-vf-confirm-delete>
                        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                        <input type="hidden" name="id" value="<?= (int) $mt['id'] ?>">
                        <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger" data-confirm-label="Potwierdź">Usuń</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($tab === 'amxbans'): ?>
      <?php
        $amxCfg = is_array($amxBansCfg ?? null) ? $amxBansCfg : [];
        $amxActiveSub = (string) ($amxSub ?? 'database');
        $amxAdmins = is_array($amxAdminsList ?? null) ? $amxAdminsList : [];
        $amxBansRows = is_array($amxBansList ?? null) ? $amxBansList : [];
        $amxEditAdm = is_array($editingAmxAdmin ?? null) ? $editingAmxAdmin : null;
        $amxPrefixes = is_array($amxServicePrefixes ?? null) ? $amxServicePrefixes : [];
        $amxEditPfx = is_array($editingAmxPrefix ?? null) ? $editingAmxPrefix : null;
        $amxAllServers = is_array($gameServers ?? null) ? $gameServers : [];
        $connectedSrvList = array_values(array_filter($amxAllServers, static fn (array $s): bool => !empty($s['amxbans_connected'])));
        $amxCountries = is_array($amxCountryCatalog ?? null) ? $amxCountryCatalog : \VeloForum\Service\AmxBansService::COUNTRY_CATALOG;
        $amxMembersBrief = is_array($allMembersBrief ?? null) ? $allMembersBrief : [];
        $amxForumsList = array_values(array_filter(is_array($forums ?? null) ? $forums : [], static fn (array $f): bool => empty($f['is_category'])));
        $amxFlagDefs = [
          'a' => 'Immunitet', 'b' => 'Rezerwacja slota', 'c' => 'amx_kick', 'd' => 'amx_ban/unban',
          'e' => 'amx_slay/slap', 'f' => 'amx_map', 'g' => 'amx_cvar', 'h' => 'amx_cfg',
          'i' => 'amx_chat', 'j' => 'amx_vote', 'k' => 'sv_password', 'l' => 'amx_rcon',
          'm' => 'Flaga M', 'n' => 'Flaga N', 'o' => 'Flaga O', 'p' => 'Flaga P',
          'q' => 'Flaga Q', 'r' => 'Flaga R', 's' => 'Flaga S', 't' => 'Flaga T',
          'u' => 'Menu AMXX', 'z' => 'Gracz (Z)',
        ];
        $curAdmAccess = \VeloForum\Service\AmxBansService::sanitizeAccessFlags((string) ($amxEditAdm['access'] ?? 'bcdefijtu'));
        $curAdmFlags = (string) ($amxEditAdm['flags'] ?? 'ce');
        $curAdmMemberId = (int) ($amxEditAdm['forum_member_id'] ?? 0);
        $curAdmPrefixId = (int) ($amxEditAdm['service_prefix_id'] ?? 0);
        $curAdmMemberName = (string) ($amxEditAdm['forum_username'] ?? '');
        $curAdmMemberColor = View::safeGroupColor($amxEditAdm['forum_group_color'] ?? null, '#2563eb');
        $curAdmMemberSteam = (string) ($amxEditAdm['steamid'] ?? '');
        if ($curAdmMemberId > 0 && $curAdmMemberName === '') {
          foreach ($amxMembersBrief as $mb) {
            if ((int) ($mb['id'] ?? 0) === $curAdmMemberId) {
              $curAdmMemberName = (string) ($mb['username'] ?? '');
              $curAdmMemberColor = View::safeGroupColor($mb['group_color'] ?? null, '#2563eb');
              $curAdmMemberSteam = (string) ($mb['steam_id2'] ?? $curAdmMemberSteam);
              break;
            }
          }
        }
        $curAdmServiceComment = trim((string) ($amxEditAdm['service_comment'] ?? ''));
        if ($curAdmServiceComment === '') {
          $curAdmServiceComment = trim((string) ($amxEditAdm['service_label'] ?? ''));
        }
        $curAdmAssignedServers = array_map('intval', is_array($amxEditAdm['assigned_server_ids'] ?? null) ? $amxEditAdm['assigned_server_ids'] : []);
        $curAppealForumId = (int) ($amxCfg['appeal_forum_id'] ?? ($settings['amxbans_appeal_forum_id'] ?? 0));
      ?>
      <section class="vf-u-s252 vf-card vf-surface-card">
        <div class="vf-u-s253">
          <div>
            <h2 class="vf-u-s254">AMXBans CS 1.6 — Integracja bazy MySQL</h2>
            <p class="vf-u-s255 vf-muted">Połącz forum z bazą AMXBans 6.x / GM-AMXBans, wybieraj podłączone serwery, przypisuj użytkowników forum do usług AMXX oraz zarządzaj banami.</p>
          </div>
          <a href="/bans" class="vf-btn vf-btn-sm vf-btn-secondary">Otwórz podstronę /bans →</a>
        </div>

        <div class="vf-u-s215 vf-amx-tabs">
          <a href="/admin?tab=amxbans&sub=database" class="vf-amx-tab <?= $amxActiveSub === 'database' ? 'is-active' : '' ?>">Baza danych i moduł</a>
          <a href="/admin?tab=amxbans&sub=servers" class="vf-amx-tab <?= $amxActiveSub === 'servers' ? 'is-active' : '' ?>">Podłączone serwery (<?= count($connectedSrvList) ?>/<?= count($amxAllServers) ?>)</a>
          <a href="/admin?tab=amxbans&sub=admins" class="vf-amx-tab <?= $amxActiveSub === 'admins' ? 'is-active' : '' ?>">Admini i usługi AMXX (<?= count($amxAdmins) ?>)</a>
          <a href="/admin?tab=amxbans&sub=bans" class="vf-amx-tab <?= $amxActiveSub === 'bans' ? 'is-active' : '' ?>">Bany CS 1.6 (<?= (int) ($amxBansStats['total'] ?? 0) ?>)</a>
        </div>

        <?php if (!empty($amxBansError)): ?>
          <div class="vf-u-s96 vf-alert vf-alert-danger"><?= View::e((string) $amxBansError) ?></div>
        <?php endif; ?>

        <?php if ($amxActiveSub === 'database'): ?>
          <form method="post" action="/admin/amxbans/settings" class="vf-u-s256">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <label class="vf-u-s257">
              <input type="checkbox" name="amxbans_enabled" value="1" <?= !empty($amxCfg['enabled']) ? 'checked' : '' ?>>
              Włącz moduł AMXBans i publiczną podstronę /bans
            </label>

            <div class="vf-u-s220">
              <label class="vf-field">
                <span>Host bazy MySQL</span>
                <input type="text" name="amxbans_db_host" class="vf-input" value="<?= View::e((string) ($amxCfg['db_host'] ?? '')) ?>" placeholder="127.0.0.1 lub sql.domena.pl">
              </label>
              <label class="vf-field">
                <span>Port MySQL</span>
                <input type="number" name="amxbans_db_port" class="vf-input" min="1" max="65535" value="<?= (int) ($amxCfg['db_port'] ?? 3306) ?>">
              </label>
              <label class="vf-field">
                <span>Prefiks tabel AMXBans</span>
                <input type="text" name="amxbans_db_prefix" class="vf-input" value="<?= View::e((string) ($amxCfg['db_prefix'] ?? 'amx_')) ?>" placeholder="amx_">
              </label>
              <label class="vf-field">
                <span>Nazwa bazy danych</span>
                <input type="text" name="amxbans_db_name" class="vf-input" value="<?= View::e((string) ($amxCfg['db_name'] ?? '')) ?>" placeholder="amxbans_cs16">
              </label>
              <label class="vf-field">
                <span>Użytkownik MySQL</span>
                <input type="text" name="amxbans_db_user" class="vf-input" value="<?= View::e((string) ($amxCfg['db_user'] ?? '')) ?>" placeholder="amxbans_user">
              </label>
              <label class="vf-field">
                <span>Hasło bazy MySQL</span>
                <input type="password" name="amxbans_db_pass" class="vf-input" value="" autocomplete="new-password" placeholder="<?= !empty($amxCfg['has_password']) ? 'Zapisane (zostaw puste, aby zachować)' : 'Wpisz hasło bazy MySQL' ?>">
              </label>
            </div>

            <div class="vf-u-s258">
              <label class="vf-field">
                <span>Tytuł podstrony /bans</span>
                <input type="text" name="amxbans_page_title" class="vf-input" value="<?= View::e((string) ($amxCfg['page_title'] ?? 'AMXBans CS 1.6')) ?>">
              </label>
              <label class="vf-field">
                <span>Opis pod nagłówkiem</span>
                <input type="text" name="amxbans_page_subtitle" class="vf-input" value="<?= View::e((string) ($amxCfg['page_subtitle'] ?? '')) ?>">
              </label>
              <label class="vf-field">
                <span>Banów na stronę</span>
                <input type="number" name="amxbans_per_page" class="vf-input" min="5" max="100" value="<?= (int) ($amxCfg['per_page'] ?? 20) ?>">
              </label>
              <label class="vf-field">
                <span>Dział odwołań od banów (UB)</span>
                <select name="amxbans_appeal_forum_id" class="vf-select">
                  <option value="0">— Brak przycisku odwołania —</option>
                  <?php foreach ($amxForumsList as $af): ?>
                    <option value="<?= (int) $af['id'] ?>" <?= $curAppealForumId === (int) $af['id'] ? 'selected' : '' ?>>
                      <?= View::e((string) $af['name']) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
              </label>
            </div>

            <div class="vf-u-s259">
              <label class="vf-u-s260">
                <input type="checkbox" name="amxbans_show_admins_tab" value="1" <?= !empty($amxCfg['show_admins_tab']) ? 'checked' : '' ?>>
                Pokazuj zakładkę „Admini serwerów” na /bans
              </label>
              <label class="vf-u-s260">
                <input type="checkbox" name="amxbans_show_ip_public" value="1" <?= !empty($amxCfg['show_ip_public']) ? 'checked' : '' ?>>
                Pokazuj pełne IP graczy publicznie (kadra zawsze widzi IP)
              </label>
            </div>

            <div class="vf-u-s261">
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz konfigurację AMXBans</button>
            </div>
          </form>
          <form method="post" action="/admin/amxbans/test" class="vf-u-s193">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Testuj połączenie z zewnętrzną bazą MySQL</button>
          </form>

        <?php elseif ($amxActiveSub === 'servers'): ?>
          <div class="vf-u-s166">
            <p class="vf-u-s262 vf-muted">
              Nie każdy serwer z listy serwerów musi korzystać z AMXBans CS 1.6 (np. CS2, FiveM, TeamSpeak czy Minecraft). Zaznacz poniżej tylko te serwery, które mają być podłączone do modułu <code>/bans</code> i wyświetlać link do listy banów na karcie serwera.
            </p>
            <?php if ($amxAllServers === []): ?>
              <div class="vf-subbox vf-muted">Brak serwerów w module „Lista serwerów”. Dodaj najpierw serwery w zakładce Serwery.</div>
            <?php else: ?>
              <div class="vf-table-wrap">
                <table class="vf-table">
                  <thead>
                    <tr>
                      <th>Serwer</th>
                      <th>Gra / Adres</th>
                      <th>Status AMXBans</th>
                      <th class="vf-u-s54">Akcja</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($amxAllServers as $sRow):
                      $isConn = !empty($sRow['amxbans_connected']);
                    ?>
                      <tr>
                        <td>
                          <div class="vf-u-s225">
                            <span class="vf-srv-status-dot<?= !empty($sRow['is_online']) ? ' is-online' : ' is-offline' ?>"></span>
                            <strong><?= View::e((string) $sRow['name']) ?></strong>
                          </div>
                        </td>
                        <td>
                          <span class="vf-srv-game" data-vf-style="--srv-color:<?= View::e((string) $sRow['color_hex']) ?>;"><?= View::e((string) $sRow['game_short']) ?></span>
                          <code class="vf-u-s263"><?= View::e((string) $sRow['address']) ?></code>
                        </td>
                        <td>
                          <?php if ($isConn): ?>
                            <span class="vf-u-s264">Podłączony do AMXBans</span>
                          <?php else: ?>
                            <span class="vf-u-s90 vf-muted">Niepodłączony (poza AMXBans)</span>
                          <?php endif; ?>
                        </td>
                        <td class="vf-u-s61">
                          <form method="post" action="/admin/servers/toggle-amxbans" class="vf-u-s62">
                            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                            <input type="hidden" name="server_id" value="<?= (int) $sRow['id'] ?>">
                            <input type="hidden" name="redirect_tab" value="amxbans">
                            <button type="submit" class="vf-btn vf-btn-sm <?= $isConn ? 'vf-btn-danger' : 'vf-amx-btn-ub' ?>">
                              <?= $isConn ? 'Odłącz od AMXBans' : 'Podłącz do AMXBans' ?>
                            </button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>

        <?php elseif ($amxActiveSub === 'admins'): ?>
          <div class="vf-amx-prefix-manager">
            <div class="vf-amx-prefix-manager-head">
              <div>
                <strong>Prefiksy przed usługą AMXBans</strong>
                <div class="vf-muted">Twórz własne prefiksy (np. <code>ADMIN DD2</code>, <code>OPIEKUN</code>, <code>VIP</code>, <code>SVIP</code>), aby od razu było widać rodzaj usługi na liście /bans i w ACP.</div>
              </div>
              <?php if ($amxEditPfx): ?>
                <a href="/admin?tab=amxbans&sub=admins" class="vf-btn vf-btn-sm vf-btn-secondary">Anuluj edycję prefiksu</a>
              <?php endif; ?>
            </div>
            <form method="post" action="/admin/amxbans/prefix/save" class="vf-amx-prefix-form">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="hidden" name="id" value="<?= (int) ($amxEditPfx['id'] ?? 0) ?>">
              <input
                type="text"
                name="name"
                class="vf-input"
                maxlength="48"
                required
                value="<?= View::e((string) ($amxEditPfx['name'] ?? '')) ?>"
                placeholder="Nazwa prefiksu (np. ADMIN DD2, VIP, SVIP)..."
              >
              <label class="vf-amx-prefix-color-pick" title="Kolor prefiksu">
                <input type="color" name="color_hex" value="<?= View::e((string) ($amxEditPfx['color_hex'] ?? '#2563eb')) ?>">
                <span>Kolor</span>
              </label>
              <input
                type="number"
                name="position"
                class="vf-input vf-amx-prefix-pos"
                min="1"
                max="999"
                value="<?= (int) ($amxEditPfx['position'] ?? (count($amxPrefixes) + 1)) ?>"
                title="Kolejność wyświetlania"
                aria-label="Kolejność"
              >
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-primary">
                <?= $amxEditPfx ? 'Zapisz prefiks' : '+ Dodaj prefiks' ?>
              </button>
            </form>
            <?php if ($amxPrefixes !== []): ?>
              <div class="vf-amx-prefix-list">
                <?php foreach ($amxPrefixes as $sp):
                  $spColor = View::safeGroupColor($sp['color_hex'] ?? null, '#2563eb');
                ?>
                  <div class="vf-amx-prefix-item">
                    <span class="vf-amx-service-prefix" data-vf-style="--amx-pfx:<?= View::e($spColor) ?>;"><?= View::e((string) $sp['name']) ?></span>
                    <a href="/admin?tab=amxbans&sub=admins&edit_amx_prefix=<?= (int) $sp['id'] ?>" class="vf-amx-prefix-act" title="Edytuj prefiks">Edytuj</a>
                    <form method="post" action="/admin/amxbans/prefix/delete" class="vf-u-s280" data-vf-confirm-delete>
                      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                      <input type="hidden" name="id" value="<?= (int) $sp['id'] ?>">
                      <button type="submit" class="vf-amx-prefix-act is-del" data-confirm-label="Na pewno?" title="Usuń prefiks">×</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="vf-muted" style="font-size:12px;">Brak zdefiniowanych prefiksów usług — dodaj pierwszy powyżej.</div>
            <?php endif; ?>
          </div>

          <?php if (empty($amxCfg['is_configured'])): ?>
            <p class="vf-muted">Najpierw zapisz dane połączenia do bazy danych AMXBans w zakładce „Baza danych i moduł”.</p>
          <?php else: ?>
            <div class="vf-u-s265">
              <form method="post" action="/admin/amxbans/admin/save" class="vf-u-s266" data-vf-amx-admin-form>
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <input type="hidden" name="id" value="<?= (int) ($amxEditAdm['id'] ?? 0) ?>">
                <div class="vf-u-s267">
                  <strong class="vf-u-s268"><?= $amxEditAdm ? ('Edycja admina / usługi #' . (int) $amxEditAdm['id']) : 'Dodaj admina / usługę AMXX' ?></strong>
                  <?php if ($amxEditAdm): ?>
                    <a href="/admin?tab=amxbans&sub=admins" class="vf-u-s116 vf-muted">Anuluj</a>
                  <?php endif; ?>
                </div>
                <div class="vf-field">
                  <span>Przypisz użytkownika forum (opcjonalnie)</span>
                  <div class="vf-amx-member-picker" data-vf-amx-member-picker>
                    <input type="hidden" name="forum_member_id" value="<?= $curAdmMemberId ?>" data-vf-amx-member-id>
                    <div class="vf-amx-member-chip-wrap" data-vf-amx-member-chip<?= $curAdmMemberId > 0 && $curAdmMemberName !== '' ? '' : ' hidden' ?>>
                      <?php if ($curAdmMemberId > 0 && $curAdmMemberName !== ''): ?>
                        <span class="vf-owner-picker-chip">
                          <span class="vf-owner-picker-ava" data-vf-style="background:<?= View::e($curAdmMemberColor) ?>;"><?= View::e(mb_strtoupper(mb_substr($curAdmMemberName, 0, 1))) ?></span>
                          <span class="vf-owner-picker-name" data-vf-style="color:<?= View::e($curAdmMemberColor) ?>;"><?= View::e($curAdmMemberName) ?></span>
                          <?php if ($curAdmMemberSteam !== ''): ?>
                            <code class="vf-u-s269"><?= View::e($curAdmMemberSteam) ?></code>
                          <?php endif; ?>
                          <button type="button" class="vf-owner-picker-rm" data-vf-amx-member-clear aria-label="Usuń powiązanie"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
                        </span>
                      <?php endif; ?>
                    </div>
                    <div class="vf-owner-picker-input-wrap">
                      <input
                        type="text"
                        class="vf-input"
                        data-vf-amx-member-input
                        placeholder="Wpisz literki nicku użytkownika (np. Marek, Anna)..."
                        autocomplete="off"
                      >
                      <div class="vf-owner-picker-dropdown" data-vf-amx-member-dropdown hidden></div>
                    </div>
                  </div>
                  <span class="vf-u-s270 vf-muted">Wpisz początek nicku i wybierz osobę z listy. Jeśli ma połączony Steam, SteamID uzupełni się automatycznie, a przy banach pojawi się jej nick z forum w nawiasie.</span>
                </div>
                <label class="vf-field">
                  <span>Prefiks przed usługą (opcjonalnie)</span>
                  <select name="service_prefix_id" class="vf-select">
                    <option value="0">— Brak prefiksu —</option>
                    <?php foreach ($amxPrefixes as $sp): ?>
                      <option value="<?= (int) $sp['id'] ?>" <?= $curAdmPrefixId === (int) $sp['id'] ? 'selected' : '' ?>>
                        [<?= View::e((string) $sp['name']) ?>]
                      </option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="vf-field">
                  <span>Komentarz do usługi / notatka (opcjonalnie)</span>
                  <input type="text" name="service_comment" class="vf-input" maxlength="255" value="<?= View::e($curAdmServiceComment) ?>" placeholder="np. Opłacony do końca miesiąca, opiekun DD2, składka przelewem...">
                </label>
                <label class="vf-field">
                  <span>SteamID / Nick / IP (username) *</span>
                  <input type="text" name="username" class="vf-input" required value="<?= View::e((string) ($amxEditAdm['username'] ?? '')) ?>" placeholder="STEAM_0:0:12345678">
                </label>
                <label class="vf-field">
                  <span>Wyświetlany nick na serwerze</span>
                  <input type="text" name="nickname" class="vf-input" value="<?= View::e((string) ($amxEditAdm['nickname'] ?? '')) ?>" placeholder="np. Piotr_DD2">
                </label>
                <div class="vf-u-s271">
                  <label class="vf-field">
                    <span>Tryb autoryzacji (flags)</span>
                    <select name="flags" class="vf-select">
                      <option value="ce" <?= $curAdmFlags === 'ce' ? 'selected' : '' ?>>SteamID (ce)</option>
                      <option value="a" <?= $curAdmFlags === 'a' ? 'selected' : '' ?>>Nick + Hasło (a)</option>
                      <option value="de" <?= $curAdmFlags === 'de' ? 'selected' : '' ?>>IP (de)</option>
                      <option value="c" <?= $curAdmFlags === 'c' ? 'selected' : '' ?>>SteamID + Hasło (c)</option>
                    </select>
                  </label>
                  <label class="vf-field">
                    <span>Hasło (_pw)</span>
                    <input type="password" name="password" class="vf-input" value="" autocomplete="new-password" placeholder="Opcjonalne">
                  </label>
                </div>
                <div class="vf-u-s271">
                  <label class="vf-field">
                    <span>SteamID (opcjonalnie)</span>
                    <input type="text" name="steamid" class="vf-input" value="<?= View::e((string) ($amxEditAdm['steamid'] ?? '')) ?>" placeholder="STEAM_0:0:...">
                  </label>
                  <label class="vf-field">
                    <span>Ważność (dni, 0 = perm)</span>
                    <input type="number" name="days" class="vf-input" min="0" value="<?= (int) ($amxEditAdm['days'] ?? 0) ?>">
                  </label>
                </div>
                <?php if ($connectedSrvList !== []): ?>
                  <div>
                    <div class="vf-u-s272">Przypisane serwery AMXBans</div>
                    <div class="vf-u-s273">
                      <?php foreach ($connectedSrvList as $cs):
                        $csId = (int) $cs['id'];
                      ?>
                        <label class="vf-u-s274">
                          <input type="checkbox" name="assigned_server_ids[]" value="<?= $csId ?>" <?= in_array($csId, $curAdmAssignedServers, true) ? 'checked' : '' ?>>
                          <span><?= View::e((string) $cs['name']) ?></span>
                        </label>
                      <?php endforeach; ?>
                    </div>
                  </div>
                <?php endif; ?>
                <div>
                  <div class="vf-u-s275">
                    <span class="vf-u-s276">Flagi dostępu AMXX (wpisz ręcznie lub zaznacz)</span>
                    <span class="vf-u-s74 vf-muted vf-tabular"><strong data-vf-amx-flags-count><?= strlen($curAdmAccess) ?></strong> flag</span>
                  </div>
                  <div class="vf-amx-flags-input-row">
                    <input
                      type="text"
                      name="access"
                      class="vf-input vf-amx-flags-input"
                      data-vf-amx-flags-input
                      maxlength="26"
                      value="<?= View::e($curAdmAccess) ?>"
                      placeholder="np. bcdefijtu lub bt"
                      autocomplete="off"
                      spellcheck="false"
                    >
                    <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-amx-flags-clear>Wyczyść</button>
                  </div>
                  <div class="vf-amx-flags-grid">
                    <?php foreach ($amxFlagDefs as $fChar => $fDesc): ?>
                      <label class="vf-amx-flag-item">
                        <input type="checkbox" name="access_flags[]" value="<?= $fChar ?>" <?= str_contains($curAdmAccess, $fChar) ? 'checked' : '' ?>>
                        <code><?= $fChar ?></code> <span><?= View::e($fDesc) ?></span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </div>
                <label class="vf-u-s277">
                  <input type="checkbox" name="ashow" value="1" <?= (!$amxEditAdm || !empty($amxEditAdm['ashow'])) ? 'checked' : '' ?>>
                  Widoczny na publicznej liście adminów (ashow = 1)
                </label>
                <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable"><?= $amxEditAdm ? 'Zapisz zmiany admina' : 'Dodaj admina / usługę AMXX' ?></button>
              </form>

              <div class="vf-u-s172">
                <input
                  type="search"
                  class="vf-input"
                  data-vf-amx-acp-admins-filter
                  placeholder="Filtruj listę po nicku, koncie forum, SteamID, flagach lub komentarzu..."
                >
                <div class="vf-table-wrap">
                  <table class="vf-table">
                    <thead>
                      <tr>
                        <th>Admin / Komentarz</th>
                        <th>Konto forum</th>
                        <th>Flagi / Serwery</th>
                        <th class="vf-u-s54">Akcje</th>
                      </tr>
                    </thead>
                    <tbody data-vf-amx-acp-admins-tbody>
                      <?php if ($amxAdmins === []): ?>
                        <tr><td colspan="4" class="vf-u-s246 vf-muted">Brak zapisanych adminów AMXX.</td></tr>
                      <?php else: ?>
                        <?php foreach ($amxAdmins as $adm):
                          $admSrvs = is_array($adm['assigned_server_names'] ?? null) ? $adm['assigned_server_names'] : [];
                          $admComment = trim((string) ($adm['service_comment'] ?? ''));
                          if ($admComment === '') {
                            $admComment = trim((string) ($adm['service_label'] ?? ''));
                          }
                          $admPfxName = trim((string) ($adm['service_prefix_name'] ?? ''));
                          $admPfxColor = View::safeGroupColor($adm['service_prefix_color'] ?? null, '#2563eb');
                          $rowSearch = mb_strtolower(implode(' ', [
                            $admPfxName,
                            (string) ($adm['nickname'] ?? ''),
                            (string) ($adm['username'] ?? ''),
                            (string) ($adm['steamid'] ?? ''),
                            (string) ($adm['access'] ?? ''),
                            (string) ($adm['forum_username'] ?? ''),
                            $admComment,
                            implode(' ', $admSrvs),
                          ]));
                        ?>
                          <tr data-vf-amx-admin-row="<?= View::e($rowSearch) ?>">
                            <td>
                              <div class="vf-amx-admin-title-row">
                                <?php if ($admPfxName !== ''): ?>
                                  <span class="vf-amx-service-prefix" data-vf-style="--amx-pfx:<?= View::e($admPfxColor) ?>;"><?= View::e($admPfxName) ?></span>
                                <?php endif; ?>
                                <strong><?= View::e((string) ($adm['nickname'] ?: $adm['username'])) ?></strong>
                              </div>
                              <div class="vf-u-s278 vf-muted"><?= View::e((string) ($adm['steamid'] ?: $adm['username'])) ?> [<?= View::e((string) ($adm['flags'] ?? '')) ?>]</div>
                              <?php if ($admComment !== ''): ?>
                                <div class="vf-amx-comment"><?= View::e($admComment) ?></div>
                              <?php endif; ?>
                            </td>
                            <td>
                              <?php if (!empty($adm['forum_member_id']) && !empty($adm['forum_username'])): ?>
                                <a href="/member/<?= (int) $adm['forum_member_id'] ?>-<?= View::e((string) ($adm['forum_slug'] ?: 'uzytkownik')) ?>" data-vf-style="font-weight:700;color:<?= View::e(View::safeGroupColor($adm['forum_group_color'] ?? null, '#2563eb')) ?>;text-decoration:none;">
                                  <?= View::e((string) $adm['forum_username']) ?>
                                </a>
                              <?php else: ?>
                                <span class="vf-u-s116 vf-muted">—</span>
                              <?php endif; ?>
                            </td>
                            <td>
                              <code class="vf-u-s73"><?= View::e((string) ($adm['access'] ?? '')) ?></code>
                              <?php if ($admSrvs !== []): ?>
                                <div class="vf-u-s279 vf-muted"><?= View::e(implode(', ', $admSrvs)) ?></div>
                              <?php endif; ?>
                            </td>
                            <td class="vf-u-s61">
                              <a href="/admin?tab=amxbans&sub=admins&edit_amx_admin=<?= (int) $adm['id'] ?>" class="vf-btn vf-btn-sm vf-btn-secondary">Edytuj</a>
                              <form method="post" action="/admin/amxbans/admin/delete" class="vf-u-s280" data-vf-confirm-delete>
                                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= (int) $adm['id'] ?>">
                                <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger" data-confirm-label="Potwierdź">Usuń</button>
                              </form>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>

        <?php else: ?>
          <?php if (empty($amxCfg['is_configured'])): ?>
            <p class="vf-muted">Najpierw skonfiguruj połączenie z bazą danych AMXBans.</p>
          <?php else: ?>
            <form method="post" action="/admin/amxbans/ban/add" class="vf-u-s281">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <input type="text" name="player_nick" class="vf-input" required placeholder="Nick gracza *">
              <input type="text" name="player_id" class="vf-input" placeholder="STEAM_0:...">
              <input type="text" name="player_ip" class="vf-input" placeholder="IP (opcjonalnie)">
              <select name="player_country_code" class="vf-select" aria-label="Kraj gracza">
                <option value="">Kraj: Auto (IP)</option>
                <?php foreach ($amxCountries as $cCode => $cName): ?>
                  <option value="<?= View::e($cCode) ?>"><?= View::e($cName) ?> (<?= View::e($cCode) ?>)</option>
                <?php endforeach; ?>
              </select>
              <input type="text" name="ban_reason" class="vf-input" required placeholder="Powód bana *">
              <select name="ban_length" class="vf-select">
                <option value="0">Permanentny</option>
                <option value="30">30 min</option>
                <option value="60">1 godz.</option>
                <option value="1440">24 godz.</option>
                <option value="10080">7 dni</option>
                <option value="43200">30 dni</option>
              </select>
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger vf-pressable">+ Dodaj bana</button>
            </form>

            <div class="vf-table-wrap">
              <table class="vf-table">
                <thead>
                  <tr>
                    <th>Gracz / Kraj / SteamID</th>
                    <th>Powód / Admin</th>
                    <th>Status</th>
                    <th class="vf-u-s54">Akcje</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($amxBansRows === []): ?>
                    <tr><td colspan="4" class="vf-u-s246 vf-muted">Brak banów w tabeli AMXBans.</td></tr>
                  <?php else: ?>
                    <?php foreach ($amxBansRows as $ab):
                      $abId = (int) $ab['bid'];
                      $abSt = \VeloForum\Service\AmxBansService::banStatus($ab);
                      $abAct = ($abSt === 'active' || $abSt === 'permanent');
                      $abCountry = (string) ($ab['player_country_code'] ?? 'XX');
                      $abForumAdmin = is_array($ab['admin_forum_member'] ?? null) ? $ab['admin_forum_member'] : null;
                    ?>
                      <tr>
                        <td>
                          <div class="vf-amx-player-line">
                            <?= \VeloForum\Service\AmxBansService::renderCountryFlagSvg($abCountry, 'vf-flag-svg') ?>
                            <strong>#<?= $abId ?> <?= View::e((string) ($ab['player_nick'] ?? '')) ?></strong>
                          </div>
                          <div class="vf-u-s278 vf-muted"><?= View::e((string) ($ab['player_id'] ?? '')) ?> · <?= View::e((string) ($ab['player_ip'] ?? '')) ?></div>
                        </td>
                        <td>
                          <div><?= View::e((string) ($ab['ban_reason'] ?? '')) ?></div>
                          <div class="vf-u-s74 vf-muted">
                            Admin: <strong><?= View::e((string) ($ab['admin_nick'] ?? '')) ?></strong>
                            <?php if ($abForumAdmin): ?>
                              <span class="vf-amx-forum-paren">(<a href="/member/<?= (int) $abForumAdmin['id'] ?>-<?= View::e((string) ($abForumAdmin['slug'] ?: 'uzytkownik')) ?>" data-vf-style="color:<?= View::e(View::safeGroupColor($abForumAdmin['color_hex'] ?? null, '#2563eb')) ?>;font-weight:700;text-decoration:none;"><?= View::e((string) $abForumAdmin['username']) ?></a>)</span>
                            <?php endif; ?>
                          </div>
                        </td>
                        <td><?= View::e(\VeloForum\Service\AmxBansService::formatDuration((int) ($ab['ban_length'] ?? 0))) ?></td>
                        <td class="vf-u-s61">
                          <?php if ($abAct): ?>
                            <form method="post" action="/admin/amxbans/ban/unban" class="vf-u-s280">
                              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                              <input type="hidden" name="bid" value="<?= $abId ?>">
                              <button type="submit" class="vf-btn vf-btn-sm vf-amx-btn-ub">UB</button>
                            </form>
                          <?php else: ?>
                            <form method="post" action="/admin/amxbans/ban/reban" class="vf-u-s280">
                              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                              <input type="hidden" name="bid" value="<?= $abId ?>">
                              <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Przywróć</button>
                            </form>
                          <?php endif; ?>
                          <form method="post" action="/admin/amxbans/ban/delete" class="vf-u-s280" data-vf-confirm-delete>
                            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                            <input type="hidden" name="bid" value="<?= $abId ?>">
                            <button type="submit" class="vf-btn vf-btn-sm vf-btn-danger" data-confirm-label="Potwierdź">Usuń</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </section>

    <?php elseif ($tab === 'security'): ?>
      <?php
        $secMembers = is_array($securityIpData['members'] ?? null) ? $securityIpData['members'] : [];
        $secSharedIps = is_array($securityIpData['sharedIps'] ?? null) ? $securityIpData['sharedIps'] : [];
        $secUniqueCount = (int) ($securityIpData['uniqueIpCount'] ?? 0);
        $secBans = is_array($securityIpBans ?? null) ? $securityIpBans : [];
        $secLogs = is_array($securityLogs ?? null) ? $securityLogs : [];
        $secQuery = (string) ($securityQuery ?? '');
        $secOnlyShared = !empty($securityOnlyShared);
        $secLogFilter = (string) ($securityLogFilter ?? 'all');
        $secEventMeta = [
          'login_ok'         => ['Logowanie OK', 'is-ok'],
          'login_fail'       => ['Nieudane logowanie', 'is-warn'],
          'login_lockout'    => ['Blokada logowania', 'is-danger'],
          'ip_blocked'       => ['Zablokowane IP', 'is-danger'],
          'ip_ban_added'     => ['Dodano ban IP', 'is-danger'],
          'ip_ban_removed'   => ['Zdjęto ban IP', 'is-info'],
          'session_alert'    => ['Alert sesji', 'is-warn'],
          'sanitized_input'  => ['Oczyszczono treść', 'is-info'],
          'honeypot_blocked' => ['Zablokowano bota', 'is-danger'],
          'admin_action'     => ['Akcja ACP', 'is-info'],
        ];
        $secEmailVerifyOn = ($settings['require_email_verification'] ?? '1') === '1';
        $secCaptchaOn = ($settings['captcha_enabled'] ?? '1') === '1';
        $secChecklist = [
          [
            'label' => 'Weryfikacja adresu e-mail przy rejestracji',
            'ok'    => $secEmailVerifyOn,
            'note'  => $secEmailVerifyOn ? 'Aktywna — nowe konta wymagają kliknięcia linku z e-maila' : 'Wyłączona — zalecane włączenie w Ustawieniach',
          ],
          [
            'label' => 'Ochrona antybotowa (CAPTCHA + honeypot)',
            'ok'    => $secCaptchaOn,
            'note'  => $secCaptchaOn ? 'Aktywna przy rejestracji i formularzach krytycznych' : 'Wyłączona — włącz w Ustawieniach, aby chronić przed spamem',
          ],
          [
            'label' => 'Nagłówki HTTP (CSP, Same-Origin, No-Store dla ACP/ModCP)',
            'ok'    => true,
            'note'  => 'Aktywne — strony paneli /admin i /mod nie są zapisywane w pamięci podręcznej',
          ],
          [
            'label' => 'Ochrona przed wstrzykiwaniem kodu w postach i szablonach',
            'ok'    => true,
            'note'  => 'Aktywna — HtmlSanitizer oczyszcza treść przy zapisie, podstawieniu zmiennych i wyświetlaniu',
          ],
          [
            'label' => 'Weryfikacja uprawnień grup i działów szablonów moderacyjnych',
            'ok'    => true,
            'note'  => 'Aktywna — serwer sprawdza grupę, dział, CSRF i limit 10 użyć/min przed wykonaniem akcji',
          ],
        ];
        $secPassedCount = count(array_filter($secChecklist, static fn (array $c): bool => !empty($c['ok'])));
      ?>
      <div class="vf-sec-kpi-grid">
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Unikalne adresy IP</div>
          <div class="vf-sec-kpi-val"><?= number_format($secUniqueCount, 0, ',', ' ') ?></div>
        </div>
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Współdzielone IP (multikonta)</div>
          <div class="vf-sec-kpi-val<?= count($secSharedIps) > 0 ? ' is-warn' : '' ?>"><?= number_format(count($secSharedIps), 0, ',', ' ') ?></div>
        </div>
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Aktywne bany IP</div>
          <div class="vf-sec-kpi-val<?= count($secBans) > 0 ? ' is-danger' : '' ?>"><?= number_format(count($secBans), 0, ',', ' ') ?></div>
        </div>
        <div class="vf-card vf-surface-card vf-glow-card vf-sec-kpi">
          <div class="vf-sec-kpi-label">Zdarzenia w dzienniku</div>
          <div class="vf-sec-kpi-val"><?= number_format(count($secLogs), 0, ',', ' ') ?></div>
        </div>
      </div>

      <section class="vf-u-s230 vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span>Lista kontrolna zabezpieczeń forum</span>
          <span class="vf-u-s10 vf-sec-badge <?= $secPassedCount === count($secChecklist) ? 'is-ok' : 'is-warn' ?>">
            <?= $secPassedCount ?> / <?= count($secChecklist) ?> aktywnych
          </span>
        </div>
        <div class="vf-sec-checklist">
          <?php foreach ($secChecklist as $item): ?>
            <div class="vf-sec-check-row">
              <span class="vf-sec-check-dot <?= !empty($item['ok']) ? 'is-ok' : 'is-warn' ?>" aria-hidden="true"></span>
              <div class="vf-u-s131">
                <div class="vf-u-s282"><?= View::e($item['label']) ?></div>
                <div class="vf-u-s283 vf-muted"><?= View::e($item['note']) ?></div>
              </div>
              <span class="vf-sec-badge <?= !empty($item['ok']) ? 'is-ok' : 'is-warn' ?>">
                <?= !empty($item['ok']) ? 'Aktywne' : 'Zalecane' ?>
              </span>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="vf-u-s230 vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span>Podgląd adresów IP użytkowników i detektor multikont</span>
          <form method="get" action="/admin" class="vf-u-s106">
            <input type="hidden" name="tab" value="security">
            <input type="hidden" name="log_filter" value="<?= View::e($secLogFilter) ?>">
            <input type="search" name="ip_q" value="<?= View::e($secQuery) ?>" class="vf-u-s284 vf-input" placeholder="Szukaj nicku, e-maila lub IP...">
            <label class="vf-u-s285">
              <input type="checkbox" name="shared" value="1"<?= $secOnlyShared ? ' checked' : '' ?> data-vf-auto-submit>
              Tylko multikonta
            </label>
            <button type="submit" class="vf-btn vf-btn-sm">Filtruj</button>
          </form>
        </div>
        <div class="vf-sec-table-wrap">
          <table class="vf-table">
            <thead>
              <tr>
                <th>Użytkownik</th>
                <th>IP rejestracji</th>
                <th>Ostatnie IP</th>
                <th>Logowania</th>
                <th>Ostatnia aktywność</th>
                <th class="vf-u-s54">Akcje</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($secMembers === []): ?>
                <tr><td colspan="6" class="vf-u-s246 vf-muted">Brak użytkowników spełniających wybrane kryteria.</td></tr>
              <?php else: ?>
                <?php foreach ($secMembers as $sm): ?>
                  <?php
                    $smLastIp = trim((string) ($sm['last_ip'] ?? ''));
                    $smRegIp = trim((string) ($sm['registration_ip'] ?? ''));
                    $smTargetIp = $smLastIp !== '' ? $smLastIp : $smRegIp;
                    $smSharedCount = $smLastIp !== '' ? (int) ($secSharedIps[$smLastIp] ?? 0) : 0;
                    $smRegSharedCount = $smRegIp !== '' ? (int) ($secSharedIps[$smRegIp] ?? 0) : 0;
                    $smMaxShared = max($smSharedCount, $smRegSharedCount);
                  ?>
                  <tr>
                    <td>
                      <div class="vf-u-s225">
                        <a href="/member/<?= (int) $sm['id'] ?>-<?= View::e((string) ($sm['slug'] ?? 'profil')) ?>" class="vf-u-s180">
                          <?= View::formatUsername((string) $sm['username'], $sm['group_color'] ?? null, $sm['group_prefix'] ?? null, $sm['group_suffix'] ?? null, $sm['group_name'] ?? null) ?>
                        </a>
                        <?php if ($smMaxShared >= 2): ?>
                          <span class="vf-sec-shared-badge" title="Ten adres IP jest współdzielony przez <?= $smMaxShared ?> konta">Współdzielone IP (<?= $smMaxShared ?>)</span>
                        <?php endif; ?>
                      </div>
                      <div class="vf-u-s28 vf-muted"><?= View::e((string) ($sm['email'] ?? '')) ?></div>
                    </td>
                    <td><code class="vf-sec-ip-code"><?= View::e($smRegIp !== '' ? $smRegIp : '—') ?></code></td>
                    <td><code class="vf-sec-ip-code"><?= View::e($smLastIp !== '' ? $smLastIp : '—') ?></code></td>
                    <td class="vf-u-s10"><?= (int) ($sm['login_count'] ?? 0) ?></td>
                    <td class="vf-u-s286 vf-muted"><?= !empty($sm['last_activity_at']) ? View::timeAgo((int) $sm['last_activity_at']) : 'Brak danych' ?></td>
                    <td class="vf-u-s54">
                      <?php if ($smTargetIp !== ''): ?>
                        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-prefill-ip="<?= View::e($smTargetIp) ?>">Zbanuj IP</button>
                      <?php else: ?>
                        <span class="vf-u-s116 vf-muted">—</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="vf-u-s230 vf-card vf-surface-card" id="vf-ip-ban-section">
        <div class="vf-card-head">Blokady adresów IP (IP Ban)</div>
        <form method="post" action="/admin/security/ban-ip" class="vf-u-s287">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div class="vf-u-s243">
            <label>Adres IP (IPv4 lub IPv6)
              <input type="text" name="ip_address" data-vf-ip-ban-input class="vf-input" placeholder="np. 185.204.216.14" required>
            </label>
            <label>Powód blokady
              <input type="text" name="reason" class="vf-input" placeholder="np. Próby włamania / multikonto / spam" maxlength="255">
            </label>
            <label>Czas trwania
              <select name="duration_hours" class="vf-select">
                <option value="1">1 godzina</option>
                <option value="24" selected>24 godziny</option>
                <option value="168">7 dni</option>
                <option value="720">30 dni</option>
                <option value="0">Permanentny</option>
              </select>
            </label>
          </div>
          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zablokuj adres IP</button></div>
        </form>
        <div class="vf-sec-table-wrap">
          <table class="vf-table">
            <thead>
              <tr>
                <th>Adres IP</th>
                <th>Powód</th>
                <th>Wygasa</th>
                <th>Dodał</th>
                <th class="vf-u-s54">Akcja</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($secBans === []): ?>
                <tr><td colspan="5" class="vf-u-s169 vf-muted">Brak aktywnych blokad adresów IP.</td></tr>
              <?php else: ?>
                <?php foreach ($secBans as $ban): ?>
                  <tr>
                    <td><code class="vf-sec-ip-code"><?= View::e((string) $ban['ip_address']) ?></code></td>
                    <td><?= View::e((string) ($ban['reason'] ?? 'Brak powodu')) ?></td>
                    <td class="vf-u-s286 vf-muted">
                      <?= !empty($ban['expires_at']) ? date('Y-m-d H:i', (int) $ban['expires_at']) : 'Permanentny' ?>
                    </td>
                    <td class="vf-u-s90 vf-muted"><?= View::e((string) ($ban['banned_by_name'] ?? 'System')) ?></td>
                    <td class="vf-u-s54">
                      <form method="post" action="/admin/security/unban-ip" class="vf-u-s62">
                        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                        <input type="hidden" name="ban_id" value="<?= (int) $ban['id'] ?>">
                        <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary">Odblokuj</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span>Dziennik zdarzeń bezpieczeństwa</span>
          <div class="vf-u-s29">
            <?php
              $logFilters = [
                'all'      => 'Wszystkie',
                'logins'   => 'Logowania',
                'failures' => 'Nieudane i alerty',
                'blocks'   => 'Blokady IP i boty',
              ];
              foreach ($logFilters as $lfKey => $lfLabel):
                $lfUrl = '/admin?tab=security&log_filter=' . urlencode($lfKey) . ($secQuery !== '' ? '&ip_q=' . urlencode($secQuery) : '') . ($secOnlyShared ? '&shared=1' : '');
            ?>
              <a href="<?= View::e($lfUrl) ?>" class="vf-btn vf-btn-sm<?= $secLogFilter === $lfKey ? '' : ' vf-btn-secondary' ?>"><?= View::e($lfLabel) ?></a>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="vf-sec-table-wrap">
          <table class="vf-table">
            <thead>
              <tr>
                <th>Czas</th>
                <th>Zdarzenie</th>
                <th>Adres IP</th>
                <th>Użytkownik</th>
                <th>Szczegóły</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($secLogs === []): ?>
                <tr><td colspan="5" class="vf-u-s246 vf-muted">Brak zarejestrowanych zdarzeń w wybranej kategorii.</td></tr>
              <?php else: ?>
                <?php foreach ($secLogs as $sl): ?>
                  <?php
                    $evKey = (string) ($sl['event_type'] ?? 'login_ok');
                    $evInfo = $secEventMeta[$evKey] ?? [$evKey, 'is-info'];
                  ?>
                  <tr>
                    <td class="vf-u-s288 vf-muted"><?= date('Y-m-d H:i', (int) ($sl['created_at'] ?? time())) ?></td>
                    <td><span class="vf-sec-badge <?= View::e($evInfo[1]) ?>"><?= View::e($evInfo[0]) ?></span></td>
                    <td><code class="vf-sec-ip-code"><?= View::e((string) ($sl['ip_address'] ?? '—')) ?></code></td>
                    <td class="vf-u-s3"><?= View::e((string) ($sl['username'] ?? 'Gość')) ?></td>
                    <td class="vf-u-s90 vf-muted"><?= View::e((string) ($sl['details'] ?? '')) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

    <?php elseif ($tab === 'settings'): ?>
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head">Globalne ustawienia forum oraz SEO</div>
        <form method="post" action="/admin/settings/save" class="vf-u-s227">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <label>Nazwa społeczności (title / og:site_name)
            <input type="text" name="site_name" data-vf-seo-name class="vf-input" value="<?= View::e($settings['site_name'] ?? 'VeloForum') ?>" required>
          </label>
          <label>Domyślny opis meta description SEO
            <textarea name="site_description" rows="2" data-vf-seo-desc class="vf-textarea"><?= View::e($settings['site_description'] ?? '') ?></textarea>
          </label>

          <div class="vf-serp-preview">
            <div class="vf-u-s289 vf-muted">
              Podgląd wyniku w Google (SERP)
            </div>
            <div class="vf-u-s290">https://twoja-domena.pl › forum</div>
            <div data-vf-seo-title-preview class="vf-u-s291">
              <?= View::e(($settings['site_name'] ?? 'VeloForum') . ' — Nowoczesne forum dyskusyjne') ?>
            </div>
            <div data-vf-seo-desc-preview class="vf-u-s292 vf-muted">
              <?= View::e($settings['site_description'] ?? 'Nowoczesna społeczność dyskusyjna.') ?>
            </div>
          </div>

          <label>Rejestracja nowych kont
            <select name="registration_enabled" class="vf-input">
              <option value="1" <?= ($settings['registration_enabled'] ?? '1') === '1' ? 'selected' : '' ?>>Włączona</option>
              <option value="0" <?= ($settings['registration_enabled'] ?? '1') === '0' ? 'selected' : '' ?>>Wyłączona</option>
            </select>
          </label>
          <div class="vf-u-s229">
            <label>Tematów na stronę <input type="number" name="topics_per_page" class="vf-input" value="<?= (int) ($settings['topics_per_page'] ?? 25) ?>"></label>
            <label>Postów na stronę <input type="number" name="posts_per_page" class="vf-input" value="<?= (int) ($settings['posts_per_page'] ?? 20) ?>"></label>
            <label>Maks. statusów na dzień (0 = bez limitu)
              <input type="number" name="status_daily_limit" min="0" max="100" class="vf-input" value="<?= (int) (array_key_exists('status_daily_limit', $settings) ? $settings['status_daily_limit'] : 5) ?>">
            </label>
          </div>
          <label>Klucz API Klipy.com (opcjonalnie — wyszukiwarka GIF / klipów w edytorze)
            <input type="text" name="klipy_api_key" class="vf-input" value="<?= View::e($settings['klipy_api_key'] ?? '') ?>" placeholder="Wklej App Key z klipy.com/developers (lub zostaw puste dla trybu linków)">
            <span class="vf-u-s293 vf-muted">Nawet bez klucza API użytkownicy mogą wklejać bezpośrednie linki z klipy.com w edytorze postów.</span>
          </label>

          <div class="vf-u-s172 vf-subbox">
            <div class="vf-u-s174">Integracja Steam Web API (opcjonalna)</div>
            <label>Klucz Steam Web API (przechowywany wyłącznie po stronie serwera)
              <input
                type="password"
                name="steam_web_api_key"
                class="vf-input"
                value=""
                autocomplete="new-password"
                placeholder="<?= !empty($steamApiKeySet) ? 'Klucz zapisany (zostaw puste, aby zachować)' : 'Opcjonalny klucz z steamcommunity.com/dev/apikey' ?>"
              >
              <span class="vf-u-s293 vf-muted">
                Gdy podany, łączenie profilu Steam może pobierać nick, awatar, kraj, poziom i status VAC z oficjalnego API Steam. Bez klucza konwerter SteamID i ręczne uzupełnianie nadal działają w pełni.
              </span>
            </label>
            <?php if (!empty($steamApiKeySet)): ?>
              <label class="vf-u-s294">
                <input type="checkbox" name="clear_steam_web_api_key" value="1">
                Usuń zapisany klucz Steam Web API
              </label>
            <?php endif; ?>
          </div>

          <div class="vf-u-s172 vf-subbox">
            <div class="vf-u-s174">Automatyczny filtr cenzury słów (Auto-Moderacja)</div>
            <label class="vf-u-s295">
              <input type="checkbox" name="word_filter_enabled" value="1"<?= ($settings['word_filter_enabled'] ?? '0') === '1' ? ' checked' : '' ?>>
              Włącz automatyczne cenzurowanie słów w nowych postach, odpowiedziach, edycjach oraz na czacie
            </label>
            <label>Lista zakazanych słów (oddzielone przecinkiem lub nową linią)
              <textarea name="word_filter_words" rows="3" class="vf-textarea" placeholder="np. wulgaryzm1, wulgaryzm2, reklama-spam"><?= View::e($settings['word_filter_words'] ?? '') ?></textarea>
            </label>
            <label class="vf-u-s171">Zastąp dopasowane słowa ciągiem
              <input type="text" name="word_filter_replacement" class="vf-input" maxlength="24" value="<?= View::e($settings['word_filter_replacement'] ?? '***') ?>" placeholder="***">
            </label>
          </div>

          <div class="vf-u-s166 vf-subbox">
            <div class="vf-u-s174">Bezpieczeństwo logowania i rejestracji (CAPTCHA i blokada prób)</div>
            <label class="vf-u-s295">
              <input type="checkbox" name="auth_captcha_enabled" value="1"<?= ($settings['auth_captcha_enabled'] ?? '1') === '1' ? ' checked' : '' ?>>
              Wymagaj weryfikacji CAPTCHA przy rejestracji nowych kont (ochrona przed botami + honeypot)
            </label>
            <div class="vf-u-s243">
              <label>Tryb wyzwania CAPTCHA
                <select name="auth_captcha_type" class="vf-input">
                  <option value="code" <?= ($settings['auth_captcha_type'] ?? 'code') === 'code' ? 'selected' : '' ?>>Kod alfanumeryczny 6 znaków (PNG / wektor — zalecane)</option>
                  <option value="math" <?= ($settings['auth_captcha_type'] ?? 'code') === 'math' ? 'selected' : '' ?>>Działanie matematyczne (PNG / wektor)</option>
                </select>
              </label>
              <label>Maks. prób logowania (3–20)
                <input type="number" name="auth_max_login_attempts" min="3" max="20" class="vf-input" value="<?= (int) ($settings['auth_max_login_attempts'] ?? 5) ?>">
              </label>
              <label>Czas blokady po przekroczeniu (min., 1–120)
                <input type="number" name="auth_lockout_minutes" min="1" max="120" class="vf-input" value="<?= (int) ($settings['auth_lockout_minutes'] ?? 15) ?>">
              </label>
            </div>
            <span class="vf-u-s17 vf-muted">
              Po przekroczeniu limitu błędnych haseł logowanie dla konta i adresu IP zostaje tymczasowo zablokowane na skonfigurowaną liczbę minut.
            </span>
          </div>

          <?php
            $defaultVerifySubj = \VeloForum\Service\MailService::defaultVerifySubject();
            $defaultVerifyTpl = \VeloForum\Service\MailService::defaultVerifyTemplate();
            $curVerifySubj = trim((string) ($settings['email_verify_subject'] ?? '')) ?: $defaultVerifySubj;
            $curVerifyTpl = trim((string) ($settings['email_verify_template'] ?? '')) ?: $defaultVerifyTpl;
            $curVerifyHours = max(1, min(168, (int) ($settings['email_verification_expiry_hours'] ?? 24)));
          ?>
          <div class="vf-u-s166 vf-subbox" data-vf-email-tpl-box>
            <div class="vf-u-s296">
              <div class="vf-u-s174">Potwierdzenie e-mail przy rejestracji i szablon wiadomości</div>
              <button type="button" class="vf-btn vf-btn-secondary vf-btn-sm" data-vf-email-tpl-reset data-default-subject="<?= View::e($defaultVerifySubj) ?>" data-default-body="<?= View::e($defaultVerifyTpl) ?>">Przywróć domyślny szablon</button>
            </div>
            <label class="vf-u-s295">
              <input type="checkbox" name="email_verification_enabled" value="1"<?= ($settings['email_verification_enabled'] ?? '1') === '1' ? ' checked' : '' ?>>
              Wymagaj potwierdzenia adresu e-mail przy rejestracji (całkowity brak dostępu przed aktywacją)
            </label>
            <div class="vf-u-s218">
              <label>Nazwa nadawcy
                <input type="text" name="email_from_name" class="vf-input" maxlength="80" value="<?= View::e($settings['email_from_name'] ?? ($settings['site_name'] ?? 'VeloForum')) ?>" placeholder="VeloForum">
              </label>
              <label>Adres nadawcy (From)
                <input type="email" name="email_from_address" class="vf-input" maxlength="140" value="<?= View::e($settings['email_from_address'] ?? 'noreply@veloforum.local') ?>" placeholder="noreply@twojadomena.pl">
              </label>
              <label>Ważność linku (godz., 1–168)
                <input type="number" name="email_verification_expiry_hours" min="1" max="168" class="vf-input" value="<?= $curVerifyHours ?>" data-vf-email-hours>
              </label>
            </div>
            <label>Temat wiadomości aktywacyjnej
              <input type="text" name="email_verify_subject" class="vf-input" maxlength="180" value="<?= View::e($curVerifySubj) ?>" data-vf-email-subject>
            </label>
            <div class="vf-u-s297">
              <div class="vf-u-s298">
                <span class="vf-muted">Wstaw zmienną do szablonu:</span>
                <?php foreach (['{{username}}', '{{site_name}}', '{{verify_url}}', '{{expires_hours}}', '{{email}}'] as $tok): ?>
                  <button type="button" class="vf-email-var-chip" data-vf-insert-email-var="<?= View::e($tok) ?>"><?= View::e($tok) ?></button>
                <?php endforeach; ?>
              </div>
              <label>Szablon wiadomości (HTML lub zwykły tekst)
                <textarea name="email_verify_template" rows="7" class="vf-u-s299 vf-input" data-vf-email-body><?= View::e($curVerifyTpl) ?></textarea>
              </label>
            </div>
            <div class="vf-email-preview-wrap">
              <div class="vf-email-preview-head">
                <strong>Podgląd wiadomości e-mail na żywo</strong>
                <span class="vf-muted" data-vf-email-preview-subj></span>
              </div>
              <div class="vf-email-preview-frame" data-vf-email-preview-body></div>
            </div>
          </div>

          <div class="vf-u-s172 vf-subbox">
            <div class="vf-u-s174">Tryb konserwacji forum (Maintenance Mode)</div>
            <label class="vf-u-s295">
              <input type="checkbox" name="maintenance_mode" value="1"<?= ($settings['maintenance_mode'] ?? '0') === '1' ? ' checked' : '' ?>>
              Wyświetlaj globalny komunikat o pracach serwisowych w nagłówku forum
            </label>
            <label>Treść komunikatu serwisowego
              <input type="text" name="maintenance_message" class="vf-input" maxlength="320" value="<?= View::e($settings['maintenance_message'] ?? 'Trwają zaplanowane prace serwisowe. Forum wróci w pełni sprawne za kilka minut.') ?>">
            </label>
          </div>

          <div><button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Zapisz wszystkie ustawienia</button></div>
        </form>
      </section>

      <section class="vf-u-s52 vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <span>Stan zabezpieczeń forum</span>
          <strong class="vf-u-s300">Aktywne</strong>
        </div>
        <div class="vf-u-s301">
          <?php
            $secRows = [
              ['Ochrona formularzy (CSRF + weryfikacja źródła Origin)', true, 'Tokeny sesyjne i kontrola nagłówków żądań mutujących'],
              ['Hasła Argon2id + bezpieczna migracja Bcrypt', true, 'Automatyczne podnoszenie algorytmu przy logowaniu'],
              ['Blokada prób logowania (anti-brute-force)', ((int) ($settings['auth_max_login_attempts'] ?? 5)) > 0, 'Limit ' . (int) ($settings['auth_max_login_attempts'] ?? 5) . ' prób / ' . (int) ($settings['auth_lockout_minutes'] ?? 15) . ' min'],
              ['Weryfikacja e-mail przy rejestracji (brak dostępu przed aktywacją)', ($settings['email_verification_enabled'] ?? '1') === '1', ($settings['email_verification_enabled'] ?? '1') === '1' ? 'Aktywna · link ważny ' . $curVerifyHours . ' godz. (jednorazowy skrót SHA-256)' : 'Wyłączona w ustawieniach'],
              ['Weryfikacja CAPTCHA przy rejestracji', ($settings['auth_captcha_enabled'] ?? '1') === '1', ($settings['auth_captcha_enabled'] ?? '1') === '1' ? 'Włączona dla nowych kont' : 'Wyłączona w ustawieniach'],
              ['Filtr słów i ogranicznik flood (czat + statusy)', ($settings['word_filter_enabled'] ?? '0') === '1', ($settings['word_filter_enabled'] ?? '0') === '1' ? 'Aktywna cenzura oraz serwerowe limity częstotliwości' : 'Limity flood aktywne; cenzura słów wyłączona'],
              ['Nagłówki HTTP (CSP, HSTS, CORP, X-Download-Options)', true, 'Izolacja zasobów i ścisła sanityzacja HTML w postach'],
            ];
          ?>
          <?php foreach ($secRows as [$sLabel, $sOk, $sDetail]): ?>
            <div class="vf-u-s302">
              <div>
                <div class="vf-u-s303"><?= View::e($sLabel) ?></div>
                <div class="vf-u-s304 vf-muted"><?= View::e($sDetail) ?></div>
              </div>
              <strong data-vf-style="font-size:0.75rem;flex-shrink:0;color:<?= $sOk ? 'var(--success-ink)' : 'var(--warning-ink, #d97706)' ?>;"><?= $sOk ? 'Włączone' : 'Uwaga' ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</div>

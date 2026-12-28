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
    <?php
      $acpTabPartials = [
        'overview' => 'overview.php',
        'forums' => 'forums.php',
        'members' => 'members.php',
        'groups' => 'groups.php',
        'group_legend' => 'group_legend.php',
        'reactions' => 'reactions.php',
        'emojis' => 'emojis.php',
        'challenges' => 'challenges.php',
        'menu' => 'menu.php',
        'donations' => 'donations.php',
        'staff_contact' => 'staff_contact.php',
        'customize' => 'customize.php',
        'achievements' => 'achievements.php',
        'chat' => 'chat.php',
        'servers' => 'servers.php',
        'mod_templates' => 'mod_templates.php',
        'amxbans' => 'amxbans.php',
        'security' => 'security.php',
        'settings' => 'settings.php',
      ];
      $acpPartialFile = $acpTabPartials[$tab] ?? null;
      if ($acpPartialFile !== null) {
        require __DIR__ . '/admin/' . $acpPartialFile;
      }
    ?>
  </div>
</div>

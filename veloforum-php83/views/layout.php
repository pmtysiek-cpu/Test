<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<?php
  $s = $siteSettings ?? [];
  $defaultTheme = (string) ($s['default_theme'] ?? 'light');
  $cardRadiusKey = (string) ($s['card_radius'] ?? 'rounded');
  $radiusPx = match ($cardRadiusKey) {
    'sharp' => '8px',
    'soft'  => '20px',
    default => '16px',
  };
  $surfaceStyleKey = (string) ($s['surface_style'] ?? 'classic');
  if (!in_array($surfaceStyleKey, ['classic', 'glass', 'flat'], true)) {
    $surfaceStyleKey = 'classic';
  }
  $avatarShapeKey = (string) ($s['avatar_shape'] ?? 'default');
  if (!in_array($avatarShapeKey, ['default', 'circle', 'squircle', 'square'], true)) {
    $avatarShapeKey = 'default';
  }
  $forumMaxWidthKey = (string) ($s['forum_max_width'] ?? 'default');
  if (!in_array($forumMaxWidthKey, ['default', 'compact', 'comfort', 'wide'], true)) {
    $forumMaxWidthKey = 'default';
  }
  $headerStyleKey = (string) ($s['header_style'] ?? 'sticky');
  if (!in_array($headerStyleKey, ['sticky', 'static', 'compact'], true)) {
    $headerStyleKey = 'sticky';
  }
  $fontScaleKey = (string) ($s['font_scale'] ?? 'normal');
  if (!in_array($fontScaleKey, ['normal', 'compact', 'large'], true)) {
    $fontScaleKey = 'normal';
  }
  $catHeaderStyleKey = (string) ($s['cat_header_style'] ?? 'default');
  if (!in_array($catHeaderStyleKey, ['default', 'accent-bar', 'accent-underline'], true)) {
    $catHeaderStyleKey = 'default';
  }
  $motionLevelKey = (string) ($s['motion_level'] ?? 'full');
  if (!in_array($motionLevelKey, ['full', 'reduced'], true)) {
    $motionLevelKey = 'full';
  }
  $htmlCustomAttrs = '';
  if ($avatarShapeKey !== 'default') {
    $htmlCustomAttrs .= ' data-vf-avatar-shape="' . View::e($avatarShapeKey) . '"';
  }
  if ($forumMaxWidthKey !== 'default') {
    $htmlCustomAttrs .= ' data-vf-width="' . View::e($forumMaxWidthKey) . '"';
  }
  if ($headerStyleKey !== 'sticky') {
    $htmlCustomAttrs .= ' data-vf-header-style="' . View::e($headerStyleKey) . '"';
  }
  if ($fontScaleKey !== 'normal') {
    $htmlCustomAttrs .= ' data-vf-font-scale="' . View::e($fontScaleKey) . '"';
  }
  if ($catHeaderStyleKey !== 'default') {
    $htmlCustomAttrs .= ' data-vf-cat-style="' . View::e($catHeaderStyleKey) . '"';
  }
  if ($motionLevelKey !== 'full') {
    $htmlCustomAttrs .= ' data-vf-motion="' . View::e($motionLevelKey) . '"';
  }
  $curPath = (string) ($currentPath ?? '/');
  $isNavActive = static function (string $prefix) use ($curPath): string {
    if ($prefix === '/') {
      return ($curPath === '/' || str_starts_with($curPath, '/forum') || str_starts_with($curPath, '/topic')) ? ' is-active' : '';
    }
    return str_starts_with($curPath, $prefix) ? ' is-active' : '';
  };
?>
<!doctype html>
<html lang="pl" data-vf-surface="<?= View::e($surfaceStyleKey) ?>"<?= $htmlCustomAttrs ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= View::e($seo['title'] ?? (($pageTitle ?? 'VeloForum') . ' — VeloForum')) ?></title>
  <?php
    $rawFaviconUrl = View::safeMediaUrl($s['site_favicon_url'] ?? null);
    if ($rawFaviconUrl !== null):
      $resolvedFavicon = str_starts_with($rawFaviconUrl, '/') ? View::url($rawFaviconUrl) : $rawFaviconUrl;
      $favExt = strtolower((string) pathinfo((string) parse_url($rawFaviconUrl, PHP_URL_PATH), PATHINFO_EXTENSION));
      $favMime = match ($favExt) {
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        default => 'image/x-icon',
      };
  ?>
    <link rel="icon" type="<?= View::e($favMime) ?>" href="<?= View::e($resolvedFavicon) ?>">
    <link rel="shortcut icon" href="<?= View::e($resolvedFavicon) ?>">
    <link rel="apple-touch-icon" href="<?= View::e($resolvedFavicon) ?>">
  <?php endif; ?>
  <?php if (!empty($seo['description'])): ?>
    <meta name="description" content="<?= View::e($seo['description']) ?>">
  <?php endif; ?>
  <?php if (!empty($seo['robots'])): ?>
    <meta name="robots" content="<?= View::e($seo['robots']) ?>">
  <?php endif; ?>
  <?php if (!empty($seo['canonical'])): ?>
    <link rel="canonical" href="<?= View::e($seo['canonical']) ?>">
    <meta property="og:url" content="<?= View::e($seo['canonical']) ?>">
  <?php endif; ?>
  <meta property="og:type" content="<?= View::e($seo['og_type'] ?? 'website') ?>">
  <meta property="og:title" content="<?= View::e($seo['title'] ?? ($pageTitle ?? 'VeloForum')) ?>">
  <?php if (!empty($seo['description'])): ?>
    <meta property="og:description" content="<?= View::e($seo['description']) ?>">
  <?php endif; ?>
  <meta property="og:site_name" content="<?= View::e($seo['site_name'] ?? 'VeloForum') ?>">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?= View::e($seo['title'] ?? ($pageTitle ?? 'VeloForum')) ?>">
  <?php if (!empty($seo['description'])): ?>
    <meta name="twitter:description" content="<?= View::e($seo['description']) ?>">
  <?php endif; ?>
  <?php foreach (($seo['json_ld'] ?? []) as $ld): ?>
    <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <?php endforeach; ?>
  <meta name="theme-color" content="<?= $defaultTheme === 'dark' ? '#0B0E13' : '#FFFFFF' ?>" id="vf-theme-color-meta">
  <script>
    (function () {
      try {
        var root = document.documentElement;
        var saved = localStorage.getItem('vf-theme');
        var isDark = saved ? saved === 'dark' : <?= json_encode($defaultTheme === 'dark') ?>;
        if (isDark) {
          root.setAttribute('data-theme', 'dark');
          root.classList.add('dark');
        } else {
          root.removeAttribute('data-theme');
          root.classList.remove('dark');
        }
        var tc = document.getElementById('vf-theme-color-meta');
        if (tc) tc.setAttribute('content', isDark ? '#0B0E13' : '#FFFFFF');
        localStorage.removeItem('vf-user-appear-v1');
        root.removeAttribute('data-vf-user-accent');
        root.removeAttribute('data-vf-user-radius');
        root.removeAttribute('data-vf-density');
        localStorage.removeItem('vf-focus-reader');
        root.classList.remove('vf-focus-reader');
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600;700;800&family=Saira:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    if (window.tailwind) {
      tailwind.config = {
        darkMode: 'class',
        corePlugins: { preflight: false },
        theme: {
          extend: {
            fontFamily: {
              sans: ['Lexend', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'Arial', 'sans-serif'],
              display: ['Saira', 'Lexend', 'system-ui', 'sans-serif'],
              mono: ['ui-monospace', 'SFMono-Regular', 'Consolas', 'Liberation Mono', 'monospace']
            }
          }
        }
      };
    }
  </script>
  <?php
    $vfStyleVer = '6.82.0.' . (int) (@filemtime(__DIR__ . '/../public/assets/style.css') ?: 0);
    $vfAppJsVer = '6.79.0.' . (int) (@filemtime(__DIR__ . '/../public/assets/app.js') ?: 0);
  ?>
  <link rel="stylesheet" href="<?= View::e(View::url('/assets/style.css?v=' . $vfStyleVer)) ?>">
  <?php
    $accentKey = (string) ($s['accent_color'] ?? 'blue');
    $accentPalettes = [
      'blue'    => ['#2563eb', '#1d4ed8', '#eef4ff', '#93c5fd', '#3b82f6', '#60a5fa', 'rgba(59, 130, 246, 0.16)', 'rgba(96, 165, 250, 0.34)', '37, 99, 235', '59, 130, 246'],
      'teal'    => ['#0d9488', '#0f766e', '#f0fdfa', '#5eead4', '#14b8a6', '#2dd4bf', 'rgba(20, 184, 166, 0.15)', 'rgba(45, 212, 191, 0.34)', '13, 148, 136', '20, 184, 166'],
      'emerald' => ['#059669', '#047857', '#ecfdf5', '#6ee7b7', '#10b981', '#34d399', 'rgba(16, 185, 129, 0.15)', 'rgba(52, 211, 153, 0.34)', '5, 150, 105', '16, 185, 129'],
      'violet'  => ['#7c3aed', '#6d28d9', '#f5f3ff', '#c4b5fd', '#a78bfa', '#c4b5fd', 'rgba(167, 139, 250, 0.15)', 'rgba(196, 181, 253, 0.34)', '124, 58, 237', '167, 139, 250'],
      'indigo'  => ['#4f46e5', '#4338ca', '#eef2ff', '#a5b4fc', '#6366f1', '#818cf8', 'rgba(99, 102, 241, 0.16)', 'rgba(129, 140, 248, 0.34)', '79, 70, 229', '99, 102, 241'],
      'amber'   => ['#d97706', '#b45309', '#fffbeb', '#fcd34d', '#f59e0b', '#fbbf24', 'rgba(245, 158, 11, 0.15)', 'rgba(251, 191, 36, 0.34)', '217, 119, 6', '245, 158, 11'],
      'rose'    => ['#e11d48', '#be123c', '#fff1f2', '#fda4af', '#f43f5e', '#fb7185', 'rgba(244, 63, 94, 0.15)', 'rgba(251, 113, 133, 0.34)', '225, 29, 72', '244, 63, 94'],
      'slate'   => ['#334155', '#1e293b', '#f1f5f9', '#cbd5e1', '#94a3b8', '#cbd5e1', 'rgba(148, 163, 184, 0.16)', 'rgba(203, 213, 225, 0.3)', '51, 65, 85', '148, 163, 184'],
    ];
    $pal = $accentPalettes[$accentKey] ?? $accentPalettes['blue'];
    if (($s['accent_custom_enabled'] ?? '0') === '1') {
      $customHexRaw = strtolower(trim((string) ($s['accent_custom_hex'] ?? '')));
      if (preg_match('/^#[0-9a-f]{6}$/', $customHexRaw)) {
        $cr = hexdec(substr($customHexRaw, 1, 2));
        $cg = hexdec(substr($customHexRaw, 3, 2));
        $cb = hexdec(substr($customHexRaw, 5, 2));
        $mixHex = static function (int $r, int $g, int $b, int $tr, int $tg, int $tb, float $t): string {
          $nr = max(0, min(255, (int) round($r + ($tr - $r) * $t)));
          $ng = max(0, min(255, (int) round($g + ($tg - $g) * $t)));
          $nb = max(0, min(255, (int) round($b + ($tb - $b) * $t)));
          return sprintf('#%02x%02x%02x', $nr, $ng, $nb);
        };
        $darkR = max(0, min(255, (int) round($cr + (255 - $cr) * 0.14)));
        $darkG = max(0, min(255, (int) round($cg + (255 - $cg) * 0.14)));
        $darkB = max(0, min(255, (int) round($cb + (255 - $cb) * 0.14)));
        $pal = [
          $customHexRaw,
          $mixHex($cr, $cg, $cb, 0, 0, 0, 0.18),
          $mixHex($cr, $cg, $cb, 255, 255, 255, 0.90),
          $mixHex($cr, $cg, $cb, 255, 255, 255, 0.45),
          sprintf('#%02x%02x%02x', $darkR, $darkG, $darkB),
          $mixHex($cr, $cg, $cb, 255, 255, 255, 0.30),
          sprintf('rgba(%d, %d, %d, 0.24)', $cr, $cg, $cb),
          $mixHex($cr, $cg, $cb, 0, 0, 0, 0.15),
          sprintf('%d, %d, %d', $cr, $cg, $cb),
          sprintf('%d, %d, %d', $darkR, $darkG, $darkB),
        ];
      }
    }
    $siteBrand = (string) ($s['site_name'] ?? 'VeloForum');
    $rawLogoUrl = View::safeMediaUrl($s['site_logo_url'] ?? null);
    $resolvedLogoSrc = $rawLogoUrl !== null
      ? (str_starts_with($rawLogoUrl, '/') ? View::url($rawLogoUrl) : $rawLogoUrl)
      : null;
    $siteLogoHeight = max(20, min(44, (int) ($s['site_logo_height'] ?? 28)));
    $siteLogoHideText = ($s['site_logo_hide_text'] ?? '0') === '1' && $resolvedLogoSrc !== null;
    $siteTagline = trim((string) ($s['site_tagline'] ?? ''));
    $footerText = trim((string) ($s['footer_text'] ?? ''));
    $tplName = (string) ($templateName ?? '');
    if ($tplName === 'home') {
      $presencePageType = 'home';
    } elseif (!empty($topic['id'])) {
      $presencePageType = 'topic';
    } elseif (!empty($forum['id'])) {
      $presencePageType = 'forum';
    } elseif (!empty($member['id']) || str_starts_with($curPath, '/member/')) {
      $presencePageType = 'member';
    } elseif (str_starts_with($curPath, '/messages')) {
      $presencePageType = 'messages';
    } elseif (str_starts_with($curPath, '/activity')) {
      $presencePageType = 'activity';
    } elseif (str_starts_with($curPath, '/members')) {
      $presencePageType = 'members';
    } elseif (str_starts_with($curPath, '/online')) {
      $presencePageType = 'online';
    } elseif (str_starts_with($curPath, '/donations')) {
      $presencePageType = 'donations';
    } elseif (str_starts_with($curPath, '/amxbans') || str_starts_with($curPath, '/bans')) {
      $presencePageType = 'amxbans';
    } elseif (str_starts_with($curPath, '/search') || str_starts_with($curPath, '/tag/')) {
      $presencePageType = 'search';
    } elseif (str_starts_with($curPath, '/bookmarks')) {
      $presencePageType = 'bookmarks';
    } elseif (str_starts_with($curPath, '/my-attachments')) {
      $presencePageType = 'attachments';
    } elseif (str_starts_with($curPath, '/notifications')) {
      $presencePageType = 'notifications';
    } elseif (str_starts_with($curPath, '/mod')) {
      $presencePageType = 'mod';
    } elseif (str_starts_with($curPath, '/admin')) {
      $presencePageType = 'admin';
    } else {
      $presencePageType = 'home';
    }
  ?>
  <style>
    :root { --accent: <?= $pal[0] ?>; --accent-hover: <?= $pal[1] ?>; --accent-soft: <?= $pal[2] ?>; --accent-border: <?= $pal[3] ?>; --vf-accent: <?= $pal[0] ?>; --vf-accent-hover: <?= $pal[1] ?>; --vf-accent-rgb: <?= $pal[8] ?>; --radius: <?= $radiusPx ?>; --vf-glow-rgb: <?= $pal[8] ?>; }
    html[data-theme="dark"], html.dark { --accent: <?= $pal[4] ?>; --accent-hover: <?= $pal[5] ?>; --accent-soft: <?= $pal[6] ?>; --accent-border: <?= $pal[7] ?>; --vf-accent: <?= $pal[4] ?>; --vf-accent-hover: <?= $pal[5] ?>; --vf-accent-rgb: <?= $pal[9] ?>; --vf-glow-rgb: <?= $pal[9] ?>; }
  </style>
  <?php
    $safeCustomCss = trim((string) ($s['custom_css'] ?? ''));
    if ($safeCustomCss !== '') {
      $safeCustomCss = str_replace(['</', "\0"], '', $safeCustomCss);
      $safeCustomCss = preg_replace('/@import\b[^;]*;?/i', '', $safeCustomCss) ?? '';
      $safeCustomCss = preg_replace('/expression\s*\(|javascript\s*:/i', '', $safeCustomCss) ?? '';
    }
  ?>
  <?php if ($safeCustomCss !== ''): ?>
    <style id="vf-custom-css"><?= $safeCustomCss ?></style>
  <?php endif; ?>
  <meta name="vf-base" content="<?= View::e($basePath ?? '') ?>">
  <meta name="vf-csrf" content="<?= View::e(Csrf::token()) ?>">
  <meta name="vf-user-id" content="<?= !empty($currentUser['id']) ? (int) $currentUser['id'] : 0 ?>">
  <meta name="vf-page-type" content="<?= View::e($presencePageType) ?>">
  <meta name="vf-topic-id" content="<?= !empty($topic['id']) ? (int) $topic['id'] : 0 ?>">
  <meta name="vf-forum-id" content="<?= !empty($topic['forum_id']) ? (int) $topic['forum_id'] : (!empty($forum['id']) ? (int) $forum['id'] : 0) ?>">
  <meta name="vf-target-member-id" content="<?= !empty($member['id']) ? (int) $member['id'] : 0 ?>">
  <?php
    $jsCustomEmojis = [];
    foreach (($customEmojis ?? []) as $ce) {
      $safeUrl = View::safeMediaUrl($ce['image_url'] ?? null);
      if ($safeUrl === null) { continue; }
      $jsCustomEmojis[] = [
        'code'     => (string) ($ce['code'] ?? ''),
        'label'    => (string) ($ce['label'] ?? ''),
        'url'      => $safeUrl,
        'category' => (string) ($ce['category'] ?? 'Społeczność'),
      ];
    }
  ?>
  <?php
    $jsReactionDefs = [];
    foreach (($sharedReactionDefs ?? []) as $rd) {
      $rCode = (string) ($rd['code'] ?? '');
      if ($rCode === '') { continue; }
      $jsReactionDefs[] = [
        'id'        => (int) ($rd['id'] ?? 0),
        'code'      => $rCode,
        'label'     => (string) ($rd['label'] ?? $rCode),
        'points'    => (int) ($rd['points'] ?? 0),
        'emoji'     => (string) ($rd['emoji'] ?? ''),
        'icon_url'  => View::safeMediaUrl($rd['icon_url'] ?? null) ?? '',
        'icon_html' => View::renderReactionIcon($rd, 16),
        'color_hex' => (string) ($rd['color_hex'] ?? View::reactionColorHex($rd)),
      ];
    }
  ?>
  <script>
    window.__VF_CUSTOM_EMOJIS__ = <?= json_encode($jsCustomEmojis, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    window.__VF_REACTION_DEFS__ = <?= json_encode($jsReactionDefs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  </script>
  <script src="<?= View::e(View::url('/assets/app.js?v=' . $vfAppJsVer)) ?>" defer></script>
</head>
<body class="vf-app-canvas antialiased selection:bg-blue-600/15" data-vf-online-tracker="<?= (!empty($currentUser['id']) && empty($currentUser['is_banned'])) ? '1' : '0' ?>">
  <div class="vf-nav-loader" data-vf-nav-loader aria-hidden="true"></div>
  <header class="vf-header vf-app-header vf-header-glow">
    <div class="vf-header-inner">
      <div class="vf-header-left">
        <button type="button" class="vf-icon-btn vf-mobile-toggle" data-vf-mobile-toggle aria-expanded="false" aria-label="Menu nawigacji">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
        </button>
        <a href="/" class="vf-u-s404 vf-brand" aria-label="<?= View::e($siteBrand) ?>">
          <?php if ($resolvedLogoSrc !== null): ?>
            <img src="<?= View::e($resolvedLogoSrc) ?>" alt="<?= View::e($siteBrand) ?>" class="vf-brand-logo-img" data-vf-style="height:<?= $siteLogoHeight ?>px;">
          <?php else: ?>
            <span class="vf-brand-mark" aria-hidden="true">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </span>
          <?php endif; ?>
          <?php if (!$siteLogoHideText): ?>
            <span class="vf-brand-name"><?= View::e($siteBrand) ?></span>
          <?php endif; ?>
        </a>
      </div>

      <?php
        $isStaffUser = !empty($currentUser) && (!empty($canAccessModCp) || (int) ($currentUser['is_moderator'] ?? 0) === 1 || (int) ($currentUser['is_admin'] ?? 0) === 1);
        $isAdminUser = !empty($currentUser) && (int) ($currentUser['is_admin'] ?? 0) === 1;
        $hasAcpAccess = !empty($currentUser) && ($isAdminUser || !empty($canAccessAcp));
        $renderNavIcon = static function (string $icon, int $size = 16): string {
          $s = $size;
          return match ($icon) {
            'forum' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
            'bans' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m4.243 5.21 14.39 12.472"/></svg>',
            'donations' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
            'activity' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
            'members' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
            'bookmarks' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>',
            'mod' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
            'acp' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
            'migrator' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>',
            'star' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
            'trophy' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>',
            'heart' => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
            default => '<svg class="vf-nav-ico" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
          };
        };

        $activeMenuItems = is_array($navMenuItems ?? null) ? $navMenuItems : [];
        $visibleNavItems = [];
        $seenNavUrls = [];
        foreach ($activeMenuItems as $mItem) {
          if (empty($mItem['enabled'])) { continue; }
          $mVis = (string) ($mItem['visibility'] ?? 'all');
          if ($mVis === 'members' && empty($currentUser)) { continue; }
          if ($mVis === 'guests' && !empty($currentUser)) { continue; }
          if ($mVis === 'staff' && !$isStaffUser) { continue; }
          $mUrl = trim((string) ($mItem['href'] ?? $mItem['url'] ?? '/'));
          if ($mUrl === '' || !preg_match('#^(/|https?://|\#)#i', $mUrl)) { $mUrl = '/'; }
          if ($mUrl === '/admin' && !$hasAcpAccess) { continue; }
          if ($mUrl === '/migrate' && !$isAdminUser) { continue; }
          if ($mUrl === '/donations' && ($s['donations_enabled'] ?? '1') !== '1') { continue; }
          if (($mUrl === '/bans' || $mUrl === '/amxbans') && ($s['amxbans_enabled'] ?? '1') !== '1' && !$hasAcpAccess) { continue; }
          $mIcon = trim((string) ($mItem['icon'] ?? ''));
          if ($mIcon === '') {
            $mIcon = match ($mUrl) {
              '/' => 'forum',
              '/bans', '/amxbans' => 'bans',
              '/donations' => 'donations',
              '/activity' => 'activity',
              '/members' => 'members',
              '/bookmarks' => 'bookmarks',
              '/mod' => 'mod',
              '/admin' => 'acp',
              '/migrate' => 'migrator',
              default => 'link',
            };
          }
          $visibleNavItems[] = [
            'id'             => (string) ($mItem['id'] ?? ''),
            'label'          => (string) ($mItem['label'] ?? 'Link'),
            'href'           => $mUrl,
            'icon'           => $mIcon,
            'badge'          => trim((string) ($mItem['badge'] ?? '')),
            'new_tab'        => !empty($mItem['new_tab']),
            'show_on_mobile' => !empty($mItem['show_on_mobile']),
            'is_internal'    => str_starts_with($mUrl, '/'),
          ];
          $seenNavUrls[] = $mUrl;
        }
        // Safety fallback for mobile nav so staff/admins always have ModCP/ACP
        if ($isStaffUser && !in_array('/mod', $seenNavUrls, true)) {
          $visibleNavItems[] = ['id' => 'sys_mod', 'label' => 'ModCP', 'href' => '/mod', 'icon' => 'mod', 'badge' => '', 'new_tab' => false, 'show_on_mobile' => true, 'is_internal' => true];
        }
        if ($hasAcpAccess && !in_array('/admin', $seenNavUrls, true)) {
          $visibleNavItems[] = ['id' => 'sys_acp', 'label' => 'ACP', 'href' => '/admin', 'icon' => 'acp', 'badge' => '', 'new_tab' => false, 'show_on_mobile' => true, 'is_internal' => true];
        }
        // Personal & staff panels live inside the User Nick Dropdown on desktop so the top nav never overflows
        $userMenuMovedHrefs = !empty($currentUser) ? ['/mod', '/admin', '/migrate', '/bookmarks'] : [];
        $desktopNavItems = array_values(array_filter(
          $visibleNavItems,
          static fn (array $it): bool => !in_array((string) ($it['href'] ?? ''), $userMenuMovedHrefs, true)
        ));
      ?>
      <nav class="vf-nav" data-vf-nav aria-label="Menu główne">
        <?php foreach ($desktopNavItems as $vItem): ?>
          <?php $mActiveCls = $vItem['is_internal'] ? trim($isNavActive($vItem['href'])) : ''; ?>
          <a
            href="<?= View::e($vItem['href']) ?>"
            class="vf-nav-link<?= $mActiveCls !== '' ? ' ' . View::e($mActiveCls) : '' ?>"
            <?= $mActiveCls === 'is-active' ? 'aria-current="page"' : '' ?>
            <?= $vItem['new_tab'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
          >
            <?= $renderNavIcon($vItem['icon'], 15) ?>
            <span><?= View::e($vItem['label']) ?></span>
            <?php if ($vItem['badge'] !== ''): ?>
              <span class="vf-nav-badge"><?= View::e($vItem['badge']) ?></span>
            <?php endif; ?>
            <?php if ($mActiveCls === 'is-active'): ?>
              <span class="vf-nav-active-bar vf-nav-underline-glow" aria-hidden="true"></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <div class="vf-header-actions">
        <button type="button" class="vf-icon-btn vf-quick-jump-btn vf-pressable" data-vf-quick-jump title="Szukaj na forum (Ctrl+K)" aria-label="Szukaj na forum (Ctrl+K)">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <span class="vf-hide-sm">Ctrl+K</span>
        </button>
        <div class="vf-notif-wrap" data-vf-recent-wrap>
          <button type="button" class="vf-icon-btn vf-header-icon-link vf-pressable" data-vf-recent-trigger aria-expanded="false" aria-label="Ostatnio przeglądane tematy" title="Ostatnio przeglądane tematy">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/></svg>
            <span class="vf-icon-badge" data-vf-recent-badge hidden>0</span>
          </button>
          <div class="vf-notif-popover vf-recent-popover vf-popover-enter is-right" data-vf-recent-popover hidden>
            <div class="vf-notif-head">
              <span>Ostatnio przeglądane</span>
              <button type="button" class="vf-recent-clear-btn" data-vf-recent-clear hidden>
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                <span>Wyczyść</span>
              </button>
            </div>
            <div class="vf-recent-list" data-vf-recent-list>
              <div class="vf-u-s405 vf-muted">Brak odwiedzonych tematów w tej przeglądarce.</div>
            </div>
          </div>
        </div>
        <button type="button" class="vf-icon-btn vf-hide-sm vf-pressable" data-vf-shortcuts-open title="Skróty klawiszowe (?)" aria-label="Skróty klawiszowe (?)">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="M6 8h.001"/><path d="M10 8h.001"/><path d="M14 8h.001"/><path d="M18 8h.001"/><path d="M8 12h.001"/><path d="M12 12h.001"/><path d="M16 12h.001"/><path d="M7 16h10"/></svg>
        </button>
        <button type="button" class="vf-icon-btn vf-pressable" data-vf-theme-toggle aria-label="Przełącz motyw jasny lub ciemny" title="Przełącz motyw">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </button>
        <?php if (!empty($currentUser)): ?>
          <a href="/messages" class="vf-icon-btn vf-header-icon-link<?= trim($isNavActive('/messages')) ?>" aria-label="Prywatne wiadomości" title="Wiadomości">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span class="vf-icon-badge" data-vf-pm-badge<?= empty($unreadMessagesCount) ? ' hidden' : '' ?>><?= (int) ($unreadMessagesCount ?? 0) ?></span>
          </a>
          <div class="vf-notif-wrap">
            <a href="/notifications" data-vf-notif-trigger class="vf-icon-btn vf-header-icon-link<?= trim($isNavActive('/notifications')) ?>" aria-label="Powiadomienia" title="Powiadomienia">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
              <span class="vf-icon-badge" data-vf-notif-badge<?= empty($unreadCount) ? ' hidden' : '' ?>><?= (int) ($unreadCount ?? 0) ?></span>
            </a>
            <div data-vf-notif-popover class="vf-notif-popover vf-popover-enter is-right transition-all duration-150 opacity-0 scale-95" hidden>
              <div class="vf-notif-head">
                <span>Powiadomienia</span>
                <div class="vf-notif-head-actions">
                  <button type="button" class="vf-notif-head-btn" data-vf-push-toggle aria-pressed="false" title="Powiadomienia push w przeglądarce" aria-label="Przełącz powiadomienia push w przeglądarce">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/><path d="M4 2C2.8 3.7 2 5.7 2 8"/><path d="M22 8c0-2.3-.8-4.3-2-6"/></svg>
                  </button>
                  <button type="button" class="vf-notif-head-btn" data-vf-notif-sound-toggle aria-pressed="true" title="Dźwięk powiadomień na żywo" aria-label="Przełącz dźwięk powiadomień">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>
                  </button>
                  <button type="button" class="vf-notif-head-btn" data-vf-notif-mark-all title="Oznacz wszystkie jako przeczytane">Przeczytane</button>
                  <a href="/notifications" class="vf-u-s180">Wszystkie</a>
                </div>
              </div>
              <div data-vf-notif-list class="vf-u-s406"></div>
            </div>
          </div>
          <?php
            $cuId = (int) ($currentUser['id'] ?? 0);
            $cuName = (string) ($currentUser['username'] ?? 'Użytkownik');
            $cuSlug = (string) ($currentUser['slug'] ?? 'profil');
            $cuProfileUrl = '/member/' . $cuId . '-' . urlencode($cuSlug);
            $cuAv = View::safeMediaUrl($currentUser['avatar_url'] ?? null);
            $cuInit = View::avatarInitial($cuName);
            $cuColor = $currentUser['color_hex'] ?? $currentUser['group_color'] ?? null;
            $cuBg = View::avatarBgColor($cuColor, $cuName);
            $cuGroupName = (string) ($currentUser['group_name'] ?? 'Użytkownik');
          ?>
          <div class="vf-user-menu-wrap" data-vf-user-menu-wrap data-no-hovercard="1">
            <button
              type="button"
              class="vf-user-menu-trigger"
              data-vf-user-menu-trigger
              aria-haspopup="menu"
              aria-expanded="false"
              title="Menu konta: <?= View::e($cuName) ?>"
            >
              <span class="vf-avatar vf-user-menu-ava" data-vf-style="<?= View::e(View::avatarBgStyle($cuAv, $cuColor, $cuName)) ?>" data-vf-avatar-color="<?= View::e($cuBg) ?>">
                <?php if ($cuAv !== null): ?>
                  <img src="<?= View::e($cuAv) ?>" alt="<?= View::e($cuName) ?>" data-vf-initials="<?= View::e($cuInit) ?>" data-vf-avatar-color="<?= View::e($cuBg) ?>" decoding="async">
                <?php else: ?>
                  <?= View::e($cuInit) ?>
                <?php endif; ?>
              </span>
              <span class="vf-user-menu-nick"><?= View::formatUsername($cuName, $cuColor, $currentUser['group_prefix'] ?? null, $currentUser['group_suffix'] ?? null, $cuGroupName) ?></span>
              <svg class="vf-user-menu-chev" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>

            <div class="vf-user-menu-popover vf-popover-enter" data-vf-user-menu-popover role="menu" hidden>
              <div class="vf-user-menu-head">
                <span class="vf-avatar vf-user-menu-head-ava" data-vf-style="<?= View::e(View::avatarBgStyle($cuAv, $cuColor, $cuName)) ?>" data-vf-avatar-color="<?= View::e($cuBg) ?>">
                  <?php if ($cuAv !== null): ?>
                    <img src="<?= View::e($cuAv) ?>" alt="<?= View::e($cuName) ?>" data-vf-initials="<?= View::e($cuInit) ?>" data-vf-avatar-color="<?= View::e($cuBg) ?>" loading="lazy" decoding="async">
                  <?php else: ?>
                    <?= View::e($cuInit) ?>
                  <?php endif; ?>
                </span>
                <div class="vf-user-menu-head-info">
                  <div class="vf-user-menu-head-name">
                    <?= View::formatUsername($cuName, $currentUser['color_hex'] ?? null, $currentUser['group_prefix'] ?? null, $currentUser['group_suffix'] ?? null, $cuGroupName) ?>
                  </div>
                  <div class="vf-user-menu-head-sub">
                    <?= View::e($cuGroupName) ?> · <?= (int) ($currentUser['posts_count'] ?? 0) ?> postów
                  </div>
                </div>
              </div>

              <div class="vf-user-menu-section">
                <div class="vf-user-menu-label">Konto</div>
                <a href="<?= View::e($cuProfileUrl) ?>" class="vf-user-menu-item" role="menuitem">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                  <span>Mój profil</span>
                </a>
                <a href="<?= View::e($cuProfileUrl) ?>?edit=1" class="vf-user-menu-item" role="menuitem">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
                  <span>Edytuj profil</span>
                </a>
                <a href="/my-attachments" class="vf-user-menu-item" role="menuitem">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                  <span>Moje załączniki</span>
                </a>
                <a href="/bookmarks" class="vf-user-menu-item" role="menuitem">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
                  <span>Zakładki</span>
                </a>
              </div>

              <?php if ($isStaffUser || $hasAcpAccess || $isAdminUser): ?>
                <div class="vf-user-menu-section">
                  <div class="vf-user-menu-label">Zarządzanie</div>
                  <?php if ($isStaffUser): ?>
                    <a href="/mod" class="vf-user-menu-item is-staff" role="menuitem">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                      <span>Panel Moderatora (ModCP)</span>
                    </a>
                  <?php endif; ?>
                  <?php if ($hasAcpAccess): ?>
                    <a href="/admin" class="vf-user-menu-item is-admin" role="menuitem">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></svg>
                      <span>Panel Administratora (ACP)</span>
                    </a>
                  <?php endif; ?>
                  <?php if ($isAdminUser): ?>
                    <a href="/migrate" class="vf-user-menu-item" role="menuitem">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
                      <span>Migrator bazy</span>
                    </a>
                  <?php endif; ?>
                </div>
              <?php endif; ?>

              <div class="vf-user-menu-foot">
                <form method="post" action="/logout" class="vf-u-s14">
                  <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                  <button type="submit" class="vf-user-menu-item is-danger" role="menuitem">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Wyloguj się</span>
                  </button>
                </form>
              </div>
            </div>
          </div>
        <?php else: ?>
          <a href="/login" class="vf-btn vf-btn-sm vf-pressable" data-vf-auth-open="login">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 18v3c0 .6.4 1 1 1h4v-3h3v-3h2l1.4-1.4a6.5 6.5 0 1 0-4-4Z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/></svg>
            <span>Zaloguj się</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="vf-container vf-page-enter">
    <?php if (($s['maintenance_mode'] ?? '0') === '1'): ?>
      <div class="vf-maintenance-banner" role="alert">
        <span class="vf-maintenance-ico" aria-hidden="true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
        </span>
        <div>
          <div class="vf-maintenance-title">Tryb konserwacji forum jest aktywny</div>
          <div class="vf-maintenance-body"><?= View::e((string) (($s['maintenance_message'] ?? '') !== '' ? $s['maintenance_message'] : 'Trwają zaplanowane prace serwisowe. Forum wróci w pełni sprawne za kilka minut.')) ?></div>
        </div>
        <?php if (!empty($currentUser) && (int) ($currentUser['is_admin'] ?? 0) === 1): ?>
          <a href="/admin?tab=settings" class="vf-u-s407 vf-btn vf-btn-sm vf-btn-secondary">Zarządzaj w ACP</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <?php foreach (($globalAnnouncements ?? []) as $ann): ?>
      <?php if (($ann['placement'] ?? 'home') === 'all'): ?>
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
    <?= $content ?>
  </main>

  <footer class="vf-footer">
    <div class="vf-footer-inner">
      <div>
        <strong class="vf-u-s310"><?= View::e($siteBrand) ?></strong>
        <?php if ($siteTagline !== ''): ?>
          <span class="vf-muted"> · <?= View::e($siteTagline) ?></span>
        <?php endif; ?>
        <?php if ($footerText !== ''): ?>
          <div class="vf-u-s408 vf-muted"><?= View::e($footerText) ?></div>
        <?php else: ?>
          <div class="vf-u-s408 vf-muted">&copy; <?= date('Y') ?> <?= View::e($siteBrand) ?> · Nowoczesne forum dyskusyjne</div>
        <?php endif; ?>
      </div>
      <div class="vf-footer-right">
        <?php
          $footerSocials = [
            ['key' => 'social_discord',  'label' => 'Discord'],
            ['key' => 'social_youtube',  'label' => 'YouTube'],
            ['key' => 'social_x',        'label' => 'X / Twitter'],
            ['key' => 'social_github',   'label' => 'GitHub'],
            ['key' => 'social_facebook', 'label' => 'Facebook'],
            ['key' => 'social_tiktok',   'label' => 'TikTok'],
          ];
          $validSocials = [];
          foreach ($footerSocials as $fs) {
            $u = trim((string) ($s[$fs['key']] ?? ''));
            if ($u !== '' && preg_match('#^https?://#i', $u)) {
              $validSocials[] = ['label' => $fs['label'], 'url' => $u];
            }
          }
        ?>
        <?php if ($validSocials !== []): ?>
          <div class="vf-footer-socials" aria-label="Linki społecznościowe">
            <?php foreach ($validSocials as $vs): ?>
              <a href="<?= View::e($vs['url']) ?>" target="_blank" rel="noopener noreferrer" class="vf-footer-social-link"><?= View::e($vs['label']) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="vf-footer-links">
          <a href="/">Forum</a>
          <?php if (($s['amxbans_enabled'] ?? '1') === '1'): ?>
            <a href="/bans">Bany CS 1.6</a>
          <?php endif; ?>
          <a href="/activity">Co nowego</a>
          <a href="/members">Użytkownicy</a>
          <a href="/sitemap.xml">Mapa strony</a>
        </div>
      </div>
    </div>
  </footer>

  <div class="vf-toast-stack" data-vf-toast-stack aria-live="polite"></div>

  <div class="vf-quick-modal" data-vf-quick-modal role="dialog" aria-modal="true" aria-label="Paleta szybkiego przejścia" hidden>
    <div class="vf-quick-dialog">
      <div class="vf-quick-head">
        <input type="search" class="vf-quick-input" data-vf-quick-input placeholder="Wyszukaj akcję, temat, dział lub użytkownika..." autocomplete="off">
        <button type="button" class="vf-icon-btn" data-vf-quick-close aria-label="Zamknij"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      </div>
      <div class="vf-quick-results" data-vf-quick-results>
        <div class="vf-u-s409 vf-muted">Wpisz frazę lub wybierz akcję z listy...</div>
      </div>
      <div class="vf-quick-footer">
        <span>↑↓ Nawigacja · Enter Otwórz · Esc Zamknij</span>
        <span data-vf-quick-count></span>
      </div>
    </div>
  </div>

  <div class="vf-quick-modal" data-vf-shortcuts-modal role="dialog" aria-modal="true" aria-label="Skróty klawiszowe forum" hidden>
    <div class="vf-quick-dialog vf-shortcuts-dialog">
      <div class="vf-u-s354 vf-quick-head">
        <div class="vf-u-s37">
          <strong class="vf-u-s99">Skróty klawiszowe forum</strong>
          <span class="vf-u-s28 vf-muted">Szybka nawigacja bez myszy</span>
        </div>
        <button type="button" class="vf-icon-btn" data-vf-shortcuts-close aria-label="Zamknij"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      </div>
      <div class="vf-shortcuts-grid">
        <div class="vf-shortcut-row">
          <span>Szybkie wyszukiwanie (tematy, działy, ludzie)</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">Ctrl</kbd> + <kbd class="vf-kbd">K</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Otwórz / zamknij pomoc ze skrótami</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">?</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Przewiń płynnie na górę strony</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">T</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Przejdź do Czatu Społeczności i pisz</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">C</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Przejdź do szybkiej odpowiedzi w temacie</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">R</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Szukaj sekcji w Panelu Administratora (ACP)</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">/</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Oznacz użytkownika w czacie lub edytorze</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">@</kbd></span>
        </div>
        <div class="vf-shortcut-row">
          <span>Zamknij aktywne okno / podpowiedzi</span>
          <span class="vf-shortcut-keys"><kbd class="vf-kbd">Esc</kbd></span>
        </div>
      </div>
    </div>
  </div>

  <div class="vf-floating-dock vf-no-print" data-vf-floating-dock>
    <button type="button" class="vf-scroll-top vf-no-print" data-vf-scroll-top aria-label="Przewiń na górę" hidden>
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
      <span>Do góry</span>
    </button>
  </div>

  <?php
    $mobPinned = array_values(array_filter(
      $visibleNavItems,
      static fn (array $it): bool => !empty($it['show_on_mobile'])
    ));
    if ($mobPinned === []) {
      $mobPinned = $visibleNavItems;
    }
    $mobPinned = array_slice($mobPinned, 0, 4);
    $mobPinnedHrefs = array_map(static fn (array $it): string => (string) $it['href'], $mobPinned);
    $mobOverflow = array_values(array_filter(
      $visibleNavItems,
      static fn (array $it): bool => !in_array((string) $it['href'], $mobPinnedHrefs, true)
    ));
    $mobCols = count($mobPinned) + 1;
  ?>
  <nav class="vf-mobile-bottom-nav" data-vf-style="grid-template-columns:repeat(<?= $mobCols ?>,minmax(0,1fr));" aria-label="Nawigacja mobilna">
    <?php foreach ($mobPinned as $mp): ?>
      <a
        href="<?= View::e($mp['href']) ?>"
        class="vf-mob-nav-item<?= $mp['is_internal'] ? $isNavActive($mp['href']) : '' ?>"
        <?= $mp['new_tab'] ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
      >
        <span class="vf-mob-ico-wrap">
          <?= $renderNavIcon($mp['icon'], 19) ?>
        </span>
        <span class="vf-mob-label"><?= View::e($mp['label']) ?></span>
      </a>
    <?php endforeach; ?>
    <button type="button" class="vf-mob-nav-item" data-vf-mobile-sheet-toggle aria-expanded="false" aria-controls="vf-mobile-sheet">
      <span class="vf-mob-ico-wrap">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/></svg>
      </span>
      <span class="vf-mob-label">Więcej</span>
    </button>
  </nav>

  <div class="vf-mobile-sheet-backdrop" data-vf-mobile-sheet-backdrop hidden>
    <div class="vf-mobile-sheet" id="vf-mobile-sheet" role="dialog" aria-modal="true" aria-label="Więcej opcji nawigacji">
      <div class="vf-mobile-sheet-handle" aria-hidden="true"></div>
      <div class="vf-mobile-sheet-head">
        <strong><?= View::e($siteBrand) ?></strong>
        <button type="button" class="vf-icon-btn" data-vf-mobile-sheet-close aria-label="Zamknij menu"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
      </div>
      <div class="vf-mobile-sheet-links">
        <?php foreach ($mobOverflow as $mo): ?>
          <a href="<?= View::e($mo['href']) ?>" class="vf-mobile-sheet-action"<?= $mo['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
            <?= $renderNavIcon($mo['icon'], 15) ?>
            <span><?= View::e($mo['label']) ?></span>
          </a>
        <?php endforeach; ?>
        <button type="button" class="vf-mobile-sheet-action" data-vf-quick-jump>
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <span>Szukaj</span>
        </button>
        <?php if (empty($currentUser)): ?>
          <a href="/login" class="vf-mobile-sheet-action" data-vf-auth-open="login">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
            <span>Zaloguj się / Rejestracja</span>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if (empty($currentUser)): ?>
    <div id="vf-auth-modal" class="vf-quick-modal" data-vf-auth-modal role="dialog" aria-modal="true" aria-labelledby="vf-auth-modal-title" hidden>
      <div class="vf-quick-dialog vf-auth-modal-dialog" data-vf-tabs="auth-modal">
        <div class="vf-u-s410 vf-quick-head">
          <div class="vf-u-s324">
            <span class="vf-u-s411 vf-modtpl-head-ico" aria-hidden="true">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 18v3c0 .6.4 1 1 1h4v-3h3v-3h2l1.4-1.4a6.5 6.5 0 1 0-4-4Z"/><circle cx="16.5" cy="7.5" r=".5" fill="currentColor"/></svg>
            </span>
            <div>
              <strong id="vf-auth-modal-title" class="vf-u-s412"><?= View::e($siteBrand) ?></strong>
              <span class="vf-u-s17 vf-muted">Zaloguj się lub utwórz nowe konto</span>
            </div>
          </div>
          <button type="button" class="vf-icon-btn" data-vf-auth-close aria-label="Zamknij okno logowania">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
          </button>
        </div>

        <div class="vf-auth-modal-tabs" role="tablist" aria-label="Tryb autoryzacji">
          <button type="button" class="vf-auth-modal-tab is-active" role="tab" aria-selected="true" data-vf-tab-target="login">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
            <span>Logowanie</span>
          </button>
          <button type="button" class="vf-auth-modal-tab" role="tab" aria-selected="false" data-vf-tab-target="register">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
            <span>Rejestracja</span>
          </button>
        </div>

        <div class="vf-auth-modal-body" data-vf-tab-panel="login">
          <form method="post" action="/login" class="vf-auth-form">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <div class="vf-u-s413" aria-hidden="true">
              <label>Zostaw puste<input type="text" name="vf_login_hp" value="" tabindex="-1" autocomplete="off"></label>
            </div>
            <label class="vf-auth-field">
              <span>Nazwa użytkownika lub e-mail</span>
              <input type="text" name="login" class="vf-input" placeholder="np. administrator lub jan@domena.pl" autocomplete="username" required>
            </label>
            <label class="vf-auth-field">
              <span>Hasło</span>
              <div class="vf-pw-wrap">
                <input type="password" name="password" class="vf-input" placeholder="Wpisz hasło" autocomplete="current-password" required>
                <button type="button" class="vf-pw-toggle" data-vf-pw-toggle aria-label="Pokaż lub ukryj hasło" title="Pokaż / ukryj hasło">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
            </label>
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable vf-auth-submit">Zaloguj się</button>
            <div class="vf-u-s173 vf-auth-footnote">
              <span>Argon2id + ochrona brute-force</span>
              <a href="/login" class="vf-u-s180">Pełna strona logowania →</a>
            </div>
          </form>
        </div>

        <div class="vf-auth-modal-body" data-vf-tab-panel="register" hidden>
          <?php if (($s['registration_enabled'] ?? '1') === '0'): ?>
            <div class="vf-u-s414 vf-subbox">
              <strong class="vf-u-s415">Rejestracja jest obecnie wyłączona</strong>
              <span class="vf-u-s90 vf-muted">Administrator tymczasowo wstrzymał zakładanie nowych kont.</span>
            </div>
          <?php else: ?>
            <form method="post" action="/register" class="vf-auth-form">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <div class="vf-u-s416" aria-hidden="true">
                <label>Strona WWW <input type="text" name="vf_website_hp" tabindex="-1" autocomplete="off"></label>
              </div>
              <label class="vf-auth-field">
                <span>Nazwa użytkownika</span>
                <input type="text" name="username" class="vf-input" placeholder="3–64 znaki" minlength="3" maxlength="64" autocomplete="username" required>
              </label>
              <label class="vf-auth-field">
                <span>Adres e-mail</span>
                <input type="email" name="email" class="vf-input" placeholder="twoj@email.pl" autocomplete="email" required>
              </label>
              <label class="vf-auth-field">
                <span>Hasło (min. 8 znaków)</span>
                <div class="vf-pw-wrap">
                  <input type="password" name="password" class="vf-input" data-vf-pw-strength-input placeholder="Silne hasło (min. 8 znaków)" minlength="8" autocomplete="new-password" required>
                  <button type="button" class="vf-pw-toggle" data-vf-pw-toggle aria-label="Pokaż lub ukryj hasło" title="Pokaż / ukryj hasło">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                  </button>
                </div>
                <div class="vf-pw-meter" data-vf-pw-strength hidden>
                  <div class="vf-pw-meter-bars" aria-hidden="true">
                    <span data-bar="1"></span><span data-bar="2"></span><span data-bar="3"></span><span data-bar="4"></span>
                  </div>
                  <span class="vf-pw-meter-label" data-vf-pw-strength-label></span>
                </div>
              </label>
              <label class="vf-auth-field">
                <span>Powtórz hasło</span>
                <input type="password" name="password_confirm" class="vf-input" placeholder="Wpisz ponownie hasło" minlength="8" autocomplete="new-password" required>
              </label>
              <?php if (($s['auth_captcha_enabled'] ?? '1') === '1'): ?>
                <div class="vf-u-s417 vf-alert-info">
                  Rejestracja wymaga kodu CAPTCHA — dokończ weryfikację na <a href="/login" class="vf-u-s76">stronie rejestracji →</a>
                </div>
              <?php else: ?>
                <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable vf-auth-submit">Utwórz konto</button>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <aside class="vf-cookie-banner" data-vf-cookie-banner role="dialog" aria-live="polite" aria-label="Zgoda na pliki cookies" hidden>
    <div class="vf-cookie-inner">
      <div class="vf-cookie-main">
        <span class="vf-cookie-ico" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-5-5 4 4 0 0 1-5-5"/><path d="M8.5 8.5v.01"/><path d="M16 15.5v.01"/><path d="M12 12v.01"/><path d="M11 17v.01"/><path d="M7 14v.01"/></svg>
        </span>
        <div class="vf-cookie-copy">
          <strong class="vf-cookie-title">Pliki cookies i prywatność</strong>
          <p class="vf-cookie-text">Używamy plików cookies niezbędnych do logowania, bezpieczeństwa CSRF oraz zapamiętywania motywu i ustawień forum.</p>
          <div class="vf-cookie-details" data-vf-cookie-details hidden>
            <span><strong>Niezbędne:</strong> sesja użytkownika, ochrona CSRF i podstawowe działanie forum.</span>
            <span><strong>Preferencje:</strong> zapamiętany motyw jasny/ciemny, układ działów oraz ostatnio przeglądane tematy.</span>
          </div>
        </div>
      </div>
      <div class="vf-cookie-actions">
        <button type="button" class="vf-cookie-link" data-vf-cookie-toggle-details aria-expanded="false">Szczegóły</button>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-cookie-accept="essential">Tylko niezbędne</button>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable" data-vf-cookie-accept="all">Akceptuj wszystkie</button>
      </div>
    </div>
  </aside>

  <div class="vf-lightbox" data-vf-lightbox role="dialog" aria-modal="true" aria-label="Podgląd obrazu" hidden>
    <div class="vf-lightbox-tools">
      <span class="vf-lightbox-dims" data-vf-lightbox-dims hidden></span>
      <button type="button" class="vf-lightbox-tool-btn vf-pressable" data-vf-lightbox-zoom title="Przełącz rozmiar (Dopasuj / 100%)">100%</button>
      <button type="button" class="vf-lightbox-close vf-pressable" data-vf-lightbox-close aria-label="Zamknij podgląd"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
    </div>
    <img alt="" data-vf-lightbox-img />
    <div class="vf-lightbox-caption" data-vf-lightbox-caption hidden></div>
  </div>
  <div class="vf-hovercard" data-vf-hovercard role="dialog" aria-label="Wizytówka użytkownika" hidden></div>
  <div class="vf-ach-hovercard" data-vf-ach-hovercard role="dialog" aria-label="Szczegóły osiągnięcia" hidden></div>
  <button type="button" class="vf-scroll-top-orb" data-vf-scroll-top aria-label="Wróć na górę strony" title="Wróć na górę" hidden>
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 15-6-6-6 6"/></svg>
  </button>
  <script>
    (function () {
      var applyEl = function (el) {
        if (!el || el.nodeType !== 1 || !el.hasAttribute('data-vf-style')) return;
        var v = el.getAttribute('data-vf-style');
        if (v) {
          el.style.cssText = (el.style.cssText ? el.style.cssText + ';' : '') + v;
        }
        el.removeAttribute('data-vf-style');
      };
      var apply = function (root) {
        var scope = root || document;
        if (scope.nodeType === 1) applyEl(scope);
        if (typeof scope.querySelectorAll === 'function') {
          scope.querySelectorAll('[data-vf-style]').forEach(applyEl);
        }
      };
      window.__vfApplyDynStyles = apply;
      apply(document);
      if (typeof MutationObserver !== 'undefined' && document.body) {
        var obs = new MutationObserver(function (mutations) {
          for (var i = 0; i < mutations.length; i++) {
            var added = mutations[i].addedNodes;
            for (var j = 0; j < added.length; j++) {
              if (added[j] && added[j].nodeType === 1) apply(added[j]);
            }
          }
        });
        obs.observe(document.body, { childList: true, subtree: true });
      }
    })();
  </script>
</body>
</html>

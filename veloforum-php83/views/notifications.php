<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; use VeloForum\Repository\NotificationRepository; ?>
<div class="vf-u-s498">
  <div>
    <h1 class="vf-u-s5">
      <span class="vf-u-s6 vf-modtpl-head-ico" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
      </span>
      <span>Powiadomienia</span>
    </h1>
    <p class="vf-u-s7 vf-muted">Reakcje, wzmianki @nick, odpowiedzi w tematach oraz komunikaty systemowe.</p>
  </div>
  <?php if (!empty($items)): ?>
    <form method="post" action="/notifications/read-all">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
      <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>
        <span>Oznacz wszystkie jako przeczytane</span>
      </button>
    </form>
  <?php endif; ?>
</div>

<?php if (!empty($items)): ?>
  <div class="vf-notif-filters" data-vf-notif-filters>
    <button type="button" class="vf-u-s39 vf-recent-tab vf-pressable is-active" data-vf-notif-filter="all">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
      <span>Wszystkie (<?= count($items) ?>)</span>
    </button>
    <button type="button" class="vf-u-s39 vf-recent-tab vf-pressable" data-vf-notif-filter="reaction">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
      <span>Reakcje</span>
    </button>
    <button type="button" class="vf-u-s39 vf-recent-tab vf-pressable" data-vf-notif-filter="mention">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg>
      <span>Wzmianki</span>
    </button>
    <button type="button" class="vf-u-s39 vf-recent-tab vf-pressable" data-vf-notif-filter="reply">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      <span>Odpowiedzi</span>
    </button>
    <button type="button" class="vf-u-s39 vf-recent-tab vf-pressable" data-vf-notif-filter="other">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
      <span>Inne</span>
    </button>
  </div>
<?php endif; ?>

<section class="vf-card vf-surface-card" data-vf-notif-page-list>
  <?php if (empty($items)): ?>
    <div class="vf-empty-state">
      <div class="vf-empty-ico" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
      </div>
      <div class="vf-empty-title">Brak nowych powiadomień</div>
      <p class="vf-empty-desc">Gdy ktoś odpowie w Twoim wątku, wspomni Cię przez @nick lub doda reakcję, zobaczysz to tutaj na żywo.</p>
    </div>
  <?php endif; ?>
  <?php foreach ($items as $n): ?>
    <?php
      $nType = (string) ($n['type'] ?? 'system');
      $nFilterGroup = in_array($nType, ['reaction', 'mention', 'reply'], true) ? $nType : 'other';
      $nTypeLabel = match ($nType) {
        'reaction'    => !empty($n['reaction_label']) ? ('Reakcja: ' . (string) $n['reaction_label']) : 'Reakcja',
        'mention'     => 'Wzmianka',
        'reply'       => 'Odpowiedź',
        'donation'    => 'Dotacja',
        'warning'     => 'Moderacja',
        'achievement' => 'Osiągnięcie',
        'message'     => 'Messenger',
        default       => 'System',
      };
      $nTargetUrl = View::url(NotificationRepository::resolveTargetUrl($n, $currentUser ?? null));
    ?>
    <a href="<?= View::e($nTargetUrl) ?>" class="vf-row vf-notif-row vf-notif-row-link<?= (int) $n['is_read'] === 0 ? ' is-unread' : '' ?>" data-notif-group="<?= View::e($nFilterGroup) ?>">
      <div class="vf-u-s499">
        <?= View::notificationIconHtml($n) ?>
        <div class="vf-u-s1">
          <div class="vf-u-s500">
            <span class="vf-notif-kind-label is-<?= View::e($nType) ?>"><?= View::e($nTypeLabel) ?></span>
            <span class="vf-u-s17 vf-muted" title="<?= date('d.m.Y H:i', (int) $n['created_at']) ?>"><?= View::e(View::formatRelativeTime((int) $n['created_at'])) ?></span>
          </div>
          <span class="vf-notif-page-msg"><?= View::e((string) $n['message']) ?></span>
        </div>
      </div>
      <div class="vf-u-s502 vf-muted">
        <?= (int) $n['is_read'] === 0 ? '<strong class="vf-text-accent">Nowe</strong>' : 'Przeczytane' ?>
      </div>
    </a>
  <?php endforeach; ?>
</section>

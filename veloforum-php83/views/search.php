<?php use VeloForum\Core\View; ?>
<div class="vf-u-s96">
  <h1 class="vf-u-s5">
    <span class="vf-u-s6 vf-modtpl-head-ico" aria-hidden="true">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
    </span>
    <span>Wyszukiwarka forum</span>
  </h1>
  <p class="vf-u-s7 vf-muted">Przeszukuj tytuły wątków, treści postów oraz działy społeczności.</p>
</div>
<form method="get" action="/search" class="vf-u-s503">
  <input type="search" name="q" class="vf-input" value="<?= View::e($query) ?>" placeholder="Wpisz frazę (min. 2 znaki)..." required>
  <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
    <span>Szukaj</span>
  </button>
</form>

<section class="vf-card vf-surface-card">
  <div class="vf-card-head vf-card-head-flex">
    <span class="vf-head-icon-title">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><circle cx="11.5" cy="14.5" r="2.5"/><path d="M13.3 16.3 15 18"/></svg>
      <span>Wyniki wyszukiwania</span>
    </span>
    <span class="vf-cat-count"><?= (int) ($totalItems ?? count($results ?? [])) ?> wyników</span>
  </div>
  <?php if (empty($results)): ?>
    <div class="vf-empty-state">
      <div class="vf-empty-ico" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      </div>
      <div class="vf-empty-title">Brak wyników dla podanego zapytania</div>
      <p class="vf-empty-desc">Spróbuj wpisać krótszą frazę, użyć innego słowa kluczowego lub wyczyścić aktywne filtry wyszukiwania.</p>
    </div>
  <?php endif; ?>
  <?php foreach ($results as $t): ?>
    <?php
      $authorBadge = View::formatUsername(
        (string) ($t['author_name'] ?? 'Gość'),
        $t['author_group_color'] ?? null,
        $t['author_group_prefix'] ?? null,
        $t['author_group_suffix'] ?? null,
        $t['author_group_name'] ?? null
      );
      $lpAt = (int) ($t['last_post_at'] ?? 0);
    ?>
    <div class="vf-row vf-topic-row vf-topic-row-perf">
      <div class="vf-u-s1">
        <a href="/topic/<?= (int) $t['id'] ?>-<?= View::e($t['slug']) ?>" class="vf-u-s504"><?= View::e($t['title']) ?></a>
        <div class="vf-u-s505 vf-muted">
          <span><?= View::e($t['forum_name']) ?></span>
          <span aria-hidden="true">·</span>
          <span>
            <?php if (!empty($t['author_id'])): ?>
              <a href="/member/<?= (int) $t['author_id'] ?>-<?= View::e((string) ($t['author_slug'] ?? 'profil')) ?>"><?= $authorBadge ?></a>
            <?php else: ?>
              <?= $authorBadge ?>
            <?php endif; ?>
          </span>
        </div>
      </div>
      <div class="vf-u-s355 vf-muted" title="<?= date('d.m.Y H:i', $lpAt) ?>"><?= View::e(View::formatRelativeTime($lpAt)) ?></div>
    </div>
  <?php endforeach; ?>
</section>
<?= View::renderPagination(
  (int) ($page ?? 1),
  (int) ($totalItems ?? count($results ?? [])),
  (int) ($perPage ?? 15),
  (string) ($paginationBase ?? '/search'),
  'wyników'
) ?>

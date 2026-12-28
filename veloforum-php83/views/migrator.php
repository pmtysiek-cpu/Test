<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<div class="vf-u-s330">
  <div>
    <h1 class="vf-u-s465">
      <span class="vf-u-s411 vf-modtpl-head-ico" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
      </span>
      <span>Migrator bazy danych z Invision Community 5</span>
    </h1>
    <p class="vf-u-s466 vf-muted">
      Przenosi grupy, konta użytkowników wraz z hashami haseł, macierz uprawnień, strukturę działów i podkategorii, tematy oraz posty z zachowaniem relacji ID.
    </p>
  </div>
  <a href="/admin" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
    <span>Powrót do ACP</span>
  </a>
</div>

<?php if (!empty($error)): ?>
  <div class="vf-u-s215 vf-alert vf-alert-danger" role="alert">
    <strong>Błąd migracji:</strong> <?= View::e($error) ?>
  </div>
<?php endif; ?>

<?php if (!empty($report)): ?>
  <div class="vf-u-s215 vf-alert vf-alert-success" role="status">
    <strong>Migracja zakończona pomyślnie!</strong>
    <p class="vf-u-s467 vf-muted">
      Grupy: <?= (int) $report['groups'] ?> ·
      Użytkownicy: <?= (int) $report['members'] ?> ·
      Działy/Podkategorie: <?= (int) $report['forums'] ?> ·
      Tematy: <?= (int) $report['topics'] ?> ·
      Posty: <?= (int) $report['posts'] ?> ·
      Reakcje: <?= (int) ($report['reactions'] ?? 0) ?> ·
      Macierz uprawnień IC5: <?= (int) ($report['permissions'] ?? 0) ?> ·
      Naprawione osierocenia: <?= (int) $report['orphans_repaired'] ?>
    </p>
  </div>
<?php endif; ?>

<section class="vf-card vf-surface-card" data-vf-tabs="migrator">
  <div class="vf-card-head vf-card-head-flex">
    <div class="vf-migrator-tabs" role="tablist" aria-label="Zakładki migratora IC5">
      <button type="button" class="vf-tab is-active" role="tab" aria-selected="true" data-vf-tab-target="connect">Połączenie MySQL IC5</button>
      <button type="button" class="vf-tab" role="tab" aria-selected="false" data-vf-tab-target="mapping">Mapowanie tabel</button>
      <button type="button" class="vf-tab" role="tab" aria-selected="false" data-vf-tab-target="cli">Komendy CLI &amp; Backup</button>
    </div>
    <span class="vf-u-s468 vf-muted">PHP 8.3 · PDO MySQL</span>
  </div>

  <div data-vf-tab-panel="connect" class="vf-u-s469">
    <form method="post" action="/migrate" class="vf-u-s470">
      <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
      <div class="vf-form-grid-2">
        <label class="vf-auth-field">
          <span>Host MySQL IC5</span>
          <input type="text" name="host" class="vf-input" value="<?= View::e($ic5Config['host']) ?>" required>
        </label>
        <label class="vf-auth-field">
          <span>Port</span>
          <input type="number" name="port" class="vf-input" value="<?= (int) $ic5Config['port'] ?>" required>
        </label>
      </div>
      <div class="vf-form-grid-2">
        <label class="vf-auth-field">
          <span>Nazwa bazy IC5</span>
          <input type="text" name="database" class="vf-input" value="<?= View::e($ic5Config['database']) ?>" required>
        </label>
        <label class="vf-auth-field">
          <span>Prefiks tabel (np. ibf_ lub puste)</span>
          <input type="text" name="prefix" class="vf-input" value="<?= View::e($ic5Config['prefix']) ?>">
        </label>
      </div>
      <div class="vf-form-grid-2">
        <label class="vf-auth-field">
          <span>Użytkownik bazy IC5</span>
          <input type="text" name="username" class="vf-input" value="<?= View::e($ic5Config['username']) ?>" required>
        </label>
        <label class="vf-auth-field">
          <span>Hasło bazy IC5</span>
          <div class="vf-pw-wrap">
            <input
              type="password"
              name="password"
              class="vf-input"
              value=""
              autocomplete="new-password"
              placeholder="<?= !empty($hasEnvPassword) ? 'Skonfigurowane po stronie serwera (.env) — wpisz, aby nadpisać' : 'Wpisz hasło bazy IC5' ?>"
            >
            <button type="button" class="vf-pw-toggle" data-vf-pw-toggle aria-label="Pokaż lub ukryj hasło" title="Pokaż / ukryj hasło">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
            </button>
          </div>
        </label>
      </div>
      <div class="vf-u-s471">
        <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="6 3 20 12 6 21 6 3"/></svg>
          <span>Rozpocznij migrację z IC5</span>
        </button>
      </div>
    </form>
  </div>

  <div data-vf-tab-panel="mapping" class="vf-u-s469" hidden>
    <div class="vf-table-wrap">
      <table class="vf-table">
        <thead>
          <tr>
            <th>Tabela źródłowa (IC5)</th>
            <th>Tabela docelowa (VeloForum)</th>
            <th>Zakres przenoszonych danych</th>
          </tr>
        </thead>
        <tbody>
          <tr><td><code>core_groups</code></td><td><code>vf_groups</code></td><td>Nazwy, kolory, prefix/suffix HTML, flagi admin/mod</td></tr>
          <tr><td><code>core_members</code></td><td><code>vf_members</code></td><td>Konta, e-mail, hashe haseł (bcrypt/Argon2), reputacja, posty</td></tr>
          <tr><td><code>forums_forums</code> + <code>core_sys_lang_words</code></td><td><code>vf_forums</code></td><td>Pełne drzewo kategorii, poddziałów, opisów i kolejności</td></tr>
          <tr><td><code>core_permission_index</code> + <code>core_moderators</code></td><td><code>vf_forum_permissions</code></td><td>Macierz uprawnień (widok/czytanie/tematy/odpowiedzi/moderacja)</td></tr>
          <tr><td><code>forums_topics</code> &amp; <code>forums_posts</code></td><td><code>vf_topics</code> &amp; <code>vf_posts</code></td><td>Tematy, prefiksy, przypięcia, posty HTML z zachowaniem relacji ID</td></tr>
          <tr><td><code>core_reputation_index</code></td><td><code>vf_reactions</code></td><td>Reakcje użytkowników i punkty reputacji</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div data-vf-tab-panel="cli" class="vf-u-s27" hidden>
    <div class="vf-migrator-code-box">
      <div class="vf-u-s472">
        <strong class="vf-u-s378">1. Kopia zapasowa bazy przed migracją</strong>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-copy-code="mysqldump -u root -p --single-transaction --routines veloforum > backup_veloforum.sql">Kopiuj komendę</button>
      </div>
      <pre class="vf-u-s14"><code>mysqldump -u root -p --single-transaction --routines veloforum &gt; backup_veloforum.sql</code></pre>
    </div>
    <div class="vf-migrator-code-box">
      <div class="vf-u-s472">
        <strong class="vf-u-s378">2. Uruchomienie migratora z konsoli (duże bazy &gt; 100k postów)</strong>
        <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-copy-code="php bin/migrate-ic5.php --host=127.0.0.1 --db=ic5_forum --prefix=ibf_">Kopiuj komendę</button>
      </div>
      <pre class="vf-u-s14"><code>php bin/migrate-ic5.php --host=127.0.0.1 --db=ic5_forum --prefix=ibf_</code></pre>
    </div>
  </div>
</section>

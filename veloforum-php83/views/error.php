<?php

declare(strict_types=1);

use VeloForum\Core\View;

$code = (int) ($errorCode ?? 404);
$title = (string) ($errorTitle ?? 'Wystąpił błąd');
$message = (string) ($errorMessage ?? 'Nie udało się obsłużyć tego żądania.');
$hint = (string) ($errorHint ?? '');
$area = (string) ($errorArea ?? '');
$user = $currentUser ?? null;

$tone = match ($code) {
    403 => 'danger',
    429 => 'warning',
    503 => 'info',
    500 => 'danger',
    default => 'neutral',
};

$badgeLabel = match ($code) {
    403 => 'Brak uprawnień dostępu',
    404 => 'Strona nie została znaleziona',
    429 => 'Przekroczono limit żądań',
    500 => 'Wewnętrzny błąd serwera',
    503 => 'Tryb konserwacji',
    default => 'Komunikat systemowy',
};

$iconSvg = match ($code) {
    403 => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m14.5 9.5-5 5"/><path d="m9.5 9.5 5 5"/></svg>',
    429 => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    503 => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
    500 => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
    default => '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/><path d="M8 11h6"/></svg>',
};
?>
<section class="vf-error-shell vf-error-<?= View::e($tone) ?> vf-stagger-in">
    <div class="vf-error-card vf-surface-card vf-glow-card">
        <div class="vf-error-glow" aria-hidden="true"></div>
        <div class="vf-error-top">
            <div class="vf-error-icon-wrap vf-float-slow" aria-hidden="true">
                <?= $iconSvg ?>
            </div>
            <div class="vf-error-code-line">
                <span class="vf-error-code"><?= $code ?></span>
                <span class="vf-error-badge"><?= View::e($badgeLabel) ?></span>
                <?php if ($area !== ''): ?>
                    <span class="vf-error-area"><?= View::e($area) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <h1 class="vf-error-title"><?= View::e($title) ?></h1>
        <p class="vf-error-message"><?= View::e($message) ?></p>

        <?php if ($hint !== ''): ?>
            <div class="vf-error-hint">
                <strong>Wskazówka:</strong> <?= View::e($hint) ?>
            </div>
        <?php endif; ?>

        <div class="vf-error-meta">
            <?php if ($user): ?>
                <span>Zalogowany jako: <strong><?= View::e((string) $user['username']) ?></strong> (<?= View::e((string) ($user['group_name'] ?? 'Użytkownik')) ?>)</span>
            <?php else: ?>
                <span>Przeglądasz forum jako <strong>Gość</strong></span>
            <?php endif; ?>
            <span>Kod statusu HTTP: <strong><?= $code ?></strong></span>
        </div>

        <div class="vf-error-actions">
            <?php if ($code !== 503): ?>
                <a href="/" class="vf-btn vf-btn-sm vf-btn-primary vf-btn-glow vf-pressable">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    <span>Wróć na stronę główną</span>
                </a>
            <?php endif; ?>
            <?php if (!$user): ?>
                <a href="/login" class="vf-btn vf-btn-sm <?= $code === 503 ? 'vf-btn-primary vf-btn-glow' : 'vf-btn-secondary' ?> vf-pressable" data-vf-auth-open="login">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
                    <span>Zaloguj się</span>
                </a>
            <?php elseif ($code === 403 && ((int) ($user['is_moderator'] ?? 0) === 1 || (int) ($user['is_admin'] ?? 0) === 1)): ?>
                <a href="/mod" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <span>Panel Moderatora</span>
                </a>
            <?php endif; ?>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-ghost vf-pressable" data-vf-go-back>
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                <span>Poprzednia strona</span>
            </button>
        </div>
    </div>
</section>

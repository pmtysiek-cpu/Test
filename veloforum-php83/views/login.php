<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; ?>
<?php
  $attemptInfo = is_array($attemptStatus ?? null) ? $attemptStatus : [
    'limited'         => false,
    'attempts'        => 0,
    'max'             => 5,
    'remaining'       => 5,
    'retry_after_sec' => 0,
    'lockout_minutes' => 15,
  ];
  $isLockedOut = !empty($attemptInfo['limited']);
  $maxAtt = (int) ($attemptInfo['max'] ?? 5);
  $remAtt = (int) ($attemptInfo['remaining'] ?? $maxAtt);
  $lockMins = (int) ($attemptInfo['lockout_minutes'] ?? 15);
  $retrySec = (int) ($attemptInfo['retry_after_sec'] ?? 0);
  $regAllowed = !isset($registrationEnabled) || !empty($registrationEnabled);
  $capOn = !empty($captchaEnabled) && is_array($captchaData ?? null);
  $emailVerOn = !isset($emailVerificationOn) || !empty($emailVerificationOn);
?>

<div class="vf-auth-shell">
  <?php if (!empty($verifySuccess)): ?>
    <div class="vf-u-s96 vf-alert-success" role="status">
      <strong>Konto aktywowane!</strong> <?= View::e((string) $verifySuccess) ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($verifyError)): ?>
    <div class="vf-u-s96 vf-alert-error" role="alert">
      <?= View::e((string) $verifyError) ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($verificationPendingEmail)): ?>
    <div class="vf-u-s96 vf-alert-warn" role="status">
      <strong>Wymagane potwierdzenie adresu e-mail</strong>
      <p class="vf-u-s418">Wysłaliśmy wiadomość aktywacyjną na adres <strong><?= View::e((string) $verificationPendingEmail) ?></strong>. Kliknij link w wiadomości, aby dokończyć rejestrację — do czasu potwierdzenia konto nie ma dostępu do forum.</p>
    </div>
  <?php endif; ?>

  <?php if (!empty($resendMessage)): ?>
    <div class="vf-u-s96 vf-alert-info" role="status">
      <?= View::e((string) $resendMessage) ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($showResendBox)): ?>
    <section class="vf-u-s215 vf-card vf-surface-card">
      <div class="vf-card-head">Ponowne wysłanie linku aktywacyjnego e-mail</div>
      <form method="post" action="/resend-verification" class="vf-u-s419">
        <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
        <input
          type="text"
          name="email"
          class="vf-u-s420 vf-input"
         
          value="<?= View::e((string) ($resendEmailPrefill ?? '')) ?>"
          placeholder="Wpisz adres e-mail lub nazwę konta..."
          required
        >
        <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Wyślij ponownie link</button>
      </form>
    </section>
  <?php endif; ?>

  <div class="vf-auth-grid">
    <!-- LOGOWANIE -->
    <section class="vf-card vf-surface-card vf-glow-card vf-auth-card">
      <div class="vf-card-head vf-card-head-flex">
        <span class="vf-head-icon-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
          <span>Logowanie do konta</span>
        </span>
        <span class="vf-u-s64 vf-muted">Limit: <?= $maxAtt ?> prób / <?= $lockMins ?> min</span>
      </div>

      <div class="vf-auth-body">
        <?php if (!empty($error)): ?>
          <div class="vf-alert-error" role="alert">
            <?= View::e((string) $error) ?>
          </div>
        <?php endif; ?>

        <?php if ($isLockedOut): ?>
          <div class="vf-auth-lockout" role="alert">
            <strong>Tymczasowa blokada logowania</strong>
            <p>Osiągnięto limit <?= $maxAtt ?> nieudanych prób. Spróbuj ponownie za ok. <?= max(1, (int) ceil($retrySec / 60)) ?> min.</p>
          </div>
        <?php elseif ((int) ($attemptInfo['attempts'] ?? 0) > 0): ?>
          <div class="vf-auth-attempts-bar">
            <span>Pozostało prób przed blokadą: <strong><?= $remAtt ?> z <?= $maxAtt ?></strong></span>
            <div class="vf-auth-attempts-dots" aria-hidden="true">
              <?php for ($i = 1; $i <= $maxAtt; $i++): ?>
                <span class="vf-auth-attempt-dot<?= $i <= (int) $attemptInfo['attempts'] ? ' is-used' : '' ?>"></span>
              <?php endfor; ?>
            </div>
          </div>
        <?php endif; ?>

        <form method="post" action="/login" class="vf-auth-form">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div class="vf-u-s413" aria-hidden="true">
            <label>Zostaw puste<input type="text" name="vf_login_hp" value="" tabindex="-1" autocomplete="off"></label>
          </div>

          <label class="vf-auth-field">
            <span>Nazwa użytkownika lub e-mail</span>
            <input
              type="text"
              name="login"
              class="vf-input"
              value="<?= View::e((string) ($prefillLogin ?? '')) ?>"
              placeholder="np. administrator lub jan@domena.pl"
              autocomplete="username"
              required
              <?= $isLockedOut ? 'disabled' : '' ?>
            >
          </label>

          <label class="vf-auth-field">
            <span>Hasło</span>
            <div class="vf-pw-wrap">
              <input
                type="password"
                name="password"
                class="vf-input"
                placeholder="Wpisz hasło"
                autocomplete="current-password"
                required
                <?= $isLockedOut ? 'disabled' : '' ?>
              >
              <button type="button" class="vf-pw-toggle" data-vf-pw-toggle aria-label="Pokaż lub ukryj hasło" title="Pokaż / ukryj hasło">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
          </label>

          <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-auth-submit vf-pressable" <?= $isLockedOut ? 'disabled' : '' ?>>
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" x2="3" y1="12" y2="12"/></svg>
            <span><?= $isLockedOut ? 'Logowanie tymczasowo zablokowane' : 'Zaloguj się' ?></span>
          </button>

          <div class="vf-auth-footnote">
            Obsługiwane szyfrowanie Argon2id oraz bezpieczna migracja haseł z Invision Community 5. Ochrona przed atakami brute-force aktywna.
          </div>
        </form>
      </div>
    </section>

    <!-- REJESTRACJA + CAPTCHA -->
    <section class="vf-card vf-surface-card vf-glow-card vf-auth-card">
      <div class="vf-card-head vf-card-head-flex">
        <span class="vf-head-icon-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
          <span>Utwórz nowe konto</span>
        </span>
        <?php if ($capOn): ?>
          <span class="vf-u-s64 vf-muted">Chronione przez CAPTCHA</span>
        <?php endif; ?>
      </div>

      <div class="vf-auth-body">
        <?php if (!$regAllowed): ?>
          <div class="vf-u-s421 vf-subbox">
            <strong class="vf-u-s422">Rejestracja jest obecnie wyłączona</strong>
            <span class="vf-u-s378 vf-muted">Administrator tymczasowo wstrzymał zakładanie nowych kont na forum.</span>
          </div>
        <?php else: ?>
          <?php if ($emailVerOn): ?>
            <div class="vf-u-s423 vf-alert-info">
              Po rejestracji wyślemy link aktywacyjny na Twój e-mail. Konto uzyska pełny dostęp dopiero po potwierdzeniu adresu.
            </div>
          <?php endif; ?>

          <?php if (!empty($regError)): ?>
            <div class="vf-alert-error" role="alert">
              <?= View::e((string) $regError) ?>
            </div>
          <?php endif; ?>

          <form method="post" action="/register" class="vf-auth-form">
            <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
            <!-- Ukryte pole pułapka (honeypot) przeciwko botom -->
            <div class="vf-u-s416" aria-hidden="true">
              <label>Strona WWW <input type="text" name="vf_website_hp" tabindex="-1" autocomplete="off"></label>
            </div>

            <label class="vf-auth-field">
              <span>Nazwa użytkownika</span>
              <input
                type="text"
                name="username"
                class="vf-input"
                value="<?= View::e((string) ($prefillRegUsername ?? '')) ?>"
                placeholder="3–64 znaki"
                minlength="3"
                maxlength="64"
                autocomplete="username"
                required
              >
            </label>

            <label class="vf-auth-field">
              <span>Adres e-mail</span>
              <input
                type="email"
                name="email"
                class="vf-input"
                value="<?= View::e((string) ($prefillRegEmail ?? '')) ?>"
                placeholder="twoj@email.pl"
                autocomplete="email"
                required
              >
            </label>

            <label class="vf-auth-field">
              <span>Hasło (min. 8 znaków)</span>
              <div class="vf-pw-wrap">
                <input
                  type="password"
                  name="password"
                  class="vf-input"
                  data-vf-pw-strength-input
                  placeholder="Silne hasło (min. 8 znaków)"
                  minlength="8"
                  autocomplete="new-password"
                  required
                >
                <button type="button" class="vf-pw-toggle" data-vf-pw-toggle aria-label="Pokaż lub ukryj hasło" title="Pokaż / ukryj hasło">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                </button>
              </div>
              <div class="vf-pw-meter" data-vf-pw-strength hidden>
                <div class="vf-pw-meter-bars" aria-hidden="true">
                  <span data-bar="1"></span>
                  <span data-bar="2"></span>
                  <span data-bar="3"></span>
                  <span data-bar="4"></span>
                </div>
                <span class="vf-pw-meter-label" data-vf-pw-strength-label></span>
              </div>
            </label>

            <label class="vf-auth-field">
              <span>Powtórz hasło</span>
              <input
                type="password"
                name="password_confirm"
                class="vf-input"
                placeholder="Wpisz ponownie hasło"
                minlength="8"
                autocomplete="new-password"
                required
              >
            </label>

            <?php if ($capOn): ?>
              <div class="vf-captcha-box" data-vf-captcha-box>
                <input type="hidden" name="captcha_token" data-vf-captcha-token value="<?= View::e((string) ($captchaData['token'] ?? '')) ?>">
                <div class="vf-captcha-head">
                  <span data-vf-captcha-prompt><?= View::e((string) ($captchaData['prompt'] ?? 'Weryfikacja CAPTCHA')) ?></span>
                  <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-captcha-refresh title="Wygeneruj nową zagadkę CAPTCHA">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                    <span>Nowy kod</span>
                  </button>
                </div>
                <div class="vf-captcha-row">
                  <div class="vf-captcha-svg" data-vf-captcha-svg aria-label="Obrazek weryfikacyjny CAPTCHA">
                    <?= (string) ($captchaData['svg'] ?? '') ?>
                  </div>
                  <input
                    type="text"
                    name="captcha_answer"
                    class="vf-input vf-captcha-input"
                    placeholder="<?= ($captchaData['type'] ?? 'code') === 'code' ? 'Przepisz kod' : 'Wynik' ?>"
                    autocomplete="off"
                    spellcheck="false"
                    required
                  >
                </div>
              </div>
            <?php endif; ?>

            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-auth-submit vf-pressable">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
              <span>Utwórz konto</span>
            </button>
          </form>
        <?php endif; ?>
      </div>
    </section>
  </div>
</div>

<?php

declare(strict_types=1);

use VeloForum\Core\View;

$cfg      = $donationCfg ?? [];
$enabled  = !empty($cfg['enabled']);
$ready    = !empty($cfg['paypal_ready']);
$mode     = (string) ($cfg['paypal_mode'] ?? 'sandbox');
$currency = (string) ($cfg['currency'] ?? 'PLN');
$goal     = max(10.0, (float) ($cfg['monthly_goal'] ?? 500));
$minAmt   = max(1.0, (float) ($cfg['min_amount'] ?? 5));
$presets  = is_array($cfg['presets'] ?? null) && $cfg['presets'] !== [] ? $cfg['presets'] : [10, 25, 50, 100];
$repBonus = (int) ($cfg['rep_bonus'] ?? 15);
$repTiers = is_array($cfg['rep_tiers'] ?? null) ? $cfg['rep_tiers'] : [];
$allowAnon = !empty($cfg['allow_anonymous']);
$autoTopic = !empty($cfg['auto_topic']);
$desc     = (string) ($cfg['description'] ?? '');

$raised = (float) ($summary['raised'] ?? 0);
$countMonth = (int) ($summary['count'] ?? 0);
$pct = (int) min(100, round(($raised / $goal) * 100));
$defaultPreset = (float) ($presets[1] ?? $presets[0] ?? 25);
$isAdmin = !empty($currentUser) && (int) ($currentUser['is_admin'] ?? 0) === 1;
$siteBrand = (string) ($siteSettings['site_name'] ?? 'VeloForum');

$calcRepForAmount = static function (float $amt) use ($repTiers, $repBonus): int {
    if ($repTiers !== []) {
        $awarded = 0;
        foreach ($repTiers as $t) {
            if ($amt + 0.0001 >= (float) ($t['min_amount'] ?? 0)) {
                $awarded = (int) ($t['rep'] ?? 0);
            }
        }
        return $awarded;
    }
    return $repBonus;
};
$defaultRepBonus = $calcRepForAmount($defaultPreset);

$fmtMoney = static function (float $val, string $curr): string {
    $s = rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.');
    return $s . ' ' . $curr;
};
?>

<div class="vf-donations-page">
  <?php if (!$enabled): ?>
    <section class="vf-u-s317 vf-card vf-surface-card">
      <div class="vf-u-s318" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
      </div>
      <h1 class="vf-u-s319">Panel dotacji jest tymczasowo wyłączony</h1>
      <p class="vf-u-s320 vf-muted">Administrator może włączyć moduł dotacji i skonfigurować API PayPal w panelu ACP.</p>
      <?php if ($isAdmin): ?>
        <a href="/admin?tab=donations" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Skonfiguruj w ACP</a>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <!-- Hero Goal Banner -->
    <section class="vf-donations-hero vf-glow-card vf-hero-glow">
      <div class="vf-u-s321 vf-donations-hero-copy">
        <div class="vf-donations-kicker">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
          <span>Wsparcie społeczności · PayPal Orders v2 API</span>
          <span aria-hidden="true">·</span>
          <span class="vf-donations-mode"><?= $mode === 'live' ? 'Tryb produkcyjny (Live)' : 'Tryb Sandbox (Testowy)' ?></span>
        </div>
        <h1 class="vf-donations-title">Wesprzyj rozwój <?= View::e($siteBrand) ?></h1>
        <p class="vf-donations-desc"><?= View::e($desc) ?></p>
      </div>
      <div class="vf-donations-goal-box">
        <div class="vf-donations-goal-top">
          <span>Cel miesięczny</span>
          <strong><?= $pct ?>% celu</strong>
        </div>
        <div class="vf-donations-goal-value">
          <strong><?= View::e($fmtMoney($raised, $currency)) ?></strong>
          <span>/ <?= View::e($fmtMoney($goal, $currency)) ?></span>
        </div>
        <div class="vf-donations-progress" role="progressbar" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
          <div class="vf-donations-progress-bar" data-vf-style="width:<?= $pct ?>%;"></div>
        </div>
        <div class="vf-donations-goal-foot">
          <span><?= $countMonth ?> wpłat w ostatnich 30 dniach</span>
          <?php if ($isAdmin): ?>
            <a href="/admin?tab=donations">Ustawienia ACP →</a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <?php if (!empty($thanksDonation)): ?>
      <?php $thanksRepAward = $calcRepForAmount((float) ($thanksDonation['amount'] ?? 0)); ?>
      <div class="vf-u-s322 vf-alert vf-alert-success" role="status">
        <div>
          <strong>Dziękujemy za dotację <?= View::e($fmtMoney((float) $thanksDonation['amount'], (string) $thanksDonation['currency'])) ?>!</strong>
          <div class="vf-u-s323">
            Płatność PayPal (<code><?= View::e((string) $thanksDonation['paypal_order_id']) ?></code>) została potwierdzona.
            <?php if ($thanksRepAward > 0 && !empty($currentUser)): ?>
              Przyznano +<?= $thanksRepAward ?> pkt reputacji.
            <?php endif; ?>
          </div>
        </div>
        <?php if (!empty($thanksDonation['topic_id'])): ?>
          <a href="/topic/<?= (int) $thanksDonation['topic_id'] ?>-<?= View::e((string) ($thanksDonation['topic_slug'] ?? 'dotacja')) ?>" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
            Otwórz utworzony temat →
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!empty($cancelled)): ?>
      <div class="vf-alert vf-alert-warning" role="status">
        Płatność PayPal została anulowana. Żadne środki nie zostały pobrane.
      </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
      <div class="vf-alert vf-alert-danger" role="alert">
        <?= View::e((string) $errorMessage) ?>
      </div>
    <?php endif; ?>

    <div class="vf-donations-grid">
      <!-- Left: Donation Checkout Form -->
      <section class="vf-card vf-surface-card">
        <div class="vf-card-head vf-card-head-flex">
          <div class="vf-u-s324">
            <span class="vf-head-icon-title">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
            </span>
            <div>
              <strong>Wyślij dotację przez PayPal</strong>
              <div class="vf-u-s325 vf-muted">Bezpieczne przekierowanie na bramkę PayPal + weryfikacja po stronie serwera</div>
            </div>
          </div>
          <span class="vf-paypal-chip">PayPal API v2</span>
        </div>

        <form
          class="vf-donations-form"
          data-vf-paypal-form
          data-endpoint="/api/donations/paypal/create"
          data-currency="<?= View::e($currency) ?>"
          data-min-amount="<?= View::e((string) $minAmt) ?>"
          data-rep-fallback="<?= (int) $repBonus ?>"
          data-rep-tiers="<?= View::e((string) json_encode($repTiers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
        >
          <input type="hidden" name="_csrf" value="<?= View::e((string) ($csrf ?? '')) ?>">
          <input type="hidden" name="amount" value="<?= View::e((string) $defaultPreset) ?>" data-vf-paypal-amount-input>

          <?php if (!$ready): ?>
            <div class="vf-u-s14 vf-alert vf-alert-warning">
              <strong>Wymagana konfiguracja PayPal:</strong> Administrator musi uzupełnić <code>Client ID</code> oraz <code>Client Secret</code> w <a href="/admin?tab=donations">ACP → Dotacje i PayPal</a> (lub w pliku <code>.env</code>).
            </div>
          <?php endif; ?>

          <div class="vf-u-s14 vf-alert vf-alert-danger" data-vf-paypal-error hidden></div>

          <div>
            <label class="vf-label">Wybierz kwotę (<?= View::e($currency) ?>)</label>
            <div class="vf-donations-presets">
              <?php foreach ($presets as $pVal): ?>
                <?php
                  $pNum = (float) $pVal;
                  $pLabel = rtrim(rtrim(number_format($pNum, 2, '.', ''), '0'), '.');
                  $pRep = $calcRepForAmount($pNum);
                ?>
                <button
                  type="button"
                  class="vf-preset-btn vf-pressable<?= $pNum === (float) $defaultPreset ? ' is-active' : '' ?>"
                  data-vf-paypal-preset="<?= View::e((string) $pNum) ?>"
                >
                  <strong><?= View::e($pLabel) ?></strong>
                  <span><?= View::e($currency) ?></span>
                  <?php if ($repTiers !== [] && $pRep > 0): ?>
                    <small class="vf-preset-rep">+<?= $pRep ?> rep</small>
                  <?php endif; ?>
                </button>
              <?php endforeach; ?>
            </div>
          </div>

          <?php if ($repTiers !== []): ?>
            <div class="vf-don-tiers-bar" data-vf-don-tiers-bar>
              <span class="vf-don-tiers-label">Progi reputacji:</span>
              <div class="vf-don-tiers-list">
                <?php
                  $activeTierIdx = -1;
                  foreach ($repTiers as $tIdx => $tItem) {
                    if ($defaultPreset + 0.0001 >= (float) $tItem['min_amount']) {
                      $activeTierIdx = $tIdx;
                    }
                  }
                ?>
                <?php foreach ($repTiers as $tIdx => $tItem): ?>
                  <?php $tAmtLbl = rtrim(rtrim(number_format((float) $tItem['min_amount'], 2, '.', ''), '0'), '.'); ?>
                  <span
                    class="vf-don-tier-chip<?= $tIdx === $activeTierIdx ? ' is-active' : '' ?>"
                    data-vf-don-tier-chip
                    data-min="<?= View::e((string) $tItem['min_amount']) ?>"
                    data-rep="<?= (int) $tItem['rep'] ?>"
                  >
                    od <?= View::e($tAmtLbl) ?> <?= View::e($currency) ?> → <strong>+<?= (int) $tItem['rep'] ?> rep</strong>
                  </span>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <div class="vf-form-grid-2">
            <div>
              <label class="vf-label" for="vf-don-custom">Własna kwota (min. <?= View::e($fmtMoney($minAmt, $currency)) ?>)</label>
              <input id="vf-don-custom" type="number" step="0.01" min="<?= View::e((string) $minAmt) ?>" max="10000" class="vf-input" placeholder="np. <?= View::e((string) $defaultPreset) ?>" data-vf-paypal-custom>
            </div>
            <div>
              <label class="vf-label" for="vf-don-name">Wspierający</label>
              <?php if (!empty($currentUser)): ?>
                <div class="vf-u-s326 vf-input">
                  <span><?= View::e((string) $currentUser['username']) ?></span>
                  <strong class="vf-u-s327" data-vf-don-rep-badge<?= $defaultRepBonus <= 0 ? ' hidden' : '' ?>>+<?= $defaultRepBonus ?> rep</strong>
                </div>
              <?php else: ?>
                <input id="vf-don-name" type="text" name="donor_name" maxlength="50" class="vf-input" placeholder="Twój nick (opcjonalnie)">
              <?php endif; ?>
            </div>
          </div>

          <div>
            <label class="vf-label" for="vf-don-msg">Wiadomość do społeczności (opcjonalna)</label>
            <textarea id="vf-don-msg" name="message" rows="2" maxlength="240" class="vf-textarea" placeholder="np. Na rozwój forum i szybszy serwer!"></textarea>
          </div>

          <?php if ($allowAnon): ?>
            <label class="vf-check-row">
              <input type="checkbox" name="is_anonymous" value="1">
              <span>Ukryj mój nick publicznie (wyświetl jako „Anonimowy darczyńca”)</span>
            </label>
          <?php endif; ?>

          <?php if ($autoTopic && !empty($targetForum)): ?>
            <div class="vf-donations-topic-hint">
              Po potwierdzeniu płatności system automatycznie założy temat z podziękowaniem w dziale
              <strong><?= View::e((string) $targetForum['name']) ?></strong>.
            </div>
          <?php endif; ?>

          <div class="vf-donations-submit-row">
            <button type="submit" class="vf-paypal-btn vf-btn-glow vf-pressable" data-vf-paypal-submit <?= !$ready ? 'disabled' : '' ?>>
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
              <strong>PayPal</strong>
              <span>·</span>
              <span data-vf-paypal-btn-label>Wesprzyj kwotą <?= View::e($fmtMoney((float) $defaultPreset, $currency)) ?></span>
            </button>
          </div>
        </form>
      </section>

      <!-- Right: Top Supporters + Recent Donations -->
      <div class="vf-donations-side">
        <section class="vf-card vf-surface-card">
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>
              <strong>Top Wspierający</strong>
            </span>
            <span class="vf-u-s17 vf-muted">Łączne wsparcie</span>
          </div>
          <div class="vf-donations-list">
            <?php if (empty($topDonors)): ?>
              <div class="vf-u-s328 vf-muted">Zostań pierwszym wspierającym społeczność!</div>
            <?php else: ?>
              <?php foreach ($topDonors as $idx => $td): ?>
                <div class="vf-donor-row">
                  <div class="vf-donor-row-left">
                    <?php
                      $dRankTitle = match ($idx) {
                        0 => '1. miejsce (Złoto)',
                        1 => '2. miejsce (Srebro)',
                        2 => '3. miejsce (Brąz)',
                        default => 'Miejsce ' . ($idx + 1),
                      };
                    ?>
                    <span class="vf-donor-rank is-rank-<?= $idx + 1 ?><?= $idx === 0 ? ' vf-podium-sheen' : '' ?>" title="<?= $dRankTitle ?>" aria-label="<?= $dRankTitle ?>"><?php if ($idx === 0): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg><?php elseif ($idx === 1 || $idx === 2): ?><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg><?php else: ?>#<?= $idx + 1 ?><?php endif; ?></span>
                    <div>
                      <div class="vf-u-s329">
                        <?php if (!empty($td['member_id'])): ?>
                          <a href="/member/<?= (int) $td['member_id'] ?>-<?= View::e((string) ($td['member_slug'] ?? 'profil')) ?>">
                            <?= View::formatUsername((string) $td['display_name'], $td['group_color'] ?? null, $td['group_prefix'] ?? null, $td['group_suffix'] ?? null, null) ?>
                          </a>
                        <?php else: ?>
                          <?= View::e((string) $td['display_name']) ?>
                        <?php endif; ?>
                      </div>
                      <div class="vf-u-s74 vf-muted"><?= (int) $td['donations_count'] ?> wpłat</div>
                    </div>
                  </div>
                  <strong class="vf-donor-amt"><?= View::e($fmtMoney((float) $td['total_amount'], $currency)) ?></strong>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>

        <section class="vf-card vf-surface-card">
          <div class="vf-card-head vf-card-head-flex">
            <span class="vf-head-icon-title">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
              <strong>Ostatnie dotacje</strong>
            </span>
            <span class="vf-u-s17 vf-muted">Potwierdzone</span>
          </div>
          <div class="vf-donations-list">
            <?php if (empty($recentDonations)): ?>
              <div class="vf-u-s328 vf-muted">Brak zapisanych dotacji.</div>
            <?php else: ?>
              <?php foreach ($recentDonations as $don): ?>
                <?php
                  $isAnon = (int) ($don['is_anonymous'] ?? 0) === 1;
                  $when   = (int) ($don['completed_at'] ?? $don['created_at'] ?? 0);
                ?>
                <div class="vf-donation-wall-item">
                  <div class="vf-donation-wall-head">
                    <div class="vf-u-s329">
                      <?php if ($isAnon): ?>
                        <span class="vf-muted">Anonimowy darczyńca</span>
                      <?php elseif (!empty($don['member_id']) && !empty($don['member_username'])): ?>
                        <a href="/member/<?= (int) $don['member_id'] ?>-<?= View::e((string) ($don['member_slug'] ?? 'profil')) ?>">
                          <?= View::formatUsername((string) $don['member_username'], $don['group_color'] ?? null, $don['group_prefix'] ?? null, $don['group_suffix'] ?? null, null) ?>
                        </a>
                      <?php else: ?>
                        <?= View::e((string) $don['donor_name']) ?>
                      <?php endif; ?>
                    </div>
                    <span class="vf-donation-badge">+<?= View::e($fmtMoney((float) $don['amount'], (string) $don['currency'])) ?></span>
                  </div>
                  <?php if (!empty($don['message'])): ?>
                    <div class="vf-donation-wall-msg">„<?= View::e((string) $don['message']) ?>”</div>
                  <?php endif; ?>
                  <div class="vf-donation-wall-foot">
                    <span><?= $when > 0 ? View::e(View::formatRelativeTime($when)) : '' ?></span>
                    <?php if (!empty($don['topic_id'])): ?>
                      <a href="/topic/<?= (int) $don['topic_id'] ?>-<?= View::e((string) ($don['topic_slug'] ?? 'dotacja')) ?>">Zobacz temat →</a>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </section>
      </div>
    </div>
  <?php endif; ?>
</div>

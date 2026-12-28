<?php use VeloForum\Core\Csrf; use VeloForum\Core\View; use VeloForum\Repository\MessageRepository; use VeloForum\Service\HtmlSanitizer; ?>
<?php
  $composeMode = ($composeMode ?? 'dm') === 'group' ? 'group' : 'dm';
  $showCompose = isset($showCompose)
    ? (bool) $showCompose
    : (!empty($composeRecipient) || $composeMode === 'group' || (($_GET['new'] ?? '') === '1') || isset($_GET['compose']) || (($_GET['to'] ?? '') !== ''));
  $activeConvId = !empty($activeConversation) ? (int) $activeConversation['id'] : 0;
  $activeIsGroup = !empty($activeConversation['is_group']);
  $activeParticipants = is_array($activeConversation['participants'] ?? null) ? $activeConversation['participants'] : [];
  $peerLastReadAt = !empty($activeConversation['peer_last_read_at']) ? (int) $activeConversation['peer_last_read_at'] : 0;
  $threadList = is_array($threadMessages ?? null) ? array_values($threadMessages) : [];
  $msgReactionsMap = is_array($messageReactions ?? null) ? $messageReactions : [];
  $pinnedList = is_array($pinnedMessages ?? null) ? array_values($pinnedMessages) : [];
  $reactionEmojis = is_array($pmReactionEmojis ?? null) ? $pmReactionEmojis : MessageRepository::ALLOWED_REACTIONS;
  $lastMsgId = 0;
  foreach ($threadList as $tm) {
    if ((int) $tm['id'] > $lastMsgId) {
      $lastMsgId = (int) $tm['id'];
    }
  }
  $convTotal = count($conversations ?? []);
  $groupTotal = 0;
  $unreadTotal = 0;
  foreach ($conversations ?? [] as $cRow) {
    if (!empty($cRow['is_group'])) {
      $groupTotal++;
    }
    if (!empty($cRow['is_unread'])) {
      $unreadTotal++;
    }
  }
  $todayYmd = date('Y-m-d');
  $yesterdayYmd = date('Y-m-d', strtotime('-1 day'));
  $checkSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
  $checkCheckSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>';
  $smileSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>';
  $smilePlusSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11v1a10 10 0 1 1-9-10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/><path d="M16 5h6"/><path d="M19 2v6"/></svg>';
  $pinSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>';
  $leaveDoorSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>';
  $usersSvg = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
?>

<?php if (!empty($pmError)): ?>
  <div class="vf-u-s464 vf-alert-danger">
    <?= View::e((string) $pmError) ?>
  </div>
<?php endif; ?>
<?php if (!empty($pmSuccess)): ?>
  <div class="vf-u-s464 vf-alert-success">
    <?= View::e((string) $pmSuccess) ?>
  </div>
<?php endif; ?>

<section
  class="vf-pm-workspace vf-card vf-surface-card<?= !empty($mobileThreadOpen) ? ' is-thread-open' : '' ?>"
  data-vf-pm-root
  data-conv-id="<?= $activeConvId ?>"
  data-is-group="<?= $activeIsGroup ? '1' : '0' ?>"
  data-last-msg-id="<?= $lastMsgId ?>"
  data-peer-last-read-at="<?= $peerLastReadAt ?>"
  data-viewer-id="<?= (int) ($currentUser['id'] ?? 0) ?>"
  data-csrf="<?= View::e(Csrf::token()) ?>"
>
  <header class="vf-pm-top-bar">
    <div class="vf-pm-top-bar-left">
      <span class="vf-pm-top-ico" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
      </span>
      <div class="vf-pm-top-titles">
        <h1>Messenger</h1>
        <p class="vf-pm-top-sub">
          <span><?= $convTotal ?> rozmów</span>
          <?php if ($groupTotal > 0): ?>
            <span aria-hidden="true">·</span>
            <span><?= $groupTotal ?> <?= $groupTotal === 1 ? 'grupa' : 'grup' ?></span>
          <?php endif; ?>
          <span aria-hidden="true">·</span>
          <?php if ($unreadTotal > 0): ?>
            <span class="is-unread-accent"><?= $unreadTotal ?> nieprzeczytane</span>
          <?php else: ?>
            <span>Wszystko przeczytane</span>
          <?php endif; ?>
        </p>
      </div>
    </div>
    <div class="vf-pm-top-bar-actions">
      <a href="/messages/compose" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        <span>Nowa wiadomość</span>
      </a>
      <a href="/messages/compose?mode=group" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
        <?= $usersSvg ?>
        <span>Nowa grupa</span>
      </a>
      <a href="/" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable vf-hide-xs">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
        <span>Forum</span>
      </a>
    </div>
  </header>

  <div class="vf-pm-shell<?= !empty($mobileThreadOpen) ? ' is-thread-open' : '' ?>">
    <aside class="vf-pm-sidebar">
      <div class="vf-pm-sidebar-controls">
        <div class="vf-pm-search-wrap">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input type="search" class="vf-pm-search-input" data-vf-pm-search placeholder="Szukaj rozmowy, grupy lub nicku..." autocomplete="off">
        </div>
        <div class="vf-pm-filter-tabs" role="tablist" aria-label="Filtr konwersacji">
          <button type="button" class="vf-pm-filter-tab vf-pressable is-active" data-vf-pm-filter="all" role="tab" aria-selected="true">
            Wszystkie (<?= $convTotal ?>)
          </button>
          <button type="button" class="vf-pm-filter-tab vf-pressable" data-vf-pm-filter="groups" role="tab" aria-selected="false">
            Grupy (<span data-vf-pm-groups-tab-count><?= $groupTotal ?></span>)
          </button>
          <button type="button" class="vf-pm-filter-tab vf-pressable" data-vf-pm-filter="unread" role="tab" aria-selected="false">
            Nieprzecz. (<span data-vf-pm-unread-tab-count><?= $unreadTotal ?></span>)
          </button>
        </div>
      </div>

      <div class="vf-pm-conv-list" data-vf-pm-conv-list>
        <?php if (empty($conversations)): ?>
          <div class="vf-empty-state is-compact">
            <div class="vf-empty-ico" aria-hidden="true">
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            </div>
            <div class="vf-empty-title">Brak konwersacji</div>
            <p class="vf-empty-desc">Kliknij <strong>Nowa wiadomość</strong> lub <strong>Nowa grupa</strong>, aby rozpocząć czat.</p>
          </div>
        <?php else: ?>
          <?php foreach ($conversations as $conv): ?>
            <?php
              $cid = (int) $conv['id'];
              $isGroupConv = !empty($conv['is_group']);
              $pCount = (int) ($conv['participant_count'] ?? 2);
              $isActive = $cid === $activeConvId && !$showCompose;
              $isUnread = !empty($conv['is_unread']);
              $pName = (string) ($conv['peer_username'] ?? 'Użytkownik');
              $pInit = View::avatarInitial($pName);
              $pBg = View::avatarBgColor($conv['peer_color'] ?? null, $pName);
              $pAvStyle = View::avatarBgStyle($conv['peer_avatar'] ?? null, $conv['peer_color'] ?? null, $pName);
              $pOnline = $isGroupConv
                ? ((int) ($conv['online_count'] ?? 0) > 0)
                : View::isOnline($conv['peer_last_activity_at'] !== null ? (int) $conv['peer_last_activity_at'] : null);
              $partNames = [];
              if ($isGroupConv && is_array($conv['participants'] ?? null)) {
                foreach ($conv['participants'] as $gp) {
                  $partNames[] = (string) ($gp['username'] ?? '');
                }
              }
              $searchHay = mb_strtolower(($isGroupConv ? implode(' ', $partNames) : $pName) . ' ' . (string) ($conv['subject'] ?? '') . ' ' . (string) ($conv['last_snippet'] ?? ''));
            ?>
            <a
              href="/messages?c=<?= $cid ?>"
              class="vf-pm-conv-item<?= $isActive ? ' is-active' : '' ?><?= $isUnread ? ' is-unread' : '' ?><?= $isGroupConv ? ' is-group' : '' ?>"
              data-conv-item-id="<?= $cid ?>"
              data-search-text="<?= View::e($searchHay) ?>"
              data-is-unread="<?= $isUnread ? '1' : '0' ?>"
              data-is-group="<?= $isGroupConv ? '1' : '0' ?>"
            >
              <?php if ($isGroupConv): ?>
                <span class="vf-avatar vf-pm-conv-ava vf-pm-group-ava" aria-hidden="true">
                  <?= $usersSvg ?>
                  <?php if ($pOnline): ?>
                    <span class="vf-avatar-online" title="Ktoś z grupy jest online"></span>
                  <?php endif; ?>
                </span>
              <?php else: ?>
                <span class="vf-avatar vf-pm-conv-ava" data-vf-style="<?= $pAvStyle ?>" data-vf-avatar-color="<?= View::e($pBg) ?>">
                  <?php if (!empty($conv['peer_avatar'])): ?>
                    <img src="<?= View::e((string) $conv['peer_avatar']) ?>" alt="<?= View::e($pName) ?>" data-vf-initials="<?= View::e($pInit) ?>" loading="lazy">
                  <?php else: ?>
                    <?= View::e($pInit) ?>
                  <?php endif; ?>
                  <?php if ($pOnline): ?>
                    <span class="vf-avatar-online" title="Aktywny teraz"></span>
                  <?php endif; ?>
                </span>
              <?php endif; ?>
              <div class="vf-pm-conv-body">
                <div class="vf-pm-conv-row1">
                  <span class="vf-pm-peer-name">
                    <?php if ($isGroupConv): ?>
                      <span class="vf-pm-group-title"><?= View::e((string) $conv['subject']) ?></span>
                    <?php else: ?>
                      <?= View::formatUsername($pName, $conv['peer_color'] ?? null, $conv['peer_prefix'] ?? null, $conv['peer_suffix'] ?? null, $conv['peer_group'] ?? null) ?>
                    <?php endif; ?>
                  </span>
                  <span class="vf-pm-conv-time">
                    <?= View::e(View::formatRelativeTime((int) ($conv['last_message_at'] ?? 0))) ?>
                  </span>
                </div>
                <div class="vf-pm-subject">
                  <?php if ($isGroupConv): ?>
                    <span class="vf-pm-group-badge">Grupa · <?= $pCount ?> os.</span>
                  <?php else: ?>
                    <?= View::e((string) $conv['subject']) ?>
                  <?php endif; ?>
                </div>
                <div class="vf-pm-snippet"><?= View::e((string) ($conv['last_snippet'] ?? '')) ?></div>
              </div>
              <?php if ($isUnread): ?>
                <span class="vf-pm-unread-dot" title="Nieprzeczytana wiadomość"></span>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
          <div class="vf-muted vf-pm-filter-empty" data-vf-pm-filter-empty hidden>Brak pasujących rozmów.</div>
        <?php endif; ?>
      </div>
    </aside>

    <section class="vf-pm-chat">
      <?php if ($showCompose): ?>
        <div class="vf-pm-chat-head">
          <div class="vf-pm-head-left">
            <a href="/messages?list=1" class="vf-pm-back-icon-btn vf-pressable" aria-label="Powrót do listy rozmów">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            </a>
            <div class="vf-u-s1">
              <strong class="vf-pm-head-subject"><?= $composeMode === 'group' ? 'Utwórz nową grupę' : 'Nowa wiadomość prywatna' ?></strong>
              <div class="vf-pm-head-sub">
                <?= $composeMode === 'group'
                  ? 'Zaproś wybranych użytkowników i rozmawiajcie razem w jednym wątku.'
                  : 'Rozpocznij bezpośrednią rozmowę 1-na-1 z wybranym członkiem społeczności.' ?>
              </div>
            </div>
          </div>
          <a href="/messages?list=1" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Anuluj</a>
        </div>

        <div class="vf-pm-compose-mode-bar">
          <a href="/messages/compose" class="vf-pm-mode-tab<?= $composeMode === 'dm' ? ' is-active' : '' ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Wiadomość 1v1</span>
          </a>
          <a href="/messages/compose?mode=group" class="vf-pm-mode-tab<?= $composeMode === 'group' ? ' is-active' : '' ?>">
            <?= $usersSvg ?>
            <span>Nowa grupa</span>
          </a>
        </div>

        <form method="post" action="/messages/send" class="vf-pm-compose-form">
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <input type="hidden" name="is_group" value="<?= $composeMode === 'group' ? '1' : '0' ?>">

          <?php if ($composeMode === 'group'): ?>
            <div class="vf-pm-compose-field">
              <label>Nazwa grupy</label>
              <input type="text" name="subject" maxlength="140" class="vf-input" placeholder="Np. Ekipa CS2, Administracja, Turniej weekendowy..." required>
            </div>

            <div class="vf-pm-compose-field" data-vf-pm-group-picker data-exclude-id="<?= (int) ($currentUser['id'] ?? 0) ?>">
              <label>Uczestnicy grupy</label>
              <div class="vf-pm-group-chips" data-vf-pm-group-chips>
                <span class="vf-pm-group-chips-empty vf-muted" data-vf-pm-group-empty>Wyszukaj poniżej i dodaj użytkowników do grupy…</span>
              </div>
              <div class="vf-pm-group-search-box">
                <input type="text" class="vf-input" data-vf-pm-group-search placeholder="Wpisz nick użytkownika, aby dodać go do grupy..." autocomplete="off">
                <div class="vf-pm-group-suggestions" data-vf-pm-group-suggestions hidden></div>
              </div>
            </div>
          <?php else: ?>
            <div class="vf-pm-compose-field">
              <label>Odbiorca</label>
              <?= View::renderMemberPicker('recipient_id', [
                'text_input_name' => 'recipient_username',
                'required'        => true,
                'exclude_id'      => (int) ($currentUser['id'] ?? 0),
                'initial_value'   => !empty($composeRecipient) ? (string) (int) $composeRecipient['id'] : '',
                'initial_label'   => !empty($composeRecipient) ? (string) $composeRecipient['username'] : '',
                'placeholder'     => 'Wpisz pierwsze litery nicku odbiorcy…',
              ]) ?>
              <?php if (!empty($existingConvWithRecipient)): ?>
                <div class="vf-pm-existing-hint">
                  <span>Masz już rozmowę z tym użytkownikiem: <strong><?= View::e((string) ($existingConvWithRecipient['subject'] ?? 'Rozmowa')) ?></strong></span>
                  <a href="/messages?c=<?= (int) $existingConvWithRecipient['id'] ?>">Otwórz wątek →</a>
                </div>
              <?php endif; ?>
            </div>

            <div class="vf-pm-compose-field">
              <label>Temat rozmowy</label>
              <input type="text" name="subject" maxlength="180" class="vf-input" placeholder="Np. Pytanie dotyczące działu / serwera..." required>
            </div>
          <?php endif; ?>

          <div class="vf-u-s359 vf-pm-compose-field" data-vf-pm-emoji-wrap>
            <div class="vf-pm-compose-label-row">
              <label><?= $composeMode === 'group' ? 'Pierwsza wiadomość w grupie' : 'Treść wiadomości' ?></label>
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-pm-emoji-btn aria-label="Wstaw emoji lub własne emoji">
                <?= $smileSvg ?>
                <span>Emoji</span>
              </button>
            </div>
            <div class="vf-pm-emoji-popover" data-vf-pm-emoji-pop hidden></div>
            <textarea name="content" rows="5" class="vf-textarea" placeholder="<?= $composeMode === 'group' ? 'Napisz wiadomość powitalną do grupy...' : 'Napisz treść pierwszej wiadomości... (możesz użyć :shortcode: własnych emoji)' ?>" required data-vf-pm-emoji-target></textarea>
          </div>

          <div class="vf-pm-compose-actions">
            <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
              <span><?= $composeMode === 'group' ? 'Utwórz grupę i wyślij' : 'Wyślij wiadomość' ?></span>
            </button>
            <a href="/messages?list=1" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">Anuluj</a>
          </div>
        </form>

      <?php elseif (!empty($activeConversation)): ?>
        <?php
          $peerName = (string) ($activeConversation['peer_username'] ?? 'Użytkownik');
          $peerInit = View::avatarInitial($peerName);
          $peerColorHex = View::safeGroupColor($activeConversation['peer_color'] ?? null, '#64748b');
          $peerBg = View::avatarBgColor($activeConversation['peer_color'] ?? null, $peerName);
          $peerAvUrl = View::safeMediaUrl($activeConversation['peer_avatar'] ?? null);
          $peerAvStyle = View::avatarBgStyle($peerAvUrl, $activeConversation['peer_color'] ?? null, $peerName);
          $peerOnline = $activeIsGroup
            ? ((int) ($activeConversation['online_count'] ?? 0) > 0)
            : View::isOnline($activeConversation['peer_last_activity_at'] !== null ? (int) $activeConversation['peer_last_activity_at'] : null);
          $peerProfileUrl = !$activeIsGroup && !empty($activeConversation['peer_id'])
            ? '/member/' . (int) $activeConversation['peer_id'] . '-' . rawurlencode((string) ($activeConversation['peer_slug'] ?? 'profil'))
            : '';
          $activePartCount = count($activeParticipants);
          $activeOnlineCount = (int) ($activeConversation['online_count'] ?? 0);
        ?>
        <div class="vf-pm-chat-head">
          <div class="vf-pm-head-left">
            <a href="/messages?list=1" class="vf-pm-back-icon-btn vf-pressable" aria-label="Powrót do listy rozmów">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
            </a>
            <?php if ($activeIsGroup): ?>
              <span class="vf-avatar vf-pm-head-ava vf-pm-group-ava" aria-hidden="true">
                <?= $usersSvg ?>
                <?php if ($peerOnline): ?>
                  <span class="vf-avatar-online" title="Uczestnicy online"></span>
                <?php endif; ?>
              </span>
            <?php else: ?>
              <span class="vf-avatar vf-pm-head-ava" data-vf-style="<?= $peerAvStyle ?>" data-vf-avatar-color="<?= View::e($peerBg) ?>">
                <?php if ($peerAvUrl !== null): ?>
                  <img src="<?= View::e($peerAvUrl) ?>" alt="<?= View::e($peerName) ?>" data-vf-initials="<?= View::e($peerInit) ?>">
                <?php else: ?>
                  <?= View::e($peerInit) ?>
                <?php endif; ?>
                <?php if ($peerOnline): ?>
                  <span class="vf-avatar-online" title="Aktywny teraz"></span>
                <?php endif; ?>
              </span>
            <?php endif; ?>
            <div class="vf-pm-head-meta">
              <div class="vf-pm-head-subject"><?= View::e((string) $activeConversation['subject']) ?></div>
              <div class="vf-pm-head-sub">
                <?php if ($activeIsGroup): ?>
                  <span>Grupa · <?= $activePartCount ?> uczestników</span>
                  <?php if ($activeOnlineCount > 0): ?>
                    <span class="vf-pm-head-dot" aria-hidden="true">·</span>
                    <span class="vf-pm-group-online-txt"><?= $activeOnlineCount ?> online</span>
                  <?php endif; ?>
                <?php else: ?>
                  <?php if ($peerProfileUrl !== ''): ?>
                    <a href="<?= View::e($peerProfileUrl) ?>" class="vf-pm-head-peer-link">
                      <?= View::formatUsername($peerName, $activeConversation['peer_color'] ?? null, $activeConversation['peer_prefix'] ?? null, $activeConversation['peer_suffix'] ?? null, $activeConversation['peer_group'] ?? null) ?>
                    </a>
                  <?php else: ?>
                    <span class="vf-pm-head-peer-link">
                      <?= View::formatUsername($peerName, $activeConversation['peer_color'] ?? null, $activeConversation['peer_prefix'] ?? null, $activeConversation['peer_suffix'] ?? null, $activeConversation['peer_group'] ?? null) ?>
                    </span>
                  <?php endif; ?>
                  <?php if (!empty($activeConversation['peer_group'])): ?>
                    <span class="vf-pm-head-dot" aria-hidden="true">·</span>
                    <span class="vf-pm-head-group" data-vf-style="color:<?= View::e($peerColorHex) ?>;"><?= View::e((string) $activeConversation['peer_group']) ?></span>
                  <?php endif; ?>
                  <?php if (!$peerOnline): ?>
                    <span class="vf-pm-head-dot" aria-hidden="true">·</span>
                    <span class="vf-pm-status-text">
                      <?= View::e(View::presenceText($activeConversation['peer_last_activity_at'] !== null ? (int) $activeConversation['peer_last_activity_at'] : null)) ?>
                    </span>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>

          <div class="vf-pm-head-right">
            <?php if ($activeIsGroup): ?>
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-pm-group-panel-toggle aria-expanded="false">
                <?= $usersSvg ?>
                <span class="vf-hide-xs">Uczestnicy (<?= $activePartCount ?>)</span>
              </button>
            <?php elseif ($peerProfileUrl !== ''): ?>
              <a href="<?= View::e($peerProfileUrl) ?>" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable vf-hide-xs">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Profil</span>
              </a>
            <?php endif; ?>
            <form method="post" action="/messages/<?= $activeConvId ?>/leave" data-vf-confirm-delete class="vf-u-s14">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <button
                type="submit"
                class="vf-btn vf-btn-sm vf-btn-secondary vf-pm-del-btn vf-pm-leave-btn vf-pressable"
                data-confirm-label="Potwierdź?"
                data-tooltip="<?= $activeIsGroup ? 'Opuść grupę' : 'Opuść rozmowę' ?>"
                aria-label="<?= $activeIsGroup ? 'Opuść grupę' : 'Opuść rozmowę' ?>"
              >
                <?= $leaveDoorSvg ?>
                <span class="vf-hide-xs"><?= $activeIsGroup ? 'Opuść grupę' : 'Opuść rozmowę' ?></span>
              </button>
            </form>
          </div>
        </div>

        <?php if ($activeIsGroup): ?>
          <div class="vf-pm-group-drawer" data-vf-pm-group-panel hidden>
            <div class="vf-pm-group-members-list">
              <?php foreach ($activeParticipants as $gp): ?>
                <?php
                  $gpName = (string) ($gp['username'] ?? 'Użytkownik');
                  $gpInit = View::avatarInitial($gpName);
                  $gpAvUrl = View::safeMediaUrl($gp['avatar_url'] ?? null);
                  $gpAvStyle = View::avatarBgStyle($gpAvUrl, $gp['group_color'] ?? null, $gpName);
                  $gpUrl = '/member/' . (int) $gp['id'] . '-' . rawurlencode((string) ($gp['slug'] ?? 'profil'));
                ?>
                <a href="<?= View::e($gpUrl) ?>" class="vf-pm-group-member-chip">
                  <span class="vf-avatar vf-pm-group-member-ava" data-vf-style="<?= $gpAvStyle ?>">
                    <?php if ($gpAvUrl !== null): ?>
                      <img src="<?= View::e($gpAvUrl) ?>" alt="" data-vf-initials="<?= View::e($gpInit) ?>" loading="lazy">
                    <?php else: ?>
                      <?= View::e($gpInit) ?>
                    <?php endif; ?>
                    <?php if (!empty($gp['is_online'])): ?><span class="vf-avatar-online"></span><?php endif; ?>
                  </span>
                  <span><?= View::formatUsername($gpName, $gp['group_color'] ?? null, $gp['group_prefix'] ?? null, $gp['group_suffix'] ?? null, $gp['group_name'] ?? null) ?></span>
                </a>
              <?php endforeach; ?>
            </div>
            <form method="post" action="/messages/<?= $activeConvId ?>/add-member" class="vf-pm-group-add-form">
              <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
              <div class="vf-pm-group-add-picker">
                <?= View::renderMemberPicker('member_id', [
                  'text_input_name' => 'member_username',
                  'required'        => true,
                  'exclude_id'      => (int) ($currentUser['id'] ?? 0),
                  'placeholder'     => 'Dodaj kolejnego uczestnika do grupy…',
                ]) ?>
              </div>
              <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">Dodaj</button>
            </form>
            <div class="vf-pm-group-leave-row">
              <span class="vf-muted">Chcesz opuścić tę grupę? Nie będziesz już otrzymywać w niej wiadomości.</span>
              <form method="post" action="/messages/<?= $activeConvId ?>/leave" data-vf-confirm-delete class="vf-u-s14">
                <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
                <button type="submit" class="vf-btn vf-btn-sm vf-btn-secondary vf-pm-del-btn vf-pressable" data-confirm-label="Na pewno opuścić?">
                  <?= $leaveDoorSvg ?>
                  <span>Opuść grupę</span>
                </button>
              </form>
            </div>
          </div>
        <?php endif; ?>

        <?php $topPinned = $pinnedList[0] ?? null; ?>
        <div class="vf-pm-pinned-wrap" data-vf-pm-pinned-wrap<?= $topPinned === null ? ' hidden' : '' ?>>
          <div class="vf-pm-pinned-bar">
            <button type="button" class="vf-pm-pinned-main" data-vf-pm-pinned-jump="<?= $topPinned !== null ? (int) $topPinned['id'] : 0 ?>">
              <span class="vf-pm-pinned-ico" aria-hidden="true"><?= $pinSvg ?></span>
              <span class="vf-pm-pinned-copy">
                <span class="vf-pm-pinned-kicker" data-vf-pm-pinned-kicker>
                  <?= count($pinnedList) > 1 ? ('Przypięte wiadomości (' . count($pinnedList) . ')') : 'Przypięta wiadomość' ?>
                </span>
                <span class="vf-pm-pinned-preview" data-vf-pm-pinned-preview>
                  <?php if ($topPinned !== null): ?>
                    <strong><?= View::e((string) $topPinned['sender_name']) ?>:</strong> <?= View::e((string) $topPinned['snippet']) ?>
                  <?php endif; ?>
                </span>
              </span>
            </button>
            <div class="vf-pm-pinned-bar-actions">
              <button
                type="button"
                class="vf-pm-pinned-list-btn"
                data-vf-pm-pinned-expand
                aria-expanded="false"
                data-tooltip="Pokaż wszystkie przypięte"
              >
                <span data-vf-pm-pinned-count><?= count($pinnedList) ?></span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
              </button>
            </div>
          </div>
          <div class="vf-pm-pinned-drawer" data-vf-pm-pinned-drawer hidden>
            <?php foreach ($pinnedList as $pmItem): ?>
              <div class="vf-pm-pinned-item" data-pinned-item-id="<?= (int) $pmItem['id'] ?>">
                <button type="button" class="vf-pm-pinned-item-go" data-vf-pm-pinned-jump="<?= (int) $pmItem['id'] ?>">
                  <span class="vf-pm-pinned-item-head">
                    <strong><?= View::e((string) $pmItem['sender_name']) ?></strong>
                    <?php if (!empty($pmItem['pinned_by_name'])): ?>
                      <span class="vf-muted">· przypiął(a) <?= View::e((string) $pmItem['pinned_by_name']) ?></span>
                    <?php endif; ?>
                  </span>
                  <span class="vf-pm-pinned-item-txt"><?= View::e((string) $pmItem['snippet']) ?></span>
                </button>
                <button
                  type="button"
                  class="vf-pm-pinned-unpin-btn"
                  data-vf-pm-pin-toggle="<?= (int) $pmItem['id'] ?>"
                  data-tooltip="Odepnij wiadomość"
                  aria-label="Odepnij wiadomość"
                >×</button>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="vf-pm-thread-wrap">
          <div class="vf-pm-thread" data-vf-pm-thread>
            <?php
              $msgCount = count($threadList);
              $prevDayYmd = '';
              $myId = (int) ($currentUser['id'] ?? 0);
            ?>
            <?php for ($i = 0; $i < $msgCount; $i++): ?>
              <?php
                $msg = $threadList[$i];
                $prevMsg = $i > 0 ? $threadList[$i - 1] : null;
                $nextMsg = $i + 1 < $msgCount ? $threadList[$i + 1] : null;

                $msgId = (int) $msg['id'];
                $senderId = (int) ($msg['sender_id'] ?? 0);
                $isMine = $senderId === $myId;
                $sName = (string) ($msg['sender_name'] ?? 'Użytkownik');
                $sInit = View::avatarInitial($sName);
                $sBg = View::avatarBgColor($msg['sender_color'] ?? null, $sName);
                $sAvUrl = View::safeMediaUrl($msg['sender_avatar'] ?? null);
                $sAvStyle = View::avatarBgStyle($sAvUrl, $msg['sender_color'] ?? null, $sName);
                $sProfileUrl = $senderId > 0 ? '/member/' . $senderId . '-' . rawurlencode((string) ($msg['sender_slug'] ?? 'profil')) : '';

                $mTime = (int) ($msg['created_at'] ?? 0);
                $dayYmd = $mTime > 0 ? date('Y-m-d', $mTime) : '';
                $showDateSep = $dayYmd !== '' && $dayYmd !== $prevDayYmd;
                if ($showDateSep) {
                  $dayLabel = $dayYmd === $todayYmd ? 'Dzisiaj' : ($dayYmd === $yesterdayYmd ? 'Wczoraj' : date('d.m.Y', $mTime));
                }

                $prevSame = $prevMsg !== null
                  && !$showDateSep
                  && (int) ($prevMsg['sender_id'] ?? 0) === $senderId
                  && (int) ($prevMsg['created_at'] ?? 0) > 0
                  && ($mTime - (int) ($prevMsg['created_at'] ?? 0)) <= 300;

                $nextDayYmd = ($nextMsg !== null && (int) ($nextMsg['created_at'] ?? 0) > 0) ? date('Y-m-d', (int) $nextMsg['created_at']) : '';
                $nextSame = $nextMsg !== null
                  && $nextDayYmd === $dayYmd
                  && (int) ($nextMsg['sender_id'] ?? 0) === $senderId
                  && ((int) ($nextMsg['created_at'] ?? 0) - $mTime) <= 300;

                $isReadByPeer = $isMine && $peerLastReadAt > 0 && $peerLastReadAt >= $mTime;
                $isPinnedMsg = !empty($msg['pinned_at']);
                $msgReacts = $msgReactionsMap[$msgId] ?? [];
                $prevDayYmd = $dayYmd;
              ?>
              <?php if ($showDateSep): ?>
                <div class="vf-pm-date-sep" data-pm-day="<?= View::e($dayYmd) ?>"><span><?= View::e($dayLabel) ?></span></div>
              <?php endif; ?>
              <div
                class="vf-pm-msg-row<?= $isMine ? ' is-mine' : ' is-peer' ?><?= $prevSame ? ' is-grouped' : '' ?><?= $nextSame ? ' has-next-same' : '' ?><?= $msgReacts !== [] ? ' has-reactions' : '' ?><?= $isPinnedMsg ? ' is-pinned' : '' ?>"
                data-msg-id="<?= $msgId ?>"
                data-sender-id="<?= $senderId ?>"
                data-msg-created-at="<?= $mTime ?>"
              >
                <?php if (!$isMine): ?>
                  <div class="vf-pm-msg-ava-col">
                    <?php if (!$nextSame): ?>
                      <?php if ($sProfileUrl !== ''): ?>
                        <a href="<?= View::e($sProfileUrl) ?>" class="vf-avatar vf-pm-msg-ava" data-vf-style="<?= $sAvStyle ?>" data-vf-avatar-color="<?= View::e($sBg) ?>" title="<?= View::e($sName) ?>">
                          <?php if ($sAvUrl !== null): ?>
                            <img src="<?= View::e($sAvUrl) ?>" alt="<?= View::e($sName) ?>" data-vf-initials="<?= View::e($sInit) ?>" loading="lazy">
                          <?php else: ?>
                            <?= View::e($sInit) ?>
                          <?php endif; ?>
                        </a>
                      <?php else: ?>
                        <span class="vf-avatar vf-pm-msg-ava" data-vf-style="<?= $sAvStyle ?>" data-vf-avatar-color="<?= View::e($sBg) ?>">
                          <?php if ($sAvUrl !== null): ?>
                            <img src="<?= View::e($sAvUrl) ?>" alt="<?= View::e($sName) ?>" data-vf-initials="<?= View::e($sInit) ?>" loading="lazy">
                          <?php else: ?>
                            <?= View::e($sInit) ?>
                          <?php endif; ?>
                        </span>
                      <?php endif; ?>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>

                <div class="vf-pm-msg-cluster">
                  <div class="vf-pm-bubble-wrap">
                    <div class="vf-pm-bubble-row">
                      <div class="vf-pm-bubble<?= $isMine ? ' is-mine' : ' is-peer' ?><?= $prevSame ? ' is-grouped-prev' : '' ?><?= $nextSame ? ' is-grouped-next' : '' ?>">
                        <div class="vf-pm-pinned-tag" data-vf-pm-pinned-tag<?= $isPinnedMsg ? '' : ' hidden' ?>>
                          <?= $pinSvg ?>
                          <span>Przypięto</span>
                        </div>
                        <?php if (!$isMine && !$prevSame): ?>
                          <div class="vf-pm-bubble-sender-line">
                            <?= View::formatUsername($sName, $msg['sender_color'] ?? null, $msg['sender_prefix'] ?? null, $msg['sender_suffix'] ?? null, $msg['sender_group'] ?? null) ?>
                          </div>
                        <?php endif; ?>
                        <div class="vf-pm-bubble-body"><?= View::renderCustomEmojis(HtmlSanitizer::formatMessengerHtml((string) ($msg['content_html'] ?? '')), $customEmojis ?? []) ?></div>
                        <div class="vf-pm-bubble-foot">
                          <span class="vf-pm-bubble-time" title="<?= $mTime > 0 ? date('d.m.Y H:i:s', $mTime) : '' ?>"><?= $mTime > 0 ? date('H:i', $mTime) : '' ?></span>
                          <?php if ($isMine): ?>
                            <span class="vf-pm-receipt<?= $isReadByPeer ? ' is-read' : '' ?>" data-vf-pm-receipt title="<?= $isReadByPeer ? 'Przeczytano' : 'Wysłano' ?>">
                              <?= $isReadByPeer ? $checkCheckSvg : $checkSvg ?>
                            </span>
                          <?php endif; ?>
                        </div>
                      </div>
                      <div class="vf-pm-msg-actions">
                        <?php if (!$isMine): ?>
                          <button
                            type="button"
                            class="vf-chat-react-plus vf-pm-react-plus"
                            data-vf-pm-react-open="<?= $msgId ?>"
                            aria-haspopup="true"
                            aria-expanded="false"
                            aria-label="Dodaj lub zmień reakcję"
                          ><?= $smilePlusSvg ?></button>
                        <?php endif; ?>
                        <button
                          type="button"
                          class="vf-chat-react-plus vf-pm-pin-btn<?= $isPinnedMsg ? ' is-active' : '' ?>"
                          data-vf-pm-pin-toggle="<?= $msgId ?>"
                          data-tooltip="<?= $isPinnedMsg ? 'Odepnij wiadomość' : 'Przypnij wiadomość' ?>"
                          aria-label="<?= $isPinnedMsg ? 'Odepnij wiadomość' : 'Przypnij wiadomość' ?>"
                          aria-pressed="<?= $isPinnedMsg ? 'true' : 'false' ?>"
                        ><?= $pinSvg ?></button>
                      </div>
                    </div>

                    <div class="vf-chat-reactions vf-pm-reactions" data-vf-pm-rx-bar data-msg-id="<?= $msgId ?>"<?= $msgReacts === [] ? ' hidden' : '' ?>>
                      <?php foreach ($msgReacts as $rx): ?>
                        <?php
                          $rxCode = (string) ($rx['code'] ?? $rx['emoji'] ?? 'like');
                          $rxLabel = (string) ($rx['label'] ?? $rxCode);
                          $rxCount = (int) ($rx['count'] ?? 1);
                          $rxMine = !$isMine && (!empty($rx['mine']) || !empty($rx['reacted']));
                          $rxColorHex = (string) ($rx['color_hex'] ?? View::reactionColorHex($rx));
                          $rxUsers = is_array($rx['users'] ?? null) ? implode(', ', $rx['users']) : '';
                          $rxTitle = $rxUsers !== ''
                            ? ($rxLabel . ': ' . $rxUsers)
                            : ($isMine ? ($rxLabel . ' — reakcja na Twoją wiadomość') : ($rxLabel . ' — kliknij, aby dodać lub cofnąć reakcję'));
                        ?>
                        <button
                          type="button"
                          class="vf-chat-react-chip vf-pm-rx-chip<?= $rxMine ? ' is-mine' : '' ?><?= $isMine ? ' is-readonly' : '' ?>"
                          data-vf-pm-rx-chip
                          data-msg-id="<?= $msgId ?>"
                          data-code="<?= View::e($rxCode) ?>"
                          data-vf-style="--vf-react-color:<?= View::e($rxColorHex) ?>;"
                          data-tooltip="<?= View::e($rxTitle) ?>"<?= $isMine ? ' disabled aria-disabled="true"' : '' ?>
                        >
                          <span class="vf-chat-react-ico"><?= !empty($rx['icon_html']) ? (string) $rx['icon_html'] : View::renderReactionIcon($rx, 14) ?></span>
                          <span><?= $rxCount ?></span>
                        </button>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>
              </div>
            <?php endfor; ?>
          </div>

          <button type="button" class="vf-pm-scroll-bottom" data-vf-pm-scroll-bottom hidden aria-label="Przewiń do najnowszych wiadomości">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="m19 12-7 7-7-7"/></svg>
            <span>Najnowsze</span>
          </button>
        </div>

        <form method="post" action="/messages/<?= $activeConvId ?>/reply" class="vf-pm-reply-bar" data-vf-pm-reply-form data-vf-pm-emoji-wrap>
          <input type="hidden" name="_csrf" value="<?= View::e(Csrf::token()) ?>">
          <div class="vf-pm-emoji-popover is-above" data-vf-pm-emoji-pop hidden></div>
          <button type="button" class="vf-pm-emoji-btn vf-pressable" data-vf-pm-emoji-btn data-tooltip="Wstaw emoji / własne emoji" aria-label="Wstaw emoji">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>
          </button>
          <textarea name="content" rows="1" class="vf-pm-reply-input" placeholder="Napisz wiadomość… (Enter wysyła, Shift+Enter nowa linia)" required data-vf-pm-reply-input data-vf-pm-emoji-target></textarea>
          <button type="submit" class="vf-btn vf-btn-sm vf-btn-glow vf-pm-send-btn vf-pressable">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
            <span class="vf-hide-xs">Wyślij</span>
          </button>
        </form>

      <?php else: ?>
        <div class="vf-pm-empty">
          <div class="vf-pm-empty-ico" aria-hidden="true">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          </div>
          <div class="vf-pm-empty-title">Twoja skrzynka Messenger</div>
          <p class="vf-pm-empty-desc">Wybierz rozmowę z listy po lewej stronie, napisz wiadomość 1v1 lub utwórz nową grupę ze znajomymi.</p>
          <div class="vf-pm-empty-actions">
            <a href="/messages/compose" class="vf-btn vf-btn-sm vf-btn-glow vf-pressable">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
              <span>Nowa wiadomość</span>
            </a>
            <a href="/messages/compose?mode=group" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable">
              <?= $usersSvg ?>
              <span>Utwórz grupę</span>
            </a>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </div>
</section>

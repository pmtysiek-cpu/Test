(() => {
  const initVeloForumApp = () => {
  if (typeof window.__vfApplyDynStyles === 'function') {
    window.__vfApplyDynStyles(document);
  }
  const VF_BASE = (document.querySelector('meta[name="vf-base"]')?.getAttribute('content') || '').replace(/\/+$/, '');
  const vfUrl = (path) => {
    if (!path || !path.startsWith('/') || path.startsWith('//')) return path;
    if (VF_BASE && (path === VF_BASE || path.startsWith(VF_BASE + '/'))) return path;
    return VF_BASE + path;
  };
  const isHoverPointer = () => typeof window.matchMedia === 'function' && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  const vfReactionColorHex = (def) => {
    if (def && typeof def.color_hex === 'string' && /^#[0-9a-fA-F]{3,6}$/.test(def.color_hex.trim())) {
      return def.color_hex.trim();
    }
    const defsPool = Array.isArray(window.__VF_REACTION_DEFS__) ? window.__VF_REACTION_DEFS__ : [];
    if (def && defsPool.length > 0) {
      const targetId = Number(def.reaction_id || def.id || 0);
      const targetCode = String(def.code || '').trim().toLowerCase();
      const targetEmoji = String(def.emoji || '').trim();
      const matched = defsPool.find((d) => {
        if (!d) return false;
        if (targetId > 0 && Number(d.id || 0) === targetId) return true;
        if (targetCode !== '' && String(d.code || '').trim().toLowerCase() === targetCode) return true;
        if (targetEmoji !== '' && String(d.emoji || '').trim() === targetEmoji) return true;
        return false;
      });
      if (matched && typeof matched.color_hex === 'string' && /^#[0-9a-fA-F]{3,6}$/.test(matched.color_hex.trim())) {
        return matched.color_hex.trim();
      }
    }
    const code = String(def?.code || '').trim().toLowerCase();
    const emoji = String(def?.emoji || '').trim();
    const label = String(def?.label || '').trim().toLowerCase();
    if (code.includes('love') || code.includes('heart') || /[❤♥😍🥰]/.test(emoji) || label.includes('uwielb') || label.includes('serc')) return '#e11d48';
    if (code.includes('fire') || code.includes('hot') || emoji.includes('🔥') || label.includes('ogie')) return '#ea580c';
    if (code.includes('haha') || code.includes('laugh') || code.includes('funny') || /[😂🤣😆]/.test(emoji) || label.includes('śmiesz') || label.includes('haha')) return '#f59e0b';
    if (code.includes('thank') || code.includes('dzienk') || code.includes('dzięk') || /[🙏💚✅]/.test(emoji) || label.includes('dzięk')) return '#10b981';
    if (code.includes('help') || code.includes('star') || code.includes('trophy') || /[⭐🌟🏆]/.test(emoji) || label.includes('pomoc')) return '#eab308';
    if (code.includes('insight') || code.includes('idea') || code.includes('brain') || /[💡🧠✨]/.test(emoji) || label.includes('ciekaw') || label.includes('mądr')) return '#8b5cf6';
    if (code.includes('sad') || code.includes('cry') || /[😢😭😔]/.test(emoji) || label.includes('smut')) return '#0284c7';
    if (code.includes('wow') || code.includes('shock') || /[😮🤯😲]/.test(emoji) || label.includes('wow')) return '#06b6d4';
    if (code.includes('angry') || code.includes('mad') || code.includes('dislike') || /[😡🤬👎]/.test(emoji) || label.includes('złoś') || label.includes('nie lub')) return '#dc2626';
    if (code.includes('like') || code.includes('thumb') || /[👍💙]/.test(emoji) || label.includes('lubi')) return '#2563eb';
    const palette = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#e11d48', '#0ea5e9', '#ea580c', '#14b8a6'];
    const seed = code || emoji || label || 'like';
    const bytes = typeof TextEncoder !== 'undefined'
      ? new TextEncoder().encode(seed)
      : Array.from(unescape(encodeURIComponent(seed)), (ch) => ch.charCodeAt(0));
    let hash = 0;
    for (let i = 0; i < bytes.length; i += 1) {
      hash = (Math.imul(hash, 31) + bytes[i]) & 0x7fffffff;
    }
    return palette[hash % palette.length];
  };
  const VF_MODAL_OPEN_SEL = '.vf-quick-modal:not([hidden]), .vf-modal-backdrop:not([hidden]), .vf-chat-mod-modal:not([hidden]), .vf-readers-modal:not([hidden]), .vf-lightbox:not([hidden]), .vf-mobile-sheet-backdrop:not([hidden]), .vf-floating-react-backdrop:not([hidden])';
  const VF_MODAL_DIALOG_DEFAULT_SEL = '.vf-quick-dialog, .vf-modal, .vf-modal-card, .vf-chat-mod-dialog, .vf-readers-dialog, [data-vf-lightbox-img]';
  const vfSyncModalBodyLock = () => {
    const hasOpen = !!document.querySelector(VF_MODAL_OPEN_SEL);
    document.documentElement.classList.toggle('vf-modal-open', hasOpen);
    document.body.classList.toggle('vf-modal-open', hasOpen);
  };
  const vfResolveModalDialogs = (modalEl, dialogSelector) => {
    const found = [];
    if (dialogSelector) {
      modalEl.querySelectorAll(dialogSelector).forEach((el) => found.push(el));
    }
    modalEl.querySelectorAll(VF_MODAL_DIALOG_DEFAULT_SEL).forEach((el) => {
      if (!found.includes(el)) found.push(el);
    });
    return found;
  };
  const vfAnimateShowModal = (modalEl, dialogSelector) => {
    if (!modalEl) return;
    if (modalEl._vfHideTimer) {
      clearTimeout(modalEl._vfHideTimer);
      modalEl._vfHideTimer = null;
    }
    if (modalEl.parentNode !== document.body) {
      document.body.appendChild(modalEl);
    }
    const dialogs = vfResolveModalDialogs(modalEl, dialogSelector);
    modalEl.classList.remove('hidden', 'opacity-0', 'vf-is-closing');
    dialogs.forEach((d) => d.classList.remove('hidden', 'opacity-0', 'scale-95'));
    modalEl.hidden = false;
    modalEl.scrollTop = 0;
    vfSyncModalBodyLock();
  };
  const vfAnimateHideModal = (modalEl, dialogSelector) => {
    if (!modalEl || modalEl.hidden) {
      vfSyncModalBodyLock();
      return;
    }
    const dialogs = vfResolveModalDialogs(modalEl, dialogSelector);
    modalEl.classList.add('vf-is-closing');
    if (modalEl._vfHideTimer) clearTimeout(modalEl._vfHideTimer);
    modalEl._vfHideTimer = setTimeout(() => {
      modalEl.hidden = true;
      modalEl.classList.remove('vf-is-closing', 'opacity-0');
      dialogs.forEach((d) => d.classList.remove('opacity-0', 'scale-95'));
      modalEl._vfHideTimer = null;
      vfSyncModalBodyLock();
    }, 150);
  };
  const vfAnimateShowPopover = (popEl) => {
    if (!popEl) return;
    if (popEl._vfHideTimer) {
      clearTimeout(popEl._vfHideTimer);
      popEl._vfHideTimer = null;
    }
    popEl.style.display = '';
    popEl.classList.remove('hidden', 'opacity-0', 'scale-95');
    popEl.hidden = false;
  };
  const vfAnimateHidePopover = (popEl) => {
    if (!popEl) return;
    if (popEl._vfHideTimer) {
      clearTimeout(popEl._vfHideTimer);
      popEl._vfHideTimer = null;
    }
    popEl.hidden = true;
    popEl.classList.remove('opacity-0', 'scale-95');
    popEl.style.display = '';
  };
  const VF_AVATAR_PALETTE = [
    '#2563eb', '#059669', '#7c3aed', '#d97706',
    '#e11d48', '#0891b2', '#4f46e5', '#0d9488',
    '#db2777', '#ea580c', '#0284c7', '#65a30d',
  ];
  const vfAvatarInitial = (name) => {
    const t = String(name || '').trim();
    return t ? t.slice(0, 1).toUpperCase() : '?';
  };
  const vfAvatarColor = (groupColor, name) => {
    const clean = String(groupColor || '').trim();
    if (/^#[0-9a-fA-F]{3,8}$/.test(clean)) return clean;
    const s = String(name || '').trim().toLowerCase();
    if (s) {
      let h = 5381;
      for (const ch of s) {
        const cp = ch.codePointAt(0) || 0;
        h = ((h * 31) + cp) % 1000000007;
      }
      return VF_AVATAR_PALETTE[h % VF_AVATAR_PALETTE.length];
    }
    return VF_AVATAR_PALETTE[0];
  };
  const vfAvatarBgStyle = (avatarUrl, groupColor, name) => {
    if (String(avatarUrl || '').trim()) return '';
    return `background:${vfAvatarColor(groupColor, name)};color:#ffffff;border-color:transparent;`;
  };
  const vfHexToRgb = (hex, fallback = '37, 99, 235') => {
    let clean = String(hex || '').trim().replace(/^#/, '');
    if (clean.length === 3 && /^[0-9a-fA-F]{3}$/.test(clean)) {
      clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
    }
    if (clean.length >= 6 && /^[0-9a-fA-F]{6}/.test(clean)) {
      const r = parseInt(clean.slice(0, 2), 16);
      const g = parseInt(clean.slice(2, 4), 16);
      const b = parseInt(clean.slice(4, 6), 16);
      return `${r}, ${g}, ${b}`;
    }
    return fallback;
  };
  const customEmojisList = Array.isArray(window.__VF_CUSTOM_EMOJIS__) ? window.__VF_CUSTOM_EMOJIS__ : [];
  const customEmojiMap = new Map(
    customEmojisList
      .filter((c) => c && typeof c.code === 'string' && typeof c.url === 'string')
      .map((c) => [c.code.toLowerCase(), c])
  );
  let reactionDefsList = Array.isArray(window.__VF_REACTION_DEFS__) && window.__VF_REACTION_DEFS__.length > 0
    ? window.__VF_REACTION_DEFS__.slice()
    : [
        { code: 'like', label: 'Lubię to', points: 1, emoji: '👍', icon_url: '', icon_html: '👍', color_hex: '#2563eb' },
        { code: 'thanks', label: 'Dziękuję', points: 2, emoji: '❤️', icon_url: '', icon_html: '❤️', color_hex: '#e11d48' },
        { code: 'helpful', label: 'Pomocne', points: 3, emoji: '🙌', icon_url: '', icon_html: '🙌', color_hex: '#eab308' },
        { code: 'insightful', label: 'Wnikliwe', points: 2, emoji: '💡', icon_url: '', icon_html: '💡', color_hex: '#8b5cf6' },
      ];
  const syncReactionDefs = (nextDefs) => {
    if (!Array.isArray(nextDefs) || nextDefs.length === 0) return;
    reactionDefsList = nextDefs.slice();
    window.__VF_REACTION_DEFS__ = reactionDefsList;
  };
  const resolveReactionDef = (codeOrEmoji) => {
    const raw = String(codeOrEmoji || '').trim();
    const low = raw.toLowerCase();
    return reactionDefsList.find((d) => String(d.code || '').toLowerCase() === low || String(d.emoji || '').trim() === raw) || null;
  };
  const renderChatEmojiChipIcon = (rawOrItem) => {
    if (rawOrItem && typeof rawOrItem === 'object') {
      if (rawOrItem.icon_html) return String(rawOrItem.icon_html);
      const def = resolveReactionDef(rawOrItem.code || rawOrItem.emoji);
      if (def) {
        return def.icon_html || renderReactionGlyphHtml(def.icon_url, def.emoji, def.label, 16);
      }
      rawOrItem = rawOrItem.emoji || rawOrItem.code || '';
    }
    const str = String(rawOrItem || '');
    const def = resolveReactionDef(str);
    if (def) {
      return def.icon_html || renderReactionGlyphHtml(def.icon_url, def.emoji, def.label, 16);
    }
    const m = str.match(/^:([a-z0-9_]{2,32}):$/i);
    if (m) {
      const ce = customEmojiMap.get(m[1].toLowerCase());
      if (ce && ce.url) {
        return `<img src="${esc(ce.url)}" alt="${esc(str)}" class="vf-custom-emoji vf-custom-emoji-sm" loading="lazy">`;
      }
    }
    return esc(str);
  };
  const renderReactionGlyphHtml = (iconUrl, emojiText, label, size = 18) => {
    const cleanUrl = String(iconUrl || '').trim();
    if (cleanUrl && (/^https?:\/\//i.test(cleanUrl) || (cleanUrl.startsWith('/') && !cleanUrl.startsWith('//')))) {
      return `<img src="${esc(cleanUrl)}" alt="${esc(label || 'Reakcja')}" class="vf-reaction-icon-img" style="width:${size}px;height:${size}px;" loading="lazy">`;
    }
    return esc(emojiText || '👍');
  };

  // Natychmiastowy pasek postępu ładowania przy przejściach i wysyłaniu formularzy
  const navLoader = document.querySelector('[data-vf-nav-loader]');
  const startNavLoader = () => {
    if (!navLoader) return;
    navLoader.classList.add('is-loading');
  };
  const stopNavLoader = () => {
    if (!navLoader) return;
    navLoader.classList.remove('is-loading');
  };
  window.addEventListener('pageshow', stopNavLoader);
  document.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    const anchor = e.target?.closest?.('a[href]');
    if (!anchor) return;
    if (anchor.hasAttribute('data-vf-tab-target') || anchor.hasAttribute('data-vf-tab-jump')) return;
    if (anchor.target && anchor.target !== '_self') return;
    if (anchor.hasAttribute('download')) return;
    const href = anchor.getAttribute('href') || '';
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:')) return;
    try {
      const targetUrl = new URL(anchor.href, window.location.origin);
      if (targetUrl.origin !== window.location.origin) return;
      if (targetUrl.pathname + targetUrl.search === window.location.pathname + window.location.search && targetUrl.hash) return;
      startNavLoader();
    } catch {}
  });
  document.addEventListener('submit', (e) => {
    if (e.defaultPrevented) return;
    const f = e.target;
    if (!f || f.hasAttribute('data-vf-react-form') || f.hasAttribute('data-vf-pm-reply-form') || f.hasAttribute('data-vf-claim-challenge')) return;
    startNavLoader();
  });

  // Graceful fallback dla uszkodzonych avatarów na 1-literowy kolorowy avatar (spójny kolor)
  document.addEventListener(
    'error',
    (e) => {
      const target = e.target;
      if (!(target instanceof HTMLImageElement)) return;
      const initials = target.getAttribute('data-vf-initials');
      if (!initials || !target.parentElement) return;
      const parent = target.parentElement;
      const letter = vfAvatarInitial(initials);
      const colorHint = (target.getAttribute('data-vf-avatar-color') || parent.getAttribute('data-vf-avatar-color') || '').trim();
      const nameHint = (target.getAttribute('alt') || parent.getAttribute('title') || parent.getAttribute('aria-label') || '').trim();
      const bgColor = /^#[0-9a-fA-F]{3,8}$/.test(colorHint)
        ? colorHint
        : vfAvatarColor('', nameHint || letter);
      parent.style.background = bgColor;
      parent.style.color = '#ffffff';
      parent.style.borderColor = 'transparent';
      const fallback = document.createTextNode(letter);
      target.replaceWith(fallback);
    },
    true
  );

  // Przełącznik motywu jasny / ciemny (delegowany, synchronizacja data-theme + klasa Tailwind .dark)
  const moonSvg = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>';
  const sunSvg = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>';
  const syncThemeState = (isDark) => {
    document.documentElement.classList.toggle('dark', isDark);
    document.documentElement.style.colorScheme = isDark ? 'dark' : 'light';
    if (isDark) {
      document.documentElement.setAttribute('data-theme', 'dark');
    } else {
      document.documentElement.removeAttribute('data-theme');
    }
    const tcMeta = document.getElementById('vf-theme-color-meta');
    if (tcMeta) tcMeta.setAttribute('content', isDark ? '#0B0E13' : '#FFFFFF');
  };
  const applyThemeIcon = () => {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark' || document.documentElement.classList.contains('dark');
    syncThemeState(isDark);
    document.querySelectorAll('[data-vf-theme-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      if (btn.classList.contains('vf-mobile-sheet-action')) {
        btn.textContent = isDark ? 'Tryb jasny' : 'Tryb ciemny';
      } else {
        btn.innerHTML = isDark ? sunSvg : moonSvg;
      }
    });
  };
  applyThemeIcon();
  document.addEventListener('click', (e) => {
    const btn = e.target?.closest?.('[data-vf-theme-toggle]');
    if (!btn) return;
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark' || document.documentElement.classList.contains('dark');
    const nextDark = !isDark;
    syncThemeState(nextDark);
    try { localStorage.setItem('vf-theme', nextDark ? 'dark' : 'light'); } catch {}
    applyThemeIcon();
  });

  // Wyczyść ewentualne starsze ustawienie gęstości czytania
  document.documentElement.removeAttribute('data-vf-density');
  try { localStorage.removeItem('vf-density'); } catch {}

  // Mobilne menu nawigacji (hamburger) + wysuwana szuflada "Więcej" z dolnego paska
  const mobileToggle = document.querySelector('[data-vf-mobile-toggle]');
  const mainNav = document.querySelector('[data-vf-nav]');
  const sheetBackdrop = document.querySelector('[data-vf-mobile-sheet-backdrop]');
  const sheetToggles = document.querySelectorAll('[data-vf-mobile-sheet-toggle]');
  const sheetClosers = document.querySelectorAll('[data-vf-mobile-sheet-close]');
  const closeMainNav = () => {
    if (!mainNav) return;
    mainNav.classList.remove('is-open');
    mobileToggle?.setAttribute('aria-expanded', 'false');
  };
  const closeMobileSheet = () => {
    if (!sheetBackdrop) return;
    sheetBackdrop.hidden = true;
    sheetToggles.forEach((btn) => btn.setAttribute('aria-expanded', 'false'));
    vfSyncModalBodyLock();
  };
  if (mobileToggle && mainNav) {
    mobileToggle.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = !mainNav.classList.contains('is-open');
      if (willOpen) {
        closeMobileSheet();
        document.querySelectorAll('[data-vf-user-menu-popover], [data-vf-notif-popover], [data-vf-recent-popover]').forEach((p) => {
          p.hidden = true;
        });
      }
      mainNav.classList.toggle('is-open', willOpen);
      mobileToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    });
    document.addEventListener('click', (e) => {
      if (!mainNav.contains(e.target) && !mobileToggle.contains(e.target)) {
        closeMainNav();
      }
    });
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && mainNav.classList.contains('is-open')) closeMainNav();
    });
    window.addEventListener('resize', () => {
      if (window.innerWidth > 768 && mainNav.classList.contains('is-open')) closeMainNav();
    }, { passive: true });
  }

  if (sheetBackdrop) {
    sheetToggles.forEach((btn) => {
      btn.addEventListener('click', () => {
        const willOpen = sheetBackdrop.hidden;
        if (willOpen) {
          closeMainNav();
          document.querySelectorAll('[data-vf-user-menu-popover], [data-vf-notif-popover], [data-vf-recent-popover]').forEach((p) => {
            p.hidden = true;
          });
          if (sheetBackdrop.parentNode !== document.body) {
            document.body.appendChild(sheetBackdrop);
          }
        }
        sheetBackdrop.hidden = !willOpen;
        sheetToggles.forEach((t) => t.setAttribute('aria-expanded', willOpen ? 'true' : 'false'));
        vfSyncModalBodyLock();
      });
    });
    sheetClosers.forEach((btn) => btn.addEventListener('click', closeMobileSheet));
    sheetBackdrop.addEventListener('click', (e) => {
      if (e.target === sheetBackdrop) closeMobileSheet();
    });
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !sheetBackdrop.hidden) closeMobileSheet();
    });
  }

  const vfCsrfToken = () =>
    document.querySelector('meta[name="vf-csrf"]')?.getAttribute('content') ||
    document.querySelector('input[name="_csrf"]')?.value ||
    '';

  const vfSyncCsrfToken = (token) => {
    if (typeof token !== 'string' || token.length < 32) return;
    const meta = document.querySelector('meta[name="vf-csrf"]');
    if (meta) meta.setAttribute('content', token);
    document.querySelectorAll('input[name="_csrf"]').forEach((inp) => {
      if (inp instanceof HTMLInputElement) inp.value = token;
    });
    document.querySelectorAll('[data-vf-pm-root], [data-vf-chat-root]').forEach((el) => {
      if (el.hasAttribute('data-csrf')) el.setAttribute('data-csrf', token);
    });
  };

  let vfNotifSoundEnabled = true;
  try {
    const savedSound = window.localStorage.getItem('vf-notif-sound');
    if (savedSound === '0') vfNotifSoundEnabled = false;
  } catch {
    // ignore storage errors
  }

  const updateNotifSoundButtons = () => {
    document.querySelectorAll('[data-vf-notif-sound-toggle]').forEach((btn) => {
      btn.setAttribute('aria-pressed', vfNotifSoundEnabled ? 'true' : 'false');
      btn.classList.toggle('is-muted', !vfNotifSoundEnabled);
      btn.title = vfNotifSoundEnabled ? 'Dźwięk powiadomień: włączony (kliknij, aby wyciszyć)' : 'Dźwięk powiadomień: wyciszony (kliknij, aby włączyć)';
      btn.innerHTML = vfNotifSoundEnabled
        ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/></svg>'
        : '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="22" y1="9" x2="16" y2="15"/><line x1="16" y1="9" x2="22" y2="15"/></svg>';
    });
  };

  const playNotificationChime = () => {
    if (!vfNotifSoundEnabled) return;
    try {
      const AudioCtx = window.AudioContext || window.webkitAudioContext;
      if (!AudioCtx) return;
      const ctx = new AudioCtx();
      const now = ctx.currentTime;
      const playTone = (freq, startOffset, duration, peakGain) => {
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, now + startOffset);
        gain.gain.setValueAtTime(0.0001, now + startOffset);
        gain.gain.exponentialRampToValueAtTime(peakGain, now + startOffset + 0.02);
        gain.gain.exponentialRampToValueAtTime(0.0001, now + startOffset + duration);
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.start(now + startOffset);
        osc.stop(now + startOffset + duration + 0.02);
      };
      playTone(659.25, 0, 0.14, 0.055);
      playTone(880, 0.09, 0.2, 0.05);
      setTimeout(() => {
        try {
          ctx.close();
        } catch {
          // ignore
        }
      }, 450);
    } catch {
      // Autoplay policy or unsupported browser
    }
  };

  const syncNotifBadgesGlobal = (count) => {
    const safeCnt = Math.max(0, Number(count || 0));
    document.querySelectorAll('[data-vf-notif-count-text]').forEach((el) => {
      el.textContent = safeCnt > 0 ? ` (${safeCnt})` : '';
    });
    document.querySelectorAll('[data-vf-notif-badge], [data-vf-mob-notif-badge]').forEach((el) => {
      el.textContent = String(safeCnt);
      el.hidden = safeCnt <= 0;
    });
  };

  const markNotificationReadRequest = (notificationId) => {
    const nid = Number(notificationId || 0);
    const csrf = vfCsrfToken();
    if (!nid || !csrf) return;
    const fd = new FormData();
    fd.append('_csrf', csrf);
    fd.append('notification_id', String(nid));
    try {
      fetch(vfUrl('/api/notifications/read'), {
        method: 'POST',
        body: fd,
        headers: { Accept: 'application/json' },
        keepalive: true,
      })
        .then((r) => (r.ok ? r.json() : null))
        .then((d) => {
          if (d && typeof d.unread === 'number') {
            syncNotifBadgesGlobal(d.unread);
          }
        })
        .catch(() => {});
    } catch {
      // ignore
    }
  };

  const buildNotifPopoverRow = (item) => {
    const row = document.createElement('a');
    row.className = 'vf-notif-pop-row' + (Number(item.is_read) === 0 ? ' is-unread' : '');
    if (item.id) row.setAttribute('data-vf-notif-id', String(item.id));
    row.href = item.url
      ? String(item.url)
      : item.topic_id
        ? vfUrl(`/topic/${item.topic_id}#post-${item.post_id || ''}`)
        : item.type === 'donation'
          ? vfUrl('/donations')
          : vfUrl('/notifications');
    const iconWrap = document.createElement('span');
    iconWrap.innerHTML =
      typeof item.icon_html === 'string' && item.icon_html.trim() !== ''
        ? item.icon_html
        : '<span class="vf-notif-type-ico is-system">🔔</span>';
    const body = document.createElement('div');
    body.className = 'vf-notif-pop-body';
    const msgEl = document.createElement('div');
    msgEl.className = 'vf-notif-pop-msg';
    msgEl.textContent = item.message || '';
    const metaEl = document.createElement('div');
    metaEl.className = 'vf-notif-pop-meta';
    metaEl.textContent = item.relative_time || 'przed chwilą';
    body.appendChild(msgEl);
    body.appendChild(metaEl);
    row.appendChild(iconWrap.firstElementChild || iconWrap);
    row.appendChild(body);
    row.addEventListener('click', () => {
      if (Number(item.is_read) === 0 && item.id) {
        row.classList.remove('is-unread');
        markNotificationReadRequest(item.id);
      }
    });
    return row;
  };

  // Popup / Dropdown Powiadomień w nagłówku
  const notifTrigger = document.querySelector('[data-vf-notif-trigger]');
  const notifPopover = document.querySelector('[data-vf-notif-popover]');
  if (notifTrigger && notifPopover) {
    updateNotifSoundButtons();

    notifPopover.querySelector('[data-vf-notif-sound-toggle]')?.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      vfNotifSoundEnabled = !vfNotifSoundEnabled;
      try {
        window.localStorage.setItem('vf-notif-sound', vfNotifSoundEnabled ? '1' : '0');
      } catch {
        // ignore
      }
      updateNotifSoundButtons();
      if (vfNotifSoundEnabled) playNotificationChime();
    });

    notifPopover.querySelector('[data-vf-notif-mark-all]')?.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();
      const csrf = vfCsrfToken();
      if (!csrf) return;
      const fd = new FormData();
      fd.append('_csrf', csrf);
      try {
        const res = await fetch(vfUrl('/api/notifications/read-all'), {
          method: 'POST',
          body: fd,
          headers: { Accept: 'application/json' },
        });
        if (res.ok) {
          syncNotifBadgesGlobal(0);
          notifPopover.querySelectorAll('.vf-notif-pop-row.is-unread').forEach((r) => r.classList.remove('is-unread'));
          if (typeof showToast === 'function') showToast('Oznaczono wszystkie powiadomienia jako przeczytane.');
        }
      } catch {
        // ignore
      }
    });

    notifTrigger.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();
      const isOpen = !notifPopover.hidden && notifPopover.style.display !== 'none';
      if (isOpen) {
        vfAnimateHidePopover(notifPopover);
        notifTrigger.setAttribute('aria-expanded', 'false');
        return;
      }
      const userWrap = document.querySelector('[data-vf-user-menu-wrap]');
      const userPop = document.querySelector('[data-vf-user-menu-popover]');
      const userTrig = document.querySelector('[data-vf-user-menu-trigger]');
      if (userPop && !userPop.hidden) {
        vfAnimateHidePopover(userPop);
        userWrap?.classList.remove('is-open');
        userTrig?.setAttribute('aria-expanded', 'false');
      }
      const recentPop = document.querySelector('[data-vf-recent-popover]');
      if (recentPop && !recentPop.hidden) recentPop.hidden = true;
      vfAnimateShowPopover(notifPopover);
      notifTrigger.setAttribute('aria-expanded', 'true');
      const listEl = notifPopover.querySelector('[data-vf-notif-list]');
      if (!listEl) return;
      listEl.innerHTML = '<div style="padding:14px;color:var(--muted);font-size:0.8125rem;">Ładowanie...</div>';
      try {
        const res = await fetch(vfUrl('/api/notifications'), { headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (typeof data.csrf_token === 'string' && data.csrf_token) vfSyncCsrfToken(data.csrf_token);
        const hadUnread = typeof data.unread === 'number' && data.unread > 0;
        if (typeof data.unread === 'number') syncNotifBadgesGlobal(hadUnread ? 0 : data.unread);
        if (!data.items || data.items.length === 0) {
          listEl.innerHTML = '<div style="padding:14px;color:var(--muted);font-size:0.8125rem;">Brak powiadomień.</div>';
        } else {
          listEl.innerHTML = '';
          data.items.slice(0, 12).forEach((item) => {
            listEl.appendChild(buildNotifPopoverRow(item));
          });
        }
        if (hadUnread) {
          const csrf = vfCsrfToken();
          if (csrf) {
            const fd = new FormData();
            fd.append('_csrf', csrf);
            fetch(vfUrl('/api/notifications/read-all'), {
              method: 'POST',
              body: fd,
              headers: { Accept: 'application/json' },
            })
              .then((r) => (r.ok ? r.json() : null))
              .then((rd) => {
                if (rd && typeof rd.csrf_token === 'string' && rd.csrf_token) vfSyncCsrfToken(rd.csrf_token);
                syncNotifBadgesGlobal(0);
                listEl.querySelectorAll('.vf-notif-pop-row.is-unread').forEach((r) => r.classList.remove('is-unread'));
              })
              .catch(() => {});
          }
        }
      } catch {
        window.location.href = vfUrl('/notifications');
      }
    });

    document.addEventListener('click', (e) => {
      if (!notifPopover.hidden && !notifPopover.contains(e.target) && !notifTrigger.contains(e.target)) {
        vfAnimateHidePopover(notifPopover);
        notifTrigger.setAttribute('aria-expanded', 'false');
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !notifPopover.hidden) {
        vfAnimateHidePopover(notifPopover);
        notifTrigger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Przewinięcie i podświetlenie celu z powiadomienia (#vf-chat-msg-X, #vf-status-X, #post-X)
  const vfHighlightNotificationHashTarget = () => {
    const rawHash = window.location.hash || '';
    if (!rawHash || rawHash.length < 2) return;
    const id = rawHash.slice(1);
    if (!/^(vf-chat-msg-\d+|vf-status-\d+|post-\d+|vf-community-chat|vf-status-widget|vf-profile-achievements)$/.test(id)) {
      return;
    }
    let target = document.getElementById(id);
    if (!target && id.startsWith('vf-chat-msg-')) {
      target = document.getElementById('vf-community-chat');
    } else if (!target && id.startsWith('vf-status-')) {
      target = document.getElementById('vf-status-widget');
    }
    if (!target) return;
    setTimeout(() => {
      try {
        target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch {
        target.scrollIntoView();
      }
      target.classList.remove('vf-target-flash');
      void target.offsetWidth;
      target.classList.add('vf-target-flash');
      setTimeout(() => target.classList.remove('vf-target-flash'), 2400);
    }, 120);
  };
  vfHighlightNotificationHashTarget();
  window.addEventListener('hashchange', vfHighlightNotificationHashTarget);

  // Paleta szybkiego przejścia (Ctrl+K / ⌘K) z nawigacją klawiaturą (↑↓ / Enter) i Szybkimi akcjami
  const quickModal = document.querySelector('[data-vf-quick-modal]');
  const quickInput = document.querySelector('[data-vf-quick-input]');
  const quickResults = document.querySelector('[data-vf-quick-results]');
  const quickCountEl = document.querySelector('[data-vf-quick-count]');
  const quickTriggers = document.querySelectorAll('[data-vf-quick-jump]');
  const quickClose = document.querySelector('[data-vf-quick-close]');
  let quickTimer = null;
  let quickActiveIdx = 0;

  const esc = (s) =>
    String(s || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');

  const getQuickActions = (query) => {
    const q = (query || '').trim().toLowerCase();
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const all = [
      { id: 'theme', label: isDark ? 'Przełącz na jasny motyw' : 'Przełącz na ciemny motyw', hint: 'Wygląd', kw: 'motyw ciemny jasny dark light', action: 'theme' },
      { id: 'activity', label: 'Otwórz strumień „Co nowego?”', hint: 'Strona', kw: 'co nowego aktywność strumień', href: vfUrl('/activity') },
      { id: 'attachments', label: 'Otwórz „Moje załączniki”', hint: 'Pliki', kw: 'moje załączniki pliki obrazy', href: vfUrl('/my-attachments') },
      { id: 'messages', label: 'Otwórz Wiadomości (Messenger)', hint: 'PW', kw: 'wiadomości messenger pw prywatne', href: vfUrl('/messages') },
      { id: 'donations', label: 'Przejdź do wsparcia i dotacji', hint: 'Dotacje', kw: 'dotacje wsparcie vip paypal', href: vfUrl('/donations') },
      { id: 'shortcuts', label: 'Pokaż skróty klawiszowe (?)', hint: 'Pomoc', kw: 'skróty klawiszowe pomoc klawiatura', action: 'shortcuts' },
    ];
    if (!q) return all.slice(0, 4);
    return all.filter((a) => a.label.toLowerCase().includes(q) || a.kw.includes(q));
  };

  function syncQuickActiveItem() {
    if (!quickResults) return;
    const items = Array.from(quickResults.querySelectorAll('.vf-quick-item'));
    if (quickCountEl) quickCountEl.textContent = items.length > 0 ? `${items.length} wyników` : '';
    if (items.length === 0) return;
    if (quickActiveIdx < 0) quickActiveIdx = items.length - 1;
    if (quickActiveIdx >= items.length) quickActiveIdx = 0;
    items.forEach((el, i) => {
      const isAct = i === quickActiveIdx;
      el.classList.toggle('is-active', isAct);
      if (isAct) el.scrollIntoView({ block: 'nearest' });
    });
  }

  function runQuickAction(actionKey) {
    closeQuickModal();
    if (actionKey === 'theme') {
      const toggleBtn = document.querySelector('[data-vf-theme-toggle]');
      if (toggleBtn) toggleBtn.click();
    } else if (actionKey === 'shortcuts') {
      const scModal = document.querySelector('[data-vf-shortcuts-modal]');
      if (scModal) vfAnimateShowModal(scModal);
    }
  }

  async function loadQuickResults(query) {
    if (!quickResults) return;
    quickActiveIdx = 0;
    const actions = getQuickActions(query);
    try {
      const res = await fetch(vfUrl(`/api/quick-search?q=${encodeURIComponent(query)}`), {
        headers: { Accept: 'application/json' },
      });
      const data = await res.json();
      const topics = data.topics || [];
      const forums = data.forums || [];
      const members = data.members || [];
      if (actions.length === 0 && topics.length === 0 && forums.length === 0 && members.length === 0) {
        quickResults.innerHTML = '<div class="vf-muted" style="padding:18px;text-align:center;">Brak pasujących wyników.</div>';
        if (quickCountEl) quickCountEl.textContent = '0 wyników';
        return;
      }
      let html = '';
      if (actions.length > 0) {
        html += '<div class="vf-quick-group"><div class="vf-quick-group-title">Szybkie akcje</div>';
        actions.forEach((a) => {
          if (a.action) {
            html += `<button type="button" class="vf-quick-item" data-vf-quick-action="${esc(a.action)}"><span><strong>${esc(a.label)}</strong></span><span class="vf-muted">${esc(a.hint)}</span></button>`;
          } else {
            html += `<a class="vf-quick-item" href="${esc(a.href)}"><span><strong>${esc(a.label)}</strong></span><span class="vf-muted">${esc(a.hint)}</span></a>`;
          }
        });
        html += '</div>';
      }
      if (topics.length > 0) {
        html += '<div class="vf-quick-group"><div class="vf-quick-group-title">Tematy</div>';
        topics.forEach((t) => {
          html += `<a class="vf-quick-item" href="${vfUrl(`/topic/${Number(t.id)}-${esc(t.slug)}`)}"><span><strong>${esc(t.title)}</strong><br><span class="vf-muted">${esc(t.forum_name)} · ${esc(t.author_name)}</span></span><span class="vf-muted">${Math.max(0, Number(t.posts_count) - 1)} odp.</span></a>`;
        });
        html += '</div>';
      }
      if (forums.length > 0) {
        html += '<div class="vf-quick-group"><div class="vf-quick-group-title">Działy</div>';
        forums.forEach((f) => {
          html += `<a class="vf-quick-item" href="${vfUrl(`/forum/${Number(f.id)}-${esc(f.slug)}`)}"><span>${esc(f.name)}</span><span class="vf-muted">${Number(f.topics_count)} tematów</span></a>`;
        });
        html += '</div>';
      }
      if (members.length > 0) {
        html += '<div class="vf-quick-group"><div class="vf-quick-group-title">Użytkownicy</div>';
        members.forEach((m) => {
          html += `<a class="vf-quick-item" href="${vfUrl(`/member/${Number(m.id)}-${esc(m.slug)}`)}"><span><strong>${esc(m.username)}</strong></span><span class="vf-muted">${esc(m.group_name)}</span></a>`;
        });
        html += '</div>';
      }
      quickResults.innerHTML = html;
      quickResults.querySelectorAll('[data-vf-quick-action]').forEach((btn) => {
        btn.addEventListener('click', () => runQuickAction(btn.getAttribute('data-vf-quick-action')));
      });
      syncQuickActiveItem();
    } catch {
      quickResults.innerHTML = '<div class="vf-muted" style="padding:18px;text-align:center;">Nie udało się pobrać wyników.</div>';
    }
  }

  function openQuickModal() {
    if (!quickModal) return;
    vfAnimateShowModal(quickModal);
    quickActiveIdx = 0;
    if (quickInput) {
      quickInput.value = '';
      setTimeout(() => quickInput.focus(), 30);
    }
    loadQuickResults('');
  }
  function closeQuickModal() {
    if (quickModal) vfAnimateHideModal(quickModal);
  }

  if (quickModal) {
    document.addEventListener('click', (e) => {
      if (e.target?.closest?.('[data-vf-quick-jump]')) {
        e.preventDefault();
        openQuickModal();
        return;
      }
      if (e.target?.closest?.('[data-vf-quick-close]') || e.target === quickModal) {
        closeQuickModal();
      }
    });
    if (quickInput) {
      quickInput.addEventListener('input', () => {
        clearTimeout(quickTimer);
        quickTimer = setTimeout(() => loadQuickResults(quickInput.value.trim()), 180);
      });
      quickInput.addEventListener('keydown', (e) => {
        if (!quickResults) return;
        const items = Array.from(quickResults.querySelectorAll('.vf-quick-item'));
        if (items.length === 0) return;
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          quickActiveIdx = (quickActiveIdx + 1) % items.length;
          syncQuickActiveItem();
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          quickActiveIdx = (quickActiveIdx - 1 + items.length) % items.length;
          syncQuickActiveItem();
        } else if (e.key === 'Enter') {
          e.preventDefault();
          const activeEl = items[quickActiveIdx] || items[0];
          if (activeEl) activeEl.click();
        }
      });
    }
    window.addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        quickModal.hidden ? openQuickModal() : closeQuickModal();
      } else if (e.key === 'Escape' && !quickModal.hidden) {
        closeQuickModal();
      }
    });
  }

  // Pasek postępu czytania oraz przycisk "Do góry" (GPU rAF)
  const progressWrap = document.querySelector('[data-vf-read-progress]');
  const progressBar = progressWrap ? progressWrap.querySelector('.vf-read-progress-bar') : null;
  const floatingDockEl = document.querySelector('[data-vf-floating-dock]');
  if (floatingDockEl && floatingDockEl.parentElement !== document.body) {
    document.body.appendChild(floatingDockEl);
  }
  const scrollTopBtn = document.querySelector('[data-vf-scroll-top]');
  if (scrollTopBtn && floatingDockEl && scrollTopBtn.parentElement !== floatingDockEl) {
    floatingDockEl.appendChild(scrollTopBtn);
  } else if (scrollTopBtn && !floatingDockEl && scrollTopBtn.parentElement !== document.body) {
    document.body.appendChild(scrollTopBtn);
  }
  if (scrollTopBtn || progressWrap) {
    let scrollRaf = 0;
    const updateScrollUi = () => {
      scrollRaf = 0;
      const doc = document.documentElement;
      const y = window.scrollY || doc.scrollTop || 0;
      const scrollable = Math.max(1, doc.scrollHeight - window.innerHeight);
      const ratio = Math.min(1, Math.max(0, y / scrollable));
      if (progressWrap && progressBar) {
        const active = scrollable > 240 && y > 16;
        progressWrap.classList.toggle('is-active', active);
        progressBar.style.transform = `scaleX(${(active ? ratio : 0).toFixed(4)})`;
      }
      if (scrollTopBtn) {
        const showTop = y > 320;
        scrollTopBtn.hidden = !showTop;
        scrollTopBtn.classList.toggle('is-visible', showTop);
      }
    };
    window.addEventListener('scroll', () => {
      if (!scrollRaf) scrollRaf = requestAnimationFrame(updateScrollUi);
    }, { passive: true });
    updateScrollUi();
    if (scrollTopBtn) {
      scrollTopBtn.addEventListener('click', () => {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: reduced ? 'auto' : 'smooth' });
      });
    }
  }

  // Pomocniczy backdrop dla mobilnych / pływających okienek reakcji (zero ucinania na mobile!)
  const reactBackdrop = document.createElement('div');
  reactBackdrop.className = 'vf-floating-react-backdrop';
  reactBackdrop.hidden = true;
  document.body.appendChild(reactBackdrop);

  const isCompactViewport = () => window.innerWidth <= 768;
  const syncBackdrop = () => {
    // Reakcje działają na mobile jako lekki pływający panel przy przycisku (jak na desktopie — bez modala i przyciemnienia!)
    // Backdrop tylko dla listy reagujących (gdy otwarte na bardzo wąskim ekranie — opcjonalnie wyłączony dla czystego UX)
    reactBackdrop.hidden = true;
    vfSyncModalBodyLock();
  };

  function placeFixedPopover(popEl, anchorEl, preferAbove = true) {
    popEl.classList.add('is-fixed');
    const compact = isCompactViewport();
    const rect = anchorEl.getBoundingClientRect();
    popEl.style.setProperty('right', 'auto', 'important');
    popEl.style.setProperty('bottom', 'auto', 'important');
    popEl.style.setProperty('left', '8px', 'important');
    popEl.style.setProperty('top', '8px', 'important');
    const pRect = popEl.getBoundingClientRect();
    const pad = compact ? 8 : 12;
    const topSafe = compact ? 58 : pad;
    const bottomSafe = compact ? 72 : pad;
    const isReactionBar = popEl.matches('[data-vf-react-popover], .vf-floating-react-tray, .vf-status-floating-tray');

    let left = isReactionBar ? (rect.left + (rect.width - pRect.width) / 2) : rect.left;
    if (left + pRect.width > window.innerWidth - pad) {
      left = Math.max(pad, window.innerWidth - pRect.width - pad);
    }
    if (left < pad) left = pad;

    const gap = isReactionBar ? 8 : 8;
    let top = preferAbove ? rect.top - pRect.height - gap : rect.bottom + gap;
    let placedAbove = preferAbove;
    if (preferAbove && top < topSafe) {
      const belowTop = rect.bottom + gap;
      if (belowTop + pRect.height <= window.innerHeight - bottomSafe) {
        top = belowTop;
        placedAbove = false;
      } else {
        top = Math.max(pad, Math.min(window.innerHeight - pRect.height - bottomSafe, top));
      }
    }
    if (!preferAbove && top + pRect.height > window.innerHeight - bottomSafe) {
      const aboveTop = rect.top - pRect.height - gap;
      if (aboveTop >= topSafe) {
        top = aboveTop;
        placedAbove = true;
      } else {
        top = Math.max(pad, window.innerHeight - pRect.height - bottomSafe);
      }
    }
    popEl.classList.toggle('is-above', placedAbove);
    popEl.classList.toggle('is-below', !placedAbove);
    popEl.style.setProperty('left', `${Math.round(left)}px`, 'important');
    popEl.style.setProperty('top', `${Math.round(Math.max(pad, top))}px`, 'important');
    syncBackdrop();
  }

  // Reakcje w stylu Facebooka: jeden przycisk + pływający pasek wyboru przenoszony do document.body (zero ucinania / clippingu!)
  function restoreTeleportedPopover(pop) {
    if (!pop) return;
    pop.classList.remove('is-open', 'is-fixed', 'is-portaled', 'is-above', 'is-below');
    pop.style.removeProperty('left');
    pop.style.removeProperty('top');
    pop.style.removeProperty('right');
    pop.style.removeProperty('bottom');
    if (pop._vfHomeParent && pop.parentElement !== pop._vfHomeParent) {
      pop._vfHomeParent.appendChild(pop);
    }
  }

  function closeAllReactionPickers(exceptWidget) {
    document.querySelectorAll('[data-vf-react-widget]').forEach((widget) => {
      if (widget === exceptWidget) return;
      widget.classList.remove('is-open');
      const pop = widget._vfPopover || widget.querySelector('[data-vf-react-popover]');
      if (pop) restoreTeleportedPopover(pop);
      const trig = widget.querySelector('[data-vf-react-trigger]');
      if (trig) trig.setAttribute('aria-expanded', 'false');
    });
    syncBackdrop();
  }

  function closeAllReactorsPopovers() {
    document.querySelectorAll('[data-vf-reactors-popover].is-open').forEach((el) => {
      restoreTeleportedPopover(el);
    });
    syncBackdrop();
  }

  document.querySelectorAll('[data-vf-react-widget]').forEach((widget) => {
    const trigger = widget.querySelector('[data-vf-react-trigger]');
    const popover = widget.querySelector('[data-vf-react-popover]');
    if (!trigger || !popover) return;
    widget._vfPopover = popover;
    popover._vfHomeParent = popover.parentElement;

    let hoverOpenTimer = 0;
    let hoverCloseTimer = 0;
    let hoverOpenedAt = 0;

    const clearHoverTimers = () => {
      if (hoverOpenTimer) {
        window.clearTimeout(hoverOpenTimer);
        hoverOpenTimer = 0;
      }
      if (hoverCloseTimer) {
        window.clearTimeout(hoverCloseTimer);
        hoverCloseTimer = 0;
      }
    };

    const openWidgetPopover = (fromHover = false) => {
      closeAllReactionPickers(widget);
      closeAllReactorsPopovers();
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      document.dispatchEvent(new CustomEvent('vf:close-status-react'));
      widget.classList.add('is-open');
      trigger.setAttribute('aria-expanded', 'true');
      if (popover.parentElement !== document.body) {
        document.body.appendChild(popover);
      }
      popover.classList.add('is-open', 'is-portaled');
      placeFixedPopover(popover, trigger, true);
      hoverOpenedAt = fromHover ? Date.now() : 0;
    };

    const closeWidgetPopover = () => {
      widget.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      restoreTeleportedPopover(popover);
      syncBackdrop();
    };

    const scheduleHoverClose = () => {
      if (hoverOpenTimer) {
        window.clearTimeout(hoverOpenTimer);
        hoverOpenTimer = 0;
      }
      if (hoverCloseTimer) window.clearTimeout(hoverCloseTimer);
      hoverCloseTimer = window.setTimeout(() => {
        hoverCloseTimer = 0;
        if (widget.classList.contains('is-open')) {
          closeWidgetPopover();
        }
      }, 280);
    };

    trigger.addEventListener('mouseenter', () => {
      if (!isHoverPointer()) return;
      clearHoverTimers();
      if (widget.classList.contains('is-open')) return;
      hoverOpenTimer = window.setTimeout(() => {
        hoverOpenTimer = 0;
        openWidgetPopover(true);
      }, 65);
    });
    trigger.addEventListener('mouseleave', (e) => {
      if (!isHoverPointer()) return;
      if (e.relatedTarget && (trigger.contains(e.relatedTarget) || popover.contains(e.relatedTarget))) return;
      scheduleHoverClose();
    });
    popover.addEventListener('mouseenter', () => {
      if (!isHoverPointer()) return;
      clearHoverTimers();
    });
    popover.addEventListener('mouseleave', (e) => {
      if (!isHoverPointer()) return;
      if (e.relatedTarget && (popover.contains(e.relatedTarget) || trigger.contains(e.relatedTarget))) return;
      scheduleHoverClose();
    });

    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      clearHoverTimers();
      const isOpen = widget.classList.contains('is-open');
      if (isOpen && hoverOpenedAt > 0 && Date.now() - hoverOpenedAt < 380) {
        hoverOpenedAt = 0;
        return;
      }
      if (!isOpen) {
        openWidgetPopover(false);
      } else {
        closeWidgetPopover();
      }
    });

    popover.querySelectorAll('form[data-vf-react-form]').forEach((form) => {
      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        try {
          const res = await fetch(form.action, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: new FormData(form),
          });
          if (!res.ok) {
            const errData = await res.json().catch(() => null);
            if (errData && errData.error) {
              if (typeof showToast === 'function') showToast(String(errData.error));
              closeAllReactionPickers(null);
              return;
            }
            form.submit();
            return;
          }
          const data = await res.json();
          const userReaction = data.user_reaction ? Number(data.user_reaction) : null;
          const counts = data.counts || {};

          const options = Array.from(popover.querySelectorAll('[data-reaction-id]'));
          let activeBtn = null;
          let total = 0;
          const usedIconHtmls = [];

          let dominantColor = '';
          let dominantCount = 0;
          options.forEach((opt) => {
            const rid = Number(opt.getAttribute('data-reaction-id'));
            const cnt = Number(counts[rid] || counts[String(rid)] || 0);
            total += cnt;
            if (cnt > 0) {
              if (cnt > dominantCount) {
                dominantCount = cnt;
                dominantColor = opt.getAttribute('data-reaction-color') || '';
              }
              usedIconHtmls.push(
                renderReactionGlyphHtml(
                  opt.getAttribute('data-reaction-icon-url'),
                  opt.getAttribute('data-reaction-emoji') || '👍',
                  opt.getAttribute('data-reaction-label') || '',
                  16
                )
              );
            }
            const isMine = userReaction === rid;
            opt.classList.toggle('is-selected', isMine);
            if (isMine) activeBtn = opt;
          });

          const emojiSpan = trigger.querySelector('[data-vf-react-emoji]');
          const labelSpan = trigger.querySelector('[data-vf-react-label]');
          const ptsSpan = trigger.querySelector('[data-vf-react-pts]');
          const defaultOpt = options[0] || null;
          if (activeBtn) {
            trigger.classList.add('is-active');
            const activeColor = activeBtn.getAttribute('data-reaction-color') || '';
            if (activeColor) trigger.style.setProperty('--vf-react-color', activeColor);
            if (emojiSpan) {
              emojiSpan.innerHTML = renderReactionGlyphHtml(
                activeBtn.getAttribute('data-reaction-icon-url'),
                activeBtn.getAttribute('data-reaction-emoji') || '👍',
                activeBtn.getAttribute('data-reaction-label') || '',
                17
              );
              emojiSpan.classList.remove('vf-react-bounce');
              void emojiSpan.offsetWidth;
              emojiSpan.classList.add('vf-react-bounce');
            }
            const oldBurst = trigger.querySelector('.vf-react-burst-ring');
            if (oldBurst) oldBurst.remove();
            const burst = document.createElement('span');
            burst.className = 'vf-react-burst-ring';
            burst.setAttribute('aria-hidden', 'true');
            trigger.appendChild(burst);
            window.setTimeout(() => burst.remove(), 480);
            if (labelSpan) labelSpan.textContent = activeBtn.getAttribute('data-reaction-label') || 'Lubię to';
            if (ptsSpan) {
              const ptsVal = Number(activeBtn.getAttribute('data-reaction-points') || '0');
              if (ptsVal > 0) {
                ptsSpan.textContent = `+${ptsVal}`;
                ptsSpan.hidden = false;
              } else {
                ptsSpan.hidden = true;
              }
            }
          } else {
            trigger.classList.remove('is-active');
            const defColor = defaultOpt?.getAttribute('data-reaction-color') || '';
            if (defColor) trigger.style.setProperty('--vf-react-color', defColor);
            if (emojiSpan) {
              emojiSpan.innerHTML = renderReactionGlyphHtml(
                defaultOpt?.getAttribute('data-reaction-icon-url'),
                defaultOpt?.getAttribute('data-reaction-emoji') || '👍',
                defaultOpt?.getAttribute('data-reaction-label') || 'Lubię to',
                17
              );
            }
            if (labelSpan) labelSpan.textContent = defaultOpt?.getAttribute('data-reaction-label') || 'Lubię to';
            if (ptsSpan) ptsSpan.hidden = true;
          }

          const summary = widget.querySelector('[data-vf-react-summary]');
          const summaryIcons = widget.querySelector('[data-vf-react-summary-icons]');
          const summaryCount = widget.querySelector('[data-vf-react-summary-count]');
          if (summary && summaryIcons && summaryCount) {
            if (total > 0) {
              const summaryColor = (activeBtn ? (activeBtn.getAttribute('data-reaction-color') || '') : '') || dominantColor;
              if (summaryColor) summary.style.setProperty('--vf-react-color', summaryColor);
              summary.classList.toggle('is-mine', Boolean(activeBtn));
              summary.hidden = false;
              summary.style.display = 'inline-flex';
              summaryIcons.innerHTML = usedIconHtmls.slice(0, 3).join('');
              summaryCount.textContent = String(total);
            } else {
              summary.classList.remove('is-mine');
              summary.hidden = true;
              summary.style.display = 'none';
            }
          }

          // Live-update author reputation across all posts on the page
          if (data.author_id && typeof data.author_reputation === 'number') {
            document.querySelectorAll(`[data-vf-author-rep="${Number(data.author_id)}"]`).forEach((repEl) => {
              repEl.textContent = String(data.author_reputation);
            });
          }

          if (typeof showToast === 'function') {
            if (activeBtn) {
              const rLabel = activeBtn.getAttribute('data-reaction-label') || data.reaction_label || 'Reakcja';
              const rPts = Number(activeBtn.getAttribute('data-reaction-points') || data.points || 0);
              showToast(rPts > 0 ? `Dodano „${rLabel}” (+${rPts} pkt reputacji)` : `Dodano reakcję „${rLabel}”`);
            } else {
              showToast('Cofnięto reakcję z posta');
            }
          }

          closeAllReactionPickers(null);

          // Rozgłoś aktualizację reakcji do innych otwartych kart tej samej przeglądarki
          if (typeof BroadcastChannel !== 'undefined' && data.post_id) {
            try {
              const reactBc = new BroadcastChannel('vf_php_realtime');
              reactBc.postMessage({
                type: 'reaction_update',
                post_id: Number(data.post_id),
                counts: data.counts || {},
              });
              reactBc.close();
            } catch {
              // ignore
            }
          }
        } catch {
          form.submit();
        }
      });
    });
  });

  reactBackdrop.addEventListener('click', () => {
    closeAllReactionPickers(null);
    closeAllReactorsPopovers();
    document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
    document.dispatchEvent(new CustomEvent('vf:close-status-react'));
  });

  document.addEventListener('click', (e) => {
    if (!e.target.closest('[data-vf-react-widget]') && !e.target.closest('[data-vf-react-popover]')) {
      closeAllReactionPickers(null);
    }
    if (!e.target.closest('[data-vf-react-summary]') && !e.target.closest('[data-vf-reactors-popover]')) {
      closeAllReactorsPopovers();
    }
  });

  let lastReactResizeWidth = window.innerWidth;
  window.addEventListener('resize', () => {
    if (window.innerWidth === lastReactResizeWidth) return;
    lastReactResizeWidth = window.innerWidth;
    closeAllReactionPickers(null);
    closeAllReactorsPopovers();
    document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
    document.dispatchEvent(new CustomEvent('vf:close-status-react'));
  }, { passive: true });
  let reactScrollAnchorY = window.scrollY;
  window.addEventListener('scroll', () => {
    if (Math.abs(window.scrollY - reactScrollAnchorY) < 24) return;
    reactScrollAnchorY = window.scrollY;
    if (
      document.querySelector('[data-vf-react-popover].is-open') ||
      document.querySelector('.vf-floating-react-tray:not([hidden])') ||
      document.querySelector('.vf-status-floating-tray:not([hidden])')
    ) {
      closeAllReactionPickers(null);
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      document.dispatchEvent(new CustomEvent('vf:close-status-react'));
    }
  }, { passive: true });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      document.dispatchEvent(new CustomEvent('vf:close-status-react'));
    }
  });

  // Podgląd "Kto zareagował" po kliknięciu licznika reakcji (viewport-clamped / body portal + zakładki typów reakcji)
  const emojiByCode = { like: '👍', thanks: '❤️', helpful: '🙌', insightful: '💡' };
  const vfReactorsCloseSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

  const renderPostReactorsPopover = (pop) => {
    const items = Array.isArray(pop._vfItems) ? pop._vfItems : [];
    let activeFilter = String(pop._vfFilter || 'all');

    const groupOrder = [];
    const groupMap = new Map();
    items.forEach((item) => {
      const key = String(item.reaction_id || item.code || item.label || 'react');
      if (!groupMap.has(key)) {
        const meta = {
          key,
          code: item.code || '',
          label: item.label || 'Reakcja',
          emoji: item.emoji || emojiByCode[item.code] || '👍',
          icon_url: item.icon_url || '',
          count: 0,
        };
        groupMap.set(key, meta);
        groupOrder.push(meta);
      }
      groupMap.get(key).count += 1;
    });

    if (activeFilter !== 'all' && !groupMap.has(activeFilter)) {
      activeFilter = 'all';
      pop._vfFilter = 'all';
    }

    pop.innerHTML = '';
    const head = document.createElement('div');
    head.className = 'vf-reactors-head';
    head.innerHTML = `<span>Reakcje na ten post (${items.length})</span><button type="button" class="vf-reactors-close" data-vf-reactors-close aria-label="Zamknij">${vfReactorsCloseSvg}</button>`;
    pop.appendChild(head);

    if (items.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'vf-reactors-state';
      empty.textContent = 'Brak reakcji.';
      pop.appendChild(empty);
      return;
    }

    if (groupOrder.length > 0) {
      const tabsEl = document.createElement('div');
      tabsEl.className = 'vf-reactors-tabs vf-chat-reactors-tabs';

      const allBtn = document.createElement('button');
      allBtn.type = 'button';
      allBtn.className = `vf-chat-reactors-tab vf-reactors-tab${activeFilter === 'all' ? ' is-active' : ''}`;
      allBtn.setAttribute('data-vf-pr-filter', 'all');
      allBtn.innerHTML = `<span>Wszystkie</span><span>(${items.length})</span>`;
      tabsEl.appendChild(allBtn);

      groupOrder.forEach((grp) => {
        const tabBtn = document.createElement('button');
        tabBtn.type = 'button';
        tabBtn.className = `vf-chat-reactors-tab vf-reactors-tab${activeFilter === grp.key ? ' is-active' : ''}`;
        tabBtn.setAttribute('data-vf-pr-filter', grp.key);
        tabBtn.title = grp.label;
        tabBtn.innerHTML = `<span class="vf-chat-react-ico">${renderReactionGlyphHtml(grp.icon_url, grp.emoji, grp.label, 15)}</span><span>${grp.count}</span>`;
        tabsEl.appendChild(tabBtn);
      });
      pop.appendChild(tabsEl);
    }

    const filtered = activeFilter === 'all'
      ? items
      : items.filter((item) => String(item.reaction_id || item.code || item.label || 'react') === activeFilter);

    const listEl = document.createElement('div');
    listEl.className = 'vf-reactors-list';
    if (filtered.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'vf-reactors-state';
      empty.textContent = 'Brak reakcji w tym filtrze.';
      listEl.appendChild(empty);
    } else {
      filtered.forEach((item) => {
        const row = document.createElement('a');
        row.className = 'vf-reactors-row';
        row.href = vfUrl(`/member/${item.member_id}-${encodeURIComponent(item.member_slug || 'profil')}`);
        const leftWrap = document.createElement('span');
        leftWrap.className = 'vf-reactors-row-left';
        const nameSpan = document.createElement('span');
        nameSpan.className = 'vf-reactors-name';
        if (item.formatted_html) {
          nameSpan.innerHTML = String(item.formatted_html);
        } else {
          nameSpan.textContent = item.username || 'Użytkownik';
          if (/^#[0-9a-fA-F]{3,8}$/.test(String(item.group_color || ''))) {
            nameSpan.style.color = item.group_color;
          }
          if (item.group_name) {
            nameSpan.title = `Grupa: ${item.group_name}`;
          }
        }
        leftWrap.appendChild(nameSpan);
        if (item.group_name) {
          const grpSpan = document.createElement('span');
          grpSpan.className = 'vf-reactors-group';
          grpSpan.textContent = item.group_name;
          leftWrap.appendChild(grpSpan);
        }
        const rightWrap = document.createElement('span');
        rightWrap.className = 'vf-reactors-row-right';
        const ptsVal = Number(item.points || 0);
        if (ptsVal > 0) {
          const ptsEl = document.createElement('span');
          ptsEl.className = 'vf-reactors-pts';
          ptsEl.textContent = `+${ptsVal}`;
          rightWrap.appendChild(ptsEl);
        }
        const emSpan = document.createElement('span');
        emSpan.className = 'vf-reactors-ico';
        emSpan.innerHTML = renderReactionGlyphHtml(item.icon_url, item.emoji || emojiByCode[item.code] || '👍', item.label || '', 18);
        emSpan.title = item.label || '';
        rightWrap.appendChild(emSpan);
        row.appendChild(leftWrap);
        row.appendChild(rightWrap);
        listEl.appendChild(row);
      });
    }
    pop.appendChild(listEl);
  };

  document.querySelectorAll('[data-vf-react-summary]').forEach((summaryBtn) => {
    summaryBtn.addEventListener('click', async (e) => {
      e.preventDefault();
      e.stopPropagation();
      const pid = summaryBtn.getAttribute('data-post-id');
      const pop = document.querySelector(`[data-vf-reactors-popover="${pid}"]`);
      if (!pid || !pop) return;
      if (!pop._vfHomeParent) pop._vfHomeParent = pop.parentElement;
      if (!pop._vfClickBound) {
        pop._vfClickBound = true;
        pop.addEventListener('click', (ev) => {
          ev.stopPropagation();
          if (ev.target?.closest?.('[data-vf-reactors-close]')) {
            ev.preventDefault();
            closeAllReactorsPopovers();
            return;
          }
          const tabBtn = ev.target?.closest?.('[data-vf-pr-filter]');
          if (tabBtn) {
            ev.preventDefault();
            pop._vfFilter = tabBtn.getAttribute('data-vf-pr-filter') || 'all';
            renderPostReactorsPopover(pop);
          }
        });
      }
      const willOpen = !pop.classList.contains('is-open');
      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      document.dispatchEvent(new CustomEvent('vf:close-status-react'));
      if (!willOpen) return;
      if (pop.parentElement !== document.body) {
        document.body.appendChild(pop);
      }
      pop.setAttribute('role', 'dialog');
      pop.setAttribute('aria-label', 'Reakcje na ten post');
      pop.classList.add('is-open', 'is-portaled');
      pop.innerHTML = `<div class="vf-reactors-head"><span>Reakcje na ten post</span><button type="button" class="vf-reactors-close" data-vf-reactors-close aria-label="Zamknij">${vfReactorsCloseSvg}</button></div><div class="vf-reactors-state">Ładowanie...</div>`;
      placeFixedPopover(pop, summaryBtn, true);
      try {
        const res = await fetch(vfUrl(`/post/${pid}/reactors`), { headers: { Accept: 'application/json' } });
        const data = await res.json();
        pop._vfItems = Array.isArray(data.items) ? data.items : [];
        pop._vfFilter = 'all';
        renderPostReactorsPopover(pop);
        placeFixedPopover(pop, summaryBtn, true);
      } catch {
        pop.innerHTML = `<div class="vf-reactors-head"><span>Reakcje na ten post</span><button type="button" class="vf-reactors-close" data-vf-reactors-close aria-label="Zamknij">${vfReactorsCloseSvg}</button></div><div class="vf-reactors-state is-error">Nie udało się pobrać listy.</div>`;
      }
    });
  });

  document.addEventListener('click', (e) => {
    if (e.target?.closest?.('[data-vf-reactors-close]')) {
      e.preventDefault();
      e.stopPropagation();
      closeAllReactorsPopovers();
    }
  });

  // Szybkie szablony notatek moderacyjnych oraz ostrzeżeń w ModCP
  document.addEventListener('click', (e) => {
    const modPresetBtn = e.target?.closest?.('[data-vf-mod-preset]');
    if (modPresetBtn) {
      const form = modPresetBtn.closest('form');
      if (form) {
        const pType = modPresetBtn.getAttribute('data-preset-type') || 'warning';
        const pText = modPresetBtn.getAttribute('data-preset-text') || '';
        const radio = form.querySelector(`input[name="mod_note_type"][value="${pType}"]`);
        if (radio) radio.checked = true;
        const ta = form.querySelector('textarea[name="mod_note"]');
        if (ta) {
          ta.value = pText;
          ta.focus();
        }
      }
      return;
    }

    const warnPresetBtn = e.target?.closest?.('[data-vf-warn-preset]');
    if (warnPresetBtn) {
      const form = warnPresetBtn.closest('form');
      if (form) {
        const pts = warnPresetBtn.getAttribute('data-warn-pts') || '1';
        const ban = warnPresetBtn.getAttribute('data-warn-ban') === '1';
        const hrs = warnPresetBtn.getAttribute('data-warn-hours') || '0';
        const reason = warnPresetBtn.getAttribute('data-warn-reason') || '';
        const ptsEl = form.querySelector('input[name="points"]');
        const hrsEl = form.querySelector('input[name="ban_hours"]');
        const rsnEl = form.querySelector('input[name="reason"], textarea[name="reason"]');
        const banEl = form.querySelector('input[name="apply_ban"]');
        if (ptsEl) ptsEl.value = pts;
        if (hrsEl) hrsEl.value = hrs;
        if (rsnEl) { rsnEl.value = reason; rsnEl.focus(); }
        if (banEl) banEl.checked = ban;
      }
      return;
    }

    const banDurBtn = e.target?.closest?.('[data-vf-ban-dur]');
    if (banDurBtn) {
      const form = banDurBtn.closest('form');
      if (form) {
        const hrs = banDurBtn.getAttribute('data-vf-ban-dur') || '0';
        const hrsEl = form.querySelector('input[name="ban_hours"]');
        const banEl = form.querySelector('input[name="apply_ban"]');
        if (hrsEl) hrsEl.value = hrs;
        if (banEl) banEl.checked = true;
        form.querySelectorAll('[data-vf-ban-dur]').forEach((b) => b.classList.toggle('is-active', b === banDurBtn));
      }
    }
  });

  // Animacja podświetlenia posta po przejściu z linku #post-ID
  const highlightHashPost = () => {
    const hash = window.location.hash || '';
    if (!/^#post-\d+$/.test(hash)) return;
    const target = document.querySelector(hash);
    if (!target) return;
    target.classList.remove('vf-post-highlight');
    void target.offsetWidth;
    target.classList.add('vf-post-highlight');
  };
  highlightHashPost();
  window.addEventListener('hashchange', highlightHashPost);

  // Przycisk kopiowania bloków kodu <pre> obsługiwany jest przez pojedynczy, zabezpieczony kontroler (attachCodeCopyButtons) poniżej.

  // Nowoczesny edytor blokowy WYSIWYG + Slash Commands (/) + Wzmianki (@) + Link/Emoji/Klipy/Podgląd + Autozapis szkicu
  const slashCommands = [
    { label: 'Nagłówek sekcji', hint: 'H3', cmd: 'formatBlock', val: 'h3' },
    { label: 'Lista punktowana', hint: 'UL', cmd: 'insertUnorderedList', val: null },
    { label: 'Lista numerowana', hint: 'OL', cmd: 'insertOrderedList', val: null },
    { label: 'Cytat blokowy', hint: 'Quote', cmd: 'formatBlock', val: 'blockquote' },
    { label: 'Blok kodu', hint: 'Pre', cmd: 'insertHTML', val: '<pre><code>// kod tutaj</code></pre><p><br></p>' },
    { label: 'Wyróżnienie (Callout)', hint: 'Info', cmd: 'insertHTML', val: '<div class="vf-callout">Ważna wskazówka dla społeczności...</div><p><br></p>' },
    { label: 'Spoiler / Sekcja rozwijana', hint: 'Details', cmd: 'insertHTML', val: '<details><summary>Ukryta treść (Spoiler)</summary><p>Wpisz szczegóły...</p></details><p><br></p>' },
    { label: 'Obrazek responsywny', hint: 'Obraz', cmd: 'image', val: null },
    { label: 'Wideo YouTube (Frame / Shorts)', hint: 'YouTube', cmd: 'youtube', val: null },
    { label: 'Wideo TikTok (Frame 9:16)', hint: 'TikTok', cmd: 'tiktok', val: null },
    { label: 'Klipy GIF / Klip wideo', hint: 'Klipy.com', cmd: 'klipy', val: null },
    { label: 'Linia podziału', hint: 'HR', cmd: 'insertHorizontalRule', val: null },
  ];

  const VF_EMOJI_CATEGORIES = [
    {
      id: 'faces',
      label: 'Twarze i emocje',
      icon: '😀',
      emojis: [
        ['😀', 'usmiech radosc szczescie smile happy'], ['😃', 'usmiech szeroki radosc grin'],
        ['😄', 'smiech radosc wesoly laugh'], ['😁', 'zeby szczerze radosc beaming'],
        ['😆', 'smiech haha lol xd'], ['😅', 'pot ulga nerwowy smiech uff'],
        ['🤣', 'rofl smiech do lez beka haha'], ['😂', 'lzy smiechu lol haha beka'],
        ['🙂', 'lekki usmiech ok spoko'], ['🙃', 'do gory nogami sarkazm ironia'],
        ['😉', 'oczko mrugniecie wink'], ['😊', 'rumieniec mily slodki blush'],
        ['😇', 'aniol aureola niewinny grzeczny'], ['🥰', 'serduszka zakochany milosc love'],
        ['😍', 'oczy serca zachwyt love super'], ['🤩', 'gwiazdy wow zachwyt niesamowite'],
        ['😘', 'buziak calus kiss'], ['😋', 'smaczne pycha jezyk yummy'],
        ['😛', 'jezyk zart psikus'], ['😜', 'oczko jezyk szalony zart'],
        ['🤪', 'wariat szalony crazy'], ['😎', 'okulary luzak cool szef kozak'],
        ['🥸', 'przebranie okulary wasy tajniak'], ['🤓', 'kujon okulary nerd programista'],
        ['🧐', 'monokl podejrzliwy analiza sprawdzam'], ['🥳', 'impreza urodziny party gratulacje'],
        ['😏', 'cyniczny usmieszek cwaniak smirk'], ['😒', 'znudzony niezadowolony meh'],
        ['🙄', 'przewracanie oczami serio eyeroll'], ['😬', 'grymas niezrecznie yikes oops'],
        ['🤔', 'mysli zastanawia hmm ciekawie'], ['🤨', 'brew podejrzliwy watpliwosc'],
        ['😐', 'neutralny poker face brak emocji'], ['😶', 'cisza bez slow niemowa'],
        ['🤫', 'cicho sekret tajemnica shh'], ['🤭', 'chichot ups zakryte usta'],
        ['🤗', 'przytulanie uscisk hug'], ['😮', 'zaskoczenie ooo wow'],
        ['😲', 'szok zdziwienie omg'], ['😳', 'wstyd rumieniec szok'],
        ['🥺', 'prosze smutne oczy plis'], ['😢', 'smutek lza placz sad'],
        ['😭', 'placz szloch tragedia cry'], ['😤', 'para z nosa zlosc duma'],
        ['😡', 'wsciekly zly czerwony angry'], ['🤬', 'przeklenstwa wkurzony ban'],
        ['🤯', 'wybuch glowy szok mindblown'], ['😱', 'strach krzyk przerazenie'],
        ['😴', 'sen spanie zmeczony zzz'], ['🥱', 'ziewanie nuda zmeczenie'],
        ['🤒', 'chory goraczka termometr'], ['🤮', 'wymioty ohyda fuj'],
        ['🤧', 'katar chusteczka zdrowie'], ['🤠', 'kowboj kapelusz dziki zachod'],
        ['🤡', 'klaun cyrk zart clown'], ['👻', 'duch halloween straszny ghost'],
        ['💀', 'czaszka rip dead umarlem'], ['👽', 'kosmita ufo alien'],
        ['🤖', 'robot bot ai automat'], ['😈', 'diabel psotny zlosliwy devil'],
      ],
    },
    {
      id: 'gestures',
      label: 'Gesty i ludzie',
      icon: '👍',
      emojis: [
        ['👍', 'kciuk gora ok super tak like'], ['👎', 'kciuk dol nie slabe dislike'],
        ['👏', 'brawa oklaski gratulacje clap'], ['🙌', 'rece w gore hura brawo dzieki'],
        ['🤝', 'uscisk dloni umowa zgoda deal'], ['🙏', 'prosze dziekuje modlitwa plis'],
        ['💪', 'miesnie sila moc trening strong'], ['✌️', 'pokoj zwyciestwo peace victory'],
        ['🤞', 'trzymam kciuki powodzenia szczescie'], ['🤟', 'rock kocham cie gest'],
        ['🤘', 'rock metal koncert rogi'], ['👌', 'ok idealnie perfekcyjnie'],
        ['🤌', 'wloski gest mistrzostwo perfekcja'], ['🤙', 'zadzwon luz shaka chill'],
        ['👋', 'czesc hej pa machanie powitanie'], ['🫡', 'salut szacunek rozkaz o7'],
        ['🫶', 'serce z dloni milosc wsparcie'], ['👀', 'oczy patrze obserwuje ciekawe'],
        ['🧠', 'mozg madry pomysl inteligencja'], ['🤦', 'facepalm reka na twarz wstyd'],
        ['🤷', 'wzruszenie ramion nie wiem idk'], ['🕺', 'taniec impreza disco'],
        ['🧑‍💻', 'programista kod dev developer'], ['🦸', 'superbohater bohater hero'],
        ['🥷', 'ninja cichy ukryty mistrz'], ['🧙', 'mag czarodziej wizard'],
      ],
    },
    {
      id: 'hearts',
      label: 'Serca i reakcje',
      icon: '❤️',
      emojis: [
        ['❤️', 'serce czerwone milosc dzieki love'], ['🧡', 'serce pomaranczowe cieplo'],
        ['💛', 'serce zolte przyjazn'], ['💚', 'serce zielone natura'],
        ['💙', 'serce niebieskie zaufanie'], ['💜', 'serce fioletowe styl'],
        ['🖤', 'serce czarne mrok'], ['🤍', 'serce biale czystosc'],
        ['💔', 'zlamane serce smutek zawod'], ['❤️‍🔥', 'plonace serce pasja ogien'],
        ['💖', 'blyszczace serce zachwyt'], ['💯', 'sto procent zgadzam sie 100 fakt'],
        ['🔥', 'ogien sztos hot ogienek top'], ['⚡', 'blyskawica szybkosc moc prad'],
        ['✨', 'iskierki magia nowosc czysto'], ['💥', 'wybuch boom bum akcja'],
        ['🎉', 'konfetti impreza gratulacje sukces'], ['🎊', 'swieto baloniki radosc'],
        ['🎈', 'balon urodziny impreza'], ['🎁', 'prezent niespodzianka nagroda'],
        ['🌟', 'gwiazda wyroznienie super'], ['💫', 'gwiazdka zawrot glowy magia'],
      ],
    },
    {
      id: 'gaming',
      label: 'Gaming i rozrywka',
      icon: '🎮',
      emojis: [
        ['🎮', 'pad gra gaming gracz konsola'], ['🕹️', 'joystick retro arcade gra'],
        ['👾', 'kosmita pixel retro gra'], ['🎲', 'kostka losowanie planszowka rpg'],
        ['♟️', 'szachy strategia taktyka'], ['🎯', 'tarcza cel strzal w dziesiatke'],
        ['🏆', 'puchar trofeum wygrana mistrz'], ['🥇', 'zloty medal pierwsze miejsce top1'],
        ['🥈', 'srebrny medal drugie miejsce'], ['🥉', 'brazowy medal trzecie miejsce'],
        ['🏅', 'medal nagroda odznaka'], ['👑', 'korona krol lider vip szef'],
        ['💎', 'diament rzadki cenny premium'], ['⚔️', 'miecze walka pojedynek pvp'],
        ['🛡️', 'tarcza obrona moderator ochrona'], ['🏹', 'luk strzala lucznik'],
        ['⚽', 'pilka nozna mecz gol sport'], ['🏀', 'koszykowka pilka sport'],
        ['🏎️', 'wyscigi bolid f1 samochod szybko'], ['🎵', 'muzyka nuta piosenka utwor'],
        ['🎧', 'sluchawki muzyka audio podcast'], ['🎤', 'mikrofon spiew voice chat'],
        ['🎬', 'klaps film wideo kino klip'], ['📺', 'telewizor stream transmisja'],
      ],
    },
    {
      id: 'nature',
      label: 'Zwierzęta i natura',
      icon: '🦊',
      emojis: [
        ['🐶', 'pies piesek szczeniak dog'], ['🐱', 'kot kotek kicia cat'],
        ['🦊', 'lis sprytny rudy fox'], ['🐺', 'wilk stado wolf'],
        ['🦁', 'lew krol odwaga lion'], ['🐯', 'tygrys moc tiger'],
        ['🐻', 'mis niedzwiedz bear'], ['🐼', 'panda slodki mis'],
        ['🐸', 'zaba pepe meme frog'], ['🦆', 'kaczka debugowanie duck'],
        ['🦉', 'sowa nocny marek madrosc'], ['🦅', 'orzel wolnosc lot'],
        ['🐝', 'pszczola praca miod'], ['🦋', 'motyl wiosna lekkosc'],
        ['🐢', 'zolw wolny spokojny'], ['🦈', 'rekin biznes ocean shark'],
        ['🐉', 'smok ogien fantasy dragon'], ['🦄', 'jednorozec startup magia unicorn'],
        ['🍀', 'koniczyna szczescie powodzenia'], ['🌸', 'kwiat wisnia wiosna'],
        ['🌻', 'slonecznik lato slonce'], ['🌈', 'tecza kolory pogoda'],
        ['☀️', 'slonce dzien cieplo'], ['🌙', 'ksiezyc noc tryb ciemny'],
      ],
    },
    {
      id: 'food',
      label: 'Jedzenie i napoje',
      icon: '☕',
      emojis: [
        ['☕', 'kawa espresso poranek kodowanie coffee'], ['🍵', 'herbata zielona relaks tea'],
        ['🧋', 'bubble tea napoj'], ['🍺', 'piwo browar weekend zdrowie'],
        ['🍻', 'toast piwa zdrowie impreza'], ['🥂', 'szampan toast sukces sylwester'],
        ['🍕', 'pizza jedzenie kolacja dev'], ['🍔', 'burger hamburger fastfood'],
        ['🍟', 'frytki przekaska'], ['🌮', 'taco meksykanskie jedzenie'],
        ['🍜', 'ramen zupa makaron azja'], ['🍣', 'sushi ryba japonia'],
        ['🍩', 'paczek donut slodkie'], ['🍪', 'ciastko cookie przegladarka'],
        ['🎂', 'tort urodziny swieto rocznica'], ['🍰', 'ciasto deser slodkie'],
        ['🍫', 'czekolada slodkie energia'], ['🍿', 'popcorn drama ogladam kino'],
        ['🍎', 'jablko owoc zdrowie'], ['🍓', 'truskawka owoc lato'],
        ['🍉', 'arbuz lato swiezosc'], ['🌶️', 'papryczka ostro pikantne hot'],
      ],
    },
    {
      id: 'objects',
      label: 'Tech i symbole',
      icon: '🚀',
      emojis: [
        ['🚀', 'rakieta start premiera wdrozenie deploy'], ['💡', 'zarowka pomysl wskazowka idea'],
        ['💻', 'laptop komputer kod programowanie'], ['🖥️', 'monitor komputer stanowisko pc'],
        ['⌨️', 'klawiatura pisanie kod'], ['📱', 'telefon smartfon mobile aplikacja'],
        ['🛠️', 'narzedzia naprawa konfiguracja acp'], ['🔧', 'klucz poprawka fix serwis'],
        ['⚙️', 'zebatka ustawienia opcje silnik'], ['🧪', 'probka testy beta eksperyment'],
        ['🐛', 'robak blad bug poprawka'], ['🔒', 'klodka zamkniety bezpieczenstwo'],
        ['🔓', 'otwarta klodka odblokowany'], ['🔑', 'klucz dostep haslo uprawnienia'],
        ['📌', 'pinezka przypiety wazne pin'], ['📢', 'megafon ogloszenie komunikat news'],
        ['🔔', 'dzwonek powiadomienie alert'], ['💬', 'dymek komentarz czat rozmowa'],
        ['📝', 'notatka edycja wpis artykul'], ['📚', 'ksiazki poradnik dokumentacja wiedza'],
        ['📊', 'wykres statystyki dane raport'], ['📷', 'aparat zdjecie galeria screen'],
        ['✅', 'ptaszek gotowe rozwiazane ok tak'], ['❌', 'krzyzyk blad nie odrzucone'],
        ['⚠️', 'uwaga ostrzezenie warning'], ['❓', 'pytajnik pytanie pomoc'],
        ['❗', 'wykrzyknik pilne wazne'], ['🆕', 'nowosc new aktualizacja'],
        ['🔝', 'gora top najlepszy'], ['🏁', 'flaga meta koniec start'],
      ],
    },
  ];
  const VF_ALL_STD_EMOJIS = VF_EMOJI_CATEGORIES.flatMap((c) => c.emojis);

  function vfMountEmojiPanel(container, opts) {
    if (!container) return;
    const onPickUnicode = opts.onPickUnicode || (() => {});
    const onPickCustom = opts.onPickCustom || (() => {});
    const showHeader = Boolean(opts.showHeader);
    const onClose = opts.onClose || null;

    let activeCat = 'faces';
    let activeCustomCat = 'all';
    let query = '';

    const hasCustom = customEmojisList.length > 0;
    const customCats = Array.from(
      new Set(customEmojisList.map((ce) => String(ce.category || 'Społeczność').trim()).filter(Boolean))
    );

    container.innerHTML = `
      <div class="vf-emoji-panel">
        ${showHeader ? `
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:0.8125rem;">Emoji (${VF_ALL_STD_EMOJIS.length}${hasCustom ? ' + ' + customEmojisList.length + ' własnych' : ''})</strong>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-em-close>Zamknij</button>
          </div>
        ` : ''}
        <input type="search" class="vf-emoji-search" data-vf-em-search placeholder="Szukaj emoji (np. ogień, serce, kawa, gaming)..." autocomplete="off" />
        <div class="vf-emoji-cat-bar" data-vf-em-cats>
          ${VF_EMOJI_CATEGORIES.map((c) => `<button type="button" class="vf-emoji-cat-btn${c.id === activeCat ? ' is-active' : ''}" data-vf-em-cat="${esc(c.id)}" title="${esc(c.label)}">${c.icon}</button>`).join('')}
          ${hasCustom ? `<button type="button" class="vf-emoji-cat-btn" data-vf-em-cat="custom" title="Własne emoji społeczności" style="font-size:0.72rem;">Własne (${customEmojisList.length})</button>` : ''}
        </div>
        <div class="vf-emoji-cat-title" data-vf-em-title></div>
        <div class="vf-emoji-grid-scroll" data-vf-em-body></div>
      </div>`;

    const searchIn = container.querySelector('[data-vf-em-search]');
    const catBar = container.querySelector('[data-vf-em-cats]');
    const titleEl = container.querySelector('[data-vf-em-title]');
    const bodyEl = container.querySelector('[data-vf-em-body]');

    if (onClose) {
      container.querySelector('[data-vf-em-close]')?.addEventListener('click', (e) => {
        e.stopPropagation();
        onClose();
      });
    }

    const renderBody = () => {
      if (!bodyEl || !titleEl) return;
      const q = query.trim().toLowerCase();
      if (q) {
        const tokens = q.split(/\s+/).filter(Boolean);
        const stdHits = VF_ALL_STD_EMOJIS.filter(([ch, kw]) => {
          const hay = `${ch} ${kw}`.toLowerCase();
          return tokens.every((t) => hay.includes(t));
        });
        const custHits = customEmojisList.filter((ce) => {
          const hay = `${ce.code} ${ce.label || ''} ${ce.category || ''}`.toLowerCase();
          return tokens.every((t) => hay.includes(t));
        });
        titleEl.innerHTML = `<span>Wyniki wyszukiwania</span><span>${stdHits.length + custHits.length}</span>`;
        if (stdHits.length === 0 && custHits.length === 0) {
          bodyEl.innerHTML = `<div class="vf-muted" style="padding:18px 8px;text-align:center;font-size:0.78rem;">Brak emotikonek dla „${esc(query)}”</div>`;
          return;
        }
        const custHtml = custHits.length > 0
          ? `<div class="vf-custom-emoji-grid" style="margin-bottom:8px;">${custHits.map((ce) => `<button type="button" class="vf-custom-emoji-btn" data-vf-pick-custom="${esc(ce.code)}" title=":${esc(ce.code)}: ${esc(ce.label || '')}"><img src="${esc(ce.url)}" alt=":${esc(ce.code)}:" loading="lazy"><span>:${esc(ce.code)}:</span></button>`).join('')}</div>`
          : '';
        const stdHtml = stdHits.length > 0
          ? `<div class="vf-emoji-grid">${stdHits.map(([ch, kw]) => `<button type="button" class="vf-emoji-opt" data-vf-pick-std="${esc(ch)}" title="${esc(kw.split(' ')[0] || ch)}">${ch}</button>`).join('')}</div>`
          : '';
        bodyEl.innerHTML = custHtml + stdHtml;
        return;
      }

      if (activeCat === 'custom' && hasCustom) {
        const filteredCustom = activeCustomCat === 'all'
          ? customEmojisList
          : customEmojisList.filter((ce) => String(ce.category || 'Społeczność').trim() === activeCustomCat);
        titleEl.innerHTML = `<span>Własne emoji społeczności</span><span>${filteredCustom.length}</span>`;
        const catFilterHtml = customCats.length > 1
          ? `<div class="vf-custom-emoji-cats"><button type="button" class="vf-custom-cat-chip${activeCustomCat === 'all' ? ' is-active' : ''}" data-vf-custom-cat="all">Wszystkie (${customEmojisList.length})</button>${customCats.map((cat) => `<button type="button" class="vf-custom-cat-chip${activeCustomCat === cat ? ' is-active' : ''}" data-vf-custom-cat="${esc(cat)}">${esc(cat)}</button>`).join('')}</div>`
          : '';
        bodyEl.innerHTML = `${catFilterHtml}<div class="vf-custom-emoji-grid">${filteredCustom.map((ce) => `<button type="button" class="vf-custom-emoji-btn" data-vf-pick-custom="${esc(ce.code)}" title=":${esc(ce.code)}: ${esc(ce.label || '')}"><img src="${esc(ce.url)}" alt=":${esc(ce.code)}:" loading="lazy"><span>:${esc(ce.code)}:</span></button>`).join('')}</div>`;
        return;
      }

      const cat = VF_EMOJI_CATEGORIES.find((c) => c.id === activeCat) || VF_EMOJI_CATEGORIES[0];
      titleEl.innerHTML = `<span>${esc(cat.label)}</span><span>${cat.emojis.length}</span>`;
      bodyEl.innerHTML = `<div class="vf-emoji-grid">${cat.emojis.map(([ch, kw]) => `<button type="button" class="vf-emoji-opt" data-vf-pick-std="${esc(ch)}" title="${esc(kw.split(' ')[0] || ch)}">${ch}</button>`).join('')}</div>`;
    };

    searchIn?.addEventListener('click', (e) => e.stopPropagation());
    searchIn?.addEventListener('input', () => {
      query = searchIn.value || '';
      renderBody();
    });

    catBar?.addEventListener('click', (e) => {
      const btn = e.target?.closest?.('[data-vf-em-cat]');
      if (!btn) return;
      e.stopPropagation();
      activeCat = btn.getAttribute('data-vf-em-cat') || 'faces';
      query = '';
      if (searchIn) searchIn.value = '';
      catBar.querySelectorAll('[data-vf-em-cat]').forEach((b) => b.classList.toggle('is-active', b === btn));
      renderBody();
    });

    bodyEl?.addEventListener('click', (e) => {
      const catChip = e.target?.closest?.('[data-vf-custom-cat]');
      if (catChip) {
        e.stopPropagation();
        activeCustomCat = catChip.getAttribute('data-vf-custom-cat') || 'all';
        renderBody();
        return;
      }
      const stdBtn = e.target?.closest?.('[data-vf-pick-std]');
      if (stdBtn) {
        e.stopPropagation();
        const ch = stdBtn.getAttribute('data-vf-pick-std') || '';
        if (ch) onPickUnicode(ch);
        return;
      }
      const custBtn = e.target?.closest?.('[data-vf-pick-custom]');
      if (custBtn) {
        e.stopPropagation();
        const code = custBtn.getAttribute('data-vf-pick-custom') || '';
        const found = customEmojisList.find((x) => x.code === code);
        if (found) onPickCustom(found);
      }
    });

    renderBody();
  }

  const buildKlipyFigureHtml = (rawUrl, captionText) => {
    let url;
    try {
      url = new URL(rawUrl.trim());
    } catch {
      return null;
    }
    if (!['https:', 'http:'].includes(url.protocol)) return null;
    const host = url.hostname.toLowerCase();
    const isKlipyHost = host === 'klipy.com' || host.endsWith('.klipy.com');
    if (!isKlipyHost) return null;

    const cleanUrl = url.toString();
    const path = url.pathname.toLowerCase();
    const title = esc((captionText || 'Klip z Klipy.com').slice(0, 80));

    if (/\.(mp4|webm)$/i.test(path)) {
      return `<figure class="vf-klipy-embed"><video autoplay loop muted playsinline controls src="${esc(cleanUrl)}"></video><figcaption class="vf-klipy-caption"><span>${title}</span><span>Klipy.com</span></figcaption></figure><p><br></p>`;
    }
    if (/\.(gif|webp|png|jpe?g)$/i.test(path) || host.startsWith('static')) {
      return `<figure class="vf-klipy-embed"><img src="${esc(cleanUrl)}" alt="${title}" loading="lazy" /><figcaption class="vf-klipy-caption"><span>${title}</span><span>Klipy.com</span></figcaption></figure><p><br></p>`;
    }
    const embedSrc = path.startsWith('/embed/')
      ? cleanUrl
      : `https://klipy.com/embed${url.pathname.startsWith('/') ? url.pathname : '/' + url.pathname}`;
    return `<figure class="vf-klipy-embed"><iframe src="${esc(embedSrc)}" loading="lazy" referrerpolicy="no-referrer" sandbox="allow-scripts allow-same-origin"></iframe><figcaption class="vf-klipy-caption"><span>${title}</span><a href="${esc(cleanUrl)}" target="_blank" rel="noopener noreferrer">Klipy.com</a></figcaption></figure><p><br></p>`;
  };

  const buildResponsiveImageHtml = (rawUrl, altText, sizeKey) => {
    let url;
    try {
      url = new URL(String(rawUrl || '').trim());
    } catch {
      return null;
    }
    if (!['https:', 'http:'].includes(url.protocol)) return null;
    const sizeCls = sizeKey === 'sm' ? 'vf-img-sm' : sizeKey === 'full' ? 'vf-img-full' : 'vf-img-md';
    const altClean = String(altText || '').trim().slice(0, 140);
    const safeAlt = esc(altClean || 'Obraz w poście');
    const captionHtml = altClean ? `<figcaption class="vf-img-caption">${safeAlt}</figcaption>` : '';
    return `<figure class="vf-img-figure ${sizeCls}"><img src="${esc(url.toString())}" alt="${safeAlt}" class="${sizeCls}" loading="lazy" />${captionHtml}</figure><p><br></p>`;
  };

  const buildYouTubeFigureHtml = (rawInput) => {
    const trimmed = String(rawInput || '').trim();
    if (!trimmed) return null;
    let id = '';
    let isShort = false;
    if (/^[A-Za-z0-9_-]{11}$/.test(trimmed)) {
      id = trimmed;
    } else {
      let url;
      try {
        url = new URL(trimmed);
      } catch {
        return null;
      }
      if (!['https:', 'http:'].includes(url.protocol)) return null;
      const host = url.hostname.toLowerCase().replace(/^www\./, '');
      if (host === 'youtu.be') {
        id = url.pathname.split('/').filter(Boolean)[0] || '';
      } else if (host === 'youtube.com' || host === 'm.youtube.com' || host === 'youtube-nocookie.com') {
        const segs = url.pathname.split('/').filter(Boolean);
        if (url.pathname === '/watch') {
          id = url.searchParams.get('v') || '';
        } else if (segs[0] === 'shorts' && segs[1]) {
          id = segs[1];
          isShort = true;
        } else if ((segs[0] === 'embed' || segs[0] === 'live') && segs[1]) {
          id = segs[1];
        }
      }
    }
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return null;
    const embedSrc = `https://www.youtube-nocookie.com/embed/${id}`;
    const watchHref = isShort ? `https://www.youtube.com/shorts/${id}` : `https://www.youtube.com/watch?v=${id}`;
    const figCls = isShort ? 'vf-media-embed vf-embed-youtube-shorts' : 'vf-media-embed vf-embed-youtube';
    const ratioCls = isShort ? 'vf-embed-ratio vf-ratio-9x16' : 'vf-embed-ratio vf-ratio-16x9';
    return `<figure class="${figCls}"><div class="${ratioCls}"><iframe src="${embedSrc}" title="Odtwarzacz YouTube" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen sandbox="allow-scripts allow-same-origin allow-popups allow-presentation"></iframe></div><figcaption class="vf-embed-caption"><span>YouTube${isShort ? ' Shorts' : ''}</span><a href="${watchHref}" target="_blank" rel="noopener noreferrer">Otwórz w YouTube</a></figcaption></figure><p><br></p>`;
  };

  const buildTikTokFigureHtml = (rawInput) => {
    const trimmed = String(rawInput || '').trim();
    if (!trimmed) return null;
    let id = '';
    if (/^\d{15,22}$/.test(trimmed)) {
      id = trimmed;
    } else {
      let url;
      try {
        url = new URL(trimmed);
      } catch {
        return null;
      }
      if (!['https:', 'http:'].includes(url.protocol)) return null;
      const host = url.hostname.toLowerCase().replace(/^www\./, '');
      if (host !== 'tiktok.com' && host !== 'm.tiktok.com') return null;
      const m = url.pathname.match(/\/(?:video|embed\/v2|v)\/(\d{15,22})(?:\/|$|\.)/);
      if (m) id = m[1];
    }
    if (!/^\d{15,22}$/.test(id)) return null;
    const embedSrc = `https://www.tiktok.com/embed/v2/${id}`;
    const sourceUrl = `https://www.tiktok.com/video/${id}`;
    return `<figure class="vf-media-embed vf-embed-tiktok"><div class="vf-embed-ratio vf-ratio-tiktok"><iframe src="${embedSrc}" title="Odtwarzacz TikTok" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="encrypted-media; picture-in-picture" allowfullscreen sandbox="allow-scripts allow-same-origin allow-popups allow-presentation"></iframe></div><figcaption class="vf-embed-caption"><span>TikTok</span><a href="${sourceUrl}" target="_blank" rel="noopener noreferrer">Otwórz na TikTok</a></figcaption></figure><p><br></p>`;
  };

  const ATOMIC_EMBED_SELECTOR =
    'figure.vf-media-embed, figure.vf-klipy-embed, figure.vf-img-figure, figure.vf-link-embed';

  const buildLinkCardFigureHtml = (rawUrl) => {
    let url;
    try {
      url = new URL(String(rawUrl || '').trim());
    } catch {
      return null;
    }
    if (!['https:', 'http:'].includes(url.protocol)) return null;
    const host = url.hostname.replace(/^www\./i, '');
    if (!host || (!host.includes('.') && host !== 'localhost')) return null;
    const fullUrl = url.toString();
    const displayPath = `${host}${url.pathname === '/' ? '' : url.pathname}${url.search}`.slice(0, 140);
    return `<figure class="vf-media-embed vf-link-embed"><div class="vf-link-embed-body"><span class="vf-link-embed-host">${esc(host)}</span><span class="vf-link-embed-url">${esc(displayPath)}</span></div><figcaption class="vf-embed-caption"><span>Link zewnętrzny</span><a href="${esc(fullUrl)}" target="_blank" rel="noopener noreferrer">Otwórz link</a></figcaption></figure>`;
  };

  const extractSingleUrlFromClipboard = (plainData, htmlData) => {
    const trimmedPlain = stripBidiAndControl(plainData || '').trim();
    const isSinglePlainUrl = /^https?:\/\/[^\s<>"']{4,2000}$/i.test(trimmedPlain);

    if (isSinglePlainUrl) {
      if (!htmlData || !String(htmlData).trim()) return trimmedPlain;
      try {
        const doc = new DOMParser().parseFromString(htmlData, 'text/html');
        const textOnly = (doc.body.textContent || '').trim();
        const links = doc.body.querySelectorAll('a[href]');
        const hasMedia = Boolean(doc.body.querySelector('img, video, iframe, figure, table, pre, ul, ol'));
        if (!hasMedia && (textOnly === trimmedPlain || (links.length === 1 && textOnly.length <= trimmedPlain.length + 120))) {
          const href = links.length === 1 ? (links[0].getAttribute('href') || '').trim() : '';
          if (href && /^https?:\/\//i.test(href)) return href;
          return trimmedPlain;
        }
      } catch {
        return trimmedPlain;
      }
    }

    if (!trimmedPlain && htmlData) {
      try {
        const doc = new DOMParser().parseFromString(htmlData, 'text/html');
        const links = doc.body.querySelectorAll('a[href]');
        if (links.length === 1) {
          const href = (links[0].getAttribute('href') || '').trim();
          const bodyText = (doc.body.textContent || '').trim();
          const linkText = (links[0].textContent || '').trim();
          if (/^https?:\/\/[^\s<>"']{4,2000}$/i.test(href) && bodyText === linkText) {
            return href;
          }
        }
      } catch {
        return null;
      }
    }

    return null;
  };

  const resolveAutoEmbed = (rawUrl, isInlineContext) => {
    const trimmed = String(rawUrl || '').trim();
    let parsed;
    try {
      parsed = new URL(trimmed);
    } catch {
      return null;
    }
    if (!['https:', 'http:'].includes(parsed.protocol)) return null;

    const ytHtml = buildYouTubeFigureHtml(trimmed);
    if (ytHtml) {
      const isShort = ytHtml.includes('vf-embed-youtube-shorts');
      return { html: ytHtml, label: isShort ? 'YouTube Shorts' : 'YouTube', isBlock: true };
    }

    const ttHtml = buildTikTokFigureHtml(trimmed);
    if (ttHtml) {
      return { html: ttHtml, label: 'TikTok', isBlock: true };
    }

    const host = parsed.hostname.toLowerCase();
    if (host === 'klipy.com' || host.endsWith('.klipy.com')) {
      const klipyHtml = buildKlipyFigureHtml(trimmed, 'Klipy.com');
      if (klipyHtml) return { html: klipyHtml, label: 'Klipy.com', isBlock: true };
    }

    if (/\.(?:png|jpe?g|webp|gif|avif)$/i.test(parsed.pathname)) {
      const imgHtml = buildResponsiveImageHtml(trimmed, '', 'md');
      if (imgHtml) return { html: imgHtml, label: 'Obrazek', isBlock: true };
    }

    const cleanHost = host.replace(/^www\./i, '');
    if (!cleanHost || (!cleanHost.includes('.') && cleanHost !== 'localhost')) return null;

    if (!isInlineContext) {
      const cardHtml = buildLinkCardFigureHtml(parsed.toString());
      if (cardHtml) return { html: cardHtml, label: cleanHost, isBlock: true };
    }

    const safeHref = esc(parsed.toString());
    return {
      html: `<a href="${safeHref}" target="_blank" rel="noopener noreferrer">${safeHref}</a>`,
      label: 'Link',
      isBlock: false,
    };
  };

  const getEmbedKindLabel = (fig) => {
    if (fig.classList.contains('vf-embed-youtube-shorts')) return 'YouTube Shorts';
    if (fig.classList.contains('vf-embed-youtube')) return 'YouTube';
    if (fig.classList.contains('vf-embed-tiktok')) return 'TikTok';
    if (fig.classList.contains('vf-klipy-embed')) return 'Klipy.com';
    if (fig.classList.contains('vf-img-figure')) return 'Obraz';
    if (fig.classList.contains('vf-link-embed')) return 'Link';
    return 'Osadzenie';
  };

  const getEmbedSourceUrl = (fig) => {
    const candidates = [
      fig.querySelector('figcaption a[href]')?.getAttribute('href'),
      fig.querySelector('a[href]')?.getAttribute('href'),
      fig.querySelector('img[src]')?.getAttribute('src'),
      fig.querySelector('video[src]')?.getAttribute('src'),
      fig.querySelector('iframe[src]')?.getAttribute('src'),
    ];
    for (const raw of candidates) {
      const trimmed = String(raw || '').trim();
      if (/^https?:\/\//i.test(trimmed)) return trimmed;
    }
    return null;
  };

  const hydrateAtomicEmbeds = (root) => {
    if (!root) return;
    root.querySelectorAll(ATOMIC_EMBED_SELECTOR).forEach((fig) => {
      fig.setAttribute('contenteditable', 'false');
      fig.setAttribute('draggable', 'false');
      fig.setAttribute('data-vf-atomic-embed', '1');

      if (!fig.querySelector(':scope > [data-vf-editor-embed-bar="1"]')) {
        const bar = document.createElement('div');
        bar.className = 'vf-editor-embed-bar';
        bar.setAttribute('data-vf-editor-embed-bar', '1');
        bar.setAttribute('contenteditable', 'false');

        const kindSpan = document.createElement('span');
        kindSpan.className = 'vf-editor-embed-kind';
        kindSpan.textContent = getEmbedKindLabel(fig);
        bar.appendChild(kindSpan);

        const actions = document.createElement('div');
        actions.className = 'vf-editor-embed-actions';

        const sourceUrl = getEmbedSourceUrl(fig);
        if (sourceUrl) {
          const unlinkBtn = document.createElement('button');
          unlinkBtn.type = 'button';
          unlinkBtn.className = 'vf-editor-embed-btn';
          unlinkBtn.setAttribute('data-vf-embed-action', 'unlink');
          unlinkBtn.title = 'Zamień osadzenie na zwykły klikalny link';
          unlinkBtn.textContent = 'Zamień na link';
          actions.appendChild(unlinkBtn);
        }

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'vf-editor-embed-btn is-danger';
        removeBtn.setAttribute('data-vf-embed-action', 'remove');
        removeBtn.title = 'Usuń osadzenie';
        removeBtn.textContent = 'Usuń';
        actions.appendChild(removeBtn);

        bar.appendChild(actions);
        fig.insertBefore(bar, fig.firstChild);
      }
    });

    if (root.lastElementChild && root.lastElementChild.matches(ATOMIC_EMBED_SELECTOR)) {
      const p = document.createElement('p');
      p.appendChild(document.createElement('br'));
      root.appendChild(p);
    }
  };

  const serializeCleanSurfaceHtml = (root) => {
    const clone = root.cloneNode(true);
    clone.querySelectorAll('[data-vf-editor-embed-bar], [data-vf-code-copy], .vf-code-copy-btn, .vf-code-copy').forEach((el) => el.remove());
    clone.querySelectorAll('.vf-pre-wrap, .vf-code-wrap').forEach((wrap) => {
      const parent = wrap.parentNode;
      if (!parent) return;
      while (wrap.firstChild) {
        parent.insertBefore(wrap.firstChild, wrap);
      }
      wrap.remove();
    });
    clone.querySelectorAll(ATOMIC_EMBED_SELECTOR).forEach((fig) => {
      fig.removeAttribute('contenteditable');
      fig.removeAttribute('draggable');
      fig.removeAttribute('data-vf-atomic-embed');
    });
    return clone.innerHTML;
  };

  const normalizeSafeCssColor = (raw) => {
    const val = String(raw || '').trim().toLowerCase();
    if (/^#[0-9a-f]{6}$/.test(val)) return val;
    const sh = val.match(/^#([0-9a-f])([0-9a-f])([0-9a-f])$/);
    if (sh) return `#${sh[1]}${sh[1]}${sh[2]}${sh[2]}${sh[3]}${sh[3]}`;
    const rgb = val.match(/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/);
    if (rgb) {
      const r = Number(rgb[1]);
      const g = Number(rgb[2]);
      const b = Number(rgb[3]);
      if (r <= 255 && g <= 255 && b <= 255) {
        return `#${[r, g, b].map((c) => c.toString(16).padStart(2, '0')).join('')}`;
      }
    }
    return null;
  };

  const stripBidiAndControl = (str) =>
    String(str || '').replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F\u007F\u202A-\u202E\u2066-\u2069\u200E\u200F]/g, '');

  const sanitizeSafeColorStyle = (rawStyle, allowBg, allowMentionTypo = false) => {
    const raw = String(rawStyle || '');
    if (/(?:url\s*\(|expression\s*\(|@import|javascript:|vbscript:)/i.test(raw)) return '';
    const kept = [];
    raw.split(';').forEach((part) => {
      const idx = part.indexOf(':');
      if (idx === -1) return;
      const prop = part.slice(0, idx).trim().toLowerCase();
      const rawVal = part.slice(idx + 1).trim();
      if (prop === 'color' || (allowBg && prop === 'background-color')) {
        const val = normalizeSafeCssColor(rawVal);
        if (val) kept.push(`${prop}:${val}`);
        return;
      }
      if (allowMentionTypo) {
        if (prop === 'font-weight' && /^(?:bold|bolder|normal|[4-9]00)$/i.test(rawVal)) {
          kept.push(`font-weight:${rawVal.toLowerCase()}`);
        } else if (prop === 'font-style' && /^(?:italic|normal)$/i.test(rawVal)) {
          kept.push(`font-style:${rawVal.toLowerCase()}`);
        } else if (prop === 'text-decoration' && /^(?:underline|none)$/i.test(rawVal)) {
          kept.push(`text-decoration:${rawVal.toLowerCase()}`);
        } else if (prop === 'text-shadow' && /^[0-9px\s.,#a-fA-Frgb()\-]{3,60}$/i.test(rawVal)) {
          kept.push(`text-shadow:${rawVal}`);
        }
      }
    });
    return kept.join(';');
  };

  const sanitizePostPreviewFragment = (rawHtml) => {
    const parser = new DOMParser();
    const doc = parser.parseFromString(`<div>${stripBidiAndControl(String(rawHtml || '')).slice(0, 50000)}</div>`, 'text/html');
    const root = doc.body.firstElementChild;
    const out = document.createDocumentFragment();
    if (!root) return out;

    const ALLOWED_TAGS = new Set([
      'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'mark',
      'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'a', 'img',
      'h2', 'h3', 'h4', 'hr', 'span', 'div', 'details', 'summary',
      'figure', 'figcaption', 'video', 'source', 'iframe',
    ]);
    const ALLOWED_CLASSES = new Set([
      'vf-mention', 'vf-callout', 'vf-custom-emoji', 'vf-klipy-embed', 'vf-klipy-caption',
      'vf-media-embed', 'vf-embed-youtube', 'vf-embed-youtube-shorts', 'vf-embed-tiktok',
      'vf-link-embed', 'vf-link-embed-body', 'vf-link-embed-host', 'vf-link-embed-url',
      'vf-embed-ratio', 'vf-ratio-16x9', 'vf-ratio-9x16', 'vf-ratio-tiktok', 'vf-embed-caption',
      'vf-img-figure', 'vf-img-caption', 'vf-img-fit', 'vf-img-sm', 'vf-img-md', 'vf-img-full',
      'vf-align-left', 'vf-align-center', 'vf-align-right',
    ]);
    const isSafeEmbed = (src) =>
      /^https:\/\/(?:www\.)?youtube(?:-nocookie)?\.com\/embed\/[A-Za-z0-9_-]{11}(?:\?[a-zA-Z0-9_=&-]+)?$/.test(src) ||
      /^https:\/\/(?:www\.)?tiktok\.com\/embed\/v2\/\d{15,22}$/.test(src) ||
      /^https:\/\/(?:www\.)?klipy\.com\/embed\/[a-zA-Z0-9_/?=&.%-]+$/i.test(src);

    const cleanNode = (node) => {
      if (node.nodeType === Node.TEXT_NODE) {
        const text = stripBidiAndControl(node.textContent || '');
        if (customEmojiMap.size > 0 && /:([a-z0-9_]{2,32}):/i.test(text)) {
          const frag = document.createDocumentFragment();
          text.split(/(:[a-z0-9_]{2,32}:)/gi).forEach((part) => {
            const m = part.match(/^:([a-z0-9_]{2,32}):$/i);
            if (m) {
              const ce = customEmojiMap.get(m[1].toLowerCase());
              if (ce && ce.url && (/^https?:\/\//i.test(ce.url) || (ce.url.startsWith('/') && !ce.url.startsWith('//')))) {
                const img = document.createElement('img');
                img.src = ce.url;
                img.alt = part;
                img.className = 'vf-custom-emoji';
                img.loading = 'lazy';
                frag.appendChild(img);
                return;
              }
            }
            frag.appendChild(document.createTextNode(part));
          });
          return frag;
        }
        return document.createTextNode(text);
      }
      if (node.nodeType !== Node.ELEMENT_NODE) return document.createTextNode('');
      if (
        node.hasAttribute('data-vf-editor-embed-bar') ||
        (node.getAttribute('class') || '').split(/\s+/).includes('vf-editor-embed-bar')
      ) {
        return document.createTextNode('');
      }
      const tag = node.tagName.toLowerCase();
      if (tag === 'script' || tag === 'style' || tag === 'object' || tag === 'embed' || tag === 'svg' || tag === 'form') {
        return document.createTextNode('');
      }
      if (tag === 'font') {
        const span = document.createElement('span');
        const hex = normalizeSafeCssColor(node.getAttribute('color') || '');
        if (hex) span.setAttribute('style', `color:${hex}`);
        Array.from(node.childNodes).forEach((ch) => span.appendChild(cleanNode(ch)));
        return span;
      }
      if (tag === 'iframe') {
        const src = (node.getAttribute('src') || '').trim();
        if (!isSafeEmbed(src)) return document.createTextNode('');
      }
      if (!ALLOWED_TAGS.has(tag)) {
        const frag = document.createDocumentFragment();
        Array.from(node.childNodes).forEach((ch) => frag.appendChild(cleanNode(ch)));
        return frag;
      }

      const el = document.createElement(tag);
      const rawCls = (node.getAttribute('class') || '').trim();
      if (rawCls) {
        const keptCls = rawCls.split(/\s+/).filter((c) => ALLOWED_CLASSES.has(c)).join(' ');
        if (keptCls) el.setAttribute('class', keptCls);
      }
      const isMentionLink = tag === 'a' && el.classList.contains('vf-mention');
      if (tag === 'span' || tag === 'mark' || tag === 'a') {
        const cleanStyle = sanitizeSafeColorStyle(node.getAttribute('style') || '', tag === 'span' || tag === 'mark', isMentionLink);
        if (cleanStyle) el.setAttribute('style', cleanStyle);
      }
      if (tag === 'a') {
        const href = (node.getAttribute('href') || '').trim();
        if (/^https?:\/\//i.test(href) || (href.startsWith('/') && !href.startsWith('//')) || href.startsWith('#')) {
          el.setAttribute('href', href);
          el.setAttribute('rel', 'noopener noreferrer');
          if (/^https?:\/\//i.test(href)) el.setAttribute('target', '_blank');
        }
        const titleAttr = (node.getAttribute('title') || '').trim();
        if (titleAttr) el.setAttribute('title', stripBidiAndControl(titleAttr).slice(0, 120));
        const mentionId = (node.getAttribute('data-mention-id') || '').trim();
        if (/^\d+$/.test(mentionId)) el.setAttribute('data-mention-id', mentionId);
      } else if (tag === 'img') {
        const src = (node.getAttribute('src') || '').trim();
        if (/^https?:\/\//i.test(src) || (src.startsWith('/') && !src.startsWith('//'))) {
          el.setAttribute('src', src);
          el.setAttribute('alt', (node.getAttribute('alt') || '').slice(0, 140));
          el.setAttribute('loading', 'lazy');
        } else {
          return document.createTextNode('');
        }
      } else if (tag === 'iframe') {
        el.setAttribute('src', (node.getAttribute('src') || '').trim());
        el.setAttribute('title', (node.getAttribute('title') || 'Osadzone wideo').slice(0, 80));
        el.setAttribute('loading', 'lazy');
        el.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
        el.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups allow-presentation');
      } else if (tag === 'video' || tag === 'source') {
        const src = (node.getAttribute('src') || '').trim();
        if (/^https:\/\/static[0-9]*\.klipy\.com\//i.test(src)) {
          el.setAttribute('src', src);
          if (tag === 'video') {
            el.setAttribute('controls', '');
            el.setAttribute('muted', '');
            el.setAttribute('playsinline', '');
          }
        }
      }
      Array.from(node.childNodes).forEach((ch) => el.appendChild(cleanNode(ch)));
      return el;
    };

    Array.from(root.childNodes).forEach((ch) => out.appendChild(cleanNode(ch)));
    return out;
  };

  const edSvg = (pathD, w = 15) =>
    `<svg width="${w}" height="${w}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${pathD}</svg>`;

  const editorIcons = {
    h3: edSvg('<path d="M4 12h8"/><path d="M4 18V6"/><path d="M12 18V6"/><path d="M17.5 10.5c1.7-1 3.5 0 3.5 1.5a2 2 0 0 1-2 2"/><path d="M17 17.5c2 1.5 4 .3 4-1.5a2 2 0 0 0-2-2"/>'),
    bold: edSvg('<path d="M14 12a4 4 0 0 0 0-8H6v8"/><path d="M15 20a4 4 0 0 0 0-8H6v8Z"/>'),
    italic: edSvg('<line x1="19" x2="10" y1="4" y2="4"/><line x1="14" x2="5" y1="20" y2="20"/><line x1="15" x2="9" y1="4" y2="20"/>'),
    underline: edSvg('<path d="M6 4v6a6 6 0 0 0 12 0V4"/><line x1="4" x2="20" y1="20" y2="20"/>'),
    strike: edSvg('<path d="M16 4H9a3 3 0 0 0-2.83 4"/><path d="M14 12a4 4 0 0 1 0 8H6"/><line x1="4" x2="20" y1="12" y2="12"/>'),
    palette: edSvg('<circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/>'),
    alignLeft: edSvg('<line x1="21" x2="3" y1="6" y2="6"/><line x1="15" x2="3" y1="12" y2="12"/><line x1="17" x2="3" y1="18" y2="18"/>'),
    alignCenter: edSvg('<line x1="21" x2="3" y1="6" y2="6"/><line x1="17" x2="7" y1="12" y2="12"/><line x1="19" x2="5" y1="18" y2="18"/>'),
    alignRight: edSvg('<line x1="21" x2="3" y1="6" y2="6"/><line x1="21" x2="9" y1="12" y2="12"/><line x1="21" x2="7" y1="18" y2="18"/>'),
    ul: edSvg('<line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/>'),
    ol: edSvg('<line x1="10" x2="21" y1="6" y2="6"/><line x1="10" x2="21" y1="12" y2="12"/><line x1="10" x2="21" y1="18" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/>'),
    quote: edSvg('<path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/>'),
    code: edSvg('<path d="m18 16 4-4-4-4"/><path d="m6 8-4 4 4 4"/><path d="m14.5 4-5 16"/>'),
    callout: edSvg('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 12h.01"/><path d="M12 12h.01"/><path d="M16 12h.01"/>'),
    spoiler: edSvg('<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c7 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/><line x1="2" x2="22" y1="2" y2="22"/>'),
    hr: edSvg('<path d="M5 12h14"/>'),
    link: edSvg('<path d="M9 17H7A5 5 0 0 1 7 7h2"/><path d="M15 7h2a5 5 0 1 1 0 10h-2"/><line x1="8" x2="16" y1="12" y2="12"/>'),
    image: edSvg('<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>'),
    youtube: edSvg('<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>'),
    tiktok: edSvg('<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>'),
    emoji: edSvg('<circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/>'),
    klipy: edSvg('<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 3v18"/><path d="M3 7.5h4"/><path d="M3 12h18"/><path d="M3 16.5h4"/><path d="M17 3v18"/><path d="M17 7.5h4"/><path d="M17 16.5h4"/>'),
    mention: edSvg('<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>'),
    blocks: edSvg('<path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>', 13),
    clearFmt: edSvg('<path d="M4 7V4h16v3"/><path d="M5 20h6"/><path d="M13 4 8 20"/><path d="m15 15 5 5"/><path d="m20 15-5 5"/>'),
    pen: edSvg('<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/>', 12),
    eye: edSvg('<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>', 12),
  };

  const editors = new Map();

  document.querySelectorAll('textarea[data-vf-wysiwyg]').forEach((textarea) => {
    const form = textarea.closest('form');
    const draftKey =
      'vf-php-draft-' +
      window.location.pathname +
      '-' +
      (textarea.hasAttribute('data-vf-reply-editor') ? 'reply' : form?.getAttribute('action') || 'post');

    const wrap = document.createElement('div');
    wrap.className = 'vf-editor';

    const toolbar = document.createElement('div');
    toolbar.className = 'vf-editor-toolbar';

    const toolbarTools = document.createElement('div');
    toolbarTools.className = 'vf-editor-tools';

    const toolbarGroups = [
      [
        { icon: editorIcons.h3, title: 'Nagłówek sekcji (H3)', cmd: 'formatBlock', val: 'h3' },
        { icon: editorIcons.bold, title: 'Pogrubienie (Ctrl+B)', cmd: 'bold', val: null },
        { icon: editorIcons.italic, title: 'Kursywa (Ctrl+I)', cmd: 'italic', val: null },
        { icon: editorIcons.underline, title: 'Podkreślenie (Ctrl+U)', cmd: 'underline', val: null },
        { icon: editorIcons.strike, title: 'Przekreślenie', cmd: 'strikeThrough', val: null },
        { icon: editorIcons.palette, title: 'Kolor tekstu i zakreślacz', cmd: 'color', val: null },
      ],
      [
        { icon: editorIcons.alignLeft, title: 'Wyrównaj do lewej', cmd: 'alignLeft', val: null },
        { icon: editorIcons.alignCenter, title: 'Wyśrodkuj akapit', cmd: 'alignCenter', val: null },
        { icon: editorIcons.alignRight, title: 'Wyrównaj do prawej', cmd: 'alignRight', val: null },
      ],
      [
        { icon: editorIcons.ul, title: 'Lista punktowana', cmd: 'insertUnorderedList', val: null },
        { icon: editorIcons.ol, title: 'Lista numerowana', cmd: 'insertOrderedList', val: null },
        { icon: editorIcons.quote, title: 'Cytat blokowy', cmd: 'formatBlock', val: 'blockquote' },
        { icon: editorIcons.code, title: 'Blok kodu (PHP / SQL)', cmd: 'insertHTML', val: '<pre><code>// Wklej kod PHP lub zapytanie SQL...</code></pre><p><br></p>' },
      ],
      [
        { icon: editorIcons.callout, title: 'Wyróżnienie / Notatka', cmd: 'insertHTML', val: '<div class="vf-callout"><strong>Wskazówka:</strong> Ważna informacja dla czytelników wątku.</div><p><br></p>' },
        { icon: editorIcons.spoiler, title: 'Spoiler / Sekcja rozwijana', cmd: 'insertHTML', val: '<details><summary>Ukryta treść (kliknij, aby rozwinąć)</summary><p>Wpisz ukryte szczegóły lub logi...</p></details><p><br></p>' },
        { icon: editorIcons.hr, title: 'Linia podziału', cmd: 'insertHorizontalRule', val: null },
        { icon: editorIcons.link, title: 'Wstaw odnośnik', cmd: 'link', val: null },
        { icon: editorIcons.image, title: 'Wstaw responsywny obrazek z rozmiarem', cmd: 'image', val: null },
        { icon: editorIcons.youtube, text: 'YouTube', title: 'Osadź wideo YouTube (Frame 16:9 lub Shorts)', cmd: 'youtube', val: null, tone: 'youtube' },
        { icon: editorIcons.tiktok, text: 'TikTok', title: 'Osadź wideo TikTok (Frame 9:16)', cmd: 'tiktok', val: null, tone: 'tiktok' },
        { icon: editorIcons.emoji, title: 'Wstaw emoji', cmd: 'emoji', val: null },
        { icon: editorIcons.klipy, text: 'Klipy', title: 'Wstaw GIF lub klip z Klipy.com', cmd: 'klipy', val: null, tone: 'klipy' },
        { icon: editorIcons.mention, text: 'Wzmianka', title: 'Wspomnij użytkownika (@)', cmd: 'mention', val: null, tone: 'mention' },
        { icon: editorIcons.blocks, text: 'Bloki /', title: 'Menu bloków (lub wpisz /)', cmd: 'slash', val: null, tone: 'pill' },
        { icon: editorIcons.clearFmt, title: 'Wyczyść formatowanie', cmd: 'removeFormat', val: null },
      ],
    ];

    const modeSwitch = document.createElement('div');
    modeSwitch.className = 'vf-editor-mode-switch';
    const visualBtn = document.createElement('button');
    visualBtn.type = 'button';
    visualBtn.className = 'vf-editor-mode-btn is-active';
    visualBtn.innerHTML = `${editorIcons.pen}<span>Edytor</span>`;
    const previewBtn = document.createElement('button');
    previewBtn.type = 'button';
    previewBtn.className = 'vf-editor-mode-btn';
    previewBtn.innerHTML = `${editorIcons.eye}<span>Podgląd</span>`;
    modeSwitch.appendChild(visualBtn);
    modeSwitch.appendChild(previewBtn);

    const surface = document.createElement('div');
    surface.className = 'vf-editor-surface vf-post-content';
    surface.contentEditable = 'true';
    surface.setAttribute('data-placeholder', textarea.getAttribute('placeholder') || 'Napisz wiadomość... Wpisz / dla bloków lub @ aby wspomnieć użytkownika.');

    const previewPane = document.createElement('div');
    previewPane.className = 'vf-editor-preview vf-post-content';
    previewPane.hidden = true;

    let initialHtml = textarea.value.trim();
    if (!initialHtml && !textarea.hasAttribute('data-vf-modtpl-editor')) {
      try {
        const savedDraft = localStorage.getItem(draftKey);
        if (savedDraft) initialHtml = savedDraft;
      } catch {}
    }
    surface.innerHTML = initialHtml || '<p><br></p>';
    hydrateAtomicEmbeds(surface);

    const footer = document.createElement('div');
    footer.className = 'vf-editor-footer';
    const leftFooter = document.createElement('span');
    leftFooter.className = 'vf-editor-footer-hints';
    const draftSpan = document.createElement('span');
    const clearDraftBtn = document.createElement('button');
    clearDraftBtn.type = 'button';
    clearDraftBtn.className = 'vf-editor-clear-btn';
    clearDraftBtn.textContent = 'Wyczyść';
    clearDraftBtn.hidden = true;
    leftFooter.appendChild(draftSpan);
    leftFooter.appendChild(clearDraftBtn);

    const countsSpan = document.createElement('span');
    countsSpan.className = 'vf-editor-counts';
    footer.appendChild(leftFooter);
    footer.appendChild(countsSpan);

    const mentionMenu = document.createElement('div');
    mentionMenu.className = 'vf-editor-menu';
    mentionMenu.style.display = 'none';

    const slashMenu = document.createElement('div');
    slashMenu.className = 'vf-editor-menu';
    slashMenu.style.display = 'none';

    const popover = document.createElement('div');
    popover.className = 'vf-editor-popover';
    popover.hidden = true;

    let savedRange = null;
    const saveSelection = () => {
      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0 && surface.contains(sel.anchorNode)) {
        savedRange = sel.getRangeAt(0).cloneRange();
      }
    };
    const restoreSelection = () => {
      surface.focus();
      if (!savedRange) return;
      const sel = window.getSelection();
      if (sel) {
        sel.removeAllRanges();
        sel.addRange(savedRange);
      }
    };

    const placeCaretInEl = (target, atEnd = true) => {
      const sel = window.getSelection();
      if (!sel || !target) return;
      const range = document.createRange();
      range.selectNodeContents(target);
      range.collapse(!atEnd);
      sel.removeAllRanges();
      sel.addRange(range);
    };

    const insertAtomicBlock = (figureHtml) => {
      surface.focus();
      const holder = document.createElement('div');
      holder.innerHTML = figureHtml;
      const fig = holder.querySelector('figure');
      if (!fig) return;
      const afterP = document.createElement('p');
      afterP.appendChild(document.createElement('br'));

      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0 && surface.contains(sel.anchorNode)) {
        const range = sel.getRangeAt(0);
        range.deleteContents();
        let block =
          range.startContainer.nodeType === Node.ELEMENT_NODE
            ? range.startContainer
            : range.startContainer.parentElement;
        while (block && block !== surface && block.parentElement !== surface) {
          block = block.parentElement;
        }
        if (block && block !== surface && block.parentElement === surface) {
          const txt = (block.textContent || '').replace(/\u00a0/g, '').trim();
          if (txt === '' && !block.matches(ATOMIC_EMBED_SELECTOR)) {
            block.replaceWith(fig, afterP);
          } else {
            block.after(fig, afterP);
          }
        } else {
          surface.appendChild(fig);
          surface.appendChild(afterP);
        }
      } else {
        surface.appendChild(fig);
        surface.appendChild(afterP);
      }
      hydrateAtomicEmbeds(surface);
      placeCaretInEl(afterP, false);
      syncTextarea();
    };

    const isSelectionInlineText = () => {
      const sel = window.getSelection();
      if (!sel || sel.rangeCount === 0 || !surface.contains(sel.anchorNode)) return false;
      const range = sel.getRangeAt(0);
      let block =
        range.startContainer.nodeType === Node.ELEMENT_NODE
          ? range.startContainer
          : range.startContainer.parentElement;
      while (block && block !== surface && block.parentElement !== surface) {
        block = block.parentElement;
      }
      const scope = block && block !== surface ? block : surface;
      const clone = scope.cloneNode(true);
      clone.querySelectorAll('[data-vf-editor-embed-bar], [data-vf-code-copy], .vf-code-copy-btn, .vf-code-copy').forEach((b) => b.remove());
      const rem = (clone.textContent || '')
        .replace(sel.toString(), '')
        .replace(/\u00a0/g, ' ')
        .trim();
      return rem.length > 0;
    };

    const hasRichMedia = () => Boolean(surface.querySelector('img, video, iframe, figure, pre, blockquote, details, hr'));

    const updateFooterAndDraft = (plain, hasMedia, cleanHtml) => {
      const words = plain ? plain.split(/\s+/).length : 0;
      const chars = plain.length;
      countsSpan.textContent = `${words} słów · ${chars} zn.`;
      try {
        if (plain || hasMedia) {
          localStorage.setItem(draftKey, cleanHtml);
          draftSpan.textContent = 'Szkic zapisany lokalnie · Ctrl+Enter wysyła';
          clearDraftBtn.hidden = false;
        } else {
          localStorage.removeItem(draftKey);
          draftSpan.textContent = 'Wklej link, aby osadzić automatycznie · / bloki · @ wzmianka · Ctrl+Enter wysyła';
          clearDraftBtn.hidden = true;
        }
      } catch {
        draftSpan.textContent = 'Wklej link, aby osadzić automatycznie · / bloki · @ wzmianka · Ctrl+Enter wysyła';
        clearDraftBtn.hidden = true;
      }
    };

    const syncTextarea = () => {
      hydrateAtomicEmbeds(surface);
      const cleanHtml = serializeCleanSurfaceHtml(surface);
      const textClone = surface.cloneNode(true);
      textClone.querySelectorAll('[data-vf-editor-embed-bar], [data-vf-code-copy], .vf-code-copy-btn, .vf-code-copy').forEach((b) => b.remove());
      const textOnly = (textClone.textContent || '').replace(/\u00a0/g, ' ').trim();
      const media = hasRichMedia();
      textarea.value = textOnly === '' && !media ? '' : cleanHtml;
      updateFooterAndDraft(textOnly, media, cleanHtml);
    };

    clearDraftBtn.addEventListener('click', () => {
      surface.innerHTML = '<p><br></p>';
      try { localStorage.removeItem(draftKey); } catch {}
      syncTextarea();
      surface.focus();
      showToast('Wyczyszczono szkic wiadomości.');
    });

    const clampPopoverToViewport = (el) => {
      if (!el || el.hidden) return;
      el.style.transform = '';
      requestAnimationFrame(() => {
        if (el.hidden) return;
        const vw = document.documentElement.clientWidth || window.innerWidth;
        const rect = el.getBoundingClientRect();
        let dx = 0;
        if (rect.right > vw - 8) dx -= rect.right - (vw - 8);
        if (rect.left + dx < 8) dx += 8 - (rect.left + dx);
        if (Math.abs(dx) > 0.5) {
          el.style.transform = `translateX(${Math.round(dx)}px)`;
        }
      });
    };

    const showEditorPopover = () => {
      popover.style.top = `${Math.max(44, (toolbar.offsetHeight || 44) + 6)}px`;
      popover.hidden = false;
      clampPopoverToViewport(popover);
    };

    const closeEditorPopover = () => {
      popover.hidden = true;
      popover.style.transform = '';
      popover.innerHTML = '';
    };
    window.addEventListener('resize', () => {
      if (!popover.hidden) clampPopoverToViewport(popover);
    }, { passive: true });

    const setEditorMode = (preview) => {
      if (preview) {
        closeEditorPopover();
        mentionMenu.style.display = 'none';
        slashMenu.style.display = 'none';
        previewPane.innerHTML = '';
        previewPane.appendChild(sanitizePostPreviewFragment(serializeCleanSurfaceHtml(surface)));
        surface.hidden = true;
        previewPane.hidden = false;
        visualBtn.classList.remove('is-active');
        previewBtn.classList.add('is-active');
      } else {
        previewPane.hidden = true;
        surface.hidden = false;
        previewBtn.classList.remove('is-active');
        visualBtn.classList.add('is-active');
        surface.focus();
      }
    };

    visualBtn.addEventListener('click', () => setEditorMode(false));
    previewBtn.addEventListener('click', () => setEditorMode(true));

    let activeTextColor = '#2563eb';
    let isDefaultTextColor = true;
    const textSwatches = [
      ['#dc2626', 'Czerwony'], ['#ea580c', 'Pomarańczowy'], ['#d97706', 'Bursztynowy'],
      ['#059669', 'Szmaragdowy'], ['#0d9488', 'Morski'], ['#0284c7', 'Błękitny'],
      ['#2563eb', 'Niebieski'], ['#4f46e5', 'Indygo'], ['#7c3aed', 'Fioletowy'],
      ['#db2777', 'Różowy'], ['#475569', 'Grafitowy'], ['#94a3b8', 'Srebrny'],
    ];
    const highlightSwatches = [
      ['#fef08a', 'Żółty zakreślacz'], ['#bbf7d0', 'Zielony zakreślacz'], ['#bae6fd', 'Niebieski zakreślacz'],
      ['#fbcfe8', 'Różowy zakreślacz'], ['#ddd6fe', 'Fioletowy zakreślacz'], ['#fed7aa', 'Pomarańczowy zakreślacz'],
    ];

    const insertCaretStyledNode = (tagName, styleAttr) => {
      const el = document.createElement(tagName);
      el.setAttribute('style', styleAttr);
      const zws = document.createTextNode('\u200B');
      el.appendChild(zws);
      const sel = window.getSelection();
      let range;
      if (sel && sel.rangeCount > 0 && surface.contains(sel.getRangeAt(0).commonAncestorContainer)) {
        range = sel.getRangeAt(0);
        range.deleteContents();
      } else {
        range = document.createRange();
        range.selectNodeContents(surface);
        range.collapse(false);
      }
      range.insertNode(el);
      const caret = document.createRange();
      caret.setStart(zws, 1);
      caret.collapse(true);
      if (sel) {
        sel.removeAllRanges();
        sel.addRange(caret);
      }
      surface.focus();
    };

    const stripExplicitColor = (rootEl) => {
      rootEl.querySelectorAll('span, font').forEach((el) => {
        if (el.tagName === 'FONT') {
          el.removeAttribute('color');
        }
        if (el.style && el.style.color) {
          el.style.removeProperty('color');
          if (!el.getAttribute('style') || !el.getAttribute('style').trim()) {
            el.removeAttribute('style');
          }
        }
        if ((el.tagName === 'SPAN' || el.tagName === 'FONT') && el.attributes.length === 0) {
          const parent = el.parentNode;
          if (parent) {
            while (el.firstChild) parent.insertBefore(el.firstChild, el);
            parent.removeChild(el);
          }
        }
      });
    };

    const applyDefaultTextColor = () => {
      isDefaultTextColor = true;
      restoreSelection();
      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0 && surface.contains(sel.getRangeAt(0).commonAncestorContainer)) {
        const range = sel.getRangeAt(0);
        if (!range.collapsed) {
          const frag = range.extractContents();
          const holder = document.createElement('div');
          holder.appendChild(frag);
          stripExplicitColor(holder);
          const inserted = [];
          const outFrag = document.createDocumentFragment();
          while (holder.firstChild) {
            inserted.push(holder.firstChild);
            outFrag.appendChild(holder.firstChild);
          }
          // If selection was nested inside a colored span, split/exit it cleanly
          let coloredAnc = range.startContainer.nodeType === Node.ELEMENT_NODE
            ? range.startContainer
            : range.startContainer.parentElement;
          while (coloredAnc && coloredAnc !== surface && !(coloredAnc.tagName === 'SPAN' && coloredAnc.style && coloredAnc.style.color)) {
            coloredAnc = coloredAnc.parentElement;
          }
          if (coloredAnc && coloredAnc !== surface) {
            const afterRange = document.createRange();
            afterRange.setStart(range.startContainer, range.startOffset);
            afterRange.setEndAfter(coloredAnc);
            const afterFrag = afterRange.extractContents();
            const parent = coloredAnc.parentNode;
            if (parent) {
              const refNode = coloredAnc.nextSibling;
              parent.insertBefore(outFrag, refNode);
              if (afterFrag.textContent && afterFrag.textContent.length > 0) {
                parent.insertBefore(afterFrag, refNode);
              }
              if (!coloredAnc.textContent) coloredAnc.remove();
            }
          } else {
            range.insertNode(outFrag);
          }
          if (inserted.length > 0) {
            const newRange = document.createRange();
            newRange.setStartBefore(inserted[0]);
            newRange.setEndAfter(inserted[inserted.length - 1]);
            sel.removeAllRanges();
            sel.addRange(newRange);
          }
        } else {
          let coloredAnc = range.startContainer.nodeType === Node.ELEMENT_NODE
            ? range.startContainer
            : range.startContainer.parentElement;
          while (coloredAnc && coloredAnc !== surface && !(coloredAnc.tagName === 'SPAN' && coloredAnc.style && coloredAnc.style.color)) {
            coloredAnc = coloredAnc.parentElement;
          }
          if (coloredAnc && coloredAnc !== surface && coloredAnc.parentNode) {
            const tailRange = document.createRange();
            tailRange.setStart(range.startContainer, range.startOffset);
            tailRange.setEnd(coloredAnc, coloredAnc.childNodes.length);
            const tailFrag = tailRange.extractContents();
            const zws = document.createTextNode('\u200B');
            const parent = coloredAnc.parentNode;
            const afterRef = coloredAnc.nextSibling;
            parent.insertBefore(zws, afterRef);
            if (tailFrag.textContent && tailFrag.textContent.replace(/\u200B/g, '').length > 0) {
              const tailSpan = document.createElement('span');
              tailSpan.style.color = coloredAnc.style.color;
              tailSpan.appendChild(tailFrag);
              parent.insertBefore(tailSpan, zws.nextSibling);
            }
            if (!coloredAnc.textContent || !coloredAnc.textContent.replace(/\u200B/g, '')) {
              coloredAnc.remove();
            }
            const caret = document.createRange();
            caret.setStart(zws, 1);
            caret.collapse(true);
            sel.removeAllRanges();
            sel.addRange(caret);
          }
        }
      }
      surface.focus();
      closeEditorPopover();
      syncTextarea();
    };

    const applyTextColor = (rawHex) => {
      const hex = normalizeSafeCssColor(rawHex);
      if (!hex) return;
      activeTextColor = hex;
      isDefaultTextColor = false;
      restoreSelection();
      const sel = window.getSelection();
      if (sel && !sel.isCollapsed) {
        document.execCommand('styleWithCSS', false, 'true');
        document.execCommand('foreColor', false, hex);
        surface.querySelectorAll('font[color]').forEach((f) => {
          const sp = document.createElement('span');
          const c = normalizeSafeCssColor(f.getAttribute('color') || '') || hex;
          sp.style.color = c;
          while (f.firstChild) sp.appendChild(f.firstChild);
          f.replaceWith(sp);
        });
      } else {
        insertCaretStyledNode('span', `color:${hex}`);
      }
      closeEditorPopover();
      syncTextarea();
    };

    const applyHighlightColor = (rawHex) => {
      const hex = normalizeSafeCssColor(rawHex);
      if (!hex) return;
      restoreSelection();
      const sel = window.getSelection();
      if (sel && !sel.isCollapsed) {
        const txt = sel.toString();
        document.execCommand('insertHTML', false, `<mark style="background-color:${hex};color:#0f172a">${esc(txt)}</mark>&nbsp;`);
      } else {
        insertCaretStyledNode('mark', `background-color:${hex};color:#0f172a`);
      }
      closeEditorPopover();
      syncTextarea();
    };

    const openColorPopover = () => {
      saveSelection();
      showEditorPopover();
      popover.innerHTML = `
        <div class="vf-editor-color-pop">
          <div class="vf-color-section-label">Kolor tekstu</div>
          <button type="button" class="vf-color-default-btn${isDefaultTextColor ? ' is-active' : ''}" data-vf-text-color-default title="Domyślny kolor tekstu motywu">
            <span class="vf-color-default-dot" aria-hidden="true"></span>
            <span>Domyślny</span>
            <span class="vf-muted" style="margin-left:auto;font-size:0.68rem;">Kolor motywu</span>
          </button>
          <div class="vf-color-grid">
            ${textSwatches.map(([hex, lbl]) => `<button type="button" class="vf-color-swatch${!isDefaultTextColor && activeTextColor.toLowerCase() === hex.toLowerCase() ? ' is-active' : ''}" data-vf-text-color="${hex}" title="${esc(lbl)}" aria-label="${esc(lbl)}" style="background:${hex};"></button>`).join('')}
          </div>
          <div class="vf-color-section-label" style="margin-top:8px;">Zakreślacz (tło tekstu)</div>
          <div class="vf-color-grid">
            ${highlightSwatches.map(([hex, lbl]) => `<button type="button" class="vf-color-swatch is-hl" data-vf-hl-color="${hex}" title="${esc(lbl)}" aria-label="${esc(lbl)}" style="background:${hex};"></button>`).join('')}
          </div>
          <div class="vf-color-custom-row">
            <label class="vf-color-custom-label">
              <input type="color" value="${esc(activeTextColor)}" data-vf-custom-color />
              <span data-vf-custom-hex>${esc(activeTextColor.toUpperCase())}</span>
            </label>
            <div style="display:flex;gap:6px;">
              <button type="button" class="vf-btn vf-btn-sm" data-vf-custom-apply>Zastosuj</button>
              <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-color-reset>Reset</button>
            </div>
          </div>
        </div>`;
      const defaultBtn = popover.querySelector('[data-vf-text-color-default]');
      defaultBtn?.addEventListener('mousedown', (ev) => ev.preventDefault());
      defaultBtn?.addEventListener('click', () => applyDefaultTextColor());
      popover.querySelectorAll('[data-vf-text-color]').forEach((sw) => {
        sw.addEventListener('mousedown', (ev) => ev.preventDefault());
        sw.addEventListener('click', () => applyTextColor(sw.getAttribute('data-vf-text-color')));
      });
      popover.querySelectorAll('[data-vf-hl-color]').forEach((sw) => {
        sw.addEventListener('mousedown', (ev) => ev.preventDefault());
        sw.addEventListener('click', () => applyHighlightColor(sw.getAttribute('data-vf-hl-color')));
      });
      const colorInput = popover.querySelector('[data-vf-custom-color]');
      const hexLabel = popover.querySelector('[data-vf-custom-hex]');
      colorInput?.addEventListener('input', () => {
        const v = normalizeSafeCssColor(colorInput.value);
        if (v) {
          activeTextColor = v;
          if (hexLabel) hexLabel.textContent = v.toUpperCase();
        }
      });
      popover.querySelector('[data-vf-custom-apply]')?.addEventListener('click', () => {
        applyTextColor(colorInput?.value || activeTextColor);
      });
      popover.querySelector('[data-vf-color-reset]')?.addEventListener('click', () => {
        isDefaultTextColor = true;
        restoreSelection();
        document.execCommand('removeFormat');
        closeEditorPopover();
        syncTextarea();
      });
    };

    const applyBlockAlign = (alignCls) => {
      surface.focus();
      const sel = window.getSelection();
      if (!sel || sel.rangeCount === 0) return;
      let node = sel.anchorNode;
      while (node && node !== surface) {
        if (node.nodeType === Node.ELEMENT_NODE && ['P', 'DIV', 'H3', 'H4', 'BLOCKQUOTE'].includes(node.tagName)) {
          node.classList.remove('vf-align-left', 'vf-align-center', 'vf-align-right');
          node.classList.add(alignCls);
          syncTextarea();
          return;
        }
        node = node.parentNode;
      }
      document.execCommand('formatBlock', false, 'p');
      const sel2 = window.getSelection();
      let cur = sel2 ? sel2.anchorNode : null;
      while (cur && cur !== surface) {
        if (cur.nodeType === Node.ELEMENT_NODE && ['P', 'DIV', 'H3', 'H4', 'BLOCKQUOTE'].includes(cur.tagName)) {
          cur.classList.remove('vf-align-left', 'vf-align-center', 'vf-align-right');
          cur.classList.add(alignCls);
          break;
        }
        cur = cur.parentNode;
      }
      syncTextarea();
    };

    const openLinkPopover = () => {
      saveSelection();
      showEditorPopover();
      popover.innerHTML = `
        <div style="display:grid;gap:8px;">
          <strong style="font-size:0.8125rem;">Wstaw odnośnik</strong>
          <input type="url" class="vf-input" data-vf-link-url placeholder="https://example.com" />
          <input type="text" class="vf-input" data-vf-link-text placeholder="Tekst linku (opcjonalnie)" />
          <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-pop-close>Anuluj</button>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-link-insert>Wstaw</button>
          </div>
        </div>`;
      const urlInput = popover.querySelector('[data-vf-link-url]');
      const textInput = popover.querySelector('[data-vf-link-text]');
      popover.querySelector('[data-vf-pop-close]')?.addEventListener('click', closeEditorPopover);
      popover.querySelector('[data-vf-link-insert]')?.addEventListener('click', () => {
        const raw = (urlInput?.value || '').trim();
        if (!raw) return;
        const safeHref = /^(https?:\/\/|mailto:|\/|#)/i.test(raw) ? raw : `https://${raw}`;
        const label = esc((textInput?.value || '').trim() || safeHref);
        restoreSelection();
        document.execCommand('insertHTML', false, `<a href="${esc(safeHref)}" target="_blank" rel="noopener noreferrer">${label}</a>&nbsp;`);
        closeEditorPopover();
        syncTextarea();
      });
      setTimeout(() => urlInput?.focus(), 20);
    };

    const openImagePopover = () => {
      saveSelection();
      showEditorPopover();
      let selectedSize = 'md';
      popover.innerHTML = `
        <div style="display:grid;gap:8px;">
          <strong style="font-size:0.8125rem;">Wstaw obrazek (responsywny)</strong>
          <input type="url" class="vf-input" data-vf-img-url placeholder="https://example.com/obraz.webp" />
          <input type="text" class="vf-input" data-vf-img-alt placeholder="Podpis / opis alternatywny (opcjonalnie)" />
          <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;" data-vf-img-sizes>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-img-size="sm">Mały (320px)</button>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-img-size="md">Średni (560px)</button>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-img-size="full">Szeroki 100%</button>
          </div>
          <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-pop-close>Anuluj</button>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-img-insert>Wstaw obraz</button>
          </div>
        </div>`;
      const urlInput = popover.querySelector('[data-vf-img-url]');
      const altInput = popover.querySelector('[data-vf-img-alt]');
      popover.querySelectorAll('[data-vf-img-size]').forEach((sBtn) => {
        sBtn.addEventListener('click', () => {
          selectedSize = sBtn.getAttribute('data-vf-img-size') || 'md';
          popover.querySelectorAll('[data-vf-img-size]').forEach((b) => {
            b.classList.toggle('vf-btn-secondary', b !== sBtn);
          });
        });
      });
      popover.querySelector('[data-vf-pop-close]')?.addEventListener('click', closeEditorPopover);
      popover.querySelector('[data-vf-img-insert]')?.addEventListener('click', () => {
        const html = buildResponsiveImageHtml(urlInput?.value || '', altInput?.value || '', selectedSize);
        if (!html) {
          showToast('Podaj pełny adres URL obrazka (https://...).');
          return;
        }
        restoreSelection();
        insertAtomicBlock(html);
        closeEditorPopover();
      });
      setTimeout(() => urlInput?.focus(), 20);
    };

    const openYouTubePopover = () => {
      saveSelection();
      showEditorPopover();
      popover.innerHTML = `
        <div style="display:grid;gap:8px;">
          <strong style="font-size:0.8125rem;">Osadź wideo YouTube (Frame)</strong>
          <input type="text" class="vf-input" data-vf-yt-url placeholder="https://www.youtube.com/watch?v=... lub youtu.be/..." />
          <span class="vf-muted" style="font-size:0.74rem;">Obsługuje filmy 16:9 oraz YouTube Shorts (9:16) w trybie prywatnym.</span>
          <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-pop-close>Anuluj</button>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-yt-insert>Wstaw YouTube</button>
          </div>
        </div>`;
      const ytInput = popover.querySelector('[data-vf-yt-url]');
      popover.querySelector('[data-vf-pop-close]')?.addEventListener('click', closeEditorPopover);
      const submitYt = () => {
        const html = buildYouTubeFigureHtml(ytInput?.value || '');
        if (!html) {
          showToast('Wklej poprawny link YouTube (watch?v=, youtu.be/ lub shorts/).');
          return;
        }
        restoreSelection();
        insertAtomicBlock(html);
        closeEditorPopover();
      };
      popover.querySelector('[data-vf-yt-insert]')?.addEventListener('click', submitYt);
      ytInput?.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          submitYt();
        }
      });
      setTimeout(() => ytInput?.focus(), 20);
    };

    const openTikTokPopover = () => {
      saveSelection();
      showEditorPopover();
      popover.innerHTML = `
        <div style="display:grid;gap:8px;">
          <strong style="font-size:0.8125rem;">Osadź wideo TikTok (Frame 9:16)</strong>
          <input type="text" class="vf-input" data-vf-tt-url placeholder="https://www.tiktok.com/@autor/video/73..." />
          <span class="vf-muted" style="font-size:0.74rem;">Wklej pełny link do filmu z numerem ID wideo TikTok.</span>
          <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-pop-close>Anuluj</button>
            <button type="button" class="vf-btn vf-btn-sm" data-vf-tt-insert>Wstaw TikTok</button>
          </div>
        </div>`;
      const ttInput = popover.querySelector('[data-vf-tt-url]');
      popover.querySelector('[data-vf-pop-close]')?.addEventListener('click', closeEditorPopover);
      const submitTt = () => {
        const html = buildTikTokFigureHtml(ttInput?.value || '');
        if (!html) {
          showToast('Wklej pełny link TikTok z numerem ID filmu (np. tiktok.com/@nick/video/123...).');
          return;
        }
        restoreSelection();
        insertAtomicBlock(html);
        closeEditorPopover();
      };
      popover.querySelector('[data-vf-tt-insert]')?.addEventListener('click', submitTt);
      ttInput?.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          submitTt();
        }
      });
      setTimeout(() => ttInput?.focus(), 20);
    };

    const openEmojiPopover = () => {
      saveSelection();
      showEditorPopover();
      vfMountEmojiPanel(popover, {
        showHeader: true,
        onClose: closeEditorPopover,
        onPickUnicode: (em) => {
          restoreSelection();
          document.execCommand('insertText', false, em + ' ');
          closeEditorPopover();
          syncTextarea();
        },
        onPickCustom: (ce) => {
          restoreSelection();
          document.execCommand(
            'insertHTML',
            false,
            `<img src="${esc(ce.url)}" alt=":${esc(ce.code)}:" title=":${esc(ce.code)}: ${esc(ce.label || ce.code)}" class="vf-custom-emoji">&nbsp;`
          );
          closeEditorPopover();
          syncTextarea();
        },
      });
    };

    const openKlipyPopover = () => {
      saveSelection();
      showEditorPopover();
      popover.innerHTML = `
        <div style="display:grid;gap:8px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:0.8125rem;">Klipy.com — GIF i klipy wideo</strong>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-pop-close>Zamknij</button>
          </div>
          <div style="display:flex;gap:6px;">
            <input type="text" class="vf-input" data-vf-klipy-query placeholder="Szukaj GIF w Klipy lub wpisz hasło..." />
            <button type="button" class="vf-btn vf-btn-sm" data-vf-klipy-search>Szukaj</button>
          </div>
          <div data-vf-klipy-results style="font-size:0.75rem;color:var(--muted);"></div>
          <div style="border-top:1px solid var(--border);padding-top:8px;display:grid;gap:6px;">
            <span style="font-size:0.75rem;color:var(--muted);">Lub wklej bezpośredni link z <strong>klipy.com</strong>:</span>
            <div style="display:flex;gap:6px;">
              <input type="url" class="vf-input" data-vf-klipy-url placeholder="https://klipy.com/gifs/... lub static.klipy.com/..." />
              <button type="button" class="vf-btn vf-btn-sm" data-vf-klipy-insert>Wstaw</button>
            </div>
          </div>
        </div>`;
      popover.querySelector('[data-vf-pop-close]')?.addEventListener('click', closeEditorPopover);
      const qInput = popover.querySelector('[data-vf-klipy-query]');
      const sBtn = popover.querySelector('[data-vf-klipy-search]');
      const resBox = popover.querySelector('[data-vf-klipy-results]');
      const uInput = popover.querySelector('[data-vf-klipy-url]');
      const iBtn = popover.querySelector('[data-vf-klipy-insert]');

      const runKlipySearch = async () => {
        if (!resBox) return;
        const q = (qInput?.value || '').trim();
        resBox.innerHTML = 'Ładowanie z Klipy.com...';
        try {
          const res = await fetch(vfUrl(`/api/klipy?q=${encodeURIComponent(q)}&type=gifs`), {
            headers: { Accept: 'application/json' },
          });
          const data = await res.json();
          if (!data.configured) {
            resBox.innerHTML = 'Klucz API Klipy nie jest skonfigurowany w ACP (Ustawienia i SEO) — użyj pola linku poniżej.';
            return;
          }
          const items = data.items || [];
          if (items.length === 0) {
            resBox.innerHTML = 'Brak wyników dla podanego zapytania.';
            return;
          }
          const grid = document.createElement('div');
          grid.className = 'vf-klipy-grid';
          items.forEach((item) => {
            const previewSrc = item.previewUrl || item.preview_url || item.mediaUrl || item.media_url;
            const media = item.mediaUrl || item.media_url || previewSrc;
            if (!media) return;
            const btnItem = document.createElement('button');
            btnItem.type = 'button';
            btnItem.className = 'vf-klipy-item';
            btnItem.title = item.title || 'Wstaw z Klipy.com';
            btnItem.innerHTML = `<img src="${esc(previewSrc || media)}" alt="${esc(item.title || 'Klipy')}" loading="lazy" />`;
            btnItem.addEventListener('click', () => {
              const html = buildKlipyFigureHtml(media, item.title || 'Klipy.com');
              if (!html) return;
              restoreSelection();
              insertAtomicBlock(html);
              closeEditorPopover();
            });
            grid.appendChild(btnItem);
          });
          resBox.innerHTML = '';
          resBox.appendChild(grid);
        } catch {
          resBox.innerHTML = 'Nie udało się połączyć z proxy Klipy. Wklej link bezpośrednio poniżej.';
        }
      };

      sBtn?.addEventListener('click', runKlipySearch);
      qInput?.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') {
          ev.preventDefault();
          runKlipySearch();
        }
      });
      iBtn?.addEventListener('click', () => {
        const html = buildKlipyFigureHtml(uInput?.value || '', 'Klipy.com');
        if (!html) {
          showToast('Podaj poprawny adres URL z domeny klipy.com.');
          return;
        }
        restoreSelection();
        insertAtomicBlock(html);
        closeEditorPopover();
      });
      setTimeout(() => qInput?.focus(), 20);
    };

    toolbarGroups.forEach((grp, gIdx) => {
      if (gIdx > 0) {
        const sep = document.createElement('div');
        sep.className = 'vf-editor-sep';
        sep.setAttribute('aria-hidden', 'true');
        toolbarTools.appendChild(sep);
      }
      grp.forEach((b) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'vf-editor-btn' + (b.text ? ' has-label' : '') + (b.tone ? ` is-${b.tone}` : '');
        btn.title = b.title;
        btn.setAttribute('aria-label', b.title);
        btn.innerHTML = b.text ? `${b.icon}<span>${esc(b.text)}</span>` : b.icon;
        btn.addEventListener('mousedown', (e) => e.preventDefault());
        btn.addEventListener('click', () => {
          if (!previewPane.hidden) {
            setEditorMode(false);
          }
          if (b.cmd === 'color') {
            openColorPopover();
            return;
          }
          if (b.cmd === 'alignLeft') {
            applyBlockAlign('vf-align-left');
            return;
          }
          if (b.cmd === 'alignCenter') {
            applyBlockAlign('vf-align-center');
            return;
          }
          if (b.cmd === 'alignRight') {
            applyBlockAlign('vf-align-right');
            return;
          }
          if (b.cmd === 'link') {
            openLinkPopover();
            return;
          }
          if (b.cmd === 'image') {
            openImagePopover();
            return;
          }
          if (b.cmd === 'youtube') {
            openYouTubePopover();
            return;
          }
          if (b.cmd === 'tiktok') {
            openTikTokPopover();
            return;
          }
          if (b.cmd === 'emoji') {
            openEmojiPopover();
            return;
          }
          if (b.cmd === 'klipy') {
            openKlipyPopover();
            return;
          }
          if (b.cmd === 'slash') {
            if (slashMenu.style.display === 'block') {
              slashMenu.style.display = 'none';
            } else {
              surface.focus();
              openSlashMenu('');
            }
            return;
          }
          surface.focus();
          if (b.cmd === 'mention') {
            document.execCommand('insertText', false, '@');
            openMentionMenu('');
            return;
          }
          document.execCommand(b.cmd, false, b.val);
          syncTextarea();
        });
        toolbarTools.appendChild(btn);
      });
    });

    toolbar.appendChild(toolbarTools);
    toolbar.appendChild(modeSwitch);

    let mentionItems = [];
    let mentionIndex = 0;

    const updateMentionSelection = () => {
      const opts = mentionMenu.querySelectorAll('.vf-editor-menu-item');
      opts.forEach((el, idx) => el.classList.toggle('is-selected', idx === mentionIndex));
    };

    const safeHexColor = (val) => (/^#[0-9a-fA-F]{6}$/.test(String(val || '').trim()) ? String(val).trim() : '');

    async function openMentionMenu(query) {
      slashMenu.style.display = 'none';
      try {
        const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(query)}`), {
          headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        const items = data.items || [];
        mentionItems = items;
        mentionIndex = 0;
        if (items.length === 0) {
          mentionMenu.style.display = 'none';
          return;
        }
        mentionMenu.innerHTML = '<div class="vf-editor-menu-head"><span>Wspomnij użytkownika</span><span>↑↓ · Enter</span></div>';
        items.forEach((member, idx) => {
          const opt = document.createElement('button');
          opt.type = 'button';
          opt.className = 'vf-editor-menu-item' + (idx === 0 ? ' is-selected' : '');
          const mName = String(member.username || 'Użytkownik');
          const mInit = vfAvatarInitial(mName);
          const mColor = safeHexColor(member.group_color);
          const mAvBg = vfAvatarColor(member.group_color, mName);
          const mAvStyle = vfAvatarBgStyle(member.avatar_url, member.group_color, mName);
          const avatarHtml = member.avatar_url
            ? `<img src="${esc(member.avatar_url)}" alt="" data-vf-initials="${esc(mInit)}" />`
            : esc(mInit);
          opt.innerHTML = `<span class="vf-mention-opt-left"><span class="vf-mention-opt-avatar"${mAvStyle ? ` style="${mAvStyle}"` : ''} data-vf-avatar-color="${esc(mAvBg)}">${avatarHtml}</span><strong${mColor ? ` style="color:${esc(mColor)}"` : ''}>@${esc(mName)}</strong></span><span>${esc(member.group_name || 'Użytkownik')}</span>`;
          opt.addEventListener('mousedown', (e) => e.preventDefault());
          opt.addEventListener('mouseenter', () => {
            mentionIndex = idx;
            updateMentionSelection();
          });
          opt.addEventListener('click', () => {
            insertMentionChip(member);
            mentionMenu.style.display = 'none';
          });
          mentionMenu.appendChild(opt);
        });
        mentionMenu.style.display = 'block';
      } catch {
        mentionItems = [];
        mentionMenu.style.display = 'none';
      }
    }

    function extractGroupFormatForMention(member) {
      const prefixRaw = String(member.group_prefix || '');
      const suffixRaw = String(member.group_suffix || '');
      const stripHtmlText = (h) => {
        const tmp = document.createElement('div');
        tmp.innerHTML = h;
        return stripBidiAndControl((tmp.textContent || '').trim()).slice(0, 18);
      };
      const prefixText = stripHtmlText(prefixRaw);
      const suffixText = stripHtmlText(suffixRaw);
      const styles = [];
      const mColor = safeHexColor(member.group_color);
      if (mColor) styles.push(`color:${mColor}`);
      if (/<(?:b|strong)\b/i.test(prefixRaw) || /font-weight\s*:\s*(?:bold|bolder|[6-9]00)/i.test(prefixRaw)) {
        styles.push('font-weight:700');
      }
      if (/<(?:i|em)\b/i.test(prefixRaw) || /font-style\s*:\s*italic/i.test(prefixRaw)) {
        styles.push('font-style:italic');
      }
      if (/<u\b/i.test(prefixRaw) || /text-decoration\s*:\s*underline/i.test(prefixRaw)) {
        styles.push('text-decoration:underline');
      }
      const shadowMatch = prefixRaw.match(/text-shadow\s*:\s*([0-9px\s.,#a-fA-Frgb()\-]{3,50})/i);
      if (shadowMatch && !/(?:url|expression|import)/i.test(shadowMatch[1])) {
        styles.push(`text-shadow:${shadowMatch[1].trim()}`);
      }
      return {
        styleAttr: styles.length ? ` style="${esc(styles.join(';'))}"` : '',
        prefixText,
        suffixText,
        titleAttr: member.group_name ? ` title="Grupa: ${esc(stripBidiAndControl(String(member.group_name)))}"` : '',
      };
    }

    function insertMentionChip(member) {
      const sel = window.getSelection();
      if (sel && sel.rangeCount > 0) {
        const range = sel.getRangeAt(0);
        const node = range.startContainer;
        if (node.nodeType === Node.TEXT_NODE) {
          const text = node.textContent || '';
          const before = text.slice(0, range.startOffset);
          const match = before.match(/@([A-Za-z0-9_.\-ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]*)$/u);
          if (match) {
            range.setStart(node, range.startOffset - match[0].length);
            range.deleteContents();
          }
        }
      }
      const fmt = extractGroupFormatForMention(member);
      const label = `${fmt.prefixText ? `${esc(fmt.prefixText)} ` : ''}@${esc(member.username)}${fmt.suffixText ? ` ${esc(fmt.suffixText)}` : ''}`;
      document.execCommand(
        'insertHTML',
        false,
        `<a href="${vfUrl(`/member/${Number(member.id)}-${esc(member.slug || 'profil')}`)}" class="vf-mention" data-mention-id="${Number(member.id)}"${fmt.styleAttr}${fmt.titleAttr}>${label}</a>&nbsp;`
      );
      syncTextarea();
    }

    function openSlashMenu(filter) {
      mentionMenu.style.display = 'none';
      const filtered = slashCommands.filter((c) =>
        c.label.toLowerCase().includes(filter.toLowerCase()) ||
        c.hint.toLowerCase().includes(filter.toLowerCase())
      );
      if (filtered.length === 0) {
        slashMenu.style.display = 'none';
        return;
      }
      slashMenu.innerHTML = '<div class="vf-editor-menu-head"><span>Wstaw blok</span><span>Enter / Kliknij</span></div>';
      filtered.forEach((cmd) => {
        const opt = document.createElement('button');
        opt.type = 'button';
        opt.className = 'vf-editor-menu-item';
        opt.innerHTML = `<strong>${esc(cmd.label)}</strong><span>${esc(cmd.hint)}</span>`;
        opt.addEventListener('mousedown', (e) => e.preventDefault());
        opt.addEventListener('click', () => {
          const sel = window.getSelection();
          if (sel && sel.rangeCount > 0) {
            const range = sel.getRangeAt(0);
            const node = range.startContainer;
            if (node.nodeType === Node.TEXT_NODE) {
              const before = (node.textContent || '').slice(0, range.startOffset);
              const m = before.match(/\/([a-zA-Ząćęłńóśźż]*)$/u);
              if (m) {
                range.setStart(node, range.startOffset - m[0].length);
                range.deleteContents();
              }
            }
          }
          if (cmd.cmd === 'image') {
            slashMenu.style.display = 'none';
            openImagePopover();
            return;
          }
          if (cmd.cmd === 'youtube') {
            slashMenu.style.display = 'none';
            openYouTubePopover();
            return;
          }
          if (cmd.cmd === 'tiktok') {
            slashMenu.style.display = 'none';
            openTikTokPopover();
            return;
          }
          if (cmd.cmd === 'klipy') {
            slashMenu.style.display = 'none';
            openKlipyPopover();
            return;
          }
          document.execCommand(cmd.cmd, false, cmd.val);
          slashMenu.style.display = 'none';
          syncTextarea();
        });
        slashMenu.appendChild(opt);
      });
      slashMenu.style.display = 'block';
    }

    surface.addEventListener('mousedown', (e) => {
      const target = e.target;
      if (!(target instanceof HTMLElement)) return;
      if (target.closest('[data-vf-editor-embed-bar="1"]')) {
        e.preventDefault();
        return;
      }
      const atomic = target.closest('[data-vf-atomic-embed="1"]');
      if (atomic && !target.closest('iframe, video')) {
        e.preventDefault();
      }
    });

    surface.addEventListener('click', (e) => {
      const target = e.target;
      if (!(target instanceof HTMLElement)) return;

      const actionBtn = target.closest('[data-vf-embed-action]');
      if (actionBtn) {
        e.preventDefault();
        e.stopPropagation();
        const fig = actionBtn.closest('[data-vf-atomic-embed="1"]');
        if (!fig) return;
        const action = actionBtn.getAttribute('data-vf-embed-action');

        if (action === 'remove') {
          const nextFocus = fig.nextElementSibling || fig.previousElementSibling;
          fig.remove();
          if (!surface.firstElementChild) {
            const p = document.createElement('p');
            p.appendChild(document.createElement('br'));
            surface.appendChild(p);
            placeCaretInEl(p, false);
          } else if (nextFocus && !nextFocus.matches(ATOMIC_EMBED_SELECTOR)) {
            placeCaretInEl(nextFocus, false);
          }
          surface.focus();
          syncTextarea();
          return;
        }

        if (action === 'unlink') {
          const sourceUrl = getEmbedSourceUrl(fig);
          if (!sourceUrl) return;
          const p = document.createElement('p');
          const a = document.createElement('a');
          a.href = sourceUrl;
          a.target = '_blank';
          a.rel = 'noopener noreferrer';
          a.textContent = sourceUrl;
          p.appendChild(a);
          p.appendChild(document.createTextNode('\u00A0'));
          fig.replaceWith(p);
          surface.focus();
          placeCaretInEl(p, true);
          syncTextarea();
          if (typeof showToast === 'function') {
            showToast('Zamieniono osadzenie na zwykły link.');
          }
          return;
        }
      }

      const atomic = target.closest('[data-vf-atomic-embed="1"]');
      if (atomic) {
        const link = target.closest('a[href]');
        if (link && !(e.ctrlKey || e.metaKey)) {
          e.preventDefault();
        }
      }
    });

    surface.addEventListener('paste', (e) => {
      const cd = e.clipboardData;
      if (!cd) return;
      e.preventDefault();
      const rawHtml = cd.getData('text/html');
      const rawText = cd.getData('text/plain');

      const singleUrl = extractSingleUrlFromClipboard(rawText, rawHtml);
      if (singleUrl) {
        const sel = window.getSelection();
        const anchorEl = sel?.anchorNode
          ? (sel.anchorNode.nodeType === Node.ELEMENT_NODE ? sel.anchorNode : sel.anchorNode.parentElement)
          : null;
        if (!anchorEl?.closest('a, code, pre, [data-vf-atomic-embed="1"]')) {
          const auto = resolveAutoEmbed(singleUrl, isSelectionInlineText());
          if (auto) {
            if (auto.isBlock) {
              insertAtomicBlock(auto.html);
              if (typeof showToast === 'function') {
                showToast(`Osadzono automatycznie: ${auto.label} — użyj „Zamień na link”, aby cofnąć.`);
              }
            } else {
              document.execCommand('insertHTML', false, `${auto.html}&nbsp;`);
              syncTextarea();
            }
            return;
          }
        }
      }

      if (rawHtml && rawHtml.trim() !== '') {
        const hadDangerous = /<(?:script|iframe|object|embed|style|svg|form|meta|link)\b|\bon[a-z]+\s*=|javascript:|vbscript:|data:text\/html/i.test(rawHtml);
        const cleanFrag = sanitizePostPreviewFragment(rawHtml);
        const holder = document.createElement('div');
        holder.appendChild(cleanFrag);
        const safeHtml = holder.innerHTML.trim();
        if (safeHtml) {
          document.execCommand('insertHTML', false, safeHtml);
        } else if (rawText) {
          document.execCommand('insertText', false, stripBidiAndControl(rawText).slice(0, 20000));
        }
        if (hadDangerous && typeof showToast === 'function') {
          showToast('Wklejona treść została bezpiecznie oczyszczona z niedozwolonego kodu.');
        }
      } else if (rawText) {
        document.execCommand('insertText', false, stripBidiAndControl(rawText).slice(0, 20000));
      }
      hydrateAtomicEmbeds(surface);
      syncTextarea();
    });

    surface.addEventListener('input', () => {
      syncTextarea();
      const sel = window.getSelection();
      if (!sel || sel.rangeCount === 0) return;
      const range = sel.getRangeAt(0);
      const node = range.startContainer;
      if (node.nodeType !== Node.TEXT_NODE) {
        mentionMenu.style.display = 'none';
        slashMenu.style.display = 'none';
        return;
      }
      const before = (node.textContent || '').slice(0, range.startOffset);
      const mentionMatch = before.match(/(?:^|[\s\u00A0])@([A-Za-z0-9_.\-ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]{0,24})$/u);
      if (mentionMatch) {
        openMentionMenu(mentionMatch[1]);
        return;
      }
      const slashMatch = before.match(/(?:^|[\s\u00A0])\/([a-zA-Ząćęłńóśźż]{0,16})$/u);
      if (slashMatch) {
        openSlashMenu(slashMatch[1]);
        return;
      }
      mentionMenu.style.display = 'none';
      slashMenu.style.display = 'none';
    });

    surface.addEventListener('keydown', (e) => {
      if (mentionMenu.style.display === 'block' && mentionItems.length > 0) {
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          mentionIndex = (mentionIndex + 1) % mentionItems.length;
          updateMentionSelection();
          return;
        }
        if (e.key === 'ArrowUp') {
          e.preventDefault();
          mentionIndex = (mentionIndex - 1 + mentionItems.length) % mentionItems.length;
          updateMentionSelection();
          return;
        }
        if (e.key === 'Enter' || e.key === 'Tab') {
          e.preventDefault();
          const chosen = mentionItems[mentionIndex] || mentionItems[0];
          if (chosen) insertMentionChip(chosen);
          mentionMenu.style.display = 'none';
          return;
        }
        if (e.key === 'Escape') {
          e.preventDefault();
          mentionMenu.style.display = 'none';
          return;
        }
      }
      if (slashMenu.style.display === 'block' && e.key === 'Escape') {
        e.preventDefault();
        slashMenu.style.display = 'none';
        return;
      }
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && form) {
        e.preventDefault();
        syncTextarea();
        try { localStorage.removeItem(draftKey); } catch {}
        form.requestSubmit ? form.requestSubmit() : form.submit();
        return;
      }

      if ((e.key === 'Backspace' || e.key === 'Delete') && !e.ctrlKey && !e.metaKey && !e.altKey) {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && sel.isCollapsed && surface.contains(sel.anchorNode)) {
          const range = sel.getRangeAt(0);
          let block =
            range.startContainer.nodeType === Node.ELEMENT_NODE
              ? range.startContainer
              : range.startContainer.parentElement;
          while (block && block !== surface && block.parentElement !== surface) {
            block = block.parentElement;
          }
          if (block && block !== surface && block.parentElement === surface) {
            const preRange = document.createRange();
            preRange.selectNodeContents(block);
            preRange.setEnd(range.startContainer, range.startOffset);
            const beforeLen = preRange.toString().replace(/\u200B/g, '').length;

            if (e.key === 'Backspace' && beforeLen === 0) {
              const prev = block.previousElementSibling;
              if (prev && prev.matches(ATOMIC_EMBED_SELECTOR)) {
                e.preventDefault();
                prev.remove();
                syncTextarea();
                return;
              }
            }
            if (e.key === 'Delete') {
              const postRange = document.createRange();
              postRange.selectNodeContents(block);
              postRange.setStart(range.startContainer, range.startOffset);
              const afterLen = postRange.toString().replace(/\u200B/g, '').length;
              if (afterLen === 0) {
                const next = block.nextElementSibling;
                if (next && next.matches(ATOMIC_EMBED_SELECTOR)) {
                  e.preventDefault();
                  next.remove();
                  syncTextarea();
                  return;
                }
              }
            }
          }
        }
      }

      if ((e.key === ' ' || e.key === 'Enter') && !e.ctrlKey && !e.metaKey && !e.altKey && !e.shiftKey) {
        const sel = window.getSelection();
        if (sel && sel.rangeCount > 0 && sel.isCollapsed && surface.contains(sel.anchorNode)) {
          const range = sel.getRangeAt(0);
          const node = range.startContainer;
          const parentEl = node.nodeType === Node.ELEMENT_NODE ? node : node.parentElement;
          if (node.nodeType === Node.TEXT_NODE && !parentEl?.closest('a, code, pre, [data-vf-atomic-embed="1"]')) {
            const before = (node.textContent || '').slice(0, range.startOffset);
            const match = before.match(/(?:^|[\s\u00A0])(https?:\/\/[^\s<>"'\u00A0]{4,2000})$/i);
            if (match) {
              let rawUrl = match[1];
              let trailingPunct = '';
              while (/[.,;!?)}\]]$/.test(rawUrl)) {
                trailingPunct = rawUrl.slice(-1) + trailingPunct;
                rawUrl = rawUrl.slice(0, -1);
              }
              if (rawUrl.length >= 10) {
                let block = parentEl;
                while (block && block !== surface && block.parentElement !== surface) {
                  block = block.parentElement;
                }
                const blockBeforeUrl = (block && block !== surface ? block.textContent || '' : before)
                  .replace(match[1], '')
                  .replace(/\u00a0/g, ' ')
                  .trim();
                const isInline = blockBeforeUrl.length > 0;
                const auto = resolveAutoEmbed(rawUrl, isInline);
                if (auto) {
                  e.preventDefault();
                  const delRange = document.createRange();
                  delRange.setStart(node, range.startOffset - match[1].length);
                  delRange.setEnd(node, range.startOffset);
                  sel.removeAllRanges();
                  sel.addRange(delRange);
                  delRange.deleteContents();

                  if (auto.isBlock) {
                    insertAtomicBlock(auto.html);
                    if (typeof showToast === 'function') {
                      showToast(`Osadzono automatycznie: ${auto.label} — użyj „Zamień na link”, aby cofnąć.`);
                    }
                  } else {
                    const spacer = e.key === ' ' ? '&nbsp;' : '<br>';
                    document.execCommand('insertHTML', false, `${auto.html}${esc(trailingPunct)}${spacer}`);
                    syncTextarea();
                  }
                  return;
                }
              }
            }
          }
        }
      }
    });

    if (form) {
      form.addEventListener('submit', () => {
        syncTextarea();
        try { localStorage.removeItem(draftKey); } catch {}
      });
    }

    textarea.style.display = 'none';
    textarea.removeAttribute('required');
    wrap.appendChild(toolbar);
    wrap.appendChild(surface);
    wrap.appendChild(previewPane);
    wrap.appendChild(footer);
    wrap.appendChild(mentionMenu);
    wrap.appendChild(slashMenu);
    wrap.appendChild(popover);
    textarea.parentNode.insertBefore(wrap, textarea.nextSibling);

    editors.set(textarea, { surface, syncTextarea });
    syncTextarea();
  });

  // Przycisk "Cytuj" przy postach + "Cytuj zaznaczenie" (Select-to-Quote)
  const insertQuoteIntoReply = (author, excerpt) => {
    const replyTextarea = document.querySelector('textarea[data-vf-reply-editor]');
    if (!replyTextarea) return false;
    const replyBox = document.getElementById('reply-box');
    const safeExcerpt = esc(excerpt).replace(/\r\n|\r|\n/g, '<br>');
    const quoteHtml = `<blockquote><p><strong>${esc(author)} napisał(a):</strong><br>${safeExcerpt}</p></blockquote><p><br></p>`;
    const ed = editors.get(replyTextarea);
    const surface = ed?.surface || replyBox?.querySelector('.vf-editor-surface');
    if (surface) {
      const cleanedCurrent = surface.innerHTML
        .replace(/^(<p>\s*<br\s*\/?>\s*<\/p>|<br\s*\/?>|\s|&nbsp;)+$/i, '')
        .trim();
      surface.innerHTML = cleanedCurrent ? `${cleanedCurrent}${quoteHtml}` : quoteHtml;
      if (ed && typeof ed.syncTextarea === 'function') {
        ed.syncTextarea();
      } else {
        replyTextarea.value = surface.innerHTML;
      }
      surface.dispatchEvent(new Event('input', { bubbles: true }));
      surface.focus();
      try {
        const range = document.createRange();
        const lastNode = surface.lastChild;
        if (lastNode) {
          range.selectNodeContents(lastNode);
          range.collapse(false);
        } else {
          range.selectNodeContents(surface);
          range.collapse(false);
        }
        const sel = window.getSelection?.();
        if (sel) {
          sel.removeAllRanges();
          sel.addRange(range);
        }
      } catch {}
    } else {
      replyTextarea.value = replyTextarea.value
        ? `${replyTextarea.value}\n\n> ${author}: ${excerpt}\n\n`
        : `> ${author}: ${excerpt}\n\n`;
      replyTextarea.dispatchEvent(new Event('input', { bubbles: true }));
      replyTextarea.focus();
    }
    if (replyBox) replyBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return true;
  };

  document.querySelectorAll('[data-vf-quote-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const author = btn.getAttribute('data-quote-author') || 'Użytkownik';
      const pid = btn.getAttribute('data-quote-post-id');
      const contentEl = document.querySelector(`[data-vf-post-content="${pid}"]`);
      if (!contentEl) return;
      const excerpt = (contentEl.textContent || '').trim().slice(0, 320);
      if (insertQuoteIntoReply(author, excerpt)) {
        showToast(`Dodano cytat od ${author}.`);
      }
    });
  });

  // Szybkie oznaczanie autora posta przyciskiem "@ Oznacz"
  document.querySelectorAll('[data-vf-mention-btn]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const replyTextarea = document.querySelector('textarea[data-vf-reply-editor]');
      if (!replyTextarea) return;
      const mid = Number(btn.getAttribute('data-mention-id') || '0');
      const username = btn.getAttribute('data-mention-username') || 'Użytkownik';
      const slug = btn.getAttribute('data-mention-slug') || 'profil';
      const rawColor = (btn.getAttribute('data-mention-color') || '').trim();
      const colorStyle = /^#[0-9a-fA-F]{6}$/.test(rawColor) ? ` style="color:${esc(rawColor)};"` : '';
      const chipHtml = mid > 0
        ? `<a href="${vfUrl(`/member/${mid}-${esc(slug)}`)}" class="vf-mention" data-mention-id="${mid}"${colorStyle}>@${esc(username)}</a>&nbsp;`
        : `@${esc(username)} `;

      const ed = editors.get(replyTextarea);
      if (ed) {
        ed.surface.focus();
        const sel = window.getSelection();
        if (sel && (!sel.rangeCount || !ed.surface.contains(sel.anchorNode))) {
          const r = document.createRange();
          r.selectNodeContents(ed.surface);
          r.collapse(false);
          sel.removeAllRanges();
          sel.addRange(r);
        }
        if (!document.execCommand('insertHTML', false, chipHtml)) {
          ed.surface.innerHTML += `<p>${chipHtml}</p>`;
        }
        ed.syncTextarea();
      } else {
        replyTextarea.value += `@${username} `;
        replyTextarea.focus();
      }
      const replyBox = document.getElementById('reply-box');
      if (replyBox) replyBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
      showToast(`Oznaczono @${username} w odpowiedzi.`);
    });
  });

  // Jednolity kontroler "Cytuj zaznaczenie" (Select-to-Quote) w postach
  const replyTextareaEl = document.querySelector('textarea[data-vf-reply-editor]');
  if (replyTextareaEl) {
    const selQuoteBtn = document.createElement('button');
    selQuoteBtn.type = 'button';
    selQuoteBtn.className = 'vf-sel-quote-pop';
    selQuoteBtn.hidden = true;
    selQuoteBtn.innerHTML =
      '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/></svg><span>Cytuj zaznaczenie</span>';
    document.body.appendChild(selQuoteBtn);

    let pendingSelQuote = null;
    let selQuoteTimer = null;

    const hideSelQuote = () => {
      selQuoteBtn.hidden = true;
      pendingSelQuote = null;
    };

    const resolveNodeEl = (node) =>
      node && node.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement || null;

    const updateSelQuote = () => {
      const sel = window.getSelection?.();
      if (!sel || sel.isCollapsed || sel.rangeCount === 0) {
        hideSelQuote();
        return;
      }
      const text = sel.toString().trim();
      if (text.length < 3 || text.length > 1500) {
        hideSelQuote();
        return;
      }
      const range = sel.getRangeAt(0);
      const anchorEl = resolveNodeEl(sel.anchorNode);
      const focusEl = resolveNodeEl(sel.focusNode);
      const commonEl = resolveNodeEl(range.commonAncestorContainer);
      if (
        anchorEl?.closest?.('.vf-editor-surface, [contenteditable="true"], input, textarea') ||
        focusEl?.closest?.('.vf-editor-surface, [contenteditable="true"], input, textarea')
      ) {
        hideSelQuote();
        return;
      }
      const postContent =
        anchorEl?.closest?.('[data-vf-post-content]') ||
        focusEl?.closest?.('[data-vf-post-content]') ||
        commonEl?.closest?.('[data-vf-post-content]');
      if (!postContent) {
        hideSelQuote();
        return;
      }
      const rect = range.getBoundingClientRect();
      if (!rect || (rect.width === 0 && rect.height === 0)) {
        hideSelQuote();
        return;
      }
      const pid = postContent.getAttribute('data-vf-post-content');
      const postArticle = postContent.closest('[data-vf-post-item]');
      const quoteBtnRef = pid
        ? document.querySelector(`[data-vf-quote-btn][data-quote-post-id="${pid}"]`)
        : null;
      const author =
        postArticle?.getAttribute('data-post-author-name') ||
        quoteBtnRef?.getAttribute('data-quote-author') ||
        'Użytkownik';

      pendingSelQuote = { author, text };
      selQuoteBtn.hidden = false;
      const btnW = selQuoteBtn.offsetWidth || 156;
      const btnH = selQuoteBtn.offsetHeight || 34;
      const left = Math.max(12, Math.min(window.innerWidth - btnW - 12, rect.left + rect.width / 2 - btnW / 2));
      const topAbove = rect.top - btnH - 10;
      const top = topAbove >= 66 ? topAbove : Math.min(window.innerHeight - btnH - 12, rect.bottom + 10);
      selQuoteBtn.style.left = `${Math.round(left)}px`;
      selQuoteBtn.style.top = `${Math.round(top)}px`;
    };

    const scheduleSelQuote = (e) => {
      if (e && selQuoteBtn.contains(e.target)) return;
      clearTimeout(selQuoteTimer);
      selQuoteTimer = setTimeout(updateSelQuote, 15);
    };

    selQuoteBtn.addEventListener('pointerdown', (e) => {
      e.preventDefault();
      e.stopPropagation();
    });
    selQuoteBtn.addEventListener('mousedown', (e) => {
      e.preventDefault();
      e.stopPropagation();
    });
    selQuoteBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (!pendingSelQuote) return;
      const { author, text } = pendingSelQuote;
      const inserted = insertQuoteIntoReply(author, text);
      hideSelQuote();
      try {
        window.getSelection?.()?.removeAllRanges();
      } catch {}
      if (inserted && typeof showToast === 'function') {
        showToast(`Wstawiono cytat od ${author}.`);
      }
    });

    document.addEventListener('mouseup', scheduleSelQuote);
    document.addEventListener('touchend', scheduleSelQuote, { passive: true });
    document.addEventListener('keyup', scheduleSelQuote);
    document.addEventListener('mousedown', (e) => {
      if (!selQuoteBtn.hidden && !selQuoteBtn.contains(e.target)) {
        hideSelQuote();
      }
    });
    window.addEventListener('scroll', hideSelQuote, { passive: true });
    window.addEventListener('resize', hideSelQuote, { passive: true });
  }

  // Dwustopniowe bezpieczne potwierdzanie usunięcia (bez window.confirm, zachowuje SVG w ikonach)
  document.querySelectorAll('[data-vf-confirm-delete]').forEach((form) => {
    const btn = form.querySelector('button[type="submit"]');
    if (!btn) return;
    const origHtml = btn.innerHTML;
    const origTip = btn.getAttribute('data-tooltip');
    let armed = false;
    let timer = null;
    form.addEventListener('submit', (e) => {
      if (armed) return;
      e.preventDefault();
      armed = true;
      const confirmTxt = btn.getAttribute('data-confirm-label') || 'Potwierdź usunięcie';
      if (btn.classList.contains('vf-post-ico-btn')) {
        btn.style.width = 'auto';
        btn.style.padding = '0 9px';
        btn.textContent = confirmTxt;
        if (origTip) btn.setAttribute('data-tooltip', confirmTxt);
      } else {
        btn.textContent = confirmTxt;
        btn.classList.remove('vf-btn-danger');
        btn.classList.add('vf-btn-danger-solid');
      }
      clearTimeout(timer);
      timer = setTimeout(() => {
        armed = false;
        btn.innerHTML = origHtml;
        btn.style.width = '';
        btn.style.padding = '';
        if (origTip) btn.setAttribute('data-tooltip', origTip);
        btn.classList.remove('vf-btn-danger-solid');
        if (!btn.classList.contains('vf-post-ico-btn')) {
          btn.classList.add('vf-btn-danger');
        }
      }, 4000);
    });
  });

  // Podgląd snippetu Google SEO na żywo w ACP
  const seoNameInput = document.querySelector('[data-vf-seo-name]');
  const seoDescInput = document.querySelector('[data-vf-seo-desc]');
  const seoTitleOut = document.querySelector('[data-vf-seo-title-preview]');
  const seoDescOut = document.querySelector('[data-vf-seo-desc-preview]');
  if (seoNameInput && seoDescInput && seoTitleOut && seoDescOut) {
    const syncSeoPreview = () => {
      const name = (seoNameInput.value || 'VeloForum').trim();
      const desc = (seoDescInput.value || 'Nowoczesna społeczność dyskusyjna.').trim();
      seoTitleOut.textContent = `${name} — Nowoczesne forum dyskusyjne`;
      seoDescOut.textContent = desc.length > 160 ? `${desc.slice(0, 157)}…` : desc;
    };
    seoNameInput.addEventListener('input', syncSeoPreview);
    seoDescInput.addEventListener('input', syncSeoPreview);
    syncSeoPreview();
  }

  // Pływające powiadomienia Toast + bogate powiadomienia na żywo (1:1 z Preview TSX)
  const toastStack = document.querySelector('[data-vf-toast-stack]');
  const TOAST_SVG = {
    success: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>',
    error: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" x2="12" y1="8" y2="12"/><line x1="12" x2="12.01" y1="16" y2="16"/></svg>',
    info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
    bell: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>',
    close: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>',
  };

  function inferToastTone(message, explicitTone) {
    if (explicitTone === 'success' || explicitTone === 'error' || explicitTone === 'info') {
      return explicitTone;
    }
    const text = String(message || '').toLowerCase();
    if (/(błąd|nie udało|brak uprawnień|nieprawidłow|nie może być|zablokow|limit|odrzucon|wymagan)/.test(text)) {
      return 'error';
    }
    if (/(zapisano|skopiowano|dodano|opublikowano|odebrano|oznaczono|zaktualizowano|wstawiono|wczytano|zastosowano|usunięto|wyczyszczono|zamieniono|osadzono)/.test(text)) {
      return 'success';
    }
    return 'info';
  }

  function showToast(message, tone, description) {
    if (!toastStack || !message) return;
    const resolvedTone = inferToastTone(message, tone);
    const toast = document.createElement('div');
    toast.className = `vf-toast vf-toast-card is-${resolvedTone}`;
    toast.setAttribute('role', 'status');

    const iconWrap = document.createElement('div');
    iconWrap.className = `vf-toast-ico is-${resolvedTone}`;
    iconWrap.innerHTML = TOAST_SVG[resolvedTone] || TOAST_SVG.info;

    const body = document.createElement('div');
    body.className = 'vf-toast-body';

    const titleEl = document.createElement('div');
    titleEl.className = 'vf-toast-title';
    titleEl.textContent = String(message);
    body.appendChild(titleEl);

    if (description) {
      const descEl = document.createElement('div');
      descEl.className = 'vf-toast-desc';
      descEl.textContent = String(description);
      body.appendChild(descEl);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'vf-toast-notif-close';
    closeBtn.setAttribute('aria-label', 'Zamknij komunikat');
    closeBtn.innerHTML = TOAST_SVG.close;

    const removeToast = () => {
      if (toast.dataset.vfClosing === '1') return;
      toast.dataset.vfClosing = '1';
      toast.style.opacity = '0';
      toast.style.transform = 'translateX(18px) scale(0.96)';
      toast.style.transition = 'opacity 0.18s ease, transform 0.18s ease';
      setTimeout(() => toast.remove(), 190);
    };

    closeBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      removeToast();
    });

    toast.appendChild(iconWrap);
    toast.appendChild(body);
    toast.appendChild(closeBtn);
    toastStack.appendChild(toast);

    while (toastStack.children.length > 4) {
      toastStack.firstElementChild?.remove();
    }

    setTimeout(removeToast, resolvedTone === 'error' ? 4600 : 3400);
  }

  function showRichNotificationToast(item) {
    if (!toastStack || !item) return;
    const isReaction = item.type === 'reaction';
    const card = document.createElement('div');
    card.className = 'vf-toast vf-toast-notif' + (isReaction ? ' is-reaction' : '');
    card.setAttribute('role', 'status');

    const iconWrap = document.createElement('div');
    iconWrap.className = 'vf-toast-notif-ico' + (isReaction ? ' is-reaction' : ' is-info');
    if (typeof item.icon_html === 'string' && item.icon_html.trim() !== '') {
      iconWrap.innerHTML = item.icon_html;
    } else if (item.reaction_emoji) {
      iconWrap.textContent = String(item.reaction_emoji);
    } else {
      iconWrap.innerHTML = TOAST_SVG.bell;
    }

    const body = document.createElement('div');
    body.className = 'vf-toast-notif-body';

    const titleEl = document.createElement('div');
    titleEl.className = 'vf-toast-notif-title';
    titleEl.textContent = item.kind_label || (isReaction ? 'Nowa reakcja na Twój post' : 'Nowe powiadomienie');

    const msgEl = document.createElement('div');
    msgEl.className = 'vf-toast-notif-msg';
    msgEl.textContent = item.message || 'Otrzymano nowe powiadomienie na forum.';

    body.appendChild(titleEl);
    body.appendChild(msgEl);

    const targetUrl = item.url || (item.topic_id ? vfUrl(`/topic/${item.topic_id}#post-${item.post_id || ''}`) : vfUrl('/notifications'));
    if (targetUrl) {
      const actionLink = document.createElement('a');
      actionLink.className = 'vf-toast-notif-link';
      actionLink.href = targetUrl;
      actionLink.textContent = item.post_id ? 'Przejdź do posta →' : 'Zobacz powiadomienie →';
      actionLink.addEventListener('click', () => {
        if (item.id) markNotificationReadRequest(item.id);
      });
      body.appendChild(actionLink);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'vf-toast-notif-close';
    closeBtn.setAttribute('aria-label', 'Zamknij powiadomienie');
    closeBtn.innerHTML = TOAST_SVG.close;

    const removeCard = () => {
      if (card.dataset.vfClosing === '1') return;
      card.dataset.vfClosing = '1';
      card.style.opacity = '0';
      card.style.transform = 'translateX(18px) scale(0.96)';
      card.style.transition = 'opacity 0.18s ease, transform 0.18s ease';
      setTimeout(() => card.remove(), 190);
    };

    closeBtn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      removeCard();
    });

    card.appendChild(iconWrap);
    card.appendChild(body);
    card.appendChild(closeBtn);
    toastStack.appendChild(card);

    // Ogranicz stos do maksymalnie 4 jednoczesnych toastów
    while (toastStack.children.length > 4) {
      toastStack.firstElementChild?.remove();
    }

    let timer = setTimeout(removeCard, 6500);
    card.addEventListener('mouseenter', () => clearTimeout(timer));
    card.addEventListener('mouseleave', () => {
      timer = setTimeout(removeCard, 2500);
    });
  }

  // Automatyczne podświetlenie składni w blokach kodu <pre><code> wewnątrz postów
  function highlightPostCodeBlocks(root) {
    const scope = root || document;
    const blocks = scope.querySelectorAll('.vf-post-content pre > code, .vf-post-content pre');
    blocks.forEach((el) => {
      const target = el.tagName === 'PRE' ? (el.querySelector('code') || el) : el;
      if (target.dataset.vfHighlighted === '1') return;
      if (target.querySelector('span, button')) {
        if (target.tagName === 'PRE') return;
      }
      const raw = target.textContent || '';
      if (!raw.trim() || raw.length > 12000) return;
      target.dataset.vfHighlighted = '1';
      const escaped = raw
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
      const tokenRe = /(\/\/[^\n]*|#[^\n]*|\/\*[\s\S]*?\*\/|--[^\n]*)|(&quot;(?:\\.|[^&])*?&quot;|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|`(?:\\.|[^`\\])*`)|(\b(?:SELECT|FROM|WHERE|JOIN|LEFT|INNER|ON|GROUP|ORDER|BY|LIMIT|INSERT|INTO|VALUES|UPDATE|SET|DELETE|CREATE|TABLE|INDEX|AS|AND|OR|NOT|NULL|function|const|let|var|return|if|else|for|foreach|while|class|public|private|protected|static|async|await|import|export|default|try|catch|new|true|false|echo|match|array|strict_types|declare|use|namespace|server|location|listen)\b)|(\b\d+(?:\.\d+)?\b)|(\$[a-zA-Z_][a-zA-Z0-9_]*)/g;
      target.innerHTML = escaped.replace(tokenRe, (m, com, str, kw, num, v) => {
        if (com) return `<span class="vf-tok-com">${com}</span>`;
        if (str) return `<span class="vf-tok-str">${str}</span>`;
        if (kw) return `<span class="vf-tok-kw">${kw}</span>`;
        if (num) return `<span class="vf-tok-num">${num}</span>`;
        if (v) return `<span class="vf-tok-var">${v}</span>`;
        return m;
      });
    });
  }
  highlightPostCodeBlocks(document);

  // Przechwyć komunikaty flash z serwera (np. ?saved=1) do spójnego toasta
  const autoFlashSuccess = document.querySelector('[data-vf-flash-toast]');
  if (autoFlashSuccess) {
    const fTone = autoFlashSuccess.getAttribute('data-vf-flash-tone') || 'success';
    const fMsg = autoFlashSuccess.getAttribute('data-vf-flash-toast') || '';
    if (fMsg) showToast(fMsg, fTone);
  }

  // Błyskawiczne zakładki (0 ms bez przeładowania strony, np. w profilu użytkownika)
  const activateTab = (scopeEl, target, updateUrl) => {
    if (!scopeEl || !target) return false;
    const tabLinks = Array.from(scopeEl.querySelectorAll('[data-vf-tab-target]'));
    const panels = Array.from(scopeEl.querySelectorAll('[data-vf-tab-panel]'));
    if (tabLinks.length === 0 || panels.length === 0) return false;
    let matchedLink = null;
    tabLinks.forEach((lnk) => {
      const isTarget = lnk.getAttribute('data-vf-tab-target') === target;
      lnk.classList.toggle('is-active', isTarget);
      lnk.setAttribute('aria-selected', isTarget ? 'true' : 'false');
      if (isTarget) matchedLink = lnk;
    });
    panels.forEach((pnl) => {
      const isTarget = pnl.getAttribute('data-vf-tab-panel') === target;
      pnl.hidden = !isTarget;
      pnl.classList.remove('vf-tab-panel-in');
      if (isTarget) {
        void pnl.offsetWidth;
        pnl.classList.add('vf-tab-panel-in');
      }
    });
    if (matchedLink && typeof matchedLink.scrollIntoView === 'function') {
      try {
        matchedLink.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
      } catch {}
    }
    if (updateUrl && matchedLink && matchedLink.href && window.history?.replaceState) {
      try {
        window.history.replaceState(null, '', matchedLink.href);
      } catch {}
    }
    return true;
  };

  document.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
    const tabLink = e.target?.closest?.('[data-vf-tab-target]');
    if (tabLink) {
      const scopeEl = tabLink.closest('[data-vf-tabs]');
      const target = tabLink.getAttribute('data-vf-tab-target');
      if (!scopeEl || !target) return;
      e.preventDefault();
      const shouldPushUrl = scopeEl.getAttribute('data-vf-tabs') === 'member-profile';
      activateTab(scopeEl, target, shouldPushUrl);
      return;
    }

    const jumpBtn = e.target?.closest?.('[data-vf-tab-jump]');
    if (jumpBtn) {
      const target = jumpBtn.getAttribute('data-vf-tab-jump');
      const scopeName = jumpBtn.getAttribute('data-vf-tabs-scope');
      const scopeEl = scopeName ? document.querySelector(`[data-vf-tabs="${scopeName}"]`) : document.querySelector('[data-vf-tabs]');
      if (!scopeEl || !target) return;
      e.preventDefault();
      if (activateTab(scopeEl, target, true)) {
        const editForm = document.getElementById('vf-edit-profile-form');
        const targetNode = editForm || scopeEl;
        targetNode.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const firstInput = editForm?.querySelector('input:not([type="hidden"]), textarea');
        if (firstInput) setTimeout(() => firstInput.focus(), 220);
      }
      return;
    }

    const shareBtn = e.target?.closest?.('[data-vf-copy-profile-url]');
    if (shareBtn) {
      const path = shareBtn.getAttribute('data-vf-copy-profile-url') || window.location.pathname;
      const fullUrl = path.startsWith('http') ? path : `${window.location.origin}${vfUrl(path)}`;
      const onSuccess = () => {
        const label = shareBtn.querySelector('span');
        const prev = label ? label.textContent : 'Udostępnij';
        shareBtn.classList.add('is-copied');
        if (label) label.textContent = 'Skopiowano!';
        showToast('Skopiowano link do profilu.');
        setTimeout(() => {
          shareBtn.classList.remove('is-copied');
          if (label) label.textContent = prev || 'Udostępnij';
        }, 1800);
      };
      if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(fullUrl).then(onSuccess).catch(() => showToast('Nie udało się skopiować linku.'));
      } else {
        showToast(fullUrl);
      }
      return;
    }

    const toggleBtn = e.target?.closest?.('[data-vf-toggle-target]');
    if (toggleBtn) {
      const targetId = toggleBtn.getAttribute('data-vf-toggle-target');
      if (!targetId) return;
      const panel = document.getElementById(targetId);
      if (!panel) return;
      const willOpen = panel.hidden;
      if (willOpen) {
        panel.hidden = false;
        panel.classList.remove('hidden');
        panel.classList.add('transition-all', 'duration-150', 'opacity-0', 'scale-95');
        requestAnimationFrame(() => {
          requestAnimationFrame(() => {
            panel.classList.remove('opacity-0', 'scale-95');
          });
        });
      } else {
        panel.hidden = true;
      }
      document.querySelectorAll('[data-vf-toggle-target]').forEach((ctrl) => {
        if (ctrl.getAttribute('data-vf-toggle-target') === targetId && ctrl.hasAttribute('aria-expanded')) {
          ctrl.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        }
      });
      if (willOpen) {
        const focusEl = panel.querySelector('.vf-editor-surface, input:not([type="hidden"]), textarea:not([style*="display: none"]), select');
        if (focusEl && typeof focusEl.focus === 'function') {
          setTimeout(() => focusEl.focus(), 30);
        }
      }
    }
  });

  // Kopiowanie bezpośredniego linku do posta + animacja podświetlenia
  const flashPostByHash = (hash) => {
    if (!hash || !hash.startsWith('#post-')) return;
    const target = document.querySelector(hash);
    if (!target) return;
    target.classList.remove('vf-post-flash');
    void target.offsetWidth;
    target.classList.add('vf-post-flash');
  };
  if (window.location.hash && window.location.hash.startsWith('#post-')) {
    setTimeout(() => flashPostByHash(window.location.hash), 180);
  }
  document.querySelectorAll('[data-vf-copy-link]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      if (btn.tagName === 'A') e.preventDefault();
      const hash = btn.getAttribute('data-vf-copy-link') || '';
      const fullUrl = `${window.location.origin}${window.location.pathname}${window.location.search}${hash}`;
      const done = () => {
        flashPostByHash(hash);
        if (hash && window.history?.replaceState) {
          try { window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}${hash}`); } catch {}
        }
        btn.classList.add('is-copied');
        setTimeout(() => btn.classList.remove('is-copied'), 1200);
      };
      if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(fullUrl).then(done).catch(() => {
          const tmp = document.createElement('textarea');
          tmp.value = fullUrl;
          tmp.style.position = 'fixed';
          tmp.style.opacity = '0';
          document.body.appendChild(tmp);
          tmp.select();
          try { document.execCommand('copy'); } catch {}
          tmp.remove();
          done();
        });
      } else {
        const tmp = document.createElement('textarea');
        tmp.value = fullUrl;
        tmp.style.position = 'fixed';
        tmp.style.opacity = '0';
        document.body.appendChild(tmp);
        tmp.select();
        try { document.execCommand('copy'); } catch {}
        tmp.remove();
        done();
      }
    });
  });

  // Natychmiastowe filtrowanie list w działach, ACP i ModCP (w tym filtr „Bez odpowiedzi”)
  document.querySelectorAll('[data-vf-filter-input]').forEach((input) => {
    const listKey = input.getAttribute('data-vf-filter-input');
    const listEl = listKey ? document.querySelector(`[data-vf-filter-list="${listKey}"]`) : null;
    if (!listEl) return;
    const items = Array.from(listEl.querySelectorAll('[data-vf-filter-item]'));
    const quickBtns = Array.from(document.querySelectorAll(`[data-vf-quick-status][data-vf-quick-target="${listKey}"]`));
    const catSelect = document.querySelector(`[data-vf-mod-cat-filter="${listKey}"]`);
    let activeStatus = '';

    const applyFilter = () => {
      const q = input.value.trim().toLowerCase();
      const cat = catSelect ? (catSelect.value || 'all').toLowerCase() : 'all';
      items.forEach((item) => {
        const hay = (item.getAttribute('data-vf-filter-item') || item.textContent || '').toLowerCase();
        const matchesText = q === '' || hay.includes(q);
        const matchesStatus = activeStatus !== 'unanswered' || Number(item.getAttribute('data-vf-replies') || '0') === 0;
        const itemCat = (item.getAttribute('data-vf-report-cat') || '').toLowerCase();
        const matchesCat = cat === 'all' || itemCat === cat;
        item.hidden = !(matchesText && matchesStatus && matchesCat);
      });
    };

    input.addEventListener('input', applyFilter);
    if (catSelect) catSelect.addEventListener('change', applyFilter);
    quickBtns.forEach((qBtn) => {
      qBtn.addEventListener('click', () => {
        const mode = qBtn.getAttribute('data-vf-quick-status') || '';
        activeStatus = activeStatus === mode ? '' : mode;
        quickBtns.forEach((b) => {
          const on = activeStatus !== '' && b.getAttribute('data-vf-quick-status') === activeStatus;
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        applyFilter();
      });
    });
  });

  // Bezpieczny prefetch podstron read-only po najechaniu myszą
  const conn = navigator.connection;
  const allowPrefetch = !(conn && (conn.saveData || conn.effectiveType === '2g'));
  if (allowPrefetch) {
    const prefetched = new Set();
    let prefetchTimer = null;
    const canPrefetchUrl = (anchor) => {
      if (!anchor || anchor.hasAttribute('data-vf-tab-target') || anchor.hasAttribute('data-vf-tab-jump')) return false;
      const href = anchor.getAttribute('href') || '';
      if (!href || href.startsWith('#')) return false;
      let url;
      try {
        url = new URL(anchor.href, window.location.origin);
      } catch {
        return false;
      }
      if (url.origin !== window.location.origin) return false;
      if (url.pathname + url.search === window.location.pathname + window.location.search) return false;
      const relPath = VF_BASE && url.pathname.startsWith(VF_BASE) ? (url.pathname.slice(VF_BASE.length) || '/') : url.pathname;
      const safePrefixes = ['/', '/activity', '/members', '/bookmarks', '/forum/', '/topic/', '/member/', '/tag/'];
      return relPath === '/' || safePrefixes.some((p) => p !== '/' && relPath.startsWith(p));
    };

    const schedulePrefetch = (anchor) => {
      if (prefetched.size >= 16 || !canPrefetchUrl(anchor)) return;
      const targetHref = anchor.href;
      if (prefetched.has(targetHref)) return;
      clearTimeout(prefetchTimer);
      prefetchTimer = setTimeout(() => {
        if (prefetched.has(targetHref) || prefetched.size >= 16) return;
        prefetched.add(targetHref);
        const link = document.createElement('link');
        link.rel = 'prefetch';
        link.as = 'document';
        link.href = targetHref;
        document.head.appendChild(link);
      }, 35);
    };

    document.addEventListener('pointerover', (e) => {
      const anchor = e.target?.closest?.('a[href]');
      if (anchor) schedulePrefetch(anchor);
    });
    document.addEventListener('focusin', (e) => {
      const anchor = e.target?.closest?.('a[href]');
      if (anchor) schedulePrefetch(anchor);
    });
  }

  // Zapamiętywanie zwiniętych kategorii (delegowane) + przełącznik nieprzeczytanych działów
  let collapsedCatIds = [];
  try {
    const savedCats = JSON.parse(localStorage.getItem('vf-collapsed-cats') || '[]');
    if (Array.isArray(savedCats)) collapsedCatIds = savedCats.map(Number);
  } catch {}
  document.querySelectorAll('[data-vf-cat-toggle]').forEach((btn) => {
    const catId = Number(btn.getAttribute('data-vf-cat-toggle') || '0');
    const card = btn.closest('.vf-card');
    if (card && catId && collapsedCatIds.includes(catId)) {
      card.classList.add('is-collapsed');
      btn.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('click', (e) => {
    const btn = e.target?.closest?.('[data-vf-cat-toggle]');
    if (!btn) return;
    const catId = Number(btn.getAttribute('data-vf-cat-toggle') || '0');
    const card = btn.closest('.vf-card');
    if (!card || !catId) return;
    const isCollapsed = card.classList.toggle('is-collapsed');
    btn.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
    if (isCollapsed) {
      if (!collapsedCatIds.includes(catId)) collapsedCatIds.push(catId);
    } else {
      collapsedCatIds = collapsedCatIds.filter((id) => id !== catId);
    }
    try {
      localStorage.setItem('vf-collapsed-cats', JSON.stringify(collapsedCatIds));
    } catch {}
  });

  const unreadOnlyBtn = document.querySelector('[data-vf-unread-only-btn]');
  const filterEmptyBox = document.querySelector('[data-vf-forum-filter-empty]');
  const filterResetBtn = document.querySelector('[data-vf-forum-filter-reset]');
  if (unreadOnlyBtn) {
    const catCards = Array.from(document.querySelectorAll('[data-vf-cat-card]'));
    let onlyUnread = false;
    const applyUnreadFilter = () => {
      let visibleCats = 0;
      catCards.forEach((card) => {
        const items = Array.from(card.querySelectorAll('[data-vf-forum-item]'));
        let anyVisible = false;
        items.forEach((it) => {
          const isUnread = it.getAttribute('data-vf-forum-unread') === '1';
          const show = !onlyUnread || isUnread;
          it.style.display = show ? '' : 'none';
          if (show) anyVisible = true;
        });
        const cardVisible = onlyUnread ? anyVisible : true;
        card.style.display = cardVisible ? '' : 'none';
        if (cardVisible) {
          visibleCats += 1;
          if (onlyUnread) card.classList.remove('is-collapsed');
        }
      });
      if (filterEmptyBox) {
        filterEmptyBox.hidden = !(visibleCats === 0 && onlyUnread);
      }
    };
    unreadOnlyBtn.addEventListener('click', () => {
      onlyUnread = !onlyUnread;
      unreadOnlyBtn.classList.toggle('is-active', onlyUnread);
      unreadOnlyBtn.setAttribute('aria-pressed', onlyUnread ? 'true' : 'false');
      applyUnreadFilter();
    });
    if (filterResetBtn) {
      filterResetBtn.addEventListener('click', () => {
        onlyUnread = false;
        unreadOnlyBtn.classList.remove('is-active');
        unreadOnlyBtn.setAttribute('aria-pressed', 'false');
        applyUnreadFilter();
      });
    }
  }

  // Animowane liczniki statystyk Hero (tabular-nums, respektuje prefers-reduced-motion)
  const countUpEls = Array.from(document.querySelectorAll('[data-vf-countup]'));
  if (countUpEls.length > 0) {
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reduceMotion) {
      countUpEls.forEach((el) => {
        const target = parseInt(el.getAttribute('data-vf-countup') || el.textContent || '0', 10);
        if (!Number.isFinite(target) || target <= 1) return;
        const duration = 420;
        const start = performance.now();
        const step = (now) => {
          const t = Math.min(1, (now - start) / duration);
          const eased = 1 - Math.pow(1 - t, 3);
          el.textContent = String(Math.round(target * eased));
          if (t < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
      });
    }
  }

  // Podgląd wybranego avatara przed zapisaniem profilu
  const avatarInput = document.querySelector('[data-vf-avatar-input]');
  if (avatarInput) {
    const avatarPreview = document.querySelector('[data-vf-avatar-preview]');
    const avatarFilename = document.querySelector('[data-vf-avatar-filename]');
    avatarInput.addEventListener('change', () => {
      const file = avatarInput.files && avatarInput.files[0];
      if (!file) return;
      const sizeKb = Math.max(1, Math.round(file.size / 1024));
      const tooBig = file.size > 2 * 1024 * 1024;
      if (avatarFilename) {
        avatarFilename.textContent = tooBig
          ? `${file.name} (${sizeKb} KB) — przekracza limit 2 MB!`
          : `${file.name} (${sizeKb} KB)`;
        avatarFilename.style.color = tooBig ? '#dc2626' : '';
      }
      if (avatarPreview && file.type.startsWith('image/') && !tooBig) {
        const objectUrl = URL.createObjectURL(file);
        avatarPreview.innerHTML = '';
        const img = document.createElement('img');
        img.src = objectUrl;
        img.alt = 'Podgląd nowego avatara';
        img.onload = () => URL.revokeObjectURL(objectUrl);
        avatarPreview.appendChild(img);
      }
    });
  }

  // Lista wybranych załączników przed wysłaniem tematu / odpowiedzi / edycji
  document.querySelectorAll('[data-vf-attach-input]').forEach((input) => {
    const picker = input.closest('.vf-attach-picker');
    const previewList = picker?.querySelector('[data-vf-attach-preview]');
    if (!previewList) return;
    input.addEventListener('change', () => {
      const files = Array.from(input.files || []);
      previewList.innerHTML = '';
      if (files.length === 0) {
        previewList.hidden = true;
        return;
      }
      previewList.hidden = false;
      files.forEach((f, idx) => {
        const chip = document.createElement('span');
        const overCount = idx >= 5;
        const overSize = f.size > 5 * 1024 * 1024;
        chip.className = 'vf-attach-chip' + (overCount || overSize ? ' is-warn' : '');
        const sizeLabel = f.size >= 1048576
          ? `${(f.size / 1048576).toFixed(1)} MB`
          : `${Math.max(1, Math.round(f.size / 1024))} KB`;
        chip.textContent = `${f.name} · ${sizeLabel}${overCount ? ' (ponad limit 5 plików)' : overSize ? ' (za duży > 5 MB)' : ''}`;
        previewList.appendChild(chip);
      });
    });
  });

  // Lightbox do powiększania zdjęć z załączników i postów (z dopasowaniem 1:1 / Dopasuj i wymiarami)
  const lightboxEl = document.querySelector('[data-vf-lightbox]');
  const lightboxImg = document.querySelector('[data-vf-lightbox-img]');
  const lightboxClose = document.querySelector('[data-vf-lightbox-close]');
  const lightboxZoomBtn = document.querySelector('[data-vf-lightbox-zoom]');
  const lightboxDims = document.querySelector('[data-vf-lightbox-dims]');
  const lightboxCaption = document.querySelector('[data-vf-lightbox-caption]');
  if (lightboxEl && lightboxImg) {
    const syncLightboxZoom = (zoomed) => {
      lightboxEl.classList.toggle('is-zoomed', zoomed);
      if (lightboxZoomBtn) {
        lightboxZoomBtn.textContent = zoomed ? 'Dopasuj' : '100%';
        lightboxZoomBtn.title = zoomed ? 'Dopasuj do ekranu' : 'Powiększ 1:1';
      }
    };
    const updateDims = () => {
      if (!lightboxDims) return;
      if (lightboxImg.naturalWidth > 0 && lightboxImg.naturalHeight > 0) {
        lightboxDims.textContent = `${lightboxImg.naturalWidth} × ${lightboxImg.naturalHeight} px`;
        lightboxDims.hidden = false;
      } else {
        lightboxDims.hidden = true;
      }
    };
    lightboxImg.addEventListener('load', updateDims);
    lightboxImg.addEventListener('click', (e) => {
      e.stopPropagation();
      syncLightboxZoom(!lightboxEl.classList.contains('is-zoomed'));
    });
    lightboxZoomBtn?.addEventListener('click', (e) => {
      e.stopPropagation();
      syncLightboxZoom(!lightboxEl.classList.contains('is-zoomed'));
    });
    const openLightbox = (src, altText) => {
      if (!src) return;
      syncLightboxZoom(false);
      if (lightboxDims) lightboxDims.hidden = true;
      lightboxImg.src = src;
      lightboxImg.alt = altText || 'Podgląd obrazu';
      if (lightboxCaption) {
        const cap = String(altText || '').trim();
        lightboxCaption.textContent = cap;
        lightboxCaption.hidden = !cap;
      }
      vfAnimateShowModal(lightboxEl, '[data-vf-lightbox-img]');
      if (lightboxImg.complete) updateDims();
    };
    const closeLightbox = () => {
      vfAnimateHideModal(lightboxEl, '[data-vf-lightbox-img]');
      syncLightboxZoom(false);
      window.setTimeout(() => { if (lightboxEl.hidden) lightboxImg.src = ''; }, 210);
    };
    document.addEventListener('click', (e) => {
      const trigger = e.target?.closest?.('[data-vf-lightbox-src]');
      if (trigger) {
        e.preventDefault();
        openLightbox(
          trigger.getAttribute('data-vf-lightbox-src'),
          trigger.getAttribute('data-vf-lightbox-alt') || ''
        );
        return;
      }
      const postImg = e.target?.closest?.('.vf-post-content img');
      if (postImg && !postImg.closest('a') && !postImg.classList.contains('vf-custom-emoji')) {
        e.preventDefault();
        openLightbox(postImg.currentSrc || postImg.src, postImg.alt || '');
      }
    });
    lightboxClose?.addEventListener('click', closeLightbox);
    lightboxEl.addEventListener('click', (e) => {
      if (e.target === lightboxEl) closeLightbox();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !lightboxEl.hidden) {
        closeLightbox();
      }
    });
  }

  // Real-time obecność (wszędzie: kto online, kto aktualnie w temacie, powiadomienia i nowe posty)
  const pageTypeMeta = document.querySelector('meta[name="vf-page-type"]')?.getAttribute('content') || 'home';
  const topicIdMeta = Number(document.querySelector('meta[name="vf-topic-id"]')?.getAttribute('content') || '0');
  const forumIdMeta = Number(document.querySelector('meta[name="vf-forum-id"]')?.getAttribute('content') || '0');
  const targetMemberIdMeta = Number(document.querySelector('meta[name="vf-target-member-id"]')?.getAttribute('content') || '0');
  const topicPresenceBar = document.querySelector('[data-vf-topic-presence]');
  let currentLastPostId = Number(topicPresenceBar?.getAttribute('data-last-post-id') || '0');
  let currentPostsCount = Number(topicPresenceBar?.getAttribute('data-posts-count') || '0');
  const baseDocumentTitle = (document.title || 'VeloForum').replace(/^\(\d+\)\s+/, '');
  let lastUnreadNotifs = null;
  let lastUnreadPms = null;

  const safeColorHex = (hex) => (/^#[0-9a-fA-F]{3,8}$/.test(String(hex || '').trim()) ? String(hex).trim() : '#2563eb');
  const sanitizeInlineCssSafe = (rawStyle) => {
    const style = String(rawStyle || '').trim();
    if (!style || /expression\s*\(|javascript\s*:|vbscript\s*:|@import|behavior\s*:|-moz-binding|data\s*:\s*text\/html/i.test(style)) {
      return '';
    }
    const urlMatches = style.match(/url\s*\(([^)]*)\)/gi) || [];
    for (const um of urlMatches) {
      const inner = um.replace(/^url\s*\(/i, '').replace(/\)$/, '').trim().replace(/^['"]|['"]$/g, '');
      if (!/^(https?:\/\/|\/uploads\/|\/assets\/)/i.test(inner)) {
        return '';
      }
    }
    return style;
  };

  const sanitizeAffixDom = (rawHtml) => {
    const tmp = document.createElement('div');
    tmp.innerHTML = String(rawHtml || '')
      .replace(/<(script|style|iframe|object|embed)[^>]*>[\s\S]*?<\/\1>/gi, '')
      .replace(/\son[a-z]+\s*=\s*(?:"[^"]*"|'[^']*'|[^\s>]+)/gi, '');
    const allowedTags = new Set(['SPAN', 'STRONG', 'B', 'EM', 'I', 'U', 'SMALL', 'SUP', 'SUB', 'FONT', 'IMG']);
    const walk = (node) => {
      Array.from(node.childNodes).forEach((child) => {
        if (child.nodeType === 1) {
          const tag = child.tagName;
          if (!allowedTags.has(tag)) {
            const frag = document.createDocumentFragment();
            while (child.firstChild) frag.appendChild(child.firstChild);
            node.replaceChild(frag, child);
            walk(node);
            return;
          }
          Array.from(child.attributes).forEach((attr) => {
            const an = attr.name.toLowerCase();
            const av = attr.value || '';
            if (an === 'style') {
              const safeCss = sanitizeInlineCssSafe(av);
              if (safeCss) child.setAttribute('style', safeCss);
              else child.removeAttribute('style');
            } else if (an === 'class') {
              child.setAttribute('class', av.replace(/[^a-zA-Z0-9 _-]/g, ''));
            } else if (an === 'aria-hidden' && (av === 'true' || av === 'false')) {
              // keep safe aria-hidden for Font Awesome
            } else if (tag === 'FONT' && an === 'color' && /^#[0-9a-fA-F]{3,8}$/.test(av.trim())) {
              // keep safe color
            } else if (tag === 'IMG' && (an === 'src' || an === 'alt' || an === 'width' || an === 'height')) {
              if (an === 'src' && !/^(https?:\/\/|\/)/i.test(av.trim())) child.removeAttribute('src');
            } else {
              child.removeAttribute(attr.name);
            }
          });
          walk(child);
        }
      });
    };
    walk(tmp);
    return tmp.innerHTML;
  };

  const formatUsernameHtml = (username, colorHex, prefixHtml, suffixHtml, groupName) => {
    const safeName = esc(String(username || 'Użytkownik'));
    const color = /^#[0-9a-fA-F]{3,8}$/.test(String(colorHex || '').trim()) ? String(colorHex).trim() : '';
    const titleAttr = groupName && String(groupName).trim() !== '' ? ` title="Grupa: ${esc(String(groupName).trim())}"` : '';
    const rawPrefix = String(prefixHtml || '').replace(/[\r\n\0]/g, '');
    const rawSuffix = String(suffixHtml || '').replace(/[\r\n\0]/g, '');
    if (rawPrefix.trim() !== '' || rawSuffix.trim() !== '') {
      const combined = sanitizeAffixDom(`${rawPrefix}${safeName}${rawSuffix}`);
      const hasCustomColor = /color\s*:|-webkit-text-fill-color|background-clip/i.test(rawPrefix);
      const styleAttr = !hasCustomColor && color ? ` style="color:${esc(color)};"` : '';
      return `<span class="vf-user-formatted"${styleAttr}${titleAttr}>${combined}</span>`;
    }
    const styleAttr = color ? ` style="color:${esc(color)};font-weight:700;"` : ' style="font-weight:700;"';
    return `<span class="vf-user-formatted"${styleAttr}${titleAttr}>${safeName}</span>`;
  };

  const syncPmCounters = (unreadMessages) => {
    const cnt = Math.max(0, Number(unreadMessages || 0));
    document.querySelectorAll('[data-vf-pm-count-text]').forEach((el) => {
      el.textContent = cnt > 0 ? ` (${cnt})` : '';
    });
    document.querySelectorAll('[data-vf-pm-badge], [data-vf-mob-pm-badge]').forEach((el) => {
      el.textContent = String(cnt);
      el.hidden = cnt <= 0;
    });
  };

  const syncDocumentTitleBadge = (notifs, pms) => {
    const total = Math.max(0, Number(notifs || 0)) + Math.max(0, Number(pms || 0));
    document.title = total > 0 ? `(${total}) ${baseDocumentTitle}` : baseDocumentTitle;
  };

  const seenLiveNotifIds = new Set();
  let notifBaselineSeeded = false;
  let lastLiveNotifId = 0;

  const triggerBellRingAnimation = () => {
    const bell = document.querySelector('[data-vf-notif-trigger]');
    if (!bell) return;
    bell.classList.remove('vf-bell-ring');
    void bell.offsetWidth;
    bell.classList.add('vf-bell-ring');
    setTimeout(() => bell.classList.remove('vf-bell-ring'), 760);
  };

  const deliverLiveNotification = (item, nextUnreadCount, fromBroadcast) => {
    if (!item || !item.id) return false;
    const nid = Number(item.id);
    if (!nid || seenLiveNotifIds.has(nid)) return false;
    seenLiveNotifIds.add(nid);
    if (nid > lastLiveNotifId) lastLiveNotifId = nid;

    if (typeof nextUnreadCount === 'number') {
      lastUnreadNotifs = nextUnreadCount;
      syncNotifBadgesGlobal(nextUnreadCount);
      syncDocumentTitleBadge(nextUnreadCount, lastUnreadPms ?? 0);
    } else if (lastUnreadNotifs !== null) {
      lastUnreadNotifs += 1;
      syncNotifBadgesGlobal(lastUnreadNotifs);
      syncDocumentTitleBadge(lastUnreadNotifs, lastUnreadPms ?? 0);
    }

    triggerBellRingAnimation();
    showRichNotificationToast(item);
    if (!fromBroadcast) {
      playNotificationChime();
    }

    // Jeśli dropdown powiadomień jest otwarty, dopisz nowe powiadomienie na górze listy na żywo
    if (notifPopover && notifPopover.style.display === 'block') {
      const listEl = notifPopover.querySelector('[data-vf-notif-list]');
      if (listEl && !listEl.querySelector(`[data-vf-notif-id="${nid}"]`)) {
        if (listEl.textContent && listEl.textContent.includes('Brak powiadomień')) {
          listEl.innerHTML = '';
        }
        listEl.prepend(buildNotifPopoverRow({ ...item, is_read: 0 }));
      }
    }
    return true;
  };

  const applyLivePresencePayload = (data) => {
    if (!data || !data.ok) return;

    // 1. Nieprzeczytane powiadomienia i prywatne wiadomości w nawigacji + tytuł karty + bogate toasty
    const nextNotifs = typeof data.unread_count === 'number' ? data.unread_count : (lastUnreadNotifs ?? 0);
    const nextPms = typeof data.unread_messages_count === 'number' ? data.unread_messages_count : (lastUnreadPms ?? 0);

    // Obsłuż szczegółowe nowe powiadomienia (np. polubienia/reakcje) jako fallback dla SSE z deduplikacją po ID
    const unreadList = Array.isArray(data.latest_unread_notifications) ? data.latest_unread_notifications : [];
    let deliveredDetailed = false;
    if (!notifBaselineSeeded) {
      unreadList.forEach((un) => {
        const nid = Number(un.id || 0);
        if (nid > 0) {
          seenLiveNotifIds.add(nid);
          if (nid > lastLiveNotifId) lastLiveNotifId = nid;
        }
      });
      notifBaselineSeeded = true;
    } else if (unreadList.length > 0) {
      // Przetwarzaj od najstarszego nieprzeczytanego do najnowszego
      unreadList
        .slice()
        .reverse()
        .forEach((un) => {
          if (deliverLiveNotification(un, nextNotifs, false)) {
            deliveredDetailed = true;
          }
        });
    }

    if (typeof data.unread_count === 'number') {
      if (!deliveredDetailed && lastUnreadNotifs !== null && data.unread_count > lastUnreadNotifs && typeof showToast === 'function') {
        triggerBellRingAnimation();
        showToast('Masz nowe powiadomienie na forum.');
      }
      lastUnreadNotifs = data.unread_count;
      syncNotifBadgesGlobal(data.unread_count);
    }
    if (typeof data.unread_messages_count === 'number') {
      if (lastUnreadPms !== null && data.unread_messages_count > lastUnreadPms && typeof showToast === 'function') {
        showToast('Otrzymano nową wiadomość prywatną.');
      }
      lastUnreadPms = data.unread_messages_count;
      syncPmCounters(data.unread_messages_count);
    }
    syncDocumentTitleBadge(nextNotifs, nextPms);

    // 1a. Statystyki forum oraz licznik aktywnych 24h na żywo
    if (data.forum_stats && typeof data.forum_stats === 'object') {
      ['topics', 'posts', 'members', 'chat-messages'].forEach((key) => {
        if (typeof data.forum_stats[key] === 'number') {
          const valStr = key === 'chat-messages'
            ? Number(data.forum_stats[key]).toLocaleString('pl-PL')
            : String(data.forum_stats[key]);
          document.querySelectorAll(`[data-vf-stat="${key}"]`).forEach((el) => {
            el.textContent = valStr;
          });
        }
      });
    }
    if (typeof data.recent_24h_count === 'number') {
      document.querySelectorAll('[data-vf-recent-24h-count]').forEach((el) => {
        el.textContent = `${data.recent_24h_count} osób`;
      });
    }

    // 1b. Widget boczny "Ostatnia aktywność" na żywo bez przeładowania strony + plakietka "Nowa"
    const liveActivityEl = document.querySelector('[data-vf-live-activity]');
    if (liveActivityEl && Array.isArray(data.latest_activity)) {
      if (!liveActivityEl._vfKnownActivity) {
        const initMap = new Map();
        liveActivityEl.querySelectorAll('[data-topic-id]').forEach((row) => {
          const tid = Number(row.getAttribute('data-topic-id') || '0');
          const tAt = Number(row.getAttribute('data-last-post-at') || '0');
          if (tid > 0) initMap.set(tid, tAt);
        });
        liveActivityEl._vfKnownActivity = initMap;
        liveActivityEl._vfFreshActivity = new Set();
        liveActivityEl._vfHasBaseline = true;
        liveActivityEl._vfLastSig = '';
      }
      const knownMap = liveActivityEl._vfKnownActivity;
      const freshSet = liveActivityEl._vfFreshActivity;

      if (data.latest_activity.length === 0) {
        if (liveActivityEl._vfLastSig !== 'EMPTY') {
          liveActivityEl._vfLastSig = 'EMPTY';
          liveActivityEl.innerHTML = '<div class="vf-activity-empty"><span class="vf-muted">Brak ostatnich wpisów.</span></div>';
        }
      } else {
        data.latest_activity.forEach((lt) => {
          const tid = Number(lt.id || 0);
          const tAt = Number(lt.last_post_at || 0);
          if (tid <= 0) return;
          if (liveActivityEl._vfHasBaseline) {
            const prevAt = knownMap.get(tid);
            if (prevAt === undefined || (tAt > 0 && prevAt > 0 && tAt > prevAt)) {
              freshSet.add(tid);
            }
          }
          knownMap.set(tid, tAt);
        });

        const nextSig = data.latest_activity
          .map((lt) => `${Number(lt.id || 0)}:${Number(lt.last_post_at || 0)}:${Number(lt.posts_count || 1)}:${String(lt.title || '')}:${String(lt.last_poster_name || '')}:${String(lt.relative_time || '')}:${freshSet.has(Number(lt.id || 0)) ? 1 : 0}`)
          .join('|');

        if (nextSig !== liveActivityEl._vfLastSig) {
          liveActivityEl._vfLastSig = nextSig;
          liveActivityEl.innerHTML = data.latest_activity
            .map((lt) => {
              const tid = Number(lt.id || 0);
              const tAt = Number(lt.last_post_at || 0);
              const isFresh = freshSet.has(tid);
              const topicUrl = esc(lt.url || '#');
              const forumUrl = esc(lt.forum_url || '#');
              const lpName = String(lt.last_poster_name || 'Gość');
              const lpInit = vfAvatarInitial(lpName);
              const lpBg = vfAvatarColor(lt.last_poster_color, lpName);
              const lpStyle = vfAvatarBgStyle(lt.last_poster_avatar, lt.last_poster_color, lpName);
              const avInner = lt.last_poster_avatar
                ? `<img src="${esc(lt.last_poster_avatar)}" alt="${esc(lpName)}" data-vf-initials="${esc(lpInit)}" data-vf-avatar-color="${esc(lpBg)}" loading="lazy" decoding="async">`
                : esc(lpInit);
              const avatarWrapHtml = lt.last_poster_url
                ? `<a href="${esc(lt.last_poster_url)}" class="vf-avatar vf-activity-avatar"${lpStyle ? ` style="${lpStyle}"` : ''} data-vf-avatar-color="${esc(lpBg)}" tabindex="-1" aria-hidden="true">${avInner}</a>`
                : `<span class="vf-avatar vf-activity-avatar"${lpStyle ? ` style="${lpStyle}"` : ''} data-vf-avatar-color="${esc(lpBg)}" aria-hidden="true">${avInner}</span>`;
              const prefixHtml = lt.prefix_label
                ? `<span class="vf-prefix" style="color:${esc(lt.prefix_color || '#2563eb')};">${esc(lt.prefix_label)}</span> `
                : '';
              const posterHtml = lt.last_poster_url
                ? `<a href="${esc(lt.last_poster_url)}" class="vf-activity-author">${lt.last_poster_html || esc(lpName)}</a>`
                : `<span class="vf-activity-author">${lt.last_poster_html || esc(lpName)}</span>`;
              const replies = Math.max(0, Number(lt.posts_count || 1) - 1);
              const repliesHtml = replies > 0
                ? `<span class="vf-activity-replies" title="${replies} odpowiedzi"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg><span>${replies}</span></span>`
                : '';
              return `
                <div class="vf-activity-item${isFresh ? ' is-fresh' : ''}" data-topic-id="${tid}" data-last-post-at="${tAt}">
                  ${avatarWrapHtml}
                  <div class="vf-activity-body">
                    <div class="vf-activity-item-head">
                      <div class="vf-activity-item-title">
                        ${prefixHtml}<a href="${topicUrl}">${esc(lt.title || '')}</a>
                      </div>
                      ${isFresh ? '<span class="vf-activity-new-badge">Nowa</span>' : repliesHtml}
                    </div>
                    <div class="vf-activity-item-meta">
                      ${posterHtml}
                      <span class="vf-meta-sep" aria-hidden="true">·</span>
                      <a href="${forumUrl}" class="vf-activity-forum">${esc(lt.forum_name || '')}</a>
                      <span class="vf-meta-sep" aria-hidden="true">·</span>
                      <span class="vf-activity-time">${esc(lt.relative_time || 'przed chwilą')}</span>
                    </div>
                  </div>
                </div>`;
            })
            .join('');
        }
      }
    }

    // 2. Dolny widget "Kto jest online w społeczności" (użytkownicy + goście)
    const onlineCountEl = document.querySelector('[data-vf-online-count-text]');
    const onlineListEl = document.querySelector('[data-vf-online-list]');
    const mCount = Number(data.online_members_count || 0);
    const gCount = Number(data.online_guests_count || 0);
    if (onlineCountEl) {
      onlineCountEl.textContent = `${mCount + gCount} online · ${mCount} użytkowników · ${gCount} gości`;
    }
    if (onlineListEl && Array.isArray(data.online_members)) {
      if (data.online_members.length === 0 && gCount === 0) {
        onlineListEl.innerHTML = '<span class="vf-muted" style="font-size:0.84rem;">Brak aktywnych użytkowników i gości w ostatnich 20 minutach.</span>';
      } else {
        const membersHtml = data.online_members
          .map((om) => {
            const name = String(om.username || 'Użytkownik');
            const init = vfAvatarInitial(name);
            const avColor = vfAvatarColor(om.group_color, name);
            const slug = String(om.slug || 'profil');
            const tip = om.viewing_text
              ? String(om.viewing_text)
              : (om.topic_id && om.topic_title ? `Czyta temat: ${om.topic_title}` : 'Aktywny teraz');
            const avatarInner = om.avatar_url
              ? `<img src="${esc(om.avatar_url)}" alt="${esc(name)}" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(avColor)}">`
              : esc(init);
            const nameHtml = formatUsernameHtml(name, om.group_color, om.group_prefix, om.group_suffix, om.group_name);
            return `<a href="${vfUrl(`/member/${Number(om.id)}-${esc(slug)}`)}" class="vf-online-chip" title="${esc(tip)}"><span class="vf-avatar" style="width:24px;height:24px;border-radius:7px;font-size:0.68rem;${vfAvatarBgStyle(om.avatar_url, om.group_color, name)}">${avatarInner}<span class="vf-avatar-online" style="width:7px;height:7px;border-width:1.5px;" aria-hidden="true"></span></span><span>${nameHtml}</span></a>`;
          })
          .join('');
        const guestsHtml = gCount > 0
          ? `<a href="${vfUrl('/online?filter=guests')}" class="vf-online-guests-chip" title="Zobacz co przeglądają goście online">+ ${gCount} ${gCount === 1 ? 'gość' : 'gości'}</a>`
          : '';
        onlineListEl.innerHTML = membersHtml + guestsHtml;
      }
    }

    // 3. Kto aktualnie przegląda ten temat + lista czytelników na żywo + baner nowych odpowiedzi
    const viewersEl = document.querySelector('[data-vf-topic-viewers]');
    if (viewersEl && Array.isArray(data.topic_members)) {
      const guests = Number(data.topic_guests_count || 0);
      const chipsHtml = data.topic_members
        .map((tm) => {
          const name = String(tm.username || 'Użytkownik');
          const init = vfAvatarInitial(name);
          const avColor = vfAvatarColor(tm.group_color, name);
          const slug = String(tm.slug || 'profil');
          const avatarInner = tm.avatar_url
            ? `<img src="${esc(tm.avatar_url)}" alt="${esc(name)}" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(avColor)}">`
            : esc(init);
          const nameHtml = formatUsernameHtml(name, tm.group_color, tm.group_prefix, tm.group_suffix, tm.group_name);
          return `<a href="${vfUrl(`/member/${Number(tm.id)}-${esc(slug)}`)}" class="vf-participant-chip"><span class="vf-avatar" style="width:20px;height:20px;border-radius:6px;font-size:0.64rem;${vfAvatarBgStyle(tm.avatar_url, tm.group_color, name)}">${avatarInner}</span>${nameHtml}</a>`;
        })
        .join('');
      const suffix = guests > 0
        ? `<span class="vf-muted" style="font-size:0.78rem;">+ ${guests} ${guests === 1 ? 'gość' : 'gości'}</span>`
        : (data.topic_members.length === 0 ? '<span class="vf-muted" style="font-size:0.78rem;">Tylko Ty przeglądasz ten temat</span>' : '');
      viewersEl.innerHTML = chipsHtml + suffix;
    }

    if (Array.isArray(data.topic_readers)) {
      const rCount = Number(data.topic_readers_count ?? data.topic_readers.length);
      document.querySelectorAll('[data-vf-readers-count]').forEach((el) => {
        el.textContent = String(rCount);
      });
      const modalCountEl = document.querySelector('[data-vf-readers-modal-count]');
      if (modalCountEl) {
        modalCountEl.textContent = `${rCount} ${rCount === 1 ? 'użytkownik' : 'użytkowników'}`;
      }
      const searchWrap = document.querySelector('[data-vf-readers-search-wrap]');
      if (searchWrap) {
        searchWrap.hidden = rCount <= 3;
      }
      const gridEl = document.querySelector('[data-vf-readers-grid]');
      if (gridEl) {
        const sig = data.topic_readers.map((r) => `${r.member_id}:${r.read_at}:${r.is_online ? 1 : 0}`).join('|');
        if (gridEl._vfReadersSig !== sig) {
          gridEl._vfReadersSig = sig;
          if (data.topic_readers.length === 0) {
            gridEl.innerHTML = '<div class="vf-muted vf-readers-none" style="grid-column:1/-1;padding:24px 12px;text-align:center;font-size:0.85rem;">Brak zarejestrowanych odczytów tego wątku.</div>';
          } else {
            gridEl.innerHTML = data.topic_readers
              .map((r) => {
                const name = String(r.username || 'Użytkownik');
                const init = vfAvatarInitial(name);
                const avColor = vfAvatarColor(r.group_color, name);
                const avatarInner = r.avatar_url
                  ? `<img src="${esc(r.avatar_url)}" alt="${esc(name)}" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(avColor)}" loading="lazy" decoding="async">`
                  : esc(init);
                const onlineDot = r.is_online
                  ? '<span class="vf-avatar-online" style="width:8px;height:8px;border-width:1.5px;" title="Aktywny teraz"></span>'
                  : '';
                const dateText = r.read_date ? `${esc(r.read_date)} · ${esc(r.read_relative || '')}` : '—';
                return `<a href="${esc(r.profile_url || '#')}" class="vf-reader-item" data-vf-reader-item data-reader-name="${esc(name.toLowerCase())}"><span class="vf-avatar" style="width:32px;height:32px;border-radius:9px;flex-shrink:0;font-size:0.78rem;${vfAvatarBgStyle(r.avatar_url, r.group_color, name)}">${avatarInner}${onlineDot}</span><span class="vf-reader-meta"><span class="vf-reader-name">${r.username_html || esc(name)}</span><span class="vf-reader-date">${dateText}</span></span></a>`;
              })
              .join('');
            const filterInput = document.querySelector('[data-vf-readers-filter]');
            if (filterInput && filterInput.value) {
              filterInput.dispatchEvent(new Event('input'));
            }
          }
        }
      }
    }

    if (topicPresenceBar && data.topic_state) {
      const newCount = Number(data.topic_state.posts_count || 0);
      const newLastId = Number(data.topic_state.last_post_id || 0);
      const bannerEl = document.querySelector('[data-vf-topic-new-banner]');
      const bannerTextEl = document.querySelector('[data-vf-topic-new-text]');
      if (bannerEl && ((currentPostsCount > 0 && newCount > currentPostsCount) || (currentLastPostId > 0 && newLastId > currentLastPostId))) {
        const diff = Math.max(1, newCount - currentPostsCount);
        if (bannerTextEl) {
          const poster = data.topic_state.last_poster_name ? ` (ostatnio: ${data.topic_state.last_poster_name})` : '';
          bannerTextEl.textContent = `Pojawiły się nowe odpowiedzi w tym wątku (+${diff})${poster}.`;
        }
        bannerEl.hidden = false;
      }
    }
  };

  // Wczytywanie nowych odpowiedzi w temacie bez przeładowania strony (AJAX)
  const loadLivePostsBtn = document.querySelector('[data-vf-load-live-posts]');
  if (loadLivePostsBtn) {
    loadLivePostsBtn.addEventListener('click', async () => {
      const tid = Number(loadLivePostsBtn.getAttribute('data-topic-id') || topicIdMeta || 0);
      const container = document.querySelector('[data-vf-posts-container]');
      if (!tid || !container || loadLivePostsBtn.disabled) return;
      loadLivePostsBtn.disabled = true;
      const prevLabel = loadLivePostsBtn.textContent;
      loadLivePostsBtn.textContent = 'Wczytywanie...';
      try {
        const res = await fetch(vfUrl(`/api/topic/${tid}/live-posts?after_id=${currentLastPostId}`), {
          headers: { Accept: 'application/json' },
        });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const payload = await res.json();
        const items = Array.isArray(payload.posts) ? payload.posts : [];
        let appended = 0;
        items.forEach((p) => {
          const pid = Number(p.id || 0);
          if (!pid || document.getElementById(`post-${pid}`)) return;
          const aName = String(p.author_name || 'Użytkownik');
          const init = vfAvatarInitial(aName);
          const aBg = vfAvatarColor(p.group_color, aName);
          const aAvStyle = vfAvatarBgStyle(p.avatar_url, p.group_color, aName);
          const avatarInner = p.avatar_url
            ? `<img src="${esc(p.avatar_url)}" alt="${esc(aName)}" data-vf-initials="${esc(init)}" loading="lazy" decoding="async">`
            : esc(init);
          const authorHref = p.author_url ? ` href="${esc(p.author_url)}"` : '';
          const onlineDot = p.is_online ? '<span class="vf-avatar-online" title="Aktywny teraz" aria-label="Aktywny teraz"></span>' : '';
          const article = document.createElement('article');
          article.className = 'vf-post vf-post-perf vf-post-live-in';
          article.id = `post-${pid}`;
          article.setAttribute('data-vf-post-item', '');
          article.innerHTML = `
            <div class="vf-post-author has-tint" style="--vf-group-color:${esc(safeColorHex(p.group_color))};">
              <div class="vf-author-cover-band is-tint" aria-hidden="true"></div>
              <div class="vf-author-inner">
                <div class="vf-author-card-top">
                  <div class="vf-author-avatar-wrap">
                    <a${authorHref} class="vf-avatar vf-author-avatar-lg"${aAvStyle ? ` style="${aAvStyle}"` : ''} data-vf-avatar-color="${esc(aBg)}">${avatarInner}</a>
                    ${onlineDot}
                  </div>
                  <div class="vf-author-identity">
                    ${p.author_url ? `<a href="${esc(p.author_url)}" class="vf-author-nick">${p.author_html || esc(aName)}</a>` : `<div class="vf-author-nick">${p.author_html || esc(aName)}</div>`}
                    <div class="vf-author-group-line">
                      <span>${esc(p.group_name || 'Użytkownik')}</span>
                    </div>
                  </div>
                </div>
                <div class="vf-author-stat-strip">
                  <div class="vf-author-stat-col">
                    <strong>${Number(p.member_posts || 0)}</strong>
                    <span>Posty</span>
                  </div>
                  <div class="vf-author-stat-col">
                    <strong class="is-accent">${Number(p.member_rep || 0)}</strong>
                    <span>Rep.</span>
                  </div>
                </div>
              </div>
            </div>
            <div class="vf-post-body">
              <div class="vf-post-meta">
                <span>${esc(p.created_date || '')} · ${esc(p.created_rel || 'przed chwilą')} · <strong style="color:var(--accent);">Nowa odpowiedź</strong></span>
                <a href="${esc(p.permalink || `#post-${pid}`)}" class="vf-muted">#${pid}</a>
              </div>
              <div class="vf-post-content">${p.content_html || ''}</div>
            </div>`;
          container.appendChild(article);
          if (pid > currentLastPostId) currentLastPostId = pid;
          appended++;
        });
        if (typeof payload.posts_count === 'number' && payload.posts_count > currentPostsCount) {
          currentPostsCount = payload.posts_count;
        } else {
          currentPostsCount += appended;
        }
        const bannerEl = document.querySelector('[data-vf-topic-new-banner]');
        if (bannerEl) bannerEl.hidden = true;
        if (appended > 0) {
          document.getElementById(`post-${currentLastPostId}`)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
          if (typeof showToast === 'function') {
            showToast(appended === 1 ? 'Wczytano 1 nową odpowiedź.' : `Wczytano nowe odpowiedzi (${appended}).`);
          }
        }
      } catch {
        window.location.reload();
      } finally {
        loadLivePostsBtn.disabled = false;
        loadLivePostsBtn.textContent = prevLabel;
      }
    });
  }

  let presenceInFlight = false;
  let rtChannel = null;
  if (typeof BroadcastChannel !== 'undefined') {
    try {
      rtChannel = new BroadcastChannel('vf_php_realtime');
      rtChannel.onmessage = (ev) => {
        if (ev?.data?.type === 'payload' && ev.data.payload) {
          applyLivePresencePayload(ev.data.payload);
        } else if (ev?.data?.type === 'live_notification' && ev.data.notification) {
          deliverLiveNotification(ev.data.notification, ev.data.unread, true);
        } else if (ev?.data?.type === 'reaction_update' && ev.data.post_id) {
          const postEl = document.getElementById(`post-${Number(ev.data.post_id)}`);
          const widget = postEl?.querySelector('[data-vf-react-widget]');
          if (widget && ev.data.counts) {
            const counts = ev.data.counts;
            let total = 0;
            const usedIconHtmls = [];
            let dominantColor = '';
            let dominantCount = 0;
            widget.querySelectorAll('[data-reaction-id]').forEach((opt) => {
              const rid = Number(opt.getAttribute('data-reaction-id'));
              const cnt = Number(counts[rid] || counts[String(rid)] || 0);
              total += cnt;
              if (cnt > 0) {
                if (cnt > dominantCount) {
                  dominantCount = cnt;
                  dominantColor = opt.getAttribute('data-reaction-color') || '';
                }
                usedIconHtmls.push(
                  renderReactionGlyphHtml(
                    opt.getAttribute('data-reaction-icon-url'),
                    opt.getAttribute('data-reaction-emoji') || '👍',
                    opt.getAttribute('data-reaction-label') || '',
                    16
                  )
                );
              }
            });
            const summary = widget.querySelector('[data-vf-react-summary]');
            const summaryIcons = widget.querySelector('[data-vf-react-summary-icons]');
            const summaryCount = widget.querySelector('[data-vf-react-summary-count]');
            const trig = widget.querySelector('[data-vf-react-trigger]');
            if (summary && summaryIcons && summaryCount) {
              if (total > 0) {
                const mineColor = trig && trig.classList.contains('is-active')
                  ? trig.style.getPropertyValue('--vf-react-color').trim()
                  : '';
                const summaryColor = mineColor || dominantColor;
                if (summaryColor) summary.style.setProperty('--vf-react-color', summaryColor);
                summary.hidden = false;
                summary.style.display = 'inline-flex';
                summaryIcons.innerHTML = usedIconHtmls.slice(0, 3).join('');
                summaryCount.textContent = String(total);
              } else {
                summary.classList.remove('is-mine');
                summary.hidden = true;
                summary.style.display = 'none';
              }
            }
          }
        }
      };
    } catch {
      rtChannel = null;
    }
  }

  // Strumień SSE dla natychmiastowych powiadomień o polubieniach/reakcjach (tylko zalogowani)
  let notifEventSource = null;
  let notifSseReconnectTimer = null;
  const connectNotificationStream = () => {
    if (!notifTrigger || typeof EventSource === 'undefined' || document.visibilityState === 'hidden') return;
    if (notifEventSource) return;
    const qs = lastLiveNotifId > 0 ? `?after_id=${encodeURIComponent(String(lastLiveNotifId))}` : '';
    try {
      const es = new EventSource(vfUrl(`/api/notifications/stream${qs}`));
      notifEventSource = es;

      es.addEventListener('ready', (ev) => {
        try {
          const d = JSON.parse(ev.data || '{}');
          if (typeof d.latest_id === 'number' && d.latest_id > lastLiveNotifId) {
            lastLiveNotifId = d.latest_id;
          }
          if (typeof d.unread === 'number') {
            lastUnreadNotifs = d.unread;
            syncNotifBadgesGlobal(d.unread);
            syncDocumentTitleBadge(d.unread, lastUnreadPms ?? 0);
          }
        } catch {
          // ignore
        }
      });

      es.addEventListener('notification', (ev) => {
        try {
          const d = JSON.parse(ev.data || '{}');
          if (d.notification) {
            const delivered = deliverLiveNotification(d.notification, d.unread, false);
            if (delivered && rtChannel) {
              try {
                rtChannel.postMessage({
                  type: 'live_notification',
                  notification: d.notification,
                  unread: d.unread,
                });
              } catch {
                // ignore
              }
            }
          }
        } catch {
          // ignore
        }
      });

      es.onerror = () => {
        try {
          es.close();
        } catch {
          // ignore
        }
        if (notifEventSource === es) notifEventSource = null;
        clearTimeout(notifSseReconnectTimer);
        if (document.visibilityState === 'visible') {
          notifSseReconnectTimer = setTimeout(connectNotificationStream, 3500);
        }
      };
    } catch {
      notifEventSource = null;
    }
  };

  if (notifTrigger) {
    setTimeout(connectNotificationStream, 1100);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'hidden') {
        clearTimeout(notifSseReconnectTimer);
        if (notifEventSource) {
          try {
            notifEventSource.close();
          } catch {
            // ignore
          }
          notifEventSource = null;
        }
      } else {
        connectNotificationStream();
      }
    });
    window.addEventListener('pagehide', () => {
      clearTimeout(notifSseReconnectTimer);
      if (notifEventSource) {
        try {
          notifEventSource.close();
        } catch {
          // ignore
        }
        notifEventSource = null;
      }
    });
  }

  const PRESENCE_LS_KEY = 'vf-presence-last-ping-ms';
  const hasLiveActivityEl = Boolean(document.querySelector('[data-vf-live-activity]'));
  const pingPresence = async (force = false) => {
    if (presenceInFlight || document.visibilityState === 'hidden') return;
    if (!force) {
      try {
        const lastPing = Number(localStorage.getItem(PRESENCE_LS_KEY) || 0);
        if (lastPing > 0 && Date.now() - lastPing < 7500) return;
      } catch {
        // ignore storage access errors
      }
    }
    presenceInFlight = true;
    try {
      try {
        localStorage.setItem(PRESENCE_LS_KEY, String(Date.now()));
      } catch {
        // ignore
      }
      const fd = new FormData();
      fd.append('page_type', pageTypeMeta);
      if (topicIdMeta > 0) fd.append('topic_id', String(topicIdMeta));
      if (forumIdMeta > 0) fd.append('forum_id', String(forumIdMeta));
      if (targetMemberIdMeta > 0) fd.append('target_member_id', String(targetMemberIdMeta));
      if (hasLiveActivityEl) {
        fd.append('has_live_activity', '1');
      }
      const res = await fetch(vfUrl('/api/presence/ping'), {
        method: 'POST',
        body: fd,
        headers: { Accept: 'application/json' },
      });
      if (res.ok) {
        const payload = await res.json();
        applyLivePresencePayload(payload);
        try {
          rtChannel?.postMessage({ type: 'payload', payload });
        } catch {
          // ignore
        }
      }
    } catch {
      // Cichy fallback sieciowy
    } finally {
      presenceInFlight = false;
    }
  };

  setTimeout(() => pingPresence(true), 900);
  setInterval(() => {
    if (document.visibilityState === 'visible') pingPresence(false);
  }, 10000);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') pingPresence(false);
  });
  window.addEventListener('focus', () => {
    if (document.visibilityState === 'visible') pingPresence(false);
  });
  window.addEventListener('pagehide', () => {
    if (navigator.sendBeacon) {
      navigator.sendBeacon(vfUrl('/api/presence/leave'));
    }
  });

  // Prywatne wiadomości na żywo (autouzupełnianie odbiorcy, odpowiedź AJAX, polling co 4s)
  const pmRoot = document.querySelector('[data-vf-pm-root]');
  if (pmRoot) {
    // Mobilna blokada przewijania tła, gdy otwarty jest wątek Messengera (brak podwójnego scrolla)
    const syncPmMobileViewport = () => {
      const isMobile = window.innerWidth <= 1023;
      const isThreadOpen = pmRoot.classList.contains('is-thread-open');
      const shouldLock = isMobile && isThreadOpen;
      document.documentElement.classList.toggle('vf-pm-mobile-lock', shouldLock);
      document.body.classList.toggle('vf-pm-mobile-lock', shouldLock);
      if (!shouldLock) {
        document.documentElement.style.removeProperty('--vf-pm-mob-top');
        document.documentElement.style.removeProperty('--vf-pm-mob-bottom');
        return;
      }
      const siteHeader = document.querySelector('.vf-header, header.vf-topbar');
      const bottomNav = document.querySelector('.vf-mobile-bottom-nav');
      const headerRect = siteHeader ? siteHeader.getBoundingClientRect() : null;
      const topPx = headerRect && headerRect.height > 0 ? Math.max(0, Math.round(headerRect.bottom)) : 56;
      const navStyle = bottomNav ? window.getComputedStyle(bottomNav) : null;
      const navVisible = bottomNav && navStyle && navStyle.display !== 'none';
      const navHeight = navVisible ? Math.round(bottomNav.getBoundingClientRect().height) : 0;
      const vv = window.visualViewport;
      let keyboardInset = 0;
      if (vv) {
        keyboardInset = Math.max(0, Math.round(window.innerHeight - vv.height - vv.offsetTop));
      }
      const bottomPx = keyboardInset > 80 ? keyboardInset : navHeight;
      document.documentElement.style.setProperty('--vf-pm-mob-top', `${topPx}px`);
      document.documentElement.style.setProperty('--vf-pm-mob-bottom', `${bottomPx}px`);
    };
    syncPmMobileViewport();
    window.addEventListener('resize', syncPmMobileViewport, { passive: true });
    window.addEventListener('orientationchange', syncPmMobileViewport, { passive: true });
    if (window.visualViewport) {
      window.visualViewport.addEventListener('resize', syncPmMobileViewport, { passive: true });
      window.visualViewport.addEventListener('scroll', syncPmMobileViewport, { passive: true });
    }

    const recInput = pmRoot.querySelector('[data-vf-pm-recipient-input]');
    const recIdInput = pmRoot.querySelector('[data-vf-pm-recipient-id]');
    const recBox = pmRoot.querySelector('[data-vf-pm-recipient-suggestions]');
    let recTimer = null;

    if (recInput && recBox) {
      recInput.addEventListener('input', () => {
        if (recIdInput) recIdInput.value = '0';
        const q = recInput.value.trim();
        clearTimeout(recTimer);
        if (q.length < 1) {
          recBox.hidden = true;
          recBox.innerHTML = '';
          return;
        }
        recTimer = setTimeout(async () => {
          try {
            const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(q)}`), {
              headers: { Accept: 'application/json' },
            });
            const data = await res.json();
            const items = data.items || [];
            if (items.length === 0) {
              recBox.hidden = true;
              recBox.innerHTML = '';
              return;
            }
            recBox.innerHTML = '';
            items.forEach((m) => {
              const btn = document.createElement('button');
              btn.type = 'button';
              btn.className = 'vf-pm-autocomplete-opt';
              btn.innerHTML = `${formatUsernameHtml(m.username, m.group_color, m.group_prefix, m.group_suffix, m.group_name)}<span class="vf-muted" style="font-size:0.75rem;">${esc(m.group_name || 'Użytkownik')}</span>`;
              btn.addEventListener('click', () => {
                recInput.value = String(m.username || '');
                if (recIdInput) recIdInput.value = String(m.id || 0);
                recBox.hidden = true;
              });
              recBox.appendChild(btn);
            });
            recBox.hidden = false;
          } catch {
            recBox.hidden = true;
          }
        }, 160);
      });
      document.addEventListener('click', (e) => {
        if (!recBox.contains(e.target) && e.target !== recInput) {
          recBox.hidden = true;
        }
      });
    }

    const threadEl = pmRoot.querySelector('[data-vf-pm-thread]');
    const replyForm = pmRoot.querySelector('[data-vf-pm-reply-form]');
    const replyInput = pmRoot.querySelector('[data-vf-pm-reply-input]');
    const convListEl = pmRoot.querySelector('[data-vf-pm-conv-list]');
    const scrollBottomBtn = pmRoot.querySelector('[data-vf-pm-scroll-bottom]');
    const pmSearchInput = pmRoot.querySelector('[data-vf-pm-search]');
    const pmFilterTabs = Array.from(pmRoot.querySelectorAll('[data-vf-pm-filter]'));
    const pmFilterEmpty = pmRoot.querySelector('[data-vf-pm-filter-empty]');

    let pmActiveFilter = 'all';
    const applyConvFilter = () => {
      if (!convListEl) return;
      const q = (pmSearchInput?.value || '').trim().toLowerCase();
      let shown = 0;
      convListEl.querySelectorAll('[data-conv-item-id]').forEach((item) => {
        const hay = (item.getAttribute('data-search-text') || '').toLowerCase();
        const isUnread = item.classList.contains('is-unread') || item.getAttribute('data-is-unread') === '1';
        const isGroup = item.classList.contains('is-group') || item.getAttribute('data-is-group') === '1';
        const matchQ = !q || hay.includes(q);
        const matchTab = pmActiveFilter === 'all'
          ? true
          : (pmActiveFilter === 'groups' ? isGroup : isUnread);
        const vis = matchQ && matchTab;
        item.hidden = !vis;
        item.classList.toggle('is-filter-hidden', !vis);
        if (vis) shown++;
      });
      if (pmFilterEmpty) {
        pmFilterEmpty.hidden = shown > 0;
      }
    };

    pmSearchInput?.addEventListener('input', applyConvFilter);
    pmFilterTabs.forEach((tabBtn) => {
      tabBtn.addEventListener('click', () => {
        pmActiveFilter = tabBtn.getAttribute('data-vf-pm-filter') || 'all';
        pmFilterTabs.forEach((b) => {
          const active = b === tabBtn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        applyConvFilter();
      });
    });

    // Panel uczestników czatu grupowego
    const groupPanelToggle = pmRoot.querySelector('[data-vf-pm-group-panel-toggle]');
    const groupPanel = pmRoot.querySelector('[data-vf-pm-group-panel]');
    if (groupPanelToggle && groupPanel) {
      groupPanelToggle.addEventListener('click', () => {
        const nextHidden = !groupPanel.hidden;
        groupPanel.hidden = nextHidden;
        groupPanelToggle.setAttribute('aria-expanded', nextHidden ? 'false' : 'true');
      });
    }

    // Wybór wielu uczestników przy tworzeniu nowej grupy
    const groupPicker = pmRoot.querySelector('[data-vf-pm-group-picker]');
    if (groupPicker) {
      const chipsWrap = groupPicker.querySelector('[data-vf-pm-group-chips]');
      const emptyHint = groupPicker.querySelector('[data-vf-pm-group-empty]');
      const searchIn = groupPicker.querySelector('[data-vf-pm-group-search]');
      const suggBox = groupPicker.querySelector('[data-vf-pm-group-suggestions]');
      const excludeId = Number(groupPicker.getAttribute('data-exclude-id') || '0');
      const selectedIds = new Set();
      let gTimer = null;

      const syncGroupEmpty = () => {
        if (emptyHint) emptyHint.hidden = selectedIds.size > 0;
      };

      const addGroupChip = (member) => {
        const mid = Number(member.id || 0);
        if (mid <= 0 || mid === excludeId || selectedIds.has(mid) || !chipsWrap) return;
        selectedIds.add(mid);
        const chip = document.createElement('span');
        chip.className = 'vf-pm-group-chip';
        chip.setAttribute('data-member-id', String(mid));
        chip.innerHTML = `<input type="hidden" name="recipient_ids[]" value="${mid}"><span>${esc(member.username || 'Użytkownik')}</span><button type="button" class="vf-pm-group-chip-del" data-vf-pm-group-chip-remove aria-label="Usuń z grupy">×</button>`;
        chipsWrap.appendChild(chip);
        syncGroupEmpty();
      };

      chipsWrap?.addEventListener('click', (e) => {
        const delBtn = e.target.closest('[data-vf-pm-group-chip-remove]');
        if (!delBtn) return;
        const chip = delBtn.closest('.vf-pm-group-chip');
        if (!chip) return;
        const mid = Number(chip.getAttribute('data-member-id') || '0');
        selectedIds.delete(mid);
        chip.remove();
        syncGroupEmpty();
      });

      if (searchIn && suggBox) {
        searchIn.addEventListener('input', () => {
          const q = searchIn.value.trim();
          clearTimeout(gTimer);
          if (q.length < 1) {
            suggBox.hidden = true;
            suggBox.innerHTML = '';
            return;
          }
          gTimer = setTimeout(async () => {
            try {
              const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(q)}`), {
                headers: { Accept: 'application/json' },
              });
              const data = await res.json();
              const items = (data.items || []).filter((m) => {
                const mid = Number(m.id || 0);
                return mid > 0 && mid !== excludeId && !selectedIds.has(mid);
              });
              if (items.length === 0) {
                suggBox.innerHTML = '<div class="vf-pm-group-sugg-empty">Brak pasujących użytkowników</div>';
                suggBox.hidden = false;
                return;
              }
              suggBox.innerHTML = '';
              items.forEach((m) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vf-pm-autocomplete-opt';
                btn.innerHTML = `${formatUsernameHtml(m.username, m.group_color, m.group_prefix, m.group_suffix, m.group_name)}<span class="vf-muted" style="font-size:0.75rem;">${esc(m.group_name || 'Użytkownik')}</span>`;
                btn.addEventListener('click', () => {
                  addGroupChip(m);
                  searchIn.value = '';
                  suggBox.hidden = true;
                  suggBox.innerHTML = '';
                  searchIn.focus();
                });
                suggBox.appendChild(btn);
              });
              suggBox.hidden = false;
            } catch {
              suggBox.hidden = true;
            }
          }, 150);
        });
        document.addEventListener('click', (e) => {
          if (!suggBox.contains(e.target) && e.target !== searchIn) {
            suggBox.hidden = true;
          }
        });
      }

      const composeForm = groupPicker.closest('form');
      composeForm?.addEventListener('submit', (e) => {
        if (selectedIds.size === 0) {
          e.preventDefault();
          if (typeof showToast === 'function') showToast('Dodaj przynajmniej jednego uczestnika do grupy.');
          searchIn?.focus();
        }
      });
    }

    const isNearBottom = () => {
      if (!threadEl) return true;
      return threadEl.scrollHeight - threadEl.scrollTop - threadEl.clientHeight <= 120;
    };

    const updateScrollBtn = () => {
      if (!scrollBottomBtn || !threadEl) return;
      scrollBottomBtn.hidden = isNearBottom();
    };

    let pmUserScrolledUp = false;
    let pmInitialPinUntil = Date.now() + 3200;
    let pmProgrammaticScroll = false;

    const snapThreadBottomNow = (smooth = false) => {
      if (!threadEl) return;
      pmProgrammaticScroll = true;
      const targetTop = Math.max(0, threadEl.scrollHeight);
      if (smooth && typeof threadEl.scrollTo === 'function') {
        threadEl.scrollTo({ top: targetTop, behavior: 'smooth' });
      } else {
        threadEl.scrollTop = targetTop;
      }
      updateScrollBtn();
      requestAnimationFrame(() => {
        pmProgrammaticScroll = false;
      });
    };

    const scrollThreadToBottom = (smooth = false) => {
      if (!threadEl) return;
      pmUserScrolledUp = false;
      snapThreadBottomNow(smooth);
      requestAnimationFrame(() => {
        snapThreadBottomNow(smooth);
        requestAnimationFrame(() => snapThreadBottomNow(false));
      });
    };

    const bindPmMediaScrollPin = (rootNode) => {
      if (!threadEl || !rootNode) return;
      rootNode.querySelectorAll('img').forEach((img) => {
        if (img.dataset.vfPmPinBound === '1') return;
        img.dataset.vfPmPinBound = '1';
        const onSettled = () => {
          if (!pmUserScrolledUp && (Date.now() <= pmInitialPinUntil || isNearBottom())) {
            snapThreadBottomNow(false);
          }
        };
        if (!img.complete) {
          img.addEventListener('load', onSettled, { once: true });
          img.addEventListener('error', onSettled, { once: true });
        }
      });
    };

    if (threadEl) {
      let lastKnownScrollTop = threadEl.scrollTop;
      const markUserInteraction = () => {
        if (Date.now() > pmInitialPinUntil) return;
        requestAnimationFrame(() => {
          if (!isNearBottom()) {
            pmUserScrolledUp = true;
            pmInitialPinUntil = 0;
          }
        });
      };

      threadEl.addEventListener('wheel', markUserInteraction, { passive: true });
      threadEl.addEventListener('touchmove', markUserInteraction, { passive: true });
      threadEl.addEventListener('pointerdown', markUserInteraction, { passive: true });

      threadEl.addEventListener('scroll', () => {
        const curTop = threadEl.scrollTop;
        if (!pmProgrammaticScroll && curTop + 6 < lastKnownScrollTop && !isNearBottom()) {
          pmUserScrolledUp = true;
          pmInitialPinUntil = 0;
        } else if (isNearBottom()) {
          pmUserScrolledUp = false;
        }
        lastKnownScrollTop = curTop;
        updateScrollBtn();
      }, { passive: true });

      scrollThreadToBottom(false);
      bindPmMediaScrollPin(threadEl);

      // Ponowne dociągnięcie do dołu po wyrenderowaniu czcionek, obrazów i układu flex (desktop/mobile)
      [60, 180, 420, 900].forEach((ms) => {
        setTimeout(() => {
          if (!pmUserScrolledUp && Date.now() <= pmInitialPinUntil) {
            snapThreadBottomNow(false);
          }
        }, ms);
      });

      if (document.fonts && document.fonts.ready && typeof document.fonts.ready.then === 'function') {
        document.fonts.ready.then(() => {
          if (!pmUserScrolledUp && Date.now() <= pmInitialPinUntil) {
            snapThreadBottomNow(false);
          }
        }).catch(() => {});
      }

      window.addEventListener('load', () => {
        if (!pmUserScrolledUp && Date.now() <= pmInitialPinUntil) {
          snapThreadBottomNow(false);
        }
      }, { once: true });

      window.addEventListener('pageshow', () => {
        pmUserScrolledUp = false;
        pmInitialPinUntil = Date.now() + 1800;
        scrollThreadToBottom(false);
      });

      if (typeof ResizeObserver !== 'undefined') {
        const ro = new ResizeObserver(() => {
          if (!pmUserScrolledUp && Date.now() <= pmInitialPinUntil) {
            snapThreadBottomNow(false);
          } else if (Date.now() > pmInitialPinUntil) {
            ro.disconnect();
          }
        });
        ro.observe(threadEl);
        if (threadEl.lastElementChild) {
          ro.observe(threadEl.lastElementChild);
        }
        setTimeout(() => ro.disconnect(), 3600);
      }
    }
    scrollBottomBtn?.addEventListener('click', () => scrollThreadToBottom(true));

    const pmCheckSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';
    const pmCheckCheckSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/></svg>';
    const pmSmilePlusSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11v1a10 10 0 1 1-9-10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/><path d="M16 5h6"/><path d="M19 2v6"/></svg>';
    const pmPinSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>';

    const buildPmReactionsInnerHtml = (msgId, reactions, isMineMsg = false) => {
      const list = Array.isArray(reactions) ? reactions : [];
      return list.map((rx) => {
        const code = String(rx.code || rx.emoji || 'like');
        const def = resolveReactionDef(code);
        const label = String(rx.label || (def ? def.label : code));
        const cnt = Number(rx.count || 1);
        const mine = !isMineMsg && Boolean(rx.mine || rx.reacted);
        const colorHex = vfReactionColorHex(rx.color_hex ? rx : (def || rx));
        const usersTitle = Array.isArray(rx.users) && rx.users.length > 0
          ? `${label}: ${rx.users.join(', ')}`
          : (isMineMsg ? `${label} — reakcja na Twoją wiadomość` : `${label} — kliknij, aby dodać lub cofnąć reakcję`);
        const disAttr = isMineMsg ? ' disabled aria-disabled="true"' : '';
        return `<button type="button" class="vf-chat-react-chip vf-pm-rx-chip${mine ? ' is-mine' : ''}${isMineMsg ? ' is-readonly' : ''}" data-vf-pm-rx-chip data-msg-id="${msgId}" data-code="${esc(code)}" style="--vf-react-color:${esc(colorHex)};" data-tooltip="${esc(usersTitle)}"${disAttr}><span class="vf-chat-react-ico">${renderChatEmojiChipIcon(rx)}</span><span>${cnt}</span></button>`;
      }).join('');
    };

    const renderPmReactionsBar = (row, reactions) => {
      if (!row) return;
      const bar = row.querySelector('[data-vf-pm-rx-bar]');
      if (!bar) return;
      const wasNearBottom = isNearBottom();
      const allRows = threadEl ? threadEl.querySelectorAll('.vf-pm-msg-row') : [];
      const isLastRow = allRows.length > 0 && allRows[allRows.length - 1] === row;
      const msgId = Number(row.getAttribute('data-msg-id') || '0');
      const isMineMsg = row.classList.contains('is-mine');
      const list = Array.isArray(reactions) ? reactions : [];
      bar.innerHTML = buildPmReactionsInnerHtml(msgId, list, isMineMsg);
      bar.hidden = list.length === 0;
      row.classList.toggle('has-reactions', list.length > 0);
      if (threadEl && list.length > 0) {
        if (wasNearBottom || isLastRow) {
          scrollThreadToBottom(false);
        } else {
          requestAnimationFrame(() => {
            const rowRect = row.getBoundingClientRect();
            const threadRect = threadEl.getBoundingClientRect();
            if (rowRect.bottom > threadRect.bottom - 10) {
              threadEl.scrollTop += (rowRect.bottom - threadRect.bottom) + 18;
              updateScrollBtn();
            }
          });
        }
      }
    };

    // Floating Messenger Reaction Tray — identyczny 1:1 z czatem i statusami (desktop + mobile)
    const pmFloatTray = document.createElement('div');
    pmFloatTray.className = 'vf-floating-react-tray';
    pmFloatTray.setAttribute('role', 'menu');
    pmFloatTray.setAttribute('aria-label', 'Wybierz reakcję na wiadomość');
    pmFloatTray.hidden = true;
    document.body.appendChild(pmFloatTray);

    let openPmReactMsgId = 0;
    let pmHoverOpenTimer = 0;
    let pmHoverCloseTimer = 0;
    let pmHoverOpenedAt = 0;

    const clearPmHoverTimers = () => {
      if (pmHoverOpenTimer) {
        window.clearTimeout(pmHoverOpenTimer);
        pmHoverOpenTimer = 0;
      }
      if (pmHoverCloseTimer) {
        window.clearTimeout(pmHoverCloseTimer);
        pmHoverCloseTimer = 0;
      }
    };

    const closePmReactTray = () => {
      clearPmHoverTimers();
      openPmReactMsgId = 0;
      pmFloatTray.hidden = true;
      pmFloatTray.innerHTML = '';
      if (threadEl) {
        threadEl.querySelectorAll('[data-vf-pm-react-open][aria-expanded="true"]').forEach((b) => {
          b.setAttribute('aria-expanded', 'false');
        });
        threadEl.querySelectorAll('.vf-pm-msg-row.is-picker-open').forEach((r) => {
          r.classList.remove('is-picker-open');
        });
      }
      syncBackdrop();
    };

    const schedulePmHoverClose = () => {
      if (pmHoverOpenTimer) {
        window.clearTimeout(pmHoverOpenTimer);
        pmHoverOpenTimer = 0;
      }
      if (pmHoverCloseTimer) window.clearTimeout(pmHoverCloseTimer);
      pmHoverCloseTimer = window.setTimeout(() => {
        pmHoverCloseTimer = 0;
        if (!pmFloatTray.hidden) closePmReactTray();
      }, 260);
    };

    const openPmReactTray = (msgId, triggerBtn, opts = {}) => {
      const fromHover = Boolean(opts && opts.fromHover);
      if (!msgId || !triggerBtn) return;
      if (fromHover && openPmReactMsgId === msgId && !pmFloatTray.hidden) return;
      const row = threadEl?.querySelector(`.vf-pm-msg-row[data-msg-id="${msgId}"]`);
      if (!row || row.classList.contains('is-mine')) return;
      const myActiveChip = row?.querySelector('[data-vf-pm-rx-chip].is-mine');
      const myActiveCode = String(myActiveChip?.getAttribute('data-code') || '').toLowerCase();

      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      closePmReactTray();

      openPmReactMsgId = msgId;
      triggerBtn.setAttribute('aria-expanded', 'true');
      row?.classList.add('is-picker-open');

      const optsHtml = reactionDefsList.map((d) => {
        const code = String(d.code || d.emoji || 'like');
        const label = String(d.label || code);
        const icon = d.icon_html || renderReactionGlyphHtml(d.icon_url, d.emoji, label, 18);
        const colorHex = vfReactionColorHex(d);
        const isMine = myActiveCode !== '' && (myActiveCode === code.toLowerCase() || myActiveCode === String(d.emoji || '').toLowerCase());
        return `<button type="button" class="vf-chat-react-opt${isMine ? ' is-active' : ''}" data-vf-pm-float-react="${msgId}" data-code="${esc(code)}" style="--vf-react-color:${esc(colorHex)};" aria-label="${esc(label)}"><span class="vf-chat-react-ico">${icon}</span><span class="vf-react-option-label vf-chat-react-opt-label">${esc(label)}</span></button>`;
      }).join('');

      pmFloatTray.innerHTML = optsHtml;
      pmFloatTray.hidden = false;
      placeFixedPopover(pmFloatTray, triggerBtn, true);
      pmHoverOpenedAt = fromHover ? Date.now() : 0;
    };

    const sendPmReaction = async (msgId, code, isRetry = false) => {
      if (!threadEl || !msgId || !code) return;
      const targetRow = threadEl.querySelector(`.vf-pm-msg-row[data-msg-id="${msgId}"]`);
      if (targetRow?.classList.contains('is-mine')) {
        showToast('Nie możesz reagować na własne wiadomości.');
        return;
      }
      const csrf = vfCsrfToken() || pmRoot.getAttribute('data-csrf') || '';
      if (!csrf) {
        showToast('Brak tokenu sesji — odśwież stronę i spróbuj ponownie.');
        return;
      }
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('message_id', String(msgId));
      fd.append('reaction_code', code);
      fd.append('code', code);
      fd.append('emoji', code);
      try {
        const res = await fetch(vfUrl('/api/messages/react'), {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'fetch',
          },
          body: fd,
        });
        let data = null;
        try {
          data = await res.json();
        } catch {
          data = null;
        }
        if (data && typeof data.csrf_token === 'string' && data.csrf_token) {
          vfSyncCsrfToken(data.csrf_token);
          pmRoot.setAttribute('data-csrf', data.csrf_token);
        }
        if (res.status === 403 && !isRetry && data && data.csrf_token) {
          return sendPmReaction(msgId, code, true);
        }
        if (!res.ok || !data || !data.ok) {
          showToast((data && data.error) || 'Nie udało się zapisać reakcji.');
          return;
        }
        const row = threadEl.querySelector(`.vf-pm-msg-row[data-msg-id="${msgId}"]`);
        if (row) renderPmReactionsBar(row, data.reactions || []);
      } catch {
        showToast('Błąd połączenia podczas zapisywania reakcji.');
      }
    };

    // Przypinanie ważnych wiadomości w Messengerze
    const pinnedWrapEl = pmRoot.querySelector('[data-vf-pm-pinned-wrap]');
    const pinnedMainJumpBtn = pmRoot.querySelector('[data-vf-pm-pinned-wrap] .vf-pm-pinned-main');
    const pinnedKickerEl = pmRoot.querySelector('[data-vf-pm-pinned-kicker]');
    const pinnedPreviewEl = pmRoot.querySelector('[data-vf-pm-pinned-preview]');
    const pinnedCountEl = pmRoot.querySelector('[data-vf-pm-pinned-count]');
    const pinnedExpandBtn = pmRoot.querySelector('[data-vf-pm-pinned-expand]');
    const pinnedDrawerEl = pmRoot.querySelector('[data-vf-pm-pinned-drawer]');

    const renderPmPinnedBar = (pinnedList) => {
      const list = Array.isArray(pinnedList) ? pinnedList : [];
      const pinnedIds = new Set(list.map((p) => Number(p.id || 0)).filter((id) => id > 0));

      if (threadEl) {
        threadEl.querySelectorAll('.vf-pm-msg-row[data-msg-id]').forEach((row) => {
          const mid = Number(row.getAttribute('data-msg-id') || '0');
          const isPinned = pinnedIds.has(mid);
          row.classList.toggle('is-pinned', isPinned);
          const tag = row.querySelector('[data-vf-pm-pinned-tag]');
          if (tag) tag.hidden = !isPinned;
          const pinBtn = row.querySelector('[data-vf-pm-pin-toggle]');
          if (pinBtn) {
            pinBtn.classList.toggle('is-active', isPinned);
            const tip = isPinned ? 'Odepnij wiadomość' : 'Przypnij wiadomość';
            pinBtn.setAttribute('data-tooltip', tip);
            pinBtn.setAttribute('aria-label', tip);
            pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false');
          }
        });
      }

      if (!pinnedWrapEl) return;
      if (list.length === 0) {
        pinnedWrapEl.hidden = true;
        if (pinnedDrawerEl) {
          pinnedDrawerEl.hidden = true;
          pinnedDrawerEl.innerHTML = '';
        }
        if (pinnedExpandBtn) pinnedExpandBtn.setAttribute('aria-expanded', 'false');
        return;
      }

      const top = list[0];
      pinnedWrapEl.hidden = false;
      if (pinnedMainJumpBtn) pinnedMainJumpBtn.setAttribute('data-vf-pm-pinned-jump', String(Number(top.id || 0)));
      if (pinnedKickerEl) {
        pinnedKickerEl.textContent = list.length > 1
          ? `Przypięte wiadomości (${list.length})`
          : 'Przypięta wiadomość';
      }
      if (pinnedPreviewEl) {
        pinnedPreviewEl.innerHTML = `<strong>${esc(String(top.sender_name || 'Użytkownik'))}:</strong> ${esc(String(top.snippet || 'Wiadomość'))}`;
      }
      if (pinnedCountEl) pinnedCountEl.textContent = String(list.length);
      if (pinnedDrawerEl) {
        pinnedDrawerEl.innerHTML = list.map((item) => {
          const pid = Number(item.id || 0);
          const byHtml = item.pinned_by_name
            ? `<span class="vf-muted">· przypiął(a) ${esc(String(item.pinned_by_name))}</span>`
            : '';
          return `<div class="vf-pm-pinned-item" data-pinned-item-id="${pid}">`
            + `<button type="button" class="vf-pm-pinned-item-go" data-vf-pm-pinned-jump="${pid}">`
            + `<span class="vf-pm-pinned-item-head"><strong>${esc(String(item.sender_name || 'Użytkownik'))}</strong>${byHtml}</span>`
            + `<span class="vf-pm-pinned-item-txt">${esc(String(item.snippet || 'Wiadomość'))}</span>`
            + `</button>`
            + `<button type="button" class="vf-pm-pinned-unpin-btn" data-vf-pm-pin-toggle="${pid}" data-tooltip="Odepnij wiadomość" aria-label="Odepnij wiadomość">×</button>`
            + `</div>`;
        }).join('');
      }
    };

    const jumpToPmMessage = (msgId) => {
      if (!threadEl || !msgId) return;
      const targetRow = threadEl.querySelector(`.vf-pm-msg-row[data-msg-id="${msgId}"]`);
      if (!targetRow) {
        showToast('Ta przypięta wiadomość jest starsza niż załadowana historia.');
        return;
      }
      if (pinnedDrawerEl && !pinnedDrawerEl.hidden) {
        pinnedDrawerEl.hidden = true;
        pinnedExpandBtn?.setAttribute('aria-expanded', 'false');
      }
      targetRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
      targetRow.classList.remove('is-jump-highlight');
      void targetRow.offsetWidth;
      targetRow.classList.add('is-jump-highlight');
      window.setTimeout(() => targetRow.classList.remove('is-jump-highlight'), 1600);
    };

    const togglePmPin = async (msgId, isRetry = false) => {
      if (!msgId) return;
      const csrf = vfCsrfToken() || pmRoot.getAttribute('data-csrf') || '';
      if (!csrf) {
        showToast('Brak tokenu sesji — odśwież stronę i spróbuj ponownie.');
        return;
      }
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('message_id', String(msgId));
      try {
        const res = await fetch(vfUrl('/api/messages/pin'), {
          method: 'POST',
          headers: {
            Accept: 'application/json',
            'X-Requested-With': 'fetch',
          },
          body: fd,
        });
        let data = null;
        try {
          data = await res.json();
        } catch {
          data = null;
        }
        if (data && typeof data.csrf_token === 'string' && data.csrf_token) {
          vfSyncCsrfToken(data.csrf_token);
          pmRoot.setAttribute('data-csrf', data.csrf_token);
        }
        if (res.status === 403 && !isRetry && data && data.csrf_token) {
          return togglePmPin(msgId, true);
        }
        if (!res.ok || !data || !data.ok) {
          showToast((data && data.error) || 'Nie udało się zmienić przypięcia wiadomości.');
          return;
        }
        renderPmPinnedBar(data.pinned_messages || []);
        showToast(data.is_pinned ? 'Przypięto wiadomość na górze rozmowy.' : 'Odpięto wiadomość.');
      } catch {
        showToast('Błąd połączenia podczas przypinania wiadomości.');
      }
    };

    if (pinnedExpandBtn && pinnedDrawerEl) {
      pinnedExpandBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const nextHidden = !pinnedDrawerEl.hidden;
        pinnedDrawerEl.hidden = nextHidden;
        pinnedExpandBtn.setAttribute('aria-expanded', nextHidden ? 'false' : 'true');
      });
    }
    if (pinnedWrapEl) {
      pinnedWrapEl.addEventListener('click', (e) => {
        const unpinBtn = e.target.closest('[data-vf-pm-pin-toggle]');
        if (unpinBtn) {
          e.preventDefault();
          e.stopPropagation();
          const pid = Number(unpinBtn.getAttribute('data-vf-pm-pin-toggle') || '0');
          if (pid > 0) togglePmPin(pid);
          return;
        }
        const jumpBtn = e.target.closest('[data-vf-pm-pinned-jump]');
        if (jumpBtn) {
          e.preventDefault();
          const pid = Number(jumpBtn.getAttribute('data-vf-pm-pinned-jump') || '0');
          if (pid > 0) jumpToPmMessage(pid);
        }
      });
    }

    if (threadEl) {
      pmFloatTray.addEventListener('mouseenter', () => {
        if (!isHoverPointer()) return;
        clearPmHoverTimers();
      });
      pmFloatTray.addEventListener('mouseleave', () => {
        if (!isHoverPointer()) return;
        schedulePmHoverClose();
      });
      pmFloatTray.addEventListener('click', (e) => {
        const optBtn = e.target?.closest?.('[data-vf-pm-float-react]');
        if (!optBtn) return;
        e.preventDefault();
        e.stopPropagation();
        const msgId = Number(optBtn.getAttribute('data-vf-pm-float-react') || '0');
        const code = optBtn.getAttribute('data-code') || '';
        closePmReactTray();
        sendPmReaction(msgId, code);
      });

      threadEl.addEventListener('mouseover', (e) => {
        if (!isHoverPointer()) return;
        const openBtn = e.target?.closest?.('[data-vf-pm-react-open]');
        if (!openBtn) return;
        if (e.relatedTarget && openBtn.contains(e.relatedTarget)) return;
        const msgId = Number(openBtn.getAttribute('data-vf-pm-react-open') || '0');
        if (msgId <= 0) return;
        clearPmHoverTimers();
        if (openPmReactMsgId === msgId && !pmFloatTray.hidden) return;
        pmHoverOpenTimer = window.setTimeout(() => {
          pmHoverOpenTimer = 0;
          openPmReactTray(msgId, openBtn, { fromHover: true });
        }, 65);
      });

      threadEl.addEventListener('mouseout', (e) => {
        if (!isHoverPointer()) return;
        const openBtn = e.target?.closest?.('[data-vf-pm-react-open]');
        if (!openBtn) return;
        if (e.relatedTarget && (openBtn.contains(e.relatedTarget) || pmFloatTray.contains(e.relatedTarget))) return;
        schedulePmHoverClose();
      });

      threadEl.addEventListener('click', async (e) => {
        const openBtn = e.target.closest('[data-vf-pm-react-open]');
        if (openBtn) {
          e.preventDefault();
          e.stopPropagation();
          const msgId = Number(openBtn.getAttribute('data-vf-pm-react-open') || '0');
          if (msgId <= 0) return;
          if (!pmFloatTray.hidden && openPmReactMsgId === msgId) {
            if (pmHoverOpenedAt > 0 && (Date.now() - pmHoverOpenedAt) < 320) {
              pmHoverOpenedAt = 0;
              return;
            }
            closePmReactTray();
            return;
          }
          openPmReactTray(msgId, openBtn, { fromHover: false });
          return;
        }
        const pinBtn = e.target.closest('[data-vf-pm-pin-toggle]');
        if (pinBtn) {
          e.preventDefault();
          e.stopPropagation();
          const msgId = Number(pinBtn.getAttribute('data-vf-pm-pin-toggle') || '0');
          if (msgId > 0) {
            closePmReactTray();
            togglePmPin(msgId);
          }
          return;
        }
        const chipBtn = e.target.closest('[data-vf-pm-rx-chip]');
        if (chipBtn) {
          e.preventDefault();
          e.stopPropagation();
          if (chipBtn.disabled || chipBtn.classList.contains('is-readonly') || chipBtn.closest('.vf-pm-msg-row.is-mine')) {
            return;
          }
          const msgId = Number(chipBtn.getAttribute('data-msg-id') || '0');
          const code = chipBtn.getAttribute('data-code') || chipBtn.getAttribute('data-emoji') || '';
          closePmReactTray();
          sendPmReaction(msgId, code);
          return;
        }
      });

      threadEl.addEventListener('scroll', () => {
        if (!pmFloatTray.hidden) closePmReactTray();
      }, { passive: true });
      let lastPmReactResizeWidth = window.innerWidth;
      window.addEventListener('resize', () => {
        if (window.innerWidth === lastPmReactResizeWidth) return;
        lastPmReactResizeWidth = window.innerWidth;
        if (!pmFloatTray.hidden) closePmReactTray();
      }, { passive: true });
      document.addEventListener('vf:close-chat-react', () => {
        if (!pmFloatTray.hidden) closePmReactTray();
      });
      document.addEventListener('click', (e) => {
        if (!pmFloatTray.hidden && !pmFloatTray.contains(e.target) && !e.target?.closest?.('[data-vf-pm-react-open]')) {
          closePmReactTray();
        }
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !pmFloatTray.hidden) closePmReactTray();
      });
    }

    const updateReadReceipts = (peerReadTs) => {
      if (!threadEl || !peerReadTs || peerReadTs <= 0) return;
      pmRoot.setAttribute('data-peer-last-read-at', String(peerReadTs));
      threadEl.querySelectorAll('.vf-pm-msg-row.is-mine').forEach((row) => {
        const ts = Number(row.getAttribute('data-msg-created-at') || '0');
        const rc = row.querySelector('[data-vf-pm-receipt]');
        if (rc && ts > 0 && peerReadTs >= ts) {
          rc.classList.add('is-read');
          rc.innerHTML = pmCheckCheckSvg;
          rc.setAttribute('title', 'Przeczytano');
        }
      });
    };

    const formatClockHm = (tsSec) => {
      const d = tsSec > 0 ? new Date(tsSec * 1000) : new Date();
      return d.toLocaleTimeString('pl-PL', { hour: '2-digit', minute: '2-digit' });
    };

    const todayIsoLocal = () => {
      const d = new Date();
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    };

    const appendMessageBubble = (msg, forceScroll = false) => {
      if (!threadEl || !msg || !msg.id) return;
      const msgId = Number(msg.id);
      if (threadEl.querySelector(`[data-msg-id="${msgId}"]`)) return;
      const shouldStick = forceScroll || Boolean(msg.is_mine) || isNearBottom();
      const createdAt = Number(msg.created_at || Math.floor(Date.now() / 1000));
      const senderId = Number(msg.sender_id || 0);
      const dayKey = todayIsoLocal();
      const seps = threadEl.querySelectorAll('.vf-pm-date-sep');
      const lastSep = seps.length > 0 ? seps[seps.length - 1] : null;
      if (!lastSep || lastSep.getAttribute('data-pm-day') !== dayKey) {
        const sep = document.createElement('div');
        sep.className = 'vf-pm-date-sep';
        sep.setAttribute('data-pm-day', dayKey);
        sep.innerHTML = '<span>Dzisiaj</span>';
        threadEl.appendChild(sep);
      }

      const prevRow = threadEl.lastElementChild && threadEl.lastElementChild.classList.contains('vf-pm-msg-row')
        ? threadEl.lastElementChild
        : null;
      const prevSender = prevRow ? Number(prevRow.getAttribute('data-sender-id') || '0') : 0;
      const prevTs = prevRow ? Number(prevRow.getAttribute('data-msg-created-at') || '0') : 0;
      const isGrouped = Boolean(prevRow && senderId > 0 && prevSender === senderId && prevTs > 0 && (createdAt - prevTs) <= 300);

      if (isGrouped && prevRow) {
        prevRow.classList.add('has-next-same');
        const prevBubble = prevRow.querySelector('.vf-pm-bubble');
        if (prevBubble) prevBubble.classList.add('is-grouped-next');
        if (!msg.is_mine) {
          const prevAvaCol = prevRow.querySelector('.vf-pm-msg-ava-col');
          if (prevAvaCol) prevAvaCol.innerHTML = '';
        }
      }

      const peerReadAt = Number(pmRoot.getAttribute('data-peer-last-read-at') || '0');
      const isReadByPeer = Boolean(msg.is_mine && peerReadAt > 0 && peerReadAt >= createdAt);
      const timeHm = formatClockHm(createdAt);

      const row = document.createElement('div');
      row.className = 'vf-pm-msg-row' + (msg.is_mine ? ' is-mine' : ' is-peer') + (isGrouped ? ' is-grouped' : '');
      row.setAttribute('data-msg-id', String(msgId));
      row.setAttribute('data-sender-id', String(senderId));
      row.setAttribute('data-msg-created-at', String(createdAt));
      const senderHtml = formatUsernameHtml(
        msg.sender_name,
        msg.sender_color,
        msg.sender_prefix,
        msg.sender_suffix,
        msg.sender_group
      );
      let peerAvaColHtml = '';
      if (!msg.is_mine) {
        const sName = String(msg.sender_name || 'Użytkownik');
        const sInit = vfAvatarInitial(sName);
        const sBg = vfAvatarColor(msg.sender_color, sName);
        const sAvUrl = typeof msg.sender_avatar === 'string' ? msg.sender_avatar.trim() : '';
        const sAvStyle = vfAvatarBgStyle(sAvUrl, msg.sender_color, sName);
        const sProfile = senderId > 0 ? vfUrl(`/member/${senderId}-${encodeURIComponent(String(msg.sender_slug || 'profil'))}`) : '';
        const innerAv = sAvUrl
          ? `<img src="${esc(sAvUrl)}" alt="${esc(sName)}" data-vf-initials="${esc(sInit)}" loading="lazy">`
          : esc(sInit);
        peerAvaColHtml = `<div class="vf-pm-msg-ava-col">${
          sProfile
            ? `<a href="${esc(sProfile)}" class="vf-avatar vf-pm-msg-ava" style="${sAvStyle}" data-vf-avatar-color="${esc(sBg)}" title="${esc(sName)}">${innerAv}</a>`
            : `<span class="vf-avatar vf-pm-msg-ava" style="${sAvStyle}" data-vf-avatar-color="${esc(sBg)}">${innerAv}</span>`
        }</div>`;
      }
      const rxList = Array.isArray(msg.reactions) ? msg.reactions : [];
      const isPinnedMsg = Boolean(msg.is_pinned);
      if (rxList.length > 0) row.classList.add('has-reactions');
      if (isPinnedMsg) row.classList.add('is-pinned');
      row.innerHTML = `
        ${peerAvaColHtml}
        <div class="vf-pm-msg-cluster">
          <div class="vf-pm-bubble-wrap">
            <div class="vf-pm-bubble-row">
              <div class="vf-pm-bubble${msg.is_mine ? ' is-mine' : ' is-peer'}${isGrouped ? ' is-grouped-prev' : ''}">
                <div class="vf-pm-pinned-tag" data-vf-pm-pinned-tag${isPinnedMsg ? '' : ' hidden'}>${pmPinSvg}<span>Przypięto</span></div>
                ${!msg.is_mine && !isGrouped ? `<div class="vf-pm-bubble-sender-line">${senderHtml}</div>` : ''}
                <div class="vf-pm-bubble-body">${msg.content_html || ''}</div>
                <div class="vf-pm-bubble-foot">
                  <span class="vf-pm-bubble-time">${esc(timeHm)}</span>
                  ${msg.is_mine ? `<span class="vf-pm-receipt${isReadByPeer ? ' is-read' : ''}" data-vf-pm-receipt title="${isReadByPeer ? 'Przeczytano' : 'Wysłano'}">${isReadByPeer ? pmCheckCheckSvg : pmCheckSvg}</span>` : ''}
                </div>
              </div>
              <div class="vf-pm-msg-actions">
                ${!msg.is_mine ? `<button type="button" class="vf-chat-react-plus vf-pm-react-plus" data-vf-pm-react-open="${msgId}" aria-haspopup="true" aria-expanded="false" aria-label="Dodaj lub zmień reakcję">${pmSmilePlusSvg}</button>` : ''}
                <button type="button" class="vf-chat-react-plus vf-pm-pin-btn${isPinnedMsg ? ' is-active' : ''}" data-vf-pm-pin-toggle="${msgId}" data-tooltip="${isPinnedMsg ? 'Odepnij wiadomość' : 'Przypnij wiadomość'}" aria-label="${isPinnedMsg ? 'Odepnij wiadomość' : 'Przypnij wiadomość'}" aria-pressed="${isPinnedMsg ? 'true' : 'false'}">${pmPinSvg}</button>
              </div>
            </div>
            <div class="vf-chat-reactions vf-pm-reactions" data-vf-pm-rx-bar data-msg-id="${msgId}"${rxList.length === 0 ? ' hidden' : ''}>
              ${buildPmReactionsInnerHtml(msgId, rxList, Boolean(msg.is_mine))}
            </div>
          </div>
        </div>`;
      threadEl.appendChild(row);
      const curLast = Number(pmRoot.getAttribute('data-last-msg-id') || '0');
      if (msgId > curLast) {
        pmRoot.setAttribute('data-last-msg-id', String(msgId));
      }
      if (shouldStick) {
        pmInitialPinUntil = Math.max(pmInitialPinUntil, Date.now() + 1800);
        bindPmMediaScrollPin(row);
        scrollThreadToBottom(false);
      } else {
        updateScrollBtn();
      }
    };

    if (replyInput && replyForm) {
      replyInput.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
          e.preventDefault();
          if (replyInput.value.trim() !== '') {
            replyForm.requestSubmit ? replyForm.requestSubmit() : replyForm.submit();
          }
        }
      });
    }

    if (replyForm && replyInput) {
      let sendingReply = false;
      replyForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (sendingReply) return;
        const text = replyInput.value.trim();
        if (!text) return;
        sendingReply = true;
        try {
          const res = await fetch(replyForm.action, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'X-Requested-With': 'fetch',
            },
            body: new FormData(replyForm),
          });
          stopNavLoader();
          if (!res.ok) {
            replyForm.submit();
            return;
          }
          const data = await res.json();
          if (data.ok && data.message) {
            appendMessageBubble(data.message, true);
            replyInput.value = '';
            replyInput.focus();
            if (typeof data.unread_messages_count === 'number') {
              syncPmCounters(data.unread_messages_count);
            }
          }
        } catch {
          stopNavLoader();
          replyForm.submit();
        } finally {
          sendingReply = false;
        }
      });
    }

    let pmPolling = false;
    const pollMessagesLive = async () => {
      if (pmPolling || document.visibilityState === 'hidden') return;
      pmPolling = true;
      try {
        const convId = Number(pmRoot.getAttribute('data-conv-id') || '0');
        const afterId = Number(pmRoot.getAttribute('data-last-msg-id') || '0');
        const res = await fetch(vfUrl(`/api/messages/live?c=${convId}&after_id=${afterId}`), {
          headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data.ok) return;
        if (typeof data.unread_messages_count === 'number') {
          syncPmCounters(data.unread_messages_count);
        }
        if (typeof data.peer_last_read_at === 'number' && data.peer_last_read_at > 0) {
          updateReadReceipts(data.peer_last_read_at);
        }
        if (Array.isArray(data.new_messages) && data.new_messages.length > 0) {
          data.new_messages.forEach((m) => appendMessageBubble(m, false));
        }
        if (threadEl && data.message_reactions && typeof data.message_reactions === 'object') {
          const rxMap = data.message_reactions;
          threadEl.querySelectorAll('.vf-pm-msg-row[data-msg-id]').forEach((row) => {
            const idKey = row.getAttribute('data-msg-id') || '';
            const list = rxMap[idKey] || rxMap[Number(idKey)] || [];
            renderPmReactionsBar(row, Array.isArray(list) ? list : []);
          });
        }
        if (Array.isArray(data.pinned_messages)) {
          renderPmPinnedBar(data.pinned_messages);
        }
        if (convListEl && Array.isArray(data.conversations) && data.conversations.length > 0) {
          let unreadCnt = 0;
          let groupCnt = 0;
          data.conversations.forEach((c) => {
            if (c.is_unread) unreadCnt++;
            if (c.is_group) groupCnt++;
            const itemEl = convListEl.querySelector(`[data-conv-item-id="${Number(c.id)}"]`);
            if (!itemEl) return;
            itemEl.classList.toggle('is-unread', Boolean(c.is_unread));
            itemEl.setAttribute('data-is-unread', c.is_unread ? '1' : '0');
            if (typeof c.is_group !== 'undefined') {
              itemEl.classList.toggle('is-group', Boolean(c.is_group));
              itemEl.setAttribute('data-is-group', c.is_group ? '1' : '0');
            }
            const snipEl = itemEl.querySelector('.vf-pm-snippet');
            if (snipEl) snipEl.textContent = String(c.last_snippet || '');
            let dotEl = itemEl.querySelector('.vf-pm-unread-dot');
            if (c.is_unread && !dotEl) {
              dotEl = document.createElement('span');
              dotEl.className = 'vf-pm-unread-dot';
              dotEl.title = 'Nieprzeczytana wiadomość';
              itemEl.appendChild(dotEl);
            } else if (!c.is_unread && dotEl) {
              dotEl.remove();
            }
          });
          const tabCnt = pmRoot.querySelector('[data-vf-pm-unread-tab-count]');
          if (tabCnt) tabCnt.textContent = String(unreadCnt);
          const grpCntEl = pmRoot.querySelector('[data-vf-pm-groups-tab-count]');
          if (grpCntEl) grpCntEl.textContent = String(groupCnt);
          applyConvFilter();
        }
      } catch {
        // Ciche odświeżanie w tle
      } finally {
        pmPolling = false;
      }
    };

    setInterval(() => {
      if (document.visibilityState === 'visible') pollMessagesLive();
    }, 4000);
  }

  // Podgląd tła profilowego (cover) przed zapisaniem profilu
  const coverInput = document.querySelector('[data-vf-cover-input]');
  if (coverInput) {
    const coverPreview = document.querySelector('[data-vf-cover-preview]');
    const coverFilename = document.querySelector('[data-vf-cover-filename]');
    coverInput.addEventListener('change', () => {
      const file = coverInput.files && coverInput.files[0];
      if (!file) return;
      const sizeKb = Math.max(1, Math.round(file.size / 1024));
      const tooBig = file.size > 4 * 1024 * 1024;
      if (coverFilename) {
        coverFilename.textContent = tooBig
          ? `${file.name} (${sizeKb} KB) — przekracza limit 4 MB!`
          : `${file.name} (${sizeKb} KB)`;
        coverFilename.style.color = tooBig ? '#dc2626' : '';
      }
      if (coverPreview && file.type.startsWith('image/') && !tooBig) {
        const objectUrl = URL.createObjectURL(file);
        coverPreview.style.backgroundImage = `linear-gradient(135deg, rgba(15, 23, 42, 0.55), rgba(15, 23, 42, 0.85)), url("${objectUrl}")`;
        const img = new Image();
        img.onload = () => URL.revokeObjectURL(objectUrl);
        img.src = objectUrl;
      }
    });
  }

  // Interaktywny ranking społeczności AJAX (Reputacja / Posty / Tematy × Tydzień / Miesiąc / Rok / Ogólnie)
  document.querySelectorAll('[data-vf-leaderboard]').forEach((lbRoot) => {
    const listEl = lbRoot.querySelector('[data-vf-lb-list]');
    const metricBtns = Array.from(lbRoot.querySelectorAll('[data-vf-lb-metric]'));
    const periodBtns = Array.from(lbRoot.querySelectorAll('[data-vf-lb-period]'));
    if (!listEl) return;

    let currentMetric = lbRoot.getAttribute('data-metric') || 'reputation';
    let currentPeriod = lbRoot.getAttribute('data-period') || 'all';
    const lbCache = new Map();

    const unitLabel = (metric) => {
      if (metric === 'posts') return 'postów';
      if (metric === 'topics') return 'tematów';
      return 'pkt';
    };

    const renderLeaderboard = (items, metric, unitOverride) => {
      if (!Array.isArray(items) || items.length === 0) {
        listEl.innerHTML = '<div class="vf-row"><span class="vf-muted">Brak aktywności w wybranym okresie.</span></div>';
        return;
      }
      const topScore = Math.max(1, Number(items[0].score || 1));
      const unit = unitOverride || unitLabel(metric);
      listEl.innerHTML = items
        .map((rm, idx) => {
          const score = Number(rm.score || 0);
          const barPct = Math.max(8, Math.round((score / topScore) * 100));
          const rmName = String(rm.username || 'Użytkownik');
          const rmInit = vfAvatarInitial(rmName);
          const rmBg = vfAvatarColor(rm.group_color, rmName);
          const rmAvStyle = vfAvatarBgStyle(rm.avatar_url, rm.group_color, rmName);
          const slug = String(rm.slug || 'profil');
          const profileHref = rm.profile_url || vfUrl(`/member/${Number(rm.id)}-${esc(slug)}`);
          const avatarHtml = rm.avatar_url
            ? `<img src="${esc(rm.avatar_url)}" alt="${esc(rmName)}" data-vf-initials="${esc(rmInit)}" loading="lazy" decoding="async">`
            : esc(rmInit);
          const gColor = safeColorHex(rm.group_color);
          const nameHtml = rm.formatted_html || formatUsernameHtml(rmName, rm.group_color, rm.group_prefix, rm.group_suffix, rm.group_name);
          const rankTitle = idx === 0
            ? '1. miejsce (Złoto)'
            : idx === 1
              ? '2. miejsce (Srebro)'
              : idx === 2
                ? '3. miejsce (Brąz)'
                : `Miejsce ${idx + 1}`;
          const rankBadgeHtml = idx === 0
            ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>'
            : (idx === 1 || idx === 2)
              ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg>'
              : `#${idx + 1}`;
          return `
            <div class="vf-rep-row">
              <div class="vf-rep-top">
                <div class="vf-rep-user">
                  <span class="vf-donor-rank is-rank-${idx + 1}" title="${esc(rankTitle)}" aria-label="${esc(rankTitle)}">${rankBadgeHtml}</span>
                  <span class="vf-avatar" style="width:32px;height:32px;border-radius:9px;${rmAvStyle}" data-vf-avatar-color="${esc(rmBg)}">${avatarHtml}</span>
                  <div style="min-width:0;">
                    <a href="${esc(profileHref)}" style="display:block;font-size:0.84rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${nameHtml}</a>
                    <div style="font-size:0.72rem;font-weight:600;color:${esc(gColor)};">${esc(rm.group_name || 'Użytkownik')}</div>
                  </div>
                </div>
                <strong style="font-size:0.78rem;font-variant-numeric:tabular-nums;color:var(--accent);white-space:nowrap;">${score} ${esc(unit)}</strong>
              </div>
              <div class="vf-rep-bar" aria-hidden="true"><span style="width:${barPct}%;"></span></div>
            </div>`;
        })
        .join('');
    };

    const syncButtons = () => {
      metricBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-vf-lb-metric') === currentMetric));
      periodBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-vf-lb-period') === currentPeriod));
    };

    const loadLeaderboard = async (metric, period) => {
      currentMetric = metric;
      currentPeriod = period;
      syncButtons();
      const cacheKey = `${metric}:${period}`;
      if (lbCache.has(cacheKey)) {
        const cached = lbCache.get(cacheKey);
        renderLeaderboard(cached.rows, metric, cached.unit);
        return;
      }
      listEl.classList.add('is-loading');
      try {
        const res = await fetch(vfUrl(`/api/leaderboards?metric=${encodeURIComponent(metric)}&period=${encodeURIComponent(period)}`), {
          headers: { Accept: 'application/json' },
        });
        if (!res.ok) return;
        const data = await res.json();
        const rows = Array.isArray(data?.rows) ? data.rows : (Array.isArray(data?.items) ? data.items : null);
        if (data && data.ok && rows) {
          lbCache.set(cacheKey, { rows, unit: data.unit || unitLabel(metric) });
          if (currentMetric === metric && currentPeriod === period) {
            renderLeaderboard(rows, metric, data.unit || unitLabel(metric));
          }
        }
      } catch {
        // Cichy fallback sieciowy
      } finally {
        listEl.classList.remove('is-loading');
      }
    };

    metricBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const m = btn.getAttribute('data-vf-lb-metric');
        if (m && m !== currentMetric) loadLeaderboard(m, currentPeriod);
      });
    });
    periodBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const p = btn.getAttribute('data-vf-lb-period');
        if (p && p !== currentPeriod) loadLeaderboard(currentMetric, p);
      });
    });

    if (listEl.querySelectorAll('.vf-rep-row').length === 0) {
      loadLeaderboard(currentMetric, currentPeriod);
    }
  });

  // Wizytówka użytkownika po najechaniu na nick (Member Hovercard)
  const hovercardEl = document.querySelector('[data-vf-hovercard]');
  const isTouchOnly = window.matchMedia && window.matchMedia('(hover: none)').matches;
  if (hovercardEl && !isTouchOnly) {
    const cardCache = new Map();
    let showTimer = null;
    let hideTimer = null;
    let activeMemberId = 0;

    const extractMemberIdFromLink = (anchor) => {
      if (
        !anchor ||
        anchor.closest('[data-vf-hovercard], .vf-tabs, .vf-profile-hero, .vf-user-menu-wrap, [data-no-hovercard]') ||
        anchor.classList.contains('vf-user-link') ||
        anchor.classList.contains('vf-tab') ||
        anchor.hasAttribute('data-vf-tab-target') ||
        anchor.hasAttribute('data-vf-tab-jump') ||
        anchor.hasAttribute('data-no-hovercard')
      ) {
        return 0;
      }
      const href = anchor.getAttribute('href') || '';
      if (/[?&]tab=/.test(href)) return 0;
      const m = href.match(/\/member\/(\d+)(?:[-/?#]|$)/);
      return m ? Number(m[1]) : 0;
    };

    const positionHovercard = (anchorRect) => {
      const margin = 12;
      const vw = window.innerWidth;
      const vh = window.innerHeight;
      const cardW = hovercardEl.offsetWidth || Math.min(320, Math.max(240, vw - margin * 2));
      const cardH = hovercardEl.offsetHeight || 260;
      const preferredLeft = anchorRect.left + anchorRect.width / 2 - cardW / 2;
      const left = Math.max(margin, Math.min(vw - cardW - margin, preferredLeft));
      let top = anchorRect.bottom + 8;
      if (top + cardH > vh - margin) {
        const aboveTop = anchorRect.top - cardH - 8;
        top = aboveTop >= margin ? aboveTop : Math.max(margin, vh - cardH - margin);
      }
      hovercardEl.style.left = `${Math.round(left)}px`;
      hovercardEl.style.top = `${Math.round(top)}px`;
    };

    const renderHovercard = (c, anchorRect) => {
      const name = String(c.username || 'Użytkownik');
      const init = vfAvatarInitial(name);
      const avColor = vfAvatarColor(c.group_color, name);
      const avatarHtml = c.avatar_url
        ? `<img src="${esc(c.avatar_url)}" alt="${esc(name)}" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(avColor)}">`
        : esc(init);
      const grpColor = /^#[0-9a-fA-F]{3,8}$/.test(String(c.group_color || '').trim()) ? String(c.group_color).trim() : '#2563eb';
      const coverStyle = c.cover_url
        ? ` style="--hc-group-color:${esc(grpColor)};background-image:url('${esc(c.cover_url)}')"`
        : ` style="--hc-group-color:${esc(grpColor)};"`;
      const coverCls = c.cover_url ? 'vf-hovercard-cover has-cover' : 'vf-hovercard-cover is-group-tint';
      const coverDotsHtml = c.cover_url ? '' : '<div class="vf-hovercard-cover-dots" aria-hidden="true"></div>';
      const badges = Array.isArray(c.achievements) ? c.achievements : [];
      const badgesHtml = badges.length > 0
        ? `<div class="vf-hovercard-badges">${badges.map((b) => `<span class="vf-author-badge-ico" style="background:${esc(b.color || '#2563eb')};" title="${esc(b.title || '')}">${b.svg || ''}</span>`).join('')}</div>`
        : '';
      const groupHtml = `<span class="vf-hovercard-group-pill" style="color:${esc(grpColor)};border-color:color-mix(in srgb, ${esc(grpColor)} 35%, transparent);background:color-mix(in srgb, ${esc(grpColor)} 10%, transparent);">${esc(c.group_name || 'Użytkownik')}</span>`;
      const titleHtml = c.member_title ? `<span class="vf-hovercard-title">${esc(c.member_title)}</span>` : '';

      const viewerId = Number(document.querySelector('meta[name="vf-user-id"]')?.getAttribute('content') || '0');
      const isSelfCard = Boolean(c.is_self) || (viewerId > 0 && Number(c.id || 0) === viewerId);
      const actionsHtml = isSelfCard
        ? `<div class="vf-hovercard-actions is-single"><a href="${esc(c.profile_url || '#')}" class="vf-btn vf-btn-sm vf-btn-secondary">Profil</a></div>`
        : `<div class="vf-hovercard-actions"><a href="${esc(c.profile_url || '#')}" class="vf-btn vf-btn-sm vf-btn-secondary">Profil</a><a href="${esc(c.pm_url || '/messages')}" class="vf-btn vf-btn-sm">Wiadomość</a></div>`;

      const viewingHtml = (c.is_online && c.viewing_text)
        ? (() => {
            const vUrl = c.viewing_url ? esc(c.viewing_url) : '';
            const vInner = (c.viewing_target && vUrl)
              ? `<span class="vf-hc-viewing-prefix">${esc(c.viewing_prefix || '')}</span> <a href="${vUrl}" class="vf-hc-viewing-link">${esc(c.viewing_target)}</a>`
              : (vUrl
                ? `<a href="${vUrl}" class="vf-hc-viewing-link">${esc(c.viewing_text)}</a>`
                : `<span class="vf-hc-viewing-text">${esc(c.viewing_text)}</span>`);
            return `<div class="vf-hovercard-viewing" title="${esc(c.viewing_text)}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg><span class="vf-hc-viewing-body">${vInner}</span></div>`;
          })()
        : '';

      hovercardEl.innerHTML = `
        <div class="${coverCls}"${coverStyle}>${coverDotsHtml}</div>
        <div class="vf-hovercard-body">
          <div class="vf-hovercard-head">
            <span class="vf-avatar vf-hovercard-avatar"${c.avatar_url ? '' : ` style="${vfAvatarBgStyle(c.avatar_url, c.group_color, name)}"`}>
              ${avatarHtml}
              ${c.is_online ? '<span class="vf-avatar-online" title="Aktywny teraz"></span>' : ''}
            </span>
            <div class="vf-hovercard-identity">
              <div class="vf-hovercard-name">${c.formatted_html || esc(name)}</div>
              <div class="vf-hovercard-group">${groupHtml}${titleHtml}</div>
            </div>
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
            <span class="vf-presence-badge${c.is_online ? ' is-online' : ''}" style="font-size:0.7rem;">
              <span class="vf-presence-dot${c.is_online ? ' is-online' : ' is-offline'}" aria-hidden="true"></span>
              <span>${esc(c.presence_text || '')}</span>
            </span>
            <span class="vf-muted" style="font-size:0.72rem;">Od ${esc(c.joined_text || '')}</span>
          </div>
          ${viewingHtml}
          <div class="vf-hovercard-stats is-quad">
            <div><strong>${Number(c.posts_count || 0)}</strong><span>Posty</span></div>
            <div><strong>${Number(c.topics_count || 0)}</strong><span>Tematy</span></div>
            <div><strong style="color:var(--accent);">${Number(c.reputation_points || 0)}</strong><span>Reputacja</span></div>
            <div title="Łączny aktywny czas na forum"><strong class="vf-hc-online-val">${esc(c.online_time_text || '0m')}</strong><span>Online</span></div>
          </div>
          ${badgesHtml}
          ${actionsHtml}
        </div>`;
      hovercardEl.hidden = false;
      positionHovercard(anchorRect);
    };

    const hideHovercardNow = () => {
      clearTimeout(showTimer);
      clearTimeout(hideTimer);
      if (!hovercardEl.hidden) {
        hovercardEl.hidden = true;
      }
      activeMemberId = 0;
    };

    const scheduleHideHovercard = () => {
      clearTimeout(showTimer);
      clearTimeout(hideTimer);
      hideTimer = setTimeout(() => {
        hovercardEl.hidden = true;
        activeMemberId = 0;
      }, 190);
    };

    document.addEventListener('pointerover', (e) => {
      if (e.target && hovercardEl.contains(e.target)) {
        clearTimeout(hideTimer);
        return;
      }
      const anchor = e.target?.closest?.('a[href]');
      const mid = extractMemberIdFromLink(anchor);
      if (!mid) return;
      clearTimeout(hideTimer);
      clearTimeout(showTimer);
      showTimer = setTimeout(async () => {
        activeMemberId = mid;
        const rect = anchor.getBoundingClientRect();
        const cachedEntry = cardCache.get(mid);
        if (cachedEntry && (Date.now() - cachedEntry.ts) < 15000) {
          if (activeMemberId === mid) renderHovercard(cachedEntry.data, rect);
          return;
        }
        try {
          const res = await fetch(vfUrl(`/api/member-card?id=${mid}`), { headers: { Accept: 'application/json' } });
          if (!res.ok) return;
          const data = await res.json();
          if (data && data.ok) {
            cardCache.set(mid, { data, ts: Date.now() });
            if (activeMemberId === mid) renderHovercard(data, anchor.getBoundingClientRect());
          }
        } catch {}
      }, 220);
    });

    document.addEventListener('pointerout', (e) => {
      const anchor = e.target?.closest?.('a[href]');
      const mid = extractMemberIdFromLink(anchor);
      if (mid || (e.target && hovercardEl.contains(e.target))) {
        const related = e.relatedTarget;
        if (related && hovercardEl.contains(related)) return;
        scheduleHideHovercard();
      }
    });

    hovercardEl.addEventListener('pointerenter', () => clearTimeout(hideTimer));
    hovercardEl.addEventListener('pointerleave', scheduleHideHovercard);
    window.addEventListener('scroll', hideHovercardNow, { passive: true, capture: true });
    window.addEventListener('resize', hideHovercardNow, { passive: true });
    window.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !hovercardEl.hidden) {
        hideHovercardNow();
      }
    });
  }

  // Moduł Czat na żywo (Live Chatbox)
  const chatRoot = document.querySelector('[data-vf-chatbox]');
  if (chatRoot) {
    const csrf = chatRoot.getAttribute('data-csrf') || '';
    const allowGif = chatRoot.getAttribute('data-allow-gif') === '1';
    const allowReactions = chatRoot.getAttribute('data-allow-reactions') === '1';
    const canUseChat = chatRoot.getAttribute('data-can-use') === '1';
    const chatMaxLen = Math.max(80, Math.min(1000, Number(chatRoot.getAttribute('data-max-len') || '400')));
    const chatPerms = {
      canUse: canUseChat,
      canEditOwn: chatRoot.getAttribute('data-can-edit-own') === '1',
      canEditAny: chatRoot.getAttribute('data-can-edit-any') === '1',
      canDeleteOwn: chatRoot.getAttribute('data-can-delete-own') === '1',
      canDeleteAny: chatRoot.getAttribute('data-can-delete-any') === '1',
      canBan: chatRoot.getAttribute('data-can-ban') === '1',
      canUnban: chatRoot.getAttribute('data-can-unban') === '1',
      canPin: chatRoot.getAttribute('data-can-pin') === '1',
      canClear: chatRoot.getAttribute('data-can-clear') === '1',
    };
    const viewerId = Number(chatRoot.getAttribute('data-viewer-id') || '0');
    const streamEl = chatRoot.querySelector('[data-vf-chat-list]');
    const pinnedEl = chatRoot.querySelector('[data-vf-chat-pinned]');
    const formEl = chatRoot.querySelector('[data-vf-chat-form]');
    const inputEl = chatRoot.querySelector('[data-vf-chat-input]');
    const replyBanner = chatRoot.querySelector('[data-vf-chat-reply-banner]');
    const replyNameEl = chatRoot.querySelector('[data-vf-chat-reply-name]');
    const replyClearBtn = chatRoot.querySelector('[data-vf-chat-reply-clear]');
    const emojiBtn = chatRoot.querySelector('[data-vf-chat-emoji-btn]');
    const emojiPop = chatRoot.querySelector('[data-vf-chat-emoji-pop]');
    const gifBtn = chatRoot.querySelector('[data-vf-chat-gif-btn]');
    const gifPop = chatRoot.querySelector('[data-vf-chat-gif-pop]');
    const mentionBtn = chatRoot.querySelector('[data-vf-chat-mention-btn]');
    const mentionMenu = chatRoot.querySelector('[data-vf-chat-mention-menu]');
    const olderWrap = chatRoot.querySelector('[data-vf-chat-older-wrap]');
    const loadOlderBtn = chatRoot.querySelector('[data-vf-chat-load-older]');
    const onlineToggleBtn = chatRoot.querySelector('[data-vf-chat-online-toggle]');
    const onlineBarEl = chatRoot.querySelector('[data-vf-chat-online-bar]');
    const onlineStackEl = chatRoot.querySelector('[data-vf-chat-online-stack]');
    const onlineCountEl = chatRoot.querySelector('[data-vf-chat-online-count]');
    const onlineListEl = chatRoot.querySelector('[data-vf-chat-online-list]');
    const typingBarEl = chatRoot.querySelector('[data-vf-chat-typing]');
    const typingTextEl = chatRoot.querySelector('[data-vf-chat-typing-text]');

    let lastKnownId = Number(chatRoot.getAttribute('data-last-id') || '0');
    let oldestKnownId = Number(chatRoot.getAttribute('data-oldest-id') || '0');
    let hasOlderMessages = chatRoot.getAttribute('data-has-older') === '1';
    let loadingOlder = false;
    let replyToUser = '';
    let lastOnlineSig = '';
    let lastTypingList = [];
    let typingExpanded = false;

    if (onlineToggleBtn && onlineBarEl) {
      onlineToggleBtn.addEventListener('click', () => {
        const willOpen = onlineBarEl.classList.contains('is-collapsed');
        onlineBarEl.classList.toggle('is-collapsed', !willOpen);
        onlineToggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        onlineToggleBtn.classList.toggle('is-open', willOpen);
      });
    }

    const renderChatOnlineUsers = (users, count) => {
      const list = Array.isArray(users) ? users : [];
      const total = typeof count === 'number' ? count : list.length;
      if (onlineCountEl) {
        onlineCountEl.textContent = `${total} online`;
      }
      const sig = list.map((u) => `${u.id}:${u.username}:${u.avatar_url || ''}`).join('|');
      if (sig === lastOnlineSig) return;
      lastOnlineSig = sig;
      if (onlineStackEl) {
        onlineStackEl.innerHTML = list
          .slice(0, 3)
          .map((u) => {
            const uname = String(u.username || 'U');
            const ch = vfAvatarInitial(uname);
            const uBg = vfAvatarColor(u.group_color, uname);
            return u.avatar_url
              ? `<img src="${esc(u.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(ch)}" data-vf-avatar-color="${esc(uBg)}" class="vf-chat-stack-ava" loading="lazy" decoding="async">`
              : `<span class="vf-chat-stack-txt" style="background:${esc(uBg)};color:#fff;" data-vf-avatar-color="${esc(uBg)}">${esc(ch)}</span>`;
          })
          .join('');
      }
      if (!onlineListEl) return;
      if (list.length === 0) {
        onlineListEl.innerHTML = '<span class="vf-muted" style="font-size:0.74rem;">Brak dostępnych członków</span>';
        return;
      }
      onlineListEl.innerHTML = list
        .slice(0, 18)
        .map((u) => {
          const uname = String(u.username || 'Użytkownik');
          const init = vfAvatarInitial(uname);
          const uBg = vfAvatarColor(u.group_color, uname);
          const avHtml = u.avatar_url
            ? `<img src="${esc(u.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(uBg)}" class="vf-chat-online-ava" loading="lazy" decoding="async">`
            : `<span class="vf-chat-online-ava-txt" style="background:${esc(uBg)};color:#fff;" data-vf-avatar-color="${esc(uBg)}">${esc(init)}</span>`;
          return `<a href="${esc(u.profile_url || '#')}" class="vf-chat-online-chip" title="${esc(uname)} · Online"><span class="vf-chat-online-dot" aria-hidden="true"></span>${avHtml}<span>${u.formatted_html || esc(uname)}</span></a>`;
        })
        .join('');
    };

    const renderTypingUsers = (users) => {
      if (!typingBarEl || !typingTextEl) return;
      const list = Array.isArray(users)
        ? users.filter((u) => Number(u.id || 0) !== viewerId && String(u.username || '').trim() !== '')
        : [];
      lastTypingList = list;
      if (list.length === 0) {
        typingExpanded = false;
        typingBarEl.hidden = true;
        typingTextEl.innerHTML = '';
        return;
      }
      const formatOne = (u) => {
        const inner = u.formatted_html || esc(String(u.username || ''));
        return u.profile_url
          ? `<a href="${esc(u.profile_url)}" class="vf-chat-typing-user">${inner}</a>`
          : `<span class="vf-chat-typing-user">${inner}</span>`;
      };
      const maxInline = typingExpanded ? list.length : 3;
      const shown = list.slice(0, maxInline).map(formatOne);
      const hiddenCount = Math.max(0, list.length - shown.length);

      let html = '';
      if (list.length === 1) {
        html = `${shown[0]} <span class="vf-chat-typing-verb">pisze wiadomość...</span>`;
      } else if (hiddenCount === 0) {
        const last = shown.pop();
        html = `${shown.join(', ')} i ${last} <span class="vf-chat-typing-verb">piszą wiadomości...</span>`;
        if (typingExpanded && list.length > 3) {
          html += ` <button type="button" class="vf-chat-typing-more" data-vf-typing-toggle>Zwiń</button>`;
        }
      } else {
        html = `${shown.join(', ')} <button type="button" class="vf-chat-typing-more" data-vf-typing-toggle>+${hiddenCount} więcej</button> <span class="vf-chat-typing-verb">piszą...</span>`;
      }
      typingTextEl.innerHTML = html;
      typingBarEl.hidden = false;
    };

    typingBarEl?.addEventListener('click', (e) => {
      if (e.target?.closest?.('[data-vf-typing-toggle]')) {
        e.stopPropagation();
        typingExpanded = !typingExpanded;
        renderTypingUsers(lastTypingList);
      }
    });

    let lastTypingPing = 0;
    let typingStopTimer = null;
    const sendTypingStatus = (isTyping) => {
      if (!canUseChat || !csrf) return;
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('is_typing', isTyping ? '1' : '0');
      fetch(vfUrl('/api/chat/typing'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } }).catch(() => {});
    };

    if (inputEl && canUseChat) {
      inputEl.addEventListener('input', () => {
        const hasVal = inputEl.value.trim().length > 0;
        clearTimeout(typingStopTimer);
        if (!hasVal) {
          if (lastTypingPing > 0) {
            lastTypingPing = 0;
            sendTypingStatus(false);
          }
          return;
        }
        const nowTs = Date.now();
        if (nowTs - lastTypingPing >= 2400) {
          lastTypingPing = nowTs;
          sendTypingStatus(true);
        }
        typingStopTimer = setTimeout(() => {
          lastTypingPing = 0;
          sendTypingStatus(false);
        }, 4200);
      });
      inputEl.addEventListener('blur', () => {
        if (lastTypingPing > 0) {
          clearTimeout(typingStopTimer);
          lastTypingPing = 0;
          sendTypingStatus(false);
        }
      });
    }

    const jumpBtn = chatRoot.querySelector('[data-vf-chat-jump]');
    const jumpLabel = chatRoot.querySelector('[data-vf-chat-jump-label]');
    let unseenCount = 0;
    let activeChatReactMsgId = 0;

    // Pływający pasek reakcji czatu montowany w document.body — zero ucinania na mobile i w scrollu!
    const chatReactTray = document.createElement('div');
    chatReactTray.className = 'vf-floating-react-tray';
    chatReactTray.hidden = true;
    chatReactTray.setAttribute('role', 'menu');
    chatReactTray.setAttribute('aria-label', 'Wybierz reakcję do wiadomości');
    document.body.appendChild(chatReactTray);

    // Pływający popover „Kto zareagował” montowany w document.body
    const chatReactorsPop = document.createElement('div');
    chatReactorsPop.className = 'vf-chat-reactors-pop';
    chatReactorsPop.hidden = true;
    chatReactorsPop.setAttribute('role', 'dialog');
    chatReactorsPop.setAttribute('aria-label', 'Kto zareagował pod wiadomością');
    document.body.appendChild(chatReactorsPop);
    let activeReactorsMsgId = 0;
    let activeReactorsFilter = 'all';

    const closeChatReactorsPop = () => {
      if (chatReactorsPop.hidden) return;
      chatReactorsPop.hidden = true;
      activeReactorsMsgId = 0;
      activeReactorsFilter = 'all';
      chatRoot.querySelectorAll('[data-vf-chat-reactors-open][aria-expanded="true"]').forEach((b) => {
        b.setAttribute('aria-expanded', 'false');
      });
      syncBackdrop();
    };

    const closeChatReactTray = () => {
      if (chatReactTray.hidden) return;
      chatReactTray.hidden = true;
      activeChatReactMsgId = 0;
      chatRoot.querySelectorAll('[data-vf-chat-react-open][aria-expanded="true"]').forEach((b) => {
        b.setAttribute('aria-expanded', 'false');
      });
      syncBackdrop();
    };
    document.addEventListener('vf:close-chat-react', () => {
      closeChatReactTray();
      closeChatReactorsPop();
    });

    const parseMessageReactionsFromDom = (msgId) => {
      const box = chatRoot.querySelector(`[data-vf-chat-reactions="${msgId}"]`);
      if (!box) return [];
      try {
        const raw = box.getAttribute('data-reactors-json') || '[]';
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed : [];
      } catch {
        return [];
      }
    };

    const renderChatReactorsPopBody = (msgId) => {
      const list = parseMessageReactionsFromDom(msgId);
      const total = list.reduce((sum, item) => sum + Number(item.count || (item.reactors ? item.reactors.length : 0) || 0), 0);
      if (total <= 0) {
        closeChatReactorsPop();
        return;
      }
      const tabsHtml = `
        <button type="button" class="vf-chat-reactors-tab${activeReactorsFilter === 'all' ? ' is-active' : ''}" data-vf-cr-filter="all">
          Wszystkie (${total})
        </button>` +
        list
          .map((item) => {
            const key = String(item.code || item.emoji || '');
            const def = resolveReactionDef(key);
            const label = String(item.label || (def ? def.label : key));
            return `<button type="button" class="vf-chat-reactors-tab${activeReactorsFilter === key ? ' is-active' : ''}" data-vf-cr-filter="${esc(key)}" title="${esc(label)}"><span class="vf-chat-react-ico">${renderChatEmojiChipIcon(item)}</span><span>${Number(item.count || 0)}</span></button>`;
          })
          .join('');

      const rows = [];
      list.forEach((item) => {
        const key = String(item.code || item.emoji || '');
        if (activeReactorsFilter !== 'all' && key !== activeReactorsFilter) return;
        const def = resolveReactionDef(key);
        const pts = typeof item.points === 'number' ? item.points : (def ? Number(def.points || 0) : 0);
        const ptsText = pts > 0 ? `+${pts} pkt` : (pts < 0 ? `${pts} pkt` : '');
        const label = String(item.label || (def ? def.label : key));
        const reactors = Array.isArray(item.reactors) ? item.reactors : [];
        reactors.forEach((u) => {
          const uname = String(u.username || 'Użytkownik');
          const init = vfAvatarInitial(uname);
          const uBg = vfAvatarColor(u.group_color, uname);
          const uAvStyle = vfAvatarBgStyle(u.avatar_url, u.group_color, uname);
          const avHtml = u.avatar_url
            ? `<img src="${esc(u.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" loading="lazy">`
            : esc(init);
          rows.push(`
            <a href="${esc(u.profile_url || '#')}" class="vf-chat-reactor-row">
              <span class="vf-chat-reactor-left">
                <span class="vf-avatar" style="width:28px;height:28px;border-radius:8px;font-size:0.72rem;${uAvStyle}" data-vf-avatar-color="${esc(uBg)}">${avHtml}</span>
                <span style="min-width:0;">
                  <span style="display:block;font-size:0.82rem;line-height:1.25;">${u.formatted_html || esc(uname)}</span>
                  <span class="vf-chat-reactor-group">${esc(u.group_name || 'Użytkownik')}</span>
                </span>
              </span>
              <span class="vf-chat-reactor-right" title="${esc(label)}">
                ${ptsText ? `<span class="vf-chat-reactor-pts">${esc(ptsText)}</span>` : ''}
                <span class="vf-chat-reactor-emoji vf-chat-react-ico">${renderChatEmojiChipIcon(item)}</span>
              </span>
            </a>`);
        });
      });

      chatReactorsPop.innerHTML = `
        <div class="vf-chat-reactors-head">
          <span>Kto zareagował (${total})</span>
          <button type="button" class="vf-chat-tool-btn" data-vf-cr-close aria-label="Zamknij"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
        </div>
        <div class="vf-chat-reactors-tabs">${tabsHtml}</div>
        <div class="vf-chat-reactors-list">${rows.length > 0 ? rows.join('') : '<div class="vf-mp-empty">Brak reakcji w tym filtrze.</div>'}</div>`;
    };

    const openChatReactorsPop = (msgId, anchorBtn) => {
      if (activeReactorsMsgId === msgId && !chatReactorsPop.hidden) {
        closeChatReactorsPop();
        return;
      }
      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      closeChatReactTray();
      closeChatReactorsPop();
      activeReactorsMsgId = msgId;
      activeReactorsFilter = 'all';
      anchorBtn.setAttribute('aria-expanded', 'true');
      renderChatReactorsPopBody(msgId);
      chatReactorsPop.hidden = false;
      placeFixedPopover(chatReactorsPop, anchorBtn, true);
    };

    chatReactorsPop.addEventListener('click', (e) => {
      e.stopPropagation();
      if (e.target?.closest?.('[data-vf-cr-close]')) {
        e.preventDefault();
        closeChatReactorsPop();
        return;
      }
      const tabBtn = e.target?.closest?.('[data-vf-cr-filter]');
      if (tabBtn && activeReactorsMsgId > 0) {
        e.preventDefault();
        activeReactorsFilter = tabBtn.getAttribute('data-vf-cr-filter') || 'all';
        renderChatReactorsPopBody(activeReactorsMsgId);
      }
    });

    const sendChatReaction = async (msgId, em) => {
      if (!msgId || !em || !canUseChat) return;
      const msgRow = chatRoot.querySelector(`[data-chat-msg-id="${msgId}"]`);
      const msgAuthorId = Number(msgRow?.getAttribute('data-chat-member-id') || '0');
      if (viewerId > 0 && msgAuthorId > 0 && msgAuthorId === viewerId) return;
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('message_id', String(msgId));
      fd.append('emoji', em);
      try {
        const res = await fetch(vfUrl('/api/chat/react'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
        const data = await res.json();
        if (data && data.ok) {
          const box = chatRoot.querySelector(`[data-vf-chat-reactions="${msgId}"]`);
          const isOwnMsg = viewerId > 0 && msgAuthorId > 0 && msgAuthorId === viewerId;
          if (box) box.outerHTML = renderReactionsMarkup(msgId, data.reactions || [], isOwnMsg);
          if (!chatReactorsPop.hidden && activeReactorsMsgId === msgId) {
            renderChatReactorsPopBody(msgId);
          }
        } else if (data && data.error && typeof showToast === 'function') {
          showToast(String(data.error));
        }
      } catch {}
    };

    let chatHoverOpenTimer = 0;
    let chatHoverCloseTimer = 0;
    let chatHoverOpenedAt = 0;
    const clearChatHoverTimers = () => {
      if (chatHoverOpenTimer) {
        window.clearTimeout(chatHoverOpenTimer);
        chatHoverOpenTimer = 0;
      }
      if (chatHoverCloseTimer) {
        window.clearTimeout(chatHoverCloseTimer);
        chatHoverCloseTimer = 0;
      }
    };
    const scheduleChatHoverClose = () => {
      if (chatHoverOpenTimer) {
        window.clearTimeout(chatHoverOpenTimer);
        chatHoverOpenTimer = 0;
      }
      if (chatHoverCloseTimer) window.clearTimeout(chatHoverCloseTimer);
      chatHoverCloseTimer = window.setTimeout(() => {
        chatHoverCloseTimer = 0;
        if (!chatReactTray.hidden) closeChatReactTray();
      }, 280);
    };

    const openChatReactTray = (msgId, anchorBtn, opts = {}) => {
      const fromHover = Boolean(opts && opts.fromHover);
      const msgRow = chatRoot.querySelector(`[data-chat-msg-id="${msgId}"]`);
      const msgAuthorId = Number(msgRow?.getAttribute('data-chat-member-id') || '0');
      if (viewerId > 0 && msgAuthorId > 0 && msgAuthorId === viewerId) return;
      if (activeChatReactMsgId === msgId && !chatReactTray.hidden) {
        if (fromHover) return;
        if (chatHoverOpenedAt > 0 && Date.now() - chatHoverOpenedAt < 380) {
          chatHoverOpenedAt = 0;
          return;
        }
        closeChatReactTray();
        return;
      }
      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      closeChatReactorsPop();
      closeChatReactTray();
      activeChatReactMsgId = msgId;
      anchorBtn.setAttribute('aria-expanded', 'true');

      const currentReactions = parseMessageReactionsFromDom(msgId);
      const mineItem = currentReactions.find((r) => Boolean(r.reacted));
      const myActiveCode = mineItem ? String(mineItem.code || mineItem.emoji || '').toLowerCase() : '';

      const reactionButtons = reactionDefsList
        .map((rd) => {
          const code = String(rd.code || '');
          const label = String(rd.label || code);
          const iconHtml = rd.icon_html || renderReactionGlyphHtml(rd.icon_url, rd.emoji, label, 18);
          const colorHex = vfReactionColorHex(rd);
          const isMine = myActiveCode !== '' && myActiveCode === code.toLowerCase();
          return `<button type="button" class="vf-chat-react-opt${isMine ? ' is-active' : ''}" data-vf-tray-emoji="${esc(code)}" style="--vf-react-color:${esc(colorHex)};" aria-label="${esc(label)}"><span class="vf-chat-react-ico">${iconHtml}</span><span class="vf-react-option-label vf-chat-react-opt-label">${esc(label)}</span></button>`;
        })
        .join('');
      chatReactTray.innerHTML = reactionButtons;
      chatReactTray.hidden = false;
      placeFixedPopover(chatReactTray, anchorBtn, true);
      chatHoverOpenedAt = fromHover ? Date.now() : 0;
    };

    chatReactTray.addEventListener('mouseenter', () => {
      if (!isHoverPointer()) return;
      clearChatHoverTimers();
    });
    chatReactTray.addEventListener('mouseleave', () => {
      if (!isHoverPointer()) return;
      scheduleChatHoverClose();
    });
    chatRoot.addEventListener('mouseover', (e) => {
      if (!canUseChat || !isHoverPointer()) return;
      const openBtn = e.target?.closest?.('[data-vf-chat-react-open]');
      if (!openBtn) return;
      if (e.relatedTarget && openBtn.contains(e.relatedTarget)) return;
      const msgId = Number(openBtn.getAttribute('data-vf-chat-react-open') || '0');
      if (msgId <= 0) return;
      clearChatHoverTimers();
      if (activeChatReactMsgId === msgId && !chatReactTray.hidden) return;
      chatHoverOpenTimer = window.setTimeout(() => {
        chatHoverOpenTimer = 0;
        openChatReactTray(msgId, openBtn, { fromHover: true });
      }, 65);
    });
    chatRoot.addEventListener('mouseout', (e) => {
      if (!canUseChat || !isHoverPointer()) return;
      const openBtn = e.target?.closest?.('[data-vf-chat-react-open]');
      if (!openBtn) return;
      if (e.relatedTarget && (openBtn.contains(e.relatedTarget) || chatReactTray.contains(e.relatedTarget))) return;
      scheduleChatHoverClose();
    });

    chatReactTray.addEventListener('click', (e) => {
      const opt = e.target?.closest?.('[data-vf-tray-emoji]');
      if (!opt) return;
      clearChatHoverTimers();
      const em = opt.getAttribute('data-vf-tray-emoji') || '';
      const mid = activeChatReactMsgId;
      closeChatReactTray();
      sendChatReaction(mid, em);
    });

    let stickToBottom = true;
    let isAutoScrolling = false;
    let autoScrollTimer = 0;

    const isStreamNearBottom = () => {
      if (!streamEl) return true;
      return streamEl.scrollHeight - streamEl.scrollTop - streamEl.clientHeight < 84;
    };

    const scrollStreamToBottom = (smooth) => {
      if (!streamEl) return;
      stickToBottom = true;
      isAutoScrolling = true;
      window.clearTimeout(autoScrollTimer);
      if (smooth && typeof streamEl.scrollTo === 'function') {
        streamEl.scrollTo({ top: streamEl.scrollHeight, behavior: 'smooth' });
      } else {
        streamEl.scrollTop = streamEl.scrollHeight;
      }
      autoScrollTimer = window.setTimeout(() => {
        isAutoScrolling = false;
      }, smooth ? 420 : 90);
      unseenCount = 0;
      if (jumpBtn) jumpBtn.hidden = true;
    };

    const keepStreamPinnedToBottom = () => {
      if (!streamEl || !stickToBottom) return;
      scrollStreamToBottom(false);
    };

    let chatMsgResizeObserver = null;
    const observeStreamMedia = (rootNode) => {
      if (!streamEl || !rootNode) return;
      if (chatMsgResizeObserver) {
        const targets = rootNode === streamEl
          ? streamEl.querySelectorAll('[data-chat-msg-id]')
          : (rootNode.matches?.('[data-chat-msg-id]') ? [rootNode] : rootNode.querySelectorAll?.('[data-chat-msg-id]') || []);
        targets.forEach((el) => chatMsgResizeObserver.observe(el));
      }
      const imgs = rootNode.querySelectorAll ? rootNode.querySelectorAll('img') : [];
      imgs.forEach((img) => {
        if (img.dataset.vfChatPinBound === '1') return;
        img.dataset.vfChatPinBound = '1';
        if (img.getAttribute('loading') === 'lazy' && img.closest('.vf-chat-embed-img, .vf-chat-att-media')) {
          img.setAttribute('loading', 'eager');
        }
        if (img.complete) {
          if (typeof img.decode === 'function') {
            img.decode().then(keepStreamPinnedToBottom).catch(() => {});
          }
        } else {
          img.addEventListener('load', keepStreamPinnedToBottom, { once: true });
          img.addEventListener('error', keepStreamPinnedToBottom, { once: true });
        }
      });
    };

    const updateJumpButton = () => {
      if (!jumpBtn || !streamEl) return;
      if (isStreamNearBottom()) {
        unseenCount = 0;
        jumpBtn.hidden = true;
      } else if (unseenCount > 0) {
        if (jumpLabel) jumpLabel.textContent = unseenCount === 1 ? '1 nowa wiadomość' : `Nowe wiadomości (${unseenCount})`;
        jumpBtn.hidden = false;
      } else if (streamEl.scrollHeight - streamEl.scrollTop - streamEl.clientHeight > 220) {
        if (jumpLabel) jumpLabel.textContent = 'Najnowsze na dole';
        jumpBtn.hidden = false;
      } else {
        jumpBtn.hidden = true;
      }
    };

    if (streamEl) {
      const releaseAutoScrollOnUserInput = () => {
        isAutoScrolling = false;
      };
      streamEl.addEventListener('wheel', releaseAutoScrollOnUserInput, { passive: true });
      streamEl.addEventListener('touchstart', releaseAutoScrollOnUserInput, { passive: true });
      streamEl.addEventListener('pointerdown', releaseAutoScrollOnUserInput, { passive: true });

      if (typeof ResizeObserver !== 'undefined') {
        chatMsgResizeObserver = new ResizeObserver(() => {
          if (stickToBottom) {
            keepStreamPinnedToBottom();
          }
        });
        chatMsgResizeObserver.observe(streamEl);
      }
      observeStreamMedia(streamEl);

      requestAnimationFrame(() => keepStreamPinnedToBottom());
      setTimeout(() => keepStreamPinnedToBottom(), 120);
      setTimeout(() => keepStreamPinnedToBottom(), 360);
      setTimeout(() => keepStreamPinnedToBottom(), 800);
      window.addEventListener('load', () => keepStreamPinnedToBottom(), { once: true });
      if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => keepStreamPinnedToBottom());
      }
      streamEl.addEventListener('scroll', () => {
        if (!isAutoScrolling) {
          stickToBottom = isStreamNearBottom();
        }
        closeChatReactTray();
        closeChatReactorsPop();
        updateJumpButton();
      }, { passive: true });
      streamEl.addEventListener('load', () => {
        keepStreamPinnedToBottom();
      }, true);
    }
    jumpBtn?.addEventListener('click', () => scrollStreamToBottom(true));

    const setReplyTarget = (username) => {
      replyToUser = username || '';
      if (replyBanner && replyNameEl) {
        replyBanner.hidden = !replyToUser;
        replyNameEl.textContent = replyToUser ? `@${replyToUser}` : '';
      }
      if (replyToUser && inputEl) {
        if (!inputEl.value.includes(`@${replyToUser}`)) {
          inputEl.value = `@${replyToUser} ${inputEl.value}`.trimStart();
        }
        inputEl.focus();
      }
    };
    replyClearBtn?.addEventListener('click', () => setReplyTarget(''));

    const renderPinnedBar = (pinned, canMod) => {
      if (!pinnedEl) return;
      if (!pinned) {
        pinnedEl.hidden = true;
        pinnedEl.innerHTML = '';
        return;
      }
      const txt = String(pinned.body_html || '').replace(/<[^>]+>/g, '');
      pinnedEl.innerHTML = `
        <span class="vf-chat-pinned-tag">Przypięte</span>
        <strong style="white-space:nowrap;">${esc(pinned.username || '')}:</strong>
        <span class="vf-chat-pinned-text">${esc(txt)}</span>
        ${canMod ? `<button type="button" class="vf-chat-unpin-btn" data-vf-chat-pin="${Number(pinned.id)}" title="Odepnij wiadomość" aria-label="Odepnij wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>` : ''}`;
      pinnedEl.hidden = false;
    };

    const reactionsSignature = (reactions) =>
      (Array.isArray(reactions) ? reactions : [])
        .map((r) => {
          const ids = Array.isArray(r.reactors) ? r.reactors.map((u) => Number(u.id || 0)).join(',') : '';
          return `${String(r.emoji || '')}:${Number(r.count || 0)}:${r.reacted ? 1 : 0}:${ids}`;
        })
        .join('|');

    const renderReactionsMarkup = (msgId, reactions, isOwnMsg = false) => {
      if (!allowReactions) return '';
      const canReactThis = canUseChat && !isOwnMsg;
      const list = Array.isArray(reactions) ? reactions : [];
      const sig = reactionsSignature(list);
      const totalReactors = list.reduce((sum, r) => sum + Number(r.count || 0), 0);
      const jsonAttr = esc(JSON.stringify(list));
      const chips = list
        .map((r) => {
          const code = String(r.code || r.emoji || '');
          const def = resolveReactionDef(code);
          const label = String(r.label || (def ? def.label : code));
          const pts = typeof r.points === 'number' ? r.points : (def ? Number(def.points || 0) : 0);
          const ptsSuffix = pts > 0 ? ` (+${pts} pkt)` : (pts < 0 ? ` (${pts} pkt)` : '');
          const names = Array.isArray(r.reactors)
            ? r.reactors.map((u) => String(u.username || '')).filter(Boolean)
            : [];
          const colorHex = vfReactionColorHex(r.color_hex ? r : (def || r));
          const titleTxt = names.length > 0
            ? `${label}${ptsSuffix}: ${names.slice(0, 6).join(', ')}${names.length > 6 ? ` +${names.length - 6}` : ''}`
            : `${label}${ptsSuffix}${isOwnMsg ? ' — własna wiadomość' : ' — kliknij, aby dodać lub zmienić reakcję'}`;
          return `
          <button type="button" class="vf-chat-react-chip${r.reacted ? ' is-mine' : ''}" data-vf-chat-react="${msgId}" data-emoji="${esc(code)}" style="--vf-react-color:${esc(colorHex)};" title="${esc(titleTxt)}"${!canReactThis ? ' disabled' : ''}>
            <span class="vf-chat-react-ico">${renderChatEmojiChipIcon(r)}</span><span>${Number(r.count || 0)}</span>
          </button>`;
        })
        .join('');
      const whoBtn = totalReactors > 0
        ? `<button type="button" class="vf-chat-reactors-btn" data-vf-chat-reactors-open="${msgId}" aria-haspopup="dialog" aria-expanded="false" title="Zobacz, kto zareagował pod tą wiadomością">Kto? (${totalReactors})</button>`
        : '';
      const adder = canReactThis
        ? `<button type="button" class="vf-chat-react-plus" data-vf-chat-react-open="${msgId}" aria-haspopup="true" aria-expanded="false" title="Dodaj lub zmień reakcję (1 na wpis)" aria-label="Dodaj reakcję"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11v1a10 10 0 1 1-9-10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/><path d="M16 5h6"/><path d="M19 2v6"/></svg></button>`
        : '';
      return `<div class="vf-chat-reactions" data-vf-chat-reactions="${msgId}" data-own-msg="${isOwnMsg ? '1' : '0'}" data-react-sig="${esc(sig)}" data-reactors-json="${jsonAttr}">${chips}${whoBtn}${adder}</div>`;
    };

    const buildChatMessageHtml = (cm, isFresh) => {
      const id = Number(cm.id || 0);
      const uname = String(cm.username || 'Użytkownik');
      const init = vfAvatarInitial(uname);
      const cmAvBg = vfAvatarColor(cm.group_color, uname);
      const avUrl = typeof cm.avatar_url === 'string' ? cm.avatar_url.trim() : '';
      const cmAvStyle = vfAvatarBgStyle(avUrl, cm.group_color, uname);
      const avHtml = avUrl
        ? `<img src="${esc(avUrl)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" loading="lazy" decoding="async">`
        : esc(init);
      const attUrl = typeof cm.attachment_url === 'string' ? cm.attachment_url.trim() : '';
      const mediaHtml = attUrl
        ? `<div class="vf-chat-media">${/\.(mp4|webm)(\?|$)/i.test(attUrl) ? `<video src="${esc(attUrl)}" autoplay loop muted playsinline controls></video>` : `<img src="${esc(attUrl)}" alt="Klip z Klipy.com" loading="lazy">`}</div>`
        : '';
      const replyHtml = cm.reply_to_username
        ? `<span class="vf-chat-reply-tag">↪ <span class="vf-chat-mention-at">@</span>${cm.reply_to_html || esc(cm.reply_to_username)}</span>`
        : '';

      const mentionsViewer = Boolean(cm.mentions_viewer);
      const plainTxt = String(cm.plain_text || '');
      const editedAt = Number(cm.edited_at || 0);
      const editedBy = String(cm.edited_by || '');
      const editedTitle = editedAt > 0
        ? `Edytowano${cm.edited_relative ? ` (${cm.edited_relative})` : ''}${editedBy ? ` przez ${editedBy}` : ''}`
        : '';
      const editedBadgeHtml = editedAt > 0
        ? `<span class="vf-chat-edited-tag" title="${esc(editedTitle)}">(edytowano)</span>`
        : '';
      const cmUid = Number(cm.member_id || 0);
      const isOwnMsg = viewerId > 0 && cmUid > 0 && cmUid === viewerId;
      const curKingId = Number(chatRoot.getAttribute('data-monthly-king-id') || '0');
      const isKingMsg = curKingId > 0 && cmUid === curKingId;
      const kingCrownHtml = isKingMsg
        ? '<span class="vf-chat-king-crown" aria-label="Król czatu miesiąca"><svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5z"/></svg></span>'
        : '';
      return `
        <div class="vf-chat-msg${cm.is_action ? ' is-action' : ''}${mentionsViewer ? ' is-mentioned-me' : ''}${isFresh ? ' is-fresh' : ''}" data-chat-msg-id="${id}" data-chat-member-id="${cmUid}" data-plain-text="${esc(plainTxt)}" data-edited-at="${editedAt}">
          <span class="vf-chat-avatar-wrap${isKingMsg ? ' is-chat-king' : ''}"${isKingMsg ? ' title="Król czatu miesiąca"' : ''}>
            <a href="${esc(cm.profile_url || '#')}" class="vf-avatar vf-chat-avatar"${cmAvStyle ? ` style="${cmAvStyle}"` : ''} data-vf-avatar-color="${esc(cmAvBg)}">${avHtml}</a>
            ${kingCrownHtml}
          </span>
          <div class="vf-chat-msg-body">
            <div class="vf-chat-msg-meta">
              <a href="${esc(cm.profile_url || '#')}" class="vf-chat-author">${cm.formatted_html || esc(uname)}</a>
              ${mentionsViewer ? '<span class="vf-chat-mention-badge" title="Ta wiadomość zawiera oznaczenie do Ciebie">@Wzmianka</span>' : ''}
              ${replyHtml}
              <span class="vf-chat-time">${esc(cm.relative_time || 'przed chwilą')}</span>
              ${editedBadgeHtml}
              <div class="vf-chat-msg-tools">
                ${canUseChat ? `<button type="button" class="vf-chat-tool-btn" data-vf-chat-reply="${esc(uname)}" title="Odpowiedz @${esc(uname)}" aria-label="Odpowiedz @${esc(uname)}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg></button>` : ''}
                ${cm.can_edit ? `<button type="button" class="vf-chat-tool-btn" data-vf-chat-edit="${id}" title="Edytuj wiadomość" aria-label="Edytuj wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg></button>` : ''}
                ${cm.can_pin ? `<button type="button" class="vf-chat-tool-btn" data-vf-chat-pin="${id}" title="Przypnij / Odepnij wiadomość" aria-label="Przypnij lub odepnij wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg></button>` : ''}
                ${cm.can_delete ? `<button type="button" class="vf-chat-tool-btn is-danger" data-vf-chat-delete="${id}" title="Usuń wiadomość" aria-label="Usuń wiadomość"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>` : ''}
              </div>
            </div>
            ${cm.body_html ? `<div class="vf-chat-msg-text">${cm.is_action ? '<span class="vf-chat-me-star" aria-hidden="true">*</span> ' : ''}${cm.body_html}</div>` : ''}
            ${mediaHtml}
            ${renderReactionsMarkup(id, cm.reactions, isOwnMsg)}
          </div>
        </div>`;
    };

    const renderChatMessages = (messages) => {
      if (!streamEl) return;
      const nearBottom = isStreamNearBottom();
      if (!Array.isArray(messages) || messages.length === 0) {
        if (!streamEl.querySelector('[data-vf-chat-empty]')) {
          streamEl.innerHTML = '<div class="vf-chat-empty" data-vf-chat-empty>Brak wiadomości na czacie. Przywitaj się jako pierwszy!</div>';
        }
        return;
      }

      // Gwarancja kolejności chronologicznej: najstarsze na górze, najnowsze na dole
      const ordered = [...messages].sort((a, b) => Number(a.id || 0) - Number(b.id || 0));

      streamEl.querySelector('[data-vf-chat-empty]')?.remove();

      const existingMap = new Map();
      streamEl.querySelectorAll('[data-chat-msg-id]').forEach((node) => {
        const mid = Number(node.getAttribute('data-chat-msg-id') || '0');
        if (mid > 0) existingMap.set(mid, node);
      });

      const incomingIds = new Set();
      let newestIncomingId = lastKnownId;
      let hasForeignNew = false;
      let appendedCount = 0;

      ordered.forEach((cm) => {
        const id = Number(cm.id || 0);
        if (id <= 0) return;
        incomingIds.add(id);

        if (id > newestIncomingId) {
          newestIncomingId = id;
          if (Number(cm.member_id || 0) !== viewerId) hasForeignNew = true;
        }

        const existingNode = existingMap.get(id);
        if (existingNode) {
          // Zachowujemy istniejący węzeł DOM (brak migotania i przeładowywania avatarów!)
          const timeEl = existingNode.querySelector('.vf-chat-time');
          const nextTime = String(cm.relative_time || 'przed chwilą');
          if (timeEl && timeEl.textContent !== nextTime) {
            timeEl.textContent = nextTime;
          }
          const isEditingInline = Boolean(existingNode.querySelector('.vf-chat-edit-form'));
          if (!isEditingInline && typeof cm.body_html === 'string') {
            const nextEditedAt = Number(cm.edited_at || 0);
            const nextIsAction = Boolean(cm.is_action);
            const nextPlain = typeof cm.plain_text === 'string' ? cm.plain_text : '';
            const nextBodySig = `${nextEditedAt}|${nextIsAction ? 1 : 0}|${cm.body_html}`;
            const textEl = existingNode.querySelector('.vf-chat-msg-text');
            if (typeof existingNode._vfBodySig !== 'string') {
              // First poll hydration of an SSR or freshly inserted node:
              // Preserve existing DOM (prevents YouTube iframes / media from reloading every 3s!)
              const prevPlain = existingNode.getAttribute('data-plain-text') || '';
              const prevEditedAt = Number(existingNode.getAttribute('data-edited-at') || '0');
              const prevIsAction = existingNode.classList.contains('is-action');
              existingNode._vfBodySig = nextBodySig;
              if (textEl && (prevPlain !== nextPlain || prevEditedAt !== nextEditedAt || prevIsAction !== nextIsAction)) {
                textEl.innerHTML = `${nextIsAction ? '<span class="vf-chat-me-star" aria-hidden="true">*</span> ' : ''}${cm.body_html}`;
              }
            } else if (existingNode._vfBodySig !== nextBodySig) {
              existingNode._vfBodySig = nextBodySig;
              if (textEl) {
                textEl.innerHTML = `${nextIsAction ? '<span class="vf-chat-me-star" aria-hidden="true">*</span> ' : ''}${cm.body_html}`;
              }
            }
            if (typeof cm.plain_text === 'string') {
              existingNode.setAttribute('data-plain-text', cm.plain_text);
            }
            existingNode.setAttribute('data-edited-at', String(nextEditedAt));
            existingNode.classList.toggle('is-action', nextIsAction);
            const editedAt = nextEditedAt;
            let editedTag = existingNode.querySelector('.vf-chat-edited-tag');
            if (editedAt > 0) {
              const eTitle = `Edytowano${cm.edited_relative ? ` (${cm.edited_relative})` : ''}${cm.edited_by ? ` przez ${cm.edited_by}` : ''}`;
              if (!editedTag && timeEl) {
                editedTag = document.createElement('span');
                editedTag.className = 'vf-chat-edited-tag';
                editedTag.textContent = '(edytowano)';
                timeEl.insertAdjacentElement('afterend', editedTag);
              }
              if (editedTag) editedTag.title = eTitle;
            }
          }
          if (allowReactions) {
            const reactBox = existingNode.querySelector(`[data-vf-chat-reactions="${id}"]`);
            const nextSig = reactionsSignature(cm.reactions);
            const isOwnExisting = viewerId > 0 && Number(cm.member_id || 0) === viewerId;
            if (reactBox && reactBox.getAttribute('data-react-sig') !== nextSig) {
              reactBox.outerHTML = renderReactionsMarkup(id, cm.reactions, isOwnExisting);
            }
          }
        } else {
          streamEl.insertAdjacentHTML('beforeend', buildChatMessageHtml(cm, lastKnownId > 0));
          appendedCount += 1;
        }
      });

      // Usuń tylko te wiadomości z bieżącego okna live, które zostały skasowane (nie usuwaj starszych doładowanych przez paginację)
      const minIncomingId = ordered.length > 0 ? Number(ordered[0].id || 0) : 0;
      existingMap.forEach((node, mid) => {
        if (!incomingIds.has(mid) && (minIncomingId <= 0 || mid >= minIncomingId)) {
          node.remove();
        }
      });

      if (oldestKnownId <= 0 && minIncomingId > 0) {
        oldestKnownId = minIncomingId;
        chatRoot.setAttribute('data-oldest-id', String(oldestKnownId));
      }

      if (newestIncomingId > lastKnownId) {
        lastKnownId = newestIncomingId;
        chatRoot.setAttribute('data-last-id', String(lastKnownId));
      }
      if (appendedCount > 0) {
        observeStreamMedia(streamEl);
        if (stickToBottom || nearBottom) {
          scrollStreamToBottom(false);
          requestAnimationFrame(() => keepStreamPinnedToBottom());
        } else {
          unseenCount += appendedCount;
          updateJumpButton();
        }
      }
    };

    const sendChatPayload = async (messageText, attachmentUrl) => {
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('message', messageText || '');
      if (attachmentUrl) fd.append('attachment_url', attachmentUrl);
      if (replyToUser) fd.append('reply_to_username', replyToUser);

      const res = await fetch(vfUrl('/api/chat/send'), {
        method: 'POST',
        body: fd,
        headers: { Accept: 'application/json' },
      });
      stopNavLoader();
      const data = await res.json();
      if (!res.ok || !data.ok) {
        showToast(data.error || 'Nie udało się wysłać wiadomości.');
        return false;
      }
      setReplyTarget('');
      if (data.message && streamEl) {
        const newId = Number(data.message.id || 0);
        streamEl.querySelector('[data-vf-chat-empty]')?.remove();
        if (newId > 0 && !streamEl.querySelector(`[data-chat-msg-id="${newId}"]`)) {
          streamEl.insertAdjacentHTML('beforeend', buildChatMessageHtml(data.message, true));
          const inserted = streamEl.querySelector(`[data-chat-msg-id="${newId}"]`);
          if (inserted) observeStreamMedia(inserted);
          if (newId > lastKnownId) {
            lastKnownId = newId;
            chatRoot.setAttribute('data-last-id', String(lastKnownId));
          }
        }
        requestAnimationFrame(() => scrollStreamToBottom(true));
      }
      if (data.leaderboard) {
        renderChatLeaderboard(data.leaderboard);
      }
      pollChatLive(true);
      return true;
    };

    // Paginacja czatu: Załaduj starsze wiadomości z zachowaniem pozycji scrolla
    if (loadOlderBtn && streamEl) {
      loadOlderBtn.addEventListener('click', async () => {
        if (loadingOlder || !hasOlderMessages) return;
        const firstMsgNode = streamEl.querySelector('[data-chat-msg-id]');
        const beforeId = oldestKnownId > 0 ? oldestKnownId : Number(firstMsgNode?.getAttribute('data-chat-msg-id') || '0');
        if (beforeId <= 0) {
          if (olderWrap) olderWrap.hidden = true;
          return;
        }
        loadingOlder = true;
        const origText = loadOlderBtn.textContent;
        loadOlderBtn.disabled = true;
        loadOlderBtn.textContent = 'Ładowanie starszych…';
        try {
          const res = await fetch(vfUrl(`/api/chat/live?before_id=${beforeId}`), {
            headers: { Accept: 'application/json' },
          });
          if (!res.ok) return;
          const data = await res.json();
          if (!data || !data.ok) return;
          const items = Array.isArray(data.messages) ? [...data.messages].sort((a, b) => Number(a.id || 0) - Number(b.id || 0)) : [];
          hasOlderMessages = Boolean(data.has_more);
          chatRoot.setAttribute('data-has-older', hasOlderMessages ? '1' : '0');
          if (olderWrap) olderWrap.hidden = !hasOlderMessages;

          if (items.length > 0) {
            const prevHeight = streamEl.scrollHeight;
            const prevTop = streamEl.scrollTop;
            const htmlChunk = items
              .filter((cm) => {
                const mid = Number(cm.id || 0);
                return mid > 0 && !streamEl.querySelector(`[data-chat-msg-id="${mid}"]`);
              })
              .map((cm) => buildChatMessageHtml(cm, false))
              .join('');
            if (htmlChunk) {
              if (olderWrap && olderWrap.parentElement === streamEl) {
                olderWrap.insertAdjacentHTML('afterend', htmlChunk);
              } else {
                streamEl.insertAdjacentHTML('afterbegin', htmlChunk);
              }
              const newOldest = Number(items[0].id || 0);
              if (newOldest > 0 && (oldestKnownId <= 0 || newOldest < oldestKnownId)) {
                oldestKnownId = newOldest;
                chatRoot.setAttribute('data-oldest-id', String(oldestKnownId));
              }
              const delta = streamEl.scrollHeight - prevHeight;
              stickToBottom = false;
              isAutoScrolling = true;
              streamEl.scrollTop = prevTop + delta;
              window.clearTimeout(autoScrollTimer);
              autoScrollTimer = window.setTimeout(() => { isAutoScrolling = false; }, 120);
            }
          }
        } catch {
          showToast('Nie udało się wczytać starszych wiadomości.');
        } finally {
          loadingOlder = false;
          loadOlderBtn.disabled = false;
          loadOlderBtn.textContent = origText;
        }
      });
    }

    // Live @mention autouzupełnianie w Czacie Społeczności (takie jak w edytorze)
    let chatMentionOpen = false;
    let chatMentionItems = [];
    let chatMentionIndex = 0;
    let chatMentionStart = -1;
    let chatMentionTimer = null;
    let chatMentionAbort = null;
    const chatMentionCache = new Map();

    const closeChatMention = () => {
      chatMentionOpen = false;
      chatMentionItems = [];
      chatMentionStart = -1;
      if (mentionMenu) {
        mentionMenu.hidden = true;
        mentionMenu.innerHTML = '';
      }
    };

    const insertChatMention = (item) => {
      if (!inputEl || !item || !item.username) return;
      const val = inputEl.value;
      const caret = typeof inputEl.selectionStart === 'number' ? inputEl.selectionStart : val.length;
      const start = chatMentionStart >= 0 ? chatMentionStart : caret;
      const before = val.slice(0, start);
      const after = val.slice(caret);
      const inserted = `@${item.username} `;
      inputEl.value = before + inserted + after;
      const nextPos = before.length + inserted.length;
      inputEl.focus();
      if (typeof inputEl.setSelectionRange === 'function') {
        inputEl.setSelectionRange(nextPos, nextPos);
      }
      closeChatMention();
    };

    const renderChatMentionMenu = (items, loading) => {
      if (!mentionMenu) return;
      if (loading) {
        mentionMenu.innerHTML = '<div class="vf-chat-mention-head"><span>Oznacz użytkownika</span><span>@</span></div><div class="vf-mp-empty">Szukam użytkowników…</div>';
        mentionMenu.hidden = false;
        chatMentionOpen = true;
        return;
      }
      chatMentionItems = items;
      chatMentionIndex = 0;
      if (!items.length) {
        mentionMenu.innerHTML = '<div class="vf-chat-mention-head"><span>Oznacz użytkownika</span><span>@</span></div><div class="vf-mp-empty">Brak pasujących użytkowników.</div>';
        mentionMenu.hidden = false;
        chatMentionOpen = true;
        return;
      }
      const rows = items
        .map((m, idx) => {
          const uname = String(m.username || 'Użytkownik');
          const init = vfAvatarInitial(uname);
          const mAvBg = vfAvatarColor(m.group_color, uname);
          const mAvStyle = vfAvatarBgStyle(m.avatar_url, m.group_color, uname);
          const avHtml = m.avatar_url
            ? `<img src="${esc(m.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" loading="lazy">`
            : esc(init);
          const nameHtml = m.formatted_html || formatUsernameHtml(uname, m.group_color, m.group_prefix, m.group_suffix, m.group_name);
          return `
            <button type="button" class="vf-mp-item${idx === 0 ? ' is-active' : ''}" role="option" data-vf-cm-idx="${idx}">
              <span class="vf-mp-item-left">
                <span class="vf-mp-avatar"${mAvStyle ? ` style="${mAvStyle}"` : ''} data-vf-avatar-color="${esc(mAvBg)}">${avHtml}${m.is_online ? '<span class="vf-mp-online-dot" title="Online"></span>' : ''}</span>
                <span class="vf-mp-item-info">
                  <span>${nameHtml}</span>
                  <span class="vf-mp-item-sub">${esc(m.group_name || 'Użytkownik')}</span>
                </span>
              </span>
              <span class="vf-mp-item-meta">@${esc(uname)}</span>
            </button>`;
        })
        .join('');
      mentionMenu.innerHTML = `<div class="vf-chat-mention-head"><span>Oznacz użytkownika (@)</span><span>↑↓ · Enter</span></div>${rows}`;
      mentionMenu.hidden = false;
      chatMentionOpen = true;
    };

    const syncChatMentionHighlight = () => {
      if (!mentionMenu) return;
      mentionMenu.querySelectorAll('[data-vf-cm-idx]').forEach((el) => {
        const isSel = Number(el.getAttribute('data-vf-cm-idx')) === chatMentionIndex;
        el.classList.toggle('is-active', isSel);
        if (isSel) el.scrollIntoView({ block: 'nearest' });
      });
    };

    const queryChatMentions = (prefix) => {
      if (!mentionMenu) return;
      const cacheKey = prefix.toLowerCase();
      if (chatMentionCache.has(cacheKey)) {
        renderChatMentionMenu(chatMentionCache.get(cacheKey), false);
        return;
      }
      clearTimeout(chatMentionTimer);
      renderChatMentionMenu([], true);
      chatMentionTimer = setTimeout(async () => {
        if (chatMentionAbort) chatMentionAbort.abort();
        chatMentionAbort = new AbortController();
        try {
          const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(prefix)}`), {
            headers: { Accept: 'application/json' },
            signal: chatMentionAbort.signal,
          });
          if (!res.ok) return;
          const data = await res.json();
          const items = Array.isArray(data.items) ? data.items : [];
          chatMentionCache.set(cacheKey, items);
          if (chatMentionStart >= 0) renderChatMentionMenu(items, false);
        } catch (err) {
          if (err?.name !== 'AbortError') closeChatMention();
        }
      }, 110);
    };

    const checkChatMentionTrigger = () => {
      if (!inputEl || !mentionMenu) return;
      const caret = typeof inputEl.selectionStart === 'number' ? inputEl.selectionStart : inputEl.value.length;
      const before = inputEl.value.slice(0, caret);
      const match = /(?:^|[\s(])@([A-Za-z0-9_.\-ąćęłńóśźżĄĆĘŁŃÓŚŹŻ]{0,30})$/.exec(before);
      if (!match) {
        closeChatMention();
        return;
      }
      const query = match[1] || '';
      chatMentionStart = before.length - query.length - 1;
      if (emojiPop) emojiPop.hidden = true;
      if (gifPop) gifPop.hidden = true;
      queryChatMentions(query);
    };

    if (inputEl && mentionMenu) {
      inputEl.addEventListener('input', checkChatMentionTrigger);
      inputEl.addEventListener('click', checkChatMentionTrigger);
      inputEl.addEventListener('keydown', (e) => {
        if (!chatMentionOpen) return;
        if (e.key === 'ArrowDown' && chatMentionItems.length > 0) {
          e.preventDefault();
          chatMentionIndex = (chatMentionIndex + 1) % chatMentionItems.length;
          syncChatMentionHighlight();
        } else if (e.key === 'ArrowUp' && chatMentionItems.length > 0) {
          e.preventDefault();
          chatMentionIndex = (chatMentionIndex - 1 + chatMentionItems.length) % chatMentionItems.length;
          syncChatMentionHighlight();
        } else if ((e.key === 'Enter' || e.key === 'Tab') && chatMentionItems.length > 0) {
          e.preventDefault();
          insertChatMention(chatMentionItems[chatMentionIndex] || chatMentionItems[0]);
        } else if (e.key === 'Escape') {
          e.preventDefault();
          closeChatMention();
        }
      });
      mentionMenu.addEventListener('mousedown', (e) => {
        const opt = e.target?.closest?.('[data-vf-cm-idx]');
        if (!opt) return;
        e.preventDefault();
        const idx = Number(opt.getAttribute('data-vf-cm-idx') || '0');
        if (chatMentionItems[idx]) insertChatMention(chatMentionItems[idx]);
      });
    }

    if (mentionBtn && inputEl) {
      mentionBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (emojiPop) emojiPop.hidden = true;
        if (gifPop) gifPop.hidden = true;
        const val = inputEl.value;
        const caret = typeof inputEl.selectionStart === 'number' ? inputEl.selectionStart : val.length;
        const needSpace = caret > 0 && !/\s/.test(val[caret - 1]);
        const ins = (needSpace ? ' ' : '') + '@';
        inputEl.value = val.slice(0, caret) + ins + val.slice(caret);
        const nextPos = caret + ins.length;
        inputEl.focus();
        if (typeof inputEl.setSelectionRange === 'function') {
          inputEl.setSelectionRange(nextPos, nextPos);
        }
        checkChatMentionTrigger();
      });
    }

    if (formEl && inputEl) {
      let chatSending = false;
      formEl.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (chatMentionOpen && chatMentionItems.length > 0) {
          insertChatMention(chatMentionItems[chatMentionIndex] || chatMentionItems[0]);
          return;
        }
        if (chatSending) return;
        const msg = inputEl.value.trim();
        if (!msg) return;
        chatSending = true;
        try {
          const ok = await sendChatPayload(msg, '');
          if (ok) {
            inputEl.value = '';
            closeChatMention();
          }
        } finally {
          chatSending = false;
        }
      });
    }

    if (emojiBtn && emojiPop && inputEl) {
      let chatEmojiMounted = false;
      const mountChatEmoji = () => {
        if (chatEmojiMounted) return;
        chatEmojiMounted = true;
        vfMountEmojiPanel(emojiPop, {
          onPickUnicode: (em) => {
            inputEl.value += em + ' ';
            emojiPop.hidden = true;
            inputEl.focus();
          },
          onPickCustom: (ce) => {
            inputEl.value += `:${ce.code}: `;
            emojiPop.hidden = true;
            inputEl.focus();
          },
        });
      };
      emojiBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (gifPop) gifPop.hidden = true;
        mountChatEmoji();
        emojiPop.hidden = !emojiPop.hidden;
      });
    }

    if (gifBtn && gifPop && allowGif) {
      gifPop.innerHTML = `
        <div style="display:grid;gap:8px;">
          <div style="display:flex;justify-content:space-between;align-items:center;">
            <strong style="font-size:0.8rem;">Klipy.com — Wyślij GIF</strong>
            <button type="button" class="vf-chat-tool-btn" data-vf-chat-gif-close aria-label="Zamknij GIF"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
          </div>
          <div style="display:flex;gap:6px;">
            <input type="text" class="vf-input" data-vf-chat-gif-q placeholder="Szukaj GIF..." />
            <button type="button" class="vf-btn vf-btn-sm" data-vf-chat-gif-go>Szukaj</button>
          </div>
          <div data-vf-chat-gif-res style="font-size:0.75rem;color:var(--muted);"></div>
          <div style="display:flex;gap:6px;border-top:1px solid var(--border);padding-top:8px;">
            <input type="url" class="vf-input" data-vf-chat-gif-url placeholder="lub wklej link z klipy.com..." />
            <button type="button" class="vf-btn vf-btn-sm" data-vf-chat-gif-send>Wyślij</button>
          </div>
        </div>`;
      const qIn = gifPop.querySelector('[data-vf-chat-gif-q]');
      const resBox = gifPop.querySelector('[data-vf-chat-gif-res]');
      const uIn = gifPop.querySelector('[data-vf-chat-gif-url]');

      const runChatKlipySearch = async () => {
        if (!resBox) return;
        resBox.textContent = 'Ładowanie z Klipy.com...';
        try {
          const res = await fetch(vfUrl(`/api/klipy?q=${encodeURIComponent((qIn?.value || '').trim())}&type=gifs`), {
            headers: { Accept: 'application/json' },
          });
          const data = await res.json();
          if (!data.configured) {
            resBox.textContent = 'Brak klucza API Klipy w ACP — użyj bezpośredniego linku poniżej.';
            return;
          }
          const items = data.items || [];
          if (items.length === 0) {
            resBox.textContent = 'Brak wyników.';
            return;
          }
          resBox.innerHTML = `<div class="vf-klipy-grid">${items
            .map((it) => `<button type="button" class="vf-klipy-item" data-vf-chat-gif-pick="${esc(it.mediaUrl || it.previewUrl)}" title="${esc(it.title || 'GIF')}"><img src="${esc(it.previewUrl || it.mediaUrl)}" alt="" loading="lazy"></button>`)
            .join('')}</div>`;
        } catch {
          resBox.textContent = 'Nie udało się połączyć z Klipy.com.';
        }
      };

      gifBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        if (emojiPop) emojiPop.hidden = true;
        gifPop.hidden = !gifPop.hidden;
        if (!gifPop.hidden) setTimeout(() => qIn?.focus(), 20);
      });
      gifPop.querySelector('[data-vf-chat-gif-close]')?.addEventListener('click', () => { gifPop.hidden = true; });
      gifPop.querySelector('[data-vf-chat-gif-go]')?.addEventListener('click', runChatKlipySearch);
      qIn?.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') { ev.preventDefault(); runChatKlipySearch(); }
      });
      gifPop.addEventListener('click', async (e) => {
        const pick = e.target?.closest?.('[data-vf-chat-gif-pick]');
        if (!pick) return;
        const url = pick.getAttribute('data-vf-chat-gif-pick') || '';
        gifPop.hidden = true;
        if (url) await sendChatPayload('', url);
      });
      gifPop.querySelector('[data-vf-chat-gif-send]')?.addEventListener('click', async () => {
        const url = (uIn?.value || '').trim();
        if (!url) return;
        const ok = await sendChatPayload('', url);
        if (ok) {
          uIn.value = '';
          gifPop.hidden = true;
        }
      });
    }

    document.addEventListener('click', (e) => {
      if (emojiPop && !emojiPop.contains(e.target) && e.target !== emojiBtn) emojiPop.hidden = true;
      if (gifPop && !gifPop.contains(e.target) && e.target !== gifBtn) gifPop.hidden = true;
      if (mentionMenu && !mentionMenu.hidden && !mentionMenu.contains(e.target) && e.target !== inputEl && e.target !== mentionBtn) {
        closeChatMention();
      }
      if (!chatReactTray.hidden && !chatReactTray.contains(e.target) && !e.target?.closest?.('[data-vf-chat-react-open]')) {
        closeChatReactTray();
      }
      if (!chatReactorsPop.hidden && !chatReactorsPop.contains(e.target) && !e.target?.closest?.('[data-vf-chat-reactors-open]')) {
        closeChatReactorsPop();
      }
    });

    chatRoot.addEventListener('click', async (e) => {
      const replyBtn = e.target?.closest?.('[data-vf-chat-reply]');
      if (replyBtn) {
        setReplyTarget(replyBtn.getAttribute('data-vf-chat-reply') || '');
        return;
      }

      const reactorsOpenBtn = e.target?.closest?.('[data-vf-chat-reactors-open]');
      if (reactorsOpenBtn) {
        e.preventDefault();
        e.stopPropagation();
        const msgId = Number(reactorsOpenBtn.getAttribute('data-vf-chat-reactors-open') || '0');
        if (msgId > 0) openChatReactorsPop(msgId, reactorsOpenBtn);
        return;
      }

      const reactOpenBtn = e.target?.closest?.('[data-vf-chat-react-open]');
      if (reactOpenBtn && canUseChat) {
        e.preventDefault();
        e.stopPropagation();
        clearChatHoverTimers();
        const msgId = Number(reactOpenBtn.getAttribute('data-vf-chat-react-open') || '0');
        if (msgId > 0) openChatReactTray(msgId, reactOpenBtn, { fromHover: false });
        return;
      }

      const reactBtn = e.target?.closest?.('[data-vf-chat-react]');
      if (reactBtn && canUseChat) {
        const msgId = Number(reactBtn.getAttribute('data-vf-chat-react') || '0');
        const em = reactBtn.getAttribute('data-emoji') || '';
        await sendChatReaction(msgId, em);
        return;
      }

      const editBtn = e.target?.closest?.('[data-vf-chat-edit]');
      if (editBtn) {
        const msgId = Number(editBtn.getAttribute('data-vf-chat-edit') || '0');
        const msgNode = msgId > 0 ? chatRoot.querySelector(`[data-chat-msg-id="${msgId}"]`) : null;
        if (!msgNode) return;
        const existingForm = msgNode.querySelector('.vf-chat-edit-form');
        if (existingForm) {
          existingForm.remove();
          const prevText = msgNode.querySelector('.vf-chat-msg-text');
          if (prevText) prevText.hidden = false;
          return;
        }
        // Zamknij inne otwarte formularze edycji na czacie
        chatRoot.querySelectorAll('.vf-chat-edit-form').forEach((f) => {
          const parentMsg = f.closest('[data-chat-msg-id]');
          f.remove();
          const t = parentMsg?.querySelector('.vf-chat-msg-text');
          if (t) t.hidden = false;
        });
        const bodyWrap = msgNode.querySelector('.vf-chat-msg-body');
        const textEl = msgNode.querySelector('.vf-chat-msg-text');
        if (!bodyWrap) return;
        const currentPlain = msgNode.getAttribute('data-plain-text') || (textEl ? textEl.textContent || '' : '');
        if (textEl) textEl.hidden = true;

        const editForm = document.createElement('form');
        editForm.className = 'vf-chat-edit-form';
        editForm.innerHTML = `
          <input type="text" class="vf-input vf-chat-edit-input" maxlength="${chatMaxLen}" autocomplete="off" aria-label="Edytuj treść wiadomości" />
          <div class="vf-chat-edit-actions">
            <button type="submit" class="vf-btn vf-btn-sm">Zapisz</button>
            <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-chat-edit-cancel>Anuluj</button>
          </div>`;
        const editInput = editForm.querySelector('.vf-chat-edit-input');
        const cancelBtn = editForm.querySelector('[data-vf-chat-edit-cancel]');
        if (editInput) editInput.value = currentPlain;
        if (textEl) {
          textEl.insertAdjacentElement('afterend', editForm);
        } else {
          bodyWrap.appendChild(editForm);
        }
        const closeInlineEdit = () => {
          editForm.remove();
          if (textEl) textEl.hidden = false;
        };
        cancelBtn?.addEventListener('click', closeInlineEdit);
        editInput?.addEventListener('keydown', (ev) => {
          if (ev.key === 'Escape') {
            ev.preventDefault();
            closeInlineEdit();
          }
        });
        editForm.addEventListener('submit', async (ev) => {
          ev.preventDefault();
          const nextTxt = (editInput?.value || '').trim();
          if (!nextTxt) {
            showToast('Treść wiadomości nie może być pusta.');
            return;
          }
          const fd = new FormData();
          fd.append('_csrf', csrf);
          fd.append('message_id', String(msgId));
          fd.append('message', nextTxt);
          try {
            const res = await fetch(vfUrl('/api/chat/edit'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.ok) {
              showToast(data.error || 'Nie udało się zapisać zmian wiadomości.');
              return;
            }
            const updated = data.message || {};
            const updEditedAt = Number(updated.edited_at || Math.floor(Date.now() / 1000));
            const updIsAction = Boolean(updated.is_action);
            if (textEl && typeof updated.body_html === 'string') {
              textEl.innerHTML = (updIsAction ? '<span class="vf-chat-me-star" aria-hidden="true">*</span> ' : '') + updated.body_html;
              msgNode._vfBodySig = `${updEditedAt}|${updIsAction ? 1 : 0}|${updated.body_html}`;
            }
            msgNode.setAttribute('data-plain-text', String(updated.plain_text || nextTxt));
            msgNode.setAttribute('data-edited-at', String(updEditedAt));
            msgNode.classList.toggle('is-action', updIsAction);
            const timeEl = msgNode.querySelector('.vf-chat-time');
            let editedTag = msgNode.querySelector('.vf-chat-edited-tag');
            if (!editedTag && timeEl) {
              editedTag = document.createElement('span');
              editedTag.className = 'vf-chat-edited-tag';
              editedTag.textContent = '(edytowano)';
              timeEl.insertAdjacentElement('afterend', editedTag);
            }
            if (editedTag) {
              editedTag.title = `Edytowano${updated.edited_by ? ` przez ${updated.edited_by}` : ''}`;
            }
            closeInlineEdit();
            showToast('Zapisano zmiany w wiadomości na czacie.');
          } catch {
            showToast('Błąd połączenia podczas edycji wiadomości.');
          }
        });
        setTimeout(() => {
          editInput?.focus();
          if (editInput && typeof editInput.setSelectionRange === 'function') {
            editInput.setSelectionRange(editInput.value.length, editInput.value.length);
          }
        }, 10);
        return;
      }

      const delBtn = e.target?.closest?.('[data-vf-chat-delete]');
      if (delBtn) {
        const msgId = Number(delBtn.getAttribute('data-vf-chat-delete') || '0');
        if (!msgId) return;
        const fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('message_id', String(msgId));
        try {
          const res = await fetch(vfUrl('/api/chat/delete'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
          const data = await res.json();
          if (data && data.ok) {
            chatRoot.querySelector(`[data-chat-msg-id="${msgId}"]`)?.remove();
            showToast('Usunięto wiadomość z czatu.');
          } else if (data && data.error) {
            showToast(data.error);
          }
        } catch {}
        return;
      }

      const pinBtn = e.target?.closest?.('[data-vf-chat-pin]');
      if (pinBtn) {
        const msgId = Number(pinBtn.getAttribute('data-vf-chat-pin') || '0');
        if (!msgId) return;
        const fd = new FormData();
        fd.append('_csrf', csrf);
        fd.append('message_id', String(msgId));
        try {
          const res = await fetch(vfUrl('/api/chat/pin'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
          const data = await res.json();
          if (data && data.ok) {
            renderPinnedBar(data.pinned || null, chatPerms.canPin);
            showToast(data.is_pinned ? 'Przypięto wiadomość na czacie.' : 'Odpięto wiadomość.');
          } else if (data && data.error) {
            showToast(data.error);
          }
        } catch {}
        return;
      }
    });

    // Staff-only modal: Zarządzanie blokadami i historią czatu
    const modOpenBtn = chatRoot.querySelector('[data-vf-chat-mod-open]');
    const modModal = chatRoot.querySelector('[data-vf-chat-mod-modal]');
    if (modOpenBtn && modModal) {
      const modFlash = modModal.querySelector('[data-vf-chat-mod-flash]');
      const activeBansBox = modModal.querySelector('[data-vf-chat-active-bans]');
      const historyBox = modModal.querySelector('[data-vf-chat-ban-history]');
      const banForm = modModal.querySelector('[data-vf-chat-ban-form]');
      const banSearchInput = modModal.querySelector('[data-vf-chat-ban-search]');
      const banMemberIdInput = modModal.querySelector('[data-vf-chat-ban-member-id]');
      const banSuggestBox = modModal.querySelector('[data-vf-chat-ban-suggest]');
      const banMinutesEl = modModal.querySelector('[data-vf-chat-ban-minutes]');
      const banReasonEl = modModal.querySelector('[data-vf-chat-ban-reason]');
      const clearHistBtn = modModal.querySelector('[data-vf-chat-clear-history]');
      let banSearchTimer = null;

      const setModFlash = (msg, isError) => {
        if (!modFlash) return;
        if (!msg) {
          modFlash.hidden = true;
          modFlash.textContent = '';
          return;
        }
        modFlash.textContent = msg;
        modFlash.classList.toggle('is-error', Boolean(isError));
        modFlash.hidden = false;
      };

      const loadModerationData = async () => {
        try {
          const res = await fetch(vfUrl('/api/chat/moderation'), { headers: { Accept: 'application/json' } });
          const data = await res.json();
          if (!res.ok || !data.ok) {
            setModFlash(data.error || 'Brak uprawnień do odczytu panelu moderacji.', true);
            return;
          }
          if (activeBansBox) {
            const bans = Array.isArray(data.active_bans) ? data.active_bans : [];
            if (bans.length === 0) {
              activeBansBox.innerHTML = '<div class="vf-muted" style="font-size:0.82rem;">Brak aktywnych blokad na czacie.</div>';
            } else {
              activeBansBox.innerHTML = bans
                .map((b) => `
                  <div class="vf-chat-mod-item">
                    <div>
                      <strong>${esc(b.username)}</strong>
                      <span class="vf-muted" style="font-size:0.75rem;margin-left:6px;">do ${esc(b.until_text)} (${Number(b.remaining_min || 1)} min)</span>
                      ${b.reason ? `<div class="vf-muted" style="font-size:0.76rem;margin-top:2px;">Powód: ${esc(b.reason)}</div>` : ''}
                    </div>
                    ${chatPerms.canUnban ? `<button type="button" class="vf-btn vf-btn-sm vf-btn-secondary" data-vf-chat-unban="${Number(b.id)}">Zdejmij</button>` : ''}
                  </div>`)
                .join('');
            }
          }
          if (historyBox) {
            const logs = Array.isArray(data.history) ? data.history : [];
            if (logs.length === 0) {
              historyBox.innerHTML = '<div class="vf-muted" style="font-size:0.82rem;">Brak wpisów w historii moderacji czatu.</div>';
            } else {
              historyBox.innerHTML = logs
                .map((l) => {
                  const actLabel = l.action === 'unban' ? 'Zdjęto blokadę' : l.action === 'clear' ? 'Wyczyszczono czat' : `Blokada (${Number(l.duration_minutes || 0)} min)`;
                  const actClass = l.action === 'unban' ? 'is-ok' : l.action === 'clear' ? 'is-info' : 'is-ban';
                  return `
                    <div class="vf-chat-mod-item">
                      <div>
                        <span class="vf-chat-mod-badge ${actClass}">${esc(actLabel)}</span>
                        <strong style="margin-left:6px;">${esc(l.target_username)}</strong>
                        <span class="vf-muted" style="font-size:0.74rem;margin-left:6px;">przez ${esc(l.moderator_name)} · ${esc(l.relative_time)}</span>
                        ${l.reason ? `<div class="vf-muted" style="font-size:0.76rem;margin-top:2px;">${esc(l.reason)}</div>` : ''}
                      </div>
                    </div>`;
                })
                .join('');
            }
          }
        } catch {
          setModFlash('Nie udało się pobrać listy blokad i historii.', true);
        }
      };

      const closeModModal = () => {
        vfAnimateHideModal(modModal, '.vf-chat-mod-dialog');
        if (banSuggestBox) banSuggestBox.hidden = true;
      };

      modOpenBtn.addEventListener('click', () => {
        setModFlash('', false);
        vfAnimateShowModal(modModal, '.vf-chat-mod-dialog');
        loadModerationData();
      });
      modModal.querySelectorAll('[data-vf-chat-mod-close]').forEach((btn) => {
        btn.addEventListener('click', closeModModal);
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modModal.hidden) closeModModal();
      });

      if (banSearchInput && banSuggestBox) {
        banSearchInput.addEventListener('input', () => {
          if (banMemberIdInput) banMemberIdInput.value = '';
          const q = banSearchInput.value.trim();
          clearTimeout(banSearchTimer);
          if (q.length < 1) {
            banSuggestBox.hidden = true;
            return;
          }
          banSearchTimer = setTimeout(async () => {
            try {
              const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(q)}&limit=6`), {
                headers: { Accept: 'application/json' },
              });
              const data = await res.json();
              const items = Array.isArray(data.items) ? data.items.filter((m) => Number(m.id) !== viewerId) : [];
              if (!items.length) {
                banSuggestBox.innerHTML = '<div class="vf-muted" style="padding:8px 10px;font-size:0.78rem;">Brak wyników</div>';
                banSuggestBox.hidden = false;
                return;
              }
              banSuggestBox.innerHTML = items
                .map((m) => `<button type="button" class="vf-chat-ban-suggest-opt" data-pick-id="${Number(m.id)}" data-pick-name="${esc(m.username)}"><span>${m.formatted_html || esc(m.username)}</span><span class="vf-muted" style="font-size:0.72rem;">${esc(m.group_name || '')}</span></button>`)
                .join('');
              banSuggestBox.hidden = false;
            } catch {}
          }, 180);
        });

        banSuggestBox.addEventListener('click', (e) => {
          const opt = e.target?.closest?.('[data-pick-id]');
          if (!opt) return;
          if (banMemberIdInput) banMemberIdInput.value = opt.getAttribute('data-pick-id') || '';
          banSearchInput.value = opt.getAttribute('data-pick-name') || '';
          banSuggestBox.hidden = true;
        });
      }

      if (banForm) {
        banForm.addEventListener('submit', async (e) => {
          e.preventDefault();
          const mid = Number(banMemberIdInput?.value || '0');
          if (!mid) {
            setModFlash('Wybierz użytkownika z listy podpowiedzi.', true);
            return;
          }
          const fd = new FormData();
          fd.append('_csrf', csrf);
          fd.append('member_id', String(mid));
          fd.append('minutes', String(banMinutesEl?.value || '30'));
          fd.append('reason', String(banReasonEl?.value || ''));
          try {
            const res = await fetch(vfUrl('/api/chat/ban'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (!res.ok || !data.ok) {
              setModFlash(data.error || 'Nie udało się nałożyć blokady.', true);
              return;
            }
            if (banMemberIdInput) banMemberIdInput.value = '';
            if (banSearchInput) banSearchInput.value = '';
            if (banReasonEl) banReasonEl.value = '';
            setModFlash(data.message || 'Nałożono blokadę czatu.', false);
            loadModerationData();
          } catch {
            setModFlash('Błąd połączenia podczas nakładania blokady.', true);
          }
        });
      }

      if (activeBansBox) {
        activeBansBox.addEventListener('click', async (e) => {
          const unbanBtn = e.target?.closest?.('[data-vf-chat-unban]');
          if (!unbanBtn) return;
          const mid = Number(unbanBtn.getAttribute('data-vf-chat-unban') || '0');
          if (!mid) return;
          const fd = new FormData();
          fd.append('_csrf', csrf);
          fd.append('member_id', String(mid));
          fd.append('minutes', '0');
          try {
            const res = await fetch(vfUrl('/api/chat/ban'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data && data.ok) {
              setModFlash(data.message || 'Zdjęto blokadę czatu.', false);
              loadModerationData();
            }
          } catch {}
        });
      }

      if (clearHistBtn) {
        let confirmClearArmed = false;
        clearHistBtn.addEventListener('click', async () => {
          if (!confirmClearArmed) {
            confirmClearArmed = true;
            clearHistBtn.textContent = 'Kliknij ponownie, aby potwierdzić';
            setTimeout(() => {
              confirmClearArmed = false;
              clearHistBtn.textContent = 'Wyczyść historię czatu';
            }, 4000);
            return;
          }
          confirmClearArmed = false;
          clearHistBtn.textContent = 'Wyczyść historię czatu';
          const fd = new FormData();
          fd.append('_csrf', csrf);
          try {
            const res = await fetch(vfUrl('/api/chat/clear-history'), { method: 'POST', body: fd, headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data && data.ok) {
              setModFlash(data.message || 'Historia czatu została wyczyszczona.', false);
              if (streamEl) {
                streamEl.innerHTML = '<div class="vf-chat-empty" data-vf-chat-empty>Brak wiadomości na czacie. Przywitaj się jako pierwszy!</div>';
              }
              loadModerationData();
            }
          } catch {}
        });
      }
    }

    const chatLbRoot = chatRoot.querySelector('[data-vf-chat-leaderboard]');
    const formatPlChatEntries = (n) => {
      const val = Number(n) || 0;
      const abs = Math.abs(val);
      const mod10 = abs % 10;
      const mod100 = abs % 100;
      if (abs === 1) return '1 wpis';
      if (mod10 >= 2 && mod10 <= 4 && !(mod100 >= 12 && mod100 <= 14)) return `${val} wpisy`;
      return `${val} wpisów`;
    };
    const safeAvatarSrc = (u) => {
      const s = String(u || '').trim();
      return /^(https?:\/\/|\/)/i.test(s) ? s : '';
    };
    const renderChatLeaderboard = (lb) => {
      if (!chatLbRoot || !lb || typeof lb !== 'object') return;
      const totalEl = chatLbRoot.querySelector('[data-vf-chat-lb-total]');
      const top5El = chatLbRoot.querySelector('[data-vf-chat-lb-top5]');
      const viewerEl = chatLbRoot.querySelector('[data-vf-chat-lb-viewer]');
      const monthEl = chatLbRoot.querySelector('[data-vf-chat-lb-month]');
      const kingBodyEl = chatLbRoot.querySelector('[data-vf-chat-lb-king-body]');

      const totalMsgs = Math.max(0, Number(lb.total_messages || 0));
      const monthLabel = String(lb.month_label || '');
      if (totalEl) totalEl.textContent = `Łącznie: ${formatPlChatEntries(totalMsgs)}`;
      if (monthEl && monthLabel) monthEl.textContent = monthLabel;

      const viewerId = lb.viewer && Number(lb.viewer.member_id || 0) > 0 ? Number(lb.viewer.member_id) : 0;

      if (top5El) {
        const list = Array.isArray(lb.top5) ? lb.top5 : [];
        const top5Sig = JSON.stringify([viewerId, totalMsgs, list.map((r) => [r.rank, r.member_id, r.username, r.group_name || '', r.avatar_url || '', r.group_color || '', r.count])]);
        if (top5El._vfLbSig !== top5Sig) {
          top5El._vfLbSig = top5Sig;
          if (list.length === 0) {
            top5El.innerHTML = '<div class="vf-muted vf-chat-lb-empty">Brak jeszcze wpisów w rankingu czatu.</div>';
          } else {
            const leaderCount = Math.max(1, Number(list[0]?.count || 1));
            top5El.innerHTML = list.map((row) => {
              const rank = Number(row.rank || 0);
              const mid = Number(row.member_id || 0);
              const uname = String(row.username || '');
              const gname = String(row.group_name || 'Użytkownik');
              const purl = safeAvatarSrc(row.profile_url) || '#';
              const av = safeAvatarSrc(row.avatar_url);
              const cnt = Number(row.count || 0);
              const isMe = viewerId > 0 && mid === viewerId;
              const init = vfAvatarInitial(uname);
              const bgCol = vfAvatarColor(row.group_color, uname);
              const barPct = Math.max(8, Math.min(100, Math.round((cnt / leaderCount) * 100)));
              const sharePct = totalMsgs > 0 ? Math.max(1, Math.round((cnt / totalMsgs) * 100)) : 0;
              const rankCls = rank === 1 ? ' is-gold' : rank === 2 ? ' is-silver' : rank === 3 ? ' is-bronze' : '';
              const rankInner = rank === 1
                ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>'
                : rank === 2
                  ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg>'
                  : rank === 3
                    ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>'
                    : `#${rank}`;
              const avHtml = `<span class="vf-avatar vf-chat-lb-avatar" style="${vfAvatarBgStyle(av, row.group_color, uname)}">${
                av
                  ? `<img src="${esc(av)}" alt="" loading="lazy" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(bgCol)}">`
                  : esc(init)
              }</span>`;
              return `
                <a href="${esc(purl)}" class="vf-chat-lb-item${isMe ? ' is-me' : ''}${rank === 1 ? ' is-leader' : ''}" data-vf-hover-member="${mid}" title="Miejsce #${rank} — ${esc(uname)} (${esc(formatPlChatEntries(cnt))})">
                  <span class="vf-chat-lb-rank${rankCls}" aria-label="Pozycja #${rank}">${rankInner}</span>
                  ${avHtml}
                  <span class="vf-chat-lb-card-info">
                    <span class="vf-chat-lb-name-row">
                      <span class="vf-chat-lb-name">${row.formatted_html || esc(uname)}</span>
                      ${isMe ? '<span class="vf-chat-lb-you">Ty</span>' : ''}
                      <span class="vf-chat-lb-group">${esc(gname)}</span>
                    </span>
                    <span class="vf-chat-lb-bar" aria-hidden="true">
                      <span class="vf-chat-lb-bar-fill${rankCls}" style="width:${barPct}%;"></span>
                    </span>
                  </span>
                  <span class="vf-chat-lb-metrics">
                    <strong class="vf-chat-lb-count">${esc(formatPlChatEntries(cnt))}</strong>
                    ${sharePct > 0 ? `<span class="vf-chat-lb-share">${sharePct}% czatu</span>` : ''}
                  </span>
                </a>`;
            }).join('');
          }
        }
      }

      if (viewerEl) {
        const v = lb.viewer && typeof lb.viewer === 'object' ? lb.viewer : null;
        const viewerSig = v
          ? JSON.stringify([v.member_id, v.username, v.avatar_url || '', v.group_color || '', v.rank, v.count, v.monthly_count, v.needed_for_top5])
          : 'none';
        if (viewerEl._vfLbSig !== viewerSig) {
          viewerEl._vfLbSig = viewerSig;
          if (!v) {
            viewerEl.hidden = true;
            viewerEl.innerHTML = '';
          } else {
            viewerEl.hidden = false;
            const vMid = Number(v.member_id || 0);
            const vName = String(v.username || '');
            const vUrl = safeAvatarSrc(v.profile_url) || '#';
            const vAv = safeAvatarSrc(v.avatar_url);
            const vRankNum = v.rank != null ? Number(v.rank) : null;
            const vRank = vRankNum != null ? `#${vRankNum}` : 'Poza rankingiem';
            const vCount = Number(v.count || 0);
            const vMonth = Number(v.monthly_count || 0);
            const vNeed = Number(v.needed_for_top5 || 0);
            const vInTop5 = vRankNum != null && vRankNum <= 5;
            const vInit = vfAvatarInitial(vName);
            const vBg = vfAvatarColor(v.group_color, vName);
            const avHtml = `<span class="vf-avatar vf-chat-lb-me-avatar" style="${vfAvatarBgStyle(vAv, v.group_color, vName)}">${
              vAv
                ? `<img src="${esc(vAv)}" alt="" loading="lazy" data-vf-initials="${esc(vInit)}" data-vf-avatar-color="${esc(vBg)}">`
                : esc(vInit)
            }</span>`;
            const statusBadgeHtml = vInTop5
              ? '<span class="vf-chat-lb-me-badge is-top5">Top 5</span>'
              : (vNeed > 0 ? `<span class="vf-chat-lb-me-badge is-need">Do Top 5: +${vNeed}</span>` : '');
            viewerEl.innerHTML = `
              <div class="vf-chat-lb-me-left">
                ${avHtml}
                <a href="${esc(vUrl)}" class="vf-chat-lb-me-name" data-vf-hover-member="${vMid}">${v.formatted_html || esc(vName)}</a>
                <span class="vf-chat-lb-me-rank">${esc(vRank)}</span>
                ${statusBadgeHtml}
              </div>
              <div class="vf-chat-lb-me-metrics">
                <div class="vf-chat-lb-me-metric">
                  <span>Łącznie</span>
                  <strong>${esc(formatPlChatEntries(vCount))}</strong>
                </div>
                <div class="vf-chat-lb-me-metric">
                  <span>Ten miesiąc</span>
                  <strong>${esc(formatPlChatEntries(vMonth))}</strong>
                </div>
              </div>`;
          }
        }
      }

      if (kingBodyEl) {
        const k = lb.monthly_king && typeof lb.monthly_king === 'object' ? lb.monthly_king : null;
        const newKingId = k ? Number(k.member_id || 0) : 0;
        chatRoot.setAttribute('data-monthly-king-id', String(newKingId));
        chatRoot.querySelectorAll('.vf-chat-msg[data-chat-member-id]').forEach((msgEl) => {
          const mid = Number(msgEl.getAttribute('data-chat-member-id') || '0');
          const wrap = msgEl.querySelector('.vf-chat-avatar-wrap');
          if (!wrap) return;
          const shouldBeKing = newKingId > 0 && mid === newKingId;
          wrap.classList.toggle('is-chat-king', shouldBeKing);
          if (shouldBeKing) {
            wrap.setAttribute('title', monthLabel ? `Król czatu miesiąca (${monthLabel})` : 'Król czatu miesiąca');
            if (!wrap.querySelector('.vf-chat-king-crown')) {
              const badge = document.createElement('span');
              badge.className = 'vf-chat-king-crown';
              badge.setAttribute('aria-label', 'Król czatu miesiąca');
              badge.innerHTML = '<svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5z"/></svg>';
              wrap.appendChild(badge);
            }
          } else {
            wrap.removeAttribute('title');
            const existingCrown = wrap.querySelector('.vf-chat-king-crown');
            if (existingCrown) existingCrown.remove();
          }
        });
        const kingSig = k
          ? JSON.stringify([k.member_id, k.username, k.group_name || '', k.avatar_url || '', k.group_color || '', k.count, totalMsgs, monthLabel])
          : `none:${monthLabel}`;
        if (kingBodyEl._vfLbSig !== kingSig) {
          kingBodyEl._vfLbSig = kingSig;
          if (!k) {
            kingBodyEl.innerHTML = '<div class="vf-chat-lb-king-empty"><div class="vf-muted">Brak wpisów w tym miesiącu — napisz pierwszą wiadomość, aby zdobyć koronę!</div></div>';
          } else {
            const kMid = Number(k.member_id || 0);
            const kName = String(k.username || '');
            const kGroup = String(k.group_name || 'Użytkownik');
            const kUrl = safeAvatarSrc(k.profile_url) || '#';
            const kAv = safeAvatarSrc(k.avatar_url);
            const kCnt = Number(k.count || 0);
            const kShare = totalMsgs > 0 ? Math.max(1, Math.round((kCnt / totalMsgs) * 100)) : 0;
            const kInit = vfAvatarInitial(kName);
            const kBg = vfAvatarColor(k.group_color, kName);
            const avHtml = `<span class="vf-avatar vf-chat-lb-king-avatar" style="${vfAvatarBgStyle(kAv, k.group_color, kName)}">${
              kAv
                ? `<img src="${esc(kAv)}" alt="" loading="lazy" data-vf-initials="${esc(kInit)}" data-vf-avatar-color="${esc(kBg)}">`
                : esc(kInit)
            }</span>`;
            kingBodyEl.innerHTML = `
              <a href="${esc(kUrl)}" class="vf-chat-lb-king-user" data-vf-hover-member="${kMid}">
                <span class="vf-chat-lb-king-av-wrap">
                  ${avHtml}
                  <span class="vf-chat-lb-king-crown" aria-hidden="true">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5z"/></svg>
                  </span>
                </span>
                <div class="vf-chat-lb-king-info">
                  <div class="vf-chat-lb-king-name">${k.formatted_html || esc(kName)}</div>
                  <div class="vf-chat-lb-king-role">${esc(kGroup)}</div>
                </div>
              </a>
              <div class="vf-chat-lb-king-score-box">
                <div class="vf-chat-lb-king-score-val">
                  <strong>${esc(formatPlChatEntries(kCnt))}</strong>
                  <span>w tym miesiącu</span>
                </div>
                ${kShare > 0 ? `<span class="vf-chat-lb-king-share">${kShare}% aktywności</span>` : ''}
              </div>
              <div class="vf-chat-lb-king-note">Korona przy awatarze na czacie odświeża się automatycznie co miesiąc.</div>`;
          }
        }
      }
    };

    let chatPolling = false;
    async function pollChatLive(force) {
      if (chatPolling || (!force && document.visibilityState === 'hidden')) return;
      chatPolling = true;
      try {
        const res = await fetch(vfUrl('/api/chat/live?after_id=0'), { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.ok || !data.enabled) return;
        if (Array.isArray(data.reaction_defs)) syncReactionDefs(data.reaction_defs);
        if (data.chat_perms && typeof data.chat_perms === 'object') {
          chatPerms.canUse = Boolean(data.chat_perms.can_use);
          chatPerms.canEditOwn = Boolean(data.chat_perms.can_edit_own);
          chatPerms.canEditAny = Boolean(data.chat_perms.can_edit_any);
          chatPerms.canDeleteOwn = Boolean(data.chat_perms.can_delete_own);
          chatPerms.canDeleteAny = Boolean(data.chat_perms.can_delete_any);
          chatPerms.canBan = Boolean(data.chat_perms.can_ban);
          chatPerms.canUnban = Boolean(data.chat_perms.can_unban);
          chatPerms.canPin = Boolean(data.chat_perms.can_pin);
          chatPerms.canClear = Boolean(data.chat_perms.can_clear);
        }
        renderPinnedBar(data.pinned || null, chatPerms.canPin);
        renderTypingUsers(data.typing_users || []);
        if (Array.isArray(data.online_users)) renderChatOnlineUsers(data.online_users, data.online_count);
        if (data.leaderboard) renderChatLeaderboard(data.leaderboard);
        if (Array.isArray(data.messages)) {
          renderChatMessages(data.messages);
        }
      } catch {
      } finally {
        chatPolling = false;
      }
    }

    setInterval(() => {
      if (document.visibilityState === 'visible') pollChatLive(false);
    }, 3000);
    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') pollChatLive(false);
    });
  }

  // Filtry kategorii na stronie /notifications
  const notifFilterBar = document.querySelector('[data-vf-notif-filters]');
  const notifPageList = document.querySelector('[data-vf-notif-page-list]');
  if (notifFilterBar && notifPageList) {
    const buttons = notifFilterBar.querySelectorAll('[data-vf-notif-filter]');
    const rows = notifPageList.querySelectorAll('[data-notif-group]');
    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-vf-notif-filter') || 'all';
        buttons.forEach((b) => b.classList.toggle('is-active', b === btn));
        rows.forEach((r) => {
          const grp = r.getAttribute('data-notif-group') || 'other';
          r.style.display = key === 'all' || grp === key ? '' : 'none';
        });
      });
    });
  }

  // Selektor Emoji (180+ z kategoriami i wyszukiwarką) + Własne Emoji w Wiadomościach Prywatnych (PW)
  document.querySelectorAll('[data-vf-pm-emoji-wrap]').forEach((wrap) => {
    const btn = wrap.querySelector('[data-vf-pm-emoji-btn]');
    const pop = wrap.querySelector('[data-vf-pm-emoji-pop]');
    const target = wrap.querySelector('[data-vf-pm-emoji-target]');
    if (!btn || !pop || !target) return;

    const insertIntoPm = (text) => {
      const insertText = text + ' ';
      const start = typeof target.selectionStart === 'number' ? target.selectionStart : target.value.length;
      const end = typeof target.selectionEnd === 'number' ? target.selectionEnd : target.value.length;
      target.value = target.value.slice(0, start) + insertText + target.value.slice(end);
      target.focus();
      if (typeof target.setSelectionRange === 'function') {
        target.setSelectionRange(start + insertText.length, start + insertText.length);
      }
      pop.hidden = true;
    };

    let pmMounted = false;
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      if (!pmMounted) {
        pmMounted = true;
        vfMountEmojiPanel(pop, {
          onPickUnicode: (em) => insertIntoPm(em),
          onPickCustom: (ce) => insertIntoPm(`:${ce.code}:`),
        });
      }
      pop.hidden = !pop.hidden;
      if (!pop.hidden) {
        pop.style.transform = '';
        requestAnimationFrame(() => {
          const vw = document.documentElement.clientWidth || window.innerWidth;
          const r = pop.getBoundingClientRect();
          let dx = 0;
          if (r.right > vw - 8) dx -= r.right - (vw - 8);
          if (r.left + dx < 8) dx += 8 - (r.left + dx);
          if (Math.abs(dx) > 0.5) pop.style.transform = `translateX(${Math.round(dx)}px)`;
        });
      }
    });
    document.addEventListener('click', (e) => {
      if (!pop.hidden && !pop.contains(e.target) && e.target !== btn) {
        pop.hidden = true;
      }
    });
  });

  // Odbieranie nagród w Wyzwaniach Codziennych (AJAX + animacja reward-burst + aktualizacja pasków postępu)
  document.querySelectorAll('form[data-vf-claim-challenge]').forEach((form) => {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const btn = form.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          headers: { Accept: 'application/json' },
          body: new FormData(form),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
          showToast(data?.error || 'Nie udało się odebrać nagrody.');
          if (btn) btn.disabled = false;
          return;
        }
        const card = form.closest('[data-vf-challenge-card]');
        if (card) {
          card.classList.remove('is-ready');
          card.classList.add('is-claimed', 'vf-reward-burst');
          const bar = card.querySelector('.vf-challenge-prog-track > span');
          if (bar) bar.style.width = '100%';
          const target = Number(card.getAttribute('data-vf-challenge-target') || '1');
          const progTxt = card.querySelector('[data-vf-challenge-prog-text]');
          if (progTxt) progTxt.textContent = `${target}/${target}`;
        }
        const doneEl = document.createElement('span');
        doneEl.className = 'vf-challenge-done';
        doneEl.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg><span>Odebrano</span>';
        form.replaceWith(doneEl);

        const donePill = document.querySelector('[data-vf-challenges-done-pill]');
        if (donePill) {
          const total = Number(donePill.getAttribute('data-vf-challenges-total') || '0');
          const claimedCnt = document.querySelectorAll('[data-vf-challenge-card].is-claimed').length;
          if (total > 0) donePill.textContent = `${claimedCnt}/${total} dziś`;
        }
        if (typeof data.completed_today === 'number' && typeof data.community_goal === 'number') {
          const goalTxt = document.querySelector('[data-vf-challenges-goal-text]');
          const participants = Number(data.participants || 0);
          if (goalTxt) {
            goalTxt.innerHTML = `Cel społeczności: <strong>${data.completed_today}/${data.community_goal}</strong> (${participants} graczy)`;
          }
          const goalFill = document.querySelector('[data-vf-challenges-goal-fill]');
          if (goalFill) {
            const pct = typeof data.community_percent === 'number'
              ? data.community_percent
              : Math.min(100, Math.round((data.completed_today / Math.max(1, data.community_goal)) * 100));
            goalFill.style.width = `${pct}%`;
          }
        }
        if (typeof data.streak === 'number') {
          document.querySelectorAll('[data-vf-user-streak]').forEach((el) => {
            el.textContent = String(data.streak);
          });
        }
        const pts = Number(data.reward_points ?? data.reward ?? 0);
        showToast(`Odebrano +${pts} pkt reputacji! Seria: ${Number(data.streak || 1)} dni`);
      } catch {
        form.submit();
      }
    });
  });

  // Uniwersalny Mention-style MemberPicker (ModCP ostrzeżenia, ACP nagrody, PW odbiorca itp.)
  const memberPickerCache = new Map();
  document.querySelectorAll('[data-vf-member-picker]').forEach((picker) => {
    const hiddenEl = picker.querySelector('[data-vf-mp-hidden]');
    const inputEl = picker.querySelector('[data-vf-mp-input]');
    const clearBtn = picker.querySelector('[data-vf-mp-clear]');
    const selectedBox = picker.querySelector('[data-vf-mp-selected]');
    const menuEl = picker.querySelector('[data-vf-mp-menu]');
    if (!hiddenEl || !inputEl || !menuEl) return;

    const includeBanned = picker.getAttribute('data-include-banned') === '1';
    const showWarnings = picker.getAttribute('data-show-warnings') === '1';
    const showStats = picker.getAttribute('data-show-stats') === '1';
    const excludeId = Number(picker.getAttribute('data-exclude-id') || '0');
    const valueMode = picker.getAttribute('data-value-mode') || 'id';
    const hasTextFallback = Boolean(inputEl.getAttribute('name'));

    let items = [];
    let activeIdx = 0;
    let isOpen = false;
    let timer = null;
    let abortCtrl = null;

    const closeMenu = () => {
      isOpen = false;
      menuEl.hidden = true;
      inputEl.setAttribute('aria-expanded', 'false');
    };

    const renderSelectedBadge = (labelHtml, groupText) => {
      if (!selectedBox) return;
      if (!hiddenEl.value) {
        selectedBox.hidden = true;
        selectedBox.innerHTML = '';
        return;
      }
      selectedBox.innerHTML = `<span class="vf-mp-selected-check" aria-hidden="true">✓</span><span>Wybrano: </span>${labelHtml}${groupText ? `<span class="vf-muted">· ${esc(groupText)}</span>` : ''}`;
      selectedBox.hidden = false;
    };

    if (hiddenEl.value && inputEl.value) {
      renderSelectedBadge(`<strong>${esc(inputEl.value)}</strong>`, '');
    }

    const selectMember = (m) => {
      if (!m) return;
      const uname = String(m.username || '');
      hiddenEl.value = valueMode === 'username' ? uname : String(m.id || '');
      inputEl.value = uname;
      if (clearBtn) clearBtn.hidden = false;
      const nameHtml = m.formatted_html || formatUsernameHtml(uname, m.group_color, m.group_prefix, m.group_suffix, m.group_name);
      renderSelectedBadge(nameHtml, m.group_name || '');
      closeMenu();
    };

    const clearSelection = () => {
      hiddenEl.value = '';
      inputEl.value = '';
      if (clearBtn) clearBtn.hidden = true;
      renderSelectedBadge('', '');
      inputEl.focus();
      fetchCandidates('');
    };

    const syncHighlight = () => {
      menuEl.querySelectorAll('[data-vf-mp-idx]').forEach((el) => {
        const sel = Number(el.getAttribute('data-vf-mp-idx')) === activeIdx;
        el.classList.toggle('is-active', sel);
        if (sel) el.scrollIntoView({ block: 'nearest' });
      });
    };

    const renderList = (list, loading) => {
      if (loading) {
        menuEl.innerHTML = '<div class="vf-mp-empty">Wyszukuję użytkowników…</div>';
        menuEl.hidden = false;
        isOpen = true;
        inputEl.setAttribute('aria-expanded', 'true');
        return;
      }
      items = excludeId > 0 ? list.filter((m) => Number(m.id || 0) !== excludeId) : list;
      activeIdx = 0;
      if (items.length === 0) {
        menuEl.innerHTML = '<div class="vf-mp-empty">Nie znaleziono pasujących użytkowników.</div>';
        menuEl.hidden = false;
        isOpen = true;
        inputEl.setAttribute('aria-expanded', 'true');
        return;
      }
      menuEl.innerHTML = items
        .map((m, idx) => {
          const uname = String(m.username || 'Użytkownik');
          const init = vfAvatarInitial(uname);
          const avColor = vfAvatarColor(m.group_color, uname);
          const avHtml = m.avatar_url
            ? `<img src="${esc(m.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" data-vf-avatar-color="${esc(avColor)}" loading="lazy">`
            : esc(init);
          const nameHtml = m.formatted_html || formatUsernameHtml(uname, m.group_color, m.group_prefix, m.group_suffix, m.group_name);
          let metaHtml = '';
          if (showWarnings) {
            const pts = Number(m.warning_points || 0);
            metaHtml += `<span class="vf-mp-badge${pts > 0 ? ' is-warn' : ''}">${pts} pkt ostrz.</span>`;
            if (m.is_banned) metaHtml += '<span class="vf-mp-badge is-danger">Zbanowany</span>';
          } else if (showStats) {
            metaHtml += `<span class="vf-mp-badge">${Number(m.posts_count || 0)} postów · ${Number(m.reputation_points || 0)} rep.</span>`;
          } else {
            metaHtml += `<span class="vf-mp-item-meta">@${esc(uname)}</span>`;
          }
          return `
            <button type="button" class="vf-mp-item${idx === 0 ? ' is-active' : ''}" role="option" data-vf-mp-idx="${idx}">
              <span class="vf-mp-item-left">
                <span class="vf-mp-avatar"${m.avatar_url ? '' : ` style="${vfAvatarBgStyle(m.avatar_url, m.group_color, uname)}"`}>${avHtml}${m.is_online ? '<span class="vf-mp-online-dot" title="Online"></span>' : ''}</span>
                <span class="vf-mp-item-info">
                  <span>${nameHtml}</span>
                  <span class="vf-mp-item-sub">${esc(m.group_name || 'Użytkownik')}</span>
                </span>
              </span>
              <span class="vf-mp-item-meta">${metaHtml}</span>
            </button>`;
        })
        .join('');
      menuEl.hidden = false;
      isOpen = true;
      inputEl.setAttribute('aria-expanded', 'true');
    };

    const fetchCandidates = (query) => {
      const q = String(query || '').trim();
      const cacheKey = `${includeBanned ? '1' : '0'}:${q.toLowerCase()}`;
      if (memberPickerCache.has(cacheKey)) {
        renderList(memberPickerCache.get(cacheKey), false);
        return;
      }
      clearTimeout(timer);
      renderList([], true);
      timer = setTimeout(async () => {
        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();
        try {
          const url = `/api/members/search?q=${encodeURIComponent(q)}${includeBanned ? '&include_banned=1' : ''}`;
          const res = await fetch(vfUrl(url), {
            headers: { Accept: 'application/json' },
            signal: abortCtrl.signal,
          });
          if (!res.ok) return;
          const data = await res.json();
          const list = Array.isArray(data.items) ? data.items : [];
          memberPickerCache.set(cacheKey, list);
          renderList(list, false);
        } catch (err) {
          if (err?.name !== 'AbortError') closeMenu();
        }
      }, 130);
    };

    inputEl.addEventListener('focus', () => {
      if (!hiddenEl.value || inputEl.value.trim() === '') {
        fetchCandidates(inputEl.value);
      }
    });
    inputEl.addEventListener('input', () => {
      hiddenEl.value = '';
      if (clearBtn) clearBtn.hidden = inputEl.value.trim() === '';
      renderSelectedBadge('', '');
      fetchCandidates(inputEl.value);
    });
    inputEl.addEventListener('keydown', (e) => {
      if (!isOpen) return;
      if (e.key === 'ArrowDown' && items.length > 0) {
        e.preventDefault();
        activeIdx = (activeIdx + 1) % items.length;
        syncHighlight();
      } else if (e.key === 'ArrowUp' && items.length > 0) {
        e.preventDefault();
        activeIdx = (activeIdx - 1 + items.length) % items.length;
        syncHighlight();
      } else if (e.key === 'Enter' && items.length > 0) {
        e.preventDefault();
        selectMember(items[activeIdx] || items[0]);
      } else if (e.key === 'Escape') {
        e.preventDefault();
        closeMenu();
      }
    });
    menuEl.addEventListener('mousedown', (e) => {
      const opt = e.target?.closest?.('[data-vf-mp-idx]');
      if (!opt) return;
      e.preventDefault();
      const idx = Number(opt.getAttribute('data-vf-mp-idx') || '0');
      if (items[idx]) selectMember(items[idx]);
    });
    clearBtn?.addEventListener('click', clearSelection);
    document.addEventListener('click', (e) => {
      if (isOpen && !picker.contains(e.target)) closeMenu();
    });

    const parentForm = picker.closest('form');
    if (parentForm && hiddenEl.hasAttribute('required') && !hasTextFallback) {
      parentForm.addEventListener('submit', (e) => {
        if (!hiddenEl.value) {
          e.preventDefault();
          inputEl.focus();
          fetchCandidates(inputEl.value);
          showToast('Wybierz użytkownika z listy podpowiedzi.');
        }
      });
    }
  });

  // Modal skrótów klawiszowych (?) oraz szybkie klawisze nawigacyjne (T, C, R, ?)
  const shortcutsModal = document.querySelector('[data-vf-shortcuts-modal]');
  const openShortcutsModal = () => {
    if (!shortcutsModal) return;
    vfAnimateShowModal(shortcutsModal);
  };
  const closeShortcutsModal = () => {
    if (!shortcutsModal) return;
    vfAnimateHideModal(shortcutsModal);
  };
  document.addEventListener('click', (e) => {
    if (e.target?.closest?.('[data-vf-shortcuts-open]')) {
      e.preventDefault();
      openShortcutsModal();
      return;
    }
    if (e.target?.closest?.('[data-vf-shortcuts-close]') || (shortcutsModal && e.target === shortcutsModal)) {
      closeShortcutsModal();
    }
  });

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && shortcutsModal && !shortcutsModal.hidden) {
      closeShortcutsModal();
      return;
    }
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    const tag = (e.target?.tagName || '').toUpperCase();
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || e.target?.isContentEditable) return;

    if (e.key === '?') {
      e.preventDefault();
      if (shortcutsModal) {
        shortcutsModal.hidden ? openShortcutsModal() : closeShortcutsModal();
      }
      return;
    }

    const lower = e.key.toLowerCase();
    if (lower === 't') {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    } else if (lower === 'c') {
      const chatSection = document.getElementById('vf-community-chat');
      if (chatSection) {
        e.preventDefault();
        chatSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const chatIn = chatSection.querySelector('[data-vf-chat-input]');
        if (chatIn) setTimeout(() => chatIn.focus(), 220);
      }
    } else if (lower === 'r') {
      const replyBox = document.getElementById('reply-box');
      if (replyBox) {
        e.preventDefault();
        replyBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const edSurf = replyBox.querySelector('.vf-editor-surface, textarea[data-vf-reply-editor]');
        if (edSurf && typeof edSurf.focus === 'function') setTimeout(() => edSurf.focus(), 220);
      }
    }
  });

  // ACP Kreator nowej grupy — podgląd na żywo koloru, nazwy oraz Prefix/Suffix HTML
  document.querySelectorAll('[data-vf-group-creator]').forEach((creator) => {
    const nameIn = creator.querySelector('[data-vf-gc-name]');
    const hexIn = creator.querySelector('[data-vf-gc-color-hex]');
    const pickerIn = creator.querySelector('[data-vf-gc-color-picker]');
    const prefixIn = creator.querySelector('[data-vf-gc-prefix]');
    const suffixIn = creator.querySelector('[data-vf-gc-suffix]');
    const previewName = creator.querySelector('[data-vf-gc-preview-name]');
    const previewPill = creator.querySelector('[data-vf-gc-preview-pill]');
    const previewLabel = creator.querySelector('[data-vf-gc-preview-label]');

    const renderSafeAffixText = (el, prefixVal, suffixVal, fallbackHex, sample) => {
      if (!el) return;
      el.style.color = '';
      el.style.fontWeight = '';
      el.style.fontStyle = '';
      el.innerHTML = formatUsernameHtml(sample, fallbackHex, prefixVal, suffixVal, '');
    };

    const syncPreview = () => {
      const rawHex = (hexIn?.value || pickerIn?.value || '#0f766e').trim();
      const hex = /^#[0-9a-fA-F]{6}$/.test(rawHex) ? rawHex : '#0f766e';
      renderSafeAffixText(previewName, prefixIn?.value || '', suffixIn?.value || '', hex, 'PrzykładowyNick');
      if (previewPill) previewPill.style.setProperty('--vf-group-color', hex);
    };

    const applyColor = (rawHex) => {
      const hex = /^#[0-9a-fA-F]{6}$/.test(rawHex) ? rawHex : '#0f766e';
      if (hexIn && hexIn.value !== hex) hexIn.value = hex;
      if (pickerIn && pickerIn.value.toLowerCase() !== hex.toLowerCase()) pickerIn.value = hex;
      syncPreview();
    };

    const syncName = () => {
      if (!previewLabel || !nameIn) return;
      previewLabel.textContent = nameIn.value.trim() || 'Nowa grupa';
    };

    nameIn?.addEventListener('input', syncName);
    prefixIn?.addEventListener('input', syncPreview);
    suffixIn?.addEventListener('input', syncPreview);
    pickerIn?.addEventListener('input', () => applyColor(pickerIn.value));
    hexIn?.addEventListener('input', () => {
      if (/^#[0-9a-fA-F]{6}$/.test(hexIn.value.trim())) {
        applyColor(hexIn.value.trim());
      }
    });
    creator.querySelectorAll('[data-vf-gc-swatch]').forEach((sw) => {
      sw.addEventListener('click', () => {
        const col = sw.getAttribute('data-vf-gc-swatch') || '#0f766e';
        applyColor(col);
      });
    });
  });

  // ACP Edytor Prefix HTML / Suffix HTML — pełny bezpieczny podgląd HTML/CSS (w tym Font Awesome + tła url())
  const sanitizeAffixForPreview = (rawHtml) => sanitizeAffixDom(rawHtml);

  document.querySelectorAll('[data-vf-affix-editor]').forEach((box) => {
    const form = box.closest('form');
    const prefixIn = box.querySelector('[data-vf-affix-prefix]');
    const suffixIn = box.querySelector('[data-vf-affix-suffix]');
    const previewEl = box.querySelector('[data-vf-affix-preview]');
    const colorIn = form ? form.querySelector('input[name="color_hex"]') : null;
    const nameIn = form ? form.querySelector('input[name="name"]') : null;

    const getHex = () => {
      const raw = (colorIn?.value || '').trim();
      return /^#[0-9a-fA-F]{6}$/.test(raw) ? raw : '#2563eb';
    };

    const syncAffixPreview = () => {
      if (!previewEl) return;
      const pVal = String(prefixIn?.value || '').trim();
      const sVal = String(suffixIn?.value || '').trim();
      const col = getHex();
      previewEl.innerHTML = formatUsernameHtml('PrzykładowyNick', col, pVal, sVal, nameIn?.value || '');
    };

    prefixIn?.addEventListener('input', syncAffixPreview);
    suffixIn?.addEventListener('input', syncAffixPreview);
    colorIn?.addEventListener('input', syncAffixPreview);
    syncAffixPreview();

    box.querySelectorAll('[data-vf-affix-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const mode = btn.getAttribute('data-vf-affix-preset');
        const hex = getHex();
        const tagName = (nameIn?.value || 'RANGA').trim().slice(0, 8).toUpperCase() || 'RANGA';
        if (mode === 'bold') {
          if (prefixIn) prefixIn.value = `<span style="color:${hex};font-weight:700">`;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'tag') {
          if (prefixIn) prefixIn.value = `<span style="color:${hex};font-weight:700">[${tagName}] `;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'star') {
          if (prefixIn) prefixIn.value = `<span style="color:${hex};font-weight:700">★ `;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'fa') {
          if (prefixIn) prefixIn.value = `<span style="color:${hex};font-weight:700"><i class="fa-solid fa-crown" style="margin-right:4px"></i>`;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'bg') {
          if (prefixIn) prefixIn.value = `<span style="color:#ffffff;font-weight:700;background:${hex};padding:2px 7px;border-radius:6px;display:inline-flex;align-items:center;gap:4px"><i class="fa-solid fa-shield-halved"></i>`;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'glow') {
          if (prefixIn) prefixIn.value = `<span style="color:${hex};font-weight:800;text-shadow:0 0 10px ${hex}99,0 0 2px ${hex}">`;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'gradient') {
          if (prefixIn) prefixIn.value = `<span style="font-weight:800;background:linear-gradient(90deg,${hex},#8b5cf6,#ec4899);-webkit-background-clip:text;-webkit-text-fill-color:transparent">`;
          if (suffixIn) suffixIn.value = '</span>';
        } else if (mode === 'clear') {
          if (prefixIn) prefixIn.value = '';
          if (suffixIn) suffixIn.value = '';
        }
        syncAffixPreview();
      });
    });
  });

  // ACP: Szybkie presety stylu (1 kliknięcie w Studio Wyglądu)
  const customizeForm = document.querySelector('[data-vf-customize-form]');
  if (customizeForm) {
    const presetBtns = Array.from(customizeForm.querySelectorAll('[data-vf-theme-preset]'));
    presetBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const setSelect = (name, val) => {
          const el = customizeForm.querySelector(`[name="${name}"]`);
          if (el && val) el.value = val;
        };
        setSelect('accent_color', btn.getAttribute('data-accent'));
        setSelect('card_radius', btn.getAttribute('data-radius'));
        setSelect('forum_layout', btn.getAttribute('data-layout'));
        setSelect('sidebar_position', btn.getAttribute('data-sidebar'));
        setSelect('hero_style', btn.getAttribute('data-hero'));
        presetBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        showToast('Zastosowano preset — kliknij „Zapisz wygląd i moduły”, aby zatwierdzić.');
      });
    });

    // Live podgląd opcjonalnych modyfikacji wyglądu w Studio Wyglądu
    customizeForm.querySelectorAll('[data-vf-live-attr]').forEach((sel) => {
      sel.addEventListener('change', () => {
        const attr = sel.getAttribute('data-vf-live-attr');
        const defVal = sel.getAttribute('data-vf-live-default') || 'default';
        const val = String(sel.value || '');
        if (!attr) return;
        if (!val || val === defVal) {
          document.documentElement.removeAttribute(attr);
        } else {
          document.documentElement.setAttribute(attr, val);
        }
      });
    });

    const customAccentToggle = customizeForm.querySelector('[data-vf-custom-accent-toggle]');
    const customAccentPicker = customizeForm.querySelector('[data-vf-custom-accent-picker]');
    const customAccentHexLabel = customizeForm.querySelector('[data-vf-custom-accent-hex]');
    if (customAccentPicker) {
      customAccentPicker.addEventListener('input', () => {
        const hex = String(customAccentPicker.value || '#2563eb').toUpperCase();
        if (customAccentHexLabel) customAccentHexLabel.textContent = hex;
        if (customAccentToggle && !customAccentToggle.checked) {
          customAccentToggle.checked = true;
        }
      });
    }
  }

  // Panel Dotacji — PayPal Orders v2 Checkout (AJAX create + bezpieczne przekierowanie)
  const paypalForm = document.querySelector('[data-vf-paypal-form]');
  if (paypalForm) {
    const endpoint = paypalForm.getAttribute('data-endpoint') || '/api/donations/paypal/create';
    const currency = paypalForm.getAttribute('data-currency') || 'PLN';
    const minAmount = Math.max(1, parseFloat(paypalForm.getAttribute('data-min-amount') || '5') || 5);
    const amountHidden = paypalForm.querySelector('[data-vf-paypal-amount-input]');
    const customInput = paypalForm.querySelector('[data-vf-paypal-custom]');
    const presetButtons = Array.from(paypalForm.querySelectorAll('[data-vf-paypal-preset]'));
    const submitBtn = paypalForm.querySelector('[data-vf-paypal-submit]');
    const btnLabel = paypalForm.querySelector('[data-vf-paypal-btn-label]');
    const errBox = paypalForm.querySelector('[data-vf-paypal-error]');

    const fmtAmt = (val) => {
      const n = Number(val);
      if (!Number.isFinite(n)) return '0';
      return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/\.?0+$/, '');
    };

    const showErr = (msg) => {
      if (!errBox) return;
      if (!msg) {
        errBox.textContent = '';
        errBox.hidden = true;
      } else {
        errBox.textContent = msg;
        errBox.hidden = false;
      }
    };

    const repBadgeEl = paypalForm.querySelector('[data-vf-don-rep-badge]');
    const tierChipEls = Array.from(paypalForm.querySelectorAll('[data-vf-don-tier-chip]'));
    const repFallback = Math.max(0, parseInt(paypalForm.getAttribute('data-rep-fallback') || '15', 10) || 0);
    let repTiers = [];
    try {
      const parsedTiers = JSON.parse(paypalForm.getAttribute('data-rep-tiers') || '[]');
      if (Array.isArray(parsedTiers)) {
        repTiers = parsedTiers
          .map((t) => ({ min: parseFloat(String(t.min_amount ?? 0)), rep: parseInt(String(t.rep ?? 0), 10) || 0 }))
          .filter((t) => Number.isFinite(t.min) && t.min > 0)
          .sort((a, b) => a.min - b.min);
      }
    } catch {}

    const syncDonationRepUi = (amtNum) => {
      if (!Number.isFinite(amtNum) || amtNum <= 0) return;
      let awarded = repFallback;
      let activeIdx = -1;
      if (repTiers.length > 0) {
        awarded = 0;
        repTiers.forEach((t, idx) => {
          if (amtNum + 0.0001 >= t.min) {
            awarded = t.rep;
            activeIdx = idx;
          }
        });
      }
      if (repBadgeEl) {
        if (awarded > 0) {
          repBadgeEl.textContent = `+${awarded} rep`;
          repBadgeEl.hidden = false;
        } else {
          repBadgeEl.hidden = true;
        }
      }
      tierChipEls.forEach((chip, idx) => {
        chip.classList.toggle('is-active', idx === activeIdx);
      });
    };

    const setSelectedAmount = (val, fromCustom) => {
      const num = parseFloat(String(val).replace(',', '.'));
      if (amountHidden && Number.isFinite(num) && num > 0) {
        amountHidden.value = String(Math.round(num * 100) / 100);
      }
      if (btnLabel && Number.isFinite(num) && num > 0) {
        btnLabel.textContent = `Wesprzyj kwotą ${fmtAmt(num)} ${currency}`;
      }
      if (Number.isFinite(num) && num > 0) {
        syncDonationRepUi(num);
      }
      if (!fromCustom && customInput) {
        customInput.value = '';
      }
      showErr('');
    };

    presetButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const val = btn.getAttribute('data-vf-paypal-preset') || '';
        presetButtons.forEach((b) => b.classList.toggle('is-active', b === btn));
        setSelectedAmount(val, false);
      });
    });

    if (customInput) {
      customInput.addEventListener('input', () => {
        const raw = customInput.value.trim();
        if (raw !== '') {
          presetButtons.forEach((b) => b.classList.remove('is-active'));
          setSelectedAmount(raw, true);
        }
      });
    }

    if (amountHidden && amountHidden.value) {
      syncDonationRepUi(parseFloat(amountHidden.value));
    }

    paypalForm.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      showErr('');
      const amount = parseFloat(String(amountHidden ? amountHidden.value : '0').replace(',', '.'));
      if (!Number.isFinite(amount) || amount < minAmount || amount > 10000) {
        showErr(`Podaj prawidłową kwotę od ${fmtAmt(minAmount)} do 10000 ${currency}.`);
        return;
      }

      const csrfEl = paypalForm.querySelector('input[name="_csrf"]');
      const donorEl = paypalForm.querySelector('input[name="donor_name"]');
      const msgEl = paypalForm.querySelector('textarea[name="message"]');
      const anonEl = paypalForm.querySelector('input[name="is_anonymous"]');

      const origLabel = btnLabel ? btnLabel.textContent : '';
      if (submitBtn) submitBtn.disabled = true;
      if (btnLabel) btnLabel.textContent = 'Łączenie z PayPal...';

      try {
        const res = await fetch(endpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': csrfEl ? csrfEl.value : '',
          },
          body: JSON.stringify({
            _csrf: csrfEl ? csrfEl.value : '',
            amount,
            donor_name: donorEl ? donorEl.value.trim() : '',
            message: msgEl ? msgEl.value.trim() : '',
            is_anonymous: Boolean(anonEl && anonEl.checked),
          }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data || !data.ok || typeof data.approve_url !== 'string') {
          throw new Error((data && data.error) || 'Nie udało się utworzyć zamówienia PayPal.');
        }
        // Strict PayPal checkout host verification before redirect
        const parsedUrl = new URL(data.approve_url);
        const host = parsedUrl.hostname.toLowerCase();
        if (parsedUrl.protocol !== 'https:' || (host !== 'paypal.com' && !host.endsWith('.paypal.com'))) {
          throw new Error('Odrzucono nieprawidłowy adres przekierowania płatności.');
        }
        window.location.assign(parsedUrl.toString());
      } catch (err) {
        showErr(err instanceof Error ? err.message : 'Błąd połączenia z PayPal API.');
        if (submitBtn) submitBtn.disabled = false;
        if (btnLabel && origLabel) btnLabel.textContent = origLabel;
      }
    });
  }

  // ACP — Edytor progów reputacji za dotacje
  const donTiersEditor = document.querySelector('[data-vf-don-tiers-editor]');
  if (donTiersEditor) {
    const rowsWrap = donTiersEditor.querySelector('[data-vf-don-tiers-rows]');
    const addBtn = donTiersEditor.querySelector('[data-vf-don-tier-add]');
    const defaultsBtn = donTiersEditor.querySelector('[data-vf-don-tier-defaults]');
    const maxTiers = 12;

    const getCurrencyLabel = () => {
      const formEl = donTiersEditor.closest('form');
      const curInput = formEl ? formEl.querySelector('[name="donation_currency"]') : null;
      const val = curInput && curInput.value ? String(curInput.value).trim() : '';
      return val || donTiersEditor.getAttribute('data-currency') || 'PLN';
    };

    const syncEmptyNotice = () => {
      if (!rowsWrap) return;
      const rows = rowsWrap.querySelectorAll('[data-vf-don-tier-row]');
      let emptyEl = rowsWrap.querySelector('[data-vf-don-tiers-empty]');
      if (rows.length > 0) {
        if (emptyEl) emptyEl.remove();
      } else if (!emptyEl) {
        emptyEl = document.createElement('div');
        emptyEl.className = 'vf-muted vf-u-s74';
        emptyEl.setAttribute('data-vf-don-tiers-empty', '');
        emptyEl.textContent = 'Brak skonfigurowanych progów — po zapisaniu każda wpłata będzie nagradzana domyślnym bonusem powyżej. Kliknij „+ Dodaj próg” lub „Wczytaj przykładowe”.';
        rowsWrap.appendChild(emptyEl);
      }
      if (addBtn) {
        addBtn.disabled = rows.length >= maxTiers;
      }
    };

    const createTierRow = (minVal, repVal) => {
      const currencyLbl = getCurrencyLabel();
      const row = document.createElement('div');
      row.className = 'vf-don-tier-row';
      row.setAttribute('data-vf-don-tier-row', '');

      const lblMin = document.createElement('label');
      lblMin.appendChild(document.createTextNode(`Od kwoty (${currencyLbl})`));
      const inputMin = document.createElement('input');
      inputMin.type = 'number';
      inputMin.step = '0.01';
      inputMin.min = '1';
      inputMin.max = '10000';
      inputMin.name = 'rep_tier_min[]';
      inputMin.className = 'vf-input';
      inputMin.required = true;
      if (minVal !== undefined && minVal !== null && minVal !== '') {
        inputMin.value = String(minVal);
      }
      lblMin.appendChild(inputMin);

      const lblRep = document.createElement('label');
      lblRep.appendChild(document.createTextNode('Reputacja (+pkt)'));
      const inputRep = document.createElement('input');
      inputRep.type = 'number';
      inputRep.min = '0';
      inputRep.max = '10000';
      inputRep.name = 'rep_tier_pts[]';
      inputRep.className = 'vf-input';
      inputRep.required = true;
      if (repVal !== undefined && repVal !== null && repVal !== '') {
        inputRep.value = String(repVal);
      }
      lblRep.appendChild(inputRep);

      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'vf-btn vf-btn-sm vf-btn-secondary vf-don-tier-del';
      delBtn.setAttribute('data-vf-don-tier-del', '');
      delBtn.setAttribute('aria-label', 'Usuń próg');
      delBtn.textContent = 'Usuń';

      row.appendChild(lblMin);
      row.appendChild(lblRep);
      row.appendChild(delBtn);
      return { row, inputMin };
    };

    if (addBtn && rowsWrap) {
      addBtn.addEventListener('click', () => {
        const currentRows = rowsWrap.querySelectorAll('[data-vf-don-tier-row]');
        if (currentRows.length >= maxTiers) return;
        let nextMin = 10;
        let nextRep = 20;
        if (currentRows.length > 0) {
          const lastRow = currentRows[currentRows.length - 1];
          const lastMinEl = lastRow.querySelector('input[name="rep_tier_min[]"]');
          const lastRepEl = lastRow.querySelector('input[name="rep_tier_pts[]"]');
          const lm = parseFloat(lastMinEl ? lastMinEl.value : '0');
          const lr = parseInt(lastRepEl ? lastRepEl.value : '0', 10);
          if (Number.isFinite(lm) && lm > 0) nextMin = Math.min(10000, Math.round(lm * 2));
          if (Number.isFinite(lr) && lr > 0) nextRep = Math.min(10000, Math.round(lr * 2));
        }
        const { row, inputMin } = createTierRow(nextMin, nextRep);
        rowsWrap.appendChild(row);
        syncEmptyNotice();
        inputMin.focus();
        inputMin.select();
      });
    }

    if (defaultsBtn && rowsWrap) {
      defaultsBtn.addEventListener('click', () => {
        rowsWrap.textContent = '';
        const presets = [
          { min: 5, rep: 15 },
          { min: 10, rep: 35 },
          { min: 25, rep: 100 },
          { min: 50, rep: 220 },
          { min: 100, rep: 500 },
        ];
        presets.forEach((p) => {
          const { row } = createTierRow(p.min, p.rep);
          rowsWrap.appendChild(row);
        });
        syncEmptyNotice();
      });
    }

    if (rowsWrap) {
      rowsWrap.addEventListener('click', (ev) => {
        const target = ev.target instanceof Element ? ev.target.closest('[data-vf-don-tier-del]') : null;
        if (!target) return;
        const row = target.closest('[data-vf-don-tier-row]');
        if (row) {
          row.remove();
          syncEmptyNotice();
        }
      });
    }

    syncEmptyNotice();
  }

  // ===== Moduł listy serwerów gier (Tabela 5-kolumnowa + Sortowanie + Właściciel + Modal Graczy) =====
  const serversRoot = document.querySelector('[data-vf-servers]');
  if (serversRoot) {
    const listEl = serversRoot.querySelector('[data-vf-servers-list]');
    const summaryEl = serversRoot.querySelector('[data-vf-servers-summary]');
    const railEl = serversRoot.querySelector('[data-vf-servers-rail]');
    const refreshBtn = serversRoot.querySelector('[data-vf-servers-refresh]');
    const sortBtns = Array.from(serversRoot.querySelectorAll('[data-vf-srv-sort]'));
    const modalEl = serversRoot.querySelector('[data-vf-srv-modal]');
    const modalTitle = serversRoot.querySelector('[data-vf-srv-modal-title]');
    const modalSub = serversRoot.querySelector('[data-vf-srv-modal-sub]');
    const modalOwner = serversRoot.querySelector('[data-vf-srv-modal-owner]');
    const modalBody = serversRoot.querySelector('[data-vf-srv-modal-body]');
    const modalClose = serversRoot.querySelector('[data-vf-srv-modal-close]');
    const modalSearch = serversRoot.querySelector('[data-vf-srv-player-search]');
    const modalSort = serversRoot.querySelector('[data-vf-srv-player-sort]');
    const showPlayers = serversRoot.getAttribute('data-show-players') === '1';
    const isAdminViewer = serversRoot.getAttribute('data-is-admin') === '1';
    let serversLoading = false;
    let currentSortBy = 'position';

    let serversState = [];
    try {
      const initScript = serversRoot.querySelector('[data-vf-servers-init]');
      if (initScript) serversState = JSON.parse(initScript.textContent || '[]');
    } catch {
      serversState = [];
    }

    let modalPlayersAll = [];
    let modalServerMeta = { name: 'Gracze online', map: '—' };

    const fmtDuration = (sec) => {
      const s = Math.max(0, Number(sec) || 0);
      if (s <= 0) return '—';
      const h = Math.floor(s / 3600);
      const m = Math.floor((s % 3600) / 60);
      return h > 0 ? `${h}h ${m}m` : `${Math.max(1, m)} min`;
    };

    const renderPlayersModalList = () => {
      if (!modalBody) return;
      const q = (modalSearch?.value || '').trim().toLowerCase();
      const sortBy = modalSort?.value || 'score';
      let rows = modalPlayersAll.slice();
      if (q) {
        rows = rows.filter((p) => String(p.name || '').toLowerCase().includes(q));
      }
      rows.sort((a, b) => {
        if (sortBy === 'name') return String(a.name || '').localeCompare(String(b.name || ''), 'pl');
        if (sortBy === 'duration') return Number(b.duration || 0) - Number(a.duration || 0);
        return Number(b.score || 0) - Number(a.score || 0);
      });
      if (modalSub) {
        modalSub.textContent = `Mapa / tryb: ${modalServerMeta.map || '—'} · Aktywni gracze (${rows.length}/${modalPlayersAll.length})`;
      }
      if (rows.length === 0) {
        modalBody.innerHTML = `<div class="vf-muted" style="padding:14px;text-align:center;">${q ? 'Brak graczy pasujących do frazy wyszukiwania.' : 'Brak szczegółowej listy graczy z ostatniego zapytania GameQ.'}</div>`;
        return;
      }
      modalBody.innerHTML = rows
        .map((p) => {
          const pName = esc(String(p.name || 'Gracz'));
          const scoreTxt = Number(p.score || 0) !== 0 ? `Wynik: <strong>${Number(p.score)}</strong>` : '';
          const durTxt = Number(p.duration || 0) > 0 ? fmtDuration(p.duration) : '';
          const meta = [scoreTxt, durTxt].filter(Boolean).join(' · ');
          return `<div class="vf-srv-player-row"><strong>${pName}</strong><span class="vf-muted">${meta || 'Online'}</span></div>`;
        })
        .join('');
    };

    const safeSrvLinkUrl = (rawUrl, allowGameProto = false) => {
      const val = String(rawUrl || '').trim();
      if (!val) return '';
      if (val.startsWith('/') && !val.startsWith('//')) return val;
      if (/^https?:\/\//i.test(val)) return val;
      if (allowGameProto && /^(steam|fivem|ts3server|samp|minecraft):\/\//i.test(val)) return val;
      return '';
    };

    const normalizeServerOwners = (srv) => {
      const out = [];
      const seen = new Set();
      const rawList = Array.isArray(srv?.owners) ? srv.owners : [];
      rawList.forEach((o) => {
        const oid = Number(o?.id || 0);
        const uname = String(o?.username || '').trim();
        if (oid <= 0 || !uname || seen.has(oid)) return;
        seen.add(oid);
        const slug = String(o?.slug || 'profil');
        const color = /^#[0-9a-fA-F]{3,6}$/.test(String(o?.group_color || '')) ? String(o.group_color) : '#2563eb';
        const avatar = String(o?.avatar_url || '').trim();
        const safeAva = avatar && (/^https?:\/\//i.test(avatar) || (avatar.startsWith('/') && !avatar.startsWith('//'))) ? avatar : '';
        out.push({
          id: oid,
          username: uname,
          slug,
          url: o?.url ? safeSrvLinkUrl(o.url) : vfUrl(`/member/${oid}-${encodeURIComponent(slug)}`),
          avatar_url: safeAva,
          group_color: color,
          group_name: String(o?.group_name || '').trim(),
          group_prefix: o?.group_prefix ?? null,
          group_suffix: o?.group_suffix ?? null,
          formatted_html: typeof o?.formatted_html === 'string' && o.formatted_html.trim() !== ''
            ? o.formatted_html
            : formatUsernameHtml(uname, color, o?.group_prefix ?? null, o?.group_suffix ?? null, o?.group_name ?? null),
        });
      });
      if (out.length === 0) {
        const oid = Number(srv?.owner_user_id || 0);
        const uname = String(srv?.owner_username || '').trim();
        if (oid > 0 && uname) {
          const slug = String(srv?.owner_slug || 'profil');
          const color = /^#[0-9a-fA-F]{3,6}$/.test(String(srv?.owner_group_color || '')) ? String(srv.owner_group_color) : '#2563eb';
          const avatar = String(srv?.owner_avatar || '').trim();
          const safeAva = avatar && (/^https?:\/\//i.test(avatar) || (avatar.startsWith('/') && !avatar.startsWith('//'))) ? avatar : '';
          out.push({
            id: oid,
            username: uname,
            slug,
            url: vfUrl(`/member/${oid}-${encodeURIComponent(slug)}`),
            avatar_url: safeAva,
            group_color: color,
            group_name: String(srv?.owner_group_name || '').trim(),
            group_prefix: srv?.owner_group_prefix ?? null,
            group_suffix: srv?.owner_group_suffix ?? null,
            formatted_html: formatUsernameHtml(uname, color, srv?.owner_group_prefix ?? null, srv?.owner_group_suffix ?? null, srv?.owner_group_name ?? null),
          });
        }
      }
      return out.slice(0, 8);
    };

    const openPlayersModal = (srvName, mapName, players, ownersInput) => {
      if (!modalEl || !modalBody) return;
      modalPlayersAll = Array.isArray(players) ? players : [];
      modalServerMeta = { name: srvName || 'Gracze online', map: mapName || '—' };
      if (modalTitle) modalTitle.textContent = modalServerMeta.name;
      if (modalOwner) {
        const owners = Array.isArray(ownersInput)
          ? ownersInput
              .map((o) => {
                const name = String(o?.username || o?.name || '').trim();
                const url = safeSrvLinkUrl(o?.url || '');
                const color = /^#[0-9a-fA-F]{3,6}$/.test(String(o?.group_color || o?.color || '')) ? String(o.group_color || o.color) : 'var(--accent)';
                const formatted = typeof o?.formatted_html === 'string' && o.formatted_html.trim() !== ''
                  ? o.formatted_html
                  : formatUsernameHtml(name, color, o?.group_prefix ?? null, o?.group_suffix ?? null, o?.group_name ?? null);
                return { name, url, color, formatted };
              })
              .filter((o) => o.name && o.url)
          : [];
        if (owners.length > 0) {
          modalOwner.hidden = false;
          const lbl = owners.length > 1 ? 'Właściciele: ' : 'Właściciel: ';
          modalOwner.innerHTML = lbl + owners
            .map((o) => `<a href="${esc(o.url)}" class="vf-srv-modal-owner-link">${o.formatted}</a>`)
            .join('<span class="vf-muted">, </span>');
        } else {
          modalOwner.hidden = true;
          modalOwner.innerHTML = '';
        }
      }
      if (modalSearch) modalSearch.value = '';
      if (modalSort) modalSort.value = 'score';
      renderPlayersModalList();
      vfAnimateShowModal(modalEl, '.vf-quick-dialog');
    };

    modalSearch?.addEventListener('input', renderPlayersModalList);
    modalSort?.addEventListener('change', renderPlayersModalList);
    modalClose?.addEventListener('click', () => { if (modalEl) vfAnimateHideModal(modalEl, '.vf-quick-dialog'); });
    modalEl?.addEventListener('click', (e) => { if (e.target === modalEl) vfAnimateHideModal(modalEl, '.vf-quick-dialog'); });

    const getSortedServers = () => {
      const arr = serversState.slice();
      if (currentSortBy === 'players') {
        arr.sort((a, b) => {
          const ao = a.is_online ? 1 : 0;
          const bo = b.is_online ? 1 : 0;
          if (bo !== ao) return bo - ao;
          return (Number(b.current_players || 0) - Number(a.current_players || 0)) || (Number(a.position || 0) - Number(b.position || 0));
        });
      } else if (currentSortBy === 'ping') {
        arr.sort((a, b) => {
          const ao = a.is_online ? 1 : 0;
          const bo = b.is_online ? 1 : 0;
          if (bo !== ao) return bo - ao;
          const ap = Number(a.ping_ms || 0) > 0 ? Number(a.ping_ms) : 9999;
          const bp = Number(b.ping_ms || 0) > 0 ? Number(b.ping_ms) : 9999;
          return (ap - bp) || (Number(a.position || 0) - Number(b.position || 0));
        });
      } else {
        arr.sort((a, b) => (Number(a.position || 0) - Number(b.position || 0)) || (Number(a.id || 0) - Number(b.id || 0)));
      }
      return arr;
    };

    const renderServersView = (summary) => {
      if (!listEl || !Array.isArray(serversState) || serversState.length === 0) return;

      const arrowSvg = '<svg class="vf-srv-connect-arrow" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>';
      const copySvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="14" height="14" x="8" y="8" rx="2" ry="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/></svg>';
      const onlineEl = serversRoot.querySelector('[data-vf-servers-online]');
      const aggFillEl = serversRoot.querySelector('[data-vf-servers-agg-fill]');
      if (summary) {
        const tp = Number(summary.total_players || 0);
        const ts = Number(summary.total_slots || 0);
        const pctTotal = ts > 0 ? Math.min(100, Math.round((tp / ts) * 100)) : 0;
        if (summaryEl) {
          summaryEl.innerHTML = `<strong>${tp}</strong> / ${ts} graczy (${pctTotal}%)`;
        }
        if (onlineEl) {
          onlineEl.innerHTML = `<span class="vf-srv-live-dot" aria-hidden="true"></span><span>${Number(summary.online_servers || 0)}/${Number(summary.total_servers || 0)} online</span>`;
        }
        if (aggFillEl) {
          aggFillEl.style.setProperty('--vf-fill', (pctTotal / 100).toFixed(3));
        }
      }

      let busiestId = 0;
      let busiestPl = 0;
      serversState.forEach((cand) => {
        const cp = Number(cand.current_players || 0);
        if (cand.is_online && cp > busiestPl) {
          busiestPl = cp;
          busiestId = Number(cand.id || 0);
        }
      });

      const ordered = getSortedServers();
      listEl.innerHTML = ordered
        .map((srv, srvIdx) => {
          const id = Number(srv.id || 0);
          const online = Boolean(srv.is_online);
          const color = /^#[0-9a-fA-F]{6}$/.test(String(srv.color_hex || '')) ? String(srv.color_hex) : '#2563eb';
          const fill = Math.max(0, Math.min(100, Number(srv.fill_percent || 0)));
          const barColor = !online ? '#94a3b8' : (fill >= 88 ? '#f43f5e' : (fill >= 65 ? '#f59e0b' : color));
          const ping = Number(srv.ping_ms || 0);
          const sigBars = !online ? 0 : (ping <= 28 ? 4 : (ping <= 55 ? 3 : (ping <= 90 ? 2 : 1)));
          const sigCls = !online ? 'is-off' : (ping <= 35 ? 'is-good' : (ping <= 80 ? 'is-mid' : 'is-slow'));
          const sigVal = online ? (ping > 0 ? `${ping} ms` : 'LIVE') : 'OFF';
          const sigTitle = online ? (ping > 0 ? `Ping: ${ping} ms` : 'Serwer online') : 'Serwer offline';
          const playersAttr = esc(JSON.stringify(Array.isArray(srv.players) ? srv.players : []));
          const isPopular = busiestId > 0 && serversState.length > 1 && id === busiestId;
          const popHtml = isPopular ? '<span class="vf-srv-banner-top-tag" data-tooltip="Najwięcej graczy online">★ Top</span>' : '';
          const badgeHtml = srv.badge_label ? `<span>· ${esc(String(srv.badge_label))}</span>` : '';
          const motdText = String(srv.motd || '').trim();
          const motdHtml = motdText ? `<div class="vf-srv-showcase-motd" title="${esc(motdText)}">${esc(motdText)}</div>` : '';

          const owners = normalizeServerOwners(srv);
          const ownersLabel = owners.length > 1 ? `Właściciele (${owners.length})` : 'Właściciel';
          const ownersAttr = esc(JSON.stringify(owners.map((o) => ({
            username: o.username,
            url: o.url,
            group_color: o.group_color,
            group_name: o.group_name,
            group_prefix: o.group_prefix,
            group_suffix: o.group_suffix,
            formatted_html: o.formatted_html,
          }))));
          let ownerHtml = '<span class="vf-srv-owner-empty">Nieprzypisany</span>';
          if (owners.length > 0) {
            const visibleOwners = owners.slice(0, 3);
            const extraOwners = owners.slice(3);
            const linksHtml = visibleOwners.map((o) => {
              const init = o.username.slice(0, 1).toUpperCase();
              const tip = o.group_name ? `Profil właściciela: ${o.username} (${o.group_name})` : `Profil właściciela: ${o.username}`;
              return `<a href="${esc(o.url)}" class="vf-srv-owner-link" data-tooltip="${esc(tip)}"><span class="vf-srv-owner-ava" style="${o.avatar_url ? '' : `background:${esc(o.group_color)};`}">${o.avatar_url ? `<img src="${esc(o.avatar_url)}" alt="" loading="lazy" decoding="async">` : esc(init)}</span><span class="vf-srv-owner-name">${o.formatted_html}</span></a>`;
            }).join('');
            const moreHtml = extraOwners.length > 0
              ? `<span class="vf-srv-owners-more" data-tooltip="${esc('Pozostali właściciele: ' + extraOwners.map((o) => o.username).join(', '))}">+${extraOwners.length}</span>`
              : '';
            ownerHtml = `<div class="vf-srv-owners-list">${linksHtml}${moreHtml}</div>`;
          }

          const firstOwner = owners[0] || null;
          const playersBtnHtml = '';
          const safeShop = safeSrvLinkUrl(srv.shop_url, false);
          const safeBans = safeSrvLinkUrl(srv.bans_url, false);
          const safeConnect = safeSrvLinkUrl(srv.connect_url, true);
          const shopHtml = safeShop ? `<a href="${esc(safeShop)}" class="vf-btn vf-btn-sm vf-btn-secondary">Sklep</a>` : '';
          const bansHtml = safeBans ? `<a href="${esc(safeBans)}" target="_blank" rel="noopener noreferrer" class="vf-btn vf-btn-sm vf-btn-secondary">Bany</a>` : '';
          const connectHtml = safeConnect ? `<a href="${esc(safeConnect)}" class="vf-btn vf-btn-sm vf-srv-showcase-connect"><span>Połącz</span>${arrowSvg}</a>` : '';
          const delayMs = Math.min(srvIdx, 6) * 45;
          const gLabel = esc(String(srv.game_label || srv.game_short || 'Serwer'));
          const curPl = online ? Number(srv.current_players || 0) : 0;
          const maxPl = Number(srv.max_players || 0);
          const fillScale = ((online ? fill : 0) / 100).toFixed(3);
          const barsHtml = [1, 2, 3, 4]
            .map((b) => `<span class="vf-srv-sig-bar${b <= sigBars ? ' is-lit' : ''}" style="height:${4 + b * 3}px;"></span>`)
            .join('');

          return `<article class="vf-srv-showcase-card vf-glow-card${online ? '' : ' is-offline'}" style="--srv-color:${color};--vf-glow-rgb:${vfHexToRgb(color)};--srv-bar:${barColor};--srv-delay:${delayMs}ms;" data-srv-id="${id}">`
            + `<div class="vf-srv-showcase-banner">`
            + `<div class="vf-srv-banner-mesh" aria-hidden="true"></div>`
            + `<div class="vf-srv-banner-glow" aria-hidden="true"></div>`
            + `<div class="vf-srv-banner-top">`
            + `<div class="vf-srv-banner-ident">`
            + `<div class="vf-srv-monogram" data-tooltip="${gLabel}">${esc(String(srv.game_short || 'SRV'))}</div>`
            + `<div class="vf-srv-banner-titles">`
            + `<div class="vf-srv-banner-kicker"><span>${gLabel}</span>${badgeHtml}${popHtml}</div>`
            + `<h3 class="vf-srv-banner-name" title="${esc(String(srv.name || ''))}">${esc(String(srv.name || ''))}</h3>`
            + `</div></div>`
            + `<div class="vf-srv-signal-box ${sigCls}" data-tooltip="${esc(sigTitle)}"><div class="vf-srv-signal-bars" aria-hidden="true">${barsHtml}</div><span class="vf-srv-signal-val">${esc(sigVal)}</span></div>`
            + `</div></div>`
            + `<div class="vf-srv-showcase-body">`
            + `<div class="vf-srv-occ-block">`
            + `<div class="vf-srv-occ-head"><div class="vf-srv-occ-players"><span class="vf-srv-occ-dot${online ? ' is-on' : ''}" aria-hidden="true"></span><strong>${curPl}</strong><span>/ ${maxPl} graczy</span></div><span class="vf-srv-occ-pct">${online ? `${fill}%` : 'Offline'}</span></div>`
            + `<div class="vf-srv-occ-track" role="progressbar" aria-valuenow="${online ? fill : 0}" aria-valuemin="0" aria-valuemax="100"><span class="vf-srv-occ-fill vf-srv-bar-fill" style="--vf-fill:${fillScale};"></span></div>`
            + `</div>`
            + `<div class="vf-srv-telemetry-grid">`
            + `<div class="vf-srv-telemetry-cell"><span class="vf-srv-telemetry-lbl">Aktualna mapa</span><strong class="vf-srv-telemetry-val" data-srv-map title="${esc(String(srv.map_name || '—'))}">${esc(String(srv.map_name || '—'))}</strong></div>`
            + `<div class="vf-srv-telemetry-cell"><span class="vf-srv-telemetry-lbl">${ownersLabel}</span>${ownerHtml}</div>`
            + `</div>`
            + motdHtml
            + `</div>`
            + `<div class="vf-srv-showcase-foot">`
            + `<button type="button" class="vf-srv-showcase-ip" data-vf-copy-ip="${esc(String(srv.address || ''))}" data-tooltip="Kliknij, aby skopiować adres IP">${copySvg}<code class="vf-srv-ip-code">${esc(String(srv.address || ''))}</code><span class="vf-srv-ip-label">Kopiuj</span></button>`
            + `<div class="vf-srv-showcase-actions">${playersBtnHtml}${shopHtml}${bansHtml}${connectHtml}</div>`
            + `</div></article>`;
        })
        .join('');
    };

    sortBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextSort = btn.getAttribute('data-vf-srv-sort') || 'position';
        if (nextSort === currentSortBy) return;
        currentSortBy = nextSort;
        sortBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
        renderServersView(null);
      });
    });

    serversRoot.addEventListener('click', (e) => {
      const copyBtn = e.target?.closest?.('[data-vf-copy-ip]');
      if (copyBtn) {
        const ip = copyBtn.getAttribute('data-vf-copy-ip') || '';
        if (ip && navigator.clipboard?.writeText) {
          navigator.clipboard.writeText(ip).then(() => {
            const labelEl = copyBtn.querySelector('.vf-srv-ip-label');
            if (labelEl) {
              const prevText = labelEl.textContent || 'Kopiuj';
              copyBtn.classList.add('is-copied');
              labelEl.textContent = 'Skopiowano!';
              setTimeout(() => {
                copyBtn.classList.remove('is-copied');
                labelEl.textContent = prevText;
              }, 1600);
            }
            if (typeof showToast === 'function') showToast(`Skopiowano adres serwera: ${ip}`);
          }).catch(() => {});
        }
        return;
      }

      const playersBtn = e.target?.closest?.('[data-vf-srv-players-btn]');
      if (playersBtn) {
        let parsed = [];
        try {
          parsed = JSON.parse(playersBtn.getAttribute('data-srv-players-json') || '[]');
        } catch {
          parsed = [];
        }
        let parsedOwners = [];
        try {
          const rawOwners = playersBtn.getAttribute('data-srv-owners-json');
          if (rawOwners) parsedOwners = JSON.parse(rawOwners);
        } catch {
          parsedOwners = [];
        }
        if (!Array.isArray(parsedOwners) || parsedOwners.length === 0) {
          const singleName = playersBtn.getAttribute('data-srv-owner-name') || '';
          const singleUrl = playersBtn.getAttribute('data-srv-owner-url') || '';
          const singleColor = playersBtn.getAttribute('data-srv-owner-color') || '';
          if (singleName && singleUrl) {
            parsedOwners = [{ username: singleName, url: singleUrl, group_color: singleColor }];
          }
        }
        openPlayersModal(
          playersBtn.getAttribute('data-srv-name') || 'Gracze online',
          playersBtn.getAttribute('data-srv-map') || '—',
          parsed,
          parsedOwners
        );
      }
    });

    const fetchServersLive = async (forceRefresh) => {
      if (serversLoading) return;
      serversLoading = true;
      const ico = refreshBtn?.querySelector('.vf-srv-refresh-ico');
      if (ico) ico.classList.add('is-spinning');
      if (refreshBtn) refreshBtn.disabled = true;
      try {
        const qs = forceRefresh && isAdminViewer ? '?force=1' : '';
        const res = await fetch(vfUrl(`/api/servers/live${qs}`), { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (data && data.ok && data.enabled && Array.isArray(data.servers)) {
          serversState = data.servers;
          renderServersView(data.summary || null);
          if (forceRefresh && typeof showToast === 'function') {
            showToast('Zaktualizowano status serwerów przez GameQ.');
          }
        }
      } catch {
        // Cicha obsługa błędu sieci — zostaje zapisany cache z DB
      } finally {
        serversLoading = false;
        if (ico) ico.classList.remove('is-spinning');
        if (refreshBtn) refreshBtn.disabled = false;
      }
    };

    refreshBtn?.addEventListener('click', () => fetchServersLive(true));
    // Asynchroniczne odświeżenie przestarzałego cache w tle po załadowaniu strony (nie spowalnia TTFB)
    setTimeout(() => {
      if (document.visibilityState === 'visible') fetchServersLive(false);
    }, 1800);
  }

  // ===== Moduł Aktualizacje statusów (sidebar + profil użytkownika, odpowiedzi, reakcje, AJAX) =====
  document.querySelectorAll('[data-vf-statuses]').forEach((statusRoot) => {
    const feedEl = statusRoot.querySelector('[data-vf-status-feed]');
    const pagerEl = statusRoot.querySelector('[data-vf-status-pager]');
    const countEl = statusRoot.querySelector('[data-vf-status-count]');
    const formEl = statusRoot.querySelector('[data-vf-status-form]');
    const csrfToken = statusRoot.getAttribute('data-csrf') || '';
    const viewerId = Number(statusRoot.getAttribute('data-viewer-id') || 0);
    const filterMemberId = Number(statusRoot.getAttribute('data-member-id') || 0);
    const perPage = Math.max(1, Number(statusRoot.getAttribute('data-per-page') || 5));
    const maxPages = Math.max(1, Number(statusRoot.getAttribute('data-max-pages') || 3));
    const maxItems = Math.max(perPage, Math.min(perPage * maxPages, Number(statusRoot.getAttribute('data-max-items') || (perPage * maxPages))));
    const emptyMessage = statusRoot.getAttribute('data-empty-message') || 'Brak aktualizacji statusów. Dodaj pierwszy wpis społeczności!';
    const isStaff = statusRoot.getAttribute('data-is-staff') === '1';
    const canPost = statusRoot.getAttribute('data-can-post') === '1';
    let dailyLimit = Math.max(0, Number(statusRoot.getAttribute('data-daily-limit') || 0));
    let dailyUsed = Math.max(0, Number(statusRoot.getAttribute('data-daily-used') || 0));
    const quotaEl = statusRoot.querySelector('[data-vf-status-daily-quota]');
    const syncDailyQuota = (nextUsed, nextLimit) => {
      if (typeof nextLimit === 'number' && !Number.isNaN(nextLimit)) {
        dailyLimit = Math.max(0, nextLimit);
        statusRoot.setAttribute('data-daily-limit', String(dailyLimit));
      }
      if (typeof nextUsed === 'number' && !Number.isNaN(nextUsed)) {
        dailyUsed = Math.max(0, nextUsed);
        statusRoot.setAttribute('data-daily-used', String(dailyUsed));
      }
      const reached = dailyLimit > 0 && dailyUsed >= dailyLimit;
      if (quotaEl) {
        if (dailyLimit > 0) {
          quotaEl.hidden = false;
          quotaEl.textContent = `Dziś: ${dailyUsed}/${dailyLimit}`;
          quotaEl.classList.toggle('is-full', reached);
        } else {
          quotaEl.hidden = true;
        }
      }
      if (formEl) {
        formEl.classList.toggle('is-limit-reached', reached);
        const ta = formEl.querySelector('textarea[name="content"]');
        const moodSel = formEl.querySelector('select[name="mood"]');
        const emojiBtn = formEl.querySelector('[data-vf-status-emoji-btn]');
        const submitBtn = formEl.querySelector('button[type="submit"]');
        if (ta) {
          ta.disabled = reached;
          const defPh = ta.getAttribute('data-default-placeholder') || ta.placeholder;
          ta.placeholder = reached
            ? `Osiągnięto dzienny limit statusów (${dailyUsed}/${dailyLimit}). Kolejny dodasz jutro.`
            : defPh;
        }
        if (moodSel) moodSel.disabled = reached;
        if (emojiBtn) emojiBtn.disabled = reached;
        if (submitBtn) submitBtn.disabled = reached;
      }
    };
    const reactionDefs = Array.isArray(window.__VF_REACTION_DEFS__) ? window.__VF_REACTION_DEFS__ : [];

    const moodLabels = {
      gaming: 'Gra teraz',
      coding: 'Koduje',
      music: 'Słucha muzyki',
      chill: 'Relaks',
      idea: 'Pomysł',
    };

    let statusesState = [];
    let currentPage = 1;
    const expandedMap = new Set();
    let openPickerStatusId = null;

    try {
      const initNode = statusRoot.querySelector('[data-vf-statuses-init]');
      if (initNode && initNode.textContent) {
        const parsed = JSON.parse(initNode.textContent);
        if (Array.isArray(parsed)) statusesState = parsed;
      }
    } catch {
      statusesState = [];
    }

    // Jeśli URL wskazuje bezpośrednio na konkretny status (#vf-status-123), otwórz odpowiednią stronę
    try {
      const hashMatch = String(window.location.hash || '').match(/^#vf-status-(\d+)$/);
      if (hashMatch && statusesState.length > 0) {
        const targetSid = Number(hashMatch[1]);
        const idx = statusesState.slice(0, maxItems).findIndex((item) => Number(item.id || 0) === targetSid);
        if (idx >= 0) {
          currentPage = Math.min(maxPages, Math.floor(idx / perPage) + 1);
        }
      }
    } catch {
      // ignore
    }

    const relTime = (unixSec) => {
      const diff = Math.max(0, Math.floor(Date.now() / 1000) - Number(unixSec || 0));
      if (diff < 60) return 'przed chwilą';
      const mins = Math.floor(diff / 60);
      if (mins < 60) return `${mins} min temu`;
      const hrs = Math.floor(mins / 60);
      if (hrs < 24) return `${hrs} godz. temu`;
      return `${Math.floor(hrs / 24)} dni temu`;
    };

    const renderReactionGlyph = (rx) => {
      const def = reactionDefs.find((d) => Number(d.id) === Number(rx.reaction_id || rx.id));
      if (def && def.icon_html) return def.icon_html;
      if (rx.emoji) return esc(String(rx.emoji));
      return '👍';
    };

    const syncCountDisplay = (totalOverride) => {
      const nextCnt = typeof totalOverride === 'number' ? totalOverride : statusesState.length;
      if (countEl) countEl.textContent = String(nextCnt);
      if (filterMemberId > 0) {
        document.querySelectorAll('[data-vf-profile-status-count]').forEach((badge) => {
          badge.textContent = String(nextCnt);
        });
      }
    };

    // Floating Status Reaction Tray — identyczny z czatem na desktop i mobile
    const statusFloatTray = document.createElement('div');
    statusFloatTray.className = 'vf-floating-react-tray';
    statusFloatTray.setAttribute('role', 'menu');
    statusFloatTray.setAttribute('aria-label', 'Wybierz reakcję do statusu');
    statusFloatTray.hidden = true;
    document.body.appendChild(statusFloatTray);

    let statusHoverOpenTimer = 0;
    let statusHoverCloseTimer = 0;
    let statusHoverOpenedAt = 0;
    const clearStatusHoverTimers = () => {
      if (statusHoverOpenTimer) {
        window.clearTimeout(statusHoverOpenTimer);
        statusHoverOpenTimer = 0;
      }
      if (statusHoverCloseTimer) {
        window.clearTimeout(statusHoverCloseTimer);
        statusHoverCloseTimer = 0;
      }
    };
    const scheduleStatusHoverClose = () => {
      if (statusHoverOpenTimer) {
        window.clearTimeout(statusHoverOpenTimer);
        statusHoverOpenTimer = 0;
      }
      if (statusHoverCloseTimer) window.clearTimeout(statusHoverCloseTimer);
      statusHoverCloseTimer = window.setTimeout(() => {
        statusHoverCloseTimer = 0;
        if (!statusFloatTray.hidden) closeStatusReactTray();
      }, 280);
    };

    const closeStatusReactTray = () => {
      clearStatusHoverTimers();
      openPickerStatusId = null;
      statusFloatTray.hidden = true;
      statusFloatTray.innerHTML = '';
      statusRoot.querySelectorAll('[data-vf-status-react-toggle][aria-expanded="true"]').forEach((b) => {
        b.setAttribute('aria-expanded', 'false');
      });
      syncBackdrop();
    };

    const openStatusReactTray = (sid, triggerBtn, opts = {}) => {
      const fromHover = Boolean(opts && opts.fromHover);
      const st = statusesState.find((item) => Number(item.id || 0) === sid);
      if (!st || !canPost) return;
      if (viewerId > 0 && Number(st.member_id || 0) === viewerId) return;
      if (fromHover && openPickerStatusId === sid && !statusFloatTray.hidden) return;
      const myRxId = Number(st.viewer_reaction_id || 0);
      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      closeStatusReactorsPop();
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      closeStatusReactTray();
      openPickerStatusId = sid;
      triggerBtn.setAttribute('aria-expanded', 'true');

      const optsHtml = reactionDefs
        .map((d) => {
          const rid = Number(d.id || 0);
          const lbl = String(d.label || '');
          const icon = d.icon_html || esc(String(d.emoji || '👍'));
          const colorHex = vfReactionColorHex(d);
          return `<button type="button" class="vf-chat-react-opt${myRxId === rid ? ' is-active' : ''}" data-vf-status-float-react="${sid}" data-reaction-id="${rid}" style="--vf-react-color:${esc(colorHex)};" aria-label="${esc(lbl)}"><span class="vf-chat-react-ico">${icon}</span><span class="vf-react-option-label vf-chat-react-opt-label">${esc(lbl)}</span></button>`;
        })
        .join('');

      statusFloatTray.innerHTML = optsHtml;
      statusFloatTray.hidden = false;
      placeFixedPopover(statusFloatTray, triggerBtn, true);
      statusHoverOpenedAt = fromHover ? Date.now() : 0;
    };

    statusFloatTray.addEventListener('mouseenter', () => {
      if (!isHoverPointer()) return;
      clearStatusHoverTimers();
    });
    statusFloatTray.addEventListener('mouseleave', () => {
      if (!isHoverPointer()) return;
      scheduleStatusHoverClose();
    });
    statusRoot.addEventListener('mouseover', (e) => {
      if (!canPost || !isHoverPointer()) return;
      const toggleBtn = e.target?.closest?.('[data-vf-status-react-toggle]');
      if (!toggleBtn) return;
      if (e.relatedTarget && toggleBtn.contains(e.relatedTarget)) return;
      const sid = Number(toggleBtn.getAttribute('data-vf-status-react-toggle') || 0);
      if (sid <= 0) return;
      clearStatusHoverTimers();
      if (openPickerStatusId === sid && !statusFloatTray.hidden) return;
      statusHoverOpenTimer = window.setTimeout(() => {
        statusHoverOpenTimer = 0;
        openStatusReactTray(sid, toggleBtn, { fromHover: true });
      }, 65);
    });
    statusRoot.addEventListener('mouseout', (e) => {
      if (!canPost || !isHoverPointer()) return;
      const toggleBtn = e.target?.closest?.('[data-vf-status-react-toggle]');
      if (!toggleBtn) return;
      if (e.relatedTarget && (toggleBtn.contains(e.relatedTarget) || statusFloatTray.contains(e.relatedTarget))) return;
      scheduleStatusHoverClose();
    });

    statusFloatTray.addEventListener('click', async (e) => {
      if (e.target?.closest?.('[data-vf-status-sheet-close]')) {
        closeStatusReactTray();
        return;
      }
      const btn = e.target?.closest?.('[data-vf-status-float-react]');
      if (!btn || !canPost) return;
      const sid = Number(btn.getAttribute('data-vf-status-float-react') || 0);
      const rid = Number(btn.getAttribute('data-reaction-id') || 0);
      closeStatusReactTray();
      await postStatusApi('/api/statuses/react', { status_id: sid, reaction_id: rid });
    });

    const statusReactorsPop = document.createElement('div');
    statusReactorsPop.className = 'vf-chat-reactors-pop vf-status-reactors-pop';
    statusReactorsPop.setAttribute('role', 'dialog');
    statusReactorsPop.setAttribute('aria-label', 'Kto zareagował na status');
    statusReactorsPop.hidden = true;
    document.body.appendChild(statusReactorsPop);

    let openReactorsStatusId = 0;
    let activeStatusReactorsFilter = 'all';

    const closeStatusReactorsPop = () => {
      if (statusReactorsPop.hidden) return;
      statusReactorsPop.hidden = true;
      statusReactorsPop.innerHTML = '';
      openReactorsStatusId = 0;
      activeStatusReactorsFilter = 'all';
      statusRoot.querySelectorAll('[data-vf-status-reactors-open][aria-expanded="true"]').forEach((b) => {
        b.setAttribute('aria-expanded', 'false');
      });
      syncBackdrop();
    };

    const renderStatusReactorsPopBody = (sid) => {
      const st = statusesState.find((item) => Number(item.id || 0) === sid);
      const list = st && Array.isArray(st.reactions) ? st.reactions : [];
      const total = list.reduce((sum, item) => sum + Number(item.count || (item.reactors ? item.reactors.length : 0) || 0), 0);
      if (total <= 0) {
        closeStatusReactorsPop();
        return;
      }

      const tabsHtml = `
        <button type="button" class="vf-chat-reactors-tab${activeStatusReactorsFilter === 'all' ? ' is-active' : ''}" data-vf-sr-filter="all">
          Wszystkie (${total})
        </button>` +
        list
          .map((item) => {
            const key = String(item.reaction_id || item.code || '');
            const label = String(item.label || 'Reakcja');
            return `<button type="button" class="vf-chat-reactors-tab${activeStatusReactorsFilter === key ? ' is-active' : ''}" data-vf-sr-filter="${esc(key)}" title="${esc(label)}"><span class="vf-chat-react-ico">${renderReactionGlyph(item)}</span><span>${Number(item.count || 0)}</span></button>`;
          })
          .join('');

      const rows = [];
      list.forEach((item) => {
        const key = String(item.reaction_id || item.code || '');
        if (activeStatusReactorsFilter !== 'all' && key !== activeStatusReactorsFilter) return;
        const pts = Number(item.points || 0);
        const ptsText = pts > 0 ? `+${pts} pkt` : (pts < 0 ? `${pts} pkt` : '');
        const label = String(item.label || 'Reakcja');
        const reactors = Array.isArray(item.reactors) ? item.reactors : [];
        reactors.forEach((u) => {
          const uname = String(u.username || 'Użytkownik');
          const init = vfAvatarInitial(uname);
          const uBg = vfAvatarColor(u.group_color, uname);
          const uAvStyle = vfAvatarBgStyle(u.avatar_url, u.group_color, uname);
          const avHtml = u.avatar_url
            ? `<img src="${esc(u.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" loading="lazy">`
            : esc(init);
          rows.push(`
            <a href="${esc(u.profile_url || '#')}" class="vf-chat-reactor-row">
              <span class="vf-chat-reactor-left">
                <span class="vf-avatar" style="width:28px;height:28px;border-radius:8px;font-size:0.72rem;${uAvStyle}" data-vf-avatar-color="${esc(uBg)}">${avHtml}</span>
                <span style="min-width:0;">
                  <span style="display:block;font-size:0.82rem;line-height:1.25;">${u.formatted_html || esc(uname)}</span>
                  <span class="vf-chat-reactor-group">${esc(u.group_name || 'Użytkownik')}</span>
                </span>
              </span>
              <span class="vf-chat-reactor-right" title="${esc(label)}">
                ${ptsText ? `<span class="vf-chat-reactor-pts">${esc(ptsText)}</span>` : ''}
                <span class="vf-chat-reactor-emoji vf-chat-react-ico">${renderReactionGlyph(item)}</span>
              </span>
            </a>`);
        });
      });

      statusReactorsPop.innerHTML = `
        <div class="vf-chat-reactors-head">
          <span>Kto zareagował (${total})</span>
          <button type="button" class="vf-chat-tool-btn" data-vf-sr-close aria-label="Zamknij"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg></button>
        </div>
        <div class="vf-chat-reactors-tabs">${tabsHtml}</div>
        <div class="vf-chat-reactors-list">${rows.length > 0 ? rows.join('') : '<div class="vf-mp-empty">Brak reakcji w tym filtrze.</div>'}</div>`;
    };

    const openStatusReactorsPop = (sid, triggerBtn) => {
      if (openReactorsStatusId === sid && !statusReactorsPop.hidden) {
        closeStatusReactorsPop();
        return;
      }
      closeAllReactionPickers(null);
      closeAllReactorsPopovers();
      document.dispatchEvent(new CustomEvent('vf:close-chat-react'));
      closeStatusReactTray();
      closeStatusReactorsPop();
      openReactorsStatusId = sid;
      activeStatusReactorsFilter = 'all';
      triggerBtn.setAttribute('aria-expanded', 'true');
      renderStatusReactorsPopBody(sid);
      if (openReactorsStatusId === sid) {
        statusReactorsPop.hidden = false;
        placeFixedPopover(statusReactorsPop, triggerBtn, true);
      }
    };

    statusReactorsPop.addEventListener('click', (e) => {
      e.stopPropagation();
      if (e.target?.closest?.('[data-vf-sr-close]')) {
        e.preventDefault();
        closeStatusReactorsPop();
        return;
      }
      const tabBtn = e.target?.closest?.('[data-vf-sr-filter]');
      if (tabBtn && openReactorsStatusId > 0) {
        e.preventDefault();
        activeStatusReactorsFilter = tabBtn.getAttribute('data-vf-sr-filter') || 'all';
        renderStatusReactorsPopBody(openReactorsStatusId);
      }
    });

    document.addEventListener('vf:close-status-react', () => {
      closeStatusReactTray();
      closeStatusReactorsPop();
    });
    document.addEventListener('click', (e) => {
      if (!statusFloatTray.hidden) {
        if (
          !statusFloatTray.contains(e.target) &&
          !e.target?.closest?.('[data-vf-status-react-toggle]')
        ) {
          closeStatusReactTray();
        }
      }
      if (!statusReactorsPop.hidden) {
        if (
          !e.target?.closest?.('.vf-status-reactors-pop') &&
          !e.target?.closest?.('[data-vf-status-reactors-open]')
        ) {
          closeStatusReactorsPop();
        }
      }
    });

    // Live character counter (0/280) & Emoji picker for status composer
    const statusTextarea = formEl?.querySelector('textarea[name="content"]');
    const statusCharCounter = formEl?.querySelector('[data-vf-status-char-count]');
    const statusEmojiBtn = formEl?.querySelector('[data-vf-status-emoji-btn]');
    const syncStatusCharCounter = () => {
      if (!statusTextarea || !statusCharCounter) return;
      const len = statusTextarea.value.length;
      statusCharCounter.textContent = `${len}/280`;
      statusCharCounter.classList.toggle('is-warn', len >= 240 && len < 275);
      statusCharCounter.classList.toggle('is-danger', len >= 275);
    };
    statusTextarea?.addEventListener('input', syncStatusCharCounter);
    syncStatusCharCounter();

    const renderStatusTextHtml = (rawText) => {
      let html = esc(String(rawText || '')).replace(/\n/g, '<br>');
      if (customEmojiMap.size > 0 && html.includes(':')) {
        html = html.replace(/:([a-z0-9_]{2,32}):/gi, (full, code) => {
          const ce = customEmojiMap.get(String(code || '').toLowerCase());
          if (!ce || !ce.url) return full;
          return `<img src="${esc(ce.url)}" alt=":${esc(ce.code)}:" title="${esc(ce.label || ce.code)}" class="vf-custom-emoji" loading="lazy">`;
        });
      }
      return html;
    };

    if (statusEmojiBtn && statusTextarea) {
      const statusEmojiPop = document.createElement('div');
      statusEmojiPop.className = 'vf-status-emoji-pop vf-emoji-popover';
      statusEmojiPop.setAttribute('role', 'dialog');
      statusEmojiPop.setAttribute('aria-label', 'Wybierz emoji do statusu');
      statusEmojiPop.hidden = true;
      document.body.appendChild(statusEmojiPop);

      let statusEmojiMounted = false;
      const closeStatusEmojiPop = () => {
        if (statusEmojiPop.hidden) return;
        statusEmojiPop.hidden = true;
        statusEmojiBtn.setAttribute('aria-expanded', 'false');
      };

      const insertStatusEmoji = (token) => {
        if (statusTextarea.disabled) return;
        const val = statusTextarea.value || '';
        const start = typeof statusTextarea.selectionStart === 'number' ? statusTextarea.selectionStart : val.length;
        const end = typeof statusTextarea.selectionEnd === 'number' ? statusTextarea.selectionEnd : start;
        const nextVal = (val.slice(0, start) + token + val.slice(end)).slice(0, 280);
        statusTextarea.value = nextVal;
        const nextPos = Math.min(nextVal.length, start + token.length);
        try {
          statusTextarea.focus();
          statusTextarea.setSelectionRange(nextPos, nextPos);
        } catch {
          statusTextarea.focus();
        }
        syncStatusCharCounter();
        closeStatusEmojiPop();
      };

      const mountStatusEmoji = () => {
        if (statusEmojiMounted) return;
        statusEmojiMounted = true;
        vfMountEmojiPanel(statusEmojiPop, {
          onPickUnicode: (em) => insertStatusEmoji(em),
          onPickCustom: (ce) => insertStatusEmoji(`:${ce.code}:`),
        });
      };

      statusEmojiBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (statusEmojiBtn.disabled) return;
        if (!statusEmojiPop.hidden) {
          closeStatusEmojiPop();
          return;
        }
        closeStatusReactTray();
        closeStatusReactorsPop();
        mountStatusEmoji();
        statusEmojiPop.hidden = false;
        statusEmojiBtn.setAttribute('aria-expanded', 'true');
        placeFixedPopover(statusEmojiPop, statusEmojiBtn, true);
      });

      statusEmojiPop.addEventListener('click', (e) => {
        e.stopPropagation();
      });
      document.addEventListener('click', (e) => {
        if (statusEmojiPop.hidden) return;
        if (!statusEmojiPop.contains(e.target) && !statusEmojiBtn.contains(e.target)) {
          closeStatusEmojiPop();
        }
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !statusEmojiPop.hidden) {
          closeStatusEmojiPop();
          statusEmojiBtn.focus();
        }
      });
      window.addEventListener('resize', closeStatusEmojiPop, { passive: true });
    }

    const renderStatusPager = (totalPages) => {
      if (!pagerEl) return;
      if (totalPages <= 1) {
        pagerEl.hidden = true;
        pagerEl.innerHTML = '';
        return;
      }
      const prevDisabled = currentPage <= 1 ? ' disabled' : '';
      const nextDisabled = currentPage >= totalPages ? ' disabled' : '';
      let numsHtml = '';
      for (let p = 1; p <= totalPages; p += 1) {
        const isActive = p === currentPage;
        numsHtml += `<button type="button" class="vf-status-page-btn${isActive ? ' is-active' : ''}" data-vf-status-page="${p}"${isActive ? ' aria-current="page"' : ''} aria-label="Strona ${p}">${p}</button>`;
      }
      pagerEl.innerHTML = `<div class="vf-status-pager-nav">`
        + `<button type="button" class="vf-status-page-btn is-arrow" data-vf-status-page="${Math.max(1, currentPage - 1)}" aria-label="Poprzednia strona"${prevDisabled}><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg></button>`
        + numsHtml
        + `<button type="button" class="vf-status-page-btn is-arrow" data-vf-status-page="${Math.min(totalPages, currentPage + 1)}" aria-label="Następna strona"${nextDisabled}><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>`
        + `</div>`
        + `<span class="vf-status-pager-info">Strona ${currentPage} z ${totalPages}</span>`;
      pagerEl.hidden = false;
    };

    const renderStatuses = (totalOverride) => {
      if (!feedEl) return;
      syncCountDisplay(totalOverride);
      const cappedList = statusesState.slice(0, maxItems);
      if (!cappedList.length) {
        feedEl.innerHTML = `<div class="vf-muted" style="padding:24px 18px;text-align:center;font-size:0.82rem;">${esc(emptyMessage)}</div>`;
        renderStatusPager(0);
        return;
      }

      const totalPages = Math.min(maxPages, Math.max(1, Math.ceil(cappedList.length / perPage)));
      currentPage = Math.min(Math.max(1, currentPage), totalPages);
      const startIdx = (currentPage - 1) * perPage;
      const pageSlice = cappedList.slice(startIdx, startIdx + perPage);
      renderStatusPager(totalPages);

      feedEl.innerHTML = pageSlice
        .map((st) => {
          const sid = Number(st.id || 0);
          const authorId = Number(st.member_id || 0);
          const authorName = String(st.author_name || 'Użytkownik');
          const authorSlug = String(st.author_slug || 'uzytkownik');
          const authorUrl = vfUrl(`/member/${authorId}-${encodeURIComponent(authorSlug)}`);
          const authorColor = /^#[0-9a-fA-F]{3,6}$/.test(String(st.author_color || '')) ? String(st.author_color) : '';
          const moodMetaMap = {
            gaming: { label: 'Gra teraz', color: '#10b981', svg: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/></svg>' },
            coding: { label: 'Koduje', color: '#3b82f6', svg: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>' },
            music:  { label: 'Słucha muzyki', color: '#8b5cf6', svg: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>' },
            chill:  { label: 'Relaks', color: '#f59e0b', svg: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>' },
            idea:   { label: 'Pomysł', color: '#f43f5e', svg: '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>' },
          };
          const moodInfo = moodMetaMap[String(st.mood || 'none')] || null;
          const canDel = viewerId > 0 && (isStaff || viewerId === authorId);
          const isOwnStatus = viewerId > 0 && viewerId === authorId;
          const canReactStatus = canPost && !isOwnStatus;
          const replies = Array.isArray(st.replies) ? st.replies : [];
          const reacts = Array.isArray(st.reactions) ? st.reactions : [];
          const myRxId = Number(st.viewer_reaction_id || 0);
          const isExp = expandedMap.has(sid);
          const visibleReplies = isExp ? replies : replies.slice(-1);

          const totalStatusReacts = reacts.reduce((sum, rx) => sum + Number(rx.count || 0), 0);
          const reactsHtml = reacts
            .map((rx) => {
              const rxCol = vfReactionColorHex(rx);
              return `<button type="button" class="vf-chat-react-chip vf-status-rx-chip${myRxId === Number(rx.reaction_id) ? ' is-mine' : ''}" data-vf-status-react="${sid}" data-reaction-id="${Number(rx.reaction_id)}" style="--vf-react-color:${esc(rxCol)};" title="${esc(String(rx.label || ''))}"${!canReactStatus ? ' disabled' : ''}><span class="vf-chat-react-ico">${renderReactionGlyph(rx)}</span><span>${Number(rx.count || 0)}</span></button>`;
            })
            .join('')
            + (totalStatusReacts > 0
              ? `<button type="button" class="vf-chat-reactors-btn vf-status-reactors-btn" data-vf-status-reactors-open="${sid}" aria-haspopup="dialog" aria-expanded="false" title="Zobacz, kto zareagował na ten status">Kto? (${totalStatusReacts})</button>`
              : '');

          const repliesHtml = (replies.length > 0 || (isExp && canPost))
            ? `<div class="vf-status-replies">`
              + (!isExp && replies.length > 1
                ? `<button type="button" class="vf-status-more-btn" data-vf-status-replies-toggle="${sid}">Pokaż wcześniejsze odpowiedzi (${replies.length - 1})</button>`
                : '')
              + visibleReplies
                .map((rep) => {
                  const rid = Number(rep.id || 0);
                  const rMid = Number(rep.member_id || 0);
                  const rUrl = vfUrl(`/member/${rMid}-${encodeURIComponent(String(rep.author_slug || 'uzytkownik'))}`);
                  const rCol = /^#[0-9a-fA-F]{3,6}$/.test(String(rep.author_color || '')) ? String(rep.author_color) : '';
                  const rFormatted = formatUsernameHtml(rep.author_name || 'Użytkownik', rCol, rep.author_prefix || '', rep.author_suffix || '', rep.author_group_name || '');
                  const canDelRep = viewerId > 0 && (isStaff || viewerId === rMid);
                  return `<div class="vf-status-reply-row">`
                    + `<div class="vf-status-reply-main">`
                    + `<div class="vf-status-reply-meta"><a href="${esc(rUrl)}" class="vf-status-author-link">${rFormatted}</a><span class="vf-status-time">${esc(relTime(rep.created_at))}</span></div>`
                    + `<div class="vf-status-reply-body">${renderStatusTextHtml(rep.content || '')}</div>`
                    + `</div>`
                    + (canDelRep ? `<button type="button" class="vf-status-del-btn" data-vf-status-del-reply="${rid}" title="Usuń odpowiedź" aria-label="Usuń odpowiedź">✕</button>` : '')
                    + `</div>`;
                })
                .join('')
              + (isExp && canPost
                ? `<form class="vf-status-reply-form" data-vf-status-reply-form="${sid}">`
                  + `<input type="text" name="content" maxlength="240" class="vf-input vf-status-reply-input" placeholder="Napisz odpowiedź na status..." required />`
                  + `<button type="submit" class="vf-btn vf-btn-sm">Wyślij</button>`
                  + `</form>`
                : '')
              + `</div>`
            : '';

          const smilePlusSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11v1a10 10 0 1 1-9-10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/><path d="M16 5h6"/><path d="M19 2v6"/></svg>';
          const msgCircleSvg = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>';
          const authorFormattedHtml = formatUsernameHtml(authorName, authorColor, st.author_prefix || '', st.author_suffix || '', st.author_group_name || '');

          return `<article id="vf-status-${sid}" class="vf-status-item" data-status-id="${sid}">`
            + `<div class="vf-status-item-head">`
            + `<div class="vf-status-author">`
            + `<a href="${esc(authorUrl)}" class="vf-status-author-link">${authorFormattedHtml}</a>`
            + (moodInfo ? `<span class="vf-status-mood" style="color:${moodInfo.color};">· ${moodInfo.svg}<span>${esc(moodInfo.label)}</span></span>` : '')
            + `</div>`
            + `<div class="vf-status-head-right"><span class="vf-status-time">${esc(relTime(st.created_at))}</span>`
            + (canDel ? `<button type="button" class="vf-status-del-btn" data-vf-status-delete="${sid}" title="Usuń status" aria-label="Usuń status">✕</button>` : '')
            + `</div></div>`
            + `<p class="vf-status-body">${renderStatusTextHtml(st.content || '')}</p>`
            + `<div class="vf-status-actions-row">`
            + `<div class="vf-chat-reactions vf-status-reacts">`
            + reactsHtml
            + (canReactStatus ? `<button type="button" class="vf-chat-react-plus" data-vf-status-react-toggle="${sid}" aria-haspopup="true" aria-expanded="false" aria-label="Dodaj reakcję" title="Dodaj lub zmień reakcję">${smilePlusSvg}</button>` : '')
            + `</div>`
            + (canPost || replies.length > 0
              ? `<button type="button" class="vf-status-action-btn" data-vf-status-replies-toggle="${sid}">${msgCircleSvg}<span>${replies.length > 0 ? `Odpowiedzi (${replies.length})` : 'Odpowiedz'}</span></button>`
              : '')
            + `</div>`
            + repliesHtml
            + `</article>`;
        })
        .join('');
    };

    const postStatusApi = async (path, params) => {
      const fd = new URLSearchParams();
      fd.set('_csrf', csrfToken);
      if (filterMemberId > 0) fd.set('member_id', String(filterMemberId));
      Object.entries(params).forEach(([k, v]) => fd.set(k, String(v)));
      const res = await fetch(vfUrl(path), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          Accept: 'application/json',
          'X-CSRF-Token': csrfToken,
        },
        body: fd.toString(),
      });
      const data = await res.json().catch(() => ({}));
      if (typeof data.daily_used === 'number' || typeof data.daily_limit === 'number') {
        syncDailyQuota(data.daily_used, data.daily_limit);
      }
      if (!res.ok || !data.ok) {
        if (typeof showToast === 'function') {
          showToast(data.error || 'Nie udało się wykonać akcji.');
        }
        return null;
      }
      if (Array.isArray(data.statuses)) {
        statusesState = data.statuses;
        renderStatuses(typeof data.total_count === 'number' ? data.total_count : undefined);
      }
      return data;
    };

    formEl?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (dailyLimit > 0 && dailyUsed >= dailyLimit) {
        if (typeof showToast === 'function') {
          showToast(`Osiągnięto dzienny limit statusów (${dailyUsed}/${dailyLimit}). Kolejny dodasz jutro.`, 'error');
        }
        return;
      }
      const ta = formEl.querySelector('textarea[name="content"]');
      const moodSel = formEl.querySelector('select[name="mood"]');
      const content = String(ta?.value || '').trim();
      if (!content) return;
      const btn = formEl.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      const data = await postStatusApi('/api/statuses/create', {
        content,
        mood: String(moodSel?.value || 'none'),
      });
      if (btn && !(dailyLimit > 0 && dailyUsed >= dailyLimit)) btn.disabled = false;
      if (data && ta) {
        currentPage = 1;
        renderStatuses(typeof data.total_count === 'number' ? data.total_count : undefined);
        ta.value = '';
        if (moodSel) moodSel.value = 'none';
        syncStatusCharCounter();
        if (typeof showToast === 'function') showToast('Opublikowano aktualizację statusu.');
      }
    });

    statusRoot.addEventListener('click', async (e) => {
      const pageBtn = e.target?.closest?.('[data-vf-status-page]');
      if (pageBtn && !pageBtn.disabled) {
        const nextPage = Number(pageBtn.getAttribute('data-vf-status-page') || 1);
        if (nextPage >= 1 && nextPage <= maxPages && nextPage !== currentPage) {
          currentPage = nextPage;
          closeStatusReactTray();
          closeStatusReactorsPop();
          renderStatuses();
        }
        return;
      }

      const reactorsToggle = e.target?.closest?.('[data-vf-status-reactors-open]');
      if (reactorsToggle) {
        e.stopPropagation();
        const sid = Number(reactorsToggle.getAttribute('data-vf-status-reactors-open') || 0);
        if (sid > 0) openStatusReactorsPop(sid, reactorsToggle);
        return;
      }

      const pickerToggle = e.target?.closest?.('[data-vf-status-react-toggle]');
      if (pickerToggle) {
        e.stopPropagation();
        clearStatusHoverTimers();
        const sid = Number(pickerToggle.getAttribute('data-vf-status-react-toggle') || 0);
        if (openPickerStatusId === sid && !statusFloatTray.hidden) {
          if (statusHoverOpenedAt > 0 && Date.now() - statusHoverOpenedAt < 380) {
            statusHoverOpenedAt = 0;
          } else {
            closeStatusReactTray();
          }
        } else {
          closeStatusReactorsPop();
          openStatusReactTray(sid, pickerToggle, { fromHover: false });
        }
        return;
      }

      const reactBtn = e.target?.closest?.('[data-vf-status-react]');
      if (reactBtn && canPost) {
        const sid = Number(reactBtn.getAttribute('data-vf-status-react') || 0);
        const rid = Number(reactBtn.getAttribute('data-reaction-id') || 0);
        closeStatusReactTray();
        await postStatusApi('/api/statuses/react', { status_id: sid, reaction_id: rid });
        return;
      }

      const repToggle = e.target?.closest?.('[data-vf-status-replies-toggle]');
      if (repToggle) {
        const sid = Number(repToggle.getAttribute('data-vf-status-replies-toggle') || 0);
        if (expandedMap.has(sid)) expandedMap.delete(sid);
        else expandedMap.add(sid);
        renderStatuses();
        return;
      }

      const delStatusBtn = e.target?.closest?.('[data-vf-status-delete]');
      if (delStatusBtn) {
        const sid = Number(delStatusBtn.getAttribute('data-vf-status-delete') || 0);
        closeStatusReactTray();
        await postStatusApi('/api/statuses/delete', { status_id: sid });
        return;
      }

      const delReplyBtn = e.target?.closest?.('[data-vf-status-del-reply]');
      if (delReplyBtn) {
        const rid = Number(delReplyBtn.getAttribute('data-vf-status-del-reply') || 0);
        await postStatusApi('/api/statuses/reply/delete', { reply_id: rid });
      }
    });

    statusRoot.addEventListener('submit', async (e) => {
      const repForm = e.target?.closest?.('[data-vf-status-reply-form]');
      if (!repForm) return;
      e.preventDefault();
      const sid = Number(repForm.getAttribute('data-vf-status-reply-form') || 0);
      const inp = repForm.querySelector('input[name="content"]');
      const content = String(inp?.value || '').trim();
      if (!content) return;
      const btn = repForm.querySelector('button[type="submit"]');
      if (btn) btn.disabled = true;
      expandedMap.add(sid);
      const data = await postStatusApi('/api/statuses/reply', { status_id: sid, content });
      if (btn) btn.disabled = false;
      if (data && inp) inp.value = '';
    });

    renderStatuses();
  });

  // ===== Inteligentne wstępne pobieranie linków (Smart Prefetch) dla szybszej nawigacji =====
  (() => {
    const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
    if (conn && (conn.saveData || /2g/.test(String(conn.effectiveType || '')))) return;
    const prefetched = new Set();
    let prefetchTimer = null;
    const prefetchLink = (anchor) => {
      if (!anchor || prefetched.size >= 15) return;
      const href = anchor.getAttribute('href');
      if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('javascript:')) return;
      if (anchor.hasAttribute('download') || anchor.target === '_blank') return;
      let parsedUrl;
      try {
        parsedUrl = new URL(anchor.href, window.location.href);
      } catch {
        return;
      }
      if (parsedUrl.origin !== window.location.origin) return;
      if (!/^\/(forum\/|topic\/|member\/|members|activity|donations|online)/.test(parsedUrl.pathname)) return;
      if (parsedUrl.href === window.location.href || prefetched.has(parsedUrl.href)) return;
      prefetched.add(parsedUrl.href);
      const link = document.createElement('link');
      link.rel = 'prefetch';
      link.as = 'document';
      link.href = parsedUrl.href;
      document.head.appendChild(link);
    };
    document.addEventListener('pointerenter', (e) => {
      const a = e.target?.closest?.('a[href]');
      if (!a) return;
      clearTimeout(prefetchTimer);
      prefetchTimer = setTimeout(() => prefetchLink(a), 85);
    }, { capture: true, passive: true });
    document.addEventListener('touchstart', (e) => {
      const a = e.target?.closest?.('a[href]');
      if (a) prefetchLink(a);
    }, { capture: true, passive: true });
  })();

  // ===== Wyszukiwarka sekcji bocznego menu ACP =====
  const acpNavRoot = document.querySelector('[data-vf-acp-nav]');
  if (acpNavRoot) {
    const searchInput = acpNavRoot.querySelector('[data-vf-acp-nav-search]');
    const groups = Array.from(acpNavRoot.querySelectorAll('[data-vf-acp-nav-group]'));
    const emptyMsg = acpNavRoot.querySelector('[data-vf-acp-nav-empty]');
    if (searchInput) {
      searchInput.addEventListener('input', () => {
        const q = searchInput.value.trim().toLowerCase();
        let totalVisible = 0;
        groups.forEach((grp) => {
          const links = Array.from(grp.querySelectorAll('[data-vf-acp-nav-item]'));
          let visibleInGrp = 0;
          links.forEach((link) => {
            const hay = (link.getAttribute('data-vf-acp-nav-item') || link.textContent || '').toLowerCase();
            const show = q === '' || hay.includes(q);
            link.hidden = !show;
            if (show) visibleInGrp += 1;
          });
          grp.hidden = visibleInGrp === 0;
          totalVisible += visibleInGrp;
        });
        if (emptyMsg) emptyMsg.hidden = totalVisible > 0;
      });
    }
  }

  // ===== Szybkie szablony powodów (makra 1-klik) w ModCP =====
  document.addEventListener('click', (e) => {
    const macroBtn = e.target?.closest?.('[data-vf-mod-macro]');
    if (!macroBtn) return;
    const form = macroBtn.closest('form');
    const noteInput = form?.querySelector('textarea[name="note"], input[name="note"]');
    if (noteInput) {
      noteInput.value = macroBtn.getAttribute('data-vf-mod-macro') || '';
      noteInput.focus();
    }
  });

  // Prefetcher linków działa powyżej (pojedyncza instancja bez duplikacji nasłuchów)

  // Pomocnik w ACP: automatyczne podpowiadanie domyślnego portu, koloru i inteligentne rozbijanie IP:PORT
  const protoSel = document.querySelector('[data-vf-gameq-proto]');
  const hostInput = document.querySelector('[data-vf-gameq-host]');
  const portInput = document.querySelector('[data-vf-gameq-port]');
  const qPortInput = document.querySelector('[data-vf-gameq-qport]');
  const colorInput = document.querySelector('[data-vf-gameq-color]');
  if (protoSel) {
    protoSel.addEventListener('change', () => {
      const opt = protoSel.options[protoSel.selectedIndex];
      if (!opt) return;
      const defPort = opt.getAttribute('data-default-port');
      const defColor = opt.getAttribute('data-default-color');
      if (defPort && portInput) portInput.value = defPort;
      if (defPort && qPortInput) qPortInput.value = defPort;
      if (defColor && colorInput) colorInput.value = defColor;
    });
  }
  if (hostInput) {
    const splitHostPort = () => {
      const cleaned = hostInput.value.trim().replace(/^(?:steam:\/\/connect\/|fivem:\/\/connect\/|ts3server:\/\/|https?:\/\/)/i, '').replace(/\/.*$/, '');
      const m = cleaned.match(/^([a-z0-9.-]+):(\d{2,5})$/i);
      if (m) {
        const parsedPort = Number(m[2]);
        if (parsedPort >= 1024 && parsedPort <= 65535) {
          hostInput.value = m[1];
          if (portInput) portInput.value = String(parsedPort);
          if (qPortInput) qPortInput.value = String(parsedPort);
        }
      }
    };
    hostInput.addEventListener('change', splitHostPort);
    hostInput.addEventListener('paste', () => setTimeout(splitHostPort, 0));
  }

  // Szybki podgląd tematu (Quick Topic Preview Modal)
  const tpModal = document.querySelector('[data-vf-topic-preview-modal]');
  if (tpModal) {
    const tpTitle = tpModal.querySelector('[data-vf-tp-title]');
    const tpMeta = tpModal.querySelector('[data-vf-tp-meta]');
    const tpBadges = tpModal.querySelector('[data-vf-tp-badges]');
    const tpStats = tpModal.querySelector('[data-vf-tp-stats]');
    const tpTags = tpModal.querySelector('[data-vf-tp-tags]');
    const tpOpen = tpModal.querySelector('[data-vf-tp-open]');

    const closeTpModal = () => { vfAnimateHideModal(tpModal); };
    tpModal.querySelectorAll('[data-vf-tp-close]').forEach((b) => b.addEventListener('click', closeTpModal));
    tpModal.addEventListener('click', (e) => { if (e.target === tpModal) closeTpModal(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !tpModal.hidden) closeTpModal(); });

    document.addEventListener('click', (e) => {
      const btn = e.target?.closest?.('[data-vf-topic-preview]');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();
      const title = btn.getAttribute('data-preview-title') || 'Temat';
      const url = btn.getAttribute('data-preview-url') || '#';
      const author = btn.getAttribute('data-preview-author') || 'Użytkownik';
      const dateStr = btn.getAttribute('data-preview-date') || '';
      const replies = Number(btn.getAttribute('data-preview-replies') || '0');
      const views = Number(btn.getAttribute('data-preview-views') || '0');
      const prefix = btn.getAttribute('data-preview-prefix') || '';
      const isSolved = btn.getAttribute('data-preview-solved') === '1';
      const isPinned = btn.getAttribute('data-preview-pinned') === '1';
      const isLocked = btn.getAttribute('data-preview-locked') === '1';
      const hasPoll = btn.getAttribute('data-preview-poll') === '1';
      const tagsRaw = (btn.getAttribute('data-preview-tags') || '').trim();

      if (tpTitle) tpTitle.textContent = title;
      if (tpMeta) tpMeta.textContent = `${author}${dateStr ? ` · ${dateStr}` : ''}`;
      if (tpOpen) tpOpen.setAttribute('href', url);
      if (tpBadges) {
        const bList = [];
        if (prefix) bList.push(`<span class="vf-badge">${esc(prefix)}</span>`);
        if (isPinned) bList.push('<span class="vf-status-icon-badge is-pinned" title="Temat przypięty" aria-label="Temat przypięty"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" x2="12" y1="17" y2="22"/><path d="M5 17h14v-1.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V6h1a2 2 0 0 0 0-4H8a2 2 0 0 0 0 4h1v4.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24Z"/></svg></span>');
        if (isSolved) bList.push('<span class="vf-status-icon-badge is-solved" title="Temat rozwiązany" aria-label="Temat rozwiązany"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg></span>');
        if (isLocked) bList.push('<span class="vf-status-icon-badge is-locked" title="Temat zamknięty" aria-label="Temat zamknięty"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></span>');
        if (hasPoll) bList.push('<span class="vf-badge">Ankieta</span>');
        tpBadges.innerHTML = bList.join('');
      }
      if (tpStats) {
        tpStats.innerHTML = `
          <div class="vf-tp-stat-cell"><span>Odpowiedzi</span><strong>${replies}</strong></div>
          <div class="vf-tp-stat-cell"><span>Wyświetlenia</span><strong>${views}</strong></div>`;
      }
      if (tpTags) {
        const tagsArr = tagsRaw ? tagsRaw.split(/\s+/).filter(Boolean).slice(0, 8) : [];
        tpTags.innerHTML = tagsArr.map((tg) => `<span class="vf-badge">#${esc(tg)}</span>`).join('');
      }
      vfAnimateShowModal(tpModal);
    });
  }

  // ACP RBAC: Szybkie szablony ról (1 kliknięcie) i podświetlanie aktywnych kart modułów
  const rbacForm = document.querySelector('[data-vf-rbac-form]');
  if (rbacForm) {
    const rbacPresets = {
      super: {
        mods: ['overview', 'forums', 'members', 'groups', 'permissions', 'servers', 'donations', 'chat', 'reactions', 'emojis', 'challenges', 'achievements', 'menu', 'customize', 'settings'],
        flags: {
          can_use_chat: true, can_edit_own_chat: true, can_edit_any_chat: true,
          can_delete_own_chat: true, can_delete_any_chat: true, can_ban_chat: true,
          can_unban_chat: true, can_pin_chat: true,
          can_add_mod_note: true, can_edit_mod_note: true, can_delete_mod_note: true,
        },
      },
      mod: {
        mods: ['overview', 'members', 'chat'],
        flags: {
          can_use_chat: true, can_edit_own_chat: true, can_edit_any_chat: true,
          can_delete_own_chat: true, can_delete_any_chat: true, can_ban_chat: true,
          can_unban_chat: true, can_pin_chat: true,
          can_add_mod_note: true, can_edit_mod_note: true, can_delete_mod_note: true,
        },
      },
      servers: {
        mods: ['overview', 'servers'],
        flags: {
          can_use_chat: true, can_edit_own_chat: true, can_edit_any_chat: false,
          can_delete_own_chat: true, can_delete_any_chat: false, can_ban_chat: false,
          can_unban_chat: false, can_pin_chat: false,
          can_add_mod_note: false, can_edit_mod_note: false, can_delete_mod_note: false,
        },
      },
      chatmod: {
        mods: ['chat'],
        flags: {
          can_use_chat: true, can_edit_own_chat: true, can_edit_any_chat: true,
          can_delete_own_chat: true, can_delete_any_chat: true, can_ban_chat: true,
          can_unban_chat: true, can_pin_chat: true,
          can_add_mod_note: false, can_edit_mod_note: false, can_delete_mod_note: false,
        },
      },
      member: {
        mods: [],
        flags: {
          can_use_chat: true, can_edit_own_chat: true, can_edit_any_chat: false,
          can_delete_own_chat: true, can_delete_any_chat: false, can_ban_chat: false,
          can_unban_chat: false, can_pin_chat: false,
          can_add_mod_note: false, can_edit_mod_note: false, can_delete_mod_note: false,
        },
      },
    };

    const masterToggle = rbacForm.querySelector('[data-vf-acp-master-toggle]');
    const modulesWrap = rbacForm.querySelector('[data-vf-acp-modules-wrap]');

    const syncMasterToggle = () => {
      if (!masterToggle || !modulesWrap) return;
      modulesWrap.hidden = !masterToggle.checked;
    };

    const syncCheckCards = () => {
      rbacForm.querySelectorAll('.vf-rbac-check-card input[type="checkbox"]').forEach((cb) => {
        cb.closest('.vf-rbac-check-card')?.classList.toggle('is-checked', cb.checked);
      });
    };

    masterToggle?.addEventListener('change', () => {
      syncMasterToggle();
      if (!masterToggle.checked) {
        rbacForm.querySelectorAll('[data-vf-rbac-mod]').forEach((cb) => {
          if (!cb.disabled) cb.checked = false;
        });
        syncCheckCards();
      } else {
        const anyChecked = Array.from(rbacForm.querySelectorAll('[data-vf-rbac-mod]')).some((cb) => cb.checked);
        if (!anyChecked) {
          const ov = rbacForm.querySelector('[data-vf-rbac-mod="overview"]');
          if (ov && !ov.disabled) ov.checked = true;
          syncCheckCards();
        }
      }
    });

    rbacForm.addEventListener('change', (e) => {
      if (e.target?.matches?.('.vf-rbac-check-card input[type="checkbox"]')) {
        syncCheckCards();
      }
    });

    rbacForm.querySelectorAll('[data-vf-rbac-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-vf-rbac-preset') || '';
        const preset = rbacPresets[key];
        if (!preset) return;
        const hasAcp = Array.isArray(preset.mods) && preset.mods.length > 0;
        if (masterToggle && !masterToggle.disabled) {
          masterToggle.checked = hasAcp;
          syncMasterToggle();
        }
        rbacForm.querySelectorAll('[data-vf-rbac-mod]').forEach((cb) => {
          if (cb.disabled) return;
          const mKey = cb.getAttribute('data-vf-rbac-mod') || '';
          cb.checked = preset.mods.includes(mKey);
        });
        rbacForm.querySelectorAll('[data-vf-rbac-flag]').forEach((cb) => {
          if (cb.disabled) return;
          const fKey = cb.getAttribute('data-vf-rbac-flag') || '';
          if (Object.prototype.hasOwnProperty.call(preset.flags, fKey)) {
            cb.checked = Boolean(preset.flags[fKey]);
          }
        });
        syncCheckCards();
        if (typeof showToast === 'function') {
          showToast('Zastosowano szablon uprawnień — kliknij „Zapisz”, aby zatwierdzić.');
        }
      });
    });
  }

  // ===== Logowanie i Rejestracja: CAPTCHA AJAX refresh, podgląd hasła, siła hasła (delegowane) =====
  document.addEventListener('click', (e) => {
    const btn = e.target?.closest?.('[data-vf-pw-toggle]');
    if (!btn) return;
    const wrap = btn.closest('.vf-pw-wrap');
    const input = wrap ? wrap.querySelector('input') : null;
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    btn.classList.toggle('is-visible', isHidden);
    btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
  });

  const scorePassword = (val) => {
    let s = 0;
    if (val.length >= 8) s += 1;
    if (val.length >= 12) s += 1;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) s += 1;
    if (/[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) s += 1;
    return Math.min(4, s);
  };
  const pwStrengthLabels = ['', 'Słabe hasło', 'Średnie hasło', 'Dobre hasło', 'Silne hasło'];
  document.addEventListener('input', (e) => {
    const input = e.target?.closest?.('[data-vf-pw-strength-input]');
    if (!input) return;
    const scope = input.closest('.vf-auth-field') || input.closest('form') || document;
    const box = scope.querySelector('[data-vf-pw-strength]');
    const label = scope.querySelector('[data-vf-pw-strength-label]');
    if (!box || !label) return;
    const val = String(input.value || '');
    if (!val) {
      box.hidden = true;
      return;
    }
    const lvl = Math.max(1, scorePassword(val));
    box.hidden = false;
    box.setAttribute('data-level', String(lvl));
    label.textContent = pwStrengthLabels[lvl] || '';
  });

  const captchaBox = document.querySelector('[data-vf-captcha-box]');
  if (captchaBox) {
    const refreshBtn = captchaBox.querySelector('[data-vf-captcha-refresh]');
    const svgWrap = captchaBox.querySelector('[data-vf-captcha-svg]');
    const tokenInput = captchaBox.querySelector('[data-vf-captcha-token]');
    const promptEl = captchaBox.querySelector('[data-vf-captcha-prompt]');
    const answerInput = captchaBox.querySelector('input[name="captcha_answer"]');
    refreshBtn?.addEventListener('click', async () => {
      if (refreshBtn.disabled) return;
      refreshBtn.disabled = true;
      try {
        const res = await fetch(vfUrl('/api/captcha/refresh'), { headers: { Accept: 'application/json' } });
        if (!res.ok) return;
        const data = await res.json();
        if (data && data.ok) {
          if (svgWrap && typeof data.svg === 'string') svgWrap.innerHTML = data.svg;
          if (tokenInput && typeof data.token === 'string') tokenInput.value = data.token;
          if (promptEl && typeof data.prompt === 'string') promptEl.textContent = data.prompt;
          if (answerInput) {
            answerInput.value = '';
            answerInput.placeholder = data.type === 'code' ? 'Przepisz kod' : 'Wynik';
            answerInput.focus();
          }
        }
      } catch {
        // Cicha obsługa błędu sieci
      } finally {
        refreshBtn.disabled = false;
      }
    });
  }

  const postsContainer = document.querySelector('[data-vf-posts-container]');

  const replyBoxEl = document.getElementById('reply-box');
  const replyTextarea = replyBoxEl?.querySelector('textarea[data-vf-reply-editor]');

  // ===== Automatyczne zapisywanie szkiców odpowiedzi + skrót Ctrl+Enter =====
  if (replyBoxEl && replyTextarea) {
    const topicIdAttr = replyBoxEl.getAttribute('data-vf-draft-topic');
    const draftKey = topicIdAttr ? `vf_php_draft_topic_${topicIdAttr}` : '';
    const statusWrap = replyBoxEl.querySelector('[data-vf-draft-status]');
    const statusLabel = replyBoxEl.querySelector('[data-vf-draft-label]');
    const clearBtn = replyBoxEl.querySelector('[data-vf-draft-clear]');
    const replyForm = replyBoxEl.querySelector('[data-vf-reply-form]');
    const surface = replyBoxEl.querySelector('.vf-editor-surface');

    const syncDraftUi = (saved, labelText) => {
      if (!statusWrap) return;
      statusWrap.hidden = !saved;
      if (statusLabel && labelText) statusLabel.textContent = labelText;
    };

    if (draftKey) {
      const sanitizeDraftHtml = (rawHtml) => {
        try {
          const doc = new DOMParser().parseFromString(String(rawHtml || '').slice(0, 50000), 'text/html');
          const allowed = new Set(['P','BR','STRONG','B','EM','I','U','S','MARK','H3','H4','UL','OL','LI','BLOCKQUOTE','PRE','CODE','HR','A','SPAN','DIV','DETAILS','SUMMARY','IMG','FIGURE','FIGCAPTION']);
          const walk = (node) => {
            Array.from(node.childNodes).forEach((ch) => {
              if (ch.nodeType !== 1) return;
              const tag = ch.tagName;
              if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'IFRAME' || tag === 'OBJECT' || tag === 'EMBED' || tag === 'SVG' || tag === 'FORM') {
                ch.remove();
                return;
              }
              if (!allowed.has(tag)) {
                const frag = doc.createDocumentFragment();
                while (ch.firstChild) frag.appendChild(ch.firstChild);
                walk(frag);
                ch.replaceWith(frag);
                return;
              }
              Array.from(ch.attributes).forEach((a) => {
                const an = a.name.toLowerCase();
                const av = a.value.trim();
                if (an === 'href' && tag === 'A' && /^(https?:\/\/|mailto:|\/(?![\/\\])|#)/i.test(av)) return;
                if (an === 'src' && tag === 'IMG' && /^(https?:\/\/|\/(?![\/\\]))/i.test(av)) return;
                if (an === 'alt' || an === 'title' || an === 'class') return;
                if (an === 'data-mention-id' && /^\d+$/.test(av)) return;
                ch.removeAttribute(a.name);
              });
              walk(ch);
            });
          };
          walk(doc.body);
          return doc.body.innerHTML;
        } catch {
          return '';
        }
      };

      try {
        const savedDraft = localStorage.getItem(draftKey);
        const currentVal = (surface ? surface.innerHTML : replyTextarea.value).trim();
        if (savedDraft && savedDraft.trim() && !currentVal) {
          const cleanDraft = sanitizeDraftHtml(savedDraft);
          if (cleanDraft) {
            if (surface) {
              surface.innerHTML = cleanDraft;
              surface.dispatchEvent(new Event('input', { bubbles: true }));
            } else {
              replyTextarea.value = cleanDraft;
            }
            syncDraftUi(true, 'Przywrócono szkic');
          }
        }
      } catch {}

      let draftTimer = null;
      const saveDraftNow = () => {
        const val = (surface ? surface.innerHTML : replyTextarea.value).trim();
        const plain = val.replace(/<[^>]+>/g, '').trim();
        try {
          if (plain.length > 0 || /<(img|iframe|video)\b/i.test(val)) {
            localStorage.setItem(draftKey, val);
            syncDraftUi(true, 'Zapisano szkic');
          } else {
            localStorage.removeItem(draftKey);
            syncDraftUi(false);
          }
        } catch {}
      };
      const scheduleDraftSave = () => {
        if (draftTimer) clearTimeout(draftTimer);
        draftTimer = setTimeout(saveDraftNow, 350);
      };

      (surface || replyTextarea).addEventListener('input', scheduleDraftSave);
      clearBtn?.addEventListener('click', () => {
        try { localStorage.removeItem(draftKey); } catch {}
        if (surface) {
          surface.innerHTML = '';
          surface.dispatchEvent(new Event('input', { bubbles: true }));
        }
        replyTextarea.value = '';
        syncDraftUi(false);
      });
      replyForm?.addEventListener('submit', () => {
        try { localStorage.removeItem(draftKey); } catch {}
      });
    }

    (surface || replyTextarea).addEventListener('keydown', (e) => {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter' && replyForm) {
        e.preventDefault();
        if (surface) surface.dispatchEvent(new Event('input', { bubbles: true }));
        replyForm.requestSubmit ? replyForm.requestSubmit() : replyForm.submit();
      }
    });
  }

  // ===== Jednoklikowe kopiowanie bloków kodu (<pre>) obsługiwane jest przez pojedynczy kontroler attachCodeCopyButtons =====

  // ===== Płynne podświetlenie posta docelowego (#post-ID) =====
  const flashTargetPost = (hashVal) => {
    if (!hashVal || !/^#post-\d+$/.test(hashVal)) return;
    const el = document.querySelector(hashVal);
    if (!el) return;
    el.classList.remove('vf-post-flash');
    void el.offsetWidth;
    el.classList.add('vf-post-flash');
    setTimeout(() => el.classList.remove('vf-post-flash'), 1700);
  };
  if (window.location.hash) {
    setTimeout(() => flashTargetPost(window.location.hash), 140);
  }
  window.addEventListener('hashchange', () => flashTargetPost(window.location.hash));
  document.addEventListener('click', (e) => {
    const link = e.target?.closest?.('.vf-permalink-link');
    if (link) {
      const href = link.getAttribute('href') || '';
      if (/^#post-\d+$/.test(href)) {
        flashTargetPost(href);
      }
      return;
    }

    // Globalne kopiowanie IP serwera (np. z karty „Zarządzane serwery” na profilu)
    const copyIpBtn = e.target?.closest?.('[data-vf-copy-ip]');
    if (copyIpBtn && !copyIpBtn.closest('[data-vf-servers-module]')) {
      const ip = copyIpBtn.getAttribute('data-vf-copy-ip') || '';
      if (ip && navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(ip).then(() => {
          copyIpBtn.classList.add('is-copied');
          const lbl = copyIpBtn.querySelector('.vf-srv-ip-label');
          const prev = lbl ? lbl.textContent : '';
          if (lbl) lbl.textContent = 'Skopiowano!';
          setTimeout(() => {
            copyIpBtn.classList.remove('is-copied');
            if (lbl && prev) lbl.textContent = prev;
          }, 1500);
          if (typeof showToast === 'function') showToast(`Skopiowano adres serwera: ${ip}`);
        }).catch(() => {});
      }
    }
  });

  // ===== v6.0: Globalny portalowy Floating Tooltip (wyłączony na urządzeniach mobilnych i dotykowych) =====
  (() => {
    const isMobileOrTouch = () =>
      (typeof window.matchMedia === 'function' &&
        window.matchMedia('(hover: none), (pointer: coarse), (max-width: 768px)').matches) ||
      window.innerWidth <= 768;

    const tipEl = document.createElement('div');
    tipEl.className = 'vf-floating-tooltip';
    tipEl.setAttribute('role', 'tooltip');
    tipEl.hidden = true;
    document.body.appendChild(tipEl);
    document.documentElement.classList.add('vf-tip-portal');

    let activeEl = null;

    const hideTip = () => {
      activeEl = null;
      tipEl.classList.remove('is-visible', 'is-below');
      tipEl.hidden = true;
    };

    const positionTip = (el) => {
      if (isMobileOrTouch() || !el || !document.body.contains(el)) {
        hideTip();
        return;
      }
      const text = (el.getAttribute('data-tooltip') || '').trim();
      if (!text) {
        hideTip();
        return;
      }
      tipEl.textContent = text;
      tipEl.hidden = false;
      tipEl.style.left = '0px';
      tipEl.style.top = '0px';

      const rect = el.getBoundingClientRect();
      const tipRect = tipEl.getBoundingClientRect();
      const margin = 8;
      const gap = 8;

      let left = rect.left + rect.width / 2 - tipRect.width / 2;
      left = Math.max(margin, Math.min(window.innerWidth - tipRect.width - margin, left));

      let top = rect.top - tipRect.height - gap;
      let below = false;
      if (top < margin) {
        top = rect.bottom + gap;
        below = true;
      }
      if (top + tipRect.height > window.innerHeight - margin) {
        top = Math.max(margin, window.innerHeight - tipRect.height - margin);
      }

      tipEl.style.left = `${Math.round(left)}px`;
      tipEl.style.top = `${Math.round(top)}px`;
      tipEl.classList.toggle('is-below', below);
      tipEl.classList.add('is-visible');
    };

    const showTipFor = (target) => {
      if (isMobileOrTouch()) {
        hideTip();
        return;
      }
      const trigger = target?.closest?.('[data-tooltip]');
      if (!trigger) return;
      const text = (trigger.getAttribute('data-tooltip') || '').trim();
      if (!text) return;
      activeEl = trigger;
      positionTip(trigger);
    };

    document.addEventListener('pointerover', (e) => {
      if (e.pointerType && e.pointerType !== 'mouse') return;
      if (isMobileOrTouch()) return;
      showTipFor(e.target);
    });
    document.addEventListener('pointerout', (e) => {
      if (!activeEl) return;
      const related = e.relatedTarget;
      if (related && activeEl.contains(related)) return;
      const nextTip = related?.closest?.('[data-tooltip]');
      if (nextTip && !isMobileOrTouch()) {
        showTipFor(nextTip);
        return;
      }
      hideTip();
    });
    document.addEventListener('touchstart', hideTip, { passive: true });
    document.addEventListener('focusin', (e) => {
      if (isMobileOrTouch()) return;
      showTipFor(e.target);
    });
    document.addEventListener('focusout', () => hideTip());
    window.addEventListener('scroll', hideTip, { capture: true, passive: true });
    window.addEventListener('resize', hideTip, { passive: true });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') hideTip();
    });
  })();

  // ===== v5.9: ACP Wyszukiwarka wielu właścicieli serwera ([data-vf-owner-picker]) =====
  document.querySelectorAll('[data-vf-owner-picker]').forEach((pickerRoot) => {
    const maxOwners = Math.max(1, Math.min(8, Number(pickerRoot.getAttribute('data-max-owners') || 8)));
    const boxEl = pickerRoot.querySelector('[data-vf-owner-box]');
    const chipsEl = pickerRoot.querySelector('[data-vf-owner-chips]');
    const inputEl = pickerRoot.querySelector('[data-vf-owner-input]');
    const hiddenEl = pickerRoot.querySelector('[data-vf-owner-hidden]');
    const dropdownEl = pickerRoot.querySelector('[data-vf-owner-dropdown]');
    const countEl = pickerRoot.querySelector('[data-vf-owner-count]');
    if (!boxEl || !chipsEl || !inputEl || !hiddenEl || !dropdownEl) return;

    let selected = [];
    try {
      const parsed = JSON.parse(pickerRoot.getAttribute('data-initial-owners') || '[]');
      if (Array.isArray(parsed)) {
        const seen = new Set();
        parsed.forEach((o) => {
          const id = Number(o?.id || 0);
          const username = String(o?.username || '').trim();
          if (id <= 0 || !username || seen.has(id) || selected.length >= maxOwners) return;
          seen.add(id);
          const color = /^#[0-9a-fA-F]{3,6}$/.test(String(o?.group_color || '')) ? String(o.group_color) : '#2563eb';
          const ava = String(o?.avatar_url || '').trim();
          const safeAva = ava && (/^https?:\/\//i.test(ava) || (ava.startsWith('/') && !ava.startsWith('//'))) ? ava : '';
          selected.push({
            id,
            username,
            avatar_url: safeAva,
            group_color: color,
            group_name: String(o?.group_name || 'Użytkownik'),
          });
        });
      }
    } catch {
      selected = [];
    }

    let suggestions = [];
    let activeIndex = -1;
    let searchTimer = null;
    let activeAbort = null;

    const closeDropdown = () => {
      dropdownEl.hidden = true;
      dropdownEl.innerHTML = '';
      suggestions = [];
      activeIndex = -1;
    };

    const renderSelected = () => {
      chipsEl.innerHTML = selected
        .map((o) => {
          const init = o.username.slice(0, 1).toUpperCase();
          return `<span class="vf-owner-picker-chip" data-owner-id="${o.id}">`
            + `<span class="vf-owner-picker-ava" style="${o.avatar_url ? '' : `background:${esc(o.group_color)};`}">${o.avatar_url ? `<img src="${esc(o.avatar_url)}" alt="">` : esc(init)}</span>`
            + `<span class="vf-owner-picker-name" style="color:${esc(o.group_color)};">${esc(o.username)}</span>`
            + `<button type="button" class="vf-owner-picker-rm" data-remove-owner="${o.id}" aria-label="Usuń właściciela ${esc(o.username)}">×</button>`
            + `</span>`;
        })
        .join('');

      hiddenEl.innerHTML = selected
        .map((o) => `<input type="hidden" name="owner_user_ids[]" value="${o.id}">`)
        .join('');

      if (countEl) {
        countEl.textContent = `${selected.length}/${maxOwners}`;
      }
      const atLimit = selected.length >= maxOwners;
      inputEl.disabled = atLimit;
      inputEl.placeholder = atLimit
        ? `Osiągnięto limit ${maxOwners} właścicieli`
        : 'Wpisz nick użytkownika (np. Marek, Anna)...';
    };

    const renderDropdown = () => {
      if (selected.length >= maxOwners) {
        closeDropdown();
        return;
      }
      if (suggestions.length === 0) {
        const q = inputEl.value.trim();
        if (q.length === 0) {
          closeDropdown();
          return;
        }
        dropdownEl.innerHTML = '<div class="vf-owner-picker-empty">Brak pasujących użytkowników.</div>';
        dropdownEl.hidden = false;
        return;
      }
      dropdownEl.innerHTML = suggestions
        .map((u, idx) => {
          const init = u.username.slice(0, 1).toUpperCase();
          return `<button type="button" role="option" class="vf-owner-picker-option${idx === activeIndex ? ' is-active' : ''}" data-pick-idx="${idx}">`
            + `<span class="vf-owner-picker-ava" style="${u.avatar_url ? '' : `background:${esc(u.group_color)};`}">${u.avatar_url ? `<img src="${esc(u.avatar_url)}" alt="">` : esc(init)}</span>`
            + `<span class="vf-owner-picker-opt-main"><strong style="color:${esc(u.group_color)};">${esc(u.username)}</strong><small class="vf-muted">${esc(u.group_name)}</small></span>`
            + `<span class="vf-owner-picker-add-lbl">+ Dodaj</span>`
            + `</button>`;
        })
        .join('');
      dropdownEl.hidden = false;
    };

    const addOwner = (u) => {
      if (!u || selected.length >= maxOwners) return;
      if (selected.some((s) => s.id === u.id)) return;
      selected.push(u);
      inputEl.value = '';
      renderSelected();
      closeDropdown();
      if (selected.length < maxOwners) inputEl.focus();
    };

    const fetchSuggestions = async (query) => {
      if (selected.length >= maxOwners) {
        closeDropdown();
        return;
      }
      if (activeAbort) {
        try { activeAbort.abort(); } catch {}
      }
      activeAbort = new AbortController();
      try {
        const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(query)}&limit=8`), {
          headers: { Accept: 'application/json' },
          signal: activeAbort.signal,
        });
        if (!res.ok) return;
        const data = await res.json();
        const items = Array.isArray(data?.items) ? data.items : (Array.isArray(data?.members) ? data.members : []);
        const chosenIds = new Set(selected.map((s) => s.id));
        suggestions = items
          .map((m) => {
            const id = Number(m?.id || 0);
            const username = String(m?.username || '').trim();
            if (id <= 0 || !username || chosenIds.has(id)) return null;
            const color = /^#[0-9a-fA-F]{3,6}$/.test(String(m?.group_color || '')) ? String(m.group_color) : '#2563eb';
            const ava = String(m?.avatar_url || '').trim();
            const safeAva = ava && (/^https?:\/\//i.test(ava) || (ava.startsWith('/') && !ava.startsWith('//'))) ? ava : '';
            return {
              id,
              username,
              avatar_url: safeAva,
              group_color: color,
              group_name: String(m?.group_name || 'Użytkownik'),
            };
          })
          .filter(Boolean);
        activeIndex = suggestions.length > 0 ? 0 : -1;
        renderDropdown();
      } catch (err) {
        if (err && err.name === 'AbortError') return;
      }
    };

    const scheduleSearch = () => {
      if (searchTimer) clearTimeout(searchTimer);
      const q = inputEl.value.trim();
      searchTimer = setTimeout(() => fetchSuggestions(q), 150);
    };

    boxEl.addEventListener('click', (e) => {
      const rmBtn = e.target?.closest?.('[data-remove-owner]');
      if (rmBtn) {
        const rmId = Number(rmBtn.getAttribute('data-remove-owner') || 0);
        selected = selected.filter((s) => s.id !== rmId);
        renderSelected();
        if (!inputEl.disabled) inputEl.focus();
        return;
      }
      const optBtn = e.target?.closest?.('[data-pick-idx]');
      if (optBtn) {
        const idx = Number(optBtn.getAttribute('data-pick-idx') || -1);
        if (idx >= 0 && suggestions[idx]) addOwner(suggestions[idx]);
        return;
      }
      if (!inputEl.disabled) inputEl.focus();
    });

    inputEl.addEventListener('input', scheduleSearch);
    inputEl.addEventListener('focus', () => {
      if (selected.length < maxOwners) scheduleSearch();
    });
    inputEl.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowDown') {
        if (suggestions.length > 0) {
          e.preventDefault();
          activeIndex = (activeIndex + 1) % suggestions.length;
          renderDropdown();
        }
      } else if (e.key === 'ArrowUp') {
        if (suggestions.length > 0) {
          e.preventDefault();
          activeIndex = (activeIndex - 1 + suggestions.length) % suggestions.length;
          renderDropdown();
        }
      } else if (e.key === 'Enter') {
        if (!dropdownEl.hidden && activeIndex >= 0 && suggestions[activeIndex]) {
          e.preventDefault();
          addOwner(suggestions[activeIndex]);
        }
      } else if (e.key === 'Escape') {
        closeDropdown();
      } else if (e.key === 'Backspace' && inputEl.value === '' && selected.length > 0) {
        selected.pop();
        renderSelected();
      }
    });

    document.addEventListener('click', (e) => {
      if (!pickerRoot.contains(e.target)) closeDropdown();
    });

    renderSelected();
  });

  // ===== v6.1: Szybkie wypełnianie formularza bana IP z tabeli użytkowników w ACP =====
  (() => {
    const ipInput = document.querySelector('[data-vf-ip-ban-input]');
    if (!ipInput) return;
    document.querySelectorAll('[data-vf-prefill-ip]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const ip = (btn.getAttribute('data-vf-prefill-ip') || '').trim();
        if (!ip) return;
        ipInput.value = ip;
        ipInput.focus();
        const section = document.getElementById('vf-ip-ban-section');
        if (section) section.scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
    });
  })();

  // ===== v6.2: Rozwijane podgrupy w legendzie grup społeczności =====
  document.addEventListener('click', (e) => {
    const toggleBtn = e.target?.closest?.('[data-vf-legend-toggle]');
    if (toggleBtn) {
      const gid = toggleBtn.getAttribute('data-vf-legend-toggle') || '';
      const panel = document.querySelector(`[data-vf-legend-panel="${CSS.escape(gid)}"]`);
      if (!panel) return;
      const willOpen = panel.hidden;
      panel.hidden = !willOpen;
      toggleBtn.classList.toggle('is-expanded', willOpen);
      toggleBtn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      return;
    }

    const copyIpBtn = e.target?.closest?.('[data-vf-copy-ip]');
    if (copyIpBtn) {
      const ipVal = (copyIpBtn.getAttribute('data-vf-copy-ip') || '').trim();
      if (!ipVal) return;
      const done = () => {
        const orig = copyIpBtn.getAttribute('data-orig-label') || copyIpBtn.textContent || 'Kopiuj';
        copyIpBtn.setAttribute('data-orig-label', orig);
        copyIpBtn.textContent = 'Skopiowano';
        setTimeout(() => { copyIpBtn.textContent = orig; }, 1600);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(ipVal).then(done).catch(() => {});
      } else {
        const ta = document.createElement('textarea');
        ta.value = ipVal;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); done(); } catch {}
        ta.remove();
      }
    }
  });

  // ===== v6.2: Pływający przycisk "Odpowiedz" w długich tematach =====
  (() => {
    const jumpReplyBtn = document.querySelector('[data-vf-jump-reply]');
    const replyBox = document.getElementById('reply-box');
    if (!jumpReplyBtn || !replyBox) return;
    const floatingDock = document.querySelector('[data-vf-floating-dock]');
    if (floatingDock && floatingDock.parentElement !== document.body) {
      document.body.appendChild(floatingDock);
    }
    const scrollTopAnchor = floatingDock?.querySelector('[data-vf-scroll-top]') || document.querySelector('[data-vf-scroll-top]');
    if (floatingDock) {
      if (scrollTopAnchor && scrollTopAnchor.parentElement !== floatingDock) {
        floatingDock.appendChild(scrollTopAnchor);
      }
      if (scrollTopAnchor && scrollTopAnchor.parentElement === floatingDock) {
        floatingDock.insertBefore(jumpReplyBtn, scrollTopAnchor);
      } else {
        floatingDock.appendChild(jumpReplyBtn);
      }
    } else if (jumpReplyBtn.parentElement !== document.body) {
      document.body.appendChild(jumpReplyBtn);
    }

    let raf = 0;
    const syncVisibility = () => {
      raf = 0;
      const y = window.scrollY || document.documentElement.scrollTop || 0;
      const rect = replyBox.getBoundingClientRect();
      const replyVisible = rect.top < window.innerHeight - 90 && rect.bottom > 80;
      jumpReplyBtn.hidden = y <= 320 || replyVisible;
    };

    window.addEventListener('scroll', () => {
      if (!raf) raf = requestAnimationFrame(syncVisibility);
    }, { passive: true });
    syncVisibility();

    jumpReplyBtn.addEventListener('click', () => {
      const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      replyBox.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'center' });
      setTimeout(() => {
        const editable = replyBox.querySelector('[contenteditable="true"], textarea');
        if (editable && typeof editable.focus === 'function') editable.focus();
      }, 280);
    });
  })();

  // ===== v6.3: ACP — Podgląd na żywo szablonu e-mail weryfikacji rejestracji =====
  (() => {
    const box = document.querySelector('[data-vf-email-tpl-box]');
    if (!box) return;
    const subjInput = box.querySelector('[data-vf-email-subject]');
    const bodyInput = box.querySelector('[data-vf-email-body]');
    const hoursInput = box.querySelector('[data-vf-email-hours]');
    const resetBtn = box.querySelector('[data-vf-email-tpl-reset]');
    const previewSubj = box.querySelector('[data-vf-email-preview-subj]');
    const previewBody = box.querySelector('[data-vf-email-preview-body]');

    const sanitizeEmailHtml = (rawHtml) => {
      const parser = new DOMParser();
      const doc = parser.parseFromString(String(rawHtml || ''), 'text/html');
      doc.querySelectorAll('script, iframe, object, embed, form, style, link, meta, base').forEach((n) => n.remove());
      doc.querySelectorAll('*').forEach((el) => {
        Array.from(el.attributes).forEach((attr) => {
          const name = attr.name.toLowerCase();
          const val = (attr.value || '').trim();
          if (name.startsWith('on') || name === 'srcdoc') {
            el.removeAttribute(attr.name);
            return;
          }
          if ((name === 'href' || name === 'src') && !/^(https?:\/\/|\/|#|mailto:)/i.test(val)) {
            el.removeAttribute(attr.name);
          }
        });
        if (el.tagName === 'A') {
          el.setAttribute('rel', 'noopener noreferrer');
          el.setAttribute('onclick', 'return false;');
          el.removeAttribute('onclick');
          el.addEventListener('click', (e) => e.preventDefault());
        }
      });
      return doc.body;
    };

    const renderPreview = () => {
      const siteNameInput = document.querySelector('input[name="site_name"]');
      const siteName = (siteNameInput && siteNameInput.value.trim()) || document.title.split('—').pop()?.trim() || 'VeloForum';
      const hours = Math.max(1, Math.min(168, parseInt(hoursInput?.value || '24', 10) || 24));
      const vars = {
        '{{username}}': 'NowyGracz',
        '{{site_name}}': siteName,
        '{{verify_url}}': `${window.location.origin}/verify-email?token=priklad-tokenu-aktywacyjnego`,
        '{{expires_hours}}': String(hours),
        '{{email}}': 'gracz@example.com',
      };
      const replaceVars = (str) => {
        let out = String(str || '');
        Object.keys(vars).forEach((k) => {
          out = out.split(k).join(vars[k]);
        });
        return out;
      };
      if (previewSubj && subjInput) {
        previewSubj.textContent = replaceVars(subjInput.value);
      }
      if (previewBody && bodyInput) {
        const rendered = replaceVars(bodyInput.value);
        previewBody.innerHTML = '';
        const safeBody = sanitizeEmailHtml(rendered);
        while (safeBody.firstChild) {
          previewBody.appendChild(safeBody.firstChild);
        }
        previewBody.querySelectorAll('a').forEach((a) => {
          a.addEventListener('click', (e) => e.preventDefault());
        });
      }
    };

    box.querySelectorAll('[data-vf-insert-email-var]').forEach((chip) => {
      chip.addEventListener('click', () => {
        const token = chip.getAttribute('data-vf-insert-email-var') || '';
        if (!bodyInput || !token) return;
        const start = bodyInput.selectionStart ?? bodyInput.value.length;
        const end = bodyInput.selectionEnd ?? start;
        bodyInput.value = bodyInput.value.slice(0, start) + token + bodyInput.value.slice(end);
        bodyInput.focus();
        bodyInput.setSelectionRange(start + token.length, start + token.length);
        renderPreview();
      });
    });

    resetBtn?.addEventListener('click', () => {
      const defSubj = resetBtn.getAttribute('data-default-subject') || '';
      const defBody = resetBtn.getAttribute('data-default-body') || '';
      if (subjInput && defSubj) subjInput.value = defSubj;
      if (bodyInput && defBody) bodyInput.value = defBody;
      renderPreview();
    });

    subjInput?.addEventListener('input', renderPreview);
    bodyInput?.addEventListener('input', renderPreview);
    hoursInput?.addEventListener('input', renderPreview);
    renderPreview();
  })();

  // ===== v6.3: Dynamiczny licznik nieprzeczytanych w tytule karty przeglądarki =====
  (() => {
    const pmBadge = document.querySelector('[data-vf-pm-badge]');
    const notifBadge = document.querySelector('[data-vf-notif-badge]');
    if (!pmBadge && !notifBadge) return;
    const baseTitle = document.title.replace(/^\(\d+\+?\)\s+/, '');

    const parseBadge = (el) => {
      if (!el || el.hidden) return 0;
      const n = parseInt((el.textContent || '').trim(), 10);
      return Number.isFinite(n) && n > 0 ? n : 0;
    };

    const syncTitle = () => {
      const total = parseBadge(pmBadge) + parseBadge(notifBadge);
      const next = total > 0 ? `(${total > 99 ? '99+' : total}) ${baseTitle}` : baseTitle;
      if (document.title !== next) document.title = next;
    };

    syncTitle();
    if (typeof MutationObserver !== 'undefined') {
      const mo = new MutationObserver(syncTitle);
      if (pmBadge) mo.observe(pmBadge, { childList: true, characterData: true, attributes: true, subtree: true });
      if (notifBadge) mo.observe(notifBadge, { childList: true, characterData: true, attributes: true, subtree: true });
    }
  })();

  // ===== v6.4: Szablony moderacyjne (ACP + widoki tematów) =====
  (() => {
    // 1. Wstawianie zmiennych {{...}} do edytora WYSIWYG w ACP
    document.querySelectorAll('[data-vf-modtpl-insert-var]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const token = btn.getAttribute('data-vf-modtpl-insert-var') || '';
        if (!token) return;
        const form = btn.closest('form');
        const surface = form?.querySelector('.vf-editor-surface');
        const textarea = form?.querySelector('textarea[data-vf-modtpl-editor]');
        if (surface) {
          surface.focus();
          let inserted = false;
          try {
            inserted = document.execCommand('insertText', false, token);
          } catch {
            inserted = false;
          }
          if (!inserted) {
            surface.appendChild(document.createTextNode(token));
          }
          surface.dispatchEvent(new Event('input', { bubbles: true }));
        } else if (textarea) {
          const start = textarea.selectionStart ?? textarea.value.length;
          const end = textarea.selectionEnd ?? textarea.value.length;
          textarea.value = textarea.value.slice(0, start) + token + textarea.value.slice(end);
          textarea.focus();
          textarea.dispatchEvent(new Event('input', { bubbles: true }));
        }
        showToast(`Wstawiono zmienną ${token}`);
      });
    });

    // 2. Przełącznik zakresu działów w ACP (wszystkie vs wybrane)
    const forumModeRadios = document.querySelectorAll('[data-vf-modtpl-forum-mode]');
    const forumListBox = document.querySelector('[data-vf-modtpl-forum-list]');
    if (forumModeRadios.length > 0 && forumListBox) {
      forumModeRadios.forEach((radio) => {
        radio.addEventListener('change', () => {
          const isSelected = radio.value === 'selected' && radio.checked;
          forumListBox.hidden = !isSelected;
          if (!isSelected) {
            forumListBox.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
              cb.checked = false;
            });
          }
        });
      });
    }

    // 3. Szybkie presety grup w ACP
    const groupsGrid = document.querySelector('[data-vf-modtpl-groups-grid]');
    if (groupsGrid) {
      document.querySelectorAll('[data-vf-modtpl-group-preset]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const preset = btn.getAttribute('data-vf-modtpl-group-preset') || '';
          groupsGrid.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
            if (preset === 'all') cb.checked = true;
            else if (preset === 'none') cb.checked = false;
            else if (preset === 'staff') cb.checked = cb.getAttribute('data-is-staff') === '1';
          });
        });
      });
    }

    // 4. Filtrowanie zapisanych szablonów w ACP
    const filterInput = document.querySelector('[data-vf-modtpl-filter]');
    if (filterInput) {
      const rows = Array.from(document.querySelectorAll('[data-vf-modtpl-row]'));
      filterInput.addEventListener('input', () => {
        const q = (filterInput.value || '').trim().toLowerCase();
        rows.forEach((row) => {
          const hay = row.getAttribute('data-vf-modtpl-row') || '';
          row.hidden = q !== '' && !hay.includes(q);
        });
      });
    }

    // 5. Podgląd wyrenderowanej odpowiedzi szablonu w widoku tematu
    document.querySelectorAll('[data-vf-modtpl-preview-toggle]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = btn.getAttribute('data-vf-modtpl-preview-toggle') || '';
        const box = document.querySelector(`[data-vf-modtpl-preview="${CSS.escape(id)}"]`);
        if (!box) return;
        const nextOpen = box.hidden;
        box.hidden = !nextOpen;
        btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
        btn.textContent = nextOpen ? 'Ukryj podgląd' : 'Podgląd';
      });
    });

    // 6. Wstawienie treści szablonu do edytora odpowiedzi (#reply-box) w temacie
    document.querySelectorAll('[data-vf-modtpl-into-reply]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const html = btn.getAttribute('data-html') || '';
        const title = btn.getAttribute('data-title') || 'szablon';
        const replyBox = document.getElementById('reply-box');
        if (!replyBox) return;
        const surface = replyBox.querySelector('.vf-editor-surface');
        const textarea = replyBox.querySelector('textarea[name="content"]');
        if (surface) {
          const frag = sanitizePostPreviewFragment(html);
          const isEmpty = (surface.textContent || '').trim() === '' && !surface.querySelector('img,iframe,video,hr');
          if (isEmpty) {
            surface.innerHTML = '';
          }
          surface.appendChild(frag);
          surface.dispatchEvent(new Event('input', { bubbles: true }));
          surface.focus();
        } else if (textarea) {
          textarea.value = (textarea.value ? textarea.value + '\n' : '') + html;
          textarea.dispatchEvent(new Event('input', { bubbles: true }));
          textarea.focus();
        }
        const panel = document.getElementById('vf-modtpl-panel');
        if (panel) panel.hidden = true;
        const toggleBtn = document.querySelector('[data-vf-toggle-target="vf-modtpl-panel"]');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        replyBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
        showToast(`Wstawiono treść szablonu „${title}” do edytora odpowiedzi.`);
      });
    });
  })();

  // ===== v6.5: Historia ostatnio przeglądanych tematów (localStorage) =====
  (() => {
    const STORAGE_KEY = 'vf_recent_topics';
    const MAX_ITEMS = 6;
    const isSafeTopicUrl = (u) => typeof u === 'string' && /^\/topic\/\d+-[a-z0-9\-_%]+$/i.test(u);

    const loadList = () => {
      try {
        const raw = localStorage.getItem(STORAGE_KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        if (!Array.isArray(parsed)) return [];
        return parsed.filter(
          (item) =>
            item &&
            typeof item === 'object' &&
            typeof item.id === 'number' &&
            typeof item.title === 'string' &&
            isSafeTopicUrl(item.url)
        ).slice(0, MAX_ITEMS);
      } catch {
        return [];
      }
    };

    const saveList = (items) => {
      try {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(items.slice(0, MAX_ITEMS)));
      } catch {}
    };

    // Record current topic page if present
    const topicMetaEl = document.querySelector('[data-vf-recent-topic]');
    let items = loadList();
    if (topicMetaEl) {
      try {
        const meta = JSON.parse(topicMetaEl.getAttribute('data-vf-recent-topic') || '{}');
        if (meta && typeof meta.id === 'number' && typeof meta.title === 'string' && isSafeTopicUrl(meta.url)) {
          items = [
            {
              id: meta.id,
              title: meta.title.slice(0, 140),
              forum_name: typeof meta.forum_name === 'string' ? meta.forum_name.slice(0, 80) : 'Forum',
              url: meta.url,
              ts: Date.now(),
            },
            ...items.filter((x) => x.id !== meta.id),
          ].slice(0, MAX_ITEMS);
          saveList(items);
        }
      } catch {}
    }

    const wrap = document.querySelector('[data-vf-recent-wrap]');
    const trigger = document.querySelector('[data-vf-recent-trigger]');
    const badge = document.querySelector('[data-vf-recent-badge]');
    const popover = document.querySelector('[data-vf-recent-popover]');
    const listEl = document.querySelector('[data-vf-recent-list]');
    const mobileBox = document.querySelector('[data-vf-recent-mobile]');
    const mobileListEl = document.querySelector('[data-vf-recent-mobile-list]');
    const clearBtns = Array.from(document.querySelectorAll('[data-vf-recent-clear]'));

    const buildRows = (container, list, compact) => {
      if (!container) return;
      container.textContent = '';
      if (list.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'vf-muted';
        empty.style.cssText = 'padding:14px;text-align:center;font-size:0.8rem;';
        empty.textContent = 'Brak odwiedzonych tematów w tej przeglądarce.';
        container.appendChild(empty);
        return;
      }
      list.forEach((item) => {
        const a = document.createElement('a');
        a.href = item.url;
        a.className = compact ? 'vf-recent-item is-compact' : 'vf-recent-item';
        const title = document.createElement('span');
        title.className = 'vf-recent-title';
        title.textContent = item.title;
        const forum = document.createElement('span');
        forum.className = 'vf-recent-forum';
        forum.textContent = item.forum_name || 'Forum';
        a.appendChild(title);
        a.appendChild(forum);
        container.appendChild(a);
      });
    };

    const renderRecent = () => {
      if (badge) {
        badge.textContent = String(items.length);
        badge.hidden = items.length === 0;
      }
      clearBtns.forEach((b) => { b.hidden = items.length === 0; });
      buildRows(listEl, items, false);
      if (mobileBox && mobileListEl) {
        mobileBox.hidden = items.length === 0;
        buildRows(mobileListEl, items, true);
      }
    };

    renderRecent();

    const closePopover = () => {
      if (!popover || !trigger) return;
      popover.hidden = true;
      trigger.setAttribute('aria-expanded', 'false');
    };

    if (trigger && popover) {
      trigger.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const willOpen = popover.hidden;
        popover.hidden = !willOpen;
        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      });
      document.addEventListener('click', (e) => {
        if (!popover.hidden && wrap && !wrap.contains(e.target)) {
          closePopover();
        }
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !popover.hidden) {
          closePopover();
        }
      });
    }

    clearBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        items = [];
        saveList([]);
        renderRecent();
        showToast('Wyczyszczono historię ostatnio przeglądanych tematów.');
      });
    });
  })();

  // ===== v6.6: Kopiowanie bloków kodu przeniesione do pojedynczego kontrolera attachCodeCopyButtons =====

  // ===== v6.36: Panel „Przenieś temat do innego działu” (rozwijana lista + podgląd ścieżki) =====
  (() => {
    const panel = document.querySelector('[data-vf-move-panel]');
    if (!panel) return;
    const targetLabel = panel.querySelector('[data-vf-move-target-label]');
    const submitBtn = panel.querySelector('[data-vf-move-submit]');
    const moveSelect = panel.querySelector('select[data-vf-move-select], select[name="target_forum_id"]');

    if (moveSelect) {
      const syncMoveSelect = () => {
        const opt = moveSelect.options[moveSelect.selectedIndex];
        const val = String(moveSelect.value || '').trim();
        const fname = (opt?.getAttribute('data-forum-name') || opt?.textContent || '').replace(/^↳\s*/, '').trim();
        const valid = val !== '' && Number(val) > 0 && !opt?.disabled;
        if (targetLabel) {
          targetLabel.textContent = valid && fname ? fname : 'wybierz dział z listy';
          targetLabel.classList.toggle('is-picked', valid && Boolean(fname));
        }
        if (submitBtn) {
          submitBtn.disabled = !valid;
          submitBtn.textContent = valid && fname ? `Przenieś do „${fname}”` : 'Przenieś temat';
        }
      };
      moveSelect.addEventListener('change', syncMoveSelect);
      syncMoveSelect();
      return;
    }

    const filterInput = panel.querySelector('[data-vf-move-filter]');
    const groups = Array.from(panel.querySelectorAll('[data-vf-move-group]'));
    const emptyEl = panel.querySelector('[data-vf-move-empty]');
    const radios = Array.from(panel.querySelectorAll('input[name="target_forum_id"]'));

    radios.forEach((radio) => {
      radio.addEventListener('change', () => {
        panel.querySelectorAll('[data-vf-move-option]').forEach((opt) => {
          opt.classList.toggle('is-selected', opt.contains(radio) && radio.checked);
        });
        const fname = radio.getAttribute('data-forum-name') || '';
        if (targetLabel && fname) {
          targetLabel.textContent = fname;
          targetLabel.classList.add('is-picked');
        }
        if (submitBtn) {
          submitBtn.disabled = !radio.checked;
          submitBtn.textContent = fname ? `Przenieś do „${fname}”` : 'Przenieś temat';
        }
      });
    });

    if (filterInput) {
      let timer = 0;
      filterInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
          const q = (filterInput.value || '').trim().toLowerCase();
          let anyVisible = false;
          groups.forEach((grp) => {
            const opts = Array.from(grp.querySelectorAll('[data-vf-move-option]'));
            let grpVisible = 0;
            opts.forEach((opt) => {
              const txt = opt.getAttribute('data-search-text') || '';
              const show = !q || txt.includes(q);
              opt.hidden = !show;
              if (show) grpVisible++;
            });
            grp.hidden = grpVisible === 0;
            if (grpVisible > 0) anyVisible = true;
          });
          if (emptyEl) emptyEl.hidden = anyVisible;
        }, 120);
      });
    }
  })();

  // ===== v6.8: Menu „Udostępnij” (Link · Tytuł i link · Markdown) + dopasowanie do ekranu =====
  (() => {
    const wrap = document.querySelector('[data-vf-share-wrap]');
    if (!wrap) return;
    const trigger = wrap.querySelector('[data-vf-share-trigger]');
    const menu = wrap.querySelector('[data-vf-share-menu]');
    if (!trigger || !menu) return;

    const clampShareMenu = () => {
      menu.style.transform = '';
      requestAnimationFrame(() => {
        if (menu.hidden) return;
        const vw = document.documentElement.clientWidth || window.innerWidth;
        const r = menu.getBoundingClientRect();
        let dx = 0;
        if (r.right > vw - 8) dx -= r.right - (vw - 8);
        if (r.left + dx < 8) dx += 8 - (r.left + dx);
        if (Math.abs(dx) > 0.5) menu.style.transform = `translateX(${Math.round(dx)}px)`;
      });
    };

    const closeMenu = () => {
      menu.hidden = true;
      menu.style.transform = '';
      trigger.setAttribute('aria-expanded', 'false');
      trigger.classList.remove('is-active');
    };

    trigger.addEventListener('click', (e) => {
      e.stopPropagation();
      const willOpen = menu.hidden;
      menu.hidden = !willOpen;
      trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
      trigger.classList.toggle('is-active', willOpen);
      if (willOpen) clampShareMenu();
    });

    document.addEventListener('click', (e) => {
      if (!menu.hidden && !wrap.contains(e.target)) closeMenu();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !menu.hidden) closeMenu();
    });

    const copyText = (txt, msg) => {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(txt).then(() => showToast(msg)).catch(() => {});
      } else {
        const ta = document.createElement('textarea');
        ta.value = txt;
        ta.style.cssText = 'position:fixed;opacity:0;';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); showToast(msg); } catch {}
        ta.remove();
      }
    };

    menu.querySelectorAll('[data-vf-share-action]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const action = btn.getAttribute('data-vf-share-action');
        const url = window.location.href.split('#')[0];
        const title = (wrap.getAttribute('data-topic-title') || document.title || 'Temat').replace(/[\[\]]/g, '');
        closeMenu();
        if (action === 'link') {
          copyText(url, 'Skopiowano bezpośredni link do tematu.');
        } else if (action === 'title-link') {
          copyText(`${title} — ${url}`, 'Skopiowano tytuł i link do tematu.');
        } else if (action === 'markdown') {
          copyText(`[${title}](${url})`, 'Skopiowano link w formacie Markdown.');
        }
      });
    });
  })();

  // ===== v6.9: Okno modalne „Kto przeczytał ten temat” + filtr na żywo =====
  (() => {
    const modal = document.querySelector('[data-vf-readers-modal]');
    if (!modal) return;
    const openBtns = Array.from(document.querySelectorAll('[data-vf-readers-open]'));
    const closeBtns = Array.from(modal.querySelectorAll('[data-vf-readers-close]'));
    const input = modal.querySelector('[data-vf-readers-filter]');
    const emptyEl = modal.querySelector('[data-vf-readers-empty]');

    const applyFilter = () => {
      const items = Array.from(modal.querySelectorAll('[data-vf-reader-item]'));
      const q = (input?.value || '').trim().toLowerCase();
      let shown = 0;
      items.forEach((el) => {
        const name = (el.getAttribute('data-reader-name') || '').toLowerCase();
        const match = !q || name.includes(q);
        el.hidden = !match;
        if (match) shown++;
      });
      if (emptyEl) emptyEl.hidden = items.length === 0 || shown > 0;
    };

    const openModal = () => {
      vfAnimateShowModal(modal);
      openBtns.forEach((b) => b.setAttribute('aria-expanded', 'true'));
      if (input) {
        input.value = '';
        applyFilter();
        const wrap = modal.querySelector('[data-vf-readers-search-wrap]');
        if (wrap && !wrap.hidden) {
          setTimeout(() => input.focus(), 40);
        }
      }
    };

    const closeModal = () => {
      if (modal.hidden) return;
      vfAnimateHideModal(modal);
      openBtns.forEach((b) => b.setAttribute('aria-expanded', 'false'));
    };

    openBtns.forEach((b) => b.addEventListener('click', openModal));
    closeBtns.forEach((b) => b.addEventListener('click', closeModal));
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
    input?.addEventListener('input', applyFilter);
  })();

  // ===== v6.30: ACP Menedżer Legendy grup (Dodawanie/Usuwanie, Drag & Drop, ↑/↓, Sortuj wg rangi, Podgląd na żywo) =====
  (() => {
    const list = document.querySelector('[data-vf-legend-mgr-list]');
    if (!list) return;
    const pool = document.querySelector('[data-vf-legend-hidden-pool]');
    const addSelect = document.querySelector('[data-vf-legend-add-select]');
    const addBtn = document.querySelector('[data-vf-legend-add-btn]');
    const emptyNote = document.querySelector('[data-vf-legend-empty]');
    const previewBox = document.querySelector('[data-vf-legend-preview]');
    const previewMeta = document.querySelector('[data-vf-legend-preview-meta]');
    const sortRankBtn = document.querySelector('[data-vf-legend-sort-rank]');
    let expandedPreviewIds = new Set();

    const getRows = () => Array.from(list.querySelectorAll('[data-vf-legend-row]'));
    const getPoolRows = () => (pool ? Array.from(pool.querySelectorAll('[data-vf-legend-row]')) : []);

    const syncAddPicker = () => {
      if (!addSelect) return;
      const poolRows = getPoolRows();
      addSelect.innerHTML = '';
      const placeholder = document.createElement('option');
      placeholder.value = '';
      placeholder.textContent = poolRows.length === 0
        ? 'Wszystkie grupy są już w legendzie'
        : '— Wybierz grupę, aby dodać ją do legendy —';
      addSelect.appendChild(placeholder);
      poolRows.forEach((row) => {
        const opt = document.createElement('option');
        opt.value = row.getAttribute('data-group-id') || '';
        opt.textContent = row.getAttribute('data-group-name') || 'Grupa';
        addSelect.appendChild(opt);
      });
      if (addBtn) addBtn.disabled = poolRows.length === 0;
    };

    const syncOrderAndPreview = () => {
      const rows = getRows();
      const visibleItems = [];
      rows.forEach((row, idx) => {
        const pos = idx + 1;
        const orderInput = row.querySelector('[data-vf-legend-order]');
        const visInput = row.querySelector('[data-vf-legend-visible-input]');
        const posBadge = row.querySelector('[data-vf-legend-pos]');
        const parentSel = row.querySelector('[data-vf-legend-parent]');
        if (orderInput) orderInput.value = String(pos);
        if (visInput) visInput.value = '1';
        if (posBadge) posBadge.textContent = `#${pos}`;
        const upBtn = row.querySelector('[data-vf-legend-move="up"]');
        const downBtn = row.querySelector('[data-vf-legend-move="down"]');
        if (upBtn) upBtn.disabled = idx === 0;
        if (downBtn) downBtn.disabled = idx === rows.length - 1;
        visibleItems.push({
          id: Number(row.getAttribute('data-group-id') || '0'),
          name: row.getAttribute('data-group-name') || 'Grupa',
          color: row.getAttribute('data-group-color') || '#2563eb',
          prefix: row.getAttribute('data-group-prefix') || '',
          suffix: row.getAttribute('data-group-suffix') || '',
          parentId: Number(parentSel?.value || '0'),
        });
      });

      getPoolRows().forEach((row) => {
        const orderInput = row.querySelector('[data-vf-legend-order]');
        const visInput = row.querySelector('[data-vf-legend-visible-input]');
        if (orderInput) orderInput.value = '999';
        if (visInput) visInput.value = '0';
      });

      if (emptyNote) emptyNote.hidden = rows.length > 0;
      syncAddPicker();

      if (previewMeta) {
        previewMeta.textContent = `${visibleItems.length} widocznych grup`;
      }
      if (!previewBox) return;

      const byId = new Map(visibleItems.map((g) => [g.id, g]));
      const childrenMap = new Map();
      const topGroups = [];
      visibleItems.forEach((g) => {
        if (g.parentId > 0 && g.parentId !== g.id && byId.has(g.parentId)) {
          if (!childrenMap.has(g.parentId)) childrenMap.set(g.parentId, []);
          childrenMap.get(g.parentId).push(g);
        } else {
          topGroups.push(g);
        }
      });

      if (topGroups.length === 0) {
        previewBox.innerHTML = '<span class="vf-muted" style="font-size:0.82rem;">Żadna grupa nie jest obecnie widoczna w legendzie.</span>';
        return;
      }

      previewBox.innerHTML = '';
      topGroups.forEach((g, idx) => {
        const subs = childrenMap.get(g.id) || [];
        const wrap = document.createElement('span');
        wrap.className = 'vf-legend-preview-item';
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'vf-legend-preview-chip';
        const isOpen = expandedPreviewIds.has(g.id);
        btn.innerHTML = `${formatUsernameHtml(g.name, g.color, g.prefix, g.suffix, g.name)}${subs.length > 0 ? `<span class="vf-muted" style="font-size:0.72rem;margin-left:3px;">${isOpen ? '▴' : '▾'}</span>` : ''}`;
        if (subs.length > 0) {
          btn.addEventListener('click', () => {
            if (expandedPreviewIds.has(g.id)) expandedPreviewIds.delete(g.id);
            else expandedPreviewIds.add(g.id);
            syncOrderAndPreview();
          });
        }
        wrap.appendChild(btn);
        if (subs.length > 0 && isOpen) {
          const subWrap = document.createElement('span');
          subWrap.className = 'vf-legend-preview-subs';
          subs.forEach((sg) => {
            const sEl = document.createElement('span');
            sEl.className = 'vf-legend-preview-subchip';
            sEl.innerHTML = `${formatUsernameHtml(sg.name, sg.color, sg.prefix, sg.suffix, sg.name)}`;
            subWrap.appendChild(sEl);
          });
          wrap.appendChild(subWrap);
        }
        previewBox.appendChild(wrap);
        if (idx < topGroups.length - 1) {
          const dot = document.createElement('span');
          dot.className = 'vf-muted';
          dot.textContent = '·';
          dot.setAttribute('aria-hidden', 'true');
          previewBox.appendChild(dot);
        }
      });
    };

    addBtn?.addEventListener('click', () => {
      if (!addSelect || !pool) return;
      const gid = addSelect.value;
      if (!gid) {
        showToast('Wybierz grupę z listy, aby dodać ją do legendy.');
        return;
      }
      const target = pool.querySelector(`[data-vf-legend-row][data-group-id="${CSS.escape(gid)}"]`);
      if (!target) return;
      list.appendChild(target);
      syncOrderAndPreview();
      showToast(`Dodano grupę „${target.getAttribute('data-group-name') || ''}” do legendy.`);
    });

    list.addEventListener('click', (e) => {
      const remBtn = e.target.closest('[data-vf-legend-remove]');
      if (remBtn && pool) {
        const row = remBtn.closest('[data-vf-legend-row]');
        if (!row) return;
        pool.appendChild(row);
        syncOrderAndPreview();
        showToast(`Usunięto grupę „${row.getAttribute('data-group-name') || ''}” z legendy (kliknij Zapisz, aby zatwierdzić).`);
        return;
      }
      const btn = e.target.closest('[data-vf-legend-move]');
      if (!btn) return;
      const row = btn.closest('[data-vf-legend-row]');
      if (!row) return;
      const dir = btn.getAttribute('data-vf-legend-move');
      if (dir === 'up' && row.previousElementSibling) {
        list.insertBefore(row, row.previousElementSibling);
        syncOrderAndPreview();
      } else if (dir === 'down' && row.nextElementSibling) {
        list.insertBefore(row.nextElementSibling, row);
        syncOrderAndPreview();
      }
    });

    list.addEventListener('change', (e) => {
      if (e.target.matches('[data-vf-legend-parent]')) {
        syncOrderAndPreview();
      }
    });

    let draggedRow = null;
    list.addEventListener('dragstart', (e) => {
      const row = e.target.closest('[data-vf-legend-row]');
      if (!row) return;
      draggedRow = row;
      row.classList.add('is-dragging');
      if (e.dataTransfer) {
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', row.getAttribute('data-group-id') || '');
      }
    });
    list.addEventListener('dragend', () => {
      if (draggedRow) draggedRow.classList.remove('is-dragging');
      draggedRow = null;
      getRows().forEach((r) => r.classList.remove('is-drag-over'));
      syncOrderAndPreview();
    });
    list.addEventListener('dragover', (e) => {
      if (!draggedRow) return;
      e.preventDefault();
      const targetRow = e.target.closest('[data-vf-legend-row]');
      if (!targetRow || targetRow === draggedRow) return;
      const rect = targetRow.getBoundingClientRect();
      const before = e.clientY < rect.top + rect.height / 2;
      list.insertBefore(draggedRow, before ? targetRow : targetRow.nextSibling);
    });

    sortRankBtn?.addEventListener('click', () => {
      const rows = getRows();
      rows.sort((a, b) => {
        const ra = Number(a.getAttribute('data-is-admin') || '0') * 2 + Number(a.getAttribute('data-is-mod') || '0');
        const rb = Number(b.getAttribute('data-is-admin') || '0') * 2 + Number(b.getAttribute('data-is-mod') || '0');
        if (rb !== ra) return rb - ra;
        return (a.getAttribute('data-group-name') || '').localeCompare(b.getAttribute('data-group-name') || '', 'pl');
      });
      rows.forEach((r) => list.appendChild(r));
      syncOrderAndPreview();
      showToast('Posortowano grupy według rangi. Kliknij „Zapisz układ Legendy grup”, aby zatwierdzić.');
    });

    syncOrderAndPreview();
  })();

  // ===== v6.30: ACP Przełącznik pojedynczej grupy w „Grupy i role” =====
  document.querySelectorAll('select[data-vf-group-switcher]').forEach((sel) => {
    sel.addEventListener('change', () => {
      const url = sel.value;
      if (url && url.startsWith('/admin')) {
        window.location.href = url;
      }
    });
  });

  // ===== v6.30: Klikalne kolumny i wiersze macierzy uprawnień (Działy + Grupy i role) =====
  document.querySelectorAll('table[data-vf-perm-matrix]').forEach((table) => {
    const form = table.closest('form');
    const colBtns = Array.from(table.querySelectorAll('[data-vf-perm-col]'));
    const allCheckboxes = () => Array.from(table.querySelectorAll('tbody input[type="checkbox"][data-vf-perm-key]'));

    const syncHeaderStates = () => {
      colBtns.forEach((btn) => {
        const key = btn.getAttribute('data-vf-perm-col');
        if (!key) return;
        const boxes = Array.from(table.querySelectorAll(`tbody input[type="checkbox"][data-vf-perm-key="${CSS.escape(key)}"]`));
        const checked = boxes.filter((b) => b.checked).length;
        btn.classList.toggle('is-all-checked', boxes.length > 0 && checked === boxes.length);
        btn.classList.toggle('is-partial', checked > 0 && checked < boxes.length);
      });
    };

    colBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const key = btn.getAttribute('data-vf-perm-col');
        if (!key) return;
        const boxes = Array.from(table.querySelectorAll(`tbody input[type="checkbox"][data-vf-perm-key="${CSS.escape(key)}"]`));
        if (boxes.length === 0) return;
        const allChecked = boxes.every((b) => b.checked);
        boxes.forEach((b) => {
          b.checked = !allChecked;
        });
        syncHeaderStates();
      });
    });

    table.addEventListener('click', (e) => {
      const rowBtn = e.target.closest('[data-vf-perm-row]');
      if (!rowBtn) return;
      const tr = rowBtn.closest('[data-vf-perm-tr]');
      if (!tr) return;
      const boxes = Array.from(tr.querySelectorAll('input[type="checkbox"][data-vf-perm-key]'));
      if (boxes.length === 0) return;
      const allChecked = boxes.every((b) => b.checked);
      boxes.forEach((b) => {
        b.checked = !allChecked;
      });
      syncHeaderStates();
    });

    form?.querySelector('[data-vf-perm-table-all]')?.addEventListener('click', () => {
      allCheckboxes().forEach((b) => {
        b.checked = true;
      });
      syncHeaderStates();
    });

    form?.querySelector('[data-vf-perm-table-none]')?.addEventListener('click', () => {
      allCheckboxes().forEach((b) => {
        b.checked = false;
      });
      syncHeaderStates();
    });

    table.addEventListener('change', (e) => {
      if (e.target === table || e.target.matches('input[type="checkbox"][data-vf-perm-key]')) {
        syncHeaderStates();
      }
    });

    syncHeaderStates();
  });

  // ===== v6.7: Wklejanie zrzutów ekranu ze schowka (Ctrl+V) prosto do załączników =====
  (() => {
    const forms = Array.from(document.querySelectorAll('form[enctype="multipart/form-data"]'));
    forms.forEach((form) => {
      const fileInput = form.querySelector('input[type="file"][data-vf-attach-input]');
      if (!fileInput || typeof DataTransfer === 'undefined') return;
      form.addEventListener('paste', (e) => {
        const files = Array.from(e.clipboardData?.files || []).filter(
          (f) => /^image\/(png|jpeg|webp|gif)$/i.test(f.type) && f.size > 0 && f.size <= 5 * 1024 * 1024
        );
        if (files.length === 0) return;
        e.preventDefault();
        const dt = new DataTransfer();
        Array.from(fileInput.files || []).slice(0, 5).forEach((existing) => dt.items.add(existing));
        let added = 0;
        for (const imgFile of files) {
          if (dt.items.length >= 5) break;
          const ext = imgFile.type.split('/')[1]?.replace('jpeg', 'jpg') || 'png';
          const named = imgFile.name && imgFile.name !== 'image.png'
            ? imgFile
            : new File([imgFile], `zrzut_${Date.now()}_${added + 1}.${ext}`, { type: imgFile.type });
          dt.items.add(named);
          added++;
        }
        if (added > 0) {
          fileInput.files = dt.files;
          fileInput.dispatchEvent(new Event('change', { bubbles: true }));
          showToast(added === 1 ? 'Dodano wklejony zrzut ekranu do załączników.' : `Dodano ${added} obrazy ze schowka do załączników.`);
        } else {
          showToast('Osiągnięto limit 5 załączników na post.');
        }
      });
    });
  })();

  // ===== v6.5: Szybkie otwieranie Szablonów moderacji (#modtpl i przycisk przy edytorze) =====
  (() => {
    const openModTplPanel = (shouldScroll) => {
      const panel = document.getElementById('vf-modtpl-panel');
      if (!panel) return;
      panel.hidden = false;
      const toggleBtn = document.querySelector('[data-vf-toggle-target="vf-modtpl-panel"]');
      if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
      if (shouldScroll) {
        const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        panel.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth', block: 'start' });
      }
    };

    if (window.location.hash === '#modtpl') {
      openModTplPanel(true);
    }

    document.querySelectorAll('[data-vf-open-modtpl]').forEach((btn) => {
      btn.addEventListener('click', () => openModTplPanel(true));
    });
  })();

  // ===== v6.5: Optymalizacja ACP — mobilny selektor sekcji i skrót klawiszowy "/" =====
  (() => {
    const mobileSelect = document.querySelector('[data-vf-acp-mobile-select]');
    if (mobileSelect) {
      mobileSelect.addEventListener('change', () => {
        const dest = mobileSelect.value || '';
        if (/^\/admin\?tab=[a-z0-9_]+$/i.test(dest)) {
          window.location.assign(dest);
        }
      });
    }

    const acpSearch = document.querySelector('[data-vf-acp-nav-search]');
    if (acpSearch) {
      document.addEventListener('keydown', (e) => {
        if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
        const t = e.target;
        const tag = t && t.tagName ? t.tagName.toUpperCase() : '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || (t && t.isContentEditable)) {
          return;
        }
        e.preventDefault();
        acpSearch.focus();
        acpSearch.select();
      });
    }
  })();

  // ===== v6.13: Moje załączniki — układ siatka/lista, kopiowanie linku i usuwanie grupowe =====
  (() => {
    const root = document.querySelector('[data-vf-myatt-root]');
    if (!root) return;

    const container = root.querySelector('[data-vf-myatt-container]');
    const viewBtns = Array.from(root.querySelectorAll('[data-vf-myatt-view]'));
    const applyView = (mode) => {
      const m = mode === 'grid' ? 'grid' : 'list';
      if (container) {
        container.classList.toggle('is-grid', m === 'grid');
      }
      viewBtns.forEach((b) => {
        const active = b.getAttribute('data-vf-myatt-view') === m;
        b.classList.toggle('is-active', active);
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      try { localStorage.setItem('vf-myatt-view', m); } catch (e) {}
    };
    try {
      const savedView = localStorage.getItem('vf-myatt-view');
      if (savedView === 'grid' || savedView === 'list') applyView(savedView);
    } catch (e) {}
    viewBtns.forEach((b) => {
      b.addEventListener('click', () => applyView(b.getAttribute('data-vf-myatt-view') || 'list'));
    });

    root.querySelectorAll('[data-vf-myatt-copy]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const rel = btn.getAttribute('data-vf-myatt-copy') || '';
        if (!rel) return;
        const fullUrl = rel.startsWith('http') ? rel : `${window.location.origin}${rel}`;
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(fullUrl).catch(() => {});
        }
        const prev = btn.textContent;
        btn.textContent = 'Skopiowano!';
        btn.classList.add('is-copied');
        window.setTimeout(() => {
          btn.textContent = prev || 'Kopiuj link';
          btn.classList.remove('is-copied');
        }, 1600);
      });
    });

    root.querySelectorAll('[data-vf-myatt-single-del]').forEach((form) => {
      const armBtn = form.querySelector('[data-vf-myatt-del-arm]');
      const confBtn = form.querySelector('[data-vf-myatt-del-confirm]');
      if (!armBtn || !confBtn) return;
      let timer = null;
      armBtn.addEventListener('click', () => {
        armBtn.hidden = true;
        confBtn.hidden = false;
        confBtn.focus();
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(() => {
          confBtn.hidden = true;
          armBtn.hidden = false;
        }, 4500);
      });
    });

    const bulkForm = root.querySelector('[data-vf-myatt-bulk-form]');
    if (bulkForm) {
      const checkAll = bulkForm.querySelector('[data-vf-myatt-check-all]');
      const checks = Array.from(root.querySelectorAll('[data-vf-myatt-check]'));
      const bulkActions = bulkForm.querySelector('[data-vf-myatt-bulk-actions]');
      const bulkSummary = bulkForm.querySelector('[data-vf-myatt-bulk-summary]');
      const hiddenBox = bulkForm.querySelector('[data-vf-myatt-hidden-inputs]');
      const armBtn = bulkForm.querySelector('[data-vf-myatt-bulk-arm]');
      const confirmBtn = bulkForm.querySelector('[data-vf-myatt-bulk-confirm]');
      const cancelBtn = bulkForm.querySelector('[data-vf-myatt-bulk-cancel]');

      const fmtSize = (bytes) => {
        if (bytes >= 1024 * 1024) return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
        if (bytes >= 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${bytes} B`;
      };

      const resetBulkArm = () => {
        if (armBtn) armBtn.hidden = false;
        if (confirmBtn) confirmBtn.hidden = true;
        if (cancelBtn) cancelBtn.hidden = true;
      };

      const syncBulk = () => {
        const selected = checks.filter((c) => c.checked);
        const totalSize = selected.reduce((sum, c) => sum + Number(c.getAttribute('data-size') || 0), 0);
        if (checkAll) {
          checkAll.checked = checks.length > 0 && selected.length === checks.length;
          checkAll.indeterminate = selected.length > 0 && selected.length < checks.length;
        }
        if (bulkActions) {
          bulkActions.hidden = selected.length === 0;
        }
        if (bulkSummary) {
          bulkSummary.textContent = `Wybrano: ${selected.length} (${fmtSize(totalSize)})`;
        }
        if (hiddenBox) {
          hiddenBox.innerHTML = '';
          selected.forEach((c) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'attachment_ids[]';
            inp.value = c.value;
            hiddenBox.appendChild(inp);
          });
        }
        checks.forEach((c) => {
          const item = c.closest('[data-vf-myatt-item]');
          if (item) item.classList.toggle('is-selected', c.checked);
        });
        if (selected.length === 0) resetBulkArm();
      };

      if (checkAll) {
        checkAll.addEventListener('change', () => {
          checks.forEach((c) => { c.checked = checkAll.checked; });
          syncBulk();
        });
      }
      checks.forEach((c) => c.addEventListener('change', syncBulk));
      if (armBtn && confirmBtn && cancelBtn) {
        armBtn.addEventListener('click', () => {
          armBtn.hidden = true;
          confirmBtn.hidden = false;
          cancelBtn.hidden = false;
        });
        cancelBtn.addEventListener('click', resetBulkArm);
      }
    }
  })();

  // ===== v6.18–v6.22: AMXBans CS 1.6, ACP Member Picker, ModCP Chart, Steam & Luminous Glow =====
  (() => {
    const amxDetailModal = document.getElementById('vf-amx-detail-modal');
    const amxFormModal = document.getElementById('vf-amx-form-modal');
    const escAmx = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const safeColorAmx = (c) => (/^#[0-9a-fA-F]{3,8}$/.test(String(c || '')) ? String(c) : '#2563eb');
    let activeAmxBan = null;

    const closeAmxModals = () => {
      if (amxDetailModal && !amxDetailModal.hidden) vfAnimateHideModal(amxDetailModal, '.vf-modal-card');
      if (amxFormModal && !amxFormModal.hidden) vfAnimateHideModal(amxFormModal, '.vf-modal-card');
    };

    document.querySelectorAll('[data-vf-amx-close]').forEach((btn) => {
      btn.addEventListener('click', closeAmxModals);
    });
    [amxDetailModal, amxFormModal].forEach((m) => {
      if (!m) return;
      m.addEventListener('click', (e) => {
        if (e.target === m) closeAmxModals();
      });
    });

    const openBanForm = (ban) => {
      if (!amxFormModal) return;
      const form = document.getElementById('vf-amx-ban-form');
      const title = document.getElementById('vf-amx-f-title');
      const submitBtn = document.getElementById('vf-amx-f-submit');
      const bidEl = document.getElementById('vf-amx-f-bid');
      const nickEl = document.getElementById('vf-amx-f-nick');
      const countryEl = document.getElementById('vf-amx-f-country');
      const steamEl = document.getElementById('vf-amx-f-steam');
      const ipEl = document.getElementById('vf-amx-f-ip');
      const typeEl = document.getElementById('vf-amx-f-type');
      const srvEl = document.getElementById('vf-amx-f-server');
      const reasonEl = document.getElementById('vf-amx-f-reason');
      const lenEl = document.getElementById('vf-amx-f-length');
      if (ban && ban.bid) {
        if (form) form.action = '/bans/edit';
        if (title) title.textContent = `Edycja bana #${ban.bid}`;
        if (submitBtn) submitBtn.textContent = 'Zapisz zmiany';
        if (bidEl) bidEl.value = String(ban.bid);
        if (nickEl) nickEl.value = ban.player_nick || '';
        if (countryEl) countryEl.value = ban.country_code && ban.country_code !== 'XX' ? String(ban.country_code) : '';
        if (steamEl) steamEl.value = ban.player_id || '';
        if (ipEl) ipEl.value = ban.player_ip || '';
        if (typeEl) typeEl.value = ban.ban_type === 'SI' ? 'SI' : 'S';
        if (srvEl) srvEl.value = ban.server_name || '';
        if (reasonEl) reasonEl.value = ban.ban_reason || '';
        if (lenEl) lenEl.value = String(Math.max(0, Number(ban.ban_length) || 0));
      } else {
        if (form) form.action = '/bans/add';
        if (title) title.textContent = 'Dodaj nowego bana CS 1.6';
        if (submitBtn) submitBtn.textContent = 'Zapisz bana';
        if (bidEl) bidEl.value = '';
        if (nickEl) nickEl.value = '';
        if (countryEl) countryEl.value = '';
        if (steamEl) steamEl.value = 'STEAM_0:';
        if (ipEl) ipEl.value = '';
        if (typeEl) typeEl.value = 'S';
        if (srvEl) srvEl.value = '';
        if (reasonEl) reasonEl.value = '';
        if (lenEl) lenEl.value = '0';
      }
      vfAnimateShowModal(amxFormModal, '.vf-modal-card');
    };

    document.querySelectorAll('[data-vf-amx-open-add]').forEach((btn) => {
      btn.addEventListener('click', () => openBanForm(null));
    });

    document.querySelectorAll('[data-vf-amx-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const lenEl = document.getElementById('vf-amx-f-length');
        if (lenEl) lenEl.value = String(btn.getAttribute('data-vf-amx-preset') || '0');
      });
    });

    document.querySelectorAll('[data-vf-amx-reason-preset]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const reasonEl = document.getElementById('vf-amx-f-reason');
        if (reasonEl) {
          reasonEl.value = String(btn.getAttribute('data-vf-amx-reason-preset') || '');
          reasonEl.focus();
        }
      });
    });

    const copyAppealBtn = document.getElementById('vf-amx-copy-appeal');
    if (copyAppealBtn) {
      copyAppealBtn.addEventListener('click', () => {
        if (!activeAmxBan) return;
        const b = activeAmxBan;
        const adminForum = b.admin_forum_member && b.admin_forum_member.username
          ? ` (${b.admin_forum_member.username})`
          : '';
        const tpl = [
          `[Odwołanie od bana #${b.bid}]`,
          `Nick podczas gry: ${b.player_nick || ''}`,
          `SteamID: ${b.player_id || ''}`,
          `Serwer: ${b.server_name || ''}`,
          `Admin banujący: ${b.admin_nick || ''}${adminForum}`,
          `Data i godzina: ${b.ban_created || ''}`,
          `Powód bana: ${b.ban_reason || ''}`,
          `Link do screenów / dema: (wklej link)`,
          `Wyjaśnienie: (opisz sytuację)`,
        ].join('\n');
        const markDone = () => {
          const orig = copyAppealBtn.textContent;
          copyAppealBtn.textContent = 'Skopiowano wzór ✓';
          window.setTimeout(() => { copyAppealBtn.textContent = orig; }, 1800);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(tpl).then(markDone).catch(() => {});
        }
      });
    }

    const openBanDetail = (b) => {
      if (!b || !amxDetailModal) return;
      activeAmxBan = b;
      const t = document.getElementById('vf-amx-d-title');
      const sub = document.getElementById('vf-amx-d-sub');
      const body = document.getElementById('vf-amx-d-body');
      const appealLink = document.getElementById('vf-amx-appeal-link');
      if (t) t.textContent = `Szczegóły bana #${b.bid}`;
      if (sub) sub.textContent = `${b.player_nick || ''}${b.country_name ? ` · ${b.country_name} (${b.country_code || 'XX'})` : ''}`;
      if (appealLink) {
        const u = String(b.appeal_forum_url || '');
        if (u && u.startsWith('/')) {
          appealLink.setAttribute('href', u);
          appealLink.hidden = false;
        } else {
          appealLink.hidden = true;
        }
      }
      if (body) {
        const afObj = b.admin_forum_member;
        const afHref = afObj && typeof afObj.url === 'string' && afObj.url.startsWith('/member/')
          ? afObj.url
          : (afObj && afObj.id ? `/member/${Number(afObj.id)}-${encodeURIComponent(String(afObj.slug || 'uzytkownik'))}` : '');
        const af = afObj && afObj.id && afObj.username && afHref
          ? ` <span class="vf-amx-forum-paren">(<a href="${escAmx(afHref)}" style="color:${safeColorAmx(afObj.color_hex)};font-weight:700;text-decoration:none;">${escAmx(afObj.username)}</a>)</span>`
          : '';
        const recCount = Number(b.recidivism_count || 1);
        const hist = Array.isArray(b.history) ? b.history : [];
        let histHtml = '';
        if (hist.length > 1) {
          const items = hist.map((h) => (
            `<div class="vf-amx-history-row"><strong>#${Number(h.bid)}</strong> <span>${escAmx(h.reason || h.ban_reason || '')}</span> <span class="vf-muted">${escAmx(h.date || h.ban_created || '')} · ${escAmx(h.duration || h.duration_lbl || '')}</span></div>`
          )).join('');
          histHtml = `<div class="vf-amx-detail-cell vf-amx-col-span-2"><span>Historia kar dla tego SteamID (recydywa ×${recCount})</span><div class="vf-amx-history-list">${items}</div></div>`;
        }
        body.innerHTML = `
          <div class="vf-amx-detail-cell"><span>Gracz</span><strong>${escAmx(b.player_nick)}</strong></div>
          <div class="vf-amx-detail-cell"><span>Kraj pochodzenia</span><strong>${escAmx(b.country_name || 'Nieznany')} (${escAmx(b.country_code || 'XX')})</strong></div>
          <div class="vf-amx-detail-cell"><span>SteamID</span><code>${escAmx(b.player_id)}</code></div>
          <div class="vf-amx-detail-cell"><span>Adres IP</span><code>${escAmx(b.player_ip)}</code></div>
          <div class="vf-amx-detail-cell"><span>Admin banujący</span><strong>${escAmx(b.admin_nick)}${af}</strong></div>
          <div class="vf-amx-detail-cell"><span>Czas trwania</span><strong>${escAmx(b.duration_lbl)}</strong></div>
          <div class="vf-amx-detail-cell"><span>Nadano</span><strong>${escAmx(b.ban_created)}</strong></div>
          <div class="vf-amx-detail-cell"><span>Typ / Próby wejścia</span><strong>${b.ban_type === 'SI' ? 'SteamID + IP (SI)' : 'SteamID (S)'} · ${Number(b.ban_kicks || 0)}×</strong></div>
          <div class="vf-amx-detail-cell vf-amx-col-span-2"><span>Serwer</span><strong>${escAmx(b.server_name)} ${b.server_ip ? `(${escAmx(b.server_ip)})` : ''}</strong></div>
          <div class="vf-amx-detail-cell vf-amx-col-span-2"><span>Powód bana</span><strong>${escAmx(b.ban_reason)}</strong></div>
          ${histHtml}
        `;
      }
      vfAnimateShowModal(amxDetailModal, '.vf-modal-card');
    };

    document.querySelectorAll('[data-vf-amx-open-ban-json]').forEach((btn) => {
      btn.addEventListener('click', () => {
        try {
          const parsed = JSON.parse(btn.getAttribute('data-vf-amx-open-ban-json') || '{}');
          if (parsed && parsed.bid) openBanDetail(parsed);
        } catch { /* ignore malformed payload */ }
      });
    });

    document.querySelectorAll('[data-vf-amx-ban]').forEach((row) => {
      const parseBan = () => {
        try { return JSON.parse(row.getAttribute('data-vf-amx-ban') || '{}'); } catch { return null; }
      };
      const editBtn = row.querySelector('[data-vf-amx-edit-btn]');
      if (editBtn) {
        editBtn.addEventListener('click', (e) => {
          e.stopPropagation();
          const b = parseBan();
          if (b) openBanForm(b);
        });
      }
      row.addEventListener('click', (e) => {
        if (e.target && e.target.closest && e.target.closest('[data-vf-stop-row]')) return;
        const b = parseBan();
        if (b) openBanDetail(b);
      });
    });

    // AMXBans keyboard shortcuts: '/' focuses search, 'Escape' closes modals
    if (document.querySelector('.vf-amx-shell')) {
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
          if ((amxDetailModal && !amxDetailModal.hidden) || (amxFormModal && !amxFormModal.hidden)) {
            closeAmxModals();
          }
          return;
        }
        if (e.key === '/' && !e.ctrlKey && !e.metaKey && !e.altKey) {
          const tag = (document.activeElement && document.activeElement.tagName || '').toLowerCase();
          if (tag === 'input' || tag === 'textarea' || tag === 'select' || (document.activeElement && document.activeElement.isContentEditable)) {
            return;
          }
          const targetSearch = document.querySelector('.vf-amx-search') || document.querySelector('.vf-amx-checker-input');
          if (targetSearch) {
            e.preventDefault();
            targetSearch.focus();
            if (typeof targetSearch.select === 'function') targetSearch.select();
          }
        }
      });
    }

    // ACP AMXBans: two-way sync between direct AMXX flags text input and checkboxes
    const sanitizeAmxxFlags = (raw) => {
      const seen = new Set();
      let out = '';
      for (const ch of String(raw || '').toLowerCase()) {
        if (ch >= 'a' && ch <= 'z' && !seen.has(ch)) {
          seen.add(ch);
          out += ch;
        }
      }
      return out;
    };

    document.querySelectorAll('[data-vf-amx-admin-form]').forEach((form) => {
      const flagsInput = form.querySelector('[data-vf-amx-flags-input]');
      const flagsCount = form.querySelector('[data-vf-amx-flags-count]');
      const flagsClear = form.querySelector('[data-vf-amx-flags-clear]');
      const checkboxes = Array.from(form.querySelectorAll('input[name="access_flags[]"]'));
      if (!flagsInput) return;

      const syncFromInput = () => {
        const clean = sanitizeAmxxFlags(flagsInput.value);
        if (flagsInput.value !== clean) {
          flagsInput.value = clean;
        }
        checkboxes.forEach((cb) => {
          cb.checked = clean.includes(cb.value);
        });
        if (flagsCount) flagsCount.textContent = String(clean.length);
      };

      const syncFromCheckboxes = () => {
        const knownChars = new Set(checkboxes.map((cb) => cb.value));
        const extraChars = Array.from(sanitizeAmxxFlags(flagsInput.value)).filter((ch) => !knownChars.has(ch));
        const checkedChars = checkboxes.filter((cb) => cb.checked).map((cb) => cb.value);
        const merged = sanitizeAmxxFlags(checkedChars.join('') + extraChars.join(''));
        flagsInput.value = merged;
        if (flagsCount) flagsCount.textContent = String(merged.length);
      };

      flagsInput.addEventListener('input', syncFromInput);
      checkboxes.forEach((cb) => cb.addEventListener('change', syncFromCheckboxes));
      if (flagsClear) {
        flagsClear.addEventListener('click', () => {
          flagsInput.value = '';
          syncFromInput();
          flagsInput.focus();
        });
      }
    });

    // ACP AMXBans: live single-user typeahead picker (/api/members/search)
    document.querySelectorAll('[data-vf-amx-member-picker]').forEach((picker) => {
      const form = picker.closest('form');
      const idInput = picker.querySelector('[data-vf-amx-member-id]');
      const chipWrap = picker.querySelector('[data-vf-amx-member-chip]');
      const searchInput = picker.querySelector('[data-vf-amx-member-input]');
      const dropdown = picker.querySelector('[data-vf-amx-member-dropdown]');
      if (!idInput || !chipWrap || !searchInput || !dropdown) return;

      let suggestions = [];
      let activeIdx = -1;
      let timer = null;
      let abortCtrl = null;

      const closeDrop = () => {
        dropdown.hidden = true;
        dropdown.innerHTML = '';
        suggestions = [];
        activeIdx = -1;
      };

      const clearSelected = () => {
        idInput.value = '0';
        chipWrap.innerHTML = '';
        chipWrap.hidden = true;
      };

      const selectMember = (m) => {
        if (!m || !m.id) return;
        const safeColor = /^#[0-9a-fA-F]{3,6}$/.test(String(m.group_color || '')) ? String(m.group_color) : '#2563eb';
        const ava = String(m.avatar_url || '').trim();
        const safeAva = ava && (/^https?:\/\//i.test(ava) || (ava.startsWith('/') && !ava.startsWith('//'))) ? ava : '';
        const uname = String(m.username || '').trim();
        const steam2 = String(m.steam_id2 || '').trim();
        const init = uname.slice(0, 1).toUpperCase() || '?';

        idInput.value = String(Number(m.id));
        chipWrap.innerHTML =
          `<span class="vf-owner-picker-chip">` +
            `<span class="vf-owner-picker-ava" style="${safeAva ? '' : `background:${escAmx(safeColor)};`}">${safeAva ? `<img src="${escAmx(safeAva)}" alt="">` : escAmx(init)}</span>` +
            `<span class="vf-owner-picker-name" style="color:${escAmx(safeColor)};">${escAmx(uname)}</span>` +
            (steam2 ? `<code style="font-size:0.7rem;color:var(--muted);">${escAmx(steam2)}</code>` : '') +
            `<button type="button" class="vf-owner-picker-rm" data-vf-amx-member-clear aria-label="Usuń powiązanie">×</button>` +
          `</span>`;
        chipWrap.hidden = false;
        searchInput.value = '';
        closeDrop();

        if (form) {
          const userInp = form.querySelector('input[name="username"]');
          const steamInp = form.querySelector('input[name="steamid"]');
          const nickInp = form.querySelector('input[name="nickname"]');
          if (steam2) {
            if (userInp && !userInp.value.trim()) userInp.value = steam2;
            if (steamInp && !steamInp.value.trim()) steamInp.value = steam2;
          }
          if (uname && nickInp && !nickInp.value.trim()) {
            nickInp.value = uname;
          }
        }
      };

      chipWrap.addEventListener('click', (e) => {
        if (e.target && e.target.closest && e.target.closest('[data-vf-amx-member-clear]')) {
          clearSelected();
          searchInput.focus();
        }
      });

      const renderDrop = () => {
        if (suggestions.length === 0) {
          if (!searchInput.value.trim()) {
            closeDrop();
            return;
          }
          dropdown.innerHTML = '<div class="vf-owner-picker-empty">Brak pasujących użytkowników.</div>';
          dropdown.hidden = false;
          return;
        }
        dropdown.innerHTML = suggestions.map((u, idx) => {
          const safeColor = /^#[0-9a-fA-F]{3,6}$/.test(String(u.group_color || '')) ? String(u.group_color) : '#2563eb';
          const ava = String(u.avatar_url || '').trim();
          const safeAva = ava && (/^https?:\/\//i.test(ava) || (ava.startsWith('/') && !ava.startsWith('//'))) ? ava : '';
          const uname = String(u.username || '');
          const init = uname.slice(0, 1).toUpperCase() || '?';
          const sub = [u.group_name || 'Użytkownik', u.steam_id2 || ''].filter(Boolean).join(' · ');
          return `<button type="button" role="option" class="vf-owner-picker-option${idx === activeIdx ? ' is-active' : ''}" data-amx-pick-idx="${idx}">` +
            `<span class="vf-owner-picker-ava" style="${safeAva ? '' : `background:${escAmx(safeColor)};`}">${safeAva ? `<img src="${escAmx(safeAva)}" alt="">` : escAmx(init)}</span>` +
            `<span class="vf-owner-picker-opt-main"><strong style="color:${escAmx(safeColor)};">${escAmx(uname)}</strong><small class="vf-muted">${escAmx(sub)}</small></span>` +
            `<span class="vf-owner-picker-add-lbl">Wybierz</span>` +
          `</button>`;
        }).join('');
        dropdown.hidden = false;
      };

      const fetchUsers = async (q) => {
        if (abortCtrl) {
          try { abortCtrl.abort(); } catch { /* ignore */ }
        }
        abortCtrl = new AbortController();
        try {
          const res = await fetch(`/api/members/search?q=${encodeURIComponent(q)}&limit=8`, {
            headers: { Accept: 'application/json' },
            signal: abortCtrl.signal,
          });
          if (!res.ok) return;
          const data = await res.json();
          suggestions = Array.isArray(data && data.items) ? data.items : [];
          activeIdx = suggestions.length > 0 ? 0 : -1;
          renderDrop();
        } catch {
          // Aborted or network issue
        }
      };

      searchInput.addEventListener('input', () => {
        const q = searchInput.value.trim();
        window.clearTimeout(timer);
        if (!q) {
          closeDrop();
          return;
        }
        timer = window.setTimeout(() => fetchUsers(q), 140);
      });

      searchInput.addEventListener('focus', () => {
        const q = searchInput.value.trim();
        if (q) fetchUsers(q);
      });

      searchInput.addEventListener('keydown', (e) => {
        if (dropdown.hidden) return;
        if (e.key === 'ArrowDown') {
          e.preventDefault();
          if (suggestions.length > 0) {
            activeIdx = (activeIdx + 1) % suggestions.length;
            renderDrop();
          }
        } else if (e.key === 'ArrowUp') {
          e.preventDefault();
          if (suggestions.length > 0) {
            activeIdx = (activeIdx - 1 + suggestions.length) % suggestions.length;
            renderDrop();
          }
        } else if (e.key === 'Enter' && activeIdx >= 0 && suggestions[activeIdx]) {
          e.preventDefault();
          selectMember(suggestions[activeIdx]);
        } else if (e.key === 'Escape') {
          closeDrop();
        }
      });

      dropdown.addEventListener('mousedown', (e) => {
        const btn = e.target && e.target.closest ? e.target.closest('[data-amx-pick-idx]') : null;
        if (!btn) return;
        e.preventDefault();
        const idx = Number(btn.getAttribute('data-amx-pick-idx'));
        if (Number.isFinite(idx) && suggestions[idx]) {
          selectMember(suggestions[idx]);
        }
      });

      document.addEventListener('click', (e) => {
        if (!picker.contains(e.target)) {
          closeDrop();
        }
      });
    });

    // ACP AMXBans admins live table search
    document.querySelectorAll('[data-vf-amx-acp-admins-filter]').forEach((inp) => {
      const tbody = document.querySelector('[data-vf-amx-acp-admins-tbody]');
      if (!tbody) return;
      const rows = Array.from(tbody.querySelectorAll('[data-vf-amx-admin-row]'));
      inp.addEventListener('input', () => {
        const q = inp.value.trim().toLowerCase();
        rows.forEach((tr) => {
          const hay = tr.getAttribute('data-vf-amx-admin-row') || '';
          tr.hidden = q !== '' && !hay.includes(q);
        });
      });
    });

    // ModCP 7-day moderation SVG line chart: series toggles & hover tooltip
    document.querySelectorAll('[data-vf-mod-chart]').forEach((chartCard) => {
      const daysScript = chartCard.querySelector('[data-vf-chart-days]');
      const tooltip = chartCard.querySelector('[data-vf-chart-tooltip]');
      let days = [];
      try {
        days = JSON.parse((daysScript && daysScript.textContent) || '[]');
      } catch {
        days = [];
      }

      chartCard.querySelectorAll('[data-vf-chart-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const key = btn.getAttribute('data-vf-chart-toggle') || '';
          const group = chartCard.querySelector(`[data-vf-chart-series="${CSS.escape(key)}"]`);
          const nowActive = !btn.classList.contains('is-active');
          btn.classList.toggle('is-active', nowActive);
          btn.setAttribute('aria-pressed', nowActive ? 'true' : 'false');
          if (group) group.style.display = nowActive ? '' : 'none';
        });
      });

      if (tooltip && Array.isArray(days) && days.length > 0) {
        const canvas = chartCard.querySelector('.vf-mod-chart-canvas');
        const showTip = (idx, targetEl) => {
          const d = days[idx];
          if (!d || !canvas) return;
          tooltip.innerHTML = `
            <div style="font-weight:700;margin-bottom:4px;">${escAmx(d.full_date || d.label || '')}</div>
            <div class="vf-mod-tip-row"><span style="color:#d97706;">●</span> Ostrzeżenia: <strong class="vf-tabular">${Number(d.warnings || 0)}</strong></div>
            <div class="vf-mod-tip-row"><span style="color:#dc2626;">●</span> Ukryte posty: <strong class="vf-tabular">${Number(d.hidden_posts || 0)}</strong></div>
            <div class="vf-mod-tip-row"><span style="color:#2563eb;">●</span> Rozpatrzone zgłoszenia: <strong class="vf-tabular">${Number(d.resolved_reports || 0)}</strong></div>
          `;
          tooltip.hidden = false;
          const cRect = canvas.getBoundingClientRect();
          const tRect = targetEl.getBoundingClientRect();
          const left = Math.min(Math.max(8, tRect.left - cRect.left - 80), Math.max(8, cRect.width - 210));
          const top = Math.max(6, tRect.top - cRect.top - 96);
          tooltip.style.left = `${left}px`;
          tooltip.style.top = `${top}px`;
        };
        chartCard.querySelectorAll('[data-vf-chart-day]').forEach((dot) => {
          const idx = Number(dot.getAttribute('data-vf-chart-day') || 0);
          dot.addEventListener('mouseenter', () => showTip(idx, dot));
          dot.addEventListener('focus', () => showTip(idx, dot));
          dot.addEventListener('mouseleave', () => { tooltip.hidden = true; });
          dot.addEventListener('blur', () => { tooltip.hidden = true; });
        });
      }
    });

    // Steam profile onboarding prompt dismiss (per-member localStorage)
    document.querySelectorAll('[data-vf-steam-prompt]').forEach((banner) => {
      const mid = banner.getAttribute('data-member-id') || '0';
      const storageKey = `vf_steam_prompt_dismissed_${mid}`;
      try {
        if (window.localStorage.getItem(storageKey) === '1') {
          banner.hidden = true;
        }
      } catch { /* ignore */ }
      const dismissBtn = banner.querySelector('[data-vf-steam-prompt-dismiss]');
      if (dismissBtn) {
        dismissBtn.addEventListener('click', () => {
          banner.hidden = true;
          try { window.localStorage.setItem(storageKey, '1'); } catch { /* ignore */ }
        });
      }
    });

    // Generic copy-to-clipboard buttons (SteamID2 / SteamID64 / SteamID3 / ban row SteamID)
    document.querySelectorAll('[data-vf-copy-text]').forEach((btn) => {
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const val = btn.getAttribute('data-vf-copy-text') || '';
        if (!val || !navigator.clipboard || !navigator.clipboard.writeText) return;
        navigator.clipboard.writeText(val).then(() => {
          const prev = btn.textContent;
          btn.textContent = 'Skopiowano ✓';
          window.setTimeout(() => { btn.textContent = prev; }, 1600);
        }).catch(() => {});
      });
    });

    // Steam input live converter preview (STEAM_0:X:Y <-> 7656119... <-> [U:1:Z])
    const STEAM_BASE = 76561197960265728n;
    const parseSteamPreview = (raw) => {
      const s = String(raw || '').trim();
      if (!s) return null;
      let id64 = null;
      const m2 = /^STEAM_[0-5]:([01]):(\d{1,10})$/i.exec(s);
      if (m2) {
        id64 = STEAM_BASE + (BigInt(m2[2]) * 2n) + BigInt(m2[1]);
      } else {
        const m3 = /^\[?U:1:(\d{1,10})\]?$/i.exec(s);
        if (m3) {
          id64 = STEAM_BASE + BigInt(m3[1]);
        } else {
          const m64 = /^(?:https?:\/\/steamcommunity\.com\/profiles\/)?(7656119\d{10})\/?$/i.exec(s);
          if (m64) {
            id64 = BigInt(m64[1]);
          }
        }
      }
      if (id64 !== null && id64 >= STEAM_BASE) {
        const acc = id64 - STEAM_BASE;
        const y = acc % 2n;
        const z = (acc - y) / 2n;
        return {
          steam2: `STEAM_0:${y.toString()}:${z.toString()}`,
          steam64: id64.toString(),
          steam3: `[U:1:${acc.toString()}]`,
        };
      }
      const mVanity = /^https:\/\/steamcommunity\.com\/id\/([a-zA-Z0-9_-]{2,64})\/?$/i.exec(s);
      if (mVanity) {
        return { vanity: mVanity[1] };
      }
      return null;
    };

    document.querySelectorAll('[data-vf-steam-input]').forEach((inp) => {
      const form = inp.closest('form');
      const preview = form ? form.querySelector('[data-vf-steam-preview]') : null;
      if (!preview) return;
      const renderPreview = () => {
        const res = parseSteamPreview(inp.value);
        if (!res) {
          preview.hidden = true;
          preview.innerHTML = '';
          return;
        }
        if (res.vanity) {
          preview.innerHTML = `Wykryto link profilu Steam: <code>steamcommunity.com/id/${escAmx(res.vanity)}</code>`;
        } else {
          preview.innerHTML = `Podgląd konwersji: <code>${escAmx(res.steam2)}</code> · <code>${escAmx(res.steam64)}</code> · <code>${escAmx(res.steam3)}</code>`;
        }
        preview.hidden = false;
      };
      inp.addEventListener('input', renderPreview);
      renderPreview();
    });

    // v6.22: Lightweight cursor-tracking luminous spotlight on cards & hero surfaces
    const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (!reducedMotion) {
      let glowRaf = 0;
      let glowTargets = [];
      let glowX = 0;
      let glowY = 0;
      const flushGlow = () => {
        glowRaf = 0;
        for (let i = 0; i < glowTargets.length; i++) {
          const el = glowTargets[i];
          if (!el || !el.isConnected) continue;
          const rect = el.getBoundingClientRect();
          el.style.setProperty('--vf-mx', `${Math.round(glowX - rect.left)}px`);
          el.style.setProperty('--vf-my', `${Math.round(glowY - rect.top)}px`);
        }
      };
      document.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'touch') return;
        const target = e.target;
        if (!target || !target.closest) return;
        const cards = [];
        let cur = target.closest('.vf-glow-card, .vf-hero, .vf-amx-hero');
        while (cur) {
          cards.push(cur);
          cur = cur.parentElement ? cur.parentElement.closest('.vf-glow-card, .vf-hero, .vf-amx-hero') : null;
        }
        if (cards.length === 0) return;
        glowTargets = cards;
        glowX = e.clientX;
        glowY = e.clientY;
        if (!glowRaf) glowRaf = window.requestAnimationFrame(flushGlow);
      }, { passive: true });
    }
  })();

  // =========================================================================
  // v6.22.4 — User Nick Dropdown Panel + ACP Delete Forum Target Picker Modal
  // =========================================================================
  (() => {
    const wrap = document.querySelector('[data-vf-user-menu-wrap]');
    if (wrap) {
      const trigger = wrap.querySelector('[data-vf-user-menu-trigger]');
      const popover = wrap.querySelector('[data-vf-user-menu-popover]');
      if (trigger && popover) {
        let hoverCloseTimer = null;
        const clearHoverClose = () => {
          if (hoverCloseTimer) {
            clearTimeout(hoverCloseTimer);
            hoverCloseTimer = null;
          }
        };
        const closeSiblingHeaderPopovers = () => {
          const recentPop = document.querySelector('[data-vf-recent-popover]');
          if (recentPop) recentPop.hidden = true;
          const notifPop = document.querySelector('[data-vf-notif-popover]');
          if (notifPop && !notifPop.hidden) {
            vfAnimateHidePopover(notifPop);
            document.querySelector('[data-vf-notif-trigger]')?.setAttribute('aria-expanded', 'false');
          }
        };
        const setOpen = (open) => {
          clearHoverClose();
          if (open) {
            closeSiblingHeaderPopovers();
            vfAnimateShowPopover(popover);
          } else {
            vfAnimateHidePopover(popover);
          }
          wrap.classList.toggle('is-open', open);
          trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        trigger.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          setOpen(popover.hidden);
        });
        const supportsFineHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
        if (supportsFineHover) {
          wrap.addEventListener('mouseenter', () => {
            clearHoverClose();
            if (popover.hidden) setOpen(true);
          });
          wrap.addEventListener('mouseleave', () => {
            clearHoverClose();
            hoverCloseTimer = setTimeout(() => {
              if (!popover.hidden) setOpen(false);
            }, 190);
          });
        }
        document.addEventListener('click', (e) => {
          if (!popover.hidden && !wrap.contains(e.target)) {
            setOpen(false);
          }
        });
        document.addEventListener('keydown', (e) => {
          if (e.key === 'Escape' && !popover.hidden) {
            setOpen(false);
            trigger.focus();
          }
        });
      }
    }

    // =========================================================================
    // ACP Forums Tree (v6.22.6) — Fast collapsible tree, quick actions, Move & Delete modals
    // =========================================================================
    const forumsDataEl = document.getElementById('vf-acp-forums-data');
    let acpForumsCatalog = [];
    if (forumsDataEl) {
      try {
        const parsed = JSON.parse(forumsDataEl.textContent || '[]');
        if (Array.isArray(parsed)) acpForumsCatalog = parsed;
      } catch (_e) {}
    }

    const escHtmlSafe = (s) =>
      String(s ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const createDrawer = document.getElementById('vf-acp-forum-create-drawer');
    if (createDrawer) {
      document.querySelectorAll('[data-vf-forum-create-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const willOpen = createDrawer.hidden;
          createDrawer.hidden = !willOpen;
          document.querySelectorAll('[data-vf-forum-create-toggle]').forEach((b) => {
            if (b.hasAttribute('aria-expanded')) {
              b.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            }
          });
          if (willOpen) {
            const firstInput = createDrawer.querySelector('input[name="name"]');
            if (firstInput) firstInput.focus();
          }
        });
      });
    }

    const treeContainer = document.querySelector('.vf-acp-tree');
    if (treeContainer) {
      const collapsedIds = new Set();
      const allRows = Array.from(treeContainer.querySelectorAll('.vf-acp-tree-row'));

      const syncCollapsedRows = () => {
        allRows.forEach((row) => {
          const path = String(row.getAttribute('data-forum-path') || '');
          const selfId = String(row.getAttribute('data-forum-id') || '');
          let hiddenByAncestor = false;
          collapsedIds.forEach((cid) => {
            if (cid !== selfId && path.includes(`/${cid}/`)) {
              hiddenByAncestor = true;
            }
          });
          row.classList.toggle('is-tree-collapsed', hiddenByAncestor);
        });
      };

      treeContainer.addEventListener('click', (e) => {
        const toggleBtn = e.target.closest('[data-vf-tree-collapse]');
        if (toggleBtn) {
          const cid = String(toggleBtn.getAttribute('data-vf-tree-collapse') || '');
          if (!cid) return;
          const isCollapsed = collapsedIds.has(cid);
          if (isCollapsed) collapsedIds.delete(cid);
          else collapsedIds.add(cid);
          toggleBtn.setAttribute('aria-expanded', isCollapsed ? 'true' : 'false');
          toggleBtn.classList.toggle('is-collapsed', !isCollapsed);
          syncCollapsedRows();
          return;
        }

        const reorderBtn = e.target.closest('[data-vf-forum-reorder]');
        if (reorderBtn && !reorderBtn.disabled) {
          const form = document.getElementById('vf-forum-quick-reorder-form');
          if (form) {
            const idIn = form.querySelector('input[name="id"]');
            const dirIn = form.querySelector('input[name="direction"]');
            if (idIn) idIn.value = String(reorderBtn.getAttribute('data-forum-id') || '');
            if (dirIn) dirIn.value = String(reorderBtn.getAttribute('data-vf-forum-reorder') || 'up');
            form.submit();
          }
          return;
        }

        const lockBtn = e.target.closest('[data-vf-forum-toggle-lock]');
        if (lockBtn) {
          const form = document.getElementById('vf-forum-quick-lock-form');
          if (form) {
            const idIn = form.querySelector('input[name="id"]');
            if (idIn) idIn.value = String(lockBtn.getAttribute('data-forum-id') || '');
            form.submit();
          }
        }
      });

      const toggleAllBtn = document.querySelector('[data-vf-forums-toggle-all]');
      if (toggleAllBtn) {
        let allCollapsed = false;
        toggleAllBtn.addEventListener('click', () => {
          allCollapsed = !allCollapsed;
          collapsedIds.clear();
          treeContainer.querySelectorAll('[data-vf-tree-collapse]').forEach((btn) => {
            const cid = String(btn.getAttribute('data-vf-tree-collapse') || '');
            if (allCollapsed && cid) collapsedIds.add(cid);
            btn.setAttribute('aria-expanded', allCollapsed ? 'false' : 'true');
            btn.classList.toggle('is-collapsed', allCollapsed);
          });
          toggleAllBtn.textContent = allCollapsed ? 'Rozwiń kategorie' : 'Zwiń kategorie';
          syncCollapsedRows();
        });
      }
    }

    const pickerFolderSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>';
    const pickerForumSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';
    const pickerRootSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>';
    const pickerCheckSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

    // Shared Move Forum Modal
    const moveModal = document.getElementById('vf-forum-move-modal');
    if (moveModal) {
      const moveIdIn = moveModal.querySelector('[data-vf-forum-move-id]');
      const moveParentIn = moveModal.querySelector('[data-vf-forum-move-parent]');
      const moveNameEl = moveModal.querySelector('[data-vf-forum-move-name]');
      const moveSearchIn = moveModal.querySelector('[data-vf-forum-move-search]');
      const moveListEl = moveModal.querySelector('[data-vf-forum-move-list]');
      let moveSourceId = 0;
      let moveSourcePath = '';
      let moveSelectedParent = 0;

      const renderMoveList = () => {
        if (!moveListEl) return;
        const q = String(moveSearchIn ? moveSearchIn.value : '').trim().toLowerCase();
        const items = [];
        if (!q || 'poziom główny kategoria root'.includes(q)) {
          items.push({ id: 0, name: 'Poziom główny (kategoria główna)', depth: 0, is_cat: true, isRoot: true });
        }
        acpForumsCatalog.forEach((f) => {
          if (f.id === moveSourceId) return;
          if (moveSourcePath && String(f.path || '').startsWith(moveSourcePath)) return;
          if (q && !String(f.name || '').toLowerCase().includes(q) && !(`#${f.id}`).includes(q)) return;
          items.push(f);
        });
        if (items.length === 0) {
          moveListEl.innerHTML = '<div class="vf-forum-picker-empty">Brak pasujących działów lub kategorii.</div>';
          return;
        }
        moveListEl.innerHTML = items.map((item) => {
          const active = Number(item.id) === Number(moveSelectedParent);
          const pad = item.isRoot ? 0 : Math.min(Number(item.depth || 0), 4) * 16;
          const ico = item.isRoot ? pickerRootSvg : (item.is_cat ? pickerFolderSvg : pickerForumSvg);
          const kind = item.isRoot ? 'Root' : (item.is_cat ? 'Kategoria' : `${Number(item.topics || 0)} tem.`);
          return `<button type="button" class="vf-forum-picker-item${active ? ' is-selected' : ''}" data-pick-val="${Number(item.id)}" role="option" aria-selected="${active ? 'true' : 'false'}" style="padding-left:${12 + pad}px;">
            <span class="vf-forum-picker-ico${item.is_cat ? ' is-cat' : ''}">${ico}</span>
            <span class="vf-forum-picker-name">${escHtmlSafe(item.name)}</span>
            <span class="vf-forum-picker-meta">${escHtmlSafe(kind)}</span>
            ${active ? `<span class="vf-forum-picker-check">${pickerCheckSvg}</span>` : ''}
          </button>`;
        }).join('');
      };

      if (moveSearchIn) moveSearchIn.addEventListener('input', renderMoveList);
      if (moveListEl) {
        moveListEl.addEventListener('click', (e) => {
          const opt = e.target.closest('[data-pick-val]');
          if (!opt) return;
          moveSelectedParent = Number(opt.getAttribute('data-pick-val') || '0');
          if (moveParentIn) moveParentIn.value = String(moveSelectedParent);
          renderMoveList();
        });
      }

      const closeMove = () => { vfAnimateHideModal(moveModal, '.vf-modal'); };
      document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-vf-forum-move-open]');
        if (!btn) return;
        moveSourceId = Number(btn.getAttribute('data-forum-id') || '0');
        moveSourcePath = String(btn.getAttribute('data-forum-path') || '');
        moveSelectedParent = Number(btn.getAttribute('data-forum-parent') || '0');
        if (moveIdIn) moveIdIn.value = String(moveSourceId);
        if (moveParentIn) moveParentIn.value = String(moveSelectedParent);
        if (moveNameEl) moveNameEl.textContent = String(btn.getAttribute('data-forum-name') || '—');
        if (moveSearchIn) moveSearchIn.value = '';
        renderMoveList();
        vfAnimateShowModal(moveModal, '.vf-modal');
        if (moveSearchIn) moveSearchIn.focus();
      });
      moveModal.querySelectorAll('[data-vf-forum-move-close]').forEach((b) => b.addEventListener('click', closeMove));
      moveModal.addEventListener('click', (e) => { if (e.target === moveModal) closeMove(); });
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !moveModal.hidden) closeMove(); });
    }

    // Shared Delete Forum Modal with live-searchable clickable target picker
    const delModal = document.getElementById('vf-forum-delete-modal');
    if (delModal) {
      const idInput = delModal.querySelector('[data-vf-forum-del-id]');
      const nameEl = delModal.querySelector('[data-vf-forum-del-name]');
      const metaEl = delModal.querySelector('[data-vf-forum-del-meta]');
      const targetInput = delModal.querySelector('[data-vf-forum-del-target]');
      const targetWrap = delModal.querySelector('[data-vf-forum-del-target-wrap]');
      const delSearchIn = delModal.querySelector('[data-vf-forum-del-search]');
      const delListEl = delModal.querySelector('[data-vf-forum-del-list]');
      const submitBtn = delModal.querySelector('[data-vf-forum-del-submit]');
      const modeRadios = Array.from(delModal.querySelectorAll('[data-vf-forum-del-mode]'));
      let delSourceId = 0;
      let delTargetId = 0;

      const renderDelTargets = () => {
        if (!delListEl) return;
        const q = String(delSearchIn ? delSearchIn.value : '').trim().toLowerCase();
        const eligible = acpForumsCatalog.filter((f) => {
          if (f.is_cat || f.id === delSourceId) return false;
          if (q && !String(f.name || '').toLowerCase().includes(q) && !(`#${f.id}`).includes(q)) return false;
          return true;
        });
        if (eligible.length === 0) {
          delListEl.innerHTML = '<div class="vf-forum-picker-empty">Brak innych działów docelowych.</div>';
          return;
        }
        delListEl.innerHTML = eligible.map((f) => {
          const active = Number(f.id) === Number(delTargetId);
          const pad = Math.min(Math.max(0, Number(f.depth || 0) - 1), 3) * 14;
          return `<button type="button" class="vf-forum-picker-item${active ? ' is-selected' : ''}" data-del-pick="${Number(f.id)}" role="option" aria-selected="${active ? 'true' : 'false'}" style="padding-left:${10 + pad}px;">
            <span class="vf-forum-picker-ico">${pickerForumSvg}</span>
            <span class="vf-forum-picker-name">${escHtmlSafe(f.name)}</span>
            <span class="vf-forum-picker-meta">${Number(f.topics || 0)} tem.</span>
            ${active ? `<span class="vf-forum-picker-check">${pickerCheckSvg}</span>` : ''}
          </button>`;
        }).join('');
      };

      let delSourceTopics = 0;

      const syncModeUi = () => {
        const checked = modeRadios.find((r) => r.checked);
        const isMove = !checked || checked.value === 'move';
        const needsTarget = isMove && delSourceTopics > 0;
        if (targetWrap) {
          targetWrap.style.opacity = needsTarget ? '1' : '0.45';
          targetWrap.style.pointerEvents = needsTarget ? '' : 'none';
        }
        if (targetInput && !needsTarget && isMove) {
          targetInput.value = '-1';
        }
        if (submitBtn) {
          if (delSourceTopics === 0) {
            submitBtn.textContent = 'Usuń pusty dział';
            submitBtn.disabled = false;
          } else {
            submitBtn.textContent = isMove ? 'Usuń i przenieś tematy' : 'Usuń trwale z tematami';
            submitBtn.disabled = isMove && !delTargetId;
          }
        }
      };

      if (delSearchIn) delSearchIn.addEventListener('input', renderDelTargets);
      if (delListEl) {
        delListEl.addEventListener('click', (e) => {
          const btn = e.target.closest('[data-del-pick]');
          if (!btn) return;
          delTargetId = Number(btn.getAttribute('data-del-pick') || '0');
          if (targetInput) targetInput.value = delTargetId ? String(delTargetId) : '';
          renderDelTargets();
          syncModeUi();
        });
      }

      modeRadios.forEach((r) => r.addEventListener('change', syncModeUi));

      const closeModal = () => {
        vfAnimateHideModal(delModal, '.vf-modal');
      };

      document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-vf-forum-delete-open]');
        if (!btn) return;
        delSourceId = Number(btn.getAttribute('data-forum-id') || '0');
        const fname = String(btn.getAttribute('data-forum-name') || '');
        const topics = Number(btn.getAttribute('data-forum-topics') || '0');
        const children = Number(btn.getAttribute('data-forum-children') || '0');
        delSourceTopics = topics;
        if (idInput) idInput.value = String(delSourceId);
        if (nameEl) nameEl.textContent = fname;
        if (metaEl) {
          const parts = [`${topics} tematów`];
          if (children > 0) parts.push(`${children} poddziałów`);
          metaEl.textContent = ` (${parts.join(', ')})`;
        }
        const firstEligible = acpForumsCatalog.find((f) => !f.is_cat && f.id !== delSourceId);
        delTargetId = firstEligible ? Number(firstEligible.id) : 0;
        if (targetInput) targetInput.value = delTargetId ? String(delTargetId) : (topics === 0 ? '-1' : '');
        if (delSearchIn) delSearchIn.value = '';
        const moveRadio = modeRadios.find((r) => r.value === 'move');
        const purgeRadio = modeRadios.find((r) => r.value === 'purge');
        if (moveRadio && (delTargetId > 0 || topics === 0)) {
          moveRadio.disabled = false;
          moveRadio.checked = true;
        } else if (purgeRadio) {
          if (moveRadio) moveRadio.disabled = true;
          purgeRadio.checked = true;
        }
        renderDelTargets();
        syncModeUi();
        vfAnimateShowModal(delModal, '.vf-modal');
      });

      delModal.querySelectorAll('[data-vf-forum-delete-close]').forEach((btn) => {
        btn.addEventListener('click', closeModal);
      });
      delModal.addEventListener('click', (e) => {
        if (e.target === delModal) closeModal();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !delModal.hidden) closeModal();
      });
    }

    // Shared Forum Group Permissions Modal in ACP Forum Tree
    const permsModal = document.getElementById('vf-forum-perms-modal');
    const permsDataEl = document.getElementById('vf-acp-forum-perms-data');
    if (permsModal && permsDataEl) {
      let permsPayload = { groups: [], matrix: {} };
      try {
        const parsed = JSON.parse(permsDataEl.textContent || '{}');
        if (parsed && typeof parsed === 'object') {
          permsPayload = {
            groups: Array.isArray(parsed.groups) ? parsed.groups : [],
            matrix: parsed.matrix && typeof parsed.matrix === 'object' ? parsed.matrix : {},
          };
        }
      } catch (_) {}

      const permsIdIn = permsModal.querySelector('[data-vf-forum-perms-id]');
      const permsNameEl = permsModal.querySelector('[data-vf-forum-perms-name]');
      const permsTbody = permsModal.querySelector('[data-vf-forum-perms-tbody]');
      const permsTable = permsModal.querySelector('[data-vf-forum-perms-table]');
      const closePerms = () => { vfAnimateHideModal(permsModal, '.vf-modal'); };

      const renderForumPermsRows = (forumId) => {
        if (!permsTbody) return;
        const fMatrix = permsPayload.matrix[String(forumId)] || {};
        permsTbody.innerHTML = permsPayload.groups.map((g) => {
          const gid = Number(g.id || 0);
          const row = Array.isArray(fMatrix[String(gid)]) ? fMatrix[String(gid)] : null;
          const isStaff = Boolean(g.is_admin || g.is_moderator);
          const canPost = Boolean(g.can_post);
          const cView = row ? Number(row[0]) === 1 : true;
          const cRead = row ? Number(row[1]) === 1 : true;
          const cTopic = row ? Number(row[2]) === 1 : canPost;
          const cReply = row ? Number(row[3]) === 1 : canPost;
          const cMod = row ? Number(row[4]) === 1 : isStaff;
          const color = /^#[0-9a-fA-F]{3,8}$/.test(String(g.color || '')) ? String(g.color) : '#64748b';
          return `<tr data-vf-perm-tr>
            <td>
              <button type="button" class="vf-perm-row-btn" data-vf-perm-row title="Kliknij, aby zaznaczyć lub odznaczyć cały wiersz" style="color:${color};">
                <span class="vf-rbac-group-dot" style="background:${color};"></span>
                <span>${escHtmlSafe(String(g.name || ''))}</span>
              </button>
            </td>
            <td class="vf-text-center"><input type="checkbox" data-vf-perm-key="can_view" name="perms[${gid}][can_view]" value="1"${cView ? ' checked' : ''}></td>
            <td class="vf-text-center"><input type="checkbox" data-vf-perm-key="can_read" name="perms[${gid}][can_read]" value="1"${cRead ? ' checked' : ''}></td>
            <td class="vf-text-center"><input type="checkbox" data-vf-perm-key="can_create_topic" name="perms[${gid}][can_create_topic]" value="1"${cTopic ? ' checked' : ''}></td>
            <td class="vf-text-center"><input type="checkbox" data-vf-perm-key="can_reply" name="perms[${gid}][can_reply]" value="1"${cReply ? ' checked' : ''}></td>
            <td class="vf-text-center"><input type="checkbox" data-vf-perm-key="can_moderate" name="perms[${gid}][can_moderate]" value="1"${cMod ? ' checked' : ''}></td>
          </tr>`;
        }).join('');
        if (permsTable) {
          permsTable.dispatchEvent(new Event('change'));
        }
      };

      document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-vf-forum-perms-open]');
        if (!btn) return;
        const fid = Number(btn.getAttribute('data-forum-id') || '0');
        const fname = String(btn.getAttribute('data-forum-name') || '—');
        if (!fid) return;
        if (permsIdIn) permsIdIn.value = String(fid);
        if (permsNameEl) permsNameEl.textContent = fname;
        renderForumPermsRows(fid);
        vfAnimateShowModal(permsModal, '.vf-modal');
      });

      permsModal.querySelectorAll('[data-vf-forum-perms-close]').forEach((b) => {
        b.addEventListener('click', closePerms);
      });
      permsModal.addEventListener('click', (e) => {
        if (e.target === permsModal) closePerms();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !permsModal.hidden) closePerms();
      });
    }

    // Live filter for Moderation Templates drawer & Compact Secondary Groups counter
    document.querySelectorAll('[data-vf-modtpl-filter]').forEach((input) => {
      input.addEventListener('input', () => {
        const q = String(input.value || '').trim().toLowerCase();
        const panel = input.closest('#vf-modtpl-panel') || document;
        panel.querySelectorAll('[data-vf-modtpl-card]').forEach((card) => {
          const hay = String(card.getAttribute('data-search-text') || '').toLowerCase();
          card.hidden = q !== '' && !hay.includes(q);
        });
      });
    });

    document.querySelectorAll('.vf-sec-groups-compact').forEach((wrap) => {
      const counter = wrap.closest('label, div')?.parentElement?.querySelector('[data-vf-sec-groups-count]') || document.querySelector('[data-vf-sec-groups-count]');
      const syncSecCount = () => {
        if (!counter) return;
        const cnt = wrap.querySelectorAll('input[type="checkbox"]:checked').length;
        counter.textContent = `${cnt} zazn.`;
      };
      wrap.addEventListener('change', syncSecCount);
      syncSecCount();
    });

    // =========================================================================
    // Global Clickable Icon Dropdown Engine (v6.23.0) — Replaces native <select>
    // Lazy popover rendering (0ms load cost) with colored SVG icons & search
    // =========================================================================
    (function initVfCustomSelects() {
      const ICONS = {
        forum: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        folder: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>',
        donations: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
        heart: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
        shield: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>',
        acp: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>',
        activity: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/></svg>',
        members: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        user: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
        globe: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/></svg>',
        bookmarks: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>',
        star: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        trophy: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>',
        bans: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>',
        link: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
        clock: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
        palette: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="13.5" cy="6.5" r=".5" fill="currentColor"/><circle cx="17.5" cy="10.5" r=".5" fill="currentColor"/><circle cx="8.5" cy="7.5" r=".5" fill="currentColor"/><circle cx="6.5" cy="12.5" r=".5" fill="currentColor"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg>',
        lock: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="11" x="3" y="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
        sliders: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="21" x2="14" y1="4" y2="4"/><line x1="10" x2="3" y1="4" y2="4"/><line x1="21" x2="12" y1="12" y2="12"/><line x1="8" x2="3" y1="12" y2="12"/><line x1="21" x2="16" y1="20" y2="20"/><line x1="12" x2="3" y1="20" y2="20"/><line x1="14" x2="14" y1="2" y2="6"/><line x1="8" x2="8" y1="10" y2="14"/><line x1="16" x2="16" y1="18" y2="22"/></svg>',
        list: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>',
        migrator: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5V19A9 3 0 0 0 21 19V5"/><path d="M3 12A9 3 0 0 0 21 12"/></svg>',
        mood_none: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="8" x2="16" y1="15" y2="15"/><line x1="9" x2="9.01" y1="9" y2="9"/><line x1="15" x2="15.01" y1="9" y2="9"/></svg>',
        mood_gaming: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="6" x2="10" y1="11" y2="11"/><line x1="8" x2="8" y1="9" y2="13"/><line x1="15" x2="15.01" y1="12" y2="12"/><line x1="18" x2="18.01" y1="10" y2="10"/><path d="M17.32 5H6.68a4 4 0 0 0-3.978 3.59c-.006.052-.01.101-.017.152C2.604 9.416 2 14.456 2 16a3 3 0 0 0 3 3c1 0 1.5-.5 2-1l1.414-1.414A2 2 0 0 1 9.828 16h4.344a2 2 0 0 1 1.414.586L17 18c.5.5 1 1 2 1a3 3 0 0 0 3-3c0-1.545-.604-6.584-.685-7.258-.007-.05-.011-.1-.017-.151A4 4 0 0 0 17.32 5z"/></svg>',
        mood_coding: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>',
        mood_music: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>',
        mood_chill: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/></svg>',
        mood_idea: '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 14c.2-1 .7-1.7 1.5-2.5 1-.9 1.5-2.2 1.5-3.5A6 6 0 0 0 6 8c0 1 .2 2.2 1.5 3.5.7.7 1.3 1.5 1.5 2.5"/><path d="M9 18h6"/><path d="M10 22h4"/></svg>',
      };
      const CHEVRON_SVG = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';

      const pickColorForOption = (opt) => {
        const c = String(opt?.getAttribute?.('data-color') || '').trim();
        return /^#[0-9a-fA-F]{3,8}$/.test(c) ? c : '';
      };

      const pickIconForOption = (sel, opt) => {
        const explicit = opt.getAttribute('data-icon');
        if (explicit && ICONS[explicit]) return ICONS[explicit];
        const val = String(opt.value || '').toLowerCase();
        const txt = String(opt.textContent || '').toLowerCase();
        const name = String(sel.name || sel.id || '').toLowerCase();
        if (ICONS[val]) return ICONS[val];
        if (val === 'mod') return ICONS.shield;
        if (val === 'all' || txt.includes('wszyscy') || txt.includes('wszystk')) return ICONS.globe;
        if (val === 'members' || txt.includes('zalogowan')) return ICONS.members;
        if (val === 'guests' || txt.includes('gości')) return ICONS.user;
        if (val === 'staff' || txt.includes('ekip') || txt.includes('admin') || txt.includes('mod')) return ICONS.shield;
        if (name.includes('parent') || name.includes('forum') || txt.includes('kategoria')) return txt.includes('kategoria') || val === '0' ? ICONS.folder : ICONS.forum;
        if (name.includes('sort') || txt.includes('najnow') || txt.includes('ostatni')) return ICONS.clock;
        if (name.includes('color') || name.includes('accent') || name.includes('theme') || name.includes('style')) return ICONS.palette;
        if (name.includes('group') || name.includes('role')) return ICONS.members;
        if (txt.includes('ban') || txt.includes('blokad')) return ICONS.bans;
        if (txt.includes('zamkni')) return ICONS.lock;
        if (txt.includes('rank') || txt.includes('top') || txt.includes('odznak')) return ICONS.trophy;
        return ICONS.list;
      };

      let activePop = null;
      let activeTrigger = null;

      const closeActivePopover = () => {
        if (activePop) {
          activePop.remove();
          activePop = null;
        }
        if (activeTrigger) {
          activeTrigger.setAttribute('aria-expanded', 'false');
          activeTrigger.classList.remove('is-open');
          activeTrigger = null;
        }
      };

      const positionPopover = (trigger, pop) => {
        const rect = trigger.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const width = Math.max(rect.width, 210);
        const maxW = Math.min(vw - 20, Math.max(width, 280));
        pop.style.minWidth = `${Math.min(width, maxW)}px`;
        pop.style.maxWidth = `${maxW}px`;
        const popH = Math.min(pop.scrollHeight || 260, 310);
        const spaceBelow = vh - rect.bottom - 12;
        const openAbove = spaceBelow < popH && rect.top > spaceBelow;
        const top = openAbove ? Math.max(10, rect.top - popH - 6) : Math.min(vh - popH - 10, rect.bottom + 6);
        let left = rect.left;
        if (left + Math.min(width, maxW) > vw - 10) {
          left = Math.max(10, vw - Math.min(width, maxW) - 10);
        }
        pop.style.top = `${Math.round(top)}px`;
        pop.style.left = `${Math.round(left)}px`;
      };

      const enhanceOneSelect = (sel) => {
        if (!sel || sel.dataset.vfCselectInit === '1') return;
        if (sel.multiple || (sel.size && sel.size > 1) || sel.hasAttribute('data-vf-native-select')) return;
        if (sel.closest('.vf-cselect')) return;
        sel.dataset.vfCselectInit = '1';

        const wrap = document.createElement('div');
        wrap.className = 'vf-cselect';
        if (sel.style.width) {
          wrap.style.width = sel.style.width;
          sel.style.width = '';
        }
        if (sel.style.minWidth) {
          wrap.style.minWidth = sel.style.minWidth;
          sel.style.minWidth = '';
        }
        if (sel.style.maxWidth) {
          wrap.style.maxWidth = sel.style.maxWidth;
          sel.style.maxWidth = '';
        }

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'vf-cselect-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        if (sel.getAttribute('aria-label')) {
          trigger.setAttribute('aria-label', sel.getAttribute('aria-label'));
        }
        if (sel.disabled) trigger.disabled = true;

        const updateTriggerLabel = () => {
          const selectedOpt = sel.options[sel.selectedIndex] || sel.options[0];
          const label = selectedOpt ? String(selectedOpt.textContent || '').trim() : 'Wybierz...';
          const icoHtml = selectedOpt ? pickIconForOption(sel, selectedOpt) : ICONS.list;
          const icoColor = selectedOpt ? pickColorForOption(selectedOpt) : '';
          const icoStyle = icoColor ? ` style="color:${icoColor};"` : '';
          trigger.innerHTML = `<span class="vf-cselect-ico" aria-hidden="true"${icoStyle}>${icoHtml}</span><span class="vf-cselect-val">${escHtmlSafe(label)}</span><span class="vf-cselect-caret" aria-hidden="true">${CHEVRON_SVG}</span>`;
          trigger.disabled = sel.disabled;
        };

        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        wrap.appendChild(trigger);
        sel.classList.add('vf-cselect-native');
        sel.tabIndex = -1;
        updateTriggerLabel();

        sel.addEventListener('change', updateTriggerLabel);

        const openPopover = () => {
          if (sel.disabled) return;
          if (activeTrigger === trigger) {
            closeActivePopover();
            return;
          }
          closeActivePopover();

          const pop = document.createElement('div');
          pop.className = 'vf-cselect-popover';
          pop.setAttribute('role', 'listbox');

          const opts = Array.from(sel.options).filter((o) => !o.hidden);
          const needsSearch = opts.length > 8;
          let searchInput = null;
          if (needsSearch) {
            const sWrap = document.createElement('div');
            sWrap.className = 'vf-cselect-search-wrap';
            searchInput = document.createElement('input');
            searchInput.type = 'search';
            searchInput.className = 'vf-cselect-search';
            searchInput.placeholder = 'Szukaj opcji...';
            sWrap.appendChild(searchInput);
            pop.appendChild(sWrap);
          }

          const listEl = document.createElement('div');
          listEl.className = 'vf-cselect-list';
          pop.appendChild(listEl);

          const renderOpts = (query) => {
            const q = String(query || '').trim().toLowerCase();
            let count = 0;
            const frag = document.createDocumentFragment();
            opts.forEach((opt) => {
              const text = String(opt.textContent || '').trim();
              if (q && !text.toLowerCase().includes(q)) return;
              count++;
              const item = document.createElement('button');
              item.type = 'button';
              const isSelected = opt.value === sel.value && opt.index === sel.selectedIndex;
              item.className = `vf-cselect-opt${isSelected ? ' is-selected' : ''}${opt.disabled ? ' is-disabled' : ''}`;
              item.disabled = opt.disabled;
              item.setAttribute('role', 'option');
              item.setAttribute('aria-selected', isSelected ? 'true' : 'false');
              const optColor = pickColorForOption(opt);
              const optIcoStyle = optColor ? ` style="color:${optColor};"` : '';
              item.innerHTML = `<span class="vf-cselect-ico" aria-hidden="true"${optIcoStyle}>${pickIconForOption(sel, opt)}</span><span class="vf-cselect-opt-txt">${escHtmlSafe(text)}</span>${isSelected ? `<span class="vf-cselect-check" aria-hidden="true">${pickerCheckSvg}</span>` : ''}`;
              item.addEventListener('click', () => {
                if (opt.disabled) return;
                const changed = sel.selectedIndex !== opt.index;
                sel.selectedIndex = opt.index;
                updateTriggerLabel();
                closeActivePopover();
                trigger.focus();
                if (changed) {
                  sel.dispatchEvent(new Event('change', { bubbles: true }));
                }
              });
              frag.appendChild(item);
            });
            listEl.innerHTML = '';
            if (count === 0) {
              const empty = document.createElement('div');
              empty.className = 'vf-cselect-empty';
              empty.textContent = 'Brak pasujących opcji.';
              listEl.appendChild(empty);
            } else {
              listEl.appendChild(frag);
            }
          };

          renderOpts('');
          document.body.appendChild(pop);
          activePop = pop;
          activeTrigger = trigger;
          trigger.setAttribute('aria-expanded', 'true');
          trigger.classList.add('is-open');
          positionPopover(trigger, pop);

          const selectedBtn = listEl.querySelector('.is-selected');
          if (selectedBtn && typeof selectedBtn.scrollIntoView === 'function') {
            selectedBtn.scrollIntoView({ block: 'nearest' });
          }

          if (searchInput) {
            searchInput.addEventListener('input', () => renderOpts(searchInput.value));
            searchInput.focus();
          }
        };

        trigger.addEventListener('click', (e) => {
          e.preventDefault();
          e.stopPropagation();
          openPopover();
        });
      };

      const scanAndEnhance = (root) => {
        (root || document).querySelectorAll('select').forEach(enhanceOneSelect);
      };

      scanAndEnhance(document);

      document.addEventListener('click', (e) => {
        if (!activePop) return;
        if (activePop.contains(e.target) || (activeTrigger && activeTrigger.contains(e.target))) return;
        closeActivePopover();
      });
      document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && activePop) {
          const prev = activeTrigger;
          closeActivePopover();
          if (prev) prev.focus();
        }
      });
      window.addEventListener('resize', () => {
        if (activePop && activeTrigger) positionPopover(activeTrigger, activePop);
      }, { passive: true });
      window.addEventListener('scroll', (e) => {
        if (!activePop) return;
        if (activePop.contains(e.target)) return;
        closeActivePopover();
      }, { capture: true, passive: true });
    })();
  })();

  // =========================================================================
  // v6.25.0 — TSX Parity Layer: Auth Modal, Push Notifications, Live Chat Preview,
  //           Delegated Code Copy & Dynamic <pre> Observer
  // =========================================================================
  (() => {
    const copyWithFallback = (text, onDone) => {
      const val = String(text || '');
      if (!val) return;
      if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(val).then(onDone).catch(() => {
          const ta = document.createElement('textarea');
          ta.value = val;
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.select();
          try { document.execCommand('copy'); } catch {}
          ta.remove();
          onDone();
        });
      } else {
        const ta = document.createElement('textarea');
        ta.value = val;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); } catch {}
        ta.remove();
        onDone();
      }
    };

    // 1. Auth Modal (Logowanie / Rejestracja) — delegated open/close + tab sync
    const authModal = document.querySelector('[data-vf-auth-modal]');
    const openAuthModal = (mode = 'login') => {
      if (!authModal) return false;
      const mobSheet = document.querySelector('[data-vf-mobile-sheet-backdrop]');
      if (mobSheet) mobSheet.hidden = true;
      const scope = authModal.querySelector('[data-vf-tabs="auth-modal"]');
      if (scope) {
        const targetMode = mode === 'register' ? 'register' : 'login';
        scope.querySelectorAll('[data-vf-tab-target]').forEach((tab) => {
          const on = tab.getAttribute('data-vf-tab-target') === targetMode;
          tab.classList.toggle('is-active', on);
          tab.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        scope.querySelectorAll('[data-vf-tab-panel]').forEach((panel) => {
          const on = panel.getAttribute('data-vf-tab-panel') === targetMode;
          panel.hidden = !on;
        });
      }
      vfAnimateShowModal(authModal);
      setTimeout(() => {
        const visiblePanel = authModal.querySelector('[data-vf-tab-panel]:not([hidden])');
        const firstField = visiblePanel?.querySelector('input:not([type="hidden"]):not([tabindex="-1"])');
        if (firstField && typeof firstField.focus === 'function') firstField.focus();
      }, 60);
      return true;
    };
    const closeAuthModal = () => {
      if (authModal) vfAnimateHideModal(authModal);
    };
    document.addEventListener('click', (e) => {
      const openBtn = e.target?.closest?.('[data-vf-auth-open]');
      if (openBtn && authModal) {
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0) return;
        if (window.location.pathname.endsWith('/login')) return;
        e.preventDefault();
        openAuthModal(openBtn.getAttribute('data-vf-auth-open') || 'login');
        return;
      }
      if (authModal && (e.target?.closest?.('[data-vf-auth-close]') || e.target === authModal)) {
        closeAuthModal();
      }
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && authModal && !authModal.hidden) {
        closeAuthModal();
      }
    });

    // 2. Browser Push Notifications toggle ([data-vf-push-toggle])
    const PUSH_KEY = 'vf-push-enabled';
    const isPushSupported = () => typeof window !== 'undefined' && 'Notification' in window;
    const isPushEnabled = () => {
      if (!isPushSupported() || Notification.permission !== 'granted') return false;
      try { return localStorage.getItem(PUSH_KEY) === '1'; } catch { return false; }
    };
    const syncPushButtons = () => {
      const active = isPushEnabled();
      const denied = isPushSupported() && Notification.permission === 'denied';
      document.querySelectorAll('[data-vf-push-toggle]').forEach((btn) => {
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
        btn.classList.toggle('is-push-on', active);
        btn.title = !isPushSupported()
          ? 'Powiadomienia push nie są wspierane w tej przeglądarce'
          : denied
            ? 'Powiadomienia push zablokowane w ustawieniach przeglądarki'
            : active
              ? 'Powiadomienia push: włączone (kliknij, aby wyłączyć)'
              : 'Włącz powiadomienia push w przeglądarce';
      });
    };
    syncPushButtons();
    document.addEventListener('click', async (e) => {
      const pushBtn = e.target?.closest?.('[data-vf-push-toggle]');
      if (!pushBtn) return;
      e.preventDefault();
      e.stopPropagation();
      if (!isPushSupported()) {
        if (typeof showToast === 'function') showToast('Ta przeglądarka nie obsługuje powiadomień push.');
        return;
      }
      if (isPushEnabled()) {
        try { localStorage.setItem(PUSH_KEY, '0'); } catch {}
        syncPushButtons();
        if (typeof showToast === 'function') showToast('Wyłączono powiadomienia push w przeglądarce.');
        return;
      }
      let perm = Notification.permission;
      if (perm === 'default') {
        try { perm = await Notification.requestPermission(); } catch { perm = 'denied'; }
      }
      if (perm === 'granted') {
        try { localStorage.setItem(PUSH_KEY, '1'); } catch {}
        syncPushButtons();
        if (typeof showToast === 'function') showToast('Włączono powiadomienia push na żywo!');
        try {
          new Notification(document.title || 'VeloForum', {
            body: 'Powiadomienia push zostały aktywowane dla Twojego konta.',
          });
        } catch {}
      } else {
        syncPushButtons();
        if (typeof showToast === 'function') showToast('Przeglądarka zablokowała powiadomienia push. Odblokuj je w ustawieniach witryny.');
      }
    });

    // 3. Delegated Code Copy ([data-vf-copy-code]) + Dynamic <pre> copy buttons
    document.addEventListener('click', (e) => {
      const btn = e.target?.closest?.('[data-vf-copy-code]');
      if (!btn) return;
      const text = btn.getAttribute('data-vf-copy-code') || '';
      if (!text) return;
      const prevHtml = btn.innerHTML;
      copyWithFallback(text, () => {
        btn.classList.add('is-copied');
        btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span>Skopiowano!</span>';
        setTimeout(() => {
          btn.classList.remove('is-copied');
          btn.innerHTML = prevHtml;
        }, 1600);
      });
    });

    const isEditableOrPreviewPre = (preEl) => {
      if (!(preEl instanceof HTMLElement)) return true;
      return Boolean(
        preEl.isContentEditable ||
        preEl.closest('[contenteditable="true"], .vf-editor-surface, .vf-editor-preview, .vf-editor, .vf-inline-panel, form')
      );
    };

    const attachCodeCopyButtons = (root) => {
      const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
      const candidates = [];
      if (scope instanceof HTMLElement && scope.matches('.vf-post-content pre')) {
        candidates.push(scope);
      }
      scope.querySelectorAll('.vf-post-content pre').forEach((el) => candidates.push(el));

      candidates.forEach((preEl) => {
        if (isEditableOrPreviewPre(preEl)) return;
        if (preEl.closest('.vf-pre-wrap, .vf-code-wrap')) return;
        if (preEl.querySelector('.vf-code-copy-btn, .vf-code-copy, [data-vf-code-copy]')) return;
        const parent = preEl.parentNode;
        if (!parent) return;

        const wrap = document.createElement('div');
        wrap.className = 'vf-pre-wrap';
        parent.insertBefore(wrap, preEl);
        wrap.appendChild(preEl);

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'vf-code-copy-btn';
        btn.setAttribute('data-vf-code-copy', '1');
        btn.setAttribute('aria-label', 'Kopiuj blok kodu');
        btn.textContent = 'Kopiuj kod';
        btn.addEventListener('click', (ev) => {
          ev.stopPropagation();
          const clone = preEl.cloneNode(true);
          clone.querySelectorAll('.vf-code-copy-btn, .vf-code-copy, [data-vf-code-copy]').forEach((n) => n.remove());
          const codeText = (clone.textContent || '').trim();
          if (!codeText) return;
          copyWithFallback(codeText, () => {
            btn.classList.add('is-copied');
            btn.textContent = 'Skopiowano!';
            setTimeout(() => {
              btn.classList.remove('is-copied');
              btn.textContent = 'Kopiuj kod';
            }, 1600);
          });
        });
        wrap.appendChild(btn);
      });
    };

    attachCodeCopyButtons(document);

    const postsContainer = document.querySelector('[data-vf-posts-container]');
    if (postsContainer && typeof MutationObserver !== 'undefined') {
      const mo = new MutationObserver((muts) => {
        muts.forEach((m) => {
          if (m.target instanceof HTMLElement && m.target.closest('[contenteditable="true"], .vf-editor-surface, .vf-editor-preview, .vf-inline-panel, form')) {
            return;
          }
          m.addedNodes.forEach((node) => {
            if (node instanceof HTMLElement && !node.closest('[contenteditable="true"], .vf-editor-surface, .vf-editor-preview, .vf-inline-panel, form')) {
              attachCodeCopyButtons(node);
            }
          });
        });
      });
      mo.observe(postsContainer, { childList: true, subtree: true });
    }
  })();

  // Profile Tabbar Horizontal Scroll Controller (mouse wheel + drag + prev/next arrows + active centering)
  (() => {
    document.querySelectorAll('.vf-profile-tabbar-wrap').forEach((wrap) => {
      const bar = wrap.querySelector('.vf-profile-tabbar');
      if (!bar || wrap.dataset.vfTabScrollBound === '1') return;
      wrap.dataset.vfTabScrollBound = '1';

      const prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.className = 'vf-tabbar-scroll-btn is-prev';
      prevBtn.setAttribute('aria-label', 'Przewiń zakładki w lewo');
      prevBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>';
      prevBtn.hidden = true;

      const nextBtn = document.createElement('button');
      nextBtn.type = 'button';
      nextBtn.className = 'vf-tabbar-scroll-btn is-next';
      nextBtn.setAttribute('aria-label', 'Przewiń zakładki w prawo');
      nextBtn.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>';
      nextBtn.hidden = true;

      wrap.appendChild(prevBtn);
      wrap.appendChild(nextBtn);

      const syncArrows = () => {
        const maxScroll = Math.max(0, bar.scrollWidth - bar.clientWidth);
        if (maxScroll <= 2) {
          prevBtn.hidden = true;
          nextBtn.hidden = true;
          return;
        }
        prevBtn.hidden = bar.scrollLeft <= 2;
        nextBtn.hidden = bar.scrollLeft >= maxScroll - 2;
      };

      prevBtn.addEventListener('click', () => {
        bar.scrollBy({ left: -Math.max(160, Math.round(bar.clientWidth * 0.55)), behavior: 'smooth' });
      });
      nextBtn.addEventListener('click', () => {
        bar.scrollBy({ left: Math.max(160, Math.round(bar.clientWidth * 0.55)), behavior: 'smooth' });
      });

      bar.addEventListener('wheel', (e) => {
        if (bar.scrollWidth <= bar.clientWidth + 2) return;
        if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
          e.preventDefault();
          bar.scrollLeft += e.deltaY;
          syncArrows();
        }
      }, { passive: false });

      let dragDown = false;
      let dragMoved = false;
      let dragStartX = 0;
      let dragStartScroll = 0;

      bar.addEventListener('pointerdown', (e) => {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        if (bar.scrollWidth <= bar.clientWidth + 2) return;
        dragDown = true;
        dragMoved = false;
        dragStartX = e.clientX;
        dragStartScroll = bar.scrollLeft;
      });
      window.addEventListener('pointermove', (e) => {
        if (!dragDown) return;
        const dx = e.clientX - dragStartX;
        if (!dragMoved && Math.abs(dx) > 6) {
          dragMoved = true;
          bar.classList.add('is-dragging');
        }
        if (dragMoved) {
          bar.scrollLeft = dragStartScroll - dx;
          syncArrows();
        }
      });
      window.addEventListener('pointerup', () => {
        if (!dragDown) return;
        dragDown = false;
        bar.classList.remove('is-dragging');
        if (dragMoved) {
          window.setTimeout(() => { dragMoved = false; }, 40);
        }
      });
      bar.addEventListener('click', (e) => {
        if (dragMoved) {
          e.preventDefault();
          e.stopPropagation();
          return;
        }
        const clickedTab = e.target?.closest?.('.vf-profile-tab');
        if (clickedTab && typeof clickedTab.scrollIntoView === 'function') {
          requestAnimationFrame(() => {
            clickedTab.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
          });
        }
      }, true);

      bar.addEventListener('scroll', syncArrows, { passive: true });
      window.addEventListener('resize', syncArrows, { passive: true });
      if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(syncArrows).observe(bar);
      }

      const activeTab = bar.querySelector('.vf-profile-tab.is-active');
      if (activeTab && typeof activeTab.scrollIntoView === 'function') {
        requestAnimationFrame(() => {
          activeTab.scrollIntoView({ behavior: 'auto', inline: 'nearest', block: 'nearest' });
          syncArrows();
        });
      } else {
        requestAnimationFrame(syncArrows);
      }
      setTimeout(syncArrows, 220);
    });
  })();

  // v6.44: Cookie Consent Banner (GDPR/RODO)
  (() => {
    const banner = document.querySelector('[data-vf-cookie-banner]');
    if (!banner) return;
    const STORAGE_KEY = 'vf_cookie_consent_v1';
    const hasCookieConsent = () => {
      try {
        if (window.localStorage && window.localStorage.getItem(STORAGE_KEY)) return true;
      } catch {}
      return /(?:^|;\s*)vf_cookie_consent=(all|essential)(?:;|$)/.test(document.cookie || '');
    };
    const saveCookieConsent = (choice) => {
      const normalized = choice === 'essential' ? 'essential' : 'all';
      try {
        if (window.localStorage) {
          window.localStorage.setItem(STORAGE_KEY, JSON.stringify({
            choice: normalized,
            ts: Date.now(),
          }));
        }
      } catch {}
      try {
        const secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `vf_cookie_consent=${normalized}; path=/; max-age=31536000; SameSite=Lax${secure}`;
      } catch {}
    };

    if (!hasCookieConsent()) {
      banner.hidden = false;
      requestAnimationFrame(() => {
        banner.classList.add('is-visible');
      });
    }

    const detailsBtn = banner.querySelector('[data-vf-cookie-toggle-details]');
    const detailsBox = banner.querySelector('[data-vf-cookie-details]');
    if (detailsBtn && detailsBox) {
      detailsBtn.addEventListener('click', () => {
        const nextOpen = detailsBox.hidden;
        detailsBox.hidden = !nextOpen;
        detailsBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
        detailsBtn.textContent = nextOpen ? 'Ukryj szczegóły' : 'Szczegóły';
      });
    }

    banner.querySelectorAll('[data-vf-cookie-accept]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const choice = btn.getAttribute('data-vf-cookie-accept') || 'all';
        saveCookieConsent(choice);
        banner.classList.remove('is-visible');
        window.setTimeout(() => {
          banner.hidden = true;
        }, 240);
        if (typeof window.vfToast === 'function') {
          window.vfToast(
            choice === 'essential'
              ? 'Zapisano: tylko niezbędne pliki cookies.'
              : 'Zaakceptowano wszystkie pliki cookies.',
            'success'
          );
        }
      });
    });
  })();

  // v6.44: CSP-safe announcement dismiss + session memory
  (() => {
    const STORAGE_KEY = 'vf_dismissed_announcements_v1';
    const readDismissed = () => {
      try {
        const raw = window.sessionStorage ? window.sessionStorage.getItem(STORAGE_KEY) : '';
        const arr = raw ? JSON.parse(raw) : [];
        return Array.isArray(arr) ? arr.map(String) : [];
      } catch {
        return [];
      }
    };
    const saveDismissed = (ids) => {
      try {
        if (window.sessionStorage) {
          window.sessionStorage.setItem(STORAGE_KEY, JSON.stringify(ids.slice(-40)));
        }
      } catch {}
    };

    const dismissed = readDismissed();
    if (dismissed.length > 0) {
      document.querySelectorAll('.vf-announcement[data-vf-announcement-id]').forEach((el) => {
        const id = String(el.getAttribute('data-vf-announcement-id') || '');
        if (id && dismissed.includes(id)) el.remove();
      });
    }

    document.addEventListener('click', (e) => {
      const btn = e.target?.closest?.('[data-vf-announcement-close]');
      if (!btn) return;
      e.preventDefault();
      const box = btn.closest('.vf-announcement');
      const id = String(
        btn.getAttribute('data-vf-announcement-id') ||
        box?.getAttribute('data-vf-announcement-id') ||
        ''
      );
      if (id) {
        const list = readDismissed();
        if (!list.includes(id)) {
          list.push(id);
          saveDismissed(list);
        }
      }
      if (box) box.remove();
    });
  })();

  // v6.44: CSP-safe back navigation button (error page)
  document.addEventListener('click', (e) => {
    const btn = e.target?.closest?.('[data-vf-go-back]');
    if (!btn) return;
    e.preventDefault();
    if (window.history.length > 1) {
      window.history.back();
    } else {
      window.location.href = '/';
    }
  });

  // v6.45: Edit Profile Modal controller
  (() => {
    const modal = document.querySelector('[data-vf-edit-profile-modal]');
    if (!modal) return;
    const openModal = () => {
      modal.hidden = false;
      requestAnimationFrame(() => modal.classList.add('is-open'));
      document.body.classList.add('vf-modal-open');
      if (typeof vfSyncModalBodyLock === 'function') vfSyncModalBodyLock();
      const firstInput = modal.querySelector('input:not([type="hidden"]):not([hidden]), textarea');
      if (firstInput && typeof firstInput.focus === 'function') {
        window.setTimeout(() => firstInput.focus({ preventScroll: true }), 80);
      }
    };
    const closeModal = () => {
      modal.classList.remove('is-open');
      window.setTimeout(() => {
        modal.hidden = true;
        document.body.classList.remove('vf-modal-open');
        if (typeof vfSyncModalBodyLock === 'function') vfSyncModalBodyLock();
      }, 170);
    };

    document.addEventListener('click', (e) => {
      if (e.target?.closest?.('[data-vf-edit-profile-open]')) {
        e.preventDefault();
        openModal();
        return;
      }
      if (e.target?.closest?.('[data-vf-edit-profile-close]')) {
        e.preventDefault();
        closeModal();
      }
    });
    modal.addEventListener('click', (e) => {
      if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !modal.hidden) {
        closeModal();
      }
    });

    const params = new URLSearchParams(window.location.search || '');
    const shouldAutoOpen =
      modal.getAttribute('data-auto-open') === '1' ||
      params.get('edit') === '1' ||
      window.location.hash === '#edit-profile';
    if (shouldAutoOpen) {
      openModal();
      if (params.get('edit') === '1' && window.history && typeof window.history.replaceState === 'function') {
        params.delete('edit');
        const qs = params.toString();
        const nextUrl = window.location.pathname + (qs ? `?${qs}` : '') + (window.location.hash === '#edit-profile' ? '' : window.location.hash);
        window.history.replaceState(null, '', nextUrl);
      }
    }
  })();

  // v6.46: Compact mobile topic actions & moderation dock toggles (mutually exclusive)
  document.addEventListener('click', (e) => {
    const actionsBtn = e.target?.closest?.('[data-vf-topic-actions-toggle]');
    if (actionsBtn) {
      e.preventDefault();
      const actionsDock = document.querySelector('[data-vf-topic-actions-dock]');
      const modDock = document.querySelector('[data-vf-topic-mod-dock]');
      const modBtn = document.querySelector('[data-vf-topic-mod-toggle]');
      if (!actionsDock) return;
      const nextOpen = !actionsDock.classList.contains('is-mobile-open');
      actionsDock.classList.toggle('is-mobile-open', nextOpen);
      actionsBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
      actionsBtn.classList.toggle('is-active', nextOpen);
      if (nextOpen && modDock && modDock.classList.contains('is-mobile-open')) {
        modDock.classList.remove('is-mobile-open');
        if (modBtn) {
          modBtn.setAttribute('aria-expanded', 'false');
          modBtn.classList.remove('is-active');
        }
      }
      return;
    }
    const toggleBtn = e.target?.closest?.('[data-vf-topic-mod-toggle]');
    if (!toggleBtn) return;
    e.preventDefault();
    const dock = document.querySelector('[data-vf-topic-mod-dock]');
    const actionsDock = document.querySelector('[data-vf-topic-actions-dock]');
    const actionsToggleBtn = document.querySelector('[data-vf-topic-actions-toggle]');
    if (!dock) return;
    const nextOpen = !dock.classList.contains('is-mobile-open');
    dock.classList.toggle('is-mobile-open', nextOpen);
    toggleBtn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
    toggleBtn.classList.toggle('is-active', nextOpen);
    if (nextOpen && actionsDock && actionsDock.classList.contains('is-mobile-open')) {
      actionsDock.classList.remove('is-mobile-open');
      if (actionsToggleBtn) {
        actionsToggleBtn.setAttribute('aria-expanded', 'false');
        actionsToggleBtn.classList.remove('is-active');
      }
    }
  });

  // v6.45: CSP-safe delegated handlers (auto-submit filters, secondary groups, details opener, ACP menu actions)
  document.addEventListener('change', (e) => {
    const autoEl = e.target?.closest?.('[data-vf-auto-submit]');
    if (autoEl && autoEl.form) {
      autoEl.form.submit();
      return;
    }
    const secCheck = e.target?.closest?.('[data-vf-sec-group-check]');
    if (secCheck) {
      const chip = secCheck.closest('.vf-sec-group-chip');
      if (chip) chip.classList.toggle('is-checked', Boolean(secCheck.checked));
      const wrap = secCheck.closest('.vf-sec-groups-compact');
      const countNode = wrap?.parentElement?.querySelector?.('[data-vf-sec-groups-count]');
      if (wrap && countNode) {
        countNode.textContent = String(wrap.querySelectorAll('input:checked').length);
      }
    }
  });

  document.addEventListener('click', (e) => {
    const togglePanelBtn = e.target?.closest?.('[data-vf-toggle-panel]');
    if (togglePanelBtn) {
      const targetId = togglePanelBtn.getAttribute('data-vf-toggle-panel') || '';
      const panelEl = targetId ? document.getElementById(targetId) : null;
      if (panelEl) {
        const willOpen = panelEl.hidden;
        panelEl.hidden = !willOpen;
        document.querySelectorAll(`[data-vf-toggle-panel="${CSS.escape(targetId)}"]`).forEach((btn) => {
          btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
        if (willOpen) {
          panelEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
          const firstInput = panelEl.querySelector('input[type="text"], input:not([type="hidden"]), textarea');
          if (firstInput && typeof firstInput.focus === 'function') {
            setTimeout(() => firstInput.focus(), 140);
          }
        }
      }
      return;
    }
    const closePanelBtn = e.target?.closest?.('[data-vf-close-panel]');
    if (closePanelBtn) {
      const targetId = closePanelBtn.getAttribute('data-vf-close-panel') || '';
      const panelEl = targetId ? document.getElementById(targetId) : null;
      if (panelEl) {
        panelEl.hidden = true;
        document.querySelectorAll(`[data-vf-toggle-panel="${CSS.escape(targetId)}"]`).forEach((btn) => {
          btn.setAttribute('aria-expanded', 'false');
        });
      }
      return;
    }
    const detailsTrigger = e.target?.closest?.('[data-vf-open-details]');
    if (detailsTrigger) {
      const targetId = detailsTrigger.getAttribute('data-vf-open-details') || '';
      const detailsEl = targetId ? document.getElementById(targetId) : null;
      if (detailsEl && 'open' in detailsEl) {
        detailsEl.open = true;
      }
      return;
    }
    const menuBtn = e.target?.closest?.('[data-vf-menu-btn]');
    if (menuBtn && menuBtn.form) {
      const actionVal = menuBtn.getAttribute('data-vf-menu-btn') || '';
      const itemId = menuBtn.getAttribute('data-vf-menu-item-id') || '';
      const actionInput = menuBtn.form.querySelector('[data-vf-menu-action]');
      const targetInput = menuBtn.form.querySelector('[data-vf-menu-target-id]');
      if (actionInput && actionVal) actionInput.value = actionVal;
      if (targetInput && itemId) targetInput.value = itemId;
    }
  });

  // v6.46: Portal all modals directly onto document.body so position:fixed is always viewport-relative
  document.querySelectorAll('.vf-modal-backdrop, .vf-quick-modal, .vf-chat-mod-modal, .vf-readers-modal, .vf-lightbox').forEach((modalEl) => {
    if (modalEl && modalEl.parentElement && modalEl.parentElement !== document.body) {
      document.body.appendChild(modalEl);
    }
  });

  // v6.47: Keep CSRF tokens synchronized across bfcache restores and multi-tab login transitions
  let vfLastCsrfSyncAt = Date.now();
  const vfRefreshSessionCsrf = async (force = false) => {
    if (!document.querySelector('[data-vf-notif-trigger]')) return;
    const now = Date.now();
    if (!force && now - vfLastCsrfSyncAt < 60000) return;
    vfLastCsrfSyncAt = now;
    try {
      const res = await fetch(vfUrl('/api/notifications'), {
        headers: { Accept: 'application/json' },
        cache: 'no-store',
        credentials: 'same-origin',
      });
      if (!res.ok) return;
      const data = await res.json();
      if (data && typeof data.csrf_token === 'string' && data.csrf_token) {
        vfSyncCsrfToken(data.csrf_token);
      }
      if (data && typeof data.unread === 'number') {
        syncNotifBadgesGlobal(data.unread);
      }
    } catch {
      // ignore transient network errors
    }
  };
  window.addEventListener('pageshow', (e) => {
    if (e && e.persisted) {
      vfRefreshSessionCsrf(true);
    }
  });
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      vfRefreshSessionCsrf(false);
    }
  });

  // v6.48: Staff Contact 1-click Discord copy with animated feedback
  document.addEventListener('click', async (e) => {
    const copyBtn = e.target?.closest?.('[data-vf-copy-contact]');
    if (!copyBtn) return;
    const text = copyBtn.getAttribute('data-vf-copy-contact') || '';
    const label = copyBtn.getAttribute('data-vf-copy-label') || 'Kontakt';
    if (!text) return;
    try {
      if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        await navigator.clipboard.writeText(text);
      } else {
        const tmp = document.createElement('textarea');
        tmp.value = text;
        tmp.setAttribute('readonly', 'readonly');
        tmp.style.position = 'fixed';
        tmp.style.opacity = '0';
        document.body.appendChild(tmp);
        tmp.select();
        document.execCommand('copy');
        tmp.remove();
      }
      const spanEl = copyBtn.querySelector('span');
      const prevText = spanEl ? spanEl.textContent : '';
      copyBtn.classList.add('is-copied');
      if (spanEl) spanEl.textContent = 'Skopiowano!';
      if (typeof showToast === 'function') {
        showToast(`${label} skopiowany: ${text}`, 'success');
      }
      window.setTimeout(() => {
        copyBtn.classList.remove('is-copied');
        if (spanEl && prevText) spanEl.textContent = prevText;
      }, 1700);
    } catch {
      // ignore clipboard errors
    }
  });

  // v6.48: Subtle cursor-tracked spotlight highlight on sidebar cards (desktop pointer only)
  const sidebarAnimated = document.querySelector('[data-vf-sidebar-animated]');
  if (sidebarAnimated && window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    let sbRaf = 0;
    let sbCard = null;
    let sbX = 0;
    let sbY = 0;
    sidebarAnimated.addEventListener('pointermove', (e) => {
      const card = e.target?.closest?.('.vf-card');
      if (!card || !sidebarAnimated.contains(card)) return;
      sbCard = card;
      sbX = e.clientX;
      sbY = e.clientY;
      if (sbRaf) return;
      sbRaf = window.requestAnimationFrame(() => {
        sbRaf = 0;
        if (!sbCard) return;
        const rect = sbCard.getBoundingClientRect();
        sbCard.style.setProperty('--sb-mx', `${Math.round(sbX - rect.left)}px`);
        sbCard.style.setProperty('--sb-my', `${Math.round(sbY - rect.top)}px`);
      });
    }, { passive: true });
  }

  // v6.48: Topic reading progress hairline bar (compositor-only transform: scaleX)
  const readProgressBar = document.querySelector('[data-vf-read-progress] > span');
  if (readProgressBar) {
    let rpRaf = 0;
    const updateReadProgress = () => {
      rpRaf = 0;
      const docEl = document.documentElement;
      const maxScroll = Math.max(1, docEl.scrollHeight - window.innerHeight);
      const pct = Math.max(0, Math.min(1, window.scrollY / maxScroll));
      readProgressBar.style.transform = `scaleX(${pct.toFixed(4)})`;
    };
    window.addEventListener('scroll', () => {
      if (!rpRaf) rpRaf = window.requestAnimationFrame(updateReadProgress);
    }, { passive: true });
    updateReadProgress();
  }

  // v6.49: Collapsible check-dropdown live selection counter (syncs on change & preset clicks)
  const syncCheckDropdownCount = (dd) => {
    if (!dd) return;
    const countEl = dd.querySelector('[data-vf-check-dropdown-count]');
    if (!countEl) return;
    const checked = dd.querySelectorAll('input[type="checkbox"]:checked').length;
    countEl.textContent = String(checked);
  };
  document.addEventListener('change', (e) => {
    const cb = e.target?.closest?.('input[type="checkbox"]');
    if (!cb) return;
    const dd = cb.closest('[data-vf-check-dropdown]');
    if (dd) syncCheckDropdownCount(dd);
  });
  document.addEventListener('click', (e) => {
    const presetBtn = e.target?.closest?.('[data-vf-modtpl-group-preset]');
    if (!presetBtn) return;
    const box = presetBtn.closest('.vf-modtpl-box');
    const dd = box?.querySelector?.('[data-vf-check-dropdown]');
    if (dd) {
      window.setTimeout(() => syncCheckDropdownCount(dd), 0);
    }
  });

  // v6.49: Staff Contact live forum member search picker (searches ALL members via /api/members/search)
  document.querySelectorAll('[data-vf-sc-member-picker]').forEach((picker) => {
    const idInput = picker.querySelector('[data-vf-sc-member-id]');
    const textInput = picker.querySelector('[data-vf-sc-member-input]');
    const clearBtn = picker.querySelector('[data-vf-sc-member-clear]');
    const badge = picker.querySelector('[data-vf-sc-member-badge]');
    const badgeText = picker.querySelector('[data-vf-sc-member-badge-text]');
    const menu = picker.querySelector('[data-vf-sc-member-results]');
    if (!idInput || !textInput || !menu) return;

    let staffSeed = [];
    try {
      const parsed = JSON.parse(picker.getAttribute('data-vf-sc-staff-seed') || '[]');
      if (Array.isArray(parsed)) staffSeed = parsed;
    } catch {
      staffSeed = [];
    }

    let searchTimer = 0;
    let activeReq = 0;

    const closeMenu = () => {
      menu.hidden = true;
    };

    const setLinkedMember = (id, username) => {
      idInput.value = String(id || 0);
      if (id > 0) {
        textInput.value = username || '';
        if (badgeText) badgeText.textContent = `Powiązano: ${username || ('#' + id)} (#${id})`;
        if (badge) badge.hidden = false;
        if (clearBtn) clearBtn.hidden = false;
      } else {
        if (badgeText) badgeText.textContent = '';
        if (badge) badge.hidden = true;
        if (clearBtn) clearBtn.hidden = true;
      }
      closeMenu();
    };

    const renderList = (items, heading) => {
      menu.innerHTML = '';
      if (heading) {
        const h = document.createElement('div');
        h.className = 'vf-sc-picker-head';
        h.textContent = heading;
        menu.appendChild(h);
      }
      if (!items || !items.length) {
        const empty = document.createElement('div');
        empty.className = 'vf-sc-picker-empty';
        empty.textContent = 'Brak pasujących użytkowników. Wpisz dokładny nick lub ID.';
        menu.appendChild(empty);
        menu.hidden = false;
        return;
      }
      items.forEach((u) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'vf-sc-picker-item';
        const left = document.createElement('span');
        left.className = 'vf-sc-picker-item-left';
        const dot = document.createElement('span');
        dot.className = 'vf-sc-picker-dot';
        const hex = String(u.group_color || u.color_hex || '#64748b');
        dot.style.background = /^#[0-9a-f]{6}$/i.test(hex) ? hex : '#64748b';
        const nameEl = document.createElement('span');
        nameEl.className = 'vf-sc-picker-name';
        nameEl.textContent = String(u.username || '');
        const idEl = document.createElement('span');
        idEl.className = 'vf-sc-picker-id';
        idEl.textContent = `#${Number(u.id || 0)}`;
        left.append(dot, nameEl, idEl);

        const grpEl = document.createElement('span');
        grpEl.className = 'vf-sc-picker-group';
        grpEl.textContent = String(u.group_name || '');

        btn.append(left, grpEl);
        btn.addEventListener('mousedown', (ev) => {
          ev.preventDefault();
          setLinkedMember(Number(u.id || 0), String(u.username || ''));
        });
        menu.appendChild(btn);
      });
      menu.hidden = false;
    };

    const runQuery = async (raw) => {
      const q = raw.trim();
      if (!q) {
        if (staffSeed.length > 0) {
          renderList(staffSeed.slice(0, 12), 'Ekipa forum (kliknij aby wybrać)');
        } else {
          closeMenu();
        }
        return;
      }
      const reqId = ++activeReq;
      const localMatches = staffSeed.filter((u) =>
        String(u.username || '').toLowerCase().includes(q.toLowerCase()) || String(u.id || '') === q
      );
      if (localMatches.length > 0 && q.length < 2) {
        renderList(localMatches.slice(0, 10), 'Ekipa forum');
      }
      try {
        const res = await fetch(vfUrl(`/api/members/search?q=${encodeURIComponent(q)}&limit=12`), {
          headers: { Accept: 'application/json' },
          credentials: 'same-origin',
          cache: 'no-store',
        });
        if (reqId !== activeReq || !res.ok) return;
        const data = await res.json();
        const apiItems = Array.isArray(data?.items) ? data.items : [];
        const seen = new Set();
        const merged = [];
        [...apiItems, ...localMatches].forEach((row) => {
          const rid = Number(row?.id || 0);
          if (rid > 0 && !seen.has(rid)) {
            seen.add(rid);
            merged.push(row);
          }
        });
        renderList(merged.slice(0, 12), 'Wyniki wyszukiwania użytkowników');
      } catch {
        if (reqId === activeReq && localMatches.length > 0) {
          renderList(localMatches.slice(0, 12), 'Ekipa forum');
        }
      }
    };

    textInput.addEventListener('focus', () => {
      runQuery(textInput.value);
    });
    textInput.addEventListener('input', () => {
      idInput.value = '0';
      if (badge) badge.hidden = true;
      if (clearBtn) clearBtn.hidden = textInput.value.trim() === '';
      window.clearTimeout(searchTimer);
      searchTimer = window.setTimeout(() => runQuery(textInput.value), 160);
    });
    textInput.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') {
        closeMenu();
      }
    });
    if (clearBtn) {
      clearBtn.addEventListener('click', () => {
        textInput.value = '';
        setLinkedMember(0, '');
        textInput.focus();
      });
    }
    document.addEventListener('click', (ev) => {
      if (!picker.contains(ev.target)) {
        closeMenu();
      }
    });
  });

  // v6.56: Interaktywny efekt ambient spotlight pod kursorem na wyróżnionych kartach (desktop fine-pointer)
  if (isHoverPointer() && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
    document.addEventListener('pointermove', (ev) => {
      const card = ev.target && ev.target.closest ? ev.target.closest('[data-vf-spotlight]') : null;
      if (!card) return;
      const rect = card.getBoundingClientRect();
      if (rect.width <= 0 || rect.height <= 0) return;
      const x = Math.round(ev.clientX - rect.left);
      const y = Math.round(ev.clientY - rect.top);
      card.style.setProperty('--vf-mx', `${x}px`);
      card.style.setProperty('--vf-my', `${y}px`);
    }, { passive: true });
  }

  // v6.56: Szybkie kopiowanie linku do statusu / sekcji + delikatne podświetlenie celu z hasha
  document.addEventListener('click', async (ev) => {
    const copyLinkBtn = ev.target && ev.target.closest ? ev.target.closest('[data-vf-copy-link]') : null;
    if (!copyLinkBtn) return;
    ev.preventDefault();
    const rawTarget = String(copyLinkBtn.getAttribute('data-vf-copy-link') || '').trim();
    if (!rawTarget) return;
    const fullUrl = rawTarget.startsWith('#')
      ? `${window.location.origin}${window.location.pathname}${window.location.search}${rawTarget}`
      : new URL(rawTarget, window.location.origin).toString();
    try {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        await navigator.clipboard.writeText(fullUrl);
      } else {
        const ta = document.createElement('textarea');
        ta.value = fullUrl;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
      }
      copyLinkBtn.classList.add('is-copied');
      window.setTimeout(() => copyLinkBtn.classList.remove('is-copied'), 1200);
    } catch {
      // brak komunikatu błędu przy cichym kopiowaniu
    }
  });

  if (window.location.hash && /^#vf-status-\d+$/.test(window.location.hash)) {
    const targetStatus = document.querySelector(window.location.hash);
    if (targetStatus) {
      targetStatus.classList.add('is-hash-highlight');
      window.setTimeout(() => targetStatus.classList.remove('is-hash-highlight'), 2800);
    }
  }

  // Obsługa [data-vf-scroll-top] jest już obsłużona w głównym kontrolerze scrolla (bez duplikacji nasłuchów)

  // ===== v6.57: Kontakt z administracją — interaktywny 3D Tilt, Glare, Ripple i filtr Online =====
  const staffContactCards = document.querySelectorAll('[data-vf-staff-contact-card]');
  const prefersReducedMotion = Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const supportsFineHover = Boolean(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);

  staffContactCards.forEach((scCard) => {
    const filterBtn = scCard.querySelector('[data-vf-sc-filter-online]');
    const rows = Array.from(scCard.querySelectorAll('[data-vf-sc-row], [data-vf-sc-tilt]'));
    const tiltRows = Array.from(scCard.querySelectorAll('[data-vf-sc-tilt]'));

    if (filterBtn && rows.length > 0) {
      let onlyOnline = false;
      filterBtn.addEventListener('click', () => {
        onlyOnline = !onlyOnline;
        filterBtn.classList.toggle('is-filtering', onlyOnline);
        filterBtn.setAttribute('aria-pressed', onlyOnline ? 'true' : 'false');
        rows.forEach((row) => {
          const isOn = row.getAttribute('data-sc-online') === '1';
          row.hidden = onlyOnline && !isOn;
        });
      });
    }

    if (supportsFineHover && !prefersReducedMotion && tiltRows.length > 0) {
      tiltRows.forEach((row) => {
        let rafId = 0;
        let nextRx = 0;
        let nextRy = 0;
        let nextGx = 50;
        let nextGy = 50;
        const commit = () => {
          rafId = 0;
          row.style.setProperty('--sc-rx', `${nextRx.toFixed(2)}deg`);
          row.style.setProperty('--sc-ry', `${nextRy.toFixed(2)}deg`);
          row.style.setProperty('--sc-gx', `${nextGx.toFixed(1)}%`);
          row.style.setProperty('--sc-gy', `${nextGy.toFixed(1)}%`);
        };
        row.addEventListener('mousemove', (e) => {
          const rect = row.getBoundingClientRect();
          if (rect.width <= 0 || rect.height <= 0) return;
          const px = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
          const py = Math.max(0, Math.min(1, (e.clientY - rect.top) / rect.height));
          nextRy = (px - 0.5) * 7.5;
          nextRx = (0.5 - py) * 6.5;
          nextGx = px * 100;
          nextGy = py * 100;
          row.classList.add('is-tilting');
          if (!rafId) rafId = window.requestAnimationFrame(commit);
        }, { passive: true });
        row.addEventListener('mouseleave', () => {
          if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = 0;
          }
          row.classList.remove('is-tilting');
          row.style.setProperty('--sc-rx', '0deg');
          row.style.setProperty('--sc-ry', '0deg');
        });
      });
    }

    scCard.addEventListener('click', (e) => {
      const btn = e.target?.closest?.('.vf-sc-btn');
      if (!btn || prefersReducedMotion) return;
      const rect = btn.getBoundingClientRect();
      const rip = document.createElement('span');
      rip.className = 'vf-sc-ripple';
      const sz = Math.max(rect.width, rect.height) * 1.4;
      rip.style.width = `${sz}px`;
      rip.style.height = `${sz}px`;
      rip.style.left = `${(e.clientX - rect.left) - (sz / 2)}px`;
      rip.style.top = `${(e.clientY - rect.top) - (sz / 2)}px`;
      btn.appendChild(rip);
      window.setTimeout(() => rip.remove(), 520);
    });
  });

  // ===== v6.57: Rich Achievement Hovercard (posty + profil użytkownika) =====
  const achHovercard = document.querySelector('[data-vf-ach-hovercard]');
  if (achHovercard) {
    let achShowTimer = 0;
    let achHideTimer = 0;
    let achActiveTrigger = null;

    const clearAchTimers = () => {
      if (achShowTimer) { window.clearTimeout(achShowTimer); achShowTimer = 0; }
      if (achHideTimer) { window.clearTimeout(achHideTimer); achHideTimer = 0; }
    };

    const hideAchHovercard = () => {
      clearAchTimers();
      achActiveTrigger = null;
      achHovercard.classList.remove('is-open');
      achHovercard.hidden = true;
    };

    const scheduleAchHide = () => {
      if (achShowTimer) { window.clearTimeout(achShowTimer); achShowTimer = 0; }
      if (achHideTimer) window.clearTimeout(achHideTimer);
      achHideTimer = window.setTimeout(hideAchHovercard, 170);
    };

    const placeAchHovercard = (trigger) => {
      const rect = trigger.getBoundingClientRect();
      const cw = achHovercard.offsetWidth || 292;
      const ch = achHovercard.offsetHeight || 140;
      const pad = 10;
      let left = rect.left + (rect.width / 2) - (cw / 2);
      left = Math.max(pad, Math.min(window.innerWidth - cw - pad, left));
      let top = rect.top - ch - 10;
      if (top < pad) {
        top = rect.bottom + 10;
      }
      if (top + ch > window.innerHeight - pad) {
        top = Math.max(pad, window.innerHeight - ch - pad);
      }
      achHovercard.style.left = `${Math.round(left)}px`;
      achHovercard.style.top = `${Math.round(top)}px`;
    };

    const showAchHovercard = (trigger) => {
      const title = trigger.getAttribute('data-ach-title') || '';
      if (!title) return;
      const desc = trigger.getAttribute('data-ach-desc') || '';
      const note = trigger.getAttribute('data-ach-note') || '';
      const rule = trigger.getAttribute('data-ach-rule') || '';
      const dateStr = trigger.getAttribute('data-ach-date') || '';
      const color = trigger.getAttribute('data-ach-color') || '#3b82f6';
      const svgEl = trigger.querySelector('svg');
      const iconSvg = svgEl ? svgEl.outerHTML : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>';

      achActiveTrigger = trigger;
      achHovercard.style.setProperty('--ach-c', color);
      achHovercard.innerHTML = `
        <div class="vf-ach-hc-head">
          <span class="vf-ach-hc-ico" aria-hidden="true">${iconSvg}</span>
          <div class="vf-ach-hc-meta">
            <div class="vf-ach-hc-title">${esc(title)}</div>
            <div class="vf-ach-hc-status">
              <span class="vf-ach-hc-dot" aria-hidden="true"></span>
              <span>Odblokowane${dateStr ? ` · ${esc(dateStr)}` : ''}</span>
            </div>
          </div>
        </div>
        ${desc ? `<p class="vf-ach-hc-desc">${esc(desc)}</p>` : ''}
        ${note ? `<div class="vf-ach-hc-note">„${esc(note)}”</div>` : ''}
        ${rule ? `<div class="vf-ach-hc-foot"><span>${esc(rule)}</span></div>` : ''}
      `;
      achHovercard.hidden = false;
      placeAchHovercard(trigger);
      window.requestAnimationFrame(() => achHovercard.classList.add('is-open'));
    };

    document.addEventListener('mouseover', (e) => {
      if (!supportsFineHover) return;
      const trg = e.target?.closest?.('[data-vf-ach-badge="1"]');
      if (!trg) return;
      if (e.relatedTarget && trg.contains(e.relatedTarget)) return;
      clearAchTimers();
      if (achActiveTrigger === trg && !achHovercard.hidden) return;
      achShowTimer = window.setTimeout(() => showAchHovercard(trg), 90);
    });
    document.addEventListener('mouseout', (e) => {
      if (!supportsFineHover) return;
      const trg = e.target?.closest?.('[data-vf-ach-badge="1"]');
      if (!trg) return;
      if (e.relatedTarget && (trg.contains(e.relatedTarget) || achHovercard.contains(e.relatedTarget))) return;
      scheduleAchHide();
    });
    document.addEventListener('focusin', (e) => {
      const trg = e.target?.closest?.('[data-vf-ach-badge="1"]');
      if (!trg) return;
      clearAchTimers();
      showAchHovercard(trg);
    });
    document.addEventListener('focusout', (e) => {
      const trg = e.target?.closest?.('[data-vf-ach-badge="1"]');
      if (!trg) return;
      scheduleAchHide();
    });
    document.addEventListener('click', (e) => {
      const trg = e.target?.closest?.('[data-vf-ach-badge="1"]');
      if (trg && !supportsFineHover) {
        e.preventDefault();
        if (achActiveTrigger === trg && !achHovercard.hidden) {
          hideAchHovercard();
        } else {
          clearAchTimers();
          showAchHovercard(trg);
        }
        return;
      }
      if (!achHovercard.hidden && !achHovercard.contains(e.target) && !trg) {
        hideAchHovercard();
      }
    });
    achHovercard.addEventListener('mouseenter', clearAchTimers);
    achHovercard.addEventListener('mouseleave', scheduleAchHide);
    window.addEventListener('scroll', () => {
      if (!achHovercard.hidden) hideAchHovercard();
    }, { passive: true });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !achHovercard.hidden) hideAchHovercard();
    });
  }

  // ===== v6.57: Anti-AFK Online Time Tracker (1 aktywna karta + realna aktywność użytkownika) =====
  if (document.body && document.body.getAttribute('data-vf-online-tracker') === '1') {
    const OT_ACC_KEY = 'vf-ot-acc-sec';
    const OT_TICK_LOCK_KEY = 'vf-ot-last-tick-ms';
    const OT_FLUSH_LOCK_KEY = 'vf-ot-last-flush-ms';
    const OT_TICK_MS = 5000;
    const OT_FLUSH_THRESHOLD_SEC = 30;
    const OT_IDLE_CUTOFF_MS = 120000;
    const OT_TAB_TICK_DEDUPE_MS = 4200;
    const OT_FLUSH_DEDUPE_MS = 26000;
    let lastInteractionAt = Date.now();
    let lastMouseMarkAt = 0;
    let otFlushing = false;
    let memAccSec = 0;

    const readAccSec = () => {
      try {
        const stored = Number(window.localStorage.getItem(OT_ACC_KEY) || '0');
        return Number.isFinite(stored) && stored >= 0 ? Math.min(60, stored) : memAccSec;
      } catch {
        return memAccSec;
      }
    };
    const writeAccSec = (val) => {
      const clamped = Math.max(0, Math.min(60, Math.round(val)));
      memAccSec = clamped;
      try {
        window.localStorage.setItem(OT_ACC_KEY, String(clamped));
      } catch {
        // ignore storage restrictions
      }
    };

    const markActive = () => {
      lastInteractionAt = Date.now();
    };
    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((evName) => {
      window.addEventListener(evName, markActive, { passive: true });
    });
    window.addEventListener('mousemove', () => {
      const now = Date.now();
      if (now - lastMouseMarkAt > 4000) {
        lastMouseMarkAt = now;
        lastInteractionAt = now;
      }
    }, { passive: true });

    const flushOnlineTime = async (useBeacon = false) => {
      if (otFlushing && !useBeacon) return;
      const now = Date.now();
      const acc = readAccSec();
      const minToSend = useBeacon ? 15 : OT_FLUSH_THRESHOLD_SEC;
      if (acc < minToSend) return;

      try {
        const lastFlush = Number(window.localStorage.getItem(OT_FLUSH_LOCK_KEY) || '0');
        if (lastFlush > 0 && (now - lastFlush) < OT_FLUSH_DEDUPE_MS) return;
        window.localStorage.setItem(OT_FLUSH_LOCK_KEY, String(now));
      } catch {
        // serwer nadal egzekwuje 25s cooldown per user
      }

      const csrf = vfCsrfToken();
      if (!csrf) return;
      const sendSec = Math.max(15, Math.min(60, acc));
      const fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('active_sec', String(sendSec));

      if (useBeacon && typeof navigator.sendBeacon === 'function') {
        try {
          if (navigator.sendBeacon(vfUrl('/api/online-time/ping'), fd)) {
            writeAccSec(0);
          }
        } catch {
          // ignoruj błędy beacon
        }
        return;
      }

      otFlushing = true;
      try {
        const res = await fetch(vfUrl('/api/online-time/ping'), {
          method: 'POST',
          headers: { Accept: 'application/json', 'X-Requested-With': 'fetch' },
          body: fd,
        });
        const data = await res.json().catch(() => null);
        if (data && typeof data.csrf_token === 'string' && data.csrf_token) {
          vfSyncCsrfToken(data.csrf_token);
        }
        if (res.ok && data && data.ok) {
          writeAccSec(0);
        }
      } catch {
        // ignoruj błędy sieci w tle — przy kolejnym cyklu spróbuje ponownie
      } finally {
        otFlushing = false;
      }
    };

    const tickOnlineTime = () => {
      if (document.visibilityState !== 'visible') return;
      const now = Date.now();
      if ((now - lastInteractionAt) > OT_IDLE_CUTOFF_MS) return;

      try {
        const lastTick = Number(window.localStorage.getItem(OT_TICK_LOCK_KEY) || '0');
        if (lastTick > 0 && (now - lastTick) < OT_TAB_TICK_DEDUPE_MS) return;
        window.localStorage.setItem(OT_TICK_LOCK_KEY, String(now));
      } catch {
        // fallback do pojedynczej karty
      }

      const nextAcc = Math.min(60, readAccSec() + Math.round(OT_TICK_MS / 1000));
      writeAccSec(nextAcc);
      if (nextAcc >= OT_FLUSH_THRESHOLD_SEC) {
        flushOnlineTime(false);
      }
    };

    document.addEventListener('visibilitychange', () => {
      if (document.visibilityState === 'visible') {
        lastInteractionAt = Date.now();
      } else {
        flushOnlineTime(true);
      }
    });
    window.addEventListener('pagehide', () => {
      flushOnlineTime(true);
    });

    window.setTimeout(() => {
      if (document.visibilityState === 'visible' && readAccSec() >= OT_FLUSH_THRESHOLD_SEC) {
        flushOnlineTime(false);
      }
    }, 3000);
    window.setInterval(tickOnlineTime, OT_TICK_MS);
  }

  // ===== v6.57: Widget Top czasu online (Tydzień / Miesiąc / Rok / Ogólnie) =====
  document.querySelectorAll('[data-vf-online-top]').forEach((otCard) => {
    const listEl = otCard.querySelector('[data-vf-ot-list]');
    const periodBtns = Array.from(otCard.querySelectorAll('[data-vf-ot-period]'));
    if (!listEl || periodBtns.length === 0) return;

    const cache = new Map();
    let activePeriod = 'week';

    const renderOtRows = (rows) => {
      const list = Array.isArray(rows) ? rows : [];
      if (list.length === 0) {
        listEl.innerHTML = '<div class="vf-row"><span class="vf-muted">Brak zarejestrowanego czasu online w tym okresie.</span></div>';
        return;
      }
      const maxSec = Math.max(1, ...list.map((r) => Number(r.seconds || 0)));
      listEl.innerHTML = list.map((r, idx) => {
        const sec = Number(r.seconds || 0);
        const pct = Math.max(8, Math.round((sec / maxSec) * 100));
        const uname = String(r.username || 'Użytkownik');
        const init = vfAvatarInitial(uname);
        const bg = vfAvatarColor(r.group_color, uname);
        const avStyle = vfAvatarBgStyle(r.avatar_url, r.group_color, uname);
        const avInner = r.avatar_url
          ? `<img src="${esc(r.avatar_url)}" alt="${esc(uname)}" data-vf-initials="${esc(init)}" loading="lazy" decoding="async">`
          : esc(init);
        const rankIcon = idx === 0
          ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm14 3c0 .6-.4 1-1 1H6c-.6 0-1-.4-1-1v-1h14v1z"/></svg>'
          : (idx === 1 || idx === 2
            ? '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M8.5 13 7 22l5-3 5 3-1.5-9"/></svg>'
            : `#${idx + 1}`);
        const rankTitle = idx === 0 ? '1. miejsce (Złoto)' : (idx === 1 ? '2. miejsce (Srebro)' : (idx === 2 ? '3. miejsce (Brąz)' : `Miejsce ${idx + 1}`));
        return `
          <div class="vf-rep-row vf-ot-row">
            <div class="vf-rep-top">
              <div class="vf-rep-user">
                <span class="vf-donor-rank is-rank-${idx + 1}${idx === 0 ? ' vf-podium-sheen' : ''}" title="${esc(rankTitle)}" aria-label="${esc(rankTitle)}">${rankIcon}</span>
                <span class="vf-avatar" style="width:32px;height:32px;border-radius:9px;${avStyle}" data-vf-avatar-color="${esc(bg)}">${avInner}</span>
                <div class="vf-u-s1">
                  <a href="${esc(r.profile_url || '#')}" class="vf-u-s399">${r.formatted_html || esc(uname)}</a>
                  <div class="vf-lb-group-meta">${r.group_html || esc(r.group_name || 'Użytkownik')}</div>
                </div>
              </div>
              <strong class="vf-ot-time-val vf-mono">${esc(r.formatted_time || '0m')}</strong>
            </div>
            <div class="vf-rep-bar vf-ot-bar" aria-hidden="true">
              <span style="width:${pct}%;"></span>
            </div>
          </div>`;
      }).join('');
    };

    const loadPeriod = async (period) => {
      activePeriod = period;
      periodBtns.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-vf-ot-period') === period));
      if (cache.has(period)) {
        renderOtRows(cache.get(period));
        return;
      }
      listEl.classList.add('is-loading');
      try {
        const res = await fetch(vfUrl(`/api/online-time/top?period=${encodeURIComponent(period)}`), {
          headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (activePeriod !== period) return;
        const rows = (data && data.ok && Array.isArray(data.rows)) ? data.rows : [];
        cache.set(period, rows);
        renderOtRows(rows);
      } catch {
        if (activePeriod === period) {
          listEl.innerHTML = '<div class="vf-row"><span class="vf-muted">Nie udało się wczytać rankingu czasu online.</span></div>';
        }
      } finally {
        listEl.classList.remove('is-loading');
      }
    };

    periodBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const p = btn.getAttribute('data-vf-ot-period') || 'week';
        if (p === activePeriod && cache.has(p)) return;
        loadPeriod(p);
      });
    });
  });

  // ===== v6.72: Multi-Cytowanie postów (+ Multi-cytat) w tematach =====
  (() => {
    const mqButtons = Array.from(document.querySelectorAll('[data-vf-multiquote-btn]'));
    if (mqButtons.length === 0) return;

    const selectedQuotes = new Map();
    const dock = document.createElement('div');
    dock.className = 'vf-mq-dock vf-no-print';
    dock.hidden = true;
    dock.setAttribute('role', 'region');
    dock.setAttribute('aria-label', 'Multi-cytowanie postów');
    dock.innerHTML = `
      <button type="button" class="vf-btn vf-btn-sm vf-btn-primary vf-pressable vf-mq-insert-btn" data-vf-mq-insert>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21c3 0 7-1 7-8V5c0-1.25-.756-2.017-2-2H4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2 1 0 1 0 1 1v1c0 1-1 2-2 2s-1 .008-1 1.031V20c0 1 0 1 1 1z"/><path d="M15 21c3 0 7-1 7-8V5c0-1.25-.757-2.017-2-2h-4c-1.25 0-2 .75-2 1.972V11c0 1.25.75 2 2 2h.75c0 2.25.25 4-2.75 4v3c0 1 0 1 1 1z"/></svg>
        <span data-vf-mq-label>Wstaw cytaty (0)</span>
      </button>
      <button type="button" class="vf-btn vf-btn-sm vf-btn-secondary vf-pressable" data-vf-mq-clear title="Wyczyść zaznaczone cytaty" aria-label="Wyczyść zaznaczone cytaty">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    `;
    document.body.appendChild(dock);

    const mqLabelEl = dock.querySelector('[data-vf-mq-label]');
    const mqInsertBtn = dock.querySelector('[data-vf-mq-insert]');
    const mqClearBtn = dock.querySelector('[data-vf-mq-clear]');

    const syncMqDock = () => {
      const count = selectedQuotes.size;
      dock.hidden = count === 0;
      if (mqLabelEl) {
        mqLabelEl.textContent = count === 1 ? 'Wstaw 1 cytat' : `Wstaw cytaty (${count})`;
      }
    };

    const clearAllMq = () => {
      selectedQuotes.clear();
      mqButtons.forEach((b) => {
        b.classList.remove('is-active');
        b.setAttribute('aria-pressed', 'false');
        b.setAttribute('data-tooltip', 'Dodaj do multi-cytatu');
      });
      syncMqDock();
    };

    mqButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const pid = String(btn.getAttribute('data-quote-post-id') || '');
        if (!pid) return;
        if (selectedQuotes.has(pid)) {
          selectedQuotes.delete(pid);
          btn.classList.remove('is-active');
          btn.setAttribute('aria-pressed', 'false');
          btn.setAttribute('data-tooltip', 'Dodaj do multi-cytatu');
        } else {
          const author = btn.getAttribute('data-quote-author') || 'Użytkownik';
          const contentEl = document.querySelector(`[data-vf-post-content="${pid}"]`);
          const excerpt = (contentEl?.textContent || '').trim().slice(0, 320);
          if (!excerpt) return;
          selectedQuotes.set(pid, { author, excerpt });
          btn.classList.add('is-active');
          btn.setAttribute('aria-pressed', 'true');
          btn.setAttribute('data-tooltip', 'Usuń z multi-cytatu');
        }
        syncMqDock();
      });
    });

    mqInsertBtn?.addEventListener('click', () => {
      const items = Array.from(selectedQuotes.values());
      if (items.length === 0) return;
      let inserted = 0;
      items.forEach((item) => {
        if (insertQuoteIntoReply(item.author, item.excerpt)) inserted += 1;
      });
      clearAllMq();
      if (inserted > 0) {
        showToast(inserted === 1 ? 'Wstawiono 1 cytat do odpowiedzi.' : `Wstawiono ${inserted} cytatów do odpowiedzi.`);
      }
    });

    mqClearBtn?.addEventListener('click', () => {
      clearAllMq();
      showToast('Wyczyszczono kolejkę multi-cytowania.');
    });
  })();

  // ===== Rozwijane rangi podrzędne w profilach użytkowników =====
  (() => {
    const closeSecGroupPopovers = (exceptWrap = null) => {
      document.querySelectorAll('[data-vf-sec-groups-wrap]').forEach((wrap) => {
        if (exceptWrap && wrap === exceptWrap) return;
        const panel = wrap.querySelector('[data-vf-sec-groups-panel]');
        const btn = wrap.querySelector('[data-vf-sec-groups-toggle]');
        if (!panel || !panel.classList.contains('is-popover')) return;
        panel.hidden = true;
        btn?.setAttribute('aria-expanded', 'false');
      });
    };

    document.addEventListener('click', (e) => {
      const btn = e.target?.closest?.('[data-vf-sec-groups-toggle]');
      if (btn) {
        e.preventDefault();
        e.stopPropagation();
        const wrap = btn.closest('[data-vf-sec-groups-wrap]');
        const panel = wrap?.querySelector('[data-vf-sec-groups-panel]');
        if (!panel) return;
        const willOpen = panel.hidden;
        if (panel.classList.contains('is-popover')) {
          closeSecGroupPopovers(wrap);
        }
        panel.hidden = !willOpen;
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        return;
      }
      if (!e.target?.closest?.('[data-vf-sec-groups-panel]')) {
        closeSecGroupPopovers(null);
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        closeSecGroupPopovers(null);
      }
    });
  })();
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initVeloForumApp, { once: true });
  } else {
    initVeloForumApp();
  }
})();








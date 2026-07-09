/**
 * Healthpars Assistant v2.0 — chatbot.js
 * Vanilla JS | بدون jQuery
 */
(function () {
  'use strict';

  const C = window.hpaConfig || {};
  const $ = id => document.getElementById(id);

  /* ── DOM ── */
  const wrapper  = $('hpa-wrapper');
  const fab      = $('hpa-fab');
  const fabImg   = $('hpa-fab-img');
  const fabX     = $('hpa-fab-x');
  const badge    = $('hpa-badge');
  const greet    = $('hpa-greet');
  const greetX   = $('hpa-greet-x');
  const box      = $('hpa-box');
  const msgs     = $('hpa-msgs');
  const typing   = $('hpa-typing');
  const inp      = $('hpa-inp');
  const sendBtn  = $('hpa-send');
  const clearBtn = $('hpa-btn-clear');
  const closeBtn = $('hpa-btn-close');

  const STORE = 'hpa2_' + (C.sessionId || 'x');
  let isOpen = false, isBusy = false, unread = 0, msgCount = 0;

  /* ══════════════════════════════
     صدا با Web Audio API
  ══════════════════════════════ */
  function playChime() {
    try {
      const ctx = new (window.AudioContext || window.webkitAudioContext)();

      const notes = [
        { freq: 523.25, start: 0,    dur: 0.18 },  /* C5 */
        { freq: 659.25, start: 0.16, dur: 0.18 },  /* E5 */
        { freq: 783.99, start: 0.32, dur: 0.28 },  /* G5 */
      ];

      notes.forEach(({ freq, start, dur }) => {
        const osc  = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(freq, ctx.currentTime + start);
        gain.gain.setValueAtTime(0, ctx.currentTime + start);
        gain.gain.linearRampToValueAtTime(0.18, ctx.currentTime + start + 0.04);
        gain.gain.linearRampToValueAtTime(0, ctx.currentTime + start + dur);
        osc.start(ctx.currentTime + start);
        osc.stop(ctx.currentTime + start + dur + 0.05);
      });

      setTimeout(() => { try { ctx.close(); } catch(_){} }, 1200);
    } catch (_) { /* مرورگر بدون Web Audio */ }
  }

  /* ══════════════════════════════
     راه‌اندازی
  ══════════════════════════════ */
  function init() {
    if (!wrapper) return;

    restoreMsgs();
    if (msgCount === 0) {
      addDivider();
      addMsg('b', C.welcomeMsg || 'سلام! چطور می‌تونم کمکتون کنم؟');
    }

    // نمایش حباب و صدا بعد از ۱.۵ ثانیه
    setTimeout(showGreet, 1500);

    bindEvents();
    updateSend();
  }

  /* ══════════════════════════════
     حباب خوشامدگویی
  ══════════════════════════════ */
  function showGreet() {
    if (!greet) return;
    playChime();
    greet.removeAttribute('hidden');
    // پنهان کردن خودکار بعد از ۸ ثانیه
    setTimeout(hideGreet, 8000);
  }
  function hideGreet() {
    if (greet) greet.setAttribute('hidden', '');
  }

  /* ══════════════════════════════
     رویدادها
  ══════════════════════════════ */
  function bindEvents() {
    fab.addEventListener('click', toggleBox);
    closeBtn?.addEventListener('click', closeBox);
    greetX?.addEventListener('click', hideGreet);
    sendBtn.addEventListener('click', handleSend);
    clearBtn?.addEventListener('click', handleClear);

    inp.addEventListener('keydown', e => {
      if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); handleSend(); }
    });
    inp.addEventListener('input', updateSend);

    document.addEventListener('click', e => {
      if (isOpen && wrapper && !wrapper.contains(e.target)) closeBox();
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape' && isOpen) closeBox();
    });
  }

  /* ══════════════════════════════
     باز/بستن
  ══════════════════════════════ */
  function toggleBox() { isOpen ? closeBox() : openBox(); }

  function openBox() {
    isOpen = true;
    hideGreet();
    box.removeAttribute('hidden');
    box.classList.remove('closing');
    void box.offsetWidth;
    box.classList.add('open');
    fab.setAttribute('aria-expanded', 'true');
    fabImg.style.display = 'none';
    fabX.style.display   = 'block';
    resetBadge();
    scrollEnd();
    setTimeout(() => inp.focus(), 250);
  }

  function closeBox() {
    isOpen = false;
    box.classList.remove('open');
    box.classList.add('closing');
    setTimeout(() => {
      box.setAttribute('hidden', '');
      box.classList.remove('closing');
    }, 160);
    fab.setAttribute('aria-expanded', 'false');
    fabImg.style.display = 'block';
    fabX.style.display   = 'none';
  }

  /* ══════════════════════════════
     ارسال
  ══════════════════════════════ */
  function handleSend() {
    const text = inp.value.trim();
    if (!text || isBusy) return;
    if (text.length > 2000) {
      addMsg('e', '⚠️ پیام از ۲۰۰۰ کاراکتر بیشتر است.');
      return;
    }
    addMsg('u', text);
    inp.value = '';
    updateSend();
    setBusy(true);

    const body = new URLSearchParams({
      action: 'hpa_send_message', nonce: C.nonce || '',
      message: text, session_id: C.sessionId || '', user_id: C.userId || 0,
    });

    const ctrl    = new AbortController();
    const timerId = setTimeout(() => ctrl.abort(), 100000);

    fetch(C.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: body.toString(), signal: ctrl.signal,
    })
    .then(r => { clearTimeout(timerId); if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
    .then(data => {
      if (data.success && data.data?.answer) {
        addMsg('b', data.data.answer, data.data.sources || []);
      } else {
        addMsg('e', '⚠️ ' + (data.data?.message || 'پاسخی دریافت نشد.'));
      }
    })
    .catch(err => {
      clearTimeout(timerId);
      addMsg('e', err.name === 'AbortError'
        ? '⚠️ پاسخ‌دهی طول کشید، دوباره امتحان کنید.'
        : '⚠️ خطا در اتصال به سرور.');
    })
    .finally(() => { setBusy(false); if (isOpen) inp.focus(); });
  }

  /* ══════════════════════════════
     افزودن پیام
  ══════════════════════════════ */
  function addMsg(type, text, sources = []) {
    msgCount++;
    const div = document.createElement('div');
    div.className = type === 'u' ? 'hpa-msg hpa-msg-u'
                  : type === 'e' ? 'hpa-msg hpa-msg-e'
                  :                'hpa-msg hpa-msg-b';

    const span = document.createElement('span');
    span.style.whiteSpace = 'pre-wrap';
    span.textContent = text;
    div.appendChild(span);

    // منابع
    if (type === 'b' && C.showSources && sources.length > 0) {
      const sd = document.createElement('div');
      sd.className = 'hpa-srcs';
      const sl = document.createElement('strong');
      sl.textContent = '📎 منابع:';
      sd.appendChild(sl);
      sources.slice(0, 3).forEach(s => {
        if (s.url && s.title) {
          const a = document.createElement('a');
          a.href = s.url; a.target = '_blank'; a.rel = 'noopener noreferrer';
          a.textContent = '› ' + s.title;
          sd.appendChild(a);
        }
      });
      div.appendChild(sd);
    }

    const tm = document.createElement('span');
    tm.className = 'hpa-time';
    tm.textContent = nowTime();
    div.appendChild(tm);

    msgs.appendChild(div);
    saveMsgs();
    scrollEnd();

    if (!isOpen && type === 'b') {
      unread++;
      badge.textContent = unread > 9 ? '9+' : String(unread);
      badge.removeAttribute('hidden');
    }
  }

  function addDivider() {
    const d = document.createElement('div');
    d.className = 'hpa-divider';
    d.textContent = todayFA();
    msgs.appendChild(d);
  }

  /* ══════════════════════════════
     پاک‌سازی
  ══════════════════════════════ */
  function handleClear() {
    if (!confirm('مکالمه پاک شود؟')) return;
    fetch(C.ajaxUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
      body: new URLSearchParams({ action:'hpa_clear_history', nonce:C.nonce||'', session_id:C.sessionId||'' }).toString(),
    }).catch(() => {});
    msgs.innerHTML = '';
    localStorage.removeItem(STORE);
    msgCount = 0;
    addDivider();
    addMsg('b', C.welcomeMsg || 'سلام! چطور می‌تونم کمکتون کنم؟');
    resetBadge();
  }

  /* ══════════════════════════════
     busy / badge
  ══════════════════════════════ */
  function setBusy(s) {
    isBusy = s;
    sendBtn.disabled = s;
    inp.disabled     = s;
    typing.toggleAttribute('hidden', !s);
    if (s) scrollEnd();
  }
  function resetBadge() { unread = 0; badge.setAttribute('hidden', ''); badge.textContent = ''; }
  function updateSend() { sendBtn.disabled = isBusy || inp.value.trim().length === 0; }

  /* ══════════════════════════════
     localStorage
  ══════════════════════════════ */
  function saveMsgs() {
    try {
      const items = [];
      msgs.querySelectorAll('.hpa-msg').forEach(el => {
        const cl = el.cloneNode(true);
        cl.querySelectorAll('.hpa-srcs,.hpa-time').forEach(x => x.remove());
        const t = cl.textContent.trim();
        if (!t) return;
        items.push({
          r: el.classList.contains('hpa-msg-u') ? 'u' : el.classList.contains('hpa-msg-e') ? 'e' : 'b',
          t,
        });
      });
      localStorage.setItem(STORE, JSON.stringify(items.slice(-30)));
    } catch (_) {}
  }

  function restoreMsgs() {
    try {
      const raw = localStorage.getItem(STORE);
      if (!raw) return;
      const items = JSON.parse(raw);
      if (!Array.isArray(items) || !items.length) return;
      addDivider();
      items.forEach(i => addMsg(i.r, i.t));
    } catch (_) { localStorage.removeItem(STORE); }
  }

  /* ══════════════════════════════
     کمکی‌ها
  ══════════════════════════════ */
  function scrollEnd() {
    if (msgs) msgs.scrollTop = msgs.scrollHeight;
  }
  function nowTime() {
    return new Date().toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' });
  }
  function todayFA() {
    return new Date().toLocaleDateString('fa-IR', { weekday:'long', year:'numeric', month:'long', day:'numeric' });
  }

  /* ── شروع ── */
  if (document.readyState === 'loading')
    document.addEventListener('DOMContentLoaded', init);
  else
    init();

})();

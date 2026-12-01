/*
  Nine Ridges: front-end behaviour. Plain JavaScript, no libraries.

    1. Sky      colours, sun and moon for any minute of the day
    2. Hero     the time dial, and the small views of each room
    3. Header   solid background after the hero, mobile menu
    4. Dates    linked date fields, the request bar in the hero
    5. Form     sends the request without reloading the page
*/
(() => {
  'use strict';

  const $  = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
  const clamp = (v, lo, hi) => Math.min(hi, Math.max(lo, v));
  const pad = (n) => String(n).padStart(2, '0');
  const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ======================================================================
     1. SKY
     Each row is a moment in the day. Colours between rows are blended.
     To change the look of a time of day, edit its row.
     ====================================================================== */
  const SKY = [
    //  minute   top        middle     low        haze       ridge      sun        glow (r, g, b, alpha)   stars
    [     0, '#050913', '#0a1230', '#17244a', '#243564', '#050b14', '#dfe6ff', [140, 165, 255, .22], 1   ],  // midnight
    [   285, '#0b1335', '#26346a', '#6a5e98', '#7d71a5', '#0a1020', '#e3e6ff', [170, 150, 230, .30], .85 ],  // 4:45 first light
    [   345, '#1f2f68', '#6f5a9a', '#e98d7c', '#dc9ba6', '#101a30', '#ffcf98', [255, 160, 120, .55], .25 ],  // 5:45 dawn
    [   385, '#33538d', '#a58bb2', '#ffbd88', '#f0b9a6', '#12242c', '#ffeec6', [255, 205, 150, .55], 0   ],  // 6:25 sunrise
    [   510, '#2d68b3', '#6ea2d6', '#cde0ea', '#d6e5e5', '#163d2f', '#fffbe6', [255, 246, 214, .35], 0   ],  // 8:30 morning
    [   720, '#1b57aa', '#3d84ce', '#a6d0ec', '#bad9e6', '#14402f', '#fffdf0', [255, 255, 232, .25], 0   ],  // noon
    [   930, '#2761af', '#5993ce', '#bbd4e0', '#d2dbd3', '#193e2d', '#fff7dc', [255, 240, 200, .30], 0   ],  // 3:30 afternoon
    [  1050, '#2b4f93', '#8a9fc4', '#f4c98a', '#efc79c', '#17302d', '#ffe2a0', [255, 200, 120, .50], 0   ],  // 5:30 golden hour
    [  1100, '#2a3a78', '#bd6889', '#ff9a58', '#e8929a', '#10162e', '#ffc27a', [255, 140,  90, .60], 0   ],  // 6:20 sunset
    [  1150, '#161f4d', '#5a3f86', '#d86f7c', '#b4708f', '#0d1328', '#ff9a7a', [230, 110, 130, .45], .3  ],  // 7:10 dusk
    [  1215, '#0d1438', '#2a2f66', '#5b4f92', '#6a5f96', '#080d1e', '#ff9a7a', [160, 120, 200, .30], .75 ],  // 8:15 twilight
    [  1320, '#060a1c', '#0c1634', '#17264c', '#243564', '#050b14', '#dfe6ff', [140, 165, 255, .22], 1   ],  // 10 pm night
    [  1440, '#050913', '#0a1230', '#17244a', '#243564', '#050b14', '#dfe6ff', [140, 165, 255, .22], 1   ],  // back to midnight
  ];

  const toRGB = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
  const KEYS = SKY.map((r) => ({
    minute: r[0], top: toRGB(r[1]), mid: toRGB(r[2]), low: toRGB(r[3]), haze: toRGB(r[4]),
    ridge: toRGB(r[5]), sun: toRGB(r[6]), glow: r[7], stars: r[8],
  }));
  const mix = (a, b, t) => a.map((v, i) => v + (b[i] - v) * t);
  const rgb = (c) => `rgb(${c.slice(0, 3).map(Math.round).join(',')})`;
  const wrap = (minute) => ((minute % 1440) + 1440) % 1440;

  function paletteAt(minute) {
    const m = wrap(minute);
    let i = 0;
    while (i < KEYS.length - 2 && m >= KEYS[i + 1].minute) i++;
    const a = KEYS[i], b = KEYS[i + 1];
    let t = (m - a.minute) / (b.minute - a.minute);
    t = t * t * (3 - 2 * t);   // ease between the two moments
    return {
      top: mix(a.top, b.top, t), mid: mix(a.mid, b.mid, t), low: mix(a.low, b.low, t),
      haze: mix(a.haze, b.haze, t), ridge: mix(a.ridge, b.ridge, t), sun: mix(a.sun, b.sun, t),
      glow: mix(a.glow, b.glow, t), stars: a.stars + (b.stars - a.stars) * t,
    };
  }

  /* Sun and moon travel along an ellipse. Sunrise is at 6:10 on the left,
     sunset at 18:10 on the right, and the moon is always opposite the sun.
     g = { cx, rx, hy, ry }: centre, half-width, horizon height and arc height,
     all as fractions of the scene. */
  function bodies(minute, g) {
    const phi = Math.PI - (Math.PI * (wrap(minute) - 370)) / 720;
    const s = Math.sin(phi), c = Math.cos(phi);
    return {
      sun:  { x: g.cx + g.rx * c, y: g.hy - g.ry * s },
      moon: { x: g.cx - g.rx * c, y: g.hy + g.ry * s },
      scale: 1 + 0.3 * (1 - clamp(s, 0, 1)),      // the sun looks larger near the horizon
      night: clamp((0.06 - s) / 0.28, 0, 1),
    };
  }

  /* Writes the sky for one minute onto an element as CSS variables. */
  function paint(el, minute, g) {
    const p = paletteAt(minute), b = bodies(minute, g), st = el.style;
    st.setProperty('--sky-1', rgb(p.top));
    st.setProperty('--sky-2', rgb(p.mid));
    st.setProperty('--sky-3', rgb(p.low));
    st.setProperty('--haze', rgb(p.haze));
    st.setProperty('--ridge', rgb(p.ridge));
    st.setProperty('--sun', rgb(p.sun));
    st.setProperty('--glow', `rgba(${p.glow.slice(0, 3).map(Math.round).join(',')},${p.glow[3].toFixed(3)})`);
    st.setProperty('--moon-glow', `rgba(150,175,255,${(0.26 * b.night).toFixed(3)})`);
    st.setProperty('--moon-o', (0.22 + 0.78 * b.night).toFixed(3));
    st.setProperty('--stars', p.stars.toFixed(3));
    st.setProperty('--sx', b.sun.x.toFixed(4));
    st.setProperty('--sy', b.sun.y.toFixed(4));
    st.setProperty('--mx', b.moon.x.toFixed(4));
    st.setProperty('--my', b.moon.y.toFixed(4));
    st.setProperty('--sun-scale', b.scale.toFixed(3));
    return { p, b };
  }

  const fmt = (minute) => {
    const m = Math.floor(wrap(minute));
    const h = Math.floor(m / 60);
    return { clock: `${h % 12 || 12}:${pad(m % 60)}`, ampm: h < 12 ? 'am' : 'pm' };
  };

  /* ======================================================================
     2. HERO
     ====================================================================== */
  const hero = $('[data-hero]');
  const stage = $('[data-stage]');
  const title = $('[data-title]');
  const liveScene = $('.scene[data-scene="live"]');
  const dial = $('[data-dial]');

  // The "A day here" list doubles as the caption under the dial.
  const moments = $$('.moment').map((el) => ({
    minute: Number(el.dataset.minutes), el,
    title: $('h3', el).textContent.trim(),
    text: $('p', el).textContent.trim(),
  })).sort((a, b) => a.minute - b.minute);
  const momentAt = (minute) => {
    let current = moments[moments.length - 1];
    for (const m of moments) if (m.minute <= minute) current = m;
    return current;
  };
  moments.forEach((m) => m.el.style.setProperty('--dot', rgb(paletteAt(m.minute).mid)));

  // Each room's window shows its own hour.
  const VIEW = { cx: 0.5, rx: 0.36, hy: 0.64, ry: 0.36 };
  $$('.scene[data-scene="static"]').forEach((el) => {
    const [h, m] = (el.dataset.time || '12:00').split(':').map(Number);
    paint(el, h * 60 + m, VIEW);
    el.classList.add('is-ready');
  });

  function hotelMinute(tz) {
    const forced = /^(\d{1,2}):(\d{2})$/.exec(new URLSearchParams(location.search).get('time') || '');
    if (forced) return { minute: clamp(+forced[1], 0, 23) * 60 + clamp(+forced[2], 0, 59), forced: true };
    try {
      const parts = new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
      const get = (type) => Number(parts.find((p) => p.type === type).value);
      return { minute: get('hour') * 60 + get('minute'), forced: false };
    } catch (err) {
      const d = new Date();
      return { minute: d.getHours() * 60 + d.getMinutes(), forced: false };
    }
  }

  if (hero && stage && title && liveScene && dial) {
    const range   = $('[data-dial-range]', dial);
    const clockEl = $('[data-dial-clock]', dial);
    const ampmEl  = $('[data-dial-ampm]', dial);
    const capEl   = $('[data-dial-caption]', dial);
    const nowBtn  = $('[data-dial-now]', dial);
    const sunEl   = $('.scene__sun', liveScene);
    const themeMeta = $('meta[name="theme-color"]');
    const now = hotelMinute(hero.dataset.tz || 'UTC');

    let current = 0, lastMoment = null, raf = 0;

    // The sun passes below the headline, and sets at the ridge line.
    const geometry = () => {
      const box = stage.getBoundingClientRect();
      const titleBottom = title.getBoundingClientRect().bottom - box.top;
      const radius = (sunEl ? sunEl.offsetWidth : 80) / 2;
      const hy = 0.64;
      const apex = clamp((titleBottom + radius * 1.4 + 20) / box.height, 0.34, hy - 0.1);
      return { cx: 0.56, rx: 0.385, hy, ry: hy - apex };
    };
    let geom = geometry();

    // The slider track shows the colour of the sky at every hour.
    const stops = [];
    for (let h = 0; h <= 24; h++) {
      stops.push(`${rgb(mix(paletteAt(h * 60).mid, [255, 255, 255], 0.22))} ${((h * 60) / 1435 * 100).toFixed(2)}%`);
    }
    dial.style.setProperty('--day', `linear-gradient(90deg, ${stops.join(',')})`);

    const circularGap = (a, b) => { const d = Math.abs(wrap(a) - wrap(b)); return Math.min(d, 1440 - d); };

    function render(minute) {
      current = minute;
      const { p, b } = paint(hero, minute, geom);
      const t = fmt(minute);
      clockEl.textContent = t.clock;
      ampmEl.textContent = t.ampm;

      const mo = moments.length ? momentAt(Math.floor(wrap(minute))) : null;
      if (mo !== lastMoment) {
        lastMoment = mo;
        capEl.textContent = '';
        if (mo) {
          const strong = document.createElement('strong');
          strong.textContent = `${mo.title}.`;
          capEl.append(strong, ` ${mo.text}`);
        }
      }
      range.value = String(Math.round(wrap(minute) / 5) * 5);
      range.setAttribute('aria-valuetext', `${t.clock} ${t.ampm}${mo ? `, ${mo.title}` : ''}`);
      dial.style.setProperty('--thumb-fill', b.night > 0.5 ? 'var(--moon)' : 'var(--sun)');
      if (themeMeta) themeMeta.setAttribute('content', rgb(p.top));
    }

    function tween(from, to, ms) {
      cancelAnimationFrame(raf);
      if (reduceMotion || ms <= 0) { render(to); return; }
      const t0 = performance.now();
      const step = (time) => {
        const u = clamp((time - t0) / ms, 0, 1);
        render(from + (to - from) * (1 - Math.pow(1 - u, 3)));
        if (u < 1) raf = requestAnimationFrame(step);
      };
      raf = requestAnimationFrame(step);
    }

    range.addEventListener('input', () => {
      cancelAnimationFrame(raf);
      render(Number(range.value));
      nowBtn.hidden = circularGap(current, now.minute) < 5;
    });
    nowBtn.addEventListener('click', () => {
      nowBtn.hidden = true;
      tween(current, now.minute, 900);
    });

    if (finePointer && !reduceMotion) {
      stage.addEventListener('pointermove', (e) => {
        const r = stage.getBoundingClientRect();
        hero.style.setProperty('--px', ((e.clientX - r.left) / r.width - 0.5) * 2);
      });
      stage.addEventListener('pointerleave', () => hero.style.setProperty('--px', 0));
    }

    const refresh = () => { geom = geometry(); render(current); };
    if ('ResizeObserver' in window) new ResizeObserver(refresh).observe(stage);
    if (document.fonts && document.fonts.ready) document.fonts.ready.then(refresh);

    // First paint, then one sweep from first light to the hotel's local time.
    if (now.forced || reduceMotion) {
      render(now.minute);
      liveScene.classList.add('is-ready');
    } else {
      const from = 285;
      const to = now.minute < from ? now.minute + 1440 : now.minute;
      render(from);
      liveScene.classList.add('is-ready');
      tween(from, to, clamp(800 + (to - from) * 2, 900, 2600));
    }
  } else if (liveScene) {
    liveScene.classList.add('is-ready');
  }

  /* ======================================================================
     3. HEADER
     ====================================================================== */
  const nav = $('[data-nav]');
  if (nav) {
    const toggle = $('.nav__toggle', nav);
    const update = () => {
      const bottom = hero ? hero.getBoundingClientRect().bottom : 0;
      nav.classList.toggle('is-solid', bottom < nav.offsetHeight + 4);
    };
    update();
    addEventListener('scroll', update, { passive: true });
    addEventListener('resize', update);

    if (toggle) {
      const setOpen = (open) => {
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
      };
      toggle.addEventListener('click', () => setOpen(!nav.classList.contains('is-open')));
      $$('.nav__menu a', nav).forEach((a) => a.addEventListener('click', () => setOpen(false)));
      addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    }
  }

  /* ======================================================================
     4. DATES, THE REQUEST BAR AND THE ROOM BUTTONS
     ====================================================================== */
  const form = $('#booking-form');
  const sent = $('[data-sent]');
  const quick = $('[data-quick]');
  const showForm = () => { if (sent) sent.hidden = true; if (form) form.hidden = false; };
  const focusName = () => {
    if (form && !form.hidden) setTimeout(() => form.elements.name.focus({ preventScroll: true }), reduceMotion ? 0 : 700);
  };

  // Check-out can never be on or before check-in.
  const addDay = (iso, n) => {
    const d = new Date(`${iso}T00:00:00Z`);
    d.setUTCDate(d.getUTCDate() + n);
    return d.toISOString().slice(0, 10);
  };
  const linkDates = (inEl, outEl) => {
    if (!inEl || !outEl || !inEl.min) return;
    const sync = () => {
      const min = addDay(inEl.value || inEl.min, 1);
      outEl.min = min;
      if (inEl.value && (!outEl.value || outEl.value < min)) outEl.value = min;
    };
    inEl.addEventListener('change', sync);
    sync();
  };

  if (form) linkDates(form.elements.checkin, form.elements.checkout);
  if (quick) {
    linkDates(quick.elements.checkin, quick.elements.checkout);
    quick.addEventListener('submit', (e) => {
      if (!form) return;           // without the form on the page, let the browser handle it
      e.preventDefault();
      showForm();
      ['checkin', 'checkout', 'guests'].forEach((name) => {
        if (quick.elements[name].value) form.elements[name].value = quick.elements[name].value;
      });
      form.elements.checkin.dispatchEvent(new Event('change'));
      $('#reserve').scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth' });
      focusName();
    });
  }

  $$('[data-room]').forEach((link) => link.addEventListener('click', () => {
    if (!form) return;
    showForm();
    form.elements.room.value = link.dataset.room;
    focusName();
  }));

  /* ======================================================================
     5. REQUEST FORM
     The server checks every field. This code only shows what it reports.
     ====================================================================== */
  if (form) {
    const status = $('[data-status]', form);
    const submit = $('[data-submit]', form);
    const submitLabel = submit.textContent;

    const clearErrors = () => {
      $$('.field__error', form).forEach((p) => { p.textContent = ''; p.hidden = true; });
      $$('[aria-invalid]', form).forEach((el) => { el.removeAttribute('aria-invalid'); el.removeAttribute('aria-describedby'); });
      status.hidden = true;
      status.textContent = '';
    };

    const showErrors = (errors, message) => {
      let first = null;
      Object.entries(errors || {}).forEach(([name, text]) => {
        const field = form.elements[name];
        const out = $(`#err-${name}`, form);
        if (!field || !out) return;
        out.textContent = text;
        out.hidden = false;
        field.setAttribute('aria-invalid', 'true');
        field.setAttribute('aria-describedby', out.id);
        first = first || field;
      });
      if (message) { status.textContent = message; status.hidden = false; }
      (first || status).focus({ preventScroll: false });
    };

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      clearErrors();
      submit.disabled = true;
      submit.textContent = 'Sending request…';
      try {
        const res = await fetch(form.action, {
          method: 'POST',
          body: new FormData(form),
          headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' },
          credentials: 'same-origin',
        });
        let data = null;
        try { data = await res.json(); } catch (err) { /* the server sent something else */ }

        if (res.ok && data && data.ok) {
          $('[data-sent-email]', sent).textContent = data.email || '';
          $('[data-sent-ref]', sent).textContent = data.ref || '';
          form.hidden = true;
          sent.hidden = false;
          sent.focus();
        } else {
          showErrors(data && data.errors, (data && data.message) || 'The request could not be sent. Try again, or call us.');
        }
      } catch (err) {
        showErrors(null, 'Could not reach the server. Check your connection and send the request again.');
      } finally {
        submit.disabled = false;
        submit.textContent = submitLabel;
      }
    });

    const again = $('[data-sent-reset]');
    if (again) again.addEventListener('click', (e) => {
      e.preventDefault();
      clearErrors();
      form.reset();
      form.elements.checkin.dispatchEvent(new Event('change'));
      showForm();
      form.elements.name.focus();
    });
  }
})();

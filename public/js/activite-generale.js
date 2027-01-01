/* Activité générale — Vue Direction (#adm-vue) */
(function (global) {
  const CATS = [
    { k: 'single', l: 'Single', c: '#047857', c2: '#34d399' },
    { k: 'double', l: 'Double', c: '#1d4ed8', c2: '#60a5fa' },
    { k: 'suite-junior', l: 'Suite Junior', c: '#b45309', c2: '#fbbf24' },
    { k: 'suite-senior', l: 'Suite Senior', c: '#7c3aed', c2: '#c4b5fd' },
    { k: 'grand-suite', l: 'Grand Suite', c: '#c5a059', c2: '#f0d78c' }
  ];
  const ICO = {
    bed: '<path d="M3 21h18M5 21V7a2 2 0 012-2h10a2 2 0 012 2v14"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2"/><path d="M10 21v-3h4v3"/>',
    occ: '<path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    key: '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M17 6l3 3"/>',
    cal: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    moon: '<path d="M20 14.5A8 8 0 019.5 4 8 8 0 1020 14.5z"/>',
    cash: '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',
    check: '<path d="M20 6L9 17l-5-5"/>',
    warn: '<path d="M12 9v4M12 17h.01"/><path d="M10.3 4.3L2.8 17.5A2 2 0 004.5 20.5h15a2 2 0 001.7-3L13.7 4.3a2 2 0 00-3.4 0z"/>',
    trend: '<path d="M3 17l6-6 4 4 7-7"/><path d="M14 8h6v6"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    users: '<path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    chart: '<path d="M4 19V5M4 19h16"/><path d="M8 17V10M12 17V7M16 17v-4"/>',
    coin: '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M9 10h4.5a2 2 0 010 4H9"/>'
  };

  const money = (v) => (typeof ajMoney === 'function' ? ajMoney(v) : Number(v || 0).toFixed(2));
  const fmt = (v) => Number(v || 0).toLocaleString('fr-FR', { maximumFractionDigits: 0 });
  const pct = (v) => Math.round((Number(v) || 0) * 1000) / 10;
  const fr = (iso) => (iso ? iso.slice(8, 10) + '/' + iso.slice(5, 7) + '/' + iso.slice(0, 4) : '');
  const svg = (p) => `<svg viewBox="0 0 24 24">${p}</svg>`;
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const num = (v) => { const n = Number(v); return Number.isFinite(n) ? n : 0; };
  const round2 = (v) => Math.round((num(v) + Number.EPSILON) * 100) / 100;
  const read = (k, d) => { try { const v = JSON.parse(localStorage.getItem(k) || 'null'); return v == null ? d : v; } catch (e) { return d; } };
  const todayIso = () => (window.AJ_CALC ? window.AJ_CALC.todayIso() : new Date().toISOString().slice(0, 10));

  function eachDay(a, b) {
    const out = [];
    let d = new Date(a + 'T00:00:00');
    const end = new Date(b + 'T00:00:00');
    if (Number.isNaN(d.getTime()) || Number.isNaN(end.getTime()) || end < d) return [a];
    while (d <= end) {
      out.push(d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'));
      d.setDate(d.getDate() + 1);
    }
    return out;
  }

  function stayOverlap(st, from, to) {
    const a = String(st.date || '').slice(0, 10);
    if (!a) return false;
    let b = String(st.depart || '').slice(0, 10);
    if (!b || st.openStay) b = todayIso();
    if (b < a) b = a;
    return a <= to && b >= from;
  }

  function nightsInPeriod(st, from, to, days) {
    const a = String(st.date || '').slice(0, 10);
    let b = String(st.depart || '').slice(0, 10);
    if (!b || st.openStay) b = todayIso();
    if (!a) return 0;
    if (b < a) b = a;
    let n = 0;
    days.forEach((d) => { if (d >= a && d < b) n++; });
    // nuitée du jour d'arrivée inclusive jusqu'à veille du départ
    if (n === 0 && a >= from && a <= to) n = 1;
    return n;
  }

  function initials(name) {
    const p = String(name || '').trim().split(/\s+/).filter(Boolean);
    if (!p.length) return 'AJ';
    return ((p[0][0] || '') + (p[1] ? p[1][0] : '')).toUpperCase();
  }

  function donut(segs, center, sub, opts) {
    opts = opts || {};
    const R = opts.r || 52, SW = opts.sw || 26, C = 2 * Math.PI * R;
    const total = segs.reduce((s, x) => s + x.v, 0) || 1;
    const uid = 'ag' + Math.random().toString(36).slice(2, 7);
    let acc = 0, labels = '', grads = '';
    const arcs = segs.map((s, i) => {
      grads += `<linearGradient id="${uid}${i}" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="${s.c2 || s.c}"/><stop offset="1" stop-color="${s.c}"/></linearGradient>`;
      const len = (s.v / total) * C;
      const el = `<circle cx="80" cy="80" r="${R}" fill="none" stroke="url(#${uid}${i})" stroke-width="${SW}" stroke-dasharray="${len.toFixed(2)} ${(C - len).toFixed(2)}" stroke-dashoffset="${(-acc).toFixed(2)}" transform="rotate(-90 80 80)"/>`;
      if (opts.pct && s.v / total >= 0.07) {
        const a = ((acc + len / 2) / C) * 2 * Math.PI - Math.PI / 2;
        labels += `<text x="${(80 + R * Math.cos(a)).toFixed(1)}" y="${(80 + R * Math.sin(a) + 3.5).toFixed(1)}" text-anchor="middle" font-size="9.5" font-weight="800" fill="#fff">${Math.round((s.v / total) * 100)}%</text>`;
      }
      acc += len;
      return el;
    }).join('');
    const mid = center !== ''
      ? `<text x="80" y="${sub ? 78 : 86}" text-anchor="middle" font-size="24" font-weight="800" fill="#0a1736">${center}</text>${sub ? `<text x="80" y="96" text-anchor="middle" font-size="10" font-weight="600" fill="#6b7280">${sub}</text>` : ''}`
      : '';
    return `<svg class="ag-donut" viewBox="0 0 160 160"><defs>${grads}</defs><circle cx="80" cy="80" r="${R}" fill="none" stroke="#eceff3" stroke-width="${SW}"/>${arcs}${labels}${mid}</svg>`;
  }

  function gauge(rate) {
    const W = 220, H = 130, cx = 110, cy = 112, R = 86, SW = 18;
    const ang = Math.PI + (0 - Math.PI) * Math.min(1, Math.max(0, rate));
    const arc = (a0, a1, color) => {
      const x0 = cx + R * Math.cos(a0), y0 = cy + R * Math.sin(a0);
      const x1 = cx + R * Math.cos(a1), y1 = cy + R * Math.sin(a1);
      const large = a1 - a0 > Math.PI ? 1 : 0;
      return `<path d="M${x0} ${y0} A${R} ${R} 0 ${large} 1 ${x1} ${y1}" fill="none" stroke="${color}" stroke-width="${SW}" stroke-linecap="round"/>`;
    };
    const nx = cx + (R - 8) * Math.cos(ang), ny = cy + (R - 8) * Math.sin(ang);
    return `<svg class="ag-gauge" viewBox="0 0 ${W} ${H}">
      <defs><linearGradient id="agGg" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#34d399"/><stop offset=".55" stop-color="#10b981"/><stop offset="1" stop-color="#047857"/></linearGradient></defs>
      ${arc(Math.PI, 0, '#e5e7eb')}${arc(Math.PI, ang, 'url(#agGg)')}
      <circle cx="${cx}" cy="${cy}" r="7" fill="#0a1736"/>
      <line x1="${cx}" y1="${cy}" x2="${nx}" y2="${ny}" stroke="#0a1736" stroke-width="3" stroke-linecap="round"/>
      <text x="${cx}" y="58" text-anchor="middle" font-size="28" font-weight="800" fill="#0a1736">${pct(rate)}%</text>
      <text x="${cx}" y="78" text-anchor="middle" font-size="11" font-weight="600" fill="#6b7280">occupation</text>
    </svg>`;
  }

  function renderEvol(d, parc) {
    const el = document.getElementById('agEvol');
    if (!el) return;
    const W = 640, H = 230, pl = 44, pr = 40, pt = 26, pb = 32, iw = W - pl - pr, ih = H - pt - pb;
    const n = d.series.length;
    const maxCa = Math.max(...d.series.map((x) => x.ca), 1);
    const x = (i) => pl + (n === 1 ? iw / 2 : (i / (n - 1)) * iw);
    const yCa = (v) => pt + ih - (v / maxCa) * ih;
    const yR = (v) => pt + ih - v * ih;
    const bw = Math.min(34, (iw / Math.max(n, 1)) * 0.55);
    const grid = [0, 0.25, 0.5, 0.75, 1].map((t) => {
      const y = yR(t);
      return `<line x1="${pl}" y1="${y}" x2="${W - pr}" y2="${y}" stroke="rgba(10,23,54,.07)" stroke-dasharray="${t === 0 ? '' : '3 4'}"/>
        <text class="ag-axis" x="${pl - 6}" y="${y + 3}" text-anchor="end">${fmt(maxCa * t)}</text>
        <text class="ag-axis" x="${W - pr + 6}" y="${y + 3}">${pct(t)}%</text>`;
    }).join('');
    const defs = `<defs>
      <linearGradient id="agBarG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#60a5fa"/><stop offset="1" stop-color="#1d4ed8"/></linearGradient>
      <linearGradient id="agBarBest" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f0d78c"/><stop offset="1" stop-color="#c5a059"/></linearGradient>
      <linearGradient id="agLineG" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fb923c"/><stop offset="1" stop-color="#d97706"/></linearGradient>
      <linearGradient id="agAreaG" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f59e0b" stop-opacity=".25"/><stop offset="1" stop-color="#f59e0b" stop-opacity="0"/></linearGradient>
    </defs>`;
    const bars = d.series.map((s, i) => {
      const h = Math.max(4, (s.ca / maxCa) * ih), bx = x(i) - bw / 2, best = s.d === d.best.d;
      return `<g><title>${fr(s.d)} — CA ${money(s.ca)} · Occup. ${s.occ}/${parc} (${pct(s.rate)}%)</title>
        <rect x="${bx}" y="${yCa(s.ca)}" width="${bw}" height="${h}" rx="7" fill="${best ? 'url(#agBarBest)' : 'url(#agBarG)'}"/>
        <text x="${x(i)}" y="${yCa(s.ca) - 7}" text-anchor="middle" font-size="9.5" font-weight="800" fill="${best ? '#9a7a2c' : '#1e3a8a'}">${fmt(s.ca)}</text></g>`;
    }).join('');
    let path = `M${x(0)},${yR(d.series[0].rate)}`;
    for (let i = 1; i < n; i++) {
      const cx = (x(i - 1) + x(i)) / 2;
      path += ` C${cx},${yR(d.series[i - 1].rate)} ${cx},${yR(d.series[i].rate)} ${x(i)},${yR(d.series[i].rate)}`;
    }
    const area = `${path} L${x(n - 1)},${yR(0)} L${x(0)},${yR(0)} Z`;
    const dots = d.series.map((s, i) => `<g><title>${fr(s.d)} — Occupation ${pct(s.rate)}%</title>
      <circle cx="${x(i)}" cy="${yR(s.rate)}" r="4.8" fill="#f59e0b" stroke="#fff" stroke-width="2"/></g>`).join('');
    const xl = d.series.map((s, i) => `<text class="ag-axis" x="${x(i)}" y="${H - 8}" text-anchor="middle">${s.d.slice(8, 10)}/${s.d.slice(5, 7)}</text>`).join('');
    const meta = document.getElementById('agEvolMeta');
    if (meta) meta.textContent = d.best ? `Meilleur jour : ${fr(d.best.d)} · ${money(d.best.ca)}` : '';
    el.innerHTML = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Évolution">${defs}${grid}<path d="${area}" fill="url(#agAreaG)"/>${bars}<path d="${path}" fill="none" stroke="url(#agLineG)" stroke-width="3" stroke-linecap="round"/>${dots}${xl}</svg>`;
  }

  function build(from, to) {
    const G = window.GESTCH;
    const days = eachDay(from, to);
    const n = days.length;
    const catalog = window.AJ_HOTEL ? window.AJ_HOTEL.getCatalog() : [];
    const parc = catalog.length || 0;
    const stays = window.AJ_CALC ? window.AJ_CALC.allStays({ includeCancelled: true }) : [];
    const inPeriod = stays.filter((s) => stayOverlap(s, from, to));
    const live = inPeriod.filter((s) => s.statut !== 'annulee' && !s.cancelled);
    const ann = inPeriod.filter((s) => s.statut === 'annulee' || s.cancelled);
    const conf = live.length;

    let ctx = null;
    try { if (G && G.buildContext) ctx = G.buildContext(); } catch (e) { ctx = null; }

    const series = days.map((d) => {
      let occ = 0;
      if (ctx && G) {
        catalog.forEach((r) => {
          if (ctx.statusOnDate(r.num, d) === 'occ') occ++;
        });
      } else {
        live.forEach((s) => {
          const a = String(s.date || '').slice(0, 10);
          let b = String(s.depart || '').slice(0, 10);
          if (!b || s.openStay) b = todayIso();
          if (a && d >= a && d < b) occ++;
        });
      }
      const dayCa = round2(live.reduce((sum, s) => {
        const ni = nightsInPeriod(s, from, to, [d]);
        if (!ni) return sum;
        const totalN = Math.max(1, num(s.nuits) || 1);
        return sum + (num(s.montant) / totalN) * ni;
      }, 0));
      const rate = parc ? occ / parc : 0;
      return { d, occ, dispo: Math.max(0, parc - occ), rate, ca: dayCa };
    });

    const occAvg = n ? Math.round(series.reduce((s, x) => s + x.occ, 0) / n) : 0;
    const rate = parc ? occAvg / parc : 0;
    const caHeb = round2(series.reduce((s, x) => s + x.ca, 0));
    // Prefer stay-prorated total for consistency with paye/solde
    const caHebAlt = round2(live.reduce((sum, s) => {
      const ni = nightsInPeriod(s, from, to, days);
      const totalN = Math.max(1, num(s.nuits) || 1);
      return sum + (num(s.montant) / totalN) * ni;
    }, 0));
    const caH = caHebAlt > 0 ? caHebAlt : caHeb;
    const paye = round2(live.reduce((sum, s) => {
      const ni = nightsInPeriod(s, from, to, days);
      const totalN = Math.max(1, num(s.nuits) || 1);
      const share = ni / totalN;
      return sum + num(s.paye) * share;
    }, 0));
    const solde = Math.max(0, round2(caH - paye));
    const nuitees = series.reduce((s, x) => s + x.occ, 0);

    const perCat = CATS.map((c) => {
      const rooms = catalog.filter((r) => (G && G.normCat ? G.normCat(r.type) : String(r.type || '').toLowerCase()) === c.k);
      const nn = rooms.length;
      let oSum = 0;
      if (ctx && nn && n) {
        days.forEach((d) => {
          rooms.forEach((r) => { if (ctx.statusOnDate(r.num, d) === 'occ') oSum++; });
        });
      }
      const oAvg = nn && n ? Math.round(oSum / n) : 0;
      return { ...c, n: nn, o: oAvg, rate: nn ? oAvg / nn : 0 };
    }).filter((c) => c.n > 0);

    const bons = read('aj_bons', []);
    const achats = round2(bons.reduce((s, b) => {
      const bd = String(b.date || '').slice(0, 10);
      if (bd && bd >= from && bd <= to) return s + num(b.total);
      return s;
    }, 0));

    const pers = read('aj_pers', []);
    const today = todayIso();
    const actifs = pers.filter((p) => {
      if (!p || p._deleted) return false;
      const fin = String(p.fin || '').slice(0, 10);
      return !fin || fin >= today;
    });
    const salairesMois = round2(actifs.reduce((s, p) => s + num(p.remu), 0));
    const salaires = round2(salairesMois * (n / 30));
    const charges = 0; // module charges non branché
    const caRest = 0, caCafe = 0, caAutre = 0;
    const caTotal = caH;
    const couts = round2(achats + charges + salaires);
    const resultat = round2(caTotal - couts);
    const best = series.reduce((a, b) => (b.ca > a.ca ? b : a), series[0] || { d: from, ca: 0 });

    const recent = (window.AJ_EXERCICE && window.AJ_EXERCICE.year ? stays.filter(window.AJ_EXERCICE.stay) : [...stays])
      .sort((a, b) => String(b.dateRes || b.date || '').localeCompare(String(a.dateRes || a.date || '')))
      .slice(0, 6)
      .map((r) => {
        let st = 'open';
        if (r.statut === 'annulee' || r.cancelled) st = 'off';
        else if (r.statut === 'terminee' || r.closed) st = 'ok';
        const a = fr(r.date);
        const b = r.depart ? fr(r.depart) : (r.openStay ? '…' : '—');
        return { id: r.id || r.ref || '—', nom: r.nom || '—', ch: r.num || '—', dates: a + '→' + b, st };
      });

    return {
      n, series, occAvg, rate, caHeb: caH, caRest, caCafe, caAutre, caTotal, paye, solde,
      nuitees, reseas: live.length, conf, ann: ann.length, perCat, achats, charges, salaires, couts, resultat, best,
      from, to, parc, recent, staff: { total: pers.length, actifs: actifs.length, conge: Math.max(0, pers.length - actifs.length), abs: 0 }
    };
  }

  let bound = false;

  function ensureDates() {
    const d1 = document.getElementById('agD1');
    const d2 = document.getElementById('agD2');
    if (!d1 || !d2) return { from: todayIso(), to: todayIso() };
    const ex = window.AJ_EXERCICE;
    const ref = ex && ex.year ? ex.refDate() : null;
    const t = ref ? `${ref.getFullYear()}-${String(ref.getMonth() + 1).padStart(2, '0')}-${String(ref.getDate()).padStart(2, '0')}` : todayIso();
    if (!d1.value) d1.value = t.slice(0, 8) + '01';
    if (!d2.value) d2.value = t;
    if (ref) {
      d1.value = ex.clamp(d1.value, 'from');
      d2.value = ex.clamp(d2.value, 'to');
    }
    if (d1.value > d2.value) d2.value = d1.value;
    return { from: d1.value, to: d2.value };
  }

  function paintUser() {
    const s = window.AJ_SESSION || {};
    const nom = s.nom || s.login || 'Direction';
    const profil = s.profil || 'Direction';
    const av = document.getElementById('agUserAv');
    const nm = document.getElementById('agUserNom');
    const pr = document.getElementById('agUserProfil');
    if (av) av.textContent = initials(nom);
    if (nm) nm.textContent = nom;
    if (pr) pr.textContent = profil;
  }

  function render() {
    const root = document.getElementById('adm-vue');
    if (!root || !root.classList.contains('active')) return;
    paintUser();
    const { from, to } = ensureDates();
    const d = build(from, to);
    const marge = d.caTotal > 0 ? pct(d.resultat / d.caTotal) : 0;

    const cards = [
      { l: 'Chambres totales', v: d.parc, s: 'Parc hôtel', c1: '#2563eb', c2: '#60a5fa', i: 'bed' },
      { l: 'Occupées', v: d.occAvg, s: 'Moyenne / jour', c1: '#e11d48', c2: '#fb7185', i: 'occ', extra: pct(d.rate) + '%' },
      { l: 'Disponibles', v: Math.max(0, d.parc - d.occAvg), s: 'Moyenne / jour', c1: '#059669', c2: '#34d399', i: 'key', extra: pct(1 - d.rate) + '%' },
      { l: 'Séjours', v: d.reseas, s: d.n + ' jour(s)', c1: '#7c3aed', c2: '#a78bfa', i: 'cal' },
      { l: 'Confirmés', v: d.conf, s: (d.reseas + d.ann ? pct(d.conf / Math.max(1, d.reseas + d.ann)) : 0) + '% des séjours', c1: '#0d9488', c2: '#2dd4bf', i: 'check' },
      { l: 'Annulés', v: d.ann, s: (d.reseas + d.ann ? pct(d.ann / Math.max(1, d.reseas + d.ann)) : 0) + '% des séjours', c1: '#dc2626', c2: '#f87171', i: 'warn' },
      { l: "Chiffre d'affaires", v: money(d.caTotal), s: 'Hébergement', c1: '#b45309', c2: '#f59e0b', i: 'cash', money: true },
      { l: 'Résultat net', v: money(d.resultat), s: 'Marge ' + marge + '%', c1: '#1d4ed8', c2: '#60a5fa', i: 'trend', money: true }
    ];
    const kpis = document.getElementById('agKpis');
    if (kpis) {
      kpis.innerHTML = cards.map((c) => `
        <div class="ag-kpi" style="--c1:${c.c1};--c2:${c.c2}">
          <div class="ag-kpi-top"><span class="ag-kpi-l">${c.l}</span><div class="ag-kpi-ico">${svg(ICO[c.i])}</div></div>
          <div class="ag-kpi-v${c.money ? ' sm' : ''}">${c.v}${c.extra ? `<small>${c.extra}</small>` : ''}</div>
          <div class="ag-kpi-s">${c.s}</div>
        </div>`).join('');
    }

    if (d.series.length) renderEvol(d, d.parc);

    const occBox = document.getElementById('agOcc');
    if (occBox) {
      occBox.innerHTML = `
        <div class="ag-gauge-wrap">${gauge(d.rate)}
          <div class="ag-gauge-meta"><b>${d.occAvg} / ${d.parc} chambres</b><span>${fr(from)} → ${fr(to)}</span></div>
        </div>
        <div class="ag-mini-stat"><div><span>Nuitées</span><div><b>${d.nuitees}</b></div></div><em>période</em></div>`;
    }

    const svcs = [
      { k: 'Hébergement', v: d.caHeb, c: '#0a1736', c2: '#c5a059', live: true },
      { k: 'Restauration', v: 0, c: '#b45309', c2: '#f0d78c', live: false },
      { k: 'Café', v: 0, c: '#0e7490', c2: '#67e8f9', live: false },
      { k: 'Autre', v: 0, c: '#475569', c2: '#94a3b8', live: false }
    ];
    const svcBox = document.getElementById('agSvc');
    if (svcBox) {
      const caTot = Math.max(0, num(d.caTotal));
      const liveSegs = svcs.filter((s) => s.live && s.v > 0);
      const segs = liveSegs.length ? liveSegs : [{ v: 1, c: '#d1d5db', c2: '#e5e7eb' }];
      const centerPct = caTot > 0 ? pct(1) + '%' : '—';
      svcBox.innerHTML = `
        <div class="ag-svc-pro">
          <div class="ag-svc-top">
            ${donut(segs.map((s) => ({ v: s.v, c: s.c, c2: s.c2 })), centerPct, 'du CA', { pct: liveSegs.length > 1, sw: 30, r: 54 })}
            <div class="ag-svc-list">${svcs.map((s) => {
              const share = caTot > 0 ? Math.min(100, (num(s.v) / caTot) * 100) : 0;
              return `<div class="ag-svc-row${s.live ? ' is-live' : ''}">
                <div class="name"><span class="dot" style="background:linear-gradient(135deg,${s.c2},${s.c})"></span>${esc(s.k)}${s.live ? '' : ' <span class="ag-soon">à venir</span>'}</div>
                <div class="amt">${money(s.v)}</div>
                <div class="bar"><i style="width:${share.toFixed(1)}%;background:linear-gradient(90deg,${s.c2},${s.c})"></i></div>
                <div class="meta"><span>${s.live ? 'Actif' : 'Prochainement'}</span><span>${share.toFixed(0)}%</span></div>
              </div>`;
            }).join('')}</div>
          </div>
          <div class="ag-svc-total"><span>CA total période</span><b>${money(d.caTotal)}</b></div>
        </div>`;
    }

    const flowItems = [
      { k: 'CA héberg.', v: d.caTotal, c1: '#0a1736', c2: '#3b82f6' },
      { k: 'Achats', v: d.achats, c1: '#b45309', c2: '#f59e0b' },
      { k: 'Charges', v: d.charges, c1: '#0e7490', c2: '#22d3ee' },
      { k: 'Salaires', v: d.salaires, c1: '#6d28d9', c2: '#a78bfa' },
      { k: 'Résultat', v: d.resultat, c1: '#047857', c2: '#34d399' }
    ];
    const flow = document.getElementById('agFlow');
    if (flow) {
      flow.innerHTML = flowItems.map((c) => `
        <div class="ag-flow-box" style="--c1:${c.c1};--c2:${c.c2}"><span>${c.k}</span><b>${money(c.v)}</b></div>`).join('');
    }
    const flowChart = document.getElementById('agFlowChart');
    if (flowChart) {
      const fW = 520, fH = 168, fPad = { t: 24, r: 10, b: 30, l: 10 };
      const fIh = fH - fPad.t - fPad.b, fIw = fW - fPad.l - fPad.r;
      const fMax = Math.max(...flowItems.map((x) => Math.abs(x.v)), 1);
      const fGap = 12, fBw = (fIw - (flowItems.length - 1) * fGap) / flowItems.length;
      const fDefs = flowItems.map((c, i) => `<linearGradient id="agFc${i}" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="${c.c2}"/><stop offset="100%" stop-color="${c.c1}"/></linearGradient>`).join('');
      const fBars = flowItems.map((c, i) => {
        const h = Math.max(8, (Math.abs(c.v) / fMax) * fIh);
        const x = fPad.l + i * (fBw + fGap), y = fPad.t + (fIh - h);
        return `<g><title>${c.k} — ${money(c.v)}</title>
          <rect x="${x}" y="${y}" width="${fBw}" height="${h}" rx="8" fill="url(#agFc${i})"/>
          <text x="${x + fBw / 2}" y="${y - 7}" text-anchor="middle" font-size="9.5" font-weight="800" fill="#0a1736">${fmt(c.v)}</text>
          <text x="${x + fBw / 2}" y="${fH - 8}" text-anchor="middle" font-size="10" font-weight="700" fill="#6b7280">${c.k}</text></g>`;
      }).join('');
      flowChart.innerHTML = `<svg viewBox="0 0 ${fW} ${fH}"><defs>${fDefs}</defs>${fBars}</svg>`;
    }

    const costBox = document.getElementById('agCost');
    if (costBox) {
      const costSegs = [
        { k: 'Achats', v: d.achats, c: '#b45309', c2: '#fbbf24' },
        { k: 'Charges', v: d.charges, c: '#0e7490', c2: '#67e8f9' },
        { k: 'Salaires', v: d.salaires, c: '#6d28d9', c2: '#c4b5fd' }
      ];
      const has = costSegs.some((s) => s.v > 0);
      costBox.innerHTML = `
        <div class="ag-donut-wrap">${donut((has ? costSegs.filter((s) => s.v > 0) : [{ v: 1, c: '#d1d5db', c2: '#e5e7eb' }]).map((s) => ({ v: s.v, c: s.c, c2: s.c2 })), '', '', { pct: has, sw: 28 })}
          <div class="ag-svc-legend">${costSegs.map((s) => `
            <div><div class="left"><i style="background:linear-gradient(135deg,${s.c2},${s.c})"></i>${s.k}</div><b>${money(s.v)}</b></div>`).join('')}
          </div>
        </div>
        <div class="ag-svc-foot"><span>Total coûts</span><b>${money(d.couts)}</b></div>
        <p class="ag-foot">Achats = bons de commande · Salaires = rémunération personnel (prorata période) · Charges = module à venir.</p>`;
    }

    const staff = document.getElementById('agStaff');
    if (staff) {
      staff.innerHTML = `
        <div class="ag-staff">
          <div class="ag-staff-box" style="--c1:#0a1736;--c2:#3b82f6"><span>Employés</span><b>${d.staff.total}</b></div>
          <div class="ag-staff-box" style="--c1:#047857;--c2:#34d399"><span>Actifs</span><b>${d.staff.actifs}</b></div>
          <div class="ag-staff-box" style="--c1:#b45309;--c2:#f59e0b"><span>Fin / Inactifs</span><b>${d.staff.conge}</b></div>
          <div class="ag-staff-box" style="--c1:#9f1239;--c2:#fb7185"><span>Absent</span><b>${d.staff.abs}</b></div>
        </div>
        <p class="ag-foot">Issu de Fiche Personnel.</p>`;
    }

    const catBox = document.getElementById('agCat');
    if (catBox) {
      catBox.innerHTML = d.perCat.length
        ? `<div class="ag-bars-cat">${d.perCat.map((c) => `
            <div class="ag-rowc">
              <div class="ag-name">${esc(c.l)}</div>
              <div class="ag-track"><i style="width:${pct(c.rate)}%;background:linear-gradient(90deg,${c.c2},${c.c})"></i></div>
              <div class="ag-pct">${pct(c.rate)}%<small>${c.o}/${c.n}</small></div>
            </div>`).join('')}</div>`
        : '<div class="ag-empty">Aucune chambre configurée.</div>';
    }

    const recent = document.getElementById('agRecent');
    if (recent) {
      const stLbl = { open: 'En cours', ok: 'Clôturé', off: 'Annulé' };
      recent.innerHTML = d.recent.length
        ? `<table class="ag-table"><thead><tr><th>Réf</th><th>Client</th><th>Ch.</th><th>Séjour</th><th>Statut</th></tr></thead><tbody>
            ${d.recent.map((r) => `<tr><td>${esc(r.id)}</td><td>${esc(r.nom)}</td><td>${esc(r.ch)}</td><td>${esc(r.dates)}</td><td><span class="ag-badge ${r.st}">${stLbl[r.st]}</span></td></tr>`).join('')}
          </tbody></table>`
        : '<div class="ag-empty">Aucun séjour.</div>';
    }

    const duree = (d.nuitees / Math.max(1, d.reseas)).toFixed(1);
    const revpar = d.parc && d.n ? round2(d.caHeb / (d.parc * d.n)) : 0;
    const caSejour = round2(d.caHeb / Math.max(1, d.reseas));
    const inds = document.getElementById('agInds');
    if (inds) {
      const rows = [
        { l: 'Durée moy. séjour', v: duree + ' nuits', i: 'clock' },
        { l: 'Nuitées vendues', v: String(d.nuitees), i: 'moon' },
        { l: 'Clients / séjours', v: String(d.reseas), i: 'users' },
        { l: 'RevPAR', v: money(revpar), i: 'chart' },
        { l: 'CA moyen / séjour', v: money(caSejour), i: 'coin' },
        { l: 'Marge nette', v: marge + '%', i: 'trend' }
      ];
      inds.innerHTML = `<div class="ag-ind">${rows.map((x) => `
        <div class="ag-it"><div class="ag-lab"><div class="ag-di">${svg(ICO[x.i])}</div>${x.l}</div><b>${x.v}</b></div>`).join('')}</div>`;
    }

    if (!bound) {
      bound = true;
      let t = null;
      const onDates = () => {
        clearTimeout(t);
        t = setTimeout(render, 80);
      };
      ['agD1', 'agD2'].forEach((id) => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', onDates);
        el.addEventListener('input', onDates);
      });
    }
  }

  global.VUEENS = { render };
})(window);

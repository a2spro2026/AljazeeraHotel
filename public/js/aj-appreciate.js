(function (global) {
    const LIKE_KEY = 'aj_room_likes';
    const VISITOR_KEY = 'aj_visitor_id';
    const API = global.AJ_APPRECIATE_API || {};
    let counts = {};
    let liked = {};
    let comments = [];
    let toastTimer = null;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
        }[c]));
    }

    function csrf() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    function visitorId() {
        try {
            let id = localStorage.getItem(VISITOR_KEY);
            if (!id) {
                id = (global.crypto && crypto.randomUUID) ? crypto.randomUUID() : ('v' + Date.now() + Math.random().toString(16).slice(2));
                localStorage.setItem(VISITOR_KEY, id);
            }
            return id;
        } catch (e) {
            return 'v' + Date.now();
        }
    }

    function loadLiked() {
        try { liked = JSON.parse(localStorage.getItem(LIKE_KEY) || '{}') || {}; } catch (e) { liked = {}; }
    }

    function saveLiked() {
        try { localStorage.setItem(LIKE_KEY, JSON.stringify(liked)); } catch (e) {}
    }

    function toast(msg) {
        let el = document.getElementById('ajLikeToast');
        if (!el) {
            el = document.createElement('div');
            el.id = 'ajLikeToast';
            el.className = 'aj-like-toast';
            document.body.appendChild(el);
        }
        el.textContent = msg;
        el.classList.add('is-on');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => el.classList.remove('is-on'), 2200);
    }

    function buttonHtml(num) {
        const n = String(num || '');
        const on = !!liked[n];
        const count = Number(counts[n] || 0);
        return `<button type="button" class="aj-like${on ? ' is-on' : ''}" data-room-like="${esc(n)}" aria-pressed="${on ? 'true' : 'false'}" aria-label="${on ? 'Retirer votre appréciation' : 'Apprécier cette chambre'}">
            <span class="aj-like-ico" aria-hidden="true">${on ? '❤' : '♡'}</span>
            <span class="aj-like-n">${count}</span>
        </button>`;
    }

    function paintButton(btn) {
        const num = String(btn.dataset.roomLike || '');
        const on = !!liked[num];
        const count = Number(counts[num] || 0);
        btn.classList.toggle('is-on', on);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        btn.setAttribute('aria-label', on ? 'Retirer votre appréciation' : 'Apprécier cette chambre');
        const ico = btn.querySelector('.aj-like-ico');
        const n = btn.querySelector('.aj-like-n');
        if (ico) ico.textContent = on ? '❤' : '♡';
        if (n) n.textContent = String(count);
    }

    function paintAll() {
        document.querySelectorAll('[data-room-like]').forEach(paintButton);
    }

    function ensureButtons() {
        document.querySelectorAll('.home-room-img, .ch-card-img, .gal-item, .home-gal-main, .ch-gallery-main').forEach((box) => {
            if (box.querySelector('[data-room-like]')) return;
            const host = box.closest('[data-num], .home-room, .ch-card, .gal-item, .home-gal-card, .ch-modal');
            const num = box.dataset.num
                || host?.dataset?.num
                || host?.querySelector('[data-num]')?.dataset?.num
                || document.getElementById('homeGal')?.dataset?.num
                || '';
            if (!num) return;
            box.insertAdjacentHTML('beforeend', buttonHtml(num));
        });
        paintAll();
        bindButtons();
    }

    function bindButtons() {
        document.querySelectorAll('[data-room-like]').forEach((btn) => {
            if (btn.dataset.bound === '1') return;
            btn.dataset.bound = '1';
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                toggle(btn.dataset.roomLike);
            });
        });
    }

    async function refresh() {
        if (!API.index) return;
        try {
            const res = await fetch(API.index, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            counts = data.rooms || {};
            comments = Array.isArray(data.comments) ? data.comments : [];
            paintAll();
            renderComments();
        } catch (e) {}
    }

    async function toggle(num) {
        num = String(num || '');
        if (!num || !API.toggle) return;
        const was = !!liked[num];
        liked[num] = !was;
        counts[num] = Math.max(0, Number(counts[num] || 0) + (was ? -1 : 1));
        saveLiked();
        paintAll();
        toast(was ? 'Appréciation retirée' : 'Merci pour votre appréciation');
        try {
            const res = await fetch(API.toggle, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf()
                },
                body: JSON.stringify({ num, visitor: visitorId() })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error('like');
            liked[num] = !!data.liked;
            counts[num] = Number(data.count || 0);
            saveLiked();
            paintAll();
        } catch (e) {
            liked[num] = was;
            counts[num] = Math.max(0, Number(counts[num] || 0) + (was ? 1 : -1));
            saveLiked();
            paintAll();
        }
    }

    function digits(phone) {
        let d = String(phone || '').replace(/\D+/g, '');
        if (d.startsWith('00')) d = d.slice(2);
        if (d.startsWith('0') && d.length === 10) d = '212' + d.slice(1);
        return d;
    }

    function commentText() {
        return String(document.getElementById('ajCommentText')?.value || '').trim();
    }

    function commentName() {
        return String(document.getElementById('ajCommentName')?.value || '').trim();
    }

    function payloadMessage() {
        const nom = commentName();
        const text = commentText();
        return (nom ? nom + ' : ' : '') + text;
    }

    function channelIcon(channel) {
        const icons = {
            whatsapp: '<svg class="aj-soc-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.04 2C6.58 2 2.15 6.37 2.15 11.76c0 1.9.52 3.68 1.43 5.22L2 22l5.2-1.52a10 10 0 0 0 4.84 1.24h.01c5.46 0 9.89-4.37 9.89-9.76C21.94 6.37 17.5 2 12.04 2zm5.75 13.86c-.24.67-1.4 1.28-1.94 1.36-.5.08-1.12.11-1.81-.11-.42-.14-.95-.31-1.64-.6-2.89-1.25-4.77-4.16-4.92-4.35-.14-.2-1.18-1.57-1.18-3 0-1.42.74-2.12 1.01-2.41.26-.28.58-.35.77-.35h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.14.07.14.12.31.02.5-.1.2-.14.32-.28.49-.14.17-.3.38-.42.51-.14.14-.28.29-.12.57.16.28.7 1.15 1.5 1.86 1.03.92 1.9 1.2 2.18 1.34.28.14.44.12.6-.07.16-.2.7-.81.88-1.09.18-.28.37-.23.62-.14.26.1 1.63.77 1.91.91.28.14.47.21.54.32.07.12.07.67-.17 1.34z"/></svg>',
            instagram: '<svg class="aj-soc-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7.5 3h9A4.5 4.5 0 0 1 21 7.5v9a4.5 4.5 0 0 1-4.5 4.5h-9A4.5 4.5 0 0 1 3 16.5v-9A4.5 4.5 0 0 1 7.5 3zm0 1.8A2.7 2.7 0 0 0 4.8 7.5v9a2.7 2.7 0 0 0 2.7 2.7h9a2.7 2.7 0 0 0 2.7-2.7v-9a2.7 2.7 0 0 0-2.7-2.7h-9zm9.45 1.35a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1zM12 8.1A3.9 3.9 0 1 1 8.1 12 3.9 3.9 0 0 1 12 8.1zm0 1.8A2.1 2.1 0 1 0 14.1 12 2.1 2.1 0 0 0 12 9.9z"/></svg>',
            sms: '<svg class="aj-soc-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 4h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm2.2 5.2v1.6h11.6V9.2H6.2zm0 3.2v1.6h8V12.4h-8z"/></svg>'
        };
        return icons[channel] || '';
    }

    function renderComments() {
        const box = document.getElementById('ajCommentList');
        if (!box || !comments.length) return;
        const langs = { fr: 'Français', ary: 'Darija', en: 'English', es: 'Español' };
        const chans = { whatsapp: 'WhatsApp', instagram: 'Instagram', sms: 'SMS' };
        const tones = ['green', 'red', 'orange', 'blue'];
        box.innerHTML = comments.map((c, i) => {
            const channel = String(c.channel || '');
            const lang = String(c.lang || 'fr');
            const who = c.nom ? esc(c.nom) : 'Client';
            const when = c.at ? new Date(c.at).toLocaleDateString('fr-FR') : '';
            const rtl = lang === 'ary' ? ' dir="rtl" lang="ar"' : '';
            const tone = tones[i % 4];
            return `<article class="aj-msg-card aj-msg-${esc(channel)} aj-tone-${tone}" data-channel="${esc(channel)}"${rtl}>
                <div class="aj-msg-glow" aria-hidden="true"></div>
                <div class="aj-msg-shine" aria-hidden="true"></div>
                <div class="aj-msg-top">
                    <span class="aj-msg-ch">${channelIcon(channel)}${esc(chans[channel] || channel)}</span>
                    <span class="aj-msg-lang">${esc(langs[lang] || lang)}</span>
                </div>
                <p class="aj-msg-text">${esc(c.text)}</p>
                <div class="aj-msg-foot"><b>${who}</b><span>${esc(when)}</span></div>
            </article>`;
        }).join('');
    }

    async function saveComment(channel) {
        const text = commentText();
        if (text.length < 3) {
            toast('Écrivez votre commentaire avant de l’envoyer');
            document.getElementById('ajCommentText')?.focus();
            return false;
        }
        if (!API.comment) return false;
        try {
            const res = await fetch(API.comment, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf()
                },
                body: JSON.stringify({
                    text,
                    nom: commentName(),
                    channel: channel || 'site'
                })
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error('comment');
            comments = Array.isArray(data.comments) ? data.comments : comments;
            renderComments();
            return true;
        } catch (e) {
            toast('Le commentaire n’a pas pu être enregistré');
            return false;
        }
    }

    function hotelPhone() {
        return digits(global.AJ_PUBLIC_CONTACT?.phone || '');
    }

    function hotelInstagram() {
        return String(global.AJ_PUBLIC_CONTACT?.instagram || '').replace(/^@/, '').trim();
    }

    async function sendChannel(channel) {
        const ok = await saveComment(channel);
        if (!ok) return;
        const msg = payloadMessage();
        const phone = hotelPhone();
        if (channel === 'whatsapp') {
            if (!phone) { toast('Le numéro WhatsApp de l’hôtel sera bientôt disponible'); return; }
            global.open('https://wa.me/' + phone + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
        } else if (channel === 'sms') {
            if (!phone) { toast('Le numéro SMS de l’hôtel sera bientôt disponible'); return; }
            global.location.href = 'sms:+' + phone + '?body=' + encodeURIComponent(msg);
        } else if (channel === 'instagram') {
            try { await navigator.clipboard.writeText(msg); } catch (e) {}
            const handle = hotelInstagram();
            const url = handle ? ('https://ig.me/m/' + encodeURIComponent(handle)) : 'https://www.instagram.com/';
            toast('Commentaire copié — collez-le dans Instagram');
            global.open(url, '_blank', 'noopener');
        }
        const area = document.getElementById('ajCommentText');
        if (area) area.value = '';
    }

    function boot() {
        loadLiked();
        ensureButtons();
        refresh();
        let pending = false;
        const obs = new MutationObserver(() => {
            if (pending) return;
            pending = true;
            requestAnimationFrame(() => {
                pending = false;
                ensureButtons();
            });
        });
        obs.observe(document.body, { childList: true, subtree: true });
    }

    global.AJ_APPRECIATE = {
        buttonHtml,
        refresh,
        ensureButtons,
        paintAll
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
    else boot();
})(window);

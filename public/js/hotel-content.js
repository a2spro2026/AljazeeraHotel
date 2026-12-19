(function (global) {
    const K_CATALOG = 'aj_ch_catalog';
    const K_CAROUSEL = 'aj_cfg_carousel';
    const K_FLOORS = 'aj_ch_floors';
    const PLACEHOLDER = '/images/rooms/default.svg';

    function floorLbl(f) {
        const n = Number(f) || 1;
        return n === 1 ? '1er étage' : n + 'e étage';
    }

    /** Catalogue serveur = map {num: room} (jamais une liste 0..n). Conserve les tombstones _deleted. */
    function catalogToMap(raw) {
        if (!raw || typeof raw !== 'object') return {};
        const out = {};
        if (Array.isArray(raw)) {
            raw.forEach((room) => {
                if (!room || typeof room !== 'object') return;
                const num = String(room.num || '').trim();
                if (!num || !/^[A-Za-z0-9_-]+$/.test(num)) return;
                out[num] = room._deleted ? { num, _deleted: true } : { ...room, num };
            });
            return out;
        }
        Object.keys(raw).forEach((key) => {
            const room = raw[key];
            if (!room || typeof room !== 'object') return;
            const num = String(room.num || key).trim();
            if (!num || !/^[A-Za-z0-9_-]+$/.test(num)) return;
            out[num] = room._deleted ? { num, _deleted: true } : { ...room, num };
        });
        return out;
    }

    /* Hydrate localStorage depuis l'état serveur si présent (source de vérité multi-PC) */
    (function hydrateFromServer() {
        const srv = global.AJ_SERVER_CATALOG;
        if (!srv || typeof srv !== 'object') return;
        try {
            if (Object.prototype.hasOwnProperty.call(srv, K_CATALOG) && srv[K_CATALOG] != null) {
                localStorage.setItem(K_CATALOG, JSON.stringify(catalogToMap(srv[K_CATALOG])));
            } else if (!Object.prototype.hasOwnProperty.call(srv, K_FLOORS) && !Object.prototype.hasOwnProperty.call(srv, K_CAROUSEL)) {
                /* Compat : AJ_SERVER_CATALOG = map/liste directe */
                localStorage.setItem(K_CATALOG, JSON.stringify(catalogToMap(srv)));
            }
        } catch (e) {}
        [K_FLOORS, K_CAROUSEL].forEach((k) => {
            if (Object.prototype.hasOwnProperty.call(srv, k) && srv[k] != null) {
                try {
                    localStorage.setItem(k, JSON.stringify(srv[k]));
                } catch (e) {}
            }
        });
    })();

    function load(key) {
        try {
            const v = JSON.parse(localStorage.getItem(key) || 'null');
            if (key === K_CATALOG) return catalogToMap(v);
            return v;
        } catch (e) {
            return null;
        }
    }

    function save(key, value) {
        localStorage.setItem(key, JSON.stringify(value));
        if (global.AJ_STATE_SYNC && typeof global.AJ_STATE_SYNC.markDirty === 'function') {
            global.AJ_STATE_SYNC.markDirty(key);
        }
    }

    function defaults() {
        return global.AJ_HOTEL_DEFAULTS || { categories: [], rooms: [], carousel_count: 4 };
    }

    function normalizeImgs(room, fallback, primary) {
        const raw = room.imgs != null ? room.imgs : (fallback && fallback.imgs);
        let list = Array.isArray(raw) ? raw.filter(Boolean).map(String) : [];
        if (primary && !list.includes(primary)) list = [primary].concat(list);
        if (!list.length && primary) list = [primary];
        return [...new Set(list)];
    }

    function normalizeRoom(num, room, fallback) {
        const base = fallback || {};
        const photosCustom = !!(room.photosCustom || room.clearPhotos);
        const primary = room.img || (!photosCustom ? (base.img || '') : '');
        const merged = {
            num: String(num),
            title: room.title || base.title || ('Chambre ' + num),
            type: room.type || base.type || 'single',
            floor: Number(room.floor != null ? room.floor : base.floor) || 1,
            price: Number(room.price != null ? room.price : base.price) || 0,
            desc: room.desc != null ? room.desc : (base.desc || ''),
            longDesc: room.longDesc != null ? room.longDesc : (base.longDesc || base.desc || ''),
            img: primary,
            imgs: photosCustom
                ? normalizeImgs(room, { imgs: Array.isArray(room.imgs) ? room.imgs : [] }, primary)
                : normalizeImgs(room, base, primary),
            guests: room.guests != null ? room.guests : base.guests,
            size: room.size != null ? room.size : base.size,
            view: room.view != null ? room.view : base.view,
            bed: room.bed != null ? room.bed : base.bed,
            custom: !!(room.custom || base.custom),
            photosCustom,
        };
        const realImgs = (merged.imgs || []).filter((src) => src && src !== PLACEHOLDER && !String(src).endsWith('/default.svg'));
        const hasPhoto = realImgs.length > 0 || (!!merged.img && merged.img !== PLACEHOLDER && !String(merged.img).endsWith('/default.svg'));
        const img = hasPhoto ? (realImgs[0] || merged.img) : PLACEHOLDER;
        const imgs = hasPhoto ? (realImgs.length ? realImgs : [img]) : [PLACEHOLDER];
        return { ...merged, img, imgs, hasPhoto, photosCustom };
    }

    function getCatalog() {
        const base = defaults();
        let stored = load(K_CATALOG) || {};
        try {
            const legacy = JSON.parse(localStorage.getItem('aj_ch_rooms') || 'null');
            if (legacy && typeof legacy === 'object') {
                Object.keys(legacy).forEach((num) => {
                    stored[num] = { ...legacy[num], ...(stored[num] || {}) };
                });
            }
        } catch (e) {}

        const storedActive = Object.keys(stored)
            .filter((num) => stored[num] && typeof stored[num] === 'object' && !stored[num]._deleted)
            .filter((num) => /^[A-Za-z0-9_-]+$/.test(String(num)));

        /* Catalogue serveur/local seul : jamais d'union avec les chambres démo du config (évite 34/35 au lieu de 26). */
        if (storedActive.length) {
            const byNum = {};
            (base.rooms || []).forEach((room) => {
                if (room && room.num != null) byNum[String(room.num)] = room;
            });
            return storedActive
                .map((num) => {
                    const row = stored[num] || {};
                    const fallback = byNum[String(num)] || null;
                    const override = { ...row };
                    const photosCustom = !!(override.photosCustom || override.clearPhotos);
                    if (!photosCustom && (!override.img || override.img === PLACEHOLDER)) delete override.img;
                    return normalizeRoom(
                        num,
                        {
                            ...(fallback || {}),
                            ...override,
                            num: String(num),
                            custom: true,
                            photosCustom,
                        },
                        fallback || undefined
                    );
                })
                .sort((a, b) => {
                    const fa = Number(a.floor) || 0;
                    const fb = Number(b.floor) || 0;
                    if (fa !== fb) return fa - fb;
                    return String(a.num).localeCompare(String(b.num), undefined, { numeric: true });
                });
        }

        return (base.rooms || []).map((room) => normalizeRoom(room.num, room, room)).sort((a, b) => {
            const fa = Number(a.floor) || 0;
            const fb = Number(b.floor) || 0;
            if (fa !== fb) return fa - fb;
            return String(a.num).localeCompare(String(b.num), undefined, { numeric: true });
        });
    }

    function removeRoom(num) {
        const key = String(num || '').trim();
        if (!key) throw new Error('Numéro de chambre invalide.');
        if (!getRoom(key)) throw new Error('Chambre introuvable.');
        const stored = load(K_CATALOG) || {};
        stored[key] = { ...(stored[key] || {}), num: key, _deleted: true };
        save(K_CATALOG, stored);
        return true;
    }

    function getRoom(num) {
        return getCatalog().find((r) => String(r.num) === String(num)) || null;
    }

    function saveRoom(num, data) {
        const stored = load(K_CATALOG) || {};
        stored[String(num)] = { ...(stored[String(num)] || {}), ...data };
        save(K_CATALOG, stored);
    }

    function addRoom(data) {
        const num = String(data?.num || '').trim();
        if (!num) throw new Error('Le numéro de chambre est obligatoire.');
        if (!/^[A-Za-z0-9_-]+$/.test(num)) throw new Error('Numéro de chambre invalide.');
        if (getRoom(num)) throw new Error('La chambre ' + num + ' existe déjà.');
        const floor = Number(data.floor) || 1;
        if (!(floor > 0)) throw new Error('Étage invalide.');
        const payload = {
            title: String(data.title || ('Chambre ' + num)).trim(),
            type: data.type || 'single',
            floor,
            price: Number(data.price) || 0,
            desc: String(data.desc || '').trim(),
            longDesc: String(data.longDesc || data.desc || '').trim(),
            img: data.img || '',
            custom: true,
        };
        saveRoom(num, payload);
        addFloor(floor);
        return getRoom(num);
    }

    function migrateRoomRefs(oldNum, newNum, newFloor) {
        const oldKey = String(oldNum);
        const newKey = String(newNum);
        const floorText = newFloor ? floorLbl(newFloor) : null;

        try {
            const resas = JSON.parse(localStorage.getItem('aj_ch_resa') || '{}') || {};
            let resaChanged = false;
            if (oldKey !== newKey && resas[oldKey] != null) {
                if (resas[newKey] == null) {
                    const entry = typeof resas[oldKey] === 'object' ? { ...resas[oldKey] } : resas[oldKey];
                    if (entry && typeof entry === 'object') {
                        entry.num = newKey;
                        if (floorText) entry.floor = floorText;
                    }
                    resas[newKey] = entry;
                }
                delete resas[oldKey];
                resaChanged = true;
            } else if (oldKey === newKey && floorText && resas[oldKey] && typeof resas[oldKey] === 'object') {
                resas[oldKey] = { ...resas[oldKey], floor: floorText };
                resaChanged = true;
            }
            if (resaChanged) localStorage.setItem('aj_ch_resa', JSON.stringify(resas));
        } catch (e) {}

        if (oldKey !== newKey) {
            const moveMap = (key, syncKey) => {
                try {
                    const map = JSON.parse(localStorage.getItem(key) || '{}') || {};
                    if (map[oldKey] != null && map[newKey] == null) {
                        map[newKey] = map[oldKey];
                        delete map[oldKey];
                        localStorage.setItem(key, JSON.stringify(map));
                        if (syncKey && global.AJ_STATE_SYNC?.markDirty) global.AJ_STATE_SYNC.markDirty(key);
                    } else if (map[oldKey] != null && map[newKey] != null) {
                        delete map[oldKey];
                        localStorage.setItem(key, JSON.stringify(map));
                        if (syncKey && global.AJ_STATE_SYNC?.markDirty) global.AJ_STATE_SYNC.markDirty(key);
                    }
                } catch (e) {}
            };
            moveMap('aj_ch_status', false);
            moveMap('aj_ch_contenu', true);
        }

        try {
            const log = JSON.parse(localStorage.getItem('aj_resa_log') || '[]') || [];
            let changed = false;
            const next = log.map((row) => {
                if (!row || String(row.num) !== oldKey) return row;
                if (row.closed || row.cancelled || row.statusChambre === 'terminee') return row;
                const patched = { ...row, num: newKey };
                if (floorText) patched.floor = floorText;
                if (patched.num !== row.num || patched.floor !== row.floor) changed = true;
                return patched;
            });
            if (changed) localStorage.setItem('aj_resa_log', JSON.stringify(next));
        } catch (e) {}

        if (oldKey !== newKey) {
            try {
                const carousel = load(K_CAROUSEL);
                if (carousel && typeof carousel === 'object') {
                    let changed = false;
                    Object.keys(carousel).forEach((cat) => {
                        const slides = carousel[cat]?.slides;
                        if (!Array.isArray(slides)) return;
                        slides.forEach((slide) => {
                            if (String(slide?.roomNum) === oldKey) {
                                slide.roomNum = newKey;
                                changed = true;
                            }
                        });
                    });
                    if (changed) save(K_CAROUSEL, carousel);
                }
            } catch (e) {}
        }
    }

    function updateRoomIdentity(oldNum, data) {
        const oldKey = String(oldNum || '').trim();
        const room = getRoom(oldKey);
        if (!room) throw new Error('Chambre introuvable.');
        const newNum = String(data?.num != null ? data.num : oldKey).trim();
        const floor = Number(data?.floor != null ? data.floor : room.floor) || 1;
        if (!newNum) throw new Error('Le numéro de chambre est obligatoire.');
        if (!/^[A-Za-z0-9_-]+$/.test(newNum)) throw new Error('Numéro de chambre invalide.');
        if (!(floor > 0) || !Number.isFinite(floor)) throw new Error('Étage invalide.');
        if (newNum !== oldKey && getRoom(newNum)) throw new Error('La chambre ' + newNum + ' existe déjà.');

        const stored = load(K_CATALOG) || {};
        const pick = (k, def) => (data && Object.prototype.hasOwnProperty.call(data, k) && data[k] !== undefined ? data[k] : def);
        const nextPrice = Number(pick('price', room.price));
        const payload = {
            ...(stored[oldKey] || {}),
            title: String(pick('title', room.title) || ('Chambre ' + newNum)).trim(),
            type: String(pick('type', room.type) || 'single'),
            floor,
            price: Number.isFinite(nextPrice) && nextPrice >= 0 ? nextPrice : (Number(room.price) || 0),
            desc: pick('desc', room.desc || ''),
            longDesc: pick('longDesc', room.longDesc || room.desc || ''),
            img: pick('img', room.img || ''),
            imgs: Array.isArray(pick('imgs', room.imgs)) ? pick('imgs', room.imgs) : [],
            guests: pick('guests', room.guests),
            size: pick('size', room.size),
            view: pick('view', room.view),
            bed: pick('bed', room.bed),
            custom: true,
            photosCustom: !!pick('photosCustom', room.photosCustom),
            clearPhotos: !!pick('clearPhotos', false),
        };
        if (!payload.clearPhotos) delete payload.clearPhotos;
        delete payload._deleted;

        if (newNum !== oldKey) {
            stored[newNum] = { ...payload };
            stored[oldKey] = { ...(stored[oldKey] || {}), _deleted: true };
            save(K_CATALOG, stored);
            migrateRoomRefs(oldKey, newNum, floor);
        } else {
            stored[oldKey] = { ...(stored[oldKey] || {}), ...payload, floor };
            save(K_CATALOG, stored);
            migrateRoomRefs(oldKey, oldKey, floor);
        }
        addFloor(floor);
        return getRoom(newNum);
    }

    function getExtraFloors() {
        const list = load(K_FLOORS);
        return Array.isArray(list) ? list.map(Number).filter((f) => f > 0) : [];
    }

    function getFloors() {
        const fromRooms = getCatalog().map((r) => Number(r.floor)).filter((f) => f > 0);
        return [...new Set(fromRooms.concat(getExtraFloors()))].sort((a, b) => a - b);
    }

    function addFloor(floor) {
        const f = Number(floor);
        if (!(f > 0) || !Number.isFinite(f)) throw new Error('Étage invalide.');
        const list = getExtraFloors();
        if (!list.includes(f)) {
            list.push(f);
            save(K_FLOORS, list.sort((a, b) => a - b));
        }
        return f;
    }

    function getCategories() {
        return defaults().categories || [];
    }

    function roomsByType(type) {
        return getCatalog().filter((r) => r.type === type);
    }

    function defaultCarousel() {
        const base = defaults();
        const out = {};
        (base.categories || []).forEach((cat) => {
            const slides = roomsByType(cat.key)
                .filter((room) => room.hasPhoto)
                .slice(0, base.carousel_count || 4)
                .map((room, i) => ({
                    id: cat.key + '-' + (i + 1),
                    img: room.img,
                    title: room.title,
                    desc: room.desc,
                    roomNum: room.num,
                }));
            out[cat.key] = {
                title: cat.title,
                subtitle: cat.subtitle,
                slides,
            };
        });
        return out;
    }

    function carouselHasRealSlides(stored) {
        if (!stored || typeof stored !== 'object' || Array.isArray(stored)) return false;
        return Object.keys(stored).some((key) => {
            const slides = stored[key] && stored[key].slides;
            if (!Array.isArray(slides)) return false;
            return slides.some((slide) => {
                const img = String((slide && slide.img) || '');
                return img && img !== PLACEHOLDER && !img.endsWith('/default.svg');
            });
        });
    }

    function getCarousel() {
        const stored = load(K_CAROUSEL);
        if (carouselHasRealSlides(stored)) {
            return stored;
        }
        return defaultCarousel();
    }

    function saveCarousel(data) {
        save(K_CAROUSEL, data);
    }

    function categoriesForPublic() {
        const carousel = getCarousel();
        return getCategories().map((cat) => ({
            ...cat,
            title: carousel[cat.key]?.title || cat.title,
            subtitle: carousel[cat.key]?.subtitle || cat.subtitle,
            rooms: roomsByType(cat.key).map((room) => ({
                num: room.num,
                title: room.title,
                desc: room.desc,
                longDesc: room.longDesc || room.desc,
                price: room.price,
                img: room.img,
                imgs: room.imgs && room.imgs.length ? room.imgs : (room.img ? [room.img] : []),
                photosCustom: !!room.photosCustom,
            })),
            slides: (carousel[cat.key]?.slides || []).map((slide) => ({
                ...slide,
                img: slide.img || '',
                title: slide.title || '',
                desc: slide.desc || '',
            })),
        }));
    }

    global.AJ_HOTEL = {
        K_CATALOG,
        K_CAROUSEL,
        K_FLOORS,
        PLACEHOLDER,
        defaults,
        getCatalog,
        getRoom,
        saveRoom,
        addRoom,
        removeRoom,
        updateRoomIdentity,
        getFloors,
        addFloor,
        getCategories,
        roomsByType,
        defaultCarousel,
        getCarousel,
        saveCarousel,
        categoriesForPublic,
    };
})(window);

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a1736">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="AJ Direction">
    <title>Direction — Al Jazeera Hotel</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="{{ asset('js/aj-pwa.js') }}" data-sw="{{ asset('sw.js') }}" defer></script>
    <script src="{{ asset('js/aj-money.js') }}"></script>
    <style>
        :root{
            --navy:#0a1736;--navy-deep:#060f24;--navy-mid:#0f2a5c;
            --gold:#c5a059;--gold-light:#d4b06a;--cream:#f5f1e6;
            --surface:#f3efe6;--text:#1a2332;--muted:#6b7280;--white:#fff;
        }
        *{box-sizing:border-box;margin:0;padding:0}
        html,body{min-height:100%;background:var(--surface);color:var(--text);font-family:'Montserrat',sans-serif;text-transform:uppercase}
        button,input,select,textarea{font:inherit}
        input[type="password"]{text-transform:none}
        a{color:inherit;text-decoration:none}

        /* —— Ouverture PWA (tap = login) —— */
        .open{
            position:fixed;inset:0;z-index:1000;display:flex;flex-direction:column;
            color:#fff;overflow:hidden;cursor:pointer;
            transition:opacity .55s ease,visibility .55s;
        }
        .open.is-done{opacity:0;visibility:hidden;pointer-events:none}
        .open.is-gone{display:none!important}
        /* Login ouvert : image reste, UI d’accueil masquée */
        .open.is-login .open-content,
        .open.is-login .open-foot{
            opacity:0;visibility:hidden;pointer-events:none;transition:opacity .35s ease,visibility .35s;
        }
        .open.is-login .open-veil{
            background:
                linear-gradient(180deg,rgba(6,15,36,.3) 0%,rgba(6,15,36,.25) 45%,rgba(6,15,36,.4) 100%),
                radial-gradient(ellipse 80% 45% at 50% 0%,rgba(197,160,89,.1),transparent 58%);
        }
        .open-media{position:absolute;inset:0;background:#060f24}
        .open-media video,.open-media img{
            width:100%;height:100%;object-fit:cover;display:block;
            transform:scale(1.06);animation:openKen 14s ease-out forwards;
        }
        .open-media video[hidden],.open-media img[hidden]{display:none!important}
        @keyframes openKen{
            from{transform:scale(1.06) translate3d(0,0,0)}
            to{transform:scale(1.16) translate3d(-1.5%,-1%,0)}
        }
        .open-veil{
            position:absolute;inset:0;
            background:
                linear-gradient(180deg,rgba(6,15,36,.28) 0%,rgba(6,15,36,.35) 45%,rgba(6,15,36,.9) 100%),
                radial-gradient(ellipse 80% 40% at 50% 100%,rgba(197,160,89,.14),transparent 55%);
        }
        .open-content{
            position:relative;z-index:2;width:min(440px,92vw);margin:0 auto 8px;
            text-align:center;
            padding:8px 20px 6px;
            transform:translateY(-64px);
            animation:openRise .9s ease .15s both;
        }
        @keyframes openRise{
            from{opacity:0;transform:translateY(-48px)}
            to{opacity:1;transform:translateY(-64px)}
        }
        .open-logo{
            width:72px;height:72px;object-fit:contain;border-radius:18px;
            background:rgba(255,255,255,.96);padding:8px;margin:0 auto 12px;
            box-shadow:0 16px 40px rgba(0,0,0,.35);
        }
        .open-brand{
            font-family:'Cinzel',serif;font-size:clamp(20px,5vw,30px);
            letter-spacing:.14em;text-transform:uppercase;margin-bottom:8px;
        }
        .open-welcome{
            font-family:'Cormorant Garamond',serif;font-size:clamp(17px,4vw,22px);
            font-style:italic;line-height:1.35;color:rgba(255,255,255,.9);
            margin:0 auto;max-width:22em;
        }
        .open-spacer{flex:1;position:relative;z-index:1;min-height:24px}
        .open-foot{
            position:relative;z-index:2;text-align:center;
            padding:12px 16px calc(16px + env(safe-area-inset-bottom,0px));
        }
        .open-install{
            display:block;width:min(440px,92vw);margin:0 auto 14px;padding:12px;border-radius:12px;cursor:pointer;
            border:1px solid rgba(197,160,89,.4);background:rgba(255,255,255,.06);color:#fff;
            font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-size:12px;
        }
        .open-install[hidden]{display:none!important}
        .open-credit{
            font-size:10px;letter-spacing:.06em;text-transform:uppercase;
            color:rgba(255,255,255,.55);line-height:1.45;
        }

        /* —— Shell —— */
        .app{min-height:100vh;display:none;flex-direction:column}
        .app.is-on{display:flex}
        .top{
            position:sticky;top:0;z-index:40;
            display:flex;align-items:center;gap:14px;
            padding:12px 16px;background:linear-gradient(180deg,#0b1a3a,#0a1736);
            border-bottom:1px solid rgba(197,160,89,.35);color:#fff;
        }
        .top img{width:42px;height:42px;border-radius:12px;background:#fff;object-fit:contain;padding:4px}
        .top .brand{flex:1;min-width:0}
        .top .brand b{display:block;font-family:'Cinzel',serif;font-size:15px;letter-spacing:.08em}
        .top .brand span{font-size:11px;color:rgba(255,255,255,.7);letter-spacing:.04em}
        .top-actions{display:flex;gap:8px}
        .icon-btn{
            width:42px;height:42px;border-radius:12px;border:1px solid rgba(197,160,89,.35);
            background:rgba(255,255,255,.06);color:var(--gold-light);cursor:pointer;
            display:grid;place-items:center;font-size:18px;
        }
        .icon-btn:hover{background:rgba(197,160,89,.16)}
        .icon-btn[hidden]{display:none!important}

        .kpis{
            display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;
            padding:14px 16px 6px;background:linear-gradient(180deg,rgba(10,23,54,.04),transparent);
        }
        @media(max-width:900px){.kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
        .kpi{
            background:var(--white);border:1px solid rgba(197,160,89,.18);border-radius:14px;
            padding:14px 14px 12px;box-shadow:0 8px 24px rgba(10,23,54,.05);
        }
        .kpi .l{display:block;font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin-bottom:6px}
        .kpi .n{font-family:'Cormorant Garamond',serif;font-size:28px;line-height:1;color:var(--navy-mid)}
        .kpi .n small{font-size:14px;color:var(--muted)}

        .menu-veil{
            position:fixed;inset:0;z-index:50;background:rgba(6,15,36,.45);backdrop-filter:blur(4px);
            opacity:0;visibility:hidden;pointer-events:none;transition:opacity .25s,visibility .25s;
        }
        .menu-veil.is-on{opacity:1;visibility:visible;pointer-events:auto}
        .menu-panel{
            position:fixed;top:0;right:0;z-index:60;width:min(340px,88vw);height:100%;
            background:linear-gradient(180deg,#0b1a3a,#0a1736 40%,#071228);
            border-left:1px solid rgba(197,160,89,.35);color:#fff;
            transform:translateX(104%);transition:transform .28s ease;
            padding:18px 16px 28px;display:flex;flex-direction:column;gap:8px;
            box-shadow:-20px 0 60px rgba(0,0,0,.35);
        }
        .menu-panel.is-on{transform:translateX(0)}
        .menu-panel h2{
            font-family:'Cinzel',serif;font-size:16px;letter-spacing:.12em;margin:8px 4px 14px;
            color:var(--gold-light);
        }
        .menu-panel a,.menu-panel button.menu-link{
            display:flex;align-items:center;gap:12px;width:100%;text-align:left;
            padding:13px 14px;border-radius:12px;border:1px solid rgba(197,160,89,.18);
            background:rgba(255,255,255,.04);color:#fff;font-size:13px;font-weight:600;
            letter-spacing:.04em;text-transform:uppercase;cursor:pointer;
        }
        .menu-panel a:hover,.menu-panel button.menu-link:hover{
            background:rgba(197,160,89,.16);border-color:rgba(197,160,89,.4);
        }
        .menu-panel .mi{
            width:28px;height:28px;border-radius:8px;display:grid;place-items:center;
            background:rgba(197,160,89,.12);color:var(--gold-light);font-size:14px;
        }
        .menu-close{
            align-self:flex-end;width:38px;height:38px;border-radius:10px;cursor:pointer;
            border:1px solid rgba(197,160,89,.35);background:transparent;color:var(--gold-light);font-size:18px;
        }

        .main{padding:10px 16px 40px;flex:1}
        .sec-title{
            font-family:'Cormorant Garamond',serif;font-size:28px;margin:10px 0 14px;color:var(--navy);
        }
        .rooms{
            display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:14px;
        }
        .room{
            background:var(--white);border:1px solid rgba(197,160,89,.16);border-radius:16px;overflow:hidden;
            box-shadow:0 10px 28px rgba(10,23,54,.06);display:flex;flex-direction:column;
        }
        .room-photo{aspect-ratio:4/3;background:#e5e7eb;position:relative;overflow:hidden}
        .room-photo img{width:100%;height:100%;object-fit:cover;display:block}
        .room-badge{
            position:absolute;top:10px;left:10px;background:rgba(10,23,54,.82);color:var(--gold-light);
            font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
            padding:6px 9px;border-radius:999px;
        }
        .room-body{padding:14px 14px 16px;display:flex;flex-direction:column;gap:8px;flex:1}
        .room-body h3{font-family:'Cormorant Garamond',serif;font-size:22px;color:var(--navy)}
        .room-body p{font-size:13px;color:var(--muted);line-height:1.45;flex:1}
        .room-price{font-weight:700;color:var(--navy-mid);font-size:14px}
        .room-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:6px}
        .room-actions button{
            border-radius:10px;padding:10px 8px;font-size:12px;font-weight:700;letter-spacing:.04em;
            text-transform:uppercase;cursor:pointer;border:1px solid rgba(197,160,89,.3);
        }
        .btn-voir{background:#fff;color:var(--navy)}
        .btn-resa{background:linear-gradient(135deg,var(--gold-light),var(--gold));color:#1a1304;border-color:transparent}

        /* Panneau connexion transparent au-dessus de l’image */
        .gate{
            display:none;min-height:100vh;place-items:center;padding:24px;color:#fff;
            background:transparent;
        }
        .gate.is-on{
            display:grid;position:fixed;inset:0;z-index:1100;
            background:rgba(6,15,36,.1);cursor:pointer;
        }
        .gate-card{
            width:min(420px,100%);cursor:default;
            background:rgba(255,255,255,.42);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);
            border-radius:22px;padding:28px 24px;
            border:1px solid rgba(197,160,89,.35);box-shadow:0 24px 60px rgba(0,0,0,.28);position:relative;
        }
        .gate-card img{width:72px;height:72px;object-fit:contain;display:block;margin:0 auto 12px}
        .gate-card h1{text-align:center;font-family:'Cinzel',serif;font-size:22px;letter-spacing:.08em;margin-bottom:6px;color:var(--navy)}
        .gate-card .hint{text-align:center;color:var(--muted);font-size:13px;margin-bottom:18px}
        .gate-card label{display:block;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--gold);margin:0 0 6px}
        .gate-card input{
            width:100%;padding:12px 14px;border-radius:12px;border:1px solid rgba(197,160,89,.28);
            margin-bottom:12px;background:rgba(255,255,255,.7);color:var(--text);
        }
        .gate-card button[type=submit]{
            width:100%;margin-top:6px;padding:13px;border:0;border-radius:12px;cursor:pointer;
            background:linear-gradient(135deg,var(--gold-light),var(--gold));color:#1a1304;font-weight:700;
            letter-spacing:.06em;text-transform:uppercase;
        }
        .gate-error{background:#fde8e8;color:#9f1239;padding:10px 12px;border-radius:10px;font-size:13px;margin-bottom:12px}
        .gate-install{
            display:block;width:100%;margin-top:10px;padding:11px;border-radius:12px;cursor:pointer;
            border:1px solid rgba(197,160,89,.35);background:transparent;color:var(--navy);
            font-weight:700;letter-spacing:.06em;text-transform:uppercase;font-size:12px;
        }
        .gate-install[hidden]{display:none!important}

        /* Modal */
        .modal{
            position:fixed;inset:0;z-index:80;display:none;place-items:center;padding:18px;
            background:rgba(6,15,36,.62);backdrop-filter:blur(6px);
        }
        .modal.is-on{display:grid}
        .modal-card{
            width:min(560px,100%);max-height:min(86vh,720px);overflow:auto;background:#fff;
            border-radius:18px;border:1px solid rgba(197,160,89,.25);
        }
        .modal-card img{width:100%;height:220px;object-fit:cover;display:block;background:#e5e7eb}
        .modal-body{padding:18px}
        .modal-body h2{font-family:'Cormorant Garamond',serif;font-size:28px;margin-bottom:6px}
        .modal-body p{color:var(--muted);line-height:1.55;margin-bottom:14px}
        .modal-close{
            float:right;width:36px;height:36px;border-radius:10px;border:1px solid rgba(197,160,89,.3);
            background:#fff;cursor:pointer;margin:12px;
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/aj-upper.css') }}?v={{ filemtime(public_path('css/aj-upper.css')) }}">
</head>
<body>
@include('partials.staff-welcome')
@php
    $authed = (bool) session('space_admin');
    $fromLogout = request()->query('logout') === '1';
    $loginError = session('login_error') && session('login_space') === 'admin';
    $forceLogin = $fromLogout || $loginError;
    $openVideoPath = public_path('videos/direction-open.mp4');
    $hasOpenVideo = is_file($openVideoPath);
    $label = session('space_admin_nom') ?: session('space_admin_login') ?: 'Direction';
    $profil = session('space_admin_profil') ?: 'Direction';
@endphp

@unless($authed)
<div class="open{{ $forceLogin ? ' is-login' : '' }}" id="ajOpen" aria-live="polite">
    <div class="open-media" aria-hidden="true">
        @if($hasOpenVideo)
            <video id="ajOpenVideo" autoplay muted playsinline preload="auto" poster="{{ asset('images/hotel-hero.png') }}">
                <source src="{{ asset('videos/direction-open.mp4') }}" type="video/mp4">
            </video>
            <img id="ajOpenStill" src="{{ asset('images/hotel-hero.png') }}" alt="" hidden>
        @else
            <img id="ajOpenStill" src="{{ asset('images/hotel-hero.png') }}" alt="">
        @endif
    </div>
    <div class="open-veil"></div>
    <div class="open-spacer" aria-hidden="true"></div>
    <div class="open-content">
        <img class="open-logo" src="{{ asset('images/logo.png') }}" alt="Al Jazeera Hotel">
        <div class="open-brand">Al Jazeera Hotel</div>
        <p class="open-welcome">Bienvenue. Nous sommes heureux de vous accueillir — prenez un instant, puis ouvrez votre accès.</p>
    </div>
    <div class="open-foot">
        <button type="button" class="open-install" id="ajPwaInstall" hidden>Installer l'application</button>
        <div class="open-credit">Créé par A2S — 2026. Tous droits réservés.</div>
    </div>
</div>

<div class="gate{{ $forceLogin ? ' is-on' : '' }}" id="ajGate" @unless($forceLogin) aria-hidden="true" @endunless>
    <form class="gate-card" id="ajGateCard" method="POST" action="{{ route('space.login', 'admin') }}" autocomplete="off" data-lpignore="true" data-1p-ignore>
        @csrf
        <input type="hidden" name="app_redirect" value="/admin">
        <img src="{{ asset('images/logo.png') }}" alt="Logo">
        <h1>Direction</h1>
        <p style="margin:0 0 12px;color:#5b6472;font-size:13px;line-height:1.45">{{ \App\Support\StaffWelcome::loginHint('direction') }}</p>
        @if($loginError)
            <div class="gate-error">{{ session('login_error') }}</div>
        @endif
        <label for="aj_dir_login">Identifiant</label>
        <input id="aj_dir_login" name="login" type="text" required value="" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" data-lpignore="true" data-1p-ignore @if($forceLogin) autofocus @endif>
        <label for="aj_dir_password">Mot de passe</label>
        <input id="aj_dir_password" name="password" type="password" required value="" autocomplete="new-password" data-lpignore="true" data-1p-ignore>
        <button type="submit">Entrer</button>
    </form>
</div>
@endunless

@if($authed)
<div class="app is-on" id="ajApp">
    <header class="top">
        <button type="button" class="icon-btn" id="ajMenuBtn" title="Menu" aria-label="Ouvrir les sections" aria-expanded="false">☰</button>
        <img src="{{ asset('images/logo.png') }}" alt="Logo hôtel">
        <div class="brand">
            <b>Al Jazeera Hotel</b>
            <span>{{ $label }} · {{ $profil }}</span>
        </div>
        <div class="top-actions">
            <button type="button" class="icon-btn" id="ajPwaInstall" title="Installer l'application" hidden>⬇</button>
            <form method="POST" action="{{ route('space.logout', 'admin') }}" style="margin:0">
                @csrf
                <input type="hidden" name="app_redirect" value="/app/direction">
                <button type="submit" class="icon-btn" title="Se déconnecter" aria-label="Se déconnecter">⏻</button>
            </form>
        </div>
    </header>

    <div class="menu-veil" id="ajMenuVeil" hidden></div>
    <aside class="menu-panel" id="ajMenuPanel" aria-hidden="true">
        <button type="button" class="menu-close" id="ajMenuClose" aria-label="Fermer le menu">&times;</button>
        <h2>Sections</h2>
        <button type="button" class="menu-link" data-stay="rooms"><span class="mi">⌂</span> Chambres</button>
        <a href="{{ url('/admin?go=ch-reservations') }}"><span class="mi">R</span> C-Réser</a>
        <a href="{{ url('/admin?go=ch-occupees') }}"><span class="mi">O</span> Chambres occupées</a>
        <a href="{{ url('/admin?go=adm-balance-paiement') }}"><span class="mi">€</span> Paiements</a>
        <a href="{{ url('/admin?go=pers-fiche') }}"><span class="mi">P</span> Personnel</a>
        <a href="{{ url('/admin?go=fiche') }}"><span class="mi">A</span> Achats</a>
        <a href="{{ url('/admin?go=stock-mouvement') }}"><span class="mi">S</span> Stock</a>
        <a href="{{ url('/admin?go=fact-clt') }}"><span class="mi">F</span> Factures</a>
        <a href="{{ url('/admin?go=dashboard') }}"><span class="mi">◆</span> Pilotage / KPI</a>
    </aside>

    <section class="kpis" id="ajKpis" aria-label="Indicateurs">
        <div class="kpi"><span class="l">Total chambres</span><div class="n" id="kRooms">—</div></div>
        <div class="kpi"><span class="l">Occupées</span><div class="n" id="kOcc">—</div></div>
        <div class="kpi"><span class="l">Montant total</span><div class="n" id="kTotal">—</div></div>
        <div class="kpi"><span class="l">Payé / Solde</span><div class="n" id="kPay"><small>—</small></div></div>
    </section>

    <main class="main">
        <h2 class="sec-title">Chambres</h2>
        <div class="rooms" id="ajRooms"></div>
    </main>
</div>

<div class="modal" id="ajModal" aria-hidden="true">
    <div class="modal-card" role="dialog" aria-modal="true">
        <button type="button" class="modal-close" id="ajModalClose" aria-label="Fermer">&times;</button>
        <div id="ajModalBody"></div>
    </div>
</div>

<script>window.AJ_HOTEL_DEFAULTS=@json(config('hotel_rooms'));window.AJ_SERVER_CATALOG=@json(\App\Support\HotelState::publicCatalog());</script>
<script src="{{ asset('js/hotel-content.js') }}?v={{ filemtime(public_path('js/hotel-content.js')) }}"></script>
<script>
(function(){
    const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
    const roomsEl=document.getElementById('ajRooms');
    const modal=document.getElementById('ajModal');
    const modalBody=document.getElementById('ajModalBody');
    const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money=n=> (window.ajMoneyDH?ajMoneyDH(n||0):((Number(n)||0).toFixed(2)+' DH'));

    function catalog(){
        return (window.AJ_HOTEL&&window.AJ_HOTEL.getCatalog)?window.AJ_HOTEL.getCatalog():[];
    }

    function renderRooms(){
        const list=catalog().slice().sort((a,b)=>String(a.num).localeCompare(String(b.num),undefined,{numeric:true}));
        roomsEl.innerHTML=list.map(r=>{
            const img=r.img||'/images/rooms/default.svg';
            return `<article class="room" data-num="${esc(r.num)}">
                <div class="room-photo">
                    <span class="room-badge">N° ${esc(r.num)}</span>
                    <img src="${esc(img)}" alt="${esc(r.title||('Chambre '+r.num))}" loading="lazy">
                </div>
                <div class="room-body">
                    <h3>${esc(r.title||('Chambre '+r.num))}</h3>
                    <p>${esc(r.desc||r.longDesc||'Chambre Al Jazeera Hotel')}</p>
                    <div class="room-price">${money(r.price)} <small>/ nuit</small></div>
                    <div class="room-actions">
                        <button type="button" class="btn-voir" data-voir="${esc(r.num)}">Voir</button>
                        <button type="button" class="btn-resa" data-resa="${esc(r.num)}">Réserver</button>
                    </div>
                </div>
            </article>`;
        }).join('')||'<p style="color:#6b7280">Aucune chambre dans le catalogue.</p>';
    }

    function openVoir(num){
        const r=catalog().find(x=>String(x.num)===String(num));
        if(!r)return;
        const img=r.img||'/images/rooms/default.svg';
        modalBody.innerHTML=`
            <img src="${esc(img)}" alt="">
            <div class="modal-body">
                <h2>${esc(r.title||('Chambre '+r.num))}</h2>
                <div class="room-price" style="margin-bottom:10px">${money(r.price)} / nuit · N° ${esc(r.num)}</div>
                <p>${esc(r.longDesc||r.desc||'')}</p>
                <div class="room-actions">
                    <button type="button" class="btn-voir" id="ajCloseVoir">Fermer</button>
                    <button type="button" class="btn-resa" data-resa="${esc(r.num)}">Réserver</button>
                </div>
            </div>`;
        modal.classList.add('is-on');
        modal.setAttribute('aria-hidden','false');
        document.getElementById('ajCloseVoir')?.addEventListener('click',closeModal);
    }
    function closeModal(){
        modal.classList.remove('is-on');
        modal.setAttribute('aria-hidden','true');
        modalBody.innerHTML='';
    }
    function goResa(num){
        location.href='/admin?go=ch-reservations&room='+encodeURIComponent(num);
    }

    roomsEl.addEventListener('click',e=>{
        const v=e.target.closest('[data-voir]');
        const r=e.target.closest('[data-resa]');
        if(v){openVoir(v.getAttribute('data-voir'));return;}
        if(r){goResa(r.getAttribute('data-resa'));}
    });
    modal.addEventListener('click',e=>{ if(e.target===modal)closeModal(); });
    document.getElementById('ajModalClose')?.addEventListener('click',closeModal);
    modal.addEventListener('click',e=>{
        const r=e.target.closest('[data-resa]');
        if(r)goResa(r.getAttribute('data-resa'));
    });

    async function loadKpis(){
        try{
            const res=await fetch('/admin/api/reservations',{headers:{'Accept':'application/json','X-CSRF-TOKEN':csrf},credentials:'same-origin'});
            if(!res.ok)throw new Error('resa');
            const data=await res.json();
            const map=data.resas&&typeof data.resas==='object'?data.resas:{};
            const rooms=catalog();
            const occ=Object.values(map).filter(x=>x&&x.active&&String(x.statut||'')==='occupee');
            let total=0,paye=0;
            occ.forEach(x=>{
                total+=Number(x.ttc||x.mnt||0)||0;
                paye+=Number(x.paye||0)||0;
            });
            document.getElementById('kRooms').textContent=String(rooms.length);
            document.getElementById('kOcc').textContent=String(occ.length);
            document.getElementById('kTotal').textContent=money(total);
            document.getElementById('kPay').innerHTML=money(paye)+' <small>/ '+money(Math.max(0,total-paye))+' dû</small>';
        }catch(e){
            document.getElementById('kRooms').textContent=String(catalog().length);
        }
    }

    renderRooms();
    loadKpis();
})();
</script>
@endif

<script>
(function(){
    const open=document.getElementById('ajOpen');
    const gate=document.getElementById('ajGate');
    const card=document.getElementById('ajGateCard');
    const login=document.getElementById('aj_dir_login');
    const pass=document.getElementById('aj_dir_password');
    const vid=document.getElementById('ajOpenVideo');
    const still=document.getElementById('ajOpenStill');
    const fromLogout=new URLSearchParams(location.search).get('logout')==='1';

    function wipeCreds(){
        if(login){login.value='';login.setAttribute('value','');}
        if(pass){pass.value='';pass.setAttribute('value','');}
    }

    let loginHideTimer=null;
    function clearLoginHideTimer(){
        if(loginHideTimer){window.clearTimeout(loginHideTimer);loginHideTimer=null;}
    }
    function armLoginHideTimer(){
        clearLoginHideTimer();
        loginHideTimer=window.setTimeout(function(){
            if(gate&&gate.classList.contains('is-on'))hideLogin();
        },3000);
    }

    function showLogin(){
        if(open){
            open.classList.add('is-login');
            open.classList.remove('is-done','is-gone');
        }
        if(gate){
            gate.classList.add('is-on');
            gate.setAttribute('aria-hidden','false');
            gate.style.display='grid';
        }
        wipeCreds();
        window.setTimeout(wipeCreds,50);
        window.setTimeout(wipeCreds,300);
        window.setTimeout(wipeCreds,900);
        window.setTimeout(function(){try{login&&login.focus();}catch(e){}},200);
        armLoginHideTimer();
    }

    function hideLogin(){
        clearLoginHideTimer();
        if(open)open.classList.remove('is-login');
        if(gate){
            gate.classList.remove('is-on');
            gate.setAttribute('aria-hidden','true');
            gate.style.display='';
        }
        wipeCreds();
    }

    if(vid){
        const fallback=function(){
            vid.hidden=true;
            if(still)still.hidden=false;
        };
        vid.addEventListener('error',fallback);
        vid.querySelector('source')?.addEventListener('error',fallback);
        const p=vid.play();
        if(p&&typeof p.then==='function')p.catch(fallback);
        vid.addEventListener('ended',function(){try{vid.currentTime=0;vid.play();}catch(e){}});
    }

    wipeCreds();
    if(gate&&gate.classList.contains('is-on')){
        window.setTimeout(wipeCreds,50);
        window.setTimeout(wipeCreds,300);
        window.setTimeout(wipeCreds,900);
        armLoginHideTimer();
    }

    /* Tap n’importe où → login ; retap hors carte → masque ; 3 s d’inactivité → masque */
    open?.addEventListener('click',function(e){
        if(e.target.closest('#ajPwaInstall'))return;
        showLogin();
    });
    gate?.addEventListener('click',function(e){
        if(e.target.closest('.gate-card'))return;
        hideLogin();
    });
    card?.addEventListener('click',function(e){e.stopPropagation();});
    card?.addEventListener('input',armLoginHideTimer);
    card?.addEventListener('keydown',armLoginHideTimer);
    card?.addEventListener('pointerdown',armLoginHideTimer);

    if(fromLogout){
        if(history.replaceState)history.replaceState({},'',location.pathname);
    }

    window.addEventListener('pageshow',function(e){
        if(e.persisted&&gate&&gate.classList.contains('is-on'))wipeCreds();
    });

    const menuBtn=document.getElementById('ajMenuBtn');
    const menuPanel=document.getElementById('ajMenuPanel');
    const menuVeil=document.getElementById('ajMenuVeil');
    function setMenu(openMenu){
        if(!menuPanel)return;
        menuPanel.classList.toggle('is-on',openMenu);
        menuPanel.setAttribute('aria-hidden',openMenu?'false':'true');
        if(menuVeil){
            menuVeil.hidden=!openMenu;
            menuVeil.classList.toggle('is-on',openMenu);
        }
        if(menuBtn)menuBtn.setAttribute('aria-expanded',openMenu?'true':'false');
    }
    menuBtn?.addEventListener('click',()=>setMenu(!(menuPanel&&menuPanel.classList.contains('is-on'))));
    document.getElementById('ajMenuClose')?.addEventListener('click',()=>setMenu(false));
    menuVeil?.addEventListener('click',()=>setMenu(false));
    document.querySelector('[data-stay="rooms"]')?.addEventListener('click',()=>{
        setMenu(false);
        document.getElementById('ajRooms')?.scrollIntoView({behavior:'smooth',block:'start'});
    });
})();
</script>
<script src="{{ asset('js/aj-upper.js') }}?v={{ filemtime(public_path('js/aj-upper.js')) }}"></script>
</body>
</html>

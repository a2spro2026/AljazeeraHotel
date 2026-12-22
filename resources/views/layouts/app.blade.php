<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Al Jazeera Hotel') — Al Jazeera Hotel</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#0a1736">
    @if(request()->is('facturation', 'commercial'))
        {{-- L'app Direction ne doit jamais être proposée aux visiteurs du site public. --}}
        <link rel="manifest" href="{{ asset('site.webmanifest') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="AJ Direction">
        <script src="{{ asset('js/aj-pwa.js') }}" data-sw="{{ asset('sw.js') }}" defer></script>
    @endif
    <script src="{{ asset('js/aj-dates.js') }}"></script>
    <script src="{{ asset('js/aj-money.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,500;1,600&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root{
            --navy:#0a1736;
            --navy-deep:#060f24;
            --navy-mid:#0f2a5c;
            --gold:#c5a059;
            --gold-light:#d4b06a;
            --cream:#f5f1e6;
            --text-muted:#6b7280;
            --text-dark:#1a2332;
            --surface:#f7f5f0;
            --white:#ffffff;
            --content-max:100%;
        }
        *{margin:0;padding:0;box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{
            font-family:'Montserrat',sans-serif;
            background:var(--surface);
            color:var(--text-dark);
            line-height:1.6;
            text-transform:uppercase;
        }
        input[type="password"]{text-transform:none}
        body.page-home{background:var(--white)}
        a{text-decoration:none;color:inherit}
        .serif{font-family:'Cormorant Garamond',serif}

        /* ---- Accès admin discret (sans navbar) ---- */
        .admin-fab{
            position:fixed;top:18px;right:18px;z-index:80;
            width:44px;height:44px;border-radius:50%;
            border:1px solid rgba(197,160,89,.45);
            background:rgba(10,23,54,.88);color:var(--gold);
            cursor:pointer;display:flex;align-items:center;justify-content:center;
            font-size:17px;backdrop-filter:blur(8px);
            box-shadow:0 4px 20px rgba(10,23,54,.28),0 0 0 1px rgba(197,160,89,.12);
            transition:transform .2s,box-shadow .2s,border-color .2s,background .2s;
        }
        .admin-fab:hover,.admin-fab.is-open{
            transform:translateY(-1px);
            border-color:var(--gold-light);
            background:rgba(10,23,54,.96);
            box-shadow:0 8px 28px rgba(197,160,89,.35),0 0 24px rgba(212,176,106,.25);
        }
        .mega-veil{
            position:fixed;inset:0;z-index:85;
            background:rgba(6,15,36,.55);
            backdrop-filter:blur(6px);
            opacity:0;visibility:hidden;pointer-events:none;
            transition:opacity .3s ease,visibility .3s;
        }
        .mega-veil.open{opacity:1;visibility:visible;pointer-events:auto}
        .mega{
            position:fixed;top:50%;left:50%;z-index:90;
            width:min(560px,94vw);max-height:min(92vh,820px);overflow:auto;
            transform:translate(-50%,-46%) scale(.96);
            background:
                linear-gradient(180deg,rgba(212,176,106,.12),transparent 28%),
                linear-gradient(165deg,#0c1c3d 0%,#081326 52%,#0a1736 100%);
            border:1px solid rgba(197,160,89,.38);
            border-radius:24px;padding:26px 24px 20px;
            box-shadow:0 28px 70px rgba(0,0,0,.46),0 0 0 1px rgba(255,255,255,.04) inset;
            opacity:0;visibility:hidden;pointer-events:none;
            transition:opacity .35s ease,transform .35s cubic-bezier(.34,1.2,.64,1),visibility .35s;
        }
        .mega.open{opacity:1;visibility:visible;pointer-events:auto;transform:translate(-50%,-50%) scale(1)}
        .login-panel{display:flex;flex-direction:column;align-items:stretch;gap:16px;text-align:left}
        .login-head{display:flex;align-items:center;gap:14px;padding-bottom:14px;border-bottom:1px solid rgba(197,160,89,.22)}
        .login-logo{
            width:64px;height:64px;border-radius:16px;object-fit:cover;flex-shrink:0;
            border:1px solid rgba(197,160,89,.45);
            box-shadow:0 8px 20px rgba(0,0,0,.28);
            background:#fff;
        }
        .login-mark{display:flex;flex-direction:column;align-items:flex-start;gap:4px;line-height:1;min-width:0}
        .login-mark .stars{color:var(--gold);letter-spacing:3px;font-size:10px}
        .login-title{
            font-family:'Cinzel',serif;font-weight:700;font-size:clamp(20px,4.4vw,26px);
            letter-spacing:.16em;text-transform:uppercase;color:#fff;
        }
        .login-title span{display:block;margin-top:5px;font-size:.42em;letter-spacing:.38em;color:var(--gold-light)}
        .login-welcome{
            font-family:'Cormorant Garamond',serif;font-size:16px;font-style:italic;
            color:rgba(243,228,168,.9);letter-spacing:.2px;margin:4px 0 0;text-align:left;
        }
        .login-form{width:100%;display:flex;flex-direction:column;gap:12px}
        .login-form label.lbl,.login-form .lbl{
            display:block;text-align:left;font-size:10px;font-weight:700;letter-spacing:1.4px;
            text-transform:uppercase;color:rgba(212,176,106,.92);margin:0 0 6px 2px;
        }
        .login-form .field{
            display:flex;align-items:center;gap:10px;
            border:1px solid rgba(197,160,89,.32);
            border-radius:12px;padding:12px 13px;
            background:rgba(255,255,255,.05);
            transition:border-color .2s,box-shadow .2s,background .2s;
        }
        .login-form .field:focus-within{
            border-color:rgba(212,176,106,.78);
            background:rgba(255,255,255,.09);
            box-shadow:0 0 0 3px rgba(197,160,89,.16);
        }
        .login-form .field .fi{color:var(--gold);opacity:.9;font-size:14px;line-height:1}
        .login-form .field input{
            border:none;outline:none;width:100%;min-width:0;
            font:inherit;font-size:14px;color:#fff;background:transparent;
        }
        .login-form .field input::placeholder{color:rgba(255,255,255,.35)}
        .login-statuts{
            display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;
        }
        .login-statut{
            position:relative;display:flex;align-items:center;gap:10px;
            width:100%;padding:10px 12px;border-radius:12px;cursor:pointer;
            border:1px solid rgba(197,160,89,.22);
            background:rgba(255,255,255,.04);
            color:#fff;text-align:left;font:inherit;
            transition:border-color .18s,box-shadow .18s,background .18s;
        }
        .login-statut:hover{
            border-color:rgba(212,176,106,.55);
            background:rgba(197,160,89,.1);
        }
        .login-statut.is-on{
            border-color:rgba(212,176,106,.9);
            background:linear-gradient(135deg,rgba(197,160,89,.28),rgba(15,42,92,.55));
            box-shadow:0 8px 18px rgba(0,0,0,.22);
        }
        .login-statut .ico{
            width:32px;height:32px;border-radius:9px;flex-shrink:0;
            display:flex;align-items:center;justify-content:center;
            background:rgba(197,160,89,.12);color:var(--gold-light);
            border:1px solid rgba(197,160,89,.22);
        }
        .login-statut .ico svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .login-statut.is-on .ico{background:rgba(212,176,106,.22);color:#f3e4a8;border-color:rgba(212,176,106,.45)}
        .login-statut .meta{display:flex;flex-direction:column;gap:2px;min-width:0}
        .login-statut .meta b{
            font-size:11px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;
            color:#fff;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        .login-statut .meta small{
            font-size:10px;color:rgba(255,255,255,.62);letter-spacing:.2px;text-transform:none;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        .login-statut[data-key="restau"]{grid-column:1 / -1}
        .mega-error{
            width:100%;background:rgba(180,40,40,.18);color:#ffb4b4;
            border:1px solid rgba(240,120,120,.35);padding:9px 11px;border-radius:9px;
            font-size:12px;text-align:center;line-height:1.35;
        }
        .mega-btn{
            width:100%;margin-top:2px;
            background:linear-gradient(135deg,#e0b43a,#c5a059 45%,#d4b06a);
            color:#1a1304;font-weight:700;letter-spacing:1.4px;text-transform:uppercase;font-size:12px;
            padding:13px;border:none;border-radius:12px;cursor:pointer;
            box-shadow:0 8px 22px rgba(197,160,89,.28);
            transition:transform .2s,box-shadow .2s;
        }
        .mega-btn:hover{transform:translateY(-1px);box-shadow:0 12px 28px rgba(197,160,89,.4)}
        .login-credit{
            margin-top:2px;font-size:10px;letter-spacing:.6px;text-transform:uppercase;
            color:rgba(185,191,208,.72);line-height:1.5;text-align:center;
        }
        .login-credit b{color:rgba(212,176,106,.85);font-weight:600}
        @media(max-width:520px){
            .mega{padding:20px 16px 16px;width:min(100%,94vw)}
            .login-head{align-items:flex-start}
            .login-logo{width:56px;height:56px}
            .login-statuts{grid-template-columns:1fr}
            .login-statut[data-key="restau"]{grid-column:auto}
        }

        /* ---------- FOOTER ---------- */
        footer{
            background:var(--navy-deep);border-top:1px solid rgba(197,160,89,.15);
            padding:40px 48px;text-align:center;color:#b9bfd0;font-size:13px;
        }
        footer .gold{color:var(--gold)}
        footer .site-copyright{margin-top:14px;font-size:13px;letter-spacing:.3px;color:#b9bfd0}
        .footer-nav{
            display:flex;flex-wrap:wrap;justify-content:center;gap:10px 22px;
            margin:18px 0 8px;list-style:none;
        }
        .footer-nav a{
            color:#d4b06a;font-size:12px;letter-spacing:1px;text-transform:uppercase;font-weight:600;
            opacity:.9;transition:opacity .2s,color .2s;
        }
        .footer-nav a:hover{opacity:1;color:#fff}
        @media(max-width:860px){footer{padding:32px 20px}}

        .aj-like{
            position:absolute;top:10px;right:10px;z-index:5;
            display:inline-flex;align-items:center;gap:5px;
            min-width:44px;height:34px;padding:0 10px;border-radius:999px;
            border:1px solid rgba(255,255,255,.55);
            background:rgba(10,23,54,.72);color:#fff;cursor:pointer;
            font:700 13px/1 'Montserrat',sans-serif;letter-spacing:.2px;
            box-shadow:0 6px 16px rgba(0,0,0,.22);
            text-transform:none;
        }
        .aj-like:hover{transform:translateY(-1px);background:rgba(10,23,54,.88)}
        .aj-like-ico{font-size:16px;line-height:1;color:#f6e7b8}
        .aj-like.is-on .aj-like-ico{color:#ff4d6d}
        .aj-like-n{font-size:11px;font-weight:700}
        .aj-like-toast{
            position:fixed;left:50%;bottom:22px;z-index:400;
            transform:translate(-50%,12px);opacity:0;pointer-events:none;
            background:#0a1736;color:#fff;padding:10px 16px;border-radius:999px;
            font-size:12px;letter-spacing:.3px;text-transform:none;
            box-shadow:0 10px 28px rgba(10,23,54,.28);transition:opacity .2s,transform .2s;
        }
        .aj-like-toast.is-on{opacity:1;transform:translate(-50%,0)}
        .aj-guest-voice{
            background:linear-gradient(180deg,#fff 0%,#f7f5f0 100%);
            padding:48px 24px 36px;border-top:1px solid rgba(197,160,89,.16);
        }
        .aj-guest-voice-inner{max-width:1280px;margin:0 auto;text-align:center}
        .aj-guest-kicker{
            font-size:11px;letter-spacing:2px;text-transform:uppercase;color:var(--gold);font-weight:700;margin:0 0 8px;
        }
        .aj-guest-voice h2{
            font-family:'Cormorant Garamond',serif;font-size:clamp(26px,3vw,34px);
            color:var(--text-dark);margin:0 0 10px;text-transform:none;
        }
        .aj-guest-lead{color:var(--text-muted);font-size:14px;line-height:1.6;margin:0 auto 22px;max-width:640px;text-transform:none}
        .aj-msg-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;text-align:left}
        .aj-msg-card{
            position:relative;overflow:hidden;isolation:isolate;
            border:1px solid transparent;border-radius:18px;padding:16px 16px 14px;
            display:flex;flex-direction:column;min-height:188px;
            transform:translateY(0) scale(1);
            transition:transform .28s ease,box-shadow .28s ease,filter .28s ease;
            animation:ajMsgIn .55s ease both;
        }
        .aj-msg-card:nth-child(2){animation-delay:.05s}
        .aj-msg-card:nth-child(3){animation-delay:.1s}
        .aj-msg-card:nth-child(4){animation-delay:.15s}
        .aj-msg-card:nth-child(5){animation-delay:.2s}
        .aj-msg-card:nth-child(6){animation-delay:.25s}
        .aj-msg-card:hover{
            transform:translateY(-8px) scale(1.02);
            filter:saturate(1.08);
        }
        .aj-tone-green{
            background:linear-gradient(155deg,#1f9d4a 0%,#34c36a 42%,#8ee3a8 100%);
            color:#08351a;box-shadow:0 12px 28px rgba(31,157,74,.32),0 0 0 1px rgba(255,255,255,.18) inset;
        }
        .aj-tone-red{
            background:linear-gradient(155deg,#d7263d 0%,#ef4d5f 42%,#ff9aa6 100%);
            color:#4a0d16;box-shadow:0 12px 28px rgba(215,38,61,.32),0 0 0 1px rgba(255,255,255,.18) inset;
        }
        .aj-tone-orange{
            background:linear-gradient(155deg,#f07a12 0%,#ff9a2e 42%,#ffd08a 100%);
            color:#4a2704;box-shadow:0 12px 28px rgba(240,122,18,.32),0 0 0 1px rgba(255,255,255,.18) inset;
        }
        .aj-tone-blue{
            background:linear-gradient(155deg,#1f6feb 0%,#3d8bff 42%,#9cc4ff 100%);
            color:#0a2454;box-shadow:0 12px 28px rgba(31,111,235,.32),0 0 0 1px rgba(255,255,255,.18) inset;
        }
        .aj-tone-green:hover{box-shadow:0 18px 36px rgba(31,157,74,.42),0 0 28px rgba(52,195,106,.45)}
        .aj-tone-red:hover{box-shadow:0 18px 36px rgba(215,38,61,.42),0 0 28px rgba(239,77,95,.45)}
        .aj-tone-orange:hover{box-shadow:0 18px 36px rgba(240,122,18,.42),0 0 28px rgba(255,154,46,.45)}
        .aj-tone-blue:hover{box-shadow:0 18px 36px rgba(31,111,235,.42),0 0 28px rgba(61,139,255,.45)}
        .aj-msg-glow,.aj-msg-shine{position:absolute;pointer-events:none;z-index:0}
        .aj-msg-glow{
            width:140px;height:140px;border-radius:50%;top:-48px;right:-36px;
            background:radial-gradient(circle,rgba(255,255,255,.55) 0%,rgba(255,255,255,0) 70%);
            animation:ajMsgPulse 3.2s ease-in-out infinite;
        }
        .aj-msg-shine{
            inset:0;background:linear-gradient(115deg,transparent 28%,rgba(255,255,255,.38) 48%,transparent 66%);
            transform:translateX(-130%);animation:ajMsgShine 4.8s ease-in-out infinite;
        }
        .aj-msg-top,.aj-msg-text,.aj-msg-foot{position:relative;z-index:1}
        .aj-msg-top{display:flex;justify-content:space-between;gap:8px;align-items:center;margin-bottom:10px}
        .aj-msg-ch,.aj-msg-lang{
            display:inline-flex;align-items:center;gap:6px;
            font-size:10px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;
            padding:5px 9px;border-radius:999px;background:rgba(255,255,255,.78);color:#0a1736;
            box-shadow:0 4px 12px rgba(10,23,54,.08);
        }
        .aj-soc-ico{
            width:16px;height:16px;flex:0 0 auto;
            filter:drop-shadow(0 0 4px rgba(255,255,255,.55));
            animation:ajIcoPulse 2.4s ease-out infinite;
        }
        .aj-msg-whatsapp .aj-msg-ch{color:#0f7a3a}
        .aj-msg-instagram .aj-msg-ch{color:#b01862}
        .aj-msg-sms .aj-msg-ch{color:#1558c0}
        .aj-msg-text{
            margin:0 0 14px;color:#102033;font-size:13px;line-height:1.55;text-transform:none;flex:1;
            background:rgba(255,255,255,.62);border-radius:12px;padding:10px 11px;
        }
        .aj-msg-card[dir="rtl"] .aj-msg-text{font-size:15px;line-height:1.7}
        .aj-msg-foot{display:flex;justify-content:space-between;gap:8px;align-items:center}
        .aj-msg-foot b{color:#102033;font-size:12px;text-transform:none}
        .aj-msg-foot span{color:rgba(16,32,51,.72);font-size:11px}
        @keyframes ajMsgIn{from{opacity:0;transform:translateY(14px) scale(.98)}to{opacity:1;transform:none}}
        @keyframes ajMsgShine{0%,42%{transform:translateX(-130%)}72%,100%{transform:translateX(130%)}}
        @keyframes ajMsgPulse{0%,100%{opacity:.55;transform:scale(1)}50%{opacity:1;transform:scale(1.12)}}
        @keyframes ajIcoPulse{0%{filter:drop-shadow(0 0 0 rgba(255,255,255,.2))}50%{filter:drop-shadow(0 0 8px rgba(255,255,255,.85))}100%{filter:drop-shadow(0 0 0 rgba(255,255,255,.2))}}
        @media(prefers-reduced-motion:reduce){
            .aj-msg-card,.aj-msg-glow,.aj-msg-shine,.aj-soc-ico{animation:none;transition:none}
        }
        @media(max-width:1100px){.aj-msg-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:620px){.aj-msg-grid{grid-template-columns:1fr}}
    </style>
    @include('partials.data-center-styles')
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/aj-upper.css') }}?v={{ filemtime(public_path('css/aj-upper.css')) }}">
</head>
<body class="@if(request()->routeIs('home')) page-home @elseif(request()->routeIs('chambres')) page-chambres @endif @if(!empty($habillage['saved'])) hb-on @endif @if(request()->boolean('hb-edit')) hb-edit @endif"@if(!empty($habillage)) style="--hb-image:url('{{ $habillage['image_url'] }}');--hb-color:{{ $habillage['color'] }};--hb-light:{{ $habillage['light_ratio'] }};--hb-veil:{{ $habillage['veil_css'] }};--hb-title:{{ $habillage['title_color'] }};"@endif>
@include('partials.staff-welcome')

    <button type="button" class="admin-fab" id="adminToggle" title="Connexion" aria-label="Connexion" aria-expanded="false" aria-controls="adminMega">&#128100;</button>
    <div class="mega-veil" id="adminVeil" hidden></div>
    @php
        $loginSpaces = [
            'direction' => ['label' => 'Direction', 'hint' => 'Pilotage hôtel', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V9l8-5 8 5v10"/><path d="M9 19v-6h6v6"/></svg>'],
            'administration' => ['label' => 'Administration', 'hint' => 'Bureau & gestion', 'space' => 'administration', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>'],
            'reception' => ['label' => 'Réception', 'hint' => 'Accueil clients', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16"/><path d="M6 19V9l6-4 6 4v10"/><path d="M10 19v-4h4v4"/></svg>'],
            'commercial' => ['label' => 'S. Commercial', 'hint' => 'Ventes & résas', 'space' => 'commercial', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16v12H4z"/><path d="M8 7V5h8v2"/><path d="M8 12h8"/></svg>'],
            'housekeeping' => ['label' => 'House Keeping', 'hint' => 'Étages & ménage', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h16"/><path d="M7 20V9l5-4 5 4v11"/><path d="M10 13h4"/></svg>'],
            'technique' => ['label' => 'S. Technique', 'hint' => 'Maintenance', 'space' => 'commercial', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.7 6.3a4 4 0 01-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 015.4-5.4z"/></svg>'],
            'restau' => ['label' => 'Restau', 'hint' => 'Carte & recettes', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3v8a4 4 0 008 0V3"/><path d="M8 11v10"/><path d="M16 3v18"/><path d="M16 8h4"/></svg>'],
        ];
        $loginErrorSpace = session('login_space');
        $loginSelected = collect($loginSpaces)->search(fn ($s) => $s['space'] === $loginErrorSpace) ?: 'direction';
        $loginAction = route('space.login', $loginSpaces[$loginSelected]['space'] ?? 'admin');
    @endphp
    <div class="mega" id="adminMega" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
        <div class="login-panel">
            <div class="login-head">
                <img class="login-logo" src="{{ asset('apple-touch-icon.png') }}" alt="Al Jazeera Hotel" width="64" height="64">
                <div class="login-mark">
                    <div class="stars">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <h2 class="login-title" id="loginTitle">Al Jazeera<span>Hotel</span></h2>
                    <p class="login-welcome" id="loginWelcome">{{ \App\Support\StaffWelcome::loginHint($loginSelected) }}</p>
                </div>
            </div>
            <form class="login-form js-nomem-login" id="spaceLoginForm" method="POST" action="{{ $loginAction }}" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">
                @csrf
                <input type="hidden" name="login" value="">
                <input type="hidden" name="password" value="">
                <input type="hidden" id="login_statut" name="statut_ui" value="{{ $loginSelected }}">
                @if(session('login_error'))
                    <p class="mega-error">{{ session('login_error') }}</p>
                @endif
                <div>
                    <span class="lbl">Statut</span>
                    <div class="login-statuts" role="radiogroup" aria-label="Choisir un statut">
                        @foreach($loginSpaces as $key => $space)
                            <button type="button"
                                class="login-statut{{ $loginSelected === $key ? ' is-on' : '' }}"
                                data-key="{{ $key }}"
                                data-space="{{ $space['space'] }}"
                                role="radio"
                                aria-checked="{{ $loginSelected === $key ? 'true' : 'false' }}">
                                <span class="ico" aria-hidden="true">{!! $space['icon'] !!}</span>
                                <span class="meta">
                                    <b>{{ $space['label'] }}</b>
                                    <small>{{ $space['hint'] }}</small>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="lbl" for="login_user">Login</label>
                    <label class="field">
                        <span class="fi" aria-hidden="true">&#128100;</span>
                        <input id="login_user" type="text" class="js-nomem-user" value="" placeholder="Identifiant" autocomplete="off" autocapitalize="off" spellcheck="false" readonly data-lpignore="true" data-1p-ignore required>
                    </label>
                </div>
                <div>
                    <label class="lbl" for="login_pass">Mot de passe</label>
                    <label class="field">
                        <span class="fi" aria-hidden="true">&#128274;</span>
                        <input id="login_pass" type="password" class="js-nomem-pass" value="" placeholder="Mot de passe" autocomplete="new-password" readonly data-lpignore="true" data-1p-ignore required>
                    </label>
                </div>
                <button type="submit" class="mega-btn">Se connecter</button>
            </form>
            <p class="login-credit">créé par <b>A2SPRO2026</b> — tous droits réservés</p>
        </div>
    </div>
    <script>
    (function(){
        const form=document.getElementById('spaceLoginForm');
        const statut=document.getElementById('login_statut');
        const chips=[...document.querySelectorAll('.login-statut')];
        const routes={
            @foreach($loginSpaces as $key => $space)
            {{ $key }}:@json(route('space.login', $space['space'])),
            @endforeach
        };
        const syncAction=()=>{
            if(!form||!statut)return;
            form.action=routes[statut.value]||routes.direction;
        };
        @php
            $loginWelcomeHints = [
                'direction' => \App\Support\StaffWelcome::loginHint('direction'),
                'administration' => \App\Support\StaffWelcome::loginHint('administration'),
                'reception' => \App\Support\StaffWelcome::loginHint('reception'),
                'commercial' => \App\Support\StaffWelcome::loginHint('commercial'),
                'housekeeping' => \App\Support\StaffWelcome::loginHint('housekeeping'),
                'technique' => \App\Support\StaffWelcome::loginHint('technique'),
                'restau' => \App\Support\StaffWelcome::loginHint('restau'),
            ];
        @endphp
        const welcomeHints=@json($loginWelcomeHints);
        const welcomeEl=document.getElementById('loginWelcome');
        const selectStatut=key=>{
            if(!routes[key])return;
            if(statut)statut.value=key;
            chips.forEach(btn=>{
                const on=btn.dataset.key===key;
                btn.classList.toggle('is-on',on);
                btn.setAttribute('aria-checked',on?'true':'false');
            });
            if(welcomeEl&&welcomeHints[key])welcomeEl.textContent=welcomeHints[key];
            syncAction();
        };
        chips.forEach(btn=>btn.addEventListener('click',()=>selectStatut(btn.dataset.key)));
        syncAction();
        const wipe=all=>{
            if(!form)return;
            form.querySelectorAll('input:not([name="_token"]):not([type="hidden"])').forEach(i=>{
                if(!all&&i.dataset.touched)return;
                i.value='';
                i.setAttribute('readonly','');
                delete i.dataset.touched;
            });
        };
        let submitting=false;
        if(form){
            const u=form.querySelector('.js-nomem-user'),p=form.querySelector('.js-nomem-pass');
            [u,p].forEach(i=>{
                if(!i)return;
                const unlock=()=>{i.removeAttribute('readonly');i.dataset.touched='1';};
                ['pointerdown','touchstart','focus'].forEach(ev=>i.addEventListener(ev,unlock,{passive:true}));
            });
            form.addEventListener('submit',e=>{
                syncAction();
                if(submitting)return;
                if(!u.value.trim()||!p.value){e.preventDefault();const t=u.value.trim()?p:u;t.removeAttribute('readonly');t.focus();return;}
                form.querySelector('input[name="login"]').value=u.value.trim();
                form.querySelector('input[name="password"]').value=p.value;
                submitting=true;
                // Ne pas vider les champs visibles avant l'envoi (évite soumission vide / CSRF bizarre).
            });
        }
        wipe(true);
        window.addEventListener('pageshow',()=>{if(!submitting)wipe(true);});
        window.addEventListener('load',()=>[0,300,1000,2500].forEach(ms=>setTimeout(()=>{if(!submitting)wipe(false);},ms)));
    })();
    </script>

    @yield('content')

    @include('partials.guest-appreciate')

    <footer>
        <p class="serif" style="font-size:22px;color:#fff;margin-bottom:8px">Al Jazeera Hotel</p>
        <p>Luxe, confort et élégance au cœur de la ville.</p>
        <ul class="footer-nav">
            <li><a href="{{ url('/') }}">Accueil</a></li>
            <li><a href="{{ url('/chambres') }}">Chambres</a></li>
            <li><a href="{{ request()->routeIs('home') || request()->routeIs('services') ? '#carte-restau' : url('/#carte-restau') }}" @if(request()->routeIs('home') || request()->routeIs('services')) data-open-carte @endif>Restaurant</a></li>
            <li><a href="{{ url('/services') }}">Services</a></li>
            <li><a href="{{ url('/galerie') }}">Galerie</a></li>
            <li><a href="{{ url('/apropos') }}">À propos</a></li>
            <li><a href="{{ url('/contact') }}">Contact</a></li>
        </ul>
        @include('partials.copyright')
    </footer>

    <script>
        const adminToggle=document.getElementById('adminToggle');
        const adminMega=document.getElementById('adminMega');
        const adminVeil=document.getElementById('adminVeil');
        function setLoginOpen(open){
            if(!adminMega)return;
            adminMega.classList.toggle('open',open);
            adminToggle?.classList.toggle('is-open',open);
            adminToggle?.setAttribute('aria-expanded',open?'true':'false');
            if(adminVeil){
                adminVeil.classList.toggle('open',open);
                adminVeil.hidden=!open;
            }
            if(open){
                const first=adminMega.querySelector('.login-statut.is-on, .js-nomem-user');
                setTimeout(()=>first?.focus(),50);
            }
        }
        if(adminToggle&&adminMega){
            if(adminMega.classList.contains('open'))setLoginOpen(true);
            adminToggle.addEventListener('click',(e)=>{
                e.preventDefault();
                e.stopPropagation();
                setLoginOpen(!adminMega.classList.contains('open'));
            });
            adminVeil?.addEventListener('click',()=>setLoginOpen(false));
            document.addEventListener('click',(e)=>{
                if(!adminMega.classList.contains('open'))return;
                if(!adminMega.contains(e.target)&&!adminToggle.contains(e.target))setLoginOpen(false);
            });
            document.addEventListener('keydown',(e)=>{
                if(e.key==='Escape')setLoginOpen(false);
            });
        }
    </script>
    @stack('scripts')
    <script src="{{ asset('js/aj-upper.js') }}?v={{ filemtime(public_path('js/aj-upper.js')) }}"></script>
</body>
</html>

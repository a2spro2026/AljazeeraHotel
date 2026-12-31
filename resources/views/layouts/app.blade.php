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
        input[type="password"],#login_pass{text-transform:none}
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

    <a class="admin-fab" id="adminToggle" href="{{ route('app.direction') }}" title="Connexion" aria-label="Connexion" rel="nofollow">&#128100;</a>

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

    @stack('scripts')
    <script src="{{ asset('js/aj-upper.js') }}?v={{ filemtime(public_path('js/aj-upper.js')) }}"></script>
</body>
</html>

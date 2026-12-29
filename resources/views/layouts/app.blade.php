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
        .mega-veil{
            position:fixed;inset:0;z-index:85;
            background:radial-gradient(ellipse at center,rgba(8,18,42,.5),rgba(3,8,20,.82));
            backdrop-filter:blur(12px);
            opacity:0;visibility:hidden;pointer-events:none;
            transition:opacity .3s ease,visibility .3s;
        }
        .mega-veil.open{opacity:1;visibility:visible;pointer-events:auto}
        .mega{
            position:fixed;top:50%;left:50%;z-index:90;
            width:min(540px,94vw);max-height:min(94vh,860px);overflow:auto;
            transform:translate(-50%,-46%) scale(.96);
            background:
                radial-gradient(90% 55% at 100% 0%,rgba(232,201,120,.16),transparent 42%),
                radial-gradient(70% 40% at 0% 0%,rgba(232,201,120,.1),transparent 46%),
                linear-gradient(180deg,#102044 0%,#0a1736 46%,#07101f 100%);
            border:1px solid rgba(232,201,120,.48);
            border-radius:26px;padding:14px 20px 0;
            box-shadow:0 34px 90px rgba(0,0,0,.55),inset 0 1px 0 rgba(255,255,255,.08);
            opacity:0;visibility:hidden;pointer-events:none;
            transition:opacity .35s ease,transform .35s cubic-bezier(.34,1.2,.64,1),visibility .35s;
        }
        .mega::before{
            content:'';position:absolute;inset:0;pointer-events:none;border-radius:inherit;
            background:
                linear-gradient(135deg,rgba(232,201,120,.18),transparent 28%),
                repeating-linear-gradient(60deg,transparent 0 16px,rgba(232,201,120,.045) 16px 17px);
            mask-image:linear-gradient(180deg,#000 0%,transparent 34%);
        }
        .mega.open{opacity:1;visibility:visible;pointer-events:auto;transform:translate(-50%,-50%) scale(1)}
        .login-panel{position:relative;z-index:1;display:flex;flex-direction:column;align-items:stretch;gap:10px;text-align:left}
        .login-head{
            display:flex;flex-direction:column;align-items:center;gap:4px;
            padding:2px 8px 4px;text-align:center;
        }
        .login-logo{
            width:68px;height:68px;object-fit:contain;flex-shrink:0;
            filter:drop-shadow(0 10px 18px rgba(0,0,0,.35));
        }
        .login-mark{display:flex;flex-direction:column;align-items:center;gap:4px;line-height:1;min-width:0}
        .login-mark .stars{color:#e8c978;letter-spacing:6px;font-size:12px;margin-top:2px}
        .login-title{
            font-family:'Cinzel',serif;font-weight:700;font-size:clamp(20px,4vw,26px);
            letter-spacing:.16em;text-transform:uppercase;color:#fff;margin:2px 0 0;
        }
        .login-title span{display:block;margin-top:5px;font-size:.38em;letter-spacing:.46em;color:#f3e4a8}
        .login-otp-lead{margin:0;font-size:13px;line-height:1.5;color:rgba(255,255,255,.84);text-align:center}
        .login-otp-lead b{color:#f3e4a8;font-weight:700}
        .mega-notice{
            width:100%;background:rgba(232,201,120,.12);color:#f3e4a8;
            border:1px solid rgba(232,201,120,.32);padding:10px 12px;border-radius:12px;
            font-size:12px;text-align:center;line-height:1.4;
        }
        .login-resend{margin:0;text-align:center}
        .login-resend button{
            background:none;border:0;color:#f3e4a8;cursor:pointer;
            font:600 12px Montserrat,sans-serif;letter-spacing:.4px;text-decoration:underline;
            text-underline-offset:3px;
        }
        #login_code{letter-spacing:10px;font-size:24px;font-weight:700;text-align:center}
        .login-welcome{
            font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:600;font-style:normal;
            color:#fff;letter-spacing:.2px;margin:6px 0 0;text-align:center;
        }
        .login-lead{
            margin:2px 0 0;font-size:12px;letter-spacing:.2px;color:rgba(255,255,255,.68);text-align:center;
        }
        .login-form{width:100%;display:flex;flex-direction:column;gap:8px}
        .login-form label.lbl,.login-form .lbl{
            position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);
        }
        .login-form .field{
            display:flex;align-items:center;gap:10px;
            border:1px solid rgba(232,201,120,.28);
            border-radius:14px;padding:10px 12px;
            background:rgba(7,16,36,.55);
            transition:border-color .2s,box-shadow .2s,background .2s;
        }
        .login-form .field:focus-within{
            border-color:rgba(232,201,120,.9);
            background:rgba(10,23,54,.78);
            box-shadow:0 0 0 4px rgba(232,201,120,.14);
        }
        .login-form .field .fi{color:#e8c978;opacity:.95;font-size:15px;line-height:1}
        .login-form .field input{
            border:none;outline:none;width:100%;min-width:0;
            font:inherit;font-size:14px;color:#fff;background:transparent;
        }
        .login-form .field input::placeholder{color:rgba(255,255,255,.42)}
        .login-eye{
            border:0;background:transparent;color:#e8c978;cursor:pointer;
            width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;padding:0;
        }
        .login-eye svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
        .login-statuts{
            display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px;
        }
        .login-statut{
            position:relative;display:flex;align-items:center;gap:10px;
            width:100%;padding:8px 10px;border-radius:14px;cursor:pointer;
            border:1px solid rgba(232,201,120,.2);
            background:rgba(8,18,40,.62);
            color:#fff;text-align:left;font:inherit;
            transition:opacity .2s,filter .2s,border-color .18s,box-shadow .18s,background .18s,transform .18s;
        }
        .login-statut:hover{
            border-color:rgba(232,201,120,.55);
            background:rgba(232,201,120,.1);
        }
        .login-statuts.has-pick .login-statut:not(.is-on){
            opacity:.46;filter:grayscale(.7);
            border-color:rgba(180,190,210,.16);
            background:rgba(255,255,255,.025);
        }
        .login-statuts.has-pick .login-statut:not(.is-on):hover,
        .login-statuts.has-pick .login-statut:not(.is-on):focus-visible{
            opacity:.78;filter:grayscale(.25);
        }
        .login-statut.is-on{
            opacity:1;filter:none;
            border-color:rgba(240,212,138,.95);
            background:linear-gradient(135deg,#c9a45a 0%,#e7c57a 42%,#b8893d 100%);
            box-shadow:0 12px 26px rgba(184,137,61,.28),inset 0 1px 0 rgba(255,255,255,.28);
            color:#1a1304;
        }
        .login-statut .ico{
            width:30px;height:30px;border-radius:10px;flex-shrink:0;
            display:flex;align-items:center;justify-content:center;
            background:rgba(232,201,120,.1);color:#f3e4a8;
            border:1px solid rgba(232,201,120,.22);
        }
        .login-statut .ico svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .login-statut.is-on .ico{background:rgba(26,19,4,.12);color:#1a1304;border-color:rgba(26,19,4,.12)}
        .login-statut .meta{display:flex;flex-direction:column;gap:2px;min-width:0}
        .login-statut .meta b{
            font-size:12px;font-weight:700;letter-spacing:.3px;text-transform:none;
            color:inherit;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        .login-statut .meta small{
            font-size:10px;color:rgba(255,255,255,.66);letter-spacing:.2px;text-transform:none;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;
        }
        .login-statut.is-on .meta small{color:rgba(26,19,4,.72)}
        .login-statut[data-key="restau"]{grid-column:1 / -1}
        .login-row{
            display:flex;align-items:center;justify-content:space-between;gap:12px;
            margin-top:2px;
        }
        .login-remember{
            display:inline-flex;align-items:center;gap:8px;cursor:pointer;
            color:rgba(255,255,255,.86);font-size:12px;font-weight:600;
        }
        .login-remember input{
            width:16px;height:16px;accent-color:#d4b06a;cursor:pointer;
        }
        .login-forgot{
            border:0;background:none;padding:0;cursor:pointer;
            color:#f0d48a;font:600 12px Montserrat,sans-serif;letter-spacing:.2px;
        }
        .login-forgot:hover{text-decoration:underline;text-underline-offset:3px}
        .login-forgot-box{
            margin:0;padding:11px 12px;border-radius:14px;
            border:1px solid rgba(232,201,120,.28);
            background:rgba(232,201,120,.08);
            color:rgba(255,255,255,.86);font-size:12px;line-height:1.5;text-align:left;
        }
        .login-forgot-box p{margin:0 0 8px}
        .login-forgot-box .field{margin:0 0 8px}
        .login-forgot-send{
            width:100%;border:1px solid rgba(232,201,120,.45);border-radius:999px;
            background:rgba(232,201,120,.16);color:#f6e7b8;cursor:pointer;
            font:700 12px Montserrat,sans-serif;padding:9px 12px;
        }
        .login-forgot-ok{margin:8px 0 0;color:#f3e4a8}
        .login-forgot-box[hidden]{display:none}
        .mega-error{
            width:100%;background:rgba(180,40,40,.18);color:#ffb4b4;
            border:1px solid rgba(240,120,120,.35);padding:10px 12px;border-radius:12px;
            font-size:12px;text-align:center;line-height:1.4;
        }
        .mega-btn{
            width:100%;margin-top:2px;
            display:inline-flex;align-items:center;justify-content:center;gap:8px;
            background:linear-gradient(135deg,#f6dc96,#d4b06a 48%,#c59a4a);
            color:#1a1304;font-weight:700;letter-spacing:1.2px;text-transform:none;font-size:15px;
            padding:12px;border:none;border-radius:999px;cursor:pointer;
            box-shadow:0 12px 28px rgba(197,160,89,.34);
            transition:transform .2s,box-shadow .2s,filter .2s;
        }
        .mega-btn:hover{transform:translateY(-1px);filter:brightness(1.04);box-shadow:0 16px 32px rgba(197,160,89,.44)}
        .login-sky{margin:2px -20px 0;line-height:0}
        .login-sky svg{width:100%;height:52px;display:block}
        .login-credit{
            margin:0 -20px;padding:0 16px 10px;font-size:10px;letter-spacing:.8px;text-transform:uppercase;
            color:rgba(185,191,208,.72);line-height:1.5;text-align:center;
            background:#07101f;
        }
        .login-credit b{color:rgba(232,201,120,.9);font-weight:600}
        @media(max-width:560px){
            .mega{padding:12px 12px 0;width:min(100%,94vw);border-radius:22px}
            .login-logo{width:60px;height:60px}
            .login-welcome{font-size:20px}
            .login-statuts{grid-template-columns:1fr}
            .login-statut[data-key="restau"]{grid-column:auto}
            .login-sky,.login-credit{margin-left:-14px;margin-right:-14px}
            .login-row{flex-wrap:wrap}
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
    @php
        $loginSpaces = [
            'direction' => ['label' => 'Direction', 'hint' => 'Pilotage hôtelier', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20V9l8-5 8 5v11"/><path d="M9 20v-6h6v6"/><path d="M9 10h.01M15 10h.01"/></svg>'],
            'administration' => ['label' => 'Administration', 'hint' => 'Bureau & Gestion', 'space' => 'administration', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 3 8l9 5 9-5-9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 16l9 5 9-5"/></svg>'],
            'reception' => ['label' => 'Réception', 'hint' => 'Accueil clients', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9a6 6 0 0112 0c0 7 3 7 3 9H3c0-2 3-2 3-9"/><path d="M10 21h4"/></svg>'],
            'commercial' => ['label' => 'S. Commercial', 'hint' => 'Ventes & Réservations', 'space' => 'commercial', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4"/><path d="M12 15V8"/><path d="M16 15v-6"/></svg>'],
            'housekeeping' => ['label' => 'House Keeping', 'hint' => 'Étages & Ménage', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 18v-6a2 2 0 012-2h14a2 2 0 012 2v6"/><path d="M3 18h18"/><path d="M5 10V7a2 2 0 012-2h4v5"/></svg>'],
            'technique' => ['label' => 'S. Technique', 'hint' => 'Maintenance', 'space' => 'commercial', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.7 6.3a4 4 0 01-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 015.4-5.4z"/><path d="M16 5l3 3"/></svg>'],
            'restau' => ['label' => 'Restaurant', 'hint' => 'Carte & Recettes', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3v8a4 4 0 008 0V3"/><path d="M8 11v10"/><path d="M16 3v18"/><path d="M16 8h4"/></svg>'],
        ];
        $loginErrorSpace = session('login_space');
        $loginSelected = collect($loginSpaces)->search(fn ($s) => $s['space'] === $loginErrorSpace) ?: 'direction';
        $loginAction = route('space.login', $loginSpaces[$loginSelected]['space'] ?? 'admin');
        $loginOtp = session('login_otp_pending');
        $loginOpen = session('login_error') || session('login_otp') || session('login_forgot') || session('login_notice') || is_array($loginOtp);
    @endphp
    <div class="mega-veil{{ $loginOpen ? ' open' : '' }}" id="adminVeil" @if(! $loginOpen) hidden @endif></div>
    <div class="mega{{ $loginOpen ? ' open' : '' }}" id="adminMega" role="dialog" aria-modal="true" aria-labelledby="loginTitle">
        <div class="login-panel">
            <div class="login-head">
                <img class="login-logo" src="{{ asset('images/logo-login.png') }}" alt="Al Jazeera Hotel" width="92" height="92">
                <div class="login-mark">
                    <h2 class="login-title" id="loginTitle">Al Jazeera<span>Hotel</span></h2>
                    <div class="stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    <p class="login-welcome" id="loginWelcome">{{ \App\Support\StaffWelcome::loginHint($loginSelected) }}</p>
                    <p class="login-lead">Accédez à votre espace de gestion hôtelier</p>
                </div>
            </div>
            @if(is_array($loginOtp))
            <form class="login-form" id="spaceLoginCodeForm" method="POST" action="{{ route('space.login.code') }}" autocomplete="off">
                @csrf
                @if(session('login_error'))
                    <p class="mega-error">{{ session('login_error') }}</p>
                @elseif($errors->any())
                    <p class="mega-error">{{ $errors->first() }}</p>
                @endif
                @if(session('login_notice'))
                    <p class="mega-notice">{{ session('login_notice') }}</p>
                @endif
                <p class="login-otp-lead">Un code à 6 chiffres a été envoyé à <b>{{ $loginOtp['email_mask'] ?? 'votre e-mail' }}</b>. Il est valable 10 minutes.</p>
                @if(app()->environment('local') && session('login_otp_preview'))
                    <p class="mega-notice">Mode local : le code est <b>{{ session('login_otp_preview') }}</b></p>
                @endif
                <div>
                    <label class="lbl" for="login_code">Code reçu par e-mail</label>
                    <label class="field">
                        <span class="fi" aria-hidden="true">&#128274;</span>
                        <input id="login_code" name="code" type="text" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" required>
                    </label>
                </div>
                <button type="submit" class="mega-btn">Valider le code</button>
            </form>
            <form method="POST" action="{{ route('space.login.code.resend') }}" class="login-resend">
                @csrf
                <button type="submit">Renvoyer le code</button>
            </form>
            @else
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
                    <div class="login-statuts has-pick" role="radiogroup" aria-label="Choisir un statut">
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
                    <label class="lbl" for="login_user">Identifiant</label>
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
                        <button type="button" class="login-eye" id="loginEye" aria-label="Afficher le mot de passe" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </label>
                </div>
                <div class="login-row">
                    <label class="login-remember">
                        <input id="login_remember" type="checkbox">
                        Se souvenir de moi
                    </label>
                    <button type="button" class="login-forgot" id="loginForgot" aria-expanded="{{ session('login_forgot') ? 'true' : 'false' }}" aria-controls="loginForgotBox">Mot de passe oublié ?</button>
                </div>
                <button type="submit" class="mega-btn"><span aria-hidden="true">&#10132;</span> Se connecter</button>
            </form>
            <div class="login-forgot-box login-form" id="loginForgotBox" @if(! session('login_forgot')) hidden @endif>
                <form method="POST" action="{{ route('space.login.forgot') }}" id="loginForgotForm">
                    @csrf
                    <p>Indiquez votre e-mail. La Direction vous enverra un nouveau mot de passe. Saisissez-le ensuite dans Mot de passe.</p>
                    <label class="field">
                        <span class="fi" aria-hidden="true">&#9993;</span>
                        <input id="login_forgot_email" name="email" type="email" placeholder="Votre e-mail" autocomplete="off" required>
                    </label>
                    @error('email')
                        <p class="mega-error">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="login-forgot-send">Demander à la Direction</button>
                </form>
                @if(session('login_forgot') && session('login_notice'))
                    <p class="login-forgot-ok">{{ session('login_notice') }}</p>
                @endif
            </div>
            @endif
            <div class="login-sky" aria-hidden="true">
                <svg viewBox="0 0 560 78" preserveAspectRatio="none">
                    <path d="M0 62 C40 48 70 58 110 50 C150 42 170 56 210 48 C250 40 280 54 320 46 C370 36 410 52 460 44 C500 38 530 50 560 42 L560 78 L0 78 Z" fill="#07101f"/>
                    <g fill="none" stroke="#e8c978" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" opacity=".92">
                        <path d="M78 58 V46 h10 v12 M92 58 V40 h8 v18 M104 58 V44 h12 v14"/>
                        <path d="M250 58 V28 h8 v-8 h6 v8 h8 v30"/>
                        <path d="M286 58 V36 h14 v22 M304 58 V30 h10 v28 M318 58 V40 h16 v18"/>
                        <path d="M430 58c6-10 6-18 0-26 M438 58c8-12 8-22 0-32"/>
                        <path d="M454 58c6-10 6-18 0-26 M462 58c8-12 8-22 0-32"/>
                        <path d="M40 64 C120 52 200 68 280 56 C360 44 440 66 540 54"/>
                    </g>
                </svg>
            </div>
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
        const statutBox=document.querySelector('.login-statuts');
        const remember=document.getElementById('login_remember');
        const rememberKey='aj_login_remember';
        const readRemember=()=>{
            try{return JSON.parse(localStorage.getItem(rememberKey)||'null');}catch(e){return null;}
        };
        const selectStatut=key=>{
            if(!routes[key])return;
            if(statut)statut.value=key;
            statutBox?.classList.add('has-pick');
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
            form.querySelectorAll('input:not([name="_token"]):not([type="hidden"]):not([type="checkbox"])').forEach(i=>{
                if(!all&&i.dataset.touched)return;
                i.value='';
                if(i.classList.contains('js-nomem-pass'))i.type='password';
                i.setAttribute('readonly','');
                delete i.dataset.touched;
            });
        };
        const restoreRemember=()=>{
            const saved=readRemember();
            const u=form?.querySelector('.js-nomem-user');
            if(!saved||!remember){
                if(remember)remember.checked=false;
                return;
            }
            remember.checked=true;
            if(saved.statut)selectStatut(saved.statut);
            if(u&&saved.login){
                u.value=saved.login;
                u.dataset.touched='1';
            }
        };
        const saveRemember=()=>{
            const u=form?.querySelector('.js-nomem-user');
            if(!remember?.checked){
                localStorage.removeItem(rememberKey);
                return;
            }
            localStorage.setItem(rememberKey,JSON.stringify({
                statut:statut?.value||'direction',
                login:(u?.value||'').trim()
            }));
        };
        let submitting=false;
        if(form){
            const u=form.querySelector('.js-nomem-user'),p=form.querySelector('.js-nomem-pass');
            const eye=document.getElementById('loginEye');
            const forgot=document.getElementById('loginForgot');
            const forgotBox=document.getElementById('loginForgotBox');
            [u,p].forEach(i=>{
                if(!i)return;
                const unlock=()=>{i.removeAttribute('readonly');i.dataset.touched='1';};
                ['pointerdown','touchstart','focus'].forEach(ev=>i.addEventListener(ev,unlock,{passive:true}));
            });
            eye?.addEventListener('click',()=>{
                if(!p)return;
                const show=p.type==='password';
                p.type=show?'text':'password';
                eye.setAttribute('aria-pressed',show?'true':'false');
                eye.setAttribute('aria-label',show?'Masquer le mot de passe':'Afficher le mot de passe');
            });
            forgot?.addEventListener('click',()=>{
                const open=forgotBox?.hidden;
                if(forgotBox)forgotBox.hidden=!open;
                forgot.setAttribute('aria-expanded',open?'true':'false');
            });
            remember?.addEventListener('change',saveRemember);
            u?.addEventListener('input',()=>{if(remember?.checked)saveRemember();});
            chips.forEach(btn=>btn.addEventListener('click',()=>{if(remember?.checked)saveRemember();}));
            form.addEventListener('submit',e=>{
                syncAction();
                if(submitting)return;
                if(!u.value.trim()||!p.value){e.preventDefault();const t=u.value.trim()?p:u;t.removeAttribute('readonly');t.focus();return;}
                saveRemember();
                form.querySelector('input[name="login"]').value=u.value.trim();
                form.querySelector('input[name="password"]').value=p.value;
                submitting=true;
                // Ne pas vider les champs visibles avant l'envoi (évite soumission vide / CSRF bizarre).
            });
        }
        wipe(true);
        restoreRemember();
        window.addEventListener('pageshow',()=>{if(!submitting){wipe(true);restoreRemember();}});
        window.addEventListener('load',()=>[0,300,1000,2500].forEach(ms=>setTimeout(()=>{if(!submitting){wipe(false);restoreRemember();}},ms)));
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

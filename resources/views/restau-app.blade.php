<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Restau-Aljazeera — La carte</title>
    <meta name="description" content="Tajines, grillades, pizzas, sushis, desserts et boissons : la carte du Restaurant Aljazeera, à commander depuis votre mobile.">
    <meta name="theme-color" content="#2a0d12">
    <link rel="canonical" href="{{ route('restau.app') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Restaurant Aljazeera">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:title" content="Restaurant Aljazeera · La carte sur votre mobile">
    <meta property="og:description" content="Tajines, grillades, pizzas, sushis, desserts et boissons. Découvrez la carte et commandez depuis votre téléphone.">
    <meta property="og:url" content="{{ route('restau.app') }}">
    <meta property="og:image" content="{{ url('images/restau/share.jpg') }}?v=1">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Restaurant Aljazeera : la carte et la commande sur mobile">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Restaurant Aljazeera · La carte sur votre mobile">
    <meta name="twitter:description" content="Découvrez la carte et commandez depuis votre téléphone.">
    <meta name="twitter:image" content="{{ url('images/restau/share.jpg') }}?v=1">
    <link rel="manifest" href="{{ route('restau.manifest') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/restau/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/restau/icon-192.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Restau Aljazeera">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
        html{scroll-behavior:smooth}
        body{
            min-height:100vh;color:#f7ecd4;font-family:'Montserrat',system-ui,sans-serif;line-height:1.5;
            background:radial-gradient(circle at 50% 0%,rgba(212,175,55,.14),transparent 46%),linear-gradient(180deg,#3a1014 0%,#1a090c 45%,#12070a 100%);
            background-attachment:fixed;
            padding:env(safe-area-inset-top) 0 env(safe-area-inset-bottom);
        }
        a{color:inherit;text-decoration:none}
        button{font:inherit;color:inherit;cursor:pointer}
        .wrap{max-width:760px;margin:0 auto;padding:0 16px}
        .top{text-align:center;padding:22px 0 10px}
        .logo{width:150px;height:auto;display:block;margin:0 auto 6px;filter:drop-shadow(0 4px 14px rgba(0,0,0,.45))}
        .kicker{color:#e4c27a;font-family:'Cinzel',serif;font-size:10px;font-weight:700;letter-spacing:.28em;text-transform:uppercase}
        .top em{display:block;margin-top:4px;font:italic 600 30px/1 'Cormorant Garamond',serif;color:#f3d48a}
        .top strong{display:block;margin-top:2px;font:700 38px/1 'Cinzel',serif;letter-spacing:.12em;color:#f6e2a8}
        .top small{display:block;margin-top:8px;color:#e7d3a1;font:500 16px 'Cormorant Garamond',serif;letter-spacing:.08em;text-transform:uppercase}
        .actions{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin:14px 0 6px}
        .btn{
            display:inline-flex;align-items:center;gap:8px;min-height:42px;padding:0 15px;border-radius:999px;
            border:1px solid #e9c97d;background:rgba(240,215,160,.1);color:#fff1c9;
            font:700 10px 'Cinzel',serif;letter-spacing:.1em;text-transform:uppercase;
            box-shadow:0 0 14px rgba(240,215,160,.22);
        }
        .btn svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2}
        .btn.gold{color:#2a0d12;border-color:#fff1c9;background:linear-gradient(180deg,#f8e6ac,#d9b05c 55%,#b98a3a)}
        .install{display:flex;align-items:center;justify-content:center;gap:10px;width:100%;max-width:360px;min-height:52px;margin:14px auto 0;padding:0 18px;
            border:1px solid #fff1c9;border-radius:999px;background:linear-gradient(180deg,#f8e6ac,#d9b05c 55%,#b98a3a);color:#2a0d12;
            font:700 12px 'Cinzel',serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 8px 24px rgba(217,176,92,.3),0 0 0 4px rgba(240,215,160,.1)}
        .install svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:2.2}
        .install[hidden]{display:none}
        .quick{display:flex;justify-content:center;gap:26px;margin:16px 0 4px}
        .q{display:flex;flex-direction:column;align-items:center;gap:6px;padding:0;border:0;background:none;color:#f3e6c4;font:700 9.5px 'Cinzel',serif;letter-spacing:.1em;text-transform:uppercase}
        .q i{display:grid;place-items:center;width:50px;height:50px;border-radius:50%;border:1px solid #e9c97d;background:rgba(240,215,160,.1);box-shadow:0 0 14px rgba(240,215,160,.2)}
        .q svg{width:21px;height:21px;stroke:#f3d48a;fill:none;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
        .q[hidden]{display:none}
        .offline{display:none;margin:8px auto 0;padding:6px 12px;border-radius:999px;text-align:center;font-size:11px;color:#f0d7a0;border:1px solid rgba(201,161,90,.4);max-width:max-content}
        .offline.on{display:block}
        .cats-title{margin:16px 0 10px;text-align:center;color:#e4c27a;font:700 10px 'Cinzel',serif;letter-spacing:.28em;text-transform:uppercase}
        .cats-title::before,.cats-title::after{content:"";display:inline-block;width:28px;height:1px;margin:0 10px;vertical-align:middle;background:linear-gradient(90deg,transparent,#c9a15a,transparent)}
        .cats{display:grid;grid-template-columns:repeat(4,1fr);gap:14px 8px;max-width:520px;margin:0 auto}
        .cat{display:flex;flex-direction:column;align-items:center;gap:7px;padding:0;border:0;background:none;color:#f3e6c4;min-width:0}
        .cat-ph{position:relative;width:64px;height:64px;border-radius:50%;padding:2px;
            background:linear-gradient(160deg,#f8e6ac,#9c7330 60%,#f0d7a0);box-shadow:0 4px 14px rgba(0,0,0,.45),0 0 12px rgba(240,215,160,.22);transition:transform .2s,box-shadow .2s}
        .cat-ph img{width:100%;height:100%;border-radius:50%;object-fit:cover;display:block;border:2px solid #2a0d12;filter:saturate(.9) brightness(.85);transition:filter .2s}
        .cat-t{display:block;width:100%;min-height:24px;font:700 9px/1.25 'Cinzel',serif;letter-spacing:.05em;text-transform:uppercase;text-align:center;overflow-wrap:anywhere}
        .cat.on .cat-ph{transform:scale(1.08);box-shadow:0 0 0 2px #fff1c9,0 0 22px rgba(255,236,179,.75)}
        .cat.on .cat-ph img{filter:none}
        .cat.on .cat-t{color:#fbe3a3;text-shadow:0 0 10px rgba(255,236,179,.7)}
        .catbar{position:fixed;top:0;left:0;right:0;z-index:30;display:flex;align-items:center;gap:10px;padding:calc(8px + env(safe-area-inset-top)) 16px 8px;
            background:rgba(30,10,13,.94);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px);border-bottom:1px solid rgba(201,161,90,.35);
            transform:translateY(-120%);opacity:0;pointer-events:none;transition:transform .25s,opacity .25s}
        .catbar.on{transform:none;opacity:1;pointer-events:auto}
        .catbar img{width:34px;height:34px;border-radius:50%;object-fit:cover;border:1.5px solid #e9c97d}
        .catbar b{flex:1;min-width:0;font:700 12px 'Cinzel',serif;letter-spacing:.08em;color:#f6e2a8;text-transform:uppercase;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .catbar button{min-height:34px;padding:0 12px;border-radius:999px;border:1px solid #e9c97d;background:rgba(240,215,160,.12);color:#fff1c9;font:700 9.5px 'Cinzel',serif;letter-spacing:.1em;text-transform:uppercase}
        .lead{margin:22px 2px 14px;scroll-margin-top:70px;text-align:center;color:#d8c39a;font:italic 500 15px 'Cormorant Garamond',serif}
        .lead-k{display:block;margin-bottom:2px;color:#f6e2a8;font:700 16px 'Cinzel',serif;font-style:normal;letter-spacing:.12em;text-transform:uppercase}
        .group{margin:0 0 14px;padding:14px 14px 6px;border:1px solid rgba(201,161,90,.6);background:rgba(20,8,10,.55);border-radius:6px}
        .group-head{display:flex;align-items:center;gap:12px;margin-bottom:6px}
        .group-photo{position:relative;flex:0 0 62px;width:62px;height:62px;padding:0;border-radius:50%;overflow:hidden;border:1.5px solid #e9c97d;background:#1a090c;box-shadow:0 0 12px rgba(240,215,160,.32)}
        .group-photo img{width:100%;height:100%;object-fit:cover;display:block}
        .badge-n{position:absolute;right:0;bottom:0;min-width:19px;height:19px;padding:0 4px;border-radius:999px;background:linear-gradient(180deg,#fbeab5,#c4943f);color:#2a0d12;font:700 10px/19px 'Montserrat',sans-serif;text-align:center;border:1px solid #2a0d12}
        .group h2{font:700 14px 'Cinzel',serif;letter-spacing:.08em;color:#f0d7a0;text-transform:uppercase}
        .group p.note{margin-top:2px;color:#d8c39a;font:italic 500 13px 'Cormorant Garamond',serif}
        .dish{padding:10px 0;border-top:1px solid rgba(201,161,90,.18)}
        .dish-line{display:flex;align-items:flex-end;gap:8px}
        .dish h3{font:600 20px/1.15 'Cormorant Garamond',serif;color:#fff6e4}
        .dots{flex:1;min-width:10px;border-bottom:1px dotted rgba(201,161,90,.7);margin-bottom:5px}
        .price{color:#f0d7a0;font:700 13px 'Cinzel',serif;white-space:nowrap}
        .tag{display:inline-block;margin-left:6px;padding:0 6px;border:1px solid rgba(201,161,90,.6);color:#f0d7a0;font:700 8.5px 'Cinzel',serif;letter-spacing:.06em;vertical-align:middle;text-transform:uppercase}
        .dish p{margin-top:3px;color:#d8c8a8;font-size:12px}
        .shots{display:flex;gap:8px;overflow-x:auto;margin-top:8px;padding-bottom:2px}
        .shot{flex:0 0 auto;width:104px;height:72px;padding:0;border:1px solid #c9a15a;border-radius:8px;overflow:hidden;background:#1a090c}
        .shot img{width:100%;height:100%;object-fit:cover;display:block}
        .foot{margin:22px 0 28px;text-align:center;color:#e7d3a1;font-size:12px}
        .lb{position:fixed;inset:0;z-index:50;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(8,6,4,.92)}
        .lb.on{display:flex}
        .lb img{max-width:100%;max-height:76vh;object-fit:contain;border:2px solid #c9a15a;background:#1c090c;touch-action:pan-y}
        .lb-bar{position:absolute;left:0;right:0;bottom:calc(18px + env(safe-area-inset-bottom));display:flex;justify-content:center;align-items:center;gap:14px;font-size:12px}
        .lb button{min-width:44px;height:44px;border:1px solid rgba(201,161,90,.7);background:rgba(28,9,12,.85);color:#f0d7a0;font-size:22px;border-radius:50%}
        .lb-x{position:absolute;top:calc(14px + env(safe-area-inset-top));right:14px}
        @media(max-width:350px){.cat-ph{width:56px;height:56px}.cat-t{font-size:8px}}
        @media(min-width:700px){.wrap{padding:0 24px}.catbar{padding-left:calc(50% - 356px);padding-right:calc(50% - 356px)}.cat-ph{width:76px;height:76px}.cat-t{font-size:10px}}

        /* Ouverture vidéo */
        .intro{position:fixed;inset:0;z-index:100;background:#12070a;display:flex;align-items:center;justify-content:center;overflow:hidden;transition:opacity .7s ease,visibility .7s}
        .intro.out{opacity:0;visibility:hidden}
        .intro video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity .6s}
        .intro video.on{opacity:1}
        .intro::after{content:"";position:absolute;inset:0;background:radial-gradient(circle at 50% 55%,rgba(18,7,10,.15),rgba(18,7,10,.75) 75%);pointer-events:none}
        .intro-brand{position:relative;z-index:2;text-align:center;opacity:0;transform:translateY(14px) scale(.96);transition:opacity .5s ease,transform .5s ease}
        .intro.gate .intro-brand{opacity:1;transform:none}
        .intro-enter{display:none;margin:26px auto 0;min-height:50px;padding:0 38px;border:0;border-radius:999px;background:linear-gradient(135deg,#f6dc93,#c99a3c);color:#2a0d12;font:700 14px 'Cinzel',serif;letter-spacing:.22em;text-transform:uppercase;box-shadow:0 10px 30px rgba(0,0,0,.45),0 0 0 1px rgba(255,230,170,.5) inset;animation:introPulse 2s ease-in-out infinite}
        .intro.gate .intro-enter{display:inline-flex;align-items:center;gap:10px}
        .intro-enter svg{width:18px;height:18px}
        .intro-hint{display:none;margin-top:12px;color:rgba(240,226,189,.75);font:500 11px 'Montserrat',sans-serif;letter-spacing:.12em}
        .intro.gate .intro-hint{display:block}
        @keyframes introPulse{0%,100%{transform:scale(1)}50%{transform:scale(1.04)}}
        .intro.brand .intro-brand{animation:introBrand 1.4s cubic-bezier(.2,.7,.2,1) forwards}
        .intro.novideo .intro-brand{animation:introBrand 1.2s .2s cubic-bezier(.2,.7,.2,1) forwards}
        .intro-brand img{width:170px;height:auto;filter:drop-shadow(0 6px 22px rgba(0,0,0,.7))}
        .intro-brand em{display:block;margin-top:12px;font:italic 600 34px/1 'Cormorant Garamond',serif;color:#f3d48a;text-shadow:0 2px 18px rgba(0,0,0,.7)}
        .intro-brand strong{display:block;font:700 44px/1.05 'Cinzel',serif;letter-spacing:.14em;color:transparent;
            background:linear-gradient(100deg,#b98a3a 20%,#fff3c9 45%,#e1b862 55%,#b98a3a 80%);background-size:250% 100%;-webkit-background-clip:text;background-clip:text;
            animation:introShine 2.4s 1s linear infinite;filter:drop-shadow(0 2px 14px rgba(0,0,0,.7))}
        .intro-brand small{display:block;margin-top:10px;color:#f0e2bd;font:500 13px 'Montserrat',sans-serif;letter-spacing:.3em;text-transform:uppercase;text-shadow:0 1px 10px #000}
        .intro-skip{position:absolute;z-index:3;right:16px;bottom:calc(22px + env(safe-area-inset-bottom));min-height:38px;padding:0 16px;border-radius:999px;border:1px solid rgba(240,215,160,.7);background:rgba(18,7,10,.55);color:#f6e2a8;font:700 10px 'Cinzel',serif;letter-spacing:.14em;text-transform:uppercase}
        @keyframes introBrand{to{opacity:1;transform:none}}
        @keyframes introShine{from{background-position:120% 0}to{background-position:-120% 0}}

        /* Panier et commande */
        .add-row{display:flex;justify-content:flex-end;margin-top:6px}
        .add{min-height:34px;padding:0 14px;border-radius:999px;border:1px solid #e9c97d;background:rgba(240,215,160,.12);color:#fff1c9;font:700 10px 'Cinzel',serif;letter-spacing:.1em;text-transform:uppercase}
        .qty{display:inline-flex;align-items:center;gap:2px;border:1px solid #e9c97d;border-radius:999px;background:rgba(240,215,160,.12)}
        .qty button{width:34px;height:34px;border:0;background:none;color:#f6e2a8;font-size:19px;font-weight:700}
        .qty b{min-width:22px;text-align:center;font-size:14px;color:#fff6e4}
        body.has-cart{padding-bottom:calc(84px + env(safe-area-inset-bottom))}
        .cartbar{position:fixed;left:12px;right:12px;bottom:calc(12px + env(safe-area-inset-bottom));z-index:40;display:none;align-items:center;gap:12px;max-width:736px;margin:0 auto;padding:10px 10px 10px 18px;border-radius:999px;
            border:1px solid #fff1c9;background:linear-gradient(180deg,#4a1219,#2a0d12);box-shadow:0 10px 30px rgba(0,0,0,.55),0 0 18px rgba(240,215,160,.25)}
        body.has-cart .cartbar{display:flex}
        .cart-sum{flex:1;min-width:0;padding:0;border:0;background:none;text-align:left;font-size:13px;color:#f3e6c4}
        .cart-sum b{color:#f6e2a8}
        .cart-sum small{display:block;font-size:10px;color:#c9b48a;text-decoration:underline}
        .cart-bin{flex:0 0 40px;width:40px;height:40px;margin-left:-8px;border-radius:50%;border:1px solid rgba(233,201,125,.6);background:rgba(18,7,10,.5);display:grid;place-items:center;transition:background .2s,width .2s}
        .cart-bin svg,.ct svg,.line-x svg{width:18px;height:18px;stroke:#f3d48a;fill:none;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
        .cart-bin.ask,.ct.danger.ask{background:#a3262f;border-color:#ffb4a8}
        .cart-bin.ask svg,.ct.danger.ask svg{stroke:#fff}
        .cart-tools{display:flex;gap:8px;margin:0 0 12px}
        .ct{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:40px;padding:0 10px;border-radius:999px;border:1px solid rgba(233,201,125,.6);background:rgba(240,215,160,.08);color:#fff1c9;font:700 9.5px 'Cinzel',serif;letter-spacing:.08em;text-transform:uppercase}
        .ct.danger{color:#ffcfc6;border-color:rgba(255,180,168,.55)}
        .ct.danger svg{stroke:#ffb4a8}
        .line-x{flex:0 0 34px;width:34px;height:34px;border-radius:50%;border:1px solid rgba(255,180,168,.45);background:none;display:grid;place-items:center}
        .line-x svg{stroke:#ffb4a8;width:16px;height:16px}
        .sheet{position:fixed;inset:0;z-index:60;display:none;align-items:flex-end;justify-content:center;background:rgba(8,4,4,.7)}
        .sheet.on{display:flex}
        .sheet-box{width:100%;max-width:560px;max-height:92vh;overflow:auto;padding:18px 16px calc(18px + env(safe-area-inset-bottom));border-radius:22px 22px 0 0;border-top:1px solid #e9c97d;background:linear-gradient(180deg,#3a1014,#1a090c)}
        .sheet-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:10px}
        .sheet-head h2{font:700 15px 'Cinzel',serif;letter-spacing:.1em;color:#f6e2a8;text-transform:uppercase}
        .sheet-x{width:38px;height:38px;border-radius:50%;border:1px solid rgba(201,161,90,.7);background:none;color:#f0d7a0;font-size:22px}
        .cart-line{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid rgba(201,161,90,.18)}
        .cart-line .n{flex:1;font:600 17px/1.2 'Cormorant Garamond',serif;color:#fff6e4}
        .cart-line .n small{display:block;font:500 11px 'Montserrat',sans-serif;color:#d8c39a}
        .cart-total{display:flex;justify-content:space-between;margin:10px 0 14px;font:700 15px 'Cinzel',serif;color:#f6e2a8}
        .form label{display:block;margin:10px 0 4px;font-size:11px;font-weight:600;letter-spacing:.06em;color:#e7d3a1;text-transform:uppercase}
        .form input,.form textarea{width:100%;min-height:44px;padding:10px 12px;border-radius:12px;border:1px solid rgba(201,161,90,.55);background:rgba(18,7,10,.65);color:#fff6e4;font:500 15px 'Montserrat',sans-serif}
        .form textarea{min-height:64px;resize:vertical}
        .form input:focus,.form textarea:focus{outline:none;border-color:#f6e2a8;box-shadow:0 0 0 3px rgba(240,215,160,.18)}
        .modes{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
        .modes button{min-height:42px;border-radius:12px;border:1px solid rgba(201,161,90,.55);background:rgba(18,7,10,.5);color:#f3e6c4;font-size:12px;font-weight:600}
        .modes button.on{border-color:#fff1c9;background:linear-gradient(180deg,#fbeab5,#c4943f);color:#2a0d12}
        .form label.optin{display:flex;align-items:flex-start;gap:10px;margin-top:14px;font-size:11.5px;font-weight:500;letter-spacing:0;text-transform:none;color:#e7d3a1;line-height:1.45}
        .form label.optin input{flex:0 0 20px;width:20px;min-height:20px;height:20px;margin-top:1px;padding:0;accent-color:#e1b862}
        .hp{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}
        .err{margin-top:10px;color:#ffb4a8;font-size:12px;min-height:16px}
        .send{width:100%;justify-content:center;min-height:50px;margin-top:8px;font-size:12px}
        .send[disabled]{opacity:.55}
        .done{text-align:center;padding:16px 4px 6px}
        .done .ok{width:64px;height:64px;margin:0 auto 12px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:linear-gradient(180deg,#fbeab5,#c4943f);color:#2a0d12;font-size:32px;font-weight:700}
        .done h3{font:700 18px 'Cinzel',serif;color:#f6e2a8;letter-spacing:.08em}
        .done p{margin-top:8px;color:#e7d3a1;font-size:13px}
        .done strong{color:#fff1c9}
    </style>
</head>
<body>
@include('partials.restau-install-kit')
<div class="intro out" id="intro" aria-hidden="true">
    <video id="introVideo" muted playsinline preload="none" data-src="{{ $introVideo ?? asset('videos/restau-intro.mp4') }}"></video>
    <div class="intro-brand">
        <img src="{{ asset('images/restau/icon-192.png') }}" alt="">
        <em>Restaurant</em>
        <strong>ALJAZEERA</strong>
        <small>Cuisine marocaine authentique</small>
        <button type="button" class="intro-enter" id="introEnter">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M19 5a9 9 0 0 1 0 14"/></svg>
            Entrer
        </button>
        <span class="intro-hint">Avec musique</span>
    </div>
    <button type="button" class="intro-skip" id="introSkip">Passer</button>
</div>
<script>
(function(){
    var intro = document.getElementById('intro');
    var seen = false;
    try{ seen = sessionStorage.getItem('restau_intro') === '1'; sessionStorage.setItem('restau_intro', '1'); }catch(e){}
    if(seen || /[?&]intro=0/.test(location.search)) return;
    intro.classList.remove('out');
    intro.setAttribute('aria-hidden', 'false');
    document.documentElement.style.overflow = 'hidden';
    var v = document.getElementById('introVideo'), closed = false;
    function close(){
        if(closed) return;
        closed = true;
        intro.classList.add('out');
        intro.setAttribute('aria-hidden', 'true');
        document.documentElement.style.overflow = '';
        setTimeout(function(){ try{ v.pause(); v.removeAttribute('src'); v.load(); }catch(e){} }, 800);
    }
    var started = false;
    function noVideo(){ if(closed) return; intro.classList.remove('gate'); intro.classList.add('novideo'); setTimeout(close, 2600); }
    document.getElementById('introSkip').addEventListener('click', close);
    v.addEventListener('playing', function(){
        if(v.classList.contains('on')) return;
        v.classList.add('on');
        setTimeout(function(){ intro.classList.add('brand'); }, Math.max(1700, ((v.duration || 10) - 2.6) * 1000));
    });
    v.addEventListener('ended', function(){ setTimeout(close, 1200); });
    v.addEventListener('error', function(){ if(started) noVideo(); }, true);
    v.preload = 'auto';
    v.src = v.getAttribute('data-src');
    intro.classList.add('gate');
    document.getElementById('introEnter').addEventListener('click', function(){
        if(started) return;
        started = true;
        intro.classList.remove('gate');
        v.muted = false;
        v.volume = 0.8;
        var p = v.play();
        if(p && p.catch) p.catch(function(){
            v.muted = true;
            var q = v.play();
            if(q && q.catch) q.catch(noVideo);
        });
        setTimeout(function(){ if(!v.classList.contains('on') && !closed) noVideo(); }, 4000);
        setTimeout(close, 15000);
    });
})();
</script>
<div class="wrap">
    <header class="top">
        <img class="logo" src="{{ asset('images/restau/icon-192.png') }}" alt="Al Jazeera">
        <div class="kicker">Al Jazeera Coffee &amp; Restaurant</div>
        <em>Restaurant</em>
        <strong>Aljazeera</strong>
        <small>Cuisine marocaine authentique</small>
    </header>

    <button type="button" class="install" id="install">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11"/><path d="M7 11l5 5 5-5"/><path d="M5 20h14"/></svg>
        Installer l’application
    </button>
    <div class="quick">
        <a class="q" href="{{ $feed['phone_href'] }}">
            <i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg></i>
            Appeler
        </a>
        <button type="button" class="q" id="share" data-url="{{ route('restau.install.short') }}">
            <i><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg></i>
            Partager
        </button>
        <a class="q" id="dlCarte" href="{{ $feed['download'] }}" download="carte-restau-aljazeera.html">
            <i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M10 13h5M10 17h5"/></svg></i>
            La carte
        </a>
    </div>
    <div class="offline" id="offline">Carte enregistrée sur votre téléphone</div>

    <div class="cats-title">Nos catégories</div>
    <nav class="cats" id="chips" aria-label="Catégories"></nav>
    <div class="catbar" id="catbar" aria-hidden="true">
        <img id="catbarImg" alt="">
        <b id="catbarName"></b>
        <button type="button" id="catbarBtn">Catégories</button>
    </div>
    <p class="lead" id="lead"></p>
    <main id="menu"></main>

    <div class="foot">
        <div>Restaurant Al Jazeera · <a href="{{ $feed['phone_href'] }}">{{ $feed['phone'] }}</a></div>
    </div>
</div>

<div class="cartbar" id="cartbar">
    <button type="button" class="cart-bin" id="cartBarClear" aria-label="Vider le panier">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>
    </button>
    <button type="button" class="cart-sum" id="cartSum" aria-label="Voir et modifier le panier"></button>
    <button type="button" class="btn gold" id="cartOpen">Commander</button>
</div>

<div class="sheet" id="sheet" aria-hidden="true">
    <div class="sheet-box" role="dialog" aria-modal="true" aria-labelledby="sheetTitle">
        <div class="sheet-head">
            <h2 id="sheetTitle">Ma commande</h2>
            <button type="button" class="sheet-x" id="sheetX" aria-label="Fermer">×</button>
        </div>
        <div id="orderBody">
            <div id="cartLines"></div>
            <div class="cart-total"><span>Total</span><span id="cartTotal"></span></div>
            <div class="cart-tools">
                <button type="button" class="ct" id="cartMore">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    Ajouter des plats
                </button>
                <button type="button" class="ct danger" id="cartClear">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>
                    <span>Vider le panier</span>
                </button>
            </div>
            <form class="form" id="orderForm" novalidate>
                <label for="oNom">Nom et prénom</label>
                <input id="oNom" name="nom" autocomplete="name" maxlength="120" required>
                <label for="oTel">Téléphone</label>
                <input id="oTel" name="tel" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" required>
                <label>Je commande</label>
                <div class="modes" id="oModes">
                    <button type="button" data-mode="sur_place" class="on">Sur place</button>
                    <button type="button" data-mode="chambre">En chambre</button>
                    <button type="button" data-mode="emporter">À emporter</button>
                </div>
                <div id="oLieuBox">
                    <label for="oLieu" id="oLieuLabel">N° de table</label>
                    <input id="oLieu" name="lieu" inputmode="numeric" maxlength="20">
                </div>
                <label for="oNote">Note (facultatif)</label>
                <textarea id="oNote" name="note" maxlength="500" placeholder="Allergies, cuisson, sans oignon…"></textarea>
                <label class="optin"><input type="checkbox" name="optin" id="oOptin"> <span>J’accepte de recevoir les offres du restaurant par WhatsApp ou SMS. Je peux me désinscrire à tout moment.</span></label>
                <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="err" id="oErr" role="alert"></div>
                <button type="submit" class="btn gold send" id="oSend">Envoyer la commande</button>
            </form>
        </div>
        <div class="done" id="orderDone" hidden>
            <div class="ok">✓</div>
            <h3>Commande envoyée</h3>
            <p>Numéro <strong id="doneNum"></strong> · <span id="doneTotal"></span></p>
            <p>Le restaurant a bien reçu votre commande et vous contacte si besoin.</p>
            <button type="button" class="btn gold send" id="doneOk">Retour à la carte</button>
        </div>
    </div>
</div>

<div class="lb" id="lb" aria-hidden="true">
    <button type="button" class="lb-x" id="lbX" aria-label="Fermer">×</button>
    <img id="lbImg" alt="">
    <div class="lb-bar">
        <button type="button" id="lbPrev" aria-label="Photo précédente">‹</button>
        <span id="lbLabel"></span>
        <button type="button" id="lbNext" aria-label="Photo suivante">›</button>
    </div>
</div>

<script>window.__CARTE__ = @json($feed);</script>
<script>
(function(){
    var STORE = 'restau_carte_v1', LAST = 'restau_last_cat';
    var data = window.__CARTE__;
    var chips = document.getElementById('chips');
    var menu = document.getElementById('menu');
    var lead = document.getElementById('lead');
    var current = null;

    function el(tag, cls, text){
        var n = document.createElement(tag);
        if(cls) n.className = cls;
        if(text != null) n.textContent = text;
        return n;
    }

    /* ---------- Visionneuse photos ---------- */
    var lb = document.getElementById('lb'), lbImg = document.getElementById('lbImg'), lbLabel = document.getElementById('lbLabel');
    var lbList = [], lbIndex = 0, lbName = '';
    function lbShow(){
        if(!lbList.length) return;
        lbIndex = (lbIndex + lbList.length) % lbList.length;
        lbImg.src = lbList[lbIndex];
        lbImg.alt = lbName;
        lbLabel.textContent = lbName + ' · ' + (lbIndex + 1) + ' / ' + lbList.length;
        lb.classList.add('on');
        lb.setAttribute('aria-hidden', 'false');
    }
    function lbOpen(list, index, name){ lbList = list; lbIndex = index; lbName = name; lbShow(); }
    function lbClose(){ lb.classList.remove('on'); lb.setAttribute('aria-hidden', 'true'); }
    document.getElementById('lbX').addEventListener('click', lbClose);
    document.getElementById('lbPrev').addEventListener('click', function(){ lbIndex--; lbShow(); });
    document.getElementById('lbNext').addEventListener('click', function(){ lbIndex++; lbShow(); });
    lb.addEventListener('click', function(e){ if(e.target === lb) lbClose(); });
    document.addEventListener('keydown', function(e){
        if(!lb.classList.contains('on')) return;
        if(e.key === 'Escape') lbClose();
        if(e.key === 'ArrowLeft'){ lbIndex--; lbShow(); }
        if(e.key === 'ArrowRight'){ lbIndex++; lbShow(); }
    });
    var tx = null;
    lbImg.addEventListener('touchstart', function(e){ tx = e.changedTouches[0].clientX; }, {passive:true});
    lbImg.addEventListener('touchend', function(e){
        if(tx === null) return;
        var dx = e.changedTouches[0].clientX - tx;
        tx = null;
        if(Math.abs(dx) < 40) return;
        lbIndex += dx < 0 ? 1 : -1;
        lbShow();
    }, {passive:true});

    /* ---------- Panier ---------- */
    var CART = 'restau_cart_v1', ME = 'restau_client_v1';
    var BIN = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>';
    var cart = {};
    try{ cart = JSON.parse(localStorage.getItem(CART) || '{}') || {}; }catch(e){ cart = {}; }
    function dishes(){
        var map = {};
        data.universes.forEach(function(u){ u.groups.forEach(function(g){ g.items.forEach(function(it){
            if(it.id && it.amount > 0) map[it.id] = it;
        }); }); });
        return map;
    }
    function dh(n){ n = Math.round(n * 100) / 100; return (n % 1 === 0 ? String(n) : n.toFixed(2)) + ' DH'; }
    function saveCart(){ try{ localStorage.setItem(CART, JSON.stringify(cart)); }catch(e){} }
    function setQty(id, q){
        q = Math.max(0, Math.min(20, q));
        if(q) cart[id] = q; else delete cart[id];
        saveCart();
        paintCart();
    }
    function paintAdd(row, it){
        row.textContent = '';
        var q = cart[it.id] || 0;
        if(!q){
            var b = el('button', 'add', 'Ajouter');
            b.type = 'button';
            b.setAttribute('aria-label', 'Ajouter ' + it.nom);
            b.addEventListener('click', function(){ setQty(it.id, 1); });
            row.appendChild(b);
            return;
        }
        row.appendChild(stepper(it, q));
    }
    function stepper(it, q){
        var box = el('div', 'qty');
        var minus = el('button', null, '−'); minus.type = 'button'; minus.setAttribute('aria-label', 'Retirer un ' + it.nom);
        var plus = el('button', null, '+'); plus.type = 'button'; plus.setAttribute('aria-label', 'Ajouter un ' + it.nom);
        minus.addEventListener('click', function(){ setQty(it.id, (cart[it.id] || 0) - 1); });
        plus.addEventListener('click', function(){ setQty(it.id, (cart[it.id] || 0) + 1); });
        box.appendChild(minus); box.appendChild(el('b', null, String(q))); box.appendChild(plus);
        return box;
    }
    function paintCart(){
        var map = dishes(), count = 0, total = 0;
        Object.keys(cart).forEach(function(id){
            if(!map[id]){ delete cart[id]; return; }
            count += cart[id];
            total += cart[id] * map[id].amount;
        });
        document.body.classList.toggle('has-cart', count > 0);
        var sum = document.getElementById('cartSum');
        sum.textContent = '';
        sum.appendChild(document.createTextNode('Panier · ' + count + ' article' + (count > 1 ? 's' : '') + ' · '));
        sum.appendChild(el('b', null, dh(total)));
        sum.appendChild(el('small', null, 'Voir / modifier'));
        Array.prototype.forEach.call(document.querySelectorAll('[data-add]'), function(row){
            var it = map[row.getAttribute('data-add')];
            if(it) paintAdd(row, it);
        });
        var lines = document.getElementById('cartLines');
        lines.textContent = '';
        Object.keys(cart).forEach(function(id){
            var it = map[id], line = el('div', 'cart-line'), n = el('div', 'n', it.nom);
            n.appendChild(el('small', null, dh(it.amount) + ' l’unité'));
            line.appendChild(n);
            line.appendChild(stepper(it, cart[id]));
            var x = el('button', 'line-x');
            x.type = 'button';
            x.setAttribute('aria-label', 'Retirer ' + it.nom + ' du panier');
            x.innerHTML = BIN;
            x.addEventListener('click', function(){ setQty(id, 0); });
            line.appendChild(x);
            lines.appendChild(line);
        });
        document.getElementById('cartTotal').textContent = dh(total);
        if(!count && sheet.classList.contains('on') && document.getElementById('orderDone').hidden) closeSheet();
    }

    var sheet = document.getElementById('sheet');
    var form = document.getElementById('orderForm'), err = document.getElementById('oErr'), send = document.getElementById('oSend');
    var mode = 'sur_place';
    function openSheet(){
        document.getElementById('orderBody').hidden = false;
        document.getElementById('orderDone').hidden = true;
        err.textContent = '';
        sheet.classList.add('on');
        sheet.setAttribute('aria-hidden', 'false');
        document.documentElement.style.overflow = 'hidden';
    }
    function closeSheet(){
        sheet.classList.remove('on');
        sheet.setAttribute('aria-hidden', 'true');
        document.documentElement.style.overflow = '';
    }
    function setMode(m){
        mode = m;
        Array.prototype.forEach.call(document.querySelectorAll('#oModes button'), function(b){ b.classList.toggle('on', b.getAttribute('data-mode') === m); });
        document.getElementById('oLieuBox').hidden = m === 'emporter';
        document.getElementById('oLieuLabel').textContent = m === 'chambre' ? 'N° de chambre' : 'N° de table';
    }
    document.getElementById('oModes').addEventListener('click', function(e){
        var b = e.target.closest('[data-mode]');
        if(b) setMode(b.getAttribute('data-mode'));
    });
    document.getElementById('cartOpen').addEventListener('click', openSheet);
    document.getElementById('cartSum').addEventListener('click', openSheet);
    document.getElementById('cartMore').addEventListener('click', closeSheet);

    /* Vider le panier : un premier toucher demande confirmation, le second vide. */
    function clearCart(){ cart = {}; saveCart(); paintCart(); closeSheet(); }
    function confirmTap(btn, askLabel, onAsk, onCancel){
        var label = btn.querySelector('span'), initial = label ? label.textContent : '', timer = null;
        btn.addEventListener('click', function(){
            if(btn.classList.contains('ask')){
                clearTimeout(timer);
                btn.classList.remove('ask');
                if(label) label.textContent = initial;
                clearCart();
                return;
            }
            btn.classList.add('ask');
            if(label) label.textContent = askLabel;
            btn.setAttribute('aria-label', 'Toucher encore pour vider le panier');
            if(onAsk) onAsk();
            timer = setTimeout(function(){
                btn.classList.remove('ask');
                if(label) label.textContent = initial;
                btn.setAttribute('aria-label', 'Vider le panier');
                if(onCancel) onCancel();
            }, 3000);
        });
    }
    confirmTap(document.getElementById('cartClear'), 'Confirmer : tout vider ?');
    confirmTap(document.getElementById('cartBarClear'), '', function(){
        var sum = document.getElementById('cartSum');
        sum.textContent = '';
        sum.appendChild(el('b', null, 'Touchez encore la corbeille'));
        sum.appendChild(el('small', null, 'pour vider le panier'));
    }, paintCart);
    document.getElementById('sheetX').addEventListener('click', closeSheet);
    document.getElementById('doneOk').addEventListener('click', closeSheet);
    sheet.addEventListener('click', function(e){ if(e.target === sheet) closeSheet(); });
    try{
        var me = JSON.parse(localStorage.getItem(ME) || 'null');
        if(me){ form.nom.value = me.nom || ''; form.tel.value = me.tel || ''; }
    }catch(e){}

    form.addEventListener('submit', function(e){
        e.preventDefault();
        err.textContent = '';
        var items = Object.keys(cart).map(function(id){ return {id: id, qty: cart[id]}; });
        var body = {
            nom: form.nom.value.trim(),
            tel: form.tel.value.trim(),
            mode: mode,
            lieu: mode === 'emporter' ? '' : form.lieu.value.trim(),
            note: form.note.value.trim(),
            optin: form.optin.checked,
            website: form.website.value,
            items: items
        };
        if(!items.length){ err.textContent = 'Votre panier est vide.'; return; }
        if(body.nom.length < 2){ err.textContent = 'Indiquez votre nom.'; form.nom.focus(); return; }
        if(!/^[0-9+().\s-]{6,30}$/.test(body.tel)){ err.textContent = 'Indiquez un numéro de téléphone valide.'; form.tel.focus(); return; }
        if(mode !== 'emporter' && !body.lieu){ err.textContent = mode === 'chambre' ? 'Indiquez votre numéro de chambre.' : 'Indiquez votre numéro de table.'; form.lieu.focus(); return; }
        if(!navigator.onLine){ err.textContent = 'Pas de connexion. Réessayez dès que le réseau revient.'; return; }
        send.disabled = true;
        send.textContent = 'Envoi…';
        fetch('/restau-aljazeera/commande', {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
            body: JSON.stringify(body)
        }).then(function(r){
            return r.json().catch(function(){ return {}; }).then(function(j){ return {ok: r.ok, status: r.status, j: j}; });
        }).then(function(res){
            if(!res.ok){
                var msg = res.status === 429 ? 'Trop de commandes en peu de temps. Patientez une minute.'
                    : (res.j && res.j.errors ? Object.values(res.j.errors)[0][0] : (res.j && res.j.message) || 'Envoi impossible. Réessayez.');
                err.textContent = msg;
                return;
            }
            try{ localStorage.setItem(ME, JSON.stringify({nom: body.nom, tel: body.tel})); }catch(e){}
            document.getElementById('doneNum').textContent = res.j.num;
            document.getElementById('doneTotal').textContent = dh(res.j.total || 0);
            document.getElementById('orderBody').hidden = true;
            document.getElementById('orderDone').hidden = false;
            form.note.value = '';
            cart = {};
            saveCart();
            paintCart();
        }).catch(function(){
            err.textContent = 'Pas de connexion. Réessayez dès que le réseau revient.';
        }).then(function(){
            send.disabled = false;
            send.textContent = 'Envoyer la commande';
        });
    });

    /* ---------- Affichage ---------- */
    function renderMenu(id, scroll){
        var u = data.universes.filter(function(x){ return x.id === id; })[0] || data.universes[0];
        if(!u) return;
        current = u.id;
        try{ localStorage.setItem(LAST, u.id); }catch(e){}
        Array.prototype.forEach.call(chips.children, function(c){
            var on = c.getAttribute('data-id') === u.id;
            c.classList.toggle('on', on);
            c.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        lead.textContent = '';
        lead.appendChild(el('span', 'lead-k', u.label));
        if(u.lead) lead.appendChild(document.createTextNode(u.lead));
        document.getElementById('catbarName').textContent = u.label;
        var cbi = document.getElementById('catbarImg');
        if(u.photo){ cbi.src = u.photo; cbi.hidden = false; } else { cbi.hidden = true; }
        menu.textContent = '';
        u.groups.forEach(function(g){
            var box = el('section', 'group');
            var head = el('div', 'group-head');
            var ph = el('button', 'group-photo');
            ph.type = 'button';
            ph.setAttribute('aria-label', 'Photos de ' + g.title);
            var img = el('img'); img.src = g.photo; img.alt = g.title; img.loading = 'lazy';
            ph.appendChild(img);
            if(g.gallery.length > 1) ph.appendChild(el('span', 'badge-n', String(g.gallery.length)));
            ph.addEventListener('click', function(){ lbOpen(g.gallery, 0, g.title); });
            var tt = el('div');
            tt.appendChild(el('h2', null, g.title));
            if(g.note) tt.appendChild(el('p', 'note', g.note));
            head.appendChild(ph); head.appendChild(tt);
            box.appendChild(head);
            g.items.forEach(function(it){
                var d = el('article', 'dish');
                var line = el('div', 'dish-line');
                var h = el('h3', null, it.nom);
                if(it.badge) h.appendChild(el('span', 'tag', it.badge));
                line.appendChild(h);
                line.appendChild(el('i', 'dots'));
                line.appendChild(el('div', 'price', it.prix));
                d.appendChild(line);
                if(it.desc) d.appendChild(el('p', null, it.desc));
                if(it.id && it.amount > 0){
                    var row = el('div', 'add-row');
                    row.setAttribute('data-add', it.id);
                    d.appendChild(row);
                    paintAdd(row, it);
                }
                if(it.photos && it.photos.length){
                    var row = el('div', 'shots');
                    it.photos.forEach(function(src, i){
                        var b = el('button', 'shot'); b.type = 'button';
                        b.setAttribute('aria-label', 'Photo ' + (i + 1) + ' de ' + it.nom);
                        var im = el('img'); im.src = src; im.alt = it.nom; im.loading = 'lazy';
                        b.appendChild(im);
                        b.addEventListener('click', function(){ lbOpen(it.photos, i, it.nom); });
                        row.appendChild(b);
                    });
                    d.appendChild(row);
                }
                box.appendChild(d);
            });
            menu.appendChild(box);
        });
        if(scroll) lead.scrollIntoView({behavior:'smooth', block:'start'});
    }
    function renderAll(){
        chips.textContent = '';
        data.universes.forEach(function(u){
            var c = el('button', 'cat');
            c.type = 'button';
            c.setAttribute('data-id', u.id);
            var ph = el('span', 'cat-ph');
            if(u.photo){ var im = el('img'); im.src = u.photo; im.alt = ''; ph.appendChild(im); }
            c.appendChild(ph);
            c.appendChild(el('span', 'cat-t', u.label));
            c.addEventListener('click', function(){ renderMenu(u.id, true); });
            chips.appendChild(c);
        });
        var last = null;
        try{ last = localStorage.getItem(LAST); }catch(e){}
        renderMenu(current || last || (data.universes[0] && data.universes[0].id));
        paintCart();
    }
    renderAll();

    var catbar = document.getElementById('catbar');
    document.getElementById('catbarBtn').addEventListener('click', function(){
        document.querySelector('.cats-title').scrollIntoView({behavior:'smooth', block:'start'});
    });
    function showCatbar(on){
        catbar.classList.toggle('on', on);
        catbar.setAttribute('aria-hidden', on ? 'false' : 'true');
    }
    if('IntersectionObserver' in window){
        new IntersectionObserver(function(entries){
            var e = entries[0];
            showCatbar(!e.isIntersecting && e.boundingClientRect.top < 0);
        }, {rootMargin: '-70px 0px 0px 0px'}).observe(chips);
    }

    /* ---------- Mise à jour de la carte + hors ligne ---------- */
    var offline = document.getElementById('offline');
    function remember(){ try{ localStorage.setItem(STORE, JSON.stringify(data)); }catch(e){} }
    remember();
    fetch('/restau-aljazeera/carte.json', {cache:'no-cache'})
        .then(function(r){ if(!r.ok) throw new Error('http'); return r.json(); })
        .then(function(fresh){
            offline.classList.remove('on');
            if(fresh && fresh.version !== data.version){ data = fresh; remember(); renderAll(); }
        })
        .catch(function(){
            offline.classList.add('on');
            try{
                var saved = JSON.parse(localStorage.getItem(STORE) || 'null');
                if(saved && saved.universes && saved.version !== data.version){ data = saved; renderAll(); }
            }catch(e){}
        });

    /* ---------- Installation ---------- */
    var btn = document.getElementById('install');
    var RI = window.RestauInstall;
    if(RI.standalone()){
        btn.hidden = true;
        document.getElementById('dlCarte').hidden = true;
    }
    RI.bind(btn);
    RI.onInstalled(function(){ btn.hidden = true; });
    RI.whenInstalled(function(){ btn.hidden = true; });

    /* ---------- Partage ---------- */
    var shareBtn = document.getElementById('share');
    var shareUrl = shareBtn.getAttribute('data-url');
    var shareText = 'Installez gratuitement l’app du Restaurant Aljazeera : la carte en photos et la commande depuis votre mobile 🍽️';
    shareBtn.addEventListener('click', function(){
        if(navigator.share){
            navigator.share({title:'Restaurant Aljazeera', text:shareText, url:shareUrl}).catch(function(){});
            return;
        }
        window.open('https://wa.me/?text=' + encodeURIComponent(shareText + '\n' + shareUrl), '_blank', 'noopener');
    });

    if('serviceWorker' in navigator){
        window.addEventListener('load', function(){
            navigator.serviceWorker.register('/restau-aljazeera-sw.js', {scope:'/restau-aljazeera'}).catch(function(){});
        });
    }
})();
</script>
</body>
</html>

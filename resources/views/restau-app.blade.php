<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Restau-Aljazeera — La carte</title>
    <meta name="description" content="Tajines, grillades, pizzas, sushis, desserts et boissons : la carte du Restaurant Aljazeera, à commander depuis votre mobile.">
    <meta name="theme-color" content="#fbf7f1">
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
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root{
            --bg:#fbf7f1;--card:#fff;--ink:#1f1a17;--muted:#7a6f66;--line:#efe6da;--gold:#b8862e;
            --accent:#c4552d;--accent-d:#a3401c;--accent-soft:#fbe9e1;
            --shadow:0 6px 20px rgba(60,35,20,.08);--shadow-up:0 12px 30px rgba(60,35,20,.14);
        }
        *{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
        html{scroll-behavior:smooth}
        body{
            min-height:100vh;color:var(--ink);font-family:'Montserrat',system-ui,sans-serif;line-height:1.45;background:var(--bg);
            padding:env(safe-area-inset-top) 0 calc(84px + env(safe-area-inset-bottom));
        }
        a{color:inherit;text-decoration:none}
        button{font:inherit;color:inherit;cursor:pointer}
        img{display:block}
        .wrap{max-width:980px;margin:0 auto;padding:0 16px}

        /* En-tête verrouillé : marque + catégories */
        .head{position:sticky;top:0;z-index:30;background:rgba(251,247,241,.96);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px);border-bottom:1px solid transparent;transition:border-color .2s,box-shadow .2s}
        .head.stuck{border-bottom-color:var(--line);box-shadow:0 8px 22px rgba(60,35,20,.08)}
        .top{display:flex;align-items:center;justify-content:center;gap:12px;max-width:980px;margin:0 auto;padding:12px 16px 6px}
        .logo-ring{flex:0 0 auto;display:grid;place-items:center;width:52px;height:52px;border-radius:50%;padding:2px;background:linear-gradient(135deg,#f3d48a,#b8862e 55%,#7a5512);box-shadow:0 6px 16px rgba(120,80,20,.25)}
        .logo{width:100%;height:100%;border-radius:50%;object-fit:cover;background:#fff;border:2px solid #fff}
        .brand{min-width:0;text-align:left}
        .kicker{display:flex;align-items:center;gap:6px;color:var(--gold);font:700 9.5px 'Montserrat',sans-serif;letter-spacing:.28em;text-transform:uppercase}
        .kicker::after{content:"";width:22px;height:1px;background:linear-gradient(90deg,var(--gold),transparent)}
        .brand h1{margin-top:1px;font:700 25px/1 'Cinzel',serif;letter-spacing:.12em;color:transparent;background:linear-gradient(100deg,#5a3a10 0%,#b8862e 45%,#e2b960 55%,#8a5f1a 100%);-webkit-background-clip:text;background-clip:text}
        /* Barre d'actions verrouillée en bas : icône d'installation + Appeler / Partager / La carte */
        .quick{
            position:fixed;left:12px;right:12px;bottom:calc(10px + env(safe-area-inset-bottom));z-index:35;
            display:flex;align-items:center;gap:6px;max-width:460px;margin:0 auto;padding:6px;
            border-radius:999px;border:1px solid rgba(184,134,46,.28);background:rgba(255,255,255,.95);
            backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);
            box-shadow:0 12px 30px rgba(45,25,12,.16),0 2px 6px rgba(45,25,12,.06);
        }
        .chipbtn{
            flex:1 1 0;min-width:0;display:inline-flex;align-items:center;justify-content:center;gap:6px;
            min-height:42px;padding:0 10px;border-radius:999px;border:1px solid var(--line);
            background:#fbf7f1;color:var(--ink);font:700 11.5px 'Montserrat',sans-serif;white-space:nowrap;
            transition:transform .16s,background .18s,border-color .18s;
        }
        .chipbtn:active{transform:scale(.96);background:var(--accent-soft)}
        @media(hover:hover){.chipbtn:hover{border-color:rgba(196,85,45,.35);background:#fff}}
        .chipbtn svg{flex:0 0 auto;width:16px;height:16px;stroke:var(--accent);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
        .chipbtn[hidden]{display:none}
        .install{
            flex:0 0 42px;width:42px;height:42px;min-height:42px;padding:0;border-color:transparent;
            background:linear-gradient(135deg,#d8663c,var(--accent));color:#fff;
            box-shadow:0 6px 14px rgba(196,85,45,.34);
        }
        @media(hover:hover){.install:hover{background:linear-gradient(135deg,var(--accent),var(--accent-d));border-color:transparent}}
        .install svg{width:19px;height:19px;stroke:#fff;stroke-width:2.2}
        .offline{display:none;margin:0 0 10px;padding:6px 12px;border-radius:999px;font-size:11.5px;color:var(--accent-d);background:var(--accent-soft);max-width:max-content}
        .offline.on{display:block}

        /* Catégories : vignettes rondes + libellé */
        .cats{display:flex;gap:4px;overflow-x:auto;max-width:980px;margin:0 auto;padding:4px 12px 10px;scrollbar-width:none;scroll-snap-type:x proximity}
        .cats::-webkit-scrollbar{display:none}
        .cat{flex:0 0 76px;display:flex;flex-direction:column;align-items:center;gap:5px;padding:4px 2px;border:0;background:none;scroll-snap-align:start}
        .cat-ph{display:grid;place-items:center;width:58px;height:58px;border-radius:50%;padding:3px;background:#fff;box-shadow:0 0 0 1.5px var(--line),0 4px 10px rgba(60,35,20,.08);transition:box-shadow .2s,transform .2s}
        .cat-ph img{width:100%;height:100%;border-radius:50%;object-fit:cover}
        .cat-ic{display:grid;place-items:center;width:100%;height:100%;border-radius:50%;background:linear-gradient(135deg,#f3d48a,#b8862e);color:#fff;font-style:normal;font-size:22px}
        .cat-n{max-width:76px;font:600 10.5px/1.2 'Montserrat',sans-serif;color:var(--muted);text-align:center;white-space:normal;transition:color .2s}
        .cat.on .cat-ph{box-shadow:0 0 0 2.5px var(--accent),0 8px 18px rgba(0,0,0,.16);transform:translateY(-1px)}
        .cat.on .cat-n{color:var(--accent-d);font-weight:800}
        .cat.on .cat-n::after{content:"";display:block;width:16px;height:3px;margin:4px auto 0;border-radius:3px;background:var(--accent)}

        /* Titre de catégorie */
        .lead{position:relative;margin:22px 0 6px;padding:18px 18px 16px;border-radius:20px;background:linear-gradient(135deg,#fff 0%,#fff 60%,var(--accent-soft) 100%);box-shadow:var(--shadow);overflow:hidden;text-align:center}
        .lead::before{content:"";position:absolute;left:50%;top:0;width:60px;height:3px;margin-left:-30px;border-radius:0 0 3px 3px;background:var(--accent)}
        .lead-s{display:block;color:var(--gold);font:700 9.5px 'Montserrat',sans-serif;letter-spacing:.3em;text-transform:uppercase}
        .lead-k{display:block;margin-top:4px;font:700 28px/1.1 'Cormorant Garamond',serif;color:var(--ink)}
        .lead-k::after{content:"✦";display:block;margin-top:4px;color:var(--gold);font-size:11px;letter-spacing:.4em}
        .lead-t{display:block;max-width:520px;margin:6px auto 0;color:var(--muted);font-size:12.5px;line-height:1.5}

        /* Suggestions */
        .sugg-h{display:flex;align-items:center;gap:8px;margin:14px 0 10px;font:800 16px 'Montserrat',sans-serif}
        .sugg-h i{width:8px;height:8px;border-radius:50%;background:var(--accent)}
        .sugg{display:flex;gap:12px;overflow-x:auto;margin:0 -16px;padding:2px 16px 12px;scroll-snap-type:x mandatory;scrollbar-width:none}
        .sugg::-webkit-scrollbar{display:none}
        .sugg .card{flex:0 0 220px;scroll-snap-align:start}

        /* Groupes et cartes */
        .group{margin:22px 0 6px}
        .group-h{display:flex;align-items:center;gap:10px;margin-bottom:12px}
        .group-h h2{display:flex;align-items:center;gap:8px;font:800 15px/1.2 'Montserrat',sans-serif;color:var(--ink);letter-spacing:.02em}
        .group-h h2::before{content:"";flex:0 0 4px;width:4px;height:18px;border-radius:4px;background:var(--accent)}
        .group-h::after{content:"";flex:1;order:1;height:1px;background:linear-gradient(90deg,var(--line),transparent)}
        .group-h span{flex:0 0 auto;order:2;padding:3px 9px;border-radius:999px;background:var(--accent-soft);color:var(--accent-d);font-size:10.5px;font-weight:800}
        .group-note{margin:-6px 0 10px;color:var(--muted);font-size:12.5px}
        .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .card{position:relative;display:flex;flex-direction:column;border-radius:18px;background:var(--card);box-shadow:var(--shadow);overflow:hidden;cursor:pointer;transition:transform .18s,box-shadow .18s}
        .card:active{transform:scale(.98)}
        @media(hover:hover){.card:hover{transform:translateY(-3px);box-shadow:var(--shadow-up)}}
        .card-ph{position:relative;aspect-ratio:16/10;background:#f5efe6;display:flex;align-items:center;justify-content:center;overflow:hidden}
        .card-ph img{width:100%;height:100%;object-fit:contain}
        .card-tag{position:absolute;left:8px;top:8px;padding:4px 9px;border-radius:999px;background:rgba(255,255,255,.94);color:var(--accent-d);font:800 9.5px 'Montserrat',sans-serif;letter-spacing:.05em;text-transform:uppercase;box-shadow:0 2px 8px rgba(0,0,0,.12)}
        .card-b{display:flex;flex-direction:column;gap:8px;flex:1;padding:10px 12px 12px}
        .card-b h3{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.5em;font:700 14px/1.25 'Montserrat',sans-serif;color:var(--ink)}
        .card-f{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:auto}
        .card-price{font:800 15px 'Montserrat',sans-serif;color:var(--accent-d);white-space:nowrap}
        .add-row{display:flex;justify-content:flex-end}
        .add{display:grid;place-items:center;width:36px;height:36px;border:0;border-radius:50%;background:var(--accent);color:#fff;font-size:22px;font-weight:600;line-height:1;box-shadow:0 6px 14px rgba(0,0,0,.14)}
        .add:active{transform:scale(.92)}
        .qty{display:inline-flex;align-items:center;border-radius:999px;background:var(--accent-soft)}
        .qty button{width:32px;height:32px;border:0;background:none;color:var(--accent-d);font-size:19px;font-weight:700}
        .qty b{min-width:18px;text-align:center;font-size:14px;color:var(--ink)}
        .empty{padding:30px 10px;text-align:center;color:var(--muted);font-size:14px}
        .foot{margin:26px 0 30px;text-align:center;color:var(--muted);font-size:12px}
        .foot a{color:var(--accent-d);font-weight:700}
        @media(min-width:700px){.grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.brand h1{font-size:30px}.logo-ring{width:60px;height:60px}.cats{justify-content:center;gap:10px}.cat{flex-basis:84px}.cat-ph{width:64px;height:64px}.lead-k{font-size:34px}.sugg{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin:0;padding:2px 0 12px;overflow:visible}.sugg .card{flex:initial}}
        @media(min-width:940px){.grid,.sugg{grid-template-columns:repeat(4,minmax(0,1fr))}}

        /* Fiche plat */
        .dish{position:fixed;inset:0;z-index:70;display:none;align-items:flex-end;justify-content:center;background:rgba(25,15,10,.5);backdrop-filter:blur(2px)}
        .dish.on{display:flex}
        .dish-box{position:relative;width:100%;max-width:560px;max-height:94vh;overflow:auto;border-radius:24px 24px 0 0;background:#fff;box-shadow:0 -10px 40px rgba(0,0,0,.2);animation:up .28s cubic-bezier(.22,1,.36,1)}
        @keyframes up{from{transform:translateY(40px);opacity:.4}to{transform:none;opacity:1}}
        @media(min-width:700px){.dish{align-items:center}.dish-box{border-radius:24px}}
        .dish-gal{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;aspect-ratio:16/10;background:#f5efe6}
        .dish-gal::-webkit-scrollbar{display:none}
        .dish-gal img{flex:0 0 100%;width:100%;height:100%;object-fit:contain;scroll-snap-align:center;cursor:zoom-in}
        .dish-dots{position:absolute;left:0;right:0;top:calc(min(560px,100vw) * .625 - 20px);display:flex;justify-content:center;gap:6px;pointer-events:none}
        .dish-dots i{width:7px;height:7px;border-radius:50%;background:rgba(255,255,255,.6)}
        .dish-dots i.on{width:18px;border-radius:999px;background:#fff}
        .dish-x{position:absolute;right:12px;top:12px;z-index:2;width:38px;height:38px;border:0;border-radius:50%;background:rgba(255,255,255,.94);color:var(--ink);font-size:22px;line-height:1;box-shadow:0 4px 12px rgba(0,0,0,.18)}
        .dish-c{padding:16px 18px calc(18px + env(safe-area-inset-bottom))}
        .dish-tag{display:inline-block;margin-bottom:6px;padding:4px 10px;border-radius:999px;background:var(--accent-soft);color:var(--accent-d);font:800 10px 'Montserrat',sans-serif;letter-spacing:.06em;text-transform:uppercase}
        .dish-c h2{font:800 22px/1.2 'Montserrat',sans-serif;color:var(--ink)}
        .dish-cat{margin-top:3px;color:var(--muted);font-size:12px;font-weight:600}
        .dish-price{margin-top:8px;font:800 22px 'Montserrat',sans-serif;color:var(--accent-d)}
        .dish-desc{margin-top:10px;color:#4b423b;font-size:14px;line-height:1.55;white-space:pre-line}
        .dish-buy{display:flex;align-items:center;gap:12px;margin-top:18px}
        .dish-buy .qty{flex:0 0 auto;padding:4px}
        .dish-buy .qty button{width:40px;height:40px;font-size:22px}
        .dish-buy .qty b{min-width:26px;font-size:16px}
        .dish-add{flex:1;min-height:52px;border:0;border-radius:999px;background:var(--accent);color:#fff;font:800 14px 'Montserrat',sans-serif;box-shadow:0 10px 24px rgba(0,0,0,.16)}
        .dish-add:active{transform:scale(.98)}
        .dish-in{margin-top:8px;text-align:center;color:var(--muted);font-size:12px}

        .toast{position:fixed;left:50%;bottom:calc(78px + env(safe-area-inset-bottom));z-index:90;transform:translate(-50%,20px);opacity:0;padding:10px 18px;border-radius:999px;background:var(--ink);color:#fff;font:700 13px 'Montserrat',sans-serif;box-shadow:0 10px 24px rgba(0,0,0,.25);pointer-events:none;transition:opacity .2s,transform .2s;white-space:nowrap}
        body.has-cart .toast{bottom:calc(142px + env(safe-area-inset-bottom))}
        .toast.on{opacity:1;transform:translate(-50%,0)}

        /* Visionneuse */
        .lb{position:fixed;inset:0;z-index:95;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(12,8,6,.94)}
        .lb.on{display:flex}
        .lb img{max-width:100%;max-height:78vh;object-fit:contain;border-radius:12px;touch-action:pan-y}
        .lb-bar{position:absolute;left:0;right:0;bottom:calc(18px + env(safe-area-inset-bottom));display:flex;justify-content:center;align-items:center;gap:14px;font-size:12px;color:#fff}
        .lb button{min-width:44px;height:44px;border:0;background:rgba(255,255,255,.14);color:#fff;font-size:22px;border-radius:50%}
        .lb-x{position:absolute;top:calc(14px + env(safe-area-inset-top));right:14px}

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

        /* Panier et commande (au-dessus de la barre d'actions verrouillée) */
        body.has-cart{padding-bottom:calc(148px + env(safe-area-inset-bottom))}
        .cartbar{position:fixed;left:12px;right:12px;bottom:calc(72px + env(safe-area-inset-bottom));z-index:40;display:none;align-items:center;gap:10px;max-width:640px;margin:0 auto;padding:8px 8px 8px 10px;border-radius:999px;background:var(--ink);box-shadow:0 14px 34px rgba(0,0,0,.28)}
        body.has-cart .cartbar{display:flex}
        .cart-sum{flex:1;min-width:0;padding:0;border:0;background:none;text-align:left;font-size:13px;color:#fff}
        .cart-sum b{color:#fff;font-weight:800}
        .cart-sum small{display:block;font-size:10.5px;color:rgba(255,255,255,.65);text-decoration:underline}
        .cart-bin{flex:0 0 40px;width:40px;height:40px;border-radius:50%;border:0;background:rgba(255,255,255,.1);display:grid;place-items:center;transition:background .2s}
        .cart-bin svg,.ct svg,.line-x svg{width:18px;height:18px;stroke:#fff;fill:none;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
        .cart-bin.ask,.ct.danger.ask{background:#c0262d}
        .cart-bin.ask svg,.ct.danger.ask svg{stroke:#fff}
        .cart-go{min-height:44px;padding:0 20px;border:0;border-radius:999px;background:var(--accent);color:#fff;font:800 13px 'Montserrat',sans-serif}
        .sheet{position:fixed;inset:0;z-index:60;display:none;align-items:flex-end;justify-content:center;background:rgba(25,15,10,.5)}
        .sheet.on{display:flex}
        .sheet-box{width:100%;max-width:560px;max-height:92vh;overflow:auto;padding:18px 16px calc(18px + env(safe-area-inset-bottom));border-radius:24px 24px 0 0;background:#fff;box-shadow:0 -10px 40px rgba(0,0,0,.2)}
        .sheet-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px}
        .sheet-head h2{font:800 18px 'Montserrat',sans-serif;color:var(--ink)}
        .sheet-x{width:38px;height:38px;border-radius:50%;border:0;background:#f4efe8;color:var(--ink);font-size:22px}
        .cart-line{display:flex;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line)}
        .cart-line img{flex:0 0 52px;width:52px;height:52px;border-radius:12px;object-fit:contain;background:#f5efe6}
        .cart-line .n{flex:1;min-width:0;font:700 14px/1.25 'Montserrat',sans-serif;color:var(--ink)}
        .cart-line .n small{display:block;font:600 11.5px 'Montserrat',sans-serif;color:var(--muted)}
        .line-x{flex:0 0 34px;width:34px;height:34px;border-radius:50%;border:0;background:#fdecec;display:grid;place-items:center}
        .line-x svg{stroke:#c0262d;width:16px;height:16px}
        .cart-total{display:flex;justify-content:space-between;margin:12px 0 14px;font:800 17px 'Montserrat',sans-serif;color:var(--ink)}
        .cart-total span:last-child{color:var(--accent-d)}
        .cart-tools{display:flex;gap:8px;margin:0 0 12px}
        .ct{flex:1;display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:42px;padding:0 10px;border-radius:999px;border:1px solid var(--line);background:#fff;color:var(--ink);font:700 12px 'Montserrat',sans-serif}
        .ct svg{stroke:var(--accent)}
        .ct.danger{color:#c0262d}
        .ct.danger svg{stroke:#c0262d}
        .upsell{margin:0 0 14px}
        .upsell h4{margin-bottom:8px;font:800 13px 'Montserrat',sans-serif;color:var(--ink)}
        .upsell-row{display:flex;gap:10px;overflow-x:auto;scrollbar-width:none;padding-bottom:4px}
        .upsell-row::-webkit-scrollbar{display:none}
        .up{flex:0 0 132px;display:flex;flex-direction:column;border-radius:14px;border:1px solid var(--line);background:#fff;overflow:hidden;text-align:left;padding:0}
        .up img{width:100%;aspect-ratio:16/10;object-fit:contain;background:#f5efe6}
        .up span{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;padding:6px 8px 0;font:700 11.5px/1.25 'Montserrat',sans-serif;color:var(--ink)}
        .up b{padding:4px 8px 8px;font:800 12px 'Montserrat',sans-serif;color:var(--accent-d)}
        .form label{display:block;margin:12px 0 5px;font-size:11.5px;font-weight:700;letter-spacing:.04em;color:var(--muted);text-transform:uppercase}
        .form input,.form textarea{width:100%;min-height:46px;padding:10px 12px;border-radius:12px;border:1px solid var(--line);background:#fbf9f6;color:var(--ink);font:500 15px 'Montserrat',sans-serif}
        .form textarea{min-height:68px;resize:vertical}
        .form input:focus,.form textarea:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-soft);background:#fff}
        .modes{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}
        .modes button{min-height:44px;border-radius:12px;border:1px solid var(--line);background:#fff;color:var(--ink);font-size:12.5px;font-weight:700}
        .modes button.on{border-color:var(--accent);background:var(--accent);color:#fff}
        .form label.optin{display:flex;align-items:flex-start;gap:10px;margin-top:14px;font-size:12px;font-weight:500;letter-spacing:0;text-transform:none;color:var(--muted);line-height:1.45}
        .form label.optin input{flex:0 0 20px;width:20px;min-height:20px;height:20px;margin-top:1px;padding:0;accent-color:var(--accent)}
        .hp{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}
        .err{margin-top:10px;color:#c0262d;font-size:12.5px;min-height:16px;font-weight:600}
        .send{width:100%;min-height:52px;margin-top:8px;border:0;border-radius:999px;background:var(--accent);color:#fff;font:800 14px 'Montserrat',sans-serif;box-shadow:0 10px 24px rgba(0,0,0,.14)}
        .send[disabled]{opacity:.55}
        .done{text-align:center;padding:16px 4px 6px}
        .done .ok{width:68px;height:68px;margin:0 auto 12px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:var(--accent-soft);color:var(--accent-d);font-size:34px;font-weight:800}
        .done h3{font:800 20px 'Montserrat',sans-serif;color:var(--ink)}
        .done p{margin-top:8px;color:var(--muted);font-size:13.5px}
        .done strong{color:var(--ink)}

        /* Guide d'installation (partagé) en version claire */
        body .ri-box{background:#fff;border-color:var(--line);color:var(--ink);box-shadow:0 20px 50px rgba(0,0,0,.22)}
        body .ri-box h2{color:var(--ink)}
        body .ri-box li{border-top-color:var(--line)}
        body .ri-box b{color:var(--accent-d)}
        body .ri-box small{color:var(--muted)}
        body .ri-box .n{background:var(--accent);color:#fff}
        body .ri-done{background:var(--accent);border-color:var(--accent);color:#fff;font-family:'Montserrat',sans-serif}
        body .ri-close{border-color:var(--line);color:var(--ink);font-family:'Montserrat',sans-serif}
        body .ri-arrow svg{stroke:var(--accent);filter:none}
    </style>
</head>
<body{!! !empty($fromApp) ? ' class="is-app"' : '' !!}>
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

<div class="head" id="head">
    <header class="top">
        <span class="logo-ring"><img class="logo" src="{{ asset('images/restau/icon-192.png') }}" alt="Al Jazeera"></span>
        <div class="brand">
            <div class="kicker">Coffee &amp; Restaurant</div>
            <h1>Aljazeera</h1>
        </div>
    </header>
    <nav class="cats" id="chips" aria-label="Catégories"></nav>
</div>

<div class="wrap">
    <p class="lead" id="lead"></p>
    <main id="menu"></main>

    <div class="offline" id="offline">Carte enregistrée sur votre téléphone</div>

    <div class="foot">
        <div>Restaurant Al Jazeera · <a href="{{ $feed['phone_href'] }}">{{ $feed['phone'] }}</a></div>
    </div>
</div>

<div class="quick">
    <button type="button" class="chipbtn install" title="Installer l’application" aria-label="Installer l’application" id="install"@if(!empty($fromApp)) hidden @endif>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11"/><path d="M7.5 10.5L12 15l4.5-4.5"/><path d="M5 17v2a2 2 0 002 2h10a2 2 0 002-2v-2"/></svg>
    </button>
    <a class="chipbtn" href="{{ $feed['phone_href'] }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/></svg>
        <span>Appeler</span>
    </a>
    <button type="button" class="chipbtn" id="share" data-url="{{ route('restau.install.short') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
        <span>Partager</span>
    </button>
    <a class="chipbtn" id="dlCarte" href="{{ $feed['download'] }}" download="carte-restau-aljazeera.html"@if(!empty($fromApp)) hidden @endif>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/><path d="M10 13h5M10 17h5"/></svg>
        <span>La carte</span>
    </a>
</div>

<div class="cartbar" id="cartbar">
    <button type="button" class="cart-bin" id="cartBarClear" aria-label="Vider le panier">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/></svg>
    </button>
    <button type="button" class="cart-sum" id="cartSum" aria-label="Voir et modifier le panier"></button>
    <button type="button" class="cart-go" id="cartOpen">Commander</button>
</div>

<div class="dish" id="dish" aria-hidden="true">
    <div class="dish-box" role="dialog" aria-modal="true" aria-labelledby="dishName">
        <button type="button" class="dish-x" id="dishX" aria-label="Fermer">×</button>
        <div class="dish-gal" id="dishGal"></div>
        <div class="dish-dots" id="dishDots"></div>
        <div class="dish-c">
            <span class="dish-tag" id="dishTag" hidden></span>
            <h2 id="dishName"></h2>
            <div class="dish-cat" id="dishCat"></div>
            <div class="dish-price" id="dishPrice"></div>
            <p class="dish-desc" id="dishDesc"></p>
            <div class="dish-buy" id="dishBuy">
                <div class="qty">
                    <button type="button" id="dishMinus" aria-label="Moins">−</button>
                    <b id="dishQty">1</b>
                    <button type="button" id="dishPlus" aria-label="Plus">+</button>
                </div>
                <button type="button" class="dish-add" id="dishAdd">Ajouter</button>
            </div>
            <div class="dish-in" id="dishIn"></div>
        </div>
    </div>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>

<div class="sheet" id="sheet" aria-hidden="true">
    <div class="sheet-box" role="dialog" aria-modal="true" aria-labelledby="sheetTitle">
        <div class="sheet-head">
            <h2 id="sheetTitle">Ma commande</h2>
            <button type="button" class="sheet-x" id="sheetX" aria-label="Fermer">×</button>
        </div>
        <div id="orderBody">
            <div id="cartLines"></div>
            <div class="cart-total"><span>Total</span><span id="cartTotal"></span></div>
            <div class="upsell" id="upsell" hidden>
                <h4>Une boisson ou un dessert ?</h4>
                <div class="upsell-row" id="upsellRow"></div>
            </div>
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
                <label for="oNote" id="oNoteLabel">Note (facultatif)</label>
                <textarea id="oNote" name="note" maxlength="500" placeholder="Allergies, cuisson, sans oignon…"></textarea>
                <label class="optin"><input type="checkbox" name="optin" id="oOptin"> <span>J’accepte de recevoir les offres du restaurant par WhatsApp ou SMS. Je peux me désinscrire à tout moment.</span></label>
                <input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
                <div class="err" id="oErr" role="alert"></div>
                <button type="submit" class="send" id="oSend">Envoyer la commande</button>
            </form>
        </div>
        <div class="done" id="orderDone" hidden>
            <div class="ok">✓</div>
            <h3>Commande envoyée</h3>
            <p>Numéro <strong id="doneNum"></strong> · <span id="doneTotal"></span></p>
            <p>Le restaurant a bien reçu votre commande et vous contacte si besoin.</p>
            <button type="button" class="send" id="doneOk">Retour à la carte</button>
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
    var head = document.getElementById('head');
    var current = null;

    function el(tag, cls, text){
        var n = document.createElement(tag);
        if(cls) n.className = cls;
        if(text != null) n.textContent = text;
        return n;
    }
    function norm(s){ return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }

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

    /* ---------- Index des plats (photo, catégorie) ---------- */
    var index = {};
    function buildIndex(){
        index = {};
        data.universes.forEach(function(u){
            u.groups.forEach(function(g){
                var main = g.photo || u.photo || '';
                var gal = (g.gallery && g.gallery.length) ? g.gallery.slice() : (main ? [main] : []);
                if(main && gal.indexOf(main) > 0){ gal.splice(gal.indexOf(main), 1); gal.unshift(main); }
                g.items.forEach(function(it){
                    var key = it.id || (u.id + '|' + g.title + '|' + it.nom);
                    var own = it.photos && it.photos.length ? it.photos : null;
                    var photos = own || gal;
                    index[key] = {key:key, it:it, g:g, u:u, photo:(own ? own[0] : main) || photos[0] || '', photos:photos};
                });
            });
        });
    }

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
            var b = el('button', 'add', '+');
            b.type = 'button';
            b.setAttribute('aria-label', 'Ajouter ' + it.nom);
            b.addEventListener('click', function(){ setQty(it.id, 1); toast(it.nom + ' ajouté'); });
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
    var toastEl = document.getElementById('toast'), toastT = null;
    function toast(msg){
        toastEl.textContent = '✓ ' + msg;
        toastEl.classList.add('on');
        clearTimeout(toastT);
        toastT = setTimeout(function(){ toastEl.classList.remove('on'); }, 1600);
    }
    function paintUpsell(){
        var box = document.getElementById('upsell'), row = document.getElementById('upsellRow');
        row.textContent = '';
        var hasExtra = Object.keys(cart).some(function(id){ var x = index[id]; return x && (x.u.id === 'boissons' || x.u.id === 'desserts'); });
        if(hasExtra){ box.hidden = true; return; }
        var picks = [];
        Object.keys(index).forEach(function(k){
            var x = index[k];
            if(picks.length < 8 && x.it.id && x.it.amount > 0 && (x.u.id === 'boissons' || x.u.id === 'desserts') && !cart[x.it.id]) picks.push(x);
        });
        box.hidden = !picks.length;
        picks.forEach(function(x){
            var b = el('button', 'up'); b.type = 'button';
            var im = el('img'); im.src = x.photo; im.alt = ''; im.loading = 'lazy';
            b.appendChild(im);
            b.appendChild(el('span', null, x.it.nom));
            b.appendChild(el('b', null, x.it.prix));
            b.addEventListener('click', function(){ setQty(x.it.id, 1); toast(x.it.nom + ' ajouté'); });
            row.appendChild(b);
        });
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
        sum.appendChild(document.createTextNode(count + ' article' + (count > 1 ? 's' : '') + ' · '));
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
            if(index[id] && index[id].photo){ var im = el('img'); im.src = index[id].photo; im.alt = ''; line.appendChild(im); }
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
        paintUpsell();
        paintDishBuy();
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
        var away = m === 'emporter';
        document.getElementById('oNoteLabel').textContent = away ? 'Adresse exacte' : 'Note (facultatif)';
        form.note.placeholder = away ? 'Quartier, rue, n° de maison, point de repère…' : 'Allergies, cuisson, sans oignon…';
        form.note.setAttribute('autocomplete', away ? 'street-address' : 'off');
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
            note: mode === 'emporter' && form.note.value.trim() ? ('Adresse : ' + form.note.value.trim()).slice(0, 500) : form.note.value.trim(),
            optin: form.optin.checked,
            website: form.website.value,
            items: items
        };
        if(!items.length){ err.textContent = 'Votre panier est vide.'; return; }
        if(body.nom.length < 2){ err.textContent = 'Indiquez votre nom.'; form.nom.focus(); return; }
        if(!/^[0-9+().\s-]{6,30}$/.test(body.tel)){ err.textContent = 'Indiquez un numéro de téléphone valide.'; form.tel.focus(); return; }
        if(mode !== 'emporter' && !body.lieu){ err.textContent = mode === 'chambre' ? 'Indiquez votre numéro de chambre.' : 'Indiquez votre numéro de table.'; form.lieu.focus(); return; }
        if(mode === 'emporter' && form.note.value.trim().length < 5){ err.textContent = 'Indiquez votre adresse exacte.'; form.note.focus(); return; }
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

    /* ---------- Fiche plat ---------- */
    var dish = document.getElementById('dish'), gal = document.getElementById('dishGal'), dots = document.getElementById('dishDots');
    var cur = null, curQty = 1;
    function paintDishBuy(){
        if(!cur) return;
        var it = cur.it, can = !!(it.id && it.amount > 0);
        document.getElementById('dishBuy').hidden = !can;
        document.getElementById('dishQty').textContent = String(curQty);
        document.getElementById('dishAdd').textContent = 'Ajouter · ' + dh(it.amount * curQty);
        var inCart = it.id ? (cart[it.id] || 0) : 0;
        document.getElementById('dishIn').textContent = inCart ? 'Déjà ' + inCart + ' dans votre panier' : '';
    }
    function paintDots(){
        var n = gal.children.length, i = Math.round(gal.scrollLeft / Math.max(1, gal.clientWidth));
        dots.textContent = '';
        if(n < 2) return;
        for(var k = 0; k < n; k++){ var d = el('i'); if(k === i) d.className = 'on'; dots.appendChild(d); }
    }
    function openDish(key){
        var x = index[key];
        if(!x) return;
        cur = x; curQty = 1;
        gal.textContent = '';
        (x.photos.length ? x.photos : [x.photo]).forEach(function(src, i){
            if(!src) return;
            var im = el('img'); im.src = src; im.alt = x.it.nom;
            im.addEventListener('click', function(){ lbOpen(x.photos, i, x.it.nom); });
            gal.appendChild(im);
        });
        gal.scrollLeft = 0;
        paintDots();
        var tag = document.getElementById('dishTag');
        tag.hidden = !x.it.badge; tag.textContent = x.it.badge || '';
        document.getElementById('dishName').textContent = x.it.nom;
        document.getElementById('dishCat').textContent = x.u.label + ' · ' + x.g.title;
        document.getElementById('dishPrice').textContent = x.it.prix || '';
        document.getElementById('dishDesc').textContent = x.it.desc || x.g.note || '';
        paintDishBuy();
        dish.classList.add('on');
        dish.setAttribute('aria-hidden', 'false');
        document.documentElement.style.overflow = 'hidden';
    }
    function closeDish(){
        dish.classList.remove('on');
        dish.setAttribute('aria-hidden', 'true');
        if(!sheet.classList.contains('on')) document.documentElement.style.overflow = '';
        cur = null;
    }
    gal.addEventListener('scroll', function(){ window.requestAnimationFrame(paintDots); }, {passive:true});
    document.getElementById('dishX').addEventListener('click', closeDish);
    dish.addEventListener('click', function(e){ if(e.target === dish) closeDish(); });
    document.getElementById('dishMinus').addEventListener('click', function(){ curQty = Math.max(1, curQty - 1); paintDishBuy(); });
    document.getElementById('dishPlus').addEventListener('click', function(){ curQty = Math.min(20, curQty + 1); paintDishBuy(); });
    document.getElementById('dishAdd').addEventListener('click', function(){
        if(!cur || !cur.it.id) return;
        var name = cur.it.nom, q = curQty;
        setQty(cur.it.id, (cart[cur.it.id] || 0) + q);
        closeDish();
        toast(q + ' × ' + name + ' ajouté');
    });
    document.addEventListener('keydown', function(e){
        if(e.key !== 'Escape') return;
        if(lb.classList.contains('on')){ lbClose(); return; }
        if(dish.classList.contains('on')){ closeDish(); return; }
        if(sheet.classList.contains('on')) closeSheet();
    });
    document.addEventListener('keydown', function(e){
        if(!lb.classList.contains('on')) return;
        if(e.key === 'ArrowLeft'){ lbIndex--; lbShow(); }
        if(e.key === 'ArrowRight'){ lbIndex++; lbShow(); }
    });

    /* ---------- Affichage ---------- */
    function card(x){
        var c = el('article', 'card');
        c.setAttribute('data-key', x.key);
        var ph = el('div', 'card-ph');
        if(x.photo){ var im = el('img'); im.src = x.photo; im.alt = x.it.nom; im.loading = 'lazy'; im.decoding = 'async'; ph.appendChild(im); }
        if(x.it.badge) ph.appendChild(el('span', 'card-tag', x.it.badge));
        c.appendChild(ph);
        var b = el('div', 'card-b');
        b.appendChild(el('h3', null, x.it.nom));
        var f = el('div', 'card-f');
        f.appendChild(el('span', 'card-price', x.it.prix || ''));
        if(x.it.id && x.it.amount > 0){
            var row = el('div', 'add-row');
            row.setAttribute('data-add', x.it.id);
            f.appendChild(row);
            paintAdd(row, x.it);
        }
        b.appendChild(f);
        c.appendChild(b);
        c.addEventListener('click', function(e){
            if(e.target.closest('[data-add]')) return;
            openDish(x.key);
        });
        return c;
    }
    function keyOf(u, g, it){ return it.id || (u.id + '|' + g.title + '|' + it.nom); }
    /* « Nos suggestions » = une catégorie à part : chaque catégorie n'affiche que ses propres plats */
    var SUGG = '__sugg', suggPicks = [];
    function pickSugg(){
        suggPicks = [];
        Object.keys(index).forEach(function(k){ var x = index[k]; if(x.it.badge && suggPicks.length < 12) suggPicks.push(x); });
    }
    function markChips(id, scroll){
        Array.prototype.forEach.call(chips.children, function(c){
            var on = c.getAttribute('data-id') === id;
            c.classList.toggle('on', on);
            c.setAttribute('aria-pressed', on ? 'true' : 'false');
            if(on && chips.scrollWidth > chips.clientWidth){
                var dx = c.getBoundingClientRect().left - chips.getBoundingClientRect().left - (chips.clientWidth - c.offsetWidth) / 2;
                chips.scrollTo({left: chips.scrollLeft + dx, behavior: scroll ? 'smooth' : 'auto'});
            }
        });
    }
    function goTop(){
        var y = lead.getBoundingClientRect().top + window.pageYOffset - head.offsetHeight - 6;
        window.scrollTo({top: Math.max(0, y), behavior: 'smooth'});
    }
    function renderMenu(id, scroll){
        if(id === SUGG && suggPicks.length){
            current = SUGG;
            try{ localStorage.setItem(LAST, SUGG); }catch(e){}
            markChips(SUGG, scroll);
            lead.textContent = '';
            lead.appendChild(el('span', 'lead-s', 'Sélection du chef'));
            lead.appendChild(el('span', 'lead-k', 'Nos suggestions'));
            lead.appendChild(el('span', 'lead-t', 'Les spécialités du chef et les plats du jour.'));
            menu.textContent = '';
            var sg = el('div', 'grid');
            suggPicks.forEach(function(x){ sg.appendChild(card(x)); });
            menu.appendChild(sg);
            if(scroll) goTop();
            return;
        }
        var u = data.universes.filter(function(x){ return x.id === id; })[0] || data.universes[0];
        if(!u) return;
        current = u.id;
        try{ localStorage.setItem(LAST, u.id); }catch(e){}
        markChips(u.id, scroll);
        lead.textContent = '';
        var n = 0; u.groups.forEach(function(g){ n += g.items.length; });
        lead.appendChild(el('span', 'lead-s', 'Notre carte · ' + n + ' choix'));
        lead.appendChild(el('span', 'lead-k', u.label));
        if(u.lead) lead.appendChild(el('span', 'lead-t', u.lead));
        menu.textContent = '';
        u.groups.forEach(function(g){
            var box = el('section', 'group');
            var head = el('div', 'group-h');
            head.appendChild(el('h2', null, g.title));
            head.appendChild(el('span', null, g.items.length + ' choix'));
            box.appendChild(head);
            if(g.note) box.appendChild(el('p', 'group-note', g.note));
            var grid = el('div', 'grid');
            g.items.forEach(function(it){ var x = index[keyOf(u, g, it)]; if(x) grid.appendChild(card(x)); });
            box.appendChild(grid);
            menu.appendChild(box);
        });
        if(scroll) goTop();
    }
    function refresh(){ renderMenu(current); }
    function addChip(id, label, photo, star){
        var c = el('button', 'cat' + (star ? ' cat-star' : ''));
        c.type = 'button';
        c.setAttribute('data-id', id);
        var ph = el('span', 'cat-ph');
        if(star) ph.appendChild(el('i', 'cat-ic', '★'));
        else if(photo){ var im = el('img'); im.src = photo; im.alt = ''; ph.appendChild(im); }
        c.appendChild(ph);
        c.appendChild(el('span', 'cat-n', label));
        c.addEventListener('click', function(){ renderMenu(id, true); });
        chips.appendChild(c);
    }
    function renderAll(){
        buildIndex();
        pickSugg();
        chips.textContent = '';
        if(suggPicks.length) addChip(SUGG, 'Suggestions', '', true);
        data.universes.forEach(function(u){ addChip(u.id, u.label, u.photo, false); });
        var last = null;
        try{ last = localStorage.getItem(LAST); }catch(e){}
        current = current || last || (suggPicks.length ? SUGG : (data.universes[0] && data.universes[0].id));
        refresh();
        paintCart();
    }
    renderAll();

    if('IntersectionObserver' in window){
        var sentinel = el('div'); sentinel.style.height = '1px';
        head.parentNode.insertBefore(sentinel, head);
        new IntersectionObserver(function(entries){
            head.classList.toggle('stuck', !entries[0].isIntersecting);
        }).observe(sentinel);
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
    function hideInstall(){
        document.body.classList.add('is-app');
        btn.hidden = true;
        document.getElementById('dlCarte').hidden = true;
    }
    if(RI.standalone()) hideInstall();
    RI.bind(btn);
    RI.onInstalled(hideInstall);
    RI.whenInstalled(hideInstall);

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
})();
</script>
</body>
</html>

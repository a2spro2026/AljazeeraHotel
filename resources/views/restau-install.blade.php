<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Installer l’app · Restaurant Aljazeera</title>
    <meta name="description" content="Installez gratuitement l’app du Restaurant Aljazeera : la carte avec photos et prix, et la commande depuis votre téléphone ou tablette.">
    <meta name="theme-color" content="#2a0d12">
    <link rel="canonical" href="{{ route('restau.install') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Restaurant Aljazeera">
    <meta property="og:locale" content="fr_FR">
    <meta property="og:title" content="Installez l’app du Restaurant Aljazeera">
    <meta property="og:description" content="Gratuite, sans store, en un toucher : la carte avec photos et prix, et la commande depuis votre mobile ou tablette.">
    <meta property="og:url" content="{{ route('restau.install') }}">
    <meta property="og:image" content="{{ url('images/restau/share-app.jpg') }}?v=1">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Installer l’app du Restaurant Aljazeera">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Installez l’app du Restaurant Aljazeera">
    <meta name="twitter:description" content="Gratuite, sans store, en un toucher.">
    <meta name="twitter:image" content="{{ url('images/restau/share-app.jpg') }}?v=1">
    <link rel="manifest" href="{{ route('restau.manifest') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/restau/icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/restau/icon-192.png') }}">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Restau Aljazeera">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0;-webkit-tap-highlight-color:transparent}
        body{
            min-height:100vh;color:#f7ecd4;font-family:'Montserrat',system-ui,sans-serif;line-height:1.5;
            background:radial-gradient(circle at 50% 0%,rgba(212,175,55,.18),transparent 50%),linear-gradient(180deg,#3a1014 0%,#1a090c 50%,#12070a 100%);
            background-attachment:fixed;
            padding:env(safe-area-inset-top) 0 env(safe-area-inset-bottom);
        }
        a{color:inherit;text-decoration:none}
        button{font:inherit;color:inherit;cursor:pointer}
        .wrap{max-width:460px;margin:0 auto;padding:26px 20px 34px;text-align:center}
        .badge{position:relative;width:168px;height:168px;margin:0 auto}
        .badge::before{content:"";position:absolute;inset:-14px;border-radius:50%;background:radial-gradient(circle,rgba(243,212,138,.32),transparent 68%);animation:glow 3.2s ease-in-out infinite}
        .badge img{position:relative;width:100%;height:100%;display:block;filter:drop-shadow(0 6px 18px rgba(0,0,0,.5))}
        @keyframes glow{50%{transform:scale(1.08);opacity:.6}}
        .kicker{margin-top:10px;color:#e4c27a;font:700 10px 'Cinzel',serif;letter-spacing:.28em;text-transform:uppercase}
        h1{margin-top:4px;line-height:1}
        h1 em{display:block;font:italic 600 30px/1 'Cormorant Garamond',serif;color:#f3d48a}
        h1 strong{display:block;margin-top:2px;font:700 38px/1.05 'Cinzel',serif;letter-spacing:.12em;color:#f6e2a8}
        .lead{margin:12px auto 0;max-width:340px;color:#e7d3a1;font:italic 500 18px/1.35 'Cormorant Garamond',serif}
        .card{margin:20px 0 0;padding:6px 16px;border:1px solid rgba(201,161,90,.55);border-radius:16px;background:rgba(20,8,10,.55);text-align:left}
        .feat{display:flex;align-items:center;gap:12px;padding:11px 0;border-top:1px solid rgba(201,161,90,.16);font-size:13px;color:#f3e6c4}
        .feat:first-child{border-top:0}
        .feat i{flex:0 0 36px;height:36px;border-radius:50%;display:grid;place-items:center;border:1px solid #e9c97d;background:rgba(240,215,160,.1)}
        .feat svg{width:18px;height:18px;stroke:#f3d48a;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .feat b{display:block;color:#fbe3a3;font-weight:600}
        .feat span{color:#d8c8a8;font-size:12px}
        .cta{
            position:relative;overflow:hidden;display:flex;align-items:center;justify-content:center;gap:10px;width:100%;min-height:58px;margin-top:22px;
            border:1px solid #fff1c9;border-radius:999px;background:linear-gradient(180deg,#f8e6ac,#d9b05c 55%,#b98a3a);color:#2a0d12;
            font:700 13px 'Cinzel',serif;letter-spacing:.12em;text-transform:uppercase;box-shadow:0 8px 26px rgba(217,176,92,.35),0 0 0 4px rgba(240,215,160,.12)
        }
        .cta svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
        .cta::after{content:"";position:absolute;top:0;bottom:0;width:40%;left:-60%;background:linear-gradient(100deg,transparent,rgba(255,255,255,.55),transparent);animation:shine 2.8s ease-in-out infinite}
        @keyframes shine{60%,100%{left:120%}}
        .cta[disabled]{opacity:.7}
        .meta{margin-top:10px;color:#c9b48a;font-size:11px;letter-spacing:.04em}
        .alt{display:inline-block;margin-top:16px;padding:8px 14px;border:1px solid rgba(233,201,125,.6);border-radius:999px;color:#fff1c9;font:700 10px 'Cinzel',serif;letter-spacing:.1em;text-transform:uppercase}
        .done{display:none;margin-top:22px;padding:18px 16px;border:1px solid #e9c97d;border-radius:16px;background:rgba(240,215,160,.1)}
        .done b{display:block;font:700 15px 'Cinzel',serif;letter-spacing:.08em;color:#fbe3a3}
        .done p{margin-top:4px;font-size:13px;color:#f3e6c4}
        .done svg{width:42px;height:42px;stroke:#f3d48a;fill:none;stroke-width:2;margin-bottom:6px}
        body.is-done .done{display:block}
        body.is-done .cta,body.is-done .meta{display:none}
        .qr{display:none;margin-top:22px;padding:16px;border:1px solid rgba(201,161,90,.55);border-radius:16px;background:rgba(20,8,10,.55)}
        .qr img{width:190px;height:190px;border-radius:10px;background:#fff;padding:8px}
        .qr p{margin-top:8px;font-size:12px;color:#e7d3a1}
        body.is-desktop .qr{display:block}
        .foot{margin-top:26px;color:#c9b48a;font-size:11px}

    </style>
</head>
<body>
<div class="wrap">
    <div class="badge"><img src="{{ asset('images/restau/icon-512.png') }}" alt="Restaurant Aljazeera"></div>
    <div class="kicker">Al Jazeera Coffee &amp; Restaurant</div>
    <h1><em>Restaurant</em><strong>Aljazeera</strong></h1>
    <p class="lead">Notre carte et la commande, directement sur votre téléphone ou tablette.</p>

    <div class="card">
        <div class="feat">
            <i><svg viewBox="0 0 24 24"><path d="M4 5h16v14H4z"/><path d="M4 15l4-4 4 4 3-3 5 5"/><circle cx="15.5" cy="9" r="1.5"/></svg></i>
            <div><b>Toute la carte en photos</b><span>{{ $count }} plats avec leurs prix, toujours à jour</span></div>
        </div>
        <div class="feat">
            <i><svg viewBox="0 0 24 24"><path d="M6 7h12l-1 13H7z"/><path d="M9 7a3 3 0 016 0"/></svg></i>
            <div><b>Commandez en quelques touches</b><span>Depuis votre chambre ou votre table</span></div>
        </div>
        <div class="feat">
            <i><svg viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z"/><path d="M9 12l2 2 4-4"/></svg></i>
            <div><b>Gratuite, légère, sans store</b><span>Aucun compte, fonctionne même sans réseau</span></div>
        </div>
    </div>

    <button type="button" class="cta" id="installBtn">
        <svg viewBox="0 0 24 24"><path d="M12 4v11"/><path d="M7 11l5 5 5-5"/><path d="M5 20h14"/></svg>
        <span id="installLabel">Installer l’app</span>
    </button>
    <div class="meta" id="installMeta">Gratuit · iPhone, iPad et Android</div>

    <div class="done" id="done">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M7.5 12.5l3 3 6-6"/></svg>
        <b>L’app est installée</b>
        <p>Retrouvez l’icône « Restau Aljazeera » sur votre écran d’accueil.</p>
        <a class="alt" href="{{ route('restau.app') }}">Ouvrir l’app</a>
    </div>

    <div class="qr">
        <img src="{{ asset('images/restau/qr-app.png') }}" alt="QR code de l’app">
        <p>Scannez avec l’appareil photo de votre téléphone</p>
    </div>

    <a class="alt" href="{{ route('restau.app') }}">Voir la carte sans installer</a>
    <div class="foot">Restaurant Al Jazeera · <a href="{{ $phoneHref }}">{{ $phone }}</a></div>
</div>

@include('partials.restau-install-kit')
<script>
(function(){
    var RI = window.RestauInstall;
    if(RI.standalone()){ location.replace(@json(route('restau.app'))); return; }
    if(!RI.isIOS && !RI.isAndroid && !/mobile|tablet/i.test(navigator.userAgent)) document.body.classList.add('is-desktop');

    var btn = document.getElementById('installBtn');
    var label = document.getElementById('installLabel');
    var meta = document.getElementById('installMeta');
    if(RI.isIOS) meta.textContent = RI.inApp ? 'Ouvrez la page dans Safari pour installer' : 'Gratuit · ajout à l’écran d’accueil';
    else if(RI.isAndroid && RI.inApp){ label.textContent = 'Ouvrir dans Chrome'; meta.textContent = 'Puis touchez « Installer l’app »'; }
    else if(RI.viaChrome){ label.textContent = 'Installer maintenant'; meta.textContent = 'Touchez, puis confirmez « Installer »'; }
    else meta.textContent = 'Gratuit · un toucher, puis « Installer »';

    RI.bind(btn);
    RI.onInstalled(function(){ document.body.classList.add('is-done'); });
    RI.whenInstalled(function(){ document.body.classList.add('is-done'); });

    if('serviceWorker' in navigator){
        window.addEventListener('load', function(){
            navigator.serviceWorker.register('/restau-aljazeera-sw.js', {scope:'/restau-aljazeera'}).catch(function(){});
        });
    }
})();
</script>

</body>
</html>

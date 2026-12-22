<style>
    .ri-guide{position:fixed;inset:0;z-index:120;display:none;align-items:flex-end;justify-content:center;background:rgba(8,4,5,.72);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}
    .ri-guide.on{display:flex}
    .ri-guide.top{align-items:flex-start}
    .ri-box{position:relative;width:100%;max-width:460px;margin:0 10px calc(96px + env(safe-area-inset-bottom));padding:20px 18px 16px;border:1px solid #e9c97d;border-radius:20px;
        background:linear-gradient(180deg,#3a1014,#1d0a0d);box-shadow:0 20px 50px rgba(0,0,0,.6);animation:riUp .35s ease-out;color:#f3e6c4;font-family:'Montserrat',system-ui,sans-serif}
    .ri-guide.top .ri-box{margin:calc(70px + env(safe-area-inset-top)) 10px 0}
    @keyframes riUp{from{transform:translateY(30px);opacity:0}}
    .ri-box h2{font:700 15px 'Cinzel',serif;letter-spacing:.08em;color:#fbe3a3;text-align:center}
    .ri-box ol{list-style:none;margin-top:12px}
    .ri-box li{display:flex;align-items:center;gap:12px;padding:10px 0;border-top:1px solid rgba(201,161,90,.18);font-size:14px;text-align:left}
    .ri-box li:first-child{border-top:0}
    .ri-box .n{flex:0 0 28px;height:28px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(180deg,#f8e6ac,#c4943f);color:#2a0d12;font:700 13px 'Montserrat',sans-serif}
    .ri-box .ic{display:inline-grid;place-items:center;width:30px;height:30px;margin:0 2px;border-radius:8px;background:#f7f2e8;vertical-align:middle}
    .ri-box .ic svg{width:18px;height:18px;stroke:#1a73e8;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
    .ri-box b{color:#fbe3a3}
    .ri-box small{color:#c9b48a}
    .ri-close{display:block;width:100%;margin-top:10px;min-height:44px;border:1px solid rgba(233,201,125,.6);border-radius:999px;background:none;color:#fff1c9;font:700 10px 'Cinzel',serif;letter-spacing:.12em;text-transform:uppercase;cursor:pointer}
    .ri-arrow{position:fixed;left:50%;bottom:calc(14px + env(safe-area-inset-bottom));z-index:121;display:none;width:54px;height:72px;margin-left:-27px;animation:riBob 1.1s ease-in-out infinite;pointer-events:none}
    .ri-arrow svg{width:100%;height:100%;stroke:#f3d48a;fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round;filter:drop-shadow(0 0 8px rgba(243,212,138,.8))}
    .ri-arrow.right{left:auto;right:10px;margin:0}
    .ri-arrow.up{top:calc(6px + env(safe-area-inset-top));bottom:auto;left:auto;right:14px;margin:0;transform:rotate(180deg)}
    .ri-guide.on ~ .ri-arrow.show{display:block}
    @keyframes riBob{50%{translate:0 10px}}
    .ri-busy{opacity:.75;pointer-events:none}
</style>
<div class="ri-guide" id="riGuide" role="dialog" aria-modal="true" aria-labelledby="riTitle">
    <div class="ri-box">
        <h2 id="riTitle"></h2>
        <ol id="riSteps"></ol>
        <button type="button" class="ri-close" id="riClose">J’ai compris</button>
    </div>
</div>
<div class="ri-arrow" id="riArrow" aria-hidden="true"><svg viewBox="0 0 54 72"><path d="M27 4v58"/><path d="M10 46l17 18 17-18"/></svg></div>
<script>
window.RestauInstall = (function(){
    var ua = navigator.userAgent || '';
    var isIOS = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var isIPad = /ipad/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var isAndroid = /android/i.test(ua);
    var inApp = /FBAN|FBAV|FB_IAB|Instagram|Line\/|Snapchat|TikTok|musical_ly|; wv\)/i.test(ua);
    var installUrl = @json(route('restau.install'));
    var deferred = null, waiters = [], doneHandlers = [];

    function standalone(){ return (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true; }
    window.addEventListener('beforeinstallprompt', function(e){
        e.preventDefault();
        deferred = e;
        waiters.splice(0).forEach(function(fn){ fn(); });
    });
    var FLAG = 'restau_installed';
    function remember(){ try{ localStorage.setItem(FLAG, '1'); }catch(e){} }
    doneHandlers.push(remember);
    window.addEventListener('appinstalled', function(){ deferred = null; closeGuide(); doneHandlers.forEach(function(fn){ fn(); }); });

    var ICON_SHARE = '<span class="ic"><svg viewBox="0 0 24 24"><path d="M12 15V3"/><path d="M8 7l4-4 4 4"/><path d="M6 11H5v10h14V11h-1"/></svg></span>';
    var ICON_ADD = '<span class="ic"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8"/></svg></span>';
    var ICON_MORE = '<span class="ic"><svg viewBox="0 0 24 24"><circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/></svg></span>';
    var ICON_MENU = '<span class="ic"><svg viewBox="0 0 24 24"><circle cx="12" cy="5" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="12" cy="19" r="1.4"/></svg></span>';

    function li(n, html){ return '<li><span class="n">' + n + '</span><div>' + html + '</div></li>'; }
    function openGuide(title, html, arrow){
        document.getElementById('riTitle').textContent = title;
        document.getElementById('riSteps').innerHTML = html;
        var g = document.getElementById('riGuide');
        g.classList.toggle('top', arrow === 'up');
        document.getElementById('riArrow').className = 'ri-arrow' + (arrow ? ' show ' + arrow : '');
        g.classList.add('on');
    }
    function closeGuide(){ var g = document.getElementById('riGuide'); if(g) g.classList.remove('on'); }
    document.getElementById('riClose').addEventListener('click', closeGuide);
    document.getElementById('riGuide').addEventListener('click', function(e){ if(e.target === this) closeGuide(); });

    function guide(){
        if(isIOS){
            if(inApp){
                openGuide('Ouvrez d’abord Safari',
                    li(1, 'Touchez ' + ICON_MORE + ' en haut de l’écran') +
                    li(2, 'Choisissez <b>« Ouvrir dans Safari »</b>'), 'up');
                return;
            }
            openGuide('Dernière étape sur iPhone',
                li(1, 'Touchez ' + ICON_SHARE + (isIPad ? ' en haut à droite' : ' en bas de l’écran') + '<br><small>Pas visible ? Touchez d’abord ' + ICON_MORE + '</small>') +
                li(2, 'Touchez ' + ICON_ADD + ' <b>« Sur l’écran d’accueil »</b> puis <b>« Ajouter »</b>'),
                isIPad ? 'up' : 'down');
            return;
        }
        if(isAndroid){
            openGuide('Installer depuis Chrome',
                li(1, 'Touchez ' + ICON_MENU + ' en haut à droite') +
                li(2, 'Choisissez <b>« Installer l’application »</b><br><small>ou « Ajouter à l’écran d’accueil »</small>') +
                li(3, 'Confirmez avec <b>« Installer »</b> ou <b>« Ajouter »</b>'), 'up');
            return;
        }
        openGuide('Installer sur cet ordinateur',
            li(1, 'Cliquez sur l’icône d’installation dans la barre d’adresse') +
            li(2, 'Ou scannez le QR code avec votre téléphone'), null);
    }

    function prompt(){
        var p = deferred;
        deferred = null;
        p.prompt();
        return p.userChoice.then(function(choice){
            if(choice && choice.outcome === 'accepted') doneHandlers.forEach(function(fn){ fn(); });
        }).catch(function(){});
    }

    var viaChrome = /[?&]chrome=1\b/.test(location.search);

    function installedApp(){
        if(!navigator.getInstalledRelatedApps) return Promise.resolve(false);
        return navigator.getInstalledRelatedApps().then(function(list){ return !!(list && list.length); }).catch(function(){ return false; });
    }

    /* Ouvre la même page dans le vrai Chrome (WhatsApp, Facebook, etc. ouvrent un mini-navigateur qui ne sait pas installer). */
    function openInChrome(){
        var target = location.host + location.pathname + (location.search ? location.search + '&' : '?') + 'chrome=1';
        location.href = 'intent://' + target + '#Intent;scheme=https;package=com.android.chrome;S.browser_fallback_url=' + encodeURIComponent(location.href) + ';end';
    }

    function alreadyInstalled(){
        openGuide('L’app est déjà installée',
            '<li><div>L’icône <b>Restau Aljazeera</b> est déjà sur votre téléphone.<br><small>Cherchez-la dans vos applications, ou ouvrez-la ici :</small></div></li>' +
            '<li><div><a href="' + @json(route('restau.app')) + '" style="color:#fbe3a3;font-weight:700">Ouvrir l’app Restau Aljazeera</a></div></li>', null);
    }

    function run(btn){
        if(deferred) return prompt();
        if(isIOS) return guide();
        if(isAndroid && inApp) return openInChrome();
        /* Chrome peut annoncer l'installation une seconde après l'ouverture : on attend un peu avant de chercher une autre solution. */
        if(btn) btn.classList.add('ri-busy');
        var settled = false;
        function free(){ if(btn) btn.classList.remove('ri-busy'); }
        var timer = setTimeout(function(){
            if(settled) return;
            settled = true;
            free();
            installedApp().then(function(yes){
                if(yes) return alreadyInstalled();
                if(isAndroid && !viaChrome && !/SamsungBrowser|Firefox|EdgA|OPR\//.test(ua)) return openInChrome();
                guide();
            });
        }, 2500);
        waiters.push(function(){ if(settled) return; settled = true; clearTimeout(timer); free(); prompt(); });
    }

    return {
        isIOS: isIOS, isAndroid: isAndroid, inApp: inApp, standalone: standalone, viaChrome: viaChrome,
        bind: function(btn){ btn.addEventListener('click', function(){ run(btn); }); },
        onInstalled: function(fn){ doneHandlers.push(fn); },
        /* Android sait dire si l'app est installée ; ailleurs on se fie au souvenir de l'installation. */
        whenInstalled: function(fn){
            if(standalone()) return fn();
            if(navigator.getInstalledRelatedApps){
                installedApp().then(function(yes){
                    try{ yes ? localStorage.setItem(FLAG, '1') : localStorage.removeItem(FLAG); }catch(e){}
                    if(yes) fn();
                });
                return;
            }
            try{ if(localStorage.getItem(FLAG) === '1') fn(); }catch(e){}
        }
    };
})();
</script>

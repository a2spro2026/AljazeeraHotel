(function () {
    if (!('serviceWorker' in navigator)) return;

    var swUrl = (document.currentScript && document.currentScript.getAttribute('data-sw')) || '/sw.js';

    window.addEventListener('load', function () {
        navigator.serviceWorker.register(swUrl).catch(function () {});
    });

    var deferredPrompt = null;
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        var btn = document.getElementById('ajPwaInstall');
        if (btn) btn.hidden = false;
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        var btn = document.getElementById('ajPwaInstall');
        if (btn) btn.hidden = true;
    });

    document.addEventListener('click', function (ev) {
        var t = ev.target && ev.target.closest ? ev.target.closest('#ajPwaInstall') : null;
        if (!t || !deferredPrompt) return;
        ev.preventDefault();
        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
            deferredPrompt = null;
            t.hidden = true;
        });
    });
})();

@if(session('staff_welcome'))
@php
    $swText = (string) session('staff_welcome');
    $swHello = '';
    $swTitle = $swText;
    $swBody = '';
    if (preg_match('/^(Bonjour.*?),\s+(bienvenue.*?)\.\s+(.+)$/su', $swText, $swParts)) {
        [, $swHello, $swTitle, $swBody] = $swParts;
        $swTitle = mb_strtoupper(mb_substr($swTitle, 0, 1)).mb_substr($swTitle, 1);
    }
@endphp
<style>
#staffWelcome,#staffWelcome *{box-sizing:border-box;margin:0}
#staffWelcome{position:fixed;inset:0;z-index:100050;display:flex;align-items:center;justify-content:center;padding:20px;background:radial-gradient(circle,rgba(10,23,54,.45),rgba(4,10,26,.72));backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px);font-family:'Montserrat',sans-serif;animation:swFade .35s ease both;transition:opacity .4s ease}
#staffWelcome.is-out{opacity:0;pointer-events:none}
#staffWelcome .sw-card{position:relative;isolation:isolate;overflow:hidden;width:min(460px,100%);padding:38px 36px 34px;text-align:center;color:#fff;border-radius:26px;border:1px solid rgba(233,203,133,.6);background:radial-gradient(circle at 50% 0%,rgba(233,203,133,.28),transparent 52%),linear-gradient(160deg,#1a3166 0%,#0b1838 55%,#060d22 100%);box-shadow:0 40px 90px rgba(0,0,0,.55),0 0 60px rgba(233,203,133,.16);animation:swIn .6s cubic-bezier(.2,.9,.3,1.15) both}
#staffWelcome .sw-card::before{content:'';position:absolute;inset:10px;z-index:-1;border:1px solid rgba(233,203,133,.22);border-radius:18px;pointer-events:none}
#staffWelcome .sw-logo{display:block;width:64px;height:80px;margin:0 auto 16px;object-fit:cover;border-radius:14px;border:1px solid rgba(233,203,133,.6);box-shadow:0 0 0 6px rgba(233,203,133,.1),0 12px 28px rgba(0,0,0,.45)}
#staffWelcome .sw-brand{font:700 11px/1.2 'Cinzel',serif;letter-spacing:.28em;color:#e9cb85}
#staffWelcome .sw-stars{margin-top:8px;font-size:11px;line-height:1;letter-spacing:6px;color:#e9cb85}
#staffWelcome .sw-hello{margin-top:22px;font:700 28px/1.15 'Cormorant Garamond',Georgia,serif;letter-spacing:.03em;color:#fff;overflow-wrap:anywhere}
#staffWelcome .sw-title{margin-top:10px;font:700 12px/1.5 'Montserrat',sans-serif;letter-spacing:.14em;color:#f0d593}
#staffWelcome .sw-line{display:flex;align-items:center;justify-content:center;gap:10px;margin:18px auto}
#staffWelcome .sw-line::before,#staffWelcome .sw-line::after{content:'';width:70px;height:1px;background:linear-gradient(90deg,transparent,#e9cb85)}
#staffWelcome .sw-line::after{transform:scaleX(-1)}
#staffWelcome .sw-line i{width:7px;height:7px;background:#e9cb85;transform:rotate(45deg)}
#staffWelcome .sw-body{font:500 12.5px/1.75 'Montserrat',sans-serif;letter-spacing:.03em;color:rgba(255,255,255,.85)}
#staffWelcome .sw-go{display:inline-flex;align-items:center;justify-content:center;gap:10px;height:44px;margin-top:24px;padding:0 30px;border:0;border-radius:999px;cursor:pointer;background:linear-gradient(135deg,#f6dc96,#c59a4a);color:#1a1304;font:700 12px 'Montserrat',sans-serif;letter-spacing:.14em;box-shadow:0 10px 22px rgba(197,154,74,.3);transition:transform .15s,filter .15s}
#staffWelcome .sw-go:hover{transform:translateY(-1px);filter:brightness(1.07)}
#staffWelcome .sw-go:focus-visible{outline:3px solid rgba(255,255,255,.8);outline-offset:3px}
#staffWelcome .sw-bar{position:absolute;left:0;bottom:0;height:3px;width:100%;background:linear-gradient(90deg,#c59a4a,#f6dc96);transform-origin:left;animation:swBar 6s linear forwards}
#staffWelcome .sw-card:hover .sw-bar{animation-play-state:paused}
@keyframes swFade{from{opacity:0}to{opacity:1}}
@keyframes swIn{from{opacity:0;transform:translateY(24px) scale(.92)}to{opacity:1;transform:none}}
@keyframes swBar{from{transform:scaleX(1)}to{transform:scaleX(0)}}
@media(max-width:480px){#staffWelcome .sw-card{padding:30px 24px 28px}#staffWelcome .sw-hello{font-size:23px}}
@media(prefers-reduced-motion:reduce){#staffWelcome,#staffWelcome .sw-card{animation:none}}
@media print{#staffWelcome{display:none}}
</style>
<div id="staffWelcome" role="dialog" aria-modal="true" aria-labelledby="swHello">
    <div class="sw-card">
        <img class="sw-logo" src="{{ asset('images/logo-login.png') }}" alt="" width="64" height="80">
        <div class="sw-brand">Al Jazeera Hotel</div>
        <div class="sw-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
        @if($swHello !== '')
            <div class="sw-hello" id="swHello">{{ $swHello }}</div>
            <div class="sw-title">{{ $swTitle }}</div>
            <div class="sw-line" aria-hidden="true"><i></i></div>
            <div class="sw-body">{{ $swBody }}</div>
        @else
            <div class="sw-line" aria-hidden="true"><i></i></div>
            <div class="sw-body" id="swHello">{{ $swTitle }}</div>
        @endif
        <button type="button" class="sw-go">Commencer <span aria-hidden="true">&rarr;</span></button>
        <div class="sw-bar" aria-hidden="true"></div>
    </div>
</div>
<script>
(function(){
    const el=document.getElementById('staffWelcome');
    if(!el)return;
    let closed=false;
    const close=()=>{
        if(closed)return;
        closed=true;
        document.removeEventListener('keydown',onKey,true);
        el.classList.add('is-out');
        setTimeout(()=>el.remove(),420);
    };
    const onKey=e=>{if(e.key==='Escape'||e.key==='Enter'){e.preventDefault();e.stopPropagation();close();}};
    el.addEventListener('click',close);
    document.addEventListener('keydown',onKey,true);
    el.querySelector('.sw-bar').addEventListener('animationend',close);
    // Filet de sécurité si les animations sont désactivées.
    if(!el.querySelector('.sw-bar').getAnimations?.().length)setTimeout(close,6000);
})();
</script>
@endif

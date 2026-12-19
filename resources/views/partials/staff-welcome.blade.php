@if(session('staff_welcome'))
<div id="staffWelcome" role="status" style="position:fixed;top:18px;left:50%;transform:translateX(-50%);z-index:100050;max-width:min(560px,92vw);padding:14px 18px;border-radius:14px;background:linear-gradient(135deg,#0a1736,#14315f);color:#fff;box-shadow:0 14px 36px rgba(6,15,36,.28);border:1px solid rgba(212,176,106,.45);font:600 14px/1.45 Montserrat,sans-serif">
    <div style="font:700 12px/1 Cinzel,serif;letter-spacing:.16em;text-transform:uppercase;color:#e8c978;margin-bottom:6px">Al Jazeera Hotel</div>
    <div>{{ session('staff_welcome') }}</div>
</div>
<script>
(function(){
    const el=document.getElementById('staffWelcome');
    if(!el)return;
    setTimeout(()=>{el.style.transition='opacity .35s';el.style.opacity='0';setTimeout(()=>el.remove(),380);},7000);
    el.addEventListener('click',()=>el.remove());
})();
</script>
@endif

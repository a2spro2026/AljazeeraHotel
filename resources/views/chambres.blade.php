@extends('layouts.app')
@section('title','Chambres')
@push('styles')
<style>
    body.page-chambres{background:var(--surface)}
    .ch-page{padding-top:0;background:var(--surface)}

    .ch-hero{
        position:relative;min-height:auto;
        background:
            linear-gradient(135deg,#0a1736 0%,#0f2a5c 45%,#1a3a6e 100%);
        border-bottom:1px solid rgba(197,160,89,.35);
        overflow:hidden;
    }
    .ch-hero::before{
        content:'';position:absolute;inset:0;pointer-events:none;
        background:
            radial-gradient(ellipse 60% 80% at 90% 20%,rgba(212,176,106,.18),transparent 55%),
            radial-gradient(ellipse 50% 60% at 10% 80%,rgba(197,160,89,.1),transparent 50%);
    }
    .ch-hero::after{
        content:'';position:absolute;left:0;right:0;bottom:0;height:1px;pointer-events:none;
        background:linear-gradient(90deg,transparent,var(--gold),transparent);
    }
    .ch-hero-inner{
        position:relative;z-index:2;width:100%;max-width:var(--content-max);
        margin:0 auto;padding:56px clamp(20px,4vw,48px) 48px;text-align:center;
    }
    .ch-hero-eyebrow{
        display:inline-block;font-size:12px;letter-spacing:4px;text-transform:uppercase;
        color:var(--gold-light);margin-bottom:14px;font-weight:600;
    }
    .ch-hero-eyebrow::before{display:none}
    .ch-hero h1{
        font-family:'Cormorant Garamond',serif;
        font-size:clamp(30px,4vw,48px);color:#fff;line-height:1.2;margin:0 0 12px;
        letter-spacing:2px;
    }
    .ch-hero h1 em{font-style:italic;color:var(--gold-light)}
    .ch-hero-sub{
        font-size:clamp(14px,1.4vw,16px);color:rgba(255,255,255,.82);
        max-width:560px;line-height:1.65;margin:0 auto;
    }
    .ch-hero-actions{margin-top:22px}
    .ch-hero-back{
        display:inline-flex;align-items:center;gap:8px;
        color:rgba(255,255,255,.75);font-size:12px;font-weight:600;
        letter-spacing:1px;text-transform:uppercase;
        border:1px solid rgba(197,160,89,.35);padding:10px 18px;border-radius:40px;
        transition:color .2s,border-color .2s,background .2s;
    }
    .ch-hero-back:hover{color:#fff;border-color:var(--gold);background:rgba(197,160,89,.12)}

    .ch-body{max-width:100%;margin:0 auto;padding:48px clamp(10px,2vw,28px) 80px;width:100%}
    @media(max-width:860px){.ch-body{padding:32px 12px 60px}}

    .ch-stats{
        display:flex;flex-wrap:wrap;gap:14px;margin-bottom:40px;
    }
    .ch-stat{
        flex:1;min-width:140px;padding:18px 20px;background:var(--white);
        border:1px solid rgba(197,160,89,.18);border-radius:12px;
        box-shadow:0 4px 20px rgba(0,0,0,.05);text-align:center;
    }
    .ch-stat b{display:block;font-family:'Cormorant Garamond',serif;font-size:32px;color:var(--navy-mid);line-height:1}
    .ch-stat span{font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--gold)}

    .ch-frames{
        display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:clamp(14px,2vw,22px);
        width:100%;margin:0 auto 56px;align-items:stretch;
    }
    @media(max-width:1100px){.ch-frames{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:680px){.ch-frames{grid-template-columns:1fr}}

    .ch-frame{
        background:var(--white);border:1px solid rgba(197,160,89,.16);border-radius:14px;overflow:hidden;
        box-shadow:0 8px 32px rgba(0,0,0,.07);display:flex;flex-direction:column;
        min-height:clamp(440px,52vh,620px);transition:transform .3s,box-shadow .3s;
    }
    .ch-frame:hover{transform:translateY(-4px);box-shadow:0 16px 48px rgba(197,160,89,.12)}
    .ch-frame-head{
        padding:16px 18px 18px;border-top:1px solid rgba(197,160,89,.12);flex-shrink:0;
        background:linear-gradient(180deg,var(--white),rgba(247,245,240,.6));
    }
    .ch-frame-head h2{
        font-family:'Cormorant Garamond',serif;font-size:clamp(20px,2vw,24px);
        color:var(--text-dark);margin-bottom:4px;letter-spacing:1px;
    }
    .ch-frame-head p{font-size:12px;color:var(--text-muted);letter-spacing:.3px}

    .ch-carousel{position:relative;display:flex;flex-direction:column;flex:1;min-height:0}
    .ch-slides{position:relative;flex:1;min-height:clamp(300px,40vh,480px);overflow:hidden;background:#e5e7eb}
    .ch-slide{
        position:absolute;inset:0;opacity:0;z-index:0;cursor:pointer;
        background:center top/cover no-repeat #e5e7eb;transition:opacity .65s ease;pointer-events:none;
    }
    .ch-slide.active{opacity:1;z-index:1;pointer-events:auto}
    .ch-slide img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
    .ch-slide::after{
        content:'';position:absolute;inset:0;z-index:1;pointer-events:none;
        background:linear-gradient(180deg,transparent 40%,rgba(6,15,36,.75) 100%);
    }
    .ch-slide-cap{position:absolute;bottom:0;left:0;right:0;z-index:2;padding:18px 20px}
    .ch-slide-cap .ch-num{font-size:10px;color:var(--gold-light);letter-spacing:1.4px;text-transform:uppercase;margin-bottom:6px;font-weight:600}
    .ch-slide-cap h3{font-family:'Cormorant Garamond',serif;font-size:clamp(18px,1.6vw,22px);color:#fff;margin-bottom:6px;line-height:1.2}
    .ch-slide-cap p{font-size:12px;color:rgba(255,255,255,.9);line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}

    .ch-car-nav{
        display:flex;align-items:center;justify-content:space-between;
        padding:10px 12px;background:rgba(247,245,240,.95);flex-shrink:0;
        border-top:1px solid rgba(197,160,89,.1);
    }
    .ch-car-btn{
        width:34px;height:34px;border-radius:50%;border:1px solid rgba(197,160,89,.35);
        background:var(--white);color:var(--gold);font-size:17px;cursor:pointer;transition:all .25s;
        box-shadow:0 2px 10px rgba(197,160,89,.1);
    }
    .ch-car-btn:hover{background:linear-gradient(135deg,var(--gold-light),var(--gold));color:#1a1304;box-shadow:0 4px 18px rgba(197,160,89,.35)}
    .ch-dots{display:flex;gap:6px;flex-wrap:wrap;justify-content:center}
    .ch-dot{width:8px;height:8px;border-radius:50%;border:none;padding:0;background:rgba(197,160,89,.25);cursor:pointer;transition:all .25s}
    .ch-dot.active{background:var(--gold);box-shadow:0 0 10px rgba(197,160,89,.55);transform:scale(1.15)}

    .ch-grid-wrap{
        width:100%;margin:0 auto;padding-top:48px;
        border-top:1px solid rgba(197,160,89,.15);scroll-margin-top:96px;
    }
    .ch-grid-head{margin-bottom:36px;text-align:center}
    .ch-grid-head h2{
        font-family:'Cormorant Garamond',serif;font-size:clamp(28px,3.5vw,38px);
        color:var(--text-dark);margin-bottom:10px;letter-spacing:3px;text-transform:uppercase;
        position:relative;display:inline-block;
    }
    .ch-grid-head h2::after{
        content:'';display:block;width:56px;height:2px;margin:12px auto 0;
        background:linear-gradient(90deg,var(--gold),var(--gold-light),transparent);
        box-shadow:0 0 12px rgba(197,160,89,.4);
    }
    .ch-grid-head p{color:var(--text-muted);font-size:14px;letter-spacing:.3px}
    .ch-grid-section{margin-bottom:52px}
    .ch-grid-section h3{
        font-family:'Cormorant Garamond',serif;font-size:26px;color:var(--text-dark);
        margin-bottom:8px;letter-spacing:1px;display:flex;align-items:center;gap:12px;flex-wrap:wrap;
    }
    .ch-grid-section h3::before{
        content:'';width:4px;height:28px;border-radius:2px;
        background:linear-gradient(180deg,var(--gold-light),var(--gold));
        box-shadow:0 0 12px rgba(197,160,89,.4);
    }
    .ch-section-count{
        font-family:'Montserrat',sans-serif;font-size:11px;font-weight:700;
        letter-spacing:1px;text-transform:uppercase;color:var(--gold);
        padding:5px 12px;border-radius:20px;
        background:rgba(197,160,89,.1);border:1px solid rgba(197,160,89,.22);
    }
    .ch-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:16px;width:100%;margin-top:20px}
    @media(max-width:1200px){.ch-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:760px){.ch-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:480px){.ch-grid{grid-template-columns:1fr}}

    .ch-card{
        background:var(--white);border:1px solid rgba(0,0,0,.06);border-radius:14px;overflow:hidden;
        box-shadow:0 4px 20px rgba(0,0,0,.06);transition:transform .3s,box-shadow .3s,border-color .3s;
        display:flex;flex-direction:column;min-height:100%;
    }
    .ch-card:hover{transform:translateY(-6px);border-color:rgba(197,160,89,.35);box-shadow:0 16px 40px rgba(197,160,89,.12)}
    .ch-card-img{position:relative;width:100%;aspect-ratio:4/3;min-height:200px;overflow:hidden;background:#e5e7eb;flex-shrink:0}
    .ch-card-img img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block;transition:transform .5s}
    .ch-card:hover .ch-card-img img{transform:scale(1.05)}
    .ch-card-img::after{
        content:'';position:absolute;inset:0;
        background:linear-gradient(180deg,transparent 55%,rgba(6,15,36,.55) 100%);pointer-events:none;
    }
    .ch-card-num{
        position:absolute;bottom:10px;left:14px;z-index:2;
        font-size:10px;color:var(--gold-light);letter-spacing:1.4px;text-transform:uppercase;font-weight:700;
        text-shadow:0 2px 8px rgba(0,0,0,.4);
    }
    .ch-card-body{padding:16px 16px 18px;display:flex;flex-direction:column;flex:1}
    .ch-card-body h4{
        font-family:'Cormorant Garamond',serif;font-size:20px;color:var(--text-dark);
        margin-bottom:6px;font-weight:600;transition:color .3s;
    }
    .ch-card:hover .ch-card-body h4{color:var(--navy-mid)}
    .ch-card-body p{font-size:12px;color:var(--text-muted);line-height:1.55;margin-bottom:12px;flex:1}
    .ch-card-foot{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:auto}
    .ch-card-price{font-size:14px;font-weight:700;color:var(--navy-mid)}
    .ch-card-price small{font-size:11px;font-weight:500;color:var(--text-muted)}
    .ch-btn-card{
        background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#1a1304;
        border:none;padding:10px 16px;border-radius:8px;font-weight:700;font-size:10px;
        letter-spacing:1px;text-transform:uppercase;cursor:pointer;white-space:nowrap;
        transition:transform .2s,box-shadow .2s;
    }
    .ch-btn-card:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(197,160,89,.35)}

    .ch-card{cursor:pointer}
    .ch-card-img{cursor:pointer}
    .ch-modal-overlay{
        display:none;position:fixed;inset:0;z-index:200;
        background:rgba(10,23,54,.55);backdrop-filter:blur(8px);
        align-items:center;justify-content:center;padding:20px;overflow-y:auto;
    }
    .ch-modal-overlay.show{display:flex}
    .ch-modal{
        width:min(720px,100%);max-height:92vh;overflow-y:auto;
        background:linear-gradient(165deg,#fff,rgba(247,245,240,.98));
        border:1px solid rgba(197,160,89,.25);border-radius:18px;
        box-shadow:0 24px 64px rgba(0,0,0,.15),0 0 60px rgba(197,160,89,.1);
        animation:chFadeIn .35s ease;position:relative;
    }
    .ch-modal.is-form{width:min(640px,100%)}
    @keyframes chFadeIn{from{opacity:0;transform:translateY(16px)}to{opacity:1;transform:translateY(0)}}
    .ch-modal-close{
        position:absolute;top:16px;right:18px;z-index:10;
        width:38px;height:38px;border-radius:10px;border:1px solid rgba(197,160,89,.2);
        background:var(--white);color:var(--text-dark);font-size:22px;cursor:pointer;
    }
    .ch-modal-close:hover{border-color:var(--gold);color:var(--gold)}
    .ch-modal-info{padding:28px 26px 26px}
    .ch-modal-info .ch-num{font-size:11px;color:var(--gold);letter-spacing:2px;text-transform:uppercase;margin-bottom:6px;font-weight:700}
    .ch-modal-info h2{font-family:'Cormorant Garamond',serif;font-size:28px;color:var(--text-dark);margin-bottom:10px}
    .ch-modal-info .ch-desc{font-size:14px;color:var(--text-muted);line-height:1.65;margin-bottom:18px}
    .ch-gallery-main{
        position:relative;width:100%;aspect-ratio:16/10;border-radius:14px;overflow:hidden;
        background:#e5e7eb;margin-bottom:12px;border:1px solid rgba(197,160,89,.2);
    }
    .ch-gallery-main img{width:100%;height:100%;object-fit:cover;object-position:center top;display:block}
    .ch-gallery-nav{
        position:absolute;inset:0;display:flex;align-items:center;justify-content:space-between;
        padding:0 10px;pointer-events:none;
    }
    .ch-gallery-nav button{
        pointer-events:auto;width:40px;height:40px;border-radius:50%;border:1px solid rgba(197,160,89,.4);
        background:rgba(255,255,255,.92);color:var(--navy-mid);font-size:20px;cursor:pointer;
        box-shadow:0 4px 16px rgba(0,0,0,.15);
    }
    .ch-gallery-nav button:hover{background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#1a1304}
    .ch-gallery-thumbs{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;margin-bottom:18px}
    .ch-gallery-thumbs button{
        flex:0 0 auto;width:72px;height:54px;padding:0;border-radius:8px;overflow:hidden;cursor:pointer;
        border:2px solid transparent;background:#e5e7eb;
    }
    .ch-gallery-thumbs button.active{border-color:var(--gold)}
    .ch-gallery-thumbs img{width:100%;height:100%;object-fit:cover;display:block}
    .ch-gallery-actions{display:flex;gap:10px;flex-wrap:wrap}
    .ch-btn-reserve,.ch-btn-send{
        background:linear-gradient(135deg,var(--gold),var(--gold-light));color:#1a1304;
        border:none;padding:14px 18px;border-radius:8px;font-weight:700;font-size:13px;
        letter-spacing:1.2px;text-transform:uppercase;cursor:pointer;transition:transform .2s,box-shadow .2s;
    }
    .ch-btn-reserve:hover,.ch-btn-send:hover{transform:translateY(-2px);box-shadow:0 8px 24px rgba(197,160,89,.35)}
    .ch-btn-cancel{
        background:#fff;color:var(--navy-mid);border:1px solid rgba(197,160,89,.4);
        padding:14px 18px;border-radius:8px;font-weight:700;font-size:13px;
        letter-spacing:1.2px;text-transform:uppercase;cursor:pointer;
    }
    .ch-btn-cancel:hover{background:rgba(197,160,89,.08)}
    .ch-form{display:grid;grid-template-columns:1fr 1fr;gap:12px}
    @media(max-width:560px){.ch-form{grid-template-columns:1fr}}
    .ch-form .field{display:flex;flex-direction:column}
    .ch-form .field.span2{grid-column:1/-1}
    .ch-form label{font-size:10px;color:var(--gold);font-weight:700;text-transform:uppercase;letter-spacing:1px;margin-bottom:5px}
    .ch-form input,.ch-form select{
        background:var(--white);border:1px solid rgba(197,160,89,.22);border-radius:8px;
        padding:11px 13px;color:var(--text-dark);font-family:inherit;font-size:14px;outline:none;height:44px;
    }
    .ch-form input:focus,.ch-form select:focus{border-color:var(--gold);box-shadow:0 0 0 3px rgba(197,160,89,.12)}
    .ch-form input[readonly]{opacity:.8;background:rgba(247,245,240,.85)}
    .ch-form-actions{grid-column:1/-1;display:flex;gap:10px;margin-top:6px}
    .ch-form-actions .ch-btn-send,.ch-form-actions .ch-btn-cancel{flex:1}
    .ch-thanks{text-align:center;padding:18px 8px 8px}
    .ch-thanks .ch-thanks-ico{
        width:64px;height:64px;margin:0 auto 16px;border-radius:50%;
        display:flex;align-items:center;justify-content:center;
        background:rgba(197,160,89,.12);border:1px solid rgba(197,160,89,.35);
        color:var(--gold);font-size:28px;
    }
    .ch-thanks h2{font-family:'Cormorant Garamond',serif;font-size:30px;color:var(--navy-mid);margin:0 0 10px}
    .ch-thanks p{font-size:14px;color:var(--text-muted);line-height:1.65;margin:0 0 10px}
    .ch-thanks .ch-ref{font-weight:700;color:var(--navy-mid);letter-spacing:.5px}
</style>
@endpush

@section('content')
<div class="ch-page">
<header class="ch-hero">
    <div class="ch-hero-inner">
        <span class="ch-hero-eyebrow">Al Jazeera Hotel</span>
        <h1 class="serif">Découvrez le confort, <em>vivez l'exception</em></h1>
        <p class="ch-hero-sub">Explorez l'ensemble de nos chambres et suites — du confort essentiel aux suites présidentielles.</p>
        <div class="ch-hero-actions">
            <a href="{{ url('/') }}" class="ch-hero-back">&larr; Retour à l'accueil</a>
        </div>
    </div>
</header>

<section class="ch-body">
    <div class="ch-stats" id="chStats"></div>
    <div class="ch-frames" id="chFrames"></div>

    <div class="ch-grid-wrap" id="chambres-list">
        <div class="ch-grid-head">
            <h2 class="serif">Toutes nos chambres</h2>
            <p>22 chambres réparties en Suites, Familiales et Singles — réservez en un clic</p>
        </div>
        <div id="chGridSections"></div>
    </div>
</section>
</div>

<div class="ch-modal-overlay" id="chModal">
    <div class="ch-modal">
        <button type="button" class="ch-modal-close" id="chModalClose" aria-label="Fermer">&times;</button>
        <div id="chModalContent"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>window.AJ_HOTEL_DEFAULTS=@json(config('hotel_rooms'));window.AJ_SERVER_CATALOG=@json(\App\Support\HotelState::publicCatalog());</script>
<script src="{{ asset('js/hotel-content.js') }}?v={{ filemtime(public_path('js/hotel-content.js')) }}"></script>
<script>
(function(){
    const AUTO_MS=4500;
    const modal=document.getElementById('chModal');
    const modalContent=document.getElementById('chModalContent');
    const framesBox=document.getElementById('chFrames');
    const gridBox=document.getElementById('chGridSections');
    const statsBox=document.getElementById('chStats');
    let CATEGORIES=[];
    const today=()=>new Date().toISOString().slice(0,10);
    const fmtP=n=>ajMoneyDH(n||0);

    function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}

    function loadCategories(){
        CATEGORIES=window.AJ_HOTEL?window.AJ_HOTEL.categoriesForPublic():[];
    }

    function totalRooms(){
        return CATEGORIES.reduce((n,c)=>n+(c.rooms?.length||0),0);
    }

    function roomByNum(num){
        for(const cat of CATEGORIES){
            const r=cat.rooms.find(x=>x.num===num);
            if(r)return{...r,longDesc:r.longDesc||r.desc};
        }
        return null;
    }

    function renderStats(){
        if(!statsBox)return;
        const total=totalRooms();
        const suites=CATEGORIES.find(c=>c.key==='suite')?.rooms?.length||0;
        const fam=CATEGORIES.find(c=>c.key==='familiale')?.rooms?.length||0;
        const single=CATEGORIES.find(c=>c.key==='single')?.rooms?.length||0;
        statsBox.innerHTML=`
            <div class="ch-stat"><b>${total}</b><span>Chambres au total</span></div>
            <div class="ch-stat"><b>${suites}</b><span>Suites</span></div>
            <div class="ch-stat"><b>${fam}</b><span>Familiales</span></div>
            <div class="ch-stat"><b>${single}</b><span>Singles</span></div>`;
    }

    function renderFrames(){
        if(!framesBox)return;
        framesBox.innerHTML=CATEGORIES.map((cat,catIdx)=>{
            const slides=(cat.slides||[]).filter(s=>s.img);
            const slideHtml=slides.map((slide,slideIdx)=>{
                const num=slide.roomNum||'';
                const attrs=num?` data-num="${esc(num)}" role="button" tabindex="0"`:'';
                return`<div class="ch-slide${slideIdx===0?' active':''}"${attrs} style="background-image:url('${esc(slide.img)}')">
                    <img src="${esc(slide.img)}" alt="${esc(slide.title)}" width="900" height="600" loading="${slideIdx===0?'eager':'lazy'}" decoding="async">
                    <div class="ch-slide-cap">
                        ${num?`<div class="ch-num">Chambre ${esc(num)}</div>`:''}
                        <h3>${esc(slide.title)}</h3>
                        <p>${esc(slide.desc)}</p>
                    </div>
                </div>`;
            }).join('');
            const dots=slides.map((_,dotIdx)=>`<button type="button" class="ch-dot${dotIdx===0?' active':''}" data-i="${dotIdx}" aria-label="Slide ${dotIdx+1}"></button>`).join('');
            return`<article class="ch-frame" data-cat="${catIdx}">
                <div class="ch-carousel">
                    <div class="ch-slides">${slideHtml||`<div class="ch-slide active" style="background-image:url('${esc(window.AJ_HOTEL.PLACEHOLDER)}')"><img src="${esc(window.AJ_HOTEL.PLACEHOLDER)}" alt="${esc(cat.title)}" width="900" height="600" decoding="async"></div>`}</div>
                    <div class="ch-car-nav">
                        <button type="button" class="ch-car-btn ch-prev" aria-label="Précédent">&#8249;</button>
                        <div class="ch-dots">${dots}</div>
                        <button type="button" class="ch-car-btn ch-next" aria-label="Suivant">&#8250;</button>
                    </div>
                </div>
                <div class="ch-frame-head">
                    <h2 class="serif">${esc(cat.title)}</h2>
                    <p>${esc(cat.subtitle)} · ${cat.rooms.length} chambre(s)</p>
                </div>
            </article>`;
        }).join('');
        bindCarousels();
    }

    function renderGrid(){
        if(!gridBox)return;
        gridBox.innerHTML=CATEGORIES.map(cat=>`
            <div class="ch-grid-section">
                <h3 class="serif">${esc(cat.title)} <span class="ch-section-count">${cat.rooms.length} chambres</span></h3>
                <div class="ch-grid">
                    ${cat.rooms.map(room=>`
                        <article class="ch-card" data-num="${esc(room.num)}" role="button" tabindex="0">
                            <div class="ch-card-img">
                                <img src="${esc(room.img)}" alt="${esc(room.title)}" width="900" height="675" loading="lazy" decoding="async">
                                <span class="ch-card-num">Chambre ${esc(room.num)}</span>
                            </div>
                            <div class="ch-card-body">
                                <h4 class="serif">${esc(room.title)}</h4>
                                <p>${esc(room.desc)}</p>
                                <div class="ch-card-foot">
                                    <span class="ch-card-price">${fmtP(room.price)} <small>/ nuit</small></span>
                                    <button type="button" class="ch-btn-card" data-num="${esc(room.num)}">Réserver</button>
                                </div>
                            </div>
                        </article>
                    `).join('')}
                </div>
            </div>
        `).join('');
        document.querySelectorAll('.ch-card').forEach(card=>{
            const open=()=>{const room=roomByNum(card.dataset.num);if(room)openGallery(room);};
            card.addEventListener('click',e=>{
                if(e.target.closest('.ch-btn-card'))return;
                open();
            });
            card.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();open();}});
        });
        document.querySelectorAll('.ch-btn-card').forEach(btn=>{
            btn.addEventListener('click',e=>{
                e.stopPropagation();
                const room=roomByNum(btn.dataset.num);
                if(room)openGallery(room);
            });
        });
    }

    function goSlide(frame,idx){
        const slides=frame.querySelectorAll('.ch-slide');
        const dots=frame.querySelectorAll('.ch-dot');
        const n=slides.length;
        if(!n)return;
        const i=((idx%n)+n)%n;
        slides.forEach((s,j)=>s.classList.toggle('active',j===i));
        dots.forEach((d,j)=>d.classList.toggle('active',j===i));
    }

    function bindSlideOpen(el){
        const open=()=>{
            const room=roomByNum(el.dataset.num);
            if(room)openGallery(room);
        };
        el.addEventListener('click',open);
        el.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();open();}});
    }

    function bindCarousels(){
        document.querySelectorAll('.ch-frame').forEach(frame=>{
            let cur=0,timer=null;
            const total=frame.querySelectorAll('.ch-slide').length;
            if(!total)return;
            const tick=()=>{cur=(cur+1)%total;goSlide(frame,cur);};
            const restart=()=>{clearInterval(timer);if(total>1)timer=setInterval(tick,AUTO_MS);};
            frame.querySelector('.ch-prev')?.addEventListener('click',e=>{
                e.stopPropagation();cur=(cur-1+total)%total;goSlide(frame,cur);restart();
            });
            frame.querySelector('.ch-next')?.addEventListener('click',e=>{
                e.stopPropagation();cur=(cur+1)%total;goSlide(frame,cur);restart();
            });
            frame.querySelectorAll('.ch-dot').forEach(dot=>{
                dot.addEventListener('click',e=>{
                    e.stopPropagation();cur=+dot.dataset.i;goSlide(frame,cur);restart();
                });
            });
            frame.querySelectorAll('.ch-slide[data-num]').forEach(slide=>bindSlideOpen(slide));
            frame.addEventListener('mouseenter',()=>clearInterval(timer));
            frame.addEventListener('mouseleave',restart);
            restart();
        });
    }

    function roomGallery(room){
        let photos=Array.isArray(room.imgs)?room.imgs.filter(Boolean).map(String):[];
        if(room.img&&!photos.includes(room.img))photos.unshift(room.img);
        if(photos.length<2 && !room.photosCustom){
            const cat=CATEGORIES.find(c=>(c.rooms||[]).some(r=>String(r.num)===String(room.num)));
            const extras=(cat?.rooms||[])
                .filter(r=>String(r.num)!==String(room.num))
                .flatMap(r=>[r.img].concat(Array.isArray(r.imgs)?r.imgs:[]))
                .filter(Boolean);
            photos=[...new Set(photos.concat(extras))].slice(0,6);
        }
        if(!photos.length)photos=[window.AJ_HOTEL?.PLACEHOLDER||'/images/rooms/default.svg'];
        return photos;
    }

    function nextPublicRef(){
        const y=String(new Date().getFullYear());
        const key='aj_public_resa_seq_'+y;
        let n=0;
        try{n=parseInt(localStorage.getItem(key)||'0',10)||0;}catch(e){}
        n+=1;
        try{localStorage.setItem(key,String(n));}catch(e){}
        return 'WEB'+y+'-'+String(n).padStart(4,'0');
    }

    function addDaysIso(isoDate,days){
        const raw=String(isoDate||today()).slice(0,10);
        const dt=new Date(raw+'T00:00:00');
        if(Number.isNaN(dt.getTime()))return raw;
        dt.setDate(dt.getDate()+(Number(days)||0));
        return dt.toISOString().slice(0,10);
    }

    function showModal(){
        modal.classList.add('show');
        document.body.style.overflow='hidden';
    }

    function openGallery(room){
        const photos=roomGallery(room);
        let idx=0;
        modal.classList.remove('is-form');
        const paint=()=>{
            const main=document.getElementById('chGalMain');
            if(main)main.src=photos[idx];
            document.querySelectorAll('.ch-gallery-thumbs button').forEach((b,i)=>b.classList.toggle('active',i===idx));
        };
        modalContent.innerHTML=`
            <div class="ch-modal-info">
                <div class="ch-num">Chambre ${esc(room.num)}</div>
                <h2 class="serif">${esc(room.title)}</h2>
                <p class="ch-desc">${esc(room.longDesc||room.desc)}</p>
                <p class="ch-desc" style="margin-top:-10px;font-weight:700;color:var(--navy-mid)">Tarif : ${fmtP(room.price)} / nuit</p>
                <div class="ch-gallery-main">
                    <img id="chGalMain" src="${esc(photos[0])}" alt="${esc(room.title)}">
                    ${photos.length>1?`<div class="ch-gallery-nav">
                        <button type="button" id="chGalPrev" aria-label="Photo précédente">&#8249;</button>
                        <button type="button" id="chGalNext" aria-label="Photo suivante">&#8250;</button>
                    </div>`:''}
                </div>
                ${photos.length>1?`<div class="ch-gallery-thumbs">
                    ${photos.map((src,i)=>`<button type="button" data-i="${i}" class="${i===0?'active':''}" aria-label="Photo ${i+1}">
                        <img src="${esc(src)}" alt="">
                    </button>`).join('')}
                </div>`:''}
                <div class="ch-gallery-actions">
                    <button type="button" class="ch-btn-reserve" id="chGalReserve">Réserver</button>
                    <button type="button" class="ch-btn-cancel" id="chGalClose">Fermer</button>
                </div>
            </div>`;
        document.getElementById('chGalPrev')?.addEventListener('click',()=>{idx=(idx-1+photos.length)%photos.length;paint();});
        document.getElementById('chGalNext')?.addEventListener('click',()=>{idx=(idx+1)%photos.length;paint();});
        document.querySelectorAll('.ch-gallery-thumbs button').forEach(btn=>{
            btn.addEventListener('click',()=>{idx=+btn.dataset.i;paint();});
        });
        document.getElementById('chGalReserve')?.addEventListener('click',()=>openReserveForm(room));
        document.getElementById('chGalClose')?.addEventListener('click',closeModal);
        showModal();
    }

    function openReserveForm(room){
        modal.classList.add('is-form');
        const dateDemande=today();
        const ref=nextPublicRef();
        const arrivee=today();
        const nuits=1;
        const depart=addDaysIso(arrivee,nuits);
        modalContent.innerHTML=`
            <div class="ch-modal-info">
                <div class="ch-num">Chambre ${esc(room.num)} · ${esc(room.title)}</div>
                <h2 class="serif">Demande de réservation</h2>
                <p class="ch-desc">Complétez le formulaire. Notre équipe vous recontactera pour confirmer.</p>
                <form class="ch-form" id="chResaForm" onsubmit="return false" autocomplete="off">
                    <div class="field"><label>Date</label><input type="text" id="rf_date" value="${esc(typeof ajDate==='function'?ajDate(dateDemande):dateDemande)}" readonly></div>
                    <div class="field"><label>Réf Réservation</label><input type="text" id="rf_ref" value="${esc(ref)}" readonly></div>
                    <div class="field span2"><label>Nom complet</label><input type="text" id="rf_nom" placeholder="Nom et prénom" required></div>
                    <div class="field"><label>Nationalité</label><input type="text" id="rf_nationalite" placeholder="Ex. Marocaine" required></div>
                    <div class="field"><label>Type Identité</label>
                        <select id="rf_idType" required>
                            <option value="CIN">CIN</option>
                            <option value="Passeport">Passeport</option>
                            <option value="Carte de séjour">Carte de séjour</option>
                            <option value="Autre">Autre</option>
                        </select>
                    </div>
                    <div class="field"><label>N° Identité</label><input type="text" id="rf_cin" placeholder="N° document" required></div>
                    <div class="field"><label>Nbrs pers</label><input type="number" id="rf_personnes" min="1" value="1" required></div>
                    <div class="field"><label>Nuités</label><input type="number" id="rf_nuits" min="1" value="${nuits}" required></div>
                    <div class="field"><label>Date arrivée</label><input type="text" class="js-date" id="rf_arrivee" placeholder="jj/mm/aaaa" maxlength="10" inputmode="numeric" value="${esc(typeof ajDate==='function'?ajDate(arrivee):arrivee)}" required></div>
                    <div class="field"><label>Date départ</label><input type="text" class="js-date" id="rf_depart" placeholder="jj/mm/aaaa" maxlength="10" inputmode="numeric" value="${esc(typeof ajDate==='function'?ajDate(depart):depart)}" required></div>
                    <div class="field"><label>Contact</label><input type="tel" id="rf_tel" placeholder="06 XX XX XX XX" required></div>
                    <div class="field"><label>E-mail</label><input type="email" id="rf_email" placeholder="vous@email.com" required></div>
                    <div class="ch-form-actions">
                        <button type="submit" class="ch-btn-send">Envoyer</button>
                        <button type="button" class="ch-btn-cancel" id="rfAnnuler">Annuler</button>
                    </div>
                </form>
            </div>`;
        const syncDepart=()=>{
            const a=typeof ajIso==='function'?ajIso(document.getElementById('rf_arrivee')?.value):'';
            const n=Math.max(1,parseInt(document.getElementById('rf_nuits')?.value,10)||1);
            const d=addDaysIso(a||arrivee,n);
            const dep=document.getElementById('rf_depart');
            if(dep)dep.value=typeof ajDate==='function'?ajDate(d):d;
        };
        document.getElementById('rf_nuits')?.addEventListener('input',syncDepart);
        document.getElementById('rf_arrivee')?.addEventListener('change',syncDepart);
        document.getElementById('rf_arrivee')?.addEventListener('blur',syncDepart);
        document.getElementById('rfAnnuler')?.addEventListener('click',()=>openGallery(room));
        document.getElementById('chResaForm')?.addEventListener('submit',()=>{
            const nom=document.getElementById('rf_nom')?.value.trim()||'';
            const nationalite=document.getElementById('rf_nationalite')?.value.trim()||'';
            const idType=document.getElementById('rf_idType')?.value||'CIN';
            const cin=document.getElementById('rf_cin')?.value.trim()||'';
            const tel=document.getElementById('rf_tel')?.value.trim()||'';
            const email=document.getElementById('rf_email')?.value.trim()||'';
            const personnes=Math.max(1,parseInt(document.getElementById('rf_personnes')?.value,10)||1);
            const nuitsVal=Math.max(1,parseInt(document.getElementById('rf_nuits')?.value,10)||1);
            const dateArr=typeof ajIso==='function'?ajIso(document.getElementById('rf_arrivee')?.value):'';
            const dateDep=typeof ajIso==='function'?ajIso(document.getElementById('rf_depart')?.value):'';
            if(!nom||!nationalite||!cin||!tel||!email||!dateArr||!dateDep){
                alert('Veuillez remplir tous les champs obligatoires.');
                return;
            }
            const data={
                ref,
                date:dateDemande,
                num:room.num,
                title:room.title,
                nom,nationalite,idType,cin,
                personnes,nuits:nuitsVal,
                arrivee:dateArr,depart:dateDep,
                tel,email,
                price:room.price,
                status:'en_attente',
                source:'web',
                at:Date.now()
            };
            let list=[];
            try{list=JSON.parse(localStorage.getItem('aj_public_resa')||'[]')||[];}catch(e){list=[];}
            list.push(data);
            localStorage.setItem('aj_public_resa',JSON.stringify(list));
            const csrf=document.querySelector('meta[name="csrf-token"]')?.content||'';
            const pingAdmin=()=>{
                try{localStorage.setItem('aj_web_resa_ping',String(Date.now()));}catch(e){}
                try{
                    if(typeof BroadcastChannel!=='undefined'){
                        const ch=new BroadcastChannel('aj_web_resa');
                        ch.postMessage({type:'new',at:Date.now(),ref:data.ref||''});
                        ch.close();
                    }
                }catch(e){}
            };
            fetch(@json(route('web.reservations.store')),{
                method:'POST',
                headers:{
                    'Content-Type':'application/json',
                    'Accept':'application/json',
                    'X-CSRF-TOKEN':csrf
                },
                body:JSON.stringify(data)
            }).then(()=>pingAdmin()).catch(()=>pingAdmin()).finally(()=>showThanks(room,ref));
        });
        showModal();
    }

    function showThanks(room,ref){
        modal.classList.add('is-form');
        modalContent.innerHTML=`
            <div class="ch-modal-info ch-thanks">
                <div class="ch-thanks-ico">✓</div>
                <h2 class="serif">Merci pour votre demande</h2>
                <p>Votre demande de réservation pour la <strong>chambre ${esc(room.num)}</strong> a bien été envoyée.</p>
                <p class="ch-ref">Réf. ${esc(ref)}</p>
                <p>Notre équipe administrative vous recontactera très bientôt pour confirmer votre séjour.</p>
                <div class="ch-gallery-actions" style="justify-content:center;margin-top:18px">
                    <button type="button" class="ch-btn-reserve" id="chThanksOk">Fermer</button>
                </div>
            </div>`;
        document.getElementById('chThanksOk')?.addEventListener('click',closeModal);
    }

    function closeModal(){
        modal.classList.remove('show');
        modal.classList.remove('is-form');
        document.body.style.overflow='';
    }
    document.getElementById('chModalClose')?.addEventListener('click',closeModal);
    modal?.addEventListener('click',e=>{if(e.target===modal)closeModal();});
    document.addEventListener('keydown',e=>{if(e.key==='Escape')closeModal();});

    if(window.location.hash==='#chambres-list'||window.location.hash==='#galerie'){
        setTimeout(()=>document.querySelector(window.location.hash)?.scrollIntoView({behavior:'smooth'}),300);
    }

    loadCategories();
    renderStats();
    renderFrames();
    renderGrid();

    try{
        const focus=new URLSearchParams(window.location.search).get('room');
        if(focus){
            const room=roomByNum(focus);
            if(room)setTimeout(()=>openGallery(room),350);
        }
    }catch(e){}
})();
</script>
@endpush

@extends('layouts.app')

@section('title','Accueil')

@push('styles')
<style>
    .home-hero{
        position:relative;width:100%;margin-top:0;display:block;overflow:hidden;
        background:transparent;
    }
    .home-hero .hb-photo{display:block;width:100%;height:auto;filter:brightness(var(--hb-light,1))}
    .home-hero::after{
        content:'';position:absolute;inset:0;z-index:1;display:block;pointer-events:none;
        background:var(--hb-veil,transparent);
    }
    .home-hero-inner{
        position:absolute;inset:0;z-index:2;display:flex;flex-direction:column;justify-content:flex-end;
        width:100%;height:auto;min-height:0;padding:8% 8vw 7%;
    }
    [data-hb-zone]{position:relative}
    .hb-writing{
        position:absolute;z-index:20;left:50%;top:50%;max-width:92%;
        transform:translate(-50%,-50%) scale(var(--hb-wsize,1));transform-origin:center center;
        color:var(--hb-wcolor,#fff);text-align:center;pointer-events:none;line-height:1.05;
        white-space:normal;word-break:normal;
    }
    html:has(body.hb-edit),body.hb-edit{overflow:auto!important;height:100%!important;background:#0b1220}
    body.hb-edit .hb-writing{pointer-events:auto;cursor:grab;touch-action:none}
    body.hb-edit .hb-writing.is-on{outline:none}
    body.hb-edit [data-hb-zone].is-focus{outline:none}
    body.hb-edit.hb-solo nav,
    body.hb-edit.hb-solo footer,
    body.hb-edit.hb-solo [data-hb-zone]:not(.is-focus){display:none!important}
    body.hb-edit.hb-solo .home-hero.is-focus{min-height:auto}
    body.hb-edit.hb-solo [data-hb-zone].is-focus{min-height:280px}
    .hb-w-1,.hb-w-2{display:block}
    .hb-w-stars,.hb-w-orn,.hb-w-2{display:none}
    .hb-mode-lignes .hb-w-stars,.hb-mode-lignes .hb-w-orn{display:flex}
    .hb-mode-lignes .hb-w-2{display:block}
    .hb-w-stars{align-items:center;justify-content:center;gap:12px;margin:10px 0;color:var(--hb-wcolor,#f6e7b8);width:100%}
    .hb-w-stars span{display:block;height:1px;flex:1;min-width:36px;max-width:160px;background:linear-gradient(90deg,transparent,var(--hb-wcolor,#f4e4b4) 18%,color-mix(in srgb,var(--hb-wcolor,#fff6d8) 70%,#fff) 50%,var(--hb-wcolor,#f4e4b4) 82%,transparent)}
    .hb-w-stars b{font-weight:400;letter-spacing:.28em;font-size:.34em;padding-left:.28em}
    .hb-w-orn{align-items:center;justify-content:center;gap:12px;margin-top:10px;color:var(--hb-wcolor,#f6e7b8);width:100%}
    .hb-w-orn span{display:block;height:1px;flex:1;min-width:36px;max-width:160px;background:linear-gradient(90deg,transparent,var(--hb-wcolor,#f4e4b4) 18%,color-mix(in srgb,var(--hb-wcolor,#fff6d8) 70%,#fff) 50%,var(--hb-wcolor,#f4e4b4) 82%,transparent)}
    .hb-w-orn i{font-style:normal;font-size:11px}
    .hb-style-enseigne{font-size:clamp(34px,5vw,84px)}
    .hb-style-enseigne .hb-w-1,.hb-style-enseigne .hb-w-2{
        font-family:'Cinzel',serif;font-weight:700;text-transform:uppercase;
        letter-spacing:.08em;word-spacing:-.42em;white-space:nowrap;
        background:linear-gradient(180deg,color-mix(in srgb,var(--hb-wcolor,#e2b65a) 35%,#fff) 0%,color-mix(in srgb,var(--hb-wcolor,#e2b65a) 75%,#fff) 28%,var(--hb-wcolor,#e2b65a) 62%,color-mix(in srgb,var(--hb-wcolor,#e2b65a) 70%,#000) 100%);
        -webkit-background-clip:text;background-clip:text;color:transparent;-webkit-text-fill-color:transparent;
    }
    .hb-style-enseigne .hb-w-2{font-size:.9em;letter-spacing:.1em;word-spacing:-.48em}
    .hb-style-classique{font-family:'Cormorant Garamond',serif;font-weight:600;font-size:clamp(32px,4.4vw,72px);text-shadow:0 3px 18px rgba(0,0,0,.35)}
    .hb-style-signature{font-family:'Cormorant Garamond',serif;font-style:italic;font-weight:600;font-size:clamp(30px,4vw,64px);text-shadow:0 3px 18px rgba(0,0,0,.28)}
    .hb-style-moderne{font-family:'Montserrat',sans-serif;font-weight:700;letter-spacing:.18em;text-transform:uppercase;font-size:clamp(16px,2.1vw,34px);text-shadow:0 2px 12px rgba(0,0,0,.35)}
    .hb-style-lisere{font-family:'Cormorant Garamond',serif;font-weight:600;letter-spacing:.16em;text-transform:uppercase;font-size:clamp(26px,3.2vw,52px)}
    .hb-style-lisere .hb-w-1{border-bottom:1px solid #e8c56a;padding-bottom:8px}
    .hb-style-contour{font-family:'Cinzel',serif;font-weight:700;letter-spacing:.14em;text-transform:uppercase;font-size:clamp(28px,4vw,68px);color:transparent;-webkit-text-stroke:1.5px var(--hb-wcolor,#fff)}
    .hb-style-neon{font-family:'Montserrat',sans-serif;font-weight:700;letter-spacing:.12em;text-transform:uppercase;font-size:clamp(18px,2.4vw,40px);text-shadow:0 0 8px var(--hb-wcolor,#fff),0 0 22px var(--hb-wcolor,#fff)}
    .hb-writing.hb-light-none .hb-w-1,
    .hb-writing.hb-light-none .hb-w-2,
    .hb-writing.hb-light-none .hb-w-stars,
    .hb-writing.hb-light-none .hb-w-orn,
    .hb-writing.hb-nolight .hb-w-1,
    .hb-writing.hb-nolight .hb-w-2,
    .hb-writing.hb-nolight .hb-w-stars,
    .hb-writing.hb-nolight .hb-w-orn{
        filter:none!important;text-shadow:none!important;
    }
    .hb-writing.hb-light-soft .hb-w-1,
    .hb-writing.hb-light-soft .hb-w-2{
        filter:drop-shadow(0 2px 2px rgba(0,0,0,.35))!important;
        text-shadow:0 2px 10px rgba(0,0,0,.28)!important;
    }
    .hb-writing.hb-light-glow .hb-w-1,
    .hb-writing.hb-light-glow .hb-w-2{
        filter:drop-shadow(0 0 6px color-mix(in srgb,var(--hb-wcolor,#fff) 65%,transparent)) drop-shadow(0 0 16px color-mix(in srgb,var(--hb-wcolor,#fff) 40%,transparent))!important;
        text-shadow:0 0 14px color-mix(in srgb,var(--hb-wcolor,#fff) 55%,transparent)!important;
    }
    .hb-writing.hb-light-forte .hb-w-1,
    .hb-writing.hb-light-forte .hb-w-2{
        filter:drop-shadow(0 4px 8px rgba(0,0,0,.45)) drop-shadow(0 0 14px color-mix(in srgb,var(--hb-wcolor,#fff) 50%,transparent))!important;
        text-shadow:0 3px 16px rgba(0,0,0,.4),0 0 22px color-mix(in srgb,var(--hb-wcolor,#fff) 45%,transparent)!important;
    }
    .hb-writing.hb-light-neon .hb-w-1,
    .hb-writing.hb-light-neon .hb-w-2{
        filter:drop-shadow(0 0 4px var(--hb-wcolor,#fff)) drop-shadow(0 0 14px var(--hb-wcolor,#fff)) drop-shadow(0 0 28px color-mix(in srgb,var(--hb-wcolor,#fff) 60%,transparent))!important;
        text-shadow:0 0 8px var(--hb-wcolor,#fff),0 0 20px var(--hb-wcolor,#fff)!important;
    }
    .hb-writing.hb-light-or .hb-w-1,
    .hb-writing.hb-light-or .hb-w-2{
        filter:drop-shadow(0 0 8px rgba(232,190,110,.55)) drop-shadow(0 2px 4px rgba(0,0,0,.35))!important;
        text-shadow:0 0 12px rgba(246,231,184,.55),0 0 24px rgba(197,160,89,.4)!important;
    }
    .hb-writing.hb-light-relief .hb-w-1,
    .hb-writing.hb-light-relief .hb-w-2{
        filter:drop-shadow(1px 1px 0 rgba(255,255,255,.35)) drop-shadow(-1px -1px 0 rgba(0,0,0,.35)) drop-shadow(0 3px 6px rgba(0,0,0,.4))!important;
        text-shadow:1px 1px 0 rgba(255,255,255,.25),-1px -1px 0 rgba(0,0,0,.35)!important;
    }
    .hb-writing.hb-light-halo .hb-w-1,
    .hb-writing.hb-light-halo .hb-w-2{
        filter:drop-shadow(0 0 12px rgba(255,255,255,.35)) drop-shadow(0 0 28px color-mix(in srgb,var(--hb-wcolor,#fff) 35%,transparent))!important;
        text-shadow:0 0 18px rgba(255,255,255,.4),0 0 36px color-mix(in srgb,var(--hb-wcolor,#fff) 30%,transparent)!important;
    }
    .hb-style-enseigne.hb-light-soft .hb-w-1,
    .hb-style-enseigne.hb-light-soft .hb-w-2,
    .hb-style-enseigne.hb-light-glow .hb-w-1,
    .hb-style-enseigne.hb-light-glow .hb-w-2,
    .hb-style-enseigne.hb-light-forte .hb-w-1,
    .hb-style-enseigne.hb-light-forte .hb-w-2,
    .hb-style-enseigne.hb-light-neon .hb-w-1,
    .hb-style-enseigne.hb-light-neon .hb-w-2,
    .hb-style-enseigne.hb-light-or .hb-w-1,
    .hb-style-enseigne.hb-light-or .hb-w-2,
    .hb-style-enseigne.hb-light-relief .hb-w-1,
    .hb-style-enseigne.hb-light-relief .hb-w-2,
    .hb-style-enseigne.hb-light-halo .hb-w-1,
    .hb-style-enseigne.hb-light-halo .hb-w-2{text-shadow:none!important}
    .hb-writing.hb-nostars .hb-w-stars,
    .hb-writing.hb-nostars .hb-w-orn{display:none!important}
    .hb-mode-bandeau{background:rgba(6,15,36,.62);padding:12px 18px;border-radius:10px}
    .hb-mode-encadre{border:1px solid currentColor;padding:12px 18px}
    .hb-writing.hb-mode-incline{transform:translate(-50%,-50%) rotate(-8deg) scale(var(--hb-wsize,1))}
    .hb-writing.hb-mode-vertical{writing-mode:vertical-rl;text-orientation:mixed;letter-spacing:.2em}
    .hb-resize{display:none}
    body.hb-edit .hb-resize{display:block;position:absolute;right:-14px;bottom:-14px;width:16px;height:16px;border-radius:4px;background:#fff;border:2px solid #c5a059;cursor:nwse-resize}
    .home-hero-inner h1,.home-hero-inner p{color:var(--hb-title,#fff)}
    .home-hero-inner.hb-style-enseigne,
    .home-hero-inner.hb-style-signature,
    .home-hero-inner.hb-style-lisere{justify-content:center;align-items:center;text-align:center}
    .hb-lockup{max-width:92%;transform:scale(var(--hb-size,1));transform-origin:left bottom}
    .home-hero-inner.hb-style-enseigne .hb-lockup,
    .home-hero-inner.hb-style-signature .hb-lockup,
    .home-hero-inner.hb-style-lisere .hb-lockup{transform-origin:center center}
    .home-hero-inner.is-placed{padding:0}
    .home-hero-inner.is-placed .hb-lockup{position:absolute;left:var(--hb-x,50%);top:var(--hb-y,50%);transform:translate(-50%,-50%) scale(var(--hb-size,1));transform-origin:center center}
    .hb-stars,.hb-ornament{display:none;align-items:center;justify-content:center;gap:14px;width:min(920px,92vw);margin:0 auto}
    .hb-style-enseigne .hb-stars,.hb-style-enseigne .hb-ornament{display:flex}
    .hb-stars span,.hb-ornament span{display:block;height:1px;flex:1;max-width:220px;background:linear-gradient(90deg,transparent,#f4e4b4 18%,#fff6d8 50%,#f4e4b4 82%,transparent)}
    .hb-stars b{font-weight:400;letter-spacing:.38em;font-size:clamp(14px,1.7vw,22px);color:#f6e7b8;text-shadow:0 0 12px rgba(246,231,184,.6);padding-left:.38em}
    .hb-ornament{margin-top:14px}
    .hb-ornament i{color:#f6e7b8;font-style:normal;font-size:11px;text-shadow:0 0 8px rgba(246,231,184,.7)}
    .hb-style-enseigne .hb-lockup h1,.hb-style-enseigne .hb-lockup p{
        font-family:'Cinzel',serif;font-weight:700;text-transform:uppercase;letter-spacing:.08em;word-spacing:-.42em;line-height:1.05;white-space:nowrap;
        background:linear-gradient(180deg,#fff8e4 0%,#f3dc9a 30%,#e2b65a 62%,#c9963a 100%);
        -webkit-background-clip:text;background-clip:text;color:transparent;-webkit-text-fill-color:transparent;
        filter:drop-shadow(0 2px 2px rgba(0,0,0,.35));text-shadow:none;
    }
    .home-hero-inner.hb-style-enseigne h1{font-size:clamp(48px,7.4vw,108px);margin:0}
    .home-hero-inner.hb-style-enseigne p{max-width:none;margin:10px 0 0;padding:0;border:0;box-shadow:none;font-size:clamp(26px,4vw,62px);letter-spacing:.1em;word-spacing:-.48em}
    .home-hero-inner.hb-style-signature h1{font-family:'Cormorant Garamond',serif;font-style:italic;font-weight:600;letter-spacing:1px;text-transform:none}
    .home-hero-inner.hb-style-signature p{font-family:'Cormorant Garamond',serif;font-style:italic;letter-spacing:1px;max-width:none;border:0;padding:0;box-shadow:none}
    .home-hero-inner.hb-style-moderne h1{font-family:'Montserrat',sans-serif;font-weight:700;letter-spacing:.22em;text-transform:uppercase;font-size:clamp(26px,4vw,54px)}
    .home-hero-inner.hb-style-moderne p{font-family:'Montserrat',sans-serif;font-weight:500;letter-spacing:.2em;text-transform:uppercase;font-size:clamp(12px,1.3vw,15px);border:0;padding:0;box-shadow:none}
    .home-hero-inner.hb-style-lisere h1{letter-spacing:.18em;text-transform:uppercase}
    .home-hero-inner.hb-style-lisere h1::after{content:'';display:block;width:88px;height:1px;margin:14px auto 0;background:linear-gradient(90deg,transparent,#e8c56a,transparent)}
    .home-hero-inner.hb-style-lisere p{font-family:'Montserrat',sans-serif;letter-spacing:.28em;text-transform:uppercase;font-size:clamp(12px,1.3vw,15px);max-width:none;border:0;padding:0;box-shadow:none}
    .home-hero-inner p{
        max-width:640px;margin-top:12px;font-size:clamp(16px,1.6vw,20px);line-height:1.5;
        text-shadow:0 2px 16px rgba(0,0,0,.45);
    }
    @keyframes txtFadeUp{from{opacity:0;transform:translateY(28px)}to{opacity:1;transform:translateY(0)}}
    @keyframes goldGlow{
        0%,100%{text-shadow:0 0 12px rgba(212,176,106,.45),0 0 28px rgba(197,160,89,.25),0 2px 20px rgba(0,0,0,.35)}
        50%{text-shadow:0 0 22px rgba(255,232,170,.75),0 0 48px rgba(212,176,106,.5),0 2px 24px rgba(0,0,0,.3)}
    }
    @keyframes whiteGlow{
        0%,100%{text-shadow:0 2px 24px rgba(0,0,0,.45),0 0 40px rgba(255,255,255,.12)}
        50%{text-shadow:0 2px 28px rgba(0,0,0,.4),0 0 60px rgba(255,255,255,.22)}
    }
    @keyframes lineExpand{from{width:0;opacity:0}to{width:48px;opacity:1}}
    .txt-line{display:inline-block;opacity:0;animation:txtFadeUp .9s ease forwards}
    .home-hero-eyebrow .txt-line{animation-delay:.15s}
    .txt-hero-main.txt-line{animation-delay:.3s}
    .txt-hero-sub.txt-line{animation-delay:.5s}
    .home-hero-tagline.txt-line{animation-delay:.65s}
    .home-hero-actions{animation:txtFadeUp .9s .8s ease forwards;opacity:0}
    .home-hero-eyebrow{
        display:block;font-size:clamp(13px,1.3vw,16px);
        color:var(--gold-light);margin-bottom:12px;
        letter-spacing:4px;text-transform:uppercase;font-weight:600;
        text-shadow:0 0 18px rgba(212,176,106,.5),0 0 36px rgba(197,160,89,.25);
    }
    .home-hero-eyebrow::before{
        content:'';display:inline-block;width:28px;height:1px;background:var(--gold-light);
        margin-right:12px;vertical-align:middle;box-shadow:0 0 10px rgba(212,176,106,.6);
    }
    .home-hero h1{
        font-family:'Cormorant Garamond',serif;font-weight:700;line-height:1.02;
        font-size:clamp(44px,6.5vw,78px);color:var(--hb-title,#fff);margin:0 0 6px;
        letter-spacing:3px;
    }
    .home-hero h1 .txt-hero-main{
        display:block;
        text-shadow:0 4px 30px rgba(0,0,0,.5),0 0 50px rgba(255,255,255,.15);
        animation:txtFadeUp .9s .3s ease forwards,whiteGlow 4s ease-in-out infinite;
    }
    .home-hero h1 .gold{
        color:var(--gold-light);font-style:italic;font-weight:600;
        font-size:.48em;display:block;margin-top:8px;letter-spacing:5px;
        text-transform:uppercase;
        animation:txtFadeUp .9s .5s ease forwards,goldGlow 3.2s ease-in-out infinite;
    }
    .home-hero-tagline{
        font-size:clamp(15px,1.5vw,19px);color:rgba(255,255,255,.92);
        max-width:540px;margin:22px 0 34px;line-height:1.7;font-weight:400;
        text-shadow:0 2px 16px rgba(0,0,0,.45);
        border-left:2px solid rgba(212,176,106,.65);
        padding-left:18px;
        box-shadow:-8px 0 20px rgba(212,176,106,.08);
    }
    .home-hero-actions{display:flex;align-items:center;gap:16px;flex-wrap:wrap}
    .btn-discover{
        background:linear-gradient(135deg,var(--gold),var(--gold-light));
        color:#1a1304;font-weight:700;font-size:12px;letter-spacing:1.4px;
        text-transform:uppercase;padding:16px 32px;border:none;border-radius:6px;cursor:pointer;
        transition:transform .2s,box-shadow .2s;
    }
    .btn-discover:hover{transform:translateY(-2px);box-shadow:0 10px 28px rgba(197,160,89,.45)}
    .btn-play{
        width:52px;height:52px;border-radius:50%;border:2px solid rgba(255,255,255,.7);
        background:rgba(255,255,255,.12);color:#fff;font-size:18px;cursor:pointer;
        display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px);
        transition:background .2s,border-color .2s;
    }
    .btn-play:hover{background:rgba(255,255,255,.22);border-color:#fff}

    .home-cta-wrap{
        position:relative;z-index:10;margin-top:-72px;
        padding:0 clamp(16px,3vw,40px);max-width:var(--content-max);
        margin-left:auto;margin-right:auto;
        display:flex;justify-content:center;
    }
    .btn-offers{
        display:inline-flex;align-items:center;justify-content:center;gap:12px;
        padding:18px 42px;border:none;border-radius:50px;cursor:pointer;
        font-family:'Montserrat',sans-serif;font-size:13px;font-weight:700;
        letter-spacing:2px;text-transform:uppercase;color:#1a1304;
        background:linear-gradient(135deg,#e8c878 0%,var(--gold-light) 40%,var(--gold) 100%);
        box-shadow:0 12px 36px rgba(197,160,89,.4),0 0 40px rgba(212,176,106,.18),inset 0 1px 0 rgba(255,255,255,.45);
        transition:transform .25s ease,box-shadow .3s ease;
        position:relative;overflow:hidden;
    }
    .btn-offers::before{
        content:'';position:absolute;inset:0;
        background:linear-gradient(105deg,transparent 35%,rgba(255,255,255,.45) 50%,transparent 65%);
        transform:translateX(-120%);transition:transform .55s ease;
    }
    .btn-offers:hover{
        transform:translateY(-3px) scale(1.02);
        box-shadow:0 18px 48px rgba(197,160,89,.5),0 0 56px rgba(212,176,106,.25),inset 0 1px 0 rgba(255,255,255,.5);
    }
    .btn-offers:hover::before{transform:translateX(120%)}
    .btn-offers span{position:relative;z-index:1}

    .home-section{padding:72px clamp(20px,4vw,48px);max-width:var(--content-max);margin:0 auto;width:100%}
    .home-section-head{
        display:flex;align-items:flex-end;justify-content:space-between;
        gap:20px;margin-bottom:32px;flex-wrap:wrap;
    }
    .home-section-head h2,.home-title-luxe{
        font-family:'Cormorant Garamond',serif;font-size:clamp(28px,3vw,38px);
        color:var(--text-dark);letter-spacing:3px;text-transform:uppercase;font-weight:600;
        position:relative;display:inline-block;
        background:linear-gradient(135deg,var(--text-dark) 20%,#3d4a5c 50%,var(--text-dark) 80%);
        background-size:200% auto;-webkit-background-clip:text;background-clip:text;
        -webkit-text-fill-color:transparent;
        animation:titleShine 6s linear infinite;
    }
    @keyframes titleShine{0%{background-position:0% center}100%{background-position:200% center}}
    .home-section-head h2::after,.home-title-luxe::after{
        content:'';display:block;width:48px;height:2px;margin-top:10px;
        background:linear-gradient(90deg,var(--gold),var(--gold-light),transparent);
        box-shadow:0 0 14px rgba(197,160,89,.45);
        animation:lineExpand .8s ease forwards;
    }
    .home-link{
        font-size:12px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;
        color:var(--text-muted);transition:color .25s,transform .25s,text-shadow .25s;white-space:nowrap;
        position:relative;
    }
    .home-link::after{
        content:'';position:absolute;left:0;bottom:-4px;width:0;height:1px;
        background:linear-gradient(90deg,var(--gold),var(--gold-light));
        box-shadow:0 0 8px rgba(197,160,89,.5);transition:width .3s ease;
    }
    .home-link:hover{color:var(--gold);transform:translateX(4px);text-shadow:0 0 20px rgba(197,160,89,.2)}
    .home-link:hover::after{width:100%}

    .home-rooms-track{
        display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:18px;
    }
    @media(max-width:1200px){.home-rooms-track{grid-template-columns:repeat(3,minmax(0,1fr))}}
    @media(max-width:760px){.home-rooms-track{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:480px){.home-rooms-track{grid-template-columns:1fr}}

    .home-room{
        background:var(--white);border-radius:12px;overflow:hidden;
        border:1px solid rgba(0,0,0,.06);box-shadow:0 4px 20px rgba(0,0,0,.06);
        transition:transform .3s,box-shadow .3s;display:flex;flex-direction:column;
    }
    .home-room:hover{transform:translateY(-6px);box-shadow:0 16px 40px rgba(0,0,0,.1)}
    .home-room-img{position:relative;aspect-ratio:4/3;overflow:hidden;background:#e5e7eb}
    .home-room-img img{width:100%;height:100%;object-fit:cover}
    .home-room-badge{
        position:absolute;top:12px;left:12px;background:var(--gold);color:#1a1304;
        font-size:9px;font-weight:700;letter-spacing:1px;text-transform:uppercase;
        padding:5px 10px;border-radius:4px;
    }
    .home-room-body{padding:16px 16px 18px;flex:1;display:flex;flex-direction:column}
    .home-room-body h3{
        font-family:'Cormorant Garamond',serif;font-size:21px;color:var(--text-dark);
        margin:0 0 10px;font-weight:600;letter-spacing:.5px;
        transition:color .3s,text-shadow .3s;
    }
    .home-room:hover .home-room-body h3{
        color:#0f1a2e;
        text-shadow:0 0 24px rgba(197,160,89,.15);
    }
    .home-room-desc{
        margin:0 0 14px;font-size:12px;color:var(--text-muted);line-height:1.55;
        display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;
    }
    .home-room-foot{
        display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:auto;
    }
    .home-room-price{
        font-size:15px;font-weight:700;color:var(--navy-mid);
        text-shadow:0 0 20px rgba(197,160,89,.08);
    }
    .home-room-price small{font-size:11px;font-weight:500;color:var(--text-muted);-webkit-text-fill-color:var(--text-muted)}
    .btn-room{
        background:linear-gradient(135deg,var(--gold),var(--gold-light));
        color:#1a1304;border:none;border-radius:6px;padding:10px 14px;
        font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;cursor:pointer;
        white-space:nowrap;transition:transform .2s,box-shadow .2s;
    }
    .btn-room:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(197,160,89,.35)}
    .home-gal{
        position:fixed;inset:0;z-index:200;display:none;
        background:rgba(10,23,54,.55);backdrop-filter:blur(8px);
        align-items:center;justify-content:center;padding:20px;
    }
    .home-gal.is-on,.home-gal.is-on[hidden]{display:flex!important}
    .home-gal-card{
        width:min(760px,100%);max-height:92vh;overflow:auto;
        background:#fff;border-radius:16px;padding:22px 22px 18px;
        border:1px solid rgba(197,160,89,.28);
        box-shadow:0 24px 64px rgba(8,20,51,.22);position:relative;
    }
    .home-gal-x{
        position:absolute;top:12px;right:12px;width:36px;height:36px;border-radius:10px;
        border:1px solid rgba(197,160,89,.35);background:#fff;cursor:pointer;font-size:22px;line-height:1;
    }
    .home-gal-kicker{margin:0 0 4px;font:700 11px 'Montserrat',sans-serif;letter-spacing:1.4px;text-transform:uppercase;color:#c5a059}
    .home-gal-price{margin:0 0 8px;font:700 15px 'Montserrat',sans-serif;color:#0a1736}
    .home-gal-desc{margin:0 0 14px;font-size:13px;color:#5b6b7c;line-height:1.55}
    .home-gal-card h3{margin:0 0 8px;font-family:'Cormorant Garamond',serif;font-size:28px;font-weight:600;color:#1a2332}
    .home-gal-main{position:relative;aspect-ratio:16/10;border-radius:12px;overflow:hidden;background:#e9e5dc}
    .home-gal-main img{width:100%;height:100%;object-fit:cover;display:block}
    .home-gal-nav{
        position:absolute;inset:0;display:flex;align-items:center;justify-content:space-between;padding:0 10px;pointer-events:none;
    }
    .home-gal-nav button{
        pointer-events:auto;width:40px;height:40px;border-radius:50%;border:0;cursor:pointer;
        background:rgba(255,255,255,.92);color:#0a1736;font-size:22px;
        box-shadow:0 4px 14px rgba(0,0,0,.18);
    }
    .home-gal-thumbs{display:flex;gap:8px;overflow-x:auto;margin-top:12px}
    .home-gal-thumbs button{
        flex:0 0 auto;width:78px;height:58px;padding:0;border-radius:8px;overflow:hidden;cursor:pointer;
        border:2px solid transparent;background:#efe8d8;
    }
    .home-gal-thumbs button.is-on{border-color:#c5a059}
    .home-gal-thumbs img{width:100%;height:100%;object-fit:cover;display:block}
    .home-gal-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
    .home-gal-reserve{
        background:linear-gradient(135deg,#d4af37,#f3e4a8 45%,#c5a059);color:#0b2a4a;border:0;
        padding:14px 22px;border-radius:999px;font:800 12px 'Montserrat',sans-serif;letter-spacing:1.3px;
        text-transform:uppercase;cursor:pointer;box-shadow:0 10px 24px rgba(212,175,55,.32);
        min-width:170px;transition:transform .2s,box-shadow .2s;
    }
    .home-gal-reserve:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(212,175,55,.42)}
    .home-gal-close-btn{
        background:#fff;color:#0b2a4a;border:1px solid rgba(197,160,89,.4);
        padding:14px 18px;border-radius:999px;font:700 12px 'Montserrat',sans-serif;letter-spacing:1.2px;
        text-transform:uppercase;cursor:pointer;
    }
    .home-resa{
        position:fixed;inset:0;z-index:1200;display:none;align-items:center;justify-content:center;
        padding:20px;background:rgba(10,23,54,.55);backdrop-filter:blur(8px);overflow-y:auto;
    }
    .home-resa.is-on{display:flex}
    .home-resa-card{
        width:min(640px,100%);max-height:92vh;overflow-y:auto;overflow-x:hidden;position:relative;
        background:linear-gradient(165deg,#fff,rgba(247,245,240,.98));
        border:1px solid rgba(197,160,89,.25);border-radius:18px;
        box-shadow:0 24px 64px rgba(0,0,0,.15),0 0 60px rgba(197,160,89,.1);
    }
    .home-resa-x{
        position:absolute;top:14px;right:14px;z-index:10;width:38px;height:38px;border-radius:10px;
        border:1px solid rgba(197,160,89,.2);background:#fff;color:#1a2332;font-size:22px;cursor:pointer;
    }
    .home-resa-hero{position:relative;overflow:hidden;border-radius:16px 16px 0 0;min-height:132px;background:#001526}
    .home-resa-hero-bg{position:absolute;inset:0;background-size:cover;background-position:center;opacity:.45}
    .home-resa-hero::before{
        content:'';position:absolute;inset:0;z-index:1;
        background:linear-gradient(105deg,rgba(0,29,56,.92) 0%,rgba(0,29,56,.7) 48%,rgba(0,29,56,.25) 100%);
    }
    .home-resa-hero-inner{position:relative;z-index:2;display:flex;align-items:center;gap:14px;padding:22px 24px 28px}
    .home-resa-logo{
        width:64px;height:64px;border-radius:50%;object-fit:contain;padding:5px;flex-shrink:0;
        border:2.5px solid #d4af37;background:#f7f1e4;box-shadow:0 8px 20px rgba(0,0,0,.28);
    }
    .home-resa-hotel{margin:0;font:700 28px/1 'Cormorant Garamond',Georgia,serif;color:#fff;text-shadow:0 2px 12px rgba(0,0,0,.35)}
    .home-resa-stars{margin-top:6px;color:#d4af37;letter-spacing:3px;font-size:13px}
    .home-resa-wave{margin-top:-18px;height:28px;line-height:0;position:relative;z-index:3}
    .home-resa-wave svg{width:100%;height:28px;display:block}
    .home-resa-body{padding:8px 24px 24px}
    .home-resa-meta{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;margin-bottom:14px}
    .home-resa-title{font:700 26px/1.1 'Cormorant Garamond',Georgia,serif;color:#0b2a4a;margin:0}
    .home-resa-badge{
        display:inline-block;padding:8px 14px;border-radius:999px;
        background:linear-gradient(145deg,#f8e9b8,#d4af37);color:#0b2a4a;
        font:800 11px 'Montserrat',sans-serif;letter-spacing:.4px;
    }
    .home-resa-date{margin-top:8px;font:600 12px 'Montserrat',sans-serif;color:#5b6b7c}
    .home-resa-room{margin:0 0 14px;font:600 13px 'Montserrat',sans-serif;color:#5b6b7c}
    .home-resa-room b{color:#0b2a4a}
    .home-resa-sec{margin:0 0 8px;font:800 11px 'Montserrat',sans-serif;letter-spacing:1px;text-transform:uppercase;color:#c5a059}
    .home-resa-form{display:grid;grid-template-columns:1fr 1fr;gap:14px}
    @media(max-width:560px){.home-resa-form{grid-template-columns:1fr}}
    .home-resa-form .field{display:flex;flex-direction:column;gap:6px}
    .home-resa-form .field.span2{grid-column:1/-1}
    .home-resa-form label{font-size:11px;color:#6b5a2e;font-weight:700;letter-spacing:.4px;text-transform:none;margin:0}
    .home-resa-form input,.home-resa-form textarea{
        background:linear-gradient(180deg,#fff,#fbfaf7);
        border:1.5px solid rgba(197,160,89,.32);border-radius:12px;
        padding:12px 14px;color:#1a2332;font-family:inherit;font-size:14px;outline:none;
        transition:border-color .2s,box-shadow .2s,background .2s;
        box-shadow:inset 0 1px 0 rgba(255,255,255,.9),0 1px 2px rgba(10,23,54,.04);
    }
    .home-resa-form input{height:48px}
    .home-resa-form textarea{min-height:96px;resize:vertical;line-height:1.5}
    .home-resa-form input:hover,.home-resa-form textarea:hover{border-color:rgba(197,160,89,.55)}
    .home-resa-form input:focus,.home-resa-form textarea:focus{
        border-color:#c5a059;background:#fff;
        box-shadow:0 0 0 4px rgba(197,160,89,.16),0 6px 16px rgba(197,160,89,.08);
    }
    .home-resa-form input::placeholder,.home-resa-form textarea::placeholder{color:#9aa3ad;font-weight:500}
    .home-stay-row{
        grid-column:1/-1;display:flex;flex-wrap:nowrap;gap:8px;align-items:flex-end;
        max-width:100%;overflow:hidden;
    }
    .home-stay-row .field.compact{flex:0 0 84px;max-width:84px}
    .home-date-pair{
        flex:1 1 auto;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;min-width:0;max-width:100%;
    }
    .home-date-wrap{position:relative;display:flex;flex-direction:column;gap:6px;min-width:0}
    .home-date-wrap .home-date-ico{
        position:absolute;left:8px;bottom:14px;width:14px;height:14px;pointer-events:none;color:#c5a059;
    }
    .home-date-wrap input[type="date"]{
        padding:10px 6px 10px 26px;min-width:0;width:100%;max-width:100%;
        height:44px;font-size:12.5px;box-sizing:border-box;color-scheme:light;
    }
    .home-date-wrap input[type="date"]::-webkit-calendar-picker-indicator{opacity:.45;cursor:pointer;margin:0;width:14px;padding:0}
    @media(max-width:560px){
        .home-stay-row{flex-wrap:wrap;overflow:visible}
        .home-stay-row .field.compact{flex:1 1 100px;max-width:140px}
        .home-date-pair{flex:1 1 100%;grid-template-columns:1fr 1fr}
    }
    .home-prefs{
        grid-column:1/-1;margin-top:4px;padding-top:16px;
        border-top:1px solid #e8ebef;display:flex;flex-direction:column;gap:16px;text-transform:none;
    }
    .home-check{display:flex;align-items:flex-start;gap:12px;cursor:pointer;user-select:none}
    .home-check input{
        appearance:none;-webkit-appearance:none;width:18px;height:18px;margin-top:2px;flex:0 0 18px;
        border:1.5px solid #b8c0cc;border-radius:3px;background:#fff;cursor:pointer;padding:0;box-shadow:none;
    }
    .home-check input:checked{
        background:#0b5fff;border-color:#0b5fff;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23fff' stroke-width='2.2' d='M3.5 8.2l2.8 2.8 6.2-6.2'/%3E%3C/svg%3E");
        background-size:12px 12px;background-position:center;background-repeat:no-repeat;
    }
    .home-check-body{display:flex;flex-direction:column;gap:3px;min-width:0}
    .home-check-title{font:600 14px/1.35 'Montserrat',sans-serif;color:#1a2332;text-transform:none}
    .home-check-sub{font:500 12px/1.4 'Montserrat',sans-serif;color:#6b7280;text-transform:none}
    .home-radio-block{display:flex;flex-direction:column;gap:10px}
    .home-radio-q{font:700 14px/1.35 'Montserrat',sans-serif;color:#1a2332;text-transform:none;margin:0}
    .home-radio-row{display:flex;flex-wrap:wrap;gap:18px 28px}
    .home-radio{
        display:inline-flex;align-items:center;gap:10px;cursor:pointer;user-select:none;
        font:500 14px/1.3 'Montserrat',sans-serif;color:#1a2332;text-transform:none;
    }
    .home-radio input{
        appearance:none;-webkit-appearance:none;width:18px;height:18px;border-radius:50%;
        border:1.5px solid #b8c0cc;background:#fff;padding:0;box-shadow:none;cursor:pointer;
        display:grid;place-content:center;
    }
    .home-radio input::before{
        content:'';width:8px;height:8px;border-radius:50%;background:#0b5fff;transform:scale(0);
        transition:transform .12s ease;
    }
    .home-radio input:checked{border-color:#0b5fff}
    .home-radio input:checked::before{transform:scale(1)}
    .home-resa-actions{grid-column:1/-1;display:flex;gap:10px;margin-top:8px}
    .home-resa-send{
        flex:1;background:linear-gradient(135deg,#d4af37,#f3e4a8 45%,#c5a059);color:#0b2a4a;border:0;
        padding:15px 22px;border-radius:999px;font:800 12px 'Montserrat',sans-serif;letter-spacing:1.4px;
        text-transform:uppercase;cursor:pointer;box-shadow:0 10px 24px rgba(212,175,55,.32);
    }
    .home-resa-cancel{
        flex:1;background:#fff;color:#0b2a4a;border:1px solid rgba(197,160,89,.4);
        padding:14px 18px;border-radius:999px;font:700 12px 'Montserrat',sans-serif;letter-spacing:1.2px;
        text-transform:uppercase;cursor:pointer;
    }
    .home-thanks{text-align:center;padding:28px 18px 18px}
    .home-thanks-ico{
        width:72px;height:72px;margin:0 auto 16px;border-radius:50%;
        display:flex;align-items:center;justify-content:center;
        background:linear-gradient(145deg,#f8e9b8,#d4af37);color:#0b2a4a;font-size:30px;font-weight:700;
        box-shadow:0 10px 24px rgba(212,175,55,.3);
    }
    .home-thanks h2{font-family:'Cormorant Garamond',serif;font-size:32px;color:#0b2a4a;margin:0 0 10px}
    .home-thanks p{font-size:14px;color:#5b6b7c;line-height:1.65;margin:0 0 10px}
    .home-thanks .home-ref{font-weight:700;color:#0b2a4a}

    .home-services{
        background:
            radial-gradient(circle at 50% 0%,rgba(197,160,89,.12),transparent 42%),
            linear-gradient(180deg,#fbf8f2 0%,#f4efe6 100%);
        padding:64px clamp(20px,4vw,48px) 48px;
        border-top:1px solid rgba(197,160,89,.18);
    }
    .home-services-inner{max-width:var(--content-max);margin:0 auto}
    .home-services h2{
        font-family:'Cormorant Garamond',serif;font-size:clamp(28px,3vw,38px);
        text-align:center;color:#0a1736;letter-spacing:3.4px;text-transform:uppercase;
        margin-bottom:36px;font-weight:600;position:relative;
    }
    .home-services h2::before,.home-services h2::after{
        content:'';display:inline-block;width:48px;height:1px;background:linear-gradient(90deg,transparent,var(--gold),transparent);
        vertical-align:middle;margin:0 16px;
    }
    .home-services-grid{
        display:flex;flex-wrap:wrap;justify-content:center;align-items:stretch;gap:16px;
    }
    .home-svc{
        position:relative;text-align:center;padding:22px 14px 18px;
        flex:0 1 148px;width:148px;max-width:168px;
        background:#fff;border:1px solid rgba(197,160,89,.22);border-radius:18px;
        box-shadow:0 10px 24px rgba(10,23,54,.06);
        transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease;
    }
    .home-svc:hover{
        transform:translateY(-6px);
        border-color:rgba(197,160,89,.5);
        box-shadow:0 16px 32px rgba(197,160,89,.16);
    }
    .home-svc .ico{
        width:62px;height:62px;margin:0 auto 12px;border-radius:50%;
        display:flex;align-items:center;justify-content:center;
        background:linear-gradient(160deg,#fff8e8,#f0ddb0);
        color:#8a6a2f;font-size:28px;
        border:1px solid rgba(197,160,89,.4);
        box-shadow:0 8px 18px rgba(197,160,89,.18), inset 0 1px 0 rgba(255,255,255,.8);
    }
    a.home-svc,button.home-svc{display:block;color:inherit;text-decoration:none}
    button.home-svc{font:inherit;cursor:pointer;appearance:none}
    .home-svc > span{
        display:block;font-size:12px;font-weight:700;color:#0a1736;letter-spacing:.7px;
        text-transform:uppercase;line-height:1.35;transition:color .3s;
    }
    .home-svc:hover > span{color:#8a6a2f}
    .home-svc.is-off{display:none!important}
    .home-svc-eye{
        display:none;position:absolute;top:8px;right:8px;z-index:5;
        width:28px;height:28px;border-radius:50%;border:1px solid rgba(197,160,89,.45);
        background:#fff;color:#8a6a2f;cursor:pointer;font-size:14px;line-height:1;
        align-items:center;justify-content:center;box-shadow:0 4px 12px rgba(10,23,54,.12);
    }
    body.hb-edit .home-svc-eye{display:inline-flex}

    .home-promos{
        padding:28px clamp(20px,4vw,48px) 20px;max-width:var(--content-max);margin:0 auto;
        background:linear-gradient(180deg,#f4efe6 0%,#fff 100%);
    }
    .home-promos-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
    @media(max-width:900px){.home-promos-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:480px){.home-promos-grid{grid-template-columns:1fr}}
    .home-promo{
        position:relative;border-radius:18px;overflow:hidden;min-height:188px;
        padding:22px 20px 20px;display:flex;flex-direction:column;justify-content:flex-end;
        background:var(--navy-mid) center/cover no-repeat;color:#fff;
        border:1px solid rgba(197,160,89,.28);
        box-shadow:0 14px 30px rgba(10,23,54,.14);
        transition:transform .28s ease,box-shadow .28s ease;
    }
    .home-promo:hover{transform:translateY(-6px);box-shadow:0 20px 36px rgba(10,23,54,.22)}
    .home-promo::before{
        content:'';position:absolute;inset:0;
        background:linear-gradient(180deg,rgba(10,23,54,.18) 0%,rgba(10,23,54,.55) 42%,rgba(10,23,54,.92) 100%);
    }
    .home-promo::after{
        content:'';position:absolute;left:18px;right:18px;top:0;height:3px;
        background:linear-gradient(90deg,transparent,#d4b06a,transparent);
        z-index:2;
    }
    .home-promo>*{position:relative;z-index:1}
    .home-promo .p-ico{
        width:42px;height:42px;border-radius:50%;margin-bottom:12px;
        display:flex;align-items:center;justify-content:center;
        background:rgba(255,255,255,.14);border:1px solid rgba(212,176,106,.55);
        font-size:20px;backdrop-filter:blur(4px);
    }
    .home-promo h4{
        font-family:'Cormorant Garamond',serif;font-size:24px;margin:0 0 6px;font-weight:600;
        text-shadow:0 2px 16px rgba(0,0,0,.4);
        letter-spacing:.4px;
    }
    .home-promo p{
        font-size:12px;opacity:.95;margin:0;font-weight:600;letter-spacing:.3px;
        color:#f3e2b8;text-shadow:0 1px 8px rgba(0,0,0,.35);
    }

    .home-trust{
        background:linear-gradient(180deg,#fff 0%,#f7f3ea 100%);
        border-top:1px solid rgba(197,160,89,.14);
        padding:18px clamp(20px,4vw,48px) 36px;
    }
    .home-trust-inner{
        max-width:var(--content-max);margin:0 auto;
        display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;
    }
    @media(max-width:760px){.home-trust-inner{grid-template-columns:repeat(2,minmax(0,1fr))}}
    .home-trust-item{
        display:flex;align-items:center;gap:12px;
        background:#fff;border:1px solid rgba(197,160,89,.2);border-radius:16px;
        padding:14px 14px;box-shadow:0 8px 20px rgba(10,23,54,.05);
        transition:transform .22s ease,box-shadow .22s ease,border-color .22s ease;
    }
    .home-trust-item:hover{
        transform:translateY(-3px);
        border-color:rgba(197,160,89,.45);
        box-shadow:0 12px 24px rgba(197,160,89,.14);
    }
    .home-trust-item .t-ico{
        width:46px;height:46px;border-radius:50%;flex-shrink:0;
        background:linear-gradient(160deg,#fff8e8,#f0ddb0);color:#8a6a2f;
        display:flex;align-items:center;justify-content:center;font-size:20px;
        border:1px solid rgba(197,160,89,.35);
    }
    .home-trust-item b{
        display:block;font-size:13px;color:#0a1736;font-weight:700;
        letter-spacing:.3px;transition:color .3s;
    }
    .home-trust-item:hover b{color:#8a6a2f}
    .home-trust-item span{font-size:11px;color:var(--text-muted);line-height:1.4}

    .home-about{
        padding:64px clamp(20px,4vw,48px);max-width:100%;margin:0 auto;text-align:center;
        background:var(--hb-about-bg,#0a1736);
        --hb-about-title:var(--hb-about-title-color,#8b93a3);
        --hb-about-accent-color:var(--hb-about-accent,#c5a059);
        --hb-about-body:var(--hb-about-text-color,#c5cbd6);
    }
    .home-about h2{
        font-size:clamp(28px,3.5vw,36px);
        color:var(--hb-about-title);margin-bottom:18px;letter-spacing:2px;
        position:relative;display:inline-block;
    }
    .home-about.hb-about-serif h2{font-family:'Cormorant Garamond',serif;font-weight:600}
    .home-about.hb-about-moderne h2{font-family:'Montserrat',sans-serif;font-weight:700;text-transform:uppercase;letter-spacing:.18em;font-size:clamp(18px,2.4vw,28px)}
    .home-about.hb-about-signature h2{font-family:'Cormorant Garamond',serif;font-style:italic;font-weight:500}
    .home-about.hb-about-enseigne h2{
        font-family:'Cinzel',serif;font-weight:700;text-transform:uppercase;letter-spacing:.12em;
        background:linear-gradient(180deg,color-mix(in srgb,var(--hb-about-accent-color) 35%,#fff),var(--hb-about-accent-color) 55%,color-mix(in srgb,var(--hb-about-accent-color) 70%,#000));
        -webkit-background-clip:text;background-clip:text;color:transparent;-webkit-text-fill-color:transparent;
    }
    .home-about.hb-about-enseigne h2 em{
        background:linear-gradient(180deg,color-mix(in srgb,var(--hb-about-accent-color) 35%,#fff),var(--hb-about-accent-color) 55%,color-mix(in srgb,var(--hb-about-accent-color) 70%,#000));
        -webkit-background-clip:text;background-clip:text;color:transparent;-webkit-text-fill-color:transparent;
    }
    .home-about h2::after{
        content:'';position:absolute;left:50%;bottom:-8px;transform:translateX(-50%);
        width:60px;height:2px;background:linear-gradient(90deg,transparent,var(--hb-about-accent-color),transparent);
        box-shadow:0 0 12px color-mix(in srgb,var(--hb-about-accent-color) 50%,transparent);
    }
    .home-about p{
        font-size:16px;color:var(--hb-about-body);line-height:1.8;letter-spacing:.2px;max-width:820px;margin:0 auto;
    }
    .home-about em{color:var(--hb-about-accent-color);font-style:normal;font-weight:600;-webkit-text-fill-color:var(--hb-about-accent-color)}
    .home-about.hb-about-enseigne em{-webkit-text-fill-color:transparent}

    @media(max-width:560px){
        .btn-offers{padding:16px 28px;font-size:12px;letter-spacing:1.4px;width:100%;max-width:360px}
    }
</style>
@endpush

@section('content')
@php
    $allRooms = collect(\App\Support\HotelState::publicRooms());
@endphp

<section class="home-hero" data-hb-zone="hero" aria-label="Hotel Al Jazzera">
    <img class="hb-photo" src="{{ $habillage['image_url'] ?? asset('images/hotel-hero.png') }}" alt="">
    @include('partials.hb-writings', ['zone' => 'hero'])
</section>

<div class="home-cta-wrap" data-hb-zone="offres">
    <a href="{{ route('chambres') }}" class="btn-offers"><span>Découvrez nos offres</span></a>
    @include('partials.hb-writings', ['zone' => 'offres'])
</div>

<section class="home-section" id="chambres" data-hb-zone="chambres">
    <div class="home-section-head">
        <h2 class="serif">Nos Chambres &amp; Suites</h2>
        <a href="{{ route('chambres') }}#chambres-list" class="home-link">Voir toutes les chambres &rarr;</a>
    </div>
    <div class="home-rooms-track" id="homeRooms">
        @foreach($allRooms as $room)
        @php
            $num = (string) ($room['num'] ?? '');
            $img = (string) ($room['img'] ?? '');
            $imgSrc = $img !== '' ? $img : asset('images/rooms/default.svg');
            $desc = trim((string) (($room['longDesc'] ?? '') ?: ($room['desc'] ?? '')));
        @endphp
        <article class="home-room" data-num="{{ $num }}">
            <div class="home-room-img" data-num="{{ $num }}">
                <img src="{{ $imgSrc }}" alt="{{ $room['title'] }}" loading="lazy">
                <button type="button" class="aj-like" data-room-like="{{ $num }}" aria-pressed="false" aria-label="Apprécier cette chambre">
                    <span class="aj-like-ico" aria-hidden="true">♡</span>
                    <span class="aj-like-n">0</span>
                </button>
            </div>
            <div class="home-room-body">
                <h3 class="serif">{{ $room['title'] }}</h3>
                @if($desc !== '')
                <p class="home-room-desc">{{ $desc }}</p>
                @endif
                <div class="home-room-foot">
                    <div class="home-room-price room-price">{{ number_format((float) $room['price'], 2, '.', ' ') }} <small>/ nuit</small></div>
                    <button type="button" class="btn-room" data-room-details="{{ $num }}">Voir les détails</button>
                </div>
            </div>
        </article>
        @endforeach
    </div>
    @include('partials.hb-writings', ['zone' => 'chambres'])
</section>
<div class="home-gal" id="homeGal" hidden>
    <div class="home-gal-card" role="dialog" aria-modal="true" aria-label="Photos de la chambre">
        <button type="button" class="home-gal-x" id="homeGalClose" aria-label="Fermer">×</button>
        <p class="home-gal-kicker" id="homeGalNum"></p>
        <h3 id="homeGalTitle"></h3>
        <p class="home-gal-price" id="homeGalPrice"></p>
        <p class="home-gal-desc" id="homeGalDesc"></p>
        <div class="home-gal-main" id="homeGalMain">
            <img id="homeGalImg" alt="">
            <div class="home-gal-nav" id="homeGalNav">
                <button type="button" id="homeGalPrev" aria-label="Photo précédente">‹</button>
                <button type="button" id="homeGalNext" aria-label="Photo suivante">›</button>
            </div>
        </div>
        <div class="home-gal-thumbs" id="homeGalThumbs"></div>
        <div class="home-gal-actions">
            <button type="button" class="home-gal-reserve" id="homeGalReserve">Réserver</button>
            <button type="button" class="home-gal-close-btn" id="homeGalCloseBtn">Fermer</button>
        </div>
    </div>
</div>
<div class="home-resa" id="homeResa" hidden>
    <div class="home-resa-card" role="dialog" aria-modal="true" aria-label="Demande de réservation">
        <button type="button" class="home-resa-x" id="homeResaClose" aria-label="Fermer">×</button>
        <div id="homeResaContent"></div>
    </div>
</div>

@php
    $hbServices = $habillage['services'] ?? \App\Support\Habillage::defaultServices();
    $hbEdit = request()->boolean('hb-edit');
    $hbVisibleServices = $hbEdit ? $hbServices : array_values(array_filter($hbServices, fn ($s) => ($s['visible'] ?? true)));
@endphp
@if(count($hbVisibleServices))
<section class="home-services" id="services" data-hb-zone="services">
    <div class="home-services-inner">
        <h2 class="serif">Nos Services Premium</h2>
        <div class="home-services-grid" id="homeServicesGrid">
            @foreach($hbVisibleServices as $svc)
                @php $svcMenu = !$hbEdit && ($svc['id'] ?? '') === 'restaurant'; @endphp
                @if($svcMenu)
                <button type="button" class="home-svc{{ ($svc['visible'] ?? true) ? '' : ' is-off' }}" data-svc-id="{{ $svc['id'] }}" data-open-carte>
                    <div class="ico">{{ $svc['icon'] }}</div>
                    <span>{{ $svc['label'] }}</span>
                </button>
                @else
                <div class="home-svc{{ ($svc['visible'] ?? true) ? '' : ' is-off' }}" data-svc-id="{{ $svc['id'] }}">
                    @if($hbEdit)
                        <button type="button" class="home-svc-eye" data-svc-toggle="{{ $svc['id'] }}" title="{{ ($svc['visible'] ?? true) ? 'Masquer' : 'Afficher' }}" aria-label="{{ ($svc['visible'] ?? true) ? 'Masquer' : 'Afficher' }}">{{ ($svc['visible'] ?? true) ? '👁' : '🙈' }}</button>
                    @endif
                    <div class="ico">{{ $svc['icon'] }}</div>
                    <span>{{ $svc['label'] }}</span>
                </div>
                @endif
            @endforeach
        </div>
    </div>
    @include('partials.hb-writings', ['zone' => 'services'])
</section>
@endif
@unless(request()->boolean('hb-edit'))
    @include('partials.restaurant-board')
@endunless

<section class="home-promos" data-hb-zone="promos">
    <div class="home-promos-grid">
        <article class="home-promo" style="background-image:url('https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?w=600&h=400&fit=crop&q=80')">
            <div class="p-ico">&#128737;</div>
            <h4>Réservation Sécurisée</h4>
            <p>Meilleur tarif garanti</p>
        </article>
        <article class="home-promo" style="background-image:url('https://images.unsplash.com/photo-1564501049412-61c3a3083791?w=600&h=400&fit=crop&q=80')">
            <div class="p-ico">&#128241;</div>
            <h4>Check-in en ligne</h4>
            <p>Gagnez du temps</p>
        </article>
        <article class="home-promo" style="background-image:url('https://images.unsplash.com/photo-1571896349842-33c89424de2d?w=600&h=400&fit=crop&q=80')">
            <div class="p-ico">&#127991;</div>
            <h4>Offres Exclusives</h4>
            <p>Jusqu'à -30%</p>
        </article>
        <article class="home-promo" style="background-image:url('https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=600&h=400&fit=crop&q=80')">
            <div class="p-ico">&#128081;</div>
            <h4>Programme de Fidélité</h4>
            <p>Des avantages uniques</p>
        </article>
    </div>
    @include('partials.hb-writings', ['zone' => 'promos'])
</section>

<section class="home-trust" data-hb-zone="confiance">
    <div class="home-trust-inner">
        <div class="home-trust-item">
            <span class="t-ico">&#128176;</span>
            <div><b>Meilleur prix garanti</b><span>Tarifs officiels</span></div>
        </div>
        <div class="home-trust-item">
            <span class="t-ico">&#128197;</span>
            <div><b>Annulation gratuite</b><span>Sous conditions</span></div>
        </div>
        <div class="home-trust-item">
            <span class="t-ico">&#128222;</span>
            <div><b>Support 24/7</b><span>À votre écoute</span></div>
        </div>
        <div class="home-trust-item">
            <span class="t-ico">&#11088;</span>
            <div><b>Avis des clients</b><span>4.8/5 — 1 200 avis</span></div>
        </div>
    </div>
    @include('partials.hb-writings', ['zone' => 'confiance'])
</section>

@php
    $hbAbout = $habillage['about'] ?? \App\Support\Habillage::defaultAbout();
    $hbAboutStyle = in_array($hbAbout['style'] ?? '', ['serif','moderne','signature','enseigne'], true) ? $hbAbout['style'] : 'serif';
@endphp
<section
    class="home-about hb-about-{{ $hbAboutStyle }}"
    id="apropos"
    data-hb-zone="apropos"
    style="--hb-about-bg:{{ $hbAbout['bg'] }};--hb-about-title-color:{{ $hbAbout['title_color'] }};--hb-about-accent:{{ $hbAbout['accent'] }};--hb-about-text-color:{{ $hbAbout['text_color'] }};"
>
    <h2><span data-hb-about="title">{{ $hbAbout['title'] }}</span><em data-hb-about="brand">{{ $hbAbout['brand'] }}</em></h2>
    <p data-hb-about="text">{!! $hbAbout['text'] !!}</p>
    @include('partials.hb-writings', ['zone' => 'apropos'])
</section>
@endsection

@push('scripts')
@php
    $cfgHotelHome = data_get(\App\Support\HotelState::load(), 'keys.aj_cfg_hotel', []);
    if (!is_array($cfgHotelHome)) $cfgHotelHome = [];
    $publicHotelHome = [
        'raison' => $cfgHotelHome['raison'] ?? 'Al Jazeera Hotel',
        'statut' => $cfgHotelHome['statut'] ?? '5',
        'logo' => asset('images/logo.png'),
        'hero' => asset('images/hotel-hero.png'),
    ];
@endphp
<script>window.AJ_HOTEL_DEFAULTS=@json(config('hotel_rooms'));window.AJ_SERVER_CATALOG=@json(\App\Support\HotelState::publicCatalog());window.AJ_PUBLIC_HOTEL=@json($publicHotelHome);</script>
<script src="{{ asset('js/hotel-content.js') }}?v={{ filemtime(public_path('js/hotel-content.js')) }}"></script>
<script>
(function(){
    if(!window.AJ_HOTEL)return;
    const HOTEL=window.AJ_PUBLIC_HOTEL||{raison:'Al Jazeera Hotel',statut:'5',logo:'/images/logo.png',hero:'/images/hotel-hero.png'};
    const today=()=>new Date().toISOString().slice(0,10);
    const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    function roomGuests(room){
        if(room&&room.guests)return room.guests;
        const t=String(room?.type||'');
        return t.includes('suite')||t==='double'?3:2;
    }
    function bindHomeDetails(){
        document.querySelectorAll('[data-room-details]').forEach(btn=>{
            btn.addEventListener('click',()=>openDetails(btn.dataset.roomDetails));
        });
    }
    function renderHomeRooms(){
        const track=document.getElementById('homeRooms');
        const rooms=window.AJ_HOTEL.getCatalog();
        if(!track||!rooms.length)return;
        track.innerHTML=rooms.map(room=>{
            const img=room.img||window.AJ_HOTEL.PLACEHOLDER||'/images/rooms/default.svg';
            return `<article class="home-room" data-num="${esc(room.num)}">
                <div class="home-room-img" data-num="${esc(room.num)}">
                    <img src="${esc(img)}" alt="${esc(room.title)}" loading="lazy">
                    ${window.AJ_APPRECIATE?window.AJ_APPRECIATE.buttonHtml(room.num):''}
                </div>
                <div class="home-room-body">
                    <h3 class="serif">${esc(room.title)}</h3>
                    ${(() => { const d=String(room.longDesc||room.desc||'').trim(); return d?`<p class="home-room-desc">${esc(d)}</p>`:''; })()}
                    <div class="home-room-foot">
                        <div class="home-room-price room-price">${ajMoneyDH(room.price)} <small>/ nuit</small></div>
                        <button type="button" class="btn-room" data-room-details="${esc(room.num)}">Voir les détails</button>
                    </div>
                </div>
            </article>`;
        }).join('');
        bindHomeDetails();
    }

    const gal=document.getElementById('homeGal');
    const galImg=document.getElementById('homeGalImg');
    const galThumbs=document.getElementById('homeGalThumbs');
    const galNav=document.getElementById('homeGalNav');
    const resa=document.getElementById('homeResa');
    const resaContent=document.getElementById('homeResaContent');
    let photos=[],photoIdx=0,currentNum='',currentRoom=null;

    function roomPhotos(room){
        const skip=window.AJ_HOTEL.PLACEHOLDER||'/images/rooms/default.svg';
        let list=Array.isArray(room.imgs)?room.imgs.map(String).filter(Boolean):[];
        if(room.img&&!list.includes(room.img))list.unshift(room.img);
        list=[...new Set(list.filter(src=>src&&src!==skip&&!src.endsWith('/default.svg')))];
        if(!list.length&&room.img)list=[room.img];
        return list;
    }
    function paintPhoto(){
        if(!photos.length||!galImg)return;
        galImg.src=photos[photoIdx];
        galThumbs?.querySelectorAll('button').forEach((btn,i)=>btn.classList.toggle('is-on',i===photoIdx));
    }
    function hotelBrandHead(){
        const stars='★'.repeat(Math.max(1,Math.min(5,parseInt(HOTEL.statut,10)||5)));
        return `<div class="home-resa-hero">
            <div class="home-resa-hero-bg" style="background-image:url('${esc(HOTEL.hero||'/images/hotel-hero.png')}')"></div>
            <div class="home-resa-hero-inner">
                <img class="home-resa-logo" src="${esc(HOTEL.logo||'/images/logo.png')}" alt="Logo">
                <div>
                    <h3 class="home-resa-hotel">${esc(HOTEL.raison||'Al Jazeera Hotel')}</h3>
                    <div class="home-resa-stars">${esc(stars)}</div>
                </div>
            </div>
        </div>
        <div class="home-resa-wave" aria-hidden="true">
            <svg viewBox="0 0 1200 40" preserveAspectRatio="none">
                <path d="M0,18 C200,38 400,2 600,20 C800,38 1000,6 1200,18 L1200,40 L0,40 Z" fill="#fff"/>
            </svg>
        </div>`;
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
    function resolveRoom(num){
        return window.AJ_HOTEL.getRoom(num);
    }
    function openDetails(num){
        const room=resolveRoom(num);
        const card=document.querySelector('.home-room[data-num="'+CSS.escape(String(num))+'"]');
        if(!room||!gal)return;
        currentNum=String(num||'');
        currentRoom=room;
        gal.dataset.num=currentNum;
        const galMain=document.getElementById('homeGalMain');
        if(galMain)galMain.dataset.num=currentNum;
        photos=roomPhotos(room);
        photoIdx=0;
        const fallback=card?.querySelector('.home-room-img img')?.src||'';
        if(!photos.length&&fallback)photos=[fallback];
        const numEl=document.getElementById('homeGalNum');
        const titleEl=document.getElementById('homeGalTitle');
        if(numEl)numEl.textContent='Chambre '+room.num;
        if(titleEl)titleEl.textContent=room.title||'';
        const priceEl=document.getElementById('homeGalPrice');
        if(priceEl)priceEl.textContent='Tarif : '+ajMoneyDH(room.price||0)+' / nuit';
        const descEl=document.getElementById('homeGalDesc');
        if(descEl){
            const d=String(room.longDesc||room.desc||'').trim();
            descEl.textContent=d;
            descEl.hidden=!d;
        }
        if(galImg)galImg.alt=titleEl?titleEl.textContent:'';
        if(galNav)galNav.hidden=photos.length<2;
        if(galThumbs){
            galThumbs.hidden=photos.length<2;
            galThumbs.innerHTML=photos.map((src,i)=>'<button type="button" data-i="'+i+'" class="'+(i===0?'is-on':'')+'"><img src="'+src.replace(/"/g,'')+'" alt=""></button>').join('');
        }
        paintPhoto();
        gal.hidden=false;
        gal.classList.add('is-on');
        document.body.style.overflow='hidden';
    }
    function closeDetails(){
        if(!gal)return;
        gal.classList.remove('is-on');
        gal.hidden=true;
        if(!resa||!resa.classList.contains('is-on'))document.body.style.overflow='';
    }
    function closeResa(){
        if(!resa)return;
        resa.classList.remove('is-on');
        resa.hidden=true;
        document.body.style.overflow='';
    }
    function showThanks(room,ref){
        if(!resa||!resaContent)return;
        resaContent.innerHTML=`
            ${hotelBrandHead()}
            <div class="home-thanks">
                <div class="home-thanks-ico">✓</div>
                <h2>Merci pour votre confiance</h2>
                <p>Votre demande de réservation pour la <strong>chambre ${esc(room.num)}</strong> a bien été envoyée.</p>
                <p class="home-ref">Réf. ${esc(ref)}</p>
                <p>Notre équipe vous recontactera très bientôt pour confirmer votre séjour.</p>
                <div class="home-gal-actions" style="justify-content:center">
                    <button type="button" class="home-gal-reserve" id="homeThanksOk">Fermer</button>
                </div>
            </div>`;
        document.getElementById('homeThanksOk')?.addEventListener('click',closeResa);
    }
    function openReserveForm(room){
        if(!room||!resa||!resaContent)return;
        closeDetails();
        const dateDemande=today();
        const ref=nextPublicRef();
        const arrivee=today();
        const dateLbl=typeof ajDate==='function'?ajDate(dateDemande):dateDemande;
        const label=room.title||'';
        resaContent.innerHTML=`
            ${hotelBrandHead()}
            <div class="home-resa-body">
                <div class="home-resa-meta">
                    <div>
                        <h2 class="home-resa-title">Demande de réservation</h2>
                        <p class="home-resa-date">Date : ${esc(dateLbl)}</p>
                    </div>
                    <div class="home-resa-badge">Réf ${esc(ref)}</div>
                </div>
                <p class="home-resa-room">Chambre <b>${esc(room.num)}</b> · ${esc(label)} · ${ajMoneyDH(room.price||0)} / nuit</p>
                <form class="home-resa-form" id="homeResaForm" onsubmit="return false" autocomplete="off">
                    <div class="field span2"><div class="home-resa-sec">Informations personnelles</div></div>
                    <div class="field"><label>Nom complet</label><input type="text" id="hr_nom" placeholder="Nom et prénom" required></div>
                    <div class="field"><label>Nationalité</label><input type="text" id="hr_nationalite" placeholder="Ex. Marocaine" required></div>
                    <div class="field"><label>CIN / Identité</label><input type="text" id="hr_cin" placeholder="N° document" required></div>
                    <div class="field"><label>Contact</label><input type="tel" id="hr_tel" placeholder="06 XX XX XX XX" required></div>
                    <div class="field span2"><div class="home-resa-sec">Informations hébergement</div></div>
                    <div class="home-stay-row">
                        <div class="field compact"><label>Personnes</label><input type="number" id="hr_personnes" min="1" max="20" value="1" required></div>
                        <div class="field compact"><label>Nuités</label><input type="number" id="hr_nuits" min="1" max="90" value="1" required></div>
                        <div class="home-date-pair">
                            <div class="home-date-wrap">
                                <label>Du</label>
                                <svg class="home-date-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                <input type="date" id="hr_arrivee" value="${arrivee}" required>
                            </div>
                            <div class="home-date-wrap">
                                <label>Au</label>
                                <svg class="home-date-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                <input type="date" id="hr_depart" value="${addDaysIso(arrivee,1)}" required>
                            </div>
                        </div>
                    </div>
                    <div class="field span2"><label>Notes <span style="font-weight:500;color:#9aa3ad">(facultatif)</span></label><textarea id="hr_notes" placeholder="Demandes spéciales, heure d'arrivée, préférences…" maxlength="1000"></textarea></div>
                    <div class="home-prefs">
                        <label class="home-check">
                            <input type="checkbox" id="hr_confirm_sms" checked>
                            <span class="home-check-body">
                                <span class="home-check-title">Oui, je souhaite recevoir une confirmation numérique gratuite (recommandé)</span>
                                <span class="home-check-sub">Nous allons vous envoyer une confirmation par SMS.</span>
                            </span>
                        </label>
                        <div class="home-radio-block">
                            <p class="home-radio-q">Pour qui réservez-vous ? <span style="font-weight:500;color:#6b7280">(facultatif)</span></p>
                            <div class="home-radio-row">
                                <label class="home-radio"><input type="radio" name="hr_pour_qui" value="principal" checked> Je suis le client principal</label>
                                <label class="home-radio"><input type="radio" name="hr_pour_qui" value="autre"> Je réserve pour un autre client</label>
                            </div>
                        </div>
                        <div class="home-radio-block">
                            <p class="home-radio-q">Vous voyagez pour le travail ? <span style="font-weight:500;color:#6b7280">(facultatif)</span></p>
                            <div class="home-radio-row">
                                <label class="home-radio"><input type="radio" name="hr_travail" value="oui"> Oui</label>
                                <label class="home-radio"><input type="radio" name="hr_travail" value="non" checked> Non</label>
                            </div>
                        </div>
                    </div>
                    <div class="home-resa-actions">
                        <button type="submit" class="home-resa-send">Envoyer</button>
                        <button type="button" class="home-resa-cancel" id="hrAnnuler">Annuler</button>
                    </div>
                </form>
            </div>`;
        const syncNuitsFromDates=()=>{
            const a=document.getElementById('hr_arrivee')?.value||arrivee;
            const d=document.getElementById('hr_depart')?.value||'';
            if(!a||!d)return;
            const t0=new Date(a+'T00:00:00').getTime();
            const t1=new Date(d+'T00:00:00').getTime();
            if(Number.isNaN(t0)||Number.isNaN(t1)||t1<=t0)return;
            const n=Math.max(1,Math.round((t1-t0)/86400000));
            const el=document.getElementById('hr_nuits');
            if(el)el.value=String(n);
        };
        const syncDepartFromNuits=()=>{
            const a=document.getElementById('hr_arrivee')?.value||arrivee;
            const n=Math.max(1,parseInt(document.getElementById('hr_nuits')?.value,10)||1);
            const dep=document.getElementById('hr_depart');
            if(dep)dep.value=addDaysIso(a,n);
        };
        document.getElementById('hr_arrivee')?.addEventListener('change',syncDepartFromNuits);
        document.getElementById('hr_depart')?.addEventListener('change',syncNuitsFromDates);
        document.getElementById('hr_nuits')?.addEventListener('input',syncDepartFromNuits);
        document.getElementById('hrAnnuler')?.addEventListener('click',()=>{closeResa();openDetails(room.num);});
        document.getElementById('homeResaForm')?.addEventListener('submit',()=>{
            const nom=document.getElementById('hr_nom')?.value.trim()||'';
            const nationalite=document.getElementById('hr_nationalite')?.value.trim()||'';
            const cin=document.getElementById('hr_cin')?.value.trim()||'';
            const tel=document.getElementById('hr_tel')?.value.trim()||'';
            const notes=document.getElementById('hr_notes')?.value.trim()||'';
            const confirmSms=!!document.getElementById('hr_confirm_sms')?.checked;
            const pourQui=document.querySelector('input[name="hr_pour_qui"]:checked')?.value||'principal';
            const travail=document.querySelector('input[name="hr_travail"]:checked')?.value||'non';
            const personnes=Math.max(1,parseInt(document.getElementById('hr_personnes')?.value,10)||1);
            const dateArr=document.getElementById('hr_arrivee')?.value||arrivee;
            let dateDep=document.getElementById('hr_depart')?.value||'';
            let nuitsVal=Math.max(1,parseInt(document.getElementById('hr_nuits')?.value,10)||1);
            if(dateArr&&dateDep){
                const t0=new Date(dateArr+'T00:00:00').getTime();
                const t1=new Date(dateDep+'T00:00:00').getTime();
                if(!Number.isNaN(t0)&&!Number.isNaN(t1)&&t1>t0)nuitsVal=Math.max(1,Math.round((t1-t0)/86400000));
                else dateDep=addDaysIso(dateArr,nuitsVal);
            }else{
                dateDep=addDaysIso(dateArr,nuitsVal);
            }
            if(!nom||!nationalite||!cin||!tel){
                alert('Veuillez remplir tous les champs obligatoires.');
                return;
            }
            const data={
                ref,date:dateDemande,num:room.num,title:room.title||label,
                nom,nationalite,idType:'CIN',cin,personnes,nuits:nuitsVal,
                arrivee:dateArr,depart:dateDep,
                tel,email:'',notes,confirmSms,pourQui,travail,
                price:room.price,status:'en_attente',source:'web',at:Date.now()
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
                headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify(data)
            }).then(()=>pingAdmin()).catch(()=>pingAdmin()).finally(()=>showThanks(room,ref));
        });
        resa.hidden=false;
        resa.classList.add('is-on');
        document.body.style.overflow='hidden';
    }
    renderHomeRooms();
    if(!document.querySelector('#homeRooms [data-room-details]'))bindHomeDetails();
    document.getElementById('homeGalClose')?.addEventListener('click',closeDetails);
    document.getElementById('homeGalCloseBtn')?.addEventListener('click',closeDetails);
    document.getElementById('homeGalReserve')?.addEventListener('click',()=>{
        if(currentRoom)openReserveForm(currentRoom);
    });
    document.getElementById('homeResaClose')?.addEventListener('click',closeResa);
    gal?.addEventListener('click',e=>{if(e.target===gal)closeDetails();});
    resa?.addEventListener('click',e=>{if(e.target===resa)closeResa();});
    document.getElementById('homeGalPrev')?.addEventListener('click',()=>{
        if(photos.length<2)return;
        photoIdx=(photoIdx-1+photos.length)%photos.length;
        paintPhoto();
    });
    document.getElementById('homeGalNext')?.addEventListener('click',()=>{
        if(photos.length<2)return;
        photoIdx=(photoIdx+1)%photos.length;
        paintPhoto();
    });
    galThumbs?.addEventListener('click',e=>{
        const btn=e.target.closest('button');
        if(!btn)return;
        photoIdx=Number(btn.dataset.i)||0;
        paintPhoto();
    });
    document.addEventListener('keydown',e=>{
        if(e.key==='Escape'){
            if(resa?.classList.contains('is-on')){closeResa();return;}
            if(gal?.classList.contains('is-on'))closeDetails();
            return;
        }
        if(!gal||!gal.classList.contains('is-on'))return;
        if(e.key==='ArrowLeft')document.getElementById('homeGalPrev')?.click();
        if(e.key==='ArrowRight')document.getElementById('homeGalNext')?.click();
    });
})();
</script>
@if(request()->boolean('hb-edit'))
<script>
(function(){
    const zones=['hero','offres','chambres','services','promos','confiance','apropos'];
    const styles=['enseigne','classique','signature','moderne','lisere','contour','neon'];
    const modes=['libre','lignes','bandeau','encadre','incline','vertical'];
    let drag=null;
    function zoneOf(name){
        return document.querySelector('[data-hb-zone="'+(zones.includes(name)?name:'hero')+'"]')||document.querySelector('[data-hb-zone="hero"]');
    }
    function draw(list, selected){
        document.querySelectorAll('.hb-writing').forEach(n=>n.remove());
        (list||[]).forEach(w=>{
            const style=styles.includes(w.style)?w.style:'classique';
            const mode=modes.includes(w.mode)?w.mode:'libre';
            const zoneName=zones.includes(w.zone)?w.zone:'hero';
            const zone=zoneOf(zoneName);
            if(!zone)return;
            zone.classList.add('is-focus');
            const el=document.createElement('div');
            const light=(w.light===false||w.light==='none')?'none':(w.light===true?'soft':(['soft','glow','forte','neon','or','relief','halo'].includes(w.light)?w.light:'soft'));
            el.className='hb-writing hb-style-'+style+' hb-mode-'+mode+' hb-light-'+light+(w.id===selected?' is-on':'')+(w.stars===false?' hb-nostars':'');
            el.dataset.id=w.id;
            el.dataset.zone=zoneName;
            el.style.left=(Number(w.x)||50)+'%';
            el.style.top=(Number(w.y)||50)+'%';
            el.style.setProperty('--hb-wsize', String((Number(w.size)||100)/100));
            el.style.setProperty('--hb-wcolor', w.color||'#ffffff');
            const a=document.createElement('span');a.className='hb-w-1';a.textContent=w.text||'';
            const stars=document.createElement('span');stars.className='hb-w-stars';stars.setAttribute('aria-hidden','true');
            stars.innerHTML='<span></span><b>★★★★★</b><span></span>';
            const b=document.createElement('span');b.className='hb-w-2';b.textContent=w.text2||'';
            const orn=document.createElement('span');orn.className='hb-w-orn';orn.setAttribute('aria-hidden','true');orn.innerHTML='<span></span><i>◆</i><span></span>';
            const handle=document.createElement('span');handle.className='hb-resize';handle.title='Agrandir';
            el.append(a,stars,b,orn,handle);
            zone.appendChild(el);
        });
    }
    function applyBg(d){
        document.body.style.setProperty('--hb-color', d.color||'#1a1520');
        document.body.style.setProperty('--hb-light', String(d.light??1));
        document.body.style.setProperty('--hb-veil', d.veil||'transparent');
        const img=document.querySelector('.home-hero .hb-photo');
        if(img&&d.image&&img.getAttribute('src')!==d.image)img.src=d.image;
    }
    function applyServices(list){
        if(!Array.isArray(list))return;
        list.forEach(s=>{
            const el=document.querySelector('.home-svc[data-svc-id="'+s.id+'"]');
            if(!el)return;
            const on=s.visible!==false;
            el.classList.toggle('is-off', !on);
            const btn=el.querySelector('[data-svc-toggle]');
            if(btn){
                btn.textContent=on?'👁':'🙈';
                btn.title=on?'Masquer':'Afficher';
                btn.setAttribute('aria-label', on?'Masquer':'Afficher');
            }
        });
    }
    function applyAbout(about){
        const box=document.querySelector('.home-about');
        if(!box||!about)return;
        const styles=['serif','moderne','signature','enseigne'];
        const style=styles.includes(about.style)?about.style:'serif';
        box.classList.remove('hb-about-serif','hb-about-moderne','hb-about-signature','hb-about-enseigne');
        box.classList.add('hb-about-'+style);
        box.style.setProperty('--hb-about-bg', about.bg||'#0a1736');
        box.style.setProperty('--hb-about-title-color', about.title_color||'#8b93a3');
        box.style.setProperty('--hb-about-accent', about.accent||'#c5a059');
        box.style.setProperty('--hb-about-text-color', about.text_color||'#c5cbd6');
        const title=box.querySelector('[data-hb-about="title"]');
        const brand=box.querySelector('[data-hb-about="brand"]');
        const text=box.querySelector('[data-hb-about="text"]');
        if(title)title.textContent=about.title||'';
        if(brand)brand.textContent=about.brand||'';
        if(text)text.innerHTML=String(about.text||'').replace(/<(?!\/?em\b)[^>]*>/gi,'');
    }
    function focusZone(name, solo, keep){
        const active=Array.isArray(keep)&&keep.length?keep:[name||'hero'];
        document.body.classList.add('hb-edit');
        document.body.classList.toggle('hb-solo', !!solo);
        document.querySelectorAll('[data-hb-zone]').forEach(z=>z.classList.toggle('is-focus', active.includes(z.dataset.hbZone)));
        const first=document.querySelector('[data-hb-zone="'+active[0]+'"]');
        window.scrollTo(0,0);
        document.documentElement.scrollTop=0;
        document.body.scrollTop=0;
        if(first){
            requestAnimationFrame(()=>{
                first.scrollIntoView({block:'start',behavior:'instant' in document.documentElement.style ? 'instant' : 'auto'});
                window.scrollTo(0, Math.max(0, (first.getBoundingClientRect().top+window.scrollY)-8));
            });
        }
    }
    function sameOrigin(origin){
        try{return !origin||origin===location.origin||new URL(origin).host===location.host;}catch(err){return false;}
    }
    window.addEventListener('message', e=>{
        if(!sameOrigin(e.origin)||!e.data)return;
        if(e.data.type==='hb-focus'){focusZone(e.data.zone||'hero', e.data.solo!==false, e.data.zones);return;}
        if(e.data.type!=='hb-state')return;
        if(e.data.zones)focusZone(e.data.focus||e.data.zones[0]||'hero', e.data.solo!==false, e.data.zones);
        applyBg(e.data);
        applyServices(e.data.services);
        applyAbout(e.data.about);
        draw(e.data.writings, e.data.selected);
    });
    document.addEventListener('click', e=>{
        const btn=e.target.closest('[data-svc-toggle]');
        if(!btn)return;
        e.preventDefault();
        e.stopPropagation();
        parent.postMessage({type:'hb-svc-toggle',id:btn.dataset.svcToggle}, '*');
    });
    document.addEventListener('pointerdown', e=>{
        if(e.target.closest('[data-svc-toggle]'))return;
        const node=e.target.closest('.hb-writing');
        if(!node)return;
        e.preventDefault();
        node.setPointerCapture(e.pointerId);
        if(e.target.closest('.hb-resize')){
            drag={mode:'size',id:node.dataset.id,x:e.clientX,size:Math.round(parseFloat(node.style.getPropertyValue('--hb-wsize')||'1')*100),node};
        }else{
            drag={mode:'move',id:node.dataset.id,moved:false,node};
        }
    });
    document.addEventListener('pointermove', e=>{
        if(!drag)return;
        if(drag.mode==='size'){
            drag.sizeNow=Math.min(220, Math.max(50, Math.round(drag.size+(e.clientX-drag.x))));
            drag.node.style.setProperty('--hb-wsize', String(drag.sizeNow/100));
            return;
        }
        drag.moved=true;
        drag.node.style.pointerEvents='none';
        const under=document.elementFromPoint(e.clientX, e.clientY);
        drag.node.style.pointerEvents='auto';
        const zone=under&&under.closest('[data-hb-zone]');
        if(!zone)return;
        if(drag.node.parentElement!==zone)zone.appendChild(drag.node);
        const r=zone.getBoundingClientRect();
        const x=Math.min(96, Math.max(4, (e.clientX-r.left)/r.width*100));
        const y=Math.min(96, Math.max(4, (e.clientY-r.top)/r.height*100));
        drag.node.style.left=x+'%';
        drag.node.style.top=y+'%';
        drag.zone=zone.dataset.hbZone;
        drag.px=x;
        drag.py=y;
    });
    document.addEventListener('pointerup', ()=>{
        if(!drag)return;
        if(drag.mode==='size'){
            parent.postMessage({type:'hb-size',id:drag.id,size:drag.sizeNow||drag.size}, '*');
        }else if(drag.moved&&drag.zone){
            parent.postMessage({type:'hb-move',id:drag.id,zone:drag.zone,x:+drag.px.toFixed(1),y:+drag.py.toFixed(1)}, '*');
        }else{
            parent.postMessage({type:'hb-select',id:drag.id}, '*');
        }
        drag=null;
    });
    parent.postMessage({type:'hb-ready'}, '*');
})();
</script>
@endif
@endpush

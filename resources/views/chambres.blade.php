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
    .ch-modal.is-form{width:min(640px,100%);overflow-x:hidden}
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
        background:linear-gradient(135deg,#d4af37,#f3e4a8 45%,#c5a059);color:#0b2a4a;
        border:none;padding:15px 22px;border-radius:999px;font-weight:800;font-size:12px;
        letter-spacing:1.4px;text-transform:uppercase;cursor:pointer;transition:transform .2s,box-shadow .2s;
        box-shadow:0 10px 24px rgba(212,175,55,.32);
    }
    .ch-btn-reserve:hover,.ch-btn-send:hover{transform:translateY(-2px);box-shadow:0 14px 28px rgba(212,175,55,.42)}
    .ch-btn-cancel{
        background:#fff;color:var(--navy-mid);border:1px solid rgba(197,160,89,.4);
        padding:14px 18px;border-radius:999px;font-weight:700;font-size:12px;
        letter-spacing:1.2px;text-transform:uppercase;cursor:pointer;
    }
    .ch-btn-cancel:hover{background:rgba(197,160,89,.08)}
    .ch-gallery-actions{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
    .ch-btn-reserve{min-width:180px}
    .ch-resa-hero{
        position:relative;overflow:hidden;border-radius:16px 16px 0 0;min-height:132px;
        background:#001526;
    }
    .ch-resa-hero-bg{
        position:absolute;inset:0;background-size:cover;background-position:center;
        opacity:.45;filter:saturate(1.05);
    }
    .ch-resa-hero::before{
        content:'';position:absolute;inset:0;z-index:1;
        background:linear-gradient(105deg,rgba(0,29,56,.92) 0%,rgba(0,29,56,.7) 48%,rgba(0,29,56,.25) 100%);
    }
    .ch-resa-hero-inner{
        position:relative;z-index:2;display:flex;align-items:center;gap:14px;
        padding:22px 24px 28px;
    }
    .ch-resa-logo{
        width:64px;height:64px;border-radius:50%;object-fit:contain;padding:5px;flex-shrink:0;
        border:2.5px solid #d4af37;background:#f7f1e4;box-shadow:0 8px 20px rgba(0,0,0,.28);
    }
    .ch-resa-hotel{
        margin:0;font:700 28px/1 'Cormorant Garamond',Georgia,serif;color:#fff;
        text-shadow:0 2px 12px rgba(0,0,0,.35);text-transform:none;letter-spacing:.02em;
    }
    .ch-resa-stars{margin-top:6px;color:#d4af37;letter-spacing:3px;font-size:13px}
    .ch-resa-wave{margin-top:-18px;height:28px;line-height:0;position:relative;z-index:3}
    .ch-resa-wave svg{width:100%;height:28px;display:block}
    .ch-resa-body{padding:8px 24px 24px;overflow-x:hidden}
    .ch-resa-meta{
        display:flex;justify-content:space-between;gap:12px;align-items:flex-start;flex-wrap:wrap;
        margin-bottom:14px;
    }
    .ch-resa-title{font:700 26px/1.1 'Cormorant Garamond',Georgia,serif;color:#0b2a4a;text-transform:none;margin:0}
    .ch-resa-badge{
        display:inline-block;padding:8px 14px;border-radius:999px;
        background:linear-gradient(145deg,#f8e9b8,#d4af37);color:#0b2a4a;
        font:800 11px 'Montserrat',sans-serif;letter-spacing:.4px;
    }
    .ch-resa-date{margin-top:8px;font:600 12px 'Montserrat',sans-serif;color:#5b6b7c;text-transform:none}
    .ch-resa-room{margin:0 0 14px;font:600 13px 'Montserrat',sans-serif;color:#5b6b7c;text-transform:none}
    .ch-resa-room b{color:#0b2a4a}
    .ch-resa-sec{
        margin:0 0 8px;font:800 11px 'Montserrat',sans-serif;letter-spacing:1px;
        text-transform:uppercase;color:#c5a059;
    }
    .ch-form{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:4px}
    @media(max-width:560px){.ch-form{grid-template-columns:1fr}}
    .ch-form .field{display:flex;flex-direction:column;gap:6px}
    .ch-form .field.span2{grid-column:1/-1}
    .ch-form .field.compact{max-width:140px}
    .ch-form .field.dates{grid-column:1/-1}
    .ch-form label{font-size:11px;color:#6b5a2e;font-weight:700;letter-spacing:.4px;text-transform:none;margin:0}
    .ch-form input,.ch-form select,.ch-form textarea{
        background:linear-gradient(180deg,#fff,#fbfaf7);
        border:1.5px solid rgba(197,160,89,.32);border-radius:12px;
        padding:12px 14px;color:var(--text-dark);font-family:inherit;font-size:14px;outline:none;
        text-transform:none;transition:border-color .2s,box-shadow .2s,background .2s;
        box-shadow:inset 0 1px 0 rgba(255,255,255,.9),0 1px 2px rgba(10,23,54,.04);
    }
    .ch-form input,.ch-form select{height:48px}
    .ch-form textarea{min-height:96px;resize:vertical;line-height:1.5}
    .ch-form input:hover,.ch-form select:hover,.ch-form textarea:hover{border-color:rgba(197,160,89,.55)}
    .ch-form input:focus,.ch-form select:focus,.ch-form textarea:focus{
        border-color:#c5a059;background:#fff;
        box-shadow:0 0 0 4px rgba(197,160,89,.16),0 6px 16px rgba(197,160,89,.08);
    }
    .ch-form input[readonly]{opacity:.9;background:#f7f5f0}
    .ch-form input::placeholder,.ch-form textarea::placeholder{color:#9aa3ad;font-weight:500}
    .ch-stay-row{
        grid-column:1/-1;display:flex;flex-wrap:nowrap;gap:8px;align-items:flex-end;
        max-width:100%;overflow:hidden;
    }
    .ch-stay-row .field.compact{flex:0 0 84px;max-width:84px}
    .ch-date-pair{
        flex:1 1 auto;display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;min-width:0;max-width:100%;
    }
    .ch-date-wrap{position:relative;display:flex;flex-direction:column;gap:6px;min-width:0}
    .ch-date-wrap .ch-date-ico{
        position:absolute;left:8px;bottom:14px;width:14px;height:14px;pointer-events:none;color:#c5a059;
    }
    .ch-date-wrap input[type="date"]{
        padding:10px 6px 10px 26px;min-width:0;width:100%;max-width:100%;
        height:44px;font-size:12.5px;box-sizing:border-box;color-scheme:light;
    }
    .ch-date-wrap input[type="date"]::-webkit-calendar-picker-indicator{
        opacity:.45;cursor:pointer;margin:0;width:14px;padding:0;
    }
    .ch-form-actions{grid-column:1/-1;display:flex;gap:10px;margin-top:8px}
    .ch-form-actions .ch-btn-send,.ch-form-actions .ch-btn-cancel{flex:1}
    .ch-prefs{
        grid-column:1/-1;margin-top:4px;padding-top:16px;
        border-top:1px solid #e8ebef;display:flex;flex-direction:column;gap:16px;
        text-transform:none;
    }
    .ch-check{
        display:flex;align-items:flex-start;gap:12px;cursor:pointer;user-select:none;
    }
    .ch-check input{
        appearance:none;-webkit-appearance:none;width:18px;height:18px;margin-top:2px;flex:0 0 18px;
        border:1.5px solid #b8c0cc;border-radius:3px;background:#fff;cursor:pointer;padding:0;
        box-shadow:none;position:relative;
    }
    .ch-check input:checked{
        background:#0b5fff;border-color:#0b5fff;
        background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3E%3Cpath fill='none' stroke='%23fff' stroke-width='2.2' d='M3.5 8.2l2.8 2.8 6.2-6.2'/%3E%3C/svg%3E");
        background-size:12px 12px;background-position:center;background-repeat:no-repeat;
    }
    .ch-check-body{display:flex;flex-direction:column;gap:3px;min-width:0}
    .ch-check-title{font:600 14px/1.35 'Montserrat',sans-serif;color:#1a2332;text-transform:none}
    .ch-check-sub{font:500 12px/1.4 'Montserrat',sans-serif;color:#6b7280;text-transform:none}
    .ch-radio-block{display:flex;flex-direction:column;gap:10px}
    .ch-radio-q{font:700 14px/1.35 'Montserrat',sans-serif;color:#1a2332;text-transform:none;margin:0}
    .ch-radio-row{display:flex;flex-wrap:wrap;gap:18px 28px}
    .ch-radio{
        display:inline-flex;align-items:center;gap:10px;cursor:pointer;user-select:none;
        font:500 14px/1.3 'Montserrat',sans-serif;color:#1a2332;text-transform:none;
    }
    .ch-radio input{
        appearance:none;-webkit-appearance:none;width:18px;height:18px;border-radius:50%;
        border:1.5px solid #b8c0cc;background:#fff;padding:0;box-shadow:none;cursor:pointer;
        display:grid;place-content:center;
    }
    .ch-radio input::before{
        content:'';width:8px;height:8px;border-radius:50%;background:#0b5fff;transform:scale(0);
        transition:transform .12s ease;
    }
    .ch-radio input:checked{border-color:#0b5fff}
    .ch-radio input:checked::before{transform:scale(1)}
    @media(max-width:560px){
        .ch-stay-row{flex-wrap:wrap;overflow:visible}
        .ch-stay-row .field.compact{flex:1 1 100px;max-width:140px}
        .ch-date-pair{flex:1 1 100%;grid-template-columns:1fr 1fr}
    }
    .ch-thanks{text-align:center;padding:28px 18px 18px}
    .ch-thanks .ch-thanks-ico{
        width:72px;height:72px;margin:0 auto 16px;border-radius:50%;
        display:flex;align-items:center;justify-content:center;
        background:linear-gradient(145deg,#f8e9b8,#d4af37);color:#0b2a4a;font-size:30px;font-weight:700;
        box-shadow:0 10px 24px rgba(212,175,55,.3);
    }
    .ch-thanks h2{font-family:'Cormorant Garamond',serif;font-size:32px;color:#0b2a4a;margin:0 0 10px;text-transform:none}
    .ch-thanks p{font-size:14px;color:var(--text-muted);line-height:1.65;margin:0 0 10px;text-transform:none}
    .ch-thanks .ch-ref{font-weight:700;color:#0b2a4a;letter-spacing:.5px}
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
            <p id="chRoomsLead">Chambres réparties en Suites, Doubles et Singles — réservez en un clic</p>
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
@php
    $cfgHotel = data_get(\App\Support\HotelState::load(), 'keys.aj_cfg_hotel', []);
    if (!is_array($cfgHotel)) $cfgHotel = [];
    $publicHotel = [
        'raison' => $cfgHotel['raison'] ?? 'Al Jazeera Hotel',
        'statut' => $cfgHotel['statut'] ?? '5',
        'logo' => asset('images/logo.png'),
        'hero' => asset('images/hotel-hero.png'),
    ];
@endphp
<script>window.AJ_HOTEL_DEFAULTS=@json(config('hotel_rooms'));window.AJ_SERVER_CATALOG=@json(\App\Support\HotelState::publicCatalog());window.AJ_PUBLIC_HOTEL=@json($publicHotel);</script>
<script src="{{ asset('js/hotel-content.js') }}?v={{ filemtime(public_path('js/hotel-content.js')) }}"></script>
<script>
(function(){
    const AUTO_MS=4500;
    const modal=document.getElementById('chModal');
    const modalContent=document.getElementById('chModalContent');
    const framesBox=document.getElementById('chFrames');
    const gridBox=document.getElementById('chGridSections');
    const statsBox=document.getElementById('chStats');
    const HOTEL=window.AJ_PUBLIC_HOTEL||{raison:'Al Jazeera Hotel',statut:'5',logo:'/images/logo.png',hero:'/images/hotel-hero.png'};
    let CATEGORIES=[];
    const today=()=>new Date().toISOString().slice(0,10);
    const fmtP=n=>ajMoneyDH(n||0);

    function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
    function hotelBrandHead(){
        const stars='★'.repeat(Math.max(1,Math.min(5,parseInt(HOTEL.statut,10)||5)));
        return `<div class="ch-resa-hero">
            <div class="ch-resa-hero-bg" style="background-image:url('${esc(HOTEL.hero||'/images/hotel-hero.png')}')"></div>
            <div class="ch-resa-hero-inner">
                <img class="ch-resa-logo" src="${esc(HOTEL.logo||'/images/logo.png')}" alt="Logo">
                <div>
                    <h3 class="ch-resa-hotel">${esc(HOTEL.raison||'Al Jazeera Hotel')}</h3>
                    <div class="ch-resa-stars">${esc(stars)}</div>
                </div>
            </div>
        </div>
        <div class="ch-resa-wave" aria-hidden="true">
            <svg viewBox="0 0 1200 40" preserveAspectRatio="none">
                <path d="M0,18 C200,38 400,2 600,20 C800,38 1000,6 1200,18 L1200,40 L0,40 Z" fill="#fff"/>
                <path d="M0,14 C200,34 400,0 600,16 C800,34 1000,4 1200,14" fill="none" stroke="#d4af37" stroke-width="5"/>
            </svg>
        </div>`;
    }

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
        const suiteKeys=['grand-suite','suite-senior','suite-junior','suite'];
        const suites=CATEGORIES.filter(c=>suiteKeys.includes(c.key)).reduce((n,c)=>n+(c.rooms?.length||0),0);
        const fam=CATEGORIES.filter(c=>c.key==='double'||c.key==='familiale').reduce((n,c)=>n+(c.rooms?.length||0),0);
        const single=CATEGORIES.find(c=>c.key==='single')?.rooms?.length||0;
        statsBox.innerHTML=`
            <div class="ch-stat"><b>${total}</b><span>Chambres au total</span></div>
            <div class="ch-stat"><b>${suites}</b><span>Suites</span></div>
            <div class="ch-stat"><b>${fam}</b><span>Doubles</span></div>
            <div class="ch-stat"><b>${single}</b><span>Singles</span></div>`;
        const lead=document.getElementById('chRoomsLead');
        if(lead)lead.textContent=total+' chambres réparties en Suites, Doubles et Singles — réservez en un clic';
    }

    function renderFrames(){
        if(!framesBox)return;
        framesBox.innerHTML=CATEGORIES.map((cat,catIdx)=>{
            const slides=(cat.slides||[]).filter(s=>s.img);
            const slideHtml=slides.map((slide,slideIdx)=>{
                const num=slide.roomNum||'';
                const room=(cat.rooms||[]).find(r=>String(r.num)===String(num));
                const desc=String(slide.desc||room?.longDesc||room?.desc||'').trim();
                const attrs=num?` data-num="${esc(num)}" role="button" tabindex="0"`:'';
                return`<div class="ch-slide${slideIdx===0?' active':''}"${attrs} style="background-image:url('${esc(slide.img)}')">
                    <img src="${esc(slide.img)}" alt="${esc(slide.title)}" width="900" height="600" loading="${slideIdx===0?'eager':'lazy'}" decoding="async">
                    <div class="ch-slide-cap">
                        ${num?`<div class="ch-num">Chambre ${esc(num)}</div>`:''}
                        <h3>${esc(slide.title)}</h3>
                        ${desc?`<p>${esc(desc)}</p>`:''}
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
                            <div class="ch-card-img" data-num="${esc(room.num)}">
                                <img src="${esc(room.img)}" alt="${esc(room.title)}" width="900" height="675" loading="lazy" decoding="async">
                                <span class="ch-card-num">Chambre ${esc(room.num)}</span>
                                ${window.AJ_APPRECIATE?window.AJ_APPRECIATE.buttonHtml(room.num):''}
                            </div>
                            <div class="ch-card-body">
                                <h4 class="serif">${esc(room.title)}</h4>
                                <p>${esc(room.longDesc||room.desc||'')}</p>
                                <div class="ch-card-foot">
                                    <span class="ch-card-price">${fmtP(room.price)} <small>/ nuit</small></span>
                                    <button type="button" class="ch-btn-card" data-num="${esc(room.num)}">Voir les détails</button>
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
                if(e.target.closest('.ch-btn-card')||e.target.closest('[data-room-like]'))return;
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
        photos=photos.filter(src=>src && src!==(window.AJ_HOTEL?.PLACEHOLDER||'/images/rooms/default.svg') && !String(src).endsWith('/default.svg'));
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
                <p class="ch-desc">${esc(room.longDesc||room.desc||'')}</p>
                <p class="ch-desc" style="margin-top:-10px;font-weight:700;color:var(--navy-mid)">Tarif : ${fmtP(room.price)} / nuit</p>
                <div class="ch-gallery-main" data-num="${esc(room.num)}">
                    <img id="chGalMain" src="${esc(photos[0])}" alt="${esc(room.title)}">
                    ${window.AJ_APPRECIATE?window.AJ_APPRECIATE.buttonHtml(room.num):''}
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
        const dateLbl=typeof ajDate==='function'?ajDate(dateDemande):dateDemande;
        modalContent.innerHTML=`
            ${hotelBrandHead()}
            <div class="ch-resa-body">
                <div class="ch-resa-meta">
                    <div>
                        <h2 class="ch-resa-title">Demande de réservation</h2>
                        <p class="ch-resa-date">Date : ${esc(dateLbl)}</p>
                    </div>
                    <div class="ch-resa-badge">Réf ${esc(ref)}</div>
                </div>
                <p class="ch-resa-room">Chambre <b>${esc(room.num)}</b> · ${esc(room.title)} · ${fmtP(room.price)} / nuit</p>
                <form class="ch-form" id="chResaForm" onsubmit="return false" autocomplete="off">
                    <div class="field span2"><div class="ch-resa-sec">Informations personnelles</div></div>
                    <div class="field"><label>Nom complet</label><input type="text" id="rf_nom" placeholder="Nom et prénom" required></div>
                    <div class="field"><label>Nationalité</label><input type="text" id="rf_nationalite" placeholder="Ex. Marocaine" required></div>
                    <div class="field"><label>CIN / Identité</label><input type="text" id="rf_cin" placeholder="N° document" required></div>
                    <div class="field"><label>Contact</label><input type="tel" id="rf_tel" placeholder="06 XX XX XX XX" required></div>
                    <div class="field span2"><div class="ch-resa-sec">Informations hébergement</div></div>
                    <div class="ch-stay-row">
                        <div class="field compact"><label>Personnes</label><input type="number" id="rf_personnes" min="1" max="20" value="1" required></div>
                        <div class="field compact"><label>Nuités</label><input type="number" id="rf_nuits" min="1" max="90" value="${nuits}" required></div>
                        <div class="ch-date-pair">
                            <div class="ch-date-wrap">
                                <label>Du</label>
                                <svg class="ch-date-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                <input type="date" id="rf_arrivee" value="${arrivee}" required>
                            </div>
                            <div class="ch-date-wrap">
                                <label>Au</label>
                                <svg class="ch-date-ico" viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 3v4M16 3v4M3 10h18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                                <input type="date" id="rf_depart" value="${addDaysIso(arrivee,nuits)}" required>
                            </div>
                        </div>
                    </div>
                    <div class="field span2"><label>Notes <span style="font-weight:500;color:#9aa3ad">(facultatif)</span></label><textarea id="rf_notes" placeholder="Demandes spéciales, heure d'arrivée, préférences…" maxlength="1000"></textarea></div>
                    <div class="ch-prefs">
                        <label class="ch-check">
                            <input type="checkbox" id="rf_confirm_sms" checked>
                            <span class="ch-check-body">
                                <span class="ch-check-title">Oui, je souhaite recevoir une confirmation numérique gratuite (recommandé)</span>
                                <span class="ch-check-sub">Nous allons vous envoyer une confirmation par SMS.</span>
                            </span>
                        </label>
                        <div class="ch-radio-block">
                            <p class="ch-radio-q">Pour qui réservez-vous ? <span style="font-weight:500;color:#6b7280">(facultatif)</span></p>
                            <div class="ch-radio-row">
                                <label class="ch-radio"><input type="radio" name="rf_pour_qui" value="principal" checked> Je suis le client principal</label>
                                <label class="ch-radio"><input type="radio" name="rf_pour_qui" value="autre"> Je réserve pour un autre client</label>
                            </div>
                        </div>
                        <div class="ch-radio-block">
                            <p class="ch-radio-q">Vous voyagez pour le travail ? <span style="font-weight:500;color:#6b7280">(facultatif)</span></p>
                            <div class="ch-radio-row">
                                <label class="ch-radio"><input type="radio" name="rf_travail" value="oui"> Oui</label>
                                <label class="ch-radio"><input type="radio" name="rf_travail" value="non" checked> Non</label>
                            </div>
                        </div>
                    </div>
                    <div class="ch-form-actions">
                        <button type="submit" class="ch-btn-send">Envoyer</button>
                        <button type="button" class="ch-btn-cancel" id="rfAnnuler">Annuler</button>
                    </div>
                </form>
            </div>`;
        const syncNuitsFromDates=()=>{
            const a=document.getElementById('rf_arrivee')?.value||arrivee;
            const d=document.getElementById('rf_depart')?.value||'';
            if(!a||!d)return;
            const t0=new Date(a+'T00:00:00').getTime();
            const t1=new Date(d+'T00:00:00').getTime();
            if(Number.isNaN(t0)||Number.isNaN(t1)||t1<=t0)return;
            const n=Math.max(1,Math.round((t1-t0)/86400000));
            const el=document.getElementById('rf_nuits');
            if(el)el.value=String(n);
        };
        const syncDepartFromNuits=()=>{
            const a=document.getElementById('rf_arrivee')?.value||arrivee;
            const n=Math.max(1,parseInt(document.getElementById('rf_nuits')?.value,10)||1);
            const dep=document.getElementById('rf_depart');
            if(dep)dep.value=addDaysIso(a,n);
        };
        document.getElementById('rf_arrivee')?.addEventListener('change',()=>{syncDepartFromNuits();});
        document.getElementById('rf_depart')?.addEventListener('change',syncNuitsFromDates);
        document.getElementById('rf_nuits')?.addEventListener('input',syncDepartFromNuits);
        document.getElementById('rfAnnuler')?.addEventListener('click',()=>openGallery(room));
        document.getElementById('chResaForm')?.addEventListener('submit',()=>{
            const nom=document.getElementById('rf_nom')?.value.trim()||'';
            const nationalite=document.getElementById('rf_nationalite')?.value.trim()||'';
            const cin=document.getElementById('rf_cin')?.value.trim()||'';
            const tel=document.getElementById('rf_tel')?.value.trim()||'';
            const notes=document.getElementById('rf_notes')?.value.trim()||'';
            const confirmSms=!!document.getElementById('rf_confirm_sms')?.checked;
            const pourQui=document.querySelector('input[name="rf_pour_qui"]:checked')?.value||'principal';
            const travail=document.querySelector('input[name="rf_travail"]:checked')?.value||'non';
            const personnes=Math.max(1,parseInt(document.getElementById('rf_personnes')?.value,10)||1);
            const dateArr=document.getElementById('rf_arrivee')?.value||arrivee;
            let dateDep=document.getElementById('rf_depart')?.value||'';
            let nuitsVal=Math.max(1,parseInt(document.getElementById('rf_nuits')?.value,10)||1);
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
                ref,
                date:dateDemande,
                num:room.num,
                title:room.title,
                nom,nationalite,idType:'CIN',cin,
                personnes,nuits:nuitsVal,
                arrivee:dateArr,depart:dateDep,
                tel,email:'',notes,
                confirmSms,pourQui,travail,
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
            ${hotelBrandHead()}
            <div class="ch-thanks">
                <div class="ch-thanks-ico">✓</div>
                <h2 class="serif">Merci pour votre confiance</h2>
                <p>Votre demande de réservation pour la <strong>chambre ${esc(room.num)}</strong> a bien été envoyée.</p>
                <p class="ch-ref">Réf. ${esc(ref)}</p>
                <p>Notre équipe vous recontactera très bientôt pour confirmer votre séjour.</p>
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
        const params=new URLSearchParams(window.location.search);
        const focus=params.get('room');
        const wantReserve=params.get('reserve')==='1';
        if(focus){
            const room=roomByNum(focus);
            if(room){
                setTimeout(()=>{
                    if(wantReserve)openReserveForm(room);
                    else openGallery(room);
                },350);
            }
        }
    }catch(e){}
})();
</script>
@endpush

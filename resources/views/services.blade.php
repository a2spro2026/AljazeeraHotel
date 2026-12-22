@extends('layouts.app')
@section('title','Services')
@include('partials.page-hero')
@push('styles')
<style>
    .srv-intro{text-align:center;max-width:640px;margin:0 auto 44px}
    .srv-intro h2{
        font-family:'Cormorant Garamond',serif;font-size:clamp(26px,3vw,34px);
        color:var(--text-dark);letter-spacing:2px;text-transform:uppercase;margin-bottom:12px;
    }
    .srv-intro h2::after{
        content:'';display:block;width:48px;height:2px;margin:12px auto 0;
        background:linear-gradient(90deg,var(--gold),var(--gold-light),transparent);
        box-shadow:0 0 12px rgba(197,160,89,.4);
    }
    .srv-intro p{color:var(--text-muted);font-size:14px;line-height:1.65}
    .srv-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px}
    .srv{
        padding:26px 22px;border-radius:18px;background:#fff;
        border:1px solid rgba(197,160,89,.22);
        box-shadow:0 10px 24px rgba(10,23,54,.06);
        transition:transform .3s ease,border-color .3s ease,box-shadow .3s ease;
    }
    .srv:hover{
        transform:translateY(-6px);
        border-color:rgba(197,160,89,.5);
        box-shadow:0 16px 32px rgba(197,160,89,.16);
    }
    .srv .ico{
        width:58px;height:58px;border-radius:50%;display:flex;align-items:center;justify-content:center;
        font-size:26px;margin-bottom:16px;
        background:linear-gradient(160deg,#fff8e8,#f0ddb0);
        border:1px solid rgba(197,160,89,.4);
        box-shadow:0 8px 18px rgba(197,160,89,.16);
    }
    .srv h3{
        font-family:'Cormorant Garamond',serif;font-size:22px;
        color:var(--text-dark);margin-bottom:8px;letter-spacing:.5px;
    }
    .srv p{color:var(--text-muted);font-size:13px;line-height:1.6}
    a.srv,button.srv{display:block;width:100%;color:inherit;text-decoration:none;text-align:left;font:inherit;cursor:pointer}
    .srv-go{
        display:inline-block;margin-top:14px;color:#8a6a2f;
        font-family:'Cinzel',serif;font-size:11px;font-weight:700;letter-spacing:.12em;
    }
</style>
@endpush
@section('content')
<header class="page-hero"><img class="hb-photo" src="{{ !empty($habillage['saved']) ? $habillage['image_url'] : asset('images/hotel-facade.png') }}" alt=""><div class="ph-inner"><div class="crumb">Al Jazeera Hotel</div><h1 class="serif">Nos Services</h1></div></header>
<section class="page-body">
    <div class="srv-intro">
        <h2 class="serif">Votre confort, notre priorité</h2>
        <p>Des prestations haut de gamme pour rendre votre séjour inoubliable.</p>
    </div>
    <div class="srv-grid">
        @foreach([['🍽️','Restaurant','Découvrez le menu des plats, des cafés et des boissons.','/restaurant'],['🏊','Piscine extérieure','Détendez-vous au bord de notre piscine.',null],['💆','Spa & bien-être','Massages et soins pour une détente absolue.',null],['🏋️','Salle de sport','Équipements modernes accessibles 24h/24.',null],['📶','Wi-Fi haut débit','Connexion gratuite dans tout l\'établissement.',null],['🚐','Transfert aéroport','Service de navette sur demande.',null],['🅿️','Parking privé','Stationnement sécurisé pour nos clients.',null],['🛎️','Conciergerie','Une équipe à votre service à tout moment.',null]] as $s)
        @if($s[3])
        <button type="button" class="srv" data-open-carte><div class="ico">{{ $s[0] }}</div><h3 class="serif">{{ $s[1] }}</h3><p>{{ $s[2] }}</p><span class="srv-go">Voir la carte</span></button>
        @else
        <div class="srv"><div class="ico">{{ $s[0] }}</div><h3 class="serif">{{ $s[1] }}</h3><p>{{ $s[2] }}</p></div>
        @endif
        @endforeach
    </div>
</section>
@include('partials.restaurant-board')
@endsection

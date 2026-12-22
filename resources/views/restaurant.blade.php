@extends('layouts.app')
@section('title','La Carte')
@include('partials.page-hero')
@php
    $carte = require resource_path('data/restaurant-carte.php');
    $groupPhotos = [
        'Nos petits déjeuners' => 'petit-dejeuner.jpg',
        'Nos plats marocain' => 'pastilla.jpg',
        'Couscous aux sept légumes / Tfaya' => 'couscous.jpg',
        'Nos saveurs de la mer' => 'poisson.jpg',
        'Nos savoureux plats' => 'grillade.jpg',
        'Nos saveurs de viandes' => 'grillade.jpg',
        'Nos salades' => 'salades.jpg',
        'Nos soupes' => 'salades.jpg',
        'Nos pizzas' => 'pizza.jpg',
        'Nos pastas' => 'pasta.jpg',
        'Nos risottos' => 'risotto.jpg',
        'Beef burgers' => 'burger.jpg',
        'Chicken burgers' => 'burger.jpg',
        'Sandwichs' => 'sandwich.jpg',
        'Mexicain tacos' => 'tacos.jpg',
        'Nos assortiments' => 'sushi-bateau.jpg',
        'Nos speciaux rolls' => 'sushi-bateau.jpg',
        'Nos frys 5 p' => 'frys.jpg',
        'Nos poke bowls' => 'poke.jpg',
        'Nos makis 6 p' => 'makis.jpg',
        'Nos futomaki 5 p' => 'makis.jpg',
        'Nos harumakis 6 p' => 'makis.jpg',
        'Nos speciaux bentos' => 'bento.jpg',
        'Crêpes sucrées' => 'crepe.jpg',
        'Crêpes salées' => 'crepe.jpg',
        'Nos gaufres' => 'dessert.jpg',
        'Nos desserts individuels' => 'patisserie.jpg',
        'Cafés' => 'cafe.jpg',
        'Frappuccino ice coffée' => 'cafe.jpg',
        'Milkshake' => 'cafe.jpg',
        'Boissons rafraîchissantes' => 'matcha.jpg',
        'Detox' => 'detox.jpg',
        'Mojitos' => 'mojito.jpg',
        'Cocktails' => 'mojito.jpg',
        'Jus' => 'jus.jpg',
        'Eaux et sodas' => 'jus.jpg',
    ];
    $dishCount = 0;
    foreach ($carte['universes'] as $universe) {
        foreach ($universe['groups'] as $group) {
            $dishCount += count($group['items']);
        }
    }
    $platPhotoMap = [];
    $carteGalleries = [];
    $stateKeys = (array) (\App\Support\HotelState::load()['keys'] ?? []);
    $statePlats = $stateKeys['aj_restau_plats'] ?? [];
    if ($statePlats instanceof \stdClass) $statePlats = (array) $statePlats;
    foreach ((array) $statePlats as $row) {
        $row = (array) $row;
        if (!empty($row['_deleted'])) continue;
        $photos = $row['photos'] ?? [];
        if ($photos instanceof \stdClass) $photos = (array) $photos;
        if (!is_array($photos) || !$photos) $photos = !empty($row['photo']) ? [$row['photo']] : [];
        $clean = [];
        foreach ($photos as $src) {
            $src = trim((string) $src);
            if ($src === '') continue;
            if (!str_starts_with($src, 'data:') && !str_starts_with($src, 'http') && !str_starts_with($src, '/')) {
                $src = asset('images/carte/'.$src);
            }
            $clean[] = $src;
        }
        if ($clean) $platPhotoMap[mb_strtolower(trim((string) ($row['nom'] ?? '')), 'UTF-8')] = array_values(array_unique($clean));
    }
    $photoSrc = function ($src) {
        $src = (string) $src;
        if ($src === '') return '';
        if (str_starts_with($src, 'data:') || str_starts_with($src, 'http') || str_starts_with($src, '/')) return $src;
        return asset($src);
    };
@endphp
@push('styles')
<style>
    html body section.page-body.carte,
    html body section.page-body.carte *{text-transform:none!important}
    html body section.page-body.carte .carte-kicker,
    html body section.page-body.carte .carte-orn,
    html body section.page-body.carte .signe small,
    html body section.page-body.carte .moment span,
    html body section.page-body.carte .univers-copy small,
    html body section.page-body.carte .groupe-title h4,
    html body section.page-body.carte .badge,
    html body section.page-body.carte .carte-nav a,
    html body section.page-body.carte .carte-cta a,
    html body section.page-body.carte .carte-meta span,
    html body section.page-body.carte .carte-meta a{text-transform:uppercase!important}
    .page-body.carte{
        background:
            radial-gradient(900px 280px at 50% 0%,rgba(197,160,89,.16),transparent 60%),
            linear-gradient(180deg,#f7f1e4 0%,#f4efe4 42%,#f7f5f0 100%);
    }
    .carte-wrap{max-width:1080px;margin:0 auto}
    .carte-brand{text-align:center;max-width:720px;margin:0 auto 34px}
    .carte-kicker{
        font-family:'Cinzel',serif;color:var(--gold);letter-spacing:.32em;font-size:11px;
        font-weight:700;margin-bottom:12px
    }
    .carte-orn{
        display:flex;align-items:center;justify-content:center;gap:12px;
        color:var(--gold);margin:0 auto 14px;max-width:280px
    }
    .carte-orn span{display:block;height:1px;flex:1;background:linear-gradient(90deg,transparent,var(--gold),transparent)}
    .carte-orn b{font-weight:400;letter-spacing:.28em;font-size:11px}
    .carte-brand h2{
        font-family:'Cormorant Garamond',serif;font-size:clamp(34px,4.6vw,54px);
        color:var(--navy);letter-spacing:.02em;line-height:1.02;margin-bottom:12px;font-weight:600
    }
    .carte-brand p{color:#5e5648;font-size:15px;line-height:1.75}
    .carte-meta{display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:20px}
    .carte-meta span,.carte-meta a{
        display:inline-flex;align-items:center;padding:8px 14px;
        border:1px solid rgba(197,160,89,.45);color:var(--navy);
        font-family:'Cinzel',serif;font-size:10px;font-weight:700;letter-spacing:.14em;background:transparent
    }
    .carte-meta a{background:var(--navy);color:#f6e7b8;border-color:var(--navy)}
    .carte-meta a:hover{background:var(--navy-mid)}
    .carte-signes{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin:0 0 18px}
    .signe{
        display:block;background:#fffdf8;border:1px solid rgba(197,160,89,.38);
        padding:10px 10px 16px;color:var(--navy);
        box-shadow:0 10px 24px rgba(10,23,54,.05)
    }
    .signe img{
        display:block;width:100%;height:168px;object-fit:cover;
        border:1px solid rgba(197,160,89,.28)
    }
    .signe small{
        display:block;margin-top:12px;color:var(--gold);font-family:'Cinzel',serif;
        font-size:9px;letter-spacing:.16em;font-weight:700
    }
    .signe strong{
        display:block;margin-top:6px;font-family:'Cormorant Garamond',serif;
        font-size:24px;line-height:1.05;font-weight:600
    }
    .signe em{display:block;margin-top:6px;font-style:normal;color:#8a6a2f;font-size:13px;font-weight:700;letter-spacing:.04em}
    .moments{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:26px}
    .moment{
        display:block;padding:16px 18px 15px;background:var(--navy);color:#f7f1e4;
        border-top:2px solid var(--gold)
    }
    .moment span{
        display:block;color:var(--gold-light);font-family:'Cinzel',serif;
        font-size:10px;font-weight:700;letter-spacing:.16em;margin-bottom:8px
    }
    .moment strong{display:block;font-family:'Cormorant Garamond',serif;font-size:22px;line-height:1.15;font-weight:600}
    .moment em{display:block;margin-top:6px;font-style:normal;color:#e7d3a1;font-size:13px;font-weight:700}
    .carte-tools{
        position:sticky;top:0;z-index:30;margin:0 0 30px;padding:14px 0 8px;
        background:linear-gradient(180deg,rgba(247,241,228,.97),rgba(247,241,228,.92));
        backdrop-filter:blur(10px)
    }
    .carte-search{
        display:flex;align-items:center;gap:10px;background:#fffdf8;
        border:1px solid rgba(197,160,89,.4);padding:0 16px;margin-bottom:12px
    }
    .carte-search input{
        width:100%;border:0;outline:0;background:transparent;padding:13px 0;font:inherit;color:var(--navy)
    }
    .carte-search input::placeholder{color:#8a8173}
    .carte-count{color:#8a6a2f;font-size:12px;white-space:nowrap;font-weight:700}
    .carte-nav{display:flex;gap:0;overflow-x:auto;border-bottom:1px solid rgba(197,160,89,.35);scrollbar-width:thin}
    .carte-nav a{
        flex:0 0 auto;padding:10px 14px 11px;color:var(--navy);
        font-family:'Cinzel',serif;font-size:10px;font-weight:700;letter-spacing:.12em;
        border-bottom:2px solid transparent;margin-bottom:-1px
    }
    .carte-nav a:hover,.carte-nav a.is-on{color:#8a6a2f;border-bottom-color:var(--gold)}
    .univers{margin:0 0 42px;scroll-margin-top:168px}
    .univers-head{position:relative;min-height:220px;margin-bottom:22px;overflow:hidden;background:var(--navy)}
    .univers-head img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:.72}
    .univers-head::after{content:'';position:absolute;inset:0;background:linear-gradient(90deg,rgba(6,15,36,.82),rgba(6,15,36,.28))}
    .univers-copy{position:relative;z-index:1;max-width:560px;padding:36px 32px;color:#fff}
    .univers-copy small{color:var(--gold-light);font-family:'Cinzel',serif;font-size:10px;font-weight:700;letter-spacing:.2em}
    .univers-copy h3{font-family:'Cormorant Garamond',serif;font-size:clamp(34px,4vw,48px);line-height:.95;margin:8px 0 10px;font-weight:600}
    .univers-copy p{color:rgba(247,241,228,.86);font-size:14px;line-height:1.65}
    .groupe{
        background:#fffdf8;border:1px solid rgba(197,160,89,.28);
        padding:22px 26px 10px;margin-bottom:16px
    }
    .groupe-top{display:flex;align-items:center;gap:16px;margin-bottom:8px}
    .groupe-top img{
        width:78px;height:78px;object-fit:cover;border-radius:50%;flex:0 0 78px;
        border:1px solid rgba(197,160,89,.55);box-shadow:0 0 0 4px rgba(197,160,89,.12)
    }
    .groupe-title{flex:1;text-align:center}
    .groupe-title h4{
        font-family:'Cinzel',serif;font-size:15px;letter-spacing:.16em;color:var(--navy);font-weight:700;line-height:1.3
    }
    .groupe-title h4::before,.groupe-title h4::after{
        content:'';display:inline-block;width:42px;height:1px;background:var(--gold);vertical-align:middle;margin:0 12px
    }
    .groupe-top p,.groupe-title p{color:#7a715f;font-size:13px;margin-top:6px;font-family:'Cormorant Garamond',serif;font-style:italic}
    .plat{padding:14px 0 13px;border-top:1px solid rgba(197,160,89,.18)}
    .plat-line{display:grid;grid-template-columns:minmax(0,auto) 1fr auto;align-items:end;gap:10px}
    .plat h5{
        font-family:'Cormorant Garamond',serif;font-size:22px;font-weight:600;color:var(--navy);
        letter-spacing:.01em;line-height:1.15
    }
    .plat-line i{display:block;border-bottom:1px dotted rgba(197,160,89,.7);margin-bottom:6px}
    .plat p{color:#655e52;font-size:13px;line-height:1.6;margin-top:4px;max-width:62ch}
    .plat-shots{display:flex;gap:8px;overflow-x:auto;margin-top:10px;padding-bottom:4px}
    .plat-shot{
        flex:0 0 auto;width:112px;height:76px;padding:0;border:1px solid rgba(197,160,89,.55);
        border-radius:10px;overflow:hidden;background:#f4efe4;cursor:pointer
    }
    .plat-shot img{width:100%;height:100%;object-fit:cover;object-position:center;display:block}
    .carte-lightbox{
        display:none;position:fixed;inset:0;z-index:120;background:rgba(8,6,4,.86);
        align-items:center;justify-content:center;padding:24px;
    }
    .carte-lightbox.is-on{display:flex}
    .carte-lightbox img{max-width:min(920px,100%);max-height:78vh;object-fit:contain;border:2px solid #c9a15a;background:#1c090c}
    .carte-lightbox-bar{
        position:absolute;left:50%;bottom:22px;transform:translateX(-50%);
        display:flex;align-items:center;gap:12px;color:#f7f1e4;font-family:'Cinzel',serif;font-size:12px
    }
    .carte-lightbox button{
        min-width:42px;height:42px;border:1px solid rgba(197,160,89,.7);background:rgba(28,9,12,.8);
        color:#f0d7a0;cursor:pointer;font-size:20px
    }
    #carteLightClose{position:absolute;top:18px;right:18px}
    .badge{
        display:inline-block;margin-left:8px;padding:1px 7px;border:1px solid rgba(197,160,89,.55);
        color:#8a6a2f;font-family:'Cinzel',serif;font-size:9px;font-weight:700;
        letter-spacing:.08em;vertical-align:middle
    }
    .prix{
        color:#8a6a2f;font-family:'Cinzel',serif;font-weight:700;font-size:13px;
        letter-spacing:.04em;white-space:nowrap;padding-bottom:2px
    }
    .carte-empty{
        display:none;text-align:center;padding:36px 16px;color:#5e5648;background:#fffdf8;
        border:1px solid rgba(197,160,89,.4);margin-bottom:18px
    }
    .carte-empty.is-on{display:block}
    .carte-cta{
        margin-top:8px;padding:34px 24px;text-align:center;background:var(--navy);color:#f7f1e4;
        border-top:2px solid var(--gold)
    }
    .carte-cta h3{font-family:'Cormorant Garamond',serif;font-size:36px;margin-bottom:8px;font-weight:600}
    .carte-cta p{color:rgba(247,241,228,.78);margin-bottom:16px}
    .carte-cta a{
        display:inline-flex;padding:12px 22px;background:var(--gold);color:#1a1304;
        font-family:'Cinzel',serif;font-weight:700;letter-spacing:.12em;font-size:11px
    }
    .is-hide{display:none!important}
    @media(max-width:980px){
        .carte-signes{grid-template-columns:repeat(2,1fr)}
        .moments{grid-template-columns:1fr}
    }
    @media(max-width:720px){
        .univers-head{min-height:200px}
        .univers-copy{padding:28px 20px}
        .groupe{padding:18px 14px 8px}
        .groupe-top{align-items:flex-start}
        .groupe-title{text-align:left}
        .groupe-title h4::before,.groupe-title h4::after{display:none}
        .plat h5{font-size:20px}
        .plat-line{grid-template-columns:minmax(0,1fr) auto}
        .plat-line i{display:none}
        .carte-count{display:none}
    }
    @media(max-width:520px){
        .carte-signes{grid-template-columns:1fr}
        .signe img{height:190px}
    }
</style>
@endpush
@section('content')
<header class="page-hero"><img class="hb-photo" src="{{ !empty($habillage['saved']) ? $habillage['image_url'] : asset('images/hotel-facade.png') }}" alt=""><div class="ph-inner"><div class="crumb">Al Jazeera Coffee &amp; Restaurant</div><h1 class="serif">La Carte</h1></div></header>
<section class="page-body carte">
    <div class="carte-wrap">
        <div class="carte-brand">
            <div class="carte-kicker">Al Jazeera Coffee &amp; Restaurant</div>
            <div class="carte-orn" aria-hidden="true"><span></span><b>✦ ✦ ✦</b><span></span></div>
            <h2 class="serif">Une carte pour chaque envie</h2>
            <p>Petit-déjeuner, cuisine marocaine, grillades, pizzas, fast food, sélection asiatique, desserts et café. Les prix sont ceux de la carte maison, en dirhams.</p>
            <div class="carte-meta">
                <span>{{ $dishCount }} propositions</span>
                <span>Prix en DH</span>
                <a href="{{ $carte['phone_href'] }}">Appeler {{ $carte['phone'] }}</a>
            </div>
        </div>

        <div class="carte-signes">
            @foreach($carte['signatures'] as $signe)
                <a class="signe" href="{{ $signe['href'] }}">
                    <img src="{{ asset('images/carte/'.$signe['photo']) }}" alt="{{ $signe['nom'] }}">
                    <small>{{ $signe['note'] }}</small>
                    <strong>{{ $signe['nom'] }}</strong>
                    <em>{{ $signe['prix'] }}</em>
                </a>
            @endforeach
        </div>

        <div class="moments">
            @foreach($carte['moments'] as $moment)
                <a class="moment" href="{{ $moment['href'] }}">
                    <span>{{ $moment['jour'] }}</span>
                    <strong>{{ $moment['nom'] }}</strong>
                    <em>{{ $moment['prix'] }}</em>
                </a>
            @endforeach
        </div>

        <div class="carte-tools">
            <label class="carte-search">
                <span aria-hidden="true">⌕</span>
                <input id="carteSearch" type="search" placeholder="Rechercher un plat, un café, un sushi…" autocomplete="off">
                <span class="carte-count" id="carteCount">{{ $dishCount }} plats</span>
            </label>
            <nav class="carte-nav" aria-label="Univers de la carte">
                @foreach($carte['universes'] as $universe)
                    <a href="#{{ $universe['id'] }}" data-nav="{{ $universe['id'] }}">{{ $universe['label'] }}</a>
                @endforeach
            </nav>
        </div>

        <div class="carte-empty" id="carteEmpty">Aucun plat ne correspond à cette recherche.</div>

        @foreach($carte['universes'] as $universe)
            <section class="univers" id="{{ $universe['id'] }}" data-univers>
                <div class="univers-head">
                    <img src="{{ asset('images/carte/'.$universe['photo']) }}" alt="{{ $universe['label'] }}">
                    <div class="univers-copy">
                        <small>{{ $universe['kicker'] }}</small>
                        <h3 class="serif">{{ $universe['label'] }}</h3>
                        <p>{{ $universe['lead'] }}</p>
                    </div>
                </div>
                @foreach($universe['groups'] as $group)
                    @php $gPhoto = $groupPhotos[$group['title']] ?? $universe['photo']; @endphp
                    <div class="groupe" data-groupe>
                        <div class="groupe-top">
                            <img src="{{ asset('images/carte/'.$gPhoto) }}" alt="">
                            <div class="groupe-title">
                                <h4>{{ $group['title'] }}</h4>
                                @if(!empty($group['note']))<p>{{ $group['note'] }}</p>@endif
                            </div>
                        </div>
                        @foreach($group['items'] as $item)
                            @php
                                $dishKey = mb_strtolower(trim((string) ($item['nom'] ?? '')), 'UTF-8');
                                $dishPhotos = $platPhotoMap[$dishKey] ?? [];
                                $groupSrc = asset('images/carte/'.$gPhoto);
                                $showDishPhotos = count($dishPhotos) > 1 || collect($dishPhotos)->contains(function ($src) use ($groupSrc, $gPhoto) {
                                    return $src !== $groupSrc && $src !== '/images/carte/'.$gPhoto;
                                });
                                $galId = 'g'.count($carteGalleries);
                                if ($showDishPhotos) $carteGalleries[$galId] = ['nom' => $item['nom'], 'photos' => $dishPhotos];
                            @endphp
                            <article class="plat" data-plat data-text="{{ strtolower(($item['nom'] ?? '').' '.($item['desc'] ?? '').' '.($group['title'] ?? '').' '.$universe['label']) }}">
                                <div class="plat-line">
                                    <h5>{{ $item['nom'] }}@if(!empty($item['badge']))<span class="badge">{{ $item['badge'] }}</span>@endif</h5>
                                    <i aria-hidden="true"></i>
                                    <div class="prix">{{ $item['prix'] }}</div>
                                </div>
                                @if(!empty($item['desc']))<p>{{ $item['desc'] }}</p>@endif
                                @if($showDishPhotos)
                                    <div class="plat-shots">
                                        @foreach($dishPhotos as $i => $src)
                                            <button type="button" class="plat-shot" data-gal="{{ $galId }}" data-index="{{ $i }}" aria-label="Photo {{ $i + 1 }} de {{ $item['nom'] }}">
                                                <img src="{{ $photoSrc($src) }}" alt="{{ $item['nom'] }}">
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endforeach
            </section>
        @endforeach

        <div class="carte-lightbox" id="carteLightbox" aria-hidden="true">
            <button type="button" id="carteLightClose" aria-label="Fermer">×</button>
            <img id="carteLightImg" alt="">
            <div class="carte-lightbox-bar">
                <button type="button" id="carteLightPrev" aria-label="Photo précédente">‹</button>
                <span id="carteLightLabel"></span>
                <button type="button" id="carteLightNext" aria-label="Photo suivante">›</button>
            </div>
        </div>
        <div class="carte-cta">
            <h3 class="serif">Une table, un café, une commande</h3>
            <p>Le restaurant Al Jazeera répond au {{ $carte['phone'] }}.</p>
            <a href="{{ $carte['phone_href'] }}">Appeler le restaurant</a>
        </div>
    </div>
</section>
@endsection
@push('scripts')
<script>
(function(){
    var input = document.getElementById('carteSearch');
    var count = document.getElementById('carteCount');
    var empty = document.getElementById('carteEmpty');
    var plats = Array.prototype.slice.call(document.querySelectorAll('[data-plat]'));
    var groupes = Array.prototype.slice.call(document.querySelectorAll('[data-groupe]'));
    var univers = Array.prototype.slice.call(document.querySelectorAll('[data-univers]'));
    var total = plats.length;

    function fold(value){
        return String(value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function apply(){
        var q = fold(input.value).trim();
        var shown = 0;
        plats.forEach(function(plat){
            var ok = !q || fold(plat.getAttribute('data-text')).indexOf(q) !== -1;
            plat.classList.toggle('is-hide', !ok);
            if(ok) shown++;
        });
        groupes.forEach(function(groupe){
            var visible = groupe.querySelector('[data-plat]:not(.is-hide)');
            groupe.classList.toggle('is-hide', !visible);
        });
        univers.forEach(function(block){
            var visible = block.querySelector('[data-plat]:not(.is-hide)');
            block.classList.toggle('is-hide', !visible);
        });
        count.textContent = shown + ' plat' + (shown > 1 ? 's' : '');
        empty.classList.toggle('is-on', shown === 0);
        if(!q) count.textContent = total + ' plats';
        if(q && shown){
            var first = document.querySelector('[data-plat]:not(.is-hide)');
            if(first) first.scrollIntoView({block:'center', behavior:'smooth'});
        }
    }

    input.addEventListener('input', apply);

    var links = Array.prototype.slice.call(document.querySelectorAll('.carte-nav a'));
    function mark(){
        var current = '';
        univers.forEach(function(block){
            if(block.classList.contains('is-hide')) return;
            if(block.getBoundingClientRect().top <= 150) current = block.id;
        });
        links.forEach(function(link){
            link.classList.toggle('is-on', link.getAttribute('data-nav') === current);
        });
    }
    window.addEventListener('scroll', mark, {passive:true});
    mark();

    var galleries = @json($carteGalleries);
    var box = document.getElementById('carteLightbox');
    var lightImg = document.getElementById('carteLightImg');
    var lightLabel = document.getElementById('carteLightLabel');
    var currentGal = null;
    var currentIndex = 0;
    function showLight(){
        if(!currentGal || !galleries[currentGal]) return;
        var gal = galleries[currentGal];
        var photos = gal.photos || [];
        if(!photos.length) return;
        currentIndex = (currentIndex + photos.length) % photos.length;
        lightImg.src = photos[currentIndex];
        lightImg.alt = gal.nom || '';
        lightLabel.textContent = (gal.nom || '') + ' · ' + (currentIndex + 1) + ' / ' + photos.length;
        box.classList.add('is-on');
        box.setAttribute('aria-hidden', 'false');
    }
    function hideLight(){
        box.classList.remove('is-on');
        box.setAttribute('aria-hidden', 'true');
    }
    document.querySelectorAll('.plat-shot').forEach(function(btn){
        btn.addEventListener('click', function(){
            currentGal = btn.getAttribute('data-gal');
            currentIndex = Number(btn.getAttribute('data-index') || 0);
            showLight();
        });
    });
    document.getElementById('carteLightClose').addEventListener('click', hideLight);
    document.getElementById('carteLightPrev').addEventListener('click', function(){ currentIndex--; showLight(); });
    document.getElementById('carteLightNext').addEventListener('click', function(){ currentIndex++; showLight(); });
    box.addEventListener('click', function(e){ if(e.target === box) hideLight(); });
    document.addEventListener('keydown', function(e){
        if(!box.classList.contains('is-on')) return;
        if(e.key === 'Escape') hideLight();
        if(e.key === 'ArrowLeft'){ currentIndex--; showLight(); }
        if(e.key === 'ArrowRight'){ currentIndex++; showLight(); }
    });
})();
</script>
@endpush

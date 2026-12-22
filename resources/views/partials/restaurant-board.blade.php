@php
    $carteSource = \App\Support\RestauCarte::source();
    $carteUniverses = \App\Support\RestauCarte::universes();
    $carteGalleries = [];
    $boardOpen = !empty($boardOpen);
    $appAndroid = $carteSource['app_android'] ?? '';
@endphp
<style>
    html body .rb-board, html body .rb-board *{text-transform:none!important}
    html body .rb-board .rb-kicker,
    html body .rb-board .rb-brand small,
    html body .rb-board .rb-nav button,
    html body .rb-board .rb-cat h3,
    html body .rb-board .rb-price,
    html body .rb-board .rb-badge,
    html body .rb-board .rb-dl,
    html body .rb-board .rb-apps-title{text-transform:uppercase!important}
    .rb-board{
        display:none;padding:28px clamp(12px,3vw,36px) 36px;
        background:linear-gradient(180deg,#f4efe6 0%,#efe6d6 100%);
    }
    .rb-board.is-on{display:block}
    .rb-frame{
        max-width:1120px;margin:0 auto;padding:18px;
        background:
            radial-gradient(circle at 50% 0%,rgba(212,175,55,.16),transparent 42%),
            linear-gradient(180deg,#3a1014 0%,#1a090c 48%,#12070a 100%);
        border:3px solid #c9a15a;
        box-shadow:0 0 0 8px #2a0d12,0 0 0 11px #c9a15a,0 24px 50px rgba(10,8,6,.28);
        color:#f7ecd4;
    }
    .rb-top{
        display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:start;gap:12px;
        margin-bottom:8px;
    }
    .rb-brand{text-align:center;padding:8px 8px 4px}
    .rb-apps{display:flex;flex-direction:column;align-items:flex-start;gap:6px;justify-self:start}
    .rb-apps-title{color:#e4c27a;font-family:'Cinzel',serif;font-size:10px;font-weight:700;letter-spacing:.16em}
    .rb-apps-row{display:flex;flex-wrap:wrap;gap:6px}
    .rb-store{
        display:inline-flex;align-items:center;gap:7px;min-height:40px;padding:4px 11px 4px 9px;border-radius:9px;
        background:#0b0506;border:1px solid rgba(240,215,160,.7);color:#fff;text-decoration:none;
        box-shadow:0 0 12px rgba(240,215,160,.22);transition:transform .2s,box-shadow .2s;
    }
    .rb-store:hover{transform:translateY(-2px);box-shadow:0 0 18px rgba(255,236,179,.5)}
    .rb-store svg{width:20px;height:20px;fill:#f0d7a0;stroke:none;flex:0 0 20px}
    .rb-store span{display:flex;flex-direction:column;line-height:1.05;font-family:'Montserrat',sans-serif;font-size:13px;font-weight:700}
    .rb-store small{font-size:8px;font-weight:500;letter-spacing:.04em;color:#e7d3a1}
    .rb-soon{color:#f0d7a0;font-size:11px;font-style:italic}
    .rb-dl-wrap{justify-self:end}
    .rb-dl{
        display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border-radius:999px;
        border:1px solid #fff1c9;color:#2a0d12;text-decoration:none;
        background:linear-gradient(180deg,#f8e6ac 0%,#d9b05c 55%,#b98a3a 100%);
        box-shadow:0 0 18px rgba(240,215,160,.5);
        font-family:'Cinzel',serif;font-size:11px;font-weight:700;letter-spacing:.1em;
        transition:transform .2s,box-shadow .2s;
    }
    .rb-dl:hover{transform:translateY(-2px);box-shadow:0 0 26px rgba(255,236,179,.75)}
    .rb-dl svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:2}
    .rb-kicker{color:#e4c27a;font-family:'Cinzel',serif;font-size:11px;letter-spacing:.28em;font-weight:700}
    .rb-brand em{
        display:block;margin-top:6px;font-family:'Cormorant Garamond',serif;font-style:italic;
        font-size:clamp(28px,4vw,42px);color:#f3d48a;font-weight:600;line-height:1;
    }
    .rb-brand strong{
        display:block;margin-top:4px;font-family:'Cinzel',serif;font-size:clamp(28px,5vw,54px);
        letter-spacing:.12em;color:#f6e2a8;font-weight:700;line-height:1;
    }
    .rb-brand small{display:block;margin-top:8px;color:#e7d3a1;font-family:'Cormorant Garamond',serif;font-size:18px;letter-spacing:.08em}
    .rb-tools{padding:10px 0 14px;max-width:920px;margin:0 auto}
    .rb-nav{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
    .rb-nav button{
        width:100%;min-width:0;min-height:46px;padding:6px 10px;cursor:pointer;
        display:flex;align-items:center;justify-content:center;text-align:center;line-height:1.2;
        border:1px solid #e9c97d;border-radius:999px;color:#fff1c9;
        background:linear-gradient(180deg,rgba(240,215,160,.22),rgba(201,161,90,.08));
        box-shadow:0 0 14px rgba(240,215,160,.28),inset 0 0 12px rgba(240,215,160,.1);
        font-family:'Cinzel',serif;font-size:11px;font-weight:700;letter-spacing:.09em;
        text-shadow:0 0 10px rgba(255,236,179,.6);
        transition:transform .2s,box-shadow .2s,background .2s,color .2s;
    }
    .rb-nav button:hover{transform:translateY(-2px);box-shadow:0 0 20px rgba(240,215,160,.5),inset 0 0 14px rgba(240,215,160,.18)}
    .rb-nav button.is-on{
        color:#2a0d12;text-shadow:none;border-color:#fff1c9;
        background:linear-gradient(180deg,#fbeab5 0%,#e1b862 55%,#c4943f 100%);
        box-shadow:0 0 26px rgba(255,236,179,.75),0 0 0 3px rgba(240,215,160,.28);
    }
    .rb-scroll{
        max-height:min(72vh,780px);overflow:auto;padding:8px 4px 12px;
        scrollbar-width:thin;scrollbar-color:#c9a15a #2a0d12;
    }
    .rb-scroll::-webkit-scrollbar{width:10px}
    .rb-scroll::-webkit-scrollbar-thumb{background:#c9a15a;border-radius:8px}
    .rb-scroll::-webkit-scrollbar-track{background:#2a0d12}
    .rb-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
    .rb-grid.rb-one{grid-template-columns:minmax(0,1fr)}
    .rb-cat{
        background:rgba(20,8,10,.55);border:1px solid rgba(201,161,90,.7);
        padding:12px 12px 8px;scroll-margin-top:12px;
    }
    .rb-cat-head{display:flex;align-items:center;gap:10px;margin-bottom:8px}
    .rb-cat-photo{
        position:relative;flex:0 0 58px;width:58px;height:58px;padding:0;border-radius:50%;
        border:1.5px solid #e9c97d;background:#1a090c;cursor:pointer;overflow:hidden;
        box-shadow:0 0 12px rgba(240,215,160,.32);transition:transform .2s,box-shadow .2s;
    }
    .rb-cat-photo:hover{transform:scale(1.06);box-shadow:0 0 18px rgba(255,236,179,.65)}
    .rb-cat-photo img{width:100%;height:100%;object-fit:cover;display:block}
    .rb-cat-count{
        position:absolute;right:0;bottom:0;min-width:18px;height:18px;padding:0 4px;border-radius:999px;
        display:inline-flex;align-items:center;justify-content:center;
        background:linear-gradient(180deg,#fbeab5,#c4943f);color:#2a0d12;
        font:700 9px/1 'Montserrat',sans-serif;border:1px solid #2a0d12;
    }
    .rb-cat h3{margin:0;font-family:'Cinzel',serif;font-size:14px;letter-spacing:.08em;color:#f0d7a0;font-weight:700}
    .rb-cat p{margin:2px 0 0;color:#d8c39a;font-size:12px;font-family:'Cormorant Garamond',serif;font-style:italic}
    .rb-plat{padding:8px 0;border-top:1px solid rgba(201,161,90,.18)}
    .rb-line{display:grid;grid-template-columns:minmax(0,auto) 1fr auto;align-items:end;gap:8px}
    .rb-line h4{margin:0;font-family:'Cormorant Garamond',serif;font-size:20px;font-weight:600;color:#fff6e4;line-height:1.15}
    .rb-line i{display:block;border-bottom:1px dotted rgba(201,161,90,.7);margin-bottom:5px}
    .rb-price{color:#f0d7a0;font-family:'Cinzel',serif;font-size:12px;font-weight:700;white-space:nowrap}
    .rb-plat p{margin:3px 0 0;color:#d8c8a8;font-size:12px;line-height:1.45}
    .rb-badge{
        display:inline-block;margin-left:6px;padding:0 6px;border:1px solid rgba(201,161,90,.6);
        color:#f0d7a0;font-family:'Cinzel',serif;font-size:9px;letter-spacing:.06em;vertical-align:middle;
    }
    .rb-shots{display:flex;gap:8px;overflow-x:auto;margin-top:8px}
    .rb-shot{flex:0 0 auto;width:96px;height:66px;padding:0;border:1px solid #c9a15a;background:#1a090c;cursor:pointer}
    .rb-shot img{width:100%;height:100%;object-fit:cover;display:block}
    .rb-empty{display:none;text-align:center;padding:28px 12px;color:#f3e6c4;border:1px solid rgba(201,161,90,.4);margin-bottom:12px}
    .rb-empty.is-on{display:block}
    .rb-hide{display:none!important}
    .rb-light{
        display:none;position:fixed;inset:0;z-index:120;background:rgba(8,6,4,.88);
        align-items:center;justify-content:center;padding:24px;
    }
    .rb-light.is-on{display:flex}
    .rb-light img{max-width:min(920px,100%);max-height:78vh;object-fit:contain;border:2px solid #c9a15a;background:#1c090c}
    .rb-light-bar{position:absolute;left:50%;bottom:22px;transform:translateX(-50%);display:flex;gap:12px;align-items:center;color:#f7f1e4}
    .rb-light button{min-width:42px;height:42px;border:1px solid rgba(201,161,90,.7);background:rgba(28,9,12,.8);color:#f0d7a0;cursor:pointer;font-size:20px}
    #rbLightClose{position:absolute;top:18px;right:18px}
    @media(max-width:820px){
        .rb-grid{grid-template-columns:1fr}
        .rb-frame{padding:12px;box-shadow:0 0 0 5px #2a0d12,0 0 0 7px #c9a15a}
        .rb-line{grid-template-columns:minmax(0,1fr) auto}
        .rb-line i{display:none}
        .rb-scroll{max-height:68vh}
        .rb-nav{grid-template-columns:repeat(4,minmax(0,1fr));gap:6px}
        .rb-nav button{min-height:42px;padding:5px 4px;border-radius:12px;font-size:8.5px;letter-spacing:.03em}
        .rb-top{grid-template-columns:1fr 1fr;gap:10px}
        .rb-brand{grid-column:1 / -1;grid-row:1}
        .rb-apps{grid-row:2}
        .rb-dl-wrap{grid-row:2;align-self:end}
        .rb-store{min-height:36px;padding:3px 8px 3px 7px}
        .rb-store span{font-size:11px}
        .rb-dl{min-height:38px;padding:0 11px;font-size:9px}
    }
</style>
<section class="rb-board{{ $boardOpen ? ' is-on' : '' }}" id="carte-restau" @if(!$boardOpen) hidden @endif>
    <div class="rb-frame">
        <div class="rb-top">
            <div class="rb-apps">
                <span class="rb-apps-title">Installer l’app</span>
                <div class="rb-apps-row">
                    <a class="rb-store" href="{{ route('restau.install') }}" aria-label="Installer l’app Restau-Aljazeera sur iPhone ou iPad">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.4 12.6c0-2.4 2-3.5 2-3.6-1.1-1.6-2.8-1.8-3.4-1.8-1.4-.2-2.8.8-3.5.8s-1.8-.8-3-.8c-1.5 0-3 .9-3.8 2.3-1.6 2.8-.4 7 1.2 9.3.8 1.1 1.7 2.4 2.9 2.3 1.2 0 1.6-.7 3-.7s1.8.7 3 .7c1.3 0 2.1-1.1 2.8-2.3.9-1.3 1.3-2.6 1.3-2.6s-2.5-1-2.5-3.6zM14.1 5.6c.6-.8 1.1-1.9 1-3-1 0-2.1.7-2.8 1.4-.6.7-1.1 1.8-1 2.9 1.1.1 2.1-.6 2.8-1.3z"/></svg>
                        <span><small>Installer sur</small>iPhone · iPad</span>
                    </a>
                    <a class="rb-store" href="{{ $appAndroid ?: route('restau.install') }}" @if($appAndroid) target="_blank" rel="noopener" @endif aria-label="{{ $appAndroid ? 'Télécharger sur Google Play' : 'Installer l’app Restau-Aljazeera sur Android' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3.5l10.2 8.5L4 20.5z"/><path d="M14.2 12l3.1-2.6 3.2 1.8c.7.4.7 1.2 0 1.6l-3.2 1.8z"/><path d="M4 3.5l13.3 5.9"/><path d="M4 20.5l13.3-5.9"/></svg>
                        @if($appAndroid)
                            <span><small>Disponible sur</small>Google Play</span>
                        @else
                            <span><small>Installer sur</small>Android</span>
                        @endif
                    </a>
                </div>
            </div>
            <div class="rb-brand">
                <div class="rb-kicker">Al Jazeera Coffee &amp; Restaurant</div>
                <em>Restaurant</em>
                <strong>Aljazeera</strong>
                <small>Cuisine marocaine authentique</small>
            </div>
            <div class="rb-dl-wrap">
                <a class="rb-dl" href="{{ route('restaurant.download') }}" download="carte-restau-aljazeera.html" aria-label="Télécharger la carte">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4v11"/><path d="M7 11l5 5 5-5"/><path d="M5 20h14"/></svg>
                    <span>Télécharger la carte</span>
                </a>
            </div>
        </div>
        <div class="rb-tools">
            <nav class="rb-nav" aria-label="Catégories de la carte">
                @foreach($carteUniverses as $universe)
                    <button type="button" data-rb-nav="rb-{{ $universe['id'] }}" class="{{ $loop->first ? 'is-on' : '' }}">{{ $universe['label'] }}</button>
                @endforeach
            </nav>
        </div>
        <div class="rb-scroll" id="rbScroll">
            <div class="rb-grid">
                @foreach($carteUniverses as $universe)
                    @foreach($universe['groups'] as $group)
                        @php
                            $groupSrc = $group['photo'];
                            $menuPhotos = [$groupSrc];
                            foreach ($group['items'] as $gItem) {
                                foreach ($gItem['photos'] as $pSrc) {
                                    if ($pSrc !== '' && $pSrc !== $groupSrc && !str_ends_with($groupSrc, $pSrc) && !in_array($pSrc, $menuPhotos, true)) {
                                        $menuPhotos[] = $pSrc;
                                    }
                                }
                            }
                            foreach ($universe['groups'] as $grpAlt) {
                                if (!in_array($grpAlt['photo'], $menuPhotos, true)) {
                                    $menuPhotos[] = $grpAlt['photo'];
                                }
                            }
                            $menuGalId = 'rbm'.count($carteGalleries);
                            $carteGalleries[$menuGalId] = ['nom' => $group['title'], 'photos' => $menuPhotos];
                        @endphp
                        <article class="rb-cat{{ $loop->parent->first ? '' : ' rb-hide' }}" data-rb-cat data-rb-univers="rb-{{ $universe['id'] }}">
                            <div class="rb-cat-head">
                                <button type="button" class="rb-cat-photo" data-gal="{{ $menuGalId }}" data-index="0" aria-label="Voir les photos de {{ $group['title'] }}">
                                    <img src="{{ $groupSrc }}" alt="{{ $group['title'] }}">
                                    @if(count($menuPhotos) > 1)<span class="rb-cat-count">{{ count($menuPhotos) }}</span>@endif
                                </button>
                                <div>
                                    <h3>{{ $group['title'] }}</h3>
                                    @if(!empty($group['note']))<p>{{ $group['note'] }}</p>@endif
                                </div>
                            </div>
                            @foreach($group['items'] as $item)
                                @php
                                    $dishPhotos = $item['photos'];
                                    $showDishPhotos = count($dishPhotos) > 1 || collect($dishPhotos)->contains(fn ($s) => $s !== $groupSrc && !str_ends_with($groupSrc, $s));
                                    $galId = 'rb'.count($carteGalleries);
                                    if ($showDishPhotos) $carteGalleries[$galId] = ['nom' => $item['nom'], 'photos' => $dishPhotos];
                                @endphp
                                <div class="rb-plat" data-rb-plat>
                                    <div class="rb-line">
                                        <h4>{{ $item['nom'] }}@if(!empty($item['badge']))<span class="rb-badge">{{ $item['badge'] }}</span>@endif</h4>
                                        <i aria-hidden="true"></i>
                                        <div class="rb-price">{{ $item['prix'] }}</div>
                                    </div>
                                    @if(!empty($item['desc']))<p>{{ $item['desc'] }}</p>@endif
                                    @if($showDishPhotos)
                                        <div class="rb-shots">
                                            @foreach($dishPhotos as $i => $src)
                                                <button type="button" class="rb-shot" data-gal="{{ $galId }}" data-index="{{ $i }}" aria-label="Photo {{ $i + 1 }} de {{ $item['nom'] }}">
                                                    <img src="{{ $src }}" alt="{{ $item['nom'] }}">
                                                </button>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </article>
                    @endforeach
                @endforeach
            </div>
        </div>
        <div class="rb-light" id="rbLightbox" aria-hidden="true">
            <button type="button" id="rbLightClose" aria-label="Fermer">×</button>
            <img id="rbLightImg" alt="">
            <div class="rb-light-bar">
                <button type="button" id="rbLightPrev" aria-label="Photo précédente">‹</button>
                <span id="rbLightLabel"></span>
                <button type="button" id="rbLightNext" aria-label="Photo suivante">›</button>
            </div>
        </div>
    </div>
</section>

<script>
(function(){
    var board = document.getElementById('carte-restau');
    if(!board || board.dataset.ready) return;
    board.dataset.ready = '1';
    var scrollBox = document.getElementById('rbScroll');
    var cats = Array.prototype.slice.call(board.querySelectorAll('[data-rb-cat]'));
    var links = Array.prototype.slice.call(board.querySelectorAll('[data-rb-nav]'));

    function isOpen(){ return board.classList.contains('is-on'); }
    function openBoard(){
        board.hidden = false;
        board.classList.add('is-on');
        board.scrollIntoView({behavior:'smooth', block:'start'});
        if(history.replaceState) history.replaceState(null, '', '#carte-restau');
    }
    function closeBoard(){
        board.classList.remove('is-on');
        board.hidden = true;
        if(history.replaceState) history.replaceState(null, '', location.pathname + location.search);
    }
    document.addEventListener('click', function(e){
        var el = e.target.closest('[data-open-carte]');
        if(!el) return;
        e.preventDefault();
        if(isOpen()) closeBoard(); else openBoard();
    });
    if(location.hash === '#carte-restau') openBoard();

    function showCategory(id){
        cats.forEach(function(cat){
            cat.classList.toggle('rb-hide', cat.getAttribute('data-rb-univers') !== id);
        });
        links.forEach(function(link){
            link.classList.toggle('is-on', link.getAttribute('data-rb-nav') === id);
        });
        var grid = board.querySelector('.rb-grid');
        var shown = cats.filter(function(cat){ return !cat.classList.contains('rb-hide'); }).length;
        if(grid) grid.classList.toggle('rb-one', shown === 1);
        if(scrollBox) scrollBox.scrollTop = 0;
    }
    links.forEach(function(link){
        link.addEventListener('click', function(){
            showCategory(link.getAttribute('data-rb-nav'));
        });
    });
    if(links.length) showCategory(links[0].getAttribute('data-rb-nav'));

    var galleries = @json($carteGalleries);
    var box = document.getElementById('rbLightbox');
    var lightImg = document.getElementById('rbLightImg');
    var lightLabel = document.getElementById('rbLightLabel');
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
    board.querySelectorAll('[data-gal]').forEach(function(btn){
        btn.addEventListener('click', function(){
            currentGal = btn.getAttribute('data-gal');
            currentIndex = Number(btn.getAttribute('data-index') || 0);
            showLight();
        });
    });
    document.getElementById('rbLightClose').addEventListener('click', hideLight);
    document.getElementById('rbLightPrev').addEventListener('click', function(){ currentIndex--; showLight(); });
    document.getElementById('rbLightNext').addEventListener('click', function(){ currentIndex++; showLight(); });
    box.addEventListener('click', function(e){ if(e.target === box) hideLight(); });
    document.addEventListener('keydown', function(e){
        if(!box.classList.contains('is-on')) return;
        if(e.key === 'Escape') hideLight();
        if(e.key === 'ArrowLeft'){ currentIndex--; showLight(); }
        if(e.key === 'ArrowRight'){ currentIndex++; showLight(); }
    });
})();
</script>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a1736">
    <meta name="robots" content="noindex, nofollow">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="AJ Direction">
    <title>Connexion — Al Jazeera Hotel</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/aj-login.css') }}?v={{ filemtime(public_path('css/aj-login.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/aj-upper.css') }}?v={{ filemtime(public_path('css/aj-upper.css')) }}">
    <script src="{{ asset('js/aj-pwa.js') }}" data-sw="{{ asset('sw.js') }}" defer></script>
</head>
<body class="login-page" style="--lg-photo:url('{{ asset('images/hotel-hero.png') }}')">
@include('partials.staff-welcome')
<div class="login-bg" aria-hidden="true">
    @if(is_file(public_path('videos/direction-open.mp4')))
        <video autoplay muted loop playsinline poster="{{ asset('images/hotel-hero.png') }}"><source src="{{ asset('videos/direction-open.mp4') }}" type="video/mp4"></video>
    @endif
</div>
<main class="login-stage">
    @php
        $loginSpaces = [
            'direction' => ['label' => 'Direction', 'hint' => 'Pilotage hôtelier', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 10H5L3 8z"/><path d="M6 21h12"/></svg>'],
            'administration' => ['label' => 'Administration', 'hint' => 'Bureau & Gestion', 'space' => 'administration', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 3 8l9 5 9-5-9-5z"/><path d="M3 12l9 5 9-5"/><path d="M3 16l9 5 9-5"/></svg>'],
            'reception' => ['label' => 'Réception', 'hint' => 'Accueil clients', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9a6 6 0 0112 0c0 7 3 7 3 9H3c0-2 3-2 3-9"/><path d="M10 21h4"/></svg>'],
            'commercial' => ['label' => 'S. Commercial', 'hint' => 'Ventes & Réservations', 'space' => 'commercial', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15v-4"/><path d="M12 15V8"/><path d="M16 15v-6"/></svg>'],
            'housekeeping' => ['label' => 'House Keeping', 'hint' => 'Étages & Ménage', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 18v-6a2 2 0 012-2h14a2 2 0 012 2v6"/><path d="M3 18h18"/><path d="M5 10V7a2 2 0 012-2h4v5"/></svg>'],
            'technique' => ['label' => 'S. Technique', 'hint' => 'Maintenance', 'space' => 'commercial', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.7 6.3a4 4 0 01-5.4 5.4L4 17v3h3l5.3-5.3a4 4 0 015.4-5.4z"/><path d="M16 5l3 3"/></svg>'],
            'restau' => ['label' => 'Restaurant', 'hint' => 'Carte & Recettes', 'space' => 'admin', 'icon' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3v8a4 4 0 008 0V3"/><path d="M8 11v10"/><path d="M16 3v18"/><path d="M16 8h4"/></svg>'],
        ];
        $loginErrorSpace = session('login_space');
        $loginSelected = collect($loginSpaces)->search(fn ($s) => $s['space'] === $loginErrorSpace) ?: 'direction';
        $loginStatutUi = (string) session('login_statut_ui', '');
        if ($loginErrorSpace && isset($loginSpaces[$loginStatutUi])) {
            $loginSelected = $loginStatutUi;
        }
        $loginExercice = \App\Support\HotelExercice::normalize(session('login_exercice'));
        $loginAction = route('space.login', $loginSpaces[$loginSelected]['space'] ?? 'admin');
        $loginOtp = session('login_otp_pending');
        $loginPickYear = \App\Support\HotelExercice::isPending(request());
        if ($loginPickYear) {
            $loginExercice = \App\Support\HotelExercice::current();
        }
    @endphp
    <section class="mega" id="adminMega" aria-labelledby="loginTitle">
        @php
            $lgIco = [
                'user' => '<svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/></svg>',
                'lock' => '<svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>',
                'cal' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>',
                'mail' => '<svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3 7 9 6 9-6"/></svg>',
                'go' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
            ];
            $lgYears = $loginPickYear ? \App\Support\HotelExercice::allowed(request()) : \App\Support\HotelExercice::years();
            $lgPills = count($lgYears) <= ($loginPickYear ? 4 : 3);
        @endphp
        <div class="login-panel">
            <div class="login-head">
                <div class="login-brand">
                    <img class="login-logo" src="{{ asset('images/logo-login.png') }}" alt="Al Jazeera Hotel" width="64" height="80">
                    <div>
                        <h2 class="login-title" id="loginTitle">Al Jazeera<span>Hotel</span></h2>
                        <div class="login-stars" aria-hidden="true">&#9733;&#9733;&#9733;&#9733;&#9733;</div>
                    </div>
                </div>
                <div class="login-intro">
                    <p class="login-welcome" id="loginWelcome">{{ $loginPickYear ? 'Bienvenue' : \App\Support\StaffWelcome::loginHint($loginSelected) }}</p>
                    <p class="login-lead">Accédez à votre espace de gestion hôtelier</p>
                </div>
                <p class="login-credit">créé par <b>A2SPRO2026</b> — tous droits réservés</p>
            </div>
            <div class="login-main">
            @if($loginPickYear)
            <h3 class="login-heading">Choix de l'exercice</h3>
            <form class="login-form" id="spaceExerciceForm" method="POST" action="{{ route('space.login.exercice') }}">
                @csrf
                <p class="login-otp-lead">Bonjour <b>{{ session('space_admin_nom') }}</b>, choisissez l'exercice à ouvrir.</p>
                <div id="loginExerciceBox">
                    <label class="lbl" for="login_exercice">Exercice</label>
                    <label class="field{{ $lgPills ? ' login-years-native' : '' }}">
                        <span class="fi" aria-hidden="true">{!! $lgIco['cal'] !!}</span>
                        <select id="login_exercice" name="exercice">
                            @foreach($lgYears as $exerciceYear)
                                <option value="{{ $exerciceYear }}" @selected($exerciceYear === $loginExercice)>{{ $exerciceYear }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if($lgPills)
                    <div class="login-years" role="radiogroup" aria-label="Exercice">
                        @foreach(array_reverse($lgYears) as $exerciceYear)
                            <button type="button" role="radio" data-year="{{ $exerciceYear }}" class="{{ $exerciceYear === $loginExercice ? 'is-on' : '' }}" aria-checked="{{ $exerciceYear === $loginExercice ? 'true' : 'false' }}">{{ $exerciceYear }}</button>
                        @endforeach
                    </div>
                    @endif
                </div>
                <button type="submit" class="mega-btn">Ouvrir l'exercice {!! $lgIco['go'] !!}</button>
            </form>
            <form method="POST" action="{{ route('space.logout', 'admin') }}" class="login-resend">
                @csrf
                <button type="submit">Annuler</button>
            </form>
            @elseif(is_array($loginOtp))
            <h3 class="login-heading">Vérification</h3>
            <form class="login-form" id="spaceLoginCodeForm" method="POST" action="{{ route('space.login.code') }}" autocomplete="off">
                @csrf
                @if(session('login_error'))
                    <p class="mega-error">{{ session('login_error') }}</p>
                @elseif($errors->any())
                    <p class="mega-error">{{ $errors->first() }}</p>
                @endif
                @if(session('login_notice'))
                    <p class="mega-notice">{{ session('login_notice') }}</p>
                @endif
                <p class="login-otp-lead">Un code à 6 chiffres a été envoyé à <b>{{ $loginOtp['email_mask'] ?? 'votre e-mail' }}</b>. Il est valable 10 minutes.</p>
                @if(app()->environment('local') && session('login_otp_preview'))
                    <p class="mega-notice">Mode local : le code est <b>{{ session('login_otp_preview') }}</b></p>
                @endif
                <div>
                    <label class="lbl" for="login_code">Code reçu par e-mail</label>
                    <label class="field">
                        <span class="fi" aria-hidden="true">{!! $lgIco['lock'] !!}</span>
                        <input id="login_code" name="code" type="text" inputmode="numeric" pattern="\d{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" required>
                    </label>
                </div>
                <button type="submit" class="mega-btn">Valider le code {!! $lgIco['go'] !!}</button>
            </form>
            <form method="POST" action="{{ route('space.login.code.resend') }}" class="login-resend">
                @csrf
                <button type="submit">Renvoyer le code</button>
            </form>
            @else
            <form class="login-form js-nomem-login" id="spaceLoginForm" method="POST" action="{{ $loginAction }}" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">
                @csrf
                <input type="hidden" name="login" value="">
                <input type="hidden" name="password" value="">
                <input type="hidden" id="login_statut" name="statut_ui" value="{{ $loginSelected }}">
                <div class="login-top">
                <h3 class="login-heading">Connexion</h3>
                <div id="loginExerciceBox" @if($loginSelected !== 'direction') hidden @endif>
                    <label class="lbl" for="login_exercice"><span aria-hidden="true">{!! $lgIco['cal'] !!}</span>Exercice</label>
                    <label class="field{{ $lgPills ? ' login-years-native' : '' }}">
                        <select id="login_exercice" name="exercice" @disabled($loginSelected !== 'direction')>
                            @foreach($lgYears as $exerciceYear)
                                <option value="{{ $exerciceYear }}" @selected($exerciceYear === $loginExercice)>{{ $exerciceYear }}</option>
                            @endforeach
                        </select>
                    </label>
                    @if($lgPills)
                    <div class="login-years" role="radiogroup" aria-label="Exercice">
                        @foreach(array_reverse($lgYears) as $exerciceYear)
                            <button type="button" role="radio" data-year="{{ $exerciceYear }}" class="{{ $exerciceYear === $loginExercice ? 'is-on' : '' }}" aria-checked="{{ $exerciceYear === $loginExercice ? 'true' : 'false' }}">{{ $exerciceYear }}</button>
                        @endforeach
                    </div>
                    @endif
                </div>
                </div>
                @if(session('login_error'))
                    <p class="mega-error" role="alert">{{ session('login_error') }}</p>
                @endif
                <div>
                    <span class="lbl">Statut</span>
                    <div class="login-statuts has-pick" role="radiogroup" aria-label="Choisir un statut">
                        @foreach($loginSpaces as $key => $space)
                            <button type="button"
                                class="login-statut{{ $loginSelected === $key ? ' is-on' : '' }}"
                                data-key="{{ $key }}"
                                data-space="{{ $space['space'] }}"
                                role="radio"
                                aria-checked="{{ $loginSelected === $key ? 'true' : 'false' }}">
                                <span class="ico" aria-hidden="true">{!! $space['icon'] !!}</span>
                                <span class="meta">
                                    <b>{{ $space['label'] }}</b>
                                    <small>{{ $space['hint'] }}</small>
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="login-fields">
                <div>
                    <label class="lbl" for="login_user">Identifiant</label>
                    <label class="field">
                        <span class="fi" aria-hidden="true">{!! $lgIco['user'] !!}</span>
                        <input id="login_user" type="text" class="js-nomem-user" value="" placeholder="Votre identifiant" autocomplete="off" autocapitalize="off" spellcheck="false" readonly data-lpignore="true" data-1p-ignore required>
                    </label>
                </div>
                <div>
                    <label class="lbl" for="login_pass">Mot de passe</label>
                    <label class="field">
                        <span class="fi" aria-hidden="true">{!! $lgIco['lock'] !!}</span>
                        <input id="login_pass" type="password" data-keep-password class="js-nomem-pass" value="" placeholder="••••••••" autocomplete="new-password" readonly data-lpignore="true" data-1p-ignore required>
                        <button type="button" class="login-eye" id="loginEye" aria-label="Afficher le mot de passe" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </label>
                </div>
                </div>
                <div class="login-row">
                    <label class="login-remember">
                        <input id="login_remember" type="checkbox">
                        Se souvenir de moi
                    </label>
                    <button type="button" class="login-forgot" id="loginForgot" aria-expanded="{{ session('login_forgot') || $errors->has('email') ? 'true' : 'false' }}" aria-controls="loginForgotBox">Mot de passe oublié ?</button>
                </div>
                <button type="submit" class="mega-btn">Se connecter {!! $lgIco['go'] !!}</button>
            </form>
            <div class="login-forgot-box login-form" id="loginForgotBox" @if(! session('login_forgot') && ! $errors->has('email')) hidden @endif>
                <form method="POST" action="{{ route('space.login.forgot') }}" id="loginForgotForm">
                    @csrf
                    <p>Indiquez votre e-mail. La Direction vous enverra un nouveau mot de passe. Saisissez-le ensuite dans Mot de passe.</p>
                    <label class="field">
                        <span class="fi" aria-hidden="true">{!! $lgIco['mail'] !!}</span>
                        <input id="login_forgot_email" name="email" type="email" placeholder="Votre e-mail" aria-label="Votre e-mail" autocomplete="off" required>
                    </label>
                    @error('email')
                        <p class="mega-error">{{ $message }}</p>
                    @enderror
                    <button type="submit" class="login-forgot-send">Demander à la Direction</button>
                </form>
                @if(session('login_forgot') && session('login_notice'))
                    <p class="login-forgot-ok">{{ session('login_notice') }}</p>
                @endif
            </div>
            @endif
            <p class="login-credit-m">créé par <b>A2SPRO2026</b> — tous droits réservés</p>
            </div>
        </div>
    </section>
    <nav class="login-links" aria-label="Autres accès">
        <a href="{{ url('/') }}" id="loginBackSite">← Retour au site</a>
        <button type="button" id="ajPwaInstall" hidden>Installer l'application</button>
    </nav>
</main>
    <script>
    (function(){
        const form=document.getElementById('spaceLoginForm');
        const statut=document.getElementById('login_statut');
        const chips=[...document.querySelectorAll('.login-statut')];
        const routes={
            @foreach($loginSpaces as $key => $space)
            {{ $key }}:@json(route('space.login', $space['space'])),
            @endforeach
        };
        const syncAction=()=>{
            if(!form||!statut)return;
            form.action=routes[statut.value]||routes.direction;
        };
        @php
            $loginWelcomeHints = [
                'direction' => \App\Support\StaffWelcome::loginHint('direction'),
                'administration' => \App\Support\StaffWelcome::loginHint('administration'),
                'reception' => \App\Support\StaffWelcome::loginHint('reception'),
                'commercial' => \App\Support\StaffWelcome::loginHint('commercial'),
                'housekeeping' => \App\Support\StaffWelcome::loginHint('housekeeping'),
                'technique' => \App\Support\StaffWelcome::loginHint('technique'),
                'restau' => \App\Support\StaffWelcome::loginHint('restau'),
            ];
        @endphp
        const welcomeHints=@json($loginWelcomeHints);
        const welcomeEl=document.getElementById('loginWelcome');
        const statutBox=document.querySelector('.login-statuts');
        const remember=document.getElementById('login_remember');
        const rememberKey='aj_login_remember';
        const readRemember=()=>{
            try{return JSON.parse(localStorage.getItem(rememberKey)||'null');}catch(e){return null;}
        };
        const selectStatut=key=>{
            if(!routes[key])return;
            if(statut)statut.value=key;
            statutBox?.classList.add('has-pick');
            chips.forEach(btn=>{
                const on=btn.dataset.key===key;
                btn.classList.toggle('is-on',on);
                btn.setAttribute('aria-checked',on?'true':'false');
            });
            if(welcomeEl&&welcomeHints[key])welcomeEl.textContent=welcomeHints[key];
            const exBox=document.getElementById('loginExerciceBox');
            const exSel=document.getElementById('login_exercice');
            if(exBox)exBox.hidden=key!=='direction';
            if(exSel)exSel.disabled=key!=='direction';
            syncAction();
        };
        chips.forEach(btn=>btn.addEventListener('click',()=>selectStatut(btn.dataset.key)));
        syncAction();
        const yearSel=document.getElementById('login_exercice');
        const yearBtns=[...document.querySelectorAll('.login-years [data-year]')];
        const syncYears=()=>yearBtns.forEach(b=>{
            const on=b.dataset.year===yearSel?.value;
            b.classList.toggle('is-on',on);
            b.setAttribute('aria-checked',on?'true':'false');
        });
        yearBtns.forEach(b=>b.addEventListener('click',()=>{if(yearSel)yearSel.value=b.dataset.year;syncYears();}));
        window.addEventListener('pageshow',syncYears);
        const wipe=all=>{
            if(!form)return;
            form.querySelectorAll('input:not([name="_token"]):not([type="hidden"]):not([type="checkbox"])').forEach(i=>{
                if(!all&&i.dataset.touched)return;
                i.value='';
                if(i.classList.contains('js-nomem-pass'))i.type='password';
                i.setAttribute('readonly','');
                delete i.dataset.touched;
            });
        };
        let statutKept=@json($loginErrorSpace && isset($loginSpaces[$loginStatutUi]));
        chips.forEach(btn=>btn.addEventListener('click',()=>{statutKept=true;}));
        const restoreRemember=()=>{
            const saved=readRemember();
            const u=form?.querySelector('.js-nomem-user');
            if(!saved||!remember){
                if(remember)remember.checked=false;
                return;
            }
            remember.checked=true;
            if(saved.statut&&!statutKept)selectStatut(saved.statut);
            if(u&&saved.login){
                u.value=saved.login;
                u.dataset.touched='1';
            }
        };
        const saveRemember=()=>{
            const u=form?.querySelector('.js-nomem-user');
            if(!remember?.checked){
                localStorage.removeItem(rememberKey);
                return;
            }
            localStorage.setItem(rememberKey,JSON.stringify({
                statut:statut?.value||'direction',
                login:(u?.value||'').trim()
            }));
        };
        let submitting=false;
        if(form){
            const u=form.querySelector('.js-nomem-user'),p=form.querySelector('.js-nomem-pass');
            const eye=document.getElementById('loginEye');
            const forgot=document.getElementById('loginForgot');
            const forgotBox=document.getElementById('loginForgotBox');
            [u,p].forEach(i=>{
                if(!i)return;
                const unlock=()=>{i.removeAttribute('readonly');i.dataset.touched='1';};
                ['pointerdown','touchstart','focus'].forEach(ev=>i.addEventListener(ev,unlock,{passive:true}));
            });
            eye?.addEventListener('click',()=>{
                if(!p)return;
                const show=p.type==='password';
                p.type=show?'text':'password';
                eye.setAttribute('aria-pressed',show?'true':'false');
                eye.setAttribute('aria-label',show?'Masquer le mot de passe':'Afficher le mot de passe');
            });
            forgot?.addEventListener('click',()=>{
                const open=forgotBox?.hidden;
                if(forgotBox)forgotBox.hidden=!open;
                if(open)forgotBox?.scrollIntoView({block:'nearest',behavior:'smooth'});
                forgot.setAttribute('aria-expanded',open?'true':'false');
            });
            remember?.addEventListener('change',saveRemember);
            u?.addEventListener('input',()=>{if(remember?.checked)saveRemember();});
            chips.forEach(btn=>btn.addEventListener('click',()=>{if(remember?.checked)saveRemember();}));
            form.addEventListener('submit',e=>{
                syncAction();
                if(submitting)return;
                if(!u.value.trim()||!p.value){e.preventDefault();const t=u.value.trim()?p:u;t.removeAttribute('readonly');t.focus();return;}
                saveRemember();
                form.querySelector('input[name="login"]').value=u.value.trim();
                form.querySelector('input[name="password"]').value=p.value;
                submitting=true;
                // Ne pas vider les champs visibles avant l'envoi (évite soumission vide / CSRF bizarre).
            });
        }
        wipe(true);
        restoreRemember();
        window.addEventListener('pageshow',e=>{if(e.persisted)submitting=false;if(!submitting){wipe(true);restoreRemember();}});
        window.addEventListener('load',()=>[0,300,1000,2500].forEach(ms=>setTimeout(()=>{if(!submitting){wipe(false);restoreRemember();}},ms)));
    })();
    </script>
    <script>
    (function(){
        if(new URLSearchParams(location.search).has('logout'))history.replaceState({},'',location.pathname);
        if(window.matchMedia('(display-mode: standalone)').matches||navigator.standalone)document.getElementById('loginBackSite').hidden=true;
    })();
    </script>
    <script src="{{ asset('js/aj-upper.js') }}?v={{ filemtime(public_path('js/aj-upper.js')) }}"></script>
</body>
</html>

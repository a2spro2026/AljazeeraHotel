@php
    $guestPublic = request()->routeIs(['home', 'chambres', 'services', 'restaurant', 'galerie', 'apropos', 'calendrier', 'contact'])
        && ! request()->boolean('hb-edit');
    $showVisitorCards = $guestPublic && ! request()->routeIs('home');
    $visitorMessages = $showVisitorCards ? \App\Support\HotelAppreciations::publicPayload()['comments'] : [];
    $langLabels = ['fr' => 'Français', 'ary' => 'Darija', 'en' => 'English', 'es' => 'Español'];
    $channelLabels = ['whatsapp' => 'WhatsApp', 'instagram' => 'Instagram', 'sms' => 'SMS'];
    $cardTones = ['green', 'red', 'orange', 'blue'];
    $channelIcons = [
        'whatsapp' => '<svg class="aj-soc-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.04 2C6.58 2 2.15 6.37 2.15 11.76c0 1.9.52 3.68 1.43 5.22L2 22l5.2-1.52a10 10 0 0 0 4.84 1.24h.01c5.46 0 9.89-4.37 9.89-9.76C21.94 6.37 17.5 2 12.04 2zm5.75 13.86c-.24.67-1.4 1.28-1.94 1.36-.5.08-1.12.11-1.81-.11-.42-.14-.95-.31-1.64-.6-2.89-1.25-4.77-4.16-4.92-4.35-.14-.2-1.18-1.57-1.18-3 0-1.42.74-2.12 1.01-2.41.26-.28.58-.35.77-.35h.55c.18 0 .42-.07.65.5.24.58.82 2 .89 2.14.07.14.12.31.02.5-.1.2-.14.32-.28.49-.14.17-.3.38-.42.51-.14.14-.28.29-.12.57.16.28.7 1.15 1.5 1.86 1.03.92 1.9 1.2 2.18 1.34.28.14.44.12.6-.07.16-.2.7-.81.88-1.09.18-.28.37-.23.62-.14.26.1 1.63.77 1.91.91.28.14.47.21.54.32.07.12.07.67-.17 1.34z"/></svg>',
        'instagram' => '<svg class="aj-soc-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M7.5 3h9A4.5 4.5 0 0 1 21 7.5v9a4.5 4.5 0 0 1-4.5 4.5h-9A4.5 4.5 0 0 1 3 16.5v-9A4.5 4.5 0 0 1 7.5 3zm0 1.8A2.7 2.7 0 0 0 4.8 7.5v9a2.7 2.7 0 0 0 2.7 2.7h9a2.7 2.7 0 0 0 2.7-2.7v-9a2.7 2.7 0 0 0-2.7-2.7h-9zm9.45 1.35a1.05 1.05 0 1 1 0 2.1 1.05 1.05 0 0 1 0-2.1zM12 8.1A3.9 3.9 0 1 1 8.1 12 3.9 3.9 0 0 1 12 8.1zm0 1.8A2.1 2.1 0 1 0 14.1 12 2.1 2.1 0 0 0 12 9.9z"/></svg>',
        'sms' => '<svg class="aj-soc-ico" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M4 4h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9l-5 4v-4H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2zm2.2 5.2v1.6h11.6V9.2H6.2zm0 3.2v1.6h8V12.4h-8z"/></svg>',
    ];
@endphp
@if($showVisitorCards)
<section class="aj-guest-voice" id="ajGuestVoice">
    <div class="aj-guest-voice-inner">
        <p class="aj-guest-kicker">Ils nous ont écrit</p>
        <h2 class="serif">Messages des visiteurs</h2>
        <p class="aj-guest-lead">Cartes des messages clients reçus par WhatsApp, Instagram et SMS — en français, darija, anglais et espagnol.</p>
        <div class="aj-msg-grid" id="ajCommentList">
            @foreach($visitorMessages as $msg)
                @php
                    $channel = (string) ($msg['channel'] ?? '');
                    $lang = (string) ($msg['lang'] ?? 'fr');
                    $rtl = $lang === 'ary';
                    $tone = $cardTones[$loop->index % 4];
                @endphp
                <article class="aj-msg-card aj-msg-{{ $channel }} aj-tone-{{ $tone }}" data-channel="{{ $channel }}" @if($rtl) dir="rtl" lang="ar" @endif>
                    <div class="aj-msg-glow" aria-hidden="true"></div>
                    <div class="aj-msg-shine" aria-hidden="true"></div>
                    <div class="aj-msg-top">
                        <span class="aj-msg-ch">{!! $channelIcons[$channel] ?? '' !!}{{ $channelLabels[$channel] ?? $channel }}</span>
                        <span class="aj-msg-lang">{{ $langLabels[$lang] ?? $lang }}</span>
                    </div>
                    <p class="aj-msg-text">{{ $msg['text'] ?? '' }}</p>
                    <div class="aj-msg-foot">
                        <b>{{ $msg['nom'] ?: 'Client' }}</b>
                        <span>{{ !empty($msg['at']) ? \Illuminate\Support\Carbon::parse($msg['at'])->format('d/m/Y') : '' }}</span>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
@if($guestPublic)
<script>
window.AJ_APPRECIATE_API={
    index:@json(url('/api/appreciations')),
    toggle:@json(url('/api/appreciations'))
};
</script>
<script src="{{ asset('js/aj-appreciate.js') }}?v={{ filemtime(public_path('js/aj-appreciate.js')) }}"></script>
@endif

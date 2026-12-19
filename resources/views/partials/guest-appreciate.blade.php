@php
    $guestPublic = request()->routeIs(['home', 'chambres', 'services', 'restaurant', 'galerie', 'apropos', 'calendrier', 'contact'])
        && ! request()->boolean('hb-edit');
@endphp
@if($guestPublic)
<script>
window.AJ_APPRECIATE_API={
    index:@json(url('/api/appreciations')),
    toggle:@json(url('/api/appreciations'))
};
</script>
<script src="{{ asset('js/aj-appreciate.js') }}?v={{ filemtime(public_path('js/aj-appreciate.js')) }}"></script>
@endif

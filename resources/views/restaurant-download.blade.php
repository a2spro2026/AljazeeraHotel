@php
    $carte = \App\Support\RestauCarte::source();
    $universes = \App\Support\RestauCarte::universes();
    $dishCount = 0;
    foreach ($universes as $universe) {
        foreach ($universe['groups'] as $group) {
            $dishCount += count($group['items']);
        }
    }
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Carte Restau-Aljazeera</title>
    <style>
        body{margin:0;background:#1a090c;color:#f7ecd4;font-family:Georgia,serif}
        .wrap{max-width:860px;margin:0 auto;padding:28px 18px 48px}
        h1{margin:0;text-align:center;letter-spacing:.14em;color:#f6e2a8;font-size:34px}
        .sub{text-align:center;color:#e7d3a1;margin:8px 0 22px}
        .cat{margin:30px 0 4px;text-align:center;color:#fff1c9;letter-spacing:.18em;font-size:16px;text-transform:uppercase}
        h2{margin:22px 0 8px;color:#f0d7a0;font-size:20px;border-bottom:1px solid #c9a15a;padding-bottom:6px}
        .row{display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px dotted rgba(201,161,90,.35)}
        .row b{color:#f0d7a0;white-space:nowrap}
        p{margin:4px 0 0;color:#d8c8a8;font-size:13px}
        .note{text-align:center;margin-top:28px;color:#e7d3a1;font-size:14px}
    </style>
</head>
<body>
    <div class="wrap">
        <h1>RESTAURANT ALJAZEERA</h1>
        <p class="sub">Cuisine marocaine authentique · {{ $dishCount }} plats · Prix en DH</p>
        @foreach($universes as $universe)
            <div class="cat">{{ $universe['label'] }}</div>
            @foreach($universe['groups'] as $group)
                <h2>{{ $group['title'] }}</h2>
                @foreach($group['items'] as $item)
                    <div class="row">
                        <div>
                            <div>{{ $item['nom'] }}</div>
                            @if(!empty($item['desc']))<p>{{ $item['desc'] }}</p>@endif
                        </div>
                        <b>{{ $item['prix'] }}</b>
                    </div>
                @endforeach
            @endforeach
        @endforeach
        <p class="note">Restaurant Al Jazeera · {{ $carte['phone'] }}</p>
    </div>
</body>
</html>

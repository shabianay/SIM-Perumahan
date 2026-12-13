<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
@if (config('broadcasting.connections.reverb.key'))
    {{-- konfigurasi realtime dibaca saat runtime: satu hasil build bisa dipakai di lokal maupun server --}}
    <meta name="reverb" content="{{ json_encode(['key' => config('broadcasting.connections.reverb.key'), 'host' => config('broadcasting.connections.reverb.options.host'), 'port' => (int) config('broadcasting.connections.reverb.options.port'), 'scheme' => config('broadcasting.connections.reverb.options.scheme')]) }}">
@endif
<meta name="theme-color" content="#1f4d3a">
<title>{{ isset($title) ? $title.' · ' : '' }}{{ \App\Models\Setting::get('estate_name') }}</title>
<meta name="description" content="{{ $description ?? 'Informasi unit, harga, site plan, dan progres pembangunan '.\App\Models\Setting::get('estate_name').'.' }}">
<link rel="manifest" href="/manifest.webmanifest">
<link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/icons/icon-192.png">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">

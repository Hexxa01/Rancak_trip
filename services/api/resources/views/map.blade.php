<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="strict-origin">
    <title>Peta destinasi · Rancak Trip</title>
    <link rel="stylesheet" href="/wisata-assets/app.css">
    <script defer src="/wisata-assets/map.js"></script>
</head>
<body><main id="map-page" data-key="{{ config('services.maps.browser_key') }}">
    <h1 id="map-title">Peta destinasi</h1>
    <p id="map-message" role="status">Memuat lokasi…</p>
    <section id="map-canvas" aria-label="Peta Google Maps" hidden></section>
    <section id="points" aria-label="Lokasi destinasi"></section>
    <a href="/wisata">Kembali ke Rancak Trip</a>
</main></body></html>

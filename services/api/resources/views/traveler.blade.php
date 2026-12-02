<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Rancak Trip · Wisatawan</title>
    <link rel="stylesheet" href="{{ asset('wisata-assets/app.css') }}">
    <script type="module" src="{{ asset('wisata-assets/app.js') }}"></script>
</head>
<body>
    <a class="skip" href="#isi">Lewati ke isi</a>
    <header><strong>Rancak Trip</strong><nav id="nav" aria-label="Navigasi utama"></nav></header>
    <main id="isi" tabindex="-1">
        <p id="status" role="status"></p>
        <section id="page" aria-label="Isi halaman"><p>Memuat…</p></section>
    </main>
</body>
</html>

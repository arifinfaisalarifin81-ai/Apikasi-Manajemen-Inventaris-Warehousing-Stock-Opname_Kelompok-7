<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ config('app.name') }} — Sistem Manajemen Gudang</title>
  <script src="{{ asset('js/theme-init.js') }}"></script>
  @vite(['resources/css/wms.css', 'resources/js/wms.js'])
</head>
<body>
@include('partials.icons')
<div class="bg-orbs"><div class="bg-grid"></div><i></i><i></i></div>
<div class="app">
  {{-- Tampilan awal berupa dashboard; menu mengarah ke login --}}
  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="logo"><svg class="ic"><use href="#i-package"/></svg></div>
      <div>Jaya Abadi<small>BKL · SBY</small></div>
    </div>
    <nav class="nav">
      <div class="nav-title">Menu</div>
      <a href="{{ route('home') }}" class="active"><svg class="ic"><use href="#i-home"/></svg>Dashboard</a>
      <div class="nav-title">Operasional</div>
      @foreach ([['Stok Gudang','layers'],['Barang Masuk','in'],['Barang Keluar','out'],['Transfer Gudang','shuffle'],['Stock Opname','clip']] as $m)
        <a href="{{ route('login') }}"><svg class="ic"><use href="#i-{{ $m[1] }}"/></svg>{{ $m[0] }}</a>
      @endforeach
      <div class="nav-title">Laporan</div>
      <a href="{{ route('login') }}"><svg class="ic"><use href="#i-chart"/></svg>Laporan</a>
      <a href="{{ route('login') }}"><svg class="ic"><use href="#i-activity"/></svg>Log Aktivitas</a>
    </nav>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" data-menu aria-label="Menu" type="button"><svg class="ic"><use href="#i-menu"/></svg></button>
      <div class="sp"></div>
      <button class="icon-btn theme-toggle" data-theme-toggle aria-label="Ganti tema" type="button"><svg class="ic sun"><use href="#i-sun"/></svg><svg class="ic moon"><use href="#i-moon"/></svg></button>
      @auth
        <a class="btn-grad" href="{{ route('dashboard') }}">Buka Dashboard</a>
      @else
        <a class="btn-grad" href="{{ route('login') }}"><svg class="ic"><use href="#i-lock"/></svg>Masuk</a>
      @endauth
    </header>

    <section class="hero">
      <div class="reveal in">
        <h1>PT Jaya Abadi Distribusi</h1>
        <p>Sistem manajemen gudang terpadu cabang <b>Bangkalan &amp; Surabaya</b> — pantau stok real-time, barang masuk, barang keluar, dan transfer antar gudang secara akurat.</p>
      </div>
      <div class="wh-pair">
        @foreach ([['Gudang Jaya Abadi - Bangkalan', 1284, 7, 2068, 1016], ['Gudang Jaya Abadi - Surabaya', 2046, 2, 1325, 893]] as $w)
          <figure class="wh-fig">
            <h4>{{ $w[0] }}</h4>
            <img src="{{ asset('img/gudang.png') }}" alt="{{ $w[0] }}">
            <div class="info-card t"><span>Total Stok</span><b data-count="{{ $w[1] }}">0</b><span>Transfer Aktif</span><b data-count="{{ $w[2] }}">0</b></div>
            <div class="info-card b"><span>Masuk 7 hari</span><b data-count="{{ $w[3] }}">0</b><span>Keluar 7 hari</span><b data-count="{{ $w[4] }}">0</b></div>
          </figure>
        @endforeach
      </div>
    </section>

    <div class="grid g4">
      <x-stat-card label="Jenis Barang" value="18" icon="package" :delay="0" />
      <x-stat-card label="Total Stok" value="4.243" icon="layers" tone="tone-blue" :delay="1" />
      <x-stat-card label="Barang Masuk Hari Ini" value="1.084" icon="in" tone="tone-ok" :delay="2" />
      <x-stat-card label="Barang Keluar Hari Ini" value="185" icon="out" tone="tone-coral" :delay="3" />
    </div>

    <div class="marquee"><div>@for($i=0;$i<2;$i++)<span>PT JAYA ABADI DISTRIBUSI</span><span>•</span><span>BARANG MASUK</span><span>•</span><span>TRANSFER GUDANG</span><span>•</span><span>STOCK OPNAME</span><span>•</span><span>BANGKALAN &amp; SURABAYA</span><span>•</span>@endfor</div></div>
  </div>
</div>
</body>
</html>
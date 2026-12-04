<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
  <script src="{{ asset('js/theme-init.js') }}"></script>
  @vite(['resources/css/wms.css', 'resources/js/wms.js'])
</head>
<body>
@include('partials.icons')
<div class="bg-orbs"><div class="bg-grid"></div><i></i><i></i></div>
@php $u = auth()->user(); $nav = \App\Support\Navigation::for($u); @endphp
<div class="app">

  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="logo"><svg class="ic"><use href="#i-package"/></svg></div>
      <div>Jaya Abadi<small>BKL · SBY</small></div>
    </div>
    <nav class="nav">
      @foreach ($nav as $section)
        <div class="nav-title">{{ $section['title'] }}</div>
        @foreach ($section['items'] as $l)
          <a href="{{ $l['href'] }}" class="{{ $l['active'] ? 'active' : '' }}"><svg class="ic"><use href="#i-{{ $l['icon'] }}"/></svg>{{ $l['label'] }}
            @if($l['badge'])<span class="badge-n">{{ $l['badge'] }}</span>@endif</a>
        @endforeach
      @endforeach
    </nav>
  </aside>

  <div class="main">
    <header class="topbar">
      <button class="icon-btn menu-btn" data-menu aria-label="Menu" type="button"><svg class="ic"><use href="#i-menu"/></svg></button>
      <h1>@yield('title', 'Dashboard')</h1>
      <div class="sp"></div>
      @include('partials.userbar')
    </header>

    @if (session('success'))<div class="flash success" data-auto><svg class="ic"><use href="#i-check"/></svg>{{ session('success') }}</div>@endif
    @if (session('error'))<div class="flash error" data-auto><svg class="ic"><use href="#i-alert"/></svg>{{ session('error') }}</div>@endif
    @if ($errors->any())
      <div class="flash error"><svg class="ic"><use href="#i-alert"/></svg><div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div></div>
    @endif

    @yield('content')
  </div>
</div>
</body>
</html>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk — {{ config('app.name') }}</title>
  <script src="{{ asset('js/theme-init.js') }}"></script>
  @vite(['resources/css/wms.css', 'resources/js/wms.js'])
</head>
<body>
@include('partials.icons')
<div class="login">
  {{-- dekorasi garis halus --}}
  <svg class="deco" style="left:11%;top:26%" width="16" height="16" viewBox="0 0 16 16"><circle cx="8" cy="8" r="6.5" fill="none" stroke="currentColor"/></svg>
  <svg class="deco" style="left:10%;top:53%" width="34" height="34" viewBox="0 0 34 34"><path d="M6 4 L28 17 L6 30 Z" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>
  <svg class="deco" style="right:6%;top:17%" width="40" height="40" viewBox="0 0 40 40"><path d="M34 6 L6 18 L30 32 Z" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>

  <div class="login-art">
    <div class="brand">
      <div class="logo"><svg class="ic"><use href="#i-package"/></svg></div>
      <div>PT Jaya Abadi Distribusi<small>Gudang Bangkalan · Surabaya</small></div>
    </div>
    <figure>
      <img src="{{ asset('img/gudang-truk.png') }}" alt="Gudang PT Jaya Abadi Distribusi Bangkalan dan Surabaya">
      <figcaption>PT Jaya Abadi Distribusi.</figcaption>
    </figure>
  </div>

  <div class="login-form">
    <div class="card login-box reveal in">
      <div class="flex between">
        <a class="btn sec sm" href="{{ route('home') }}"><svg class="ic"><use href="#i-arrow-left"/></svg> Beranda</a>
        <button type="button" class="icon-btn theme-toggle" data-theme-toggle aria-label="Ganti tema"><svg class="ic sun"><use href="#i-sun"/></svg><svg class="ic moon"><use href="#i-moon"/></svg></button>
      </div>
      <h2>Selamat datang</h2>
      <p class="muted" style="margin:8px 0 22px">Masuk ke sistem inventaris <b>PT Jaya Abadi Distribusi</b> sesuai peran Anda.</p>

      @if ($errors->any())<div class="flash error"><svg class="ic"><use href="#i-alert"/></svg><div>{{ $errors->first() }}</div></div>@endif

      <form method="POST" action="{{ route('login') }}" autocomplete="on">
        @csrf
        <div class="field"><label for="email">Email</label><div class="input-ic"><svg class="ic"><use href="#i-mail"/></svg>
          <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" maxlength="150"></div></div>
        <div class="field"><label for="password">Password</label><div class="input-ic"><svg class="ic"><use href="#i-lock"/></svg>
          <input id="password" type="password" name="password" required autocomplete="current-password" maxlength="100"></div></div>
        <label class="check field"><input type="checkbox" name="remember"> Ingat saya</label>
        <button class="btn btn-block">Masuk <svg class="ic"><use href="#i-out"/></svg></button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
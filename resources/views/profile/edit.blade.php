@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')
<div class="grid g2">
  <div class="card glow reveal">
    <h3><svg class="ic"><use href="#i-user"/></svg> Informasi Akun</h3>
    <dl class="kv" style="margin-bottom:18px"><dt>Email</dt><dd>{{ $user->email }}</dd><dt>Role</dt><dd><span class="badge b-info">{{ $user->role_label }}</span></dd><dt>Gudang</dt><dd>{{ $user->warehouse?->name ?? 'Semua gudang' }}</dd></dl>
    <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PUT')
      <div class="field"><label for="name">Nama</label><input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="100"></div>
      <div class="field"><label for="phone">Telepon</label><input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20"></div>
      <button class="btn">Simpan</button>
    </form>
  </div>
  <div class="card glow reveal" style="--i:1">
    <h3><svg class="ic"><use href="#i-lock"/></svg> Ganti Password</h3>
    <form method="POST" action="{{ route('profile.password') }}" autocomplete="off">@csrf @method('PUT')
      <div class="field"><label for="current_password">Password saat ini</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div>
      <div class="field"><label for="password">Password baru</label><input id="password" type="password" name="password" required autocomplete="new-password"><div class="hint">Min. 8 karakter, huruf besar & kecil, dan angka.</div></div>
      <div class="field"><label for="password_confirmation">Konfirmasi password baru</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div>
      <button class="btn">Perbarui Password</button>
    </form>
  </div>
</div>
@endsection

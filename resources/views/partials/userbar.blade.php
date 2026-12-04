{{-- Kumpulan kontrol kanan atas: info gudang, tema, profil, keluar --}}
@php $u = auth()->user(); @endphp
@can('setujui transfer')<a class="pill-yellow" href="{{ route('transfers.index', ['status' => 'diajukan']) }}">Menunggu persetujuan</a>@endcan
@role('staff')<span class="pill-gray">{{ $u->warehouse?->name }}</span>@endrole
<button class="icon-btn theme-toggle" data-theme-toggle aria-label="Ganti tema" type="button"><svg class="ic sun"><use href="#i-sun"/></svg><svg class="ic moon"><use href="#i-moon"/></svg></button>
<a class="user-chip" href="{{ route('profile.edit') }}"><div class="avatar">{{ strtoupper(mb_substr($u->name,0,1)) }}</div><div><b>{{ $u->name }}</b><span>{{ $u->role_label }}{{ $u->warehouse ? ' · '.$u->warehouse->name : '' }}</span></div></a>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="icon-btn" title="Keluar" aria-label="Keluar"><svg class="ic"><use href="#i-logout"/></svg></button></form>

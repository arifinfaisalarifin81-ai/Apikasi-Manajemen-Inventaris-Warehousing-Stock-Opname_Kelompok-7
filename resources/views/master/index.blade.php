@extends('layouts.app')
@section('title', $c['title'])
@section('content')
<div class="card glow reveal">
  <div class="page-head">
    <form method="GET" class="flex"><input type="text" name="q" value="{{ request('q') }}" placeholder="Cari…" maxlength="60" style="min-width:220px"><button class="btn sec">Cari</button></form>
    @if ($canManage)<a class="btn" href="{{ route('master.create', $resource) }}"><svg class="ic"><use href="#i-plus"/></svg> Tambah</a>@endif
  </div>
  <div class="table-wrap"><table>
    <thead><tr>@foreach ($c['columns'] as $label)<th>{{ $label }}</th>@endforeach @if ($canManage)<th class="right">Aksi</th>@endif</tr></thead>
    <tbody>
    @forelse ($rows as $i => $r)
      <tr class="fade-in" style="--i:{{ $i }}">
        @foreach ($c['columns'] as $path => $label)
          @php $v = data_get($r, $path); @endphp
          <td>@if (is_bool($v))<span class="badge {{ $v ? 'b-ok' : 'b-danger' }}">{{ $v ? 'Aktif' : 'Nonaktif' }}</span>@else{{ $v ?? '—' }}@endif</td>
        @endforeach
        @if ($canManage)
          <td class="right"><div class="flex" style="justify-content:flex-end">
            <a class="btn sm sec" href="{{ route('master.edit', [$resource, $r->id]) }}"><svg class="ic"><use href="#i-edit"/></svg></a>
            @unless ($c['no_delete'] ?? false)
              <form method="POST" action="{{ route('master.destroy', [$resource, $r->id]) }}" data-confirm="Hapus data ini?">@csrf @method('DELETE')<button class="btn sm danger"><svg class="ic"><use href="#i-trash"/></svg></button></form>
            @endunless
          </div></td>
        @endif
      </tr>
    @empty <tr><td colspan="{{ count($c['columns']) + 1 }}" class="empty">Belum ada data.</td></tr> @endforelse
    </tbody>
  </table></div>
  <p class="muted small mt">Total {{ $rows->count() }} data.</p>
</div>
@endsection
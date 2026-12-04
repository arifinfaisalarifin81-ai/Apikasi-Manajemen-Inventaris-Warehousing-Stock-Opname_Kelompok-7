@extends('layouts.app')
@section('title', 'Stock Opname')
@section('content')
<div class="card glow reveal">
  <div class="page-head">
    <form method="GET" class="filters" style="margin:0"><div><label>Status</label><select name="status"><option value="">Semua</option>@foreach (['draft','diajukan','disetujui','ditolak'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select></div><div class="f-btn"><button class="btn sec">Filter</button></div></form>
    @if ($canCreate)<a class="btn" href="{{ route('opnames.create') }}"><svg class="ic"><use href="#i-plus"/></svg> Mulai Opname</a>@endif
  </div>
  <div class="table-wrap"><table><thead><tr><th>No. Opname</th><th>Tanggal</th><th>Gudang</th><th class="num-c">Item Selisih</th><th>Staff</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse ($rows as $i => $o)
      <tr class="fade-in" style="--i:{{ $i }}"><td><b>{{ $o->code }}</b></td><td>{{ $o->opname_date->format('d M Y') }}</td><td>{{ $o->warehouse->name }}</td><td class="num-c">{{ $o->diff_count }}</td><td>{{ $o->creator->name }}</td><td><x-status :status="$o->status" /></td>
        <td class="right"><a class="btn sm sec" href="{{ route('opnames.show', $o->id) }}"><svg class="ic"><use href="#i-eye"/></svg></a></td></tr>
    @empty <tr><td colspan="7" class="empty">Belum ada opname.</td></tr> @endforelse
  </tbody></table></div>
  {{ $rows->links('partials.pagination') }}
</div>
@endsection

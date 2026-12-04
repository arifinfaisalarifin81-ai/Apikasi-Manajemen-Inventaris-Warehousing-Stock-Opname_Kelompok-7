@extends('layouts.app')
@section('title', 'Transfer Antar Gudang')
@section('content')
<div class="card glow reveal">
  <div class="page-head">
    <form method="GET" class="filters" style="margin:0;flex:1">
      <div><label>No. transfer</label><input type="text" name="q" value="{{ request('q') }}" maxlength="40"></div>
      <div><label>Status</label><select name="status"><option value="">Semua</option>@foreach (['diajukan','dalam_perjalanan','diterima','ditolak','dibatalkan'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>@endforeach</select></div>
      <div class="f-btn"><button class="btn sec">Filter</button></div>
    </form>
    @if ($canCreate)<a class="btn" href="{{ route('transfers.create') }}"><svg class="ic"><use href="#i-plus"/></svg> Ajukan Transfer</a>@endif
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>No. Transfer</th><th>Tanggal</th><th>Rute</th><th class="num-c">Item</th><th>Pengaju</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $i => $t)
      <tr class="fade-in" style="--i:{{ $i }}"><td><b>{{ $t->code }}</b></td><td>{{ $t->transfer_date->format('d M Y') }}</td>
        <td>{{ $t->fromWarehouse->name }} <b>→</b> {{ $t->toWarehouse->name }}</td><td class="num-c">{{ $t->details->count() }}</td><td>{{ $t->creator->name }}</td>
        <td><x-status :status="$t->status" /> @if($t->has_discrepancy)<span class="badge b-danger">Selisih</span>@endif</td>
        <td class="right"><a class="btn sm sec" href="{{ route('transfers.show', $t->id) }}"><svg class="ic"><use href="#i-eye"/></svg></a></td></tr>
    @empty <tr><td colspan="7" class="empty">Belum ada transfer.</td></tr> @endforelse
    </tbody></table></div>
  {{ $rows->links('partials.pagination') }}
</div>
@endsection

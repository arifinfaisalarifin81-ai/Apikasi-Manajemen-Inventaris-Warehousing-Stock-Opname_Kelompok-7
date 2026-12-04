@extends('layouts.app')
@section('title', $kind === 'in' ? 'Barang Masuk' : 'Barang Keluar')
@section('content')
<div class="card glow reveal">
  <div class="page-head">
    <form method="GET" class="filters" style="margin:0;flex:1">
      <div><label>No. transaksi</label><input type="text" name="q" value="{{ request('q') }}" maxlength="40"></div>
      @if ($warehouses->count())<div><label>Gudang</label><select name="warehouse_id"><option value="">Semua</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>@endif
      <div><label>Dari</label><input type="date" name="from" value="{{ request('from') }}"></div>
      <div><label>Sampai</label><input type="date" name="to" value="{{ request('to') }}"></div>
      <div class="f-btn"><button class="btn sec">Filter</button></div>
    </form>
    @if ($canCreate)<a class="btn {{ $kind === 'in' ? 'ok' : 'danger' }}" href="{{ route($slug.'.create') }}"><svg class="ic"><use href="#i-plus"/></svg> {{ $kind === 'in' ? 'Catat Barang Masuk' : 'Catat Barang Keluar' }}</a>@endif
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>No. Transaksi</th><th>Tanggal</th><th>Gudang</th><th>Jenis Item</th><th class="num-c">Total Qty</th><th>Petugas</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse ($rows as $i => $r)
      <tr class="fade-in" style="--i:{{ $i }}"><td><b>{{ $r->code }}</b></td><td>{{ $r->transaction_date->format('d M Y') }}</td><td>{{ $r->warehouse->name }}</td>
        <td>{{ $r->details->count() }}</td><td class="num-c">{{ number_format($r->details->sum('quantity')) }}</td><td>{{ $r->creator->name }}</td>
        <td><x-status :status="$r->status" /></td>
        <td class="right"><a class="btn sm sec" href="{{ route($slug.'.show', $r->id) }}"><svg class="ic"><use href="#i-eye"/></svg></a></td></tr>
    @empty <tr><td colspan="8" class="empty">Belum ada transaksi.</td></tr> @endforelse
    </tbody></table></div>
  {{ $rows->links('partials.pagination') }}
</div>
@endsection

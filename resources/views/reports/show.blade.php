@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="card glow reveal">
  <form method="GET" class="filters">
    @if ($warehouses->count())<div><label>Gudang</label><select name="warehouse_id"><option value="">Semua</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>@endif
    @if ($hasDates)<div><label>Dari</label><input type="date" name="from" value="{{ request('from') }}"></div><div><label>Sampai</label><input type="date" name="to" value="{{ request('to') }}"></div>@endif
    <div class="f-btn"><button class="btn">Tampilkan</button></div>
    <div class="f-btn"><a class="btn sec" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"><svg class="ic"><use href="#i-download"/></svg> CSV</a></div>
    <div class="f-btn"><button type="button" class="btn sec" data-print><svg class="ic"><use href="#i-printer"/></svg> Cetak / PDF</button></div>
  </form>
  <div class="table-wrap"><table>
    <thead><tr>@foreach ($cols as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
    <tbody>@forelse ($rows as $r)<tr>@foreach ($r as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($cols) }}" class="empty">Tidak ada data.</td></tr>@endforelse</tbody>
  </table></div>
  @if (count($rows) >= $limit)<p class="muted small mt">Menampilkan {{ $limit }} baris pertama. Gunakan filter atau ekspor CSV untuk data lengkap.</p>@endif
</div>
@endsection

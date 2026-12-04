@extends('layouts.app')
@section('title', 'Stok Gudang')
@section('content')
<div class="card glow reveal">
  <form method="GET" class="filters">
    <div><label>Cari barang</label><input type="text" name="q" value="{{ request('q') }}" maxlength="60" placeholder="Kode / nama"></div>
    @if ($warehouses->count())<div><label>Gudang</label><select name="warehouse_id"><option value="">Semua</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>@endif
    <div><label>Kategori</label><select name="category_id"><option value="">Semua</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="f-btn"><label class="check"><input type="checkbox" name="low" value="1" @checked(request('low'))> Stok menipis / kosong saja</label></div>
    <div class="f-btn"><button class="btn">Filter</button></div>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Barang</th><th>Kategori</th><th>Gudang</th><th>Lokasi</th><th class="num-c">Stok</th><th class="num-c">Min</th><th>Status</th></tr></thead>
    <tbody>
    @forelse ($rows as $i => $s)
      <tr class="fade-in" style="--i:{{ $i }}">
        <td>{{ $s->item->code }}</td>
        <td><b>{{ $s->item->name }}</b></td>
        <td>{{ $s->item->category?->name }}</td>
        <td>{{ $s->warehouse->name }}</td>
        <td>{{ $s->location?->code ?? '—' }}</td>
        <td class="num-c"><b>{{ number_format($s->quantity) }}</b> {{ $s->item->unit?->symbol }}</td>
        <td class="num-c">{{ $s->item->min_stock }}</td>
        <td>
          @if ($s->stock_status === 'kosong')
            <span class="badge b-danger" style="background: rgba(239, 68, 68, 0.15); color: #f87171; border-color: rgba(239, 68, 68, 0.3);">Kosong</span>
          @elseif ($s->stock_status === 'menipis')
            <span class="badge b-warn">Menipis</span>
          @else
            <span class="badge b-ok">Aman</span>
          @endif
        </td>
      </tr>
    @empty <tr><td colspan="8" class="empty">Tidak ada data stok.</td></tr> @endforelse
    </tbody></table></div>
  {{ $rows->links('partials.pagination') }}
</div>
@endsection
@extends('layouts.app')
@section('title', $kind === 'in' ? 'Catat Barang Masuk' : 'Catat Barang Keluar')
@section('content')
@php $u = auth()->user(); $locs = $u->isStaff() ? $locations->where('warehouse_id', $u->warehouse_id) : $locations; @endphp
<div class="card glow reveal" style="max-width:960px">
  <form method="POST" action="{{ route($slug.'.store') }}" data-rows data-stocks='@json($stockMap)' data-wh="{{ $u->warehouse_id }}" data-wh-select="#warehouse_id">
    @csrf
    <div class="grid g2">
      <div class="field"><label for="warehouse_id">{{ $kind === 'in' ? 'Gudang tujuan' : 'Gudang asal' }}</label>
        <select id="warehouse_id" name="warehouse_id" @disabled($u->isStaff())>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select>
        @error('warehouse_id')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="field"><label for="transaction_date">Tanggal transaksi</label><input id="transaction_date" type="date" name="transaction_date" value="{{ old('transaction_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>@error('transaction_date')<div class="err">{{ $message }}</div>@enderror</div>
      @if ($kind === 'in')
        <div class="field"><label for="supplier_id">Supplier</label><select id="supplier_id" name="supplier_id"><option value="">— Tanpa supplier —</option>@foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
      @else
        <div class="field"><label for="destination">Tujuan / keterangan pengeluaran</label><input id="destination" type="text" name="destination" value="{{ old('destination') }}" maxlength="150" required>@error('destination')<div class="err">{{ $message }}</div>@enderror</div>
      @endif
      <div class="field"><label for="notes">Catatan</label><input id="notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="500"></div>
    </div>

    <h3 style="margin-top:8px"><svg class="ic"><use href="#i-package"/></svg> Rincian Barang</h3>
    <div data-rows-box></div>
    @error('items')<div class="err">{{ $message }}</div>@enderror
    <button type="button" class="btn sec sm" data-add-row><svg class="ic"><use href="#i-plus"/></svg> Tambah baris</button>

    <template id="row-tpl">
      <div class="item-row {{ $kind === 'in' ? '' : 'no-loc' }}">
        <div><select name="items[__i__][item_id]" data-item required><option value="">— Pilih barang —</option>@foreach ($items as $it)<option value="{{ $it->id }}">{{ $it->code }} — {{ $it->name }} ({{ $it->unit?->symbol }})</option>@endforeach</select><div class="hint"></div></div>
        <div><input type="number" name="items[__i__][quantity]" min="1" max="1000000" placeholder="Jumlah" required></div>
        @if ($kind === 'in')<div><select name="items[__i__][location_id]"><option value="">Lokasi (opsional)</option>@foreach ($locs as $l)<option value="{{ $l->id }}">{{ $l->code }} — {{ $l->name }}</option>@endforeach</select></div>@endif
        <button type="button" class="btn sm danger" data-remove aria-label="Hapus baris"><svg class="ic"><use href="#i-x"/></svg></button>
      </div>
    </template>

    <div class="flex" style="margin-top:20px"><button class="btn ok"><svg class="ic"><use href="#i-check"/></svg> Simpan Transaksi</button><a class="btn sec" href="{{ route($slug.'.index') }}">Batal</a></div>
  </form>
</div>
@endsection

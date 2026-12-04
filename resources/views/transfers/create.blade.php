@extends('layouts.app')
@section('title', 'Ajukan Transfer Gudang')
@section('content')
@php $u = auth()->user(); @endphp
<div class="card glow reveal" style="max-width:960px">
  <p class="muted small" style="margin-bottom:16px">Pengajuan ini <b>belum mengubah stok</b>. Stok gudang asal baru berkurang setelah Kepala Gudang menyetujui, dan stok gudang tujuan bertambah setelah staff tujuan mengonfirmasi penerimaan.</p>
  <form method="POST" action="{{ route('transfers.store') }}" data-rows data-stocks='@json($stockMap)' data-wh="{{ $u->warehouse_id }}" data-wh-select="#from_warehouse_id">
    @csrf
    <div class="grid g2">
      <div class="field"><label for="from_warehouse_id">Gudang asal</label>
        <select id="from_warehouse_id" name="from_warehouse_id" @disabled($u->isStaff())>@foreach ($fromWarehouses as $w)<option value="{{ $w->id }}" @selected(old('from_warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
      <div class="field"><label for="to_warehouse_id">Gudang tujuan</label>
        <select id="to_warehouse_id" name="to_warehouse_id" required><option value="">— Pilih —</option>@foreach ($allWarehouses as $w)<option value="{{ $w->id }}" @selected(old('to_warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select>@error('to_warehouse_id')<div class="err">{{ $message }}</div>@enderror</div>
      <div class="field"><label for="transfer_date">Tanggal</label><input id="transfer_date" type="date" name="transfer_date" value="{{ old('transfer_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
      <div class="field"><label for="notes">Catatan</label><input id="notes" type="text" name="notes" value="{{ old('notes') }}" maxlength="500"></div>
    </div>
    <h3><svg class="ic"><use href="#i-package"/></svg> Barang yang Ditransfer</h3>
    <div data-rows-box></div>
    @error('items')<div class="err">{{ $message }}</div>@enderror
    <button type="button" class="btn sec sm" data-add-row><svg class="ic"><use href="#i-plus"/></svg> Tambah baris</button>
    <template id="row-tpl">
      <div class="item-row no-loc">
        <div><select name="items[__i__][item_id]" data-item required><option value="">— Pilih barang —</option>@foreach ($items as $it)<option value="{{ $it->id }}">{{ $it->code }} — {{ $it->name }} ({{ $it->unit?->symbol }})</option>@endforeach</select><div class="hint"></div></div>
        <div><input type="number" name="items[__i__][quantity]" min="1" max="1000000" placeholder="Jumlah" required></div>
        <button type="button" class="btn sm danger" data-remove aria-label="Hapus baris"><svg class="ic"><use href="#i-x"/></svg></button>
      </div>
    </template>
    <div class="flex" style="margin-top:20px"><button class="btn"><svg class="ic"><use href="#i-shuffle"/></svg> Ajukan Transfer</button><a class="btn sec" href="{{ route('transfers.index') }}">Batal</a></div>
  </form>
</div>
@endsection

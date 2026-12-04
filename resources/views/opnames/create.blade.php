@extends('layouts.app')
@section('title', 'Mulai Stock Opname')
@section('content')
<div style="max-width:600px"><x-card>
  <p class="muted small" style="margin-bottom:16px">Sistem membuat daftar seluruh barang aktif beserta stok sistem saat ini. Hasil hitung fisik tidak mengubah stok sebelum disetujui Kepala Gudang.</p>
  <form method="POST" action="{{ route('opnames.store') }}">@csrf
    <div class="field"><label for="warehouse_id">Gudang</label><select id="warehouse_id" name="warehouse_id">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
    <div class="field"><label for="notes">Catatan</label><input id="notes" type="text" name="notes" maxlength="500"></div>
    <div class="flex"><button class="btn"><svg class="ic"><use href="#i-clip"/></svg> Mulai</button><a class="btn sec" href="{{ route('opnames.index') }}">Batal</a></div>
  </form>
</x-card></div>
@endsection

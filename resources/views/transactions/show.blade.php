@extends('layouts.app')
@section('title', $rec->code)
@section('content')
<div class="grid g-main">
  <div class="card glow reveal">
    <div class="flex between"><h3 style="margin:0">{{ $kind === 'in' ? 'Barang Masuk' : 'Barang Keluar' }}</h3><x-status :status="$rec->status" /></div>
    <dl class="kv mt">
      <dt>No. Transaksi</dt><dd><b>{{ $rec->code }}</b></dd><dt>Tanggal</dt><dd>{{ $rec->transaction_date->format('d M Y') }}</dd><dt>Gudang</dt><dd>{{ $rec->warehouse->name }}</dd>
      @if ($kind === 'in')<dt>Supplier</dt><dd>{{ $rec->supplier?->name ?? '—' }}</dd>@else<dt>Tujuan</dt><dd>{{ $rec->destination }}</dd>@endif
      <dt>Petugas</dt><dd>{{ $rec->creator->name }}</dd><dt>Catatan</dt><dd>{{ $rec->notes ?? '—' }}</dd>
      @if ($rec->status === 'dibatalkan')<dt>Dibatalkan</dt><dd class="err">{{ $rec->canceller?->name }} · {{ $rec->cancelled_at?->format('d M Y H:i') }} — {{ $rec->cancel_reason }}</dd>@endif
    </dl>
    <div class="table-wrap mt"><table><thead><tr><th>Kode</th><th>Barang</th>@if($kind==='in')<th>Lokasi</th>@endif<th class="num-c">Jumlah</th></tr></thead><tbody>
      @foreach ($rec->details as $d)<tr><td>{{ $d->item->code }}</td><td>{{ $d->item->name }}</td>@if($kind==='in')<td>{{ $d->location?->code ?? '—' }}</td>@endif<td class="num-c"><b>{{ number_format($d->quantity) }}</b> {{ $d->item->unit?->symbol }}</td></tr>@endforeach
    </tbody></table></div>
    <div class="flex mt no-print"><a class="btn sec" href="{{ route($slug.'.index') }}">← Kembali</a><button class="btn sec" data-print type="button"><svg class="ic"><use href="#i-printer"/></svg> Cetak</button></div>
  </div>
  @can('cancel', $rec)
    <div class="card glow reveal" style="--i:1;align-self:start">
      <h3><svg class="ic" style="color:var(--danger)"><use href="#i-alert"/></svg> Pembatalan</h3>
      <p class="muted small" style="margin-bottom:12px">Transaksi tidak dihapus; pembatalan akan mengoreksi stok dan tercatat di riwayat.</p>
      <form method="POST" action="{{ route($slug.'.cancel', $rec->id) }}" data-confirm="Batalkan transaksi ini dan koreksi stok?">@csrf
        <div class="field"><label for="reason">Alasan pembatalan</label><textarea id="reason" name="reason" required minlength="5" maxlength="300"></textarea></div>
        <button class="btn danger">Batalkan Transaksi</button></form>
    </div>
  @endcan
</div>
@endsection

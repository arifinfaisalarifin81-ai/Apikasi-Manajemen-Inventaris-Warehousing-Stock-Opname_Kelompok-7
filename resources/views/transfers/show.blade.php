@extends('layouts.app')
@section('title', $t->code)
@section('content')
@php
  $st = $t->status; $bad = in_array($st, ['ditolak','dibatalkan']);
  $steps = [['Diajukan','diajukan'],['Disetujui & Dikirim','dalam_perjalanan'],['Diterima','diterima']];
  $rank = ['diajukan'=>1,'dalam_perjalanan'=>2,'diterima'=>3,'ditolak'=>1,'dibatalkan'=>1][$st];
@endphp
<div class="card glow reveal">
  <div class="flex between wrap"><h3 style="margin:0"><svg class="ic"><use href="#i-shuffle"/></svg> {{ $t->fromWarehouse->name }} → {{ $t->toWarehouse->name }}</h3>
    <div><x-status :status="$st" /> @if($t->has_discrepancy)<span class="badge b-danger">Ada selisih</span>@endif</div></div>
  <div class="steps mt">
    @foreach ($steps as $i => [$label, $key])
      <div class="step {{ $rank > $i + 1 || ($st === 'diterima') ? 'done' : ($rank === $i + 1 && ! $bad ? 'now done' : ($rank === $i + 1 && $bad ? 'bad' : '')) }}"><div class="dot">{{ $i + 1 }}</div>{{ $label }}</div>
    @endforeach
  </div>
  @if ($st === 'dalam_perjalanan')<div class="truck-line"><svg class="ic"><use href="#i-truck"/></svg></div>@endif
  <dl class="kv">
    <dt>No. Transfer</dt><dd><b>{{ $t->code }}</b></dd><dt>Tanggal</dt><dd>{{ $t->transfer_date->format('d M Y') }}</dd>
    <dt>Diajukan oleh</dt><dd>{{ $t->creator->name }} · {{ $t->created_at->format('d M Y H:i') }}</dd>
    <dt>Catatan</dt><dd>{{ $t->notes ?? '—' }}</dd>
    @if ($t->approver)<dt>Pemeriksa</dt><dd>{{ $t->approver->name }} · {{ $t->approved_at?->format('d M Y H:i') }} @if($t->approval_notes)<div class="muted small">“{{ $t->approval_notes }}”</div>@endif</dd>@endif
    @if ($t->receiver)<dt>Penerima</dt><dd>{{ $t->receiver->name }} · {{ $t->received_at?->format('d M Y H:i') }} @if($t->receive_notes)<div class="muted small">“{{ $t->receive_notes }}”</div>@endif</dd>@endif
    @if ($st === 'dibatalkan')<dt>Dibatalkan</dt><dd class="err">{{ $t->canceller?->name }} — {{ $t->cancel_reason }}</dd>@endif
  </dl>
</div>

<div class="card glow reveal mt">
  @if ($canReceive)
  <form method="POST" action="{{ route('transfers.receive', $t->id) }}">@csrf
  @endif
  <h3><svg class="ic"><use href="#i-package"/></svg> Rincian Barang</h3>
  <div class="table-wrap"><table><thead><tr><th>Kode</th><th>Barang</th><th class="num-c">Dikirim</th><th class="num-c">Diterima</th><th class="num-c">Selisih</th></tr></thead><tbody>
    @foreach ($t->details as $d)
      <tr><td>{{ $d->item->code }}</td><td>{{ $d->item->name }}</td><td class="num-c">{{ $d->quantity_sent }} {{ $d->item->unit?->symbol }}</td>
        <td class="num-c">@if ($canReceive)<input type="number" name="received[{{ $d->id }}]" value="{{ old('received.'.$d->id, $d->quantity_sent) }}" min="0" max="{{ $d->quantity_sent }}" style="width:100px" required>@else {{ $d->quantity_received ?? '—' }} @endif</td>
        <td class="num-c">@if (! is_null($d->quantity_received))<span class="badge {{ $d->quantity_sent - $d->quantity_received ? 'b-danger' : 'b-ok' }}">{{ $d->quantity_sent - $d->quantity_received }}</span>@else — @endif</td></tr>
    @endforeach
  </tbody></table></div>
  @if ($canReceive)
    <div class="field mt"><label for="receive_notes">Catatan penerimaan (wajib jika ada selisih)</label><textarea id="receive_notes" name="receive_notes" maxlength="500">{{ old('receive_notes') }}</textarea></div>
    <button class="btn ok"><svg class="ic"><use href="#i-check"/></svg> Konfirmasi Penerimaan</button></form>
  @endif
</div>

@if ($canApprove)
<div class="card glow reveal mt"><h3><svg class="ic"><use href="#i-shield"/></svg> Keputusan Kepala Gudang</h3>
  <div class="grid g2">
    <form method="POST" action="{{ route('transfers.approve', $t->id) }}" data-confirm="Setujui transfer? Stok gudang asal akan langsung dikurangi.">@csrf
      <div class="field"><label>Catatan (opsional)</label><input type="text" name="notes" maxlength="500"></div><button class="btn ok"><svg class="ic"><use href="#i-check"/></svg> Setujui & Kirim</button></form>
    <form method="POST" action="{{ route('transfers.reject', $t->id) }}" data-confirm="Tolak transfer ini?">@csrf
      <div class="field"><label>Alasan penolakan</label><input type="text" name="notes" required minlength="5" maxlength="500"></div><button class="btn danger"><svg class="ic"><use href="#i-x"/></svg> Tolak</button></form>
  </div></div>
@endif

@if ($canCancel)
<div class="card glow reveal mt"><h3>Pembatalan</h3>
  <form method="POST" action="{{ route('transfers.cancel', $t->id) }}" data-confirm="Batalkan transfer ini?" class="flex wrap">@csrf
    <input type="text" name="reason" placeholder="Alasan pembatalan" required minlength="5" maxlength="300" style="flex:1;min-width:220px"><button class="btn danger">Batalkan Transfer</button></form>
  @if ($st === 'dalam_perjalanan')<div class="hint">Stok akan dikembalikan ke gudang asal.</div>@endif
</div>
@endif

<div class="card glow reveal mt"><h3><svg class="ic"><use href="#i-activity"/></svg> Jejak Pergerakan Stok (Pelaporan)</h3>
  <div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Gudang</th><th>Barang</th><th>Jenis</th><th class="num-c">Perubahan</th><th class="num-c">Saldo</th></tr></thead><tbody>
    @forelse ($movements as $m)<tr><td class="muted">{{ $m->created_at->format('d M H:i') }}</td><td>{{ $m->warehouse->name }}</td><td>{{ $m->item->name }}</td><td><span class="badge b-info">{{ strtoupper(str_replace('_',' ',$m->type)) }}</span></td><td class="num-c">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td><td class="num-c">{{ $m->balance_after }}</td></tr>
    @empty <tr><td colspan="6" class="empty">Belum ada pergerakan stok (menunggu persetujuan).</td></tr> @endforelse
  </tbody></table></div>
</div>
<div class="mt"><a class="btn sec" href="{{ route('transfers.index') }}">← Kembali</a></div>
@endsection

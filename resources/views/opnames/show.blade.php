@extends('layouts.app')
@section('title', $op->code)
@section('content')
<div class="card glow reveal">
  <div class="flex between wrap"><h3 style="margin:0"><svg class="ic"><use href="#i-clip"/></svg> {{ $op->warehouse->name }}</h3><x-status :status="$op->status" /></div>
  <dl class="kv mt"><dt>No. Opname</dt><dd><b>{{ $op->code }}</b></dd><dt>Tanggal</dt><dd>{{ $op->opname_date->format('d M Y') }}</dd><dt>Staff</dt><dd>{{ $op->creator->name }}</dd>
    @if ($op->reviewer)<dt>Pemeriksa</dt><dd>{{ $op->reviewer->name }} · {{ $op->reviewed_at?->format('d M Y H:i') }}@if($op->review_notes)<div class="muted small">“{{ $op->review_notes }}”</div>@endif</dd>@endif</dl>
</div>

<div class="card glow reveal mt">
  @if ($canEdit)<form method="POST" action="{{ route('opnames.update', $op) }}">@csrf @method('PUT')@endif
  <div class="table-wrap"><table>
    <thead><tr><th>Kode</th><th>Barang</th><th class="num-c">Stok Sistem</th><th class="num-c">Fisik</th><th class="num-c">Selisih</th><th>Catatan</th></tr></thead>
    <tbody>
    @foreach ($op->details as $d)
      <tr><td>{{ $d->item->code }}</td><td>{{ $d->item->name }}</td><td class="num-c">{{ $d->system_qty }}</td>
        <td class="num-c">@if ($canEdit)<input type="number" name="rows[{{ $d->id }}][physical]" value="{{ old('rows.'.$d->id.'.physical', $d->physical_qty) }}" min="0" style="width:100px">@else {{ $d->physical_qty ?? '—' }} @endif</td>
        <td class="num-c">@if (! is_null($d->physical_qty))<span class="badge {{ $d->difference == 0 ? 'b-ok' : ($d->difference > 0 ? 'b-info' : 'b-danger') }}">{{ $d->difference > 0 ? '+' : '' }}{{ $d->difference }}</span>@else — @endif</td>
        <td>@if ($canEdit)<input type="text" name="rows[{{ $d->id }}][note]" value="{{ old('rows.'.$d->id.'.note', $d->note) }}" maxlength="300">@else {{ $d->note ?? '' }} @endif</td></tr>
    @endforeach
    </tbody></table></div>
  @if ($canEdit)
    <div class="flex mt"><button class="btn sec" name="action" value="save">Simpan Draft</button><button class="btn ok" name="action" value="submit" data-confirm-click="Kirim hasil opname ke Kepala Gudang?"><svg class="ic"><use href="#i-check"/></svg> Kirim ke Kepala Gudang</button></div></form>
  @endif
</div>

@if ($canReview)
<div class="card glow reveal mt"><h3><svg class="ic"><use href="#i-shield"/></svg> Keputusan Kepala Gudang</h3>
  <p class="muted small" style="margin-bottom:12px">Jika disetujui, selisih dijadikan penyesuaian stok dan tercatat di riwayat pergerakan.</p>
  <form method="POST" action="{{ route('opnames.review', $op->id) }}">@csrf
    <div class="field"><label for="review_notes">Catatan (wajib jika menolak)</label><input id="review_notes" type="text" name="review_notes" maxlength="500"></div>
    <div class="flex"><button class="btn ok" name="decision" value="approve" data-confirm-click="Setujui dan sesuaikan stok?"><svg class="ic"><use href="#i-check"/></svg> Setujui</button>
      <button class="btn danger" name="decision" value="reject"><svg class="ic"><use href="#i-x"/></svg> Tolak</button></div></form>
</div>
@endif
<div class="mt"><a class="btn sec" href="{{ route('opnames.index') }}">← Kembali</a></div>
@endsection

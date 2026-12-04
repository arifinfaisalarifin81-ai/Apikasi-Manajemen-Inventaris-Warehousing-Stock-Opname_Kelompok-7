@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div class="grid g3">
  @foreach ($types as $key => $label)
    <a href="{{ route('reports.show', $key) }}" class="card glow lift tilt reveal" style="--i:{{ $loop->index }}">
      <div class="stat"><div class="ico"><svg class="ic"><use href="#i-chart"/></svg></div><div><div class="lbl">Laporan</div><b>{{ $label }}</b></div></div>
    </a>
  @endforeach
</div>
@endsection

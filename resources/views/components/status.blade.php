@props(['status'])
@php
  $map = ['selesai'=>'b-ok','disetujui'=>'b-ok','diterima'=>'b-ok','aman'=>'b-ok','dibatalkan'=>'b-danger','ditolak'=>'b-danger','draft'=>'','diajukan'=>'b-warn','dalam_perjalanan'=>'b-cyan'];
@endphp
<span class="badge {{ $map[$status] ?? '' }}">{{ ucfirst(str_replace('_', ' ', $status)) }}</span>

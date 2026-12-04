@props(['label', 'value', 'icon' => 'package', 'tone' => '', 'delay' => 0])
<div class="card lift tilt reveal stat {{ $tone }}" style="--i:{{ $delay }}">
  <div class="ico"><svg class="ic"><use href="#i-{{ $icon }}"/></svg></div>
  <div><div class="num" data-count="{{ preg_replace('/\D/', '', (string) $value) }}">0</div><div class="lbl">{{ $label }}</div></div>
</div>

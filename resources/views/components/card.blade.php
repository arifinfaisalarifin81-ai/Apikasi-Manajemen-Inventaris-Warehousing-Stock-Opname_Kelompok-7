@props(['title' => null, 'icon' => null, 'delay' => 0])
<div {{ $attributes->merge(['class' => 'card glow reveal']) }} style="--i:{{ $delay }}">
  @if ($title)<h3>@if ($icon)<svg class="ic"><use href="#i-{{ $icon }}"/></svg> @endif{{ $title }}</h3>@endif
  {{ $slot }}
  @isset($footer)<div class="mt">{{ $footer }}</div>@endisset
</div>

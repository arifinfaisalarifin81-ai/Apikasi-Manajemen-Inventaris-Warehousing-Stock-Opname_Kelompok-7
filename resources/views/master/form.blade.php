@extends('layouts.app')
@section('title', ($record ? 'Ubah ' : 'Tambah ').$c['title'])
@section('content')
<div class="card glow reveal" style="max-width:720px">
  <form method="POST" action="{{ $record ? route('master.update', [$resource, $record->id]) : route('master.store', $resource) }}" autocomplete="off">
    @csrf @if ($record) @method('PUT') @endif
    @foreach ($c['fields'] as $f)
      @php $n = $f['name']; $val = old($n, $record?->{$n} ?? ($f['type'] === 'checkbox' ? true : null)); @endphp
      <div class="field">
        @if ($f['type'] === 'checkbox')
          <label class="check"><input type="checkbox" name="{{ $n }}" value="1" @checked($record ? $record->{$n} : (old($n, true))) > {{ $f['label'] }}</label>
        @else
          <label for="{{ $n }}">{{ $f['label'] }}</label>
          @if ($f['type'] === 'textarea')
            <textarea id="{{ $n }}" name="{{ $n }}" maxlength="500">{{ $val }}</textarea>
          @elseif ($f['type'] === 'select')
            <select id="{{ $n }}" name="{{ $n }}">
              @if ($f['nullable'] ?? false)<option value="">— Tidak ada —</option>@else<option value="">— Pilih —</option>@endif
              @foreach ($options[$n] as $id => $label)<option value="{{ $id }}" @selected((string) $val === (string) $id)>{{ $label }}</option>@endforeach
            </select>
          @elseif ($f['type'] === 'password')
            <input id="{{ $n }}" type="password" name="{{ $n }}" autocomplete="new-password" placeholder="{{ $record ? 'Kosongkan jika tidak diganti' : '' }}">
            <div class="hint">Min. 8 karakter, huruf besar & kecil, dan angka.</div>
            <label for="{{ $n }}_confirmation" style="margin-top:10px">Konfirmasi password</label>
            <input id="{{ $n }}_confirmation" type="password" name="{{ $n }}_confirmation" autocomplete="new-password">
          @else
            <input id="{{ $n }}" type="{{ $f['type'] }}" name="{{ $n }}" value="{{ $val }}" @if($f['type']==='number') min="0" @endif>
          @endif
        @endif
        @error($n)<div class="err">{{ $message }}</div>@enderror
      </div>
    @endforeach
    <div class="flex"><button class="btn ok"><svg class="ic"><use href="#i-check"/></svg> Simpan</button><a class="btn sec" href="{{ route('master.index', $resource) }}">Batal</a></div>
  </form>
</div>
@endsection

{{-- Root template Inertia (Modul 7): pengganti layout Blade untuk halaman SPA --}}
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title inertia>{{ config('app.name') }}</title>
  <script src="{{ asset('js/theme-init.js') }}"></script>
  @vite(['resources/js/app.js'])
  @inertiaHead
</head>
<body>
  @include('partials.icons')
  <div class="bg-orbs"><div class="bg-grid"></div><i></i><i></i><i></i></div>
  @inertia
</body>
</html>

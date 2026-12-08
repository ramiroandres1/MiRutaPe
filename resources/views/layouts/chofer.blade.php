<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head', ['titulo' => $titulo ?? 'Chofer'])
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
</head>
<body>
<div class="movil" data-rol="chofer">
    @include('partials.demo-banda')
    @yield('contenido')
</div>
@stack('scripts')
</body>
</html>

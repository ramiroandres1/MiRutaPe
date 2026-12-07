<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head', ['titulo' => $titulo ?? null])
    @stack('head')
</head>
<body>
<div class="movil" data-rol="pasajero" data-estado-url="{{ route('pasajero.estado') }}" data-ocupacion-url="{{ route('pasajero.ocupacion') }}">
    @if (config('app.demo'))
        <div class="demo-banda">MODO DEMOSTRACIÓN · los pagos y el GPS son simulados</div>
    @endif
    <main class="movil-contenido">
        @yield('contenido')
    </main>

    @php $actual = $pestana ?? ''; @endphp
    <nav class="nav-inferior">
        <a href="{{ route('pasajero.inicio') }}" class="{{ $actual === 'inicio' ? 'activo' : '' }}"><x-icono n="inicio"/>Inicio</a>
        <a href="{{ route('pasajero.rutas') }}" class="{{ $actual === 'rutas' ? 'activo' : '' }}"><x-icono n="pin"/>Rutas</a>
        <a href="{{ route('pasajero.pagar') }}" class="nav-pagar {{ $actual === 'pagar' ? 'activo' : '' }}"><span class="burbuja"><x-icono n="qr"/></span>Pagar</a>
        <a href="{{ route('pasajero.favoritos') }}" class="{{ $actual === 'favoritos' ? 'activo' : '' }}"><x-icono n="corazon"/>Favoritos</a>
        <a href="{{ route('pasajero.mas') }}" class="{{ $actual === 'mas' ? 'activo' : '' }}"><x-icono n="menu"/>Más</a>
    </nav>

    {{-- Pregunta de ocupación: aparece en cualquier pantalla apenas el chofer valida el QR --}}
    <div class="velo oculto" id="modal-ocupacion">
        <div class="modal">
            <div class="fila">
                <div class="check-grande"><x-icono n="check"/></div>
                <div>
                    <div class="etiqueta etiqueta-verde"><span class="punto"></span> PAGADO · <span data-hora></span></div>
                    <h2 style="font-size:21px;font-weight:800;margin-top:4px">Pasaje pagado</h2>
                    <p class="muted small">Ruta <b data-ruta></b> · Bus <span data-placa></span> · S/ <span data-monto></span></p>
                </div>
            </div>
            <div class="separador"></div>
            <h3 style="font-size:17px;font-weight:800">¿Qué tan lleno va el bus?</h3>
            <p class="muted small">Tu respuesta ayuda a los que esperan en los próximos paraderos.</p>
            <div class="niveles">
                @foreach (\App\Models\ReporteOcupacion::NIVELES as $nivel => $nombre)
                    <button class="nivel" type="button" data-nivel="{{ $nivel }}">
                        <span class="barras-ocup" style="color: {{ ['', '#16A34A', '#65A30D', '#D97706', '#EA580C', '#DC2626'][$nivel] }}">
                            @for ($i = 1; $i <= 5; $i++)<i class="{{ $i <= $nivel ? 'on' : '' }}"></i>@endfor
                        </span>
                        <span class="crece fuerte">{{ $nombre }}</span>
                        <x-icono n="flecha-der" class="ico ico-sm muted"/>
                    </button>
                @endforeach
            </div>
            <button class="boton boton-suave boton-bloque" type="button" data-omitir style="margin-top:12px">Ahora no</button>
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>

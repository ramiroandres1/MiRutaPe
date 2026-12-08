<!DOCTYPE html>
<html lang="es">
<head>
    @include('partials.head', ['titulo' => $titulo ?? 'Panel'])
</head>
<body>
@php $admin = auth()->user()->rol === 'admin'; $s = $seccion ?? ''; @endphp
<div class="panel">
    <aside class="lateral">
        <div class="marca"><span class="marca-logo"></span> Mi Ruta <b>Pe.</b></div>
        <a href="{{ route('panel.inicio') }}" class="{{ $s === 'inicio' ? 'activo' : '' }}"><x-icono n="grafico"/> Resumen</a>
        <a href="{{ route('panel.flota') }}" class="{{ $s === 'flota' ? 'activo' : '' }}"><x-icono n="bus"/> {{ $admin ? 'Flota' : 'Mis vehículos' }}</a>
        @if ($admin)
            <a href="{{ route('panel.choferes') }}" class="{{ $s === 'choferes' ? 'activo' : '' }}"><x-icono n="volante"/> Choferes</a>
            <a href="{{ route('panel.rutas') }}" class="{{ $s === 'rutas' ? 'activo' : '' }}"><x-icono n="ruta"/> Rutas y paraderos</a>
        @endif
        <a href="{{ route('panel.pagos') }}" class="{{ $s === 'pagos' ? 'activo' : '' }}"><x-icono n="dinero"/> {{ $admin ? 'Pagos y recargas' : 'Pasajes cobrados' }}</a>
        <div class="pie">
            <div class="usuario"><b>{{ auth()->user()->name }}</b>{{ $admin ? 'Administrador' : 'Dueño de vehículos' }}</div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="enlace"><x-icono n="salir"/> Cerrar sesión</button>
            </form>
        </div>
    </aside>
    <main class="principal">
        @if (config('app.demo'))
            <div class="alerta alerta-info" style="margin-bottom:16px"><x-icono n="info" class="ico ico-sm"/> <span style="flex:1">Modo demostración: los pagos y el GPS de los buses son simulados.</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="enlace fuerte" style="white-space:nowrap">Cambiar de usuario</button>
                </form>
            </div>
        @endif
        @include('partials.alertas')
        @yield('contenido')
    </main>
</div>
@stack('scripts')
</body>
</html>

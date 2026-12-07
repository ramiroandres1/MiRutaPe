@extends('layouts.chofer', ['titulo' => 'Iniciar ruta'])

@section('contenido')
<header class="cabecera">
    <div class="marca"><span class="marca-logo"></span> Mi Ruta <b>Pe.</b></div>
    <form method="POST" action="{{ route('logout') }}">@csrf<button class="boton-redondo" aria-label="Salir"><x-icono n="salir"/></button></form>
</header>
<div class="pad">
    @include('partials.alertas')
    <p class="muted">Hola,</p>
    <h1 class="titulo-pagina">{{ auth()->user()->name }}</h1>

    @if (! $vehiculo || ! $vehiculo->ruta)
        <div class="alerta alerta-error" style="margin-top:16px"><x-icono n="info" class="ico ico-sm"/> No tienes un vehículo con ruta asignada. Pide al administrador que te asigne uno.</div>
    @else
        <div class="tarjeta" style="margin-top:16px">
            <div class="fila">
                <div class="codigo-ruta oscuro" style="width:52px;height:52px;font-size:17px">{{ $vehiculo->ruta->linea->codigo }}</div>
                <div class="crece"><div class="fuerte">{{ $vehiculo->ruta->nombre }}</div><div class="muted small">{{ $vehiculo->ruta->origen }} → {{ $vehiculo->ruta->destino }}</div></div>
            </div>
            <div class="separador"></div>
            <div class="grilla-2 small">
                <div><div class="dato-label">Vehículo</div><b>{{ $vehiculo->placa }}</b><div class="xs muted">{{ $vehiculo->modelo }}</div></div>
                <div><div class="dato-label">Capacidad</div><b>{{ $vehiculo->capacidad }} pasajeros</b></div>
                <div><div class="dato-label">Recorrido</div><b>{{ $vehiculo->ruta->paraderos->count() }} paraderos · {{ number_format($vehiculo->ruta->longitud_m / 1000, 1) }} km</b></div>
                <div><div class="dato-label">Horario</div>
                    @php $h = $vehiculo->ruta->horarios->first(); @endphp
                    <b>{{ $h ? substr($h->hora_inicio, 0, 5).'–'.substr($h->hora_fin, 0, 5) : '—' }}</b><div class="xs muted">cada {{ $h->frecuencia_min ?? 8 }} min</div></div>
            </div>
        </div>
        <div class="grilla-2" style="margin-top:12px">
            <div class="mosaico"><div class="dato-label">Viajes hoy</div><div class="dato-valor">{{ $resumen['viajes'] }}</div></div>
            <div class="mosaico"><div class="dato-label">Pasajeros hoy</div><div class="dato-valor">{{ $resumen['pasajeros'] }}</div></div>
        </div>
        <form method="POST" action="{{ route('chofer.iniciar') }}" style="margin-top:20px">@csrf
            <button class="boton boton-verde boton-bloque boton-grande"><x-icono n="navegar"/> Iniciar ruta</button>
        </form>
        <p class="xs muted" style="text-align:center;margin-top:10px">Al iniciar, la app envía tu ubicación cada 5 segundos (en la demo, el recorrido es simulado).</p>
    @endif
</div>
@endsection

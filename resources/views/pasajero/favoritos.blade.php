@extends('layouts.movil', ['pestana' => 'favoritos', 'titulo' => 'Favoritos'])

@section('contenido')
<div class="pad">
    <h1 class="titulo-pagina">Favoritos</h1>
    <p class="subtitulo">Tus rutas guardadas, para llegar más rápido.</p>
    <div style="margin-top:16px">
        @include('partials.alertas')
        @forelse ($rutas as $r)
            <a href="{{ route('pasajero.inicio', ['ruta' => $r->id]) }}" class="tarjeta entre" style="display:flex">
                <div class="fila">
                    <div class="codigo-ruta {{ $r->color === '#2563EB' ? 'azul' : '' }}">{{ $r->linea->codigo }}</div>
                    <div><div class="fuerte">{{ $r->nombre }}</div><div class="muted small">{{ $r->origen }} → {{ $r->destino }} · {{ $r->viajes_en_curso_count }} buses en ruta</div></div>
                </div>
                <x-icono n="corazon-lleno" class="ico" style="color:var(--naranja)"/>
            </a>
        @empty
            <div class="tarjeta" style="text-align:center;padding:28px 16px">
                <x-icono n="corazon" class="ico ico-lg muted"/>
                <p class="fuerte" style="margin-top:8px">Aún no tienes favoritos</p>
                <p class="muted small">Toca el corazón en una ruta para guardarla.</p>
                <a href="{{ route('pasajero.rutas') }}" class="boton boton-oscuro" style="margin-top:14px">Ver rutas</a>
            </div>
        @endforelse
    </div>
</div>
@endsection

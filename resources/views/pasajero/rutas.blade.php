@extends('layouts.movil', ['pestana' => 'rutas', 'titulo' => 'Rutas'])

@section('contenido')
<div class="pad">
    <h1 class="titulo-pagina">Rutas</h1>
    <p class="subtitulo">Elige una ruta para ver sus paraderos y dónde vienen los buses.</p>
    <div style="margin-top:16px">
        @include('partials.alertas')
        @foreach ($rutas as $r)
            <div class="tarjeta">
                <a href="{{ route('pasajero.ruta', $r) }}" class="entre">
                    <div class="fila crece">
                        <div class="codigo-ruta {{ $r->color === '#2563EB' ? 'azul' : '' }}">{{ $r->linea->codigo }}</div>
                        <div class="crece">
                            <div class="fuerte">{{ $r->nombre }}</div>
                            <div class="muted small">{{ $r->origen }} → {{ $r->destino }}</div>
                        </div>
                    </div>
                    <x-icono n="flecha-der" class="ico muted"/>
                </a>
                <div class="separador"></div>
                <div class="entre small">
                    <span class="etiqueta {{ $r->viajes_en_curso_count ? 'etiqueta-verde' : 'etiqueta-gris' }}"><span class="punto"></span> {{ $r->viajes_en_curso_count }} {{ $r->viajes_en_curso_count === 1 ? 'bus' : 'buses' }} en ruta</span>
                    <span class="muted">{{ $r->paraderos_count }} paraderos · {{ $r->duracion_estimada }} min</span>
                    <span class="fuerte">S/ {{ number_format($r->tarifa, 2) }}</span>
                    <form method="POST" action="{{ route('pasajero.favorito', $r) }}">@csrf
                        <button class="boton-redondo" style="width:34px;height:34px;color:var(--naranja-osc)" aria-label="Favorito">
                            <x-icono :n="$favoritos->contains($r->id) ? 'corazon-lleno' : 'corazon'" class="ico ico-sm"/>
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection

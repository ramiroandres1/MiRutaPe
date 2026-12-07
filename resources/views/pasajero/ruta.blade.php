@extends('layouts.movil', ['pestana' => 'rutas', 'titulo' => $ruta->nombre])

@section('contenido')
<div class="pad">
    <div class="entre" style="margin-bottom:12px">
        <a href="{{ route('pasajero.rutas') }}" class="boton-redondo"><x-icono n="flecha-izq"/></a>
        <div class="fila crece" style="margin-left:4px">
            <div class="codigo-ruta {{ $ruta->color === '#2563EB' ? 'azul' : '' }}">{{ $ruta->linea->codigo }}</div>
            <div><div class="fuerte">{{ $ruta->nombre }}</div><div class="muted xs">{{ $ruta->origen }} → {{ $ruta->destino }} · S/ {{ number_format($ruta->tarifa, 2) }}</div></div>
        </div>
        <form method="POST" action="{{ route('pasajero.favorito', $ruta) }}">@csrf
            <button class="boton-redondo" style="color:var(--naranja-osc)" aria-label="Favorito"><x-icono :n="$favorito ? 'corazon-lleno' : 'corazon'"/></button>
        </form>
    </div>
    @include('partials.alertas')

    <div class="tarjeta entre" style="padding:12px 14px">
        <span class="fila small fuerte"><span class="punto" style="color:var(--verde-medio)" id="punto-servicio"></span> <span id="texto-servicio">Servicio operando normalmente</span></span>
        <span class="etiqueta etiqueta-verde" id="etiqueta-servicio">En camino</span>
    </div>

    <div class="grilla-2" style="margin-top:12px">
        <div class="mosaico"><div class="dato-label">Tiempo estimado</div><div class="dato-valor dato-naranja" id="t-tiempo">—</div></div>
        <div class="mosaico"><div class="dato-label">Distancia restante</div><div class="dato-valor" id="t-distancia">—</div></div>
        <div class="mosaico"><div class="dato-label">Velocidad actual</div><div class="dato-valor" id="t-velocidad">—</div></div>
        <div class="mosaico"><div class="dato-label">Ocupación bus</div><div class="dato-valor" id="t-ocupacion">—</div><div class="xs muted" id="t-votos"></div></div>
    </div>

    <div class="tarjeta" style="margin-top:12px;padding:8px">
        <div id="mapa" class="mapa" style="height:150px;border-radius:10px"></div>
        <div class="entre small" style="padding:8px 6px 2px">
            <span class="fuerte">Ubicación: <span id="t-ubicacion">—</span></span>
            <span class="fuerte dato-naranja" id="t-a">—</span>
        </div>
    </div>

    <div class="seccion-titulo">
        <span>Paraderos de la ruta</span>
        <a href="{{ route('pasajero.inicio', ['ruta' => $ruta->id, 'paradero' => $paradero->id]) }}">Ver mapa</a>
    </div>
    <p class="xs muted" style="margin:-4px 0 12px">Toca un paradero para elegirlo como el tuyo. Tu paradero: <b>{{ $paradero->nombre }}</b></p>
    <ul class="linea-tiempo" id="paraderos">
        @foreach ($ruta->paraderos as $p)
            <li data-id="{{ $p->id }}" class="{{ $p->id === $paradero->id ? 'mio' : '' }}">
                <span class="nodo"></span>
                <a href="?paradero={{ $p->id }}">
                    <div class="nombre {{ $p->id === $paradero->id ? 'fuerte' : '' }}">{{ $p->nombre }} @if($p->id === $paradero->id)<span class="etiqueta etiqueta-gris" style="margin-left:4px">Tu paradero</span>@endif</div>
                    <div class="xs muted">{{ $p->calles }}</div>
                    <div class="etiqueta etiqueta-verde oculto" data-bus style="margin-top:4px">Bus en camino</div>
                </a>
                <span class="hora" data-hora>—</span>
            </li>
        @endforeach
    </ul>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ruta = {{ Js::from(['recorrido' => $ruta->recorrido, 'color' => $ruta->color]) }};
    const nombres = @json($ruta->paraderos->pluck('nombre', 'id'));
    const url = {{ Js::from(route('api.buses', ['ruta' => $ruta->id, 'paradero' => $paradero->id])) }};
    const mapa = MRP.mapa('mapa');
    mapa.dragging.disable(); mapa.scrollWheelZoom.disable();
    const linea = MRP.dibujarRuta(mapa, ruta.recorrido, ruta.color);
    mapa.fitBounds(linea.getBounds());
    let marcador = null;

    async function actualizar() {
        const d = await MRP.json(url);
        const m = d.mejor;
        const $ = (id) => document.getElementById(id);
        if (!d.buses.length) {
            $('texto-servicio').textContent = 'Sin buses en ruta ahora';
            $('punto-servicio').style.color = '#94A3B8';
            $('etiqueta-servicio').className = 'etiqueta etiqueta-gris';
            $('etiqueta-servicio').textContent = 'Sin servicio';
        }
        if (m) {
            $('t-tiempo').textContent = m.destino.minutos <= 1 ? 'Llegando' : `${m.destino.minutos} min`;
            $('t-distancia').textContent = MRP.km(m.destino.metros);
            $('t-velocidad').textContent = `${m.velocidad} km/h`;
            $('t-ocupacion').innerHTML = m.ocupacion ? `<span style="color:${MRP.COLORES_NIVEL[m.ocupacion.nivel]}">${m.ocupacion.etiqueta}</span> ${MRP.barras(m.ocupacion.nivel)}` : '<span class="muted" style="font-size:15px">Sin reportes</span>';
            $('t-votos').textContent = m.ocupacion ? `según ${m.ocupacion.votos} pasajero${m.ocupacion.votos > 1 ? 's' : ''}` : 'aún nadie reportó';
            $('t-ubicacion').textContent = m.siguiente ? 'yendo a ' + m.siguiente.nombre : '—';
            $('t-a').textContent = 'A ' + MRP.km(m.destino.metros);
            if (!marcador) marcador = L.marker([m.lat, m.lng], { icon: MRP.iconoBus(m.placa) }).addTo(mapa);
            else MRP.mover(marcador, [m.lat, m.lng]);
        }
        // Horas estimadas en cada paradero y el paradero al que se acerca el bus más cercano
        const llegadas = Object.fromEntries(d.llegadas.map((l) => [l.id, l]));
        const siguiente = m && m.siguiente ? m.siguiente.id : null;
        document.querySelectorAll('#paraderos li').forEach((li) => {
            const l = llegadas[li.dataset.id];
            li.querySelector('[data-hora]').textContent = l && l.hora ? l.hora : '—';
            const esBus = +li.dataset.id === siguiente;
            li.classList.toggle('bus', esBus);
            li.querySelector('[data-bus]').classList.toggle('oculto', !esBus);
        });
    }
    MRP.repetir(actualizar, 4000);
});
</script>
@endpush

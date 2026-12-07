@extends('layouts.movil', ['pestana' => 'inicio', 'titulo' => 'Inicio'])

@section('contenido')
<header class="cabecera">
    <div class="marca"><span class="marca-logo"></span> Mi Ruta <b>Pe.</b></div>
    <a href="{{ route('pasajero.mas') }}" class="boton-redondo" aria-label="Avisos"><x-icono n="campana"/>@if($espera)<span class="punto-aviso"></span>@endif</a>
</header>
<div style="background:#fff;padding-bottom:2px">
    <a href="{{ route('pasajero.planificar') }}" class="buscador"><x-icono n="buscar"/><span>Buscar ruta o paradero</span><x-icono n="filtros"/></a>
    <div class="fila" style="padding:0 16px 10px;gap:8px;overflow-x:auto">
        @foreach ($rutas as $r)
            <a href="{{ route('pasajero.inicio', ['ruta' => $r->id]) }}" class="chip {{ $r->id === $ruta->id ? 'activo' : '' }}">{{ $r->linea->codigo }} · {{ $r->origen }} → {{ $r->destino }}</a>
        @endforeach
    </div>
</div>

<div id="mapa" class="mapa" style="height:46dvh;min-height:300px"></div>

<div class="hoja">
    @include('partials.alertas')
    <div class="tarjeta">
        <div class="entre">
            <div class="fila">
                <div class="codigo-ruta {{ $ruta->color === '#2563EB' ? 'azul' : '' }}">{{ $ruta->linea->codigo }}</div>
                <div>
                    <div class="fuerte">{{ $ruta->nombre }}</div>
                    <div class="muted small">{{ $ruta->origen }} → {{ $ruta->destino }}</div>
                </div>
            </div>
            <span class="etiqueta etiqueta-verde" id="estado-servicio">En camino</span>
        </div>
        <div class="separador"></div>
        <div class="entre" style="align-items:flex-end">
            <div>
                <div class="dato-label">Tiempo de espera</div>
                <div class="dato-valor dato-naranja" id="llega">Calculando…</div>
            </div>
            <div style="text-align:right">
                <div class="dato-label">Distancia aprox.</div>
                <div class="dato-valor" id="distancia">—</div>
            </div>
        </div>
        <div class="fila small" style="margin-top:10px;gap:6px">
            <span class="muted">Ocupación:</span> <b id="ocupacion">—</b> <span id="ocupacion-barras"></span> <span class="muted xs" id="ocupacion-votos"></span>
        </div>

        <form method="GET" action="{{ route('pasajero.inicio') }}" style="margin-top:12px">
            <input type="hidden" name="ruta" value="{{ $ruta->id }}">
            <label class="input-icono" style="display:block">
                <x-icono n="pin" class="ico" style="color:var(--naranja)"/>
                <select class="select" name="paradero" onchange="this.form.submit()" style="background:#F8FAFC;font-weight:600">
                    @foreach ($ruta->paraderos as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $paradero->id)>Mi paradero: {{ $p->nombre }}</option>
                    @endforeach
                </select>
            </label>
        </form>

        @if ($espera && $espera->ruta_id === $ruta->id)
            <div class="alerta alerta-ok" style="margin:12px 0 0;align-items:center">
                <x-icono n="senal" class="ico"/>
                <span class="crece">El chofer sabe que esperas en <b>{{ $espera->paradero->nombre }}</b> ({{ $espera->personas }} {{ $espera->personas > 1 ? 'personas' : 'persona' }}).</span>
            </div>
            <form method="POST" action="{{ route('pasajero.cancelar-espera') }}" style="margin-top:8px">@csrf @method('DELETE')
                <button class="boton boton-suave boton-bloque">Cancelar aviso</button>
            </form>
        @else
            <form method="POST" action="{{ route('pasajero.esperar') }}" class="fila" style="margin-top:12px;gap:8px">@csrf
                <input type="hidden" name="ruta_id" value="{{ $ruta->id }}">
                <input type="hidden" name="paradero_id" value="{{ $paradero->id }}">
                <select class="select" name="personas" style="width:92px" aria-label="Personas">
                    @for ($i = 1; $i <= 4; $i++)<option value="{{ $i }}">{{ $i }} {{ $i > 1 ? 'pers.' : 'pers.' }}</option>@endfor
                </select>
                <button class="boton boton-oscuro crece"><x-icono n="senal" class="ico ico-sm"/> Estoy esperando aquí</button>
            </form>
        @endif
    </div>
    <div style="height:8px"></div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ruta = {{ Js::from(['id' => $ruta->id, 'recorrido' => $ruta->recorrido, 'color' => $ruta->color]) }};
    const paraderos = {{ Js::from($ruta->paraderos->map(fn ($p) => ['id' => $p->id, 'nombre' => $p->nombre, 'lat' => $p->lat, 'lng' => $p->lng])) }};
    const elegido = {{ $paradero->id }};
    const yo = @json(\App\Http\Controllers\Pasajero\InicioController::UBICACION_DEMO);
    const urlBuses = {{ Js::from(route('api.buses', ['ruta' => $ruta->id, 'paradero' => $paradero->id])) }};

    const mapa = MRP.mapa('mapa');
    const linea = MRP.dibujarRuta(mapa, ruta.recorrido, ruta.color);
    mapa.fitBounds(linea.getBounds(), { padding: [24, 24] });
    paraderos.forEach((p) => {
        const m = L.marker([p.lat, p.lng], { icon: MRP.iconoParadero(p.id === elegido ? 'elegido' : '') }).addTo(mapa);
        m.bindTooltip(p.nombre, { direction: 'right', offset: [8, 0], className: 'paradero-etiqueta', permanent: p.id === elegido });
        m.on('click', () => { location.href = `?ruta=${ruta.id}&paradero=${p.id}`; });
    });
    L.marker(yo, { icon: L.divIcon({ className: '', html: '<div class="yo-marcador"></div>', iconSize: [16, 16], iconAnchor: [8, 8] }) })
        .addTo(mapa).bindTooltip('Tú (ubicación de demo)');

    const marcadores = {};
    async function actualizar() {
        const d = await MRP.json(urlBuses);
        const vivos = new Set();
        d.buses.forEach((b) => {
            vivos.add(b.viaje_id);
            const esMejor = d.mejor && d.mejor.viaje_id === b.viaje_id;
            if (!marcadores[b.viaje_id]) {
                marcadores[b.viaje_id] = L.marker([b.lat, b.lng], { icon: MRP.iconoBus(b.placa, ruta.color === '#2563EB' ? 'azul' : ''), zIndexOffset: 1000 }).addTo(mapa);
            } else {
                MRP.mover(marcadores[b.viaje_id], [b.lat, b.lng]);
            }
            const o = b.ocupacion ? `${b.ocupacion.etiqueta} (${b.ocupacion.votos} reportes)` : 'Sin reportes';
            marcadores[b.viaje_id].bindPopup(`<b>Bus ${b.placa}</b><br>${b.velocidad} km/h · ${o}`);
            marcadores[b.viaje_id].setOpacity(esMejor || !d.mejor ? 1 : .75);
        });
        Object.keys(marcadores).forEach((id) => { if (!vivos.has(+id)) { mapa.removeLayer(marcadores[id]); delete marcadores[id]; } });

        const m = d.mejor;
        if (m) {
            document.getElementById('llega').textContent = m.destino.minutos <= 1 ? 'Llegando' : `Llega en ${m.destino.minutos} min`;
            document.getElementById('distancia').textContent = 'A ' + MRP.km(m.destino.metros);
            const o = m.ocupacion;
            document.getElementById('ocupacion').textContent = o ? o.etiqueta : 'Sin reportes';
            document.getElementById('ocupacion-barras').innerHTML = o ? MRP.barras(o.nivel) : '';
            document.getElementById('ocupacion-votos').textContent = o ? `· según ${o.votos} pasajero${o.votos > 1 ? 's' : ''}` : '';
        } else {
            document.getElementById('llega').textContent = 'Sin buses en camino';
            document.getElementById('estado-servicio').className = 'etiqueta etiqueta-gris';
            document.getElementById('estado-servicio').textContent = 'Sin servicio';
        }
    }
    MRP.repetir(actualizar, 4000);
});
</script>
@endpush

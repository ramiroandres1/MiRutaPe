@extends('layouts.movil', ['pestana' => 'inicio', 'titulo' => 'Planifica tu viaje'])

@section('contenido')
<div style="background:#fff;padding:16px 16px 20px">
    <div class="fila" style="margin-bottom:14px">
        <a href="{{ route('pasajero.inicio') }}" class="boton-redondo"><x-icono n="flecha-izq"/></a>
        <h1 class="titulo-pagina">Planifica tu viaje</h1>
    </div>
    <form method="GET" id="form-plan">
        <input type="hidden" name="lat" value="{{ $lat }}">
        <input type="hidden" name="lng" value="{{ $lng }}">
        <div class="fila" style="align-items:stretch">
            <div class="crece">
                <div class="input fila" style="background:#F8FAFC;margin-bottom:10px"><span class="punto" style="color:#06B6D4"></span> <span class="fuerte small" id="origen-texto">Mi ubicación</span></div>
                <label class="input-icono" style="display:block">
                    <x-icono n="pin" class="ico" style="color:var(--naranja-osc)"/>
                    <select class="select" name="destino" required style="border-color:var(--naranja);font-weight:600">
                        <option value="">¿A dónde vas?</option>
                        @foreach ($paraderos as $p)
                            <option value="{{ $p->id }}" @selected($destino && $destino->nombre === $p->nombre)>{{ $p->nombre }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div style="display:grid;place-items:center;padding-left:10px">
                <span class="boton-redondo" style="background:var(--tinta);color:#fff;border:0;width:44px;height:44px"><x-icono n="intercambiar"/></span>
            </div>
        </div>
        <label class="input-icono" style="display:block;margin-top:10px">
            <x-icono n="reloj" class="ico"/>
            <select class="select" disabled><option>Salir ahora</option></select>
        </label>
        <button class="boton boton-oscuro boton-bloque" style="margin-top:14px">Buscar rutas</button>
    </form>
</div>

<div class="pad">
    @if (! $destino)
        <div class="alerta alerta-info"><x-icono n="info" class="ico ico-sm"/> Elige a dónde vas para ver la mejor ruta, la caminata y la tarifa.</div>
    @elseif ($opciones->isEmpty())
        <div class="alerta alerta-error"><x-icono n="info" class="ico ico-sm"/> No encontramos una ruta directa hasta {{ $destino->nombre }} desde tu ubicación.</div>
    @else
        @foreach ($opciones as $i => $o)
            <div class="seccion-titulo" style="margin-top:{{ $i ? '22px' : '6px' }}">{{ $i === 0 ? 'Mejor opción' : 'Otra opción' }}</div>
            <div class="tarjeta {{ $i === 0 ? 'tarjeta-naranja' : '' }}">
                <div class="entre">
                    <div class="fila">
                        <div class="codigo-ruta {{ $o['ruta']->color === '#2563EB' ? 'azul' : '' }}">{{ $o['ruta']->linea->codigo }}</div>
                        <div><div class="fuerte">{{ $o['ruta']->nombre }}</div><div class="muted small">{{ $o['subida']->nombre }} → {{ $o['bajada']->nombre }}</div></div>
                    </div>
                    <div style="text-align:right"><div class="dato-valor">{{ $o['total'] }} min</div><div class="xs muted">Tiempo total</div></div>
                </div>
                <div class="separador"></div>
                <div class="fila small" style="margin-bottom:8px"><x-icono n="persona" class="ico ico-sm muted"/> Caminata al paradero: <b>{{ $o['min_caminata'] }} min</b> ({{ $o['caminata_m'] }} m)</div>
                <div class="fila small"><span style="width:12px;height:12px;border-radius:3px;background:var(--naranja);display:inline-block;margin:0 2px"></span> Tiempo en bus: <b>{{ $o['min_bus'] }} min</b> ({{ $o['paradas'] }} paraderos)</div>
                <div class="separador"></div>
                <div class="entre"><span class="fila small muted"><x-icono n="billetera" class="ico ico-sm" style="color:var(--verde-medio)"/> Tarifa estimada</span><span class="dato-valor" style="font-size:18px">S/ {{ number_format($o['ruta']->tarifa, 2) }}</span></div>
            </div>
            <p class="small muted fuerte" style="margin:14px 0 8px">Próximas salidas desde tu paradero</p>
            <div class="fila" style="gap:8px">
                @foreach ($o['salidas'] as $k => $min)
                    <span class="chip {{ $k === 0 ? 'activo' : '' }}">{{ $min }} min</span>
                @endforeach
            </div>
            <a href="{{ route('pasajero.ruta', ['ruta' => $o['ruta']->id, 'paradero' => $o['subida']->id]) }}" class="boton boton-borde boton-bloque" style="margin-top:14px">Ver ruta completa</a>
        @endforeach
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // Si el navegador da una ubicación dentro de Lima, se usa; si no, la de demostración.
    const f = document.getElementById('form-plan');
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition((p) => {
        const { latitude: la, longitude: lo } = p.coords;
        if (la < -12.0 && la > -12.25 && lo < -76.9 && lo > -77.15) {
            f.lat.value = la.toFixed(6); f.lng.value = lo.toFixed(6);
            document.getElementById('origen-texto').textContent = 'Mi ubicación (GPS)';
        } else {
            document.getElementById('origen-texto').textContent = 'Mi ubicación (demo: Lince)';
        }
    }, () => { document.getElementById('origen-texto').textContent = 'Mi ubicación (demo: Lince)'; }, { timeout: 4000 });
});
</script>
@endpush

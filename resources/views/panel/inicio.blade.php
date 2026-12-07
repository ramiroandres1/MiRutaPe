@extends('layouts.panel', ['seccion' => 'inicio', 'titulo' => 'Resumen'])

@section('contenido')
@php $admin = auth()->user()->rol === 'admin'; $soles = fn ($n) => 'S/ '.number_format($n, 2); @endphp
<div class="principal-cab">
    <div>
        <p class="muted small">{{ now()->translatedFormat('l d \d\e F, H:i') }}</p>
        <h1 class="titulo-pagina" style="font-size:26px">{{ $admin ? 'Resumen de la flota' : 'Hola, '.auth()->user()->primerNombre() }}</h1>
    </div>
    <span class="etiqueta etiqueta-verde" style="padding:6px 12px"><span class="punto"></span> {{ $kpi['en_ruta'] }} de {{ $kpi['flota'] }} buses en ruta</span>
</div>

<div class="kpis">
    <div class="kpi">
        <div class="dato-label">Recaudado hoy</div>
        <div class="valor">{{ $soles($kpi['recaudado']) }}</div>
        @php $dif = $kpi['ayer'] > 0 ? ($kpi['recaudado'] - $kpi['ayer']) / $kpi['ayer'] * 100 : 0; @endphp
        <div class="nota">Ayer: {{ $soles($kpi['ayer']) }} (día completo)</div>
    </div>
    <div class="kpi"><div class="dato-label">Pasajeros hoy</div><div class="valor">{{ number_format($kpi['pasajeros']) }}</div><div class="nota">Pagaron con QR</div></div>
    <div class="kpi"><div class="dato-label">Viajes hoy</div><div class="valor">{{ $kpi['viajes'] }}</div><div class="nota">Iniciados por los choferes</div></div>
    @if ($admin)
        <div class="kpi"><div class="dato-label">Saldo en billeteras</div><div class="valor">{{ $soles($kpi['saldo_billeteras']) }}</div><div class="nota">Dinero de pasajeros por usar</div></div>
    @else
        <div class="kpi"><div class="dato-label">Tu parte hoy ({{ (int) ($reparto * 100) }} %)</div><div class="valor">{{ $soles($filas->sum('propietario')) }}</div><div class="nota">Choferes: {{ $soles($filas->sum('chofer')) }}</div></div>
    @endif
</div>

<div class="grilla-panel">
    <div class="caja">
        <div class="entre"><div><h2>Buses en ruta ahora</h2><p class="bajada">Se actualiza cada 5 segundos.</p></div><span class="xs muted" id="hora-mapa"></span></div>
        <div id="mapa" class="mapa mapa-panel"></div>
    </div>
    <div class="caja">
        <h2>Recaudación de los últimos 7 días</h2>
        <p class="bajada">Pasajes cobrados con QR · total {{ $soles($semana->sum('total')) }}</p>
        @php $max = max(1, $semana->max('total')); @endphp
        <div class="barras-dias">
            @foreach ($semana as $d)
                <div class="barra-dia {{ $d['fecha']->isToday() ? 'hoy' : '' }}">
                    <div class="barra" style="height: {{ max(2, $d['total'] / $max * 100) }}%"><span>{{ number_format($d['total'], 0) }}</span></div>
                    <small>{{ $d['fecha']->isToday() ? 'Hoy' : ucfirst($d['fecha']->translatedFormat('D')) }}</small>
                </div>
            @endforeach
        </div>
        @if ($recargas)
            <div class="separador" style="margin:18px 0 14px"></div>
            <h2>Recargas por método (7 días)</h2>
            <p class="bajada">Cómo cargan saldo los pasajeros</p>
            @php $totalR = max(1, $recargas->sum('total')); $colores = ['yape' => '#742284', 'plin' => '#0EA5E9', 'tarjeta' => '#0B1220', 'transferencia' => '#0F766E']; @endphp
            @foreach ($recargas as $r)
                <div class="metodo-barra">
                    <div class="entre small"><b>{{ \App\Models\Pago::METODOS[$r->metodo] }}</b><span class="muted">{{ $r->cantidad }} recargas · <b style="color:var(--tinta)">{{ $soles($r->total) }}</b> · {{ round($r->total / $totalR * 100) }} %</span></div>
                    <div class="pista"><i style="width: {{ $r->total / $totalR * 100 }}%; background: {{ $colores[$r->metodo] ?? '#94A3B8' }}"></i></div>
                </div>
            @endforeach
        @endif
    </div>
</div>

<div class="caja">
    <div class="entre"><div><h2>Liquidación de hoy por vehículo</h2>
        <p class="bajada">Reparto: {{ (int) ($reparto * 100) }} % dueño · {{ 100 - (int) ($reparto * 100) }} % chofer (porcentaje por definir con el equipo).</p></div></div>
    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Vehículo</th><th>Ruta</th><th>Chofer</th><th>Estado</th><th>Ocupación</th><th class="num">Viajes</th><th class="num">Pasajeros</th><th class="num">Recaudado</th><th class="num">Dueño</th><th class="num">Chofer</th></tr></thead>
        <tbody>
        @foreach ($filas as $f)
            <tr>
                <td><b>{{ $f['vehiculo']->placa }}</b><div class="xs muted">{{ $f['vehiculo']->modelo }}</div></td>
                <td><span class="codigo-ruta {{ $f['vehiculo']->ruta?->color === '#2563EB' ? 'azul' : '' }}" style="height:28px;min-width:38px;font-size:12.5px;display:inline-grid">{{ $f['vehiculo']->ruta?->linea->codigo ?? '—' }}</span></td>
                <td>{{ $f['vehiculo']->chofer?->name ?? '—' }}</td>
                <td>@if ($f['en_ruta'])<span class="etiqueta etiqueta-verde"><span class="punto"></span> En ruta</span>@else<span class="etiqueta etiqueta-gris">Detenido</span>@endif</td>
                <td class="small">
                    @if ($f['ocupacion'])
                        <span style="color: {{ ['', '#16A34A', '#65A30D', '#D97706', '#EA580C', '#DC2626'][$f['ocupacion']['nivel']] }}" class="fuerte">{{ $f['ocupacion']['etiqueta'] }}</span>
                        <span class="xs muted">({{ $f['ocupacion']['votos'] }})</span>
                    @elseif ($f['en_ruta']) <span class="muted">Sin reportes</span> @else <span class="muted">—</span> @endif
                    @if ($f['en_ruta'])<div class="xs muted">{{ $f['a_bordo'] }}/{{ $f['vehiculo']->capacidad }} a bordo</div>@endif
                </td>
                <td class="num">{{ $f['viajes'] }}</td>
                <td class="num">{{ $f['pasajeros'] }}</td>
                <td class="num fuerte">{{ $soles($f['total']) }}</td>
                <td class="num">{{ $soles($f['propietario']) }}</td>
                <td class="num">{{ $soles($f['chofer']) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="5">Total</td><td class="num">{{ $filas->sum('viajes') }}</td><td class="num">{{ $filas->sum('pasajeros') }}</td><td class="num">{{ $soles($filas->sum('total')) }}</td><td class="num">{{ $soles($filas->sum('propietario')) }}</td><td class="num">{{ $soles($filas->sum('chofer')) }}</td></tr></tfoot>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapa = MRP.mapa('mapa', [-12.095, -77.02], 13);
    mapa.addControl(L.control.zoom({ position: 'bottomright' }));
    const marcadores = {};
    let rutasDibujadas = false;
    async function actualizar() {
        const d = await MRP.json(@json(route('panel.buses')));
        if (!rutasDibujadas) {
            const grupo = d.rutas.map((r) => MRP.dibujarRuta(mapa, r.recorrido, r.color));
            if (grupo.length) mapa.fitBounds(L.featureGroup(grupo).getBounds(), { padding: [20, 20] });
            rutasDibujadas = true;
        }
        const vivos = new Set();
        d.buses.forEach((b) => {
            vivos.add(b.viaje_id);
            const popup = `<b>${b.placa}</b> · Ruta ${b.ruta}<br>${b.chofer || ''}<br>${b.velocidad} km/h · ${b.a_bordo}/${b.capacidad} a bordo<br>` +
                (b.ocupacion ? `Ocupación: ${b.ocupacion.etiqueta} (${b.ocupacion.votos})` : 'Sin reportes de ocupación') +
                (b.siguiente ? `<br>Siguiente: ${b.siguiente.nombre}` : '');
            if (!marcadores[b.viaje_id]) marcadores[b.viaje_id] = L.marker([b.lat, b.lng], { icon: MRP.iconoBus(b.placa, b.color === '#2563EB' ? 'azul' : '') }).addTo(mapa);
            else MRP.mover(marcadores[b.viaje_id], [b.lat, b.lng]);
            marcadores[b.viaje_id].bindPopup(popup);
        });
        Object.keys(marcadores).forEach((id) => { if (!vivos.has(+id)) { mapa.removeLayer(marcadores[id]); delete marcadores[id]; } });
        document.getElementById('hora-mapa').textContent = 'Actualizado ' + new Date().toLocaleTimeString('es-PE');
    }
    MRP.repetir(actualizar, 5000);
});
</script>
@endpush

@extends('layouts.panel', ['seccion' => 'rutas', 'titulo' => 'Rutas'])

@section('contenido')
<div class="principal-cab"><div><h1 class="titulo-pagina" style="font-size:26px">Rutas y paraderos</h1><p class="muted small">Rutas de ejemplo para el prototipo</p></div></div>
@foreach ($rutas as $r)
    <div class="caja" style="margin-bottom:16px">
        <div class="grilla-panel" style="margin:0;grid-template-columns:1fr 1.2fr">
            <div>
                <div class="fila"><div class="codigo-ruta {{ $r->color === '#2563EB' ? 'azul' : '' }}">{{ $r->linea->codigo }}</div>
                    <div><h2>{{ $r->nombre }} · {{ $r->origen }} → {{ $r->destino }}</h2><p class="xs muted">{{ $r->linea->empresa->razon_social }}</p></div></div>
                <div class="grilla-2 small" style="margin:14px 0">
                    <div class="mosaico"><div class="dato-label">Longitud</div><b>{{ number_format($r->longitud_m / 1000, 1) }} km</b></div>
                    <div class="mosaico"><div class="dato-label">Duración estimada</div><b>{{ $r->duracion_estimada }} min</b></div>
                    <div class="mosaico"><div class="dato-label">Tarifa</div><b>S/ {{ number_format($r->tarifa, 2) }}</b></div>
                    <div class="mosaico"><div class="dato-label">Buses en ruta</div><b>{{ $r->viajes_en_curso_count }}</b></div>
                </div>
                @foreach ($r->horarios as $h)<p class="small"><b>Horario:</b> {{ substr($h->hora_inicio, 0, 5) }} a {{ substr($h->hora_fin, 0, 5) }}, cada {{ $h->frecuencia_min }} min</p>@endforeach
                <table class="tabla" style="margin-top:10px">
                    <thead><tr><th>#</th><th>Paradero</th><th>Referencia</th><th class="num">Km</th></tr></thead>
                    <tbody>@foreach ($r->paraderos as $p)<tr><td>{{ $p->pivot->orden }}</td><td><b>{{ $p->nombre }}</b></td><td class="small muted">{{ $p->calles }}</td><td class="num">{{ number_format($p->pivot->distancia_m / 1000, 1) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            <div><div id="mapa-{{ $r->id }}" class="mapa" style="height:100%;min-height:380px;border-radius:12px"></div></div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    @foreach ($rutas as $r)
    (() => {
        const m = MRP.mapa('mapa-{{ $r->id }}');
        const l = MRP.dibujarRuta(m, @json($r->recorrido), @json($r->color));
        m.fitBounds(l.getBounds(), { padding: [20, 20] });
        {{ Js::from($r->paraderos->map(fn ($p) => [$p->lat, $p->lng, $p->nombre])) }}.forEach(([la, lo, n]) =>
            L.marker([la, lo], { icon: MRP.iconoParadero() }).addTo(m).bindTooltip(n, { className: 'paradero-etiqueta', direction: 'right', offset: [8, 0] }));
    })();
    @endforeach
});
</script>
@endpush

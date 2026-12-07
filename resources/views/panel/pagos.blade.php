@extends('layouts.panel', ['seccion' => 'pagos', 'titulo' => 'Pagos'])

@section('contenido')
<div class="principal-cab">
    <div><h1 class="titulo-pagina" style="font-size:26px">{{ $admin ? 'Pagos y recargas' : 'Pasajes cobrados' }}</h1><p class="muted small">{{ number_format($pagos->total()) }} movimientos</p></div>
    <form class="filtros" method="GET">
        @if ($admin)
            <select class="select" name="tipo" onchange="this.form.submit()" style="width:auto">
                <option value="">Todos los tipos</option>
                <option value="recarga" @selected(request('tipo') === 'recarga')>Recargas</option>
                <option value="pasaje" @selected(request('tipo') === 'pasaje')>Pasajes</option>
            </select>
            <select class="select" name="metodo" onchange="this.form.submit()" style="width:auto">
                <option value="">Todos los métodos</option>
                @foreach (\App\Models\Pago::METODOS as $k => $n)<option value="{{ $k }}" @selected(request('metodo') === $k)>{{ $n }}</option>@endforeach
            </select>
        @endif
    </form>
</div>
<div class="caja">
    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Fecha</th><th>Pasajero</th><th>Tipo</th><th>Método</th><th>Detalle</th><th>Estado</th><th class="num">Monto</th></tr></thead>
        <tbody>
        @foreach ($pagos as $p)
            <tr>
                <td class="small">{{ $p->created_at->format('d/m H:i') }}</td>
                <td>{{ $p->billetera->user->name }}</td>
                <td>{{ $p->tipo === 'recarga' ? 'Recarga' : 'Pasaje' }}</td>
                <td><span class="fila small"><span class="logo-metodo logo-{{ $p->metodo }}" style="width:24px;height:24px;border-radius:6px;font-size:8px">{{ $p->metodo === 'saldo' ? '' : mb_substr($p->metodo, 0, 1) }}</span> {{ $p->metodoNombre() }}</span></td>
                <td class="small muted">@if ($p->validacion) Bus {{ $p->validacion->viaje->vehiculo->placa }} · Ruta {{ $p->validacion->viaje->ruta->linea->codigo }} @else {{ $p->referencia }} @endif</td>
                <td>@if ($p->estado === 'aprobado')<span class="etiqueta etiqueta-verde">Aprobado</span>@elseif ($p->estado === 'rechazado')<span class="etiqueta etiqueta-roja">Rechazado</span>@else<span class="etiqueta etiqueta-naranja">Pendiente</span>@endif</td>
                <td class="num fuerte">S/ {{ number_format($p->monto, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
    {{ $pagos->links('partials.paginacion') }}
</div>
@endsection

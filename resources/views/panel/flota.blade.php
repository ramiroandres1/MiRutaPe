@extends('layouts.panel', ['seccion' => 'flota', 'titulo' => 'Flota'])

@section('contenido')
@php $admin = auth()->user()->rol === 'admin'; @endphp
<div class="principal-cab"><div><h1 class="titulo-pagina" style="font-size:26px">{{ $admin ? 'Flota' : 'Mis vehículos' }}</h1><p class="muted small">{{ $vehiculos->count() }} vehículos</p></div></div>

<div class="caja" style="margin-bottom:16px">
    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Placa</th><th>Modelo</th><th>Capacidad</th><th>Ruta</th><th>Chofer asignado</th>@if($admin)<th>Dueño</th>@endif<th class="num">Viajes (7 días)</th></tr></thead>
        <tbody>
        @foreach ($vehiculos as $v)
            <tr>
                <td><b>{{ $v->placa }}</b></td><td>{{ $v->modelo ?? '—' }}</td><td>{{ $v->capacidad }}</td>
                <td>{{ $v->ruta ? $v->ruta->linea->codigo.' · '.$v->ruta->origen.' → '.$v->ruta->destino : '—' }}</td>
                <td>{{ $v->chofer?->name ?? 'Sin chofer' }}</td>
                @if($admin)<td>{{ $v->propietario?->name ?? '—' }}</td>@endif
                <td class="num">{{ $v->viajes_semana }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>

@if ($admin)
<div class="caja">
    <h2>Registrar vehículo</h2>
    <p class="bajada">El chofer podrá iniciar la ruta asignada desde su app.</p>
    <form method="POST" action="{{ route('panel.flota.guardar') }}">
        @csrf
        <div class="form-linea">
            <label class="campo"><span>Placa</span><input class="input" name="placa" value="{{ old('placa') }}" placeholder="ABC-123" required></label>
            <label class="campo"><span>Modelo</span><input class="input" name="modelo" value="{{ old('modelo') }}" placeholder="Hyundai County"></label>
            <label class="campo"><span>Capacidad</span><input class="input" type="number" name="capacidad" value="{{ old('capacidad', 32) }}" min="10" max="90" required></label>
            <label class="campo"><span>Ruta</span><select class="select" name="ruta_id">@foreach($rutas as $r)<option value="{{ $r->id }}">{{ $r->linea->codigo }} · {{ $r->origen }} → {{ $r->destino }}</option>@endforeach</select></label>
            <label class="campo"><span>Dueño</span><select class="select" name="propietario_id">@foreach($propietarios as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></label>
            <label class="campo"><span>Chofer</span><select class="select" name="chofer_id"><option value="">Sin chofer por ahora</option>@foreach($choferes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
        </div>
        <button class="boton boton-oscuro">Registrar vehículo</button>
    </form>
</div>
@endif
@endsection

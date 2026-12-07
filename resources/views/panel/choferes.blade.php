@extends('layouts.panel', ['seccion' => 'choferes', 'titulo' => 'Choferes'])

@section('contenido')
<div class="principal-cab"><div><h1 class="titulo-pagina" style="font-size:26px">Choferes</h1><p class="muted small">{{ $choferes->count() }} choferes registrados</p></div></div>
<div class="caja" style="margin-bottom:16px">
    <div class="tabla-scroll">
    <table class="tabla">
        <thead><tr><th>Nombre</th><th>DNI</th><th>Correo</th><th>Celular</th><th>Vehículo</th><th class="num">Viajes (7 días)</th></tr></thead>
        <tbody>
        @foreach ($choferes as $c)
            <tr><td><b>{{ $c->name }}</b></td><td>{{ $c->dni }}</td><td>{{ $c->email }}</td><td>{{ $c->telefono ?? '—' }}</td>
                <td>{{ $c->vehiculoAsignado ? $c->vehiculoAsignado->placa.' · '.$c->vehiculoAsignado->ruta?->linea->codigo : 'Sin vehículo' }}</td>
                <td class="num">{{ $c->viajes_semana }}</td></tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
<div class="caja">
    <h2>Registrar chofer</h2>
    <p class="bajada">Se crea con la contraseña inicial demo1234. Luego asígnale un vehículo en Flota.</p>
    <form method="POST" action="{{ route('panel.choferes.guardar') }}">
        @csrf
        <div class="form-linea">
            <label class="campo"><span>Nombre completo</span><input class="input" name="name" value="{{ old('name') }}" required></label>
            <label class="campo"><span>DNI</span><input class="input" name="dni" value="{{ old('dni') }}" maxlength="8" required></label>
            <label class="campo"><span>Celular</span><input class="input" name="telefono" value="{{ old('telefono') }}" maxlength="9"></label>
            <label class="campo"><span>Correo</span><input class="input" type="email" name="email" value="{{ old('email') }}" required></label>
        </div>
        <button class="boton boton-oscuro">Registrar chofer</button>
    </form>
</div>
@endsection

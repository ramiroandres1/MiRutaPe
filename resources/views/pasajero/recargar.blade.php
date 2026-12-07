@extends('layouts.movil', ['pestana' => 'pagar', 'titulo' => 'Recargar'])

@section('contenido')
<div class="pad">
    <div class="fila" style="margin-bottom:16px">
        <a href="{{ route('pasajero.pagar') }}" class="boton-redondo"><x-icono n="flecha-izq"/></a>
        <h1 class="titulo-pagina">Recargar saldo</h1>
    </div>
    @include('partials.alertas')
    <form method="GET" id="form-recarga" action="{{ route('pasajero.recargar.metodo', 'yape') }}">
        <p class="fuerte" style="margin-bottom:10px">¿Cuánto quieres recargar?</p>
        <div class="fila" style="gap:8px;flex-wrap:wrap">
            @foreach ($montos as $m)
                <label class="chip"><input type="radio" name="monto" value="{{ $m }}" @checked($m === 10)> S/ {{ $m }}</label>
            @endforeach
        </div>
        <label class="campo" style="margin-top:12px"><span>Otro monto</span>
            <div class="input-icono"><span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);font-weight:700" class="muted">S/</span>
                <input class="input" type="number" min="1" max="500" step="0.5" id="otro" placeholder="15.00"></div>
        </label>

        <p class="fuerte" style="margin:20px 0 10px">Método de pago</p>
        <div style="display:grid;gap:10px">
            @foreach (['yape' => ['Yape', 'Desde tu app Yape, con código de aprobación'], 'plin' => ['Plin', 'Desde la app de tu banco (BBVA, Interbank, Scotiabank…)'], 'tarjeta' => ['Tarjeta de débito o crédito', 'Visa, Mastercard, American Express'], 'transferencia' => ['Transferencia bancaria', 'BCP, Interbank, BBVA o Scotiabank']] as $clave => [$nombre, $detalle])
                <label class="metodo">
                    <span class="logo-metodo logo-{{ $clave }}">
                        @if ($clave === 'tarjeta')<x-icono n="tarjeta"/>@elseif ($clave === 'transferencia')<x-icono n="banco"/>@else{{ $clave }}@endif
                    </span>
                    <span class="crece"><b>{{ $nombre }}</b><br><span class="xs muted">{{ $detalle }}</span></span>
                    <input type="radio" name="metodo_elegido" value="{{ $clave }}" @checked($loop->first)>
                </label>
            @endforeach
        </div>
        <button class="boton boton-oscuro boton-bloque boton-grande" style="margin-top:20px">Continuar</button>
        <p class="xs muted" style="text-align:center;margin-top:10px">Modo demostración: no se cobra dinero real.</p>
    </form>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const f = document.getElementById('form-recarga');
    const otro = document.getElementById('otro');
    otro.addEventListener('input', () => f.querySelectorAll('input[name=monto]').forEach((r) => { r.checked = false; }));
    f.addEventListener('submit', (e) => {
        e.preventDefault();
        const elegido = f.querySelector('input[name=monto]:checked');
        const monto = otro.value || (elegido && elegido.value);
        if (!monto || monto < 1 || monto > 500) { alert('Elige un monto entre S/ 1 y S/ 500.'); return; }
        const metodo = f.querySelector('input[name=metodo_elegido]:checked').value;
        location.href = @json(url('app/pagar/recargar')) + '/' + metodo + '?monto=' + encodeURIComponent(monto);
    });
});
</script>
@endpush

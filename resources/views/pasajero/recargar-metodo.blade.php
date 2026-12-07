@extends('layouts.movil', ['pestana' => 'pagar', 'titulo' => 'Recargar con '.\App\Models\Pago::METODOS[$metodo]])

@push('head')
@if (in_array($metodo, ['yape', 'plin']))
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endif
@endpush

@section('contenido')
@php $nombre = \App\Models\Pago::METODOS[$metodo]; @endphp
<div class="pad">
    <div class="fila" style="margin-bottom:16px">
        <a href="{{ route('pasajero.recargar') }}" class="boton-redondo"><x-icono n="flecha-izq"/></a>
        <div><h1 class="titulo-pagina" style="font-size:20px">Recargar con {{ $nombre }}</h1><p class="subtitulo">Monto: <b>S/ {{ number_format($monto, 2) }}</b></p></div>
    </div>
    @include('partials.alertas')

    <form method="POST" action="{{ route('pasajero.recargar.confirmar', $metodo) }}" id="form-pago">
        @csrf
        <input type="hidden" name="monto" value="{{ $monto }}">

        @if (in_array($metodo, ['yape', 'plin']))
            <div class="tarjeta" style="text-align:center">
                <span class="logo-metodo logo-{{ $metodo }}" style="margin:0 auto 10px;width:52px;height:52px;font-size:14px">{{ $metodo }}</span>
                <p class="small">Escanea con tu app {{ $nombre }} o envía <b>S/ {{ number_format($monto, 2) }}</b> al número</p>
                <p class="dato-valor" style="margin:4px 0">999 888 777</p>
                <p class="xs muted">Mi Ruta Pe S.A.C. (cuenta de demostración)</p>
                <div class="qr-caja" style="margin-top:12px;border:0;padding:0"><div id="qr-pago"></div></div>
            </div>
            <div class="tarjeta">
                <label class="campo"><span>Tu número de celular {{ $nombre }}</span>
                    <input class="input" name="celular" value="{{ old('celular', auth()->user()->telefono) }}" inputmode="numeric" maxlength="9" placeholder="987654321" required></label>
                <label class="campo" style="margin:0"><span>Código de aprobación (6 dígitos)</span>
                    <input class="input" name="codigo" value="{{ old('codigo') }}" inputmode="numeric" maxlength="6" placeholder="Lo ves en tu app {{ $nombre }}" required></label>
                <p class="xs muted" style="margin-top:8px">Demo: escribe cualquier código de 6 dígitos, por ejemplo 123456.</p>
            </div>
        @elseif ($metodo === 'tarjeta')
            <div class="tarjeta-credito">
                <div class="entre"><b>Mi Ruta Pe</b><x-icono n="tarjeta"/></div>
                <div class="numero" id="vista-numero">•••• •••• •••• ••••</div>
                <div class="entre xs"><span id="vista-titular">NOMBRE DEL TITULAR</span><span id="vista-venc">MM/AA</span></div>
            </div>
            <div class="tarjeta">
                <label class="campo"><span>Número de tarjeta</span>
                    <input class="input" name="numero" id="numero" value="{{ old('numero') }}" inputmode="numeric" maxlength="19" placeholder="4111 1111 1111 1111" required></label>
                <label class="campo"><span>Nombre del titular</span>
                    <input class="input" name="titular" id="titular" value="{{ old('titular', auth()->user()->name) }}" required></label>
                <div class="grilla-2">
                    <label class="campo" style="margin:0"><span>Vencimiento</span><input class="input" name="vencimiento" id="venc" value="{{ old('vencimiento') }}" placeholder="MM/AA" maxlength="5" required></label>
                    <label class="campo" style="margin:0"><span>CVV</span><input class="input" name="cvv" value="" inputmode="numeric" maxlength="4" placeholder="123" required></label>
                </div>
                <p class="xs muted" style="margin-top:10px">Demo: cualquier tarjeta se aprueba, salvo la que termina en <b>0002</b> (simula un rechazo).</p>
            </div>
        @else
            <div class="tarjeta">
                <p class="small" style="margin-bottom:10px">Transfiere <b>S/ {{ number_format($monto, 2) }}</b> a esta cuenta y escribe el número de operación:</p>
                <div class="mosaico small" style="background:#F8FAFC">
                    <div class="entre"><span class="muted">Titular</span><b>Mi Ruta Pe S.A.C.</b></div>
                    <div class="entre" style="margin-top:6px"><span class="muted">Banco</span><b>BCP · Cuenta corriente</b></div>
                    <div class="entre" style="margin-top:6px"><span class="muted">N.º de cuenta</span><b>191-0000000-0-00</b></div>
                    <div class="entre" style="margin-top:6px"><span class="muted">CCI</span><b>002-191-000000000000-00</b></div>
                </div>
                <p class="xs muted" style="margin-top:6px">Cuenta ficticia de demostración.</p>
            </div>
            <div class="tarjeta">
                <label class="campo"><span>¿Desde qué banco transferiste?</span>
                    <select class="select" name="banco" required>
                        @foreach (['BCP', 'Interbank', 'BBVA', 'Scotiabank'] as $b)<option @selected(old('banco') === $b)>{{ $b }}</option>@endforeach
                    </select></label>
                <label class="campo" style="margin:0"><span>Número de operación</span>
                    <input class="input" name="operacion" value="{{ old('operacion') }}" inputmode="numeric" maxlength="12" placeholder="Ej. 00123456" required></label>
            </div>
        @endif

        <button class="boton boton-oscuro boton-bloque boton-grande" style="margin-top:16px">Confirmar recarga de S/ {{ number_format($monto, 2) }}</button>
    </form>
</div>

<div class="velo oculto" id="procesando" style="align-items:center">
    <div class="tarjeta" style="width:260px;text-align:center;padding:26px">
        <div class="cargando"></div>
        <p class="fuerte" style="margin-top:14px">Procesando pago…</p>
        <p class="xs muted">Conectando con {{ $nombre }} (simulado)</p>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const f = document.getElementById('form-pago');
    f.addEventListener('submit', (e) => {
        if (f.dataset.enviado) return;
        e.preventDefault();
        f.dataset.enviado = 1;
        document.getElementById('procesando').classList.remove('oculto');
        setTimeout(() => f.submit(), 1800);
    });
    const qr = document.getElementById('qr-pago');
    if (qr) new QRCode(qr, { text: 'DEMO-{{ strtoupper($metodo) }}-MIRUTAPE-{{ $monto }}', width: 150, height: 150, colorDark: '{{ $metodo === 'yape' ? '#742284' : '#0B1220' }}' });
    const numero = document.getElementById('numero');
    if (numero) {
        numero.addEventListener('input', () => {
            numero.value = numero.value.replace(/\D/g, '').slice(0, 16).replace(/(.{4})/g, '$1 ').trim();
            document.getElementById('vista-numero').textContent = (numero.value + ' •••• •••• •••• ••••').slice(0, 19);
        });
        document.getElementById('titular').addEventListener('input', (e) => { document.getElementById('vista-titular').textContent = e.target.value.toUpperCase() || 'NOMBRE DEL TITULAR'; });
        const venc = document.getElementById('venc');
        venc.addEventListener('input', () => {
            let v = venc.value.replace(/\D/g, '').slice(0, 4);
            if (v.length > 2) v = v.slice(0, 2) + '/' + v.slice(2);
            venc.value = v; document.getElementById('vista-venc').textContent = v || 'MM/AA';
        });
    }
});
</script>
@endpush

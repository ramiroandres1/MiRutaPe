@extends('layouts.movil', ['pestana' => 'pagar', 'titulo' => 'Pagar'])

@push('head')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" defer></script>
@endpush

@section('contenido')
<div class="pad">
    <h1 class="titulo-pagina" style="margin-bottom:14px">Pagar</h1>
    @include('partials.alertas')

    <div class="saldo-tarjeta">
        <div class="small" style="color:#CBD5E1">Saldo disponible</div>
        <div class="saldo-monto">S/ <span data-saldo>{{ number_format($user->billetera->saldo, 2) }}</span></div>
        <div class="xs" style="color:#94A3B8;margin-top:2px">Alcanza para {{ (int) floor($user->billetera->saldo / 2) }} pasajes de S/ 2.00</div>
        <a href="{{ route('pasajero.recargar') }}" class="boton boton-naranja" style="margin-top:14px;position:relative;z-index:1"><x-icono n="mas" class="ico ico-sm"/> Recargar</a>
    </div>

    <div class="seccion-titulo">Tu QR para pagar el pasaje</div>
    <div class="tarjeta" style="text-align:center">
        <div class="qr-caja"><div id="qr"></div></div>
        <p class="small muted" style="margin:12px 0 6px">Muéstraselo al chofer al subir. Se descuenta la tarifa de tu saldo.</p>
        <span class="qr-codigo">{{ $user->qr_token }}</span>
        <div class="alerta alerta-info xs" style="margin:12px 0 0;text-align:left"><x-icono n="info" class="ico ico-sm"/> <span>Después de pagar te preguntaremos qué tan lleno va el bus. Solo pueden opinar quienes pagaron en ese bus.</span></div>
    </div>

    <div class="seccion-titulo">Movimientos</div>
    <div class="tarjeta" style="padding:4px 14px">
        @forelse ($pagos as $p)
            <div class="movimiento">
                <div class="logo-metodo logo-{{ $p->metodo }}" style="width:36px;height:36px;font-size:10px">
                    @if ($p->metodo === 'saldo')<x-icono n="bus" class="ico ico-sm"/>@elseif ($p->metodo === 'tarjeta')<x-icono n="tarjeta" class="ico ico-sm"/>@elseif ($p->metodo === 'transferencia')<x-icono n="banco" class="ico ico-sm"/>@else{{ $p->metodo === 'yape' ? 'yape' : 'plin' }}@endif
                </div>
                <div class="crece">
                    <div class="fuerte small">
                        @if ($p->tipo === 'recarga') Recarga con {{ $p->metodoNombre() }}
                        @else Pasaje · Ruta {{ $p->validacion?->viaje?->ruta?->linea?->codigo ?? '' }} @endif
                    </div>
                    <div class="xs muted">{{ $p->created_at->translatedFormat('d M · H:i') }} · {{ $p->referencia }}</div>
                </div>
                @if ($p->estado === 'rechazado')
                    <span class="etiqueta etiqueta-roja">Rechazado</span>
                @else
                    <span class="{{ $p->tipo === 'recarga' ? 'monto-mas' : 'monto-menos' }} small">{{ $p->tipo === 'recarga' ? '+' : '−' }} S/ {{ number_format($p->monto, 2) }}</span>
                @endif
            </div>
        @empty
            <p class="muted small" style="padding:12px 0">Sin movimientos todavía.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    new QRCode(document.getElementById('qr'), { text: @json($user->qr_token), width: 200, height: 200, colorDark: '#0B1220', colorLight: '#ffffff', correctLevel: QRCode.CorrectLevel.M });
});
</script>
@endpush

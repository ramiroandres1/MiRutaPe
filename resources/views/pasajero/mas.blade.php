@extends('layouts.movil', ['pestana' => 'mas', 'titulo' => 'Más'])

@section('contenido')
@php $u = auth()->user(); @endphp
<div class="pad">
    <h1 class="titulo-pagina">Más</h1>
    <div class="tarjeta fila" style="margin-top:14px">
        <div class="codigo-ruta oscuro" style="width:48px;height:48px;border-radius:50%">{{ mb_substr($u->name, 0, 1) }}</div>
        <div class="crece"><div class="fuerte">{{ $u->name }}</div><div class="muted small">@if ($u->dni)DNI {{ $u->dni }} · @endif{{ $u->email }}</div></div>
    </div>

    <div class="seccion-titulo">Mis últimos viajes</div>
    <div class="tarjeta" style="padding:4px 14px">
        @forelse ($viajes as $v)
            <div class="movimiento">
                <div class="codigo-ruta" style="min-width:40px;height:36px;font-size:13px">{{ $v->viaje->ruta->linea->codigo }}</div>
                <div class="crece">
                    <div class="fuerte small">Subiste en {{ $v->paradero?->nombre ?? '—' }}</div>
                    <div class="xs muted">{{ $v->created_at->translatedFormat('d M · H:i') }} · Bus {{ $v->viaje->vehiculo->placa }}</div>
                </div>
                <span class="monto-menos small">S/ {{ number_format($v->pago->monto, 2) }}</span>
            </div>
        @empty
            <p class="muted small" style="padding:12px 0">Todavía no has viajado. Paga con tu QR en la pestaña Pagar.</p>
        @endforelse
    </div>

    <div class="seccion-titulo">Sobre esta versión</div>
    <div class="tarjeta small">
        <p><b>Mi Ruta Pe</b> es un prototipo (MVP). Los buses se mueven con GPS simulado y los pagos con Yape, Plin, tarjeta o transferencia no cobran dinero real.</p>
        <p class="muted" style="margin-top:8px">Puedes instalarla en tu celular: en el navegador, «Agregar a la pantalla de inicio».</p>
    </div>

    <form method="POST" action="{{ route('logout') }}" style="margin-top:16px">@csrf
        <button class="boton boton-rojo boton-bloque"><x-icono n="salir" class="ico ico-sm"/> Cerrar sesión</button>
    </form>
</div>
@endsection

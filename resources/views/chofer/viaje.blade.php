@extends('layouts.chofer', ['titulo' => 'En ruta'])

@section('contenido')
@php
    $ruta = $viaje->ruta;
    $qrDemo = config('app.demo') ? \App\Models\User::where('email', 'pasajero@miruta.pe')->value('qr_token') : null;
@endphp
<div style="position:relative">
    <div class="chofer-cab">
        <div class="entre">
            <div class="fila">
                <div class="codigo-ruta oscuro" style="width:46px;height:46px">{{ $ruta->linea->codigo }}</div>
                <div><div class="fuerte" style="font-size:18px">{{ $ruta->nombre }}</div>
                    <div class="xs fuerte" style="color:var(--verde-medio)"><span class="punto"></span> EN SERVICIO · <span class="muted">{{ $ruta->destino }} · {{ $viaje->vehiculo->placa }}</span></div></div>
            </div>
            <button class="boton-redondo" type="button" id="btn-qr" aria-label="Cobrar con QR"><x-icono n="qr"/></button>
        </div>
        <div class="aviso-nav">
            <div class="flecha"><x-icono n="flecha-arriba"/></div>
            <div class="crece"><small id="nav-dist">EN — M</small><div class="fuerte" id="nav-texto">Calculando…</div></div>
            <x-icono n="senal" class="ico" style="color:#94A3B8"/>
        </div>
    </div>
    <div id="mapa" class="mapa mapa-chofer"></div>
    <button class="boton-redondo" type="button" id="btn-centrar" style="position:absolute;right:14px;bottom:36px;z-index:600;box-shadow:var(--sombra)" aria-label="Centrar"><x-icono n="mira"/></button>
</div>

<section class="panel-chofer">
    @include('partials.alertas')
    {{-- Estado normal --}}
    <div id="vista-normal">
        <div class="entre">
            <div>
                <div class="xs fuerte" style="color:var(--naranja-osc);letter-spacing:.5px">SIGUIENTE PARADA</div>
                <div style="font-size:24px;font-weight:800;letter-spacing:-.4px" id="sig-nombre">—</div>
                <div class="small muted" id="sig-detalle">—</div>
            </div>
            <div class="min-caja"><b id="sig-min">--</b><span>MIN</span></div>
        </div>
        <div class="solicitud oculto" id="solicitud" style="margin-top:12px">
            <div class="icono"><x-icono n="personas"/></div>
            <div class="crece">
                <div class="xs fuerte" style="color:var(--naranja-osc)"><span class="punto"></span> SOLICITUD ACTIVA</div>
                <div class="fuerte" id="sol-texto">—</div>
                <div class="xs muted" id="sol-detalle">—</div>
            </div>
            <x-icono n="senal" class="ico" style="color:var(--naranja-osc)"/>
        </div>
        <div class="grilla-2" style="margin-top:10px">
            <div class="caja-verde">
                <div class="entre">
                    <div><b style="font-size:18px" id="ocup-num">—</b><div class="xs muted" id="ocup-pct">Ocupación</div></div>
                    <div class="contador">
                        <button type="button" data-ajuste="1" title="Bajó un pasajero">−</button>
                        <button type="button" data-ajuste="-1" title="Subió sin app">+</button>
                    </div>
                </div>
            </div>
            <div class="caja-ambar fila">
                <x-icono n="pin" class="ico" style="color:var(--naranja-osc)"/>
                <div><b id="esp-paradas">0 paradas</b><div class="xs muted" id="esp-personas">0 personas esperando</div></div>
            </div>
        </div>
        <button class="boton boton-oscuro boton-bloque boton-grande" type="button" id="btn-recogida" style="margin-top:12px;justify-content:space-between">
            <span class="fila"><x-icono n="check"/> Confirmar recogida</span><x-icono n="flecha-der"/>
        </button>
        <div class="grilla-2" style="margin-top:8px">
            <button class="boton boton-naranja" type="button" id="btn-qr-2"><x-icono n="qr" class="ico ico-sm"/> Cobrar con QR</button>
            <form method="POST" action="{{ route('chofer.cerrar') }}" onsubmit="return confirm('¿Cerrar la ruta?')">@csrf
                <button class="boton boton-suave boton-bloque">Cerrar ruta</button>
            </form>
        </div>
        <div class="entre xs muted" style="margin-top:12px"><span>Pasajeros que pagaron: <b id="pagaron">0</b></span><span>Recaudado: <b>S/ <span id="recaudado">0.00</span></b></span></div>
    </div>

    {{-- Después de confirmar la recogida --}}
    <div id="vista-recogida" class="oculto">
        <div class="fila">
            <div class="check-grande"><x-icono n="check"/></div>
            <div>
                <div class="xs fuerte" style="color:var(--verde-medio)"><span class="punto"></span> REGISTRADA · <span id="rec-hora"></span></div>
                <div style="font-size:22px;font-weight:800">Recogida confirmada</div>
                <div class="small muted" id="rec-detalle">—</div>
            </div>
        </div>
        <div class="grilla-2" style="margin-top:12px">
            <div class="caja-verde fila"><x-icono n="bus" class="ico" style="color:var(--verde)"/><div><b id="rec-ocup">—</b><div class="xs muted" id="rec-pct">Ocupación</div></div></div>
            <div class="mosaico fila" style="padding:10px 12px"><x-icono n="reloj" class="ico"/><div><b id="rec-desvio">—</b><div class="xs muted">Dentro de horario</div></div></div>
        </div>
        <div class="entre" style="margin:16px 0 8px"><b>Solicitudes próximas</b><span class="etiqueta etiqueta-naranja" id="rec-resumen">—</span></div>
        <div id="rec-lista"></div>
        <p class="xs muted fila" style="margin:4px 0 12px"><x-icono n="escudo" class="ico ico-sm" style="color:var(--verde-medio)"/> Continúa cuando todos estén sentados y las puertas cerradas.</p>
        <button class="boton boton-verde boton-bloque boton-grande" type="button" id="btn-continuar" style="justify-content:space-between">
            <span class="fila"><x-icono n="navegar"/> Continuar recorrido</span><x-icono n="flecha-der"/>
        </button>
    </div>

    {{-- Fin de ruta --}}
    <div id="vista-fin" class="oculto" style="text-align:center;padding-top:8px">
        <div class="check-grande" style="margin:0 auto 10px"><x-icono n="check"/></div>
        <div style="font-size:22px;font-weight:800">Llegaste al final de la ruta</div>
        <p class="muted small" id="fin-detalle" style="margin:4px 0 16px">—</p>
        <form method="POST" action="{{ route('chofer.cerrar') }}">@csrf
            <button class="boton boton-oscuro boton-bloque boton-grande">Cerrar ruta</button>
        </form>
    </div>
</section>

{{-- Cobro con QR --}}
<div class="velo oculto" id="modal-qr">
    <div class="modal">
        <div class="entre" style="margin-bottom:10px"><b style="font-size:18px">Cobrar pasaje · S/ {{ number_format($ruta->tarifa, 2) }}</b>
            <button class="boton-redondo" type="button" data-cerrar style="width:34px;height:34px"><x-icono n="cerrar" class="ico ico-sm"/></button></div>
        <div id="lector"></div>
        <p class="xs muted" id="lector-ayuda" style="margin:8px 0">Apunta la cámara al QR del pasajero.</p>
        <form id="form-codigo" class="fila" style="gap:8px">
            <input class="input crece" name="codigo" placeholder="O escribe el código: MRP-…" autocomplete="off" style="text-transform:uppercase">
            <button class="boton boton-oscuro">Validar</button>
        </form>
        @if ($qrDemo)
            <button class="boton boton-suave boton-bloque small" type="button" id="btn-demo-qr" data-codigo="{{ $qrDemo }}" style="margin-top:8px">Demo: simular el QR de Lucía</button>
        @endif
        <div id="resultado-qr" style="margin-top:12px"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const URL_ESTADO = @json(route('chofer.estado'));
    const URL_RECOGIDA = @json(route('chofer.recogida'));
    const URL_VALIDAR = @json(route('chofer.validar'));
    const URL_BAJADAS = @json(route('chofer.bajadas'));
    const recorrido = @json($ruta->recorrido);
    const $ = (id) => document.getElementById(id);

    const mapa = MRP.mapa('mapa', recorrido[0], 15);
    MRP.dibujarRuta(mapa, recorrido, @json($ruta->color));
    let bus = null, seguir = true, ultimo = null, marcadoresParadero = {};
    mapa.on('dragstart', () => { seguir = false; });
    $('btn-centrar').addEventListener('click', () => { seguir = true; if (bus) mapa.setView(bus.getLatLng(), 16); });

    function pintarParaderos(paraderos, siguienteId) {
        paraderos.forEach((p) => {
            const clase = p.id === siguienteId ? 'elegido' : (p.pasado ? 'pasado' : (p.esperan ? 'espera' : ''));
            const icono = MRP.iconoParadero(clase, p.pasado ? 0 : p.esperan);
            if (!marcadoresParadero[p.id]) {
                marcadoresParadero[p.id] = L.marker([p.lat, p.lng], { icon: icono }).addTo(mapa)
                    .bindTooltip(p.nombre, { permanent: true, direction: 'right', offset: [10, 0], className: 'paradero-etiqueta' });
            } else {
                marcadoresParadero[p.id].setIcon(icono);
            }
        });
    }

    async function actualizar() {
        const d = await MRP.json(URL_ESTADO);
        if (d.cerrado) { location.reload(); return; }
        ultimo = d;
        if (!bus) { bus = L.marker([d.lat, d.lng], { icon: MRP.iconoBus('', 'mio'), zIndexOffset: 2000 }).addTo(mapa); mapa.setView([d.lat, d.lng], 16); }
        else MRP.mover(bus, [d.lat, d.lng]);
        if (seguir) mapa.panTo([d.lat, d.lng], { animate: true, duration: 1 });

        const s = d.siguiente;
        pintarParaderos(d.paraderos, s ? s.id : null);
        const pct = Math.round(d.a_bordo / d.capacidad * 100);
        $('ocup-num').textContent = `${d.a_bordo} / ${d.capacidad}`;
        $('ocup-pct').textContent = `Ocupación · ${pct}%`;
        $('rec-ocup').textContent = `${d.a_bordo} / ${d.capacidad}`;
        $('rec-pct').textContent = `Ocupación · ${pct}%`;
        $('rec-desvio').textContent = d.desvio_min > 0 ? `+${d.desvio_min} min` : (d.desvio_min < 0 ? `${d.desvio_min} min` : 'A tiempo');
        $('pagaron').textContent = d.pasajeros;
        $('recaudado').textContent = d.recaudado;

        const conEspera = d.solicitudes;
        $('esp-paradas').textContent = `${conEspera.length} ${conEspera.length === 1 ? 'parada' : 'paradas'}`;
        $('esp-personas').textContent = `${d.personas_esperando} ${d.personas_esperando === 1 ? 'persona' : 'personas'}`;

        if (d.fin_de_ruta) {
            $('vista-normal').classList.add('oculto'); $('vista-recogida').classList.add('oculto'); $('vista-fin').classList.remove('oculto');
            $('fin-detalle').textContent = `${d.pasajeros} pasajeros pagaron · S/ ${d.recaudado} recaudados`;
            $('nav-dist').textContent = 'FIN DE RUTA'; $('nav-texto').textContent = 'Terminal ' + @json($ruta->destino);
            return;
        }
        if (!s) return;
        $('sig-nombre').textContent = s.nombre;
        $('sig-detalle').textContent = `${MRP.km(s.metros)} · llegada en ${Math.max(1, s.minutos)} min`;
        $('sig-min').textContent = String(Math.max(1, s.minutos)).padStart(2, '0');
        $('nav-dist').textContent = 'EN ' + MRP.km(s.metros).toUpperCase();
        $('nav-texto').textContent = 'Parada: ' + s.nombre;

        const aqui = d.paraderos.find((p) => p.id === s.id);
        if (aqui && aqui.esperan > 0) {
            $('solicitud').classList.remove('oculto');
            $('sol-texto').textContent = `${aqui.esperan} ${aqui.esperan === 1 ? 'pasajero espera' : 'pasajeros esperan'}`;
            $('sol-detalle').textContent = `${s.nombre} · a ${MRP.km(s.metros)}`;
        } else {
            $('solicitud').classList.add('oculto');
        }
    }
    MRP.repetir(() => actualizar().catch(() => {}), 4000);

    // Confirmar recogida en la siguiente parada
    $('btn-recogida').addEventListener('click', async () => {
        if (!ultimo || !ultimo.siguiente) return;
        const s = ultimo.siguiente;
        const r = await MRP.json(URL_RECOGIDA, { method: 'POST', body: { paradero_id: s.id } });
        $('rec-hora').textContent = r.hora;
        $('rec-detalle').textContent = `${r.personas} ${r.personas === 1 ? 'pasajero' : 'pasajeros'} · ${s.nombre}`;
        const prox = ultimo.solicitudes.filter((p) => p.id !== s.id);
        $('rec-resumen').textContent = `${prox.length} PARADAS · ${prox.reduce((a, p) => a + p.esperan, 0)} PERS.`;
        $('rec-lista').innerHTML = prox.length ? prox.map((p) => `<div class="lista-solicitud"><span class="num-ambar">${p.esperan}</span>
            <div class="crece"><b>${p.nombre}</b><div class="xs muted">Esperando el bus</div></div><b class="small">${MRP.km(p.metros)}</b></div>`).join('')
            : '<p class="small muted" style="margin-bottom:10px">No hay más solicitudes por ahora.</p>';
        $('vista-normal').classList.add('oculto'); $('vista-recogida').classList.remove('oculto');
        actualizar();
    });
    $('btn-continuar').addEventListener('click', () => { $('vista-recogida').classList.add('oculto'); $('vista-normal').classList.remove('oculto'); });

    // Ajuste de pasajeros a bordo
    document.querySelectorAll('[data-ajuste]').forEach((b) => b.addEventListener('click', async () => {
        await MRP.json(URL_BAJADAS, { method: 'POST', body: { cantidad: +b.dataset.ajuste } });
        actualizar();
    }));

    // Cobro con QR
    const modal = $('modal-qr');
    let lector = null;
    async function validar(codigo) {
        const caja = $('resultado-qr');
        try {
            const r = await MRP.json(URL_VALIDAR, { method: 'POST', body: { codigo } });
            caja.innerHTML = `<div class="alerta alerta-ok" style="margin:0"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
                <span><b>Pasaje pagado · S/ ${r.monto}</b><br>${r.pasajero} · a bordo: ${r.a_bordo}</span></div>`;
            if (navigator.vibrate) navigator.vibrate(120);
            actualizar();
        } catch (e) {
            caja.innerHTML = `<div class="alerta alerta-error" style="margin:0"><span>${e.message}</span></div>`;
        }
    }
    function abrirQR() {
        modal.classList.remove('oculto');
        $('resultado-qr').innerHTML = '';
        if (window.Html5Qrcode && !lector) {
            lector = new Html5Qrcode('lector');
            let ultimoCodigo = '';
            lector.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (texto) => {
                if (texto === ultimoCodigo) return;
                ultimoCodigo = texto; validar(texto);
                setTimeout(() => { ultimoCodigo = ''; }, 4000);
            }).catch(() => { $('lector-ayuda').textContent = 'No se pudo abrir la cámara. Escribe el código del pasajero.'; });
        }
    }
    function cerrarQR() {
        modal.classList.add('oculto');
        if (lector) { lector.stop().catch(() => {}).finally(() => { lector.clear(); lector = null; }); }
    }
    $('btn-qr').addEventListener('click', abrirQR);
    $('btn-qr-2').addEventListener('click', abrirQR);
    modal.querySelector('[data-cerrar]').addEventListener('click', cerrarQR);
    $('form-codigo').addEventListener('submit', (e) => { e.preventDefault(); const v = e.target.codigo.value.trim(); if (v) validar(v); e.target.reset(); });
    const demo = $('btn-demo-qr');
    if (demo) demo.addEventListener('click', () => validar(demo.dataset.codigo));
});
</script>
@endpush

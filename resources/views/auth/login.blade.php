<!DOCTYPE html>
<html lang="es">
<head>@include('partials.head', ['titulo' => 'Iniciar sesión'])</head>
<body>
<div class="auth">
    <div class="marca"><span class="marca-logo"></span> Mi Ruta <b>Pe.</b></div>
    <h1>Hola de nuevo</h1>
    <p class="muted" style="margin-bottom:22px">Ve dónde viene tu bus, si va lleno y paga sin efectivo.</p>
    @include('partials.alertas')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label class="campo"><span>Correo</span>
            <input class="input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
        </label>
        <label class="campo"><span>Contraseña</span>
            <input class="input" type="password" name="password" required autocomplete="current-password">
        </label>
        <label class="fila small" style="margin:4px 0 16px"><input type="checkbox" name="recordar" style="accent-color:var(--naranja)"> Mantener la sesión iniciada</label>
        <button class="boton boton-oscuro boton-bloque boton-grande">Iniciar sesión</button>
    </form>
    <p class="small" style="text-align:center;margin-top:16px">¿No tienes cuenta? <a href="{{ route('registro') }}" class="fuerte" style="color:var(--naranja-osc)">Regístrate gratis</a></p>

    @if (config('app.demo'))
        <div class="separador" style="margin:26px 0 16px"></div>
        <p class="fuerte small" style="margin-bottom:10px">Entrar rápido para la demostración</p>
        <div class="demo-accesos">
            @foreach (['pasajero' => ['Pasajero', 'Lucía · mapa y pagos'], 'chofer' => ['Chofer', 'Carlos · bus ABC-123'], 'propietario' => ['Dueño', 'Jorge · 3 vehículos'], 'admin' => ['Administrador', 'Toda la flota']] as $rol => [$nombre, $detalle])
                <form method="POST" action="{{ route('demo', $rol) }}">@csrf
                    <button style="width:100%"><b>{{ $nombre }}</b><span>{{ $detalle }}</span></button>
                </form>
            @endforeach
        </div>
        <p class="xs muted" style="margin-top:10px">Todas las cuentas de prueba usan la contraseña <b>demo1234</b>.</p>
    @endif
</div>
</body>
</html>

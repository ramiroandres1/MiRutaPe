<!DOCTYPE html>
<html lang="es">
<head>@include('partials.head', ['titulo' => 'Crear cuenta'])</head>
<body>
<div class="auth">
    <a href="{{ route('login') }}" class="boton-redondo"><x-icono n="flecha-izq"/></a>
    <h1>Crear cuenta</h1>
    <p class="muted" style="margin-bottom:22px">Te creamos una billetera para pagar el pasaje con QR.</p>
    @include('partials.alertas')
    <form method="POST" action="{{ route('registro') }}">
        @csrf
        <label class="campo"><span>Nombre completo</span><input class="input" name="name" value="{{ old('name') }}" required></label>
        <div class="grilla-2">
            <label class="campo"><span>DNI</span><input class="input" name="dni" value="{{ old('dni') }}" inputmode="numeric" maxlength="8" required></label>
            <label class="campo"><span>Celular</span><input class="input" name="telefono" value="{{ old('telefono') }}" inputmode="numeric" maxlength="9" placeholder="Opcional"></label>
        </div>
        <label class="campo"><span>Correo</span><input class="input" type="email" name="email" value="{{ old('email') }}" required></label>
        <label class="campo"><span>Contraseña</span><input class="input" type="password" name="password" minlength="8" required></label>
        <label class="campo"><span>Repite la contraseña</span><input class="input" type="password" name="password_confirmation" minlength="8" required></label>
        <label class="fila small" style="margin:4px 0 16px;align-items:flex-start"><input type="checkbox" name="privacidad" value="1" style="accent-color:var(--naranja);margin-top:3px" {{ old('privacidad') ? 'checked' : '' }}> Acepto la política de privacidad y el uso de mi ubicación para mostrar los buses cercanos.</label>
        <button class="boton boton-oscuro boton-bloque boton-grande">Crear cuenta</button>
    </form>
</div>
</body>
</html>

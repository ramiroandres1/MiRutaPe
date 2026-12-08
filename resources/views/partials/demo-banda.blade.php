{{-- Franja del modo demostración, con un atajo para volver al inicio de sesión y entrar con otro rol. --}}
@if (config('app.demo'))
    <div class="demo-banda">
        <span>MODO DEMOSTRACIÓN · pagos y GPS simulados</span>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button type="submit">Cambiar de usuario</button>
        </form>
    </div>
@endif

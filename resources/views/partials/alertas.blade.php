@if (session('ok'))
    <div class="alerta alerta-ok"><x-icono n="check" class="ico ico-sm"/> <span>{{ session('ok') }}</span></div>
@endif
@if ($errors->any())
    <div class="alerta alerta-error"><x-icono n="info" class="ico ico-sm"/> <span>{{ $errors->first() }}</span></div>
@endif

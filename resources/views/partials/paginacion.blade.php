@if ($paginator->hasPages())
<nav class="paginacion">
    @if ($paginator->onFirstPage())<span class="muted">Anterior</span>@else<a href="{{ $paginator->previousPageUrl() }}">Anterior</a>@endif
    @foreach ($elements as $element)
        @if (is_string($element))<span>{{ $element }}</span>@endif
        @if (is_array($element))
            @foreach ($element as $page => $url)
                @if ($page == $paginator->currentPage())<span class="actual">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
            @endforeach
        @endif
    @endforeach
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Siguiente</a>@else<span class="muted">Siguiente</span>@endif
</nav>
@endif

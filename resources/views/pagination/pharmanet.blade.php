<nav class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3" aria-label="Pagination">
  <p class="small text-muted mb-0">Affichage de {{ $paginator->firstItem() ?? 0 }} à {{ $paginator->lastItem() ?? 0 }} sur {{ $paginator->total() }} résultats</p>
  @if($paginator->hasPages())
  <ul class="pagination mb-0">
    @if($paginator->onFirstPage())<li class="page-item disabled"><span class="page-link" aria-disabled="true">Précédent</span></li>
    @else<li class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a></li>@endif
    @foreach($elements as $element)
      @if(is_string($element))<li class="page-item disabled"><span class="page-link" aria-disabled="true">{{ $element }}</span></li>@endif
      @if(is_array($element))
        @foreach($element as $page => $url)
          @if($page === $paginator->currentPage())<li class="page-item active"><span class="page-link" aria-current="page">{{ $page }}</span></li>
          @else<li class="page-item"><a class="page-link" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a></li>@endif
        @endforeach
      @endif
    @endforeach
    @if($paginator->hasMorePages())<li class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a></li>
    @else<li class="page-item disabled"><span class="page-link" aria-disabled="true">Suivant</span></li>@endif
  </ul>
  @endif
</nav>

@php $ar=app()->getLocale()==='ar'; @endphp
<nav class="table-tools" aria-label="{{ $ar?'التنقل بين الصفحات':'Pagination' }}">
@if($rows->previousPageUrl())<a class="btn" rel="prev" href="{{ $rows->previousPageUrl() }}">{{ $ar?'السابق':'Previous' }}</a>@endif
<span role="status"><bdi dir="ltr">{{ $rows->firstItem()??0 }}–{{ $rows->lastItem()??0 }}</bdi> {{ $ar?'من':'of' }} {{ $rows->total() }}</span>
@if($rows->nextPageUrl())<a class="btn" rel="next" href="{{ $rows->nextPageUrl() }}">{{ $ar?'التالي':'Next' }}</a>@endif
</nav>
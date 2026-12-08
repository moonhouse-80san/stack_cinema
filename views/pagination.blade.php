@if ($cinema_pages > 1)
@php
	$first = max(1, min($cinema_page - 3, $cinema_pages - 6));
	$last = min($cinema_pages, $first + 6);
	$numbers = array_values(array_unique(array_merge([1], range($first, $last), [$cinema_pages])));
	$previous = 0;
@endphp
<nav class="sc-pagination" aria-label="{{ $cinema_pagination_label }}">
	@if ($cinema_page > 1)
	<a class="sc-page-direction" rel="prev" href="{{ getUrl(...array_merge($cinema_pagination_args, ['page', $cinema_page - 1])) }}">이전</a>
	@else
	<span class="sc-page-direction" aria-disabled="true">이전</span>
	@endif
	@foreach ($numbers as $number)
		@if ($previous && $number - $previous > 1)
		<span class="sc-page-gap" aria-hidden="true">…</span>
		@endif
		@if ($number === $cinema_page)
		<span class="sc-page-number" aria-current="page">{{ $number }}</span>
		@else
		<a class="sc-page-number" href="{{ getUrl(...array_merge($cinema_pagination_args, ['page', $number])) }}">{{ $number }}</a>
		@endif
		@php $previous = $number; @endphp
	@endforeach
	@if ($cinema_page < $cinema_pages)
	<a class="sc-page-direction" rel="next" href="{{ getUrl(...array_merge($cinema_pagination_args, ['page', $cinema_page + 1])) }}">다음</a>
	@else
	<span class="sc-page-direction" aria-disabled="true">다음</span>
	@endif
</nav>
@endif

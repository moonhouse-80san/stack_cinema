@load('../../assets/pagination.css')
@load('../../assets/gallery.css')
@load('../../assets/gallery.js')
<section class="sc-gallery" data-sc-gallery data-refresh="{{ $cinema_refresh ? '1' : '0' }}" data-text-color="{{ $cinema_display->text_color }}" style="--sc-text-color:{{ $cinema_display->text_color }}">
	@if ($cinema_can_manage && $cinema_mid)
	<a class="sc-manage-link" href="{{ getUrl('', 'mid', $cinema_mid, 'act', 'dispStack_cinemaManage', 'gallery_page', $cinema_page, 'gallery_category', $cinema_category) }}" aria-label="영상 관리" title="영상 관리"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 6.5a5 5 0 0 0-6.6 6.6L3 18a2.1 2.1 0 0 0 3 3l4.9-4.9a5 5 0 0 0 6.6-6.6l-3 3-3-3z"/></svg></a>
	@endif
	@if ($cinema_display->heading !== '')<h1>{{ $cinema_display->heading }}</h1>@endif
	<p class="sc-source"><img src="{{ \Context::getRequestUri() }}modules/stack_cinema/assets/youtube-icon.svg" width="29" height="20" alt="" style="vertical-align:middle;margin-inline-end:6px">YouTube</p>
	@if ($cinema_display->categories && $cinema_categories)
	<nav class="sc-category-nav" aria-label="영상 카테고리">
		<a href="{{ getUrl('sc_category', '', 'page', '') }}" @if ($cinema_category === '')aria-current="page"@endif>전체 <span>{{ number_format(array_sum($cinema_category_counts)) }}</span></a>
		@foreach ($cinema_categories as $category_item)
		<a href="{{ getUrl('sc_category', $category_item->category_id, 'page', '') }}" @if ($cinema_category === $category_item->category_id)aria-current="page"@endif>{{ $category_item->title }} <span>{{ number_format($cinema_category_counts[$category_item->category_id] ?? 0) }}</span></a>
		@endforeach
		@if (!empty($cinema_category_counts['']) || $cinema_category === 'unclassified')<a href="{{ getUrl('sc_category', 'unclassified', 'page', '') }}" @if ($cinema_category === 'unclassified')aria-current="page"@endif>미분류 <span>{{ number_format($cinema_category_counts[''] ?? 0) }}</span></a>@endif
	</nav>
	@endif
	@if (!$cinema_rows)
	<p data-sc-empty>등록된 영상이 없습니다.</p>
	@else
	@php $cinema_frame_src = \Context::getRequestUri() . ($cinema_display->frame_file !== '' ? 'files/stack_cinema/' . $cinema_display->frame_file : 'modules/stack_cinema/assets/tv-frame.png'); @endphp
	<div class="sc-grid" data-cover-ratio="{{ $cinema_display->cover_ratio }}" data-frame="{{ $cinema_display->thumb_frame ? '1' : '0' }}" style="--sc-columns:{{ $cinema_display->columns }};--sc-mobile-columns:{{ $cinema_display->mobile_columns }};--sc-card-width:{{ $cinema_display->width ? $cinema_display->width . 'px' : 'none' }};--sc-frame-ratio:{{ $cinema_display->frame_w }}/{{ $cinema_display->frame_h }};--sc-win-l:{{ number_format($cinema_display->frame_left, 2, '.', '') }}%;--sc-win-t:{{ number_format($cinema_display->frame_top, 2, '.', '') }}%;--sc-win-w:{{ number_format($cinema_display->frame_width, 2, '.', '') }}%;--sc-win-h:{{ number_format($cinema_display->frame_height, 2, '.', '') }}%;--sc-frame-z:{{ $cinema_display->frame_over ? 2 : 0 }};--sc-win-fit:{{ $cinema_display->frame_file !== '' ? 'cover' : 'contain' }};--sc-win-radius:{{ $cinema_display->frame_file !== '' ? '0' : '3%/4.5%' }}">
		@foreach ($cinema_rows as $video)
		<article class="sc-card">
			<button type="button" data-sc-video="{{ $video->video_id }}" data-sc-title="{{ $video->title }}" data-sc-playback-ratio="{{ $video->playback_ratio === 'shorts' ? 'shorts' : 'video' }}" aria-label="{{ $video->title }}">
				<span class="sc-cover">
					@if ($cinema_display->thumb_frame)<img class="sc-tv-frame" src="{{ $cinema_frame_src }}" alt="" width="{{ $cinema_display->frame_w }}" height="{{ $cinema_display->frame_h }}">@endif
					@if ($video->thumbnail)
					<img src="{{ $video->thumbnail }}" alt="" loading="lazy" width="320" height="180">
					@endif
					@if ($cinema_display->duration)<span class="sc-duration">{{ \Rhymix\Modules\Stack_cinema\Models\Gallery::duration((int) $video->duration) }}</span>@endif
				</span>
				@if ($cinema_display->title)<strong>{{ $video->title }}</strong>@endif
			</button>
			@php
				$cinema_alias = $cinema_display->aliases[$video->channel_id] ?? '';
				if ($video->manual && $cinema_alias === '')
				{
					$cinema_alias = $video->channel_title;
				}
				$cinema_show_alias = $cinema_display->name && $cinema_alias !== ''
					&& !($video->manual && $cinema_display->channel && $cinema_alias === $video->channel_title);
			@endphp
			@if ($cinema_display->channel || $cinema_show_alias || $cinema_display->date || ($cinema_display->views && $video->view_count !== null))
			<div class="sc-meta">
				@if ($cinema_display->channel)<span>{{ $video->channel_title }}</span>@endif
				@if ($cinema_show_alias)<span>{{ $cinema_alias }}</span>@endif
				@if ($cinema_display->date)<time datetime="{{ date('Y-m-d', (int) $video->published) }}">{{ date('Y.m.d', (int) $video->published) }}</time>@endif
				@if ($cinema_display->views && $video->view_count !== null)<span class="sc-views">{{ \Rhymix\Modules\Stack_cinema\Models\Gallery::views((int) $video->view_count) }}</span>@endif
			</div>
			@endif
		</article>
		@endforeach
	</div>
	@endif
	@php
		$cinema_pagination_label = '영상 목록 페이지';
		$cinema_pagination_args = $cinema_mid
			? ['', 'mid', $cinema_mid, 'sc_category', $cinema_category]
			: ['', 'module', 'stack_cinema', 'act', 'dispStack_cinemaGallery', 'sc_category', $cinema_category];
	@endphp
	@include ('^/modules/stack_cinema/views/pagination')
	<dialog class="sc-player" aria-labelledby="sc-video-title">
		<header><h2 id="sc-video-title"></h2><button type="button" data-sc-close aria-label="닫기">×</button></header>
		<div class="sc-frame"></div>
		<div class="sc-recovery" data-sc-recovery hidden>
			<span role="status"></span>
			<button type="button">재생 다시 시도</button>
		</div>
		<footer>
			<button type="button" data-sc-theater aria-pressed="false" aria-label="영화관 모드" title="영화관 모드"><span class="sc-size-icon" aria-hidden="true"></span></button>
		</footer>
	</dialog>
</section>

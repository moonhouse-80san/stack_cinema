@php
	$member_access = \Rhymix\Modules\Stack_cinema\Models\Access::class;
@endphp
@if ($cinema_tab === 'videos')
<div class="sc-stat-row"><div class="sc-stat"><span>전체 영상</span><strong>{{ number_format($cinema_count) }}개</strong></div><div class="sc-stat"><span>연결된 채널</span><strong>{{ count($cinema_sources) }}개</strong></div><div class="sc-stat sc-stat-page"><span>페이지당 표시</span><select aria-label="페이지당 표시 요약" data-sc-summary-page>
	@foreach ($cinema_page_sizes as $size)<option value="{{ $size ?: 'all' }}" @selected($cinema_page_size === $size)>{{ $size === 24 ? '24개 (기본)' : ($size ? $size . '개' : '전체') }}</option>@endforeach
	</select></div></div>
	
<section class="sc-panel"><h2>내 영상 관리</h2><p>본인이 등록한 영상만 표시합니다. 다른 등록자의 채널에서도 사용하는 영상의 공통 속성은 관리자만 변경할 수 있습니다.</p>
@if ($cinema_grants['manual_add'])
<form class="sc-toolbar sc-manual-add" data-sc-form="manual_add" method="post"><label class="sc-field sc-grow">개별 영상 추가<input name="video_url" required maxlength="500" placeholder="https://www.youtube.com/watch?v=…"></label>
@if ($cinema_grants['video_category'])<label class="sc-field">카테고리<select name="category_id"><option value="">미분류</option>@foreach ($cinema_categories as $cat)<option value="{{ $cat->category_id }}">{{ $cat->title }}</option>@endforeach</select></label>@endif
<button class="x_btn x_btn-primary" type="submit" @disabled(!$cinema_has_key)>영상 추가</button><small>외부 재생이 허용된 공개 영상만 추가할 수 있습니다. 공개일 순서로 표시합니다.</small></form>
<dialog data-sc-remove-dialog aria-labelledby="sc-remove-title"><form method="dialog"><h2 id="sc-remove-title">개별 등록 삭제</h2><p><strong data-sc-remove-name></strong></p><p>개별 등록을 삭제합니다. 다른 등록 경로가 없는 영상은 분류, 재생 비율, 노출 상태와 등록자 정보도 삭제됩니다. 채널에서 수집 중인 영상과 YouTube 원본은 유지됩니다.</p><div class="sc-actions"><button class="x_btn" value="cancel">취소</button><button class="x_btn" value="remove">개별 등록 삭제</button></div></form></dialog>
@endif
<form class="sc-toolbar" action="{{ getUrl('') }}" method="get">
			<input type="hidden" name="module" value="{{ $cinema_route_module }}">
			@if ($cinema_embedded)<input type="hidden" name="mid" value="{{ $cinema_manage_mid }}"><input type="hidden" name="gallery_page" value="{{ $cinema_return_page }}"><input type="hidden" name="gallery_category" value="{{ $cinema_return_category }}">@endif
			<input type="hidden" name="act" value="{{ $cinema_route_act }}">
			<label class="sc-field">채널<select name="channel" aria-label="채널">
				<option value="">모든 채널</option>
				<option value="manual" @selected($cinema_channel === 'manual')>개별 등록</option>
				@foreach ($cinema_sources as $source)
				<option value="{{ $source->channel_id }}" @selected($cinema_channel === $source->channel_id)>{{ $source->title }}</option>
				@endforeach
			</select></label>
			<label class="sc-field">노출 상태<select name="state" aria-label="노출 상태">
				<option value="">모든 상태</option>
				<option value="visible" @selected($cinema_state === 'visible')>노출</option>
				<option value="hidden" @selected($cinema_state === 'hidden')>노출 제외</option>
			</select></label>
			<label class="sc-field">카테고리<select name="category"><option value="">전체</option><option value="unclassified" @selected($cinema_category === 'unclassified')>미분류</option>@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}" @selected($cinema_category === $category_option->category_id)>{{ $category_option->title }}</option>@endforeach</select></label>
			<label class="sc-field sc-grow">제목 검색<input type="search" name="q" value="{{ $cinema_term }}" placeholder="제목 검색" aria-label="제목 검색"></label>
			<label class="sc-field sc-page-size-filter">페이지당 표시
				<select name="per_page" data-sc-page-size>
					@foreach ($cinema_page_sizes as $size)
					<option value="{{ $size ?: 'all' }}" @selected($cinema_page_size === $size)>{{ $size === 24 ? '24개 (기본)' : ($size ? $size . '개' : '전체') }}</option>
					@endforeach
				</select>
			</label>
			<button class="x_btn x_btn-primary" type="submit">검색</button>
		</form>
<div class="sc-actions sc-list-toolbar"><span data-sc-selection>0개 선택</span>@if ($cinema_grants['video_visibility'])<div class="sc-actions"><button class="x_btn" type="button" data-sc-operation="hide" disabled>노출 제외</button><button class="x_btn" type="button" data-sc-operation="show" disabled>다시 노출</button></div>@endif</div>
@if ($cinema_grants['video_category'])<div class="sc-actions sc-category-batch"><label class="sc-field">카테고리 일괄 변경<select data-sc-batch-category><option value="">미분류</option>@foreach ($cinema_categories as $cat)<option value="{{ $cat->category_id }}">{{ $cat->title }}</option>@endforeach</select></label><button class="x_btn" type="button" data-sc-operation="category_assign" disabled>분류 적용</button></div>@endif
@if (!$cinema_rows)<p class="sc-empty">{{ $cinema_channel || $cinema_state || $cinema_category || $cinema_term ? '조건에 맞는 본인 등록 영상이 없습니다.' : '표시할 본인 등록 영상이 없습니다.' }}</p>@else
<div class="x_table-wrap sc-table" tabindex="0" role="region" aria-label="내 영상 목록"><table class="x_table"><thead><tr><th><input type="checkbox" data-sc-all aria-label="이 페이지 선택 가능한 영상 전체 선택"></th><th>영상</th><th>카테고리</th><th>재생 비율</th><th>노출 상태</th></tr></thead><tbody>
@foreach ($cinema_rows as $video)
@php
	$member_video_editable = \Rhymix\Modules\Stack_cinema\Models\Access::canVideo($video->video_id);
@endphp
<tr><td><input type="checkbox" data-sc-id value="{{ $video->video_id }}" aria-label="{{ $video->title }} 선택" @disabled(!$member_video_editable || (!$cinema_grants['video_category'] && !$cinema_grants['video_visibility']))></td><td><div class="sc-video-cell">@if ($video->thumbnail)<img src="{{ $video->thumbnail }}" width="96" height="54" alt="" loading="lazy">@endif<div><a class="sc-video-title" href="https://www.youtube.com/watch?v={{ $video->video_id }}" target="_blank" rel="noopener">{{ $video->title }}</a> @php $cinema_registrant_type = 'video'; $cinema_registrant_id = $video->video_id; @endphp @include ('^/modules/stack_cinema/views/admin/registrant')<small>{{ $video->channel_title }} / {{ date('Y.m.d', (int) $video->published) }}</small>@if (!$member_video_editable)<small>공유 영상 / 공통 속성은 관리자만 변경</small>@endif @if ($video->manual && $cinema_grants['manual_add'])<button class="sc-row-remove" type="button" data-sc-operation="manual_remove" data-video="{{ $video->video_id }}" data-video-title="{{ $video->title }}">개별 등록 삭제</button>@endif</div></div></td>
<td><select data-sc-video-category data-video="{{ $video->video_id }}" aria-label="{{ $video->title }} 카테고리" @disabled(!$cinema_grants['video_category'] || !$member_video_editable)><option value="" @selected($video->category_id === '')>미분류</option>@foreach ($cinema_categories as $cat)<option value="{{ $cat->category_id }}" @selected($cat->category_id === $video->category_id)>{{ $cat->title }}</option>@endforeach</select></td>
<td><select data-sc-playback-ratio data-video="{{ $video->video_id }}" aria-label="{{ $video->title }} 재생 비율" @disabled(!$cinema_grants['video_ratio'] || !$member_video_editable)><option value="video" @selected($video->playback_ratio !== 'shorts')>동영상 (16:9)</option><option value="shorts" @selected($video->playback_ratio === 'shorts')>쇼츠 (9:16)</option></select></td><td><span class="sc-tag">{{ $video->hidden ? '노출 제외' : (!$video->enabled ? '채널 중지' : (!$video->embeddable ? '임베드 불가' : '노출')) }}</span></td></tr>
@endforeach
</tbody></table></div>@endif
@php
	$cinema_pagination_label = '내 영상 페이지';
	$cinema_pagination_args = array_merge($cinema_route, ['tab', '', 'channel', $cinema_channel, 'state', $cinema_state, 'category', $cinema_category, 'q', $cinema_term, 'per_page', $cinema_page_size ?: 'all']);
@endphp
@include ('^/modules/stack_cinema/views/pagination')
</section>
@elseif ($cinema_tab === 'channels')
<section class="sc-panel"><h2>내 채널 관리</h2><p>본인이 등록한 채널만 관리할 수 있습니다. 채널 추가 후 수집 설정 화면에서 허용된 조건과 분류를 확인한 뒤 설정 저장 후 수집을 눌러야 영상을 가져옵니다.</p>
<form class="sc-toolbar" data-sc-form="add" method="post"><label class="sc-field sc-grow">채널 URL, @핸들 또는 채널 ID<input name="channel_input" required maxlength="500" placeholder="@핸들"></label>
@if ($cinema_grants['collection_target'])
<label class="sc-field">수집 대상<select name="target"><option value="uploads">전체 업로드</option>@if ($cinema_grants['playlist_collect'])<option value="playlists">재생목록 선택</option>@endif</select></label><label class="sc-field">쇼츠 처리<select name="shorts"><option value="include">쇼츠 포함</option><option value="exclude">쇼츠 제외</option></select></label><label class="sc-field">등록 방식<select name="registration"><option value="auto">자동 등록</option><option value="selected">선택 영상만 등록</option></select></label>
@endif
@if ($cinema_grants['collection_category'])<label class="sc-field">새 영상 기본 카테고리<select name="default_category"><option value="">미분류</option>@foreach ($cinema_categories as $cat)<option value="{{ $cat->category_id }}">{{ $cat->title }}</option>@endforeach</select></label>@endif
<button class="x_btn x_btn-primary" type="submit" @disabled(!$cinema_has_key)>채널 추가</button></form>
@if (!$cinema_sources)<p class="sc-empty">본인이 등록한 채널이 없습니다.</p>@endif
<div class="sc-channel-grid">@foreach ($cinema_sources as $source)<article class="sc-channel-card"><h3>{{ $source->title }} @php $cinema_registrant_type = 'channel'; $cinema_registrant_id = $source->channel_id; @endphp @include ('^/modules/stack_cinema/views/admin/registrant')</h3><small>{{ $source->channel_id }}</small><p>수집 영상 {{ number_format((int) $source->video_count) }}개 / {{ !$source->enabled ? '중지' : (!empty($source->setup_pending) ? '수집 설정 대기' : '사용 중') }}</p>@if ($source->last_error)<p class="sc-error">{{ $source->last_error }}</p>@endif<div class="sc-actions"><a class="x_btn" href="{{ getUrl('tab', 'collection', 'source', $source->channel_id, 'page', '') }}">수집 설정</a><button class="x_btn" @disabled(!empty($source->setup_pending)) data-sc-operation="sync" data-channel="{{ $source->channel_id }}">영상 갱신</button><button class="x_btn" data-sc-operation="{{ $source->enabled ? 'disable' : 'enable' }}" data-channel="{{ $source->channel_id }}">{{ $source->enabled ? '중지' : '다시 사용' }}</button><button class="x_btn" data-sc-operation="channel_remove" data-channel="{{ $source->channel_id }}" data-channel-title="{{ $source->title }}">삭제</button></div></article>@endforeach</div></section>
@elseif ($cinema_tab === 'display')
@if ($cinema_grants['channel_alias'])<section class="sc-panel"><h2>내 채널 표시 이름</h2><p>본인 채널의 표시 이름만 바꿀 수 있습니다. 갤러리 전체 화면 설정은 관리자만 변경할 수 있습니다.</p>@foreach ($cinema_sources as $source)<form class="sc-toolbar" data-sc-form="alias" method="post"><input type="hidden" name="channel_id" value="{{ $source->channel_id }}"><label class="sc-field sc-grow">{{ $source->title }} 표시 이름<input name="alias" maxlength="80" value="{{ $cinema_display->aliases[$source->channel_id] ?? '' }}"></label><button class="x_btn" type="submit">표시 이름 저장</button></form>@endforeach @if (!$cinema_sources)<p class="sc-empty">본인 등록 채널이 없습니다.</p>@endif</section>@endif
@if ($cinema_grants['category_manage'])
<section class="sc-panel"><h2>카테고리 관리</h2><p>본인 카테고리의 이름, 순서와 삭제를 관리합니다. 순서는 본인 카테고리끼리 변경하며 다른 등록자가 사용하는 카테고리는 삭제할 수 없습니다.</p><form class="sc-toolbar" data-sc-form="category_save" method="post"><label class="sc-field sc-grow">새 카테고리 이름<input name="category_title" maxlength="80" required></label><button class="x_btn x_btn-primary" type="submit">카테고리 추가</button></form>
@php
	$member_category_ids = \Rhymix\Modules\Stack_cinema\Models\Categories::ownedIds($cinema_categories, $cinema_member);
@endphp
@foreach ($cinema_categories as $cat)
@php
	$member_own_category = $member_access::owner('category', $cat->category_id) === $cinema_member;
	$member_category_position = array_search($cat->category_id, $member_category_ids, true);
@endphp
<div class="sc-category-row"><form class="sc-toolbar" data-sc-form="category_save" method="post"><input type="hidden" name="category_id" value="{{ $cat->category_id }}"><label class="sc-field sc-grow">{{ $member_own_category ? '내 카테고리' : '다른 등록자의 카테고리 / 수정 불가' }}<input name="category_title" value="{{ $cat->title }}" required maxlength="80" @disabled(!$member_own_category)></label><button class="x_btn" type="submit" @disabled(!$member_own_category)>이름 저장</button></form>
<div class="sc-actions"><button class="x_btn" type="button" data-sc-operation="category_change" data-category="{{ $cat->category_id }}" data-direction="up" aria-label="{{ $cat->title }} 위로 이동" @disabled(!$member_own_category || $member_category_position === 0)>위로</button><button class="x_btn" type="button" data-sc-operation="category_change" data-category="{{ $cat->category_id }}" data-direction="down" aria-label="{{ $cat->title }} 아래로 이동" @disabled(!$member_own_category || $member_category_position === count($member_category_ids) - 1)>아래로</button><button class="x_btn" type="button" data-sc-operation="category_change" data-category="{{ $cat->category_id }}" data-direction="delete" data-category-title="{{ $cat->title }}" @disabled(!$member_own_category)>삭제</button></div></div>
@endforeach</section>@endif
@elseif ($cinema_tab === 'collection')
@include ('^/modules/stack_cinema/views/admin/collection')
@endif

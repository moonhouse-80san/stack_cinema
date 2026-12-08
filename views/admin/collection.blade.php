<section class="sc-panel">
	<div class="sc-collection-title"><h2>채널별 수집 설정</h2><button type="button" class="sc-api-help-button" data-sc-collection-help aria-label="채널별 수집 설정 안내" title="채널별 수집 설정 안내">!</button></div>
	<dialog class="sc-api-help" data-sc-collection-dialog aria-labelledby="sc-collection-help-title">
		<header><h2 id="sc-collection-help-title">채널별 수집 설정 안내</h2><button type="button" data-sc-collection-close aria-label="안내 닫기">×</button></header>
		<h3>채널 수집 간격 설정</h3><p>30분, 1시간, 2시간, 6시간, 12시간, 24시간 중 선택합니다. 신규 채널은 2시간, 기존 채널은 종전 30분을 유지합니다. 설정 저장 후 수집을 누르면 현재 수집을 시작하고 완료 시 선택한 간격으로 다음 갱신을 예약합니다. 방문이 없으면 실행이 늦어지며 수동 갱신과 오류 재시도는 별도로 실행됩니다. 회원은 채널 등록 권한과 별도 채널 수집 간격 설정 권한이 있어야 본인 채널의 간격을 변경할 수 있습니다.</p><h3>설정 순서</h3><p>새 채널은 정보를 등록한 뒤 이 화면으로 이동하며, 설정 저장 후 수집을 누르기 전까지 영상을 가져오지 않습니다.</p>
		<ol><li>설정할 채널을 고르고 ‘채널 선택’을 누릅니다.</li><li>수집 대상, 쇼츠 처리, 등록 방식과 새 영상 기본 카테고리를 지정합니다.</li><li>재생목록 대상이면 ‘재생목록 조회’를 누르고 원하는 목록을 체크합니다. 필요하면 목록별 카테고리와 우선순위도 지정합니다.</li><li>‘설정 저장 후 수집’을 누릅니다. 선택 등록 방식이면 아래 수집 영상에서 원하는 영상을 체크하고 ‘영상 등록’을 누릅니다.</li></ol>
		<h3>수집 대상과 등록 방식</h3>
		<ul><li><strong>전체 업로드:</strong> 재생목록으로 분류하지 않은 공개 영상까지 수집합니다.</li><li><strong>선택한 재생목록만:</strong> 체크한 공개 재생목록의 영상만 수집합니다. 선택하지 않은 목록과 그 밖의 영상은 포함하지 않습니다.</li><li><strong>쇼츠 제외:</strong> 쇼츠를 공개 대상에서 제외합니다. 3분 이하 미판별 영상은 유형 확인 전까지 공개하지 않으므로 아래 목록에서 일반 영상 또는 쇼츠로 지정해 주세요. 재생창 비율 설정과는 별개입니다.</li><li><strong>자동 등록:</strong> 조건에 맞는 새 영상을 자동으로 등록합니다. <strong>선택 영상만 등록:</strong> 수집한 후보 중 관리자가 직접 등록한 영상만 공개 대상이 됩니다.</li></ul>
		<h3>채널 기본 카테고리와 재생목록별 카테고리</h3>
		<p>홈페이지 카테고리는 YouTube 재생목록과 별개입니다. ‘웹 보기 설정 → 카테고리 관리’에서 만들고, 영상 관리에서 개별 또는 일괄 분류할 수 있습니다.</p>
		<ul><li><strong>새 영상 기본 카테고리:</strong> 이 채널에서 이후 처음 발견하는 영상의 기본 분류입니다. 변경해도 기존 영상의 분류는 바뀌지 않습니다.</li><li><strong>재생목록별 새 영상 카테고리:</strong> ‘채널 기본값 사용’은 채널의 기본 분류를 따릅니다. 특정 카테고리를 고르면 그 목록의 새 영상에 우선 적용하며, ‘미분류’를 고르면 채널 기본값과 관계없이 미분류로 등록합니다.</li><li><strong>우선순위:</strong> 숫자가 작은 목록부터 수집합니다. 같은 영상이 여러 목록에 있으면 먼저 발견한 목록의 분류를 적용합니다. 모두 1000처럼 숫자가 같으면 재생목록 ID 순서로 처리하며 화면의 카드 순서나 제목 순서가 아닙니다.</li><li>이미 분류된 영상은 미분류로 지정된 경우를 포함해 기존 분류를 유지합니다. 채널 기본값, 목록별 분류 또는 우선순위를 바꿔도 기존 영상에 소급 적용하지 않습니다. 기존 영상은 영상 관리에서 변경해 주세요.</li></ul>
		<h3>조회, 저장과 갱신의 차이</h3>
		<ul><li><strong>재생목록 조회:</strong> 공개 목록의 제목, 썸네일과 영상 수를 확인합니다. 수집 설정을 저장하거나 영상을 수집하지 않습니다.</li><li><strong>설정 저장 후 수집:</strong> 현재 선택한 조건과 분류를 저장하고 수집을 시작합니다.</li><li><strong>영상 갱신 / 수집 계속:</strong> 저장된 설정으로 갱신하거나 중단된 수집을 이어갑니다. 아직 저장하지 않은 화면의 변경 사항은 적용하지 않습니다.</li></ul>
		<h3>등록 해제와 노출 제외</h3>
		<p>‘등록 해제’한 영상은 자동 갱신하거나 수집 조건을 바꿔도 해제 상태를 유지합니다. 다시 포함하려면 직접 ‘영상 등록’을 누르세요. 영상 관리의 ‘노출 제외’는 등록 상태와 별개이므로 등록하더라도 노출 제외 상태이면 갤러리에 보이지 않습니다.</p>
		<p>수집 영상 제목 옆 배지는 저장된 조건을 표시합니다. ‘새 영상 기본’ 배지는 전체 영상의 현재 분류를 뜻하지 않습니다. 재생목록별 분류 개수는 선택한 목록 중 채널 기본값과 별도로 분류를 지정한 목록 수입니다.</p>
		<p>갤러리 방문 시 갱신 간격이 지난 채널을 갱신합니다. 방문이 없으면 자동 갱신이 지연될 수 있으며 관리자 화면에서 직접 갱신할 수 있습니다. 중지한 채널은 채널 관리에서 다시 사용으로 전환하세요.</p>
	</dialog>
	@if (!$cinema_source_id)
	<p>채널 관리에서 채널을 먼저 등록하세요.</p>
	@else
	<form method="get" action="{{ getUrl('') }}" class="sc-toolbar">
		<input type="hidden" name="module" value="{{ $cinema_route_module }}"><input type="hidden" name="act" value="{{ $cinema_route_act }}"><input type="hidden" name="tab" value="collection">
		@if ($cinema_embedded)<input type="hidden" name="mid" value="{{ $cinema_manage_mid }}"><input type="hidden" name="gallery_page" value="{{ $cinema_return_page }}"><input type="hidden" name="gallery_category" value="{{ $cinema_return_category }}">@endif
		<label class="sc-field sc-grow">설정할 채널<select name="source">
			@foreach ($cinema_sources as $collection_source)
			<option value="{{ $collection_source->channel_id }}" @selected($cinema_source_id === $collection_source->channel_id)>{{ $collection_source->title }}</option>
			@endforeach
		</select></label><button type="submit" class="x_btn">채널 선택</button>
	</form>
	@if ($cinema_setup_pending)<p class="sc-muted">수집 설정 대기 중입니다. 재생목록과 카테고리를 먼저 설정하고 ‘설정 저장 후 수집’을 눌러 주세요. 저장 전에는 자동 갱신과 영상 갱신으로 수집하지 않습니다.</p>@endif
	<form data-sc-form="collection_save" method="post">
		<input type="hidden" name="channel_id" value="{{ $cinema_source_id }}">
		<div class="sc-toolbar sc-collection-options"><label class="sc-field sc-grow">수집 대상<select name="target" @disabled(!$cinema_is_admin && !$cinema_grants['collection_target'])>
				<option value="uploads" @selected($cinema_policy->target === 'uploads')>전체 업로드 (미분류 영상 포함)</option>
				<option value="playlists" @disabled(!$cinema_is_admin && !$cinema_grants['playlist_collect'] && $cinema_policy->target !== 'playlists') @selected($cinema_policy->target === 'playlists')>선택한 재생목록만</option>
			</select></label>
			<label class="sc-field sc-grow">쇼츠 처리<select name="shorts" @disabled(!$cinema_is_admin && !$cinema_grants['collection_target'])>
				<option value="include" @selected($cinema_policy->shorts === 'include')>쇼츠 포함</option>
				<option value="exclude" @selected($cinema_policy->shorts === 'exclude')>쇼츠 제외</option>
			</select></label>
			<label class="sc-field sc-grow">등록 방식<select name="registration" @disabled(!$cinema_is_admin && !$cinema_grants['collection_target'])>
				<option value="auto" @selected($cinema_policy->registration === 'auto')>자동 등록</option>
				<option value="selected" @selected($cinema_policy->registration === 'selected')>선택 영상만 등록</option>
			</select></label>
		</div>
		<div class="sc-collection-options">
		<label class="sc-field sc-grow">채널 수집 간격 설정<select name="interval" @disabled(!$cinema_is_admin && !$cinema_grants['collection_interval'])>@foreach (\Rhymix\Modules\Stack_cinema\Models\Collection::INTERVALS as $interval_seconds => $interval_label)<option value="{{ $interval_seconds }}" @selected(\Rhymix\Modules\Stack_cinema\Models\Collection::interval($cinema_source_id) === $interval_seconds)>{{ $interval_label }}</option>@endforeach</select></label>
		<label class="sc-field sc-grow">새 영상 기본 카테고리<select name="default_category" @disabled(!$cinema_is_admin && !$cinema_grants['collection_category'])><option value="">미분류</option>@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}" @selected($cinema_default_category === $category_option->category_id)>{{ $category_option->title }}</option>@endforeach</select></label>
		</div>
		<p class="sc-muted">쇼츠 제외 시 3분 이하 미판별 영상은 공개하지 않고 유형 확인을 기다립니다. 아래에서 일반 영상 또는 쇼츠로 지정하세요. 재생 비율 설정과는 별개입니다.</p>
		<div data-sc-playlist-section @if ($cinema_policy->target !== 'playlists')hidden@endif>
		<div class="sc-actions sc-list-toolbar"><h3>공개 재생목록</h3><button type="button" class="x_btn" @disabled(!$cinema_is_admin && !$cinema_grants['playlist_collect']) data-sc-operation="playlist_fetch" data-channel="{{ $cinema_source_id }}">재생목록 조회</button></div>
		<p class="sc-muted">채널의 공개 재생목록을 확인합니다. 영상은 수집하지 않습니다. 선택한 목록의 새 영상 카테고리를 지정할 수 있습니다. 숫자가 작은 우선순위부터 수집하며 같은 숫자는 재생목록 ID 순서입니다. 중복 영상은 먼저 발견된 목록의 분류를 적용하고 기존 영상 분류는 유지합니다.</p>
		@if ($cinema_playlists)
		<div class="sc-playlist-grid">
			@foreach ($cinema_playlists as $collection_playlist)
			@php
				$playlist_rule = $cinema_playlist_rules[$collection_playlist->playlist_id] ?? null;
				$playlist_position = array_search($collection_playlist->playlist_id, $cinema_playlist_ids, true);
				$playlist_priority = $playlist_rule->priority ?? 1000;
			@endphp
			<div class="sc-playlist-card">
				<label class="sc-playlist-choice"><input type="checkbox" name="playlist_choice" @disabled(!$cinema_is_admin && !$cinema_grants['playlist_collect']) value="{{ $collection_playlist->playlist_id }}" @checked(in_array($collection_playlist->playlist_id, $cinema_playlist_ids, true))>
				@if ($collection_playlist->thumbnail)<img src="{{ $collection_playlist->thumbnail }}" width="96" height="54" alt="" loading="lazy">@endif
				<span><strong>{{ $collection_playlist->title }}</strong><small>{{ number_format((int) $collection_playlist->item_count) }}개 / {{ date('Y.m.d', (int) $collection_playlist->seen_at) }} 조회</small></span></label>
				<div class="sc-playlist-classification"><label class="sc-field">새 영상 카테고리<select data-sc-locked="{{ !$cinema_is_admin && !$cinema_grants['playlist_category'] ? '1' : '0' }}" data-sc-playlist-category data-playlist="{{ $collection_playlist->playlist_id }}" aria-label="{{ $collection_playlist->title }} 새 영상 카테고리">
					<option value="" @selected(($playlist_rule->category_id ?? '') === '')>채널 기본값 사용</option><option value="unclassified" @selected(($playlist_rule->category_id ?? '') === 'unclassified')>미분류</option>
					@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}" @selected(($playlist_rule->category_id ?? '') === $category_option->category_id)>{{ $category_option->title }}</option>@endforeach
				</select></label><label class="sc-field">우선순위<input data-sc-locked="{{ !$cinema_is_admin && !$cinema_grants['playlist_category'] ? '1' : '0' }}" data-sc-playlist-priority data-playlist="{{ $collection_playlist->playlist_id }}" type="number" min="1" max="1000" step="1" required value="{{ $playlist_priority }}" aria-label="{{ $collection_playlist->title }} 우선순위"></label></div>
			</div>
			@endforeach
		</div>
		@else
		<p class="sc-empty">재생목록 조회를 누르면 이 채널의 공개 재생목록이 표시됩니다.</p>
		@endif
		<p class="sc-muted">재생목록 영상 수에는 비공개 영상, 삭제된 영상 또는 외부 재생이 허용되지 않은 영상이 포함될 수 있어 실제 등록 수와 다를 수 있습니다. 선택하지 않은 목록과 미분류 영상은 ‘재생목록만’ 대상에 포함되지 않습니다.</p>
		</div>
		<div class="sc-actions"><button type="submit" class="x_btn x_btn-primary">설정 저장 후 수집</button><button type="button" class="x_btn" @disabled($cinema_setup_pending) data-sc-operation="sync" data-channel="{{ $cinema_source_id }}">{{ $cinema_collection_pending ? '수집 계속' : '영상 갱신' }}</button></div>
		<p class="sc-muted">설정 저장 후 수집은 현재 선택을 저장하고 수집을 시작합니다. {{ $cinema_collection_pending ? '수집 계속은 저장된 설정으로 남은 영상을 가져옵니다.' : '영상 갱신은 저장된 설정으로 영상을 갱신합니다.' }}</p>
		<p class="sc-muted">수집이 모두 성공하면 대상 목록이 교체됩니다. 대상에서 빠진 영상은 공개 대상에서 제외되며 개별 등록, 기존 등록 승인과 노출 제외 설정은 유지됩니다. 중지된 채널은 채널 관리에서 다시 사용을 선택하세요.</p>
	</form>
	@endif
</section>
@if ($cinema_source_id)
<section class="sc-panel">
	<div class="sc-collection-heading">
		<h2>수집 영상 <small class="sc-tag">{{ number_format($cinema_count) }}개</small></h2>
		<div class="sc-condition-badges" aria-label="저장된 수집 조건">
			<span class="sc-condition-badge" data-condition="target">{{ $cinema_policy->target === 'playlists' ? '재생목록 ' . count($cinema_playlist_ids) . '개' : '전체 업로드' }}</span>
			<span class="sc-condition-badge" data-condition="shorts">{{ $cinema_policy->shorts === 'exclude' ? '쇼츠 제외' : '쇼츠 포함' }}</span>
			<span class="sc-condition-badge" data-condition="registration">{{ $cinema_policy->registration === 'selected' ? '선택 등록' : '자동 등록' }}</span>
			@php
				$category_names = array_column($cinema_categories ?? [], 'title', 'category_id');
				$default_category_name = $category_names[$cinema_default_category ?? ''] ?? '미분류';
				$playlist_override_count = 0;
				foreach ($cinema_playlist_ids as $playlist_id)
				{
					if (($cinema_playlist_rules[$playlist_id]->category_id ?? '') !== '') $playlist_override_count++;
				}
			@endphp
			<span class="sc-condition-badge">{{ \Rhymix\Modules\Stack_cinema\Models\Collection::INTERVALS[\Rhymix\Modules\Stack_cinema\Models\Collection::interval($cinema_source_id)] }} 간격</span>
			<span class="sc-condition-badge sc-default-badge" title="새 영상 기본: {{ $default_category_name }}">새 영상 기본: {{ $default_category_name }}</span>
			@if ($cinema_policy->target === 'playlists')<span class="sc-condition-badge" title="선택한 재생목록 중 채널 기본값과 별도로 분류를 지정한 목록 수">재생목록별 분류 {{ $playlist_override_count }}개</span>@endif
			<a class="sc-condition-badge sc-cancelled-filter" @if ($cinema_cancelled_only)aria-current="true"@endif href="{{ getUrl('collection_state', $cinema_cancelled_only ? '' : 'unregistered', 'page', '') }}" title="{{ $cinema_cancelled_only ? '전체 수집 영상 보기' : '등록 해제된 영상만 보기' }}">등록 해제 {{ number_format($cinema_cancelled_count) }}개</a>
		</div>
	</div>
	<p>선택 등록 방식에서는 체크한 영상을 등록하세요. 자동 등록 방식은 조건에 맞는 영상을 자동으로 공개 대상에 포함합니다.</p>
	<div class="sc-actions sc-list-toolbar"><span data-sc-candidate-count>0개 선택</span><div class="sc-actions">
		<button type="button" class="x_btn x_btn-primary" data-sc-operation="candidate_register" data-channel="{{ $cinema_source_id }}" disabled>영상 등록</button>
		<button type="button" class="x_btn" data-sc-operation="candidate_unregister" data-channel="{{ $cinema_source_id }}" disabled>등록 해제</button>
	</div></div>
	@if ($cinema_candidates)
	<div class="x_table-wrap sc-table" tabindex="0" role="region" aria-label="수집 영상 목록">
	<table class="x_table x_table-striped"><thead><tr><th><input type="checkbox" data-sc-candidate-all aria-label="수집 영상 전체 선택"></th><th>영상 / 공개일</th><th>영상 유형</th><th>등록 상태</th></tr></thead><tbody>
		@foreach ($cinema_candidates as $collection_video)
		<tr><td><input type="checkbox" data-sc-candidate value="{{ $collection_video->video_id }}" aria-label="{{ $collection_video->title }} 선택"></td>
			<td><div class="sc-video-cell">
				@if ($collection_video->thumbnail)<img src="{{ $collection_video->thumbnail }}" width="96" height="54" alt="" loading="lazy">@endif
				<div class="sc-video-details"><a class="sc-video-title" href="https://www.youtube.com/watch?v={{ $collection_video->video_id }}" target="_blank" rel="noopener">{{ $collection_video->title }}</a> @php $cinema_registrant_type = 'video'; $cinema_registrant_id = $collection_video->video_id; @endphp @include ('^/modules/stack_cinema/views/admin/registrant')
				<small>{{ $collection_video->channel_title }} / {{ date('Y.m.d', (int) $collection_video->published) }} / {{ \Rhymix\Modules\Stack_cinema\Models\Gallery::duration((int) $collection_video->duration) }}</small></div>
			</div></td>
			<td><select @disabled(!$cinema_is_admin && (!$cinema_grants['video_kind'] || !\Rhymix\Modules\Stack_cinema\Models\Access::canVideo($collection_video->video_id))) data-sc-kind data-video="{{ $collection_video->video_id }}" aria-label="{{ $collection_video->title }} 영상 유형">
				<option value="auto" @selected($collection_video->kind === 'unknown')>자동 / 미판별</option>
				<option value="video" @selected($collection_video->kind === 'video')>일반 영상</option>
				<option value="shorts" @selected($collection_video->kind === 'shorts')>쇼츠</option>
			</select></td>
			<td><span class="sc-tag">{{ $collection_video->unregistered ? '등록 해제' : (!$collection_video->embeddable ? '임베드 불가' : ($cinema_policy->active_shorts === 'exclude' && $collection_video->kind !== 'video' ? ($collection_video->kind === 'shorts' ? '쇼츠 제외' : '유형 확인 대기') : ($cinema_policy->active_registration === 'auto' || $collection_video->registered ? '등록' : '선택 대기'))) }}</span></td>
		</tr>
		@endforeach
	</tbody></table></div>
	@else
	<p class="sc-empty">{{ $cinema_cancelled_only ? '등록 해제된 영상이 없습니다.' : '수집 완료 후 영상이 표시됩니다. 설정 저장 후 수집 또는 영상 갱신을 눌러 주세요.' }}</p>
	@endif
	<p class="sc-muted">‘등록’은 수집 조건을 통과한 상태입니다. 채널 중지와 영상 관리의 노출 제외는 별도로 적용됩니다. 등록 해제는 자동 등록과 선택 등록 사이의 전환이나 수집 대상 변경 후에도 유지되며, 직접 영상 등록을 눌러야 해제됩니다. 개별 URL 등록은 별도로 유지됩니다.</p>
	@php
		$cinema_pagination_label = '수집 영상 페이지';
		$cinema_pagination_args = array_merge($cinema_route, [ 'tab', 'collection', 'source', $cinema_source_id, 'collection_state', $cinema_cancelled_only ? 'unregistered' : '']);
	@endphp
	@include ('^/modules/stack_cinema/views/pagination')
</section>
@endif

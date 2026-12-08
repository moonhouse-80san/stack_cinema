@php
	$cinema_embedded = \Context::get('act') === 'dispStack_cinemaManage';
	$cinema_route_module = $cinema_embedded ? 'stack_cinema' : 'admin';
	$cinema_route_act = $cinema_embedded ? 'dispStack_cinemaManage' : 'dispStack_cinemaAdminConfig';
	$cinema_route = ['', 'module', $cinema_route_module, 'act', $cinema_route_act];
	if ($cinema_embedded)
	{
		$cinema_route = array_merge($cinema_route, ['mid', $cinema_manage_mid, 'gallery_page', $cinema_return_page, 'gallery_category', $cinema_return_category]);
	}
@endphp
@load('../../assets/pagination.css')
@load('../../assets/admin.css')
@load('../../assets/admin.js')
<div class="sc-admin sc-redesign" data-sc-admin data-sc-member="{{ $cinema_is_admin ? '' : $cinema_member }}" data-sc-endpoint="{{ $cinema_is_admin ? 'stack_cinema.procStack_cinemaAdminSave' : 'stack_cinema.procStack_cinemaMemberSave' }}"><header class="sc-admin-header">
	<div class="sc-brand"><span class="sc-brand-icon" aria-hidden="true">▶</span><div><h1>Stack Cinema</h1><small>Rhymix 영상 갤러리</small></div></div>
@if ($cinema_embedded)
<p><a href="{{ getUrl('', 'mid', $cinema_manage_mid, 'page', $cinema_return_page > 1 ? $cinema_return_page : '', 'sc_category', $cinema_return_category) }}" class="sc-gallery-return" title="갤러리로 돌아가기" aria-label="갤러리로 돌아가기"><svg width="20" height="20" viewBox="0 0 30 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 8-4 4 4 4M2 12h10"/><rect x="14" y="3" width="5" height="5" rx=".8"/><rect x="22" y="3" width="5" height="5" rx=".8"/><rect x="14" y="16" width="5" height="5" rx=".8"/><rect x="22" y="16" width="5" height="5" rx=".8"/></svg></a></p>
@elseif ($cinema_instances)
<p>
	@foreach ($cinema_instances as $instance)
	<a href="{{ getUrl('', 'mid', $instance->mid) }}" target="_blank" rel="noopener">{{ $instance->browser_title }} 갤러리 열기 ↗</a>
	@endforeach
</p>
@else
<p><a href="{{ getUrl('', 'module', 'stack_cinema', 'act', 'dispStack_cinemaGallery') }}" target="_blank" rel="noopener">갤러리 미리보기 ↗</a></p>
@endif
<nav class="sc-quick" aria-label="Stack Cinema 관리">
	@foreach (['videos' => '영상 관리', 'channels' => '채널 관리', 'display' => '웹 보기 설정', 'collection' => '수집 설정 / 영상 선택', 'permissions' => '권한 관리'] as $nav_tab => $nav_title)
	@if (in_array($nav_tab, $cinema_tabs, true))<a href="{{ getUrl('tab', $nav_tab === 'videos' ? '' : $nav_tab, 'page', '') }}" @if ($cinema_tab === $nav_tab)aria-current="page"@endif>{{ $nav_title }}</a>@endif
	@endforeach
</nav></header>
<div class="sc-page-intro"><h2>{{ ['videos' => '영상 관리', 'channels' => '채널 관리', 'display' => '웹 보기 설정', 'collection' => '수집 설정 / 영상 선택', 'permissions' => '권한 관리'][$cinema_tab] }}</h2><p>{{ $cinema_is_admin ? '채널, 영상, 웹 보기 설정은 사이트 전체에서 공유합니다.' : '관리자가 허용한 기능과 본인 등록 자료만 관리할 수 있습니다.' }}</p></div>
@if ($cinema_installed)

@endif
	<details class="sc-panel sc-youtube-notice">
		<summary>YouTube 이용 안내</summary>
		<p>YouTube API Services로 공개 영상 정보를 표시합니다. 썸네일은 YouTube 서버에서 불러오며, 영상을 선택하면 YouTube 플레이어가 연결되어 쿠키 등 기기 정보를 처리하고 광고를 표시할 수 있습니다.
		<a href="https://www.youtube.com/t/terms" target="_blank" rel="noopener">YouTube 이용약관</a> 및
		<a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Google 개인정보처리방침</a>을 확인해 주세요.</p>
	</details>
<dialog class="sc-api-help sc-registrant-dialog" data-sc-registrant-dialog aria-labelledby="sc-registrant-title"><header><h2 id="sc-registrant-title">회원 등록 정보</h2><button type="button" data-sc-registrant-close aria-label="등록 정보 닫기">×</button></header><p data-sc-registrant-name></p>@if ($cinema_is_admin)<a class="x_btn" data-sc-registrant-link hidden>이 회원의 영상 전체 보기</a>@endif</dialog>
<p class="sc-feedback" data-sc-feedback role="status" hidden></p>
@if ($cinema_tab === 'videos' && $cinema_page_size === 0)<p class="sc-muted">전체 목록은 한 페이지에 최대 500개씩 나누어 표시합니다. 아래 페이지 번호로 나머지를 확인할 수 있습니다.</p>@endif
@if ($cinema_is_admin && $cinema_installed && $cinema_tab === 'videos')
<dialog data-sc-remove-dialog aria-labelledby="sc-remove-title">
	<form method="dialog">
		<h2 id="sc-remove-title">개별 등록 삭제</h2>
		<p><strong data-sc-remove-name></strong></p>
		<p>개별 등록을 삭제합니다. 다른 등록 경로가 없는 영상은 분류, 재생 비율, 노출 상태와 등록자 정보도 삭제됩니다. 채널에서 수집 중인 영상과 YouTube 원본은 유지됩니다.</p>
		<div class="sc-actions">
			<button class="x_btn" type="submit" value="cancel" autofocus>취소</button>
			<button class="x_btn x_btn-danger" type="submit" value="remove">개별 등록 삭제</button>
		</div>
	</form>
</dialog>
@endif
	@if (!$cinema_installed)
	@if ($cinema_is_admin)<button class="x_btn x_btn-primary" type="button" data-sc-operation="install">모듈 설치</button>@else<p class="sc-empty">관리자에게 모듈 업데이트를 요청하세요.</p>@endif
	@elseif (!$cinema_is_admin)
	@include ('^/modules/stack_cinema/views/admin/member')
	@elseif ($cinema_tab === 'permissions')
	@include ('^/modules/stack_cinema/views/admin/permissions')
	@elseif ($cinema_tab === 'videos')
	<div class="sc-stat-row"><div class="sc-stat"><span>전체 영상</span><strong>{{ number_format($cinema_count) }}개</strong></div><div class="sc-stat"><span>연결된 채널</span><strong>{{ count($cinema_sources) }}개</strong></div><div class="sc-stat sc-stat-page"><span>페이지당 표시</span><select aria-label="페이지당 표시 요약" data-sc-summary-page>
	@foreach ($cinema_page_sizes as $size)<option value="{{ $size ?: 'all' }}" @selected($cinema_page_size === $size)>{{ $size === 24 ? '24개 (기본)' : ($size ? $size . '개' : '전체') }}</option>@endforeach
	</select></div></div>
	<section class="sc-panel" id="sc-videos">
		
		<form class="sc-toolbar sc-manual-add" data-sc-form="manual_add" method="post">
			<label class="sc-field sc-grow" for="sc-video-url">개별 영상 추가
				<input id="sc-video-url" name="video_url" type="text" maxlength="500" required
					placeholder="https://www.youtube.com/watch?v=…" aria-describedby="sc-video-url-help">
			</label>
			<label class="sc-field">카테고리<select name="category_id"><option value="">미분류</option>@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}">{{ $category_option->title }}</option>@endforeach</select></label>
			<button class="x_btn" type="submit" @disabled(!$cinema_has_key)>영상 추가</button>
			<small id="sc-video-url-help">외부 재생이 허용된 공개 영상을 YouTube 공개일 순으로 표시합니다.</small>
		</form>
		<form class="sc-toolbar" action="{{ getUrl('') }}" method="get">
			<input type="hidden" name="module" value="{{ $cinema_route_module }}">
			@if ($cinema_embedded)<input type="hidden" name="mid" value="{{ $cinema_manage_mid }}"><input type="hidden" name="gallery_page" value="{{ $cinema_return_page }}"><input type="hidden" name="gallery_category" value="{{ $cinema_return_category }}">@endif
			<input type="hidden" name="act" value="{{ $cinema_route_act }}">
			<label class="sc-field">등록자<select name="registrant" data-sc-registrant-filter><option value="">전체 등록자</option><option value="admin" @selected($cinema_registrant === 'admin')>관리자 등록</option><option value="members" @selected($cinema_registrant === 'members')>회원 등록 전체</option>@if ($cinema_registrant_choice)<option value="{{ $cinema_registrant }}" selected>{{ $cinema_registrant_choice }}</option>@endif</select></label>
			<label class="sc-field">회원 찾기<input type="search" data-sc-registrant-query placeholder="닉네임 또는 아이디" maxlength="80" autocomplete="off" aria-describedby="sc-registrant-search-status"><small id="sc-registrant-search-status" data-sc-registrant-search-status class="sc-search-announcement" role="status"></small></label>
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
	</section>
	<section class="sc-panel sc-video-results">
		@if ($cinema_rows)
		<div class="sc-actions sc-list-toolbar"><span class="sc-selection" data-sc-selection aria-live="polite">0개 선택</span><div class="sc-actions"><button class="x_btn" type="button" data-sc-operation="hide" disabled>노출 제외</button>
		<button class="x_btn" type="button" data-sc-operation="show" disabled>다시 노출</button></div></div>
		<div class="sc-actions sc-category-batch"><label class="sc-field">카테고리 일괄 변경<select data-sc-batch-category><option value="">미분류</option>@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}">{{ $category_option->title }}</option>@endforeach</select></label><button class="x_btn" type="button" data-sc-operation="category_assign" disabled>분류 적용</button><small class="sc-muted">한 번에 최대 500개 영상에 적용합니다.</small></div>
		<div class="x_table-wrap sc-table" tabindex="0" role="region" aria-label="영상 목록">
			<table class="x_table x_table-striped">
				<thead><tr><th><input type="checkbox" data-sc-all aria-label="이 페이지 전체 선택"></th><th>영상</th><th>채널</th><th>카테고리</th><th>공개일</th><th>재생 비율</th><th>노출</th></tr></thead>
				<tbody>
				@foreach ($cinema_rows as $video)
				<tr>
					<td><input type="checkbox" data-sc-id value="{{ $video->video_id }}" aria-label="{{ $video->title ?: $video->video_id }}"></td>
					<td>
						<div class="sc-video-cell">
							@if ($video->thumbnail)<img width="96" height="54" src="{{ $video->thumbnail }}" alt="" loading="lazy">@endif
							<div class="sc-video-details">
								<a class="sc-video-title" href="https://www.youtube.com/watch?v={{ $video->video_id }}" target="_blank" rel="noopener">{{ $video->title ?: $video->video_id }}</a> @php $cinema_registrant_type = 'video'; $cinema_registrant_id = $video->video_id; @endphp @include ('^/modules/stack_cinema/views/admin/registrant')
								<div class="sc-video-meta">
									<small>{{ \Rhymix\Modules\Stack_cinema\Models\Gallery::duration((int) $video->duration) }}</small>
									@if ($video->manual)
									<span class="sc-tag">개별 등록</span>
									<button class="sc-row-remove" type="button" data-sc-operation="manual_remove" data-video="{{ $video->video_id }}"
										data-video-title="{{ $video->title ?: $video->video_id }}" aria-label="개별 등록 삭제: {{ $video->title ?: $video->video_id }}">삭제</button>
									@endif
								</div>
							</div>
						</div>
					</td>
					<td>{{ $video->channel_title }}</td><td><select data-sc-video-category data-video="{{ $video->video_id }}" aria-label="{{ $video->title }} 카테고리"><option value="" @selected($video->category_id === '')>미분류</option>@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}" @selected($video->category_id === $category_option->category_id)>{{ $category_option->title }}</option>@endforeach</select></td>
					<td>{{ $video->published ? date('Y.m.d', (int) $video->published) : '—' }}</td>
					<td>
						<select data-sc-playback-ratio data-video="{{ $video->video_id }}"
							aria-label="{{ $video->title ?: $video->video_id }} 재생 비율">
							<option value="video" @selected($video->playback_ratio !== 'shorts')>동영상 (16:9)</option>
							<option value="shorts" @selected($video->playback_ratio === 'shorts')>쇼츠 (9:16)</option>
						</select>
					</td>
					<td><span class="sc-tag" data-visible="{{ !$video->hidden && $video->embeddable && $video->enabled ? 1 : 0 }}">{{ $video->hidden ? '노출 제외' : (!$video->embeddable ? '임베드 불가' : (!$video->enabled ? '채널 중지' : '노출')) }}</span></td>
				</tr>
				@endforeach
				</tbody>
			</table>
		</div>
		
		@else
		<p class="sc-empty">{{ $cinema_channel || $cinema_state || $cinema_term ? '조건에 맞는 영상이 없습니다.' : '동기화된 영상이 없습니다.' }}</p>
		@endif
		@php
			$cinema_pagination_label = '영상 관리 페이지';
			$cinema_pagination_args = array_merge($cinema_route, ['registrant', $cinema_registrant, 'channel', $cinema_channel,
				'state', $cinema_state, 'q', $cinema_term, 'category', $cinema_category, 'per_page', $cinema_page_size ?: 'all']);
		@endphp
		@include ('^/modules/stack_cinema/views/pagination')
	</section>
	@elseif ($cinema_tab === 'collection')
	@include ('^/modules/stack_cinema/views/admin/collection')
	@elseif ($cinema_tab === 'channels')
	<section class="sc-panel" id="sc-channels">
		<h2>채널 관리</h2>
		<form class="sc-toolbar" data-sc-form="key" method="post">
			<div class="sc-field sc-grow">
				<div class="sc-api-label"><label for="sc-api-key">YouTube Data API v3 키</label><button type="button" class="sc-api-help-button" data-sc-api-help aria-label="YouTube API 연결 안내" aria-haspopup="dialog">!</button></div>
				<input id="sc-api-key" name="api_key" type="password" required autocomplete="off" placeholder="{{ $cinema_has_key ? '키 등록됨' : 'API 키 입력' }}">
			</div>
			<button class="x_btn" type="submit">{{ $cinema_has_key ? '키 변경' : '연결 확인 및 저장' }}</button>
		</form>
		<dialog class="sc-api-help" data-sc-api-dialog aria-labelledby="sc-api-help-title">
			<header><h2 id="sc-api-help-title">YouTube API 연결 안내</h2><button type="button" data-sc-api-close aria-label="안내 닫기">×</button></header>
			<h3>API 키 발급과 연결</h3>
			<ol>
				<li>Google Cloud Console에서 사용할 프로젝트를 선택하거나 새 프로젝트를 만듭니다.</li>
				<li>API 및 서비스의 라이브러리에서 YouTube Data API v3를 사용 설정합니다.</li>
				<li>사용자 인증 정보에서 API 키를 만들고, API 제한사항에 YouTube Data API v3를 지정합니다.</li>
				<li>애플리케이션 제한사항은 서버 환경에 맞게 IP 주소로 설정합니다. 허용할 주소는 호스팅 서버가 외부 API에 접속할 때 사용하는 공인 IP입니다. 호스팅 업체에 확인하세요.</li>
				<li>발급한 키를 이 화면에 입력하고 연결 확인 및 저장을 누른 뒤 채널을 추가합니다.</li>
			</ol>
			<h3>웹사이트 제한을 사용하면 403 오류가 발생할 수 있습니다</h3>
			<p>Stack Cinema는 홈페이지 서버에서 YouTube API를 호출합니다. 웹사이트 제한은 브라우저의 HTTP 리퍼러를 기준으로 확인하므로 서버 요청이 거부될 수 있습니다.</p>
			<p>실제 HTTP 403(ACCESS_DENIED) 오류도 웹사이트 제한이 원인이었으며, 호스팅 서버의 외부 통신 IP를 허용하는 IP 주소 제한으로 변경한 뒤 정상 갱신됐습니다. API 제한사항은 YouTube Data API v3로 유지합니다.</p>
			<p>홈페이지 도메인의 IP와 외부 통신 IP는 다를 수 있습니다. 서버 이전이나 호스팅 IP 변경 후에는 허용 IP도 확인하세요.</p>
			<h3>연결이 안 될 때</h3>
			<ul>
				<li>403 접근 거부는 API 활성화 상태, 키의 API 제한과 허용 IP를 확인합니다.</li>
				<li>할당량 초과는 Google Cloud의 할당량 화면에서 사용량과 한도를 확인합니다.</li>
				<li>키가 유효하지 않으면 프로젝트와 입력한 키를 확인합니다. 키를 공개 게시물이나 소스 파일에 넣지 마세요.</li>
				<li>설정 변경은 반영에 시간이 걸릴 수 있습니다. 적용 후 지금 갱신으로 확인합니다.</li>
			</ul>
			<p><a href="https://console.cloud.google.com/apis/dashboard" target="_blank" rel="noopener">Google Cloud Console 열기</a> / <a href="https://cloud.google.com/docs/authentication/api-keys#api_key_restrictions" target="_blank" rel="noopener">API 키 제한 공식 안내</a></p>
		</dialog>
		
		<p>수집 설정을 완료한 채널은 갤러리 방문 시 채널별 수집 간격에 따라 갱신합니다. 방문이 없는 기간에는 관리자 화면에서 직접 갱신할 수 있습니다.</p>
		<p>채널 추가 후 수집 설정 화면으로 이동합니다. 재생목록과 카테고리를 확인한 뒤 설정 저장 후 수집을 눌러야 영상을 가져옵니다.</p>
		<form class="sc-toolbar" data-sc-form="add" method="post">
			<label class="sc-field sc-grow" for="sc-channel">채널 URL, @핸들 또는 채널 ID <input id="sc-channel" name="channel_input" type="text" required maxlength="500" value="" placeholder="@핸들"></label>
			<label class="sc-field">수집 대상<select name="target"><option value="uploads">전체 업로드</option><option value="playlists">재생목록 선택</option></select></label>
			<label class="sc-field">쇼츠 처리<select name="shorts"><option value="include">쇼츠 포함</option><option value="exclude">쇼츠 제외</option></select></label>
			<label class="sc-field">등록 방식<select name="registration"><option value="auto">자동 등록</option><option value="selected">선택 영상만 등록</option></select></label>
			<label class="sc-field">기본 카테고리<select name="default_category"><option value="">미분류</option>@foreach ($cinema_categories as $category_option)<option value="{{ $category_option->category_id }}">{{ $category_option->title }}</option>@endforeach</select></label><button class="x_btn x_btn-primary" type="submit" @disabled(!$cinema_has_key)>채널 추가</button>
		</form>
		@if ($cinema_sources)
		<div class="sc-channel-grid">
		@foreach ($cinema_sources as $source)
		<article class="sc-channel-card">
			<div class="sc-channel-card-head"><div><h3>{{ $source->title }} @php $cinema_registrant_type = 'channel'; $cinema_registrant_id = $source->channel_id; @endphp @include ('^/modules/stack_cinema/views/admin/registrant')</h3><small>{{ $source->channel_id }}</small></div><span class="sc-tag">{{ !$source->enabled ? '중지' : (!empty($source->setup_pending) ? '수집 설정 대기' : ($source->last_error ? '갱신 오류' : ($source->cursor_token ? '가져오는 중' : '수집 완료'))) }}</span></div>
			@php
				$card_policy = \Rhymix\Modules\Stack_cinema\Models\Collection::policy($source->channel_id);
				$card_category = '미분류';
				$card_category_id = \Rhymix\Modules\Stack_cinema\Models\Categories::channel($source->channel_id);
				foreach ($cinema_categories as $card_category_option) if ($card_category_option->category_id === $card_category_id) $card_category = $card_category_option->title;
				$card_interval = \Rhymix\Modules\Stack_cinema\Models\Collection::interval($source->channel_id);
			@endphp
			<div class="sc-actions" style="gap:6px;margin:16px 0;flex-wrap:wrap"><span class="sc-tag">{{ $card_policy->target === 'playlists' ? '재생목록 ' . count(json_decode($card_policy->playlist_ids, true) ?: []) . '개' : '전체 업로드' }}</span><span class="sc-tag">{{ $card_policy->shorts === 'exclude' ? '쇼츠 제외' : '쇼츠 포함' }}</span><span class="sc-tag">{{ $card_policy->registration === 'selected' ? '선택 등록' : '자동 등록' }}</span><span class="sc-tag">{{ \Rhymix\Modules\Stack_cinema\Models\Collection::INTERVALS[$card_interval] }} 간격</span><span class="sc-tag">새 영상 기본: {{ $card_category }}</span></div>
			<div class="sc-channel-metrics"><div><small>전체 영상</small><strong>{{ number_format((int) $source->video_count) }}개</strong></div><div><small>갱신 상태</small><p>{{ $source->last_success ? date('Y.m.d H:i', (int) $source->last_success) : '갱신 대기' }}</p></div></div>
			@if ($source->last_error)<p class="sc-error">{{ $source->last_error }}</p>@endif
			<div class="sc-actions"><a class="x_btn" href="{{ getUrl('tab', 'collection', 'source', $source->channel_id, 'page', '') }}">수집 설정</a>
			@if ($source->enabled)<button class="x_btn" type="button" @disabled(!empty($source->setup_pending)) data-sc-operation="sync" data-channel="{{ $source->channel_id }}">영상 갱신</button><button class="x_btn" type="button" data-sc-operation="disable" data-channel="{{ $source->channel_id }}">중지</button>
			@else<button class="x_btn" type="button" data-sc-operation="enable" data-channel="{{ $source->channel_id }}">다시 사용</button>@endif
			<button class="x_btn" type="button" data-sc-operation="channel_remove" data-channel="{{ $source->channel_id }}" data-channel-title="{{ $source->title }}" aria-label="{{ $source->title }} 채널 삭제">삭제</button></div>
		</article>
		@endforeach
		</div>
		@endif
	</section>
	@else
	<nav class="sc-subtabs" aria-label="웹 보기 설정 메뉴"><a href="{{ getUrl('section', '') }}" @if ($cinema_display_section === 'screen')aria-current="page"@endif>화면 설정</a><a href="{{ getUrl('section', 'categories') }}" @if ($cinema_display_section === 'categories')aria-current="page"@endif>카테고리 관리</a></nav>
	@if ($cinema_display_section === 'categories')
	@include ('^/modules/stack_cinema/views/admin/categories')
	@else
	@php $cinema_frame_default = \Context::getRequestUri() . 'modules/stack_cinema/assets/tv-frame.png'; @endphp
	<div class="sc-display-layout"><section class="sc-panel sc-settings" id="sc-display">

		<form data-sc-form="display" method="post" data-sc-frame="{{ $cinema_display->frame_file !== '' ? \Context::getRequestUri() . 'files/stack_cinema/' . $cinema_display->frame_file : $cinema_frame_default }}" data-sc-frame-default="{{ $cinema_frame_default }}" data-sc-frame-ratio="{{ $cinema_display->frame_w }}/{{ $cinema_display->frame_h }}" data-sc-frame-custom="{{ $cinema_display->frame_file !== '' ? '1' : '0' }}">
			<p>
				<label class="sc-field" for="sc-gallery-heading">갤러리 제목<input id="sc-gallery-heading" name="gallery_heading" type="text" maxlength="100" value="{{ $cinema_display->heading }}">
				<small>비워 두면 제목 줄을 표시하지 않습니다.</small></label>
			</p>
			<p>
				<label class="sc-field" for="sc-thumb-width">썸네일 최대 너비 (px)<input id="sc-thumb-width" name="width" type="number" min="0" max="800" step="1" required value="{{ $cinema_display->width }}">
				<small>0은 열 너비에 맞춤. 직접 지정 범위는 120~800px입니다.</small></label>
			</p>
			<p><label class="sc-field" for="sc-cover-ratio">썸네일 비율
				<select id="sc-cover-ratio" name="cover_ratio">
					<option value="video" @selected($cinema_display->cover_ratio === 'video')>동영상 (16:9)</option>
					<option value="shorts" @selected($cinema_display->cover_ratio === 'shorts')>쇼츠 (9:16)</option>
				</select>
				<small>썸네일 높이는 최대 너비와 비율에 맞춰 자동 조정됩니다.</small>
			</label></p>
			<p><label class="sc-field sc-category-toggle"><span><input type="checkbox" name="thumb_frame" value="1" @checked($cinema_display->thumb_frame)> 썸네일에 TV 프레임 씌우기</span><small>썸네일을 빨간 TV 모양 프레임 안에 표시합니다. 프레임이 가로형이라 썸네일 비율과 관계없이 가로형 TV 크기로 표시됩니다.</small></label></p>
			<div class="sc-field sc-frame-upload"><label for="sc-frame-file">프레임 이미지</label>
				<input id="sc-frame-file" type="file" accept="image/png,image/webp" data-sc-frame-file>
				<small>비워 두면 기본 TV 프레임을 사용합니다. PNG 또는 WebP, 1.5MB 이하, 가로 세로 64~2000px. 화면 부분이 투명하거나 한 가지 색으로 채워진 이미지는 화면 영역을 자동으로 찾습니다.</small>
				@if ($cinema_display->frame_file !== '')<label class="sc-frame-reset"><input type="checkbox" name="frame_reset" value="1"> 기본 TV 프레임으로 되돌리기</label>@endif
				<details class="sc-frame-box"><summary>화면 영역 조정 (%)</summary>
					<div class="sc-frame-box-fields">
						<label class="sc-field" for="sc-frame-left">왼쪽<input id="sc-frame-left" name="frame_left" type="number" min="0" max="100" step="0.01" value="{{ number_format($cinema_display->frame_left, 2, '.', '') }}"></label>
						<label class="sc-field" for="sc-frame-top">위쪽<input id="sc-frame-top" name="frame_top" type="number" min="0" max="100" step="0.01" value="{{ number_format($cinema_display->frame_top, 2, '.', '') }}"></label>
						<label class="sc-field" for="sc-frame-width">너비<input id="sc-frame-width" name="frame_width" type="number" min="5" max="100" step="0.01" value="{{ number_format($cinema_display->frame_width, 2, '.', '') }}"></label>
						<label class="sc-field" for="sc-frame-height">높이<input id="sc-frame-height" name="frame_height" type="number" min="5" max="100" step="0.01" value="{{ number_format($cinema_display->frame_height, 2, '.', '') }}"></label>
					</div>
					<label class="sc-frame-over"><input type="checkbox" name="frame_over" value="1" @checked($cinema_display->frame_over)> 프레임을 썸네일 위에 표시 (화면이 투명하게 뚫린 이미지)</label>
					<small>이미지 전체를 100%로 보고 썸네일이 들어갈 영역을 지정합니다. 사용자 이미지를 올렸을 때만 적용됩니다.</small>
				</details></div>
			<div class="sc-grid-fields"><label class="sc-field" for="sc-columns">PC 열 수<input id="sc-columns" name="columns" type="number" min="1" max="8" required value="{{ $cinema_display->columns }}"></label>
				<label class="sc-field" for="sc-mobile-columns">모바일 열 수<input id="sc-mobile-columns" name="mobile_columns" type="number" min="1" max="4" required value="{{ $cinema_display->mobile_columns }}"></label>
				<label class="sc-field" for="sc-page-size">페이지당 영상 수<input id="sc-page-size" name="page_size" type="number" min="1" max="96" required value="{{ $cinema_display->page_size }}"></label>
			</div>
			<fieldset class="sc-checks">
				<legend>표시 항목</legend>
				<label><input type="checkbox" name="title" value="1" @checked($cinema_display->title)> 제목</label>
				<label><input type="checkbox" name="channel" value="1" @checked($cinema_display->channel)> YouTube 채널명</label>
				<label><input type="checkbox" name="name" value="1" @checked($cinema_display->name)> 표시 이름</label>
				<label><input type="checkbox" name="date" value="1" @checked($cinema_display->date)> 공개일</label>
				<label><input type="checkbox" name="views" value="1" @checked($cinema_display->views)> 조회수</label>
				<label><input type="checkbox" name="duration" value="1" @checked($cinema_display->duration)> 재생 시간</label>
			</fieldset>
			<div class="sc-field sc-text-color"><label for="sc-text-color">글자 색상</label>
				<div class="sc-color-row"><input id="sc-text-color" name="text_color" type="color" value="{{ $cinema_display->text_color ?: '#333333' }}" @disabled($cinema_display->text_color === '')>
					<label><input type="checkbox" name="text_color_default" value="1" @checked($cinema_display->text_color === '')> 사이트 기본 글자색 사용</label></div>
				<small>갤러리 제목, 영상 제목, 채널명·공개일, 카테고리 메뉴, 페이지 번호에 적용됩니다. 미리보기는 흰색 배경 기준입니다.</small></div>
			<p><label class="sc-field sc-category-toggle"><span><input type="checkbox" name="categories" value="1" @checked($cinema_display->categories)> 카테고리 표시</span><small>메뉴를 숨겨도 영상 분류는 유지되며, 모든 공개 영상을 통합해서 표시합니다.</small></label></p>
			@if ($cinema_sources)
			<p>표시 이름은 채널별로 지정합니다. 빈칸이면 표시 이름을 생략합니다.</p>
			@foreach ($cinema_sources as $source)
			<p>
				<label class="sc-field" for="sc-alias-{{ $source->channel_id }}">{{ $source->title }} 표시 이름<input id="sc-alias-{{ $source->channel_id }}" name="alias_{{ $source->channel_id }}" type="text" maxlength="80"
					value="{{ $cinema_display->aliases[$source->channel_id] ?? '' }}"></label>
			</p>
			@endforeach
			@endif
			<button class="x_btn x_btn-primary" type="submit">웹 보기 설정 저장</button>
		</form>
	</section>
	<div class="sc-preview-stack">
	@foreach (['pc' => 'PC 미리보기', 'mobile' => '휴대폰 미리보기'] as $preview_device => $preview_label)
	<aside class="sc-panel sc-preview" data-sc-preview-device="{{ $preview_device }}" aria-label="{{ $preview_label }}">
		<div class="sc-preview-head"><h3>{{ $preview_label }}</h3><span data-sc-preview-columns></span></div>
		<div @class(['sc-phone-preview' => $preview_device === 'mobile'])>
			<h3 data-sc-preview-heading></h3>
			<div class="sc-preview-grid" data-sc-preview-grid></div>
		</div>
		<p class="sc-muted">저장 전 화면 구성 미리보기입니다.</p>
	</aside>
	@endforeach
	</div></div>
	@endif
	@endif
</div>

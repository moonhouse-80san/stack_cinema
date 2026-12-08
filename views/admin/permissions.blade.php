<section class="sc-panel">
	<h2>회원 그룹별 기능 권한</h2>
	<p>체크한 그룹에만 기능을 허용합니다. 여러 그룹 소속이면 허용 권한을 합산하며, 사이트 관리자는 모든 기능을 사용할 수 있습니다. 아무 그룹도 선택하지 않으면 관리자만 사용합니다.</p>
	<p class="sc-muted">권한과 영상은 사이트 전체 갤러리에서 공유합니다. 기존 자료는 관리자 소유로 유지합니다. 권한을 해제해도 기존 자료는 삭제되지 않으며 이후 회원의 작업을 차단합니다.</p>
	<form data-sc-form="permissions" method="post">
		<div class="x_table-wrap sc-table" tabindex="0" role="region" aria-label="그룹별 권한 설정">
		<table class="x_table"><thead><tr><th>사용 기능</th>@foreach ($cinema_permission_groups as $permission_group)<th>{{ $permission_group->title }}</th>@endforeach</tr></thead><tbody>
		@php
			$permission_sections = [
				'영상 관리' => ['manual_add', 'video_category', 'video_ratio', 'video_visibility'],
				'채널 관리' => ['channel_add'],
				'웹 보기 설정' => ['channel_alias', 'category_manage'],
				'수집 설정 / 영상 선택' => ['collection_interval', 'collection_target', 'collection_category', 'playlist_collect', 'playlist_category', 'video_kind'],
			];
		@endphp
		@foreach ($permission_sections as $permission_section_title => $permission_section_features)
		<tr class="sc-permission-section"><th colspan="{{ count($cinema_permission_groups) + 1 }}" scope="rowgroup">{{ $permission_section_title }}</th></tr>
		@foreach ($permission_section_features as $feature)
		@php $feature_title = $cinema_permission_features[$feature]; @endphp
		<tr><th scope="row">{{ $feature_title }}</th>@foreach ($cinema_permission_groups as $permission_group)<td><input type="checkbox" data-sc-permission="{{ $feature }}" value="{{ $permission_group->group_srl }}" @checked(in_array((int) $permission_group->group_srl, $cinema_permission_settings[$feature], true)) aria-label="{{ $permission_group->title }} / {{ $feature_title }}"></td>@endforeach</tr>
		@endforeach
		@endforeach
		</tbody></table></div>
		<p class="sc-muted">수집 설정 메뉴와 수집 영상 등록·해제에는 ‘채널 등록 및 본인 채널 관리’가 필요합니다. 재생목록 대상으로 바꾸려면 수집 조건 변경과 재생목록 수집 권한이 모두 필요합니다. 하위 권한만 선택해도 상위 권한을 자동 허용하지 않습니다.</p>
		<button class="x_btn x_btn-primary" type="submit">권한 설정 저장</button>
	</form>
</section>
<section class="sc-panel"><h2>회원 자료 관리 기준</h2>
	<ul><li>회원에게는 본인이 등록한 채널과 영상만 표시합니다. 자동 수집 영상은 처음 발견한 채널의 등록자를 기준으로 소유자를 기록합니다.</li><li>같은 영상이나 채널을 다시 추가해도 다른 등록자의 소유권을 가져올 수 없습니다. 다른 등록 경로가 남아 있으면 소유 이력을 보존하며, 마지막 등록 경로를 삭제하면 정리합니다.</li><li>여러 소유자의 채널에 겹친 영상의 카테고리, 재생 비율, 유형 및 노출 상태는 관리자만 변경합니다. 회원의 수집 영상 등록·해제는 본인 채널에만 적용합니다.</li><li>관리자가 등록 해제한 영상은 회원이 다시 등록할 수 없습니다. 노출 제외와 채널 중지는 등록 여부와 별도로 적용합니다.</li><li>카테고리는 모두 보이며 본인 카테고리의 이름 변경, 본인 카테고리끼리 순서 변경과 삭제를 허용할 수 있습니다. 다른 등록자가 사용하는 카테고리는 회원이 삭제할 수 없습니다. 선택 권한이 있으면 다른 사람이 만든 카테고리로도 본인 영상을 분류할 수 있습니다.</li><li>API 키, 갤러리 전체 화면 설정, 권한 관리는 관리자 전용입니다. 회원도 공통 API 키를 서버에서 사용하므로 할당량은 공유합니다.</li><li>회원 등록 영상은 조건에 맞으면 즉시 공개됩니다. 별도의 관리자 승인 대기 기능은 제공하지 않습니다.</li></ul>
</section>

<section class="sc-panel"><h2>회원 사용 한도</h2><p>기존 자료를 삭제하지 않습니다. 한도를 초과한 회원도 기존 자료를 관리할 수 있으며 새 등록과 API 요청만 제한합니다. 관리자 소유 자료는 회원 한도에서 제외합니다.</p>
<form data-sc-form="limits" method="post"><div class="sc-collection-options">
@foreach ($cinema_member_limits as $limit_name => $limit_value)
<label class="sc-field"><span>{{ $cinema_limit_labels[$limit_name] }}</span><input type="number" name="limit_{{ $limit_name }}" min="1" max="100000" value="{{ $limit_value }}" required></label>
@endforeach
</div><p class="sc-muted">영상 수는 개별 등록과 본인 채널의 수집 후보를 합친 고유 영상 수입니다. API 한도는 실제 요청 횟수이며 실패도 포함합니다. 분/시간/일 구간으로 초기화하며 일일 기준은 UTC입니다. 회원 전체 한도에는 회원 채널의 자동 수집도 포함합니다.</p><button class="x_btn x_btn-primary" type="submit">사용 한도 저장</button></form></section>

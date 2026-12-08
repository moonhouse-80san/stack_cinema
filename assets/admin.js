document.addEventListener('DOMContentLoaded', () => {
	const admin = document.querySelector('[data-sc-admin]');
	if (!admin) return;
	const feedback = admin.querySelector('[data-sc-feedback]');
	admin.querySelector('[data-sc-summary-page]')?.addEventListener('change', event => {
		const original = admin.querySelector('[data-sc-page-size]');
		original.value = event.target.value; original.form.requestSubmit();
	});
	const displayForm = admin.querySelector('[data-sc-form="display"]');
	const frameFile = admin.querySelector('[data-sc-frame-file]');
	const defaultFrame = {src: displayForm?.dataset.scFrameDefault || '', ratio: '250/185', over: false, box: {left: 7.6, top: 6.49, width: 84.8, height: 72.43}};
	let frameData = '', frameUpload = null;
	// Find the screen window of a frame image: the area around the centre that is transparent or one flat colour.
	function detectFrameWindow(image) {
		const scale = Math.min(1, 400 / Math.max(image.naturalWidth, image.naturalHeight));
		const w = Math.max(1, Math.round(image.naturalWidth * scale)), h = Math.max(1, Math.round(image.naturalHeight * scale));
		const canvas = document.createElement('canvas'); canvas.width = w; canvas.height = h;
		const context = canvas.getContext('2d', {willReadFrequently: true}); context.drawImage(image, 0, 0, w, h);
		const pixels = context.getImageData(0, 0, w, h).data;
		const start = (h >> 1) * w + (w >> 1), seed = start * 4, hole = pixels[seed + 3] < 40;
		const matches = i => hole ? pixels[i + 3] < 40 : pixels[i + 3] > 215 && Math.abs(pixels[i] - pixels[seed]) + Math.abs(pixels[i + 1] - pixels[seed + 1]) + Math.abs(pixels[i + 2] - pixels[seed + 2]) < 90;
		const seen = new Uint8Array(w * h), stack = [start];
		let minX = w, minY = h, maxX = 0, maxY = 0, area = 0;
		while (stack.length) {
			const at = stack.pop();
			if (seen[at] || !matches(at * 4)) continue;
			seen[at] = 1; area++;
			const x = at % w, y = (at - x) / w;
			minX = Math.min(minX, x); maxX = Math.max(maxX, x); minY = Math.min(minY, y); maxY = Math.max(maxY, y);
			if (x > 0) stack.push(at - 1);
			if (x < w - 1) stack.push(at + 1);
			if (y > 0) stack.push(at - w);
			if (y < h - 1) stack.push(at + w);
		}
		if (area < w * h * 0.03) return {left: 10, top: 10, width: 80, height: 80, over: hole};
		// Grow under a frame drawn above the thumbnail, shrink inside an opaque screen.
		const pad = hole ? -0.4 : 0.4, clamp = n => Math.round(Math.max(0, Math.min(100, n)) * 100) / 100;
		const left = clamp(minX / w * 100 + pad), top = clamp(minY / h * 100 + pad);
		return {left, top, width: clamp((maxX + 1) / w * 100 - pad - left), height: clamp((maxY + 1) / h * 100 - pad - top), over: hole};
	}
	function updatePreview() {
		if (!displayForm) return;
		const value = name => displayForm.querySelector('[name="' + name + '"]');
		const useDefaultColor = value('text_color_default').checked;
		value('text_color').disabled = useDefaultColor;
		const customFrame = !!frameUpload || (displayForm.dataset.scFrameCustom === '1' && !displayForm.elements.frame_reset?.checked);
		for (const name of ['frame_left', 'frame_top', 'frame_width', 'frame_height', 'frame_over']) value(name).disabled = !customFrame;
		const frame = !customFrame ? defaultFrame : {
			src: frameUpload ? frameUpload.src : displayForm.dataset.scFrame, ratio: frameUpload ? frameUpload.ratio : displayForm.dataset.scFrameRatio, over: value('frame_over').checked,
			box: {left: Number(value('frame_left').value) || 0, top: Number(value('frame_top').value) || 0, width: Number(value('frame_width').value) || 100, height: Number(value('frame_height').value) || 100}
		};
		admin.querySelectorAll('[data-sc-preview-device]').forEach(preview => {
			const mobile = preview.dataset.scPreviewDevice === 'mobile';
			const columns = Math.max(1, Math.min(mobile ? 4 : 8, Number(value(mobile ? 'mobile_columns' : 'columns').value) || 1));
			const grid = preview.querySelector('[data-sc-preview-grid]');
			preview.toggleAttribute('data-custom-color', !useDefaultColor);
			preview.style.setProperty('--preview-text', value('text_color').value);
			grid.toggleAttribute('data-frame', value('thumb_frame').checked);
			grid.toggleAttribute('data-frame-over', frame.over);
			grid.style.setProperty('--sc-frame', 'url("' + frame.src + '")');
			grid.style.setProperty('--sc-frame-ratio', frame.ratio);
			grid.style.setProperty('--sc-win-l', frame.box.left + '%');
			grid.style.setProperty('--sc-win-t', frame.box.top + '%');
			grid.style.setProperty('--sc-win-w', frame.box.width + '%');
			grid.style.setProperty('--sc-win-h', frame.box.height + '%');
			const count = columns * 2;
			while (grid.children.length > count) grid.lastElementChild.remove();
			while (grid.children.length < count) {
				const card = document.createElement('article');
				card.innerHTML = '<div class="sc-preview-cover"></div><strong data-sc-preview-title>영상 제목이 여기에 표시됩니다</strong><small data-sc-preview-meta></small>';
				grid.append(card);
			}
			grid.style.setProperty('--preview-columns', columns);
			grid.style.setProperty('--preview-ratio', value('cover_ratio').value === 'shorts' ? '9/16' : '16/9');
			preview.querySelector('[data-sc-preview-columns]').textContent = (mobile ? '모바일' : 'PC') + ' / ' + columns + '열';
			preview.querySelector('[data-sc-preview-heading]').textContent = value('gallery_heading').value;
			grid.querySelectorAll('article').forEach(card => {
				card.querySelector('[data-sc-preview-title]').hidden = !value('title').checked;
				const parts = [];
				if (value('channel').checked) parts.push('YouTube 채널명');
				if (value('name').checked) parts.push('표시 이름');
				if (value('date').checked) parts.push('2026.12.04');
				if (value('views').checked) parts.push('조회수 1.2만회');
				if (value('duration').checked) parts.push('3:48');
				card.querySelector('[data-sc-preview-meta]').textContent = parts.join(' / ');
			});
		});
	}
	displayForm?.addEventListener('input', updatePreview);
	displayForm?.addEventListener('change', updatePreview);
	frameFile?.addEventListener('change', async () => {
		const file = frameFile.files[0];
		if (frameUpload) { URL.revokeObjectURL(frameUpload.src); frameUpload = null; frameData = ''; }
		if (file) {
			const src = URL.createObjectURL(file);
			try {
				if (!/^image\/(png|webp)$/.test(file.type) || file.size > 1572864) throw new Error('PNG 또는 WebP, 1.5MB 이하 이미지를 선택하세요.');
				const image = new Image(); image.src = src; await image.decode();
				if (Math.min(image.naturalWidth, image.naturalHeight) < 64 || Math.max(image.naturalWidth, image.naturalHeight) > 2000) throw new Error('가로 세로 64~2000px 이미지를 선택하세요.');
				frameData = await new Promise((resolve, reject) => { const reader = new FileReader(); reader.onload = () => resolve(reader.result); reader.onerror = reject; reader.readAsDataURL(file); });
				const found = detectFrameWindow(image);
				frameUpload = {src, ratio: image.naturalWidth + '/' + image.naturalHeight};
				displayForm.elements.frame_left.value = found.left; displayForm.elements.frame_top.value = found.top;
				displayForm.elements.frame_width.value = found.width; displayForm.elements.frame_height.value = found.height;
				displayForm.elements.frame_over.checked = found.over;
			} catch (error) {
				URL.revokeObjectURL(src); frameFile.value = ''; frameData = '';
				announce('error', error?.message || '이미지를 읽지 못했습니다.');
			}
		}
		updatePreview();
	});
	updatePreview();

	const registrantQuery = admin.querySelector('[data-sc-registrant-query]');
	const registrantFilter = admin.querySelector('[data-sc-registrant-filter]');
	let registrantTimer, registrantSearch = 0;
	registrantQuery?.addEventListener('input', () => {
		clearTimeout(registrantTimer); const search = ++registrantSearch;
		registrantTimer = setTimeout(async () => {
			const status = admin.querySelector('[data-sc-registrant-search-status]'); status.textContent = '회원을 찾는 중입니다.';
			try {
				const result = await request({cinema_operation:'registrant_search',registrant_query:registrantQuery.value});
				if (search !== registrantSearch) return;
				if (Number(result.error)) throw result;
				registrantFilter.querySelectorAll('[data-sc-found-member]').forEach(e => { if (!e.selected) e.remove(); });
				for (const item of result.cinema_registrants || []) {
					if (Array.from(registrantFilter.options).some(e => e.value === item.value)) continue;
					const option = document.createElement('option'); option.value = item.value; option.textContent = item.label; option.dataset.scFoundMember = '1'; registrantFilter.append(option);
				}
				status.textContent = (result.cinema_registrants || []).length ? '등록자 선택 목록에서 회원을 선택하세요.' : '일치하는 등록 회원이 없습니다.';
			} catch (error) { if (search === registrantSearch) status.textContent = error?.message || '회원 검색에 실패했습니다.'; }
		}, 300);
	});
	registrantFilter?.addEventListener('change', () => { const channel = registrantFilter.form.elements.channel; if (channel) channel.value = ''; registrantFilter.form.requestSubmit(); });
	const registrantDialog = admin.querySelector('[data-sc-registrant-dialog]');
	let registrantTrigger;
	registrantDialog?.querySelector('[data-sc-registrant-close]').addEventListener('click', () => registrantDialog.close());
	registrantDialog?.addEventListener('close', () => registrantTrigger?.focus());
	const fields = Array.from(admin.querySelectorAll('[data-sc-id]:not(:disabled)'));
	const selectedCount = admin.querySelector('[data-sc-selection]');
	const all = admin.querySelector('[data-sc-all]');
	const batchButtons = admin.querySelectorAll('[data-sc-operation="hide"], [data-sc-operation="show"], [data-sc-operation="category_assign"]');
	const noticeKey = 'stack-cinema-admin-feedback:' + (admin.dataset.scMember || 'admin');
	const removeDialog = admin.querySelector('[data-sc-remove-dialog]');
	let removeTrigger;
	let busy = false;
	let candidateAnchor = null;
	let videoAnchor = null;
	const collectionHelp = admin.querySelector('[data-sc-collection-dialog]');
	const collectionHelpButton = admin.querySelector('[data-sc-collection-help]');
	collectionHelpButton?.addEventListener('click', () => collectionHelp.showModal());
	collectionHelp?.querySelector('[data-sc-collection-close]').addEventListener('click', () => collectionHelp.close());
	collectionHelp?.addEventListener('close', () => collectionHelpButton.focus());
	const apiHelp = admin.querySelector('[data-sc-api-dialog]');
	const apiHelpButton = admin.querySelector('[data-sc-api-help]');
	apiHelpButton?.addEventListener('click', () => apiHelp.showModal());
	apiHelp?.querySelector('[data-sc-api-close]').addEventListener('click', () => apiHelp.close());
	apiHelp?.addEventListener('close', () => apiHelpButton.focus());

	removeDialog?.addEventListener('close', () => {
		const button = removeTrigger;
		removeTrigger = null;
		if (removeDialog.returnValue === 'remove' && button) {
			submit('manual_remove', {video_id: button.dataset.video}, button);
		}
	});

	function updateSelection() {
		const count = fields.filter((field) => field.checked && !field.disabled).length;
		if (selectedCount) selectedCount.textContent = count + '개 선택';
		if (all) {
			all.checked = count > 0 && count === fields.length;
			all.indeterminate = count > 0 && count < fields.length;
		}
		batchButtons.forEach((button) => { button.disabled = busy || count === 0; });
	}

	function announce(state, message) {
		feedback.dataset.state = state;
		feedback.hidden = false;
		feedback.textContent = message;
	}

	try {
		const notice = sessionStorage.getItem(noticeKey);
		if (notice) {
			sessionStorage.removeItem(noticeKey);
			announce('success', notice);
		}
	} catch {}
	updateSelection();

	const collectionForm = admin.querySelector('[data-sc-form="collection_save"]');
	function playlistRules(form) {
		return Array.from(form.querySelectorAll('[name="playlist_choice"]:checked'), field => {
			const category = Array.from(form.querySelectorAll('[data-sc-playlist-category]')).find(el => el.dataset.playlist === field.value);
			const priority = Array.from(form.querySelectorAll('[data-sc-playlist-priority]')).find(el => el.dataset.playlist === field.value);
			return {playlist_id:field.value,category_id:category?.value || '',priority:priority?.value || '1000'};
		});
	}
	const draftKey = collectionForm ? 'stack-cinema-discovery-draft:' + (admin.dataset.scMember || 'admin') + ':' + collectionForm.elements.channel_id.value : null;
	if (draftKey) {
		try {
			const saved = sessionStorage.getItem(draftKey);
			sessionStorage.removeItem(draftKey);
			const draft = saved ? JSON.parse(saved) : null;
			if (draft && Date.now() - draft.created < 600000) {
				for (const name of ['target', 'shorts', 'registration', 'default_category', 'interval']) {
					const field = collectionForm.elements[name];
					if (!field.disabled && Array.from(field.options).some(option => !option.disabled && option.value === draft[name])) field.value = draft[name];
				}
				if (Array.isArray(draft.rules)) draft.rules.forEach(rule => {
					const category = Array.from(collectionForm.querySelectorAll('[data-sc-playlist-category]')).find(el => el.dataset.playlist === rule.playlist_id);
					const priority = Array.from(collectionForm.querySelectorAll('[data-sc-playlist-priority]')).find(el => el.dataset.playlist === rule.playlist_id);
					if (category && category.dataset.scLocked !== '1' && Array.from(category.options).some(option => option.value === rule.category_id)) category.value = rule.category_id;
					if (priority && priority.dataset.scLocked !== '1' && /^[1-9][0-9]{0,2}$|^1000$/.test(rule.priority)) priority.value = rule.priority;
				});
				if (Array.isArray(draft.playlists)) collectionForm.querySelectorAll('[name="playlist_choice"]').forEach(field => {
					if (!field.disabled) field.checked = draft.playlists.includes(field.value);
				});
			}
		} catch {}
	}

	function updatePlaylistSection() {
		if (!collectionForm) return;
		const section = collectionForm.querySelector('[data-sc-playlist-section]');
		if (section) {
			section.hidden = collectionForm.querySelector('[name="target"]').value !== 'playlists';
			section.querySelectorAll('.sc-playlist-card').forEach(card => {
				const enabled = !section.hidden && card.querySelector('[name="playlist_choice"]').checked;
				card.querySelectorAll('[data-sc-playlist-category],[data-sc-playlist-priority]').forEach(field => { field.disabled = !enabled || field.dataset.scLocked === '1'; });
			});
		}
	}
	updatePlaylistSection();

	function request(data) {
		return new Promise((resolve, reject) => {
			window.exec_json(admin.dataset.scEndpoint || 'stack_cinema.procStack_cinemaAdminSave', data, resolve, (error) => { reject(error); return false; });
		});
	}

	async function submit(operation, values, trigger) {
		if (busy) return;
		busy = true;
		updateSelection();
		if (trigger) trigger.disabled = true;
		announce('pending', operation === 'sync' ? '영상을 갱신하는 중입니다.' : '처리 중입니다.');
		try {
			let result;
			let batches = 0;
			do {
				result = await request({cinema_operation: operation, ...values});
				if (Number(result.error)) throw result;
				batches++;
				if (result.cinema_configure) {
					const url = new URL(location.href);
					url.searchParams.set('tab', 'collection');
					url.searchParams.set('source', result.cinema_configure);
					location.assign(url.href); return;
				}
				if ((operation === 'add' || operation === 'collection_save') && result.cinema_pending && result.cinema_channel) {
					operation = 'sync';
					values = {channel_id: result.cinema_channel};
					feedback.textContent = '나머지 영상을 가져오는 중입니다.';
				}
			} while ((operation === 'sync' || operation === 'playlist_fetch') && result.cinema_pending && batches < 10);
			try {
				sessionStorage.setItem(noticeKey, operation === 'playlist_fetch' && result.cinema_pending ? '재생목록 조회가 남아 있습니다. 재생목록 조회를 다시 눌러 주세요.' : result.cinema_pending ? '일부 영상이 남아 있습니다. 수집 계속 버튼으로 나머지를 가져올 수 있습니다.' : '작업을 완료했습니다.');
			} catch {}
			if (operation === 'playlist_fetch' && collectionForm && draftKey) {
				// Discovery refreshes metadata only; do not revert the administrator's unsaved policy.
				try {
					sessionStorage.setItem(draftKey, JSON.stringify({
						rules: playlistRules(collectionForm), default_category: collectionForm.elements.default_category.value, created: Date.now(), target: collectionForm.elements.target.value,
						interval: collectionForm.elements.interval.value, shorts: collectionForm.elements.shorts.value, registration: collectionForm.elements.registration.value,
						playlists: Array.from(collectionForm.querySelectorAll('[name="playlist_choice"]:checked'), field => field.value)
					}));
				} catch {
					announce('success', '재생목록을 조회했습니다. 현재 선택을 유지하기 위해 화면을 새로고침하지 않았습니다. 설정을 적용한 후 다시 조회하세요.');
					return;
				}
			}
			location.reload();
		} catch (error) {
			announce('error', error?.message || '요청에 실패했습니다.');
		} finally {
			busy = false;
			if (trigger) trigger.disabled = false;
			updateSelection();
		}
	}

	admin.addEventListener('submit', (event) => {
		const form = event.target;
		if (!form.dataset.scForm) return;
		event.preventDefault();
		const values = Object.fromEntries(new FormData(form));
		if (form.dataset.scForm === 'display' && frameData) values.frame_data = frameData;
		if (form.dataset.scForm === 'permissions') {
			const permissions = {};
			form.querySelectorAll('[data-sc-permission]:checked').forEach(field => { (permissions[field.dataset.scPermission] ||= []).push(field.value); });
			values.permissions = JSON.stringify(permissions);
		}
		if (form.dataset.scForm === 'collection_save') {
			for (const name of ['target', 'shorts', 'registration', 'default_category', 'interval']) values[name] = form.elements[name].value;
		}
		if (form.dataset.scForm === 'collection_save') {
			values.playlist_ids = Array.from(form.querySelectorAll('[name="playlist_choice"]:checked'), (e) => e.value).join(',');
			values.playlist_rules = JSON.stringify(playlistRules(form));
			if (values.target === 'playlists' && !values.playlist_ids) { announce('error', '재생목록을 하나 이상 선택하세요.'); return; }
			if (!confirm('설정을 적용하고 새 수집을 시작할까요? 전체 수집 완료 후 대상 목록이 교체됩니다. 개별 등록과 노출 제외 설정은 유지됩니다.')) return;
		}
		submit(form.dataset.scForm, values, event.submitter);
	});

	admin.addEventListener('click', (event) => {
		const registrant = event.target.closest('[data-sc-registrant]');
		if (registrant && registrantDialog) {
			registrantTrigger = registrant;
			registrantDialog.querySelector('[data-sc-registrant-name]').textContent = registrant.dataset.scRegistrant;
			const link = registrantDialog.querySelector('[data-sc-registrant-link]');
			if (link) { link.hidden = !registrant.dataset.scRegistrantUrl; if (!link.hidden) link.href = registrant.dataset.scRegistrantUrl; }
			registrantDialog.showModal(); return;
		}
		if (event.target.matches('[data-sc-id]')) {
			const current = fields.indexOf(event.target);
			const anchor = fields.indexOf(videoAnchor);
			if (event.shiftKey && anchor >= 0) {
				for (let index = Math.min(anchor, current); index <= Math.max(anchor, current); index++) {
					if (!fields[index].disabled) fields[index].checked = event.target.checked;
				}
			}
			videoAnchor = event.target;
			updateSelection();
			return;
		}
		if (event.target.matches('[data-sc-candidate]')) {
			const fields = Array.from(admin.querySelectorAll('[data-sc-candidate]'));
			const current = fields.indexOf(event.target);
			const anchor = fields.indexOf(candidateAnchor);
			if (event.shiftKey && anchor >= 0) {
				for (let index = Math.min(anchor, current); index <= Math.max(anchor, current); index++) {
					if (!fields[index].disabled) fields[index].checked = event.target.checked;
				}
			}
			candidateAnchor = event.target;
			return;
		}

		const button = event.target.closest('[data-sc-operation]');
		if (!button) return;
		const operation = button.dataset.scOperation;
		const values = {};
		if (button.dataset.channel) values.channel_id = button.dataset.channel;
		if (operation === 'category_change') {
			values.category_id = button.dataset.category; values.direction = button.dataset.direction;
			if (values.direction === 'delete' && !confirm('“' + button.dataset.categoryTitle + '” 카테고리를 삭제할까요? 영상은 미분류로 이동합니다. 삭제한 분류와 지정 이력은 복원되지 않습니다.')) return;
		}
		if (operation === 'category_assign') {
			values.category_id = admin.querySelector('[data-sc-batch-category]').value;
			values.video_ids = fields.filter(field => field.checked && !field.disabled).map(field => field.value).join(',');
		}
		if (operation === 'channel_remove') {
			if (busy || !confirm('“' + button.dataset.channelTitle + '” 채널을 삭제할까요?\n해당 채널의 수집 설정과 수집 영상이 삭제됩니다.\n다른 등록 경로가 없는 수집 영상은 분류, 노출, 재생 설정과 등록 해제 기록도 삭제됩니다.\n개별 URL 등록 영상, 다른 수집원의 영상, 공용 카테고리와 API 키는 유지됩니다.\n삭제한 설정은 복원할 수 없으며 채널을 다시 등록할 수 있습니다.')) return;
		}
		if (operation === 'manual_remove') {
			if (busy || removeDialog.open) return;
			removeTrigger = button;
			removeDialog.returnValue = '';
			removeDialog.querySelector('[data-sc-remove-name]').textContent = button.dataset.videoTitle;
			removeDialog.showModal();
			return;
		}
		if (operation === 'candidate_register' || operation === 'candidate_unregister') {
			values.video_ids = Array.from(admin.querySelectorAll('[data-sc-candidate]:checked'), (e) => e.value).join(',');
		}
		if (operation === 'hide' || operation === 'show') {
			values.video_ids = Array.from(admin.querySelectorAll('[data-sc-id]:checked:not(:disabled)'), (item) => item.value).join(',');
		}
		submit(operation, values, button);
	});
	admin.addEventListener('change', (event) => {
		if (event.target.matches('[data-sc-form="collection_save"] select[name="target"]')) {
			updatePlaylistSection(); return;
		}
		if (event.target.matches('[name="playlist_choice"]')) { updatePlaylistSection(); return; }
		if (event.target.matches('[data-sc-video-category]')) { const field = event.target; submit('category_assign', {video_ids:field.dataset.video,category_id:field.value}, field); return; }
		if (event.target.matches('[data-sc-kind]')) {
			const select = event.target;
			submit('video_kind', {video_id: select.dataset.video, video_kind: select.value}, select); return;
		}
		if (event.target.matches('[data-sc-candidate], [data-sc-candidate-all]')) {
			if (event.target.matches('[data-sc-candidate-all]')) {
				admin.querySelectorAll('[data-sc-candidate]').forEach(e => {e.checked = event.target.checked;});
				candidateAnchor = null;
			}
			const count = admin.querySelectorAll('[data-sc-candidate]:checked').length;
			admin.querySelector('[data-sc-candidate-count]').textContent = count + '개 선택';
			const candidateAll = admin.querySelector('[data-sc-candidate-all]');
			if (candidateAll) {
				candidateAll.checked = count > 0 && count === admin.querySelectorAll('[data-sc-candidate]').length;
				candidateAll.indeterminate = count > 0 && !candidateAll.checked;
			}
			admin.querySelectorAll('[data-sc-operation^="candidate_"]').forEach(e => {e.disabled = !count;}); return;
		}
		if (event.target.matches('[data-sc-playback-ratio]')) {
			const select = event.target;
			submit('playback_ratio', {video_id: select.dataset.video, playback_ratio: select.value}, select);
			return;
		}
		if (event.target.matches('[data-sc-page-size]')) {
			event.target.form.requestSubmit();
			return;
		}
		if (event.target === all) {
			videoAnchor = null;
			fields.forEach((field) => { if (!field.disabled) field.checked = all.checked; });
		} else if (!event.target.matches('[data-sc-id]')) {
			return;
		}
		updateSelection();
	});
});

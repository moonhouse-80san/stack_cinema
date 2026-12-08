document.addEventListener('DOMContentLoaded', () => {
	const gallery = document.querySelector('[data-sc-gallery]');
	if (!gallery) return;
	const player = gallery.querySelector('dialog');
	const title = player.querySelector('h2');
	const frame = player.querySelector('.sc-frame');
	const theater = player.querySelector('[data-sc-theater]');
	const recovery = player.querySelector('[data-sc-recovery]');
	const message = recovery?.querySelector('[role="status"]');
	const retry = recovery?.querySelector('button');
	let opener;
	let apiRequest;
	let attempt;

	function loadPlayerApi() {
		if (typeof window.YT?.Player === 'function') return Promise.resolve(window.YT);
		if (apiRequest) return apiRequest;
		apiRequest = new Promise((resolve, reject) => {
			const script = document.createElement('script');
			const previous = window.onYouTubeIframeAPIReady;
			const ready = () => {
				if (window.onYouTubeIframeAPIReady === ready) window.onYouTubeIframeAPIReady = previous;
				clearTimeout(deadline);
				resolve(window.YT);
				if (typeof previous === 'function') previous();
			};
			const failed = () => {
				clearTimeout(deadline);
				if (window.onYouTubeIframeAPIReady === ready) window.onYouTubeIframeAPIReady = previous;
				script.remove();
				reject();
			};
			const deadline = setTimeout(failed, 10000);
			window.onYouTubeIframeAPIReady = ready;
			script.onerror = failed;
			script.src = 'https://www.youtube.com/iframe_api';
			document.head.append(script);
		}).catch(() => {
			apiRequest = undefined;
			return null;
		});
		return apiRequest;
	}

	function clearAttempt() {
		const old = attempt;
		attempt = undefined;
		if (old) {
			clearTimeout(old.timer);
			old.youtube?.destroy();
		}
		frame.replaceChildren();
		if (recovery) {
			recovery.hidden = true;
			message.textContent = '';
		}
	}

	function showRecovery(current, reason) {
		if (attempt !== current || !player.open || current.playing) return;
		clearTimeout(current.timer);
		current.reason = reason;
		recovery.hidden = false;
		message.textContent = reason === 'blocked'
			? '자동 재생이 차단되었습니다.'
			: '영상 재생이 시작되지 않았습니다.';
		retry.textContent = reason === 'blocked' ? '재생' : '재생 다시 시도';
	}

	function waitForPlayback(current) {
		current.timer = setTimeout(() => showRecovery(current, 'retry'), 9000);
	}

	async function loadVideo(id) {
		clearAttempt();
		const current = { id, reason: 'retry', playing: false };
		attempt = current;
		const iframe = document.createElement('iframe');
		iframe.title = title.textContent;
		iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
		iframe.allowFullscreen = true;
		iframe.referrerPolicy = 'strict-origin-when-cross-origin';
		const params = new URLSearchParams({
			autoplay: '1', playsinline: '1', fs: '1', enablejsapi: '1', origin: location.origin,
		});
		iframe.src = 'https://www.youtube.com/embed/' + id + '?' + params;
		frame.append(iframe);
		if (!recovery) return;
		waitForPlayback(current);

		const api = await loadPlayerApi();
		if (!api || attempt !== current || !player.open) return;
		current.youtube = new api.Player(iframe, {
			events: {
				onReady: ({ target }) => {
					if (target.getPlayerState() === api.PlayerState.PLAYING) started();
				},
				onStateChange: ({ data }) => {
					if (data === api.PlayerState.PLAYING) started();
				},
				onError: () => showRecovery(current, 'retry'),
				onAutoplayBlocked: () => showRecovery(current, 'blocked'),
			},
		});

		function started() {
			if (attempt !== current || !player.open) return;
			current.playing = true;
			clearTimeout(current.timer);
			recovery.hidden = true;
			message.textContent = '';
		}
	}

	retry?.addEventListener('click', () => {
		if (!attempt) return;
		if (attempt.reason === 'blocked' && attempt.youtube) {
			recovery.hidden = true;
			waitForPlayback(attempt);
			attempt.youtube.playVideo();
		} else {
			loadVideo(attempt.id);
		}
	});

	gallery.addEventListener('click', (event) => {
		const card = event.target.closest('[data-sc-video]');
		if (!card || player.open) return;
		const id = card.dataset.scVideo;
		if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;

		opener = card;
		player.classList.toggle('sc-player-shorts', card.dataset.scPlaybackRatio === 'shorts');
		title.textContent = card.dataset.scTitle;
		player.showModal();
		loadVideo(id);
	});
	player.querySelector('[data-sc-close]').addEventListener('click', () => player.close());
	player.addEventListener('click', (event) => {
		if (event.target !== player) return;
		const rect = player.getBoundingClientRect();
		if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) {
			player.close();
		}
	});
	theater.addEventListener('click', () => {
		const active = player.classList.toggle('sc-wide');
		theater.setAttribute('aria-pressed', String(active));
		theater.setAttribute('aria-label', active ? '기본 크기' : '영화관 모드');
		theater.title = active ? '기본 크기' : '영화관 모드';
	});
	player.addEventListener('close', () => {
		if (player.open) return;
		clearAttempt();
		player.classList.remove('sc-wide', 'sc-player-shorts');
		theater.setAttribute('aria-pressed', 'false');
		theater.setAttribute('aria-label', '영화관 모드');
		theater.title = '영화관 모드';
		opener?.focus();
	});

	function refresh(remaining) {
		if (!remaining || document.hidden || typeof window.exec_json !== 'function') return;
		window.exec_json('stack_cinema.procStack_cinemaRefresh', {}, (response) => {
			if (!Number(response.error) && response.cinema_pending) {
				window.setTimeout(() => refresh(remaining - 1), 3000);
			}
		}, (error, xhr) => {
			// Background collection must never interrupt browsing with the core AJAX alert.
			const reason = ['error', 'timeout', 'abort', 'parsererror'].includes(error?.message) ? error.message : 'request_failed';
			console.warn('[Stack Cinema] 자동 갱신 요청 실패', {status: Number(xhr?.status) || 0, reason});
			return false;
		});
	}
	if (gallery.dataset.refresh === '1') refresh(5);
});

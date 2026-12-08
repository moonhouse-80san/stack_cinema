<?php
namespace Rhymix\Modules\Stack_cinema\Models;

use Rhymix\Framework\DB;

/** Channel policies, public playlist discovery and explicitly approved candidates. */
class Collection
{
	/** Keep older installations readable until the additive schema update completes. */
	public static function installed(): bool
	{
		// Rhymix uses unbuffered PDO results; finish the preceding statement first.
		Gallery::query('SELECT 1')->fetchAll();
		return DB::getInstance()->isTableExists('stack_cinema_collection')
			&& DB::getInstance()->isTableExists('stack_cinema_candidates')
			&& DB::getInstance()->isTableExists('stack_cinema_playlists')
			&& DB::getInstance()->isTableExists('stack_cinema_kind');
	}

	public const INTERVALS = [1800 => '30분', 3600 => '1시간', 7200 => '2시간', 21600 => '6시간', 43200 => '12시간', 86400 => '24시간'];

	public static function interval(string $id): int
	{
		Gallery::query('SELECT 1')->fetchAll();
		if (!DB::getInstance()->isTableExists('stack_cinema_intervals')) return 1800;
		$value = Gallery::column(Gallery::query('SELECT seconds FROM stack_cinema_intervals WHERE channel_id=?', $id));
		return $value === false ? 1800 : self::validateInterval((string) $value);
	}

	public static function validateInterval(string $value): int
	{
		if (!ctype_digit($value) || !isset(self::INTERVALS[(int) $value])) throw new \InvalidArgumentException('수집 간격을 확인하세요.');
		return (int) $value;
	}

	/** Read one policy without changing a legacy channel. */
	public static function policy(string $id): object
	{
		$row = Gallery::row(Gallery::query('SELECT * FROM stack_cinema_collection WHERE channel_id=?', $id));
		return $row ?: (object) ['channel_id' => $id, 'target' => 'uploads', 'registration' => 'auto',
			'shorts' => 'include', 'playlist_ids' => '[]', 'ready' => 0, 'scan_id' => null];
	}

	/** A new source is dormant until its initial policy is explicitly applied. */
	public static function awaiting(string $id): bool
	{
		return self::installed() && (int) (self::policy($id)->configured ?? 0) === 2;
	}

	/** Retain registration-form choices as a draft without collecting any video. */
	public static function draft(string $id, string $target, string $registration, string $shorts, string $category): void
	{
		self::_locked(static function () use ($id, $target, $registration, $shorts, $category): void {
			if (!self::awaiting($id)) throw new \InvalidArgumentException('이미 수집 설정을 적용한 채널입니다.');
			if (!in_array($target, ['uploads', 'playlists'], true) || !in_array($registration, ['auto', 'selected'], true) || !in_array($shorts, ['include', 'exclude'], true)) throw new \InvalidArgumentException('수집 조건을 확인하세요.');
			$db = DB::getInstance(); Gallery::begin();
			try
			{
				Categories::setChannel($id, $category);
				Gallery::query('UPDATE stack_cinema_collection SET target=?,registration=?,shorts=? WHERE channel_id=? AND configured=2', $target, $registration, $shorts, $id);
				Gallery::commit();
			}
			catch (\Throwable $error) { Gallery::rollback(); throw $error; }
		});
	}

	/** List cached discoveries; API calls happen only on the explicit refresh action. */
	public static function playlists(string $id): array
	{
		return Gallery::query('SELECT * FROM stack_cinema_playlists WHERE channel_id=? ORDER BY title,playlist_id', $id)->fetchAll(\PDO::FETCH_OBJ);
	}

	/** Discover one API page without discarding a saved selection. */
	public static function discover(string $key, string $id): bool
	{
		$pending = false;
		self::_locked(static function () use ($key, $id, &$pending): void
		{
			$pending = self::_discover($key, $id);
		});
		return $pending;
	}

	/** Discover one page while holding the shared source lock. */
	private static function _discover(string $key, string $id): bool
	{
		self::_channel($id);
		$p = self::policy($id);
		$params = ['part' => 'snippet,contentDetails,status', 'channelId' => $id, 'maxResults' => 50];
		if (!empty($p->discovery_token))
		{
			$params['pageToken'] = $p->discovery_token;
		}
		$data = YouTube::request($key, 'playlists', $params);
		$next = self::_token($data, $p->discovery_token ?? null);
		$db = DB::getInstance();
		Gallery::begin();
		try
		{
			Gallery::query('INSERT IGNORE INTO stack_cinema_collection (channel_id) VALUES (?)', $id);
			foreach ($data['items'] as $item)
			{
				$pid = $item['id'] ?? '';
				if (!is_string($pid) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $pid)
					|| ($item['snippet']['channelId'] ?? '') !== $id || ($item['status']['privacyStatus'] ?? '') !== 'public')
				{
					continue;
				}
				$thumb = $item['snippet']['thumbnails']['medium']['url'] ?? '';
				$thumb = is_string($thumb) && preg_match('~^https://(?:i.ytimg.com|img.youtube.com)/[^\s]+$~D', $thumb) ? substr($thumb, 0, 512) : '';
				Gallery::query('INSERT INTO stack_cinema_playlists (channel_id,playlist_id,title,thumbnail,item_count,seen_at)
					VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),thumbnail=VALUES(thumbnail),item_count=VALUES(item_count),seen_at=VALUES(seen_at)',
					$id, $pid, mb_substr($item['snippet']['title'] ?? '', 0, 255), $thumb, max(0, (int) ($item['contentDetails']['itemCount'] ?? 0)), time());
			}
			Gallery::query('UPDATE stack_cinema_collection SET discovery_token=? WHERE channel_id=?', $next, $id);
			Gallery::commit();
		}
		catch (\Throwable $e)
		{
			Gallery::rollback();
			throw $e;
		}
		return $next !== null;
	}

	/** Save a bounded, validated policy under the same lock as visitor synchronisation. */
	public static function configure(string $id, string $target, string $registration, string $shorts, array $ids, ?array $classification = null, ?int $interval = null): void
	{
		self::_channel($id);
		if ($interval !== null) self::validateInterval((string) $interval);
		if (!in_array($target, ['uploads', 'playlists'], true) || !in_array($registration, ['auto', 'selected'], true)
			|| !in_array($shorts, ['include', 'exclude'], true))
		{
			throw new \InvalidArgumentException('수집 대상, 등록 방식과 쇼츠 처리를 확인하세요.');
		}
		$ids = array_values(array_unique($ids));
		if (count($ids) > 100 || ($target === 'playlists' && !$ids))
		{
			throw new \InvalidArgumentException('재생목록을 1개 이상, 최대 100개 선택하세요.');
		}
		foreach ($ids as $pid)
		{
			if (!is_string($pid) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $pid)
				|| !Gallery::column(Gallery::query('SELECT 1 FROM stack_cinema_playlists WHERE channel_id=? AND playlist_id=?', $id, $pid)))
			{
				throw new \InvalidArgumentException('이 채널에서 불러온 공개 재생목록을 선택하세요.');
			}
		}
		if ($classification !== null) $ids = Categories::orderPlaylists($ids, $classification['rules']);
		self::_locked(static function () use ($id, $target, $registration, $shorts, $ids, $classification, $interval): void
		{
			$db = DB::getInstance();
			Gallery::begin();
			try
			{
				if ($interval !== null && self::interval($id) !== $interval) Gallery::query('INSERT INTO stack_cinema_intervals (channel_id,seconds) VALUES (?,?) ON DUPLICATE KEY UPDATE seconds=VALUES(seconds)', $id, $interval);
				if ($classification !== null) Categories::saveCollection($id, $classification['default_category'], $classification['rules']);
				// Previously registered videos stay approved when switching to selection mode.
				Gallery::query("UPDATE stack_cinema_candidates AS v JOIN stack_cinema_collection AS p ON p.channel_id=v.channel_id
					SET v.registered=1 WHERE v.channel_id=? AND v.active=1 AND p.active_registration='auto'", $id);
				Gallery::query('INSERT INTO stack_cinema_collection (channel_id,configured,target,registration,shorts,playlist_ids)
					VALUES (?,1,?,?,?,?) ON DUPLICATE KEY UPDATE configured=1,target=VALUES(target),registration=VALUES(registration),
					shorts=VALUES(shorts),playlist_ids=VALUES(playlist_ids),scan_id=NULL,scan_position=0,page_token=NULL',
					$id, $target, $registration, $shorts, json_encode($ids, JSON_THROW_ON_ERROR));
				Gallery::query('UPDATE stack_cinema_channels SET next_run=0,cursor_token=NULL,scan_id=NULL,last_error=NULL WHERE channel_id=?', $id);
				Gallery::commit();
			}
			catch (\Throwable $e)
			{
				Gallery::rollback();
				throw $e;
			}
		});
	}

	/** Advance one selected playlist page. Called under the catalogue's site lock. */
	public static function refresh(string $key, object $channel): void
	{
		if (self::awaiting($channel->channel_id)) throw new \InvalidArgumentException('수집 설정을 먼저 저장하세요.');
		$p = self::policy($channel->channel_id);
		$lists = $p->target === 'playlists' ? json_decode($p->playlist_ids, true, 512, JSON_THROW_ON_ERROR) : [$channel->uploads_id];
		$position = (int) ($p->scan_position ?? 0);
		if (!$lists || !isset($lists[$position]))
		{
			throw new \RuntimeException('수집할 재생목록을 먼저 선택하세요.');
		}
		$params = ['part' => 'contentDetails', 'playlistId' => $lists[$position], 'maxResults' => 50];
		if (!empty($p->page_token))
		{
			$params['pageToken'] = $p->page_token;
		}
		$page = YouTube::request($key, 'playlistItems', $params, Access::owner('channel', $channel->channel_id));
		$next = self::_token($page, $p->page_token ?? null);
		$ids = array_values(array_unique(array_filter(array_column(array_column($page['items'], 'contentDetails'), 'videoId'),
			static fn($id) => is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id))));
		$items = $ids ? YouTube::request($key, 'videos', ['part' => 'snippet,contentDetails,status,statistics', 'id' => implode(',', $ids)], Access::owner('channel', $channel->channel_id))['items'] : [];
		Stats::save($items);
		$scan = $p->scan_id ?: bin2hex(random_bytes(16));
		$now = time();
		$db = DB::getInstance();
		Limits::videos(Access::owner('channel', $channel->channel_id), array_column(array_filter($items, static fn($item) => preg_match('/^UC[A-Za-z0-9_-]{22}$/D', $item['snippet']['channelId'] ?? '') && YouTube::video($item, $item['snippet']['channelId']) !== null), 'id'));
		Gallery::begin();
		try
		{
			foreach ($items as $item)
			{
				$owner = $item['snippet']['channelId'] ?? '';
				if (!is_string($owner) || !preg_match('/^UC[A-Za-z0-9_-]{22}$/D', $owner))
				{
					continue;
				}
				$row = YouTube::video($item, $owner);
				if (!$row)
				{
					continue;
				}
				Categories::initial($row[0], $channel->channel_id, $p->target === 'playlists' ? $lists[$position] : '');
				$registered = (int) (bool) Gallery::column(Gallery::query('SELECT 1 FROM stack_cinema_videos WHERE channel_id=? AND video_id=?', $channel->channel_id, $row[0]));
				Gallery::query('INSERT INTO stack_cinema_candidates
					(channel_id,video_id,owner_id,channel_title,title,thumbnail,published,duration,embeddable,seen_at,seen_scan,registered)
					VALUES (?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE owner_id=VALUES(owner_id),channel_title=VALUES(channel_title),
					title=VALUES(title),thumbnail=VALUES(thumbnail),published=VALUES(published),duration=VALUES(duration),
					embeddable=VALUES(embeddable),seen_at=VALUES(seen_at),seen_scan=VALUES(seen_scan)',
					$channel->channel_id, $row[0], $owner, mb_substr($item['snippet']['channelTitle'] ?? '', 0, 255),
					$row[2], $row[3], $row[4], $row[5], $row[6], $now, $scan, $registered);
			}
			if ($next === null)
			{
				$position++;
			}
			$complete = $position >= count($lists);
			if ($complete)
			{
				// Only a successful complete scan may replace the active membership snapshot.
				Gallery::query('UPDATE stack_cinema_candidates SET active=IF(seen_scan=?,1,0) WHERE channel_id=?', $scan, $channel->channel_id);
				Gallery::query('UPDATE stack_cinema_collection SET ready=1,active_registration=registration,active_shorts=shorts,
					scan_id=NULL,scan_position=0,page_token=NULL WHERE channel_id=?', $channel->channel_id);
			}
			else
			{
				Gallery::query('UPDATE stack_cinema_collection SET scan_id=?,scan_position=?,page_token=? WHERE channel_id=?', $scan, $position, $next, $channel->channel_id);
			}
			Gallery::query('UPDATE stack_cinema_channels SET cursor_token=?,next_run=?,last_success=?,last_error=NULL WHERE channel_id=?',
				$complete ? null : 'collection', $complete ? $now + self::interval($channel->channel_id) : $now, $now, $channel->channel_id);
			Gallery::commit();
		}
		catch (\Throwable $e)
		{
			Gallery::rollback();
			throw $e;
		}
	}

	/** SQL predicate shared by public exposure, duplicate resolution and counts. */
	public static function eligible(string $v = 'cv', string $p = 'cp', string $k = 'ck'): string
	{
		return "$v.active=1 AND ($p.active_registration='auto' OR $v.registered=1)
			AND " . (Access::installed() ? "NOT EXISTS (SELECT 1 FROM stack_cinema_source_cancel AS scx WHERE scx.channel_id=$v.channel_id AND scx.video_id=$v.video_id) AND " : "") . "($p.active_shorts='include' OR COALESCE($k.kind,IF($v.duration>180,'video','unknown'))='video')";
	}

	/** Build the additional catalogue branch, resolving overlaps before pagination. */
	public static function catalogue(bool $public): string
	{
		$eligible = self::eligible();
		$other = self::eligible('ov', 'op', 'ok');
		$enabled = $public ? ' AND cc.enabled=1' : '';
		$otherEnabled = $public ? ' AND oc.enabled=1' : '';
		return " UNION ALL SELECT cv.video_id,cv.owner_id AS channel_id,cv.title,cv.thumbnail,cv.published,cv.duration,
			cv.embeddable,cv.seen_at,cv.channel_title,cc.enabled,0 AS manual,cv.channel_id AS source_id
			FROM stack_cinema_candidates AS cv
			JOIN stack_cinema_collection AS cp ON cp.channel_id=cv.channel_id AND cp.ready=1
			JOIN stack_cinema_channels AS cc ON cc.channel_id=cv.channel_id
			LEFT JOIN stack_cinema_kind AS ck ON ck.video_id=cv.video_id
			WHERE $eligible $enabled AND NOT EXISTS (SELECT 1 FROM stack_cinema_manual AS cm WHERE cm.video_id=cv.video_id)
			AND NOT EXISTS (SELECT 1 FROM stack_cinema_videos AS lv JOIN stack_cinema_channels AS lc ON lc.channel_id=lv.channel_id
				LEFT JOIN stack_cinema_collection AS lp ON lp.channel_id=lc.channel_id
				WHERE lv.video_id=cv.video_id AND COALESCE(lp.ready,0)=0 AND lv.seen_at>UNIX_TIMESTAMP()-2592000"
			. ($public ? ' AND lc.enabled=1 AND lv.embeddable=1' : '') . ")
			AND NOT EXISTS (SELECT 1 FROM stack_cinema_candidates AS ov
				JOIN stack_cinema_collection AS op ON op.channel_id=ov.channel_id AND op.ready=1
				JOIN stack_cinema_channels AS oc ON oc.channel_id=ov.channel_id
				LEFT JOIN stack_cinema_kind AS ok ON ok.video_id=ov.video_id
				WHERE ov.video_id=cv.video_id AND ov.channel_id<cv.channel_id AND ov.seen_at>UNIX_TIMESTAMP()-2592000
				AND $other $otherEnabled" . ($public ? ' AND ov.embeddable=1' : '') . ")";
	}

	/** Return one paginated candidate inbox, including unpublished selection requests. */
	public static function candidates(string $id, int $page, bool $unregistered = false): array
	{
		self::_channel($id);
		$cancel = self::cancelPredicate();
		$filter = $unregistered ? ' AND (' . $cancel . ')' : '';
		$count = (int) Gallery::column(Gallery::query('SELECT COUNT(*) FROM stack_cinema_candidates AS v WHERE v.channel_id=? AND v.active=1' . $filter, $id));
		$pages = max(1, (int) ceil($count / 24));
		$page = max(1, min($page, $pages));
		$offset = ($page - 1) * 24;
		$rows = Gallery::query("SELECT v.*, COALESCE(k.kind,IF(v.duration>180,'video','unknown')) AS kind,
			($cancel) AS unregistered
			FROM stack_cinema_candidates AS v LEFT JOIN stack_cinema_kind AS k ON k.video_id=v.video_id
			WHERE v.channel_id=? AND v.active=1 $filter ORDER BY v.published DESC,v.video_id DESC LIMIT 24 OFFSET $offset", $id)->fetchAll(\PDO::FETCH_OBJ);
		return [$rows, $page, $pages, $count];
	}

	/** Count cancellations in the currently collected channel membership, independent of the page filter. */
	public static function cancelledCount(string $id): int
	{
		return (int) Gallery::column(Gallery::query('SELECT COUNT(*) FROM stack_cinema_candidates AS v
			WHERE v.channel_id=? AND v.active=1 AND (' . self::cancelPredicate() . ')', $id));
	}

	/** Approve or revoke only explicit selection without touching manual entries or hidden flags. */
	public static function cancelPredicate(string $v = 'v'): string
	{
		return 'EXISTS (SELECT 1 FROM stack_cinema_unregistered AS u WHERE u.video_id=' . $v . '.video_id)'
			. (Access::installed() ? ' OR EXISTS (SELECT 1 FROM stack_cinema_source_cancel AS sx WHERE sx.channel_id=' . $v . '.channel_id AND sx.video_id=' . $v . '.video_id)' : '');
	}

	/** Register or cancel only this member-owned source, leaving other sources untouched. */
	public static function selectSource(string $channel, array $ids, bool $registered): void
	{
		self::_channel($channel);
		if (!$ids || count($ids) > 500) throw new \InvalidArgumentException('영상을 1~500개 선택하세요.');
		foreach ($ids as $id) if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) throw new \InvalidArgumentException('영상을 다시 선택하세요.');
		$db = DB::getInstance(); Gallery::begin();
		try
		{
			foreach (array_unique($ids) as $id)
			{
				$rows = Gallery::query('SELECT video_id FROM stack_cinema_candidates WHERE channel_id=? AND video_id=? AND active=1', $channel, $id)->fetchAll();
				if (!$rows) throw new \InvalidArgumentException('이 채널의 수집 영상만 선택하세요.');
				if ($registered)
				{
					$blocked = Gallery::query('SELECT video_id FROM stack_cinema_unregistered WHERE video_id=?', $id)->fetchAll();
					if ($blocked) throw new \InvalidArgumentException('관리자가 등록 해제한 영상입니다. 관리자에게 문의하세요.');
					Gallery::query('DELETE FROM stack_cinema_source_cancel WHERE channel_id=? AND video_id=?', $channel, $id);
				}
				else Gallery::query('INSERT IGNORE INTO stack_cinema_source_cancel (channel_id,video_id) VALUES (?,?)', $channel, $id);
				Gallery::query('UPDATE stack_cinema_candidates SET registered=? WHERE channel_id=? AND video_id=?', (int) $registered, $channel, $id);
			}
			Gallery::commit();
		}
		catch (\Throwable $e) { Gallery::rollback(); throw $e; }
	}

	/** Approve or revoke only explicit selection without touching manual entries or hidden flags. */
	public static function select(string $channel, array $ids, bool $registered): void
	{
		self::_channel($channel);
		if (!$ids || count($ids) > 500)
		{
			throw new \InvalidArgumentException('영상을 1개 이상 선택하세요.');
		}
		foreach ($ids as $id)
		{
			if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $id))
			{
				throw new \InvalidArgumentException('유효한 영상을 선택하세요.');
			}
		}
		$placeholders = implode(',', array_fill(0, count($ids), '?'));
		self::_locked(static function () use ($channel, $ids, $registered, $placeholders): void
		{
			$db = DB::getInstance();
			Gallery::begin();
			try
			{
				// Only actual candidates can create or clear a persistent cancellation.
				$valid = Gallery::query("SELECT video_id FROM stack_cinema_candidates WHERE channel_id=? AND active=1 AND video_id IN ($placeholders)",
					array_merge([$channel], $ids))->fetchAll(\PDO::FETCH_COLUMN);
				foreach ($valid as $id)
				{
					if ($registered)
					{
						Gallery::query('DELETE FROM stack_cinema_unregistered WHERE video_id=?', $id);
						if (Access::installed()) Gallery::query('DELETE FROM stack_cinema_source_cancel WHERE channel_id=? AND video_id=?', $channel, $id);
					}
					else
					{
						Gallery::query('INSERT IGNORE INTO stack_cinema_unregistered (video_id) VALUES (?)', $id);
					}
				}
				Gallery::query("UPDATE stack_cinema_candidates SET registered=? WHERE channel_id=? AND active=1 AND video_id IN ($placeholders)",
					array_merge([(int) $registered, $channel], $ids));
				Gallery::commit();
			}
			catch (\Throwable $error)
			{
				Gallery::rollback();
				throw $error;
			}
		});
	}

	/** Remove a source and its private state, preserving videos referenced elsewhere. */
	public static function remove(string $id): void
	{
		self::_channel($id);
		self::_locked(static function () use ($id): void
		{
			$db = DB::getInstance();
			Gallery::begin();
			try
			{
				$videos = Gallery::query('SELECT video_id FROM stack_cinema_videos WHERE channel_id=? UNION SELECT video_id FROM stack_cinema_candidates WHERE channel_id=? UNION SELECT video_id FROM stack_cinema_source_cancel WHERE channel_id=?', $id, $id, $id)->fetchAll(\PDO::FETCH_COLUMN);
				foreach (['stack_cinema_intervals', 'stack_cinema_source_cancel', 'stack_cinema_aliases', 'stack_cinema_channel_category', 'stack_cinema_playlist_category', 'stack_cinema_candidates', 'stack_cinema_playlists', 'stack_cinema_collection', 'stack_cinema_videos', 'stack_cinema_channels'] as $table)
				{
					Gallery::query('DELETE FROM ' . $table . ' WHERE channel_id=?', $id);
				}
				Gallery::query("DELETE FROM stack_cinema_owners WHERE entity_type='channel' AND entity_id=?", $id);
				self::forgetUnreferenced($videos);
				Gallery::commit();
			}
			catch (\Throwable $error)
			{
				Gallery::rollback();
				throw $error;
			}
		});
	}

	/** Clear video state only after an explicit deletion removes its last registration path.
	 * Caller must hold the source lock and a transaction; metadata expiry must not use this.
	 */
	public static function forgetUnreferenced(array $videos): void
	{
		foreach (array_chunk(array_values(array_unique($videos)), 100) as $batch)
		{
			$marks = implode(',', array_fill(0, count($batch), '?'));
			$referenced = Gallery::query("SELECT video_id FROM stack_cinema_manual WHERE video_id IN ($marks)
				UNION SELECT video_id FROM stack_cinema_videos WHERE video_id IN ($marks)
				UNION SELECT video_id FROM stack_cinema_candidates WHERE video_id IN ($marks)", array_merge($batch, $batch, $batch))->fetchAll(\PDO::FETCH_COLUMN);
			$unused = array_values(array_diff($batch, $referenced));
			if (!$unused) continue;
			$marks = implode(',', array_fill(0, count($unused), '?'));
			foreach (['hidden', 'ratio', 'kind', 'video_category', 'unregistered', 'source_cancel'] as $table)
			{
				Gallery::query("DELETE FROM stack_cinema_$table WHERE video_id IN ($marks)", $unused);
			}
			Gallery::query("DELETE FROM stack_cinema_owners WHERE entity_type='video' AND entity_id IN ($marks)", $unused);
		}
	}

	/** Store an explicit classification independently from playback layout. */
	public static function kind(string $id, string $kind): void
	{
		if (!preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) || !in_array($kind, ['auto', 'video', 'shorts'], true))
		{
			throw new \InvalidArgumentException('영상 유형을 확인하세요.');
		}
		if ($kind === 'auto')
		{
			Gallery::query('DELETE FROM stack_cinema_kind WHERE video_id=?', $id);
		}
		else
		{
			Gallery::query('INSERT INTO stack_cinema_kind (video_id,kind) VALUES (?,?) ON DUPLICATE KEY UPDATE kind=VALUES(kind)', $id, $kind);
		}
	}

	/** Reject unbounded or nonadvancing API pagination cursors. */
	private static function _token(array $data, ?string $previous): ?string
	{
		$next = $data['nextPageToken'] ?? null;
		if ($next !== null && (!is_string($next) || $next === '' || strlen($next) > 512 || $next === $previous))
		{
			throw new \RuntimeException('YouTube 재생목록의 페이지 정보가 올바르지 않습니다.');
		}
		return $next;
	}

	/** Require an existing source before using a channel-scoped mutation. */
	private static function _channel(string $id): void
	{
		if (!preg_match('/^UC[A-Za-z0-9_-]{22}$/D', $id)
			|| !Gallery::column(Gallery::query('SELECT 1 FROM stack_cinema_channels WHERE channel_id=?', $id)))
		{
			throw new \InvalidArgumentException('등록된 채널을 선택하세요.');
		}
	}

	/** Serialize policy changes with all public and administrator collection jobs. */
	private static function _locked(callable $callback): void
	{
		$lock = 'stack_cinema_' . substr(hash('sha256', \RX_BASEDIR), 0, 40);
		$statement = Gallery::query('SELECT GET_LOCK(?,0)', $lock);
		$locked = (int) $statement->fetchColumn();
		$statement->closeCursor();
		if (!$locked)
		{
			throw new \RuntimeException('갱신 중입니다. 잠시 후 다시 적용하세요.');
		}
		try
		{
			$callback();
		}
		finally
		{
			Gallery::query('SELECT RELEASE_LOCK(?)', $lock)->closeCursor();
		}
	}
}

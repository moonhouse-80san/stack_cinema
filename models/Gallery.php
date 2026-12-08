<?php
namespace Rhymix\Modules\Stack_cinema\Models;

use Rhymix\Framework\DB;

/** Video catalogue and incremental synchronisation state. */
class Gallery
{
	public const PAGE_SIZE = 24;
	private const MAX_AGE = 30 * 86400;
	private const REFRESH = 1800;

	/** Execute a statement and reject failed writes. */
	public static function query(string $sql, ...$args): object
	{
		$stmt = DB::getInstance()->query($sql, ...$args);
		if (!$stmt || $stmt->errorCode() !== '00000')
		{
			throw new \RuntimeException('영상 목록 데이터베이스 작업에 실패했습니다.');
		}
		return $stmt;
	}


	/** Read a scalar and release its unbuffered result even on failure. */
	public static function column(object $statement)
	{
		try { return $statement->fetchColumn(); }
		finally { $statement->closeCursor(); }
	}

	/** Read one row without retaining the core's last unbuffered statement. */
	public static function row(object $statement)
	{
		try { return $statement->fetch(\PDO::FETCH_OBJ); }
		finally { $statement->closeCursor(); }
	}

	/** Drain preceding results before core begin(), and reject silent start failures. */
	public static function begin(): void
	{
		self::query('SELECT 1')->closeCursor();
		$db = DB::getInstance();
		$db->begin();
		if ($db->isError() || !$db->getHandle()->inTransaction())
		{
			self::rollback();
			throw new \RuntimeException('영상 데이터 저장을 시작하지 못했습니다. 다시 시도하세요.');
		}
	}

	/** Check commit errors before another query can clear the core error state. */
	public static function commit(): void
	{
		self::query('SELECT 1')->closeCursor();
		$db = DB::getInstance();
		if (!$db->getHandle()->inTransaction() || $db->getTransactionLevel() < 1)
		{
			self::rollback();
			throw new \RuntimeException('영상 데이터 저장 상태가 올바르지 않습니다.');
		}
		$db->commit();
		if ($db->isError())
		{
			self::rollback();
			throw new \RuntimeException('영상 데이터 저장을 완료하지 못했습니다. 다시 시도하세요.');
		}
	}

	/** Roll back through core APIs, including a failed begin/commit's depth bookkeeping. */
	public static function rollback(): void
	{
		$db = DB::getInstance();
		self::query('SELECT 1')->closeCursor();
		if (!$db->getHandle()->inTransaction())
		{
			// Core begin() increments depth even on failure; commit() only drains depth here.
			while ($db->getTransactionLevel() > 0) $db->commit();
			return;
		}
		// A failed outer commit decrements depth while leaving the physical transaction open.
		if ($db->getTransactionLevel() === 0) $db->begin();
		$db->rollback();
		if ($db->isError()) throw new \RuntimeException('영상 데이터 저장 취소에 실패했습니다.');
	}

	/** List connected channels with their synchronized public-video totals. */
	public static function sources(): array
	{
		$sources = self::query('SELECT c.*, (SELECT COUNT(*) FROM stack_cinema_videos AS v
			WHERE v.channel_id = c.channel_id AND v.seen_at > ?) AS video_count
			FROM stack_cinema_channels AS c ORDER BY c.title, c.channel_id',
			time() - self::MAX_AGE)->fetchAll(\PDO::FETCH_OBJ);
		if (Collection::installed())
		{
			foreach ($sources as $source)
			{
				if (Collection::policy($source->channel_id)->ready)
				{
					$source->video_count = (int) self::column(self::query('SELECT COUNT(*) FROM stack_cinema_candidates WHERE channel_id=? AND active=1 AND seen_at>?', $source->channel_id, time() - self::MAX_AGE));
				}
			}
		}
		foreach ($sources as $source) $source->setup_pending = Collection::awaiting($source->channel_id);
		return $sources;
	}

	/** Bound each page to the available rows without interrupting normal pagination. */
	public static function page(int $page, bool $public, string $channel = '', string $term = '', string $state = '', int $pageSize = self::PAGE_SIZE, string $category = '', bool $facets = false, int $member = 0, string $registrant = ''): array
	{
		$hasCollection = Collection::installed();
		$hasRatio = DB::getInstance()->isTableExists('stack_cinema_ratio');
		$from = ' FROM (
			SELECT cvideo.video_id, cvideo.channel_id, cvideo.title, cvideo.thumbnail,
				cvideo.published, cvideo.duration, cvideo.embeddable, cvideo.seen_at,
				c.title AS channel_title, c.enabled, 0 AS manual, cvideo.channel_id AS source_id
			FROM stack_cinema_videos AS cvideo JOIN stack_cinema_channels AS c ON c.channel_id = cvideo.channel_id
			LEFT JOIN stack_cinema_manual AS m ON m.video_id = cvideo.video_id
			WHERE m.video_id IS NULL' . ($hasCollection ? ' AND NOT EXISTS (SELECT 1 FROM stack_cinema_collection AS cp WHERE cp.channel_id=c.channel_id AND cp.ready=1)' : '') . '
			UNION ALL
			SELECT video_id, channel_id, title, thumbnail, published, duration, embeddable, seen_at,
				channel_title, 1 AS enabled, 1 AS manual, channel_id AS source_id
			FROM stack_cinema_manual' . ($hasCollection ? Collection::catalogue($public) : '') . '
		) AS v LEFT JOIN stack_cinema_hidden AS h ON h.video_id = v.video_id';
		if ($hasRatio)
		{
			$from .= ' LEFT JOIN stack_cinema_ratio AS r ON r.video_id = v.video_id';
		}
		$hasStats = DB::getInstance()->isTableExists('stack_cinema_stats');
		if ($hasStats)
		{
			$from .= ' LEFT JOIN stack_cinema_stats AS st ON st.video_id = v.video_id';
		}
		$hasCategories = Categories::installed();
		if ($hasCategories) $from .= ' LEFT JOIN stack_cinema_video_category AS vc ON vc.video_id=v.video_id LEFT JOIN stack_cinema_categories AS cat ON cat.category_id=vc.category_id';
		$categoryField = $hasCategories ? "COALESCE(cat.category_id,'')" : "''";
		$from .= ' WHERE (v.seen_at > ?';
		$from .= $public ? ')' : ' OR v.manual = 1)';
		$args = [time() - self::MAX_AGE];
		if (DB::getInstance()->isTableExists('stack_cinema_unregistered'))
		{
			$from .= ' AND (v.manual=1 OR NOT EXISTS (SELECT 1 FROM stack_cinema_unregistered AS u WHERE u.video_id=v.video_id))';
		}
		if ($public)
		{
			$from .= ' AND v.enabled = 1 AND v.embeddable = 1 AND h.video_id IS NULL';
		}
		if ($channel === 'manual')
		{
			$from .= ' AND v.manual = 1';
		}
		elseif ($channel !== '')
		{
			$from .= ' AND v.source_id = ?';
			$args[] = $channel;
		}
		if ($term !== '')
		{
			$from .= ' AND v.title LIKE ?';
			$args[] = '%' . $term . '%';
		}
		if ($state === 'hidden')
		{
			$from .= ' AND h.video_id IS NOT NULL';
		}
		elseif ($state === 'visible')
		{
			$from .= ' AND v.enabled = 1 AND v.embeddable = 1 AND h.video_id IS NULL';
		}
		if ($hasCategories && $category !== '')
		{
			$from .= ' AND ' . $categoryField . '=?';
			$args[] = $category === 'unclassified' ? '' : $category;
		}
		if ($member > 0)
		{
			$from .= " AND EXISTS (SELECT 1 FROM stack_cinema_owners AS vo WHERE vo.entity_type='video' AND vo.entity_id=v.video_id AND vo.member_srl=?)";
			$args[] = $member;
		}
		if (!$public && !$member && Access::installed() && $registrant !== '')
		{
			$predicate = "SELECT 1 FROM stack_cinema_owners AS ro WHERE ro.entity_type='video' AND ro.entity_id=v.video_id AND ro.member_srl";
			if ($registrant === 'admin') $from .= ' AND NOT EXISTS (' . $predicate . '>0)';
			elseif ($registrant === 'members') $from .= ' AND EXISTS (' . $predicate . '>0)';
			elseif (preg_match('/^member:([1-9][0-9]{0,10})$/D', $registrant, $match))
			{
				$from .= ' AND EXISTS (' . $predicate . '=?)'; $args[] = (int) $match[1];
			}
		}
		if ($facets) return self::query('SELECT ' . $categoryField . ' AS category_id,COUNT(*) AS video_count' . $from . ' GROUP BY ' . $categoryField, $args)->fetchAll(\PDO::FETCH_KEY_PAIR);
		$count = (int) self::column(self::query('SELECT COUNT(*)' . $from, $args));
		$limit = $public ? max(1, min(96, $pageSize)) : ($pageSize === 0 ? max(1, min(500, $count)) : max(1, min(500, $pageSize)));
		$pages = max(1, (int) ceil($count / $limit));
		$page = min(max(1, $page), $pages);
		$offset = ($page - 1) * $limit;
		$ratioField = $hasRatio ? 'r.ratio' : 'NULL';
		$rows = self::query('SELECT v.*, h.video_id AS hidden, ' . $ratioField . ' AS playback_ratio, ' . ($hasStats ? 'st.view_count' : 'NULL') . ' AS view_count, ' . $categoryField . ' AS category_id' . $from
			. " ORDER BY v.published DESC, v.video_id DESC LIMIT $limit OFFSET $offset", $args)->fetchAll(\PDO::FETCH_OBJ);
		return [$rows, $page, $pages, $count];
	}

	/** Save the requested popup ratio while allowing inference to preserve an explicit choice. */
	public static function setPlaybackRatio(string $id, string $ratio, bool $inferred = false): void
	{
		if (!preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) || !in_array($ratio, ['video', 'shorts'], true))
		{
			throw new \InvalidArgumentException('유효한 영상과 재생 비율을 선택하세요.');
		}
		$sql = $inferred ? 'INSERT IGNORE' : 'INSERT';
		self::query($sql . ' INTO stack_cinema_ratio (video_id,ratio) VALUES (?,?)'
			. ($inferred ? '' : ' ON DUPLICATE KEY UPDATE ratio=VALUES(ratio)'), $id, $ratio);
	}

	/** Register the verified channel as an enabled source. */
	public static function add(string $key, string $input, int $member = 0): string
	{
		Limits::capacity($member, 'channels');
		$data = YouTube::request($key, 'channels', YouTube::channelLookup($input) + ['part' => 'snippet,contentDetails']);
		$item = $data['items'][0] ?? [];
		$id = $item['id'] ?? '';
		$uploads = $item['contentDetails']['relatedPlaylists']['uploads'] ?? '';
		if (!preg_match('/^UC[A-Za-z0-9_-]{22}$/D', $id) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $uploads))
		{
			throw new \RuntimeException('채널 또는 업로드 목록을 찾을 수 없습니다.');
		}
		if (self::column(self::query('SELECT 1 FROM stack_cinema_channels WHERE channel_id=?', $id)))
		{
			throw new \InvalidArgumentException('이미 등록한 채널입니다. 채널별 수집 설정을 변경하세요.');
		}
		if (Access::installed())
		{
			$prior = self::query("SELECT member_srl FROM stack_cinema_owners WHERE entity_type='channel' AND entity_id=?", $id)->fetchAll(\PDO::FETCH_COLUMN);
			if ($member > 0 && $prior && (int) $prior[0] !== $member) throw new \InvalidArgumentException('다른 등록자의 채널입니다. 관리자에게 문의하세요.');
		}
		$db = DB::getInstance(); self::begin();
		try
		{
			self::query('INSERT INTO stack_cinema_channels (channel_id,title,uploads_id,next_run) VALUES (?,?,?,2147483647)',
				$id, mb_substr($item['snippet']['title'] ?? $id, 0, 255), $uploads);
			if (Collection::installed()) self::query('INSERT INTO stack_cinema_collection (channel_id,configured) VALUES (?,2)', $id);
			self::query('INSERT INTO stack_cinema_intervals (channel_id,seconds) VALUES (?,7200)', $id);
			if (Access::installed()) self::query("INSERT INTO stack_cinema_aliases (channel_id,alias) VALUES (?,'') ON DUPLICATE KEY UPDATE alias=''", $id);
			Access::claim('channel', $id, $member);
			self::commit();
		}
		catch (\Throwable $error) { self::rollback(); throw $error; }
		return $id;
	}

	/** Return whether a gallery visit can perform useful work. */
	public static function due(): bool
	{
		return (bool) self::column(self::query('SELECT 1 FROM stack_cinema_channels AS dc WHERE enabled=1 AND next_run<=?' . (Collection::installed() ? ' AND NOT EXISTS (SELECT 1 FROM stack_cinema_collection AS dp WHERE dp.channel_id=dc.channel_id AND dp.configured=2)' : '') . ' LIMIT 1', time()))
			|| ManualVideos::due();
	}

	/** Refresh one API page under a site-local database lock. */
	public static function refresh(string $key, string $id = ''): bool
	{
		if ($key === '')
		{
			return false;
		}
		$lock = 'stack_cinema_' . substr(hash('sha256', \RX_BASEDIR), 0, 40);
		$lockStatement = self::query('SELECT GET_LOCK(?, 0)', $lock);
		$locked = (int) $lockStatement->fetchColumn(); $lockStatement->closeCursor();
		if (!$locked)
		{
			return false;
		}
		try
		{
			$now = time();
			$sql = 'SELECT sc.* FROM stack_cinema_channels AS sc WHERE sc.enabled=1 AND ';
			if ($id === '' && Collection::installed()) $sql .= 'NOT EXISTS (SELECT 1 FROM stack_cinema_collection AS pending_setup WHERE pending_setup.channel_id=sc.channel_id AND pending_setup.configured=2) AND ';
			$channel = self::row(self::query($sql . ($id !== '' ? 'channel_id=?' : 'next_run<=? ORDER BY next_run,channel_id LIMIT 1'),
				$id !== '' ? $id : $now));
			if ($channel && Collection::awaiting($channel->channel_id)) throw new \InvalidArgumentException('수집 설정에서 설정 저장 후 수집을 먼저 실행하세요.');
			self::query('DELETE FROM stack_cinema_videos WHERE seen_at<=?', $now - self::MAX_AGE);
			if (Collection::installed())
			{
				self::query('DELETE FROM stack_cinema_candidates WHERE seen_at<=?', $now - self::MAX_AGE);
				self::query('DELETE FROM stack_cinema_playlists WHERE seen_at<=?', $now - self::MAX_AGE);
			}
			if (!$channel)
			{
				if ($id === '')
				{
					ManualVideos::refresh($key);
				}
				return self::due();
			}
			try
			{
				if (Collection::installed() && !empty(Collection::policy($channel->channel_id)->configured))
				{
					Collection::refresh($key, $channel);
				}
				else
				{
					self::_refreshPage($key, $channel);
				}
			}
			catch (\Throwable $error)
			{
				$message = $error instanceof \RuntimeException && !$error instanceof \PDOException
					? $error->getMessage() : '영상 갱신 중 오류가 발생했습니다.';
				// A stale cursor can otherwise leave this channel stuck indefinitely.
				$reset = strpos($message, '(HTTP 400)') !== false;
				if ($reset && Collection::installed())
				{
					self::query('UPDATE stack_cinema_collection SET scan_id=NULL,scan_position=0,page_token=NULL WHERE channel_id=?', $channel->channel_id);
				}
				self::query('UPDATE stack_cinema_channels SET last_error=?,next_run=?,
					cursor_token=?,scan_id=? WHERE channel_id=?',
					mb_substr($message, 0, 255), $now + 600,
					$reset ? null : $channel->cursor_token, $reset ? null : $channel->scan_id, $channel->channel_id);
				if ($id !== '')
				{
					throw new \RuntimeException($message);
				}
			}
			return self::due();
		}
		finally
		{
			self::query('SELECT RELEASE_LOCK(?)', $lock)->closeCursor();
		}
	}

	/** Commit the fetched page and cursor together, pruning unseen rows on completion. */
	private static function _refreshPage(string $key, object $channel): void
	{
		$params = ['part' => 'contentDetails', 'playlistId' => $channel->uploads_id, 'maxResults' => 50];
		if ($channel->cursor_token)
		{
			$params['pageToken'] = $channel->cursor_token;
		}
		$page = YouTube::request($key, 'playlistItems', $params, Access::owner('channel', $channel->channel_id));
		$ids = array_values(array_unique(array_filter(array_column(array_column($page['items'], 'contentDetails'), 'videoId'),
			static fn($id) => is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id))));
		$items = $ids ? YouTube::request($key, 'videos', ['part' => 'snippet,contentDetails,status,statistics', 'id' => implode(',', $ids)], Access::owner('channel', $channel->channel_id))['items'] : [];
		Stats::save($items);
		$next = $page['nextPageToken'] ?? null;
		if ($next !== null && (!is_string($next) || strlen($next) > 512 || $next === $channel->cursor_token))
		{
			throw new \RuntimeException('YouTube API가 유효하지 않은 페이지 정보를 반환했습니다.');
		}
		$scan = $channel->scan_id ?: bin2hex(random_bytes(16));
		$now = time();
		$db = DB::getInstance();
		Limits::videos(Access::owner('channel', $channel->channel_id), array_column(array_filter($items, static fn($item) => YouTube::video($item, $channel->channel_id) !== null), 'id'));
		self::begin();
		try
		{
			$seen = [];
			foreach ($items as $item)
			{
				$row = YouTube::video($item, $channel->channel_id);
				if ($row)
				{
					Categories::initial($row[0], $channel->channel_id);
					$seen[] = $row[0];
					self::query('INSERT INTO stack_cinema_videos
						(video_id,channel_id,title,thumbnail,published,duration,embeddable,seen_at,scan_id) VALUES (?,?,?,?,?,?,?,?,?)
						ON DUPLICATE KEY UPDATE title=VALUES(title),thumbnail=VALUES(thumbnail),published=VALUES(published),
						duration=VALUES(duration),embeddable=VALUES(embeddable),seen_at=VALUES(seen_at),scan_id=VALUES(scan_id)',
						array_merge($row, [$now, $scan]));
				}
			}
			$unavailable = array_values(array_diff($ids, $seen));
			if ($unavailable)
			{
				$placeholder = implode(',', array_fill(0, count($unavailable), '?'));
				self::query("DELETE FROM stack_cinema_videos WHERE channel_id=? AND video_id IN ($placeholder)",
					array_merge([$channel->channel_id], $unavailable));
			}
			if ($next === null)
			{
				self::query('DELETE FROM stack_cinema_videos WHERE channel_id=? AND scan_id<>?', $channel->channel_id, $scan);
			}
			self::query('UPDATE stack_cinema_channels SET cursor_token=?,scan_id=?,next_run=?,last_success=?,last_error=NULL WHERE channel_id=?',
				$next, $next ? $scan : null, $next ? $now : $now + Collection::interval($channel->channel_id), $now, $channel->channel_id);
			self::commit();
		}
		catch (\Throwable $error)
		{
			self::rollback();
			throw $error;
		}
	}

	/** Display a view count the way YouTube abbreviates it in Korean. */
	public static function views(int $count): string
	{
		if ($count < 1000)
		{
			return '조회수 ' . $count . '회';
		}
		[$value, $unit] = $count >= 100000000 ? [$count / 100000000, '억'] : ($count >= 10000 ? [$count / 10000, '만'] : [$count / 1000, '천']);
		$text = $value >= 10 ? (string) floor($value) : rtrim(rtrim(number_format(floor($value * 10) / 10, 1, '.', ''), '0'), '.');
		return '조회수 ' . $text . $unit . '회';
	}

	/** Display a video duration in clock format. */
	public static function duration(int $seconds): string
	{
		return $seconds >= 3600 ? sprintf('%d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60)
			: sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
	}
}

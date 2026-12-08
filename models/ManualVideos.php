<?php
namespace Rhymix\Modules\Stack_cinema\Models;

/** Manage individual registrations without changing the channel catalogue. */
class ManualVideos
{
	private const REFRESH = 86400;

	/** Extract a video ID from supported YouTube links or a bare ID. */
	public static function videoId(string $input): string
	{
		$input = trim($input);
		$id = $input;
		if (preg_match('~^https?://(?:www\.)?youtu\.be/([A-Za-z0-9_-]{11})(?:[?#].*)?$~iD', $input, $match)
			|| preg_match('~^https?://(?:www\.|m\.)?youtube\.com/(?:shorts|live|embed)/([A-Za-z0-9_-]{11})(?:[?#].*)?$~iD', $input, $match))
		{
			$id = $match[1];
		}
		elseif (preg_match('~^https?://(?:www\.|m\.)?youtube\.com/watch\?([^#]*)(?:\#.*)?$~iD', $input, $match))
		{
			parse_str($match[1], $query);
			$id = $query['v'] ?? '';
		}
		if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $id))
		{
			throw new \InvalidArgumentException('올바른 YouTube 영상 URL을 입력하세요.');
		}
		return $id;
	}

	/** Register metadata, classification and inferred layout in one source-locked transaction. */
	public static function add(string $key, string $url, int $member = 0, ?string $category = null): void
	{
		Access::locked(static function () use ($key, $url, $member, $category): void {
			$id = self::videoId($url);
			Limits::videos($member, [$id]);
			$cached = Gallery::row(Gallery::query('SELECT * FROM stack_cinema_manual WHERE video_id=? AND embeddable=1 AND seen_at>?', $id, time() - self::REFRESH));
			$row = null;
			if (!$cached)
			{
				$item = self::_fetch($key, [$id])[$id] ?? null;
				$row = $item ? self::_normalize($item) : null;
				if (!$row || !$row[6]) throw new \InvalidArgumentException('외부 사이트에서 재생할 수 있는 공개 영상만 추가할 수 있습니다.');
			}
			Gallery::begin();
			try
			{
				Access::claim('video', $id, $member);
				$now = time();
				if ($row) Gallery::query('INSERT INTO stack_cinema_manual
					(video_id,channel_id,title,thumbnail,published,duration,embeddable,channel_title,seen_at,next_run)
					VALUES (?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE channel_id=VALUES(channel_id),title=VALUES(title),thumbnail=VALUES(thumbnail),published=VALUES(published),duration=VALUES(duration),embeddable=VALUES(embeddable),channel_title=VALUES(channel_title),seen_at=VALUES(seen_at),next_run=VALUES(next_run)', array_merge($row, [$now, $now + self::REFRESH]));
				if ($category !== null) Categories::assign([$id], $category);
				if (preg_match('~^https?://(?:www\.|m\.)?youtube\.com/shorts/~i', $url)) Gallery::setPlaybackRatio($id, 'shorts', true);
				Gallery::commit();
			}
			catch (\Throwable $e) { Gallery::rollback(); throw $e; }
		});
	}

	/** Remove the individual path and clear state when no other registration remains. */
	public static function remove(string $id): void
	{
		$id = self::videoId($id);
		Access::locked(static function () use ($id): void
		{
			$db = \Rhymix\Framework\DB::getInstance(); Gallery::begin();
			try
			{
				Gallery::query('DELETE FROM stack_cinema_manual WHERE video_id=?', $id);
				Collection::forgetUnreferenced([$id]);
				Gallery::commit();
			}
			catch (\Throwable $error) { Gallery::rollback(); throw $error; }
		});
	}

	/** Check whether metadata needs revalidation. */
	public static function due(): bool
	{
		return (bool) Gallery::column(Gallery::query('SELECT 1 FROM stack_cinema_manual WHERE next_run<=? LIMIT 1', time()));
	}

	/** Revalidate one batch without recreating registrations removed during the request. */
	public static function refresh(string $key): void
	{
		$now = time();
		$rows = Gallery::query('SELECT video_id, next_run FROM stack_cinema_manual WHERE next_run<=?
			ORDER BY next_run,video_id LIMIT 50', $now)->fetchAll(\PDO::FETCH_OBJ);
		if (!$rows)
		{
			return;
		}
		try
		{
			$items = self::_fetch($key, array_column($rows, 'video_id'));
		}
		catch (\RuntimeException $error)
		{
			foreach ($rows as $row)
			{
				Gallery::query('UPDATE stack_cinema_manual SET next_run=? WHERE video_id=? AND next_run=?',
					$now + 600, $row->video_id, $row->next_run);
			}
			return;
		}
		foreach ($rows as $previous)
		{
			$item = $items[$previous->video_id] ?? null;
			$row = $item ? self::_normalize($item) : null;
			$metadata = $row ? array_slice($row, 1) : ['', '', '', 0, 0, 0, ''];
			Gallery::query('UPDATE stack_cinema_manual SET channel_id=?, title=?, thumbnail=?, published=?,
				duration=?, embeddable=?, channel_title=?, seen_at=?, next_run=? WHERE video_id=? AND next_run=?',
				array_merge($metadata, [$now, $now + self::REFRESH, $previous->video_id, $previous->next_run]));
		}
	}

	/** Fetch records indexed by video ID. */
	private static function _fetch(string $key, array $ids): array
	{
		$data = YouTube::request($key, 'videos', ['part' => 'snippet,contentDetails,status,statistics', 'id' => implode(',', $ids)]);
		Stats::save($data['items']);
		return array_column($data['items'], null, 'id');
	}

	/** Reuse channel video normalization and retain the actual channel name. */
	private static function _normalize(array $item): ?array
	{
		$row = YouTube::video($item, $item['snippet']['channelId'] ?? '');
		if (!$row)
		{
			return null;
		}
		$row[] = mb_substr($item['snippet']['channelTitle'] ?? '', 0, 255);
		return $row;
	}
}

<?php
namespace Rhymix\Modules\Stack_cinema\Models;

use Rhymix\Framework\DB;

/** Public view counts, kept apart from the video tables so that existing installations keep working. */
class Stats
{
	/** Create the table when it is missing. */
	public static function ensure(): bool
	{
		$db = DB::getInstance();
		return $db->isTableExists('stack_cinema_stats')
			|| $db->createTable(\RX_BASEDIR . 'modules/stack_cinema/schemas/stack_cinema_stats.xml')->toBool();
	}

	/** Remember the view counts of freshly fetched YouTube videos. Never call inside a transaction. */
	public static function save(array $items): void
	{
		$counts = [];
		foreach ($items as $item)
		{
			$id = $item['id'] ?? '';
			$count = $item['statistics']['viewCount'] ?? null;
			if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) && is_scalar($count) && preg_match('/^[0-9]{1,18}$/D', (string) $count))
			{
				$counts[$id] = (string) $count;
			}
		}
		try
		{
			if (!$counts || !self::ensure())
			{
				return;
			}
			foreach (array_chunk($counts, 50, true) as $chunk)
			{
				$args = [];
				foreach ($chunk as $id => $count)
				{
					array_push($args, $id, $count, time());
				}
				Gallery::query('INSERT INTO stack_cinema_stats (video_id,view_count,updated) VALUES ' . implode(',', array_fill(0, count($chunk), '(?,?,?)'))
					. ' ON DUPLICATE KEY UPDATE view_count=VALUES(view_count),updated=VALUES(updated)', $args);
			}
		}
		catch (\Throwable $error)
		{
			// View counts are optional; a failure here must never interrupt a refresh.
		}
	}
}

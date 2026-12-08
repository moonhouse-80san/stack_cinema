<?php
namespace Rhymix\Modules\Stack_cinema\Models;
use Rhymix\Framework\DB;

/** Persistent local categories independent of API metadata and playlists. */
class Categories
{
	private static bool $_ready = false;
	private static array $_playlist_rules = [];
	/** Check all category tables without modifying the schema during reads. */
	public static function installed(): bool
	{
		if (self::$_ready) return true;
		Gallery::query('SELECT 1')->closeCursor();
		$db = DB::getInstance();
		return self::$_ready = $db->isTableExists('stack_cinema_categories') && $db->isTableExists('stack_cinema_video_category') && $db->isTableExists('stack_cinema_channel_category');
	}

	/** Return ordered categories. */
	public static function all(): array
	{
		return self::installed() ? Gallery::query('SELECT * FROM stack_cinema_categories ORDER BY position,category_id')->fetchAll(\PDO::FETCH_OBJ) : [];
	}

	/** Validate a selected category, including the empty unclassified category. */
	public static function validate(string $id): string
	{
		if ($id !== '' && (!preg_match('/^[a-f0-9]{32}$/D', $id) || !self::_column(Gallery::query('SELECT category_id FROM stack_cinema_categories WHERE category_id=? FOR UPDATE', $id))))
		{
			throw new \InvalidArgumentException('카테고리를 다시 선택하세요.');
		}
		return $id;
	}

	/** Seed existing videos as unclassified during installation only. */
	public static function migrate(): void
	{
		foreach (['videos', 'manual', 'candidates'] as $table)
		{
			Gallery::query("INSERT IGNORE INTO stack_cinema_video_category (video_id,category_id) SELECT DISTINCT video_id,'' FROM stack_cinema_$table");
		}
	}

	/** Assign a channel default once; later syncs never overwrite the assignment. */
	public static function initial(string $video, string $channel, string $playlist = ''): void
	{
		if (!self::installed()) return;
		Access::claim('video', $video, Access::owner('channel', $channel));
		$id = (string) (self::_column(Gallery::query('SELECT category_id FROM stack_cinema_channel_category WHERE channel_id=?', $channel)) ?: '');
		if ($playlist !== '')
		{
			$rules = self::playlistRules($channel);
			$override = $rules[$playlist]->category_id ?? '';
			if ($override !== '') $id = $override === 'unclassified' ? '' : $override;
		}
		if ($id !== '' && !self::_column(Gallery::query('SELECT category_id FROM stack_cinema_categories WHERE category_id=? FOR UPDATE', $id))) $id = '';
		Gallery::query('INSERT IGNORE INTO stack_cinema_video_category (video_id,category_id) VALUES (?,?)', $video, $id);
	}

	/** Read a connected channel default. */
	public static function channel(string $channel): string
	{
		return self::installed() ? (string) (self::_column(Gallery::query('SELECT d.category_id FROM stack_cinema_channel_category AS d JOIN stack_cinema_categories AS c ON c.category_id=d.category_id WHERE d.channel_id=?', $channel)) ?: '') : '';
	}

	/** Save the default for future videos without changing existing assignments. */
	public static function setChannel(string $channel, string $id): void
	{
		self::_write(static function () use ($channel, $id): void {
			self::validate($id);
			if (!self::_column(Gallery::query('SELECT 1 FROM stack_cinema_channels WHERE channel_id=?', $channel))) throw new \InvalidArgumentException('채널을 선택하세요.');
			Gallery::query('INSERT INTO stack_cinema_channel_category (channel_id,category_id) VALUES (?,?) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id)', $channel, $id);
		});
	}

	/** Return saved playlist overrides independently of cached YouTube metadata. */
	public static function playlistRules(string $channel): array
	{
		if (isset(self::$_playlist_rules[$channel])) return self::$_playlist_rules[$channel];
		Gallery::query('SELECT 1')->closeCursor();
		if (!DB::getInstance()->isTableExists('stack_cinema_playlist_category')) return [];
		return self::$_playlist_rules[$channel] = Gallery::query('SELECT playlist_id,category_id,priority FROM stack_cinema_playlist_category WHERE channel_id=?', $channel)->fetchAll(\PDO::FETCH_UNIQUE | \PDO::FETCH_OBJ);
	}

	/** Validate bounded rules and return selected playlist IDs in deterministic priority order. */
	public static function orderPlaylists(array $ids, array $rules): array
	{
		if (count($rules) > 100) throw new \InvalidArgumentException('재생목록 분류는 최대 100개입니다.');
		$positions = [];
		foreach ($rules as $rule)
		{
			if (!is_array($rule) || !is_string($rule['playlist_id'] ?? null) || !in_array($rule['playlist_id'], $ids, true)
				|| isset($positions[$rule['playlist_id']]) || !is_string($rule['category_id'] ?? null)
				|| (!is_string($rule['priority'] ?? null) && !is_int($rule['priority'] ?? null))
				|| !preg_match('/^(?:[1-9][0-9]{0,2}|1000)$/D', (string) ($rule['priority'] ?? '')))
			{
				throw new \InvalidArgumentException('재생목록 분류와 우선순위(1~1000)를 확인하세요.');
			}
			$positions[$rule['playlist_id']] = (int) $rule['priority'];
		}
		// A tie follows playlist ID order, never API response order.
		usort($ids, static fn($a, $b) => (($positions[$a] ?? 1000) <=> ($positions[$b] ?? 1000)) ?: strcmp($a, $b));
		return $ids;
	}

	/** Save channel and selected playlist defaults within the source policy transaction. */
	public static function saveCollection(string $channel, string $category, array $rules): void
	{
		unset(self::$_playlist_rules[$channel]);
		self::_write(static function () use ($channel, $category, $rules): void {
			self::validate($category);
			foreach ($rules as $rule) if ($rule['category_id'] !== 'unclassified') self::validate($rule['category_id']);
			Gallery::query('INSERT INTO stack_cinema_channel_category (channel_id,category_id) VALUES (?,?) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id)', $channel, $category);
			foreach ($rules as $rule)
			{
				Gallery::query('INSERT INTO stack_cinema_playlist_category (channel_id,playlist_id,category_id,priority) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id),priority=VALUES(priority)', $channel, $rule['playlist_id'], $rule['category_id'], (int) $rule['priority']);
			}
		});
	}

	/** Create or rename a category with a module-owned random identifier. */
	public static function save(string $id, string $title, int $member = 0): void
	{
		$title = trim($title);
		if ($title === '' || mb_strlen($title) > 80 || in_array($title, ['전체', '미분류'], true)) throw new \InvalidArgumentException('카테고리 이름을 1~80자로 입력하세요.');
		self::_write(static function () use ($id, $title, $member): void {
			self::validate($id);
			if (self::_column(Gallery::query('SELECT 1 FROM stack_cinema_categories WHERE title=? AND category_id<>?', $title, $id))) throw new \InvalidArgumentException('이미 사용 중인 카테고리 이름입니다.');
			if ($id === '')
			{
				Limits::capacity($member, 'categories');
				if ((int) self::_column(Gallery::query('SELECT COUNT(*) FROM stack_cinema_categories')) >= 100) throw new \InvalidArgumentException('카테고리는 최대 100개입니다.');
				$position = (int) self::_column(Gallery::query('SELECT COALESCE(MAX(position),0) FROM stack_cinema_categories')) + 1;
				Gallery::query('INSERT INTO stack_cinema_categories (category_id,title,position) VALUES (?,?,?)', $newId = bin2hex(random_bytes(16)), $title, $position);
				Access::claim('category', $newId, $member);
			}
			else Gallery::query('UPDATE stack_cinema_categories SET title=? WHERE category_id=?', $title, $id);
		});
	}

	/** Reorder adjacent categories or delete a category without deleting videos. */
	public static function change(string $id, string $operation): void
	{
		self::_write(static function () use ($id, $operation): void {
			if ($id === '') throw new \InvalidArgumentException('카테고리를 선택하세요.');
			self::validate($id);
			if ($operation === 'delete')
			{
				self::$_playlist_rules = [];
				Gallery::query("UPDATE stack_cinema_video_category SET category_id='' WHERE category_id=?", $id);
				Gallery::query("UPDATE stack_cinema_channel_category SET category_id='' WHERE category_id=?", $id);
				Gallery::query('SELECT 1')->closeCursor();
				if (DB::getInstance()->isTableExists('stack_cinema_playlist_category')) Gallery::query("UPDATE stack_cinema_playlist_category SET category_id='unclassified' WHERE category_id=?", $id);
				Gallery::query('DELETE FROM stack_cinema_categories WHERE category_id=?', $id);
				return;
			}
			if (!in_array($operation, ['up', 'down'], true)) throw new \InvalidArgumentException('순서를 확인하세요.');
			$ids = array_column(self::all(), 'category_id');
			$index = array_search($id, $ids, true);
			$other = $index + ($operation === 'up' ? -1 : 1);
			if (isset($ids[$other])) [$ids[$index], $ids[$other]] = [$ids[$other], $ids[$index]];
			foreach ($ids as $position => $category) Gallery::query('UPDATE stack_cinema_categories SET position=? WHERE category_id=?', $position + 1, $category);
		});
	}

	/** Return owned IDs in display order without template closures. */
	public static function ownedIds(array $categories, int $member): array
	{
		$ids = [];
		foreach ($categories as $category) if (Access::owner('category', $category->category_id) === $member) $ids[] = $category->category_id;
		return $ids;
	}

	/** Reorder owned slots only, or delete a category without touching another registrant. */
	public static function changeOwned(string $id, string $operation, int $member): void
	{
		self::_write(static function () use ($id, $operation, $member): void {
			if (!$member || Access::owner('category', $id) !== $member) throw new \InvalidArgumentException('본인이 등록한 카테고리만 관리할 수 있습니다.');
			self::validate($id);
			if ($operation === 'delete')
			{
				$videos = Gallery::query('SELECT video_id FROM stack_cinema_video_category WHERE category_id=?', $id)->fetchAll(\PDO::FETCH_COLUMN);
				foreach ($videos as $video)
				{
					if (!Access::canVideo($video)) throw new \InvalidArgumentException('다른 등록자가 사용하는 카테고리는 삭제할 수 없습니다. 관리자에게 문의하세요.');
				}
				$channels = Gallery::query('SELECT channel_id FROM stack_cinema_channel_category WHERE category_id=? UNION SELECT channel_id FROM stack_cinema_playlist_category WHERE category_id=?', $id, $id)->fetchAll(\PDO::FETCH_COLUMN);
				foreach ($channels as $channel) if (Access::owner('channel', $channel) !== $member) throw new \InvalidArgumentException('다른 등록자의 수집 설정에서 사용하는 카테고리는 삭제할 수 없습니다.');
				self::change($id, 'delete');
				return;
			}
			if (!in_array($operation, ['up', 'down'], true)) throw new \InvalidArgumentException('순서를 확인하세요.');
			$own = array_values(array_filter(self::all(), static fn($category) => Access::owner('category', $category->category_id) === $member));
			$index = array_search($id, array_column($own, 'category_id'), true);
			if ($index === false) throw new \InvalidArgumentException('카테고리를 다시 선택하세요.');
			$other = $index + ($operation === 'up' ? -1 : 1);
			if (!isset($own[$other])) return;
			Gallery::query('UPDATE stack_cinema_categories SET position=? WHERE category_id=?', (int) $own[$other]->position, $id);
			Gallery::query('UPDATE stack_cinema_categories SET position=? WHERE category_id=?', (int) $own[$index]->position, $own[$other]->category_id);
		});
	}

	/** Explicitly classify only known videos; support a bounded batch. */
	public static function assign(array $ids, string $category): void
	{
		$ids = array_values(array_unique($ids));
		if (!$ids || count($ids) > 500) throw new \InvalidArgumentException('영상을 1~500개 선택하세요.');
		foreach ($ids as $id) if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) throw new \InvalidArgumentException('영상을 다시 선택하세요.');
		self::_write(static function () use ($ids, $category): void {
			self::validate($category);
			foreach ($ids as $id)
			{
				if (!self::_column(Gallery::query('SELECT video_id FROM stack_cinema_manual WHERE video_id=? UNION SELECT video_id FROM stack_cinema_videos WHERE video_id=? UNION SELECT video_id FROM stack_cinema_candidates WHERE video_id=? LIMIT 1', $id, $id, $id))) throw new \InvalidArgumentException('목록에 없는 영상입니다.');
				Gallery::query('INSERT INTO stack_cinema_video_category (video_id,category_id) VALUES (?,?) ON DUPLICATE KEY UPDATE category_id=VALUES(category_id)', $id, $category);
			}
		});
	}

	/** Consume scalar results before core transaction or schema APIs use PDO. */
	private static function _column(object $statement)
	{
		$value = $statement->fetchColumn();
		$statement->closeCursor();
		return $value;
	}

	/** Serialize administrator changes and roll back partial updates on failure. */
	private static function _write(callable $callback): void
	{
		$lock = 'sc_categories_' . substr(hash('sha256', \RX_BASEDIR), 0, 40);
		if (!(int) self::_column(Gallery::query('SELECT GET_LOCK(?,5)', $lock))) throw new \RuntimeException('다른 분류 작업이 진행 중입니다. 다시 시도하세요.');
		$db = DB::getInstance();
		try
		{
			Gallery::begin();
			try { $callback(); Gallery::commit(); }
			catch (\Throwable $error) { Gallery::rollback(); throw $error; }
		}
		finally { Gallery::query('SELECT RELEASE_LOCK(?)', $lock)->closeCursor(); }
	}
}

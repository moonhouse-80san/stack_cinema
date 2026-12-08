<?php
namespace Rhymix\Modules\Stack_cinema\Models;
use Rhymix\Framework\DB;

/** Bounded member budgets in persistent module tables, independent of core caches. */
class Limits
{
	public const DEFAULTS = ['channels' => 10, 'videos' => 2000, 'categories' => 20, 'api_minute' => 30, 'api_hour' => 120, 'api_day' => 500, 'api_site_day' => 5000];
	public const LABELS = ['channels' => '회원별 채널 수', 'videos' => '회원별 영상 수', 'categories' => '회원별 카테고리 수', 'api_minute' => '회원별 분당 API 요청', 'api_hour' => '회원별 시간당 API 요청', 'api_day' => '회원별 일일 API 요청', 'api_site_day' => '회원 전체 일일 API 요청'];
	/** Require storage before granting a budget; missing state must never mean unlimited. */
	private static function _ready(): void
	{
		Gallery::query('SELECT 1')->closeCursor();
		$db = DB::getInstance();
		if (!$db->isTableExists('stack_cinema_limits') || !$db->isTableExists('stack_cinema_usage')) throw new \RuntimeException('모듈 업데이트를 먼저 실행하세요.');
	}
	/** Read defaults plus validated administrator overrides. */
	public static function settings(): array
	{
		self::_ready(); $values = self::DEFAULTS;
		foreach (Gallery::query('SELECT name,value FROM stack_cinema_limits')->fetchAll(\PDO::FETCH_OBJ) as $row)
		{
			if (!isset($values[$row->name]) || (int) $row->value < 1 || (int) $row->value > 100000) throw new \RuntimeException('회원 사용 한도 설정을 확인하세요.');
			$values[$row->name] = (int) $row->value;
		}
		return $values;
	}
	/** Save only changed limits under the same lock as member operations. */
	public static function save(array $values): void
	{
		if (!Access::admin()) throw new \InvalidArgumentException('msg_not_permitted');
		if (array_diff(array_keys($values), array_keys(self::DEFAULTS)) || count($values) !== count(self::DEFAULTS)) throw new \InvalidArgumentException('회원 사용 한도를 확인하세요.');
		foreach ($values as &$value)
		{
			if ((!is_int($value) && !is_string($value)) || !ctype_digit((string) $value) || (int) $value < 1 || (int) $value > 100000) throw new \InvalidArgumentException('한도는 1~100000 사이의 정수로 입력하세요.');
			$value = (int) $value;
		}
		unset($value);
		Access::locked(static function () use ($values): void {
			$old = self::settings(); if ($old == $values) return;
			Gallery::begin();
			try { foreach ($values as $name => $value) if ($old[$name] !== $value) Gallery::query('INSERT INTO stack_cinema_limits (name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)', $name, $value); Gallery::commit(); }
			catch (\Throwable $e) { Gallery::rollback(); throw $e; }
		});
	}
	/** Count owned registrations before allocating one more source or category. */
	public static function capacity(int $member, string $kind): void
	{
		if ($member <= 0) return;
		$table = $kind === 'channels' ? 'channels' : 'categories'; $column = $kind === 'channels' ? 'channel_id' : 'category_id'; $type = $kind === 'channels' ? 'channel' : 'category';
		$count = (int) Gallery::column(Gallery::query("SELECT COUNT(*) FROM stack_cinema_$table AS v JOIN stack_cinema_owners AS o ON o.entity_type=? AND o.entity_id=v.$column WHERE o.member_srl=?", $type, $member));
		if ($count >= self::settings()[$kind]) throw new \InvalidArgumentException('회원별 등록 한도에 도달했습니다. 관리자에게 문의하세요.');
	}
	/** Limit new unique videos; existing over-limit catalogues may still refresh unchanged IDs. */
	public static function videos(int $member, array $ids): void
	{
		if ($member <= 0 || !$ids) return;
		$known = Gallery::query("SELECT m.video_id FROM stack_cinema_manual AS m JOIN stack_cinema_owners AS o ON o.entity_type='video' AND o.entity_id=m.video_id WHERE o.member_srl=?
			UNION SELECT c.video_id FROM stack_cinema_candidates AS c JOIN stack_cinema_owners AS o ON o.entity_type='channel' AND o.entity_id=c.channel_id WHERE o.member_srl=?
			UNION SELECT v.video_id FROM stack_cinema_videos AS v JOIN stack_cinema_owners AS o ON o.entity_type='channel' AND o.entity_id=v.channel_id WHERE o.member_srl=?", $member, $member, $member)->fetchAll(\PDO::FETCH_COLUMN);
		$new = array_diff(array_unique($ids), $known);
		if ($new && count($known) + count($new) > self::settings()['videos']) throw new \InvalidArgumentException('회원별 영상 등록 한도에 도달했습니다. 기존 영상은 유지됩니다.');
	}
	/** Charge actual API requests, including failures; call before opening a content transaction. */
	public static function consume(int $member): void
	{
		if ($member <= 0) return;
		Access::locked(static function () use ($member): void {
			$limits = self::settings(); $now = time();
			if (DB::getInstance()->getTransactionLevel() !== 0) throw new \RuntimeException('API 요청은 저장 작업 전에 실행해야 합니다.');
			Gallery::begin();
			try
			{
				foreach ([0, $member] as $owner)
				{
					Gallery::query('INSERT IGNORE INTO stack_cinema_usage (member_srl) VALUES (?)', $owner);
					$row = Gallery::row(Gallery::query('SELECT * FROM stack_cinema_usage WHERE member_srl=? FOR UPDATE', $owner));
					$counts = [];
					foreach (['minute' => 60, 'hour' => 3600, 'day' => 86400] as $period => $seconds)
					{
						$start = intdiv($now, $seconds) * $seconds;
						$count = (int) $row->{$period . '_start'} === $start ? (int) $row->{$period . '_count'} : 0;
						if (($owner > 0 || $period === 'day') && $count >= $limits[$owner > 0 ? 'api_' . $period : 'api_site_day']) throw new \InvalidArgumentException('회원 API 요청 한도에 도달했습니다. 잠시 후 다시 시도하거나 관리자에게 문의하세요.');
						$counts[] = $start; $counts[] = $count + 1;
					}
					Gallery::query('UPDATE stack_cinema_usage SET minute_start=?,minute_count=?,hour_start=?,hour_count=?,day_start=?,day_count=?,updated_at=? WHERE member_srl=?', array_merge($counts, [$now, $owner]));
				}
				Gallery::query('DELETE FROM stack_cinema_usage WHERE updated_at<? AND member_srl<>0 LIMIT 100', $now - 172800);
				Gallery::commit();
			}
			catch (\Throwable $e) { Gallery::rollback(); throw $e; }
		});
	}
}

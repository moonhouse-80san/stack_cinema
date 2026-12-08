<?php
namespace Rhymix\Modules\Stack_cinema\Models;

use Rhymix\Framework\DB;

/** Feature grants and persistent first-registrant ownership, separate from core settings. */
class Access
{
	private static bool $_installed = false;
	private static array $_registrant_names = [];
	public const FEATURES = [
		'manual_add' => '개별 영상 추가 및 본인 개별 등록 삭제',
		'video_category' => '본인 영상 카테고리 변경',
		'video_ratio' => '본인 영상 재생 비율 변경',
		'video_kind' => '본인 수집 영상의 일반 영상 / 쇼츠 유형 지정',
		'video_visibility' => '본인 영상 노출 상태 변경',
		'channel_add' => '채널 등록 및 본인 채널 관리',
		'channel_alias' => '본인 채널 표시 이름 변경',
		'category_manage' => '카테고리 추가 및 관리(본인 카테고리만)',
		'collection_interval' => '채널 수집 간격 설정',
		'collection_target' => '수집 대상, 쇼츠 처리 및 등록 방식 변경',
		'collection_category' => '채널의 새 영상 기본 카테고리 설정',
		'playlist_collect' => '공개 재생목록 조회 및 수집 목록 선택',
		'playlist_category' => '재생목록별 카테고리 및 우선순위 설정',
	];

	/** Fail closed on pre-upgrade installations without altering schema during reads. */
	public static function installed(): bool
	{
		if (self::$_installed) return true;
		$db = DB::getInstance();
		if (!$db->isTableExists('stack_cinema_permissions') || !$db->isTableExists('stack_cinema_owners')
			|| !$db->isTableExists('stack_cinema_source_cancel') || !$db->isTableExists('stack_cinema_aliases')) return false;
		return self::$_installed = (bool) Gallery::query("SELECT entity_id FROM stack_cinema_owners WHERE entity_type='state' AND entity_id='ownership_v1'")->fetchAll();
	}

	/** Identify a site administrator only from authenticated core context. */
	public static function admin(): bool
	{
		return (\Context::get('logged_info')->is_admin ?? '') === 'Y';
	}

	/** Reuse the existing member identifier; never issue a shared sequence. */
	public static function member(): int
	{
		return max(0, (int) (\Context::get('logged_info')->member_srl ?? 0));
	}

	/** Return feature grants from current core membership, not request parameters. */
	public static function grants(): array
	{
		$result = array_fill_keys(array_keys(self::FEATURES), false);
		if (self::admin()) return array_fill_keys(array_keys(self::FEATURES), true);
		if (!self::member() || !self::installed()) return $result;
		$groups = array_map('intval', array_keys(\MemberModel::getMemberGroups(self::member())));
		foreach (self::settings() as $feature => $allowed)
		{
			$result[$feature] = (bool) array_intersect($groups, $allowed);
		}
		if (!$result['channel_add']) foreach (['collection_interval', 'collection_target', 'collection_category', 'playlist_collect', 'playlist_category'] as $feature) $result[$feature] = false;
		if (!$result['channel_add']) $result['video_kind'] = false;
		return $result;
	}

	/** Retrieve configured existing group IDs. */
	public static function settings(): array
	{
		$result = array_fill_keys(array_keys(self::FEATURES), []);
		if (!self::installed()) return $result;
		foreach (Gallery::query('SELECT feature,group_srl FROM stack_cinema_permissions')->fetchAll(\PDO::FETCH_OBJ) as $row)
		{
			if (isset($result[$row->feature])) $result[$row->feature][] = (int) $row->group_srl;
		}
		return $result;
	}

	/** Save only changed grant rows under the same lock used for member mutations. */
	public static function save(array $values): void
	{
		if (!self::admin()) throw new \InvalidArgumentException('msg_not_permitted');
		$groups = array_map('intval', array_keys(\MemberModel::getGroups()));
		$normal = array_fill_keys(array_keys(self::FEATURES), []);
		foreach ($values as $feature => $ids)
		{
			if (!isset($normal[$feature]) || !is_array($ids) || count($ids) > count($groups)) throw new \InvalidArgumentException('권한 설정을 확인하세요.');
			foreach ($ids as $id)
			{
				if ((!is_int($id) && !is_string($id)) || !ctype_digit((string) $id) || !in_array((int) $id, $groups, true)) throw new \InvalidArgumentException('회원 그룹을 다시 선택하세요.');
				$normal[$feature][] = (int) $id;
			}
			$normal[$feature] = array_values(array_unique($normal[$feature]));
			sort($normal[$feature]);
		}
		self::locked(static function () use ($normal): void {
			$old = self::settings();
			foreach ($old as &$ids) sort($ids);
			unset($ids);
			if ($old === $normal) return;
			$db = DB::getInstance(); Gallery::begin();
			try
			{
				Gallery::query('DELETE FROM stack_cinema_permissions');
				foreach ($normal as $feature => $ids) foreach ($ids as $id) Gallery::query('INSERT INTO stack_cinema_permissions (feature,group_srl) VALUES (?,?)', $feature, $id);
				Gallery::commit();
			}
			catch (\Throwable $e) { Gallery::rollback(); throw $e; }
		});
	}

	/** Allow only explicitly granted member features. */
	public static function requireFeature(string $feature): void
	{
		if (!(self::grants()[$feature] ?? false)) throw new \InvalidArgumentException('이 기능을 사용할 권한이 없습니다.');
	}

	/** Read first registrant; absent legacy metadata always belongs to the administrator. */
	public static function owner(string $type, string $id): int
	{
		if (!self::installed()) return 0;
		$stmt = Gallery::query('SELECT member_srl FROM stack_cinema_owners WHERE entity_type=? AND entity_id=?', $type, $id);
		$value = $stmt->fetchColumn(); $stmt->closeCursor();
		return (int) $value;
	}

	/** Return only a public nickname for management badges; never expose account identifiers. */
	public static function registrant(string $type, string $id): string
	{
		$member = self::owner($type, $id);
		if (!$member) return '';
		if (!array_key_exists($member, self::$_registrant_names))
		{
			$info = \MemberModel::getMemberInfoByMemberSrl($member);
			self::$_registrant_names[$member] = trim((string) ($info->nick_name ?? '')) ?: '탈퇴한 회원';
		}
		return '회원 등록 / ' . self::$_registrant_names[$member];
	}

	/** Search only existing registrants; account IDs are returned to site administrators only. */
	public static function findRegistrants(string $term): array
	{
		if (!self::admin()) throw new \InvalidArgumentException('msg_not_permitted');
		$term = mb_substr(trim($term), 0, 80);
		$rows = Gallery::query("SELECT DISTINCT o.member_srl,m.nick_name,m.user_id FROM stack_cinema_owners AS o LEFT JOIN member AS m ON m.member_srl=o.member_srl WHERE o.member_srl>0 AND o.entity_type IN ('video','channel') AND (m.nick_name LIKE ? OR m.user_id LIKE ?) ORDER BY m.nick_name,o.member_srl LIMIT 20", '%' . $term . '%', '%' . $term . '%')->fetchAll(\PDO::FETCH_OBJ);
		return array_map(static fn($row) => ['value' => 'member:' . $row->member_srl, 'label' => trim((string) $row->nick_name) . ' (' . $row->user_id . ')'], $rows);
	}

	/** Return a selected registrant label, including departed accounts, to administrators. */
	public static function registrantChoice(string $value): string
	{
		if (!self::admin() || !preg_match('/^member:([1-9][0-9]{0,10})$/D', $value, $m)) return '';
		$info = \MemberModel::getMemberInfoByMemberSrl((int) $m[1]);
		return (trim((string) ($info->nick_name ?? '')) ?: '탈퇴한 회원') . (!empty($info->user_id) ? ' (' . $info->user_id . ')' : '');
	}

	/** Keep ownership across metadata expiry and unregistering until explicit final deletion. */
	public static function claim(string $type, string $id, int $member): void
	{
		if (!self::installed()) return;
		Gallery::query('INSERT IGNORE INTO stack_cinema_owners (entity_type,entity_id,member_srl) VALUES (?,?,?)', $type, $id, $member);
	}

	/** Guard a single owned entity, with no administrator bypass for member endpoints. */
	public static function requireOwn(string $type, string $id): void
	{
		if (!self::member() || self::owner($type, $id) !== self::member()) throw new \InvalidArgumentException('본인이 등록한 자료만 관리할 수 있습니다.');
	}

	/** Reject global video changes when another registrant also uses the shared video. */
	public static function requireVideo(string $id): void
	{
		self::requireOwn('video', $id);
		$stmt = Gallery::query("SELECT 1 FROM (SELECT channel_id FROM stack_cinema_videos WHERE video_id=? UNION SELECT channel_id FROM stack_cinema_candidates WHERE video_id=? AND active=1) AS s LEFT JOIN stack_cinema_owners AS o ON o.entity_type='channel' AND o.entity_id=s.channel_id WHERE COALESCE(o.member_srl,0)<>? LIMIT 1", $id, $id, self::member());
		$shared = $stmt->fetchColumn(); $stmt->closeCursor();
		if ($shared) throw new \InvalidArgumentException('다른 등록자의 채널에서도 사용하는 영상입니다. 공통 속성은 관리자만 변경할 수 있습니다.');
	}

	/** Expose a read-only UI capability without suppressing storage failures. */
	public static function canVideo(string $id): bool
	{
		try { self::requireVideo($id); return true; }
		catch (\InvalidArgumentException $error) { return false; }
	}

	/** Seed historical entities as administrator-owned without overwriting later registrations. */
	public static function migrate(): void
	{
		foreach (['channel' => ['channels' => 'channel_id'], 'video' => ['videos' => 'video_id', 'manual' => 'video_id', 'candidates' => 'video_id', 'hidden' => 'video_id', 'ratio' => 'video_id', 'kind' => 'video_id', 'video_category' => 'video_id', 'unregistered' => 'video_id'], 'category' => ['categories' => 'category_id']] as $type => $tables)
		{
			foreach ($tables as $table => $column) Gallery::query("INSERT IGNORE INTO stack_cinema_owners (entity_type,entity_id,member_srl) SELECT DISTINCT ?, $column,0 FROM stack_cinema_$table", $type);
		}
		Gallery::query("INSERT IGNORE INTO stack_cinema_owners (entity_type,entity_id,member_srl) VALUES ('state','ownership_v1',0)");
	}

	/** Share the source lock with refresh jobs, policy changes and permission revocation. */
	public static function locked(callable $callback)
	{
		$lock = 'stack_cinema_' . substr(hash('sha256', \RX_BASEDIR), 0, 40);
		$stmt = Gallery::query('SELECT GET_LOCK(?,0)', $lock);
		$acquired = (bool) $stmt->fetchColumn(); $stmt->closeCursor();
		if (!$acquired) throw new \RuntimeException('갱신 중입니다. 잠시 후 다시 시도하세요.');
		try { return $callback(); }
		finally { Gallery::query('SELECT RELEASE_LOCK(?)', $lock)->closeCursor(); }
	}
}

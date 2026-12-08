<?php
namespace Rhymix\Modules\Stack_cinema\Controllers;

use Rhymix\Modules\Stack_cinema\Models\Access;
use Rhymix\Modules\Stack_cinema\Models\Gallery;
use Rhymix\Modules\Stack_cinema\Models\Config;
use Rhymix\Modules\Stack_cinema\Models\Categories;
use Rhymix\Modules\Stack_cinema\Models\Collection;
use Rhymix\Modules\Stack_cinema\Models\ManualVideos;

/** Restricted POST endpoint; administrator settings APIs remain root-only. */
class Member extends Base
{
	/** Verify current group permissions and ownership inside the shared source lock. */
	public function procStack_cinemaMemberSave(): object
	{
		if (!Access::member() || Access::admin() || !Access::installed()) return new \BaseObject(-1, 'msg_not_permitted');
		try
		{
			return Access::locked(function (): object {
				$g = Access::grants();
				if (!in_array(true, $g, true)) throw new \InvalidArgumentException('msg_not_permitted');
				$op = self::_input('cinema_operation', 25);
				$channel = self::_input('channel_id', 24);
				$key = (string) (Config::get()->api_key ?? '');
				if ($key === '' && in_array($op, ['add', 'manual_add', 'playlist_fetch', 'sync'], true)) throw new \InvalidArgumentException('관리자에게 YouTube API 연결을 요청하세요.');
				if (in_array($op, ['sync', 'disable', 'enable', 'channel_remove', 'playlist_fetch', 'collection_save', 'candidate_register', 'candidate_unregister', 'alias'], true))
				{
					Access::requireFeature($op === 'alias' ? 'channel_alias' : 'channel_add');
					Access::requireOwn('channel', $channel);
					if (!Gallery::query('SELECT channel_id FROM stack_cinema_channels WHERE channel_id=?', $channel)->fetchAll()) throw new \InvalidArgumentException('등록된 채널을 선택하세요.');
				}
				switch ($op)
				{
					case 'manual_add':
						Access::requireFeature('manual_add');
						$url = self::_input('video_url', 500); $id = ManualVideos::videoId($url);
						if (Gallery::query('SELECT video_id FROM stack_cinema_unregistered WHERE video_id=?', $id)->fetchAll()) throw new \InvalidArgumentException('관리자가 등록 해제한 영상입니다. 관리자에게 문의하세요.');
						$known = Gallery::query("SELECT entity_id FROM stack_cinema_owners WHERE entity_type='video' AND entity_id=? UNION SELECT video_id FROM stack_cinema_manual WHERE video_id=? UNION SELECT video_id FROM stack_cinema_candidates WHERE video_id=? UNION SELECT video_id FROM stack_cinema_videos WHERE video_id=?", $id, $id, $id, $id)->fetchAll();
						if ($known) Access::requireVideo($id);
						$category = $g['video_category'] ? self::_input('category_id', 32) : '';
						if (!$g['video_category'] && self::_input('category_id', 32) !== '') throw new \InvalidArgumentException('카테고리 지정 권한이 없습니다.');
						Categories::validate($category);
						ManualVideos::add($key, $url, Access::member(), $known ? null : $category);
						break;
					case 'manual_remove':
						Access::requireFeature('manual_add'); $id = self::_input('video_id', 24);
						Access::requireOwn('video', $id); ManualVideos::remove($id); break;
					case 'category_assign':
					case 'hide':
					case 'show':
						Access::requireFeature($op === 'category_assign' ? 'video_category' : 'video_visibility');
						$ids = self::_ids(); foreach ($ids as $id) Access::requireVideo($id);
						if ($op === 'category_assign') Categories::assign($ids, self::_input('category_id', 32));
						else foreach ($ids as $id)
						{
							if ($op === 'hide') Gallery::query('INSERT IGNORE INTO stack_cinema_hidden (video_id) VALUES (?)', $id);
							else Gallery::query('DELETE FROM stack_cinema_hidden WHERE video_id=?', $id);
						}
						break;
					case 'playback_ratio':
					case 'video_kind':
						Access::requireFeature($op === 'video_kind' ? 'video_kind' : 'video_ratio'); $id = self::_input('video_id', 24); Access::requireVideo($id);
						if ($op === 'playback_ratio') Gallery::setPlaybackRatio($id, self::_input('playback_ratio', 12));
						else Collection::kind($id, self::_input('video_kind', 12));
						break;
					case 'add':
						Access::requireFeature('channel_add');
						$target = self::_input('target', 12) ?: 'uploads';
						$registration = self::_input('registration', 12) ?: 'auto';
						$shorts = self::_input('shorts', 12) ?: 'include';
						if (!$g['collection_target'] && [$target, $registration, $shorts] !== ['uploads', 'auto', 'include']) throw new \InvalidArgumentException('수집 조건 변경 권한이 없습니다.');
						if ($target === 'playlists') Access::requireFeature('playlist_collect');
						if (!in_array($target, ['uploads', 'playlists'], true) || !in_array($registration, ['auto', 'selected'], true) || !in_array($shorts, ['include', 'exclude'], true)) throw new \InvalidArgumentException('수집 조건을 확인하세요.');
						$category = self::_input('default_category', 32);
						if (!$g['collection_category'] && $category !== '') throw new \InvalidArgumentException('채널 분류 권한이 없습니다.');
						Categories::validate($category);
						$id = Gallery::add($key, self::_input('channel_input', 500), Access::member());
						Collection::draft($id, $target, $registration, $shorts, $category);
						$this->add('cinema_configure', $id); break;
				
					case 'collection_save':
						$p = Collection::policy($channel);
						$interval = Collection::validateInterval(self::_input('interval', 6) ?: (string) Collection::interval($channel));
						if (!$g['collection_interval'] && $interval !== Collection::interval($channel)) throw new \InvalidArgumentException('수집 간격 변경 권한이 없습니다.');
						$target = self::_input('target', 12); $registration = self::_input('registration', 12); $shorts = self::_input('shorts', 12);
						if (!$g['collection_target'] && [$target, $registration, $shorts] !== [$p->target, $p->registration, $p->shorts]) throw new \InvalidArgumentException('수집 조건 변경 권한이 없습니다.');
						$ids = array_values(array_filter(explode(',', self::_input('playlist_ids', 7000)), 'strlen'));
						$previous = json_decode($p->playlist_ids ?: '[]', true);
						$sorted = $ids; $old = $previous; sort($sorted); sort($old);
						if (!$g['playlist_collect'] && ($sorted !== $old || ($target === 'playlists' && $p->target !== 'playlists'))) throw new \InvalidArgumentException('재생목록 수집 설정 권한이 없습니다.');
						$category = self::_input('default_category', 32);
						if (!$g['collection_category'] && $category !== Categories::channel($channel)) throw new \InvalidArgumentException('채널 분류 변경 권한이 없습니다.');
						$rules = json_decode(self::_input('playlist_rules', 24000) ?: '[]', true, 16, JSON_THROW_ON_ERROR);
						if (!is_array($rules)) throw new \InvalidArgumentException('재생목록 분류를 확인하세요.');
						if (!$g['playlist_category'])
						{
							$saved = Categories::playlistRules($channel);
							foreach ($rules as $rule)
							{
								$prior = $saved[$rule['playlist_id'] ?? ''] ?? null;
								if (($rule['category_id'] ?? null) !== ($prior->category_id ?? '') || (string) ($rule['priority'] ?? '') !== (string) ($prior->priority ?? 1000)) throw new \InvalidArgumentException('재생목록 분류 변경 권한이 없습니다.');
							}
							$rules = array_map(static fn($id) => ['playlist_id' => $id, 'category_id' => $saved[$id]->category_id ?? '', 'priority' => $saved[$id]->priority ?? 1000], $ids);
						}
						Collection::configure($channel, $target, $registration, $shorts, $ids, ['default_category' => $category, 'rules' => $rules], $interval);
						$this->add('cinema_channel', $channel); $this->add('cinema_pending', true); break;
					case 'playlist_fetch':
						Access::requireFeature('playlist_collect'); $this->add('cinema_pending', Collection::discover($key, $channel)); break;
					case 'sync':
						Gallery::refresh($key, $channel); $this->add('cinema_pending', self::_pending($channel)); break;
					case 'disable':
					case 'enable':
						Gallery::query('UPDATE stack_cinema_channels SET enabled=?,next_run=0 WHERE channel_id=?', (int) ($op === 'enable'), $channel); break;
					case 'channel_remove':
						Collection::remove($channel);
						break;
					case 'candidate_register':
					case 'candidate_unregister':
						Collection::selectSource($channel, self::_ids(), $op === 'candidate_register'); break;
					case 'alias':
						Config::saveAlias($channel, self::_input('alias', 80)); break;
					case 'category_change':
						Access::requireFeature('category_manage'); $id = self::_input('category_id', 32);
						Access::requireOwn('category', $id);
						Categories::changeOwned($id, self::_input('direction', 8), Access::member()); break;
					case 'category_save':
						Access::requireFeature('category_manage'); $id = self::_input('category_id', 32);
						if ($id !== '') Access::requireOwn('category', $id);
						Categories::save($id, self::_input('category_title', 81), Access::member()); break;
					default: throw new \InvalidArgumentException('허용되지 않은 작업입니다.');
				}
				return new \BaseObject();
			});
		}
		catch (\Throwable $error)
		{
			return new \BaseObject(-1, $error instanceof \InvalidArgumentException || ($error instanceof \RuntimeException && !$error instanceof \PDOException)
				? $error->getMessage() : '작업 중 오류가 발생했습니다. 관리자에게 문의하세요.');
		}
	}

	/** Read bounded scalar values without accepting arrays. */
	private static function _input(string $key, int $length): string
	{
		$value = \Context::get($key);
		return is_scalar($value) ? mb_substr(trim((string) $value), 0, $length) : '';
	}

	/** Reject the whole batch before applying any unauthorized mutation. */
	private static function _ids(): array
	{
		$ids = array_values(array_unique(explode(',', self::_input('video_ids', 7000))));
		if (!$ids || count($ids) > 500) throw new \InvalidArgumentException('영상을 1~500개 선택하세요.');
		foreach ($ids as $id) if (!preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) throw new \InvalidArgumentException('영상을 다시 선택하세요.');
		return $ids;
	}

	/** Return only the requested source checkpoint, never another source's progress. */
	private static function _pending(string $id): bool
	{
		$stmt = Gallery::query('SELECT cursor_token FROM stack_cinema_channels WHERE channel_id=?', $id);
		$value = $stmt->fetchColumn(); $stmt->closeCursor(); return (bool) $value;
	}
}

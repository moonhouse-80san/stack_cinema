<?php
namespace Rhymix\Modules\Stack_cinema\Controllers;

use Rhymix\Framework\DB;
use Rhymix\Modules\Stack_cinema\Models\Access;
use Rhymix\Modules\Stack_cinema\Models\Config;
use Rhymix\Modules\Stack_cinema\Models\Gallery as Catalogue;
use Rhymix\Modules\Stack_cinema\Models\YouTube;
use Rhymix\Modules\Stack_cinema\Models\ManualVideos;
use Rhymix\Modules\Stack_cinema\Models\Collection;
use Rhymix\Modules\Stack_cinema\Models\Categories;
use Rhymix\Modules\Stack_cinema\Models\Frame;

/** Configure sources and curate the catalogue. */
class Admin extends Base
{
	private const PAGE_SIZES = [10, 20, Catalogue::PAGE_SIZE, 30, 40, 50, 100, 200, 500, 0];
	/** Show connection settings, source status and all public videos. */
	public function dispStack_cinemaAdminConfig(): object
	{
		$isAdmin = Access::admin();
		$grants = Access::grants();
		if (!$isAdmin && !in_array(true, $grants, true)) return new \BaseObject(-1, 'msg_not_permitted');
		\Context::set('cinema_is_admin', $isAdmin);
		\Context::set('cinema_grants', $grants);
		\Context::set('cinema_member', Access::member());
		$installed = !(new Install())->checkUpdate();
		$tab = self::_input('tab', 16);
		$tab = in_array($tab, ['channels', 'display', 'collection', 'permissions'], true) ? $tab : 'videos';
		if (!$isAdmin && ($tab === 'permissions' || (in_array($tab, ['channels', 'collection'], true) && !$grants['channel_add']) || ($tab === 'display' && !$grants['channel_alias'] && !$grants['category_manage']))) return new \BaseObject(-1, 'msg_not_permitted');
		$tabs = $isAdmin ? ['videos', 'channels', 'display', 'collection', 'permissions'] : [];
		if (!$isAdmin)
		{
			if ($grants['manual_add'] || $grants['video_category'] || $grants['video_ratio'] || $grants['video_visibility'] || $grants['channel_add']) $tabs[] = 'videos';
			if ($grants['channel_add']) $tabs[] = 'channels';
			if ($grants['channel_alias'] || $grants['category_manage']) $tabs[] = 'display';
			if ($grants['channel_add']) $tabs[] = 'collection';
			if (!$tabs) return new \BaseObject(-1, 'msg_not_permitted');
			if (!in_array($tab, $tabs, true)) $tab = $tabs[0];
		}
		\Context::set('cinema_tabs', $tabs);
		\Context::set('cinema_tab', $tab);
		if ($tab === 'permissions')
		{
			\Context::set('cinema_permission_features', Access::FEATURES);
			\Context::set('cinema_permission_groups', \MemberModel::getGroups());
			\Context::set('cinema_permission_settings', Access::settings());
			\Context::set('cinema_member_limits', $installed ? \Rhymix\Modules\Stack_cinema\Models\Limits::settings() : []);
			\Context::set('cinema_limit_labels', \Rhymix\Modules\Stack_cinema\Models\Limits::LABELS);
		}
		$category = self::_input('category', 32);
		\Context::set('cinema_category', $category);
		\Context::set('cinema_categories', Categories::all());
		\Context::set('cinema_display_section', self::_input('section', 16) === 'categories' ? 'categories' : 'screen');
		\Context::set('cinema_category_counts', $installed ? Catalogue::page(1, true, '', '', '', Catalogue::PAGE_SIZE, '', true, $isAdmin ? 0 : Access::member()) : []);
		$registrant = $isAdmin ? self::_input('registrant', 32) : '';
		if (!in_array($registrant, ['', 'admin', 'members'], true) && !preg_match('/^member:[1-9][0-9]{0,10}$/D', $registrant)) $registrant = '';
		\Context::set('cinema_registrant', $registrant);
		\Context::set('cinema_registrant_choice', $isAdmin ? Access::registrantChoice($registrant) : '');
		$channel = self::_input('channel', 24);
		$term = self::_input('q', 100);
		$state = self::_input('state', 10);
		$requestedSize = self::_input('per_page', 8);
		$pageSize = $requestedSize === 'all' ? 0 : (ctype_digit($requestedSize) ? (int) $requestedSize : Catalogue::PAGE_SIZE);
		$pageSize = in_array($pageSize, self::PAGE_SIZES, true) ? $pageSize : Catalogue::PAGE_SIZE;
		\Context::set('cinema_page_size', $pageSize);
		\Context::set('cinema_page_sizes', self::PAGE_SIZES);
		[$rows, $page, $pages, $count] = $installed && $tab === 'videos'
			? Catalogue::page((int) self::_input('page', 10), false, $channel, $term, $state, $pageSize, $category, false, $isAdmin ? 0 : Access::member(), $registrant) : [[], 1, 1, 0];
		$sources = $installed
			? Catalogue::sources() : [];
		if (!$isAdmin) $sources = array_values(array_filter($sources, static fn($source) => Access::owner('channel', $source->channel_id) === Access::member()));
		if ($isAdmin && $tab === 'videos' && preg_match('/^member:([1-9][0-9]{0,10})$/D', $registrant, $registrantMatch)) $sources = array_values(array_filter($sources, static fn($source) => Access::owner('channel', $source->channel_id) === (int) $registrantMatch[1]));
		foreach (compact('installed', 'rows', 'page', 'pages', 'count', 'sources', 'channel', 'term', 'state') as $name => $value)
		{
			\Context::set('cinema_' . $name, $value);
		}
		\Context::set('cinema_has_key', !empty(Config::get()->api_key));
		$sourceId = self::_input('source', 24);
		$sourceIds = array_column($sources, 'channel_id');
		$sourceId = in_array($sourceId, $sourceIds, true) ? $sourceId : ($sourceIds[0] ?? '');
		\Context::set('cinema_source_id', $sourceId);
		\Context::set('cinema_setup_pending', $sourceId !== '' && Collection::awaiting($sourceId));
		\Context::set('cinema_default_category', Categories::channel($sourceId));
		\Context::set('cinema_playlist_rules', Categories::playlistRules($sourceId));
		if ($installed && $tab === 'collection' && $sourceId !== '')
		{
			$policy = Collection::policy($sourceId);
			\Context::set('cinema_policy', $policy);
			$collectionPending = !empty($policy->scan_id);
			foreach ($sources as $collectionSource)
			{
				if ($collectionSource->channel_id === $sourceId)
				{
					$collectionPending = $collectionPending || !empty($collectionSource->cursor_token);
				}
			}
			\Context::set('cinema_collection_pending', $collectionPending);
			\Context::set('cinema_playlists', Collection::playlists($sourceId));
			\Context::set('cinema_playlist_ids', json_decode($policy->playlist_ids ?: '[]', true) ?: []);
			$cancelledOnly = self::_input('collection_state', 16) === 'unregistered';
			\Context::set('cinema_cancelled_only', $cancelledOnly);
			\Context::set('cinema_cancelled_count', Collection::cancelledCount($sourceId));
			[$candidates, $page, $pages, $count] = Collection::candidates($sourceId, (int) self::_input('page', 10), $cancelledOnly);
			foreach (compact('candidates', 'page', 'pages', 'count') as $name => $value)
			{
				\Context::set('cinema_' . $name, $value);
			}
		}

		if ($tab === 'display')
		{
			\Context::set('cinema_display', Config::display());
		}
		$galleries = \ModuleModel::getMidList();
		\Context::set('cinema_instances', array_filter(is_array($galleries) ? $galleries : [],
			static fn($item) => $item->module === 'stack_cinema'));
		$this->setTemplatePath(\RX_BASEDIR . 'modules/stack_cinema/views/admin');
		$this->setTemplateFile('config');
		return new \BaseObject();
	}

	/** Process authorised settings, source management and visibility changes. */
	public function procStack_cinemaAdminSave(): object
	{
		if (!Access::admin()) return new \BaseObject(-1, 'msg_not_permitted');
		$operation = self::_input('cinema_operation', 25);
		try
		{
			$install = new Install();
			if ($operation === 'install')
			{
				return $install->moduleUpdate();
			}
			if ($install->checkUpdate())
			{
				return new \BaseObject(-1, '모듈을 먼저 설치하세요.');
			}

			$config = Config::get();
			$key = (string) ($config->api_key ?? '');
			switch ($operation)
			{
				case 'registrant_search':
					$this->add('cinema_registrants', Access::findRegistrants(self::_input('registrant_query', 80))); return new \BaseObject();
				case 'limits':
					$limits = [];
					foreach (\Rhymix\Modules\Stack_cinema\Models\Limits::DEFAULTS as $name => $default) $limits[$name] = self::_input('limit_' . $name, 8);
					\Rhymix\Modules\Stack_cinema\Models\Limits::save($limits); break;
				case 'permissions':
					$permissions = json_decode(self::_input('permissions', 50000) ?: '{}', true, 16, JSON_THROW_ON_ERROR);
					if (!is_array($permissions)) throw new \InvalidArgumentException('권한 설정을 확인하세요.');
					Access::save($permissions); break;
				case 'category_save':
					Categories::save(self::_input('category_id', 32), self::_input('category_title', 81));
					break;
				case 'category_change':
					Categories::change(self::_input('category_id', 32), self::_input('direction', 8));
					break;
				case 'category_assign':
					Categories::assign(explode(',', self::_input('video_ids', 7000)), self::_input('category_id', 32));
					break;
				case 'playlist_fetch':
					$this->add('cinema_pending', Collection::discover($key, self::_input('channel_id', 24)));
					return new \BaseObject();

				case 'collection_save':
					$raw = \Context::get('playlist_ids');
					$ids = is_string($raw) && $raw !== '' ? explode(',', $raw) : [];
					$rules = json_decode(self::_input('playlist_rules', 24000) ?: '[]', true, 16, JSON_THROW_ON_ERROR);
					if (!is_array($rules)) throw new \InvalidArgumentException('재생목록 분류를 확인하세요.');
					Collection::configure(self::_input('channel_id', 24), self::_input('target', 12),
						self::_input('registration', 12), self::_input('shorts', 12), $ids, ['default_category' => self::_input('default_category', 32), 'rules' => $rules], Collection::validateInterval(self::_input('interval', 6) ?: (string) Collection::interval(self::_input('channel_id', 24))));
					$this->add('cinema_channel', self::_input('channel_id', 24));
					$this->add('cinema_pending', true);
					break;

				case 'candidate_register':
				case 'candidate_unregister':
					Collection::select(self::_input('channel_id', 24), explode(',', self::_input('video_ids', 7000)), $operation === 'candidate_register');
					break;

				case 'video_kind':
					Collection::kind(self::_input('video_id', 24), self::_input('video_kind', 12));
					break;

				case 'display':
					$values = new \stdClass();
					$values->cover_ratio = self::_input('cover_ratio', 12);
					$values->heading = self::_input('gallery_heading', 100);
					$values->text_color = self::_input('text_color_default', 1) === '1' ? '' : self::_input('text_color', 7);
					if ($values->text_color !== '' && !preg_match('/^#[0-9a-f]{6}$/iD', $values->text_color))
					{
						throw new \InvalidArgumentException('글자 색상을 확인하세요.');
					}
					foreach (['width', 'columns', 'mobile_columns', 'page_size'] as $field)
					{
						$raw = self::_input($field, 8);
						if (!ctype_digit($raw))
						{
							throw new \InvalidArgumentException('크기, 열 수, 페이지당 영상 수를 숫자로 입력하세요.');
						}
						$values->$field = (int) $raw;
					}
					foreach (['title', 'channel', 'name', 'date', 'views', 'duration', 'categories', 'thumb_frame'] as $field)
					{
						$values->$field = self::_input($field, 1) === '1';
					}
					Frame::apply($values, Config::display());
					$values->aliases = [];
					foreach (Catalogue::query('SELECT channel_id FROM stack_cinema_channels')->fetchAll(\PDO::FETCH_COLUMN) as $id)
					{
						$alias = self::_input('alias_' . $id, 80);
						if ($alias !== '')
						{
							$values->aliases[$id] = $alias;
						}
					}
					Config::saveDisplay($values);
					break;

				case 'key':
					$key = self::_input('api_key', 256);
					if (!preg_match('/^[A-Za-z0-9_-]{20,128}$/D', $key))
					{
						throw new \InvalidArgumentException('유효한 YouTube Data API 키를 입력하세요.');
					}
					YouTube::request($key, 'channels', ['part' => 'id', 'forHandle' => '@YouTube']);
					$config->api_key = $key;
					if (Config::save($config))
					{
						Catalogue::query('UPDATE stack_cinema_channels SET next_run=0 WHERE enabled=1');
					}
					break;

				case 'manual_add':
					$url = self::_input('video_url', 500);
					Categories::validate(self::_input('category_id', 32));
					ManualVideos::add($key, $url, 0, self::_input('category_id', 32));
					break;

				case 'playback_ratio':
					Catalogue::setPlaybackRatio(self::_input('video_id', 24), self::_input('playback_ratio', 12));
					break;

				case 'manual_remove':
					ManualVideos::remove(self::_input('video_id', 24));
					break;

				case 'add':
					$targetInput = self::_input('target', 12) ?: 'uploads';
					$registrationInput = self::_input('registration', 12) ?: 'auto';
					$shortsInput = self::_input('shorts', 12) ?: 'include';
					if (!in_array($targetInput, ['uploads', 'playlists'], true) || !in_array($registrationInput, ['auto', 'selected'], true) || !in_array($shortsInput, ['include', 'exclude'], true))
					{
						throw new \InvalidArgumentException('수집 설정을 확인하세요.');
					}
					$input = self::_input('channel_input', 500);
					Categories::validate(self::_input('default_category', 32));
					$id = Catalogue::add($key, $input);
					Collection::draft($id, $targetInput, $registrationInput, $shortsInput, self::_input('default_category', 32));
					$this->add('cinema_configure', $id);
					return new \BaseObject();

				case 'channel_remove':
					Collection::remove(self::_input('channel_id', 24));
					break;

				case 'sync':
				case 'disable':
				case 'enable':
					$id = self::_input('channel_id', 24);
					if (!preg_match('/^UC[A-Za-z0-9_-]{22}$/D', $id))
					{
						throw new \InvalidArgumentException('채널을 선택하세요.');
					}
					if ($operation === 'sync')
					{
						if ($key === '')
						{
							throw new \InvalidArgumentException('YouTube Data API 키를 먼저 저장하세요.');
						}
						Catalogue::refresh($key, $id);
						$channel = Catalogue::column(Catalogue::query('SELECT cursor_token FROM stack_cinema_channels WHERE channel_id=?', $id));
						$this->add('cinema_pending', (bool) $channel);
						return new \BaseObject();
					}
					Catalogue::query('UPDATE stack_cinema_channels SET enabled=?,next_run=0 WHERE channel_id=?',
						(int) ($operation === 'enable'), $id);
					break;

				case 'hide':
				case 'show':
					$raw = \Context::get('video_ids');
					if (!is_string($raw) || $raw === '' || preg_match('/[^A-Za-z0-9_,-]/', $raw))
					{
						throw new \InvalidArgumentException('영상을 선택하세요.');
					}
					$ids = array_unique(explode(',', $raw));
					foreach ($ids as $id)
					{
						if (strlen($id) !== 11)
						{
							throw new \InvalidArgumentException('올바른 영상 선택 정보가 아닙니다.');
						}
					}
					$db = DB::getInstance();
					Catalogue::begin();
					try
					{
						foreach (array_chunk($ids, 500) as $batch)
						{
							$placeholders = implode(',', array_fill(0, count($batch), '?'));
							if ($operation === 'hide')
							{
								Catalogue::query("INSERT IGNORE INTO stack_cinema_hidden (video_id)
									SELECT video_id FROM stack_cinema_videos WHERE video_id IN ($placeholders)
									UNION SELECT video_id FROM stack_cinema_manual WHERE video_id IN ($placeholders)
									UNION SELECT video_id FROM stack_cinema_candidates WHERE video_id IN ($placeholders)", array_merge($batch, $batch, $batch));
							}
							else
							{
								Catalogue::query("DELETE FROM stack_cinema_hidden WHERE video_id IN ($placeholders)", $batch);
							}
						}
						Catalogue::commit();
					}
					catch (\Throwable $error)
					{
						Catalogue::rollback();
						throw $error;
					}
					break;

				default:
					throw new \InvalidArgumentException('지원하지 않는 작업입니다.');
			}
			return new \BaseObject();
		}
		catch (\InvalidArgumentException $error)
		{
			return new \BaseObject(-1, $error->getMessage());
		}
		catch (\Throwable $error)
		{
			return new \BaseObject(-1, $error instanceof \RuntimeException && !$error instanceof \PDOException
				? $error->getMessage() : '작업 중 오류가 발생했습니다. 설정과 서버 상태를 확인하세요.');
		}
	}

	/** Read one bounded scalar request value. */
	private static function _input(string $name, int $length): string
	{
		$value = \Context::get($name);
		return is_scalar($value) ? mb_substr(trim((string) $value), 0, $length) : '';
	}
}

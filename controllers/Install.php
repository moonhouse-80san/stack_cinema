<?php
namespace Rhymix\Modules\Stack_cinema\Controllers;

use Rhymix\Framework\DB;

/** Install the module's own tables. */
class Install extends Base
{
	private const TABLES = ['stack_cinema_channels', 'stack_cinema_videos', 'stack_cinema_hidden', 'stack_cinema_manual', 'stack_cinema_ratio', 'stack_cinema_collection', 'stack_cinema_playlists', 'stack_cinema_candidates', 'stack_cinema_kind', 'stack_cinema_unregistered', 'stack_cinema_categories', 'stack_cinema_video_category', 'stack_cinema_channel_category', 'stack_cinema_playlist_category', 'stack_cinema_permissions', 'stack_cinema_owners', 'stack_cinema_source_cancel', 'stack_cinema_aliases', 'stack_cinema_limits', 'stack_cinema_usage', 'stack_cinema_intervals'];

	/** Check the module schema. */
	public function checkUpdate(bool $includeRatio = true): bool
	{
		foreach (self::TABLES as $table)
		{
			if (($includeRatio || in_array($table, ['stack_cinema_channels', 'stack_cinema_videos', 'stack_cinema_hidden', 'stack_cinema_manual'], true)) && !DB::getInstance()->isTableExists($table))
			{
				return true;
			}
		}
		if ($includeRatio && !\Rhymix\Modules\Stack_cinema\Models\Access::installed()) return true;
		foreach (self::_events() as $event)
		{
			if (!\ModuleModel::getTrigger($event->event_name, 'stack_cinema', $event->class_name, $event->method, $event->position))
			{
				return true;
			}
		}
		return false;
	}

	/** Install the module. */
	public function moduleInstall(): object
	{
		return $this->moduleUpdate();
	}

	/** Detach menu integration while preserving stored settings and catalogue data. */
	public function moduleUninstall(): object
	{
		foreach (self::_events() as $event)
		{
			$result = \ModuleController::getInstance()->deleteTrigger($event->event_name, 'stack_cinema', $event->class_name, $event->method, $event->position);
			if (!$result->toBool())
			{
				return $result;
			}
		}
		return new \BaseObject();
	}

	/** Create any missing module tables. */
	public function moduleUpdate(): object
	{
		$db = DB::getInstance();
		foreach (self::TABLES as $table)
		{
			if (!$db->isTableExists($table))
			{
				$result = $db->createTable(\RX_BASEDIR . "modules/stack_cinema/schemas/$table.xml");
				if (!$result->toBool())
				{
					return $result;
				}
			}
		}
		\Rhymix\Modules\Stack_cinema\Models\Stats::ensure();
		\Rhymix\Modules\Stack_cinema\Models\Categories::migrate();
		\Rhymix\Modules\Stack_cinema\Models\Access::migrate();
		foreach (self::_events() as $event)
		{
			$result = \ModuleController::getInstance()->insertTrigger($event->event_name, 'stack_cinema', $event->class_name, $event->method, $event->position);
			if (!$result->toBool())
			{
				return $result;
			}
		}
		return new \BaseObject();
	}

	/** Read the events declared for this module. */
	private static function _events(): array
	{
		return \ModuleModel::getModuleActionXml('stack_cinema')->event_handlers ?? [];
	}
}

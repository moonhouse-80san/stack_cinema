<?php
namespace Rhymix\Modules\Stack_cinema\Models;

/** Site-wide settings stored through Rhymix. */
class Config
{
	/** Load the latest settings. */
	public static function get(): object
	{
		// Never expose the core's cached settings object to caller mutation.
		return clone (\ModuleModel::getInstance()->getModuleConfig('stack_cinema') ?: new \stdClass());
	}

	/** Normalize gallery settings for both the admin form and the public view. */
	public static function display(?object $values = null): object
	{
		$stored = $values === null;
		$values ??= \ModuleModel::getModuleConfig('stack_cinema:display') ?: new \stdClass();
		if ($stored && Access::installed())
		{
			$values = clone $values;
			$values->aliases = array_replace(is_array($values->aliases ?? null) ? $values->aliases : [], Gallery::query('SELECT channel_id,alias FROM stack_cinema_aliases')->fetchAll(\PDO::FETCH_KEY_PAIR));
		}
		$width = (int) ($values->width ?? 0);
		$color = (string) ($values->text_color ?? '');
		$file = (string) ($values->frame_file ?? '');
		$custom = preg_match('/^frame-[0-9a-f]{12}\.png$/D', $file) === 1;
		return (object) [
			'categories' => (bool) ($values->categories ?? true),
			'cover_ratio' => ($values->cover_ratio ?? '') === 'shorts' ? 'shorts' : 'video',
			'thumb_frame' => (bool) ($values->thumb_frame ?? false),
			'frame_file' => $custom ? $file : '',
			'frame_w' => $custom ? max(1, min(4000, (int) ($values->frame_w ?? 0))) : 250,
			'frame_h' => $custom ? max(1, min(4000, (int) ($values->frame_h ?? 0))) : 185,
			'frame_left' => $custom ? max(0.0, min(95.0, round((float) ($values->frame_left ?? 0), 2))) : 7.6,
			'frame_top' => $custom ? max(0.0, min(95.0, round((float) ($values->frame_top ?? 0), 2))) : 6.49,
			'frame_width' => $custom ? max(5.0, min(100.0, round((float) ($values->frame_width ?? 0), 2))) : 84.8,
			'frame_height' => $custom ? max(5.0, min(100.0, round((float) ($values->frame_height ?? 0), 2))) : 72.43,
			'frame_over' => $custom && !empty($values->frame_over),
			'heading' => (string) ($values->heading ?? '영상'),
			'text_color' => preg_match('/^#[0-9a-f]{6}$/iD', $color) ? strtolower($color) : '',
			'width' => $width ? max(120, min(800, $width)) : 0,
			'columns' => max(1, min(8, (int) ($values->columns ?? 5))),
			'mobile_columns' => max(1, min(4, (int) ($values->mobile_columns ?? 2))),
			'page_size' => max(1, min(96, (int) ($values->page_size ?? Gallery::PAGE_SIZE))),
			'title' => (bool) ($values->title ?? true),
			'channel' => (bool) ($values->channel ?? true),
			'name' => (bool) ($values->name ?? false),
			'date' => (bool) ($values->date ?? true),
			'duration' => (bool) ($values->duration ?? true),
			'views' => (bool) ($values->views ?? true),
			'aliases' => is_array($values->aliases ?? null) ? $values->aliases : [],
		];
	}

	/** Store a single channel alias without invalidating core settings caches. */
	public static function saveAlias(string $id, string $alias): void
	{
		if (mb_strlen($alias) > 80) throw new \InvalidArgumentException('표시 이름은 80자 이내로 입력하세요.');
		$previous = Gallery::query('SELECT alias FROM stack_cinema_aliases WHERE channel_id=?', $id)->fetchAll(\PDO::FETCH_COLUMN);
		if ($previous && $previous[0] === $alias) return;
		Gallery::query('INSERT INTO stack_cinema_aliases (channel_id,alias) VALUES (?,?) ON DUPLICATE KEY UPDATE alias=VALUES(alias)', $id, $alias);
	}

	/** Save gallery settings separately from the API key. */
	public static function saveDisplay(object $values): bool
	{
		if (Access::installed())
		{
			foreach (Gallery::query('SELECT channel_id FROM stack_cinema_channels')->fetchAll(\PDO::FETCH_COLUMN) as $id) self::saveAlias($id, (string) ($values->aliases[$id] ?? ''));
		}
		$settings = self::display($values);
		if (self::_canonical($settings) === self::_canonical(self::display()))
		{
			return false;
		}
		$result = \ModuleController::getInstance()->insertModuleConfig('stack_cinema:display', $settings);
		if (!$result->toBool())
		{
			throw new \RuntimeException('웹 보기 설정을 저장하지 못했습니다.');
		}
		return true;
	}

	/** Store a validated settings object. */
	public static function save(object $settings): bool
	{
		if (self::_canonical($settings) === self::_canonical(self::get()))
		{
			return false;
		}
		$result = \ModuleController::getInstance()->insertModuleConfig('stack_cinema', $settings);
		if (!$result->toBool())
		{
			throw new \RuntimeException('설정을 저장하지 못했습니다.');
		}
		return true;
	}

	/** Compare settings by typed values, independently of associative property order. */
	private static function _canonical($value): string
	{
		if (is_object($value))
		{
			$value = get_object_vars($value);
		}
		if (is_array($value))
		{
			ksort($value);
			foreach ($value as $key => $item)
			{
				$value[$key] = self::_canonical($item);
			}
		}
		return serialize($value);
	}

}

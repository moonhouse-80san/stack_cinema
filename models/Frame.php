<?php
namespace Rhymix\Modules\Stack_cinema\Models;

use Rhymix\Framework\Storage;

/** Custom thumbnail frame image kept under files/stack_cinema. */
class Frame
{
	/** Apply the frame fields of the display form to the settings that are about to be saved. */
	public static function apply(object $values, object $stored): void
	{
		$data = \Context::get('frame_data');
		$data = is_string($data) ? $data : '';
		$values->frame_file = $stored->frame_file;
		$values->frame_w = $stored->frame_w;
		$values->frame_h = $stored->frame_h;
		$active = $data !== '' || ($stored->frame_file !== '' && \Context::get('frame_reset') !== '1');
		if ($data !== '' || \Context::get('frame_reset') === '1')
		{
			$values->frame_file = '';
			$values->frame_w = $values->frame_h = 0;
		}
		if ($active)
		{
			foreach (['left', 'top', 'width', 'height'] as $name)
			{
				$raw = \Context::get('frame_' . $name);
				if (!is_scalar($raw) || !is_numeric($raw))
				{
					throw new \InvalidArgumentException('프레임 화면 영역을 숫자로 입력하세요.');
				}
				$values->{'frame_' . $name} = (float) $raw;
			}
			if ($values->frame_left < 0 || $values->frame_top < 0 || $values->frame_width < 5 || $values->frame_height < 5
				|| $values->frame_left + $values->frame_width > 100.01 || $values->frame_top + $values->frame_height > 100.01)
			{
				throw new \InvalidArgumentException('프레임 화면 영역이 이미지 범위를 벗어났습니다.');
			}
			$values->frame_over = \Context::get('frame_over') === '1';
		}
		if ($data !== '')
		{
			if (!function_exists('imagecreatefromstring'))
			{
				throw new \RuntimeException('서버에 GD 확장이 없어 프레임 이미지를 처리할 수 없습니다.');
			}
			$offset = strpos($data, ';base64,');
			if ($offset === false || !in_array(substr($data, 0, $offset), ['data:image/png', 'data:image/webp'], true))
			{
				throw new \InvalidArgumentException('PNG 또는 WebP 이미지만 사용할 수 있습니다.');
			}
			$binary = base64_decode(substr($data, $offset + 8), true);
			$info = $binary === false || strlen($binary) > 1572864 ? false : @getimagesizefromstring($binary);
			if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || min($info[0], $info[1]) < 64 || max($info[0], $info[1]) > 2000)
			{
				throw new \InvalidArgumentException('프레임 이미지는 PNG 또는 WebP, 1.5MB 이하, 가로 세로 64~2000px여야 합니다.');
			}
			$image = imagecreatefromstring($binary);
			if (!$image)
			{
				throw new \InvalidArgumentException('이미지를 읽지 못했습니다.');
			}
			// Re-encode so that nothing but pixels is ever stored.
			if (!imageistruecolor($image))
			{
				imagepalettetotruecolor($image);
			}
			imagealphablending($image, false);
			imagesavealpha($image, true);
			ob_start();
			imagepng($image, null, 9);
			$png = (string) ob_get_clean();
			imagedestroy($image);
			$values->frame_file = 'frame-' . substr(sha1($png), 0, 12) . '.png';
			if (!Storage::write(\RX_BASEDIR . 'files/stack_cinema/' . $values->frame_file, $png, 'wb'))
			{
				throw new \RuntimeException('프레임 이미지를 저장하지 못했습니다.');
			}
			$values->frame_w = $info[0];
			$values->frame_h = $info[1];
		}
		if ($stored->frame_file !== '' && $stored->frame_file !== $values->frame_file)
		{
			Storage::delete(\RX_BASEDIR . 'files/stack_cinema/' . $stored->frame_file);
		}
	}
}

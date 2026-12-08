<?php
namespace Rhymix\Modules\Stack_cinema\Models;

use Rhymix\Framework\HTTP;

/** Read public uploads through the YouTube Data API. */
class YouTube
{
	/** Extract a channel ID or handle from user input. */
	public static function channelLookup(string $input): array
	{
		$input = trim($input);
		if (preg_match('~^https?://(?:www\.|m\.)?youtube\.com/(?:channel/)?([^/?#]+)(?:[/?#].*)?$~iD', $input, $match))
		{
			$input = rawurldecode($match[1]);
		}
		if (preg_match('/^UC[A-Za-z0-9_-]{22}$/D', $input))
		{
			return ['id' => $input];
		}
		if (preg_match('/^@[\p{L}\p{M}\p{N}_.·-]{1,60}$/uD', $input))
		{
			return ['forHandle' => $input];
		}
		throw new \InvalidArgumentException('YouTube 채널 URL, @핸들 또는 채널 ID를 입력하세요.');
	}

	/** Request a fixed API resource without putting the API key in its URL. */
	public static function request(string $key, string $resource, array $params, ?int $budgetMember = null): array
	{
		if ($key === '')
		{
			throw new \RuntimeException('YouTube Data API 키를 먼저 저장하세요.');
		}
		Limits::consume($budgetMember ?? (Access::admin() ? 0 : Access::member()));
		$response = HTTP::get('https://www.googleapis.com/youtube/v3/' . $resource, $params,
			['X-Goog-Api-Key' => $key], [], ['timeout' => 5, 'allow_redirects' => false]);
		$body = json_decode((string) $response->getBody(), true);
		if ($response->getStatusCode() !== 200 || !is_array($body) || !is_array($body['items'] ?? null))
		{
			$reason = $body['error']['errors'][0]['reason'] ?? '';
			$details = $body['error']['details'] ?? [];
			foreach (is_array($details) ? $details : [] as $detail)
			{
				if (is_array($detail) && !empty($detail['reason']))
				{
					$reason = $detail['reason'];
					break;
				}
			}
			$explanation = [
				'ACCESS_DENIED' => 'Google이 서비스 접근을 거부했습니다. 서버용 API 키의 IP 제한과 API 사용 권한을 확인하세요.',
				'quotaExceeded' => 'YouTube API 할당량이 소진되었습니다.',
				'dailyLimitExceeded' => 'YouTube API 일일 한도에 도달했습니다.',
				'rateLimitExceeded' => '요청 속도 제한에 도달했습니다.',
				'API_KEY_INVALID' => '등록된 API 키가 유효하지 않습니다.',
				'API_KEY_EXPIRED' => '등록된 API 키가 만료되었습니다.',
				'API_KEY_SERVICE_BLOCKED' => 'API 키의 허용 API에서 YouTube Data API v3를 확인하세요.',
				'API_KEY_HTTP_REFERRER_BLOCKED' => 'API 키의 웹사이트 제한이 서버 요청을 차단했습니다.',
				'API_KEY_IP_ADDRESS_BLOCKED' => 'API 키의 IP 제한이 서버 요청을 차단했습니다.',
				'SERVICE_DISABLED' => 'Google Cloud 프로젝트에서 YouTube Data API v3가 비활성화되었습니다.',
				'accessNotConfigured' => 'Google Cloud 프로젝트의 API 활성화 상태를 확인하세요.',
			][$reason] ?? '';
			if ($explanation !== '')
			{
				throw new \RuntimeException('YouTube API 요청 실패 (HTTP ' . (int) $response->getStatusCode() . '). ' . $explanation);
			}
			$code = is_string($reason) && preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/D', $reason) ? ' [' . $reason . ']' : '';
			throw new \RuntimeException('YouTube API 요청 실패 (HTTP ' . (int) $response->getStatusCode() . ')' . $code . '. API 키, 할당량 또는 연결을 확인하세요.');
		}
		return $body;
	}

	/** Normalize public video metadata for the local gallery. */
	public static function video(array $item, string $channel): ?array
	{
		$id = $item['id'] ?? '';
		$snippet = $item['snippet'] ?? [];
		$status = $item['status'] ?? [];
		if (!preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) || ($snippet['channelId'] ?? '') !== $channel
			|| ($status['privacyStatus'] ?? '') !== 'public')
		{
			return null;
		}
		$thumbnail = '';
		foreach (['maxres', 'standard', 'high', 'medium', 'default'] as $size)
		{
			$url = $snippet['thumbnails'][$size]['url'] ?? '';
			if (preg_match('~^https://(?:i\.ytimg\.com|img\.youtube\.com)/[^\s]+$~D', $url) && strlen($url) <= 512)
			{
				$thumbnail = $url;
				break;
			}
		}
		$duration = 0;
		if (preg_match('/^P(?:(\d+)D)?T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/D', $item['contentDetails']['duration'] ?? '', $parts))
		{
			$duration = (int) ($parts[1] ?? 0) * 86400 + (int) ($parts[2] ?? 0) * 3600
				+ (int) ($parts[3] ?? 0) * 60 + (int) ($parts[4] ?? 0);
		}
		return [$id, $channel, mb_substr($snippet['title'] ?? '', 0, 255), $thumbnail,
			strtotime($snippet['publishedAt'] ?? '') ?: 0, $duration, (int) !empty($status['embeddable'])];
	}
}

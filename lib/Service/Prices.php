<?php

declare(strict_types=1);

namespace OCA\SoftwareCost\Service;

use OCA\SoftwareCost\AppInfo\Application;
use OCP\AppFramework\Services\IAppConfig;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\Http\Client\IClientService;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;

/**
 * Everything that leaves this server goes through here: the list of tools, once a week,
 * and the price of one tool for one number of people. Neither says who asks or what was typed.
 */
class Prices {
	private const WEEK = 7 * 24 * 3600;
	private const HOUR = 3600;
	private ICache $cache;

	public function __construct(
		private IClientService $clients,
		private IAppConfig $config,
		private ITimeFactory $time,
		private LoggerInterface $logger,
		ICacheFactory $caches,
	) {
		$this->cache = $caches->createDistributed(Application::APP_ID);
	}

	/** @return string[] the short names, such as acuity-scheduling */
	public function tools(): array {
		$kept = array_filter(explode(' ', $this->config->getAppValueString('tools', '', lazy: true)));
		if ($this->time->getTime() < $this->config->getAppValueInt('ask_again', 0, lazy: true)) {
			return $kept;
		}
		preg_match_all('#<loc>' . preg_quote(Application::SITE, '#') . '/tools/([a-z0-9-]+)</loc>#', $this->get('/sitemap.xml') ?? '', $found);
		$new = array_values(array_unique($found[1]));
		if ($new) {
			$this->config->setAppValueString('tools', implode(' ', $new), lazy: true);
		}
		// No answer: keep the old list, and don't ask again with every letter that somebody types.
		$this->config->setAppValueInt('ask_again', $this->time->getTime() + ($new ? self::WEEK : self::HOUR), lazy: true);

		return $new ?: $kept;
	}

	/** @return array<string, mixed>|null */
	public function cost(string $tool, int $people): ?array {
		$key = $tool . '/' . $people;
		$kept = $this->cache->get($key);
		if (is_array($kept)) {
			return $kept;
		}
		$answer = json_decode($this->get('/api/cost', ['tool' => $tool, 'people' => $people]) ?? '', true);
		if (!is_array($answer) || !is_string($answer['name'] ?? null) || !is_string($answer['costs']['says'] ?? null)) {
			return null;
		}
		$this->cache->set($key, $answer, 24 * self::HOUR);

		return $answer;
	}

	private function get(string $path, array $query = []): ?string {
		try {
			$answer = $this->clients->newClient()->get(Application::SITE . $path, [
				'query' => $query,
				'timeout' => 8,
				'headers' => ['User-Agent' => 'nextcloud-softwarecost/1.0.0'],
			]);

			return (string)$answer->getBody();
		} catch (\Throwable $e) {
			$this->logger->info('No answer from ' . Application::SITE . $path . ': ' . $e->getMessage(), ['app' => Application::APP_ID]);

			return null;
		}
	}
}

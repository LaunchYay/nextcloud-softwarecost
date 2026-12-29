<?php

declare(strict_types=1);

namespace OCA\SoftwareCost\Search;

use OCA\SoftwareCost\AppInfo\Application;
use OCA\SoftwareCost\Service\Prices;
use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\Search\IProvider;
use OCP\Search\ISearchQuery;
use OCP\Search\SearchResult;
use OCP\Search\SearchResultEntry;

/** Looks in the list on this server only. */
class ToolSearchProvider implements IProvider {
	public const ID = 'softwarecost-tools';

	public function __construct(
		private Prices $prices,
		private IL10N $l,
		private IURLGenerator $urls,
	) {
	}

	public function getId(): string {
		return self::ID;
	}

	public function getName(): string {
		return $this->l->t('Software cost');
	}

	public function getOrder(string $route, array $routeParameters): ?int {
		return 95;
	}

	public function search(IUser $user, ISearchQuery $query): SearchResult {
		$words = trim($query->getTerm());
		$people = null;
		if (preg_match('/^(.+?)[\s,]+([1-9]\d{0,4})(?:\s+\p{L}+)?$/u', $words, $m)) {
			[, $words, $people] = $m;
		}
		$name = trim((string)preg_replace('/[^a-z0-9]+/', '-', mb_strtolower($words)), '-');
		if (strlen($name) < 2) {
			return SearchResult::complete($this->getName(), []);
		}

		$first = $then = [];
		foreach ($this->prices->tools() as $tool) {
			if (str_starts_with($tool, $name)) {
				$first[] = $tool;
			} elseif (str_contains('-' . $tool, '-' . $name)) {
				$then[] = $tool;
			}
		}
		usort($first, fn (string $a, string $b): int => strlen($a) <=> strlen($b));
		$tools = array_slice([...$first, ...$then], 0, max(1, min(10, $query->getLimit())));
		$numbers = $people !== null ? [(int)$people] : (count($tools) > 2 ? [10] : [5, 10, 25]);

		$entries = [];
		foreach ($tools as $tool) {
			foreach ($numbers as $number) {
				$entries[] = new SearchResultEntry(
					'',
					$this->readable($tool),
					$this->l->n('What it costs for %n person', 'What it costs for %n people', $number),
					Application::SITE . '/tools/' . $tool . '?people=' . $number,
					$this->urls->getAbsoluteURL($this->urls->imagePath(Application::APP_ID, 'app-dark.svg')),
				);
			}
		}

		return SearchResult::complete($this->getName(), $entries);
	}

	/** The list holds short names only; the card shows the name as its maker writes it. */
	private function readable(string $tool): string {
		return implode(' ', array_map(
			fn (string $word): string => in_array($word, ['crm', 'ai', 'hr', 'io'], true) ? strtoupper($word) : ucfirst($word),
			explode('-', $tool),
		));
	}
}

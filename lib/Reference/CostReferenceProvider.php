<?php

declare(strict_types=1);

namespace OCA\SoftwareCost\Reference;

use OCA\SoftwareCost\AppInfo\Application;
use OCA\SoftwareCost\Search\ToolSearchProvider;
use OCA\SoftwareCost\Service\Prices;
use OCP\Collaboration\Reference\ADiscoverableReferenceProvider;
use OCP\Collaboration\Reference\IReference;
use OCP\Collaboration\Reference\ISearchableReferenceProvider;
use OCP\Collaboration\Reference\Reference;
use OCP\IDateTimeFormatter;
use OCP\IL10N;
use OCP\IURLGenerator;

/** Turns the address of a tool's page into a card with its price for so many people. */
class CostReferenceProvider extends ADiscoverableReferenceProvider implements ISearchableReferenceProvider {
	public function __construct(
		private Prices $prices,
		private IL10N $l,
		private IURLGenerator $urls,
		private IDateTimeFormatter $dates,
	) {
	}

	public function getId(): string {
		return Application::APP_ID;
	}

	public function getTitle(): string {
		return $this->l->t('Software cost');
	}

	public function getOrder(): int {
		return 40;
	}

	public function getIconUrl(): string {
		return $this->urls->getAbsoluteURL($this->urls->imagePath(Application::APP_ID, 'app-dark.svg'));
	}

	public function getSupportedSearchProviderIds(): array {
		return [ToolSearchProvider::ID];
	}

	public function matchReference(string $referenceText): bool {
		return $this->read($referenceText) !== null;
	}

	public function resolveReference(string $referenceText): ?IReference {
		$asked = $this->read($referenceText);
		$answer = $asked ? $this->prices->cost(...$asked) : null;
		if ($answer === null) {
			return null; // Nextcloud then shows the link as any other.
		}
		$costs = $answer['costs'];
		$for = $this->l->n('%n person', '%n people', $asked[1]);
		$parts = [is_string($costs['plan'] ?? null) ? $for . ', ' . $costs['plan'] : $for];
		foreach (is_array($costs['seen_at'] ?? null) ? $costs['seen_at'] : [] as $seen) {
			$host = is_string($seen['page'] ?? null) ? parse_url($seen['page'], PHP_URL_HOST) : null;
			$day = is_string($seen['seen'] ?? null) ? strtotime($seen['seen']) : false;
			if ($host && $day) {
				$parts[] = $this->l->t('price from %1$s, seen %2$s', [$host, $this->dates->formatDate($day, 'medium')]);
				break;
			}
		}

		$card = new Reference($referenceText);
		$card->setTitle($answer['name'] . ': ' . $costs['says']);
		$card->setDescription(implode(' · ', $parts));
		$card->setImageUrl($this->getIconUrl());
		$card->setUrl($referenceText);

		return $card;
	}

	public function getCachePrefix(string $referenceId): string {
		$asked = $this->read($referenceId);

		return $asked ? implode('/', $asked) : $referenceId;
	}

	public function getCacheKey(string $referenceId): ?string {
		return $this->l->getLanguageCode();
	}

	/** @return array{0: string, 1: int}|null the tool and the number of people */
	private function read(string $text): ?array {
		if (!preg_match('#^' . preg_quote(Application::SITE, '#') . '/tools/([a-z0-9-]+)(?:\?people=([1-9]\d{0,4}))?$#', $text, $m)) {
			return null;
		}

		return [$m[1], (int)($m[2] ?? 1)];
	}
}

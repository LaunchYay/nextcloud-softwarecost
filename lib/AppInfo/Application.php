<?php

declare(strict_types=1);

namespace OCA\SoftwareCost\AppInfo;

use OCA\SoftwareCost\Reference\CostReferenceProvider;
use OCA\SoftwareCost\Search\ToolSearchProvider;
use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'softwarecost';
	public const SITE = 'https://skiptherest.com';

	public function __construct() {
		parent::__construct(self::APP_ID);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerSearchProvider(ToolSearchProvider::class);
		$context->registerReferenceProvider(CostReferenceProvider::class);
	}

	public function boot(IBootContext $context): void {
	}
}

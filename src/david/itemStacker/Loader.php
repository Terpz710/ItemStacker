<?php

declare(strict_types=1);

namespace david\itemStacker;

use DaPigGuy\libPiggyUpdateChecker\libPiggyUpdateChecker;
use pocketmine\plugin\PluginBase;
use function is_bool;
use function is_int;
use function is_numeric;
use function is_string;
use function trim;

class Loader extends PluginBase {
	private float $stackRadius;
	private int $maxGlobalStackSize;
	private string $tagFormat;
	private bool $displaySingleStackTag;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->validateConfig($this->getConfig()->getAll());

		$this->getServer()->getPluginManager()->registerEvents(new EventListener($this), $this);

		libPiggyUpdateChecker::init($this);
	}

	/**
	 * Performs strict validation and sets class properties.
	 *
	 * @param array<string, mixed> $config
	 */
	private function validateConfig(array $config) : void {
		$logger = $this->getLogger();

		$radius = $config['stacking_radius'] ?? 5.0;
		if (!is_numeric($radius) || (float) $radius <= 0.0) {
			$radius = 5.0;
			$logger->warning("Invalid 'stacking_radius' in config.yml. Must be a positive number. Using default: 5.0");
		}

		$this->stackRadius = (float) $radius;

		$maxSize = $config['max_global_stack_size'] ?? 1024;
		if (!is_int($maxSize) || $maxSize < 0) {
			$maxSize = 1024;
			$logger->warning("Invalid 'max_global_stack_size' in config.yml. Must be a non-negative integer. Using default: 1024");
		}

		$this->maxGlobalStackSize = $maxSize;

		$format = $config['tag_format'] ?? '§r§7{ITEM_NAME} §r§7x§b{COUNT}';
		if (!is_string($format) || trim($format) === '') {
			$format = '§r§7{ITEM_NAME} §r§7x§b{COUNT}';
			$logger->warning("Invalid 'tag_format' in config.yml. Must be a non-empty string. Using default format.");
		}

		$this->tagFormat = $format;

		$displaySingle = $config['display_single_stack_tag'] ?? false;
		if (!is_bool($displaySingle)) {
			$displaySingle = false;
			$logger->warning("Invalid 'display_single_stack_tag' in config.yml. Must be a boolean (true/false). Using default: false");
		}

		$this->displaySingleStackTag = $displaySingle;
	}

	public function getStackRadius() : float {
		return $this->stackRadius;
	}

	public function getMaxGlobalStackSize() : int {
		return $this->maxGlobalStackSize;
	}

	public function getTagFormat() : string {
		return $this->tagFormat;
	}

	public function displaySingleStackTag() : bool {
		return $this->displaySingleStackTag;
	}
}

<?php

declare(strict_types=1);

namespace david\itemStacker;

use pocketmine\entity\Entity;
use pocketmine\entity\object\ItemEntity;
use pocketmine\event\entity\EntitySpawnEvent;
use pocketmine\event\Listener;
use pocketmine\math\AxisAlignedBB;
use function count;
use function str_replace;

class EventListener implements Listener {
	private Loader $plugin;

	public function __construct(Loader $plugin) {
		$this->plugin = $plugin;
	}

	public function onEntitySpawn(EntitySpawnEvent $event) : void {
		$entity = $event->getEntity();

		if (!$entity instanceof ItemEntity) {
			return;
		}

		$originalItem = $entity->getItem();

		$world = $entity->getWorld();
		$position = $entity->getPosition();

		$stackRadius = $this->plugin->getStackRadius();
		$maxGlobalStackSize = $this->plugin->getMaxGlobalStackSize();
		$displaySingleStackTag = $this->plugin->displaySingleStackTag();

		$halfRadius = $stackRadius / 2;

		$aabb = new AxisAlignedBB(
			$position->x - $halfRadius,
			$position->y - $halfRadius,
			$position->z - $halfRadius,
			$position->x + $halfRadius,
			$position->y + $halfRadius,
			$position->z + $halfRadius
		);

		/** @var array<Entity> $entities */
		$entities = $world->getNearbyEntities($aabb, $entity);

		if (count($entities) === 0) {
			$finalCount = $originalItem->getCount();
			if ($finalCount > 0 && $displaySingleStackTag) {
				$this->updateNameTag($entity, $originalItem->getName(), $finalCount);
			}

			return;
		}

		$tempStack = clone $originalItem;
		$itemsToSpawn = [];
		$entitiesToDespawn = [];

		$maxItemStack = $maxGlobalStackSize > 0 ? $maxGlobalStackSize : $originalItem->getMaxStackSize();

		foreach ($entities as $nearbyEntity) {
			if ($nearbyEntity instanceof ItemEntity) {
				$nearbyItem = $nearbyEntity->getItem();

				if ($nearbyItem->equals($originalItem)) {
					$nearbyCount = $nearbyItem->getCount();
					$entitiesToDespawn[] = $nearbyEntity;

					$currentCount = $tempStack->getCount();

					if ($currentCount + $nearbyCount > $maxItemStack) {
						$canAdd = $maxItemStack - $currentCount;
						$remainder = $nearbyCount - $canAdd;

						$tempStack->setCount($maxItemStack);

						$spillItem = clone $originalItem;
						$spillItem->setCount($remainder);
						$itemsToSpawn[] = $spillItem;

						break;
					}

					$tempStack->setCount($currentCount + $nearbyCount);
				}
			}
		}

		foreach ($entitiesToDespawn as $nearbyEntity) {
			$nearbyEntity->flagForDespawn();
		}

		$entity->setStackSize($tempStack->getCount());

		$entity->setDespawnDelay(ItemEntity::DEFAULT_DESPAWN_DELAY);

		$finalCount = $tempStack->getCount();

		if ($finalCount > 1 || $displaySingleStackTag) {
			$this->updateNameTag($entity, $tempStack->getName(), $finalCount);
		} else {
			$entity->setNameTag('');
		}

		foreach ($itemsToSpawn as $spillItem) {
			$world->dropItem($position, $spillItem);
		}
	}

	private function updateNameTag(ItemEntity $entity, string $itemName, int $count) : void {
		$tagFormat = $this->plugin->getTagFormat();

		$tag = str_replace(
			['{COUNT}', '{ITEM_NAME}'],
			[(string) $count, $itemName],
			$tagFormat
		);

		$entity->setNameTag($tag);
		$entity->setNameTagAlwaysVisible(true);
	}
}

<?php

declare(strict_types=1);

namespace david\itemStacker;

use pocketmine\entity\object\ItemEntity;
use pocketmine\event\entity\EntitySpawnEvent;
use pocketmine\event\Listener;
use pocketmine\item\Item;
use pocketmine\math\AxisAlignedBoundingBox;
use function count;

class EventListener implements Listener {
	private const STACK_RADIUS = 5.0;

	public function onEntitySpawn(EntitySpawnEvent $event) : void {
		$entity = $event->getEntity();

		if (!$entity instanceof ItemEntity) {
			return;
		}

		$originalItem = $entity->getItem();
		$totalItemCount = $originalItem->getCount();

		$world = $entity->getWorld();

		$position = $entity->getPosition();
		$halfRadius = self::STACK_RADIUS / 2;

		$aabb = new AxisAlignedBoundingBox(
			$position->x - $halfRadius,
			$position->y - $halfRadius,
			$position->z - $halfRadius,
			$position->x + $halfRadius,
			$position->y + $halfRadius,
			$position->z + $halfRadius
		);

		$entities = $world->getNearbyEntities($aabb);

		if (count($entities) === 0) {
			return;
		}

		$tempStack = clone $originalItem;

		foreach ($entities as $nearbyEntity) {
			if ($nearbyEntity instanceof ItemEntity && $entity !== $nearbyEntity) {
				$nearbyItem = $nearbyEntity->getItem();

				if ($nearbyItem->equals($originalItem)) {
					$tempStack->setCount($tempStack->getCount() + $nearbyItem->getCount());

					$nearbyEntity->flagForDespawn();
				}
			}
		}

		$finalCount = $tempStack->getCount();

		if ($finalCount > 1) {
			// Only update the entity's item if stacking actually increased the count
			if ($finalCount > $totalItemCount) {
				$entity->setItem($tempStack);
			}

			$itemName = $tempStack->getName();
			$tag = '§7' . $itemName . ' §7x§b' . $finalCount;

			$entity->setNameTag($tag);
			$entity->setNameTagAlwaysVisible(true);
		}
	}
}

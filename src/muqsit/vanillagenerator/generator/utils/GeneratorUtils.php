<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\utils;

use pocketmine\block\Block;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;

final class GeneratorUtils{

	/**
	 * Removes weak blocks like grass, shrub, flower or mushroom directly above the given block, if present.
	 * Does not drop an item.
	 *
	 * @param ChunkManager $world
	 * @param int $x
	 * @param int $y
	 * @param int $z
	 * @return bool whether a block was removed; false if none was present
	 */
	public static function killWeakBlocksAbove(ChunkManager $world, int $x, int $y, int $z) : bool{
		static $flowable = array_fill_keys(array_keys(array_filter(RuntimeBlockStateRegistry::getInstance()->getAllKnownStates(), static fn($b) => $b instanceof Flowable && $b->getStateId() !== Block::EMPTY_STATE_ID)), true);
		$cur = $y + 1;
		$chunk = $world->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE);
		while($cur < World::Y_MAX && isset($flowable[$chunk->getBlockStateId($x & Chunk::COORD_MASK, $cur, $z & Chunk::COORD_MASK)])){
			$chunk->setBlockStateId($x & Chunk::COORD_MASK, $cur, $z & Chunk::COORD_MASK, Block::EMPTY_STATE_ID);
			++$cur;
		}
		return $cur > $y + 1;
	}
}
<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\object;

use pocketmine\block\Flowable;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use function array_fill_keys;
use function array_filter;
use function array_keys;

abstract class TerrainObject{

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
		static $air = VanillaBlocks::AIR()->getStateId();
		static $flowable = array_fill_keys(array_keys(array_filter(RuntimeBlockStateRegistry::getInstance()->getAllKnownStates(), static fn($b) => $b instanceof Flowable && $b->getStateId() !== $air)), true);
		$cur = $y + 1;
		$chunk = $world->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE);
		while($cur < World::Y_MAX && isset($flowable[$chunk->getBlockStateId($x & Chunk::COORD_MASK, $cur, $z & Chunk::COORD_MASK)])){
			$chunk->setBlockStateId($x & Chunk::COORD_MASK, $cur, $z & Chunk::COORD_MASK, $air);
			++$cur;
		}
		return $cur > $y + 1;
	}

	/**
	 * Generates this feature.
	 *
	 * @param ChunkManager $world the world to generate in
	 * @param Random $random the PRNG that will choose the size and a few details of the shape
	 * @param int $source_x the base X coordinate
	 * @param int $source_y the base Y coordinate
	 * @param int $source_z the base Z coordinate
	 * @return bool if successfully generated
	 */
	abstract public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool;
}

<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\utils;

use pocketmine\block\Block;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\format\PalettedBlockArray;
use pocketmine\world\format\SubChunk;
use pocketmine\world\World;
use ReflectionProperty;

final class GeneratorUtils{

	public static function setBiomePalette(Chunk $chunk, PalettedBlockArray $palette, int $min_subchunk_y = Chunk::MIN_SUBCHUNK_INDEX, int $max_subchunk_y = Chunk::MAX_SUBCHUNK_INDEX + 1) : void{
		static $_biomes = new ReflectionProperty(SubChunk::class, "biomes");
		for($y = $min_subchunk_y; $y < $max_subchunk_y; ++$y){
			$_biomes->setValue($chunk->getSubChunk($y), clone $palette);
		}
		$chunk->setTerrainDirtyFlag(Chunk::DIRTY_FLAG_BIOMES, true);
	}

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
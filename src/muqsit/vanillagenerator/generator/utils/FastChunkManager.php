<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\utils;

use pocketmine\block\Block;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

/**
 * Delegates to {@see self::$inner} but significantly boosts {@see ChunkManager::getBlockAt()} speed by avoiding clone
 * on invocation. This comes at the dangerous cost that mutating a block object effectively corrupts state of the entire
 * {@see RuntimeBlockStateRegistry::getInstance()}.
 *
 * If you need to mutate, `clone` the block explicitly:
 *
 * <code>
 *     $world = new FastChunkManager($inner);
 *     $block = clone $world->getBlockAt(0, 0, 0);
 *     if($block instanceof RedstoneLamp){
 *         $block->setLit(true); // safe because block was cloned
 *     }
 * </code>
 */
final class FastChunkManager implements ChunkManager{

	public function __construct(
		readonly public ChunkManager $inner
	){}

	public function getBlockAt(int $x, int $y, int $z) : Block{
		static $map = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();
		return $map[$this->inner->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE)->getBlockStateId($x & Chunk::COORD_BIT_SIZE, $y, $z & Chunk::COORD_BIT_SIZE)];
	}

	public function setBlockAt(int $x, int $y, int $z, Block $block) : void{ $this->inner->setBlockAt($x, $y, $z, $block); }
	public function getChunk(int $chunkX, int $chunkZ) : ?Chunk{ return $this->inner->getChunk($chunkX, $chunkZ); }
	public function setChunk(int $chunkX, int $chunkZ, Chunk $chunk) : void{ $this->inner->setChunk($chunkX, $chunkZ, $chunk); }
	public function getMinY() : int{ return $this->inner->getMinY(); }
	public function getMaxY() : int{ return $this->inner->getMaxY(); }
	public function isInWorld(int $x, int $y, int $z) : bool{ return $this->inner->isInWorld($x, $y, $z); }
}
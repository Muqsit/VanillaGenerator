<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\object;

use muqsit\vanillagenerator\BufferedRandom;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\Leaves;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use function min;

class TallGrass extends TerrainObject{

	public function __construct(
		private Block $grass_type
	){}

	public function generate(ChunkManager $world, Random $random, int $source_x, int $source_y, int $source_z) : bool{
		$chunk = $world->getChunk($source_x >> Chunk::COORD_BIT_SIZE, $source_z >> Chunk::COORD_BIT_SIZE);
		$chunk_block_x = $source_x & Chunk::COORD_MASK;
		$chunk_block_z = $source_z & Chunk::COORD_MASK;
		$height = $world->getMaxY();
		$source_y = min($source_y, $height - 1);
		$states = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();
		while($source_y > 1
			&& (($state = $chunk?->getBlockStateId($chunk_block_x, $source_y, $chunk_block_z) ?? Block::EMPTY_STATE_ID) === Block::EMPTY_STATE_ID
				|| $states[$state] instanceof Leaves)){
			--$source_y;
		}
		$succeeded = false;
		$grass_state = $this->grass_type->getStateId();
		$random = new BufferedRandom($random, 768);
		for($i = 0; $i < 128; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			if($y >= $height){
				continue;
			}
			$chunk = $world->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE);
			$block_x = $x & Chunk::COORD_MASK;
			$block_z = $z & Chunk::COORD_MASK;
			if($chunk->getBlockStateId($block_x, $y, $block_z) !== Block::EMPTY_STATE_ID){
				continue;
			}
			$block_type_below = $states[$chunk->getBlockStateId($block_x, $y - 1, $block_z)]->getTypeId();
			if($block_type_below === BlockTypeIds::GRASS || $block_type_below === BlockTypeIds::DIRT){
				$chunk->setBlockStateId($block_x, $y, $block_z, $grass_state);
				$succeeded = true;
			}
		}
		$random->sync();
		return $succeeded;
	}
}
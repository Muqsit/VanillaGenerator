<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\object;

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
		for($i = 0; $i < 128; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			$block_type = $world->getBlockAt($x, $y, $z)->getTypeId();
			$block_type_below = $world->getBlockAt($x, $y - 1, $z)->getTypeId();
			if($y < $height && $block_type === BlockTypeIds::AIR && ($block_type_below === BlockTypeIds::GRASS || $block_type_below === BlockTypeIds::DIRT)){
				$world->setBlockAt($x, $y, $z, $this->grass_type);
				$succeeded = true;
			}
		}
		return $succeeded;
	}
}
<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\Decorator;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\Leaves;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use function in_array;
use function min;

class DeadBushDecorator extends Decorator{

	private const SOIL_TYPES = [BlockTypeIds::SAND, BlockTypeIds::RED_SAND, BlockTypeIds::DIRT, BlockTypeIds::HARDENED_CLAY, BlockTypeIds::STAINED_CLAY];

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
		$chunk_block_x = $source_x & Chunk::COORD_MASK;
		$chunk_block_z = $source_z & Chunk::COORD_MASK;
		$source_y = min($random->nextBoundedInt($chunk->getHighestBlockAt($chunk_block_x, $chunk_block_z) << 1), $world->getMaxY() - 1);
		$states = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();
		while($source_y > 0
			&& (($state = $chunk->getBlockStateId($chunk_block_x, $source_y, $chunk_block_z)) === Block::EMPTY_STATE_ID
				|| $states[$state] instanceof Leaves)){
			--$source_y;
		}

		for($i = 0; $i < 4; ++$i){
			$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
			$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

			if($world->getBlockAt($x, $y, $z)->getTypeId() === BlockTypeIds::AIR){
				$block_below = $world->getBlockAt($x, $y - 1, $z)->getTypeId();
				if(in_array($block_below, self::SOIL_TYPES, true)){
					$world->setBlockAt($x, $y, $z, VanillaBlocks::DEAD_BUSH());
				}
			}
		}
	}
}
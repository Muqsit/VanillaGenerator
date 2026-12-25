<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\populator;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeClimateManager;
use muqsit\vanillagenerator\generator\Populator;
use pocketmine\block\Block;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\Leaves;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\block\utils\SupportType;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class SnowPopulator implements Populator{

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;

		$grass = VanillaBlocks::GRASS()->getStateId();
		$snow_layer = VanillaBlocks::SNOW_LAYER()->getStateId();

		$world_height = $world->getMaxY();
		$states = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();

		for($x = 0; $x < 16; ++$x){
			for($z = 0; $z < 16; ++$z){
				$highest_y = $chunk->getHighestBlockAt($x, $z);
				if($highest_y > 0 && $highest_y < $world_height - 1){
					$y = $highest_y;
					if(BiomeClimateManager::isSnowy($chunk->getBiomeId($x, 0, $z), $source_x + $x, $y, $source_z + $z)){
						$block = $states[$chunk->getBlockStateId($x, $y, $z)];
						switch($block->getTypeId()){
							case BlockTypeIds::SNOW:
							case BlockTypeIds::SNOW_LAYER:
							case BlockTypeIds::ICE:
							case BlockTypeIds::PACKED_ICE:
								break;
							case BlockTypeIds::DIRT:
								$chunk->setBlockStateId($x, $y, $z, $grass);
								// fallthrough
							default:
								if(($block instanceof Leaves || $block->getSupportType(Facing::UP) === SupportType::FULL) && $chunk->getBlockStateId($x, $y + 1, $z) === Block::EMPTY_STATE_ID){
									$chunk->setBlockStateId($x, $y + 1, $z, $snow_layer);
								}
								break;
						}
					}
				}
			}
		}
	}
}
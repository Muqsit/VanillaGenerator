<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\nether\decorator;

use muqsit\vanillagenerator\BufferedRandom;
use muqsit\vanillagenerator\generator\Decorator;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class FireDecorator extends Decorator{

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$amount = 1 + $random->nextBoundedInt(1 + $random->nextBoundedInt(10));

		$height = $world->getMaxY();
		$fire_state = VanillaBlocks::FIRE()->getStateId();
		$netherrack = VanillaBlocks::NETHERRACK()->getStateId();
		$source_y_margin = 8 * ($height >> 7);

		$random = new BufferedRandom($random, $amount * 387);
		for($j = 0; $j < $amount; ++$j){
			$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $random->nextBoundedInt(16);
			$source_y = 4 + $random->nextBoundedInt($source_y_margin);

			for($i = 0; $i < 64; ++$i){
				$x = $source_x + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$z = $source_z + $random->nextBoundedInt(8) - $random->nextBoundedInt(8);
				$y = $source_y + $random->nextBoundedInt(4) - $random->nextBoundedInt(4);

				if($y >= $height){
					continue;
				}
				$target_chunk = $world->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE);
				$block_x = $x & Chunk::COORD_MASK;
				$block_z = $z & Chunk::COORD_MASK;
				if(
					$target_chunk->getBlockStateId($block_x, $y, $block_z) === Block::EMPTY_STATE_ID &&
					$target_chunk->getBlockStateId($block_x, $y - 1, $block_z) === $netherrack
				){
					$target_chunk->setBlockStateId($block_x, $y, $block_z, $fire_state);
				}
			}
		}
		$random->sync();
	}
}
<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\nether\decorator;

use muqsit\vanillagenerator\BufferedRandom;
use muqsit\vanillagenerator\generator\Decorator;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class GlowstoneDecorator extends Decorator{

	private const SIDES = [Facing::EAST, Facing::WEST, Facing::DOWN, Facing::UP, Facing::SOUTH, Facing::NORTH];

	public function __construct(
		private bool $variable_amount = false
	){}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$amount = $this->variable_amount ? 1 + $random->nextBoundedInt(1 + $random->nextBoundedInt(10)) : 10;

		$height = $world->getMaxY();
		$source_y_margin = 8 * ($height >> 7);
		$glowstone = VanillaBlocks::GLOWSTONE()->getStateId();
		$netherrack = VanillaBlocks::NETHERRACK()->getStateId();

		for($i = 0; $i < $amount; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$source_y = 4 + $random->nextBoundedInt($height - $source_y_margin);

			if(
				$chunk->getBlockStateId($x, $source_y, $z) !== Block::EMPTY_STATE_ID ||
				$chunk->getBlockStateId($x, $source_y + 1, $z) !== $netherrack
			){
				continue;
			}

			$chunk->setBlockStateId($x, $source_y, $z, $glowstone);
			$source_x = ($chunk_x << Chunk::COORD_BIT_SIZE) + $x;
			$source_z = ($chunk_z << Chunk::COORD_BIT_SIZE) + $z;

			$buffered_random = new BufferedRandom($random, 7_500);
			for($j = 0; $j < 1500; ++$j){
				$x = $source_x + $buffered_random->nextBoundedInt(8) - $buffered_random->nextBoundedInt(8);
				$z = $source_z + $buffered_random->nextBoundedInt(8) - $buffered_random->nextBoundedInt(8);
				$y = $source_y - $buffered_random->nextBoundedInt(12);
				$target_chunk = $world->getChunk($x >> Chunk::COORD_BIT_SIZE, $z >> Chunk::COORD_BIT_SIZE);
				$block_x = $x & Chunk::COORD_MASK;
				$block_z = $z & Chunk::COORD_MASK;
				if($target_chunk->getBlockStateId($block_x, $y, $block_z) !== Block::EMPTY_STATE_ID){
					continue;
				}

				$glowstone_block_count = 0;
				$vector = new Vector3($x, $y, $z);
				foreach(self::SIDES as $face){
					$pos = $vector->getSide($face);
					$adjacent_x = (int) $pos->x;
					$adjacent_z = (int) $pos->z;
					$adjacent_chunk = $world->getChunk($adjacent_x >> Chunk::COORD_BIT_SIZE, $adjacent_z >> Chunk::COORD_BIT_SIZE);
					if($adjacent_chunk->getBlockStateId($adjacent_x & Chunk::COORD_MASK, (int) $pos->y, $adjacent_z & Chunk::COORD_MASK) === $glowstone){
						if(++$glowstone_block_count > 1){
							break;
						}
					}
				}

				if($glowstone_block_count === 1){
					$target_chunk->setBlockStateId($block_x, $y, $block_z, $glowstone);
				}
			}
			$buffered_random->sync();
		}
	}
}
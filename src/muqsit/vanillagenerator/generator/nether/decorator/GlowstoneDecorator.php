<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\nether\decorator;

use muqsit\vanillagenerator\BufferedRandom;
use muqsit\vanillagenerator\generator\Decorator;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Facing;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class GlowstoneDecorator extends Decorator{

	private const SIDES = [Facing::OFFSET[Facing::EAST], Facing::OFFSET[Facing::WEST], Facing::OFFSET[Facing::DOWN], Facing::OFFSET[Facing::UP], Facing::OFFSET[Facing::SOUTH], Facing::OFFSET[Facing::NORTH]];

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
				foreach(self::SIDES as [$dx, $dy, $dz]){
					$adjacent_x = $block_x + $dx;
					$adjacent_z = $block_z + $dz;
					$adjacent_chunk = $target_chunk;
					if(($adjacent_x & Chunk::COORD_MASK) !== $adjacent_x || ($adjacent_z & Chunk::COORD_MASK) !== $adjacent_z){
						$adjacent_chunk = $world->getChunk(($x + $dx) >> Chunk::COORD_BIT_SIZE, ($z + $dz) >> Chunk::COORD_BIT_SIZE);
					}
					if($adjacent_chunk->getBlockStateId($adjacent_x & Chunk::COORD_MASK, $y + $dy, $adjacent_z & Chunk::COORD_MASK) === $glowstone){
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
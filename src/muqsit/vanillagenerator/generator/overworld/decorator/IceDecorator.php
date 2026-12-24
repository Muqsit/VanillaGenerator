<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\Decorator;
use muqsit\vanillagenerator\generator\object\BlockPatch;
use muqsit\vanillagenerator\generator\object\IceSpike;
use pocketmine\block\Block;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class IceDecorator extends Decorator{

	/** @var int[] */
	private static array $OVERRIDABLES;

	public static function init() : void{
		self::$OVERRIDABLES = [
			VanillaBlocks::DIRT()->getStateId(),
			VanillaBlocks::GRASS()->getStateId(),
			VanillaBlocks::SNOW()->getStateId(),
			VanillaBlocks::ICE()->getStateId()
		];
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$source_x = $chunk_x << Chunk::COORD_BIT_SIZE;
		$source_z = $chunk_z << Chunk::COORD_BIT_SIZE;
		$snow = VanillaBlocks::SNOW()->getStateId();

		for($i = 0; $i < 3; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $chunk->getHighestBlockAt($x, $z);
			while($y > 2 && $chunk->getBlockStateId($x, $y, $z) === Block::EMPTY_STATE_ID){
				--$y;
			}
			if($chunk->getBlockStateId($x, $y, $z) === $snow){
				(new BlockPatch(VanillaBlocks::PACKED_ICE(), 4, 1, ...self::$OVERRIDABLES))->generate($world, $random, $source_x + $x, $y, $source_z + $z);
			}
		}

		for($i = 0; $i < 2; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $chunk->getHighestBlockAt($x, $z);
			while($y > 2 && $chunk->getBlockStateId($x, $y, $z) === Block::EMPTY_STATE_ID){
				--$y;
			}
			if($chunk->getBlockStateId($x, $y, $z) === $snow){
				(new IceSpike())->generate($world, $random, $source_x + $x, $y, $source_z + $z);
			}
		}
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
	}
}

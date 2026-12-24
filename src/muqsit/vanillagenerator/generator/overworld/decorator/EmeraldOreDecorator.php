<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\Populator;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class EmeraldOreDecorator implements Populator{

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$stone = VanillaBlocks::STONE()->getStateId();
		$emerald_ore = VanillaBlocks::EMERALD_ORE()->getStateId();
		for($i = 0; $i < $random->nextBoundedInt(6) + 3; ++$i){
			$x = $random->nextBoundedInt(16);
			$z = $random->nextBoundedInt(16);
			$y = $random->nextBoundedInt(28) + 4;
			if($chunk->getBlockStateId($x, $y, $z) === $stone){
				$chunk->setBlockStateId($x, $y, $z, $emerald_ore);
			}
		}
	}
}
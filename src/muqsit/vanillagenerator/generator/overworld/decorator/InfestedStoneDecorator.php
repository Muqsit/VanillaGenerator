<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\object\OreType;
use muqsit\vanillagenerator\generator\object\OreVein;
use muqsit\vanillagenerator\generator\Populator;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class InfestedStoneDecorator implements Populator{

	private OreType $ore_type;

	public function __construct(){
		$this->ore_type = new OreType(VanillaBlocks::INFESTED_STONE(), 0, 64, 8);
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$cx = $chunk_x << Chunk::COORD_BIT_SIZE;
		$cz = $chunk_z << Chunk::COORD_BIT_SIZE;
		$vein = new OreVein($this->ore_type);
		for($i = 0; $i < 7; ++$i){
			$x = $cx + $random->nextBoundedInt(16);
			$z = $cz + $random->nextBoundedInt(16);
			$y = $this->ore_type->getRandomHeight($random);
			$vein->generate($world, $random, $x, $y, $z);
		}
	}
}
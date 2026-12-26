<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\ground;

use muqsit\vanillagenerator\BufferedRandom;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;

class GravelPatchGroundGenerator extends GroundGenerator{

	public function generateTerrainColumn(ChunkManager $world, BufferedRandom $random, int $x, int $z, int $biome, float $surface_noise) : void{
		if($surface_noise < -1.0 || $surface_noise > 2.0){
			$this->setTopMaterial(VanillaBlocks::GRAVEL());
			$this->setGroundMaterial(VanillaBlocks::GRAVEL());
		}else{
			$this->setTopMaterial(VanillaBlocks::GRASS());
			$this->setGroundMaterial(VanillaBlocks::DIRT());
		}

		parent::generateTerrainColumn($world, $random, $x, $z, $biome, $surface_noise);
	}
}
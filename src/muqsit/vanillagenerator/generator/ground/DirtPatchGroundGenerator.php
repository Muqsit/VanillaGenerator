<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\ground;

use muqsit\vanillagenerator\BufferedRandom;
use pocketmine\block\utils\DirtType;
use pocketmine\block\VanillaBlocks;
use pocketmine\world\ChunkManager;

class DirtPatchGroundGenerator extends GroundGenerator{

	public function generateTerrainColumn(ChunkManager $world, BufferedRandom $random, int $x, int $z, int $biome, float $surface_noise) : void{
		$this->setTopMaterial(match(true){
			$surface_noise > 1.75 => VanillaBlocks::DIRT()->setDirtType(DirtType::COARSE),
			$surface_noise > -0.95 => VanillaBlocks::PODZOL(),
			default => VanillaBlocks::GRASS()
		});
		$this->setGroundMaterial(VanillaBlocks::DIRT());
		parent::generateTerrainColumn($world, $random, $x, $z, $biome, $surface_noise);
	}
}
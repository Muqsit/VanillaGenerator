<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\populator\biome;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;

class MesaPopulator extends BiomePopulator{

	protected function initPopulators() : void{
		parent::initPopulators();
		$this->flower_decorator->setAmount(0);
		$this->dead_bush_decorator->setAmount(20);
		$this->sugar_cane_decorator->setAmount(13);
		$this->cactus_decorator->setAmount(5);
	}

	public function getBiomes() : ?array{
		return [BiomeIds::MESA, BiomeIds::MESA_PLATEAU, BiomeIds::MESA_PLATEAU_MUTATED, BiomeIds::MESA_BRYCE];
	}
}
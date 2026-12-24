<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\populator\biome;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;

class MesaForestPopulator extends MesaPopulator{

	protected function initPopulators() : void{
		parent::initPopulators();
		$this->tree_decorator->setAmount(5);
	}

	public function getBiomes() : ?array{
		return [BiomeIds::MESA_PLATEAU_STONE, BiomeIds::MESA_PLATEAU_STONE_MUTATED];
	}
}
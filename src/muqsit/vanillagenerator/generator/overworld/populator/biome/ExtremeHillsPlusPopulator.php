<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\populator\biome;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;

class ExtremeHillsPlusPopulator extends ExtremeHillsPopulator{

	protected function initPopulators() : void{
		parent::initPopulators();
		$this->tree_decorator->setAmount(3);
	}

	public function getBiomes() : ?array{
		return [BiomeIds::EXTREME_HILLS_EDGE, BiomeIds::EXTREME_HILLS_PLUS_TREES, BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED];
	}
}
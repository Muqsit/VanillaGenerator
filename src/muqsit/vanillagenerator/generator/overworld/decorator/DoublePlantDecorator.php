<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\Decorator;
use muqsit\vanillagenerator\generator\object\DoubleTallPlant;
use muqsit\vanillagenerator\generator\overworld\decorator\types\DoublePlantDecoration;
use pocketmine\block\DoublePlant;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use function array_column;
use function array_sum;

class DoublePlantDecorator extends Decorator{

	/** @var DoublePlantDecoration[] */
	private array $double_plants = [];
	private int $total_weight = 0;

	final public function setDoublePlants(DoublePlantDecoration ...$double_plants) : void{
		$this->double_plants = $double_plants;
		$this->total_weight = array_sum(array_column($double_plants, "weight"));
	}

	/**
	 * @param Random $random
	 * @return DoublePlant|null
	 */
	private function getRandomDoublePlant(Random $random) : ?DoublePlant{
		$weight = $random->nextBoundedInt($this->total_weight);
		foreach($this->double_plants as $decoration){
			$weight -= $decoration->weight;
			if($weight < 0){
				return $decoration->block;
			}
		}
		return null;
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$x = $random->nextBoundedInt(16);
		$z = $random->nextBoundedInt(16);
		$source_y = $random->nextBoundedInt($chunk->getHighestBlockAt($x, $z) + 32);
		$species = $this->getRandomDoublePlant($random);
		(new DoubleTallPlant($species))->generate($world, $random, ($chunk_x << Chunk::COORD_BIT_SIZE) + $x, $source_y, ($chunk_z << Chunk::COORD_BIT_SIZE) + $z);
	}
}
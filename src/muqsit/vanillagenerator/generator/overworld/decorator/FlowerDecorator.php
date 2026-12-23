<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\Decorator;
use muqsit\vanillagenerator\generator\object\Flower;
use muqsit\vanillagenerator\generator\overworld\decorator\types\FlowerDecoration;
use pocketmine\block\Block;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use function array_column;
use function array_sum;

class FlowerDecorator extends Decorator{

	/** @var FlowerDecoration[] */
	private array $flowers = [];
	private int $total_weight = 0;

	final public function setFlowers(FlowerDecoration ...$flowers) : void{
		$this->flowers = $flowers;
		$this->total_weight = array_sum(array_column($flowers, "weight"));
	}

	/**
	 * @param Random $random
	 * @return Block|null
	 */
	private function getRandomFlower(Random $random) : ?Block{
		if($this->total_weight > 0){
			$weight = $random->nextBoundedInt($this->total_weight);
			foreach($this->flowers as $decoration){
				$weight -= $decoration->weight;
				if($weight < 0){
					return $decoration->block;
				}
			}
		}
		return null;
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$x = $random->nextBoundedInt(16);
		$z = $random->nextBoundedInt(16);
		$source_y = $random->nextBoundedInt($chunk->getHighestBlockAt($x & Chunk::COORD_MASK, $z & Chunk::COORD_MASK) + 32);

		// the flower can change on each decoration pass
		$flower = $this->getRandomFlower($random);
		if($flower !== null){
			(new Flower($flower))->generate($world, $random, ($chunk_x << Chunk::COORD_BIT_SIZE) + $x, $source_y, ($chunk_z << Chunk::COORD_BIT_SIZE) + $z);
		}
	}
}
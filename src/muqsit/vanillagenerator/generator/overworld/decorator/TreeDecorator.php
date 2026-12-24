<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use Exception;
use muqsit\vanillagenerator\generator\Decorator;
use muqsit\vanillagenerator\generator\object\tree\GenericTree;
use muqsit\vanillagenerator\generator\overworld\decorator\types\TreeDecoration;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;
use function array_column;
use function array_sum;

class TreeDecorator extends Decorator{

	/** @var TreeDecoration[] */
	private array $trees = [];
	private int $total_weight = 0;

	final public function setTrees(TreeDecoration ...$trees) : void{
		$this->trees = $trees;
		$this->total_weight = array_sum(array_column($trees, "weight"));
	}

	public function populate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$treeAmount = $this->amount;
		if($random->nextBoundedInt(10) === 0){
			++$treeAmount;
		}

		for($i = 0; $i < $treeAmount; ++$i){
			$this->decorate($world, $random, $chunk_x, $chunk_z, $chunk);
		}
	}

	/**
	 * @param Random $random
	 * @return class-string<GenericTree>|null
	 */
	private function getRandomTree(Random $random) : ?string{
		if($this->total_weight > 0){
			$weight = $random->nextBoundedInt($this->total_weight);
			foreach($this->trees as $decoration){
				$weight -= $decoration->weight;
				if($weight < 0){
					return $decoration->class;
				}
			}
		}
		return null;
	}

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		$x = $random->nextBoundedInt(16);
		$z = $random->nextBoundedInt(16);
		$source_y = $chunk->getHighestBlockAt($x, $z) + 1;
		$class = $this->getRandomTree($random);
		if($class !== null){
			$txn = new BlockTransaction($world);
			try{
				/** @var GenericTree $tree */
				$tree = new $class($random, $txn);
			}catch(Exception){
				$tree = new GenericTree($random, $txn);
			}
			if($tree->generate($world, $random, ($chunk_x << Chunk::COORD_BIT_SIZE) + $x, $source_y, ($chunk_z << Chunk::COORD_BIT_SIZE) + $z)){
				$txn->apply();
			}
		}
	}
}
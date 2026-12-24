<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\populator\biome;

use muqsit\vanillagenerator\generator\object\tree\BigOakTree;
use muqsit\vanillagenerator\generator\object\tree\GenericTree;
use muqsit\vanillagenerator\generator\object\tree\RedwoodTree;
use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\overworld\decorator\EmeraldOreDecorator;
use muqsit\vanillagenerator\generator\overworld\decorator\InfestedStoneDecorator;
use muqsit\vanillagenerator\generator\overworld\decorator\types\TreeDecoration;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class ExtremeHillsPopulator extends BiomePopulator{

	/** @var TreeDecoration[] */
	protected static array $TREES;

	protected static function initTrees() : void{
		self::$TREES = [
			new TreeDecoration(RedwoodTree::class, 20),
			new TreeDecoration(BigOakTree::class, 1),
			new TreeDecoration(GenericTree::class, 9)
		];
	}

	protected EmeraldOreDecorator $emerald_ore_decorator;
	protected InfestedStoneDecorator $infested_stone_decorator;

	public function __construct(){
		$this->emerald_ore_decorator = new EmeraldOreDecorator();
		$this->infested_stone_decorator = new InfestedStoneDecorator();
		parent::__construct();
	}

	protected function initPopulators() : void{
		parent::initPopulators();
		$this->tree_decorator->setAmount(0);
		$this->tree_decorator->setTrees(...self::$TREES);
	}

	public function getBiomes() : ?array{
		return [BiomeIds::EXTREME_HILLS, BiomeIds::EXTREME_HILLS_MUTATED];
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->emerald_ore_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->infested_stone_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}
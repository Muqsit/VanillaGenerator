<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\populator\biome;

use muqsit\vanillagenerator\generator\object\tree\BrownMushroomTree;
use muqsit\vanillagenerator\generator\object\tree\RedMushroomTree;
use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\overworld\decorator\MushroomDecorator;
use muqsit\vanillagenerator\generator\overworld\decorator\types\TreeDecoration;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class MushroomIslandPopulator extends BiomePopulator{

	/** @var TreeDecoration[] */
	protected static array $TREES;

	protected static function initTrees() : void{
		self::$TREES = [
			new TreeDecoration(RedMushroomTree::class, 1),
			new TreeDecoration(BrownMushroomTree::class, 1)
		];
	}

	protected MushroomDecorator $island_brown_mushroom_decorator;
	protected MushroomDecorator $island_red_mushroom_decorator;

	public function __construct(){
		$this->island_brown_mushroom_decorator = new MushroomDecorator(VanillaBlocks::BROWN_MUSHROOM());
		$this->island_red_mushroom_decorator = new MushroomDecorator(VanillaBlocks::RED_MUSHROOM());
		parent::__construct();
	}

	protected function initPopulators() : void{
		parent::initPopulators();
		$this->tree_decorator->setAmount(1);
		$this->tree_decorator->setTrees(...self::$TREES);
		$this->flower_decorator->setAmount(0);
		$this->tall_grass_decorator->setAmount(0);
		$this->island_brown_mushroom_decorator->setAmount(1);
		$this->island_brown_mushroom_decorator->setUseFixedHeightRange();
		$this->island_brown_mushroom_decorator->setDensity(0.25);
		$this->island_red_mushroom_decorator->setAmount(1);
		$this->island_red_mushroom_decorator->setDensity(0.125);
	}

	public function getBiomes() : ?array{
		return [BiomeIds::MUSHROOM_ISLAND, BiomeIds::MUSHROOM_ISLAND_SHORE];
	}

	protected function populateOnGround(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		parent::populateOnGround($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->island_brown_mushroom_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
		$this->island_red_mushroom_decorator->populate($world, $random, $chunk_x, $chunk_z, $chunk);
	}
}
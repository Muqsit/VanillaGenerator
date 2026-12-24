<?php

declare(strict_types=1);

namespace vanillagenerator\test;

use muqsit\vanillagenerator\generator\biomegrid\ConstantBiomeMapLayer;
use muqsit\vanillagenerator\generator\biomegrid\utils\MapLayerPair;
use muqsit\vanillagenerator\generator\nether\NetherGenerator;
use muqsit\vanillagenerator\generator\overworld\OverworldGenerator;
use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use Golem\Attribute\DataProvider;
use Golem\TestCase;
use muqsit\vanillagenerator\generator\VanillaGenerator;
use muqsit\vanillagenerator\NoiseAccelerator;
use pocketmine\world\format\io\FastChunkSerializer;
use pocketmine\world\generator\Generator;
use pocketmine\world\SimpleChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use function array_map;
use function hash;

require_once __DIR__ . "/BiomeProvider.php";

final class GeneratorTest extends TestCase{

	use BiomeProvider;

	protected function setUp() : null{
		VanillaGenerator::init();
		return parent::setUp();
	}

	#[DataProvider("overworldBiomes")]
	public function testOverworldBiome(int $seed, int $biome, bool $accelerated) : void{
		static $native_hashes = [];

		$layer = new ConstantBiomeMapLayer($seed, $biome);
		$generator = new OverworldGenerator($seed, "", new MapLayerPair($layer, $layer));
		$endpoint = NoiseAccelerator::$endpoint;
		NoiseAccelerator::$endpoint = $accelerated ? $endpoint : null;
		try{
			$hash = $this->generateAndPopulate($generator, new SimpleChunkManager(World::Y_MIN, $generator->getMaxY()), $biome);
		}finally{
			NoiseAccelerator::$endpoint = $endpoint;
		}

		if($accelerated){
			$this->assertNotNull($generator->noise_accelerator);
			$this->assertSame($native_hashes[$biome][$seed] ?? null, $hash);
			unset($native_hashes[$biome][$seed]);
		}else{
			$this->assertNull($generator->noise_accelerator);
			$native_hashes[$biome][$seed] = $hash;
		}
	}

	public function testNetherBiome(int $seed = 12345) : void{
		$generator = new NetherGenerator($seed, "");
		$this->generateAndPopulate($generator, new SimpleChunkManager(0, $generator->getMaxY()), BiomeIds::HELL);
	}

	/** @return list<string> */
	private function generateAndPopulate(Generator $generator, SimpleChunkManager $world, int $biome) : array{
		$chunks = [];
		for($z = -1; $z <= 1; ++$z){
			for($x = -1; $x <= 1; ++$x){
				$world->setChunk($x, $z, $chunks[] = new Chunk([], false));
				$generator->generateChunk($world, $x, $z);
			}
		}
		$this->assertSame($biome, $world->getChunk(0, 0)->getBiomeId(8, 8, 8));
		$generator->populateChunk($world, 0, 0);
		return array_map(static fn($c) => hash("xxh128", FastChunkSerializer::serializeTerrain($c)), $chunks);
	}
}

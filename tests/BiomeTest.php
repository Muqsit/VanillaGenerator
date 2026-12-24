<?php

declare(strict_types=1);

namespace vanillagenerator\test;

use Closure;
use muqsit\vanillagenerator\generator\biomegrid\ConstantBiomeMapLayer;
use muqsit\vanillagenerator\generator\biomegrid\utils\MapLayerPair;
use muqsit\vanillagenerator\generator\nether\NetherGenerator;
use muqsit\vanillagenerator\generator\overworld\OverworldGenerator;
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

final class BiomeTest extends TestCase{
	use BiomeProvider;

	protected function setUp() : null{
		VanillaGenerator::init();
		return parent::setUp();
	}

	#[DataProvider("overworldBiomes")]
	public function testOverworld(int $seed, int $biome, bool $accelerated) : void{
		$this->testBiomes($seed, $biome, $accelerated, World::Y_MIN, fn($seed, $biome) => new OverworldGenerator($seed, "", MapLayerPair::sameResolution(new ConstantBiomeMapLayer($seed, $biome))));
	}

	#[DataProvider("netherBiomes")]
	public function testNether(int $seed, int $biome, bool $accelerated) : void{
		$this->testBiomes($seed, $biome, $accelerated, 0, fn($seed, $biome) => new NetherGenerator($seed, ""));
	}

	/**
	 * @param int $seed
	 * @param int $biome
	 * @param bool $accelerated
	 * @param int $min_y
	 * @param Closure(int, int) : VanillaGenerator $generator_builder
	 */
	private function testBiomes(int $seed, int $biome, bool $accelerated, int $min_y, Closure $generator_builder) : void{
		static $native_hashes = [];

		$generator = $generator_builder($seed, $biome);
		$endpoint = NoiseAccelerator::$endpoint;
		NoiseAccelerator::$endpoint = $accelerated ? $endpoint : null;
		try{
			$hash = $this->generateAndPopulate($generator, new SimpleChunkManager($min_y, $generator->getMaxY()), $biome);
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

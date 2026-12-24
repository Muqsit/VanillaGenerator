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

	/** @param list<int> $biomes */
	#[DataProvider("naturalOverworldBiomes")]
	public function testNaturalOverworld(int $seed, int $chunk_x, int $chunk_z, int $biome, array $biomes, bool $accelerated) : void{
		$this->testBiomes($seed, $biome, $accelerated, World::Y_MIN, fn($seed) => new OverworldGenerator($seed, ""), $chunk_x, $chunk_z, $biomes);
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
	 * @param list<int> $biomes
	 */
	private function testBiomes(int $seed, int $biome, bool $accelerated, int $min_y, Closure $generator_builder, int $chunk_x = 0, int $chunk_z = 0, array $biomes = []) : void{
		static $native_hashes = [];

		$generator = $generator_builder($seed, $biome);
		$endpoint = NoiseAccelerator::$endpoint;
		NoiseAccelerator::$endpoint = $accelerated ? $endpoint : null;
		try{
			$hash = $this->generateAndPopulate($generator, new SimpleChunkManager($min_y, $generator->getMaxY()), $biome, $chunk_x, $chunk_z, $biomes);
		}finally{
			NoiseAccelerator::$endpoint = $endpoint;
		}

		if($accelerated){
			$this->assertNotNull($generator->noise_accelerator);
			$this->assertSame($native_hashes[$biome][$seed][$chunk_x][$chunk_z] ?? null, $hash);
			unset($native_hashes[$biome][$seed][$chunk_x][$chunk_z]);
		}else{
			$this->assertNull($generator->noise_accelerator);
			$native_hashes[$biome][$seed][$chunk_x][$chunk_z] = $hash;
		}
	}

	/**
	 * @param list<int> $biomes
	 * @return list<string>
	 */
	private function generateAndPopulate(Generator $generator, SimpleChunkManager $world, int $biome, int $chunk_x, int $chunk_z, array $biomes) : array{
		$chunks = [];
		for($z = $chunk_z - 1; $z <= $chunk_z + 1; ++$z){
			for($x = $chunk_x - 1; $x <= $chunk_x + 1; ++$x){
				$world->setChunk($x, $z, $chunks[] = new Chunk([], false));
				$generator->generateChunk($world, $x, $z);
			}
		}
		$this->assertSame($biome, $world->getChunk($chunk_x, $chunk_z)->getBiomeId(8, 8, 8));
		if($biomes !== []){
			$actual = [];
			foreach($chunks as $chunk){
				for($z = 0; $z < Chunk::EDGE_LENGTH; ++$z){
					for($x = 0; $x < Chunk::EDGE_LENGTH; ++$x){
						$actual[$chunk->getBiomeId($x, 8, $z)] = true;
					}
				}
			}
			ksort($actual);
			$this->assertSame($biomes, array_keys($actual));
		}
		$generator->populateChunk($world, $chunk_x, $chunk_z);
		return array_map(static fn($c) => hash("xxh128", FastChunkSerializer::serializeTerrain($c)), $chunks);
	}
}

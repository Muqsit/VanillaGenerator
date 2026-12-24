<?php

declare(strict_types=1);

namespace vanillagenerator\test;

use muqsit\vanillagenerator\generator\biomegrid\ConstantBiomeMapLayer;
use muqsit\vanillagenerator\generator\biomegrid\utils\MapLayerPair;
use muqsit\vanillagenerator\generator\nether\NetherGenerator;
use muqsit\vanillagenerator\generator\overworld\OverworldGenerator;
use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\overworld\populator\OverworldPopulator;
use Golem\Attribute\DataProvider;
use Golem\TestCase;
use muqsit\vanillagenerator\NoiseAccelerator;
use pocketmine\world\format\io\FastChunkSerializer;
use pocketmine\world\generator\Generator;
use pocketmine\world\SimpleChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use ReflectionClass;
use function array_change_key_case;
use function array_diff;
use function array_flip;
use function array_keys;
use function array_map;
use function assert;
use function hash;
use function usort;

final class GeneratorTest extends TestCase{

	/**
	 * @param array<int, list<int>> $seeds
	 * @return iterable<string, array{int, int}>
	 */
	public static function overworldBiomes(array $seeds = [
		BiomeIds::SWAMPLAND => [42],
		BiomeIds::MESA_BRYCE => [1, 0],
		BiomeIds::ROOFED_FOREST => [2147483647, 987654321],
		BiomeIds::DESERT => [1],
		BiomeIds::TAIGA => [987654321],
		BiomeIds::JUNGLE => [0],
		BiomeIds::PLAINS => [123]
	]) : iterable{
		$names = array_flip(array_change_key_case(new ReflectionClass(BiomeIds::class)->getConstants()));
		$populator = array_find(new OverworldGenerator(0, "")->populators, static fn($p) => $p instanceof OverworldPopulator);
		assert($populator instanceof OverworldPopulator);
		$biomes = array_diff(array_keys($populator->biome_populators), [BiomeIds::HELL, BiomeIds::SKY]);
		usort($biomes, static fn($a, $b) => $names[$a] <=> $names[$b]);
		foreach($biomes as $biome){
			foreach([12345, ...($seeds[$biome] ?? [])] as $seed){
				yield "{$names[$biome]}, seed={$seed}, php" => [$seed, $biome, false];
				yield "{$names[$biome]}, seed={$seed}, acc" => [$seed, $biome, true];
			}
		}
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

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
use pocketmine\world\generator\Generator;
use pocketmine\world\SimpleChunkManager;
use pocketmine\world\format\Chunk;
use pocketmine\world\World;
use ReflectionClass;
use function array_change_key_case;
use function array_diff;
use function array_flip;
use function array_keys;

final class GeneratorTest extends TestCase{

	/**
	 * @param array<int, list<int>> $seeds
	 * @return iterable<string, array{int, int}>
	 */
	public static function overworldBiomes(array $seeds = []) : iterable{
		$names = array_flip(array_change_key_case(new ReflectionClass(BiomeIds::class)->getConstants()));
		$biomes = array_diff(array_keys(new OverworldPopulator()->biome_populators), [BiomeIds::HELL, BiomeIds::SKY]);
		foreach($biomes as $biome){
			yield $names[$biome] => [12345, $biome];
			foreach($seeds[$biome] ?? [] as $seed){
				yield "{$names[$biome]}, seed={$seed}" => [$seed, $biome];
			}
		}
	}

	#[DataProvider("overworldBiomes")]
	public function testOverworldBiome(int $seed, int $biome) : void{
		$layer = new ConstantBiomeMapLayer($seed, $biome);
		$generator = new OverworldGenerator($seed, "", new MapLayerPair($layer, $layer));
		$this->generateAndPopulate($generator, new SimpleChunkManager(World::Y_MIN, $generator->getMaxY()), $biome);
	}

	public function testNetherBiome(int $seed = 12345) : void{
		$generator = new NetherGenerator($seed, "");
		$this->generateAndPopulate($generator, new SimpleChunkManager(0, $generator->getMaxY()), BiomeIds::HELL);
	}

	private function generateAndPopulate(Generator $generator, SimpleChunkManager $world, int $biome) : void{
		for($z = -1; $z <= 1; ++$z){
			for($x = -1; $x <= 1; ++$x){
				$world->setChunk($x, $z, new Chunk([], false));
				$generator->generateChunk($world, $x, $z);
			}
		}
		$this->assertSame($biome, $world->getChunk(0, 0)->getBiomeId(8, 8, 8));
		$generator->populateChunk($world, 0, 0);
	}
}

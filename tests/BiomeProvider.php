<?php

declare(strict_types=1);

namespace vanillagenerator\test;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\overworld\populator\OverworldPopulator;
use muqsit\vanillagenerator\generator\VanillaGenerator;
use ReflectionClass;
use function array_change_key_case;
use function array_diff;
use function array_flip;
use function array_keys;
use function usort;

trait BiomeProvider{

	/**
	 * @param array<int, list<int>> $seeds
	 * @return iterable<string, array{int, int, bool}>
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
		VanillaGenerator::init();
		$names = array_flip(array_change_key_case(new ReflectionClass(BiomeIds::class)->getConstants()));
		$biomes = array_diff(array_keys(new OverworldPopulator()->biome_populators), [BiomeIds::HELL, BiomeIds::SKY]);
		usort($biomes, static fn($a, $b) => $names[$a] <=> $names[$b]);
		foreach($biomes as $biome){
			foreach([12345, ...($seeds[$biome] ?? [])] as $seed){
				yield "{$names[$biome]}, seed={$seed}, php" => [$seed, $biome, false];
				yield "{$names[$biome]}, seed={$seed}, acc" => [$seed, $biome, true];
			}
		}
	}
}

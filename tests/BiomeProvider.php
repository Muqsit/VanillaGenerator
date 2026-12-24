<?php

declare(strict_types=1);

namespace vanillagenerator\test;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\overworld\populator\OverworldPopulator;
use muqsit\vanillagenerator\generator\VanillaGenerator;
use ReflectionClass;
use function array_change_key_case;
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
		BiomeIds::JUNGLE_EDGE => [25],
		BiomeIds::PLAINS => [123, 12],
		BiomeIds::EXTREME_HILLS => [1008841283],
		BiomeIds::OCEAN => [-1533964454],
		BiomeIds::MUSHROOM_ISLAND => [-688489042],
		BiomeIds::SWAMPLAND_MUTATED => [-1213573749]
	]) : iterable{
		VanillaGenerator::init();
		yield from self::namedRecords(array_keys(new OverworldPopulator()->biome_populators), $seeds);
	}

	/** @return iterable<string, array{int, int, int, int, list<int>, bool}> */
	public static function naturalOverworldBiomes() : iterable{
		foreach([
			[12345, 12, -22, BiomeIds::ICE_PLAINS, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::FROZEN_RIVER, BiomeIds::ICE_PLAINS, BiomeIds::ICE_MOUNTAINS, BiomeIds::COLD_BEACH]],
			[12345, 24, -21, BiomeIds::ICE_PLAINS, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::FROZEN_RIVER, BiomeIds::ICE_PLAINS, BiomeIds::DEEP_OCEAN, BiomeIds::COLD_BEACH]],
			[42, -16, -27, BiomeIds::SWAMPLAND_MUTATED, [BiomeIds::TAIGA, BiomeIds::RIVER, BiomeIds::MEGA_TAIGA, BiomeIds::TAIGA_MUTATED, BiomeIds::SWAMPLAND_MUTATED]],
			[42, 15, 22, BiomeIds::SAVANNA, [BiomeIds::PLAINS, BiomeIds::DESERT, BiomeIds::RIVER, BiomeIds::SAVANNA, BiomeIds::SAVANNA_PLATEAU]],
			[42, -17, 26, BiomeIds::SWAMPLAND, [BiomeIds::SWAMPLAND, BiomeIds::RIVER, BiomeIds::BIRCH_FOREST_HILLS, BiomeIds::BIRCH_FOREST_MUTATED, BiomeIds::BIRCH_FOREST_HILLS_MUTATED]],
			[-295982828, -30, 10, BiomeIds::RIVER, [BiomeIds::PLAINS, BiomeIds::EXTREME_HILLS, BiomeIds::FOREST, BiomeIds::RIVER, BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED]],
			[41, -29, -30, BiomeIds::EXTREME_HILLS, [BiomeIds::OCEAN, BiomeIds::EXTREME_HILLS, BiomeIds::RIVER, BiomeIds::STONE_BEACH]],
			[-295982828, -9, 23, BiomeIds::FOREST_HILLS, [BiomeIds::PLAINS, BiomeIds::FOREST, BiomeIds::RIVER, BiomeIds::FOREST_HILLS, BiomeIds::SUNFLOWER_PLAINS]]
		] as [$seed, $chunk_x, $chunk_z, $biome, $biomes]){
			$name = "seed={$seed}, chunk=({$chunk_x}, {$chunk_z})";
			yield "{$name}, php" => [$seed, $chunk_x, $chunk_z, $biome, $biomes, false];
			yield "{$name}, acc" => [$seed, $chunk_x, $chunk_z, $biome, $biomes, true];
		}
	}

	/**
	 * @return iterable<string, array{int, int, bool}>
	 */
	public static function netherBiomes() : iterable{
		VanillaGenerator::init();
		yield from self::namedRecords([BiomeIds::HELL], [
			BiomeIds::HELL => [-1978616637, -510136984]
		]);
	}

	/**
	 * @param list<int> $biomes
	 * @param array<int, list<int>> $seeds
	 * @return iterable<string, array{int, int, bool}>
	 */
	private static function namedRecords(array $biomes, array $seeds) : iterable{
		usort($biomes, static fn($a, $b) => self::biomeName($a) <=> self::biomeName($b));
		foreach($biomes as $biome){
			$name = self::biomeName($biome);
			foreach([12345, ...($seeds[$biome] ?? [])] as $seed){
				yield "{$name}, seed={$seed}, php" => [$seed, $biome, false];
				yield "{$name}, seed={$seed}, acc" => [$seed, $biome, true];
			}
		}
	}

	public static function biomeName(int $id) : string{
		$names = array_flip(array_change_key_case(new ReflectionClass(BiomeIds::class)->getConstants()));
		return $names[$id];
	}
}

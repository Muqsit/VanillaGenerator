<?php

declare(strict_types=1);

namespace vanillagenerator\test;

use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\VanillaGenerator;
use ReflectionClass;
use function array_change_key_case;
use function array_flip;
use function array_keys;
use function usort;

trait BiomeProvider{

	/** @return iterable<string, array{int, int, int, int, list<int>, bool}> */
	public static function overworldBiomes() : iterable{
		foreach([
			[12345, 12, -22, BiomeIds::ICE_PLAINS, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::FROZEN_RIVER, BiomeIds::ICE_PLAINS, BiomeIds::ICE_MOUNTAINS, BiomeIds::COLD_BEACH]],
			[12345, 24, -21, BiomeIds::ICE_PLAINS, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::FROZEN_RIVER, BiomeIds::ICE_PLAINS, BiomeIds::DEEP_OCEAN, BiomeIds::COLD_BEACH]],
			[42, -16, -27, BiomeIds::SWAMPLAND_MUTATED, [BiomeIds::TAIGA, BiomeIds::RIVER, BiomeIds::MEGA_TAIGA, BiomeIds::TAIGA_MUTATED, BiomeIds::SWAMPLAND_MUTATED]],
			[42, 15, 22, BiomeIds::SAVANNA, [BiomeIds::PLAINS, BiomeIds::DESERT, BiomeIds::RIVER, BiomeIds::SAVANNA, BiomeIds::SAVANNA_PLATEAU]],
			[42, -17, 26, BiomeIds::SWAMPLAND, [BiomeIds::SWAMPLAND, BiomeIds::RIVER, BiomeIds::BIRCH_FOREST_HILLS, BiomeIds::BIRCH_FOREST_MUTATED, BiomeIds::BIRCH_FOREST_HILLS_MUTATED]],
			[-295982828, -30, 10, BiomeIds::RIVER, [BiomeIds::PLAINS, BiomeIds::EXTREME_HILLS, BiomeIds::FOREST, BiomeIds::RIVER, BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED]],
			[41, -29, -30, BiomeIds::EXTREME_HILLS, [BiomeIds::OCEAN, BiomeIds::EXTREME_HILLS, BiomeIds::RIVER, BiomeIds::STONE_BEACH]],
			[-295982828, -9, 23, BiomeIds::FOREST_HILLS, [BiomeIds::PLAINS, BiomeIds::FOREST, BiomeIds::RIVER, BiomeIds::FOREST_HILLS, BiomeIds::SUNFLOWER_PLAINS]],
			[-24326199, 20, 25, BiomeIds::BEACH, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::BEACH, BiomeIds::JUNGLE_MUTATED]],
			[234951387, -14, -27, BiomeIds::BIRCH_FOREST, [BiomeIds::RIVER, BiomeIds::BIRCH_FOREST]],
			[234951387, 11, 11, BiomeIds::BIRCH_FOREST_HILLS, [BiomeIds::BIRCH_FOREST, BiomeIds::BIRCH_FOREST_HILLS]],
			[-1916837896, 7, 7, BiomeIds::BIRCH_FOREST_HILLS_MUTATED, [BiomeIds::BIRCH_FOREST, BiomeIds::BIRCH_FOREST_HILLS_MUTATED]],
			[784695367, 25, -21, BiomeIds::BIRCH_FOREST_MUTATED, [BiomeIds::BIRCH_FOREST_MUTATED]],
			[-207231511, -14, 31, BiomeIds::COLD_BEACH, [BiomeIds::OCEAN, BiomeIds::PLAINS, BiomeIds::RIVER, BiomeIds::ICE_PLAINS, BiomeIds::BEACH, BiomeIds::COLD_BEACH]],
			[-207231511, -27, -31, BiomeIds::COLD_TAIGA, [BiomeIds::RIVER, BiomeIds::COLD_TAIGA]],
			[-207231511, -21, -28, BiomeIds::COLD_TAIGA_HILLS, [BiomeIds::RIVER, BiomeIds::COLD_TAIGA, BiomeIds::COLD_TAIGA_HILLS]],
			[1033832958, -2, -8, BiomeIds::COLD_TAIGA_MUTATED, [BiomeIds::COLD_BEACH, BiomeIds::COLD_TAIGA_MUTATED]],
			[-24326199, 24, 29, BiomeIds::DEEP_OCEAN, [BiomeIds::BEACH, BiomeIds::DEEP_OCEAN]],
			[-361810909, 12, -31, BiomeIds::DESERT, [BiomeIds::DESERT, BiomeIds::DESERT_HILLS]],
			[-361810909, 19, -29, BiomeIds::DESERT_HILLS, [BiomeIds::DESERT, BiomeIds::DESERT_HILLS]],
			[-1930615670, -27, 7, BiomeIds::DESERT_MUTATED, [BiomeIds::DESERT_MUTATED]],
			[234951387, -1, -30, BiomeIds::EXTREME_HILLS, [BiomeIds::EXTREME_HILLS, BiomeIds::SWAMPLAND]],
			[784695367, -15, -28, BiomeIds::EXTREME_HILLS_MUTATED, [BiomeIds::EXTREME_HILLS_MUTATED]],
			[234951387, -8, -24, BiomeIds::EXTREME_HILLS_PLUS_TREES, [BiomeIds::EXTREME_HILLS, BiomeIds::EXTREME_HILLS_PLUS_TREES]],
			[730340253, 18, -5, BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED, [BiomeIds::STONE_BEACH, BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED]],
			[784695367, 23, -12, BiomeIds::FLOWER_FOREST, [BiomeIds::RIVER, BiomeIds::FLOWER_FOREST]],
			[234951387, 8, -31, BiomeIds::FOREST, [BiomeIds::FOREST, BiomeIds::SWAMPLAND]],
			[234951387, -5, 20, BiomeIds::FOREST_HILLS, [BiomeIds::PLAINS, BiomeIds::FOREST, BiomeIds::FOREST_HILLS, BiomeIds::BIRCH_FOREST]],
			[-24326199, 29, -26, BiomeIds::FROZEN_RIVER, [BiomeIds::RIVER, BiomeIds::FROZEN_RIVER, BiomeIds::ICE_PLAINS, BiomeIds::ICE_MOUNTAINS]],
			[-24326199, 28, -29, BiomeIds::ICE_MOUNTAINS, [BiomeIds::RIVER, BiomeIds::FROZEN_RIVER, BiomeIds::ICE_PLAINS, BiomeIds::ICE_MOUNTAINS]],
			[-24326199, 25, -23, BiomeIds::ICE_PLAINS, [BiomeIds::ICE_PLAINS]],
			[-207231511, -31, 29, BiomeIds::ICE_PLAINS_SPIKES, [BiomeIds::EXTREME_HILLS, BiomeIds::ICE_PLAINS_SPIKES]],
			[-24326199, -8, -31, BiomeIds::JUNGLE, [BiomeIds::BEACH, BiomeIds::JUNGLE]],
			[-24326199, 28, -18, BiomeIds::JUNGLE_EDGE, [BiomeIds::RIVER, BiomeIds::ICE_MOUNTAINS, BiomeIds::JUNGLE, BiomeIds::JUNGLE_HILLS, BiomeIds::JUNGLE_EDGE]],
			[-102108668, -16, -5, BiomeIds::JUNGLE_EDGE_MUTATED, [BiomeIds::SWAMPLAND, BiomeIds::JUNGLE, BiomeIds::JUNGLE_EDGE, BiomeIds::JUNGLE_EDGE_MUTATED]],
			[-24326199, 4, -31, BiomeIds::JUNGLE_HILLS, [BiomeIds::JUNGLE, BiomeIds::JUNGLE_HILLS]],
			[-24326199, 9, 13, BiomeIds::JUNGLE_MUTATED, [BiomeIds::JUNGLE_MUTATED]],
			[1947420227, -20, -31, BiomeIds::MEGA_TAIGA, [BiomeIds::MEGA_TAIGA]],
			[1947420227, -16, -31, BiomeIds::MEGA_TAIGA_HILLS, [BiomeIds::TAIGA, BiomeIds::MEGA_TAIGA, BiomeIds::MEGA_TAIGA_HILLS]],
			[-1423717900, -26, -29, BiomeIds::MESA, [BiomeIds::MESA, BiomeIds::MESA_PLATEAU_STONE]],
			[-1423717900, -31, 16, BiomeIds::MESA_BRYCE, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::MESA, BiomeIds::MESA_BRYCE, BiomeIds::MESA_PLATEAU_STONE_MUTATED]],
			[-1423717900, -31, -14, BiomeIds::MESA_PLATEAU, [BiomeIds::MESA, BiomeIds::MESA_PLATEAU]],
			[-1092620189, -29, 28, BiomeIds::MESA_PLATEAU_MUTATED, [BiomeIds::RIVER, BiomeIds::MESA_PLATEAU, BiomeIds::MESA_PLATEAU_STONE_MUTATED, BiomeIds::MESA_PLATEAU_MUTATED]],
			[-1423717900, -31, -31, BiomeIds::MESA_PLATEAU_STONE, [BiomeIds::MESA_PLATEAU_STONE]],
			[-1423717900, -31, 22, BiomeIds::MESA_PLATEAU_STONE_MUTATED, [BiomeIds::MESA_PLATEAU_STONE_MUTATED]],
			[-533595376, 12, -7, BiomeIds::MUSHROOM_ISLAND, [BiomeIds::MUSHROOM_ISLAND, BiomeIds::MUSHROOM_ISLAND_SHORE]],
			[-533595376, 8, -2, BiomeIds::MUSHROOM_ISLAND_SHORE, [BiomeIds::MUSHROOM_ISLAND, BiomeIds::MUSHROOM_ISLAND_SHORE, BiomeIds::DEEP_OCEAN]],
			[-24326199, -25, -31, BiomeIds::OCEAN, [BiomeIds::OCEAN, BiomeIds::BEACH]],
			[234951387, 27, -27, BiomeIds::PLAINS, [BiomeIds::PLAINS, BiomeIds::FOREST, BiomeIds::FOREST_HILLS]],
			[-1642523928, -31, -31, BiomeIds::REDWOOD_TAIGA_HILLS_MUTATED, [BiomeIds::REDWOOD_TAIGA_HILLS_MUTATED]],
			[1391774893, -19, -22, BiomeIds::REDWOOD_TAIGA_MUTATED, [BiomeIds::REDWOOD_TAIGA_MUTATED]],
			[234951387, -19, 5, BiomeIds::RIVER, [BiomeIds::PLAINS, BiomeIds::RIVER, BiomeIds::BIRCH_FOREST, BiomeIds::ROOFED_FOREST]],
			[234951387, -28, -27, BiomeIds::ROOFED_FOREST, [BiomeIds::PLAINS, BiomeIds::SWAMPLAND, BiomeIds::ROOFED_FOREST]],
			[234951387, -9, -10, BiomeIds::ROOFED_FOREST_MUTATED, [BiomeIds::ROOFED_FOREST_MUTATED]],
			[-361810909, -16, -31, BiomeIds::SAVANNA, [BiomeIds::SAVANNA]],
			[-1930615670, -31, -31, BiomeIds::SAVANNA_MUTATED, [BiomeIds::SAVANNA_MUTATED]],
			[-361810909, -20, -31, BiomeIds::SAVANNA_PLATEAU, [BiomeIds::SAVANNA, BiomeIds::SAVANNA_PLATEAU]],
			[-179560879, 0, -3, BiomeIds::SAVANNA_PLATEAU_MUTATED, [BiomeIds::DESERT, BiomeIds::SAVANNA_PLATEAU_MUTATED]],
			[-207231511, 20, -9, BiomeIds::STONE_BEACH, [BiomeIds::OCEAN, BiomeIds::EXTREME_HILLS, BiomeIds::STONE_BEACH]],
			[-207231511, 13, -31, BiomeIds::SUNFLOWER_PLAINS, [BiomeIds::SUNFLOWER_PLAINS]],
			[234951387, -31, -31, BiomeIds::SWAMPLAND, [BiomeIds::SWAMPLAND]],
			[-361810909, -28, 12, BiomeIds::SWAMPLAND_MUTATED, [BiomeIds::SWAMPLAND, BiomeIds::SWAMPLAND_MUTATED]],
			[234951387, 31, -31, BiomeIds::TAIGA, [BiomeIds::FOREST, BiomeIds::TAIGA, BiomeIds::RIVER]],
			[784695367, -22, 26, BiomeIds::TAIGA_HILLS, [BiomeIds::TAIGA, BiomeIds::TAIGA_HILLS]],
			[1391774893, -23, -20, BiomeIds::TAIGA_MUTATED, [BiomeIds::RIVER, BiomeIds::TAIGA_MUTATED, BiomeIds::REDWOOD_TAIGA_MUTATED]],
			[42148813, 21, -31, BiomeIds::ROOFED_FOREST, [BiomeIds::OCEAN, BiomeIds::RIVER, BiomeIds::BEACH, BiomeIds::ROOFED_FOREST]],
			[-559466319, 27, -31, BiomeIds::JUNGLE, [BiomeIds::JUNGLE]],
			[631395763, -28, 3, BiomeIds::MESA_BRYCE, [BiomeIds::DESERT, BiomeIds::MESA_BRYCE]],
			[1049554116, 18, 2, BiomeIds::SWAMPLAND, [BiomeIds::TAIGA, BiomeIds::SWAMPLAND]],
			[1737544825, -16, -31, BiomeIds::DESERT, [BiomeIds::DESERT, BiomeIds::DESERT_HILLS]],
			[42148813, -9, -28, BiomeIds::EXTREME_HILLS, [BiomeIds::EXTREME_HILLS, BiomeIds::EXTREME_HILLS_PLUS_TREES]],
			[-1477193237, -31, -28, BiomeIds::MESA_BRYCE, [BiomeIds::DESERT, BiomeIds::RIVER, BiomeIds::MESA, BiomeIds::MESA_PLATEAU, BiomeIds::MESA_BRYCE, BiomeIds::MESA_PLATEAU_MUTATED]],
			[-1851335738, -29, -31, BiomeIds::ROOFED_FOREST, [BiomeIds::ROOFED_FOREST]],
			[-1174800535, -21, 3, BiomeIds::FLOWER_FOREST, [BiomeIds::PLAINS, BiomeIds::BEACH, BiomeIds::FLOWER_FOREST]],
			[2012829873, 1, -3, BiomeIds::JUNGLE_HILLS, [BiomeIds::JUNGLE, BiomeIds::JUNGLE_HILLS]],
			[1744918833, -22, 17, BiomeIds::JUNGLE, [BiomeIds::JUNGLE]],
			[-574720425, 4, -24, BiomeIds::JUNGLE, [BiomeIds::OCEAN, BiomeIds::BEACH, BiomeIds::JUNGLE, BiomeIds::JUNGLE_EDGE, BiomeIds::JUNGLE_MUTATED]]
		] as [$seed, $chunk_x, $chunk_z, $biome, $biomes]){
			$name = self::biomeName($biome) . ", seed={$seed}, chunk=({$chunk_x}, {$chunk_z})";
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

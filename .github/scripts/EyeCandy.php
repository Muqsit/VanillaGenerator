<?php

/**
 * @name VanillaGeneratorEyeCandy
 * @main vanillagenerator\test\EyeCandy
 * @api 5.0.0
 * @depend VanillaGenerator
 */

declare(strict_types=1);

namespace vanillagenerator\test;

use cosmicpe\maprender\MapRender;
use Generator;
use muqsit\vanillagenerator\generator\nether\NetherGenerator;
use muqsit\vanillagenerator\generator\overworld\OverworldGenerator;
use muqsit\vanillagenerator\generator\overworld\biome\BiomeIds;
use muqsit\vanillagenerator\generator\VanillaGenerator;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\RuntimeBlockStateRegistry;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\format\Chunk;
use pocketmine\world\SimpleChunkManager;
use pocketmine\world\World;
use ReflectionClass;
use RuntimeException;
use SOFe\AwaitGenerator\Await;
use function getenv;
use function imagepng;
use const PHP_INT_MAX;

require_once getenv("VG_SOURCE_ROOT") . "/tests/BiomeProvider.php";

final class EyeCandy extends PluginBase{
	use BiomeProvider;

	protected function onEnable() : void{
		$root = getenv("VG_SOURCE_ROOT");
		$loader = $this->getServer()->getLoader();
		$loader->addPath("cosmicpe\\maprender\\", $root . "/.ci/maprender/src/cosmicpe/maprender");
		$loader->addPath("SOFe\\AwaitGenerator\\", $root . "/.ci/await-generator/await-generator/src/SOFe/AwaitGenerator");
		$this->getScheduler()->scheduleDelayedTask(new ClosureTask(function() : void{
			Await::g2c($this->render());
		}), 1);
	}

	/** @return iterable<array{int, int, int, int}> */
	private static function overworldSnapshots() : iterable{
		yield from [
			[-24326199, 20, 25, BiomeIds::BEACH],
			[234951387, -14, -27, BiomeIds::BIRCH_FOREST],
			[1701404333, -2, 6, BiomeIds::BIRCH_FOREST_HILLS],
			[-895394184, -28, 20, BiomeIds::BIRCH_FOREST_HILLS_MUTATED],
			[784695367, 25, -21, BiomeIds::BIRCH_FOREST_MUTATED],
			[784475849, 3, 14, BiomeIds::COLD_BEACH],
			[-207231511, -27, -31, BiomeIds::COLD_TAIGA],
			[-24326199, 47, -47, BiomeIds::COLD_TAIGA_HILLS],
			[1033832958, -2, -8, BiomeIds::COLD_TAIGA_MUTATED],
			[-24326199, 26, 33, BiomeIds::DEEP_OCEAN],
			[1737544825, -16, -31, BiomeIds::DESERT],
			[-361810909, 12, -31, BiomeIds::DESERT],
			[1548603281, -27, 14, BiomeIds::DESERT_HILLS],
			[681088409, 25, -28, BiomeIds::DESERT_MUTATED],
			[234951387, -1, -30, BiomeIds::EXTREME_HILLS],
			[1310207535, 18, -18, BiomeIds::EXTREME_HILLS],
			[42148813, -9, -28, BiomeIds::EXTREME_HILLS],
			[784695367, -15, -28, BiomeIds::EXTREME_HILLS_MUTATED],
			[-2056085818, -1, -4, BiomeIds::EXTREME_HILLS_PLUS_TREES],
			[730340253, 18, -5, BiomeIds::EXTREME_HILLS_PLUS_TREES_MUTATED],
			[1744918833, 19, -7, BiomeIds::FLOWER_FOREST],
			[-253468374, -6, -6, BiomeIds::FLOWER_FOREST],
			[234951387, 8, -31, BiomeIds::FOREST],
			[175887408, -28, 21, BiomeIds::FOREST_HILLS],
			[-562521954, -22, 8, BiomeIds::FOREST_HILLS],
			[-24326199, 29, -26, BiomeIds::FROZEN_RIVER],
			[-1938490344, 21, -14, BiomeIds::ICE_MOUNTAINS],
			[12345, 12, -22, BiomeIds::ICE_PLAINS],
			[1145670744, -10, -6, BiomeIds::ICE_PLAINS],
			[-24326199, 25, -23, BiomeIds::ICE_PLAINS],
			[-207231511, -31, 29, BiomeIds::ICE_PLAINS_SPIKES],
			[1744918833, -22, 17, BiomeIds::JUNGLE],
			[-24326199, -8, -31, BiomeIds::JUNGLE],
			[-559466319, 27, -31, BiomeIds::JUNGLE],
			[1386740101, -17, 19, BiomeIds::JUNGLE],
			[-24326199, -34, 59, BiomeIds::JUNGLE_EDGE],
			[-1441066972, 14, -19, BiomeIds::JUNGLE_EDGE_MUTATED],
			[2012829873, 1, -3, BiomeIds::JUNGLE_HILLS],
			[-24326199, 4, -31, BiomeIds::JUNGLE_HILLS],
			[-24326199, 9, 13, BiomeIds::JUNGLE_MUTATED],
			[1947420227, -20, -31, BiomeIds::MEGA_TAIGA],
			[-361810909, -47, -21, BiomeIds::MEGA_TAIGA_HILLS],
			[-1423717900, -26, -29, BiomeIds::MESA],
			[631395763, -28, 3, BiomeIds::MESA_BRYCE],
			[631395763, -27, 6, BiomeIds::MESA_BRYCE],
			[-1092620189, -21, 46, BiomeIds::MESA_BRYCE],
			[-1423717900, -31, -14, BiomeIds::MESA_PLATEAU],
			[631395763, -3, 27, BiomeIds::MESA_PLATEAU_MUTATED],
			[-1423717900, -31, -31, BiomeIds::MESA_PLATEAU_STONE],
			[-1423717900, -31, 22, BiomeIds::MESA_PLATEAU_STONE_MUTATED],
			[1065293889, 17, 1, BiomeIds::MUSHROOM_ISLAND],
			[-533595376, 8, -2, BiomeIds::MUSHROOM_ISLAND_SHORE],
			[-24326199, -25, -31, BiomeIds::OCEAN],
			[1437140313, 27, -21, BiomeIds::PLAINS],
			[-1642523928, -31, -31, BiomeIds::REDWOOD_TAIGA_HILLS_MUTATED],
			[616330988, 27, 1, BiomeIds::REDWOOD_TAIGA_MUTATED],
			[234951387, -19, 5, BiomeIds::RIVER],
			[-295982828, -30, 10, BiomeIds::RIVER],
			[1092827338, -10, 18, BiomeIds::ROOFED_FOREST],
			[-1851335738, -29, -31, BiomeIds::ROOFED_FOREST],
			[-1092620189, 15, -36, BiomeIds::ROOFED_FOREST],
			[234951387, -9, -10, BiomeIds::ROOFED_FOREST_MUTATED],
			[-361810909, -16, -31, BiomeIds::SAVANNA],
			[2067252637, 12, -2, BiomeIds::SAVANNA],
			[-1930615670, -31, -31, BiomeIds::SAVANNA_MUTATED],
			[1145051855, -16, -27, BiomeIds::SAVANNA_PLATEAU],
			[-179560879, 0, -3, BiomeIds::SAVANNA_PLATEAU_MUTATED],
			[-207231511, 20, -9, BiomeIds::STONE_BEACH],
			[-207231511, 13, -31, BiomeIds::SUNFLOWER_PLAINS],
			[1947420227, 7, -6, BiomeIds::SWAMPLAND],
			[234951387, -31, -31, BiomeIds::SWAMPLAND],
			[1049554116, 18, 2, BiomeIds::SWAMPLAND],
			[-1767014188, -28, -16, BiomeIds::SWAMPLAND_MUTATED],
			[-361810909, -28, 12, BiomeIds::SWAMPLAND_MUTATED],
			[234951387, 31, -31, BiomeIds::TAIGA],
			[-2104727428, 1, -18, BiomeIds::TAIGA_HILLS],
			[1391774893, -23, -20, BiomeIds::TAIGA_MUTATED],
		];
	}

	private function render() : Generator{
		$render = new MapRender($this, chunks_per_tick: PHP_INT_MAX);
		$workers = (int) getenv("VG_SNAPSHOT_WORKERS");
		$worker = (int) getenv("VG_SNAPSHOT_WORKER");
		$directory = getenv("VG_SNAPSHOT_DIR");
		$target = $this->getServer()->getWorldManager()->getDefaultWorld();
		$index = 0;
		foreach(self::overworldSnapshots() as [$seed, $chunk_x, $chunk_z, $biome]){
			if($index++ % $workers !== $worker){
				continue;
			}
			$generator = new OverworldGenerator($seed, "");
			$name = self::biomeName($biome) . "_at_{$chunk_x},{$chunk_z}";
			yield from $this->snapshot($render, $target, $generator, new SimpleChunkManager(World::Y_MIN, $generator->getMaxY()), "{$directory}/{$name}--{$biome}--{$seed}.png", $chunk_x, $chunk_z);
		}
		$render = new MapRender($this, chunks_per_tick: PHP_INT_MAX, max_subchunk_index: 7, cavity: 1);
		foreach(self::netherBiomes() as [$seed, $biome, $accelerated]){
			if(!$accelerated || $index++ % $workers !== $worker){
				continue;
			}
			$generator = new NetherGenerator($seed, "");
			yield from $this->snapshot($render, $target, $generator, new SimpleChunkManager(0, $generator->getMaxY()), "{$directory}/" . self::biomeName($biome) . "--{$biome}--{$seed}.png");
		}
		$this->getServer()->shutdown();
	}

	private function snapshot(MapRender $render, World $target, VanillaGenerator $generator, SimpleChunkManager $world, string $file, int $chunk_x = 0, int $chunk_z = 0) : Generator{
		for($z = -5; $z <= 5; ++$z){
			for($x = -5; $x <= 5; ++$x){
				$world->setChunk($chunk_x + $x, $chunk_z + $z, new Chunk([], false));
				$generator->generateChunk($world, $chunk_x + $x, $chunk_z + $z);
			}
		}
		for($z = -4; $z <= 4; ++$z){
			for($x = -4; $x <= 4; ++$x){
				$generator->populateChunk($world, $chunk_x + $x, $chunk_z + $z);
			}
		}
		$generator->noise_accelerator ?? throw new RuntimeException("Noise accelerator unavailable");
		$width = 9 * Chunk::EDGE_LENGTH;
		$columns = array_fill(0, $width * $width, null);
		$state_ids = [];
		$registry = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();
		$types = array_flip((new ReflectionClass(BlockTypeIds::class))->getConstants());
		for($z = -4; $z <= 4; ++$z){
			for($x = -4; $x <= 4; ++$x){
				$chunk = $world->getChunk($chunk_x + $x, $chunk_z + $z);
				$target->setChunk($x, $z, $chunk);
				foreach($chunk->getSubChunks() as $subchunk_y => $subchunk){
					if($subchunk_y < ($world->getMinY() >> Chunk::COORD_BIT_SIZE) || $subchunk_y >= ($world->getMaxY() >> Chunk::COORD_BIT_SIZE)){
						continue;
					}
					$layers = $subchunk->getBlockLayers();
					if($layers === []){
						$state_ids[$subchunk->getEmptyBlockId()] = true;
					}
					foreach($layers as $layer){
						$palette = clone $layer;
						$palette->collectGarbage();
						foreach($palette->getPalette() as $state_id){
							$state_ids[$state_id] = true;
						}
					}
				}
				foreach($render->colors($chunk) as [$dx, $y, $dz, , $layer]){
					$state_id = $chunk->getBlockStateId($dx, $y, $dz);
					$i = (($z + 4) * Chunk::EDGE_LENGTH + $dz) * $width + ($x + 4) * Chunk::EDGE_LENGTH + $dx;
					if($layer === 1){
						$columns[$i] = [$state_id, $y, $state_id, $y];
					}else{
						$columns[$i][0] = $state_id;
						$columns[$i][1] = $y;
					}
				}
			}
		}
		$states = [];
		foreach($state_ids as $state_id => $_){
			$block = $registry[$state_id];
			$type_id = $block->getTypeId();
			$states[$state_id] = [$block->getName(), $types[$type_id] ?? $type_id, $type_id];
		}
		file_put_contents(substr($file, 0, -4) . ".blocks.json", json_encode([
			"environment" => $generator instanceof NetherGenerator ? "nether" : "overworld",
			"width" => $width,
			"height" => $width,
			"chunk_bits" => Chunk::COORD_BIT_SIZE,
			"origin_chunk_x" => $chunk_x - 4,
			"origin_chunk_z" => $chunk_z - 4,
			"states" => (object) $states,
			"columns" => $columns
		], JSON_THROW_ON_ERROR)) !== false || throw new RuntimeException("Could not save block mapping for {$file}");
		imagepng(yield from $render->render($target, -4, -4, 4, 4), $file) || throw new RuntimeException("Could not save {$file}");
		$this->getLogger()->info($file);
	}
}

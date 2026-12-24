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
use muqsit\vanillagenerator\generator\biomegrid\ConstantBiomeMapLayer;
use muqsit\vanillagenerator\generator\biomegrid\utils\MapLayerPair;
use muqsit\vanillagenerator\generator\nether\NetherGenerator;
use muqsit\vanillagenerator\generator\overworld\OverworldGenerator;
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

	private function render() : Generator{
		$render = new MapRender($this, chunks_per_tick: PHP_INT_MAX);
		$workers = (int) getenv("VG_SNAPSHOT_WORKERS");
		$worker = (int) getenv("VG_SNAPSHOT_WORKER");
		$directory = getenv("VG_SNAPSHOT_DIR");
		$target = $this->getServer()->getWorldManager()->getDefaultWorld();
		$index = 0;
		foreach(self::overworldBiomes() as [$seed, $biome, $accelerated]){
			if(!$accelerated || $index++ % $workers !== $worker){
				continue;
			}
			$layer = new ConstantBiomeMapLayer($seed, $biome);
			$generator = new OverworldGenerator($seed, "", new MapLayerPair($layer, $layer));
			yield from $this->snapshot($render, $target, $generator, new SimpleChunkManager(World::Y_MIN, $generator->getMaxY()), "{$directory}/" . self::biomeName($biome) . "--{$biome}--{$seed}.png");
		}
		foreach(self::naturalOverworldBiomes() as [$seed, $chunk_x, $chunk_z, $biome, , $accelerated]){
			if(!$accelerated || $index++ % $workers !== $worker){
				continue;
			}
			$generator = new OverworldGenerator($seed, "");
			$name = "natural_" . self::biomeName($biome) . "_at_{$chunk_x},{$chunk_z}";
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
		$states = [];
		$registry = RuntimeBlockStateRegistry::getInstance()->getAllKnownStates();
		$types = array_flip((new ReflectionClass(BlockTypeIds::class))->getConstants());
		for($z = -4; $z <= 4; ++$z){
			for($x = -4; $x <= 4; ++$x){
				$chunk = $world->getChunk($chunk_x + $x, $chunk_z + $z);
				$target->setChunk($x, $z, $chunk);
				foreach($render->colors($chunk) as [$dx, $y, $dz, , $layer]){
					$state_id = $chunk->getBlockStateId($dx, $y, $dz);
					if(!isset($states[$state_id])){
						$block = $registry[$state_id];
						$states[$state_id] = [$block->getName(), $types[$block->getTypeId()] ?? $block->getTypeId()];
					}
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
		file_put_contents(substr($file, 0, -4) . ".blocks.json", json_encode([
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

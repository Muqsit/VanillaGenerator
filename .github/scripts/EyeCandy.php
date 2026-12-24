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
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\format\Chunk;
use pocketmine\world\SimpleChunkManager;
use pocketmine\world\World;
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

	private function snapshot(MapRender $render, World $target, VanillaGenerator $generator, SimpleChunkManager $world, string $file) : Generator{
		for($z = -5; $z <= 5; ++$z){
			for($x = -5; $x <= 5; ++$x){
				$world->setChunk($x, $z, new Chunk([], false));
				$generator->generateChunk($world, $x, $z);
			}
		}
		for($z = -4; $z <= 4; ++$z){
			for($x = -4; $x <= 4; ++$x){
				$generator->populateChunk($world, $x, $z);
			}
		}
		$generator->noise_accelerator ?? throw new RuntimeException("Noise accelerator unavailable");
		for($z = -4; $z <= 4; ++$z){
			for($x = -4; $x <= 4; ++$x){
				$target->setChunk($x, $z, $world->getChunk($x, $z));
			}
		}
		imagepng(yield from $render->render($target, -4, -4, 4, 4), $file) || throw new RuntimeException("Could not save {$file}");
		$this->getLogger()->info($file);
	}
}

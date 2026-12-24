<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\overworld\decorator;

use muqsit\vanillagenerator\generator\Decorator;
use muqsit\vanillagenerator\generator\noise\glowstone\PerlinOctaveGenerator;
use pocketmine\block\Liquid;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\ChunkManager;
use pocketmine\world\format\Chunk;

class SurfaceCaveDecorator extends Decorator{

	public function decorate(ChunkManager $world, Random $random, int $chunk_x, int $chunk_z, Chunk $chunk) : void{
		if($random->nextBoundedInt(8) !== 0){
			return;
		}

		$cx = $chunk_x << Chunk::COORD_BIT_SIZE;
		$cz = $chunk_z << Chunk::COORD_BIT_SIZE;

		$start_cx = $random->nextBoundedInt(16);
		$start_cz = $random->nextBoundedInt(16);
		$start_y = $chunk->getHighestBlockAt($start_cx, $start_cz) + 1;
		if($start_y > 128 || $world->getBlockAt($cx + $start_cx, $start_y - 1, $cz + $start_cz) instanceof Liquid){
			return;
		}

		$octaves = PerlinOctaveGenerator::fromRandomAndOctaves($random, 3, 4, 2, 4);
		$noise = $octaves->getFractalBrownianMotion($cx, $cz, 0, 0.5, 0.2);
		$angles = [];
		for($i = 0, $noise_c = count($noise); $i < $noise_c; ++$i){
			$angles[$i] = 360.0 * $noise[$i];
		}
		$section_count = count($angles) / 2;
		$nodes = [];
		$start_block_pos = new Vector3($cx + $start_cx, $start_y, $cz + $start_cz);
		$current_node = $start_block_pos->asVector3();
		$nodes[] = $current_node->asVector3();
		$length = 5;
		for($i = 0; $i < $section_count; ++$i){
			$yaw = $angles[$i + $section_count];
			$delta_y = -abs((int) floor($noise[$i] * $length));
			$delta_x = (int) floor((float) $length * cos(deg2rad($yaw)));
			$delta_z = (int) floor((float) $length * sin(deg2rad($yaw)));
			$current_node = $current_node->add($delta_x, $delta_y, $delta_z);
			$nodes[] = $current_node;
		}
		foreach($nodes as $node){
			if($node->y < 4){
				continue;
			}

			if(!$this->caveAroundRay($world, $node, $random, $chunk_x, $chunk_z)){
				break;
			}
		}
	}

	private function caveAroundRay(ChunkManager $world, Vector3 $block, Random $random, int $chunk_x, int $chunk_z) : bool{
		$radius = $random->nextBoundedInt(2) + 2;
		$block_x = $block->x;
		$block_y = $block->y;
		$block_z = $block->z;
		if((($block_x - $radius + 1) >> Chunk::COORD_BIT_SIZE) < $chunk_x - 1 ||
			(($block_x + $radius - 1) >> Chunk::COORD_BIT_SIZE) > $chunk_x + 1 ||
			(($block_z - $radius + 1) >> Chunk::COORD_BIT_SIZE) < $chunk_z - 1 ||
			(($block_z + $radius - 1) >> Chunk::COORD_BIT_SIZE) > $chunk_z + 1){
			return false;
		}
		$blocks = [];
		for($x = $block_x - $radius; $x <= $block_x + $radius; ++$x){
			for($y = $block_y - $radius; $y <= $block_y + $radius; ++$y){
				for($z = $block_z - $radius; $z <= $block_z + $radius; ++$z){
					$distance_squared = ($block_x - $x) * ($block_x - $x) + ($block_y - $y) * ($block_y - $y) + ($block_z - $z) * ($block_z - $z);
					if($distance_squared < $radius * $radius){
						if($world->getBlockAt($x, $y, $z) instanceof Liquid){
							return false;
						}
						$blocks[] = [$x, $y, $z];
					}
				}
			}
		}
		foreach($blocks as [$x, $y, $z]){
			$world->setBlockAt($x, $y, $z, VanillaBlocks::AIR());
		}
		return true;
	}
}

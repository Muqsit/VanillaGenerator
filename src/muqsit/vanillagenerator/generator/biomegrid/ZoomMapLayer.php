<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\biomegrid;

use function array_fill;

class ZoomMapLayer extends MapLayer{

	public const NORMAL = 0;
	public const BLURRY = 1;

	private MapLayer $below_layer;
	private int $zoom_type;

	public function __construct(int $seed, MapLayer $below_layer, int $zoom_type = self::NORMAL){
		parent::__construct($seed);
		$this->below_layer = $below_layer;
		$this->zoom_type = $zoom_type;
	}

	public function generateValues(int $x, int $z, int $size_x, int $size_z) : array{
		$grid_x = $x >> 1;
		$grid_z = $z >> 1;
		$grid_size_x = ($size_x >> 1) + 2;
		$grid_size_z = ($size_z >> 1) + 2;
		$values = $this->below_layer->generateValues($grid_x, $grid_z, $grid_size_x, $grid_size_z);

		$zoom_size_x = $grid_size_x - 1 << 1;
		// $zoom_size_z = $grid_size_z - 1 << 1;
		$tmp_values = array_fill(0, $zoom_size_x * (($grid_size_z - 1) << 1), 0); // makes $tmp_values a list instead of hashmap
		$uniform = false;
		for($i = 0; $i < $grid_size_z - 1; ++$i){
			$n = $i * 2 * $zoom_size_x;
			$upper_offset = $i * $grid_size_x;
			$lower_offset = $upper_offset + $grid_size_x;
			$upper_left_val = $values[$upper_offset];
			$lower_left_val = $values[$lower_offset];
			for($j = 0; $j < $grid_size_x - 1; ++$j){
				$upper_right_val = $values[++$upper_offset];
				$lower_right_val = $values[++$lower_offset];
				$uniform = $upper_left_val === $upper_right_val && $upper_left_val === $lower_left_val && $upper_left_val === $lower_right_val;
				if($uniform){
					$tmp_values[$n] = $tmp_values[$n + $zoom_size_x] = $tmp_values[$n + 1] = $tmp_values[$n + 1 + $zoom_size_x] = $upper_left_val;
				}else{
					$this->setCoordsSeed($grid_x + $j << 1, $grid_z + $i << 1);
					$tmp_values[$n] = $upper_left_val;
					$tmp_values[$n + $zoom_size_x] = $this->nextInt(2) > 0 ? $upper_left_val : $lower_left_val;
					$tmp_values[$n + 1] = $this->nextInt(2) > 0 ? $upper_left_val : $upper_right_val;
					$tmp_values[$n + 1 + $zoom_size_x] = $this->getNearest($upper_left_val, $upper_right_val, $lower_left_val, $lower_right_val);
				}
				$upper_left_val = $upper_right_val;
				$lower_left_val = $lower_right_val;
				$n += 2;
			}
		}

		if($uniform){
			$this->setCoordsSeed($grid_x + $grid_size_x - 2 << 1, $grid_z + $grid_size_z - 2 << 1);
			$this->nextInt(2);
			$this->nextInt(2);
			if($this->zoom_type !== self::NORMAL){
				$this->nextInt(4);
			}
		}
		$final_values = [];
		$offset = ($z & 1) * $zoom_size_x + ($x & 1);
		for($i = 0; $i < $size_z; ++$i, $offset += $zoom_size_x){
			$end = $offset + $size_x;
			for($j = $offset; $j < $end; ++$j){
				$final_values[] = $tmp_values[$j];
			}
		}

		return $final_values;
	}

	private function getNearest(int $upper_left_val, int $upper_right_val, int $lower_left_val, int $lower_right_val) : int{
		if($this->zoom_type === self::NORMAL){
			if($upper_right_val === $lower_left_val && $lower_left_val === $lower_right_val){
				return $upper_right_val;
			}
			if($upper_left_val === $upper_right_val && $upper_left_val === $lower_left_val){
				return $upper_left_val;
			}
			if($upper_left_val === $upper_right_val && $upper_left_val === $lower_right_val){
				return $upper_left_val;
			}
			if($upper_left_val === $lower_left_val && $upper_left_val === $lower_right_val){
				return $upper_left_val;
			}
			if($upper_left_val === $upper_right_val && $lower_left_val !== $lower_right_val){
				return $upper_left_val;
			}
			if($upper_left_val === $lower_left_val && $upper_right_val !== $lower_right_val){
				return $upper_left_val;
			}
			if($upper_left_val === $lower_right_val && $upper_right_val !== $lower_left_val){
				return $upper_left_val;
			}
			if($upper_right_val === $lower_left_val && $upper_left_val !== $lower_right_val){
				return $upper_right_val;
			}
			if($upper_right_val === $lower_right_val && $upper_left_val !== $lower_left_val){
				return $upper_right_val;
			}
			if($lower_left_val === $lower_right_val && $upper_left_val !== $upper_right_val){
				return $lower_left_val;
			}
		}

		return match($this->nextInt(4)){
			0 => $upper_left_val,
			1 => $upper_right_val,
			2 => $lower_left_val,
			3 => $lower_right_val
		};
	}
}
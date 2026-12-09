<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator\generator\biomegrid;

use function array_fill;

class ConstantBiomeMapLayer extends MapLayer{

	private int $biome;

	public function __construct(int $seed, int $biome){
		parent::__construct($seed);
		$this->biome = $biome;
	}

	public function generateValues(int $x, int $z, int $size_x, int $size_z) : array{
		return array_fill(0, $size_x * $size_z, $this->biome);
	}
}
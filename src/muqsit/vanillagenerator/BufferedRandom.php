<?php

declare(strict_types=1);

namespace muqsit\vanillagenerator;

use pocketmine\utils\Random;
use RuntimeException;

final class BufferedRandom extends Random{

	/** @return list<int> */
	public static function randomWords(Random $random, int $count) : array{
		if($count <= 0){
			return [];
		}
		static $_state = (static fn(Random $r) => [$r->x, $r->y, $r->z, $r->w])->bindTo(null, Random::class);
		[$x, $y, $z, $w] = $_state($random);
		$t = ($x ^ ($x << 11)) & 0xffffffff;
		$next = ($w ^ (($w >> 19) & 0x7fffffff) ^ $t ^ ($t >> 8)) & 0xffffffff;
		$x = $y; $y = $z; $z = $w; $w = $next; $words = [$w]; $i = 1;
		for(; $i + 3 < $count; $i += 4){
			$t = ($x ^ ($x << 11)) & 0xffffffff;
			$x = $w ^ ($w >> 19) ^ $t ^ ($t >> 8);
			$words[] = $x;
			$t = ($y ^ ($y << 11)) & 0xffffffff;
			$y = $x ^ ($x >> 19) ^ $t ^ ($t >> 8);
			$words[] = $y;
			$t = ($z ^ ($z << 11)) & 0xffffffff;
			$z = $y ^ ($y >> 19) ^ $t ^ ($t >> 8);
			$words[] = $z;
			$t = ($w ^ ($w << 11)) & 0xffffffff;
			$w = $z ^ ($z >> 19) ^ $t ^ ($t >> 8);
			$words[] = $w;
		}
		for(; $i < $count; ++$i){
			$t = ($x ^ ($x << 11)) & 0xffffffff;
			$next = $w ^ ($w >> 19) ^ $t ^ ($t >> 8);
			$x = $y;
			$y = $z;
			$z = $w;
			$w = $next;
			$words[] = $w;
		}
		return $words;
	}

	/** @var list<int> $words */
	readonly private array $words;

	readonly private int $max_index;
	private int $index = -1;

	public function __construct(
		readonly private Random $inner,
		int $length
	){
		parent::__construct(0);
		$this->seed = $inner->seed;
		$this->max_index = $length - 1;
		$this->words = self::randomWords($inner, $length);
	}

	public function nextInt() : int{
		if($this->index < $this->max_index){
			$value = $this->words[++$this->index] ?? throw new RuntimeException("RNG buffer exhausted");
			return $value & 0x7fffffff;
		}
		if($this->index === $this->max_index){
			$this->sync();
		}
		return $this->inner->nextInt();
	}

	public function nextBoundedInt(int $bound) : int{
		if($this->index < $this->max_index){
			$value = $this->words[++$this->index] ?? throw new RuntimeException("RNG buffer exhausted");
			return ($value & 0x7fffffff) % $bound;
		}
		if($this->index === $this->max_index){
			$this->sync();
		}
		return $this->inner->nextBoundedInt($bound);
	}

	public function nextSignedInt() : int{
		if($this->index < $this->max_index){
			$value = $this->words[++$this->index] ?? throw new RuntimeException("RNG buffer exhausted");
			return $value >= 0x80000000 ? $value - 0x100000000 : $value;
		}
		if($this->index === $this->max_index){
			$this->sync();
		}
		return $this->inner->nextSignedInt();
	}

	public function skip(int $count) : void{
		if($this->index + $count <= $this->max_index){
			$this->index += $count;
			return;
		}
		for($i = 0; $i < $count; ++$i){
			$this->nextSignedInt();
		}
	}

	public function sync() : void{
		if($this->index > $this->max_index){
			return;
		}
		$i = $this->index;
		$this->index = $this->max_index + 1;
		if($i < 3){
			for($j = 0; $j <= $i; ++$j){
				$this->inner->nextSignedInt();
			}
		}else{
			static $_sync = (static fn(Random $random, $x, $y, $z, $w) => [$random->x, $random->y, $random->z, $random->w] = [$x, $y, $z, $w])->bindTo(null, Random::class);
			$_sync($this->inner, $this->words[$i - 3], $this->words[$i - 2], $this->words[$i - 1], $this->words[$i]);
		}
	}
}
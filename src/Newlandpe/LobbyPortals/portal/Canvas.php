<?php

/*
 *
 *  _          _     _           ____            _        _
 * | |    ___ | |__ | |__  _   _|  _ \ ___  _ __| |_ __ _| |___
 * | |   / _ \| '_ \| '_ \| | | | |_) / _ \| '__| __/ _` | / __|
 * | |__| (_) | |_) | |_) | |_| |  __/ (_) | |  | || (_| | \__ \
 * |_____\___/|_.__/|_.__/ \__, |_|   \___/|_|   \__\__,_|_|___/
 *                         |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the CSSM Unlimited License v2.0.
 *
 * This license permits unlimited use, modification, and distribution
 * for any purpose while maintaining authorship attribution.
 *
 * The software is provided "as is" without warranty of any kind.
 *
 * @author Serhii Cherneha
 * @link https://chernega.eu.org/
 *
 *
 */

declare(strict_types=1);

namespace Newlandpe\LobbyPortals\portal;

use pocketmine\math\Vector3;
use pocketmine\world\World;

final class Canvas {
	public const WALL = "wall";
	public const FILL = "fill";

	private int $x1;
	private int $y1;
	private int $z1;
	private int $x2;
	private int $y2;
	private int $z2;

	public function __construct(Vector3 $a, Vector3 $b, private string $mode) {
		if ($mode !== self::WALL && $mode !== self::FILL) {
			throw new \InvalidArgumentException("Unknown canvas mode: $mode");
		}
		[$this->x1, $this->y1, $this->z1] = [$a->getFloorX(), $a->getFloorY(), $a->getFloorZ()];
		[$this->x2, $this->y2, $this->z2] = [$b->getFloorX(), $b->getFloorY(), $b->getFloorZ()];
	}

	/** Number of blocks, computed without generating them */
	public function size() : int {
		$dx = abs($this->x2 - $this->x1);
		$dy = abs($this->y2 - $this->y1);
		$dz = abs($this->z2 - $this->z1);
		return $this->mode === self::WALL
			? (max($dx, $dz) + 1) * ($dy + 1)
			: ($dx + 1) * ($dy + 1) * ($dz + 1);
	}

	/** @return list<int> block hashes */
	public function blocks() : array {
		$result = [];
		$minY = min($this->y1, $this->y2);
		$maxY = max($this->y1, $this->y2);

		if ($this->mode === self::FILL) {
			for ($x = min($this->x1, $this->x2); $x <= max($this->x1, $this->x2); $x++) {
				for ($z = min($this->z1, $this->z2); $z <= max($this->z1, $this->z2); $z++) {
					for ($y = $minY; $y <= $maxY; $y++) {
						$result[] = World::blockHash($x, $y, $z);
					}
				}
			}
			return $result;
		}

		$dx = $this->x2 - $this->x1;
		$dz = $this->z2 - $this->z1;
		$steps = max(abs($dx), abs($dz));
		for ($i = 0; $i <= $steps; $i++) {
			$t = $steps === 0 ? 0 : $i / $steps;
			$x = $this->x1 + (int) round($dx * $t);
			$z = $this->z1 + (int) round($dz * $t);
			for ($y = $minY; $y <= $maxY; $y++) {
				$result[] = World::blockHash($x, $y, $z);
			}
		}
		return $result;
	}

	/** @return array{pos1: list<int>, pos2: list<int>, mode: string} */
	public function toArray() : array {
		return [
			"pos1" => [$this->x1, $this->y1, $this->z1],
			"pos2" => [$this->x2, $this->y2, $this->z2],
			"mode" => $this->mode
		];
	}

	/** @param array{pos1: list<int>, pos2: list<int>, mode: string} $data */
	public static function fromArray(array $data) : self {
		return new self(new Vector3(...$data["pos1"]), new Vector3(...$data["pos2"]), $data["mode"]);
	}
}

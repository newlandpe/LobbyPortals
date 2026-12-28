<?php

declare(strict_types=1);

namespace ChernegaSergiy\LobbyPortals;

use pocketmine\math\Vector3;

final class EditSession{
	public ?Vector3 $first = null;
	public string $mode = Canvas::WALL;
	public bool $removing = false;
	/** @var array<int, true> blocks currently faked on the client */
	public array $shown = [];
	public string $lastTap = "";
	public float $lastTapTime = 0.0;

	public function __construct(public readonly string $portal){}
}

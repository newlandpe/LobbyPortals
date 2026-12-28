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

namespace Newlandpe\LobbyPortals\edit;

use Newlandpe\LobbyPortals\portal\Canvas;
use pocketmine\math\Vector3;

final class EditSession {
	public ?Vector3 $first = null;
	public string $mode = Canvas::WALL;
	public bool $removing = false;
	/** @var array<int, true> blocks currently faked on the client */
	public array $shown = [];
	public string $lastTap = "";
	public float $lastTapTime = 0.0;

	public function __construct(public readonly string $portal) {}
}

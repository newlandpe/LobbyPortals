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

final class Portal {
	public const AS_PLAYER = "player";
	public const AS_CONSOLE = "console";

	/** @param list<Canvas> $canvases */
	public function __construct(
		public readonly string $name,
		public readonly string $world,
		public string $command = "",
		public string $runAs = self::AS_PLAYER,
		public array $canvases = []
	) {}

	/** @return array<int, true> */
	public function blocks() : array {
		$blocks = [];
		foreach ($this->canvases as $canvas) {
			foreach ($canvas->blocks() as $hash) {
				$blocks[$hash] = true;
			}
		}
		return $blocks;
	}

	/** Removes the newest canvas that contains the block */
	public function removeCanvasAt(int $hash) : bool {
		for ($i = count($this->canvases) - 1; $i >= 0; $i--) {
			if (in_array($hash, $this->canvases[$i]->blocks(), true)) {
				array_splice($this->canvases, $i, 1);
				return true;
			}
		}
		return false;
	}
}

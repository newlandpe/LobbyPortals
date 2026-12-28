<?php

declare(strict_types=1);

namespace Newlandpe\LobbyPortals;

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
	){}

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

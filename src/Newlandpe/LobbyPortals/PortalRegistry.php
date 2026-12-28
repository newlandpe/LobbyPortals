<?php

declare(strict_types=1);

namespace Newlandpe\LobbyPortals;

use pocketmine\utils\Config;

final class PortalRegistry {
	/** @var array<string, Portal> */
	private array $portals = [];
	/** @var array<string, array<int, string>> world => block hash => portal name */
	private array $index = [];

	public function __construct(private Config $config) {
		foreach ($config->getAll() as $name => $data) {
			$this->portals[(string) $name] = new Portal(
				(string) $name,
				$data["world"],
				$data["command"],
				$data["run-as"],
				array_map(Canvas::fromArray(...), $data["canvases"])
			);
		}
		$this->reindex();
	}

	public function get(string $name) : ?Portal {
		return $this->portals[$name] ?? null;
	}

	/** @return array<string, Portal> */
	public function all() : array {
		return $this->portals;
	}

	public function at(string $world, int $hash) : ?Portal {
		$name = $this->index[$world][$hash] ?? null;
		return $name === null ? null : $this->portals[$name];
	}

	public function add(Portal $portal) : void {
		$this->portals[$portal->name] = $portal;
		$this->save();
	}

	public function delete(string $name) : void {
		unset($this->portals[$name]);
		$this->save();
	}

	/** Call after any change to a portal */
	public function save() : void {
		$data = [];
		foreach ($this->portals as $name => $portal) {
			$data[$name] = [
				"world" => $portal->world,
				"command" => $portal->command,
				"run-as" => $portal->runAs,
				"canvases" => array_map(fn(Canvas $c) => $c->toArray(), $portal->canvases)
			];
		}
		$this->config->setAll($data);
		$this->config->save();
		$this->reindex();
	}

	private function reindex() : void {
		$this->index = [];
		foreach ($this->portals as $portal) {
			foreach ($portal->blocks() as $hash => $_) {
				$this->index[$portal->world][$hash] = $portal->name;
			}
		}
	}
}

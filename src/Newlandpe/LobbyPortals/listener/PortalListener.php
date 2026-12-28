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

namespace Newlandpe\LobbyPortals\listener;

use Newlandpe\LobbyPortals\edit\Editor;
use Newlandpe\LobbyPortals\portal\Portal;
use Newlandpe\LobbyPortals\portal\PortalRegistry;
use pocketmine\console\ConsoleCommandSender;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\World;

final class PortalListener implements Listener {
	/** @var array<int, string> player id => portal the player is touching */
	private array $inside = [];

	public function __construct(private Plugin $plugin, private PortalRegistry $registry, private Editor $editor) {}

	public function onMove(PlayerMoveEvent $event) : void {
		$player = $event->getPlayer();
		if ($player->isSpectator() || $this->editor->session($player) !== null) {
			return;
		}
		$from = $event->getFrom();
		$to = $event->getTo();
		//glass is solid, so touching it has to count as entering
		$box = $player->getBoundingBox()
			->offsetCopy($to->x - $from->x, $to->y - $from->y, $to->z - $from->z)
			->expandedCopy(0.05, 0.05, 0.05);

		$portal = $this->find($to->getWorld()->getFolderName(), $box->minX, $box->minY, $box->minZ, $box->maxX, $box->maxY, $box->maxZ);
		$id = $player->getId();
		if ($portal === null) {
			unset($this->inside[$id]);
			return;
		}
		if (($this->inside[$id] ?? null) === $portal->name) {
			return;
		}
		$this->inside[$id] = $portal->name;

		//next tick, so that a teleporting command does not fight with the movement
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $portal) : void {
			if ($player->isConnected()) {
				$this->run($player, $portal);
			}
		}), 1);
	}

	public function onQuit(PlayerQuitEvent $event) : void {
		unset($this->inside[$event->getPlayer()->getId()]);
	}

	private function find(string $world, float $minX, float $minY, float $minZ, float $maxX, float $maxY, float $maxZ) : ?Portal {
		for ($x = (int) floor($minX); $x <= (int) floor($maxX); $x++) {
			for ($y = (int) floor($minY); $y <= (int) floor($maxY); $y++) {
				for ($z = (int) floor($minZ); $z <= (int) floor($maxZ); $z++) {
					$portal = $this->registry->at($world, World::blockHash($x, $y, $z));
					if ($portal !== null) {
						return $portal;
					}
				}
			}
		}
		return null;
	}

	private function run(Player $player, Portal $portal) : void {
		if ($portal->command === "") {
			return;
		}
		$server = $player->getServer();
		$command = str_replace("{player}", '"' . $player->getName() . '"', $portal->command);
		$sender = $portal->runAs === Portal::AS_CONSOLE
			? new ConsoleCommandSender($server, $server->getLanguage())
			: $player;
		$server->dispatchCommand($sender, $command);
	}
}

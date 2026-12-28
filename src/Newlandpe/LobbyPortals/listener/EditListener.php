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
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\plugin\Plugin;
use pocketmine\scheduler\ClosureTask;

final class EditListener implements Listener {
	public function __construct(private Plugin $plugin, private Editor $editor) {}

	/**
	 * Breaking is a deliberate action, unlike tapping. Adventure mode and
	 * protection plugins cancel the event first, so cancelled ones are handled too.
	 *
	 * @handleCancelled
	 */
	public function onBreak(BlockBreakEvent $event) : void {
		$player = $event->getPlayer();
		$session = $this->editor->session($player);
		if ($session === null) {
			return;
		}
		$event->cancel();

		//holding the button in creative mode repeats the event
		$pos = $event->getBlock()->getPosition();
		$tap = "{$pos->x}:{$pos->y}:{$pos->z}";
		$now = microtime(true);
		if ($tap !== $session->lastTap || $now - $session->lastTapTime >= 0.5) {
			$session->lastTap = $tap;
			$session->lastTapTime = $now;
			$player->sendMessage($this->editor->select($player, $pos));
		}

		//the server resends the real block, so draw the preview over it again
		$this->plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player) : void {
			if ($player->isConnected()) {
				$this->editor->render($player);
			}
		}), 1);
	}

	public function onQuit(PlayerQuitEvent $event) : void {
		$this->editor->stop($event->getPlayer());
	}
}

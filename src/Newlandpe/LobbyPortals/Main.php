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

namespace Newlandpe\LobbyPortals;

use Newlandpe\Language\PluginTranslator;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;

final class Main extends PluginBase {
	private PortalCommand $portalCommand;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->saveResource("languages/en_US.yml");
		$this->saveResource("languages/uk_UA.yml");
		$translator = PluginTranslator::fromDirectory(
			$this,
			$this->getDataFolder() . "languages",
			defaultLocale: (string) $this->getConfig()->get("language", "en_US")
		);
		$registry = new PortalRegistry(new Config($this->getDataFolder() . "portals.yml", Config::YAML));
		$editor = new Editor($registry, $translator, (int) $this->getConfig()->get("max-canvas-blocks", 4096));
		$this->portalCommand = new PortalCommand($registry, $editor, $translator);

		$plugins = $this->getServer()->getPluginManager();
		$plugins->registerEvents(new EditListener($this, $editor), $this);
		$plugins->registerEvents(new PortalListener($this, $registry, $editor), $this);

		//chunk reloads and block updates wipe the fake blocks
		$this->getScheduler()->scheduleRepeatingTask(new ClosureTask(function() use ($editor) : void {
			foreach ($this->getServer()->getOnlinePlayers() as $player) {
				$editor->render($player);
			}
		}), 20);
	}

	public function onCommand(CommandSender $sender, Command $command, string $label, array $args) : bool {
		return $this->portalCommand->execute($sender, $command, array_values($args));
	}
}

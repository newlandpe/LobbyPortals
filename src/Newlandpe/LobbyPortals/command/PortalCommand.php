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

namespace Newlandpe\LobbyPortals\command;

use Newlandpe\Language\TranslatorInterface;
use Newlandpe\LobbyPortals\edit\Editor;
use Newlandpe\LobbyPortals\Main;
use Newlandpe\LobbyPortals\portal\Canvas;
use Newlandpe\LobbyPortals\portal\Portal;
use Newlandpe\LobbyPortals\portal\PortalRegistry;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;

final class PortalCommand extends Command implements PluginOwned {
	public function __construct(
		private Main $plugin,
		private PortalRegistry $registry,
		private Editor $editor,
		private TranslatorInterface $translator
	) {
		parent::__construct(
			"portal",
			$translator->translate($translator->getDefaultLocale(), "messages.command_description"),
			"/portal <create|edit|command|mode|pos|remove|undo|done|delete|list>"
		);
		$this->setPermission("lobbyportals.command.admin");
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}

	/** @param list<string> $args */
	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool {
		$action = array_shift($args);
		$name = $args[0] ?? null;

		switch ($action) {
			case "list":
				$names = array_keys($this->registry->all());
				$sender->sendMessage(count($names) === 0
					? $this->translator->translateFor($sender, "messages.no_portals")
					: $this->translator->translateFor($sender, "messages.portal_list", ["list" => implode(", ", $names)]));
				return true;
			case "delete":
				if ($name === null || $this->registry->get($name) === null) {
					$sender->sendMessage($this->translator->translateFor($sender, "messages.not_found"));
					return true;
				}
				foreach ($sender->getServer()->getOnlinePlayers() as $player) {
					if ($this->editor->session($player)?->portal === $name) {
						$this->editor->stop($player);
					}
				}
				$this->registry->delete($name);
				$sender->sendMessage($this->translator->translateFor($sender, "messages.deleted"));
				return true;
			case "command":
				$portal = $name === null ? null : $this->registry->get($name);
				$runAs = $args[1] ?? "";
				$line = ltrim(implode(" ", array_slice($args, 2)), "/");
				if ($portal === null || ($runAs !== Portal::AS_PLAYER && $runAs !== Portal::AS_CONSOLE) || $line === "") {
					$sender->sendMessage($this->translator->translateFor($sender, "messages.command_usage"));
					return true;
				}
				$portal->runAs = $runAs;
				$portal->command = $line;
				$this->registry->save();
				$sender->sendMessage($this->translator->translateFor($sender, "messages.command_saved"));
				return true;
		}

		if (!$sender instanceof Player) {
			$sender->sendMessage($this->translator->translateFor($sender, "messages.in_game_only"));
			return true;
		}

		if ($action === "create" || $action === "edit") {
			if ($name === null || preg_match('/^[\p{L}\p{N}_-]{1,32}$/u', $name) !== 1) {
				$sender->sendMessage($this->translator->translateFor($sender, "messages.bad_name"));
				return true;
			}
			$portal = $this->registry->get($name);
			if ($action === "create") {
				if ($portal !== null) {
					$sender->sendMessage($this->translator->translateFor($sender, "messages.exists"));
					return true;
				}
				$portal = new Portal($name, $sender->getWorld()->getFolderName());
				$this->registry->add($portal);
			} elseif ($portal === null) {
				$sender->sendMessage($this->translator->translateFor($sender, "messages.not_found"));
				return true;
			}
			$this->editor->start($sender, $portal);
			$sender->sendMessage($this->translator->translateFor($sender, "messages.editing", ["name" => $name]));
			return true;
		}

		$session = $this->editor->session($sender);
		if ($session === null) {
			if ($action === null) {
				$sender->sendMessage($this->getUsage());
				return true;
			}
			$sender->sendMessage($this->translator->translateFor($sender, "messages.edit_first"));
			return true;
		}

		switch ($action) {
			case "mode":
				if ($name !== Canvas::WALL && $name !== Canvas::FILL) {
					$sender->sendMessage($this->translator->translateFor($sender, "messages.mode_usage"));
					return true;
				}
				$session->mode = $name;
				$sender->sendMessage($this->translator->translateFor($sender, "messages.mode_set", ["mode" => $name]));
				return true;
			case "pos":
				$sender->sendMessage($this->editor->select($sender, $sender->getPosition()->floor()));
				return true;
			case "remove":
				$session->removing = !$session->removing;
				$session->first = null;
				$this->editor->render($sender);
				$sender->sendMessage($this->translator->translateFor($sender, $session->removing ? "messages.remove_on" : "messages.remove_off"));
				return true;
			case "undo":
				$sender->sendMessage($this->translator->translateFor($sender, $this->editor->undo($sender) ? "messages.undone" : "messages.nothing_to_undo"));
				return true;
			case "done":
				$this->editor->stop($sender);
				$sender->sendMessage($this->translator->translateFor($sender, "messages.done"));
				return true;
			default:
				$sender->sendMessage($this->getUsage());
				return true;
		}
	}
}

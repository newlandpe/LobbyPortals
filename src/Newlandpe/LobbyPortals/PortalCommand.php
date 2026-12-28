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

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

final class PortalCommand {
	public function __construct(private PortalRegistry $registry, private Editor $editor){}

	/** @param list<string> $args */
	public function execute(CommandSender $sender, Command $command, array $args) : bool {
		$action = array_shift($args);
		$name = $args[0] ?? null;

		switch ($action) {
			case "list":
				$names = array_keys($this->registry->all());
				$sender->sendMessage(count($names) === 0 ? "Порталів немає" : "Портали: " . implode(", ", $names));
				return true;
			case "delete":
				if ($name === null || $this->registry->get($name) === null) {
					$sender->sendMessage("Такого порталу немає");
					return true;
				}
				foreach ($sender->getServer()->getOnlinePlayers() as $player) {
					if ($this->editor->session($player)?->portal === $name) {
						$this->editor->stop($player);
					}
				}
				$this->registry->delete($name);
				$sender->sendMessage("Портал видалено");
				return true;
			case "command":
				$portal = $name === null ? null : $this->registry->get($name);
				$runAs = $args[1] ?? "";
				$line = ltrim(implode(" ", array_slice($args, 2)), "/");
				if ($portal === null || ($runAs !== Portal::AS_PLAYER && $runAs !== Portal::AS_CONSOLE) || $line === "") {
					$sender->sendMessage("/portal command <назва> <player|console> <команда з {player}>");
					return true;
				}
				$portal->runAs = $runAs;
				$portal->command = $line;
				$this->registry->save();
				$sender->sendMessage("Команду збережено");
				return true;
		}

		if (!$sender instanceof Player) {
			$sender->sendMessage("Ця дія доступна лише в грі");
			return true;
		}

		if ($action === "create" || $action === "edit") {
			if ($name === null || preg_match('/^[\p{L}\p{N}_-]{1,32}$/u', $name) !== 1) {
				$sender->sendMessage("Назва: 1–32 літери, цифри, _ або -");
				return true;
			}
			$portal = $this->registry->get($name);
			if ($action === "create") {
				if ($portal !== null) {
					$sender->sendMessage("Такий портал уже є");
					return true;
				}
				$portal = new Portal($name, $sender->getWorld()->getFolderName());
				$this->registry->add($portal);
			} elseif ($portal === null) {
				$sender->sendMessage("Такого порталу немає");
				return true;
			}
			$this->editor->start($sender, $portal);
			$sender->sendMessage("Редагування «{$name}»: зламайте два блоки (вони не зникнуть), потім /portal done");
			return true;
		}

		$session = $this->editor->session($sender);
		if ($session === null) {
			if ($action === null) {
				return false;
			}
			$sender->sendMessage("Спочатку: /portal edit <назва>");
			return true;
		}

		switch ($action) {
			case "mode":
				if ($name !== Canvas::WALL && $name !== Canvas::FILL) {
					$sender->sendMessage("/portal mode <wall|fill>");
					return true;
				}
				$session->mode = $name;
				$sender->sendMessage("Режим: $name");
				return true;
			case "pos":
				$sender->sendMessage($this->editor->select($sender, $sender->getPosition()->floor()));
				return true;
			case "remove":
				$session->removing = !$session->removing;
				$session->first = null;
				$this->editor->render($sender);
				$sender->sendMessage($session->removing ? "Видалення: зламайте блок полотна" : "Режим видалення вимкнено");
				return true;
			case "undo":
				$sender->sendMessage($this->editor->undo($sender) ? "Останнє полотно прибрано" : "Нема що прибирати");
				return true;
			case "done":
				$this->editor->stop($sender);
				$sender->sendMessage("Редагування завершено");
				return true;
			default:
				return false;
		}
	}
}

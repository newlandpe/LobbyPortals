<?php

declare(strict_types=1);

namespace Newlandpe\LobbyPortals;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\Config;

final class Main extends PluginBase {
	private PortalCommand $portalCommand;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$registry = new PortalRegistry(new Config($this->getDataFolder() . "portals.yml", Config::YAML));
		$editor = new Editor($registry, (int) $this->getConfig()->get("max-canvas-blocks", 4096));
		$this->portalCommand = new PortalCommand($registry, $editor);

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

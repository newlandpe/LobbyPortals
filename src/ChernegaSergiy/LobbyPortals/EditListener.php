<?php

declare(strict_types=1);

namespace ChernegaSergiy\LobbyPortals;

use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerQuitEvent;

final class EditListener implements Listener{
	public function __construct(private Editor $editor){}

	public function onInteract(PlayerInteractEvent $event) : void{
		$player = $event->getPlayer();
		$session = $this->editor->session($player);
		if($session === null || $event->getAction() !== PlayerInteractEvent::RIGHT_CLICK_BLOCK){
			return;
		}
		$event->cancel();

		//holding the button repeats the event
		$pos = $event->getBlock()->getPosition();
		$tap = "{$pos->x}:{$pos->y}:{$pos->z}";
		$now = microtime(true);
		if($tap === $session->lastTap && $now - $session->lastTapTime < 0.5){
			return;
		}
		$session->lastTap = $tap;
		$session->lastTapTime = $now;

		$player->sendMessage($this->editor->select($player, $pos));
	}

	public function onBreak(BlockBreakEvent $event) : void{
		if($this->editor->session($event->getPlayer()) !== null){
			$event->cancel();
		}
	}

	public function onQuit(PlayerQuitEvent $event) : void{
		$this->editor->stop($event->getPlayer());
	}
}

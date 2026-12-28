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

namespace Newlandpe\LobbyPortals\edit;

use Newlandpe\Language\TranslatorInterface;
use Newlandpe\LobbyPortals\portal\Canvas;
use Newlandpe\LobbyPortals\portal\Portal;
use Newlandpe\LobbyPortals\portal\PortalRegistry;
use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\network\mcpe\protocol\types\BlockPosition;
use pocketmine\network\mcpe\protocol\UpdateBlockPacket;
use pocketmine\player\Player;
use pocketmine\world\World;

final class Editor {
	/** @var array<int, EditSession> player id => session */
	private array $sessions = [];

	public function __construct(private PortalRegistry $registry, private TranslatorInterface $translator, private int $maxBlocks) {}

	public function session(Player $player) : ?EditSession {
		return $this->sessions[$player->getId()] ?? null;
	}

	public function start(Player $player, Portal $portal) : void {
		$this->stop($player);
		$this->sessions[$player->getId()] = new EditSession($portal->name);
		$this->render($player);
	}

	public function stop(Player $player) : void {
		$session = $this->session($player);
		if ($session === null) {
			return;
		}
		$portal = $this->registry->get($session->portal);
		if ($portal !== null && $player->getWorld()->getFolderName() === $portal->world) {
			$this->restore($player, $session->shown);
		}
		unset($this->sessions[$player->getId()]);
	}

	/** Handles a selected block and returns a message for the player */
	public function select(Player $player, Vector3 $pos) : string {
		$session = $this->session($player);
		$portal = $session === null ? null : $this->registry->get($session->portal);
		if ($session === null || $portal === null) {
			return $this->translator->translateFor($player, "messages.edit_first");
		}
		if ($player->getWorld()->getFolderName() !== $portal->world) {
			return $this->translator->translateFor($player, "messages.wrong_world", ["world" => $portal->world]);
		}

		if ($session->removing) {
			if (!$portal->removeCanvasAt(World::blockHash($pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ()))) {
				return $this->translator->translateFor($player, "messages.no_canvas");
			}
			$this->registry->save();
			$this->render($player);
			return $this->translator->translateFor($player, "messages.canvas_removed");
		}

		if ($session->first === null) {
			$session->first = $pos->floor();
			$this->render($player);
			return $this->translator->translateFor($player, "messages.first_point");
		}

		$canvas = new Canvas($session->first, $pos, $session->mode);
		$session->first = null;
		$message = $this->addCanvas($player, $portal, $canvas);
		$this->render($player);
		return $message;
	}

	private function addCanvas(Player $player, Portal $portal, Canvas $canvas) : string {
		if ($canvas->size() > $this->maxBlocks) {
			return $this->translator->translateFor($player, "messages.too_big", ["size" => $canvas->size(), "limit" => $this->maxBlocks]);
		}
		$own = $portal->blocks();
		$new = 0;
		foreach ($canvas->blocks() as $hash) {
			$other = $this->registry->at($portal->world, $hash);
			if ($other !== null && $other !== $portal) {
				return $this->translator->translateFor($player, "messages.overlap", ["name" => $other->name]);
			}
			if (!isset($own[$hash])) {
				$new++;
			}
		}
		if ($new === 0) {
			return $this->translator->translateFor($player, "messages.duplicate");
		}
		$portal->canvases[] = $canvas;
		$this->registry->save();
		return $this->translator->translateFor($player, "messages.canvas_added", ["count" => $new]);
	}

	public function undo(Player $player) : bool {
		$session = $this->session($player);
		$portal = $session === null ? null : $this->registry->get($session->portal);
		if ($portal === null || count($portal->canvases) === 0) {
			return false;
		}
		array_pop($portal->canvases);
		$this->registry->save();
		$this->render($player);
		return true;
	}

	/** Redraws the preview: own blocks lime, foreign red, first point yellow */
	public function render(Player $player) : void {
		$session = $this->session($player);
		$portal = $session === null ? null : $this->registry->get($session->portal);
		if ($session === null || $portal === null || $player->getWorld()->getFolderName() !== $portal->world) {
			return;
		}

		$glass = fn(DyeColor $color) : Block => VanillaBlocks::STAINED_GLASS()->setColor($color);
		$wanted = [];
		foreach ($this->registry->all() as $other) {
			if ($other->world === $portal->world) {
				$block = $glass($other === $portal ? DyeColor::LIME : DyeColor::RED);
				foreach ($other->blocks() as $hash => $_) {
					$wanted[$hash] = $block;
				}
			}
		}
		$first = $session->first;
		if ($first !== null) {
			$wanted[World::blockHash($first->getFloorX(), $first->getFloorY(), $first->getFloorZ())] = $glass(DyeColor::YELLOW);
		}

		$this->restore($player, array_diff_key($session->shown, $wanted));
		$translator = TypeConverter::getInstance()->getBlockTranslator();
		$session->shown = [];
		foreach ($wanted as $hash => $block) {
			World::getBlockXYZ($hash, $x, $y, $z);
			$player->getNetworkSession()->sendDataPacket(UpdateBlockPacket::create(
				new BlockPosition($x, $y, $z),
				$translator->internalIdToNetworkId($block->getStateId()),
				UpdateBlockPacket::FLAG_NETWORK,
				UpdateBlockPacket::DATA_LAYER_NORMAL
			));
			$session->shown[$hash] = true;
		}
	}

	/** @param array<int, true> $hashes */
	private function restore(Player $player, array $hashes) : void {
		$world = $player->getWorld();
		$positions = [];
		foreach ($hashes as $hash => $_) {
			World::getBlockXYZ($hash, $x, $y, $z);
			if ($world->isChunkLoaded($x >> 4, $z >> 4)) {
				$positions[] = new Vector3($x, $y, $z);
			}
		}
		foreach ($world->createBlockUpdatePackets($positions) as $packet) {
			$player->getNetworkSession()->sendDataPacket($packet);
		}
	}
}

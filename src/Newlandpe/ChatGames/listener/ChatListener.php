<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\listener;

use Newlandpe\ChatGames\Main;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChatEvent;

final class ChatListener implements Listener {

	public function __construct(
		private readonly Main $plugin
	) {}

	/** @priority HIGH */
	public function onPlayerChat(PlayerChatEvent $event) : void {
		if ($this->plugin->getGameManager()->handleChat($event->getPlayer(), $event->getMessage())) {
			$event->cancel();
		}
	}
}

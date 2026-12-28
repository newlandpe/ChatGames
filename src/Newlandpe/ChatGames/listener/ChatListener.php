<?php

/*
 *
 *   ____ _           _    ____
 *  / ___| |__   __ _| |_ / ___| __ _ _ __ ___   ___  ___
 * | |   | '_ \ / _` | __| |  _ / _` | '_ ` _ \ / _ \/ __|
 * | |___| | | | (_| | |_| |_| | (_| | | | | | |  __/\__ \
 *  \____|_| |_|\__,_|\__|\____|\__,_|_| |_| |_|\___||___/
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

<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\event;

use Newlandpe\ChatGames\game\Challenge;
use pocketmine\event\Event;

/** Base event for all chat game lifecycle events. */
abstract class ChatGameEvent extends Event {

	public function __construct(
		private readonly Challenge $challenge
	) {}

	public function getChallenge() : Challenge {
		return $this->challenge;
	}
}

<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\event;

use Newlandpe\ChatGames\game\Challenge;

/** Called when an active chat game round is stopped before completion. */
final class ChatGameCancelEvent extends ChatGameEvent {

	public function __construct(
		Challenge $challenge,
		private readonly string $reason
	) {
		parent::__construct($challenge);
	}

	public function getReason() : string {
		return $this->reason;
	}
}

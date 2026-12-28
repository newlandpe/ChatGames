<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\event;

use Newlandpe\ChatGames\game\Challenge;
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use function max;

/** Called before a new chat game round starts. */
final class ChatGameStartEvent extends ChatGameEvent implements Cancellable {
	use CancellableTrait;

	public function __construct(
		Challenge $challenge,
		private int $timeout
	) {
		parent::__construct($challenge);
	}

	public function getTimeout() : int {
		return $this->timeout;
	}

	public function setTimeout(int $timeout) : void {
		$this->timeout = max(1, $timeout);
	}
}

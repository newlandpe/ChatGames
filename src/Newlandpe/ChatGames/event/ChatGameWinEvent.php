<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\event;

use Newlandpe\ChatGames\game\Challenge;
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\player\Player;
use function max;

/** Called when a player submits a correct answer for the active chat game round. */
final class ChatGameWinEvent extends ChatGameEvent implements Cancellable {
	use CancellableTrait;

	/**
	 * @param list<string> $rewardCommands
	 */
	public function __construct(
		Challenge $challenge,
		private readonly Player $winner,
		private readonly string $answer,
		private readonly float $elapsedSeconds,
		private float $rewardAmount,
		private array $rewardCommands
	) {
		parent::__construct($challenge);
	}

	public function getWinner() : Player {
		return $this->winner;
	}

	public function getAnswer() : string {
		return $this->answer;
	}

	public function getElapsedSeconds() : float {
		return $this->elapsedSeconds;
	}

	public function getRewardAmount() : float {
		return $this->rewardAmount;
	}

	public function setRewardAmount(float $amount) : void {
		$this->rewardAmount = max(0.0, $amount);
	}

	/**
	 * @return list<string>
	 */
	public function getRewardCommands() : array {
		return $this->rewardCommands;
	}

	/**
	 * @param list<string> $commands
	 */
	public function setRewardCommands(array $commands) : void {
		$this->rewardCommands = $commands;
	}
}

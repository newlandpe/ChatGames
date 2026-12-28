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

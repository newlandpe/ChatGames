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

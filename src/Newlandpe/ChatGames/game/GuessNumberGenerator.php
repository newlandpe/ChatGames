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

namespace Newlandpe\ChatGames\game;

use function mt_rand;

final class GuessNumberGenerator implements ChallengeGenerator {

	/**
	 * @param array{int, int} $range [min, max]
	 */
	public function __construct(
		private readonly array $range,
		private readonly string $defaultLocale
	) {}

	public function getType() : GameType {
		return GameType::GUESS_NUMBER;
	}

	public function generate() : Challenge {
		$min = $this->range[0];
		$max = $this->range[1];
		$target = (string) mt_rand($min, $max);

		return new Challenge(
			GameType::GUESS_NUMBER,
			"messages.prompt.guess_number",
			$this->defaultLocale,
			[$this->defaultLocale => [
				"min" => (string) $min,
				"max" => (string) $max,
			]],
			[$this->defaultLocale => [$target]],
			[$this->defaultLocale => $target]
		);
	}
}

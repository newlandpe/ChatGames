<?php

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

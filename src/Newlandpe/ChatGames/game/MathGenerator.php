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

final class MathGenerator implements ChallengeGenerator {

	/**
	 * @param array{int, int}           $additionRange
	 * @param array{int, int}           $subtractionRange
	 * @param array{int, int, int, int} $multiplicationRanges [minA, maxA, minB, maxB]
	 */
	public function __construct(
		private readonly array $additionRange,
		private readonly array $subtractionRange,
		private readonly array $multiplicationRanges,
		private readonly string $defaultLocale
	) {}

	public function getType() : GameType {
		return GameType::MATH;
	}

	public function generate() : Challenge {
		$operation = mt_rand(0, 2);
		switch ($operation) {
			case 0:
				$a = mt_rand($this->additionRange[0], $this->additionRange[1]);
				$b = mt_rand($this->additionRange[0], $this->additionRange[1]);
				$expression = "$a + $b";
				$answer = (string) ($a + $b);
				break;
			case 1:
				$a = mt_rand($this->subtractionRange[0], $this->subtractionRange[1]);
				$b = mt_rand($this->subtractionRange[0], $this->subtractionRange[1]);
				if ($a < $b) {
					[$a, $b] = [$b, $a];
				}
				$expression = "$a - $b";
				$answer = (string) ($a - $b);
				break;
			default:
				$a = mt_rand($this->multiplicationRanges[0], $this->multiplicationRanges[1]);
				$b = mt_rand($this->multiplicationRanges[2], $this->multiplicationRanges[3]);
				$expression = "$a × $b";
				$answer = (string) ($a * $b);
				break;
		}

		return new Challenge(
			GameType::MATH,
			"messages.prompt.math",
			$this->defaultLocale,
			[$this->defaultLocale => ["expression" => $expression]],
			[$this->defaultLocale => [$answer]],
			[$this->defaultLocale => $answer]
		);
	}
}

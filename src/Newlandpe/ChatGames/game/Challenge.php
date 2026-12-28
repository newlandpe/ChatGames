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

use function mb_strtolower;
use function trim;

/**
 * Immutable representation of an active chat game round with per-locale prompts and answers.
 */
final class Challenge {

	/**
	 * @param array<string, array<string, string>> $promptArgsByLocale
	 * @param array<string, list<string>>          $answersByLocale
	 * @param array<string, string>                $displayAnswerByLocale
	 */
	public function __construct(
		private readonly GameType $type,
		private readonly string $promptKey,
		private readonly string $defaultLocale,
		private readonly array $promptArgsByLocale,
		private readonly array $answersByLocale,
		private readonly array $displayAnswerByLocale
	) {}

	public function getType() : GameType {
		return $this->type;
	}

	public function getPromptKey() : string {
		return $this->promptKey;
	}

	/**
	 * @return array<string, string>
	 */
	public function getPromptArgs(string $locale) : array {
		return $this->promptArgsByLocale[$locale] ?? $this->promptArgsByLocale[$this->defaultLocale] ?? [];
	}

	/**
	 * @return list<string>
	 */
	public function getAcceptedAnswers(string $locale) : array {
		return $this->answersByLocale[$locale] ?? $this->answersByLocale[$this->defaultLocale] ?? [];
	}

	public function getDisplayAnswer(string $locale) : string {
		return $this->displayAnswerByLocale[$locale] ?? $this->displayAnswerByLocale[$this->defaultLocale] ?? "";
	}

	public function matches(string $input, string $locale) : bool {
		$normalized = mb_strtolower(trim($input), "UTF-8");
		if ($normalized === "") {
			return false;
		}

		foreach ($this->getAcceptedAnswers($locale) as $expected) {
			if ($normalized === mb_strtolower(trim($expected), "UTF-8")) {
				return true;
			}
		}

		return false;
	}
}

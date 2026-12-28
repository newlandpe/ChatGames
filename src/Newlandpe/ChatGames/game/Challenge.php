<?php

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

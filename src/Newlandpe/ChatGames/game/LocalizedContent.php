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

use Newlandpe\Language\Language;
use function array_keys;
use function array_map;
use function count;
use function in_array;
use function is_array;
use function is_int;
use function is_numeric;
use function is_string;
use function trim;

/**
 * Holds localized word lists and quiz definitions loaded from language files.
 */
final class LocalizedContent {

	/** @var list<string> */
	private array $locales = [];

	private string $defaultLocale;

	/** @var array<string, array<string, string>> locale => [wordId => word] */
	private array $words = [];

	/** @var array<string, array<string, array{question: string, answers: list<string>, params: array<string, array{int, int}>}>> */
	private array $quizzes = [];

	/**
	 * @param Language[] $languages
	 */
	public function __construct(array $languages, string $defaultLocale = "en_US") {
		foreach ($languages as $language) {
			$locale = $language->getLocale();
			$this->locales[] = $locale;
			$data = $language->getTranslations();
			$content = $data["content"] ?? null;
			if (!is_array($content)) {
				continue;
			}

			$rawWords = $content["words"] ?? null;
			if (is_array($rawWords)) {
				foreach ($rawWords as $wordId => $word) {
					if (is_string($word)) {
						$trimmed = trim($word);
						if ($trimmed !== "") {
							$this->words[$locale][(string) $wordId] = $trimmed;
						}
					}
				}
			}

			$rawQuizzes = $content["quizzes"] ?? null;
			if (is_array($rawQuizzes)) {
				foreach ($rawQuizzes as $quizId => $entry) {
					if (!is_array($entry)) {
						continue;
					}
					$parsed = self::parseQuiz($entry);
					if ($parsed !== null) {
						$this->quizzes[$locale][(string) $quizId] = $parsed;
					}
				}
			}
		}

		if ($this->locales !== [] && !in_array($defaultLocale, $this->locales, true)) {
			$this->defaultLocale = $this->locales[0];
		} else {
			$this->defaultLocale = $defaultLocale;
		}
	}

	/**
	 * @param array<mixed, mixed> $entry
	 * @return array{question: string, answers: list<string>, params: array<string, array{int, int}>}|null
	 */
	private static function parseQuiz(array $entry) : ?array {
		$question = $entry["question"] ?? null;
		$rawAnswers = $entry["answers"] ?? null;
		if (!is_string($question) || !is_array($rawAnswers)) {
			return null;
		}

		$question = trim($question);
		if ($question === "") {
			return null;
		}

		/** @var list<string> $answers */
		$answers = [];
		foreach ($rawAnswers as $answer) {
			if (is_string($answer) || is_int($answer)) {
				$trimmed = trim((string) $answer);
				if ($trimmed !== "") {
					$answers[] = $trimmed;
				}
			}
		}
		if ($answers === []) {
			return null;
		}

		/** @var array<string, array{int, int}> $params */
		$params = [];
		$rawParams = $entry["params"] ?? null;
		if (is_array($rawParams)) {
			foreach ($rawParams as $name => $bounds) {
				if (!is_string($name) || !is_array($bounds) || count($bounds) < 2) {
					continue;
				}
				$min = $bounds[0] ?? null;
				$max = $bounds[1] ?? null;
				if (!is_numeric($min) || !is_numeric($max)) {
					continue;
				}
				$minInt = (int) $min;
				$maxInt = (int) $max;
				if ($maxInt < $minInt) {
					[$minInt, $maxInt] = [$maxInt, $minInt];
				}
				$params[$name] = [$minInt, $maxInt];
			}
		}

		return [
			"question" => $question,
			"answers" => $answers,
			"params" => $params,
		];
	}

	/**
	 * @return list<string>
	 */
	public function getLocales() : array {
		return $this->locales;
	}

	public function getDefaultLocale() : string {
		return $this->defaultLocale;
	}

	/**
	 * @return list<string>
	 */
	public function getWordIds() : array {
		return array_map("strval", array_keys($this->words[$this->defaultLocale] ?? []));
	}

	public function getWord(string $locale, string $wordId) : ?string {
		return $this->words[$locale][$wordId] ?? $this->words[$this->defaultLocale][$wordId] ?? null;
	}

	/**
	 * @return list<string>
	 */
	public function getQuizIds() : array {
		return array_map("strval", array_keys($this->quizzes[$this->defaultLocale] ?? []));
	}

	/**
	 * @return array{question: string, answers: list<string>, params: array<string, array{int, int}>}|null
	 */
	public function getQuiz(string $locale, string $quizId) : ?array {
		return $this->quizzes[$locale][$quizId] ?? $this->quizzes[$this->defaultLocale][$quizId] ?? null;
	}
}

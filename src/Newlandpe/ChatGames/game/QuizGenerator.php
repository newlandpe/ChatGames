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

use function array_keys;
use function array_values;
use function count;
use function mt_rand;
use function str_replace;

final class QuizGenerator implements ChallengeGenerator {

	private ?string $lastQuizId = null;

	public function __construct(
		private readonly LocalizedContent $content
	) {}

	public function getType() : GameType {
		return GameType::QUIZ;
	}

	public function generate() : ?Challenge {
		$ids = $this->content->getQuizIds();
		if ($ids === []) {
			return null;
		}

		$candidates = $ids;
		if (count($ids) > 1 && $this->lastQuizId !== null) {
			$filtered = [];
			foreach ($ids as $id) {
				if ($id !== $this->lastQuizId) {
					$filtered[] = $id;
				}
			}
			if ($filtered !== []) {
				$candidates = $filtered;
			}
		}

		$quizId = $candidates[mt_rand(0, count($candidates) - 1)];
		$this->lastQuizId = $quizId;

		$defaultLocale = $this->content->getDefaultLocale();
		$defaultQuiz = $this->content->getQuiz($defaultLocale, $quizId);
		if ($defaultQuiz === null) {
			return null;
		}

		/** @var array<string, string> $rolledParams */
		$rolledParams = [];
		foreach ($defaultQuiz["params"] as $name => $bounds) {
			$rolledParams["{" . $name . "}"] = (string) mt_rand($bounds[0], $bounds[1]);
		}

		/** @var array<string, array<string, string>> $promptArgs */
		$promptArgs = [];
		/** @var array<string, list<string>> $answersByLocale */
		$answersByLocale = [];
		/** @var array<string, string> $displayByLocale */
		$displayByLocale = [];

		foreach ($this->content->getLocales() as $locale) {
			$quiz = $this->content->getQuiz($locale, $quizId);
			if ($quiz === null) {
				continue;
			}

			$question = $rolledParams === []
				? $quiz["question"]
				: str_replace(array_keys($rolledParams), array_values($rolledParams), $quiz["question"]);

			/** @var list<string> $answers */
			$answers = [];
			foreach ($quiz["answers"] as $rawAnswer) {
				$answers[] = $rolledParams === []
					? $rawAnswer
					: str_replace(array_keys($rolledParams), array_values($rolledParams), $rawAnswer);
			}

			$promptArgs[$locale] = ["question" => $question];
			$answersByLocale[$locale] = $answers;
			$displayByLocale[$locale] = $answers[0];
		}

		if ($answersByLocale === []) {
			return null;
		}

		return new Challenge(
			GameType::QUIZ,
			"messages.prompt.quiz",
			$defaultLocale,
			$promptArgs,
			$answersByLocale,
			$displayByLocale
		);
	}
}

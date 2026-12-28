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

use function array_shift;
use function array_unique;
use function count;
use function implode;
use function mb_str_split;
use function mt_rand;
use function shuffle;

final class WordScrambleGenerator implements ChallengeGenerator {

	private ?string $lastWordId = null;

	public function __construct(
		private readonly LocalizedContent $content
	) {}

	public function getType() : GameType {
		return GameType::WORD_SCRAMBLE;
	}

	public function generate() : ?Challenge {
		$defaultLocale = $this->content->getDefaultLocale();
		/** @var list<string> $ids */
		$ids = [];
		foreach ($this->content->getWordIds() as $id) {
			$word = $this->content->getWord($defaultLocale, $id);
			if ($word !== null && self::canScramble($word)) {
				$ids[] = $id;
			}
		}

		if ($ids === []) {
			return null;
		}

		$candidates = $ids;
		if (count($ids) > 1 && $this->lastWordId !== null) {
			$filtered = [];
			foreach ($ids as $id) {
				if ($id !== $this->lastWordId) {
					$filtered[] = $id;
				}
			}
			if ($filtered !== []) {
				$candidates = $filtered;
			}
		}

		$wordId = $candidates[mt_rand(0, count($candidates) - 1)];
		$this->lastWordId = $wordId;

		/** @var array<string, array<string, string>> $promptArgs */
		$promptArgs = [];
		/** @var array<string, list<string>> $answers */
		$answers = [];
		/** @var array<string, string> $display */
		$display = [];

		foreach ($this->content->getLocales() as $locale) {
			$word = $this->content->getWord($locale, $wordId);
			if ($word === null) {
				continue;
			}
			$promptArgs[$locale] = ["scrambled" => self::scramble($word)];
			$answers[$locale] = [$word];
			$display[$locale] = $word;
		}

		if ($answers === []) {
			return null;
		}

		return new Challenge(
			GameType::WORD_SCRAMBLE,
			"messages.prompt.word_scramble",
			$defaultLocale,
			$promptArgs,
			$answers,
			$display
		);
	}

	private static function canScramble(string $word) : bool {
		$chars = mb_str_split($word, 1, "UTF-8");
		return count(array_unique($chars)) >= 2;
	}

	private static function scramble(string $word) : string {
		$chars = mb_str_split($word, 1, "UTF-8");
		if (count(array_unique($chars)) < 2) {
			return $word;
		}

		for ($attempt = 0; $attempt < 16; $attempt++) {
			$shuffled = $chars;
			shuffle($shuffled);
			$result = implode("", $shuffled);
			if ($result !== $word) {
				return $result;
			}
		}

		$rotated = $chars;
		$first = array_shift($rotated);
		if ($first !== null) {
			$rotated[] = $first;
		}
		return implode("", $rotated);
	}
}

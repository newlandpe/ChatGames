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

namespace Newlandpe\ChatGames\manager;

use Newlandpe\ChatGames\game\GameType;
use pocketmine\utils\Config;
use function is_array;
use function is_bool;
use function is_numeric;
use function is_string;
use function max;
use function trim;

final class ConfigManager {

	public function __construct(
		private readonly Config $config
	) {}

	public function getDefaultLanguage() : string {
		$value = $this->config->get("language", "en_US");
		return is_string($value) && trim($value) !== "" ? trim($value) : "en_US";
	}

	public function getInterval() : int {
		return max(5, $this->getInt("interval", 300));
	}

	public function getTimeout() : int {
		return max(5, $this->getInt("timeout", 60));
	}

	public function getMinPlayers() : int {
		return max(1, $this->getInt("min_players", 2));
	}

	public function shouldHideWinningMessage() : bool {
		$value = $this->config->get("hide_winning_message", false);
		return is_bool($value) ? $value : false;
	}

	public function getEconomyChoice() : string {
		$value = $this->config->getNested("rewards.economy", "auto");
		return is_string($value) && trim($value) !== "" ? trim($value) : "auto";
	}

	public function getEconomyBackend() : string {
		$value = $this->config->getNested("rewards.economy_backend", "");
		return is_string($value) ? trim($value) : "";
	}

	public function getCurrencySymbol() : string {
		$value = $this->config->getNested("rewards.currency_symbol", "$");
		return is_string($value) ? $value : "$";
	}

	public function getMinMoney() : float {
		return max(0.0, $this->getNestedFloat("rewards.money.min", 50.0));
	}

	public function getMaxMoney() : float {
		$min = $this->getMinMoney();
		return max($min, $this->getNestedFloat("rewards.money.max", 150.0));
	}

	/**
	 * @return list<string>
	 */
	public function getRewardCommands() : array {
		$raw = $this->config->getNested("rewards.commands", []);
		if (!is_array($raw)) {
			return [];
		}

		/** @var list<string> $commands */
		$commands = [];
		foreach ($raw as $entry) {
			if (is_string($entry)) {
				$trimmed = trim($entry);
				if ($trimmed !== "") {
					$commands[] = $trimmed;
				}
			}
		}
		return $commands;
	}

	public function isGameEnabled(GameType $type) : bool {
		$value = $this->config->getNested("games." . $type->value . ".enabled", true);
		return is_bool($value) ? $value : true;
	}

	public function getGameWeight(GameType $type) : int {
		return max(0, $this->getNestedInt("games." . $type->value . ".weight", 1));
	}

	/**
	 * @return array{int, int}
	 */
	public function getMathAdditionRange() : array {
		return $this->getRange("games.math.addition.min", "games.math.addition.max", 10, 250);
	}

	/**
	 * @return array{int, int}
	 */
	public function getMathSubtractionRange() : array {
		return $this->getRange("games.math.subtraction.min", "games.math.subtraction.max", 10, 250);
	}

	/**
	 * @return array{int, int, int, int}
	 */
	public function getMathMultiplicationRanges() : array {
		[$minA, $maxA] = $this->getRange("games.math.multiplication.min_a", "games.math.multiplication.max_a", 2, 20);
		[$minB, $maxB] = $this->getRange("games.math.multiplication.min_b", "games.math.multiplication.max_b", 2, 50);
		return [$minA, $maxA, $minB, $maxB];
	}

	/**
	 * @return array{int, int}
	 */
	public function getGuessRange() : array {
		return $this->getRange("games.guess_number.min", "games.guess_number.max", 1, 20);
	}

	private function getInt(string $key, int $default) : int {
		$value = $this->config->get($key, $default);
		return is_numeric($value) ? (int) $value : $default;
	}

	private function getNestedInt(string $key, int $default) : int {
		$value = $this->config->getNested($key, $default);
		return is_numeric($value) ? (int) $value : $default;
	}

	private function getNestedFloat(string $key, float $default) : float {
		$value = $this->config->getNested($key, $default);
		return is_numeric($value) ? (float) $value : $default;
	}

	/**
	 * @return array{int, int}
	 */
	private function getRange(string $minKey, string $maxKey, int $defaultMin, int $defaultMax) : array {
		$min = $this->getNestedInt($minKey, $defaultMin);
		$max = $this->getNestedInt($maxKey, $defaultMax);
		if ($max < $min) {
			return [$max, $min];
		}
		return [$min, $max];
	}
}

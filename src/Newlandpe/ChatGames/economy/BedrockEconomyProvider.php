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

namespace Newlandpe\ChatGames\economy;

use Closure;
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use pocketmine\player\Player;
use function intdiv;
use function round;

/** Asynchronous: invokes the callback after the database query completes. */
final class BedrockEconomyProvider implements EconomyProvider {

	public function getDecimals() : int {
		return BedrockEconomy::getInstance()->getCurrency()->decimals ? 2 : 0;
	}

	public function addMoney(Player $player, float $amount, Closure $callback) : void {
		$cents = (int) round($amount * 100);
		BedrockEconomyAPI::CLOSURE()->add(
			$player->getXuid(),
			$player->getName(),
			intdiv($cents, 100),
			$cents % 100,
			static function() use ($callback) : void {
				$callback(true);
			},
			static function() use ($callback) : void {
				$callback(false);
			}
		);
	}
}

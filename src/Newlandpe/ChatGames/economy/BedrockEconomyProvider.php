<?php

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

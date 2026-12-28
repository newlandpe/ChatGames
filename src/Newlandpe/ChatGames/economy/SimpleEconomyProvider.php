<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\economy;

use AxolotlBucketLabs\SimpleEconomy\Main as SimpleEconomy;
use Closure;
use pocketmine\player\Player;

final class SimpleEconomyProvider implements EconomyProvider {

	public function getDecimals() : int {
		return 0;
	}

	public function addMoney(Player $player, float $amount, Closure $callback) : void {
		$callback(SimpleEconomy::getInstance()?->addMoney($player->getName(), (int) $amount) === true);
	}
}

<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\economy;

use Closure;
use onebone\economyapi\EconomyAPI;
use pocketmine\player\Player;

final class EconomyApiProvider implements EconomyProvider {

	public function getDecimals() : int {
		return 2;
	}

	public function addMoney(Player $player, float $amount, Closure $callback) : void {
		$callback(EconomyAPI::getInstance()->addMoney($player, $amount) === EconomyAPI::RET_SUCCESS);
	}
}

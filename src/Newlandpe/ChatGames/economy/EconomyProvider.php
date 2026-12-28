<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\economy;

use Closure;
use pocketmine\player\Player;

/** Adapter for a single economy plugin. */
interface EconomyProvider {

	/** Number of decimal digits supported by the economy backend. */
	public function getDecimals() : int;

	/** @param Closure(bool $success) : void $callback */
	public function addMoney(Player $player, float $amount, Closure $callback) : void;
}

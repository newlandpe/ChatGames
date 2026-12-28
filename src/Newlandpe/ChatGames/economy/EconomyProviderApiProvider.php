<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\economy;

use AxolotlBucketLabs\EconomyProviderAPI\EconomyProvider as Backend;
use AxolotlBucketLabs\EconomyProviderAPI\EconomyProviderAPI;
use Closure;
use pocketmine\player\Player;

final class EconomyProviderApiProvider implements EconomyProvider {

	private Backend $backend;

	public function __construct(string $backend) {
		EconomyProviderAPI::init();
		$this->backend = EconomyProviderAPI::getProvider($backend);
	}

	public function getDecimals() : int {
		return $this->backend->getName() === "EconomyAPI" ? 2 : 0;
	}

	public function addMoney(Player $player, float $amount, Closure $callback) : void {
		$this->backend->addMoney($player, $amount, $callback);
	}
}

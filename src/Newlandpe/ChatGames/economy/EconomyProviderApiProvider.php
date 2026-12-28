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

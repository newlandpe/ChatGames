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
use Newlandpe\ChatGames\game\GameType;
use pocketmine\console\ConsoleCommandSender;
use pocketmine\player\Player;
use pocketmine\Server;
use function max;
use function mt_rand;
use function number_format;
use function pow;
use function round;
use function str_replace;
use function trim;

final class RewardDispatcher {

	/**
	 * @param list<string> $commands
	 */
	public function __construct(
		private readonly Server $server,
		private readonly ?EconomyProvider $provider,
		private readonly float $minMoney,
		private readonly float $maxMoney,
		private readonly array $commands,
		private readonly string $currencySymbol
	) {}

	public function hasEconomy() : bool {
		return $this->provider !== null;
	}

	public function getCurrencySymbol() : string {
		return $this->currencySymbol;
	}

	/**
	 * @return list<string>
	 */
	public function getCommands() : array {
		return $this->commands;
	}

	public function rollMoneyAmount() : float {
		if ($this->provider === null || $this->maxMoney <= 0.0) {
			return 0.0;
		}

		$decimals = $this->provider->getDecimals();
		$scale = (int) pow(10, $decimals);
		$min = (int) round(max(0.0, $this->minMoney) * $scale);
		$max = (int) round(max($this->minMoney, $this->maxMoney) * $scale);
		if ($max <= $min) {
			return round($min / $scale, $decimals);
		}

		return round(mt_rand($min, $max) / $scale, $decimals);
	}

	public function formatAmount(float $amount) : string {
		$decimals = $this->provider?->getDecimals() ?? 0;
		if ($decimals === 0 || $amount === round($amount)) {
			return number_format($amount, 0, ".", "");
		}
		return number_format($amount, $decimals, ".", "");
	}

	/**
	 * @param list<string>            $commands
	 * @param Closure(bool) : void|null $onComplete
	 */
	public function dispatch(Player $player, float $amount, array $commands, GameType $type, ?Closure $onComplete = null) : void {
		$formatted = $this->formatAmount($amount);
		$console = new ConsoleCommandSender($this->server, $this->server->getLanguage());

		foreach ($commands as $command) {
			$line = trim(str_replace(
				["{player}", "{amount}", "{game}"],
				[$player->getName(), $formatted, $type->value],
				$command
			));
			if ($line !== "") {
				$this->server->dispatchCommand($console, $line);
			}
		}

		if ($amount > 0.0 && $this->provider !== null) {
			$this->provider->addMoney($player, $amount, $onComplete ?? static function(bool $success) : void {});
			return;
		}

		if ($onComplete !== null) {
			$onComplete(true);
		}
	}
}

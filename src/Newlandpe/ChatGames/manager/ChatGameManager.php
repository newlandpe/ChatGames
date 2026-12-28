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

use Newlandpe\ChatGames\economy\RewardDispatcher;
use Newlandpe\ChatGames\event\ChatGameCancelEvent;
use Newlandpe\ChatGames\event\ChatGameStartEvent;
use Newlandpe\ChatGames\event\ChatGameTimeoutEvent;
use Newlandpe\ChatGames\event\ChatGameWinEvent;
use Newlandpe\ChatGames\game\Challenge;
use Newlandpe\ChatGames\game\ChallengeGenerator;
use Newlandpe\ChatGames\game\GameType;
use Newlandpe\Language\LocaleResolverInterface;
use Newlandpe\Language\PluginTranslator;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\scheduler\ClosureTask;
use pocketmine\scheduler\TaskHandler;
use function count;
use function max;
use function microtime;
use function mt_rand;
use function number_format;

final class ChatGameManager {

	private ?Challenge $activeChallenge = null;
	private float $startedAt = 0.0;
	private ?TaskHandler $intervalTask = null;
	private ?TaskHandler $timeoutTask = null;

	/**
	 * @param array<string, ChallengeGenerator> $generators keyed by GameType value
	 */
	public function __construct(
		private readonly PluginBase $plugin,
		private ConfigManager $config,
		private PluginTranslator $translator,
		private LocaleResolverInterface $localeResolver,
		private RewardDispatcher $rewards,
		private array $generators
	) {}

	/**
	 * @param array<string, ChallengeGenerator> $generators keyed by GameType value
	 */
	public function configure(
		ConfigManager $config,
		PluginTranslator $translator,
		LocaleResolverInterface $localeResolver,
		RewardDispatcher $rewards,
		array $generators
	) : void {
		$this->config = $config;
		$this->translator = $translator;
		$this->localeResolver = $localeResolver;
		$this->rewards = $rewards;
		$this->generators = $generators;
	}

	public function startScheduler() : void {
		$this->stopScheduler();
		$intervalTicks = $this->config->getInterval() * 20;
		$this->intervalTask = $this->plugin->getScheduler()->scheduleDelayedRepeatingTask(
			new ClosureTask(function() : void {
				$this->startRound(null, true);
			}),
			$intervalTicks,
			$intervalTicks
		);
	}

	public function stopScheduler() : void {
		$this->intervalTask?->cancel();
		$this->intervalTask = null;
	}

	public function isRoundActive() : bool {
		return $this->activeChallenge !== null;
	}

	public function getActiveChallenge() : ?Challenge {
		return $this->activeChallenge;
	}

	/**
	 * @return list<GameType>
	 */
	public function getEnabledTypes() : array {
		/** @var list<GameType> $enabled */
		$enabled = [];
		foreach (GameType::cases() as $type) {
			if ($this->config->isGameEnabled($type) && isset($this->generators[$type->value])) {
				$enabled[] = $type;
			}
		}
		return $enabled;
	}

	public function resolveLocale(Player $player) : string {
		$locale = $this->localeResolver->resolve($player);
		if ($this->translator->hasLocale($locale)) {
			return $locale;
		}
		return $this->translator->getDefaultLocale();
	}

	public function startRound(?GameType $forcedType = null, bool $enforceMinPlayers = false) : bool {
		if ($this->activeChallenge !== null) {
			return false;
		}

		if ($enforceMinPlayers && count($this->plugin->getServer()->getOnlinePlayers()) < $this->config->getMinPlayers()) {
			return false;
		}

		$type = $forcedType ?? $this->pickWeightedType();
		if ($type === null) {
			return false;
		}

		$generator = $this->generators[$type->value] ?? null;
		if ($generator === null) {
			return false;
		}

		$challenge = $generator->generate();
		if ($challenge === null) {
			return false;
		}

		$event = new ChatGameStartEvent($challenge, $this->config->getTimeout());
		$event->call();
		if ($event->isCancelled()) {
			return false;
		}

		$timeout = max(1, $event->getTimeout());
		$this->activeChallenge = $challenge;
		$this->startedAt = microtime(true);

		$this->broadcastLocalized(function(string $locale) use ($challenge, $timeout) : string {
			$prompt = $this->translator->translate($locale, $challenge->getPromptKey(), $challenge->getPromptArgs($locale));
			return $this->translator->translate($locale, "messages.round.start", [
				"prefix" => $this->translator->translate($locale, "prefix"),
				"prompt" => $prompt,
				"timeout" => (string) $timeout,
			]);
		});

		$this->timeoutTask = $this->plugin->getScheduler()->scheduleDelayedTask(
			new ClosureTask(function() : void {
				$this->handleTimeout();
			}),
			$timeout * 20
		);

		return true;
	}

	public function stopActiveRound(string $reason = "command", bool $announce = true) : bool {
		$challenge = $this->activeChallenge;
		if ($challenge === null) {
			return false;
		}

		$this->clearActiveRound();

		$event = new ChatGameCancelEvent($challenge, $reason);
		$event->call();

		if ($announce) {
			$this->broadcastLocalized(function(string $locale) : string {
				return $this->translator->translate($locale, "messages.round.stopped", [
					"prefix" => $this->translator->translate($locale, "prefix"),
				]);
			});
		}

		return true;
	}

	/**
	 * Checks whether a chat message solves the active round.
	 * Returns true when the caller should cancel (hide) the chat message.
	 */
	public function handleChat(Player $player, string $message) : bool {
		$challenge = $this->activeChallenge;
		if ($challenge === null) {
			return false;
		}

		$winnerLocale = $this->resolveLocale($player);
		if (!$challenge->matches($message, $winnerLocale)) {
			return false;
		}

		$elapsed = max(0.0, microtime(true) - $this->startedAt);
		$rewardAmount = $this->rewards->rollMoneyAmount();
		$rewardCommands = $this->rewards->getCommands();

		$event = new ChatGameWinEvent(
			$challenge,
			$player,
			$message,
			$elapsed,
			$rewardAmount,
			$rewardCommands
		);
		$event->call();
		if ($event->isCancelled()) {
			return false;
		}

		$this->clearActiveRound();

		$finalAmount = $event->getRewardAmount();
		$finalCommands = $event->getRewardCommands();
		$formattedTime = number_format($elapsed, 1, ".", "");
		$formattedAmount = $this->rewards->formatAmount($finalAmount);
		$currency = $this->rewards->getCurrencySymbol();
		$winnerName = $player->getName();
		$hasMoney = $finalAmount > 0.0 && $this->rewards->hasEconomy();

		$this->rewards->dispatch($player, $finalAmount, $finalCommands, $challenge->getType());

		$this->broadcastLocalized(function(string $locale) use ($challenge, $winnerName, $formattedTime, $formattedAmount, $currency, $hasMoney) : string {
			$key = $hasMoney ? "messages.round.win_money" : "messages.round.win_no_money";
			return $this->translator->translate($locale, $key, [
				"prefix" => $this->translator->translate($locale, "prefix"),
				"player" => $winnerName,
				"time" => $formattedTime,
				"answer" => $challenge->getDisplayAnswer($locale),
				"currency" => $currency,
				"amount" => $formattedAmount,
			]);
		});

		return $this->config->shouldHideWinningMessage();
	}

	private function handleTimeout() : void {
		$challenge = $this->activeChallenge;
		if ($challenge === null) {
			return;
		}

		$this->clearActiveRound();

		$event = new ChatGameTimeoutEvent($challenge);
		$event->call();

		$this->broadcastLocalized(function(string $locale) use ($challenge) : string {
			return $this->translator->translate($locale, "messages.round.timeout", [
				"prefix" => $this->translator->translate($locale, "prefix"),
				"answer" => $challenge->getDisplayAnswer($locale),
			]);
		});
	}

	private function clearActiveRound() : void {
		$this->activeChallenge = null;
		$this->startedAt = 0.0;
		$this->timeoutTask?->cancel();
		$this->timeoutTask = null;
	}

	private function pickWeightedType() : ?GameType {
		$totalWeight = 0;
		/** @var list<array{GameType, int}> $entries */
		$entries = [];

		foreach ($this->getEnabledTypes() as $type) {
			$weight = $this->config->getGameWeight($type);
			if ($weight <= 0) {
				continue;
			}
			$totalWeight += $weight;
			$entries[] = [$type, $totalWeight];
		}

		if ($entries === [] || $totalWeight <= 0) {
			return null;
		}

		$roll = mt_rand(1, $totalWeight);
		foreach ($entries as [$type, $cumulative]) {
			if ($roll <= $cumulative) {
				return $type;
			}
		}

		return $entries[0][0];
	}

	/**
	 * @param \Closure(string) : string $builder
	 */
	private function broadcastLocalized(\Closure $builder) : void {
		foreach ($this->plugin->getServer()->getOnlinePlayers() as $player) {
			$player->sendMessage($builder($this->resolveLocale($player)));
		}
		$this->plugin->getLogger()->info($builder($this->translator->getDefaultLocale()));
	}
}

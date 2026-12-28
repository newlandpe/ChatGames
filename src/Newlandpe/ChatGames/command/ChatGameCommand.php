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

namespace Newlandpe\ChatGames\command;

use Newlandpe\ChatGames\game\GameType;
use Newlandpe\ChatGames\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\plugin\PluginOwned;
use function array_map;
use function implode;
use function strtolower;

final class ChatGameCommand extends Command implements PluginOwned {

	public function __construct(
		private readonly Main $plugin
	) {
		$translator = $plugin->getTranslator();
		parent::__construct(
			"chatgame",
			$translator->translate($translator->getDefaultLocale(), "messages.command.description"),
			"/chatgame <start [type]|stop|reload>",
			["cg"]
		);
		$this->setPermissions([
			"chatgames.command.start",
			"chatgames.command.stop",
			"chatgames.command.reload",
		]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) : bool {
		$subcommand = isset($args[0]) ? strtolower($args[0]) : "";
		return match ($subcommand) {
			"start" => $this->handleStart($sender, $args[1] ?? null),
			"stop" => $this->handleStop($sender),
			"reload" => $this->handleReload($sender),
			default => $this->sendLocalized($sender, "messages.command.usage"),
		};
	}

	private function handleStart(CommandSender $sender, ?string $rawType) : bool {
		if (!$sender->hasPermission("chatgames.command.start")) {
			return $this->sendLocalized($sender, "messages.command.no_permission");
		}

		$manager = $this->plugin->getGameManager();
		if ($manager->isRoundActive()) {
			return $this->sendLocalized($sender, "messages.command.already_running");
		}

		$enabled = $manager->getEnabledTypes();
		$forcedType = null;
		if ($rawType !== null) {
			$forcedType = GameType::tryFrom(strtolower($rawType));
			if ($forcedType === null || !$this->isTypeEnabled($forcedType, $enabled)) {
				$available = $enabled === []
					? "-"
					: implode(", ", array_map(static fn(GameType $type) : string => $type->value, $enabled));
				return $this->sendLocalized($sender, "messages.command.unknown_type", [
					"type" => $rawType,
					"types" => $available,
				]);
			}
		}

		if (!$manager->startRound($forcedType, false)) {
			return $this->sendLocalized($sender, "messages.command.start_failed", [
				"type" => $forcedType !== null ? $forcedType->value : "random",
			]);
		}

		$active = $manager->getActiveChallenge();
		$locale = $this->resolveLocale($sender);
		$gameName = $active !== null
			? $this->plugin->getTranslator()->translate($locale, "messages.game_names." . $active->getType()->value)
			: ($forcedType !== null ? $forcedType->value : "random");

		return $this->sendLocalized($sender, "messages.command.started", [
			"game" => $gameName,
		]);
	}

	private function handleStop(CommandSender $sender) : bool {
		if (!$sender->hasPermission("chatgames.command.stop")) {
			return $this->sendLocalized($sender, "messages.command.no_permission");
		}

		if (!$this->plugin->getGameManager()->stopActiveRound("command", true)) {
			return $this->sendLocalized($sender, "messages.command.not_running");
		}

		return true;
	}

	private function handleReload(CommandSender $sender) : bool {
		if (!$sender->hasPermission("chatgames.command.reload")) {
			return $this->sendLocalized($sender, "messages.command.no_permission");
		}

		$this->plugin->reload();
		return $this->sendLocalized($sender, "messages.command.reloaded");
	}

	/**
	 * @param list<GameType> $enabled
	 */
	private function isTypeEnabled(GameType $target, array $enabled) : bool {
		foreach ($enabled as $type) {
			if ($type === $target) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string, string> $args
	 */
	private function sendLocalized(CommandSender $sender, string $key, array $args = []) : bool {
		$translator = $this->plugin->getTranslator();
		$locale = $this->resolveLocale($sender);
		$args["prefix"] = $translator->translate($locale, "prefix");
		$sender->sendMessage($translator->translate($locale, $key, $args, $sender));
		return true;
	}

	private function resolveLocale(CommandSender $sender) : string {
		if ($sender instanceof Player) {
			return $this->plugin->getGameManager()->resolveLocale($sender);
		}
		return $this->plugin->getTranslator()->getDefaultLocale();
	}

	public function getOwningPlugin() : Main {
		return $this->plugin;
	}
}

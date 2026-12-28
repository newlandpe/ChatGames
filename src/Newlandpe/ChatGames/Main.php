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

namespace Newlandpe\ChatGames;

use Newlandpe\ChatGames\command\ChatGameCommand;
use Newlandpe\ChatGames\economy\EconomyFactory;
use Newlandpe\ChatGames\economy\RewardDispatcher;
use Newlandpe\ChatGames\game\ChallengeGenerator;
use Newlandpe\ChatGames\game\GameType;
use Newlandpe\ChatGames\game\GuessNumberGenerator;
use Newlandpe\ChatGames\game\LocalizedContent;
use Newlandpe\ChatGames\game\MathGenerator;
use Newlandpe\ChatGames\game\QuizGenerator;
use Newlandpe\ChatGames\game\WordScrambleGenerator;
use Newlandpe\ChatGames\game\WordTypeGenerator;
use Newlandpe\ChatGames\i18n\PrefixedTranslator;
use Newlandpe\ChatGames\listener\ChatListener;
use Newlandpe\ChatGames\manager\ChatGameManager;
use Newlandpe\ChatGames\manager\ConfigManager;
use Newlandpe\Language\DefaultLocaleResolver;
use Newlandpe\Language\LanguageLoader;
use Newlandpe\Language\PluginTranslator;
use Newlandpe\Language\TranslatorInterface;
use pocketmine\plugin\PluginBase;
use RuntimeException;

final class Main extends PluginBase {

	private TranslatorInterface $translator;
	private ConfigManager $configManager;
	private ChatGameManager $gameManager;

	protected function onEnable() : void {
		$this->saveDefaultConfig();
		$this->saveResource("languages/en_US.yml");
		$this->saveResource("languages/uk_UA.yml");

		$this->loadComponents(false);

		$this->getServer()->getPluginManager()->registerEvents(new ChatListener($this), $this);
		$this->getServer()->getCommandMap()->register($this->getName(), new ChatGameCommand($this));
		$this->gameManager->startScheduler();
	}

	protected function onDisable() : void {
		$this->gameManager->stopScheduler();
		$this->gameManager->stopActiveRound("shutdown", false);
	}

	public function reload() : void {
		$this->gameManager->stopScheduler();
		$this->gameManager->stopActiveRound("reload", false);
		$this->reloadConfig();
		$this->loadComponents(true);
		$this->gameManager->startScheduler();
	}

	private function loadComponents(bool $reconfigure) : void {
		$this->configManager = new ConfigManager($this->getConfig());
		$defaultLocale = $this->configManager->getDefaultLanguage();

		$languages = LanguageLoader::loadFromDirectory($this->getDataFolder() . "languages");
		$localeResolver = new DefaultLocaleResolver();
		$this->translator = new PrefixedTranslator(new PluginTranslator($this, $languages, $localeResolver, $defaultLocale));
		$content = new LocalizedContent($languages, $this->translator->getDefaultLocale());

		$economyProvider = null;
		try {
			$economyProvider = EconomyFactory::create(
				$this->getServer()->getPluginManager(),
				$this->configManager->getEconomyChoice(),
				$this->configManager->getEconomyBackend()
			);
		} catch (RuntimeException $error) {
			$this->getLogger()->warning($error->getMessage() . ". Money rewards are disabled.");
		}

		$rewards = new RewardDispatcher(
			$this->getServer(),
			$economyProvider,
			$this->configManager->getMinMoney(),
			$this->configManager->getMaxMoney(),
			$this->configManager->getRewardCommands(),
			$this->configManager->getCurrencySymbol()
		);

		/** @var array<string, ChallengeGenerator> $generators */
		$generators = [
			GameType::MATH->value => new MathGenerator(
				$this->configManager->getMathAdditionRange(),
				$this->configManager->getMathSubtractionRange(),
				$this->configManager->getMathMultiplicationRanges(),
				$this->translator->getDefaultLocale()
			),
			GameType::WORD_TYPE->value => new WordTypeGenerator($content),
			GameType::WORD_SCRAMBLE->value => new WordScrambleGenerator($content),
			GameType::GUESS_NUMBER->value => new GuessNumberGenerator(
				$this->configManager->getGuessRange(),
				$this->translator->getDefaultLocale()
			),
			GameType::QUIZ->value => new QuizGenerator($content),
		];

		if ($reconfigure) {
			$this->gameManager->configure(
				$this->configManager,
				$this->translator,
				$localeResolver,
				$rewards,
				$generators
			);
		} else {
			$this->gameManager = new ChatGameManager(
				$this,
				$this->configManager,
				$this->translator,
				$localeResolver,
				$rewards,
				$generators
			);
		}
	}

	public function getTranslator() : TranslatorInterface {
		return $this->translator;
	}

	public function getConfigManager() : ConfigManager {
		return $this->configManager;
	}

	public function getGameManager() : ChatGameManager {
		return $this->gameManager;
	}
}

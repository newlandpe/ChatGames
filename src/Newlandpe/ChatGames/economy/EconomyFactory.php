<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\economy;

use Closure;
use InvalidArgumentException;
use pocketmine\plugin\PluginManager;
use RuntimeException;
use function array_keys;
use function array_merge;
use function implode;
use function strtolower;

/** Creates the economy provider matching the configured choice. */
final class EconomyFactory {

	private const PLUGINS = [
		"economyapi" => "EconomyAPI",
		"bedrockeconomy" => "BedrockEconomy",
		"simpleeconomy" => "SimpleEconomy",
		"economyproviderapi" => "EconomyProviderAPIPlugin",
	];

	/** @var array<string, Closure() : ?EconomyProvider> */
	private static array $custom = [];

	/**
	 * Registers a custom economy provider selectable via rewards.economy in config.yml.
	 *
	 * @param Closure() : ?EconomyProvider $factory
	 */
	public static function register(string $id, Closure $factory) : void {
		$id = strtolower($id);
		if ($id === "auto" || $id === "none" || $id === "" || isset(self::PLUGINS[$id])) {
			throw new InvalidArgumentException("Economy id '$id' is reserved");
		}
		if (isset(self::$custom[$id])) {
			throw new InvalidArgumentException("Economy '$id' is already registered");
		}
		self::$custom[$id] = $factory;
	}

	public static function unregister(string $id) : void {
		unset(self::$custom[strtolower($id)]);
	}

	public static function create(PluginManager $plugins, string $choice, string $backend) : ?EconomyProvider {
		$choice = strtolower($choice);
		if ($choice === "none") {
			return null;
		}
		if ($choice !== "auto" && !isset(self::PLUGINS[$choice]) && !isset(self::$custom[$choice])) {
			$known = array_merge(["auto", "none"], array_keys(self::PLUGINS), array_keys(self::$custom));
			throw new RuntimeException("Unknown economy '$choice', use one of: " . implode(", ", $known));
		}

		foreach (self::PLUGINS as $id => $name) {
			if (($choice === "auto" || $choice === $id) && $plugins->getPlugin($name)?->isEnabled() === true) {
				return match ($id) {
					"economyapi" => new EconomyApiProvider(),
					"bedrockeconomy" => new BedrockEconomyProvider(),
					"simpleeconomy" => new SimpleEconomyProvider(),
					"economyproviderapi" => new EconomyProviderApiProvider($backend),
				};
			}
		}

		foreach (self::$custom as $id => $factory) {
			if ($choice === "auto" || $choice === $id) {
				$provider = $factory();
				if ($provider !== null) {
					return $provider;
				}
			}
		}

		if ($choice === "auto") {
			return null;
		}

		throw new RuntimeException("Economy '$choice' is selected, but its plugin is not enabled");
	}
}

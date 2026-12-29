<img src=".github/logo.png" align="right" width="128" alt="ChatGames logo">

# ChatGames

[![Build](https://github.com/newlandpe/ChatGames/actions/workflows/build.yml/badge.svg)](https://github.com/newlandpe/ChatGames/actions/workflows/build.yml)

A PocketMine-MP 5 plugin that runs automated, per-player localized chat mini-games with configurable rewards and a developer event API.

## Features

- **Five game modes:** Supports math (`+`, `-`, `×`), fast word typing, UTF-8 word scramble, guess-the-number, and quizzes with optional parameterized riddles.
- **Per-player localization:** Every player receives prompts, announcements, and game content in their own locale through `libLanguage`, with automatic `LanguageManager` integration.
- **Weighted scheduling:** Runs automatic rounds on a configurable interval when enough players are online, with per-game enable switches and selection weights.
- **Flexible rewards:** Supports `EconomyAPI`, `BedrockEconomy`, `SimpleEconomy`, `EconomyProviderAPI`, custom registered providers, and console reward commands.
- **Live reload:** Reloads configuration, language files, word lists, quizzes, and economy settings via `/chatgame reload` without restarting the server.
- **Developer event API:** Dispatches lifecycle events for starting, winning, timing out, and cancelling rounds.

## Installation

Install ChatGames on your PocketMine-MP server by following these steps:

1. Download `ChatGames.phar` from the [releases](https://github.com/newlandpe/ChatGames/releases) page (or build it from source with `libLanguage ^0.3.1`).
2. Place `ChatGames.phar` into your server's `plugins/` directory.
3. Optionally install `LanguageManager` for per-player language overrides and any supported economy plugin (`EconomyAPI`, `BedrockEconomy`, `SimpleEconomy`, or `EconomyProviderAPIPlugin`) for money rewards.
4. Start or restart your server to generate `plugin_data/ChatGames/config.yml` and language files under `plugin_data/ChatGames/languages/`.

## Commands & Permissions

| Command | Aliases | Permission | Default | Description |
| :--- | :--- | :--- | :--- | :--- |
| `/chatgame start [type]` | `/cg start [type]` | `chatgames.command.start` | `op` | Start a new chat game round manually. |
| `/chatgame stop` | `/cg stop` | `chatgames.command.stop` | `op` | Stop the currently active chat game round. |
| `/chatgame reload` | `/cg reload` | `chatgames.command.reload` | `op` | Reload plugin configuration and language files. |

## Configuration

Main settings live in `plugin_data/ChatGames/config.yml`:

- `language`: Default fallback locale when a player's locale has no translation file (`en_US`).
- `interval`: Seconds between automatic rounds (minimum `5`, default `300`).
- `timeout`: Seconds players have to answer an active round (minimum `5`, default `60`).
- `min_players`: Minimum number of online players required for automatic rounds (default `2`).
- `hide_winning_message`: When `true`, cancels the winning player's chat message from public chat (default `false`).
- `rewards.economy`: Economy provider selection (`auto`, `none`, `economyapi`, `bedrockeconomy`, `simpleeconomy`, `economyproviderapi`).
- `rewards.economy_backend`: Backend name passed to `EconomyProviderAPI` when selected.
- `rewards.currency_symbol`: Currency prefix shown in win messages (`$`).
- `rewards.money.min` / `rewards.money.max`: Random money reward range awarded to the winner.
- `rewards.commands`: Console commands executed on win with `{player}`, `{amount}`, and `{game}` placeholders.
- `games.<type>`: Per-mode `enabled`, `weight`, and numeric range settings for `math`, `word_type`, `word_scramble`, `guess_number`, and `quiz`.

### Localization & Content

ChatGames ships with `languages/en_US.yml` and `languages/uk_UA.yml`. Each language file contains both UI strings under `messages` and localized game content under `content`:

- `content.words`: Map of stable word IDs to localized words used by `word_type` and `word_scramble`.
- `content.quizzes`: Map of stable quiz IDs to `question`, `answers` (case-insensitive UTF-8 list), and optional `params` (`[min, max]` integer ranges rolled once per round and substituted as `{name}` across all locales).

You can add more locales by placing additional `<locale>.yml` files in `plugin_data/ChatGames/languages/` and running `/chatgame reload`.

## Events

ChatGames exposes lifecycle events under the `Newlandpe\ChatGames\event` namespace so other plugins can inspect, cancel, or customize rounds and rewards. All events extend `ChatGameEvent`, which provides `$event->getChallenge(): Challenge`.

### ChatGameStartEvent

Dispatched immediately before a new chat game round starts. This event is **cancellable** — calling `$event->cancel()` prevents the round from starting.

**Methods:**
- `$event->getChallenge(): Challenge`
- `$event->getTimeout(): int`
- `$event->setTimeout(int $timeout): void` (clamped to `>= 1`)

```php
use Newlandpe\ChatGames\event\ChatGameStartEvent;
use Newlandpe\ChatGames\game\GameType;
use pocketmine\event\Listener;

class MyChatGameStartListener implements Listener {

    /**
     * @param ChatGameStartEvent $event
     * @priority NORMAL
     */
    public function onChatGameStart(ChatGameStartEvent $event): void {
        if ($event->getChallenge()->getType() === GameType::QUIZ) {
            $event->setTimeout(90);
        }
    }
}
```

### ChatGameWinEvent

Dispatched when a player submits a correct answer for the active round. This event is **cancellable** — calling `$event->cancel()` rejects the win and leaves the round running.

**Methods:**
- `$event->getChallenge(): Challenge`
- `$event->getWinner(): Player`
- `$event->getAnswer(): string`
- `$event->getElapsedSeconds(): float`
- `$event->getRewardAmount(): float`
- `$event->setRewardAmount(float $amount): void` (clamped to `>= 0.0`)
- `$event->getRewardCommands(): list<string>`
- `$event->setRewardCommands(array $commands): void`

```php
use Newlandpe\ChatGames\event\ChatGameWinEvent;
use pocketmine\event\Listener;

class MyChatGameWinListener implements Listener {

    /**
     * @param ChatGameWinEvent $event
     * @priority NORMAL
     */
    public function onChatGameWin(ChatGameWinEvent $event): void {
        if ($event->getWinner()->hasPermission("myplugin.chatgames.double")) {
            $event->setRewardAmount($event->getRewardAmount() * 2);
        }
    }
}
```

### ChatGameTimeoutEvent

Dispatched when an active chat game round expires without a winner. This event is **not cancellable**.

**Methods:**
- `$event->getChallenge(): Challenge`

```php
use Newlandpe\ChatGames\event\ChatGameTimeoutEvent;
use pocketmine\event\Listener;

class MyChatGameTimeoutListener implements Listener {

    /**
     * @param ChatGameTimeoutEvent $event
     * @priority NORMAL
     */
    public function onChatGameTimeout(ChatGameTimeoutEvent $event): void {
        $type = $event->getChallenge()->getType()->value;
        // Log or record the missed round.
    }
}
```

### ChatGameCancelEvent

Dispatched when an active chat game round is stopped before completion (for example, via `/chatgame stop`, `/chatgame reload`, or server shutdown). This event is **not cancellable**.

**Methods:**
- `$event->getChallenge(): Challenge`
- `$event->getReason(): string` (`"command"`, `"reload"`, `"shutdown"`, or custom reason)

```php
use Newlandpe\ChatGames\event\ChatGameCancelEvent;
use pocketmine\event\Listener;

class MyChatGameCancelListener implements Listener {

    /**
     * @param ChatGameCancelEvent $event
     * @priority NORMAL
     */
    public function onChatGameCancel(ChatGameCancelEvent $event): void {
        $reason = $event->getReason();
        // React to the cancelled round.
    }
}
```

### Registering Event Listeners

Register your listener in your plugin's `onEnable()` method:

```php
use pocketmine\plugin\PluginBase;

class MyPlugin extends PluginBase {

    protected function onEnable(): void {
        $this->getServer()->getPluginManager()->registerEvents(
            new MyChatGameWinListener(),
            $this
        );
    }
}
```

## Contributing

Contributions are welcome and appreciated! Here's how you can contribute:

1. Fork the project
2. Create your feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

Please make sure to update tests as appropriate and adhere to the existing coding style.

## License

This project is licensed under the CSSM Unlimited License v2.0 (CSSM-ULv2). Please note that this is a custom license. See the [LICENSE](LICENSE) file for details.

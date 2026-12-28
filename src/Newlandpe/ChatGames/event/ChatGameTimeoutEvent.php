<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\event;

/** Called when an active chat game round expires without a winner. */
final class ChatGameTimeoutEvent extends ChatGameEvent {
}

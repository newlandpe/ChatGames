<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\game;

interface ChallengeGenerator {

	public function getType() : GameType;

	public function generate() : ?Challenge;
}

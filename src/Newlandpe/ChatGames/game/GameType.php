<?php

declare(strict_types=1);

namespace Newlandpe\ChatGames\game;

enum GameType : string {
	case MATH = "math";
	case WORD_TYPE = "word_type";
	case WORD_SCRAMBLE = "word_scramble";
	case GUESS_NUMBER = "guess_number";
	case QUIZ = "quiz";
}

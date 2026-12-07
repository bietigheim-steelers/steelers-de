<?php

declare(strict_types=1);

namespace App\Gameday\PageType;

use App\Gameday\Fields;
use App\Gameday\GamedayContext;
use App\Gameday\GamedayPageType;
use App\Gameday\LeagueData;

class QuizPageType implements GamedayPageType
{
    public function __construct(private readonly LeagueData $league)
    {
    }

    public static function getType(): string
    {
        return 'quiz';
    }

    public function resolve(array $page, GamedayContext $context): array
    {
        $players = array_column($this->league->roster(), null, 'id');
        $rows = [];

        foreach (Fields::rows($page, 'gdQuiz') as $row) {
            $player = $players[(int) ($row['player'] ?? 0)] ?? null;
            $rows[] = [
                'question' => $row['question'] ?? '',
                'answer' => ($row['answer'] ?? '') ?: ($player['name'] ?? ''),
                'photo' => $player['photo'] ?? null,
            ];
        }

        return ['rows' => $rows];
    }
}

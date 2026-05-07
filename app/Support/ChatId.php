<?php

namespace App\Support;

final class ChatId
{
    public static function fromUserIds(string $userIdA, string $userIdB): string
    {
        $ids = [$userIdA, $userIdB];
        sort($ids, SORT_STRING);

        return $ids[0].'_'.$ids[1];
    }

    /**
     * @return array{0: string, 1: string}|null
     */
    public static function parse(string $chatId): ?array
    {
        $parts = explode('_', $chatId);
        if (count($parts) !== 2) {
            return null;
        }

        $uuidPattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';
        if (! preg_match($uuidPattern, $parts[0]) || ! preg_match($uuidPattern, $parts[1])) {
            return null;
        }

        return [$parts[0], $parts[1]];
    }

    public static function userIsParticipant(string $chatId, string $userId): bool
    {
        $pair = self::parse($chatId);

        if ($pair === null) {
            return false;
        }

        return $pair[0] === $userId || $pair[1] === $userId;
    }
}

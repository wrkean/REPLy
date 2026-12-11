<?php

declare(strict_types=1);

namespace Reply;

/**
 * DM conversations. Member 4 owns this file.
 */
final class Conversation
{
    /** Find the 1:1 conversation between two users, creating it if needed. */
    public static function between(string $userA, string $userB): ?string
    {
        // TODO: look up an existing 2-participant conversation, else create.
        return null;
    }

    /** @return array<int, array<string, mixed>> Conversations with the other user and last message. */
    public static function forUser(string $userId): array
    {
        // TODO: join participants, users, last message.
        return [];
    }

    public static function isParticipant(string $conversationId, string $userId): bool
    {
        // TODO: exists query – use before every read/write.
        return false;
    }
}

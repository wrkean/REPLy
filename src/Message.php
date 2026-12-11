<?php

declare(strict_types=1);

namespace Reply;

/**
 * DM messages: text, runnable snippets, and shared output. Member 4 owns this file.
 */
final class Message
{
    /** Send a message. Snippet and shared output are optional. */
    public static function send(
        string $conversationId,
        string $senderId,
        string $body = '',
        ?string $snippetCode = null,
        ?string $snippetLanguage = null,
        ?string $sharedOutput = null
    ): ?string {
        // TODO: validate (snippet needs language), insert.
        return null;
    }

    /** @return array<int, array<string, mixed>> Oldest first; only messages after $afterId when given. */
    public static function forConversation(string $conversationId, ?string $afterId = null): array
    {
        // TODO: join sender info.
        return [];
    }
}

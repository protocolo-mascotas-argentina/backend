<?php

namespace App\Utils\Telegram;

class TelegramMarkdown
{
    /**
     * Escape free text for Telegram's legacy Markdown parse mode, the default
     * of TelegramMessage. An unpaired `_`, `*`, `` ` `` or `[` in user input
     * (e.g. an email like juan_perez@...) otherwise makes Telegram reject the
     * whole message with "can't parse entities".
     *
     * TelegramMessage::escapeMarkdown() targets MarkdownV2 and would leave
     * visible backslashes in legacy mode.
     */
    public static function escape(?string $text): string
    {
        return preg_replace('/([_*`\[])/', '\\\\$1', (string) $text);
    }

    /**
     * Wrap free text in bold. Legacy Markdown cannot escape inside an entity,
     * so asterisks in the text are dropped instead.
     */
    public static function bold(?string $text): string
    {
        return '*'.str_replace('*', '', (string) $text).'*';
    }
}

<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Enums;

/**
 * Parse Mode Enumeration
 *
 * Defines supported text parse modes for Telegram messages
 */
enum ParseMode: string
{
    case Markdown = 'Markdown';
    case MarkdownV2 = 'MarkdownV2';
    case Html = 'HTML';

    public function requiresEscaping(): bool
    {
        return $this === self::MarkdownV2;
    }
}

<?php

declare(strict_types=1);

namespace AhmCho\Telegram\Keyboard;

/**
 * Button Value Object
 *
 * Immutable button representation for keyboards
 */
readonly class Button
{
    /**
     * @param array<string, mixed> $metadata
     */
    private function __construct(
        public string $text,
        public ?string $url = null,
        public ?string $callbackData = null,
        public ?string $switchInlineQuery = null,
        public ?string $switchInlineQueryCurrentChat = null,
        public array $metadata = []
    ) {
    }

    public static function url(string $text, string $url): self
    {
        return new self(text: $text, url: $url);
    }

    public static function callback(string $text, string $data): self
    {
        return new self(text: $text, callbackData: $data);
    }

    public static function switchInline(string $text, string $query = ''): self
    {
        return new self(text: $text, switchInlineQuery: $query);
    }

    public static function switchInlineCurrent(string $text, string $query = ''): self
    {
        return new self(text: $text, switchInlineQueryCurrentChat: $query);
    }

    public static function text(string $text): self
    {
        return new self(text: $text);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            ...array_filter([
                'text' => $this->text,
                'url' => $this->url,
                'callback_data' => $this->callbackData,
                'switch_inline_query' => $this->switchInlineQuery,
                'switch_inline_query_current_chat' => $this->switchInlineQueryCurrentChat,
            ], static fn(?string $value): bool => $value !== null),
            ...$this->metadata,
        ];
    }
}

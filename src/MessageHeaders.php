<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox;

final class MessageHeaders
{
    /**
     * @param array{email: string, name: string}|null $from
     * @param list<array{email: string, name: string}> $to
     * @param list<array{email: string, name: string}> $cc
     * @param list<array{email: string, name: string}> $replyTo
     */
    public function __construct(
        public readonly ?string $subject,
        public readonly ?array $from,
        public readonly array $to,
        public readonly array $cc,
        public readonly array $replyTo,
        public readonly ?string $date,
        public readonly ?string $internetMessageId,
    ) {
    }
}

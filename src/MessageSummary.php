<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox;

use DateTimeImmutable;

final class MessageSummary
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $subject,
        public readonly ?string $fromAddress,
        public readonly ?string $fromName,
        public readonly DateTimeImmutable $receivedAt,
        public readonly bool $isRead,
    ) {
    }
}

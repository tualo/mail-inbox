<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox;

final class MessageContent
{
    /** @param list<Attachment> $attachments */
    public function __construct(
        public readonly ?string $text,
        public readonly ?string $html,
        public readonly array $attachments,
    ) {
    }
}

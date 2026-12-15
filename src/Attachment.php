<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox;

final class Attachment
{
    public function __construct(
        public readonly ?string $filename,
        public readonly string $mediaType,
        public readonly string $content,
        public readonly ?string $contentId,
        public readonly bool $inline,
    ) {
    }
}

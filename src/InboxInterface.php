<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox;

interface InboxInterface
{
    /**
     * List the inbox in reverse delivery order without downloading bodies.
     * Pages are one-based; limit must be between 1 and 100.
     *
     * @return list<MessageSummary>
     */
    public function listMessages(int $limit = 25, int $page = 1): array;

    /**
     * Read the body and attachments without changing the message's read status.
     *
     * @throws MessageNotFoundException If the ID no longer identifies a message.
     */
    public function readMessage(string $id): MessageContent;
}

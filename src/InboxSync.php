<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox;

use DateTimeZone;
use RuntimeException;
use Tualo\Office\Basic\MYSQL\Database;

final class InboxSync
{
    /** @param iterable<MessageSummary> $messages */
    public static function store(Database $db, string $mailboxKey, iterable $messages): int
    {
        $utc = new DateTimeZone('UTC');
        $processed = 0;
        foreach ($messages as $message) {
            $stored = $db->direct(
                'insert into mail_inbox (id, mailbox_key, message_id, subject, from_address, from_name, received_at)
                 values (uuid(), {mailbox_key}, {message_id}, {subject}, {from_address}, {from_name}, {received_at})
                 on duplicate key update subject = values(subject), from_address = values(from_address),
                     from_name = values(from_name), received_at = values(received_at)',
                [
                    'mailbox_key' => $mailboxKey,
                    'message_id' => $message->id,
                    'subject' => $message->subject,
                    'from_address' => $message->fromAddress,
                    'from_name' => $message->fromName,
                    'received_at' => $message->receivedAt->setTimezone($utc)->format('Y-m-d H:i:s'),
                ],
            );
            if ($stored !== true) {
                throw new RuntimeException('Could not store inbox metadata.');
            }
            ++$processed;
        }

        return $processed;
    }
}

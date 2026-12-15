<?php

declare(strict_types=1);

namespace Tualo\Office\MailInbox\Imap;

use DateTimeImmutable;
use DirectoryTree\ImapEngine\Connection\ConnectionInterface;
use DirectoryTree\ImapEngine\Connection\Responses\Data\ListData;
use DirectoryTree\ImapEngine\Connection\Responses\Data\ResponseCodeData;
use DirectoryTree\ImapEngine\Connection\Tokens\Token;
use DirectoryTree\ImapEngine\FileMessage;
use DirectoryTree\ImapEngine\Mailbox;
use Generator;
use InvalidArgumentException;
use RuntimeException;
use Tualo\Office\MailInbox\Attachment;
use Tualo\Office\MailInbox\InboxInterface;
use Tualo\Office\MailInbox\MessageContent;
use Tualo\Office\MailInbox\MessageNotFoundException;
use Tualo\Office\MailInbox\MessageSummary;

final class ImapInbox implements InboxInterface
{
    public function __construct(private readonly Mailbox $mailbox)
    {
    }

    public function listMessages(int $limit = 25, int $page = 1): array
    {
        if ($limit < 1 || $limit > 100 || $page < 1) {
            throw new InvalidArgumentException('Use a limit from 1 to 100 and a positive page number.');
        }

        [$connection, $uidValidity] = $this->openInbox();
        $uids = $this->listUids($connection);
        if ($page - 1 > intdiv(count($uids), $limit)) {
            return [];
        }

        return $this->fetchSummaries($connection, $uidValidity, array_slice($uids, ($page - 1) * $limit, $limit));
    }

    /** @return Generator<int, MessageSummary> */
    public function iterateMessages(): Generator
    {
        [$connection, $uidValidity] = $this->openInbox();
        foreach (array_chunk($this->listUids($connection), 100) as $uids) {
            foreach ($this->fetchSummaries($connection, $uidValidity, $uids) as $message) {
                yield $message;
            }
        }
    }

    /** @return list<int> */
    private function listUids(ConnectionInterface $connection): array
    {
        $uids = array_map(
            static fn(Token $uid): int => (int) $uid->value,
            $connection->search(['ALL'])->tokensAfter(2),
        );
        rsort($uids, SORT_NUMERIC);
        return $uids;
    }

    /**
     * @param list<int> $uids
     * @return list<MessageSummary>
     */
    private function fetchSummaries(ConnectionInterface $connection, string $uidValidity, array $uids): array
    {
        if ($uids === []) {
            return [];
        }

        $messages = [];
        foreach ($connection->fetch(['BODY.PEEK[HEADER]', 'FLAGS', 'INTERNALDATE'], $uids) as $response) {
            $row = $response->tokenAt(3);
            if (!$row instanceof ListData || !($uid = $row->lookup('UID')) instanceof Token
                || !in_array((int) $uid->value, $uids, true)) {
                continue;
            }

            $header = $row->lookup('[HEADER]');
            $date = $row->lookup('INTERNALDATE');
            $flags = $row->lookup('FLAGS');
            if ($header === null && $date === null) {
                continue; // Unsolicited flag update, not a response to this fetch.
            }
            if (!$header instanceof Token || !$date instanceof Token || !$flags instanceof ListData) {
                throw new RuntimeException('IMAP returned an incomplete message summary.');
            }

            $receivedAt = DateTimeImmutable::createFromFormat('!j-M-Y H:i:s O', trim($date->value));
            $dateErrors = DateTimeImmutable::getLastErrors();
            if ($receivedAt === false || ($dateErrors !== false && $dateErrors['warning_count'] > 0)) {
                throw new RuntimeException('IMAP returned an invalid INTERNALDATE.');
            }

            $message = new FileMessage($header->value);
            $from = $message->from();
            $fromName = $from?->name();
            $messages[(int) $uid->value] = new MessageSummary(
                "$uidValidity:{$uid->value}",
                $message->subject(),
                $from?->email(),
                $fromName === '' ? null : $fromName,
                $receivedAt,
                in_array('\\seen', array_map('strtolower', $flags->values()), true),
            );
        }

        krsort($messages, SORT_NUMERIC);
        return array_values($messages);
    }

    public function readMessage(string $id): MessageContent
    {
        if (preg_match('/\A([1-9][0-9]{0,9}):([1-9][0-9]{0,9})\z/', $id, $parts) !== 1
            || $parts[1] > 4294967295 || $parts[2] > 4294967295) {
            throw new InvalidArgumentException('Invalid IMAP message ID.');
        }

        [$connection, $uidValidity] = $this->openInbox();
        if ($parts[1] !== (string) $uidValidity) {
            throw new MessageNotFoundException('The IMAP inbox has changed its UID validity.');
        }

        foreach ($connection->fetch('BODY.PEEK[]', (int) $parts[2]) as $response) {
            $row = $response->tokenAt(3);
            if (!$row instanceof ListData || !($uid = $row->lookup('UID')) instanceof Token
                || (string) $uid->value !== $parts[2] || !($body = $row->lookup('[]')) instanceof Token) {
                continue;
            }

            $message = new FileMessage($body->value);
            $attachments = [];
            foreach ($message->attachments() as $attachment) {
                $attachments[] = new Attachment(
                    $attachment->filename(),
                    $attachment->contentType(),
                    $attachment->contents(),
                    $attachment->contentId(),
                    strcasecmp($attachment->contentDisposition() ?? '', 'inline') === 0,
                );
            }

            return new MessageContent($message->text(), $message->html(), $attachments);
        }

        throw new MessageNotFoundException('The message is no longer in the IMAP inbox.');
    }

    /** @return array{ConnectionInterface, string} */
    private function openInbox(): array
    {
        $connection = $this->mailbox->connection();
        foreach ($connection->examine('INBOX') as $response) {
            $code = $response->tokenAt(2);
            if ($code instanceof ResponseCodeData && (string) $code->tokenAt(0) === 'UIDVALIDITY') {
                $uidValidity = (string) $code->tokenAt(1);
                if (preg_match('/\A[1-9][0-9]{0,9}\z/', $uidValidity) === 1 && $uidValidity <= 4294967295) {
                    return [$connection, $uidValidity];
                }
            }
        }

        throw new RuntimeException('IMAP did not return a valid UIDVALIDITY for INBOX.');
    }
}

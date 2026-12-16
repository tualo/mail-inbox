<?php

declare(strict_types=1);

use DirectoryTree\ImapEngine\Mailbox;
use Tualo\Office\MailInbox\Imap\ImapInbox;
use Tualo\Office\MailInbox\MessageNotFoundException;

require dirname(__DIR__) . '/vendor/autoload.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

expect(function_exists('pcntl_fork'), 'The IMAP fixture requires the PHP pcntl extension.');
$server = stream_socket_server('tcp://127.0.0.1:0');
expect($server !== false, 'Could not start the local IMAP fixture.');
$address = stream_socket_get_name($server, false);
$pid = pcntl_fork();
expect($pid !== -1, 'Could not fork the local IMAP fixture.');

if ($pid === 0) {
    $peer = stream_socket_accept($server, 5);
    expect($peer !== false, 'IMAP fixture was not contacted.');
    stream_set_timeout($peer, 5);
    fwrite($peer, "* OK local IMAP fixture\r\n");

    $header = implode("\r\n", [
        'From: Alice <alice@example.test>',
        'To: Bob <bob@example.test>, carol@example.test',
        'Reply-To: team@example.test',
        'Message-ID: <fixture@example.test>',
        'Subject: =?UTF-8?Q?Gr=C3=BC=C3=9Fe?=',
        'Date: Tue, 15 Dec 2026 10:00:00 +0000',
        'MIME-Version: 1.0',
        'Content-Type: multipart/mixed; boundary="fixture"',
        '',
        '',
    ]);
    $raw = $header . implode("\r\n", [
        '--fixture',
        'Content-Type: text/plain; charset=UTF-8',
        '',
        'Example text',
        '--fixture',
        'Content-Type: text/html; charset=UTF-8',
        '',
        '<b>Example HTML</b>',
        '--fixture',
        'Content-Type: application/octet-stream',
        'Content-Disposition: attachment; filename="example.bin"',
        'Content-Transfer-Encoding: base64',
        '',
        'AP8K',
        '--fixture',
        'Content-Type: application/octet-stream',
        'Content-Disposition: attachment; filename="empty.bin"',
        '',
        '',
        '--fixture--',
        '',
    ]);
    $literal = static fn(string $value): string => '{' . strlen($value) . "}\r\n" . $value;
    $htmlOnly = "Content-Type: text/html; charset=UTF-8\r\n\r\n"
        . '<p>Grüße &amp; Hallo<br>Zeile zwei</p><script>doNotInclude()</script><ul><li>Eintrag</li></ul>';
    $older = '* 1 FETCH (UID 8 BODY[HEADER] ' . $literal($header)
        . " FLAGS (\\Seen) INTERNALDATE \" 5-Dec-2026 11:00:00 +0000\")\r\n";
    $newer = '* 2 FETCH (UID 9 BODY[HEADER] ' . $literal($header)
        . " FLAGS () INTERNALDATE \"15-Dec-2026 12:00:00 +0000\")\r\n";
    $searches = 0;
    $headerReads = 0;
    $fullReads = 0;
    $bulkResponse = static fn(int $uid): string => str_replace('UID 9 ', "UID $uid ", $newer);

    while (($line = fgets($peer)) !== false) {
        [$tag, $command] = explode(' ', rtrim($line, "\r\n"), 2);
        $headerReads += (int) ($command === 'UID FETCH 9 (BODY.PEEK[HEADER])');
        $fullReads += (int) ($command === 'UID FETCH 9 (BODY.PEEK[])');
        $data = match (true) {
            str_starts_with($command, 'LOGIN '), $command === 'NOOP' => '',
            $command === 'EXAMINE "INBOX"' => "* 2 EXISTS\r\n* OK [UIDVALIDITY 42] UIDs valid\r\n",
            $command === 'UID SEARCH ALL' => ++$searches === 5
                ? '* SEARCH ' . implode(' ', range(1, 101)) . "\r\n"
                : "* SEARCH 8 9\r\n",
            $command === 'UID FETCH 9 (BODY.PEEK[HEADER] FLAGS INTERNALDATE)' => $newer,
            $command === 'UID FETCH 8 (BODY.PEEK[HEADER] FLAGS INTERNALDATE)' => $older,
            $command === 'UID FETCH 9:8 (BODY.PEEK[HEADER] FLAGS INTERNALDATE)' => $older . $newer,
            $command === 'UID FETCH 101:2 (BODY.PEEK[HEADER] FLAGS INTERNALDATE)' =>
                implode('', array_map($bulkResponse, range(2, 101))),
            $command === 'UID FETCH 1 (BODY.PEEK[HEADER] FLAGS INTERNALDATE)' => $bulkResponse(1),
            $command === 'UID FETCH 9 (BODY.PEEK[HEADER])' => '* 2 FETCH (UID 9 BODY[HEADER] ' . $literal($header) . ")\r\n",
            $command === 'UID FETCH 10 (BODY.PEEK[HEADER])' => '',
            $command === 'UID FETCH 8 (BODY.PEEK[])' => '* 1 FETCH (UID 8 BODY[] ' . $literal($htmlOnly) . ")\r\n",
            $command === 'UID FETCH 9 (BODY.PEEK[])' => '* 2 FETCH (UID 9 BODY[] ' . $literal($raw) . ")\r\n",
            $command === 'UID FETCH 10 (BODY.PEEK[])' => '',
            $command === 'LOGOUT' => "* BYE done\r\n",
            default => throw new RuntimeException("Unexpected fixture command: $command"),
        };
        fwrite($peer, "$data$tag OK [READ-ONLY] completed\r\n");
        if ($command === 'LOGOUT') {
            fclose($peer);
            expect($headerReads === 1 && $fullReads === 3, 'Expected one fetch per message read.');
            exit(0);
        }
    }
    throw new RuntimeException('IMAP fixture stopped before logout.');
}

fclose($server);
[$host, $port] = explode(':', $address);
$mailbox = new Mailbox([
    'host' => $host,
    'port' => (int) $port,
    'encryption' => false,
    'username' => 'fixture',
    'password' => 'fixture',
    'timeout' => 5,
]);

try {
    $inbox = new ImapInbox($mailbox);
    $page = $inbox->listMessages(1);
    expect(count($page) === 1 && $page[0]->id === '42:9', 'Expected the newest UID first.');
    expect($page[0]->subject === 'Grüße' && $page[0]->fromAddress === 'alice@example.test'
        && $page[0]->fromName === 'Alice', 'Expected decoded summary headers.');
    expect($page[0]->receivedAt->format('H:i') === '12:00' && !$page[0]->isRead,
        'Expected server receipt time and unread state.');
    $page = $inbox->listMessages(1, 2);
    expect(count($page) === 1 && $page[0]->id === '42:8' && $page[0]->isRead, 'Expected the read message on page two.');
    expect(array_column($inbox->listMessages(), 'id') === ['42:9', '42:8'], 'Server response order must not affect list order.');
    expect($inbox->listMessages(1, 3) === [], 'Expected an empty last page.');
    $ids = array_column(iterator_to_array($inbox->iterateMessages()), 'id');
    expect(count($ids) === 101 && $ids[0] === '42:101' && $ids[100] === '42:1',
        'Expected a complete scan across two fetch batches.');

    $content = $inbox->readMessage('42:9');
    expect(trim($content->text ?? '') === 'Example text' && trim($content->html ?? '') === '<b>Example HTML</b>',
        'Expected both MIME body formats.');
    expect(count($content->attachments) === 2, 'Expected both attachments, including the empty file.');
    expect($content->attachments[0]->filename === 'example.bin' && $content->attachments[0]->content === "\0\xff\n"
        && $content->attachments[1]->content === '', 'Expected decoded binary bytes and an empty file.');

    $headers = $inbox->readHeaders('42:9');
    expect($headers->subject === 'Grüße' && $headers->from === ['email' => 'alice@example.test', 'name' => 'Alice']
        && array_column($headers->to, 'email') === ['bob@example.test', 'carol@example.test']
        && array_column($headers->replyTo, 'email') === ['team@example.test']
        && $headers->cc === [] && trim($headers->internetMessageId ?? '', '<>') === 'fixture@example.test'
        && $headers->date === '2026-12-15T10:00:00+00:00', 'Expected selected decoded headers.');
    $details = $inbox->readMessageWithHeaders('42:9');
    expect($details['headers'] == $headers && $details['content'] == $content, 'Expected matching headers and content.');
    expect(trim($inbox->readText('42:9')) === 'Example text', 'Expected native plain text to take priority over HTML.');
    expect($inbox->readText('42:8') === "Grüße & Hallo\nZeile zwei\n\n- Eintrag",
        'Expected HTML-only messages to produce readable plain text without script content.');

    foreach (['41:9', '42:10'] as $missing) {
        try {
            $inbox->readMessage($missing);
            throw new RuntimeException('Expected stale or missing IDs to fail.');
        } catch (MessageNotFoundException) {
        }
    }
    try {
        $inbox->readHeaders('42:10');
        throw new RuntimeException('Expected headers for a missing ID to fail.');
    } catch (MessageNotFoundException) {
    }
} finally {
    $mailbox->disconnect();
    pcntl_waitpid($pid, $status);
}

expect(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, 'IMAP fixture failed.');
echo "IMAP inbox tests passed.\n";

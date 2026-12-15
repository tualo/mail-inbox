<?php

namespace Tualo\Office\MailInbox\Routes;

use Tualo\Office\Basic\Route as BasicRoute;
use Tualo\Office\Basic\TualoApplication as App;
use DirectoryTree\ImapEngine\Mailbox;
use RuntimeException;
use Tualo\Office\MailInbox\Imap\ImapInbox;
use Tualo\Office\MailInbox\InboxSync;
use Tualo\Office\MailInbox\Scopes\InboxSyncScope;

class Inbox extends \Tualo\Office\Basic\RouteWrapper
{
    public static function scope(): string
    {
        return InboxSyncScope::identifier();
    }
    public static function register()
    {
        BasicRoute::add('/mail-inbox/sync', static function () {
            App::contenttype('application/json');
            App::result('success', false);
            try {
                $db = App::get('session')->getDB();
                if ($db === null) {
                    throw new RuntimeException('No client database available.');
                }

                $config = $db->singleRow(
                    'select smtp_host, smtp_user, smtp_pass from mail_config where id = {id}',
                    ['id' => 'default'],
                );
                $host = trim((string) ($config['smtp_host'] ?? ''));
                $username = (string) ($config['smtp_user'] ?? '');
                $password = (string) ($config['smtp_pass'] ?? '');
                if ($host === '' || $username === '' || $password === '') {
                    throw new RuntimeException('Incomplete mail_config/default credentials.');
                }

                $mailbox = new Mailbox([
                    'host' => $host,
                    'port' => 993,
                    'encryption' => 'ssl',
                    'validate_cert' => true,
                    'username' => $username,
                    'password' => $password,
                ]);
                try {
                    $mailboxKey = hash('sha256', strtolower($host) . "\0" . $username);
                    $processed = InboxSync::store($db, $mailboxKey, (new ImapInbox($mailbox))->iterateMessages());
                } finally {
                    $mailbox->disconnect();
                }

                App::result('processed', $processed);
                App::result('success', true);
            } catch (\Exception $e) {
                http_response_code(500);
                App::logger('mail-inbox')->error('Inbox sync failed.', [
                    'type' => $e::class,
                    'code' => $e->getCode(),
                ]);
                App::result('msg', 'Inbox sync failed. Check the application log.');
            }
        }, ['post', 'get'], true, [], self::scope());
    }
}

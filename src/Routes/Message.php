<?php

namespace Tualo\Office\MailInbox\Routes;

use Tualo\Office\Basic\Route as BasicRoute;
use Tualo\Office\Basic\TualoApplication as App;
use Tualo\Office\Basic\Scopes\BasicScope;
use DirectoryTree\ImapEngine\Mailbox;
use Tualo\Office\MailInbox\Imap\ImapInbox;
use Tualo\Office\MailInbox\InboxSync;
use RuntimeException;

class Message extends \Tualo\Office\Basic\RouteWrapper
{
    public static function scope(): string
    {
        return BasicScope::identifier();
    }
    public static function register()
    {
        BasicRoute::add('/mail-inbox/message/(?P<messageId>[\/.\w\d\-\_\:]+)' . '', function ($matches) {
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

                    $inbox = new ImapInbox($mailbox);

                    $content = $inbox->readMessage($matches['messageId']);
                    App::result('content', $content);
                    App::result('success', true);
                } finally {
                    $mailbox->disconnect();
                }


                App::result('success', true);
            } catch (\Exception $e) {
                http_response_code(500);
                App::logger('mail-inbox')->error('Inbox sync failed.', [
                    'type' => $e::class,
                    'code' => $e->getCode(),
                ]);
                App::result('msg', 'Inbox sync failed. Check the application log.');
            }
        }, ['get'], true, [], self::scope());
    }
}

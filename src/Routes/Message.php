<?php

namespace Tualo\Office\MailInbox\Routes;

use Tualo\Office\Basic\Route as BasicRoute;
use Tualo\Office\Basic\TualoApplication as App;
use Tualo\Office\Basic\Scopes\BasicScope;
use Tualo\Office\MailInbox\Scopes\InboxReadScope;
use DirectoryTree\ImapEngine\Mailbox;
use Tualo\Office\MailInbox\Imap\ImapInbox;
use Tualo\Office\MailInbox\MessageNotFoundException;
use RuntimeException;

class Message extends \Tualo\Office\Basic\RouteWrapper
{
    public static function scope(): string
    {
        return InboxReadScope::identifier();
    }
    public static function register()
    {
        BasicRoute::add('/mail-inbox/message/(?P<messageId>[1-9][0-9]{0,9}(?::|%3[Aa])[1-9][0-9]{0,9})', function ($matches) {
            App::contenttype('application/json');
            App::result('success', false);
            $format = $_GET['format'] ?? 'json';
            if (!in_array($format, ['json', 'headers', 'text'], true)) {
                http_response_code(400);
                App::result('msg', 'Use format=json, format=headers or format=text.');
                BasicRoute::finish();
                return;
            }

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
                    $inbox = new ImapInbox($mailbox);
                    $id = rawurldecode($matches['messageId']);
                    $result = match ($format) {
                        'headers' => ['headers' => $inbox->readHeaders($id)],
                        'text' => $inbox->readText($id),
                        default => $inbox->readMessageWithHeaders($id),
                    };
                } finally {
                    $mailbox->disconnect();
                }

                if (is_string($result)) {
                    App::contenttype('text/plain; charset=UTF-8');
                    App::body($result);
                } else {
                    foreach ($result as $key => $value) {
                        App::result($key, $value);
                    }
                    App::result('success', true);
                }
            } catch (MessageNotFoundException $e) {
                http_response_code(404);
                App::result('msg', $e->getMessage());
            } catch (\Exception $e) {
                http_response_code(500);
                App::logger('mail-inbox')->error('Reading inbox message failed.', [
                    'type' => $e::class,
                    'code' => $e->getCode(),
                ]);
                App::result('msg', 'Reading inbox message failed. Check the application log.');
            }
            BasicRoute::finish();
        }, ['get'], true, [], self::scope());
    }
}

<?php

namespace Tualo\Office\MailInbox\Routes;

use Tualo\Office\Basic\Route as BasicRoute;
use Tualo\Office\Basic\TualoApplication as App;
use Tualo\Office\Basic\Scopes\BasicScope;
use Tualo\Office\MailInbox\Scopes\InboxDoneScope;
use DirectoryTree\ImapEngine\Mailbox;
use Tualo\Office\MailInbox\Imap\ImapInbox;
use Tualo\Office\MailInbox\MessageNotFoundException;
use RuntimeException;

class MessageDone extends \Tualo\Office\Basic\RouteWrapper
{
    public static function scope(): string
    {
        return InboxDoneScope::identifier();
    }
    public static function register()
    {
        BasicRoute::add('/mail-inbox/mark-as-done/(?P<messageId>[1-9][0-9]{0,9}(?::|%3[Aa])[1-9][0-9]{0,9})', function ($matches) {
            App::contenttype('application/json');
            App::result('success', false);

            try {
                $db = App::get('session')->getDB();
                if ($db === null) {
                    throw new RuntimeException('No client database available.');
                }
                $id = rawurldecode($matches['messageId']);
                $db->direct('update mail_inbox set marked_as_done = 1 where message_id = {id}', ['id' => $id]);

                App::result('success', true);
            } catch (\Exception $e) {
                http_response_code(500);
                App::logger('mail-inbox')->error('Marking inbox message as done failed.', [
                    'type' => $e::class,
                    'sql' => $db->last_sql,
                    'code' => $e->getCode(),
                ]);
                App::result('msg', 'Failed.');
            }
            BasicRoute::finish();
        }, ['get'], true, [], self::scope());
    }
}

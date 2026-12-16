<?php

namespace Tualo\Office\MailInbox\Scopes;

use Tualo\Office\Basic\Scope;

class InboxDoneScope extends Scope
{
    protected static string $identifier = 'mail-inbox-done';
    protected static array $name = ['EN' => 'Inbox done', 'DE' => 'Posteingang erledigt'];
    protected static array $description = [
        'EN' => 'Mark inbox message as done.',
        'DE' => 'Nachricht im Posteingang als erledigt markieren.',
    ];
}

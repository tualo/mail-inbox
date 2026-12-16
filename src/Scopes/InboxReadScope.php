<?php

namespace Tualo\Office\MailInbox\Scopes;

use Tualo\Office\Basic\Scope;

class InboxReadScope extends Scope
{
    protected static string $identifier = 'mail-inbox-read';
    protected static array $name = ['EN' => 'Inbox read', 'DE' => 'Posteingang lesen'];
    protected static array $description = [
        'EN' => 'Read inbox metadata.',
        'DE' => 'Metadaten des Posteingangs lesen.',
    ];
}

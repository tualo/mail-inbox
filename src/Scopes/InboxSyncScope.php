<?php

namespace Tualo\Office\MailInbox\Scopes;

use Tualo\Office\Basic\Scope;

class InboxSyncScope extends Scope
{
    protected static string $identifier = 'mail-inbox-sync';
    protected static array $name = ['EN' => 'Inbox sync', 'DE' => 'Posteingangssynchronisierung'];
    protected static array $description = [
        'EN' => 'Synchronize inbox metadata.',
        'DE' => 'Metadaten des Posteingangs synchronisieren.',
    ];
}

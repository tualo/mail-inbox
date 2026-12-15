<?php

namespace Tualo\Office\MailInbox\Commandline;

use Tualo\Office\Basic\CommandLineInstallSQL;
use Tualo\Office\Basic\ICommandline;

class Install extends CommandLineInstallSQL implements ICommandline
{
    public static $shortName = 'mail-inbox';
    public static $files = ['ddl' => 'setup mail_inbox'];

    public static function getDir(): string
    {
        return dirname(__DIR__);
    }

    public static function exitOnError(): bool
    {
        return true;
    }
}

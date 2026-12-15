# tualo/mail-inbox

Anbieterunabhängiger Lesezugriff auf einen E-Mail-Posteingang für PHP ab 8.1. Das Paket enthält einen optionalen IMAP-Adapter; ein Microsoft-Graph-Adapter ist noch nicht enthalten.

## Verwendung

Aufrufende Pakete verwenden `Tualo\Office\MailInbox\InboxInterface`:

- `listMessages($limit = 25, $page = 1)` liefert bis zu 100 Nachrichten pro Seite in umgekehrter Eingangsreihenfolge. Die Übersicht enthält ID, Betreff, Absender, Empfangszeit und Gelesen-Status, aber keine Nachrichtentexte oder Anhänge.
- `readMessage($id)` lädt für eine Nachricht Klartext, HTML und Anhänge, ohne den Gelesen-Status zu ändern. Fehlende Textvarianten sind `null`; Anhänge enthalten die dekodierten Binärdaten.
- IDs sind undurchsichtig und gelten nur innerhalb desselben Adapters und Postfachs. Wurde eine Nachricht entfernt oder eine ID durch einen Postfachwechsel ungültig, wirft der Adapter `MessageNotFoundException`. Verbindungs- und Protokollfehler werden als Ausnahmen weitergegeben.

Seitennummern beginnen bei 1. Ändert sich der Posteingang zwischen zwei Abfragen, können sich Einträge zwischen Seiten verschieben. HTML, Anhänge und Dateinamen stammen aus nicht vertrauenswürdigen E-Mails: HTML vor der Anzeige bereinigen und Dateinamen nicht ungeprüft als Speicherpfad verwenden.

### IMAP-Adapter

IMAP-Nutzer installieren `directorytree/imapengine:^1.28` zusätzlich im aufrufenden Projekt. Die PHP-Erweiterung `imap` ist nicht nötig. Zugangsdaten kommen aus der Anwendungskonfiguration, nicht aus diesem Paket.

```php
use DirectoryTree\ImapEngine\Mailbox;
use Tualo\Office\MailInbox\Imap\ImapInbox;
use Tualo\Office\MailInbox\InboxInterface;

$mailbox = new Mailbox([
    'host' => $imapHost,
    'port' => 993,
    'encryption' => 'ssl',
    'validate_cert' => true,
    'username' => $imapUsername,
    'password' => $imapPassword,
]);

/** @var InboxInterface $inbox */
$inbox = new ImapInbox($mailbox);
try {
    $messages = $inbox->listMessages();
    if ($messages !== []) {
        $content = $inbox->readMessage($messages[0]->id);
    }
} finally {
    $mailbox->disconnect();
}
```

Der Adapter verwendet ausschließlich `INBOX`. Aufgelistet werden Header und Flags; Texte und Anhänge werden beim Detailabruf zusammen geladen und im Speicher gehalten.

## Entwicklung

`composer install` und danach `composer test` im Paketverzeichnis ausführen. Der Test benötigt PHP-CLI mit `pcntl` und startet einen lokalen IMAP-Testserver auf einem zufälligen Loopback-Port. Es werden keine echten Postfächer oder Zugangsdaten benötigt.

Entscheidungen und Umsetzungsschritte stehen in [dev-docs](dev-docs/).

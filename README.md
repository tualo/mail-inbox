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

## Posteingang regelmäßig synchronisieren

1. Im Tualo-Deployment das Schema für den Mandanten installieren: `./tm install-sql-mail-inbox --client MANDANT`.
2. Der Anwendung ein Dienstkonto mit Zugriff auf den Mandanten und dem Scope `mail-inbox-sync` zuweisen. Die Route `POST /mail-inbox/sync` verwendet wie bisher Host und Zugangsdaten aus `mail_config` (`id = 'default'`, Spalten `smtp_host`, `smtp_user`, `smtp_pass`) für IMAP über Port 993 mit Zertifikatsprüfung.
3. Für das Cron-Dienstkonto eine nur für dieses Konto lesbare curl-Konfiguration (Modus `0600`) unter `/etc/tualo/mail-inbox-sync.curl` anlegen:

   ```text
   url = "https://tualo.example/mail-inbox/sync"
   header = "Authorization: Bearer TOKEN"
   ```

4. Die [Cron-Vorlage](deploy/mail-inbox.cron.example) in die Crontab dieses Kontos übernehmen. Sie ruft den Sync alle fünf Minuten auf. Der POST liefert `success` und `processed` (Anzahl verarbeiteter Nachrichten, einschließlich vorhandener Einträge).

Der Sync speichert nur Metadaten in `mail_inbox`, keine Nachrichtentexte oder Anhänge. Wiederholte Läufe aktualisieren vorhandene Zeilen desselben Postfachs anhand der Nachrichten-ID. Bereits gespeicherte Zeilen werden nicht gelöscht, wenn eine Nachricht nicht mehr im Posteingang liegt. `received_at` wird in UTC gespeichert. Die Spalte `from_address` ist für Abfragen wie `WHERE from_address = ...` indexiert.

Eine einzelne Nachricht lässt sich mit `GET /mail-inbox/message/1795176602:4` in einer angemeldeten Sitzung abrufen. Dafür die IMAP-`message_id` verwenden, nicht die Datenbank-UUID aus `id`. Der Doppelpunkt kann auch als `%3A` übertragen werden. Ist die Nachricht nicht mehr im Posteingang, antwortet der Endpunkt mit HTTP 404.

| Parameter | Antwort |
| --- | --- |
| keiner oder `?format=json` | JSON mit `headers` und `content` (Klartext, HTML, Anhänge), aus einem einzigen Nachrichtenabruf |
| `?format=headers` | JSON mit `headers`; nur der IMAP-Header wird geladen |
| `?format=text` | `text/plain; charset=UTF-8` ohne JSON und Anhänge; vorhandener Klartext hat Vorrang, sonst wird HTML in Text umgewandelt |

`headers` enthält `subject`, `from`, `to`, `cc`, `replyTo`, `date` und `internetMessageId`. `date` stammt aus dem Absender-Header und ist nicht die Empfangszeit. Die `internetMessageId` stammt aus dem `Message-ID`-Header und ist nicht die ID für den IMAP-Abruf.

Der Nachrichten-Viewer übernimmt den Inhalt des ersten `message/delivery-status`-Anhangs als `message.status` und zeigt ihn als Klartext an. Ohne Zustellbericht bleibt das Statusfeld verborgen.

## Entwicklung

`composer install` und danach `composer test` im Paketverzeichnis ausführen. Der Test benötigt PHP-CLI mit `pcntl` und startet einen lokalen IMAP-Testserver auf einem zufälligen Loopback-Port. Es werden keine echten Postfächer oder Zugangsdaten benötigt.

Entscheidungen und Umsetzungsschritte stehen in [dev-docs](dev-docs/).

# IMAP-Adapter

1. IMAP Engine übernimmt IMAP-Transport und MIME-Parsing. Die Bibliothek ist nur für IMAP-Nutzer und für die Entwicklung erforderlich; der gemeinsame Vertrag hat keine Anbieterabhängigkeit.
2. Der Adapter öffnet `INBOX` lesend mit `EXAMINE` und verwendet `BODY.PEEK`. Die Übersicht kombiniert Header, Flags und die Empfangszeit des Servers (`INTERNALDATE`); sie verwendet nicht das vom Absender gesetzte `Date`-Feld. UID-Suche und Seitenauswahl begrenzen die geladenen Header auf die angeforderte Seite.
3. Die interne IMAP-ID enthält `UIDVALIDITY` und die Nachrichten-UID. Vor dem Abruf wird `UIDVALIDITY` erneut geprüft, damit eine alte ID nach einem Neuaufbau des Postfachs nicht auf eine andere Nachricht zeigt.
4. Beim Detailabruf werden Klartext, HTML und Anhänge aus der MIME-Nachricht übernommen. Der lokale Protokolltest prüft die Trennung von Übersicht und Detail, beide Textvarianten, binäre und leere Anhänge sowie ungültig gewordene IDs.

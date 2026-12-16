# Nachrichtenabruf

1. `format=headers` lädt mit `BODY.PEEK[HEADER]` nur den Nachrichtenkopf. Die JSON-API gibt ausgewählte dekodierte Felder statt ungefilterter Roh-Header zurück.
2. Der reguläre JSON-Abruf liest mit `BODY.PEEK[]` einmal und verwendet dieselbe MIME-Nachricht für Kopf und Inhalt. Beide Varianten prüfen `UIDVALIDITY` und ändern den Gelesen-Status nicht.
3. `format=text` bevorzugt den Klartextteil. Fehlt er, wandelt der Adapter den HTML-Teil mit PHP DOM ohne Netzwerkzugriff in Klartext um. Anhänge werden in dieser Antwort nicht ausgegeben; die MIME-Nachricht wird für die Auswahl des passenden Textteils weiterhin als Ganzes geladen.

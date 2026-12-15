# Anbieterunabhängige Schnittstelle

Die Schnittstelle trennt die Nachrichtenübersicht vom Detailabruf. Dadurch können aufrufende Pakete zuerst eine Liste anzeigen und Texte sowie Anhänge nur für ausgewählte Nachrichten laden. Die Rückgabewerte enthalten ausschließlich Typen dieses Pakets und der PHP-Standardbibliothek.

Die Übersicht enthält keine anbieterspezifischen Felder. IDs werden nur an denselben Adapter und dasselbe Postfach zurückgegeben; ihre interne Form ist kein Teil des Vertrags. Der Vertrag umfasst lesenden Zugriff, keine Markierung als gelesen, kein Verschieben und kein Löschen. Ein späterer Microsoft-Graph-Adapter kann die vorhandene Graph-Integration ergänzen, ohne dass aufrufende Pakete ihre API ändern müssen.

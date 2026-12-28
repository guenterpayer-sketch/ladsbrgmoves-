-- Migration: Abschnitt zu Plausible Analytics in der Datenschutzerklärung (vor "Cookies").
-- Alternativ im Adminbereich unter "Impressum & Datenschutz" von Hand einfügen.
-- Über phpMyAdmin einmalig ausführen. Ändert nichts, wenn der Text Plausible schon erwähnt.

UPDATE content_blocks
SET content_value = REPLACE(content_value, '<h2>Cookies</h2>', '<h2>Webanalyse mit Plausible Analytics</h2>
<p>Wir nutzen Plausible Analytics, einen Webanalysedienst eines Anbieters mit Sitz in
Estland, um zu verstehen, wie unsere Website genutzt wird, und unser Angebot zu verbessern.
Plausible verarbeitet die Daten in unserem Auftrag auf Servern in der Europäischen Union.</p>
<p>Erfasst werden die aufgerufene Seite, die Herkunft des Besuchs (z.B. eine verweisende
Website), Browser, Betriebssystem und Gerätetyp, der ungefähre Standort (Land, Region,
Stadt), Verweildauer und Scrolltiefe sowie Klicks auf externe Links, Datei-Downloads und
das Absenden von Formularen. Außerdem erfassen wir, wenn das Anmeldefenster für einen Kurs
oder Workshop geöffnet wird und um welches Angebot es geht. Ihre Eingaben im
Anmeldeformular werden nicht an Plausible übertragen.</p>
<p>Plausible setzt keine Cookies und speichert keine Informationen auf Ihrem Gerät. Ihre
IP-Adresse und die Browserkennung (User-Agent) werden beim Aufruf verarbeitet, um daraus
eine täglich wechselnde, gehashte Kennung zu bilden, mit der Besuche eines Tages
gezählt werden. IP-Adresse und vollständige Browserkennung werden nicht gespeichert. Eine
Wiedererkennung über mehrere Tage oder andere Websites hinweg findet nicht statt.</p>
<p>Rechtsgrundlage ist unser berechtigtes Interesse an der Auswertung und Verbesserung
unserer Website (Art. 6 Abs. 1 lit. f DSGVO). Sie können dieser Verarbeitung aus Gründen,
die sich aus Ihrer besonderen Situation ergeben, widersprechen; wenden Sie sich dazu an die
oben genannte Adresse. Die Statistikdaten werden gespeichert, solange wir Plausible nutzen.
Weitere Informationen: <a href="https://plausible.io/data-policy" target="_blank" rel="noopener">plausible.io/data-policy</a></p>

<h2>Cookies</h2>')
WHERE content_key = 'legal_datenschutz_body'
  AND content_value NOT LIKE '%Plausible Analytics%';

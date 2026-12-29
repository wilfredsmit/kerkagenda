# Overdracht van Kerkagenda

Voor wie de plug-in overneemt: beheerder, ontwikkelaar of een nieuw gesprek met een AI-assistent. Dit document legt uit wat er is gemaakt, waarom het zo is gemaakt en hoe je verdergaat. Bijgewerkt op 29 december 2026, bij versie 2.0.2.

| Zoek je | Kijk dan in |
|---|---|
| Wat de plug-in doet en hoe je hem installeert | [README.md](README.md) |
| Uitleg voor redacteuren | [handleiding-redacteuren.html](handleiding-redacteuren.html) |
| Welk bestand waarvoor is | [INDELING.md](INDELING.md) |
| De werkafspraken, ook voor een AI-assistent | [CLAUDE.md](CLAUDE.md) |
| Alle wijzigingen per versie | [readme.txt](kerkagenda/readme.txt), onder Changelog |

## Uitgangspunten

Voor elke wijziging gelden drie principes, uitgewerkt in [CLAUDE.md](CLAUDE.md):

- **Security by design**: beveiliging hoort bij het ontwerp, niet bij een controle achteraf.
- **Privacy by design**: zo min mogelijk gegevens, en niets van andere partijen laden zonder klik van de bezoeker.
- **Snel en zuinig**: na elke wijziging wordt nagegaan of de plug-in sneller kan of met minder toe kan.

Daarnaast stonden deze eisen vanaf het begin vast:

- Alleen standaardfuncties van WordPress, geen betaalde diensten.
- Werkt met het standaard blokthema en met de rol Redacteur.
- Nederlandse interface, tijdzone Europe/Amsterdam, zomertijd correct.
- Invoer valideren, uitvoer escapen, nonces en rechten controleren.
- Geen openbare formulieren en geen ledengegevens.
- Video's laden pas na een klik.
- Gegevens blijven bewaard als de plug-in wordt verwijderd.

De plug-in heeft geen buildstap en geen externe bibliotheken. Wat in de map staat, is wat er draait.

## Hoe het is ontstaan

De plug-in is van 23 tot en met 29 december 2026 gemaakt met Claude Code, in overleg met de beheerder van de website. Na elke stap werd er getest en zo nodig bijgestuurd. Git begint bij versie 1.14.1; van de versies daarvoor is alleen de lijst met wijzigingen bewaard.

| Versies | Wat er bijkwam |
|---|---|
| 1.0 – 1.14 | Diensten, activiteiten, vakanties, agenda per maand, abonnement, detailpagina's |
| 1.15 – 1.21 | Map per onderdeel, importeren uit Word, locaties, gezamenlijk overzicht |
| 1.22 – 1.25 | De naam Kerkagenda, GitHub, kaarten, cache legen, bijwerken met de updateknop |
| 1.26 – 1.31 | Komend en Verlopen, reservekopie, medewerking, afbeeldingen bij namen |
| 1.32 – 1.36 | Eigen kleuren en vorm, icoontjes, dupliceren, tabblad Codes |
| 1.37 – 1.39 | Kleur van titel en icoontjes, details in een venster |
| 2.0 | Nieuwe map en namen, geschikt voor andere kerken |

## Keuzes en redenen

**Nieuwe namen in 2.0.0.** Tot en met 1.39.0 heette de map `baptistengemeente-de-schutse` en begonnen alle namen met `bgds_`. Omdat andere kerken de plug-in willen gebruiken, zijn die vervangen door `kerkagenda` en `kagenda_`. `ka_` was te kort en kan botsen met andere plug-ins; `kerkagenda_activiteit` is te lang voor een inhoudstype in WordPress. Alleen de codes voor redacteuren beginnen voluit met `kerkagenda_`. Dit was eenmalig: elke website die 2.x gebruikt, hangt nu aan deze namen.

**Alles voor 1.x is weg (2.0.1).** Versie 2.0.0 zette de gegevens over en liet oude codes, blokken en abonnementsadressen nog werken. Op verzoek van de beheerder is dat verwijderd: de website draaide al op 2.0.0 met de nieuwe codes, er was een export uit 2.0.0 en de abonnementen waren nog niet aangekondigd. Komt er toch nog een website of reservekopie uit 1.x, gebruik dan eerst release 2.0.0.

**Wat eigen was aan De Schutse, is een instelling geworden**: de naam in de abonnementen en de link naar de online diensten.

**Het logo is een kruis van dagen (2.0.2)**, gekozen uit drie ontwerpen. De bron is `kerkagenda/algemeen/beeld/logo.svg`. Kleur `#1e73be`, ook de standaardkleur van kaarten en knoppen; tot 2.0.2 was die bruin. De PNG's in `logo/` hebben de namen en maten die wordpress.org vraagt; ze zitten niet in de zip.

**Preken zijn vervallen.** Die stonden in het eerste plan, maar zijn er op verzoek uitgehaald.

**`[bgds_vakanties]` is vervallen (1.37.0).** Vakanties zelf blijven: wekelijkse activiteiten gaan dan niet door.

**Bijzonderheden staan niet op de kaart (1.32.0).** Die tekst staat alleen op de pagina van de dienst.

**Tijden zijn altijd Nederlandse tijd**, ook als de website anders is ingesteld. In het abonnement staan ze in UTC, zodat zomertijd klopt.

**Namen in lijsten.** Sprekers, medewerking en locaties zijn lijsten. Een wijziging geldt daardoor overal. Een naam die nog in gebruik is bij een dienst of activiteit, kun je niet verwijderen.

**Importeren uit Word** neemt bewust geen namen van vrijwilligers over en bewaart het bestand niet. Het verwacht een vaste opzet, die in de [README](README.md#importeren-uit-word) staat.

**De paginacache wordt vanzelf geleegd**, ook zodra een dienst voorbij is. Zonder dat bleef op de startpagina een oude dienst staan.

**Bijwerken via GitHub.** WordPress haalt nieuwe versies van de releases van deze repository, zonder toegangscode. De repository moet daarom openbaar blijven.

**Venster Details bekijken.** De tabbladen en de rechterkolom komen uit `readme.txt`: bij een update uit die van de nieuwe versie op GitHub, anders uit de eigen. De schermafbeeldingen zitten als `algemeen/beeld/schermafbeelding-1.webp` enzovoort in de plug-in, zodat er niets van een andere website wordt geladen; nummer en volgorde horen bij de lijst onder Screenshots in `readme.txt`. Vervang ze samen met die in `schermafbeeldingen/`.

**Kleuren van de kaart en de detailpagina zijn gescheiden** (1.37.0 en 1.38.0). Witte letters op een donkere kaart waren op een witte detailpagina onzichtbaar.

**Het venster met details haalt de gewone detailpagina op** (1.39.0). Er is geen apart adres op de server bijgekomen, en zonder JavaScript of bij een fout opent gewoon de pagina. Het staat standaard uit.

## Lessen uit de praktijk

- **Divi** geeft koppen en lijsten eigen stijlen. Een kleur op een kop heeft daarom een eigen regel met twee klassen nodig. Divi vangt ook links met `#` op; gebruik die niet om te bladeren.
- **Na een update nog de oude opmaak?** Leeg de cache van de cacheplug-in, ook die van samengevoegde CSS en JavaScript (bij WP-Optimize: Minify).
- **Webadressen** worden na een update één keer ververst. Geeft een detailpagina of abonnement toch "niet gevonden", sla dan Instellingen → Permalinks opnieuw op.

## Een nieuwe versie maken

Nodig: Node.js, git en toegang tot de repository. PHP of een webserver is niet nodig.

1. Pas de code aan. `tests/testsite.sh` start een proefsite op http://127.0.0.1:9400.
2. Volg de stappen onder "Na een wijziging" in [INDELING.md](INDELING.md): versie ophogen, testen, zip maken en uitbrengen.
3. Werk ook de changelog in `readme.txt` en de handleiding bij.

De tests draaien op WordPress 7.1 en 7.2 met PHP 8.3. Ze gebruiken WordPress Playground en alleen verzonnen gegevens. Verandert de opzet van de reservekopie, hoog dan `VERSIE` op in `class-reservekopie.php` en zet een ouder bestand om in `lees()`; anders zijn oude reservekopieën niet meer te lezen.

## Bekende beperkingen

- Een dienst kan niet over middernacht heen lopen.
- Herhalen kan alleen wekelijks, niet om de week of maandelijks.
- Wijzig je de naam van een spreker, dan verandert de wijzigingsdatum in het abonnement niet mee. Een agenda-app kan de oude naam dan langer tonen.
- Vakanties heeft geen tabbladen Komend en Verlopen.
- Er zijn geen gestructureerde gegevens (schema.org) voor zoekmachines.

Niet gedaan: een controle met PHPCS of Plugin Check, en geautomatiseerd testen met Divi. De opmaak met Divi is alleen op de website zelf bekeken.

## Open punten

- Bekijk het venster met details (1.39.0) op de echte website, op de computer en op een telefoon.
- `[kerkagenda_eerstvolgende_dienst]` kan later misschien weg, omdat `[kerkagenda_diensten weergave="kaart" aantal="1"]` hetzelfde toont. Vervang hem dan eerst op de startpagina.

## Bij een echte overdracht

- [ ] Geef de opvolger toegang tot de GitHub-repository, of draag die over.
- [ ] Verandert het adres van de repository? Breng dan eerst een versie uit met het nieuwe adres. Het staat in `kerkagenda.php` (Plugin URI en Update URI), in `algemeen/class-bijwerken.php`, in de README en in de tests. Haal de oude repository pas weg als alle websites zijn bijgewerkt.
- [ ] Geef de opvolger een eigen beheerdersaccount in WordPress. Deel geen bestaande wachtwoorden.
- [ ] Maak als beheerder een reservekopie bij Kerkagenda → Reservekopie, met afbeeldingen. De diensten, activiteiten en instellingen staan niet in deze repository.
- [ ] Bewaar die reservekopie niet in deze repository, want die is openbaar.
- [ ] Wijs iemand aan die nieuwe versies van WordPress en PHP volgt en de tests daarop draait.

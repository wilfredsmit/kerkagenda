# Indeling van Kerkagenda

Alles van één onderdeel staat in één map van `kerkagenda/`.

| Map | Wat je er aanpast |
|---|---|
| `algemeen` | Menu, basis van formulieren, instellingen, codes en blokken, detailpagina, video, datum en tijd |
| `diensten` | Diensten: formulier (ook "Nieuwe dienst"), lijst, eerstvolgende dienst |
| `activiteiten` | Activiteiten: formulier, uitzonderingen, lijst |
| `vakanties` | Vakanties: formulier en lijst |
| `sprekers` | De lijst met sprekers |
| `medewerking` | De lijst met medewerking, zoals koren en combo's |
| `locaties` | De lijst met locaties en hun adres |
| `reservekopie` | Exporteren, importeren en alles verwijderen |
| `agenda` | Kaarten per maand, het overzicht van diensten en activiteiten samen, abonneerknoppen, iCal en het berekenen van data |

## Wat staat waar

| Je wilt | Bestand in de map van het onderdeel |
|---|---|
| Een veld in het formulier wijzigen | `class-diensten.php`, `class-activiteiten.php`, `class-vakanties.php` |
| Een instelling of kleur, of de uitleg daarbij | `class-...tab.php` |
| Een code voor op een pagina | `algemeen/class-codes.php`, de uitleg in `algemeen/class-codestab.php` |
| Wat er bij dupliceren meegaat | `NIET_DUPLICEREN` in `class-diensten.php` en `class-activiteiten.php` |
| De HTML op de website | `class-...blokken.php` |
| Het importeren uit Word | `diensten/class-rooster.php` leest het bestand, `diensten/class-dienstimport.php` is het scherm |
| De afbeelding bij een spreker, medewerking of locatie | `algemeen/class-lijstafbeelding.php` en `algemeen/lijstafbeelding.js` |
| Slug, kolommen en verwijderen in de lijsten met namen | `algemeen/class-lijstbeheer.php` |
| Vet en cursief in de bijzonderheden | `algemeen/class-opmaak.php` |
| Het logo en de brede afbeelding | `algemeen/beeld/`; de PNG's voor buiten de plug-in staan in `logo/` in de hoofdmap |
| De versiecontrole bij importeren | `reservekopie/class-reservekopie.php`, `lees()` |
| Bijwerken via GitHub | `algemeen/class-bijwerken.php` |
| Venster Details bekijken: tabbladen en rechterkolom uit `readme.txt` | `algemeen/class-leesmij.php` |
| Wanneer de paginacache wordt geleegd, en bij welke cacheplug-ins | `agenda/class-cache.php` |
| De icoontjes bij spreker, medewerking, locatie en tijd | `algemeen/class-icoon.php` |
| De ronding van de hoeken en de sterkte van de schaduw | `algemeen/class-vorm.php` |
| De opmaak op de website | `stijl.css`; gedeeld en standaardkleuren: `algemeen/stijl.css` |
| Een blok in de editor | `blokken.js` en `blokken/<naam>/block.json` |
| Een dienst of activiteit in een venster openen | `algemeen/class-lichtbak.php` en `algemeen/lichtbak.js` |
| De opmaak van de pagina van een dienst of activiteit | `algemeen/class-detailpagina.php` en `algemeen/stijl.css` |

Nieuwe klassen en tabbladen meld je aan in `kerkagenda.php`.

## Niet wijzigen

De mapnaam `kerkagenda`: met een andere map ziet WordPress dit als een nieuwe plug-in.

Namen die met `kagenda_` beginnen, zoals inhoudstypen, velden en opties, de codes met `kerkagenda_`, en de adressen van de agenda-abonnementen. Daar hangen bestaande gegevens, pagina's en abonnees aan.

## Na een wijziging

1. Versie ophogen: twee keer in het hoofdbestand, en in `readme.txt`. De teksten in `readme.txt` staan ook in het venster Details bekijken.
2. `tests/test.sh 7.2` en `tests/test.sh 7.1`
3. `./maak-zip.sh`, daarna `tests/zip-test.sh 7.2` en `tests/zip-test.sh 7.1`.
4. Vastleggen en uploaden, en daarna op GitHub een release maken met de tag `v1.2.3` (gelijk aan de versie) en `kerkagenda.zip` als bijlage. Pas dan bieden websites de nieuwe versie aan. Een conceptrelease of pre-release telt niet mee.

# Kerkagenda

WordPress-plug-in waarmee een kerk haar diensten, activiteiten en vakanties zelf beheert en op de website toont. Bezoekers kunnen zich op de agenda abonneren.

Vrij te gebruiken door elke kerk. De plug-in is volledig Nederlandstalig.

![Agenda van januari met kaarten voor diensten en activiteiten](schermafbeeldingen/agenda.png)

## Wat kan het

- **Diensten** met datum, spreker, medewerking, thema, afbeelding en een link om online te kijken.
- **Activiteiten**, eenmalig of wekelijks, met uitzonderingen per datum: vervallen of verplaatst.
- **Vakanties** waarin wekelijkse activiteiten vanzelf niet doorgaan.
- **Sprekers, medewerking en locaties** in een eigen lijst, zodat namen en adressen overal gelijk zijn, met eventueel een afbeelding.
- **Dupliceren** van een dienst of activiteit, met een nieuwe datum.
- **Importeren uit Word**: de diensten van een kwartaal in één keer overnemen uit een rooster.
- **Agenda-abonnement** (iCal) voor onder meer Apple Agenda, Google Agenda en Outlook.
- **Reservekopie** van alles, met afbeeldingen, ook om te verhuizen naar een andere website. Alleen voor beheerders.
- **Altijd actueel**: is een dienst voorbij, of wijzig je iets, dan wordt de paginacache vanzelf geleegd. Dat werkt met WP-Optimize en elf andere cacheplug-ins.
- **Details in een venster**: een dienst of activiteit opent naar keuze over de pagina heen, zonder de agenda te verlaten.
- **Vormgeving** is zelf in te stellen: kleuren apart voor diensten en activiteiten, de rand om de kaarten, de ronding van de hoeken en de schaduw.
- **Privacy**: geen openbare formulieren en geen ledengegevens. Een YouTube-video laadt pas na een klik.

## Schermafbeeldingen

De gegevens en namen op deze afbeeldingen zijn verzonnen.

### Op de website

**Overzicht van wat er komt**, met een zelf gekozen aantal

![Overzicht met vier komende diensten en activiteiten](schermafbeeldingen/overzicht.png)

**Pagina van een dienst**, met knoppen voor kaart en route

![Pagina van een nieuwjaarsdienst met afbeelding, spreker en locatie](schermafbeeldingen/dienst.png)

### In het beheer

**Een dienst invullen**

![Formulier om een dienst te bewerken](schermafbeeldingen/formulier.png)

**Locaties**

![Lijst met locaties, hun adres en waar ze worden gebruikt](schermafbeeldingen/locaties.png)

**Kleuren instellen**, met een voorbeeld dat meteen meeverandert

![Tabblad Activiteiten van de instellingen met kleurkiezers](schermafbeeldingen/instellingen.png)

## Wat is ervoor nodig

- WordPress 7.1 of nieuwer
- PHP 8.3 of nieuwer

De plug-in werkt met blokthema's en met klassieke thema's.

## Installeren

Download **[kerkagenda.zip](https://github.com/wilfredsmit/kerkagenda/releases/latest/download/kerkagenda.zip)** van de nieuwste versie. Gebruik niet de knop **Code → Download ZIP**: die geeft het hele project en kun je niet in WordPress installeren.

1. Ga in WordPress naar **Plugins → Nieuwe plugin → Plugin uploaden**.
2. Kies `kerkagenda.zip`, installeer en activeer.
3. Vul bij **Kerkagenda → Instellingen** de naam en het adres van de kerk, de link naar de online diensten en de standaardtijden in.
4. Zet de blokken of codes op de gewenste pagina's.

Bijwerken gaat met de gewone updateknop van WordPress, bij **Plugins** of bij **Kerkagenda → Instellingen**. Verwijder je de plug-in, dan blijven alle gegevens bewaard.

### Overstappen van versie 1.x

Sinds 2.0.0 staat de plug-in in een andere map. Daarom gaat het deze ene keer anders:

1. Maak een reservekopie van de hele website, met de database. Terug naar 1.x kan alleen daarmee.
2. Upload `kerkagenda.zip` bij **Plugins → Nieuwe plugin → Plugin uploaden** en klik op **Plugin activeren**. De oude versie gaat vanzelf uit en alle gegevens gaan over.
3. Bekijk de website en verwijder daarna de oude Kerkagenda. Dat wist geen gegevens.

Bestaande codes, blokken en agenda-abonnementen blijven werken. Eigen CSS met `.bgds-` pas je zelf aan naar `.kagenda-`. Meer hierover staat in [readme.txt](kerkagenda/readme.txt).

Zelf de zip maken uit de code kan met `./maak-zip.sh`.

## Op een pagina zetten

Voor elk onderdeel is er een blok in de editor. Op plekken waar dat niet kan, gebruik je een code:

| Code | Wat het toont |
|---|---|
| `[kerkagenda_agenda]` | De agenda per maand |
| `[kerkagenda_overzicht aantal="5"]` | De eerstvolgende diensten en activiteiten samen |
| `[kerkagenda_eerstvolgende_dienst weergave="kaart"]` | De eerstvolgende dienst als compacte kaart |
| `[kerkagenda_diensten]` | De komende diensten als lijst |
| `[kerkagenda_diensten weergave="kaart"]` | De komende diensten als kaarten |
| `[kerkagenda_activiteiten]` | De komende activiteiten |
| `[kerkagenda_abonneren]` | Knop om op de agenda te abonneren |

Alle codes met hun mogelijkheden staan in het beheer bij **Kerkagenda → Instellingen**.

## Meer lezen

- [Handleiding voor redacteuren](handleiding-redacteuren.html) (download het bestand en open het in een browser)
- [Wijzigingen per versie](kerkagenda/readme.txt)
- [Indeling van de code](INDELING.md)
- [Overdracht: keuzes, werkwijze en open punten](OVERDRACHT.md)
- [Werkafspraken, met security en privacy by design](CLAUDE.md)

## Testen

De tests draaien in [WordPress Playground](https://wordpress.org/playground/). Daarvoor is alleen Node.js nodig.

```bash
tests/test.sh 7.2
```

## Importeren uit Word

Het rooster is een `.docx` met een tabel: links de namen van de rijen, daarnaast één kolom per dienst.

| Rij | Inhoud |
|---|---|
| Datum (verplicht) | Bijvoorbeeld `zondag 03-01-2027`, met eventueel op een nieuwe regel de naam van de dienst, zoals Avondmaal |
| Voorganger | De spreker |
| Medewerking | Bijvoorbeeld een koor |
| Video | Een x betekent: niet online te zien |

Alle andere rijen worden overgeslagen. Er mogen meer tabellen in het bestand staan.

## Herkomst

Kerkagenda is in 2026 gemaakt voor Baptistengemeente de Schutse in Hoogeveen, en sinds versie 2.0.0 geschikt voor andere kerken.

## Licentie

[GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html)

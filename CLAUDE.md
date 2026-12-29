# Werkafspraken voor Kerkagenda

WordPress-plug-in voor diensten, activiteiten en agenda van een kerk. Lees eerst [OVERDRACHT.md](OVERDRACHT.md) (keuzes en redenen) en [INDELING.md](INDELING.md) (wat waar staat).

## Samenwerken

- Antwoord in het Nederlands, in gewone taal: de beheerder is geen programmeur.
- Leg bij een grotere wijziging eerst een kort plan voor en wacht op akkoord.
- Vastleggen, uploaden en een release maken doe je alleen als de beheerder dat vraagt.
- Meld eerlijk wat niet is getest, zoals de werking met Divi op de echte website.

## Security by design

Beveiliging is onderdeel van het ontwerp, niet een controle achteraf.

- Valideer alle invoer aan de serverkant, ook uit instellingen, importbestanden en webadressen.
- Escape alle uitvoer op de plek waar die wordt getoond, passend bij de plaats (HTML, attribuut, URL, CSS, JavaScript).
- Controleer bij elke actie die iets wijzigt zowel de nonce als het recht van de gebruiker. Geef zo min mogelijk rechten.
- Gebruik de functies van WordPress; schrijf geen eigen SQL als dat niet nodig is, en anders met `$wpdb->prepare()`.
- Voeg geen openbare formulieren of openbare schrijfacties toe. Toon nooit concepten, privé-items of items met een wachtwoord.
- Schrijf bij nieuwe invoer of een nieuwe actie ook tests met foute en kwaadaardige invoer en met een gebruiker zonder rechten.

## Privacy by design

- Verwerk geen leden- of bezoekersgegevens. Leg alleen vast wat voor de agenda nodig is.
- Laad niets van andere partijen zonder klik van de bezoeker: geen externe lettertypen, scripts, kaarten of statistieken. Een video laadt pas na een klik.
- De controle op nieuwe versies bij GitHub stuurt geen gegevens over de website mee. Houd dat zo.
- Importeren neemt geen namen van vrijwilligers over en bewaart het bestand niet.
- **Deze repository is openbaar.** Zet er nooit wachtwoorden, sleutels, reservekopieën, echte namen, e-mailadressen of interne adressen in. Gebruik in tests en schermafbeeldingen alleen verzonnen gegevens.

## Snel en zuinig

Loop na elke wijziging deze punten na en verbeter de code waar nodig, vóór het opleveren:

- **Database:** geen zoekopdrachten in een lus. Haal gegevens in één keer op, met een maximum, en gebruik de cache van WordPress. Een langere lijst mag niet per item extra vragen kosten.
- **Bestanden:** laad CSS en JavaScript alleen op pagina's die ze gebruiken, met `defer`. Geen bibliotheken als de browser of WordPress het zelf kan.
- **Afbeeldingen:** gebruik passende formaten met `srcset` en `sizes`, nooit onnodig het origineel.
- **Opties en taken:** bewaar weinig, laad alleen automatisch wat elke pagina nodig heeft, en plan geen overbodige achtergrondtaken.
- **Opruimen:** verwijder code, CSS en instellingen die door de wijziging niet meer nodig zijn.

Meet bij een wijziging aan lijsten, agenda of abonnement het aantal databasevragen voor en na, met `get_num_queries()`, en meld een toename. Snelheid gaat nooit ten koste van beveiliging, privacy, juiste gegevens of leesbare code. Is er niets te winnen, verander dan niets.

## Vaste grenzen

- Alleen standaardfuncties van WordPress; geen betaalde diensten, buildstap of externe bibliotheken.
- Moet werken met het standaard blokthema, met klassieke thema's zoals Divi en met de rol Redacteur.
- Bruikbaar voor elke kerk: niets van één gemeente vast in de code, maar als instelling. Oude namen staan alleen in de map `overstap`.
- Nederlandse interface. Alle tijden zijn Europe/Amsterdam, met juiste zomertijd.
- Wijzig nooit de mapnaam en text domain `kerkagenda`, het voorvoegsel `kagenda_`, de codes `kerkagenda_…` of de adressen van de abonnementen.
- Gegevens blijven bewaard bij bijwerken en verwijderen. Verandert de opslag, zet bestaande gegevens dan om en test dat.
- Verwijder geen functie of code zonder akkoord.

## Opleveren

1. Test: volg "Na een wijziging" in [INDELING.md](INDELING.md), op alle ondersteunde versies van WordPress. Alles moet slagen.
2. Bekijk een zichtbare wijziging in de browser, breed en op telefoonformaat.
3. Loop de punten bij security, privacy en snelheid na en meld kort de uitkomst.
4. Verhoog de versie en werk de changelog, de handleiding en zo nodig README, INDELING en OVERDRACHT bij.
5. Lever `kerkagenda.zip` en `handleiding-redacteuren.html` op.

De tests zijn zwaar voor een gewone laptop: draai er hooguit een paar tegelijk (`TEGELIJK=2`).

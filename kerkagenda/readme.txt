=== Kerkagenda ===
Requires at least: 7.1
Tested up to: 7.2
Requires PHP: 8.3
Stable tag: 2.0.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Diensten, activiteiten en agenda van een kerk beheren en tonen.

== Description ==

Met Kerkagenda beheert een kerk zelf haar diensten, activiteiten en vakanties en toont die op de website. Bezoekers kunnen zich op de agenda abonneren.

= Wat kan het =

* Diensten met datum, tijd, spreker, medewerking, thema en een link om online te kijken.
* Diensten van een kwartaal in één keer overnemen uit het rooster in Word.
* Lijst met locaties en adressen, te kiezen bij diensten en activiteiten.
* Een afbeelding bij elke spreker, medewerking en locatie.
* Agenda met eenmalige en wekelijkse activiteiten, uitzonderingen en vakanties.
* Reservekopie van alles, ook om te verhuizen naar een andere website.
* Agenda-abonnement (iCal) voor onder meer Apple Agenda, Google Agenda en Outlook.

Redacteuren en beheerders kunnen alles invoeren. Exporteren, importeren en alles verwijderen kan alleen een beheerder. Auteurs en abonnees hebben geen toegang.
Alle tijden zijn Nederlandse tijd (Europe/Amsterdam), ook als de website anders is ingesteld.

= Blokken =

* Eerstvolgende dienst
* Dienstenlijst: komende of afgelopen diensten, eventueel van één spreker
* Activiteitenlijst: de komende activiteiten
* Agenda: per maand de diensten en activiteiten samen
* Komende diensten en activiteiten: één overzicht, zonder bladeren
* Abonneer op agenda

= Korte codes =

Voor plekken waar je geen blok kunt gebruiken:

* [kerkagenda_agenda]
* [kerkagenda_overzicht aantal="10"], de eerstvolgende diensten en activiteiten samen; aantal is 1 tot en met 50
* [kerkagenda_eerstvolgende_dienst weergave="tekst"], weergave is tekst of kaart
* [kerkagenda_diensten periode="komend" aantal="10" spreker="" weergave="lijst"], periode is komend of afgelopen; weergave is lijst of kaart
* [kerkagenda_activiteiten aantal="10"]
* [kerkagenda_details id="123" breedte="normaal"], zonder id de eerstvolgende dienst; breedte is normaal of breed
* [kerkagenda_abonneren feed="alles" uitlijning="links"], feed is alles, diensten of agenda; uitlijning is links, midden of rechts

= Adressen van de agenda-abonnementen =

* /kalender/agenda.ics: diensten en activiteiten
* /kalender/diensten.ics: alleen diensten
* /kalender/activiteiten.ics: alleen activiteiten

De naam van de agenda in de agenda-app is de naam van de kerk bij Kerkagenda > Instellingen > Algemeen.
De website moet via https bereikbaar zijn; anders werkt de abonneerknop niet in Apple Agenda.

= Privacy =

De plug-in heeft geen openbare formulieren en bewaart geen gegevens van bezoekers of leden.
Bij het importeren van een rooster worden namen van vrijwilligers niet overgenomen en wordt het bestand niet bewaard.
Voor de controle op nieuwe versies maakt de website verbinding met github.com. Het adres van de website of andere gegevens worden daarbij niet meegestuurd.
Een video op de website laadt pas nadat de bezoeker erop klikt, via youtube-nocookie.com.

== Installation ==

1. Ga als beheerder naar Plugins > Nieuwe plugin > Plugin uploaden.
2. Kies kerkagenda.zip, installeer en activeer. In de lijst met plug-ins staat hij als Kerkagenda.
3. Loop de tabbladen bij Kerkagenda > Instellingen na: naam en adres van de kerk, hoeken en schaduw, kleuren, link naar de online diensten en standaardtijden.
4. Zet de blokken op de gewenste pagina's.

Vanaf versie 1.25.0 meldt WordPress nieuwe versies zelf. Een beheerder klikt op Bijwerken bij Plugins, of op de knop bij Kerkagenda > Instellingen.
WordPress controleert dit twee keer per dag; met Zoeken naar updates kan het meteen. Na het bijwerken wordt de paginacache geleegd.
Bijwerken met een zip kan ook: upload de nieuwe zip en kies voor vervangen.

= Overstappen van versie 1.x =

Dat kan alleen via versie 2.0.0. Werk vanaf 1.x dus niet meteen bij naar een nieuwere versie, want dan zijn de gegevens niet zichtbaar.
Haal 2.0.0 op bij https://github.com/wilfredsmit/kerkagenda/releases/tag/v2.0.0 en volg de stappen die daar staan. Vervang daarna op de pagina's codes die met bgds_ beginnen door kerkagenda_, voeg oude blokken opnieuw toe, en werk dan bij.

== Frequently Asked Questions ==

= Wat gebeurt er met de gegevens als ik de plug-in verwijder? =

Die blijven bewaard. Verwijderen wist geen diensten, activiteiten, vakanties, sprekers, medewerking, locaties of instellingen.
Ze zijn dan niet zichtbaar, maar komen terug zodra de plug-in weer is geïnstalleerd en geactiveerd.
Wil je ze echt kwijt, kies dan eerst Kerkagenda > Reservekopie > Alles verwijderen.

= Een dienst of activiteit geeft "pagina niet gevonden" =

Ga naar Instellingen > Permalinks en klik op Wijzigingen opslaan.

= De website toont nog een dienst die al voorbij is =

Dan toont de website een bewaarde pagina (cache). Kerkagenda leegt de paginacache zelf, een minuut nadat een dienst, activiteit of vakantie voorbij is en bij een nieuwe maand. De eerste bezoeker daarna kan nog één keer de oude pagina zien.
Dat werkt met WP-Optimize, WP Super Cache, W3 Total Cache, WP Fastest Cache, LiteSpeed Cache, WP Rocket, Cache Enabler, Breeze, Hummingbird, SiteGround Speed Optimizer, Nginx Helper en Proxy Cache Purge. Zonder cacheplug-in hoeft er niets geleegd te worden.
Een andere cacheplug-in, of een cache van de hosting zonder een van deze plug-ins, wordt niet vanzelf geleegd. Stel daar een bewaartijd van hooguit een uur in, of sluit de pagina's met de agenda uit. Een ontwikkelaar kan de actie kagenda_paginacache_legen gebruiken.

== Screenshots ==

1. De agenda per maand, met diensten en activiteiten samen
2. Een overzicht van wat er komt, met een zelf gekozen aantal
3. De pagina van een dienst, met knoppen voor kaart en route
4. Een dienst invullen in het beheer
5. Locaties, met adres en waar ze worden gebruikt
6. Kleuren instellen, met een voorbeeld dat meteen meeverandert

== Changelog ==

= 2.0.3 =
* Het venster Details bekijken bij Plugins heeft nu tabbladen: Beschrijving, Installatie, Changelog en Schermafbeeldingen.
* Rechts in dat venster staan onder meer de versie, de datum van de laatste update en welke versies van WordPress en PHP nodig zijn.

= 2.0.2 =
* Kerkagenda heeft een eigen logo. Het staat bij Kerkagenda > Instellingen, bij een nieuwe versie op Dashboard > Updates en als brede afbeelding in het venster met details van de update.
* De standaardkleuren van kaarten en knoppen zijn blauw in plaats van bruin. Kleuren die je zelf bij Kerkagenda > Instellingen hebt gekozen, blijven zoals ze zijn.

= 2.0.1 =
* Opgeruimd: alles voor versie 1.x is weg. Codes en blokken met de oude naam bgds en de oude adressen van de agenda-abonnementen werken niet meer. Vervang [bgds_...] eerst door [kerkagenda_...]. Abonnees met een oud adres abonneren zich opnieuw.
* Overstappen vanaf 1.x kan alleen nog via 2.0.0. Een reservekopie uit 1.x is niet meer te importeren; een uit 2.0.0 wel.

= 2.0.0 =
* Kerkagenda is nu geschikt voor elke kerk. De naam van de kerk staat bij Kerkagenda > Instellingen > Algemeen en komt in de naam van de agenda-abonnementen. Vul je niets in, dan is het de naam van de website.
* De link naar de online diensten is op een nieuwe website leeg en mag leeg blijven. Dan staat er nergens een link of "Live online".
* De plug-in staat in de map kerkagenda en alle namen beginnen met kagenda. Bestaande diensten, activiteiten, lijsten en instellingen gaan bij het activeren vanzelf over. Volg de stappen bij de release van 2.0.0.
* De codes heten nu [kerkagenda_agenda], [kerkagenda_diensten] enzovoort. Codes en blokken met de oude naam blijven werken.
* Nieuwe abonnees krijgen een algemeen adres, zoals /kalender/agenda.ics. De oude adressen blijven werken.
* Reservekopieën uit 1.x zijn gewoon te importeren.
* Bij Rooster importeren staat welke opzet het Word-bestand moet hebben.

= 1.39.0 =
* Nieuw: een dienst of activiteit kan in een venster over de pagina heen openen (lightbox). Zet dit aan bij Kerkagenda > Instellingen > Algemeen met Details openen in een venster; standaard staat het uit. De gewone detailpagina en alle links blijven werken.

= 1.38.0 =
* Nieuw: een eigen kleur voor de icoontjes op de detailpagina, apart voor diensten en activiteiten. Laat je die leeg, dan hebben ze de kleur van de tekst. Voorheen volgden ze de kaart, waardoor witte icoontjes op een witte pagina onzichtbaar waren.
* De knop "Bekijk de dienst online" heeft de kleur van de kaart als ondergrond, zodat lichte letters ook daar leesbaar zijn.

= 1.37.0 =
* De kleur van de titel op de kaart werkt nu ook als het thema koppen een eigen kleur geeft, zoals Divi. Voorheen won de kleur van het thema.
* Nieuw: een eigen kleur voor de titel op de detailpagina, apart voor diensten en activiteiten. Laat je die leeg, dan geldt de kleur van het thema.
* De omschrijving op de kaart heeft een eigen kleur en verandert dus niet meer mee met de titel. Een kleur die je al had gekozen, blijft voor beide gelden.
* De code [bgds_vakanties] en het blok Vakanties zijn vervallen. Vakanties zelf blijven: wekelijkse activiteiten gaan dan niet door.

= 1.36.0 =
* Alle codes staan bij elkaar op een nieuw tabblad Codes bij Kerkagenda > Instellingen. De tabbladen Agenda en Vakanties zijn vervallen; daar was niets in te stellen.
* Nieuw: Dupliceren bij diensten en activiteiten, in de lijst en bij het bewerken. De kopie is een concept zonder datum.
* Het formulier van een dienst is verdeeld in Wanneer, Wie, Inhoud, Waar en Online.
* "Diensten importeren" heet nu "Rooster importeren", en "Export en import" heet "Reservekopie".
* "Nieuwe activiteit" staat niet meer in het menu; de knop staat boven de lijst met activiteiten.
* "Slug" en "Beschrijving" zijn weg bij sprekers en medewerking. Ze deden niets.
* Verander je de naam van een spreker of locatie, dan kun je de oude naam daarna weer als nieuwe naam gebruiken. Voorheen koos WordPress dan de gewijzigde naam.

= 1.35.2 =
* Een spreker of medewerking die nog bij een dienst staat, kun je niet meer verwijderen, net als een locatie. Voorheen verdween de naam ongemerkt bij alle diensten.
* Na het verwijderen van een naam uit een lijst wordt de paginacache geleegd.
* "Snel bewerken" en het filter "Alle datums" zijn weg bij diensten, activiteiten en vakanties. Die gingen over de publicatiedatum, waardoor een dienst van de website kon verdwijnen.
* De agenda, lijsten en het agenda-abonnement hebben veel minder databasevragen nodig.

= 1.35.1 =
* Op de pagina van een dienst staat de knop "Bekijk de dienst online" nu rechts bovenaan, boven de spreker, met het icoontje van "Live online". Op een telefoon staat de knop onder de tekst.

= 1.35.0 =
* Bij de spreker, medewerking en locatie staat overal op de website een icoontje.
* Op de kaart van een komende dienst staat "Live online" als Livestream is aangevinkt. Na afloop verdwijnt dat vanzelf.
* De rand om de kaarten kun je dikker maken, of weghalen, met een eigen dikte en kleur voor diensten en activiteiten. Dat kan bij Kerkagenda > Instellingen, op de tabbladen Diensten en Activiteiten.

= 1.34.0 =
* Bij Kerkagenda > Instellingen > Algemeen stel je de ronding van de hoeken in, van recht tot de ronding die je gewend bent, en de sterkte van de schaduw. Zonder aanpassing verandert er niets.
* De paginacache wordt nu ook geleegd bij elf andere cacheplug-ins, waaronder WP Super Cache, W3 Total Cache, LiteSpeed Cache en WP Rocket.
* Na het toevoegen, wijzigen of weghalen van een dienst, activiteit of vakantie wordt de hele paginacache geleegd. Voorheen kon een aparte pagina met de agenda nog de oude gegevens tonen.

= 1.33.0 =
* Diensten en activiteiten hebben elk hun eigen kleuren. Je stelt ze in bij Kerkagenda > Instellingen, op de tabbladen Diensten en Activiteiten. Bij de update krijgen activiteiten de kleuren die ze al hadden.
* Het tabblad Agenda heeft geen kleuren meer. De kleur van de maandtitel staat nu op het tabblad Algemeen.
* Bij de kleuren staat duidelijker waar ze voor gelden.
* Na het opslaan van instellingen wordt de paginacache van WP-Optimize vanzelf geleegd.

= 1.32.0 =
* Op de kaarten van diensten staat de tekst uit Bijzonderheden niet meer. Die staat nog wel op de pagina van de dienst zelf.

= 1.31.0 =
* Bij Kerkagenda > Medewerking wordt de slug vanzelf gemaakt uit de naam, ook als je de naam later wijzigt. Het invulveld voor de slug is weg.

= 1.30.0 =
* Kies een afbeelding uit de mediabibliotheek bij een spreker, medewerking of locatie. Die staat in de rechterkolom op de pagina van elke dienst met die naam; bij een activiteit gaat het om de locatie.
* De afbeeldingen gaan mee bij exporteren en importeren.
* Na het wijzigen van een spreker, medewerking of locatie wordt de paginacache van WP-Optimize geleegd.

= 1.29.0 =
* Medewerking is een eigen veld bij een dienst, met een eigen lijst bij Kerkagenda > Medewerking. Op de pagina van de dienst staat het tussen spreker en locatie; leeg blijft het weg. Dit vervangt de oplossing uit 1.28.1.
* Regels als "Medewerking: Combo" in de bijzonderheden gaan bij de update één keer vanzelf naar het nieuwe veld. Ook het importeren uit Word vult dit veld.
* In de bijzonderheden van een dienst kun je tekst vet en cursief maken.
* Importeren controleert het versienummer: een reservekopie uit een nieuwere versie van Kerkagenda wordt geweigerd, een oudere wordt omgezet.

= 1.28.1 =
* Op de pagina van een dienst staat de medewerking nu rechts, tussen spreker en locatie.

= 1.28.0 =
* Nieuw voor beheerders: Kerkagenda > Export en import. Download alles als reservekopie, met afbeeldingen, en zet die terug op dezelfde of een andere website.
* Daar kun je ook alles in één keer verwijderen. Dat kan pas na een waarschuwing en het typen van een woord.

= 1.27.0 =
* Ook bij een activiteit komt de datum in het webadres, en dat loopt mee als je de datum wijzigt. Dit geldt ook voor een gekopieerde activiteit of dienst.
* Wijzig je de datum van een gepubliceerde dienst of activiteit, dan verandert het webadres mee. Het oude adres stuurt bezoekers door. Een zelfgekozen adres blijft staan.

= 1.26.0 =
* Tabbladen Komend en Verlopen boven de lijst met diensten en die met activiteiten in het beheer. Bij Komend staat de eerstvolgende dienst bovenaan.

= 1.25.2 =
* Lagere kaarten in de maandagenda, op de computer en op de telefoon: kleinere afbeelding en minder witruimte.

= 1.25.1 =
* Meer ruimte tussen het adres en de knoppen Toon kaart en Route op de pagina van een dienst of activiteit.

= 1.25.0 =
* Nieuwe versies verschijnen vanzelf bij de updates van WordPress en zijn met één klik te installeren. Ze komen van de GitHub-pagina van Kerkagenda.
* Na een update wordt de paginacache van WP-Optimize één keer geleegd.

= 1.24.0 =
* De dienstenlijst kan ook als kaarten: [bgds_diensten weergave="kaart"], of kies het bij het blok.

= 1.23.0 =
* De paginacache van WP-Optimize wordt geleegd zodra een dienst, activiteit of vakantie voorbij is, zodat de website steeds de eerstvolgende dienst toont.

= 1.22.2 =
* Het menu Agenda in het beheer heet nu Kerkagenda.

= 1.22.1 =
* Het hoofdbestand heet nu kerkagenda.php. Na het bijwerken moet je de plug-in daarom één keer opnieuw activeren. Gegevens en instellingen blijven bewaard.

= 1.22.0 =
* Naam, versienummer en GitHub-adres van de plug-in staan bovenaan bij Kerkagenda > Instellingen.

= 1.21.1 =
* De plug-in heet nu Kerkagenda. Gegevens, codes, webadressen en agenda-abonnementen blijven gelijk.

= 1.21.0 =
* Nieuw onderdeel Locaties, te kiezen bij diensten en activiteiten. Een wijziging van naam of adres geldt overal.
* Activiteiten op een locatie met een adres krijgen ook knoppen voor kaart en route.
* Eerder ingevulde locaties komen vanzelf in de lijst. Maak voor het bijwerken wel een reservekopie: een oudere versie van de plug-in toont ze niet meer.

= 1.20.0 =
* Komende diensten en activiteiten samen in één overzicht, met een zelf gekozen aantal: [bgds_overzicht aantal="10"].
* Een maand zonder diensten of activiteiten is netter vormgegeven, met een eigen tekst voor voorbije maanden.

= 1.19.0 =
* Bij het importeren van diensten kun je afbeeldingen kiezen of uploaden, per dienst of voor alle aangevinkte diensten tegelijk.
* Opgelost: in sommige thema's deden de knoppen voor de vorige en volgende maand niets.

= 1.18.0 =
* Diensten importeren uit het kwartaalrooster in Word, met een controlescherm vooraf.

= 1.17.0 =
* Knop "Terug" naast de titel op de pagina van een dienst of activiteit.

= 1.16.0 =
* Eerstvolgende dienst als compacte kaart, bijvoorbeeld voor de startpagina: [bgds_eerstvolgende_dienst weergave="kaart"].

= 1.15.0 =
* Instellingen verdeeld over tabbladen: Algemeen, Agenda, Diensten, Activiteiten en Vakanties, elk met de codes die erbij horen.
* Nieuw in te stellen: begintijd en duur van diensten, en duur van activiteiten.
* Nieuwe codes en blokken: [bgds_activiteiten], [bgds_vakanties] en [bgds_diensten spreker="..."].
* Bestanden per onderdeel in een eigen map. Gegevens, bestaande codes en webadressen zijn gelijk gebleven.

= 1.14.1 =
* Kleine afbeelding op de agendakaart nu ook bij activiteiten.

= 1.14.0 =
* Agenda toont bij een dienst met een afbeelding een kleine versie daarvan op de kaart.

= 1.13.3 =
* Kaarten van de agenda en de dienstenlijst springen niet meer in als het thema lijsten laat inspringen.

= 1.13.2 =
* Pagina van een dienst of activiteit toont nu ook in een klassiek thema het menu en de voettekst van de website.

= 1.13.1 =
* Andere locatie van een dienst staat nu ook in de agenda, bij de eerstvolgende dienst en in het agenda-abonnement.
* Snel bewerken en bulkacties publiceren geen dienst of activiteit zonder datum meer.
* Pagina met een wachtwoord toont nu het wachtwoordveld.
* Bladerlinks van de agenda blijven altijd op de eigen website.

= 1.13.0 =
* Code [bgds_details] om de gegevens van een dienst of activiteit op elke pagina te zetten.

= 1.12.1 =
* Afbeelding op de detailpagina gecentreerd.

= 1.12.0 =
* Detailpagina: titel, datum en tijd, en afbeelding onder elkaar, daaronder de twee kolommen.

= 1.11.1 =
* De pagina van een activiteit toont alleen de eerstvolgende keer.

= 1.11.0 =
* De pagina van een activiteit heeft dezelfde opmaak als die van een dienst.

= 1.10.0 =
* Nieuwe opmaak voor de pagina van een dienst, met afbeelding, locatie en knoppen voor kaart en route.

= 1.9.0 =
* Diensten, activiteiten, vakanties, sprekers en instellingen staan samen in één beheermenu Agenda.

= 1.8.0 =
* Agenda toont onder de komende activiteiten ook de eerdere diensten van de lopende maand.

= 1.7.2 =
* Maand boven de agenda begint met een hoofdletter.

= 1.7.1 =
* Maand boven de agenda in gewone letters; bladerknoppen rechts en met ronde hoeken.

= 1.7.0 =
* Abonneerknoppen links, in het midden of rechts.

= 1.6.1 =
* Abonneren met kleine knoppen naast elkaar.

= 1.5.0 =
* Korte codes om onderdelen op elke pagina te zetten.

= 1.4.0 =
* Transparantie van achtergronden instelbaar.

= 1.3.0 =
* Kleuren aanpasbaar bij Diensten > Instellingen.

= 1.2.0 =
* Agenda als kaarten met datum, tijd en omschrijving.

= 1.1.0 =
* Agenda per maand, met pijlen om te bladeren.

= 1.0.0 =
* Eerste versie.

<?php

/*
 * Demodata gebaseerd op de bedrijven en vacaturetitels van het huidige platform.
 * Omschrijvingen worden in de seeder gegenereerd. Voor productie migreer je de
 * echte data vanuit de database van het vorige platform.
 */

return [
    'sectors' => [
        'Bouw & Infra', 'Financieel & Administratie', 'Horeca & Toerisme', 'ICT & Software',
        'Logistiek & Transport', 'Marketing & Communicatie', 'Onderwijs', 'Overheid & Non-profit',
        'Retail', 'Sales & Klantcontact', 'Techniek & Installatie', 'Zorg & Welzijn',
    ],

    // Andere gemeentesites: [gemeente, soort plaats, merkkleur]
    'sites' => [
        ['Sliedrecht', 'dorp', '#0057a8'],
        ['Molenlanden', 'gemeente', '#2e7d32'],
        ['Gorinchem', 'stad', '#b71c1c'],
        ['Papendrecht', 'dorp', '#6a1b9a'],
        ['Goeree', 'eiland', '#f4b400'],
    ],

    // Voorbereide bedrijven (prospects) voor het opvolgbord
    'prospects' => [
        'Bakkerij Van Wijngaarden', 'Rijwielhandel De Bruin', 'Kooijman Betimmeringen', 'Van Bergeijk Transport',
        'Timmerbedrijf Aan de Wiel', 'Adriaanse Houtbouw', 'EHBO Giessendam', 'Alblasserwaard Makelaars',
        'Amarezorg', 'Slagerij Bart Adriaanse', 'Ambachtsheer Interieurs', 'Apotheek Hagi',
        'Aqua Delta', 'Van Lomwel Verbouw', 'Loeve Fotografie', 'Arvaltech',
        'Timmerfabriek Solide', 'BUTO Schilderwerken', 'Creon Logistics', 'Damen Marine Components',
        'Elektroservice Holland', 'Dubbeldam Schade', 'Aannemingsbedrijf Stam', 'Bode Freight Protection',
        'Bakkerij De Pauw', 'Buyk Constructies', 'Bouwmaatschappij Midden-Nederland', 'De Kuiper Infrabouw',
        'Deurenfabriek Van der Plas', 'Exalto Industrie', 'Glashandel Van Noordenne', 'Kapsalon Hagi',
    ],

    // naam => [sector, pakket, website]
    'companies' => [
        'Vinea Installatiegroep B.V.' => ['Bouw & Infra', 'groot', 'https://www.vinea.nl'],
        'Museum de Koperen Knop' => ['Overheid & Non-profit', 'klein', null],
        'Gemeente Hardinxveld-Giessendam' => ['Overheid & Non-profit', 'middel', 'https://www.hardinxveld-giessendam.nl'],
        'Deelcafé De Buurman' => ['Zorg & Welzijn', 'klein', null],
        'Betonijzerbuigcentrale en Handelmaatschappij B.V.' => ['Bouw & Infra', 'middel', null],
        'Den Dunnen Hoveniers B.V.' => ['Bouw & Infra', 'middel', 'https://www.dendunnenhoveniers.nl'],
        'Platform Sociaal Domein Hardinxveld-Giessendam' => ['Zorg & Welzijn', 'klein', null],
        'Blokland Bouwpartners B.V.' => ['Bouw & Infra', 'klein', null],
        'Soloan B.V.' => ['Techniek & Installatie', 'klein', null],
        'De Lange Wei - De Rembrandthof' => ['Zorg & Welzijn', 'klein', null],
        'Van Noordenne Wapeningsstaal' => ['Bouw & Infra', 'klein', null],
        'MTH Interieurmakers' => ['Bouw & Infra', 'klein', null],
        'Everspack' => ['Logistiek & Transport', 'klein', null],
        'Prestobouw B.V.' => ['Bouw & Infra', 'klein', null],
        'Van Hoften Installatietechniek B.V.' => ['Bouw & Infra', 'klein', null],
        'Technische Hijsunie' => ['Sales & Klantcontact', 'klein', null],
        'Van der Meijden Yacht Interiors B.V.' => ['Bouw & Infra', 'klein', null],
        'Mustang BV' => ['ICT & Software', 'klein', 'https://www.mustang.dev'],
        'BM van Houwelingen' => ['Bouw & Infra', 'klein', null],
        'Bampro Marine B.V.' => ['Techniek & Installatie', 'klein', null],
        'Laskar Puntlastechniek B.V.' => ['Logistiek & Transport', 'klein', null],
        'MSA-Service BV' => ['Techniek & Installatie', 'klein', null],
        'JL Muns BV' => ['Techniek & Installatie', 'klein', null],
        'de Jong en Vitaal - Centrum voor fysiotherapie' => ['Zorg & Welzijn', 'klein', null],
    ],

    // [bedrijf, titel, soort, uren min, uren max, sector (optioneel, anders die van het bedrijf)]
    'vacancies' => [
        ['Platform Sociaal Domein Hardinxveld-Giessendam', 'Vrijwilligers als actieve leden voor de participantenraad', 'vrijwilliger', null, null],
        ['Platform Sociaal Domein Hardinxveld-Giessendam', 'Bevlogen en actieve vrijwilligers voor het bestuur', 'vrijwilliger', null, null],
        ['MTH Interieurmakers', 'Ervaren interieur-/meubelmaker', 'fulltime', 38, 40],
        ['Den Dunnen Hoveniers B.V.', 'Stagiair of hovenier met ervaring', 'stage', 24, 40],
        ['Den Dunnen Hoveniers B.V.', 'Vakbekwaam hoveniers voor onderhoud van tuinen', 'fulltime', 32, 40],
        ['Den Dunnen Hoveniers B.V.', 'Leerling vakbekwaam hovenier', 'fulltime', 32, 40],
        ['Van der Meijden Yacht Interiors B.V.', 'Meubelmaker', 'fulltime', 38, 38],
        ['Vinea Installatiegroep B.V.', 'Kostendeskundige Meet en Regeltechniek', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Servicemonteur Koeltechniek', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Monteur W-Installaties', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Bouwteamleider', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'BIM Modelleur W-Installaties', 'fulltime', 32, 40],
        ['Vinea Installatiegroep B.V.', 'Inbedrijfsteller Klimaatinstallaties', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Onderhoudsmonteur Schepen', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Ontwerper/Calculator', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Servicemonteur Elektrotechniek', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Engineer W-Installaties', 'fulltime', 40, 40],
        ['Vinea Installatiegroep B.V.', 'Werkvoorbereider/Tekenaar Elektrotechniek', 'fulltime', 32, 40],
        ['Vinea Installatiegroep B.V.', 'Leren en werken Installatietechniek', 'fulltime', 32, 40],
        ['Vinea Installatiegroep B.V.', 'Functioneel applicatiebeheerder', 'fulltime', 32, 40, 'ICT & Software'],
        ['Soloan B.V.', 'Engineer Elektrotechniek', 'fulltime', 38, 38],
        ['Soloan B.V.', 'Buitendienst monteur', 'fulltime', 38, 38],
        ['De Lange Wei - De Rembrandthof', 'Manager Bedrijfsvoering', 'fulltime', 32, 36],
        ['De Lange Wei - De Rembrandthof', 'Helpende Plus De Rembrandthof', 'parttime', 6, 24],
        ['Van Noordenne Wapeningsstaal', 'Ervaren IJzervlechter (Voorman)', 'fulltime', 40, 40],
        ['Betonijzerbuigcentrale en Handelmaatschappij B.V.', 'Monteur Technische Dienst', 'fulltime', 32, 40],
        ['Betonijzerbuigcentrale en Handelmaatschappij B.V.', 'Medewerker Productie', 'fulltime', 32, 40],
        ['Betonijzerbuigcentrale en Handelmaatschappij B.V.', 'Machine operator', 'fulltime', 32, 40],
        ['Betonijzerbuigcentrale en Handelmaatschappij B.V.', 'Medewerker Logistiek', 'fulltime', 32, 40, 'Logistiek & Transport'],
        ['Prestobouw B.V.', 'Open sollicitatie bouw', 'fulltime', 32, 40],
        ['Museum de Koperen Knop', 'Ondersteuning publiciteit (vrijwilliger)', 'vrijwilliger', null, null],
        ['Museum de Koperen Knop', 'Educatiemedewerker (vrijwilliger)', 'vrijwilliger', null, null],
        ['Museum de Koperen Knop', 'Registratiemedewerker (vrijwilliger)', 'vrijwilliger', null, null],
        ['Museum de Koperen Knop', 'Suppoost (vrijwilliger)', 'vrijwilliger', null, null],
        ['Technische Hijsunie', 'Algemeen medewerker', 'parttime', 8, 40],
        ['Blokland Bouwpartners B.V.', 'Timmerman', 'fulltime', 40, 40],
        ['Blokland Bouwpartners B.V.', 'Plancoördinator', 'fulltime', 40, 40],
        ['Everspack', 'Productiemedewerker', 'parttime', 8, 40],
        ['Van Hoften Installatietechniek B.V.', 'Projectmanager W-Installaties woningbouw', 'fulltime', 32, 40],
        ['Deelcafé De Buurman', 'Gastvrouw/gastheer', 'vrijwilliger', 4, 12],
        ['Deelcafé De Buurman', 'Barista', 'vrijwilliger', 4, 12],
        ['Deelcafé De Buurman', 'Koekenbakker', 'vrijwilliger', 1, 4],
        ['Gemeente Hardinxveld-Giessendam', 'Stagiair Buitendienst', 'stage', 36, 36],
        ['Gemeente Hardinxveld-Giessendam', 'Jeugdprofessional', 'fulltime', 32, 32, 'Zorg & Welzijn'],
        ['Gemeente Hardinxveld-Giessendam', 'Medewerker Technische Dienst', 'fulltime', 36, 36],
        ['Gemeente Hardinxveld-Giessendam', 'Adviseur Wegen', 'fulltime', 32, 36],
        ['Gemeente Hardinxveld-Giessendam', 'Beleidsadviseur Crisisbeheersing en Veiligheid', 'fulltime', 32, 36],
        ['Gemeente Hardinxveld-Giessendam', 'Financieel Adviseur Samenleving en Sociaal', 'fulltime', 32, 36],
    ],
];

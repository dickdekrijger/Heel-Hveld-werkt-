<x-layouts.app title="Privacy">
    <x-page-header title="Privacyverklaring" intro="Zo gaan we om met je gegevens." />
    <section class="container-page mt-10 max-w-3xl">
        <div class="prose-vacancy">
            <p>{{ $site->name }} {{ $site->text('footer_collaboration') }}. We verwerken alleen de gegevens die nodig zijn om werkzoekenden en werkgevers in {{ $site->thePlace() }} met elkaar in contact te brengen.</p>
            <h2>Welke gegevens</h2>
            <ul>
                <li><strong>Sollicitaties:</strong> naam, e-mailadres, telefoonnummer, motivatie en cv. Deze gaan alleen naar het bedrijf waar je solliciteert.</li>
                <li><strong>Account:</strong> je profielgegevens en cv. Je cv is alleen zichtbaar in de cv-database als je daar zelf toestemming voor geeft.</li>
                <li><strong>Meedoen-aanvragen:</strong> gaan rechtstreeks naar de gemeente en worden niet zonder jouw toestemming met werkgevers gedeeld.</li>
                <li><strong>Vacature-alerts:</strong> alleen je e-mailadres en gekozen vakgebied. Afmelden kan met één klik onderaan elke mail.</li>
            </ul>
            <h2 id="cookies">Cookies en advertenties</h2>
            <p>Cookies die nodig zijn om de site te laten werken, zoals voor inloggen en formulieren, staan altijd aan. Andere cookies plaatsen we alleen als je bij de cookiemelding kiest voor <strong>Alles accepteren</strong>:</p>
            <ul>
                <li><strong>Google (via Google Tag Manager):</strong> om te zien hoe de site gebruikt wordt.</li>
                <li><strong>Meta (Facebook en Instagram):</strong> om te meten wat onze advertenties opleveren, bijvoorbeeld hoeveel bedrijven zich na een advertentie aanmelden. Bij een aanmelding of sollicitatie sturen we Meta dan ook een versleutelde (gehashte) versie van je e-mailadres, zodat Meta de aanmelding aan de advertentie kan koppelen. Je naam, cv en motivatie gaan nooit naar Meta.</li>
            </ul>
            <p>Je kunt je keuze altijd wijzigen via <button type="button" data-open-cookie-consent class="font-semibold underline">Cookie-instellingen</button>, ook onderaan elke pagina.</p>
            <h2>Bewaartermijn en rechten</h2>
            <p>Je kunt je account en cv op elk moment zelf verwijderen via je account. Voor inzage, correctie of verwijdering van andere gegevens kun je mailen naar <a href="mailto:{{ $site->contactEmail() }}">{{ $site->contactEmail() }}</a>.</p>
        </div>
    </section>
</x-layouts.app>

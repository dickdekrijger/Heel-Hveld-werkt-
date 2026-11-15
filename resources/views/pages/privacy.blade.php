@php($c = config('hhw.contact'))
<x-layouts.app title="Privacy">
    <x-page-header title="Privacyverklaring" intro="Zo gaan we om met je gegevens." />
    <section class="container-page mt-10 max-w-3xl">
        <div class="prose-vacancy">
            <p>Heel Hardinxveld Werkt is een samenwerking van de Gemeente Hardinxveld-Giessendam en MUSTANG B.V. We verwerken alleen de gegevens die nodig zijn om werkzoekenden en werkgevers in het dorp met elkaar in contact te brengen.</p>
            <h2>Welke gegevens</h2>
            <ul>
                <li><strong>Sollicitaties:</strong> naam, e-mailadres, telefoonnummer, motivatie en cv. Deze gaan alleen naar het bedrijf waar je solliciteert.</li>
                <li><strong>Account:</strong> je profielgegevens en cv. Je cv is alleen zichtbaar in de cv-database als je daar zelf toestemming voor geeft.</li>
                <li><strong>Meedoen-aanvragen:</strong> gaan rechtstreeks naar de gemeente en worden niet zonder jouw toestemming met werkgevers gedeeld.</li>
                <li><strong>Vacature-alerts:</strong> alleen je e-mailadres en gekozen vakgebied. Afmelden kan met één klik onderaan elke mail.</li>
            </ul>
            <h2>Bewaartermijn en rechten</h2>
            <p>Je kunt je account en cv op elk moment zelf verwijderen via je account. Voor inzage, correctie of verwijdering van andere gegevens kun je mailen naar <a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a>.</p>
        </div>
    </section>
</x-layouts.app>

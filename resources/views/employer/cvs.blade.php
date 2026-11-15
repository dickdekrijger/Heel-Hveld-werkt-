<x-employer-portal title="Cv-database">
    @if (! $company->hasCvDatabase())
        <div class="max-w-xl card p-8">
            <h2 class="text-xl font-extrabold">Vind talent uit {{ $site->thePlace() }}</h2>
            <p class="mt-2 text-ink-600">In de cv-database staan {{ $site->residentsWord() }} die hebben aangegeven dat werkgevers hen mogen benaderen. Toegang zit in de pakketten Middel, Groot en Op maat.</p>
            <a href="{{ route('employer.package') }}" class="btn-primary mt-5">Pakket upgraden</a>
        </div>
    @else
        <form method="GET" class="mb-4 flex max-w-md gap-2">
            <input type="search" name="q" value="{{ $term }}" placeholder="Zoek op functie, vaardigheid of plaats" class="input">
            <button class="btn-dark">Zoek</button>
        </form>
        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($candidates as $candidate)
                <div class="card p-5">
                    <p class="font-extrabold">{{ $candidate->name }}</p>
                    <p class="text-sm text-ink-500">{{ $candidate->headline ?: 'Werkzoekende' }}{{ $candidate->city ? ' · '.$candidate->city : '' }}</p>
                    @if ($candidate->about)<p class="mt-3 line-clamp-3 text-sm text-ink-700">{{ $candidate->about }}</p>@endif
                    <div class="mt-4 flex gap-2">
                        <a href="{{ route('employer.cvs.download', $candidate) }}" class="btn-secondary py-2">Download cv</a>
                        <a href="mailto:{{ $candidate->email }}?subject={{ rawurlencode('Je cv op '.$site->name) }}" class="btn-ghost py-2">Mail</a>
                    </div>
                </div>
            @empty
                <p class="text-ink-600">Geen cv's gevonden.</p>
            @endforelse
        </div>
        <div class="mt-6">{{ $candidates->links() }}</div>
    @endif
</x-employer-portal>

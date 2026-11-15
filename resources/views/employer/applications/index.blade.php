<x-employer-portal title="Sollicitaties">
    <form method="GET" class="mb-4 flex flex-wrap gap-2">
        <select name="vacature" class="input w-auto" onchange="this.form.submit()">
            <option value="">Alle vacatures</option>
            @foreach ($vacancies as $v)<option value="{{ $v->id }}" @selected($vacancyId === $v->id)>{{ $v->title }}</option>@endforeach
        </select>
        <select name="status" class="input w-auto" onchange="this.form.submit()">
            <option value="">Alle statussen</option>
            @foreach (\App\Enums\ApplicationStatus::cases() as $s)<option value="{{ $s->value }}" @selected($status === $s)>{{ $s->label() }}</option>@endforeach
        </select>
        <noscript><button class="btn-secondary">Filter</button></noscript>
    </form>
    <div class="divide-y divide-ink-100 card">
        @forelse ($applications as $application)
            <a href="{{ route('employer.applications.show', $application) }}" class="flex items-center justify-between gap-3 p-4 hover:bg-ink-50">
                <div class="min-w-0">
                    <p class="truncate font-bold">{{ $application->name }}</p>
                    <p class="truncate text-sm text-ink-500">{{ $application->vacancy->title }} · {{ $application->created_at->locale('nl')->translatedFormat('j M Y, H:i') }}</p>
                </div>
                <span class="badge shrink-0 {{ $application->status->badgeClasses() }}">{{ $application->status->label() }}</span>
            </a>
        @empty
            <p class="p-6 text-sm text-ink-600">Geen sollicitaties gevonden.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $applications->links() }}</div>
</x-employer-portal>

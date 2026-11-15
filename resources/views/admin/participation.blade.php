<x-admin-portal title="Meedoen-aanvragen">
    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.participation.index') }}" class="{{ $status ? 'btn-ghost' : 'btn-secondary' }}">Alle</a>
        @foreach (\App\Enums\ParticipationStatus::cases() as $s)
            <a href="{{ route('admin.participation.index', ['status' => $s->value]) }}" class="{{ $status === $s ? 'btn-secondary' : 'btn-ghost' }}">{{ $s->label() }}</a>
        @endforeach
    </div>
    <div class="space-y-3">
        @forelse ($requests as $r)
            <div class="grid gap-4 card p-5 lg:grid-cols-[1fr_320px]">
                <div>
                    <div class="flex flex-wrap items-center gap-2"><span class="badge bg-brand-50 text-brand-700 ring-brand-200">{{ $r->type->label() }}</span><span class="text-xs text-ink-500">{{ $r->created_at->locale('nl')->translatedFormat('j M Y, H:i') }}</span></div>
                    <p class="mt-2 text-lg font-extrabold">{{ $r->name }}</p>
                    <p class="text-sm text-ink-600">{{ $r->phone ?: '–' }} · {{ $r->email ?: '–' }} · {{ $r->hours_per_week ?: '? uur' }}</p>
                    @if ($r->interests)<p class="mt-2 text-sm text-ink-700">{{ $r->interests }}</p>@endif
                </div>
                <form method="POST" action="{{ route('admin.participation.update', $r) }}" class="space-y-2">
                    @csrf @method('PATCH')
                    <select name="status" class="input">@foreach (\App\Enums\ParticipationStatus::cases() as $s)<option value="{{ $s->value }}" @selected($r->status === $s)>{{ $s->label() }}</option>@endforeach</select>
                    <textarea name="notes" rows="2" class="input" placeholder="Notities">{{ $r->notes }}</textarea>
                    <button class="btn-dark w-full py-2">Opslaan</button>
                </form>
            </div>
        @empty
            <p class="card p-6 text-sm text-ink-600">Geen aanvragen.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $requests->links() }}</div>
</x-admin-portal>

<x-admin-portal title="Berichten">
    <div class="space-y-3">
        @forelse ($messages as $m)
            <div @class(['card p-5', 'opacity-60' => $m->handled_at])>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2"><span class="badge bg-ink-100 text-ink-700 ring-ink-200">{{ $m->sourceLabel() }}</span><span class="text-xs text-ink-500">{{ $m->created_at->locale('nl')->translatedFormat('j M Y, H:i') }}</span></div>
                    <form method="POST" action="{{ route('admin.messages.update', $m) }}">@csrf @method('PATCH')<button class="btn-ghost py-1 text-xs">{{ $m->handled_at ? 'Weer openen' : 'Markeer als afgehandeld' }}</button></form>
                </div>
                <p class="mt-2 font-extrabold">{{ $m->name }} @if ($m->organisation)<span class="font-semibold text-ink-500">· {{ $m->organisation }}</span>@endif</p>
                <a href="mailto:{{ $m->email }}" class="text-sm font-semibold text-brand-700">{{ $m->email }}</a>
                <p class="mt-2 text-sm whitespace-pre-line text-ink-700">{{ $m->message }}</p>
            </div>
        @empty
            <p class="card p-6 text-sm text-ink-600">Geen berichten.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $messages->links() }}</div>
</x-admin-portal>

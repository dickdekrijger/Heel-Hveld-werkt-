<x-employer-portal title="Sollicitatie" :heading="$application->name">
    <div class="grid gap-8 lg:grid-cols-[1fr_320px]">
        <div class="space-y-6">
            <div class="card p-6">
                <p class="text-sm text-ink-500">Solliciteert op <a href="{{ route('vacancies.show', $application->vacancy) }}" class="font-bold text-ink-900 hover:text-brand-700">{{ $application->vacancy->title }}</a> · {{ $application->created_at->locale('nl')->translatedFormat('j F Y, H:i') }}</p>
                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-bold text-ink-500 uppercase">E-mail</dt><dd><a href="mailto:{{ $application->email }}" class="font-semibold text-brand-700">{{ $application->email }}</a></dd></div>
                    <div><dt class="text-xs font-bold text-ink-500 uppercase">Telefoon</dt><dd>@if ($application->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $application->phone) }}" class="font-semibold text-brand-700">{{ $application->phone }}</a>@else – @endif</dd></div>
                    @if ($application->user?->postcode)<div><dt class="text-xs font-bold text-ink-500 uppercase">Postcode</dt><dd>{{ $application->user->postcode }}</dd></div>@endif
                    @if ($application->user?->headline)<div><dt class="text-xs font-bold text-ink-500 uppercase">Zoekt</dt><dd>{{ $application->user->headline }}</dd></div>@endif
                </dl>
            </div>
            <div class="card p-6">
                <h2 class="font-extrabold">Motivatie</h2>
                <div class="prose-vacancy mt-3">{!! $application->motivation ? nl2br(e($application->motivation)) : '<p class="text-ink-500">Geen motivatie meegestuurd.</p>' !!}</div>
            </div>
        </div>
        <aside class="space-y-4">
            @if ($application->cv_path)
                <a href="{{ route('employer.applications.cv', $application) }}" class="btn-primary w-full">Download cv</a>
            @else
                <p class="card p-4 text-sm text-ink-600">Geen cv meegestuurd.</p>
            @endif
            <form method="POST" action="{{ route('employer.applications.update', $application) }}" class="space-y-4 card p-6">
                @csrf @method('PATCH')
                <x-form.select name="status" label="Status" :value="$application->status" :options="collect(\App\Enums\ApplicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
                <label class="flex items-start gap-2.5 text-sm"><input type="checkbox" name="notify" value="1" class="checkbox mt-0.5" checked> Stuur de kandidaat een mail bij uitnodigen, afwijzen of aannemen</label>
                <button class="btn-dark w-full">Status opslaan</button>
            </form>
        </aside>
    </div>
</x-employer-portal>

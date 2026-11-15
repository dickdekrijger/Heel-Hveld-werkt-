@props(['vacancy', 'compact' => false])
<article {{ $attributes->class('group relative flex flex-col card p-5 transition hover:ring-brand-300 hover:shadow-md') }}>
    <div class="flex items-center justify-between gap-3">
        <span class="badge {{ $vacancy->employment_type->badgeClasses() }}">{{ $vacancy->employment_type->label() }}</span>
        <span class="text-xs font-medium text-ink-500">{{ $vacancy->ageLabel() }}</span>
    </div>
    <h3 class="mt-3 text-base leading-snug font-extrabold text-ink-900">
        <a href="{{ route('vacancies.show', $vacancy) }}" class="focus:outline-none">
            <span class="absolute inset-0" aria-hidden="true"></span>
            {{ $vacancy->title }}
        </a>
    </h3>
    <p class="mt-1 text-sm text-ink-600">
        {{ $vacancy->company->name }}
        @if ($vacancy->hoursLabel()) <span class="text-ink-300">·</span> {{ $vacancy->hoursLabel() }} @endif
        <span class="text-ink-300">·</span> {{ $vacancy->location }}
    </p>
    @if (isset($vacancy->travel_minutes))
        <p class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            ± {{ $vacancy->travel_minutes }} min ({{ number_format($vacancy->distance_km, 1, ',', '.') }} km)
        </p>
    @endif
    @if ($vacancy->salaryLabel() && ! $compact)
        <p class="mt-2 text-sm font-semibold text-ink-800">{{ $vacancy->salaryLabel() }}</p>
    @endif
    <p class="mt-auto pt-4 text-sm font-bold text-brand-700 group-hover:text-brand-800">Bekijk vacature <span aria-hidden="true">→</span></p>
</article>

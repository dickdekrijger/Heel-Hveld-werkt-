@props(['vacancy'])
<article {{ $attributes->class("group relative flex flex-col gap-3 card p-4 transition hover:ring-brand-300 hover:shadow-md sm:flex-row sm:items-center sm:p-5") }}>
    <x-company-logo :company="$vacancy->company" class="size-12 shrink-0" />
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <span class="badge {{ $vacancy->employment_type->badgeClasses() }}">{{ $vacancy->employment_type->label() }}</span>
            @if ($vacancy->isNew())<span class="badge bg-accent-100 text-accent-700 ring-amber-200">Nieuw</span>@endif
        </div>
        <h3 class="mt-1.5 text-base leading-snug font-extrabold text-ink-900">
            <a href="{{ route('vacancies.show', $vacancy) }}" class="focus:outline-none">
                <span class="absolute inset-0" aria-hidden="true"></span>{{ $vacancy->title }}
            </a>
        </h3>
        <p class="mt-0.5 text-sm text-ink-600">
            {{ $vacancy->company->name }}
            @if ($vacancy->hoursLabel()) <span class="text-ink-300">·</span> {{ $vacancy->hoursLabel() }} @endif
            <span class="text-ink-300">·</span> {{ $vacancy->location }}
            @if ($vacancy->salaryLabel()) <span class="text-ink-300">·</span> <span class="font-semibold text-ink-800">{{ $vacancy->salaryLabel() }}</span> @endif
        </p>
    </div>
    <div class="flex shrink-0 items-center gap-3 text-xs font-medium text-ink-500 sm:flex-col sm:items-end">
        <span>{{ $vacancy->ageLabel() }}</span>
        @if (isset($vacancy->travel_minutes))
            <span class="font-semibold text-emerald-700">± {{ $vacancy->travel_minutes }} min</span>
        @endif
    </div>
</article>

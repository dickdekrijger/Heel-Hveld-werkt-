@props(['company'])
@if ($company->logoUrl())
    <img src="{{ $company->logoUrl() }}" alt="{{ $company->name }}" {{ $attributes->class('rounded-control bg-white object-contain p-1 ring-1 ring-ink-200') }}>
@else
    <span {{ $attributes->class('inline-flex items-center justify-center rounded-control bg-brand-50 text-sm font-extrabold text-brand-700 ring-1 ring-brand-100') }} aria-hidden="true">{{ $company->initials() }}</span>
@endif

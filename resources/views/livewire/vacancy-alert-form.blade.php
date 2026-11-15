<div>
    @if ($done)
        <div class="mt-4 rounded-control bg-emerald-50 p-4 text-sm font-semibold text-emerald-900 ring-1 ring-emerald-200" role="status">
            @if ($confirmed)
                Je alert staat aan! Je ontvangt {{ $frequency === 'direct' ? 'een mail zodra er een nieuwe vacature online komt' : 'elke vrijdagochtend de nieuwe vacatures van die week' }}. Afmelden kan altijd onderaan de mail.
            @else
                Check je mailbox: klik op de link in de mail van ons om je alert aan te zetten.
            @endif
        </div>
    @else
        <p class="mt-1 text-sm text-ink-600">Kies je vakgebied. Nieuwe vacatures uit {{ $site->thePlace() }} komen direct bij je binnen, zonder account of app.</p>
        <form wire:submit="save" class="mt-5 space-y-5">
            <div>
                <label for="alert-sector" class="label">Vakgebied</label>
                <select id="alert-sector" wire:model="sector" class="input">
                    <option value="">Alle vakgebieden</option>
                    @foreach ($sectors as $s)<option value="{{ $s->slug }}">{{ $s->name }}</option>@endforeach
                </select>
                @error('sector')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
            </div>
            <fieldset>
                <legend class="label">Hoe vaak</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($frequencies as $f)
                        <label class="cursor-pointer rounded-control p-3 ring-1 ring-ink-200 ring-inset has-checked:bg-brand-50 has-checked:ring-brand-600">
                            <span class="flex items-center gap-2 text-sm font-bold"><input type="radio" wire:model="frequency" value="{{ $f->value }}" class="text-brand-600 focus:ring-brand-600"> {{ $f->label() }}</span>
                            <span class="mt-1 block text-xs text-ink-600">{{ $f->description() }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div>
                <label for="alert-email" class="label">Je e-mailadres</label>
                <input id="alert-email" type="email" wire:model="email" required class="input" autocomplete="email">
                @error('email')<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $message }}</p>@enderror
            </div>
            <button class="btn-primary w-full" wire:loading.attr="disabled">Zet mijn alert aan</button>
        </form>
    @endif
</div>

@if (session('status'))
    <div x-data="{ show: true }" x-show="show" x-transition class="container-page pt-4" role="status">
        <div class="flex items-start gap-3 rounded-card bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-900 ring-1 ring-emerald-200">
            <svg class="mt-0.5 size-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/></svg>
            <p class="flex-1">{{ session('status') }}</p>
            <button type="button" @click="show = false" class="text-emerald-700 hover:text-emerald-900" aria-label="Sluiten">×</button>
        </div>
    </div>
@endif
@if ($errors->has('limit'))
    <div class="container-page pt-4" role="alert">
        <div class="rounded-card bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900 ring-1 ring-amber-200">{{ $errors->first('limit') }}</div>
    </div>
@endif

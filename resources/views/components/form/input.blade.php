@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null, 'bag' => 'default'])
@php($id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name)))
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-brand-600">*</span>@endif</label>
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" @required($required)
        {{ $attributes->except(['class', 'id'])->class(['input', 'ring-brand-500' => $errors->getBag($bag)->has($name)]) }}
        @if ($errors->getBag($bag)->has($name)) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
    @if ($hint)<p class="mt-1.5 text-xs text-ink-500">{{ $hint }}</p>@endif
    @if ($errors->getBag($bag)->has($name))<p id="{{ $id }}-error" class="mt-1.5 text-xs font-semibold text-brand-700">{{ $errors->getBag($bag)->first($name) }}</p>@endif
</div>

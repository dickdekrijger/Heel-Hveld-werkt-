@props(['name', 'label', 'value' => null, 'required' => false, 'hint' => null, 'rows' => 4, 'bag' => 'default'])
@php($id = $attributes->get('id', 'f-'.$name))
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-brand-600">*</span>@endif</label>
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->except(['class', 'id'])->class(['input']) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="mt-1.5 text-xs text-ink-500">{{ $hint }}</p>@endif
    @if ($errors->getBag($bag)->has($name))<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $errors->getBag($bag)->first($name) }}</p>@endif
</div>

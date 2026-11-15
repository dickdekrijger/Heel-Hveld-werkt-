@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null, 'hint' => null, 'bag' => 'default'])
@php($id = $attributes->get('id', 'f-'.$name))
@php($current = (string) old($name, $value instanceof \BackedEnum ? $value->value : $value))
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="label">{{ $label }} @if ($required)<span class="text-brand-600">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" @required($required) {{ $attributes->except(['class', 'id'])->class(['input pr-10']) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $key => $optionLabel)
            <option value="{{ $key }}" @selected($current === (string) $key)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="mt-1.5 text-xs text-ink-500">{{ $hint }}</p>@endif
    @if ($errors->getBag($bag)->has($name))<p class="mt-1.5 text-xs font-semibold text-brand-700">{{ $errors->getBag($bag)->first($name) }}</p>@endif
</div>

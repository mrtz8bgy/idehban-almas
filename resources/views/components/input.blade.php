@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false])

<div class="fg">
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
    <input type="{{ $type }}"
           id="{{ $name }}"
           name="{{ $name }}"
           value="{{ old($name, $value) }}"
           @if($required) required @endif
           {{ $attributes->except(['class']) }}
           class="{{ $attributes->get('class', '') }} {{ $errors->has($name) ? 'is-invalid' : '' }}">
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="err">{{ $message }}</div>@enderror
</div>

@props(['name', 'label', 'value' => null, 'rows' => 4, 'hint' => null, 'required' => false])

<div class="fg">
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
    <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" @if($required) required @endif
              class="{{ $errors->has($name) ? 'is-invalid' : '' }}">{{ old($name, $value) }}</textarea>
    @if($hint)<div class="hint">{{ $hint }}</div>@endif
    @error($name)<div class="err">{{ $message }}</div>@enderror
</div>

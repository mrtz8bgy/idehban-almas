@props(['name', 'label', 'options' => [], 'selected' => null, 'placeholder' => '— انتخاب کنید —', 'required' => false])

<div class="fg">
    <label for="{{ $name }}">{{ $label }} @if($required)<span class="req">*</span>@endif</label>
    <select id="{{ $name }}" name="{{ $name }}" @if($required) required @endif
            class="{{ $errors->has($name) ? 'is-invalid' : '' }}">
        @unless($attributes->has('no-placeholder'))
            <option value="">{{ $placeholder }}</option>
        @endunless
        @foreach($options as $key => $opt)
            <option value="{{ $key }}" @selected((string) old($name, $selected) === (string) $key)>{{ $opt }}</option>
        @endforeach
    </select>
    @error($name)<div class="err">{{ $message }}</div>@enderror
</div>

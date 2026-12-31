@props(['name', 'label', 'type' => 'text', 'hint' => null, 'bag' => 'default', 'value' => null, 'options' => null, 'required' => false])
@php
    $id = 'f-'.str_replace(['[', ']', '.'], '-', $name);
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->getBag($bag)->first($key);
    $current = old($key, $value);
    $describe = trim(($hint ? "$id-hint " : '').($error ? "$id-error" : ''));
    $common = $attributes->except('class')->merge(array_filter(['id' => $id, 'name' => $name, 'required' => $required, 'aria-describedby' => $describe ?: null, 'aria-invalid' => $error ? 'true' : null]));
@endphp
<div {{ $attributes->only('class')->merge(['class' => 'field']) }}>
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($options !== null)
        <select {{ $common }}>
            {{ $slot }}
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea {{ $common }}>{{ $current }}</textarea>
    @else
        <input type="{{ $type }}" value="{{ $current }}" {{ $common }}>
    @endif
    @if ($hint)<p class="hint" id="{{ $id }}-hint">{{ $hint }}</p>@endif
    @if ($error)<p class="wrong" id="{{ $id }}-error">{{ $error }}</p>@endif
</div>

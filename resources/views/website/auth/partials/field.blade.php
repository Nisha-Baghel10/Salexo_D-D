{{-- Floating-label input in the website style, with Laravel validation errors.
     @include('website.auth.partials.field', ['name' => 'email', 'label' => 'Clinic email', 'type' => 'email', 'error' => 'Please enter a valid email']) --}}
@php
    $id = $id ?? 'f-' . $name;
    $type = $type ?? 'text';
    $hasError = $errors->has($name);
    $value = $type === 'password' ? '' : old($name, $value ?? '');
@endphp
<div @class(['field', 'invalid' => $hasError])>
  @if ($type === 'select')
    <select id="{{ $id }}" name="{{ $name }}" {{ ($required ?? true) ? 'required' : '' }}>
      <option value="">Select…</option>
      @foreach ($options as $option)
        <option value="{{ $option }}" @selected($value === $option)>{{ $option }}</option>
      @endforeach
    </select>
  @else
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" placeholder=" " value="{{ $value }}"
      {{ ($required ?? true) ? 'required' : '' }} {!! $attrs ?? '' !!}>
  @endif
  <label for="{{ $id }}">{{ $label }}</label>
  @if ($type === 'password')
    <button type="button" class="toggle-pass">Show</button>
  @endif
  <div @class(['err', 'server' => $hasError])>{{ $hasError ? $errors->first($name) : ($error ?? 'Please fill in this field') }}</div>
</div>

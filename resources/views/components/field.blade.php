@props(['name', 'label', 'type' => 'text', 'value' => null])
<label class="block">
    <span class="label">{{ $label }}</span>
    <input type="{{ $type }}" name="{{ $name }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" {{ $attributes->class('input') }}>
</label>

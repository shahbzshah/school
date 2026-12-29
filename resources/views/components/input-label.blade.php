@props([
    'for' => '',
    'required' => false,
    'label' => null,
])

<label class="primary_input_label" for="{{ $for }}">
    {{ $label ?? $slot }}
    @if ($required)
        <span class="text-danger"> *</span>
    @endif
</label>
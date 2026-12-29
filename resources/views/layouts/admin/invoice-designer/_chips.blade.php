@php
    $chipLabels = [];
    foreach ((array) config('invoice_designer.placeholders', []) as $group) {
        foreach ((array) ($group['items'] ?? []) as $key => $label) {
            $chipLabels[(string) $key] = (string) $label;
        }
    }
@endphp
<div class="idz-chips" data-editor="{{ $editorId }}">
    <span class="idz-chips-label">បញ្ចូលទិន្នន័យ៖</span>
    @foreach ((array) config('invoice_designer.chips', []) as $key)
        <button type="button" class="idz-chip" data-token="{{ $key }}">{{ $chipLabels[$key] ?? $key }}</button>
    @endforeach
</div>

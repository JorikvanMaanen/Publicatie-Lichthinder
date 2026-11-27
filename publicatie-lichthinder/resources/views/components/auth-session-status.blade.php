@props([
    'status',
])

<div {{ $attributes->class('space-y-2') }}>
    @if ($status)
        <div role="status" class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm font-medium text-green-800">
            {{ $status }}
        </div>
    @endif

</div>

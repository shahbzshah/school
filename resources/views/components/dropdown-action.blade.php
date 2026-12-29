@props([
    'items' => [],
    'can' => null,
    'id' => null,
])

<div class="dropdown">
    <button type="button" class="dropdown-toggle" data-toggle="dropdown">
        <span class="ti-more-alt"></span>
    </button>
    <div class="dropdown-menu dropdown-menu-right">
        @foreach ($items as $item)
            @php
                $permission = $item['can'] ?? ($can ?? null);
                $permitted = $permission === null || (auth()->check() && userPermission($permission));
            @endphp
            @if ($permitted)
                <a class="dropdown-item"
                    @isset($item['url']) href="{{ $item['url'] }}" @endisset
                    @isset($item['method']) data-method="{{ $item['method'] }}" @endisset
                    @isset($item['confirm']) data-confirm="{{ $item['confirm'] }}" @endisset
                    @isset($id) data-id="{{ $id }}" @endisset
                >
                    @isset($item['icon']) <i class="{{ $item['icon'] }}"></i> @endisset
                    {{ $item['label'] }}
                </a>
            @endif
        @endforeach
    </div>
</div>
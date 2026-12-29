@props([
    'id',
    'title' => null,
    'size' => '',
    'footer' => null,
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" role="dialog" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog {{ $size }} modal-dialog-centered" role="document">
        <div class="modal-content">
            @if ($title)
                <div class="modal-header">
                    <h5 class="modal-title" id="{{ $id }}-title">{{ $title }}</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="@lang('common.close')">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif
            <div class="modal-body">
                {{ $slot }}
            </div>
            @isset($footer)
                <div class="modal-footer">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
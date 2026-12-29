@props([
    'urls' => [],
    'label' => null,
])

@php
    $defaults = [
        'excel' => null,
        'pdf' => null,
        'csv' => null,
        'print' => null,
        'column' => null,
    ];
    $merged = array_merge($defaults, $urls);
@endphp

<div class="row mt-20 mb-20">
    <div class="col-lg-12 text-right">
        @if ($label)
            <strong class="mr-20 d-inline-block mt-10">{{ $label }}</strong>
        @endif
        @if ($merged['excel'])
            <a href="{{ $merged['excel'] }}" class="primary-btn small fix-gr-bg">
                <span class="ti-export pr-2"></span> @lang('common.excel')
            </a>
        @endif
        @if ($merged['pdf'])
            <a href="{{ $merged['pdf'] }}" class="primary-btn small fix-gr-bg">
                <span class="ti-pencil-alt pr-2"></span> @lang('common.pdf')
            </a>
        @endif
        @if ($merged['csv'])
            <a href="{{ $merged['csv'] }}" class="primary-btn small fix-gr-bg">
                <span class="ti-export pr-2"></span> @lang('common.csv')
            </a>
        @endif
        @if ($merged['print'])
            <button type="button" class="primary-btn small fix-gr-bg" onclick="window.print()">
                <span class="ti-printer pr-2"></span> @lang('common.print')
            </button>
        @endif
        @if ($merged['column'])
            <button type="button" class="primary-btn small fix-gr-bg" data-toggle="modal" data-target="{{ $merged['column'] }}">
                <span class="ti-layout-column3 pr-2"></span> @lang('common.columns')
            </button>
        @endif
    </div>
</div>
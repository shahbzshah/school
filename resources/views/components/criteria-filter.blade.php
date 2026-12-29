@props([
    'action' => '',
    'method' => 'get',
    'showAcademicYear' => true,
    'submitLabel' => null,
    'cancelLabel' => null,
    'cancelUrl' => '',
])

@php
    $isUniversity = \App\Support\ModuleRegistry::isActive('University');
@endphp

<form action="{{ $action }}" method="{{ $method }}" class="white-box">
    <div class="row">
        @if ($isUniversity)
            {{ $universityFields ?? '' }}
        @else
            {{ $schoolFields ?? '' }}
        @endif

        @if ($showAcademicYear)
            <div class="col-lg-3 mt-30-md">
                <select class="primary_select niceSelect wide" name="academic_year" id="academic_year">
                    <option data-display="@lang('common.select_academic_year')" value="">
                        @lang('common.select_academic_year')
                    </option>
                    @foreach (\App\Models\SmAcademicYear::where('school_id', auth()->user()->school_id ?? 1)->get() as $year)
                        <option value="{{ $year->id }}" @selected(request('academic_year') == $year->id)>
                            {{ $year->year }}
                        </option>
                    @endforeach
                </select>
            </div>
        @endif

        <div class="col-lg-12 mt-20 text-right">
            <button type="submit" class="primary-btn small fix-gr-bg">
                <span class="ti-search pr-2"></span>
                @lang('common.search')
            </button>
            @if ($cancelUrl)
                <a href="{{ $cancelUrl }}" class="primary-btn small fix-gr-bg">
                    @lang('common.cancel')
                </a>
            @endif
        </div>
    </div>
</form>
@extends('backEnd.master')
@section('title')
    @lang('student.student_list')
@endsection
@section('mainContent')
<style>
      .dataTables_length label{
        display: flex;
        align-items: center;
        gap: 10px;
    }
  
    .dataTables_length select {
        height: 37px;
        width: 55px;
        border-radius: 4px;
        border: 1px solid #f1f1f1;
        padding: 0px 5px;
        color: var(--base_color);
    }

    /* table search and export option */
    .QA_section .QA_table .dt-container .dt-search{
        top: -140px;
    }

    .student_list_list_layout.hide .QA_section .QA_table div.dt-buttons {
        top: -112px !important;
        right: 20px;
    }

    html[dir="rtl"] .student_list_list_layout.hide .QA_section .QA_table div.dt-buttons {
        top: -112px !important;
        left: 20px;
        right: auto;
    }


    .student_list_list_layout:not(.hide) .QA_section .QA_table div.dt-buttons {
        top: -132px !important;
    }

    html[dir="rtl"] .student_list_list_layout:not(.hide) .QA_section .QA_table div.dt-buttons {
        top: -132px !important;
    }

    .student_list_list_layout.hide .dt-container > *:not(.dt-buttons){
        display: none!important;
    }

    .student_list_grid_layout.hide{
        display: none!important;
    }

    .student_list_grid_layout.show {
        display: block!important;
    }

    @media (max-width: 1440px) {
        .student_list_list_layout .QA_section .QA_table .dt-container .dt-search {
            left: 45% !important;
        }
    }

    @media (max-width: 767px) {
        .student_list_list_layout .QA_section .QA_table .dt-container .dt-search {
            left: calc(100% - 150px) !important;
            min-width: 150px!important;
            width: 150px!important;
            top: -140px!important;
        }
    }

    @media (max-width: 479px) {
        .student_list_list_layout .QA_section .QA_table .dt-container .dt-search {
            left: calc(100% - 120px) !important;
            min-width: 120px!important;
            width: 120px!important;
            top: -140px!important;
        }
    }
</style>
    <section class="sms-breadcrumb mb-20 up_breadcrumb">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('student.manage_student')</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('student.student_information')</a>
                    <a href="#">@lang('student.student_list')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area up_admin_visitor">
        <div class="container-fluid p-0">
            @if(generalSetting()->student_grid_view == 0)
                @include('backEnd.studentInformation.partial.list-search')
            @endif

            @if(generalSetting()->student_grid_view == 1)
                @include('backEnd.studentInformation.partial.grid-search')
                <div class="d-flex align-items-center justify-content-between mt-4 white-box position-relative">
                    <div class="main-title">
                        <h3 class="mb-0">@lang('student.student_list')</h3>
                    </div>

                    <div class="student_grid_search_option">
                        <label for="student_grid_search" class="student_grid_search_option_label">
                            <i class="ti-search"></i>
                            <input type="search" name="" placeholder="Quick Search" class="student_grid_search_option_input" id="student_grid_search">
                        </label>
                    </div>
                </div>
            @endif
            <section class="view_layout_toggler ml-auto">
                <button class="view_layout_toggler_item grid {{ generalSetting()->student_grid_view == 1 ? 'active' : '' }}" id="grid">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M3.75 7.5H5.25C6.75 7.5 7.5 6.75 7.5 5.25V3.75C7.5 2.25 6.75 1.5 5.25 1.5H3.75C2.25 1.5 1.5 2.25 1.5 3.75V5.25C1.5 6.75 2.25 7.5 3.75 7.5Z"
                            stroke="currentColor" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"
                        />
                        <path
                            d="M12.75 7.5H14.25C15.75 7.5 16.5 6.75 16.5 5.25V3.75C16.5 2.25 15.75 1.5 14.25 1.5H12.75C11.25 1.5 10.5 2.25 10.5 3.75V5.25C10.5 6.75 11.25 7.5 12.75 7.5Z"
                            stroke="currentColor" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"
                        />
                        <path
                            d="M12.75 16.5H14.25C15.75 16.5 16.5 15.75 16.5 14.25V12.75C16.5 11.25 15.75 10.5 14.25 10.5H12.75C11.25 10.5 10.5 11.25 10.5 12.75V14.25C10.5 15.75 11.25 16.5 12.75 16.5Z"
                            stroke="currentColor" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"
                        />
                        <path
                            d="M3.75 16.5H5.25C6.75 16.5 7.5 15.75 7.5 14.25V12.75C7.5 11.25 6.75 10.5 5.25 10.5H3.75C2.25 10.5 1.5 11.25 1.5 12.75V14.25C1.5 15.75 2.25 16.5 3.75 16.5Z"
                            stroke="currentColor" stroke-miterlimit="10" stroke-linecap="round" stroke-linejoin="round"
                        />
                    </svg>
                </button>
                <button class="view_layout_toggler_item list {{ generalSetting()->student_grid_view == 0 ? 'active' : '' }}" id="list">
                    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M8.25 14.625H15.75" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M8.25 9.375H15.75" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M8.25 4.125H15.75" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2.25 4.125L3 4.875L5.25 2.625" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2.25 9.375L3 10.125L5.25 7.875" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2.25 14.625L3 15.375L5.25 13.125" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </section>

            {{-- List View --}}
            @if(generalSetting()->student_grid_view == 0)
                @include('backEnd.studentInformation.partial.list')
            @endif
        </div>
    </section>

    {{-- Grid View --}}
    @if(generalSetting()->student_grid_view == 1)
        @include('backEnd.studentInformation.partial.grid')
    @endif

    {{-- disable student  --}}
    <div class="modal fade admin-query" id="deleteStudentModal">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('student.disable_student')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <h4>@lang('student.are_you_sure_to_disable')</h4>
                    </div>
                    <div class="mt-40 d-flex justify-content-between">
                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                        {{ html()->form('POST', route('student-delete'))->attributes([
                                'enctype' => 'multipart/form-data',
                            ])->open() }}
                        <input type="hidden" name="id" value="{{ @$student->id }}" id="student_delete_i">
                        {{-- using js in main.js --}}
                        <button class="primary-btn fix-gr-bg" type="submit">@lang('common.disable')</button>
                        {{ html()->form()->close() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    @php
        if (isset($academic_year) || isset($class_id)) {
            $ajax_url = url(
                'student-list-datatable?academic_year=' .
                    $academic_year .
                    '&class=' .
                    $class_id .
                    '&section=' .
                    $section_id .
                    '&roll_no=' .
                    $roll_no .
                    '&name=' .
                    $name,
            );
        } else {
            $ajax_url = url('student-list-datatable');
        }
    @endphp
@endsection

@push('script')
    <script>
        $(document).ready(function() {

            $('#grid').click(function() {
                updateView(1);
            });

            $('#list').click(function() {
                updateView(0);
            });

            function updateView(value) {
                $.ajax({
                    url: "{{ route('student_view_toggle') }}",
                    type: "POST",
                    data: {
                        _token: "{{ csrf_token() }}",
                        student_grid_view: value
                    },
                    success: function(response) {
                        if(response.success){
                            window.location.href = "{{ route('student_list') }}";
                            toastr.success("Student View Mood Change Successfully", "Successful");
                        } else {
                            toastr.error("Something Wrong", "Error");
                        }
                    },
                    error: function() {
                        toastr.error("An error occurred. Please try again", "Error");
                    }
                });
            }
        });
    </script>
@endpush


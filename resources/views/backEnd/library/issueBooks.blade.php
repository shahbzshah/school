@extends('backEnd.master')
@section('title')
    @lang('library.issue_books')
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('library.library_book_issue')</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('library.library')</a>
                    <a href="{{ route('member-list') }}">@lang('library.member_list')</a>
                    <a href="#">@lang('library.issue_books')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area up_st_admin_visitor">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-lg-3">
                    <!-- Start Student Meta Information -->
                    <div class="main-title">
                        <h3 class="mb-20">@lang('library.issue_books')</h3>
                    </div>
                    <div class="student-meta-box mt-30">
                        <div class="student-meta-top"></div>
                    
                        @if (@$memberDetails->member_type == 2)
                            <img class="student-meta-img img-100"
                                src="{{ file_exists(@$memberDetails->studentDetails->student_photo) ? assetPath($memberDetails->studentDetails->student_photo) : assetPath('public/uploads/staff/demo/staff.jpg') }}"
                                alt="">
                        @elseif(@$memberDetails->member_type == 3)
                            <img class="student-meta-img img-100"
                                src="{{ file_exists(@$memberDetails->parentsDetails->guardians_photo) ? assetPath($memberDetails->parentsDetails->guardians_photo) : assetPath('public/uploads/staff/demo/staff.jpg') }}"
                                alt="">
                        @else
                            <img class="student-meta-img img-100"
                                src="{{ file_exists(@$memberDetails->staffDetails->staff_photo) ? assetPath($memberDetails->staffDetails->staff_photo) : assetPath('public/uploads/staff/demo/staff.jpg') }}"
                                alt="">
                        @endif
                        <div class="white-box">
                            <div class="single-meta mt-50">
                                <div class="d-flex justify-content-between">
                                    @if ($memberDetails->member_type == 3)
                                        <div class="name">
                                            @lang('library.parent_name')
                                        </div>
                                    @elseif($memberDetails->member_type == 2)
                                        <div class="name">
                                            @lang('common.student_name')
                                        </div>
                                    @else
                                        <div class="name">
                                            @lang('library.staff_name')
                                        </div>
                                    @endif

                                    <div class="value">
                                        @if (isset($getMemberDetails) || isset($memberDetails))
                                            @if ($memberDetails->member_type == 3)
                                                {{ @$getMemberDetails->guardians_name ?? @$memberDetails->parentsDetails->guardians_name }}
                                            @elseif($memberDetails->member_type == 2)
                                                {{ @$getMemberDetails->full_name ?: (trim((@$getMemberDetails->first_name ?? '') . ' ' . (@$getMemberDetails->last_name ?? '')) ?: @$memberDetails->studentDetails->full_name) }}
                                            @else 
                                                {{ @$getMemberDetails->full_name ?? @$memberDetails->staffDetails->full_name }}
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @if(moduleStatusCheck('Branch'))
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('common.branch')
                                    </div>
                                    <div class="value">
                                        @if (isset($memberDetails))
                                            {{ $memberDetails->branch?->branch_name }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @endif
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('library.member_id')
                                    </div>
                                    <div class="value">
                                        @if (isset($memberDetails))
                                            {{ $memberDetails->member_ud_id }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('library.member_type')
                                    </div>
                                    <div class="value">
                                        @if (isset($memberDetails))
                                            {{ $memberDetails->memberTypes->name }}
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('common.mobile')
                                    </div>
                                    <div class="value">
                                        @if (isset($getMemberDetails) || isset($memberDetails))
                                            @if ($memberDetails->member_type == 3)
                                                {{ @$getMemberDetails->guardians_mobile ?: (@$getMemberDetails->fathers_mobile ?: (@$getMemberDetails->mothers_mobile ?: (@$getMemberDetails->parent_user?->phone_number ?: @$memberDetails->parentsDetails->guardians_mobile))) }}
                                            @elseif($memberDetails->member_type == 2)
                                                {{ @$getMemberDetails->mobile ?: (@$getMemberDetails->user?->phone_number ?: (@$getMemberDetails->parents?->guardians_mobile ?: (@$getMemberDetails->parents?->fathers_mobile ?: @$memberDetails->studentDetails->mobile))) }}
                                            @else
                                                {{ @$getMemberDetails->mobile ?: (@$getMemberDetails->user?->phone_number ?: @$memberDetails->staffDetails->mobile) }}
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            </div>
                            @php
                                $memberEmail = null;
                                if ($memberDetails->member_type == 3) {
                                    $memberEmail = @$getMemberDetails->guardians_email ?: (@$getMemberDetails->parent_user?->email ?: @$memberDetails->parentsDetails->guardians_email);
                                } elseif ($memberDetails->member_type == 2) {
                                    $memberEmail = @$getMemberDetails->email ?: (@$getMemberDetails->user?->email ?: @$memberDetails->studentDetails->email);
                                } else {
                                    $memberEmail = @$getMemberDetails->email ?: (@$getMemberDetails->user?->email ?: @$memberDetails->staffDetails->email);
                                }
                            @endphp
                            @if ($memberEmail)
                            <div class="single-meta">
                                <div class="d-flex justify-content-between">
                                    <div class="name">
                                        @lang('common.email')
                                    </div>
                                    <div class="value">
                                        {{ $memberEmail }}
                                    </div>
                                </div>
                            </div>
                            @endif

                            @if ($memberDetails->member_type == 2)
                                @php
                                    $admissionNo = @$getMemberDetails->admission_no ?: @$memberDetails->studentDetails->admission_no;
                                    $record = @$getMemberDetails->studentRecord ?: @$memberDetails->studentDetails->studentRecord;
                                    $className = @$record->class?->class_name;
                                    $sectionName = @$record->section?->section_name;
                                    $rollNo = @$record->roll_no ?: (@$getMemberDetails->roll_no ?: @$memberDetails->studentDetails->roll_no);
                                @endphp
                                @if ($admissionNo)
                                <div class="single-meta">
                                    <div class="d-flex justify-content-between">
                                        <div class="name">
                                            @lang('student.admission_no')
                                        </div>
                                        <div class="value">
                                            {{ $admissionNo }}
                                        </div>
                                    </div>
                                </div>
                                @endif
                                @if ($className)
                                <div class="single-meta">
                                    <div class="d-flex justify-content-between">
                                        <div class="name">
                                            @lang('common.class_Sec')
                                        </div>
                                        <div class="value">
                                            {{ $className }}{{ $sectionName ? ' (' . $sectionName . ')' : '' }}
                                        </div>
                                    </div>
                                </div>
                                @endif
                                @if ($rollNo)
                                <div class="single-meta">
                                    <div class="d-flex justify-content-between">
                                        <div class="name">
                                            @lang('student.roll_no')
                                        </div>
                                        <div class="value">
                                            {{ $rollNo }}
                                        </div>
                                    </div>
                                </div>
                                @endif
                            @elseif ($memberDetails->member_type != 3)
                                @php
                                    $staffNo = @$getMemberDetails->staff_no ?: @$memberDetails->staffDetails->staff_no;
                                    $designation = @$getMemberDetails->designations?->title ?: @$memberDetails->staffDetails->designations?->title;
                                @endphp
                                @if ($staffNo)
                                <div class="single-meta">
                                    <div class="d-flex justify-content-between">
                                        <div class="name">
                                            @lang('hr.staff_no')
                                        </div>
                                        <div class="value">
                                            {{ $staffNo }}
                                        </div>
                                    </div>
                                </div>
                                @endif
                                @if ($designation)
                                <div class="single-meta">
                                    <div class="d-flex justify-content-between">
                                        <div class="name">
                                            @lang('hr.designation')
                                        </div>
                                        <div class="value">
                                            {{ $designation }}
                                        </div>
                                    </div>
                                </div>
                                @endif
                            @endif
                        </div>
                    </div>
                    <!-- End Student Meta Information -->
                    @if (userPermission('issue-books'))
                        <div class="row mt-30">
                            <div class="col-lg-12">
                                <div class="main-title">
                                    <h3 class="mb-30">
                                        @lang('library.issue_book')
                                    </h3>
                                </div>
                                @if (isset($editData))
                                {{ html()->form('PUT', route('book-category-list-update', $editData->id))->attributes([
                                    'class' => 'form-horizontal',
                                    'files' => true,
                                    'enctype' => 'multipart/form-data',
                                ])->open() }}                                
                                @else
                                {{ html()->form('POST', route('save-issue-book-data'))->attributes([
                                        'class' => 'form-horizontal',
                                        'files' => true,
                                        'enctype' => 'multipart/form-data',
                                    ])->open() }}
                                @endif
                                <div class="white-box">
                                    <div class="add-visitor">
                                        @if (moduleStatusCheck('Branch'))
                                            <div class="row">
                                                @include('branch::components.branch_select', [
                                                    'grid_class' => 'col-lg-12',
                                                    'mb' => 'mb-4',
                                                    'branch_id' => old('branch_id'),
                                                ])
                                            </div>
                                        @endif
                                        <div class="row">
                                            <div class="col-lg-12 mb-20">

                                                <div class="primary_input">
                                                    <select
                                                        class="primary_select  form-control{{ $errors->has('book_id') ? ' is-invalid' : '' }}"
                                                        name="book_id" id="classSelectStudent">
                                                        <option data-display="@lang('library.select_book') *" value="">
                                                            @lang('library.select_book')</option>
                                                        @foreach ($books as $key => $value)
                                                            <option value="{{ $value->id }}">{{ $value->book_title }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    @if ($errors->has('book_id'))
                                                        <span class="text-danger invalid-select" role="alert">
                                                            {{ $errors->first('book_id') }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-lg-12 mb-20">
                                                <div class="primary_input">
                                                    <label class="primary_input_label" for="">@lang('library.return_date') <span class="text-danger"> *</span></label>
                                                    <div class="primary_datepicker_input">
                                                        <div class="no-gutters input-right-icon">
                                                            <div class="col">
                                                                <div class="">
                                                                    <input class="primary_input_field  primary_input_field date form-control form-control{{ $errors->has('due_date') ? ' is-invalid' : '' }}" id="due_date" type="text" name="due_date" value="{{isset($invoiceInfo)? date('m/d/Y', strtotime($invoiceInfo->due_date)) : date('m/d/Y')}}">
                                                                </div>
                                                            </div>
                                                            <button class="btn-date" data-id="#due_date" type="button">
                                                                <label for="due_date">
                                                                    <i class="ti-calendar" id="due_date"></i>
                                                                </label>
                                                            </button>
                                                        </div>
                                                    </div>
                                                    @if ($errors->has('due_date'))
                                                    <span class="text-danger invalid-select" role="alert">
                                                        {{ $errors->first('due_date') }}
                                                    </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <input type="hidden" name="member_id"
                                                value="{{ @$memberDetails->student_staff_id }}">
                                            <input type="hidden" name="url" id="url"
                                                value="{{ URL::to('/') }}">
                                        </div>
                                        <div class="row mt-40">
                                            <div class="col-lg-12 text-center">
                                                <button class="primary-btn fix-gr-bg">
                                                    <span class="ti-check"></span>
                                                    @lang('library.issue_book')
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{ html()->form()->close() }}
                            </div>
                        </div>
                    @endif
                </div>

                <div class="col-lg-9">
                    <div class="white-box mt-60">
                        <div class="row">
                            <div class="col-lg-4 no-gutters">
                                <div class="main-title">
                                    <h3 class="mb-0"> @lang('library.issued_book')</h3>
                                </div>
                            </div>
                        </div>
                       <div class="row mt-30">
                            <div class="col-lg-12">
                                <x-table>
                                    <table id="table_id" class="table" cellspacing="0" width="100%">
                                        <thead>
                                            <tr>
                                                @if(moduleStatusCheck('Branch'))
                                                <th width="10%">@lang('common.branch')</th>
                                                @endif
                                                <th width="15%">@lang('library.book_title')</th>
                                                <th width="15%">@lang('library.book_number')</th>
                                                <th width="15%">@lang('library.issue_date')</th>
                                                <th width="15%">@lang('library.return_date')</th>
                                                <th width="15%">@lang('common.status')</th>
                                                <th width="15%">@lang('common.action')</th>
                                            </tr>
                                        </thead>
        
                                        <tbody>
                                            @if (isset($totalIssuedBooks))
                                                @foreach ($totalIssuedBooks as $value)
                                                    <tr>
                                                        @if(moduleStatusCheck('Branch'))
                                                        <td>{{ $value->branch?->branch_name }}</td>
                                                        @endif
                                                        <td>{{ $value->books->book_title }}</td>
                                                        <td>{{ $value->books->book_number }}</td>
                                                        <td data-sort="{{ strtotime($value->given_date) }}">
                                                            {{ $value->given_date != '' ? dateConvert($value->given_date) : '' }}
        
                                                        </td>
                                                        <td data-sort="{{ strtotime($value->due_date) }}">
                                                            {{ $value->due_date != '' ? dateConvert($value->due_date) : '' }}
                                                        </td>
                                                        <td>
                                                            @php
                                                                $today = new DateTime('today');
                                                                $end = new DateTime($value->due_date);
                                                            @endphp
                                                            @if ($value->issue_status == 'I')
                                                                @if ($end < $today)
                                                                    <button
                                                                        class="primary-btn small bg-danger text-white border-0">@lang('library.expired')</button>
                                                                @else
                                                                    <button
                                                                        class="primary-btn small bg-success text-white border-0">@lang('library.issued')</button>
                                                                @endif
                                                            @else
                                                                <button
                                                                    class="primary-btn small bg-success text-white border-0">@lang('library.returned')</button>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="dropdown d-flex align-items-center">
                                                                @if ($value->issue_status == 'I')
                                                                    @if (userPermission('update-issue-book-date'))
                                                                        <button type="button"
                                                                            class="primary-btn small tr-bg text-dark update-return-date-btn mr-2"
                                                                            data-toggle="modal"
                                                                            data-target="#updateReturnDateModal"
                                                                            data-issue-id="{{ $value->id }}"
                                                                            data-due-date="{{ $value->due_date ? date('m/d/Y', strtotime($value->due_date)) : '' }}"
                                                                            title="{{ __('library.update_return_date') }}">
                                                                            @lang('common.update')
                                                                        </button>
                                                                    @endif
                                                                    @if (userPermission('return-book-view'))
                                                                        <a title="{{ __('library.return_Book') }}"
                                                                            data-modal-size="modal-md"
                                                                            href="{{ route('return-book-view', $value->id) }}"
                                                                            class="modalLink primary-btn fix-gr-bg line_height_1 p-2">@lang('library.return')</a>
                                                                    @endif
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endif
                                        </tbody>
                                    </table>
                                </x-table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if (userPermission('update-issue-book-date'))
        <div class="modal fade" id="updateReturnDateModal" tabindex="-1" role="dialog"
            aria-labelledby="updateReturnDateModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="updateReturnDateModalLabel">@lang('library.update_return_date')</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="@lang('common.close')">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    {{ html()->form('POST', route('update-issue-book-date'))->attributes(['class' => 'form-horizontal'])->open() }}
                    <div class="modal-body">
                        <input type="hidden" name="issue_book_id" id="update_issue_book_id">
                        <div class="primary_input">
                            <label class="primary_input_label" for="update_due_date">@lang('library.return_date')
                                <span class="text-danger">*</span></label>
                            <div class="primary_datepicker_input">
                                <div class="no-gutters input-right-icon">
                                    <div class="col">
                                        <input class="primary_input_field date form-control" id="update_due_date"
                                            type="text" name="due_date" value="" autocomplete="off">
                                    </div>
                                    <button class="btn-date" data-id="#update_due_date" type="button">
                                        <label for="update_due_date"><i class="ti-calendar"></i></label>
                                    </button>
                                </div>
                            </div>
                            @if ($errors->has('due_date'))
                                <span class="text-danger">{{ $errors->first('due_date') }}</span>
                            @endif
                            @if ($errors->has('issue_book_id'))
                                <span class="text-danger">{{ $errors->first('issue_book_id') }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="primary-btn tr-bg" data-dismiss="modal">@lang('common.cancel')</button>
                        <button type="submit" class="primary-btn fix-gr-bg">@lang('common.update')</button>
                    </div>
                    {{ html()->form()->close() }}
                </div>
            </div>
        </div>
    @endif
@endsection
@include('backEnd.partials.data_table_js')
@include('backEnd.partials.date_picker_css_js')
@push('script')
    <script>
        $(document).on('click', '.update-return-date-btn', function() {
            $('#update_issue_book_id').val($(this).data('issue-id'));
            $('#update_due_date').val($(this).data('due-date'));
        });

        $(function() {
            if ($('#update_due_date').length) {
                $('#update_due_date').datepicker('update');
                $('#update_due_date').datepicker({
                    autoclose: true,
                    format: 'mm/dd/yyyy'
                });
            }
        });
    </script>
@endpush

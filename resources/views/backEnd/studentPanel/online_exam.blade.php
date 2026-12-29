@extends('backEnd.master')
@section('title')
@lang('exam.active_exams')
@endsection
@section('mainContent')
    @php
        $route = moduleStatusCheck('OnlineExam')==true ? 'om-take_online_exam' : 'take_online_exam' ;
    @endphp
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>@lang('exam.online_exam') </h1>
                <div class="bc-pages">
                    <a href="{{route('dashboard')}}">@lang('common.dashboard')</a>
                    <a href="#">@lang('exam.online_exam')</a>
                    <a href="{{route('student_online_exam')}}">@lang('exam.active_exams')</a>
                </div>
            </div>
        </div>
    </section>
    <section class="admin-visitor-area up_admin_visitor">
        <div class="container-fluid p-0">
            <div class="row">
                <div class="col-lg-12 student-details up_admin_visitor">
                    <div class="white-box">
                        <ul class="nav nav-tabs tabs_scroll_nav ml-0 mb-20" role="tablist">
                            @foreach($records as $key => $record) 
                                <li class="nav-item">
                                    <a class="nav-link @if($key== 0) active @endif " href="#tab{{$key}}" role="tab" data-toggle="tab">
                                        {{moduleStatusCheck('University') ? $record->unSemesterLabel->name : $record->class->class_name}} 
                                        ({{$record->section->section_name}}) @if(shiftEnable()) @if($record->shift) [{{$record->shift->shift_name}}] @endif @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        <!-- Tab panes -->
                        <div class="tab-content">
                            @foreach($records as $key => $record) 
                                <div role="tabpanel" class="tab-pane fade mt-60  @if($key== 0) active show @endif" id="tab{{$key}}">
                                    <x-table>
                                        <table id="table_id" class="table" cellspacing="0" width="100%">
                                            <thead>
                                            <tr>
                                                <th>@lang('exam.title')</th>
                                                @if(moduleStatusCheck('University'))
                                                    <th> @lang('university::un.semester_label') (@lang('common.section'))</th>
                                                @else
                                                    @if(shiftEnable())
                                                        <th>@lang('admin.class_Sec_shift')</th>
                                                    @else
                                                        <th>@lang('admin.class_Sec')</th>
                                                    @endif
                                                @endif
                                                <th>@lang('exam.subject')</th>
                                                <th>@lang('exam.exam_date')</th>
                                                <th>@lang('exam.duration')</th>
                                            
                                                <th>@lang('common.status')</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach($record->OnlineExam  as $online_exam)
                                                @php
                                                    $takeExamParameters = moduleStatusCheck('OnlineExam')
                                                        ? [$online_exam->id, $record->id]
                                                        : [$online_exam->id];
                                                @endphp
                                                @php
                                                    $submittedAnswers = $student->studentOnlineExam
                                                        ->where('online_exam_id', $online_exam->id);
                                                    if (moduleStatusCheck('OnlineExam')) {
                                                        $submittedAnswers = $submittedAnswers
                                                            ->where('student_record_id', $record->id);
                                                    }
                                                    $submitted_answer = $submittedAnswers->sortByDesc('id')->first();
                                                    $examStartDate = moduleStatusCheck('OnlineExam')
                                                        ? ($online_exam->start_date ?: $online_exam->date)
                                                        : $online_exam->date;
                                                    $examStartDate = $examStartDate ?: date('Y-m-d');
                                                    $examEndDate = moduleStatusCheck('OnlineExam')
                                                        ? ($online_exam->end_date ?: $examStartDate)
                                                        : $examStartDate;
                                                    $examTimezone = $timeZone ?? (generalSetting()->timeZone->time_zone ?? 'Asia/Dhaka');
                                                    $startTime = Carbon::parse($examStartDate . ' ' . ($online_exam->start_time ?: '00:00:00'), $examTimezone)->timestamp;
                                                    $hasEndTime = !empty($online_exam->end_time) && $online_exam->end_time !== 'NULL';
                                                    $endTime = $hasEndTime
                                                        ? Carbon::parse($examEndDate . ' ' . $online_exam->end_time, $examTimezone)->timestamp
                                                        : PHP_INT_MAX;
                                                    $now = Carbon::now($examTimezone)->timestamp;
                                                    $examCompleted = $submitted_answer
                                                        && (int) ($submitted_answer->student_done ?? 0) === 1;
                                                @endphp
                                                    <tr>
                                                        <td>{{@$online_exam->title}}</td>
                                                        @if(moduleStatusCheck('University'))
                                                            <td>{{@$online_exam->unSemesterLabel->name.'  ('.@$online_exam->section->section_name.')'}}</td>
                                                        @else
                                                            <td>
                                                                @if(shiftEnable())
                                                                    {{@$online_exam->class->class_name.'  ('.@$online_exam->section->section_name.')'}} [{{@$online_exam->shift->shift_name}}]
                                                                @else
                                                                    {{@$online_exam->class->class_name.'  ('.@$online_exam->section->section_name.')'}}
                                                                @endif
                                                            </td>
                                                        @endif
                                                        <td>{{@$online_exam->subject !=""?@$online_exam->subject->subject_name:""}}</td>
                                                        <td data-sort="{{ strtotime($examStartDate) }}">
                                                            {{ dateConvert($examStartDate) }}
                                                            @if (moduleStatusCheck('OnlineExam') && $examEndDate !== $examStartDate)
                                                                - {{ dateConvert($examEndDate) }}
                                                            @endif
                                                            <br>
                                                            Time: {{date('h:i A', strtotime(@$online_exam->start_time)).' - '.date('h:i A', strtotime(@$online_exam->end_time))}}
                                                        </td>
                                                        @php
            
                                                            if (!is_null($online_exam->end_time)) {
                                                                $start = Carbon::parse($online_exam->start_time);
                                                                $end = Carbon::parse($online_exam->end_time);
                                                                $totalDuration = $end->diffInMinutes($start, false); // false = allow negative values
                                                                $totalDuration = abs($totalDuration); // ensure positive duration
                                                            } else {
                                                                $totalDuration = 0;
                                                            }
            
                                                        @endphp
                                                        <td>
                                                            {{  $online_exam->end_time !='NULL' ? gmdate($totalDuration) : 'Unlimited'}}  @lang('exam.minutes')
                                                        </td>
                                                        {{-- <td>
                                                            {{ $online_exam->total_durations }} @lang('exam.minutes')
                                                        </td> --}}
            
                                                        <td>
                                                            @if ($examCompleted)
                                                                <span class="btn primary-btn small fix-gr-bg green-bg">
                                                                    @lang('exam.already_submitted')
                                                                </span>
                                                            @elseif ($now < $startTime)
                                                                <span class="btn primary-btn small fix-gr-bg blue-bg">
                                                                    @lang('common.waiting')
                                                                </span>
                                                            @elseif ($now <= $endTime)
                                                                <a class="btn primary-btn small fix-gr-bg green-bg"
                                                                   href="{{ route($route, $takeExamParameters) }}">
                                                                    @lang('exam.take_exam')
                                                                </a>
                                                            @else
                                                                <span class="btn primary-btn small fix-gr-bg red-bg">
                                                                    @lang('common.closed')
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </x-table>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="modal fade admin-query" id="deleteOnlineExam">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">@lang('common.delete_item')</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>

                <div class="modal-body">
                    <div class="text-center">
                        <h4>@lang('common.are_you_sure_to_delete')</h4>
                    </div>

                    <div class="mt-40 d-flex justify-content-between">
                        <button type="button" class="primary-btn tr-bg"
                                data-dismiss="modal">@lang('common.cancel')</button>
                    {{ html()->form('POST', route('online-exam-delete'))->attribute('enctype', 'multipart/form-data')->open() }}
                        <input type="hidden" name="id" id="online_exam_id">
                        <button class="primary-btn fix-gr-bg" type="submit">@lang('common.delete')</button>
                        {{ html()->form()->close() }}
                    </div>
                </div>

            </div>
        </div>
    </div>
@endsection
@include('backEnd.partials.data_table_js')

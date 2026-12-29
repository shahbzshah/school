<!DOCTYPE html>
<html lang="en">
<head>
  <title>@lang('student.student_attendance')  </title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
</head>
<style>
 @page {
     size: A4 landscape;
     margin: 6mm;
 }
 @media print {
     body {
         margin: 0;
     }
 }
 table,th,tr,td{
     font-size: 11px !important;
     padding: 0px !important;
     text-align: center !important; 
 }
</style>
<style>
    #attendance.th,#attendance.tr,#attendance.td{
        font-size: 10px !important;
        padding: 0px !important;
        text-align: center !important;
        border:1px solid #ddd;
        vertical-align: middle !important;
    }
    #attendance th{
        background: #ddd;
        text-align: center;
    }
    #attendance{
        border: 1px solid var(--border_color);
           border-collapse: collapse;
    }
    #attendance tr{
        border: 1px solid var(--border_color);
           border-collapse: collapse;
    }
    #attendance th{
        border: 1px solid var(--border_color);
           border-collapse: collapse;
           text-align: center !important;
           font-size: 11px;
    }
    #attendance td{
        border: 1px solid var(--border_color);
           border-collapse: collapse;
           text-align: center;
           font-size: 10px;
    }
    .nowrap{
        white-space: nowrap;
    }
    table#attendance {
        border-collapse: collapse;
    }
    table#attendance th,
    table#attendance td {
        border: 1px solid #d3d3d3 !important;
    }
    table#attendance th {
        padding: 3px 1px !important;
    }
    table#attendance td {
        padding: 3px 1px !important;
    }
    table#attendance th:nth-child(1),
    table#attendance td:nth-child(1) {
        width: 3%;
    }
    table#attendance th:nth-child(2),
    table#attendance td:nth-child(2) {
        width: 13%;
    }
    table#attendance th:nth-child(3),
    table#attendance td:nth-child(3) {
        width: 7%;
    }
    table#attendance th:nth-child(n+4):nth-child(-n+9),
    table#attendance td:nth-child(n+4):nth-child(-n+9) {
        width: 2.5%;
    }
    table#attendance th:nth-child(10),
    table#attendance td:nth-child(10) {
        width: 4%;
    }
    table#attendance th:nth-child(n+11),
    table#attendance td:nth-child(n+11) {
        font-size: 9px !important;
    }
   </style>
<body style="font-family: 'dejavu sans', sans-serif;" onload="window.print()">
@php
    $generalSetting= generalSetting(); 
    if(!empty($generalSetting)){
        $school_name =$generalSetting->school_name;
        $site_title =$generalSetting->site_title;
        $school_code =$generalSetting->school_code;
        $address =$generalSetting->address;
        $phone =$generalSetting->phone; 
    } 
    $class=DB::table('sm_classes')->find($class_id);
    $section=DB::table('sm_sections')->find($section_id);
@endphp
    <div class="container-fluid">
        @php
            $weekendDayNames = getWeekendDays(Auth::user()->school_id);
        @endphp
        <table  cellspacing="0" width="100%" >
            <tr>
                <td> 
                    <img class="logo-img" src="{{ url('/')}}/{{generalSetting()->logo }}" alt=""> 
                </td>
                <td> 
                    <h3 style="font-size:22px !important" class="text-white"> {{isset(generalSetting()->school_name)?generalSetting()->school_name:'MegahEnt School Management ERP'}} </h3> 
                    <p style="font-size:18px !important" class="text-white mb-0"> {{isset(generalSetting()->address)?generalSetting()->address:'MegahEnt School Address'}} </p> 
                    <p style="font-size:15px !important" class="text-white mb-0">@lang('student.student_attendance') </p>
                </td>
                <td style="text-aligh:center"> 
                    @if(moduleStatusCheck('Branch') && isset($branch))
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">Branch: {{ $branch->branch_name}} </p> 
                    @endif
                    @if(moduleStatusCheck('University'))
                        <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">{{ __('university::un.department') }}:{{ isset($unSemesterLabel) ? $unSemesterLabel->departmentDetails->name .'('. (isset($unDepartment) ? $unDepartment->name:'').')':''}} </p>
    
                        <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">@lang('university::un.semester(label)'): {{ isset($unSemesterLabel) ? $unSemesterLabel->semesterDetails->name .'('. (isset($unSemesterLabel) ? $unSemesterLabel->name : '') .')' :''}} </p>
                    @else                                   
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">Class: {{ $class->class_name}} </p> 
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">Section: {{ $section->section_name}} </p> 
                    @if(shiftEnable() && isset($shift))
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">Shift: {{ $shift->name}} </p> 
                    @endif
                    @if(isset($subject) && $subject)
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">{{ __('common.subject') }}: {{ $subject->subject_name }} </p> 
                    @endif
                    @endif
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">Month: {{ date("F", strtotime('00-'.$month.'-01')) }} </p> 
                    <p style="font-size:14px !important; border-bottom:1px solid gray" align="left" class="text-white">Year: {{ $year }} </p>
                </td>
            </tr>
        </table>
        <h3 style="text-align:center">@lang('student.subject_attendance_report')</h3>
        <table style="width: 100%; table-layout: fixed" id="attendance">
            <thead>
                    <tr>
                        <th>SL</th>
                        <th>@lang('common.name')</th>
                        <th>@lang('student.admission_no')</th>
                        <th>P</th>
                        <th>L</th>
                        <th>A</th>
                        <th>F</th>
                        <th>H</th>
                        <th>Le</th>
                        <th>%</th>
                        @for($i = 1;  $i<=$days; $i++)
                        <th class="{{($i<=18)? 'all':'none'}} nowrap">
                            {{$i}} <br>
                            @php
                                $date = $year.'-'.$month.'-'.$i;
                                $day = date("D", strtotime($date));
                                echo substr($day,0,2);
                            @endphp
                        </th>
                        @endfor
                    </tr>
                </thead>
                <tbody>
                    @php 
                    $total_grand_present = 0; 
                    $total_late = 0; 
                    $total_absent = 0; 
                    $total_holiday = 0; 
                    $total_halfday = 0; 
                    $total_leave = 0; 
                    $countstudent=1;
                    @endphp
                    @foreach($attendances as $values)
                    @php $total_attendance = 0; @endphp
                    @php $count_absent = 0; @endphp
                    <tr>
                    <td>{{$countstudent++}}</td>
                        <td>
                            @php $student = 0; @endphp
                            @foreach($values as $value)
                                @php $student++; @endphp
                                @if($student == 1)
                                    {{@$value->student->full_name}}
                                @endif
                            @endforeach
                            
                        </td>
                        <td>
                            @php $student = 0; @endphp
                            @foreach($values as $value)
                                @php $student++; @endphp
                                @if($student == 1)
                                    {{@$value->student->admission_no}}
                                @endif
                            @endforeach
                            
                        </td>
                        <td>
                            @php $p = 0; @endphp
                            @foreach($values as $value)
                                @if($value->attendance_type == 'P')
                                    @php $p++; $total_attendance++; $total_grand_present++; @endphp
                                @endif
                            @endforeach
                            {{$p}}
                        </td>
                        <td>
                            @php $l = 0; @endphp
                            @foreach($values as $value)
                                @if($value->attendance_type == 'L')
                                    @php $l++; $total_attendance++; $total_late++; @endphp
                                @endif
                            @endforeach
                            {{$l}}
                        </td>
                        <td>
                            @php $a = 0; @endphp
                            @foreach($values as $value)
                                @if($value->attendance_type == 'A')
                                    @php $a++; $count_absent++; $total_attendance++; $total_absent++; @endphp
                                @endif
                            @endforeach
                            {{$a}}
                        </td>
                        
                        <td>
                            @php $f = 0; @endphp
                            @foreach($values as $value)
                                @if($value->attendance_type == 'F')
                                    @php $f++; $total_attendance++; $total_halfday++; @endphp
                                @endif
                            @endforeach
                            {{$f}}
                        </td>
                        <td>
                            @php $h = 0; @endphp
                            @foreach($values as $value)
                                @if($value->attendance_type == 'H')
                                    @php $h++; $total_attendance++; $total_holiday++; @endphp
                                @endif
                            @endforeach
                            {{$h}}
                        </td>
                        <td>
                            @php $le = 0; @endphp
                            @foreach($values as $value)
                                @if($value->attendance_type == 'Le')
                                    @php $le++; $total_leave++; @endphp
                                @endif
                            @endforeach
                            {{$le}}
                        </td>
                        <td>  
                            @php
                            $total_present = $total_attendance - $count_absent;
                            @endphp
                                {{$total_present.'/'.$total_attendance}}
                                <hr>
                            @php
                                if($count_absent == 0){
                                    echo '100%';
                                }else{
                                    $percentage = $total_present / $total_attendance * 100;
                                    echo number_format((float)$percentage, 2, '.', '').'%';
                                }
                            @endphp
                        </td>
                        @for ($i = 1; $i <= $days; $i++)
                                @php
                                    $date = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($i, 2, '0', STR_PAD_LEFT);
                                    $dayName = date('l', strtotime($date));
                                    $present = 0;
                                    $absent = 0;
                                    $leave = 0;
                                    $hasAttendance = false;
                                @endphp

                                @foreach ($values as $value)
                                    @if ($value->attendance_date == $date)
                                        @php
                                            $hasAttendance = true;

                                            if ($value->attendance_type === 'Le') {
                                                $leave++;
                                            } elseif (in_array($value->attendance_type, ['P', 'F', 'L'])) {
                                                $present++;
                                            } elseif ($value->attendance_type === 'A') {
                                                $absent++;
                                            }
                                        @endphp
                                    @endif
                                @endforeach

                                <td class="{{ $i <= 18 ? 'all' : 'none' }}">
                                    @if ($hasAttendance)
                                        @if ($leave > 0 && $present === 0 && $absent === 0)
                                            Le
                                        @else
                                            {{ $present }}/{{ $present + $absent }}
                                            <hr>
                                            @php
                                                $total = $present + $absent;
                                                echo $total > 0
                                                    ? number_format(($present / $total) * 100, 2) . '%'
                                                    : '0%';
                                            @endphp
                                        @endif
                                    @elseif (in_array($dayName, $weekendDayNames))
                                        W
                                    @endif
                                </td>
                            @endfor
                    </tr>
                    @endforeach
                </tbody>
        </table>
    </div>
</body>
</html>
    


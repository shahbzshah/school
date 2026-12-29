<!DOCTYPE html>
<html>
<head>
    <title>@lang('fees.fees_group_details')</title>
    <style>

        .school-table-style {
            padding: 10px 0px !important;
        }

        .school-table-style tr th {
            font-size: 6px !important;
            text-align: left !important;
        }

        .school-table-style tr td {
            font-size: 7px !important;
            text-align: left !important;
            padding: 10px 0px !important;
        }

        .logo-image {
            width: 10%;
        }
    </style>
    <link rel="stylesheet" href="{{assetPath('public/backEnd')}}/vendors/css/bootstrap.css"/>
    <link rel="stylesheet" href="{{assetPath('public/backEnd')}}/css/style.css"/>
</head>
<body>

<table style="width: 100%;">
    <tr>

        <td style="width: 30%">
            <img src="{{url($setting->logo)}}" alt="{{url($setting->logo)}}">
        </td>
        <td style="width: 70%">
            <h3>{{$setting->school_name}}</h3>
            <h4>{{$setting->address}}</h4>
        </td>
    </tr>
</table>
<hr>

<table class="school-table school-table-style" style="width: 100%; table-layout: fixed">
    <tr>
        <td>@lang('student.student_name')</td>
        <td>{{$student->full_name}}</td>
        <td>@lang('student.roll_number')</td>
        <td>{{$student->roll_no}}</td>
    </tr>
    <tr>
        <td> @lang('student.father_name')</td>
        <td>{{$student->parents->fathers_name}}</td>
        <td>@lang('common.class')</td>
        <td>{{$student->class->class_name}}</td>
    </tr>
    <tr>
        <td> @lang('common.section')</td>
        <td>{{$student->section->section_name}}</td>
        <td>@lang('student.admission_no')</td>
        <td>{{$student->admission_no}}</td>
    </tr>
</table>


<div class="text-center">
    <h4 class="text-center mt-1"><span>@lang('fees.fees_details')</span></h4>
</div>
<table class="table school-table-style" style="width: 100%; table-layout: fixed">
    <thead>
    <tr align="center">
        <th>@lang('fees.fees_group')</th>
        <th>@lang('fees.fees_code')</th>
        <th>@lang('fees.due_date')</th>
        <th>@lang('common.status')</th>
        <th>@lang('accounts.amount') ({{generalSetting()->currency_symbol}})</th>
        <th>@lang('fees.payment_id')</th>
        <th>@lang('fees.mode')</th>
        <th>@lang('common.date')</th>
        <th>@lang('fees.discount') ({{generalSetting()->currency_symbol}})</th>
        <th>@lang('fees.fine')({{generalSetting()->currency_symbol}})</th>
        <th>@lang('fees.submit') ({{generalSetting()->currency_symbol}})</th>
        <th>@lang('fees.balance')</th>
    </tr>
    </thead>

    <tbody>
    @php
        $grand_total = 0;
        $total_fine = 0;
        $total_discount = 0;
        $total_paid = 0;
        $total_grand_paid = 0;
        $total_balance = 0;
    @endphp
    @php
        $feesPaymentRows = App\Models\SmFeesPayment::where('active_status', 1)->where('student_id', $student->id)->get();
        $feesPaymentByRecordType = $feesPaymentRows->whereNotNull('record_id')->groupBy(function ($p) { return $p->record_id.'_'.$p->fees_type_id; });
        $feesPaymentNullByType = $feesPaymentRows->whereNull('record_id')->groupBy('fees_type_id');
        $feesUsersById = App\User::whereIn('id', $feesPaymentRows->pluck('created_by')->filter()->unique())->get()->keyBy('id');
    @endphp
    @foreach($fees_assigneds as $fees_assigned)
        @php
            $grand_total += $fees_assigned->feesGroupMaster->amount;


        @endphp

        @php
            $discount_amount = ($feesPaymentByRecordType->get($fees_assigned->record_id.'_'.$fees_assigned->feesGroupMaster->feesTypes->id) ?? collect())->sum('discount_amount');
            $total_discount += $discount_amount;
            $student_id = $fees_assigned->student_id;
        @endphp
        @php
            $paid = ($feesPaymentByRecordType->get($fees_assigned->record_id.'_'.$fees_assigned->feesGroupMaster->feesTypes->id) ?? collect())->sum('amount');
            $total_grand_paid += $paid;
        @endphp
        @php
            $fine = ($feesPaymentByRecordType->get($fees_assigned->record_id.'_'.$fees_assigned->feesGroupMaster->feesTypes->id) ?? collect())->sum('fine');
            $total_fine += $fine;
        @endphp

        @php
            $total_paid = $discount_amount + $paid;
        @endphp
        <tr align="center">
            <td>{{$fees_assigned->feesGroupMaster!=""?$fees_assigned->feesGroupMaster->feesGroups->name:""}}</td>
            <td>{{$fees_assigned->feesGroupMaster!=""?$fees_assigned->feesGroupMaster->feesTypes->name:""}}</td>
            <td>
                @if($fees_assigned->feesGroupMaster!="")

                    {{$fees_assigned->feesGroupMaster->date != ""? dateConvert($fees_assigned->feesGroupMaster->date):''}}

                @endif
            </td>
            <td>
                @if($fees_assigned->feesGroupMaster->amount == $total_paid)
                    <span class="text-success">@lang('fees.submit')</span>
                @elseif($total_paid != 0)
                    <span class="text-warning">@lang('fees.partial')</span>
                @elseif($total_paid == 0)
                    <span class="text-danger">@lang('fees.unpaid')</span>
                @endif

            </td>
            <td>
                @php
                    echo $fees_assigned->feesGroupMaster->amount;

                @endphp
            </td>
            <td></td>
            <td></td>
            <td></td>
            <td> {{$discount_amount}} </td>
            <td>{{$fine}}</td>
            <td>{{$paid}}</td>
            <td>
                @php

                    $rest_amount = $fees_assigned->feesGroupMaster->amount - $total_paid;


                 $total_balance +=  $rest_amount;
                 echo $rest_amount;
                @endphp
            </td>
        </tr>
        @php
            $payments = ($feesPaymentByRecordType->get($fees_assigned->record_id.'_'.$fees_assigned->feesGroupMaster->feesTypes->id) ?? collect())->merge($feesPaymentNullByType->get($fees_assigned->feesGroupMaster->feesTypes->id) ?? collect());
            $i = 0;
        @endphp

        @foreach($payments as $payment)
            <tr align="center">
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td class="text-right"><img src="{{assetPath('public/backEnd/img/table-arrow.png')}}"></td>
                <td>
                    @php
                        $created_by = $feesUsersById[$payment->created_by] ?? null;
                    @endphp
                    <span>{{$payment->fees_type_id.'/'.$payment->id}}</span>
                </td>
                <td>
                    @if($payment->payment_mode == "C")
                        {{'Cash'}}
                    @elseif($payment->payment_mode == "Cq")
                        {{'Cheque'}}
                    @else
                        {{'DD'}}
                    @endif
                </td>
                <td>
                    {{$payment->payment_date != ""? dateConvert($payment->payment_date):''}}

                </td>
                <td>{{$payment->discount_amount}}</td>
                <td>{{$payment->fine}}</td>
                <td>{{$payment->amount}}</td>
                <td></td>
            </tr>
        @endforeach
    @endforeach

    </tbody>
    <tfoot>
    <tr align="center">
        <th></th>
        <th></th>
        <th>@lang('fees.grand_total ')({{generalSetting()->currency_symbol}})</th>
        <th></th>
        <th>{{currency_format($grand_total)}}</th>
        <th></th>
        <th></th>
        <th></th>
        <th>{{currency_format($total_discount)}}</th>
        <th>{{currency_format($total_fine)}}</th>
        <th>{{currency_format($total_grand_paid)}}</th>
        <th>{{currency_format($total_balance)}}</th>
        <th></th>
    </tr>
    </tfoot>
</table>
</body>
</html>

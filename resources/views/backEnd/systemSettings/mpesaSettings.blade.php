@extends('backEnd.master')
@section('title')
    M-Pesa Settings
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>M-Pesa Settings</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('system_settings.system_settings')</a>
                    <a href="{{ route('payment-method-settings') }}">@lang('system_settings.payment_method_settings')</a>
                    <a href="#">M-Pesa Settings</a>
                </div>
            </div>
        </div>
    </section>
    <section class="mb-40 student-details">
        <div class="container-fluid p-0">
            @include('backEnd.systemSettings.partials.mpesaSettingsForm', ['setting' => $setting])
        </div>
    </section>
@endsection

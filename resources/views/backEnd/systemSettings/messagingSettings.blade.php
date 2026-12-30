@extends('backEnd.master')
@section('title')
    Messaging Settings
@endsection
@section('mainContent')
    <section class="sms-breadcrumb mb-20">
        <div class="container-fluid">
            <div class="row justify-content-between">
                <h1>Messaging Settings</h1>
                <div class="bc-pages">
                    <a href="{{ route('dashboard') }}">@lang('common.dashboard')</a>
                    <a href="#">@lang('system_settings.system_settings')</a>
                    <a href="{{ route('sms-settings') }}">@lang('system_settings.sms_settings')</a>
                    <a href="#">Messaging Settings</a>
                </div>
            </div>
        </div>
    </section>
    <section class="mb-40 student-details">
        <div class="container-fluid p-0">
            @include('backEnd.systemSettings.partials.messagingSettingsForm', [
                'settings' => $settings,
                'templates' => $templates,
                'logs' => $logs,
                'optouts' => $optouts,
            ])
        </div>
    </section>
@endsection

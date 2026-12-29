@extends(config('pagebuilder.site_layout'),['page' => $page, 'edit' => false, 'homePage' => $homePage ?? null ])

@section(config('pagebuilder.site_section'))
{!! $headerMenu !!}
{!! $pageSections !!}
{!! $footerMenu !!}
@endsection

@if(moduleStatusCheck('WhatsappSupport'))
     @include('whatsappsupport::partials._popup')
@endif 

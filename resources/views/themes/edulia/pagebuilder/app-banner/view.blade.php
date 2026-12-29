<div class="download_app_section">
    <div class="row">
        <div class="col-xxl-8 col-8 col-sm-7 download_links_container">
            <div class="app_download_title">{{ pagesetting('app_banner_heading') }}</div>
            <div class="feature_list">
                @if (!empty(pagesetting('app_banner_items')))
                    <ul class="d-flex flex-wrap">
                        @foreach (pagesetting('app_banner_items') as $item)
                            <li>
                                {{ $item['item_heading'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</div>

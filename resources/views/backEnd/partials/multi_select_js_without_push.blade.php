<script type="text/javascript">
    (function () {
        var multiselectUrl = "{{ assetPath('public/backEnd/multiselect/') }}/js/jquery.multiselect.js";

        function initMultiselect() {
            if (typeof $.fn.multiselect !== 'function') {
                return;
            }

            $("select[multiple].active.multypol_check_select").each(function () {
                var $el = $(this);

                if ($el.data('multiselectInitialized')) {
                    return;
                }

                $el.data('multiselectInitialized', true);
                $el.multiselect({
                    columns: 1,
                    placeholder: "Select",
                    search: true,
                    searchOptions: {
                        default: "Select",
                    },
                    selectAll: true,
                });
            });
        }

        if (typeof $.fn.multiselect === 'function') {
            initMultiselect();

            return;
        }

        var existing = document.querySelector('script[data-multiselect-plugin]');

        if (existing) {
            existing.addEventListener('load', initMultiselect);
        } else {
            var script = document.createElement('script');
            script.src = multiselectUrl;
            script.setAttribute('data-multiselect-plugin', '1');
            script.onload = initMultiselect;
            document.head.appendChild(script);
        }
    })();
</script>



$(function () {

    // Preloader

    setTimeout(function () {
        $('#preloader').fadeOut('slow', function () { $(this).remove(); });
    }, 1000);


    // RTL Checker
    const rtl = function isRTL() {
        if (document.documentElement.getAttribute("dir") == "rtl") {
            return true;
        } else {
            return false;
        }
    }

    // Initialize AOS
    AOS.init({
        duration: 1000,
    });

    // Activate bootstrap tooltip
    $("[data-bs-toggle='tooltip']").tooltip();

    // Select2 global initialization
    $('.select2').select2({
        // minimumInputLength: -1,
    });

    // script to simulate coupon apply
    // if empty wiil show invalid_massage
    // otherwise show coupon_applied

    $('.apply_coupon_btn').on('click', function () {
        let couponCode = $('.apply_coupon input').val();
        if (couponCode.length < 1) {
            $('.apply_coupon + .invalid_massage').removeClass('d-none');
        } else {
            $('.coupon_applied, .apply_coupon').toggleClass('d-none');
            $('.apply_coupon + .invalid_massage').addClass('d-none');

            if ($('.apply_coupon + .invalid_massage').hasClass('d-none')) {
                $('.apply_coupon + .invalid_massage').addClass('d-none');
            }
        }
    });

    $('.coupon_applied_remove').on('click', function () {
        $('.coupon_applied').toggleClass('d-none');
        $('.apply_coupon').toggleClass('d-none');
    })

    // Testimonial Slider
    $(".testimonial_slider").owlCarousel({
        items: 1,
        loop: true,
        nav: true,
        navText: ['<i class="ti-angle-left"></i>', '<i class="ti-angle-right"></i>'],
        slideTransition: 'linear',
        dots: false,
        autoplay: true,
        autoplayTimeout: 2000,
        autoplayHoverPause: true,
        rtl: rtl(),
        responsive: {
            0: {
                nav: false,
            },
            768: {
                nav: true,
            }
        }
    });

    // Our Clients Slider
    $(".our_clients_slider").owlCarousel({
        items: 5,
        loop: true,
        nav: false,
        slideTransition: 'linear',
        dots: false,
        autoplay: true,
        autoplayTimeout: 2000,
        autoplayHoverPause: true,
        margin: 20,
        rtl: rtl(),
        responsive: {
            0: {
                items: 2,
            },
            480: {
                items: 3,
            },
            768: {
                items: 4,
            },
            1400: {
                items: 5,
            }
        }
    });

    // Header bg

    if ($(window).scrollTop() > 20) {
        $('#header').addClass('whitebg');
    } else {
        $('#header').removeClass('whitebg');
    }

    const location = window.location.pathname;

    if (location === "/") {
        $(document).on('scroll', function () {
            if ($(window).scrollTop() > 20) {
                $('#header').addClass('whitebg');
            } else {
                $('#header').removeClass('whitebg');
            }
        });
    };
    if (location !== "/") {
        $('#header').addClass('whitebg');
    }



    // Payment Method Show Hide based on selection

    $("[name='payment_method']").on('change', function () {
        const method_fields = $(this).closest('.single_payment_method').next();
        $('.payment_fields').addClass('d-none');
        $(method_fields).removeClass('d-none');
    });

    // Manually close sidenav bar of frontend when clicking on backdrop

    $(document).on('click', '.nav_backdrop', function () {
        if ($('.navbar-collapse').hasClass('show')) {
            $('.navbar-collapse').removeClass('collapse, show');
            $('.navbar-toggler').attr('aria-expanded', 'false')
        }
    });

    // Change text animation

    // if ($('.changing_text').length > 0) {
    //     let wordData = $('.changing_text').attr('data-words');
    //     let words = wordData.split(' ');

    //     let i = 0;
    //     $('.changing_text').text(words[i]);
    //     i = (i + 1) % words.length;

    //     function removeTransform() {
    //         $('.changing_text').delay(500).queue(function () {
    //             $(this).css('opacity', '1');
    //             $(this).dequeue();
    //             $('.changing_text').text(words[i]);
    //             i = (i + 1) % words.length;
    //         });
    //     }

    //     setInterval(function () {
    //         $('.changing_text').css('opacity', '0');

    //         removeTransform();
    //     }, 2000);
    // }

    // Valid comment field

    $('.comment_add_form input, .comment_add_form textarea').on('input', function () {
        let parent = $(this).closest('.inputGroup');
        if ($(this).val().length > 0) {
            parent.addClass('valid');
        } else {
            parent.removeClass('valid');
        }
    });

    // about section popup video play
    $(".about_section_video").magnificPopup({
        type: "iframe",
        gallery: { enabled: false },
        scroll: false,
        delegate: ".about_section_video_link",
      });

});

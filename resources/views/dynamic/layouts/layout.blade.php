<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <script>
            (function() {
                try {
                    if (localStorage.getItem('jdih_theme_default_light_v1') !== '1') {
                        localStorage.setItem('jdih_theme', 'light');
                        localStorage.setItem('jdih_theme_default_light_v1', '1');
                    }
                    var saved = localStorage.getItem('jdih_theme');
                    var theme = (saved === 'dark' || saved === 'light') ? saved : 'light';
                    document.documentElement.setAttribute('data-theme', theme);
                } catch(e) {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
                // Sinkronkan halaman aktif dengan jdih.kemenkopangan.go.id saat dibuka di dalam iframe wrapper
                try {
                    var curFull = window.location.pathname + window.location.search + window.location.hash;
                    if (window.self !== window.top) {
                        var lastSubPath = sessionStorage.getItem('jdih_iframe_last_path');
                        var explicitHome = sessionStorage.getItem('jdih_iframe_explicit_home') === '1';
                        sessionStorage.removeItem('jdih_iframe_explicit_home');
                        if (curFull === '/' && lastSubPath && lastSubPath !== '/' && !explicitHome) {
                            window.location.replace(lastSubPath);
                            return;
                        }
                        sessionStorage.setItem('jdih_iframe_last_path', curFull);
                        window.parent.postMessage({ type: 'JDIH_ROUTE_CHANGE', path: curFull, title: document.title }, '*');
                        document.addEventListener('click', function(ev) {
                            var a = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
                            if (!a) return;
                            try {
                                var u = new URL(a.href, window.location.origin);
                                if (u.origin === window.location.origin && (u.pathname === '/' || u.pathname === '/en')) {
                                    sessionStorage.setItem('jdih_iframe_explicit_home', '1');
                                }
                            } catch(err) {}
                        }, true);
                    }
                } catch(e) {}
            })();
        </script>
        <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
		{!! og::render() !!}

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

        @vite(['resources/assets/js/app.js'])
        <link rel="preload" href="{{ Vite::asset('resources/assets/sass/app.scss') }}" as="style">
        <link rel="stylesheet" href="{{ Vite::asset('resources/assets/sass/app.scss') }}">
        @stack('head')
        <style>
          .middle .middle__search {
            margin-bottom: 28px !important;
          }
          .middle .filter-right {
            margin-bottom: 20px !important;
          }
          .listing-rules .listing-rules__item {
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px !important;
          }
          .listing-rules .listing-rules__item figure {
            flex: 0 0 200px !important;
            max-width: 200px !important;
            min-height: 170px;
            background: #ffffff;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            overflow: hidden !important;
            margin: 0 !important;
            padding: 10px !important;
          }
          .listing-rules .listing-rules__item figure img {
            width: 100% !important;
            height: 100% !important;
            max-height: 180px !important;
            object-fit: contain !important;
          }
          .listing-rules .listing-rules__item figcaption {
            flex: 1 1 auto !important;
            max-width: none !important;
          }
          @media (max-width: 767px) {
            .listing-rules .listing-rules__item figure {
              flex: 0 0 100% !important;
              max-width: 100% !important;
              height: 160px !important;
            }
          }
          /* Standarisasi simetri & presisi seluruh tombol */
          .button,
          button.button,
          a.button,
          input[type="button"].button,
          input[type="reset"].button,
          input[type="submit"].button,
          .button-icon,
          .button-gradient,
          .button-outline {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1.2 !important;
            vertical-align: middle !important;
            box-sizing: border-box !important;
            text-align: center !important;
          }
          .button-full {
            width: 100% !important;
          }
          .button-icon,
          .button-gradient {
            gap: 8px !important;
          }
          .button > i,
          .button > svg,
          .button-icon > i,
          .button-icon > svg,
          .button-gradient > i,
          .button-gradient > svg {
            flex-shrink: 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1 !important;
            margin: 0 !important;
            vertical-align: middle !important;
          }
          .button > span,
          .button-gradient > span,
          .button-outline > span {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1.2 !important;
          }
          .listing-rules .listing-rules__item figcaption .bottom .button {
            height: auto !important;
            min-height: 36px !important;
            padding: 8px 16px !important;
            gap: 8px !important;
            line-height: 1.2 !important;
          }
          .listing-rules .listing-rules__item figcaption .wrap-flex .button {
            height: 40px !important;
            padding: 0 20px !important;
            line-height: 1.2 !important;
          }
          .box-detail-page__pdf .list-pdf .list-pdf__item .button {
            height: 40px !important;
            padding: 0 20px !important;
            gap: 8px !important;
            line-height: 1.2 !important;
          }
          .jdih-bapanas-btn-abstract,
          .jdih-bapanas-btn-download {
            line-height: 1.2 !important;
            min-height: 34px !important;
          }
          button.pp-submit-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            height: auto !important;
            min-height: 44px !important;
            padding: 12px 32px !important;
            line-height: 1.2 !important;
          }
          .pub-card-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            height: auto !important;
            min-height: 42px !important;
            line-height: 1.25 !important;
            text-align: center !important;
          }
          .middle__search button[type="submit"] {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            line-height: 1.2 !important;
            gap: 8px !important;
          }
        </style>
    </head>
    <body>
        {!! og::body() !!}
        <!-- header -->
        <header>
            @include('dynamic.component.menu')
        </header>
        <!-- end of header -->

        @yield('content')

        <!--Footer -->
        <script src="https://www.google.com/recaptcha/api.js?hl={{App::getLocale()}}"></script>
        @include('dynamic.component.footer')
        <!--end of Footer -->
        <script>
            window.recaptchaWidgets = new Map();

            function renderRecaptcha(selector) {
                document.querySelectorAll(selector).forEach(container => {

                    // JANGAN render ulang jika sudah ada
                    if (window.recaptchaWidgets.has(container)) return;

                    const widgetId = grecaptcha.render(container, {
                        sitekey: "{{ config('cadmin.cadmin.recaptcha.key') }}"
                    });

                    window.recaptchaWidgets.set(container, widgetId);
                });
            }

            function resetRecaptcha(selector) 
            {
                document.querySelectorAll(selector).forEach(container => {
                    if (!window.recaptchaWidgets.has(container)) return;

                    grecaptcha.reset(window.recaptchaWidgets.get(container));
                });
            }
        </script>
        @stack('footer')
        {!! og::foot() !!}
        <script>
            document.addEventListener("DOMContentLoaded", function(event) {
                setTimeout(() => {
                    renderRecaptcha('.recaptcha-container');                    
                }, 1000);
                
                const btnOpenLogin = document.getElementById('button-open-login');
                if (btnOpenLogin) {
                    btnOpenLogin.addEventListener('click', function () {
                        resetRecaptcha('.recaptcha-container');
                        openPopup('#popup-login');
                    });
                }

                function updateVisitorCount() {
                fetch('{{ route('api.visitor') }}')
                    .then(response => {
                    if (!response.ok) throw new Error('Gagal mengambil data');
                        return response.json();
                    })
                    .then(data => {
                        const formatCount = (n) => Number(n || 0).toLocaleString('id-ID');
                        const elToday = document.getElementById('visitor-today');
                        const elYesterday = document.getElementById('visitor-yesterday');
                        const elMonth = document.getElementById('visitor-month');
                        const elTotal = document.getElementById('visitor-total');
                        if (elToday) elToday.textContent = formatCount(data.today);
                        if (elYesterday) elYesterday.textContent = formatCount(data.yesterday);
                        if (elMonth) elMonth.textContent = formatCount(data.month);
                        if (elTotal) elTotal.textContent = formatCount(data.total);
                    })
                    .catch(() => {
                        console.log('Gagal mengambil data visitor');
                    });
                }

                // Jalankan langsung
                updateVisitorCount();

                const form = document.getElementById('frm-search-global');
                if (form) {
                    form.addEventListener('keypress', function(event) {
                        // Cek apakah tombol yang ditekan adalah Enter (key code 13)
                        if (event.key === 'Enter') {
                            event.preventDefault(); // Hindari submit default (jika ada input lain)
                            form.submit(); // Submit form secara otomatis
                        }
                    });
                }
            })
        </script>

        {{-- Widget Aksesibilitas Web (UserWay & EqualWeb Standard) --}}
        @include('dynamic.component.accessibility-widget')
    </body>
</html>
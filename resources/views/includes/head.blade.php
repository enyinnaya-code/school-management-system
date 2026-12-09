<!DOCTYPE html>
<html lang="en" class="route-{{ str_replace('.', '-', optional(request()->route())->getName() ?? 'none') }}{{ school_settings()?->logo ? ' has-logo' : '' }}">

<head>
  <meta charset="UTF-8">
  <meta content="width=device-width, initial-scale=1, maximum-scale=1, shrink-to-fit=no" name="viewport">
  <title>{{ school_name() ?? 'SMS' }}</title>

  <!-- General CSS Files -->
  <link rel="stylesheet" href="{{ asset('css/app.min.css') }}">

  <!-- Template CSS -->
  <link rel="stylesheet" href="{{ asset('css/style.css') }}?v=navy1">
  <link rel="stylesheet" href="{{ asset('css/components.css') }}?v=navy1">

  <!-- Custom style CSS -->
  <link rel="stylesheet" href="{{ asset('css/custom.css') }}">

  <!-- Dynamic Favicon -->
  <link rel="shortcut icon" type="image/x-icon"
    href="{{ school_logo() ?? asset('images/school_management_logo__1_-removebg-preview.png') }}" />

  <!-- Extra Styles -->
  <link rel="stylesheet" href="{{ asset('style.css') }}?v=navy1">

  <meta name="csrf-token" content="{{ csrf_token() }}">

  <script>
    // Many pages fetch lists in the background with addresses like "/get-classes/3". When the app lives in a
    // sub-folder (for example http://localhost/stmarksacademy/public) those need the folder in front of them.
    // On a normal domain the prefix is empty and this does nothing.
    (function () {
      var base = @json(rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/'));
      if (!base) { return; }
      var fix = function (u) {
        return (typeof u === 'string' && u.charAt(0) === '/' && u.charAt(1) !== '/' && u.indexOf(base + '/') !== 0 && u !== base) ? base + u : u;
      };
      var open = XMLHttpRequest.prototype.open;
      XMLHttpRequest.prototype.open = function (method, url) {
        var args = Array.prototype.slice.call(arguments);
        args[1] = fix(url);
        return open.apply(this, args);
      };
      if (window.fetch) {
        var nativeFetch = window.fetch;
        window.fetch = function (input, init) {
          return nativeFetch.call(this, (typeof input === 'string') ? fix(input) : input, init);
        };
      }
    })();
  </script>
  <!-- FullCalendar CSS -->
  <link rel="stylesheet" href="{{ asset('bundles/fullcalendar/fullcalendar.min.css') }}">

  <!-- Toastr CSS -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/css/toastr.min.css" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote.min.css" rel="stylesheet">

  <!-- jQuery (required for Summernote) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

  <!-- Summernote JS -->
  <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote.min.js"></script>

  <!-- Tom Select CSS -->
  <link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">

  <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/portal-theme.css') }}?v=39">
  <style>
    /* page loader: the uploaded school logo (see portal-theme.css) */
    :root{--school-logo:url('{{ school_settings()?->logo ? school_logo() : '' }}')}
  </style>

  <style>
    .list-unstyled {
      padding-left: 0;
      list-style: none;
      color: black;
      font-size: 1.2rem;
    }

    .dropdown-menu li.divider {
      border-top: 1px solid #9e9d9d;
      margin: 5px 0;
    }

    @media (max-width: 1024px) {
      .main-content {
        padding-left: 5px;
        padding-right: 5px;
        width: 100% !important;
      }
    }
  </style>
</head>
@if (config('ngon-ngu.bat'))
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="ngon-ngu" content="{{ json_encode(['danhSach' => route('ngon-ngu.danh-sach'), 'dich' => route('ngon-ngu.dich'), 'bang' => url('ngon-ngu/bang'), 'nguon' => app()->getLocale(), 'ngonNgu' => config('ngon-ngu.ngon_ngu')]) }}">
    @vite(['resources/css/ngon-ngu.css', 'resources/js/ngon-ngu.js'])
@endif

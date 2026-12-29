<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    // Khoa ky thong bao tien ve (the QUAY-16). De trong thi duong dan nhan bao bi tat.
    'tien_ve' => [
        'khoa' => env('TIEN_VE_KHOA'),
    ],

    // API SePay v2 de doc dinh ky giao dich tien vao. Token co toan quyen tren tai khoan SePay: chi dat o .env.
    'sepay' => [
        'token' => env('SEPAY_API_TOKEN'),
        'url' => env('SEPAY_API_URL', 'https://userapi.sepay.vn/v2'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // HD-01: duong truyen hoa don dien tu (UC-901, UC-902). driver=gia_lap cho den khi co hop
    // dong voi ben truyen (QD-14); gia_lap tu choi chay o production.
    'hoa_don_dien_tu' => [
        'driver' => env('HOA_DON_DIEN_TU_DRIVER', 'gia_lap'),
        'url' => env('HOA_DON_DIEN_TU_URL'),
        'khoa' => env('HOA_DON_DIEN_TU_KHOA'),
        // HD-03: dieu_chinh (mac dinh) hoac thay_the khi tra hang, huy don. Cho ke toan xac nhan.
        'cach_dieu_chinh' => env('HOA_DON_DIEN_TU_CACH_DIEU_CHINH', 'dieu_chinh'),
    ],

    // Nguoi truc nhan thu su co (VH-04); nhieu dia chi cach dau phay, de trong thi khong gui.
    'nguoi_truc' => [
        'email' => env('NGUOI_TRUC_EMAIL'),
        'kho_dem' => env('NGUOI_TRUC_KHO_DEM', 'file'),
    ],

];

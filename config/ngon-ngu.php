<?php

return [
    'bat' => (bool) env('NGON_NGU_BAT', false),
    'dia_chi' => env('NGON_NGU_DIA_CHI', 'http://127.0.0.1:5005'),
    'phien_ban' => 'libretranslate-1.11.0-1',
    'cho_ket_noi' => 2,
    'cho_dich' => 15,
    'so_doan' => 30,
    'ky_tu_doan' => 1000,
    'tong_ky_tu' => 4000,
    'so_byte' => 65536,
    'yeu_cau_phien' => 30,
    'yeu_cau_ip' => 120,
    'dong_thoi' => 2,
    'thoi_gian_dem' => 3600,
    // Bang dich chu giao dien soan san: <thu_muc_bang>/<ma>.json, khoa la chu tieng Viet da gop khoang trang.
    // dich_may = false: chi dung bang dich tay, khong bao gio goi may dich (LibreTranslate khong co tieng Lao).
    'thu_muc_bang' => lang_path('giao-dien'),
    'ngon_ngu' => [
        'vi' => ['ten' => 'Tiếng Việt', 'nhan' => 'VI', 'ma_dich' => 'vi'],
        'en' => ['ten' => 'English', 'nhan' => 'EN', 'ma_dich' => 'en'],
        'fr' => ['ten' => 'Français', 'nhan' => 'FR', 'ma_dich' => 'fr'],
        'id' => ['ten' => 'Bahasa Indonesia', 'nhan' => 'ID', 'ma_dich' => 'id'],
        'cs' => ['ten' => 'Čeština', 'nhan' => 'CS', 'ma_dich' => 'cs'],
        'de' => ['ten' => 'Deutsch', 'nhan' => 'DE', 'ma_dich' => 'de'],
        'es' => ['ten' => 'Español', 'nhan' => 'ES', 'ma_dich' => 'es'],
        'it' => ['ten' => 'Italiano', 'nhan' => 'IT', 'ma_dich' => 'it'],
        'nl' => ['ten' => 'Nederlands', 'nhan' => 'NL', 'ma_dich' => 'nl'],
        'pt' => ['ten' => 'Português', 'nhan' => 'PT', 'ma_dich' => 'pt'],
        'th' => ['ten' => 'ไทย', 'nhan' => 'TH', 'ma_dich' => 'th'],
        'lo' => ['ten' => 'ພາສາລາວ', 'nhan' => 'LO', 'ma_dich' => 'lo', 'dich_may' => false],
        'ja' => ['ten' => '日本語', 'nhan' => 'JA', 'ma_dich' => 'ja'],
        'ko' => ['ten' => '한국어', 'nhan' => 'KO', 'ma_dich' => 'ko'],
        'zh' => ['ten' => '简体中文', 'nhan' => 'ZH', 'ma_dich' => 'zh'],
        'zh-Hant' => ['ten' => '繁體中文', 'nhan' => 'ZH-TW', 'ma_dich' => 'zt'],
    ],
];

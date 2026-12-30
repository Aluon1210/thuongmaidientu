<?php

// Thong so rieng cua tung nuoc, khoa la ma nuoc luu o org_units.ma_quoc_gia (OpenSpec da-quoc-gia).
// Them nuoc moi = them mot muc o day, vi mau so va mo-dun deu kem ma xu ly rieng.
return [
    'VN' => [
        'ten' => 'Việt Nam',
        'tien_te' => 'VND',
        'ky_hieu' => '₫',
        'dau_so' => '84',
        'mau_so' => '/^0\d{9}$/',
        'mo_dun' => ['hoa_don_dien_tu', 'sepay', 'diem_thanh_vien'],
        'ngon_ngu' => 'vi',
    ],
    'LA' => [
        'ten' => 'Lào',
        'tien_te' => 'LAK',
        'ky_hieu' => '₭',
        'dau_so' => '856',
        'mau_so' => '/^020\d{8}$/',
        'mo_dun' => [],
        'ngon_ngu' => 'lo',
    ],
];

<?php

// Thong so rieng cua tung nuoc, khoa la ma nuoc luu o org_units.ma_quoc_gia (OpenSpec da-quoc-gia).
// Them nuoc moi = them mot muc o day, vi mau so va mo-dun deu kem ma xu ly rieng.
return [
    'VN' => [
        'ten' => 'Việt Nam',
        'tien_te' => 'VND',
        'ky_hieu' => '₫',
        'ten_tien' => 'đồng',
        'dau_so' => '84',
        'mau_so' => '/^0\d{9}$/',
        'nhom_so' => [3, 3, 3],
        'bao_loi_so' => 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.',
        'mo_dun' => ['hoa_don_dien_tu', 'sepay', 'diem_thanh_vien', 'qua_nam_moi'],
        'ngon_ngu' => 'vi',
        // Danh sach noi giao cua trang ban hang (TinhPhuong); mac_dinh la phuong xep hang khi khach chua chon.
        'noi_giao' => ['tep' => resource_path('du-lieu/tinh-phuong.php'), 'cap_1' => 'Tỉnh, thành phố', 'cap_2' => 'Phường, xã', 'goi_tat' => 'tỉnh và phường', 'mac_dinh' => 166],
    ],
    'LA' => [
        'ten' => 'Lào',
        'tien_te' => 'LAK',
        'ky_hieu' => '₭',
        'ten_tien' => 'kíp',
        'dau_so' => '856',
        'mau_so' => '/^020\d{8}$/',
        'nhom_so' => [2, 4, 4],
        'bao_loi_so' => 'Số điện thoại Lào phải có dạng 020 xxxx xxxx.',
        'mo_dun' => [],
        'ngon_ngu' => 'lo',
        // Tep rong cho toi khi chu dua danh sach tinh, huyen (tasks.md 6.4); rong thi trang ban hang chua mo cho Lao.
        'noi_giao' => ['tep' => resource_path('du-lieu/tinh-huyen-lao.php'), 'cap_1' => 'Tỉnh', 'cap_2' => 'Huyện', 'goi_tat' => 'tỉnh và huyện', 'mac_dinh' => null],
    ],
];

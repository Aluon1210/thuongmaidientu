<?php

use App\Modules\BanTaiQuay\Http\Controllers\HoaDonController;
use App\Modules\DonTrucTuyen\Http\Controllers\ChonNuocController;
use App\Modules\KhachHang\Http\Controllers\NgungNhanThuController;
use App\Modules\Nen\Http\Controllers\NgonNguController;
use App\Modules\Nen\Http\Controllers\SwitchActiveOrgUnitController;
use App\Modules\Nen\Http\Middleware\KiemTraYeuCauDich;
use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\NoiDung\Http\Controllers\MayTimKiemController;
use App\Modules\NoiDung\Http\Controllers\TinTucController;
use App\Modules\ThanhToan\Http\Controllers\BaoTienVeController;
use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::trang-chu')->name('home');

Route::middleware([KiemTraYeuCauDich::class, 'throttle:dich-ngon-ngu'])->group(function () {
    Route::get('ngon-ngu', [NgonNguController::class, 'danhSach'])->name('ngon-ngu.danh-sach');
    Route::post('ngon-ngu/dich', [NgonNguController::class, 'dich'])->name('ngon-ngu.dich');
});
// Ngoai nhom tren vi KiemTraYeuCauDich dat no-store; bang dich la noi dung chung, duoc luu dem.
Route::get('ngon-ngu/bang/{ma}', [NgonNguController::class, 'bang'])->middleware('throttle:dich-ngon-ngu')
    ->where('ma', '[a-zA-Z-]{2,10}')->name('ngon-ngu.bang');

// Trang cua hang cong khai: danh muc, bo loc, sap xep. Du lieu doc qua App\Modules\DonTrucTuyen\Support\DanhMucWeb.
Route::livewire('cua-hang', 'pages::cua-hang')->name('cua-hang');
Route::livewire('san-pham/{duongDan}', 'pages::san-pham')->name('san-pham');

// Bo chon nuoc mua hang o dau trang: ghi cookie quoc_gia (OpenSpec da-quoc-gia).
Route::post('quoc-gia', ChonNuocController::class)->middleware('throttle:60,1')->name('quoc-gia.chon');

// Gio hang mo cho moi nguoi; dat hang moi can dang nhap va xac nhan email (kiem tra trong trang).
Route::livewire('gio-hang', 'pages::gio-hang')->name('gio-hang');

// Recap 2026 (OpenSpec tong-ket-nam-2026): mo cho moi nguoi trong mua, ngoai mua thi 404; so lieu chi hien khi da dang nhap.
Route::livewire('tong-ket-nam', 'pages::tong-ket-nam')->name('tong-ket-nam');

// Bao tien ve tu ngan hang (the QUAY-16): khong co phien, xac thuc bang chu ky; chua dat khoa thi tat.
Route::post('tien-ve/thong-bao', BaoTienVeController::class)->middleware('throttle:60,1')->name('tien-ve.thong-bao');

// May tim kiem (the ND-05).
Route::get('sitemap.xml', [MayTimKiemController::class, 'soDo'])->name('so-do-trang');
Route::get('robots.txt', [MayTimKiemController::class, 'robots'])->name('robots');

// Lien ket cuoi thu tri an (GuiThuTriAn), co chu ky nen khong can dang nhap.
Route::middleware('signed')->controller(NgungNhanThuController::class)->group(function () {
    Route::get('ngung-nhan-thu/{khach}', 'hoi')->whereNumber('khach')->name('thu.ngung-nhan');
    Route::post('ngung-nhan-thu/{khach}', 'ngung')->whereNumber('khach');
});

// Tin tuc (the ND-03): trang chi doc, du lieu qua App\Modules\NoiDung\Support\TinTuc.
Route::get('admin/bai-viet/{baiViet}/xem-truoc', [TinTucController::class, 'xemTruoc'])
    ->whereNumber('baiViet')->middleware(['auth', SetActiveOrgUnit::class])->name('bai-viet.xem-truoc');

Route::controller(TinTucController::class)->prefix('tin-tuc')->group(function () {
    Route::get('/', 'danhSach')->name('tin-tuc');
    Route::get('chuyen-muc/{duongDan}', 'chuyenMuc')->name('tin-tuc.chuyen-muc');
    Route::get('{duongDan}', 'bai')->name('tin-tuc.bai');
});

// Trang tinh (the ND-04): gioi thieu, lien he, chinh sach.
Route::get('trang/{duongDan}', [TinTucController::class, 'trang'])->name('trang');

// SetActiveOrgUnit: khoi "Cong viec cua toi" cua nhan vien xet quyen theo cua hang dang lam.
Route::middleware(['auth', SetActiveOrgUnit::class])->prefix('tai-khoan')->group(function () {
    Route::livewire('/', 'pages::tai-khoan')->name('tai-khoan');
    Route::livewire('thanh-vien', 'pages::thanh-vien')->name('thanh-vien');
    Route::livewire('cham-cong', 'pages::cham-cong')->name('cham-cong');
    Route::livewire('don-hang', 'pages::don-hang')->name('don-hang');
    Route::livewire('don-hang/{don}', 'pages::chi-tiet-don')->whereNumber('don')->name('don-hang.xem');
});

// Duong dan dang nhap quan tri cu: chua dang nhap thi /admin tu dua ve trang dang nhap chung.
Route::redirect('admin/login', '/admin');

// Bo chon "Dang lam o" tren thanh tren cung cua /admin.
Route::post('admin/active-unit/{orgUnit}', SwitchActiveOrgUnitController::class)
    ->whereNumber('orgUnit')
    ->middleware('auth')
    ->name('active-unit.switch');

// Hoa don giay cua don tai quay (the QUAY-05); quyen va pham vi cua hang kiem theo tung don trong HoaDon.
Route::get('admin/hoa-don/{ma}', HoaDonController::class)
    ->where('ma', 'DH\d{6,18}')->middleware(['auth', SetActiveOrgUnit::class])->name('hoa-don.in');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

<?php

// Mot "nguoi bam nut" chay o tien trinh rieng cho GhiKhoCungLucTest: xac-nhan <don> <nguoi> | khach-huy <don> <khach> | nhap-ton <don vi> <nguoi> <bien the> | duyet <phieu nhap> <nguoi> <bien the> | hoan-thanh <phieu nhap> <chu> | duyet-nhap, tu-choi-nhap <phieu nhap> <chu> | chi <nha cung cap> <nguoi> <so tien> | duyet-kiem-ke <phieu> <chu> | kiem-ke <don vi> <chu> | cong-dem <phieu> <chu> <bien the> | duyet-chuyen, nhan-chuyen <phieu> <chu> | dat-muc <don vi> <chu> <bien the> | mo-ca <don vi> <nguoi> | chuyen <don> <nguoi> <don vi moi> | tu-choi <don> <chu> <don vi da thay> | gui-danh-gia <san pham> <khach> | tra-loi <danh gia> <chu> | doi-diem <khach> <thu ngan> <so diem> <don, 0 la lap don moi> | vao-lam <don vi> <nguoi> | tra-quay <don> <thu ngan> <don vi> <dong> <so> | dong-ca <ca> <thu ngan> <so dem> | xac-nhan-ca <ca> <quan ly> | giao-xong <don> <nguoi giao> | nhan-thu-ho <khoan> <thu ngan> <don vi> | tien-ve <ma giao dich> <nguoi> | duyet-hoan-mat <khoan> <chu> | chi-hoan-mat <khoan> <thu ngan> <don vi> | chan-ip <ip> <chu> | dat-hang <don vi> <khach> <bien the> <gia> | nhan-bao-hanh <don> <nguoi> <don vi> <dong>.

use App\Actions\ChiNhaCungCap;
use App\Actions\ChonSanPham;
use App\Actions\ChuyenKho;
use App\Actions\GhiKho;
use App\Actions\KiemKe;
use App\Actions\NhapHang;
use App\Actions\NhapTonDauKy;
use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HoanTienMat;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\Nen\Actions\ChamCong;
use App\Modules\Nen\Actions\ChanIp;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\GuiDanhGia;
use App\Modules\NoiDung\Actions\KiemDuyetNoiDung;
use App\Modules\NoiDung\Models\DanhGia;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! str_ends_with((string) DB::connection()->getDatabaseName(), '_kiem_thu')) {
    exit('loi: khong phai co so du lieu kiem thu');
}

[, $viec, $doiTuong, $nguoiId] = $argv;
$nguoi = User::query()->findOrFail($nguoiId);
echo "san-sang\n";

try {
    if ($viec === 'xac-nhan') {
        $don = DonHang::query()->findOrFail($doiTuong);
        app(XuLyDonHang::class)->xacNhan($don, $nguoi->workAt($don->donVi), $nguoi->id);
    } elseif ($viec === 'chuyen') {
        // Nguoi chuyen la chu, lam viec o don vi goc.
        app(XuLyDonHang::class)->chuyen(DonHang::query()->findOrFail($doiTuong), $nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), (int) $argv[4]);
    } elseif ($viec === 'tu-choi') {
        $don = DonHang::query()->findOrFail($doiTuong)->forceFill(['don_vi_id' => (int) $argv[4]]);
        app(XuLyDonHang::class)->tuChoiNhan($don, $nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), 'Bận');
    } elseif ($viec === 'gui-danh-gia') {
        app(GuiDanhGia::class)->handle($nguoi, (int) $doiTuong, ['so_sao' => 5], '127.0.0.1');
    } elseif ($viec === 'tra-loi') {
        app(KiemDuyetNoiDung::class)->traLoi($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), DanhGia::query()->findOrFail($doiTuong), 'Cảm ơn bạn.');
    } elseif ($viec === 'khach-huy') {
        app(XuLyDonHang::class)->khachHuy(DonHang::query()->findOrFail($doiTuong), $nguoi);
    } elseif ($viec === 'hoan-thanh') {
        app(NhapHang::class)->hoanThanh($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), (int) $doiTuong);
    } elseif ($viec === 'chi') {
        app(ChiNhaCungCap::class)->ghi($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), ['nha_cung_cap_id' => $doiTuong, 'so_tien' => $argv[4], 'hinh_thuc' => 'chuyen_khoan', 'ngay_chi' => '2026-01-01']);
    } elseif ($viec === 'duyet-nhap') {
        app(NhapHang::class)->duyet($nguoi, (int) $doiTuong);
    } elseif ($viec === 'tu-choi-nhap') {
        app(NhapHang::class)->tuChoi($nguoi, (int) $doiTuong, 'Sai giá');
    } elseif ($viec === 'duyet-kiem-ke') {
        app(KiemKe::class)->duyet($nguoi, (int) $doiTuong);
    } elseif ($viec === 'duyet-chuyen') {
        app(ChuyenKho::class)->duyet($nguoi, (int) $doiTuong);
    } elseif ($viec === 'nhan-chuyen') {
        app(ChuyenKho::class)->nhan($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), (int) $doiTuong);
    } elseif ($viec === 'ban-quay') {
        app(BanTaiQuay::class)->hoanThanh($nguoi->workAt(OrgUnit::query()->findOrFail($doiTuong)), ['gio' => [(int) $argv[4] => 1], 'tong_da_xem' => (int) $argv[5], 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $argv[5]]], 'nguoi_ban_id' => (int) $argv[6], 'so_dien_thoai' => '0912345678', 'ten_khach' => 'Khách', 'seri' => [(int) $argv[4] => ['SN']], 'so_diem' => $argv[7] ?? '']);
    } elseif ($viec === 'dat-hang') {
        $cua = OrgUnit::query()->findOrFail($doiTuong);
        app(DatHang::class)->handle($nguoi, [(int) $argv[4] => 1], (float) $cua->latitude, (float) $cua->longitude, ['ten' => 'Khách', 'so_dien_thoai' => '09'.str_pad((string) $nguoi->id, 8, '0', STR_PAD_LEFT), 'dia_chi' => '1 Phố Huế'], (int) $argv[5]);
    } elseif ($viec === 'doi-diem') {
        DB::transaction(function () use ($argv, $doiTuong, $nguoi): void {
            // Nhu giao dich ban: da doc so diem bang cau doc thuong truoc khi khoa.
            DB::table('lich_su_diem')->where('khach_hang_id', $doiTuong)->sum('so_diem');
            $don = (int) $argv[5] ?: DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => OrgUnit::query()->where('code', 'A02')->value('id'), 'khach_hang_id' => $doiTuong, 'nguoi_tao_id' => $nguoi->id, 'tien_hang' => 100_000, 'tong_tien' => 100_000]);
            app(DoiDiem::class)->tru((int) $doiTuong, (int) $argv[4], $don);
        }, 5);
    } elseif ($viec === 'vao-lam') {
        DB::transaction(function () use ($doiTuong, $nguoi): void {
            // Da doc bang cau doc thuong truoc khi khoa: ban cu cua du lieu khong duoc lam sai ket qua.
            DB::table('cham_cong')->count();
            app(ChamCong::class)->vao($nguoi->workAt(OrgUnit::query()->findOrFail($doiTuong)), '127.0.0.1');
        }, 5);
    } elseif ($viec === 'huy-quay') {
        app(HuyDonTaiQuay::class)->huy($nguoi->workAt(OrgUnit::query()->findOrFail((int) $argv[4])), $doiTuong, 'Bấm nhầm');
    } elseif ($viec === 'tra-quay') {
        app(TraHang::class)->tra($nguoi->workAt(OrgUnit::query()->findOrFail((int) $argv[4])), (int) $doiTuong, [(int) $argv[5] => (int) $argv[6]], 'Khách đổi ý');
    } elseif ($viec === 'nhan-bao-hanh') {
        app(XuLyBaoHanh::class)->tiepNhan($nguoi->workAt(OrgUnit::query()->findOrFail((int) $argv[4])), ['tu_khoa' => DonHang::query()->findOrFail($doiTuong)->ma(), 'chi_tiet_don_hang_id' => (int) $argv[5], 'don_vi_id' => (int) $argv[4],
            'ten_nguoi_giao' => 'Khách', 'so_dien_thoai_lien_he' => '0912345678', 'mo_ta_loi' => 'Lỗi', 'tinh_trang_tiep_nhan' => 'Tốt']);
    } elseif ($viec === 'giao-xong') {
        $don = DonHang::query()->findOrFail($doiTuong);
        app(XuLyDonHang::class)->hoanThanh($don, $nguoi->workAt($don->donVi));
    } elseif ($viec === 'nhan-thu-ho') {
        app(CaLamViec::class)->nhanThuHo($nguoi->workAt(OrgUnit::query()->findOrFail((int) $argv[4])), (int) $doiTuong);
    } elseif ($viec === 'duyet-hoan-mat') {
        app(HoanTienMat::class)->duyet($nguoi, (int) $doiTuong);
    } elseif ($viec === 'chi-hoan-mat') {
        app(HoanTienMat::class)->chi($nguoi->workAt(OrgUnit::query()->findOrFail((int) $argv[4])), (int) $doiTuong);
    } elseif ($viec === 'dong-ca') {
        app(CaLamViec::class)->dong($nguoi, (int) $doiTuong, $argv[4]);
    } elseif ($viec === 'xac-nhan-ca') {
        app(CaLamViec::class)->xacNhan($nguoi, (int) $doiTuong);
    } elseif ($viec === 'chan-ip') {
        app(ChanIp::class)->chan($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), $doiTuong, 'cùng lúc', 60, '10.0.0.1');
    } elseif ($viec === 'tien-ve') {
        DB::transaction(function () use ($doiTuong, $nguoi): void {
            // Cho tien trinh cha tha khoa roi ca hai cung ghi mot ma.
            DB::table('users')->where('id', $nguoi->id)->sharedLock()->get();
            app(DoiChieuTienVe::class)->nhan(1000, 'x', $doiTuong, $nguoi);
        });
    } elseif ($viec === 'mo-ca') {
        app(CaLamViec::class)->mo($nguoi->workAt(OrgUnit::query()->findOrFail($doiTuong)), 100);
    } elseif ($viec === 'dat-muc') {
        app(ChonSanPham::class)->datMucToiThieu($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), (int) $doiTuong, [(int) $argv[4] => 3]);
    } elseif ($viec === 'cong-dem') {
        app(KiemKe::class)->congSoDem($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), (int) $doiTuong, (int) $argv[4]);
    } elseif ($viec === 'kiem-ke') {
        app(KiemKe::class)->batDau($nguoi->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail()), (int) $doiTuong);
    } elseif ($viec === 'duyet') {
        app(QuyTacDuyet::class)->duyetPhieu('phieu_nhap_hang', (int) $doiTuong, $nguoi, 'hoan_thanh', fn (stdClass $phieu) => app(GhiKho::class)
            ->ghi($phieu->don_vi_id, [(int) $argv[4] => ['so_luong' => 4, 'gia_von' => 100]], 'phieu_nhap_hang', $phieu->id, $nguoi));
    } else {
        app(NhapTonDauKy::class)->handle(OrgUnit::query()->findOrFail($doiTuong), [(int) $argv[4] => ['so_luong' => 4, 'gia_von' => 100]], $nguoi);
    }
    echo 'xong';
} catch (ValidationException $loi) {
    echo 'tu-choi: '.$loi->getMessage();
} catch (Throwable $loi) {
    echo 'loi: '.$loi->getMessage();
}

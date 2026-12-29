<?php

use App\Modules\BaoCao\Actions\TinhHoaHong;
use App\Modules\DonTrucTuyen\Actions\ChotDonChoTraTien;
use App\Modules\DonTrucTuyen\Actions\NhacDonCho;
use App\Modules\HoaDonVanHanh\Actions\LapHoaDon;
use App\Modules\HoaDonVanHanh\Support\KiemNhipHangDoi;
use App\Modules\KhachHang\Actions\GuiThuTriAn;
use App\Modules\KhachHang\Actions\TichDiem;
use App\Modules\Nen\Models\LenhChanIp;
use App\Modules\Nen\Models\LuotTruyCap;
use App\Modules\NoiDung\Actions\TaoTrangChinhSach;
use App\Modules\ThanhToan\Actions\DocGiaoDichSePay;
use App\Support\KiemTraTruocKhiChay;
use App\Support\NhacKiemKe;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('kiem-ke:nhac', function () {
    $this->info(NhacKiemKe::gui().' cua hang duoc nhac.');
})->purpose('Nhac cua hang chua kiem ke nua thang nay');

Artisan::command('diem:cong-bu', function (TichDiem $tichDiem) {
    $this->info($tichDiem->congBu().' don duoc cong diem.');
})->purpose('Cong diem cho don da hoan thanh truoc khi co tich diem; chay lai khong cong them');

Artisan::command('hoa-hong:tinh-bu', function (TinhHoaHong $hoaHong) {
    $this->info($hoaHong->tinhBu().' don duoc ghi hoa hong.');
})->purpose('Tinh hoa hong cho don cu; chay lai khong cong them');

Artisan::command('don-hang:nhac-cho', function (NhacDonCho $nhac) {
    $this->info($nhac->gui().' don duoc nhac.');
})->purpose('Nhac cua hang xac nhan don truc tuyen cho qua lau');

Artisan::command('thu:sinh-nhat', function (GuiThuTriAn $thu) {
    $this->info($thu->sinhNhat().' thu sinh nhat da gui.');
})->purpose('Gui thu chuc mung sinh nhat khach; chay lai trong ngay khong gui trung');

Artisan::command('he-thong:kiem-tra-truoc-khi-chay', function (): int {
    $loi = KiemTraTruocKhiChay::loi();
    foreach ($loi as $dong) {
        $this->error($dong);
    }
    if ($loi === []) {
        $this->info('Đạt: sẵn sàng chạy thật.');
    }

    return $loi === [] ? 0 : 1;
})->purpose('Kiem tra cau hinh may chu truoc khi chay that; chi doc');

Schedule::command('don-hang:nhac-cho')->everyFiveMinutes();

// Chi chay tay (the ND-04), khong co trong lich hay DatabaseSeeder.
Artisan::command('noi-dung:tao-trang-chinh-sach', function (TaoTrangChinhSach $tao): int {
    $so = $tao->handle();
    if ($so === null) {
        $this->error('Chưa có tài khoản chủ doanh nghiệp để đứng tên bài.');

        return 1;
    }
    $this->info($so.' bản nháp vừa tạo. Vào /admin để đọc, điền chỗ trống và đăng.');

    return 0;
})->purpose('Tao sau trang chinh sach o dang ban nhap; bai da co thi bo qua');

Artisan::command('hoa-don:gui-sot', function (LapHoaDon $lap) {
    $this->info($lap->guiSot().' hoa don gui duoc.');
})->purpose('Gui not hoa don dien tu con sot; chay lai khong ra hoa don moi');
// Cuoi ngay (HD-02).
Schedule::command('hoa-don:gui-sot')->dailyAt('23:00')->timezone(NhacKiemKe::GIO);

Artisan::command('don-hang:het-han-qr', function (ChotDonChoTraTien $chot) {
    $this->info($chot->quetQuaHan().' don qua han tra tien.');
})->purpose('Dong don tra bang QR da qua 15 phut');
Schedule::command('don-hang:het-han-qr')->everyMinute();

Artisan::command('tien-ve:doc-sepay', function (DocGiaoDichSePay $doc): int {
    $so = $doc->handle();
    $this->info($so === null ? 'Chua dat SEPAY_API_TOKEN, bo qua.' : $so.' khoan tien ve moi.');

    return 0;
})->purpose('Doc giao dich tien vao tu API SePay, bu cho webhook bi sot; chay lai khong ghi trung');
Schedule::command('tien-ve:doc-sepay')->everyMinute()->withoutOverlapping(5);

// Moi gio tu 8 den 20 gio: lan dau gui, cac lan sau bu khach vua them ngay sinh hoac thu loi hang doi.
Schedule::command('thu:sinh-nhat')->hourly()->between('8:00', '20:00')->timezone(NhacKiemKe::GIO);

// Ngay cuoi cua hai ky kiem ke (KHO-12).
Schedule::command('kiem-ke:nhac')->monthlyOn(15, '08:00')->timezone(NhacKiemKe::GIO);
Schedule::command('kiem-ke:nhac')->lastDayOfMonth('08:00')->timezone(NhacKiemKe::GIO);

// Giam sat truy cap (VH-11): luot truy cap giu 7 ngay, lich su chan 90 ngay; model:prune xoa theo lo.
Schedule::command('model:prune', ['--model' => [LuotTruyCap::class, LenhChanIp::class]])->hourly();

// Bao nguoi truc khi hang doi dung; gui tong ket loi lap (VH-04).
Schedule::call(KiemNhipHangDoi::chay(...))->name('kiem-nhip-hang-doi')->everyFiveMinutes();

// Xoa nhat ky hoat dong qua activitylog.clean_after_days (VH-13). Thieu --force thi may chu that tu huy lenh.
Schedule::command('activitylog:clean --force')->dailyAt('02:00')->timezone(NhacKiemKe::GIO);

// Sao luu tu dong moi dem theo gio Viet Nam (chi chay tren server co bat scheduler); app.timezone la UTC.
Schedule::command('backup:clean')->dailyAt('01:00')->timezone(NhacKiemKe::GIO);
Schedule::command('backup:run')->dailyAt('01:30')->timezone(NhacKiemKe::GIO);
Schedule::command('backup:monitor')->dailyAt('03:00')->timezone(NhacKiemKe::GIO);

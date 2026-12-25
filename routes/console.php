<?php

use App\Modules\DonTrucTuyen\Actions\NhacDonCho;
use App\Modules\KhachHang\Actions\TichDiem;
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

Artisan::command('don-hang:nhac-cho', function (NhacDonCho $nhac) {
    $this->info($nhac->gui().' don duoc nhac.');
})->purpose('Nhac cua hang xac nhan don truc tuyen cho qua lau');

Schedule::command('don-hang:nhac-cho')->everyFiveMinutes();

// Ngay cuoi cua hai ky kiem ke (KHO-12).
Schedule::command('kiem-ke:nhac')->monthlyOn(15, '08:00')->timezone(NhacKiemKe::GIO);
Schedule::command('kiem-ke:nhac')->lastDayOfMonth('08:00')->timezone(NhacKiemKe::GIO);

// Sao luu tu dong moi dem (chi chay tren server co bat scheduler).
Schedule::command('backup:clean')->dailyAt('01:00');
Schedule::command('backup:run')->dailyAt('01:30');
Schedule::command('backup:monitor')->dailyAt('03:00');

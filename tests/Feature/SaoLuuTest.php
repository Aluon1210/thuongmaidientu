<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Backup\Config\Config;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Spatie\Backup\Tasks\Backup\FileSelection;
use Tests\TestCase;

/** Sao luu ra ngoai (the VH-02). */
class SaoLuuTest extends TestCase
{
    use RefreshDatabase;

    public function test_lich_sao_luu_chay_ban_dem_theo_gio_viet_nam(): void
    {
        $lich = collect(app(Schedule::class)->events())
            ->filter(fn ($e): bool => str_contains((string) $e->command, 'backup:'))
            ->mapWithKeys(fn ($e): array => [strstr((string) $e->command, 'backup:') => [$e->expression, $e->timezone]])
            ->all();

        // app.timezone la UTC: thieu timezone thi 01:30 thanh 08:30 gio Viet Nam, giua gio ban.
        $this->assertSame([
            'backup:clean' => ['0 1 * * *', 'Asia/Ho_Chi_Minh'],
            'backup:run' => ['30 1 * * *', 'Asia/Ho_Chi_Minh'],
            'backup:monitor' => ['0 3 * * *', 'Asia/Ho_Chi_Minh'],
        ], $lich);
    }

    public function test_ban_sao_luu_co_anh_tai_len_va_khong_co_env(): void
    {
        $anh = storage_path('app/public/kiem-thu-sao-luu.png');
        File::put($anh, 'anh');

        try {
            $tep = collect(FileSelection::create(config('backup.backup.source.files.include'))
                ->excludeFilesFrom(config('backup.backup.source.files.exclude'))
                ->selectedFiles())->map(fn (string $t): string => str_replace('\\', '/', $t));
        } finally {
            File::delete($anh);
        }

        $this->assertTrue($tep->contains(str_replace('\\', '/', $anh)));
        $this->assertFalse($tep->contains(fn (string $t): bool => str_ends_with($t, '/.env')));
        $this->assertContains(base_path('.env'), config('backup.backup.source.files.exclude'));
        $this->assertSame([config('database.default')], config('backup.backup.source.databases'));
    }

    public function test_co_bucket_thi_luu_va_theo_doi_o_ca_hai_noi(): void
    {
        $khong = $this->cauHinh('backup.php', ['SAO_LUU_BUCKET' => '']);
        $co = $this->cauHinh('backup.php', ['SAO_LUU_BUCKET' => 'thung']);

        $this->assertSame(['local'], $khong['backup']['destination']['disks']);
        $this->assertSame(['local', 'sao_luu'], $co['backup']['destination']['disks']);
        $this->assertSame(['local', 'sao_luu'], $co['monitor_backups'][0]['disks']);
        $this->assertSame('s3', config('filesystems.disks.sao_luu.driver'));
        // Dung duoc trinh dieu khien S3 (can league/flysystem-aws-s3-v3), khong goi mang.
        config(['filesystems.disks.sao_luu.bucket' => 'thung']);
        $this->assertSame('tep.zip', Storage::disk('sao_luu')->path('tep.zip'));
    }

    public function test_monitor_dat_khi_ban_moi_va_bao_hong_khi_noi_ngoai_qua_han(): void
    {
        Storage::fake('local');
        Storage::fake('sao_luu');
        config(['backup.monitor_backups.0.disks' => ['local', 'sao_luu']]);
        $this->app->forgetInstance(Config::class);
        Event::fake([UnhealthyBackupWasFound::class]);
        $ten = fn (int $gio): string => config('backup.backup.name').'/'.now()->subHours($gio)->format('Y-m-d-H-i-s').'.zip';

        Storage::disk('local')->put($ten(2), 'x');
        Storage::disk('sao_luu')->put($ten(2), 'x');
        $this->artisan('backup:monitor')->assertSuccessful();
        Event::assertNotDispatched(UnhealthyBackupWasFound::class);

        Storage::disk('sao_luu')->delete(Storage::disk('sao_luu')->allFiles());
        Storage::disk('sao_luu')->put($ten(49), 'x');
        $this->artisan('backup:monitor')->assertFailed();
        Event::assertDispatched(UnhealthyBackupWasFound::class, fn (UnhealthyBackupWasFound $s): bool => $s->diskName === 'sao_luu');
    }

    public function test_cccd_chi_doc_duoc_bang_dung_app_key(): void
    {
        $nguoi = User::factory()->create(['so_cccd' => '048099001234']);
        $luu = DB::table('users')->where('id', $nguoi->id)->value('so_cccd');

        $this->assertStringNotContainsString('048099001234', $luu);
        $this->assertSame('048099001234', Crypt::decryptString($luu));
        $this->expectException(DecryptException::class);
        (new Encrypter(random_bytes(32), 'AES-256-CBC'))->decryptString($luu);
    }

    /**
     * Doc lai tep cau hinh voi bien moi truong gia dinh.
     *
     * @param  array<string, string>  $bien
     * @return array<string, mixed>
     */
    private function cauHinh(string $tep, array $bien): array
    {
        $kho = Env::getRepository();
        $cu = [];
        foreach ($bien as $ten => $giaTri) {
            $cu[$ten] = $kho->get($ten);
            $kho->set($ten, $giaTri);
        }

        try {
            return require config_path($tep);
        } finally {
            foreach ($cu as $ten => $giaTri) {
                $giaTri === null ? $kho->clear($ten) : $kho->set($ten, $giaTri);
            }
        }
    }
}

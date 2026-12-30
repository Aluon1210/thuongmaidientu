<?php

namespace App\Modules\Nen\Actions;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use Illuminate\Support\Facades\DB;
use LogicException;
use RuntimeException;

/**
 * Nap cay to chuc tu tep CSV (VH-03). Vi tri trong cay do OrgUnit tu kiem tra.
 */
class NapCayDonVi
{
    private const COT = ['ma', 'ten', 'loai', 'thuoc', 'tinh', 'dien_thoai', 'dia_chi', 'toa_do'];

    private const LOAI = [
        'doanh_nghiep' => OrgUnitType::Company,
        'quoc_gia' => OrgUnitType::Country,
        'chuoi' => OrgUnitType::Chain,
        'vung' => OrgUnitType::Region,
        'tinh' => OrgUnitType::Province,
        'cua_hang' => OrgUnitType::Store,
        'kho' => OrgUnitType::Warehouse,
    ];

    /**
     * Cay da co don vi duoi goc thi khong dong vao, de khong song lai don vi chu da xoa.
     *
     * @return int so don vi da ghi (ke ca goc), 0 neu cay da co du lieu
     *
     * @throws RuntimeException tep sai; khong don vi nao duoc ghi
     */
    public function __invoke(string $tep): int
    {
        return DB::transaction(function () use ($tep): int {
            $goc = OrgUnit::query()->whereNull('parent_id')->lockForUpdate()->firstOrFail();

            // Migration tao san doanh nghiep va nuoc Viet Nam, nen chi tinh don vi ngoai hai loai do.
            if (OrgUnit::query()->whereNotIn('type', [OrgUnitType::Company, OrgUnitType::Country])->exists()) {
                return 0;
            }

            $donVi = [];

            foreach ($this->docTep($tep) as $dong => $o) {
                try {
                    $donVi[$o['ma']] = $this->ghi($o, $goc, $donVi);
                } catch (LogicException|RuntimeException $loi) {
                    throw new RuntimeException("Dòng {$dong}: {$loi->getMessage()}", previous: $loi);
                }
            }

            return count($donVi);
        });
    }

    /**
     * @return array<int, array<string, string>> so dong trong tep => cac o
     */
    private function docTep(string $tep): array
    {
        $f = is_file($tep) ? fopen($tep, 'r') : false;

        if ($f === false) {
            throw new RuntimeException("Không đọc được tệp {$tep}.");
        }

        $cacDong = [];

        for ($dong = 1; ($o = fgetcsv($f, escape: '')) !== false; $dong++) {
            $o = array_map(fn (?string $chu): string => trim((string) $chu), $o);

            if ($dong === 1) {
                // Excel them BOM khi luu "CSV UTF-8".
                $o[0] = str_replace("\u{FEFF}", '', $o[0]);

                if ($o !== self::COT) {
                    throw new RuntimeException('Dòng 1: tiêu đề cột phải là '.implode(',', self::COT).'.');
                }

                continue;
            }

            if (implode('', $o) === '') {
                continue;
            }

            if (! mb_check_encoding(implode('', $o), 'UTF-8')) {
                throw new RuntimeException("Dòng {$dong}: chữ không phải UTF-8, hãy lưu tệp dạng \"CSV UTF-8\".");
            }

            if (count($o) !== count(self::COT)) {
                throw new RuntimeException("Dòng {$dong}: cần ".count(self::COT).' ô, đang có '.count($o).'.');
            }

            $cacDong[$dong] = array_combine(self::COT, $o);
        }

        fclose($f);

        if ($cacDong === []) {
            throw new RuntimeException('Tệp không có dòng dữ liệu nào.');
        }

        return $cacDong;
    }

    /**
     * @param  array<string, string>  $o
     * @param  array<string, OrgUnit>  $donVi  cac don vi da ghi, theo ma
     */
    private function ghi(array $o, OrgUnit $goc, array $donVi): OrgUnit
    {
        foreach (['ma' => 30, 'ten' => 255, 'dien_thoai' => 30, 'dia_chi' => 255] as $cot => $toiDa) {
            if (mb_strlen($o[$cot]) > $toiDa) {
                throw new RuntimeException("cột {$cot} dài quá {$toiDa} ký tự.");
            }
        }

        if ($o['ma'] === '' || $o['ten'] === '') {
            throw new RuntimeException('thiếu mã hoặc tên.');
        }

        if (isset($donVi[$o['ma']])) {
            throw new RuntimeException("mã {$o['ma']} bị trùng.");
        }

        $loai = self::LOAI[$o['loai']]
            ?? throw new RuntimeException('loại phải là một trong: '.implode(', ', array_keys(self::LOAI)).'.');

        // Cot coordinates ep chu sai thanh 0, nen chan truoc.
        if ($o['toa_do'] !== '') {
            $so = array_map(trim(...), explode(',', $o['toa_do']));

            if (count($so) !== 2 || ! is_numeric($so[0]) || ! is_numeric($so[1]) || abs((float) $so[0]) > 90 || abs((float) $so[1]) > 180) {
                throw new RuntimeException('tọa độ phải có dạng "vĩ độ, kinh độ", ví dụ 21.0285, 105.8542.');
            }
        }

        $thongTin = [
            'name' => $o['ten'],
            'phone' => $o['dien_thoai'] ?: null,
            'address' => $o['dia_chi'] ?: null,
            'coordinates' => $o['toa_do'] ?: null,
        ];

        if ($donVi === []) {
            if ($loai !== OrgUnitType::Company || $o['ma'] !== $goc->code || $o['thuoc'] !== '' || $o['tinh'] !== '') {
                throw new RuntimeException("dòng đầu phải là doanh_nghiep, mã {$goc->code}, để trống cột thuoc và tinh.");
            }

            $goc->update($thongTin);

            return $goc;
        }

        // Nuoc da co san (Viet Nam) thi tham chieu duoc ngay, khong can khai dong rieng.
        $timTheoMa = fn (string $ma): OrgUnit => $donVi[$ma]
            ?? OrgUnit::query()->where('code', $ma)->where('type', OrgUnitType::Country)->first()
            ?? throw new RuntimeException("mã \"{$ma}\" chưa khai ở dòng nào phía trên.");

        if ($loai === OrgUnitType::Country) {
            if (! array_key_exists($o['ma'], config('quoc-gia'))) {
                throw new RuntimeException('mã nước phải là một trong: '.implode(', ', array_keys(config('quoc-gia'))).'.');
            }

            $nuoc = OrgUnit::query()->where('ma_quoc_gia', $o['ma'])->first();

            if ($nuoc !== null) {
                $nuoc->update($thongTin);

                return $nuoc;
            }

            $thongTin['ma_quoc_gia'] = $o['ma'];
        }

        return OrgUnit::query()->create($thongTin + [
            'code' => $o['ma'],
            'type' => $loai,
            'parent_id' => $timTheoMa($o['thuoc'])->id,
            'province_id' => $o['tinh'] === '' ? null : $timTheoMa($o['tinh'])->id,
        ]);
    }
}

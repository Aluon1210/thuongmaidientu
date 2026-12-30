<?php

namespace Database\Seeders;

use App\Models\Anh;
use App\Models\GiaBanTheoNuoc;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class TaoDanhMucVanHanhMau
{
    public function __construct(private BuocVanHanhMau $buoc) {}

    public function kiemTra(): void
    {
        foreach (DanhMucVanHanhMau::sanPham() as $i => $sp) {
            if (! $this->buoc->daLam('san-pham-'.$i) && (DB::table('san_pham')->where('duong_dan', $sp['duong_dan'])->exists()
                || DB::table('bien_the')->where('ma_hang', $sp['ma_hang'])->orWhere('ma_vach', $sp['ma_vach'])->exists())) {
                throw new RuntimeException('Trùng định danh sản phẩm '.$sp['ma_hang'].'. Không ghi đè.');
            }
        }
        for ($i = 1; $i <= 100; $i++) {
            if (! $this->buoc->daLam('khach-'.$i) && (User::query()->where('email', "user{$i}@example.test")->exists()
                || KhachHang::query()->where('so_dien_thoai', self::soDienThoai($i))->exists())) {
                throw new RuntimeException("Trùng email hoặc điện thoại khách mẫu User{$i}. Không ghi đè.");
            }
        }
        foreach (array_unique([...array_column(DanhMucVanHanhMau::loai(), 'anh'), ...array_values(self::ANH_CU)]) as $anh) {
            $tep = database_path('seeders/assets/san-pham/'.$anh.'.png');
            $size = is_file($tep) ? getimagesize($tep) : false;
            if ($size === false || $size[0] > Anh::CANH_TOI_DA || $size[1] > Anh::CANH_TOI_DA || filesize($tep) > Anh::DUNG_LUONG_KB * 1024) {
                throw new RuntimeException('Thiếu hoặc sai ảnh nguồn '.$anh.'.png');
            }
        }
    }

    private const ANH_CU = [
        'iphone' => 'dien-thoai', 'samsung' => 'dien-thoai', 'xiaomi' => 'dien-thoai', 'oppo' => 'dien-thoai', 'vivo' => 'dien-thoai',
        'macbook' => 'may-tinh', 'asus' => 'may-tinh', 'lenovo' => 'may-tinh', 'dell' => 'may-tinh',
        'ipad' => 'may-tinh-bang', 'galaxy-tab' => 'may-tinh-bang', 'xiaomi-pad' => 'may-tinh-bang',
        'apple-watch' => 'dong-ho', 'galaxy-watch' => 'dong-ho', 'garmin' => 'dong-ho',
        'tai-nghe-chup-tai' => 'tai-nghe', 'tai-nghe-khong-day' => 'tai-nghe-nhet', 'loa' => 'loa',
        'cu-sac' => 'sac', 'cap-sac' => 'cap', 'pin-du-phong' => 'pin-du-phong', 'op-lung' => 'op',
        'nuoc-giai-khat' => 'nuoc-uong', 'sua-va-do-uong' => 'sua', 'mi-gao-thuc-pham-kho' => 'gao',
        'banh-keo' => 'banh', 'gia-vi' => 'dau-an', 'cham-soc-ca-nhan' => 'dau-goi', 'giat-xa-gia-dung' => 'nuoc-giat',
        '_chung' => 'chung', '_ca_phe' => 'ca-phe', '_mi' => 'mi', '_kem' => 'kem-danh-rang', '_giay' => 'giay', '_mam' => 'nuoc-mam',
    ];

    /** @return list<int> */
    public function sanPham(): array
    {
        $ids = [];
        foreach (DanhMucVanHanhMau::sanPham() as $i => $sp) {
            $ids[] = $this->buoc->chay('san-pham-'.$i, 'bien_the', function () use ($sp): int {
                $cha = $this->nhom($sp['cha'], match ($sp['cha']) {
                    'thiet-bi-may-tinh' => 'Thiết bị máy tính', 'gia-dung' => 'Gia dụng', 'van-phong-pham' => 'Văn phòng phẩm',
                    default => DuLieuSanPhamMau::NHOM[$sp['cha']]['ten'],
                });
                $nhom = $this->nhom($sp['nhom'], $sp['ten_nhom'], $cha);
                $sanPham = DB::table('san_pham')->insertGetId([
                    'ten' => $sp['ten'], 'duong_dan' => $sp['duong_dan'], 'nhom_hang_id' => $nhom, 'so_thang_bao_hanh' => $sp['bh'],
                    'mo_ta' => '<p>'.e($sp['ten']).'. Sản phẩm và ảnh tượng trưng phục vụ trải nghiệm dữ liệu mẫu. Giá và thông số dùng để thử nghiệp vụ.</p>',
                    'trang_thai' => 'da_dang', 'dang_hoat_dong' => true, 'dang_luc' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);

                $bienThe = DB::table('bien_the')->insertGetId(['san_pham_id' => $sanPham, 'ma_hang' => $sp['ma_hang'], 'ma_vach' => $sp['ma_vach'],
                    'dang_hoat_dong' => true, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('gia_ban_theo_nuoc')->insert(['bien_the_id' => $bienThe, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc(), 'gia_ban' => $sp['gia'], 'created_at' => now(), 'updated_at' => now()]);

                return $bienThe;
            });
        }

        return $ids;
    }

    private function nhom(string $slug, string $ten, ?int $cha = null): int
    {
        return (int) (DB::table('nhom_hang')->where('duong_dan', $slug)->value('id') ?? DB::table('nhom_hang')->insertGetId([
            'duong_dan' => $slug, 'ten' => $ten, 'nhom_cha_id' => $cha, 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    public function anh(): void
    {
        $album = $this->buoc->chay('album', 'album_anh', fn (): int => DB::table('album_anh')->insertGetId(['ten' => 'Ảnh tượng trưng vận hành 20261229', 'created_at' => now(), 'updated_at' => now()]));
        $map = self::ANH_CU;
        foreach (DanhMucVanHanhMau::loai() as $loai) {
            $map[$loai['nhom']] = $loai['anh'];
        }
        foreach (DB::table('san_pham as sp')->leftJoin('nhom_hang as nhom', 'nhom.id', '=', 'sp.nhom_hang_id')->whereNull('sp.anh_dai_dien_id')->get(['sp.id', 'sp.ten', 'nhom.duong_dan']) as $sp) {
            $key = $map[(string) $sp->duong_dan] ?? 'chung';
            foreach (['Cà phê' => 'ca-phe', 'Mì ' => 'mi', 'Kem đánh răng' => 'kem-danh-rang', 'Giấy vệ sinh' => 'giay', 'Nước mắm' => 'nuoc-mam'] as $ten => $anh) {
                if (str_starts_with($sp->ten, $ten)) {
                    $key = $anh;
                    break;
                }
            }
            $id = $this->buoc->chay('anh-'.$key, 'anh', function () use ($key, $album): int {
                $media = Media::query()->where('custom_properties->du_lieu_mau', BuocVanHanhMau::MA.':'.$key)->first();
                if ($media !== null) {
                    return (int) $media->model_id;
                }
                $tam = 'tai-len/van-hanh-'.$key.'.png';
                Storage::disk('local')->put($tam, File::get(database_path('seeders/assets/san-pham/'.$key.'.png')));
                $anh = Anh::taoTuTep($tam, 'Ảnh tượng trưng '.str_replace('-', ' ', $key), $album, $key.'.png');
                $anh->getFirstMedia('tep')->setCustomProperty('du_lieu_mau', BuocVanHanhMau::MA.':'.$key)->save();

                return $anh->id;
            });
            DB::table('san_pham')->where('id', $sp->id)->whereNull('anh_dai_dien_id')->update(['anh_dai_dien_id' => $id]);
        }
    }

    /** @return list<int> */
    public function khach(string $matKhau): array
    {
        $ids = [];
        for ($i = 1; $i <= 100; $i++) {
            $ids[] = $this->buoc->chay('khach-'.$i, 'users', function () use ($i, $matKhau): int {
                $email = "user{$i}@example.test";
                $so = self::soDienThoai($i);
                $diaChi = 'Số '.($i + 10).' đường Hoa Mai, '.['Hà Nội', 'Đà Nẵng', 'Thành phố Hồ Chí Minh'][($i - 1) % 3].' (địa chỉ mẫu)';
                $user = new User;
                $user->forceFill(['name' => 'User'.$i, 'email' => $email, 'password' => $matKhau, 'is_active' => true,
                    'email_verified_at' => now(), 'so_dien_thoai' => $so, 'dia_chi' => $diaChi])->save();
                $khach = new KhachHang;
                $khach->forceFill(['tai_khoan_id' => $user->id, 'ten' => DanhMucVanHanhMau::hoTen($i), 'email' => $email, 'so_dien_thoai' => $so,
                    'dia_chi' => $diaChi, 'ngay_sinh' => sprintf('%04d-%02d-%02d', 1975 + $i % 30, 1 + $i % 12, 1 + $i % 28),
                    'ghi_chu' => BuocVanHanhMau::MA.' khách '.$i.'; thông tin giả lập.'])->save();

                return $user->id;
            });
        }

        return $ids;
    }

    public static function soDienThoai(int $i): string
    {
        return sprintf('0899%06d', $i);
    }
}

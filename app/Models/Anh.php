<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Mot anh trong kho dung chung; tep that nam o bang media, bo suu tap "tep", dia public.
 *
 * @property int $id
 * @property int|null $album_anh_id
 * @property string|null $van_ban_thay_the
 */
#[Fillable(['album_anh_id', 'van_ban_thay_the'])]
class Anh extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const LOAI_TEP = ['image/jpeg', 'image/png', 'image/webp'];

    public const DUOI_TEP = ['jpg', 'jpeg', 'png', 'webp'];

    public const DUNG_LUONG_KB = 5120;

    /** Canh dai nhat (diem anh); anh cang nhieu diem thi thu vien gd cang ton bo nho, xem BO_NHO. */
    public const CANH_TOI_DA = 4096;

    /** Thu nho mot anh PNG 4096x4096 can khoang 162 MB, qua muc 128 MB mac dinh cua PHP. */
    private const BO_NHO = 256 * 1024 * 1024;

    /** Bang => cot dang tro toi anh. Them khoa ngoai moi toi bang anh thi them vao day. */
    public const NOI_DUNG = [
        'san_pham' => 'anh_dai_dien_id',
        'san_pham_anh' => 'anh_id',
        'bien_the' => 'anh_id',
        'bai_viet' => 'anh_dai_dien_id',
    ];

    protected $table = 'anh';

    /**
     * Chan o delete(), khong phai o su kien "deleting": thu vien media dang ky su kien do truoc
     * va se xoa tep truoc khi kip chan.
     */
    public function delete(): ?bool
    {
        return $this->dangDung() ? false : parent::delete();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('tep')->useDisk('public')->singleFile()->acceptsMimeTypes(self::LOAI_TEP);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Tao ngay: du an chua chay tien trinh xu ly hang doi. Giu dinh dang goc: doi sang jpg thi nen trong suot thanh den.
        $this->addMediaConversion('thu_nho')->nonQueued()->keepOriginalImageFormat()->width(400);
    }

    /**
     * Dua mot tep tam (thu muc "tai-len" o dia rieng tu "local") vao kho.
     * Ten tep luu do may chu dat; duoi tep kiem tra lai o day de khong bao gio co tep chay duoc o dia cong khai.
     */
    public static function taoTuTep(string $duongDanTam, ?string $moTa = null, int|string|null $album = null, ?string $ten = null): self
    {
        $duoi = strtolower(pathinfo($duongDanTam, PATHINFO_EXTENSION));

        if (! str_starts_with($duongDanTam, 'tai-len/') || str_contains($duongDanTam, '..') || ! in_array($duoi, self::DUOI_TEP, true)) {
            throw ValidationException::withMessages(['tep' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.']);
        }

        $gioiHan = ini_parse_quantity((string) ini_get('memory_limit'));

        if ($gioiHan > 0 && $gioiHan < self::BO_NHO) {
            ini_set('memory_limit', (string) self::BO_NHO);
        }

        return DB::transaction(function () use ($duongDanTam, $duoi, $moTa, $album, $ten): self {
            $anh = self::query()->create(['van_ban_thay_the' => $moTa, 'album_anh_id' => $album]);
            $anh->addMediaFromDisk($duongDanTam, 'local')
                ->usingName(Str::limit(pathinfo($ten ?? $duongDanTam, PATHINFO_FILENAME), 100, ''))
                ->usingFileName(Str::ulid().'.'.$duoi)
                ->toMediaCollection('tep');
            Once::flush();

            return $anh;
        });
    }

    /** @return BelongsTo<AlbumAnh, $this> */
    public function album(): BelongsTo
    {
        return $this->belongsTo(AlbumAnh::class, 'album_anh_id');
    }

    public function dangDung(): bool
    {
        foreach (self::NOI_DUNG as $bang => $cot) {
            if (DB::table($bang)->where($cot, $this->id)->exists()) {
                return true;
            }
        }

        return $this->dangChenTrongNoiDung();
    }

    /**
     * Noi dung bai va mo ta san pham chi giu duong dan toi tep, nen do theo ten tep (anh goc va anh thu nho).
     * Tinh ca bai trong thung rac: khoi phuc lai thi anh phai con.
     */
    private function dangChenTrongNoiDung(): bool
    {
        $tep = $this->getFirstMedia('tep')?->file_name;

        if ($tep === null) {
            return false;
        }

        foreach (['bai_viet' => 'noi_dung', 'san_pham' => 'mo_ta'] as $bang => $cot) {
            if (DB::table($bang)
                ->where(fn (Builder $query) => $query->where($cot, 'like', '%/'.$tep.'%')
                    ->orWhere($cot, 'like', '%/'.pathinfo($tep, PATHINFO_FILENAME).'-thu_nho.%'))
                ->exists()) {
                return true;
            }
        }

        return false;
    }

    public function ten(): string
    {
        return $this->van_ban_thay_the ?: (string) $this->getFirstMedia('tep')?->name;
    }

    /**
     * [id => nhan co hinh nho] cho cac o chon anh. Noi dung tu nguoi dung duoc ma hoa HTML.
     *
     * shortcut: nap ca kho; qua vai tram anh thi doi sang tim kiem phia may chu.
     *
     * @return array<int, string>
     */
    public static function luaChon(): array
    {
        return once(fn (): array => self::query()->with('media')->latest('id')->get()
            ->mapWithKeys(fn (self $anh): array => [$anh->id => '<span style="display:inline-flex;align-items:center;gap:8px"><img src="'
                .e($anh->getFirstMediaUrl('tep', 'thu_nho')).'" alt="" style="width:32px;height:32px;object-fit:contain">'
                .e($anh->ten()).'</span>'])
            ->all());
    }
}

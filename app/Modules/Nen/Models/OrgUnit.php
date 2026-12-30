<?php

namespace App\Modules\Nen\Models;

use App\Modules\Nen\Enums\OrgUnitType;
use Database\Factories\OrgUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Kalnoy\Nestedset\NodeTrait;
use LogicException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Mot don vi trong cay to chuc: doanh nghiep, quoc gia, chuoi, vung, tinh, cua hang hoac kho.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property int $_lft
 * @property int $_rgt
 * @property OrgUnitType $type
 * @property int|null $province_id
 * @property string|null $ma_quoc_gia
 * @property int|null $quoc_gia_id
 * @property string $name
 * @property string $code
 * @property string|null $phone
 * @property string|null $address
 * @property float|null $latitude
 * @property float|null $longitude
 * @property string|null $coordinates
 * @property bool $is_active
 * @property bool $nhan_don_truc_tuyen
 * @property Carbon|null $nhan_don_tu_ngay
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read OrgUnit|null $parent
 * @property-read OrgUnit|null $nuoc
 */
#[Fillable(['parent_id', 'province_id', 'type', 'ma_quoc_gia', 'name', 'code', 'phone', 'address', 'coordinates', 'is_active', 'nhan_don_truc_tuyen', 'nhan_don_tu_ngay'])]
class OrgUnit extends Model
{
    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory, LogsActivity, NodeTrait;

    /**
     * Mac dinh Laravel doan ten factory tu namespace model (App\Modules\...), sai duong dan.
     *
     * @return Factory<OrgUnit>
     */
    protected static function newFactory(): Factory
    {
        return OrgUnitFactory::new();
    }

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
        'nhan_don_truc_tuyen' => false,
    ];

    protected function casts(): array
    {
        return [
            'type' => OrgUnitType::class,
            'province_id' => 'integer',
            'quoc_gia_id' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'is_active' => 'boolean',
            'nhan_don_truc_tuyen' => 'boolean',
            'nhan_don_tu_ngay' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Luoi an toan cuoi cung: form da kiem tra truoc, day chi chan du lieu sai
        // di vao tu noi khac (seeder, tinker, code moi).
        static::saving(function (OrgUnit $unit): void {
            $unit->ensureValidPlacement();
        });

        // Don vi nuoc tro vao chinh no, nen chi ghi duoc sau khi co id.
        static::created(function (OrgUnit $unit): void {
            if ($unit->type === OrgUnitType::Country) {
                static::query()->whereKey($unit->id)->update(['quoc_gia_id' => $unit->id]);
                $unit->forceFill(['quoc_gia_id' => $unit->id])->syncOriginalAttribute('quoc_gia_id');
            }
        });

        // NodeTrait xoa ca nhanh con khi xoa mot don vi, nen chan truoc.
        static::deleting(function (OrgUnit $unit): void {
            if (! $unit->canBeDeleted()) {
                throw new LogicException('Không thể xóa đơn vị đang có đơn vị con, nhân viên hoặc cửa hàng gắn vào. Hãy tắt hoạt động thay vì xóa.');
            }
        });
    }

    /**
     * Cac phan cong (nhan vien + vai tro) tai don vi nay.
     *
     * @return HasMany<StaffAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(StaffAssignment::class);
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(self::class, 'province_id');
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function nuoc(): BelongsTo
    {
        return $this->belongsTo(self::class, 'quoc_gia_id');
    }

    /**
     * Thong so nuoc cua don vi (config/quoc-gia.php), null voi doanh nghiep.
     *
     * @return array{ten: string, tien_te: string, ky_hieu: string, dau_so: string, mau_so: string, nhom_so: list<int>, bao_loi_so: string, mo_dun: list<string>, ngon_ngu: string}|null
     */
    public function quocGia(): ?array
    {
        $ma = $this->nuoc?->ma_quoc_gia;

        return $ma === null ? null : config("quoc-gia.{$ma}");
    }

    /** Tien te cua chung tu lap o don vi nay; don vi khong doi nuoc. Doanh nghiep (khong thuoc nuoc) tinh bang dong. */
    public static function tienTeCua(?int $donViId): string
    {
        return once(fn (): string => static::query()->find($donViId)?->quocGia()['tien_te'] ?? 'VND');
    }

    public function batMoDun(string $moDun): bool
    {
        return in_array($moDun, $this->quocGia()['mo_dun'] ?? [], true);
    }

    /**
     * Id cac don vi o nuoc co bat mo-dun, de loc truy van.
     *
     * @return Builder<OrgUnit>
     */
    public static function idCoMoDun(string $moDun): Builder
    {
        $ma = array_keys(array_filter(config('quoc-gia'), fn (array $nuoc): bool => in_array($moDun, $nuoc['mo_dun'], true)));

        return self::query()->select('id')->whereIn('quoc_gia_id', self::query()->select('id')->whereIn('ma_quoc_gia', $ma));
    }

    /** Man hinh quan tri an mo-dun khi don vi dang lam thuoc nuoc chua bat; don vi goc (khong co nuoc) van thay. */
    public function anMoDun(string $moDun): bool
    {
        return $this->quoc_gia_id !== null && ! $this->batMoDun($moDun);
    }

    /**
     * Cac cua hang gan voi tinh nay (thuoc chuoi nao cung duoc).
     *
     * @return HasMany<OrgUnit, $this>
     */
    public function provinceStores(): HasMany
    {
        return $this->hasMany(self::class, 'province_id');
    }

    /**
     * Toa do dang "vi do, kinh do", dan thang tu Google Maps (chuot phai vao vi tri -> bam vao toa do).
     *
     * @return Attribute<string|null, string|null>
     */
    protected function coordinates(): Attribute
    {
        $format = fn (mixed $number): string => rtrim(rtrim(number_format((float) $number, 7, '.', ''), '0'), '.');

        return Attribute::make(
            get: fn (mixed $value, array $attributes): ?string => isset($attributes['latitude'], $attributes['longitude'])
                ? $format($attributes['latitude']).', '.$format($attributes['longitude'])
                : null,
            set: function (?string $value): array {
                if (blank($value)) {
                    return ['latitude' => null, 'longitude' => null];
                }

                [$latitude, $longitude] = array_map('trim', explode(',', $value, 2)) + [1 => null];

                return ['latitude' => (float) $latitude, 'longitude' => (float) $longitude];
            },
        );
    }

    /**
     * Don vi ma nguoi dung duoc thay: don vi dang lam viec va moi don vi con. Chu doanh nghiep thay tat ca.
     *
     * @return Builder<OrgUnit>
     */
    public static function queryVisibleTo(User $user): Builder
    {
        $query = OrgUnit::query();
        $own = $user->activeUnit();

        if ($user->isOwner()) {
            return $query;
        }

        if ($own === null) {
            return $query->whereRaw('1 = 0');
        }

        return static::queryWithin($own);
    }

    /**
     * Pham vi cua don vi nay co gom $unit khong (chinh no hoac don vi con; voi tinh: cac cua hang gan voi no).
     * Cung mot quy tac voi queryWithin, xet tren doi tuong da tai.
     */
    public function baoTrum(self $unit): bool
    {
        if ($unit->is($this)) {
            return true;
        }

        return $this->type === OrgUnitType::Province
            ? $unit->province_id === $this->id
            : $unit->isDescendantOf($this);
    }

    /**
     * La cap tren THAT SU cua $unit (khong tinh chinh $unit): dung cho cac thao tac cap tren moi
     * duoc lam, vd dat chi tieu thang cho cua hang (BC-02), khac voi baoTrum() gom ca chinh no.
     */
    public function laCapTrenCua(self $unit): bool
    {
        return ! $unit->is($this) && $this->baoTrum($unit);
    }

    /**
     * Don vi $unit va moi don vi ben duoi no. Voi tinh: chinh no va cac cua hang gan voi no.
     * Cay luu theo nested set: con chau cua X la cac don vi co _lft nam giua X._lft va X._rgt.
     *
     * @return Builder<OrgUnit>
     */
    public static function queryWithin(OrgUnit $unit): Builder
    {
        if ($unit->type === OrgUnitType::Province) {
            return OrgUnit::query()->where(fn (Builder $query) => $query->whereKey($unit->id)->orWhere('province_id', $unit->id));
        }

        return OrgUnit::query()->whereBetween('_lft', [$unit->_lft, $unit->_rgt]);
    }

    public function canBeDeleted(): bool
    {
        return ! $this->isRoot()
            && ! $this->children()->exists()
            && ! $this->assignments()->exists()
            && ! $this->provinceStores()->exists();
    }

    /**
     * So cap tinh tu goc (goc = 0).
     */
    public function depth(): int
    {
        return static::query()
            ->where('_lft', '<', $this->_lft)
            ->where('_rgt', '>', $this->_rgt)
            ->count();
    }

    /**
     * Danh sach [id => ten thut le theo cap] de chon trong form, chi gom don vi nguoi dung duoc thay.
     *
     * @param  (callable(OrgUnit): bool)|null  $filter
     * @return array<int, string>
     */
    public static function treeOptions(User $user, ?callable $filter = null): array
    {
        $options = [];
        // Duyet theo thu tu _lft; ngan xep giu _rgt cua cac don vi cha dang mo, do cao ngan xep = do sau.
        $openParents = [];

        foreach (static::queryVisibleTo($user)->orderBy('_lft')->get() as $unit) {
            while ($openParents !== [] && end($openParents) < $unit->_lft) {
                array_pop($openParents);
            }

            if ($filter === null || $filter($unit)) {
                $options[$unit->id] = str_repeat('— ', count($openParents)).$unit->name;
            }

            $openParents[] = $unit->_rgt;
        }

        return $options;
    }

    /**
     * Cua hang duoc nhan don tren trang web: moi cho chon cua hang cho don truc tuyen phai qua day.
     *
     * @param  Builder<OrgUnit>  $query
     */
    #[Scope]
    protected function nhanDonWeb(Builder $query): void
    {
        $query->where('type', OrgUnitType::Store->value)
            ->where('is_active', true)
            ->where('nhan_don_truc_tuyen', true)
            // Ngay theo gio Viet Nam, khong theo UTC cua ung dung.
            ->where(fn (Builder $q) => $q->whereNull('nhan_don_tu_ngay')->orWhereDate('nhan_don_tu_ngay', '<=', now('Asia/Ho_Chi_Minh')->toDateString()));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['parent_id', 'province_id', 'type', 'ma_quoc_gia', 'name', 'code', 'phone', 'address', 'latitude', 'longitude', 'is_active', 'nhan_don_truc_tuyen', 'nhan_don_tu_ngay'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    private function ensureValidPlacement(): void
    {
        if ($this->exists && $this->isDirty('type')) {
            throw new LogicException('Không được đổi loại của đơn vị đã tạo.');
        }

        // Doi ma nuoc la doi tien te va mo-dun cua moi chung tu da lap.
        if ($this->exists && ($this->isDirty('ma_quoc_gia') || $this->isDirty('quoc_gia_id'))) {
            throw new LogicException('Không được đổi nước của đơn vị đã tạo.');
        }

        $laNuoc = $this->type === OrgUnitType::Country;

        if ($laNuoc ? ! array_key_exists((string) $this->ma_quoc_gia, config('quoc-gia')) : $this->ma_quoc_gia !== null) {
            throw new LogicException('Mã nước chỉ dành cho đơn vị quốc gia và phải là nước hệ thống hỗ trợ.');
        }

        $parent = $this->parent_id ? static::query()->find($this->parent_id) : null;

        if ($this->type === OrgUnitType::Company) {
            if ($parent !== null) {
                throw new LogicException('Doanh nghiệp phải là gốc của cây, không có đơn vị cha.');
            }

            $anotherRoot = static::query()->whereNull('parent_id')->whereKeyNot($this->getKey())->exists();

            if ($anotherRoot) {
                throw new LogicException('Chỉ có một doanh nghiệp gốc.');
            }

            return;
        }

        if ($parent === null || ! in_array($parent->type, $this->type->allowedParents(), true)) {
            throw new LogicException("{$this->type->getLabel()} không thể đặt dưới đơn vị này.");
        }

        if (! $laNuoc) {
            if (! $this->exists) {
                $this->quoc_gia_id = $parent->quoc_gia_id;
            } elseif ($parent->quoc_gia_id !== $this->quoc_gia_id) {
                throw new LogicException('Không chuyển được đơn vị sang nước khác.');
            }
        }

        if ($this->province_id !== null && ($this->type !== OrgUnitType::Store
            || ! static::query()->whereKey($this->province_id)->where('type', OrgUnitType::Province->value)
                ->where('quoc_gia_id', $this->quoc_gia_id)->exists())) {
            throw new LogicException('Chỉ cửa hàng gắn được vào một đơn vị tỉnh cùng nước.');
        }
    }
}

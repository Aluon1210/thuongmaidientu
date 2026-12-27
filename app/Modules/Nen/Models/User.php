<?php

namespace App\Modules\Nen\Models;

use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

/**
 * Nhan vien la nguoi co it nhat mot phan cong (don vi + vai tro).
 * Khach tu dang ky tren website khong co phan cong nao.
 *
 * Moi request chi co MOT phan cong dang dung (don vi dang lam viec, dat boi
 * middleware SetActiveOrgUnit). Quyen va pham vi du lieu tinh theo phan cong do.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $ma_pin Khong con dung (bo ma PIN 25/12/2026), xoa cot o lan dung lai co so du lieu
 * @property string|null $so_dien_thoai Khach tu khai, chua xac minh
 * @property string|null $dia_chi
 * @property bool $is_active
 * @property string|null $ma_nhan_vien
 * @property string|null $so_cccd Luu dang ma hoa, doc ra la so goc
 * @property Carbon|null $ngay_cap_cccd
 * @property string|null $noi_cap_cccd
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, StaffAssignment> $assignments
 */
#[Fillable(['name', 'email', 'password', 'so_dien_thoai', 'dia_chi', 'is_active', 'ma_nhan_vien', 'so_cccd', 'ngay_cap_cccd', 'noi_cap_cccd'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'so_cccd', 'ma_pin'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Mac dinh Laravel doan ten factory tu namespace model (App\Modules\...), sai duong dan;
     * factory van de phang trong database/factories nhu cac mo-dun khac.
     *
     * @return UserFactory
     */
    protected static function newFactory(): Factory
    {
        return UserFactory::new();
    }

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
    ];

    protected static function booted(): void
    {
        // HasRoles chi go vai tro o don vi dang chon; xoa nguoi thi go moi phan cong.
        static::deleting(function (User $user): void {
            $user->assignments()->delete();
            // Don web khach tu dat chi mat lien ket; don nhan vien lap tai quay van chan xoa.
            DB::table('don_hang')->where(['kenh' => 'truc_tuyen', 'nguoi_tao_id' => $user->id])->update(['nguoi_tao_id' => null]);
        });
    }

    /** Trong mot giao dich: bi chung tu chan thi phan cong va lien ket don con nguyen. */
    public function delete(): ?bool
    {
        return DB::transaction(fn (): ?bool => parent::delete());
    }

    /**
     * Chi nhan vien dang lam viec (co it nhat mot phan cong) moi vao duoc trang quan tri.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->assignments()->exists();
    }

    /**
     * Dich cua muc "Bang dieu khien": nhan vien ve trang quan tri, khach (khong vao duoc /admin) ve trang tai khoan.
     */
    public function trangBangDieuKhien(): string
    {
        return $this->canAccessPanel(Filament::getPanel('admin'))
            ? route('filament.admin.pages.dashboard')
            : route('tai-khoan');
    }

    /**
     * @return MorphMany<StaffAssignment, $this>
     */
    public function assignments(): MorphMany
    {
        return $this->morphMany(StaffAssignment::class, 'model');
    }

    /**
     * Lam viec voi tu cach phan cong tai don vi nay (dat "team" cho spatie/laravel-permission).
     */
    public function workAt(?OrgUnit $unit): static
    {
        setPermissionsTeamId($unit?->id);
        $this->unsetRelation('roles')->unsetRelation('permissions');

        return $this;
    }

    /**
     * Don vi dang lam viec, neu nguoi nay co phan cong o do.
     */
    public function activeUnit(): ?OrgUnit
    {
        $teamId = getPermissionsTeamId();

        if ($teamId === null) {
            return null;
        }

        return $this->assignments->firstWhere('org_unit_id', (int) $teamId)?->orgUnit;
    }

    /**
     * Vai tro o don vi dang lam viec.
     */
    public function activeRole(): ?Role
    {
        $role = $this->roles->first();

        return $role instanceof Role ? $role : null;
    }

    public function isOwner(): bool
    {
        return $this->hasRole(Role::OWNER);
    }

    /**
     * Don vi nay co nam trong pham vi dang lam viec khong (chinh don vi do hoac don vi con;
     * voi quan ly tinh, cac cua hang gan voi tinh la don vi con).
     */
    public function canAccessUnit(OrgUnit $unit): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return $this->activeUnit()?->baoTrum($unit) ?? false;
    }

    /**
     * Co duoc phan cong vai tro $role tai don vi $unit cho nguoi khac khong.
     *
     * - Chu doanh nghiep chi dat o goc cay, va chi chu moi bo nhiem chu.
     * - Chi trong pham vi dang lam viec.
     * - Vai tro co quyen minh khong co: khong bao gio (chong tu nang quyen,
     *   ap dung ca voi vai tro chu doanh nghiep tu tao them).
     * - Vai tro ngang minh (cung bo quyen): chi o don vi con. Quan ly chuoi bo nhiem
     *   quan ly cua hang, nhung quan ly cua hang khong tao them quan ly ngang hang.
     */
    public function canAssign(OrgUnit $unit, Role $role): bool
    {
        if ($role->isOwner() && ! $unit->isRoot()) {
            return false;
        }

        if ($this->isOwner()) {
            return true;
        }

        $myRole = $this->activeRole();
        $myUnit = $this->activeUnit();

        if ($role->isOwner() || $myRole === null || $myUnit === null || ! $this->canAccessUnit($unit)) {
            return false;
        }

        $mine = $myRole->permissions->pluck('name');
        $theirs = $role->permissions->pluck('name');

        if ($theirs->diff($mine)->isNotEmpty()) {
            return false;
        }

        $sameLevel = $role->is($myRole) || $mine->diff($theirs)->isEmpty();

        // Da qua canAccessUnit, nen khac don vi cua minh nghia la don vi cap duoi.
        return ! $sameLevel || ! $unit->is($myUnit);
    }

    /**
     * Co duoc sua / xoa nhan vien nay khong: phai quan ly duoc MOI phan cong cua ho.
     * Nguoi lam o nhieu nhanh khac nhau thi do cap tren chung (hoac chu) quan ly.
     * Khong ai tu sua phan cong cua chinh minh.
     */
    public function canManageStaff(User $staff): bool
    {
        if ($staff->is($this)) {
            return false;
        }

        if ($staff->assignments->isEmpty()) {
            return $this->isOwner();
        }

        return $staff->assignments->every(
            fn (StaffAssignment $assignment): bool => $this->canAssign($assignment->orgUnit, $assignment->role),
        );
    }

    /**
     * Thay toan bo phan cong cua nhan vien nay. Kiem tra lai tung dong theo quyen cua $actor,
     * phong khi du lieu khong di qua form. Don vi da tat: chi giu duoc dong da co, khong gan moi.
     *
     * @param  iterable<array{org_unit_id: int|string, role_id: int|string}>  $items
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function syncAssignments(iterable $items, User $actor): void
    {
        $rows = collect($items)
            ->map(fn (array $item): array => [
                'org_unit_id' => (int) $item['org_unit_id'],
                'role_id' => (int) $item['role_id'],
            ])
            ->unique('org_unit_id')
            ->values();

        $units = OrgUnit::query()->findMany($rows->pluck('org_unit_id'))->keyBy('id');
        $roles = Role::query()->with('permissions')->findMany($rows->pluck('role_id'))->keyBy('id');

        $before = $this->assignments()->get(['org_unit_id', 'role_id'])->toArray();

        foreach ($rows as $row) {
            $unit = $units->get($row['org_unit_id']);
            $role = $roles->get($row['role_id']);

            if ($unit === null || $role === null || ! $actor->canAssign($unit, $role)) {
                throw new AuthorizationException('Bạn không được phân công vai trò này tại đơn vị này.');
            }

            if (! $unit->is_active && ! in_array($row, $before)) {
                throw ValidationException::withMessages([
                    'assignments' => "{$unit->name} đã ngừng hoạt động nên không phân công thêm được.",
                ]);
            }
        }

        DB::transaction(function () use ($rows): void {
            $this->assignments()->delete();
            $this->assignments()->createMany($rows->all());
        });

        $this->unsetRelation('assignments')->unsetRelation('roles')->unsetRelation('permissions');

        // Doi phan cong la thay doi quyen, nen ghi lai ai doi gi.
        activity()
            ->performedOn($this)
            ->causedBy($actor)
            ->event('assignments_updated')
            ->withProperties(['old' => $before, 'attributes' => $rows->all()])
            ->log('Đổi phân công');
    }

    /**
     * Nhan vien co phan cong trong pham vi dang lam viec cua $viewer.
     *
     * @param  Builder<User>  $query
     */
    public function scopeStaffVisibleTo(Builder $query, User $viewer): void
    {
        $query->whereHas('assignments', function (Builder $assignments) use ($viewer): void {
            if (! $viewer->isOwner()) {
                $assignments->whereIn('org_unit_id', OrgUnit::queryVisibleTo($viewer)->select('id'));
            }
        });
    }

    /** Email nay co khac email dang dung khong; khong phan biet chu hoa. */
    public function laEmailKhac(string $email): bool
    {
        return Str::lower($email) !== Str::lower($this->email);
    }

    /**
     * Luu ho ten, email da kiem tra hop le; doi email thi phai xac nhan lai.
     *
     * @param  array<string, mixed>  $duLieu
     */
    public function capNhatThongTin(array $duLieu): void
    {
        $this->fill($duLieu);

        if ($this->isDirty('email')) {
            $this->email_verified_at = null;
        }

        $this->save();
    }

    /**
     * Ma nhan vien mac dinh theo so thu tu tai khoan, vi du NV0007.
     */
    public static function staffCode(int $id): string
    {
        return 'NV'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            // Khong ghi CCCD vao nhat ky.
            ->logOnly(['name', 'email', 'is_active', 'ma_nhan_vien'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'so_cccd' => 'encrypted',
            'ngay_cap_cccd' => 'date',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}

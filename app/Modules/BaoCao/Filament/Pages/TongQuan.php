<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Filament\Concerns\CoChonNuoc;
use App\Modules\BaoCao\Support\BangTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Trang dau /admin: bang tong quan theo pham vi nguoi xem (thiet ke: bang-tong-quan).
 * Ai vao duoc /admin cung mo duoc trang; khoi so lieu nao hien do App\Modules\BaoCao\Support\BangTongQuan quyet. Bo loc can "View:TongQuan".
 */
class TongQuan extends Dashboard
{
    use CoChonNuoc;
    use HasFiltersForm;

    // Giu ten duong dan "filament.admin.pages.dashboard" ma cho doi "Dang lam o" chuyen ve.
    protected static ?string $slug = 'dashboard';

    public function getSubheading(): ?string
    {
        /** @var User $user */
        $user = Auth::user();

        return BangTongQuan::khoi($user) === []
            ? 'Chưa có số liệu nào cho tài khoản này ở nơi đang làm. Dùng menu để làm việc, hoặc nhờ chủ doanh nghiệp cấp quyền xem.'
            : null;
    }

    protected function getHeaderActions(): array
    {
        return [$this->chonNuoc()];
    }

    public function filtersForm(Schema $schema): Schema
    {
        /** @var User $user */
        $user = Auth::user();

        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2, 'xl' => 4])
                ->visible($user->can(BaoCaoBanHang::QUYEN_TONG_QUAN))
                ->schema([
                    Select::make('don_vi_id')
                        ->label('Đơn vị')
                        ->placeholder('Mọi đơn vị trong phạm vi')
                        ->options(function () use ($user): array {
                            // Tinh nuoc mot lan, khong goi lai cho tung don vi trong cay.
                            $nuoc = PhamViTien::nuoc($user);

                            return OrgUnit::treeOptions($user, fn (OrgUnit $dv): bool => in_array($dv->quoc_gia_id, [null, $nuoc], true));
                        }),
                    ...XepHangCuaHang::oKy(),
                ]),
        ]);
    }

    /** Khong nho bo loc: doi noi lam viec thi don vi da chon co the nam ngoai pham vi moi. */
    public function persistsFiltersInSession(): bool
    {
        return false;
    }
}

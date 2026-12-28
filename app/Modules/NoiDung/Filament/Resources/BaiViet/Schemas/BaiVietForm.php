<?php

namespace App\Modules\NoiDung\Filament\Resources\BaiViet\Schemas;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\NoiDung\Filament\Forms\KhungSoan;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\CreateBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\EditBaiViet;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use App\Modules\NoiDung\Support\TheSeo;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

final class BaiVietForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Group::make([
                Section::make('Nội dung bài viết')->schema([
                    TextInput::make('tieu_de')->label('Tiêu đề')->required()->maxLength(255)->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                            if (blank($get('duong_dan'))) {
                                $set('duong_dan', Str::slug((string) $state));
                            }
                        }),
                    TextInput::make('duong_dan')->label('Đường dẫn')->prefix(fn (Get $get): string => $get('loai') === 'trang' ? '/trang/' : '/tin-tuc/')
                        ->helperText('Tự tạo từ tiêu đề. Đổi đường dẫn vẫn giữ liên kết cũ của bài đã đăng.')
                        ->required()->maxLength(255)->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')->unique(ignoreRecord: true)->live(onBlur: true)
                        ->validationMessages(['unique' => 'Đường dẫn này đã được dùng, kể cả bài trong thùng rác.', 'regex' => 'Chỉ dùng chữ thường không dấu, số và gạch ngang.']),
                    Text::make('Kéo tay nắm ⠿ để sắp xếp khối; nút ↑ ↓ hoặc Alt + ↑/↓ để di chuyển bằng bàn phím. Lưu bài trước khi xem trước.'),
                    KhungSoan::make('noi_dung', baiViet: true)->label('Nội dung'),
                ]),
                self::seo(),
            ])->columnSpan(['lg' => 2]),
            Group::make([
                self::dang(),
                Section::make('Chuyên mục')->schema([
                    Select::make('chuyenMuc')->label('Chuyên mục')->options(fn (): array => ChuyenMuc::luaChon())
                        ->multiple()->searchable()->preload()->default([])->placeholder('Chưa chọn chuyên mục')
                        ->helperText('Chọn được nhiều chuyên mục. Chưa có thì có thể lưu bài trước.'),
                ])->visible(fn (Get $get): bool => $get('loai') === 'bai_viet'),
                Section::make('Ảnh đại diện')->schema([SanPhamForm::chonAnh('anh_dai_dien_id')->label('Ảnh đại diện')]),
            ])->columnSpan(['lg' => 1]),
        ]);
    }

    private static function dang(): Section
    {
        return Section::make('Đăng')->schema([
            Select::make('loai')->label('Loại')->options(BaiViet::LOAI)->default('bai_viet')->required()->selectablePlaceholder(false)->live(),
            Select::make('trang_thai')->label('Trạng thái')->options(BaiViet::TRANG_THAI)->default('ban_nhap')->required()->selectablePlaceholder(false),
            DateTimePicker::make('dang_luc')->label('Thời điểm đăng')->timezone(SanPhamForm::MUI_GIO)->seconds(false)->live(onBlur: true)
                ->helperText('Giờ Việt Nam. Để trống là đăng ngay; thời điểm tương lai là hẹn giờ.'),
        ])->footer(fn (string $operation): array => $operation === 'view' ? [] : [
            Action::make('luuNhap')->label('Lưu nháp')->color('gray')
                ->action(fn (CreateBaiViet|EditBaiViet $livewire) => $livewire->luuVoiTrangThai('ban_nhap')),
            Action::make('choDuyet')->label('Lưu chờ duyệt')->color('gray')
                ->action(fn (CreateBaiViet|EditBaiViet $livewire) => $livewire->luuVoiTrangThai('cho_duyet')),
            Action::make('dang')->label(fn (Get $get): string => filled($get('dang_luc')) && Carbon::parse($get('dang_luc'), SanPhamForm::MUI_GIO)->isFuture() ? 'Hẹn giờ đăng' : 'Đăng')
                ->hidden(fn (?BaiViet $record): bool => $record?->trang_thai === 'da_dang')
                ->action(fn (CreateBaiViet|EditBaiViet $livewire) => $livewire->luuVoiTrangThai('da_dang')),
            Action::make('capNhat')->label('Cập nhật')->keyBindings(['mod+s'])
                ->visible(fn (?BaiViet $record): bool => $record?->trang_thai === 'da_dang')
                ->action(fn (Get $get, EditBaiViet $livewire) => $livewire->luuVoiTrangThai((string) $get('trang_thai'))),
        ]);
    }

    private static function seo(): Section
    {
        return Section::make('Hiển thị khi tìm kiếm (SEO)')->collapsible()->schema([
            Group::make([
                Html::make(function (Get $get): HtmlString {
                    $tieuDe = $get('title') ?: ($get('../tieu_de') ?: 'Tiêu đề bài viết');
                    $noiDung = $get('../noi_dung');
                    $html = is_array($noiDung) ? RichContentRenderer::make($noiDung)->toHtml() : (string) $noiDung;
                    $moTa = $get('description') ?: TheSeo::moTa($html) ?: 'Nhập nội dung hoặc mô tả để xem minh họa.';
                    $url = TheSeo::diaChi($get('../loai') === 'trang' ? 'trang' : 'tin-tuc.bai', ['duongDan' => $get('../duong_dan') ?: 'duong-dan-bai']);

                    return new HtmlString('<div style="padding:1rem;border:1px solid #a1a1aa;border-radius:.5rem;overflow-wrap:anywhere"><small>'.e($url).'</small><div style="font-size:1.1rem;color:#2563eb">'.e($tieuDe.' - '.config('app.name')).'</div><p>'.e($moTa).'</p></div>');
                }),
                TextInput::make('title')->label('Tiêu đề SEO')->maxLength(120)->live(onBlur: true)
                    ->helperText('Để trống dùng tiêu đề bài. Nên ngắn gọn, khoảng 60 ký tự; tên trang được nối tự động.'),
                Textarea::make('description')->label('Mô tả SEO')->maxLength(320)->rows(3)->live(onBlur: true)
                    ->helperText('Để trống lấy từ nội dung. Gợi ý khoảng 160 ký tự.'),
            ])->statePath('seo'),
            Text::make('Đây là bản minh họa. Google có thể chọn tiêu đề và đoạn mô tả khác theo nội dung tìm kiếm.'),
        ]);
    }
}

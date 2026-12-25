<?php

namespace App\Modules\NoiDung\Filament\Forms;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Models\Anh;
use App\Modules\NoiDung\Filament\Forms\Plugins\KeoThaKhoi;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Khung soan van ban dung chung cho bai viet va mo ta san pham; anh chi chen tu kho anh.
 */
final class KhungSoan
{
    public static function make(string $ten, bool $baiViet = false): RichEditor
    {
        $editor = RichEditor::make($ten)
            // Tep tai thang vao khung soan nam ngoai kho anh: chi chen anh co san trong kho.
            ->fileAttachments(false)
            ->tools([RichEditorTool::make('anhKho')->label('Chèn ảnh từ kho')->icon(Heroicon::OutlinedPhoto)->action()])
            ->registerActions([self::chenAnh($baiViet)])
            ->enableToolbarButtons(['anhKho']);

        if ($baiViet) {
            $editor->plugins([new KeoThaKhoi])
                ->stickyToolbar()
                ->resizableImages()
                ->enableToolbarButtons(['textColor', 'highlight', 'alignJustify'])
                ->floatingToolbars(['paragraph' => ['bold', 'italic', 'underline', 'textColor', 'highlight', 'link'], 'heading' => ['h2', 'h3', 'bold', 'italic', 'link'], 'image' => ['anhKho']]);
        }

        return $editor;
    }

    private static function chenAnh(bool $baiViet): Action
    {
        return Action::make('anhKho')
            ->label('Chèn ảnh từ kho')
            ->modalHeading('Chèn ảnh từ kho')
            ->modalSubmitActionLabel('Chèn')
            ->schema([
                SanPhamForm::chonAnh('anh_id')->label('Ảnh')->required(),
                TextInput::make('van_ban_thay_the')->label('Mô tả ảnh')->helperText('Để trống thì dùng mô tả trong kho ảnh.')->maxLength(255)->visible($baiViet),
            ])
            ->action(function (array $arguments, array $data, RichEditor $component) use ($baiViet): void {
                $anh = Anh::query()->whereKey($data['anh_id'])->firstOrFail();
                $node = ['type' => 'image', 'attrs' => ['src' => $anh->getFirstMediaUrl('tep'), 'alt' => $data['van_ban_thay_the'] ?? $anh->ten()]];
                $component->runCommands(
                    [EditorCommand::make($baiViet ? 'chenAnhBaiViet' : 'insertContent', arguments: [$node])],
                    editorSelection: $arguments['editorSelection'] ?? null,
                );
            });
    }
}

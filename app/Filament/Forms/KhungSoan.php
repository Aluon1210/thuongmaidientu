<?php

namespace App\Filament\Forms;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Models\Anh;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Icons\Heroicon;

/**
 * Khung soan van ban dung chung cho bai viet va mo ta san pham; anh chi chen tu kho anh.
 */
final class KhungSoan
{
    public static function make(string $ten): RichEditor
    {
        return RichEditor::make($ten)
            // Tep tai thang vao khung soan nam ngoai kho anh: chi chen anh co san trong kho.
            ->fileAttachments(false)
            ->tools([RichEditorTool::make('anhKho')->label('Chèn ảnh từ kho')->icon(Heroicon::OutlinedPhoto)->action()])
            ->registerActions([self::chenAnh()])
            ->enableToolbarButtons(['anhKho']);
    }

    private static function chenAnh(): Action
    {
        return Action::make('anhKho')
            ->label('Chèn ảnh từ kho')
            ->modalHeading('Chèn ảnh từ kho')
            ->modalSubmitActionLabel('Chèn')
            ->schema([SanPhamForm::chonAnh('anh_id')->label('Ảnh')->required()])
            ->action(function (array $arguments, array $data, RichEditor $component): void {
                $anh = Anh::query()->whereKey($data['anh_id'])->firstOrFail();

                $component->runCommands(
                    [EditorCommand::make('insertContent', arguments: [[
                        'type' => 'image',
                        'attrs' => ['src' => $anh->getFirstMediaUrl('tep'), 'alt' => $anh->ten()],
                    ]])],
                    editorSelection: $arguments['editorSelection'] ?? null,
                );
            });
    }
}

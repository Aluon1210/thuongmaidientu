<?php

namespace App\Modules\NoiDung\Actions;

use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class LuuBaiViet
{
    /** @param array<string, mixed> $data */
    public function handle(?BaiViet $bai, array $data, User $nguoi): BaiViet
    {
        Gate::forUser($nguoi)->authorize($bai ? 'update' : 'create', $bai ?? BaiViet::class);
        abort_if($bai?->trashed(), 403);
        $data['duong_dan'] = filled($data['duong_dan'] ?? null) ? $data['duong_dan'] : Str::slug((string) ($data['tieu_de'] ?? ''));
        Validator::make($data, [
            'tieu_de' => ['required', 'string', 'max:255'],
            'duong_dan' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('bai_viet')->ignore($bai?->id)],
            'loai' => ['required', Rule::in(array_keys(BaiViet::LOAI))],
            'trang_thai' => ['required', Rule::in(array_keys(BaiViet::TRANG_THAI))],
            'dang_luc' => ['nullable', 'date'],
            'noi_dung' => ['nullable', 'string'],
            'anh_dai_dien_id' => ['nullable', 'integer', 'exists:anh,id'],
            'chuyenMuc' => ['nullable', 'array'],
            'chuyenMuc.*' => ['integer', 'distinct', 'exists:chuyen_muc,id'],
            'seo' => ['nullable', 'array:title,description'],
            'seo.title' => ['nullable', 'string', 'max:120'],
            'seo.description' => ['nullable', 'string', 'max:320'],
        ], [
            'duong_dan.unique' => 'Đường dẫn này đã được dùng, kể cả bài trong thùng rác.',
            'duong_dan.regex' => 'Đường dẫn chỉ gồm chữ thường không dấu, số và gạch ngang.',
        ])->validate();

        if (strlen((string) ($data['noi_dung'] ?? '')) > BaiViet::NOI_DUNG_TOI_DA) {
            throw ValidationException::withMessages(['noi_dung' => 'Nội dung quá dài. Hãy tách thành nhiều bài.']);
        }

        try {
            return DB::transaction(function () use ($bai, $data, $nguoi): BaiViet {
                $bai = $bai ? BaiViet::query()->lockForUpdate()->findOrFail($bai->id) : new BaiViet;
                $chuDiaChi = DB::table('duong_dan_bai_viet')->where('duong_dan', $data['duong_dan'])->value('bai_viet_id');
                if ($chuDiaChi !== null && (int) $chuDiaChi !== $bai->id) {
                    throw ValidationException::withMessages(['duong_dan' => 'Đường dẫn này đã được một bài khác sử dụng trước đây.']);
                }
                if ($bai->exists) {
                    $this->giuDiaChi($bai, $bai->duong_dan);
                } else {
                    $bai->nguoi_viet_id = $nguoi->id;
                }
                $bai->fill(array_intersect_key($data, array_flip($bai->getFillable())))->save();
                $this->giuDiaChi($bai, $bai->duong_dan);
                $bai->chuyenMuc()->sync($bai->loai === 'bai_viet' ? ($data['chuyenMuc'] ?? []) : []);
                $seo = [
                    'title' => trim((string) ($data['seo']['title'] ?? '')) ?: null,
                    'description' => trim((string) ($data['seo']['description'] ?? '')) ?: null,
                ];
                array_filter($seo) === [] ? $bai->seo()->delete() : $bai->seo()->updateOrCreate([], $seo);

                return $bai->unsetRelations();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['duong_dan' => 'Đường dẫn vừa được sử dụng. Hãy chọn đường dẫn khác.']);
        }
    }

    private function giuDiaChi(BaiViet $bai, string $diaChi): void
    {
        $cu = DB::table('duong_dan_bai_viet')->where('duong_dan', $diaChi)->first();
        if ($cu !== null) {
            if ((int) $cu->bai_viet_id !== $bai->id) {
                throw ValidationException::withMessages(['duong_dan' => 'Đường dẫn này đã được một bài khác sử dụng trước đây.']);
            }

            return;
        }
        DB::table('duong_dan_bai_viet')->insert([
            'bai_viet_id' => $bai->id, 'duong_dan' => $diaChi, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}

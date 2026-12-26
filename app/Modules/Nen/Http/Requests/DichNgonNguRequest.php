<?php

namespace App\Modules\Nen\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DichNgonNguRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ma = array_keys(config('ngon-ngu.ngon_ngu'));

        return [
            'ngon_ngu_nguon' => ['required', 'string', Rule::in($ma)],
            'ngon_ngu' => ['required', 'string', Rule::in($ma)],
            'doan' => ['required', 'array', 'list', 'min:1', 'max:'.config('ngon-ngu.so_doan')],
            'doan.*' => ['required', 'array:ma,noi_dung'],
            'doan.*.ma' => ['required', 'string', 'max:64', 'distinct:strict', 'regex:/\A[a-zA-Z0-9_-]+\z/'],
            'doan.*.noi_dung' => ['required', 'string', 'max:'.config('ngon-ngu.ky_tu_doan')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }
            /** @var list<array{ma: string, noi_dung: string}> $doan */
            $doan = $this->input('doan', []);
            $tong = array_sum(array_map(fn (array $dong): int => mb_strlen($dong['noi_dung']), $doan));
            if ($tong > (int) config('ngon-ngu.tong_ky_tu')) {
                $validator->errors()->add('doan', 'Nội dung cần dịch quá dài. Vui lòng chia nhỏ.');
            }
        });
    }
}

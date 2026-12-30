{{-- Hop thu tien (QUAY-03). Di qua hang doi quet: ma dang cho xong roi moi thu; tong gui di la tong luc bam.
     Enter trong o nhap khong gui bieu mau: may quet bam Enter sau moi ma, chi nut "Thu tien" moi chot don. --}}
<form x-on:submit.prevent="const tong = Number($el.dataset.tong); xep(() => $wire.thuTien(tong))" data-tong="{{ $phaiTra }}"
    x-on:keydown.enter="if ($event.target.tagName !== 'BUTTON') $event.preventDefault()"
    style="display: flex; flex-direction: column; gap: .75rem; margin-top: 1rem" novalidate>
    @foreach ($gio['dong'] as $d)
        @if ($d['bao_hanh'] > 0)
            @for ($i = 0; $i < $d['so_luong']; $i++)
                <div wire:key="seri-{{ $d['bien_the_id'] }}-{{ $i }}">
                    <label for="seri-{{ $d['bien_the_id'] }}-{{ $i }}">Số sê-ri · {{ $d['ten'] }}{{ $d['so_luong'] > 1 ? ' (máy '.($i + 1).')' : '' }}</label>
                    <x-filament::input.wrapper :valid="! $errors->has('seri.'.$d['bien_the_id'].'.'.$i)">
                        <x-filament::input id="seri-{{ $d['bien_the_id'] }}-{{ $i }}" wire:model="seri.{{ $d['bien_the_id'] }}.{{ $i }}" maxlength="100" autocomplete="off" />
                    </x-filament::input.wrapper>
                    @error('seri.'.$d['bien_the_id'].'.'.$i) <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
                </div>
            @endfor
        @endif
    @endforeach

    @php($canKhach = array_sum(array_column($gio['dong'], 'bao_hanh')) > 0)
    <div>
        <label for="so-dien-thoai">Số điện thoại khách{{ $canKhach ? '' : ' (không bắt buộc)' }}</label>
        <x-filament::input.wrapper :valid="! $errors->has('so_dien_thoai')">
            <x-filament::input id="so-dien-thoai" type="tel" inputmode="tel" wire:model.live.debounce.500ms="soDienThoai" maxlength="20" autocomplete="off" />
        </x-filament::input.wrapper>
        @error('so_dien_thoai') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
        @if ($hangKhach !== null) <p role="status">{{ $hangKhach }}</p> @endif
    </div>
    <div>
        <label for="ten-khach">Tên khách (khi khách mới)</label>
        <x-filament::input.wrapper :valid="! $errors->has('ten_khach')">
            <x-filament::input id="ten-khach" wire:model="tenKhach" maxlength="255" autocomplete="off" />
        </x-filament::input.wrapper>
        @error('ten_khach') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
    </div>
    {{-- Nguoi mua tren hoa don dien tu (HD-02). wire:ignore.self giu muc dang mo khi man hinh ve lai. --}}
    @if ($coHoaDon)
    <details wire:ignore.self @if ($errors->has('nguoi_mua.*')) open @endif>
        <summary style="cursor: pointer">Người mua lấy hóa đơn (không bắt buộc)</summary>
        <div style="display: flex; flex-direction: column; gap: .5rem; margin-top: .5rem">
            @foreach (['ten' => ['Tên người mua hoặc công ty', 'text', 255], 'ma_so_thue' => ['Mã số thuế', 'text', 20], 'dia_chi' => ['Địa chỉ', 'text', 255], 'email' => ['Email nhận hóa đơn', 'email', 255]] as $o => [$nhan, $loai, $dai])
                <div>
                    <label for="nguoi-mua-{{ $o }}">{{ $nhan }}</label>
                    <x-filament::input.wrapper :valid="! $errors->has('nguoi_mua.'.$o)">
                        <x-filament::input id="nguoi-mua-{{ $o }}" type="{{ $loai }}" wire:model="nguoiMua.{{ $o }}" maxlength="{{ $dai }}" autocomplete="off" />
                    </x-filament::input.wrapper>
                    @error('nguoi_mua.'.$o) <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
    </details>
    @endif
    <div>
        <label for="nguoi-ban">Người bán</label>
        <x-filament::input.wrapper :valid="! $errors->has('nguoi_ban_id')">
            <x-filament::input.select id="nguoi-ban" wire:model="nguoiBan">
                @if ($nguoiBan === null) <option value="">Chọn người bán</option> @endif
                @foreach ($nguoiBanDuoc as $id => $ten)
                    <option value="{{ $id }}">{{ $ten }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        @error('nguoi_ban_id') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="giam-gia">Giảm giá (không bắt buộc)</label>
        <div style="display: flex; gap: .5rem">
            <x-filament::input.wrapper :valid="! $errors->has('giam_gia')" style="flex: 1; min-width: 0">
                <x-filament::input id="giam-gia" inputmode="numeric" wire:model.live.debounce.400ms="giamGia" maxlength="20" autocomplete="off" />
            </x-filament::input.wrapper>
            <x-filament::input.wrapper style="width: 6rem">
                <x-filament::input.select wire:model.live="kieuGiam" aria-label="Cách giảm">
                    <option value="tien">{{ \App\Modules\Nen\Support\TienIch::kyHieu($tienTe) }}</option>
                    <option value="phan_tram">%</option>
                </x-filament::input.select>
            </x-filament::input.wrapper>
        </div>
        @error('giam_gia') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
    </div>
    @if ($canLyDo || $errors->has('ly_do_giam_gia'))
        <div wire:key="ly-do-giam">
            <label for="ly-do-giam">Lý do giảm (vượt mức{{ $canDuyet ? ', cần quản lý duyệt' : '' }})</label>
            <x-filament::input.wrapper :valid="! $errors->has('ly_do_giam_gia')">
                <x-filament::input id="ly-do-giam" wire:model="lyDoGiam" maxlength="255" autocomplete="off" />
            </x-filament::input.wrapper>
            @error('ly_do_giam_gia') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
        </div>
    @endif
    @if ($diemCo !== null)
        <div wire:key="dung-diem">
            <label for="so-diem">Dùng điểm · khách có {{ number_format($diemCo, 0, ',', '.') }} điểm, đơn này dùng tối đa {{ number_format($diemToiDa, 0, ',', '.') }}</label>
            <div style="display: flex; gap: .5rem">
                <x-filament::input.wrapper :valid="! $errors->has('so_diem') && $loiDiem === null" style="flex: 1; min-width: 0">
                    <x-filament::input id="so-diem" inputmode="numeric" wire:model.live.debounce.400ms="soDiem" maxlength="20" autocomplete="off" />
                </x-filament::input.wrapper>
                <x-filament::button color="gray" wire:click="$set('soDiem', '{{ $diemToiDa }}')" :disabled="$diemToiDa === 0">Dùng tối đa</x-filament::button>
            </div>
            @if ($loiDiem !== null || $errors->has('so_diem'))
                <p role="alert" style="color: var(--danger-600)">{{ $loiDiem ?? $errors->first('so_diem') }}</p>
            @endif
        </div>
    @else
        @error('so_diem') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
    @endif
    @if ($tienGiam > 0 || $truDiem > 0)
        <div role="status">
            @if ($tienGiam > 0) <p>Đã giảm {{ \App\Modules\Nen\Support\TienIch::tien($tienGiam, $tienTe) }}</p> @endif
            @if ($truDiem > 0) <p>Trừ điểm {{ \App\Modules\Nen\Support\TienIch::tien($truDiem, $tienTe) }}</p> @endif
            <p style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: .25rem 1rem; font-size: 1.25rem; font-weight: 700">
                <span>Khách phải trả</span>
                <span>{{ \App\Modules\Nen\Support\TienIch::tien($phaiTra, $tienTe) }}</span>
            </p>
        </div>
    @endif
    <div>
        <label for="tien-khach-dua">Tiền mặt khách đưa ({{ \App\Modules\Nen\Support\TienIch::kyHieu($tienTe) }})</label>
        <x-filament::input.wrapper :valid="! $errors->has('tien_khach_dua')">
            <x-filament::input id="tien-khach-dua" inputmode="numeric" wire:model="tienKhachDua" maxlength="20" autocomplete="off" style="font-size: 1.25rem" />
        </x-filament::input.wrapper>
        @error('tien_khach_dua') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
    </div>
    @foreach ($khoanKhac as $i => $k)
        <div wire:key="khoan-{{ $i }}" style="display: flex; flex-wrap: wrap; gap: .5rem">
            <x-filament::input.wrapper style="width: 10rem">
                <x-filament::input.select wire:model.live="khoanKhac.{{ $i }}.hinh_thuc" aria-label="Cách trả">
                    @foreach (array_diff_key(\App\Modules\ThanhToan\Actions\GhiThanhToan::TAI_QUAY, ['tien_mat' => 0] + ($coSepay ? [] : ['chuyen_khoan' => 0])) as $ma => $ten)
                        <option value="{{ $ma }}">{{ $ten }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>
            <x-filament::input.wrapper :valid="! $errors->has('khoan_tra')" style="flex: 1; min-width: 8rem">
                <x-filament::input inputmode="numeric" wire:model.live.debounce.400ms="khoanKhac.{{ $i }}.so_tien" maxlength="20" autocomplete="off" aria-label="Số tiền ({{ \App\Modules\Nen\Support\TienIch::kyHieu($tienTe) }})" placeholder="Số tiền" />
            </x-filament::input.wrapper>
            <x-filament::button color="gray" wire:click="boKhoan({{ $i }})">Bỏ</x-filament::button>
        </div>
        @if ($k['hinh_thuc'] === 'chuyen_khoan')
            <div wire:key="qr-{{ $i }}" role="status">
                @if ($canCk > 0 && $daVe >= $canCk)
                    {{-- Trang thai chung cho ca don hien o khoi duoi. --}}
                @elseif ($taiKhoanNhan === null)
                    <p style="font-weight: 600; color: var(--warning-600)">Chưa đặt tài khoản nhận tiền nên không có mã QR. Báo chủ đặt ở Hệ thống › Cài đặt.</p>
                @elseif (! isset($maQr[$i]))
                    <p>Nhập số tiền chuyển khoản, không quá số khách phải trả, để hiện mã QR.</p>
                @else
                    <img src="{{ $maQr[$i]['anh'] }}" width="240" height="240" style="max-width: 100%; height: auto; background: #fff" alt="Mã QR chuyển khoản {{ \App\Modules\Nen\Support\TienIch::tien($maQr[$i]['so_tien'], $tienTe) }}">
                    <p style="font-size: 1.25rem; font-weight: 700">{{ \App\Modules\Nen\Support\TienIch::tien($maQr[$i]['so_tien'], $tienTe) }}</p>
                    <p style="overflow-wrap: anywhere">{{ $taiKhoanNhan['chu'] }} · {{ $taiKhoanNhan['ngan_hang'] }} {{ $taiKhoanNhan['so'] }}</p>
                    <p>Nội dung: <strong>{{ $noiDungCk }}</strong></p>
                @endif
            </div>
        @endif
    @endforeach
    @if ($noiDungCk !== '')
        @php($du = $canCk > 0 && $daVe === $canCk)
        {{-- Hoi lai may chu vai giay mot lan cho toi khi du tien: thong bao tu dong khong di qua man hinh nay. --}}
        <div wire:key="tien-ve" @if (! $du) wire:poll.3s @endif style="display: flex; flex-direction: column; gap: .5rem">
            @if ($du)
                <p role="status" style="font-weight: 700; font-size: 1.25rem; color: var(--success-600)">Đã nhận tiền {{ \App\Modules\Nen\Support\TienIch::tien($daVe, $tienTe) }}. Bấm "Thu tiền" để hoàn thành đơn.</p>
            @else
                <p role="status" style="font-weight: 600">
                    @if ($daVe === 0)
                        Đang chờ tiền chuyển khoản về.
                    @elseif ($daVe < $canCk)
                        Đã về {{ \App\Modules\Nen\Support\TienIch::tien($daVe, $tienTe) }}, còn thiếu {{ \App\Modules\Nen\Support\TienIch::tien($canCk - $daVe, $tienTe) }}.
                    @else
                        Đã về {{ \App\Modules\Nen\Support\TienIch::tien($daVe, $tienTe) }}, nhiều hơn khoản chuyển khoản {{ \App\Modules\Nen\Support\TienIch::tien($daVe - $canCk, $tienTe) }}. Không hoàn thành đơn được; báo kế toán.
                    @endif
                </p>
                <p>Thấy tiền vào tài khoản công ty thì nhập mã giao dịch và số tiền rồi bấm "Đã nhận tiền".</p>
                <div style="display: flex; flex-wrap: wrap; gap: .5rem">
                    <x-filament::input.wrapper :valid="! $errors->has('ma_giao_dich')" style="flex: 1; min-width: 10rem">
                        <x-filament::input wire:model="maGiaoDich" maxlength="100" autocomplete="off" aria-label="Mã giao dịch" placeholder="Mã giao dịch" />
                    </x-filament::input.wrapper>
                    <x-filament::input.wrapper :valid="! $errors->has('so_tien')" style="flex: 1; min-width: 8rem">
                        <x-filament::input wire:model="soTienVe" inputmode="numeric" maxlength="20" autocomplete="off" aria-label="Số tiền đã về ({{ \App\Modules\Nen\Support\TienIch::kyHieu($tienTe) }})" placeholder="Số tiền đã về" />
                    </x-filament::input.wrapper>
                    <x-filament::button color="success" wire:click="daNhanTien">Đã nhận tiền</x-filament::button>
                </div>
                @error('ma_giao_dich') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
                @error('so_tien') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
            @endif
        </div>
    @endif
    @error('khoan_tra') <p role="alert" style="color: var(--danger-600)">{{ $message }}</p> @enderror
    {{-- Tong doi thi dung the moi, de Alpine tinh lai. --}}
    <p role="status" style="font-weight: 700">
        <span wire:key="thoi-{{ $phaiTra }}" x-text="(() => {
            const so = v => Number(String(v).replace(/[^0-9]/g, '')) || 0, tien = v => v.toLocaleString('vi-VN') + ' {{ \App\Modules\Nen\Support\TienIch::kyHieu($tienTe) }}';
            const con = {{ $phaiTra }} - Object.values($wire.khoanKhac).reduce((t, k) => t + so(k.so_tien), 0);
            if (con < 0) return 'Thẻ, ví, chuyển khoản đang dư ' + tien(-con);
            const du = so($wire.tienKhachDua) - con;
            return du < 0 ? 'Còn thiếu: ' + tien(-du) : 'Tiền thối: ' + tien(du);
        })()"></span>
    </p>
    <div><x-filament::button color="gray" wire:click="themKhoan">Thêm cách trả</x-filament::button></div>

    {{-- Giam vuot muc: chi hien nut "Thu tien" khi da duoc duyet. --}}
    @if ($canDuyet && $yeuCau?->trang_thai !== 'da_duyet')
        <div wire:key="cho-duyet" @if ($yeuCau?->trang_thai === 'cho_duyet') wire:poll.5s @endif style="display: flex; flex-direction: column; gap: .5rem">
            @if ($yeuCau?->trang_thai === 'cho_duyet')
                <p role="status" style="font-weight: 700; color: var(--warning-600)">Đang chờ quản lý duyệt giảm giá. Chưa thu tiền.</p>
            @else
                @if ($yeuCau?->trang_thai === 'tu_choi')
                    <p role="alert" style="font-weight: 700; color: var(--danger-600)">✕ {{ $yeuCau->nguoiDuyet?->name }} từ chối. Bỏ hoặc sửa giảm giá.</p>
                @endif
                <x-filament::button color="warning" size="xl" wire:click="guiDuyet" x-bind:disabled="dang" :disabled="! $gio['hop_le']">{{ $yeuCau === null ? 'Gửi quản lý duyệt' : 'Gửi lại' }}</x-filament::button>
            @endif
        </div>
    @else
        @if ($canDuyet)
            <p wire:key="da-duyet" role="status" style="font-weight: 700; color: var(--success-600)">✓ {{ $yeuCau->nguoiDuyet?->name }} đã duyệt giảm giá. Bấm "Thu tiền".</p>
        @endif
        <x-filament::button wire:key="nut-thu" type="submit" size="xl" x-bind:disabled="dang" :disabled="! $gio['hop_le']">Thu tiền</x-filament::button>
    @endif
</form>

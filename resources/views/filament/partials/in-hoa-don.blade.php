{{-- Nut in hoa don. Bien: $ma (ma don), $nhan (chu tren nut), $dua (tien mat khach dua, chi co ngay sau khi ban). --}}
<div
    wire:key="in-{{ $ma }}"
    data-dia-chi="{{ route('hoa-don.in', array_filter(['ma' => $ma, 'dua' => $dua ?? null], fn ($v) => $v !== null)) }}"
    x-data="{
        dang: false,
        loi: '',
        inHoaDon() {
            this.dang = true
            this.loi = ''
            document.getElementById('khung-in-hoa-don')?.remove()
            const khung = document.createElement('iframe')
            khung.id = 'khung-in-hoa-don'
            khung.title = 'Bản in hóa đơn'
            khung.ariaHidden = 'true'
            khung.tabIndex = -1
            khung.style.cssText = 'position: fixed; left: -100mm; top: 0; width: 80mm; height: 100mm; border: 0'
            khung.onload = () => {
                this.dang = false
                // Het phien, bi tu choi hay mat mang thi khung la trang khac: khong in.
                if (! khung.contentDocument?.querySelector('[data-hoa-don]')) {
                    this.loi = 'Chưa in được. Đơn vẫn đã lưu, kiểm tra mạng rồi bấm lại.'
                    return
                }
                khung.contentWindow.print()
            }
            khung.src = this.$root.dataset.diaChi
            document.body.append(khung)
        },
    }"
>
    <x-filament::button type="button" color="gray" size="lg" icon="heroicon-o-printer" x-on:click="inHoaDon()" x-bind:disabled="dang">{{ $nhan }}</x-filament::button>
    <p role="alert" x-text="loi" style="color: var(--danger-600)"></p>
</div>

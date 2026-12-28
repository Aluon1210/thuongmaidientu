<x-filament-panels::page>
    {{-- Trang quet ho tren dien thoai (quay-quet-bang-dien-thoai): nut va o nhap cao it nhat 44px. --}}
    <style>
        .fi-main .fi-btn { min-height: 2.75rem; }
        .fi-main .fi-input { min-height: 2.75rem; }
    </style>
    @vite('resources/js/quet-ho.js')

    @if (! $ghep)
        <p role="status" style="font-weight: 600">{{ $lyDo }}</p>
    @else
        <div
            x-data="{
                dangQuet: false,
                loi: '',
                bao: null,
                luong: null,
                truoc: ['', 0],
                async gui(ma) {
                    ma = ma.trim()
                    if (! ma) return
                    try {
                        this.bao = await this.$wire.quet(ma)
                        navigator.vibrate?.(this.bao.ok ? 60 : [60, 60, 60])
                    } catch {
                        this.bao = { ok: false, cau: 'Chưa gửi được mã ' + ma + '. Kiểm tra mạng rồi thử lại.' }
                    }
                },
                async batCamera() {
                    this.loi = ''
                    this.dangQuet = true
                    try {
                        const doc = await window.taoDocMa()
                        this.luong = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
                        if (! this.dangQuet) return this.tatCamera()
                        this.$refs.hinh.srcObject = this.luong
                        await this.$refs.hinh.play()
                        while (this.dangQuet) {
                            const ma = (await doc.detect(this.$refs.hinh)).map((m) => m.rawValue.trim()).find(Boolean)
                            // Camera con chia vao cung mon thi chi tinh mot lan trong 1,5 giay.
                            if (ma && (ma !== this.truoc[0] || Date.now() - this.truoc[1] > 1500)) {
                                this.truoc = [ma, Date.now()]
                                await this.gui(ma)
                            } else if (ma) {
                                this.truoc[1] = Date.now()
                            }
                            await new Promise((xong) => setTimeout(xong, 200))
                        }
                    } catch {
                        if (this.dangQuet) this.loi = 'Không mở được camera. Cho phép trang dùng camera, hoặc gõ mã vào ô bên dưới.'
                        this.tatCamera()
                    }
                },
                destroy() {
                    this.tatCamera()
                },
                tatCamera() {
                    this.dangQuet = false
                    this.luong?.getTracks().forEach((t) => t.stop())
                    this.luong = null
                },
            }"
            x-on:visibilitychange.document="document.hidden && tatCamera()"
            style="display: flex; flex-direction: column; gap: 1rem; max-width: 32rem"
        >
            <p style="font-weight: 600">
                Đang quét cho quầy của <span translate="no">{{ $ghep['ten'] }}</span> · <span translate="no">{{ $ghep['cua_hang'] }}</span>
            </p>

            <div wire:ignore style="display: flex; flex-direction: column; gap: .75rem">
                <video x-ref="hinh" x-show="dangQuet" x-cloak playsinline muted style="width: 100%; border-radius: .5rem; background: #000"></video>
                <x-filament::button size="lg" icon="heroicon-o-camera" x-show="! dangQuet" x-on:click="batCamera()">Bật camera</x-filament::button>
                <x-filament::button size="lg" color="gray" x-show="dangQuet" x-cloak x-on:click="tatCamera()">Tắt camera</x-filament::button>
                <p x-show="loi" x-cloak x-text="loi" role="alert" style="color: var(--danger-600)"></p>
            </div>

            <div role="status" aria-live="polite" style="min-height: 1.75rem; font-size: 1.125rem; font-weight: 700">
                <p x-show="bao" x-cloak x-text="bao && ((bao.ok ? '✓ ' : '✕ ') + bao.cau)"
                    x-bind:style="{ color: bao?.ok ? 'var(--success-600)' : 'var(--danger-600)' }"></p>
            </div>

            <form wire:ignore x-on:submit.prevent="gui($refs.o.value); $refs.o.value = ''">
                <label for="o-ma">Gõ mã (khi camera không đọc được)</label>
                <div style="display: flex; gap: .5rem; margin-top: .5rem">
                    <x-filament::input.wrapper style="flex: 1">
                        <x-filament::input id="o-ma" x-ref="o" type="text" maxlength="255" autocomplete="off" autocapitalize="off" enterkeyhint="send" />
                    </x-filament::input.wrapper>
                    <x-filament::button type="submit" size="lg">Thêm</x-filament::button>
                </div>
            </form>

            @if ($vuaQuet !== [])
                <section aria-label="Vừa quét">
                    <p style="font-weight: 600; margin-bottom: .5rem">Vừa quét</p>
                    <ul style="display: flex; flex-direction: column; gap: .25rem">
                        @foreach ($vuaQuet as $i => $q)
                            <li wire:key="vua-{{ $i }}-{{ md5($q['cau']) }}" style="color: var(--{{ $q['ok'] ? 'success' : 'danger' }}-600)">
                                {{ $q['ok'] ? '✓' : '✕' }} {{ $q['cau'] }}
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    @endif
</x-filament-panels::page>

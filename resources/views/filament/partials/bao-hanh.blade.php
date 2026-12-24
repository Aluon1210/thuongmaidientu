{{-- Ba trang thai bao hanh cua mot mon ($mon tu TraCuuHoaDon::mon), dung chung tra cuu hoa don va lich su mua. --}}
@if ($mon['con_bao_hanh'] === null)
    <x-filament::badge color="gray">Không bảo hành</x-filament::badge>
@elseif ($mon['con_bao_hanh'])
    <x-filament::badge color="success">Còn bảo hành đến {{ $mon['bao_hanh_den'] }}</x-filament::badge>
@else
    <x-filament::badge color="danger">Hết hạn ngày {{ $mon['bao_hanh_den'] }}</x-filament::badge>
@endif

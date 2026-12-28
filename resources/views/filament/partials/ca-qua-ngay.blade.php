{{-- Ca quen dong: cau nhac va loi sang trang dong ca. --}}
<div role="alert" style="display: flex; flex-direction: column; align-items: flex-start; gap: .5rem">
    <p style="font-weight: 600; color: var(--warning-600)">{{ $cau }}</p>
    <x-filament::button tag="a" size="lg" :href="\App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi::getUrl()">Đóng ca cũ</x-filament::button>
</div>

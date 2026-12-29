{{--
    Bo chon "Dang lam o": moi dong la mot phan cong (don vi + vai tro) cua nguoi dang dang nhap.
    Bien: $assignments (Collection<StaffAssignment>), $activeId (int|null),
    $thanhBen (bool: ban o dau thanh ben cho man hep, ban con lai o thanh tren cung).
--}}
@php($active = $assignments->firstWhere('org_unit_id', $activeId))

@if ($active)
    <div class="{{ $thanhBen ? 'dv-thanh-ben' : 'dv-thanh-tren' }}">
    <x-filament::dropdown :placement="$thanhBen ? 'bottom-start' : 'bottom-end'" width="xs">
        <x-slot name="trigger">
            <x-filament::button color="gray" size="sm" icon="heroicon-o-building-storefront" outlined :title="$active->orgUnit->name.' · '.$active->role->label()">
                {{-- Thanh ben hien du ten; thanh tren mot dong, cat bang dau ..., ten day du o title. --}}
                <span @style(['display:block;max-width:min(35vw,20rem);overflow:hidden;text-overflow:ellipsis;white-space:nowrap' => ! $thanhBen])>
                    <span translate="no">{{ $active->orgUnit->name }}</span> · {{ $active->role->label() }}
                </span>
            </x-filament::button>
        </x-slot>

        <x-filament::dropdown.header>Đang làm ở</x-filament::dropdown.header>

        <x-filament::dropdown.list>
            @foreach ($assignments as $assignment)
                <x-filament::dropdown.list.item
                    tag="form"
                    method="post"
                    :action="route('active-unit.switch', $assignment->org_unit_id)"
                    :icon="$assignment->org_unit_id === $activeId ? 'heroicon-m-check' : 'heroicon-m-building-storefront'"
                    :color="$assignment->org_unit_id === $activeId ? 'primary' : 'gray'"
                >
                    <span translate="no">{{ $assignment->orgUnit->name }}</span> · {{ $assignment->role->label() }}
                </x-filament::dropdown.list.item>
            @endforeach
        </x-filament::dropdown.list>
    </x-filament::dropdown>
    </div>
@endif

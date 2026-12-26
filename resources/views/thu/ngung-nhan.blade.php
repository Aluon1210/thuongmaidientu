<x-layouts::cua-hang title="Ngừng nhận thư">
    <x-dau-trang />

    <main class="khung trang">
        <section class="the">
            <h1>Ngừng nhận thư</h1>
            @if ($daNgung)
                <p role="status">Bạn sẽ không nhận thư cảm ơn, thư chúc mừng sinh nhật hay thư báo đạt mốc điểm nữa. Thư về đơn hàng và tài khoản vẫn được gửi.</p>
            @else
                <p>Bạn sẽ không nhận thư cảm ơn, thư chúc mừng sinh nhật hay thư báo đạt mốc điểm nữa. Thư về đơn hàng và tài khoản vẫn được gửi.</p>
                <form method="POST" action="{{ request()->fullUrl() }}">
                    @csrf
                    <button type="submit" class="nut nut-chinh">Ngừng nhận thư</button>
                </form>
            @endif
        </section>
    </main>
</x-layouts::cua-hang>

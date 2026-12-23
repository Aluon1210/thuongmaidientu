{{-- Ban in tem cuon 50x30 mm, moi trang mot tem. Bien: $ten (string), $dong (InTem::dong()). --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <title>Tem {{ $ten }}</title>
    <style>
        @page { size: 50mm 30mm; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; line-height: 1.15; color: #000; background: #fff; }
        .tem { width: 50mm; height: 30mm; padding: 1mm; overflow: hidden; display: flex; flex-direction: column; align-items: center; justify-content: space-between; text-align: center; break-after: page; }
        .tem:last-child { break-after: auto; }
        .ten { font-size: 7pt; max-height: 2.3em; overflow: hidden; }
        .phu { font-size: 6.5pt; max-width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .vach svg { display: block; width: 100%; height: 11mm; }
        .gia { font-size: 11pt; font-weight: bold; }
        @media screen {
            body { background: #e5e7eb; padding: 2mm 0; }
            .tem { background: #fff; margin: 0 auto 2mm; }
        }
    </style>
</head>
<body>
@foreach ($dong as $d)
    @for ($i = 0; $i < $d['so']; $i++)
        <div class="tem">
            <div class="ten">{{ $ten }}</div>
            <div class="phu">{{ $d['thuoc_tinh'] }}</div>
            <div class="vach" style="width: {{ $d['rong'] }}mm">{!! $d['svg'] !!}</div>
            <div class="phu">{{ $d['ma'] }}</div>
            <div class="gia">{{ $d['gia'] }}</div>
        </div>
    @endfor
@endforeach
</body>
</html>

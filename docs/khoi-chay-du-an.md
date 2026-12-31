# Khởi chạy dự án

Hướng dẫn cài và chạy dự án trên máy phát triển Windows. PHP và trang web chạy bằng Laravel Herd, các dịch vụ (cơ sở dữ liệu, bộ nhớ đệm, tìm kiếm, thư) chạy bằng Docker. Dự án **không dùng Apache và MySQL của XAMPP**, dù thư mục nằm trong `C:\xampp\htdocs`.

Chạy mọi lệnh trong **PowerShell** tại thư mục dự án. Trong Git Bash, lệnh `php` vẫn trỏ vào PHP của XAMPP.

## 1. Thành phần

| Thành phần | Vai trò |
|---|---|
| Laravel Herd | PHP từ 8.4.1 trở lên (cần `intl`, `redis`, `pdo_mysql`), Composer, và máy chủ web cho `http://khoinghiep.test` |
| Docker Desktop | Chạy các dịch vụ trong `docker-compose.yml`: MariaDB 11.8 (cổng 3306), Redis 7 (6379), Meilisearch (7700), Mailpit (1025 nhận thư, 8025 xem thư) |
| Node | Dựng tài nguyên giao diện bằng Vite |
| Git | Quản lý mã nguồn |

Mật khẩu trong `docker-compose.yml` chỉ dùng trên máy phát triển.

## 2. Cài lần đầu

1. Cài Herd (https://herd.laravel.com/windows), Docker Desktop, Node và Git. Mở Docker Desktop và đợi đến khi hiện Running.
2. Chạy kịch bản cài đặt. Kịch bản chạy lại bao nhiêu lần cũng được, bước nào xong sẽ bỏ qua. Nó kiểm tra công cụ, cài thư viện PHP, tạo `.env`, bật dịch vụ Docker, tạo bảng, dựng giao diện và gắn tên miền `khoinghiep.test`:

   ```powershell
   powershell -ExecutionPolicy Bypass -File .\scripts\setup-dev.ps1
   ```

3. Tạo dữ liệu mẫu (vai trò, cây tổ chức, tài khoản thử, sản phẩm và tồn kho mẫu). Chạy lại vẫn an toàn, không tạo trùng:

   ```powershell
   php artisan migrate --seed
   ```

Tài khoản mẫu chỉ được tạo khi `APP_ENV=local`, ví dụ `chu@example.com` (chủ doanh nghiệp), `thungan.a01@example.com` (thu ngân). Danh sách đầy đủ và mật khẩu chung nằm trong `database/seeders/DemoOrgSeeder.php`.

## 3. Mỗi lần làm việc

**Bộ dữ liệu vận hành lớn (tùy chọn, chỉ máy phát triển):** 200 sản phẩm có ảnh, 100 khách, nhân viên 5 cửa hàng, phiếu nhập và chuyển kho, 300 đơn mua, 20 đơn trả, 30 phiếu bảo hành. Đặt `DU_LIEU_MAU_MAT_KHAU` (từ 8 ký tự) trong `.env`, sao lưu cơ sở dữ liệu, rồi chạy (khoảng 2–3 phút):

```
php artisan db:seed --class=DuLieuMauBanHangSeeder
```

Khách đăng nhập bằng `user1@example.test` đến `user100@example.test`; email nhân viên, vai trò và liên kết chứng từ nằm trong `storage/app/private/du-lieu-mau/ban-ke.json`. Không gửi thư thật. Chạy lại chỉ làm tiếp bước còn thiếu, không tạo trùng. Muốn gỡ thì khôi phục bản sao lưu trước khi chạy.

Sáu tài khoản của nhóm dự án được tạo bởi `TaiKhoanDuAnSeeder` sau `DemoOrgSeeder` khi chạy dữ liệu mẫu trên máy phát triển. Email và mật khẩu chung **chỉ nằm trong `.env`**, không ghi vào mã hay tài liệu vì kho mã công khai:

- `TAI_KHOAN_DU_AN_EMAIL`: sáu email cách nhau dấu phẩy, đúng thứ tự trong bảng.
- `TAI_KHOAN_DU_AN_MAT_KHAU`: mật khẩu chung.

Để trống một trong hai thì không tạo tài khoản nào.

| Thứ tự | Vai trò và phạm vi |
|---|---|
| 1 | Chủ doanh nghiệp, toàn hệ thống |
| 2 | Quản lý khu vực Miền Trung, mã B-MT |
| 3 | Quản lý cửa hàng B01 – Đà Nẵng |
| 4, 5, 6 | Thu ngân tại B01 |

Khi đã có đơn vị và vai trò, chạy `php artisan db:seed --class=TaiKhoanDuAnSeeder` để tạo hoặc cập nhật riêng sáu tài khoản. Lệnh này đặt lại mật khẩu chung, tên, trạng thái hoạt động và bổ sung phân công, giữ các phân công đã có. Không chạy bộ dữ liệu này trên môi trường triển khai thật.

1. Mở Docker Desktop, rồi bật các dịch vụ:

   ```powershell
   docker compose up -d --wait
   ```

2. Mở Herd. Herd tự phục vụ `http://khoinghiep.test`.
3. Khi sửa giao diện (CSS, JS, Blade), chạy thêm ở một cửa sổ khác để trang tự cập nhật:

   ```powershell
   npm run dev
   ```

Dừng các dịch vụ Docker khi không dùng:

```powershell
docker compose stop
```

### Mở từ điện thoại, máy khác cùng mạng LAN

Chạy `composer dev`: lệnh này bật máy chủ PHP (`php artisan serve`), hàng đợi và Vite, cả hai máy chủ đều nhận kết nối từ mạng LAN.

1. Xem địa chỉ Wi-Fi của máy bằng `ipconfig`, ví dụ `192.168.1.125`.
2. Trên điện thoại hoặc máy khác cùng Wi-Fi, mở `http://192.168.1.125:8000` (trang quản trị: `/admin`). Tên `khoinghiep.test` chỉ dùng được trên chính máy này.
3. Lần đầu, Windows hỏi có cho `php.exe` và `node.exe` nhận kết nối không: chọn **Mạng riêng (Private)**. Nếu đã lỡ chặn, mở lại trong *Tường lửa Windows → Cho phép ứng dụng*.
4. Muốn mã QR "Quét bằng điện thoại" dẫn đúng máy, mở màn Bán hàng trên máy tính bằng địa chỉ LAN ở bước 2, không dùng `khoinghiep.test`.

Vite tự lấy địa chỉ LAN (ưu tiên `192.168.x`, `10.x`) để điện thoại nạp được giao diện. Trình duyệt chỉ cho mở camera trên HTTPS; qua `http://` địa chỉ LAN thì chỉ Chrome Android mở được, sau khi thêm địa chỉ vào `chrome://flags` mục *Insecure origins treated as secure*.

### Dịch tự động (tùy chọn)

Bộ chọn ngôn ngữ dùng LibreTranslate `v1.11.0` chạy trên máy, nhóm Docker riêng `dich`, nên `docker compose up` thường không bật nó.

- Bật: `docker compose --profile dich up -d libretranslate`. Lần đầu tải 15 ngôn ngữ, khoảng 3,0 GB, mất vài phút; `/health` trả `{"status":"ok"}` là xong.
- Dừng riêng: `docker compose stop libretranslate`. Mô hình nằm ở ổ `dich-models`, dừng hay xóa dịch vụ vẫn còn; chỉ `docker compose down -v` mới xóa.
- Bật cho trang web: đặt `NGON_NGU_BAT=true` trong `.env`. Để `false` là tắt hẳn, trang chỉ hiện tiếng Việt và không gọi mạng. `NGON_NGU_DIA_CHI` chỉ nhận địa chỉ nội bộ (`localhost`, `libretranslate` hoặc IP riêng); địa chỉ công cộng bị từ chối.
- Đo ngày 27/12/2026: dịch vụ dùng khoảng 2,3 GB RAM khi đã nạp mô hình; mỗi đợt hai câu mất 1–9 giây tùy ngôn ngữ (chậm nhất tiếng Indonesia). Máy 16 GB đang chạy nhiều phiên thì nên tắt khi không thử.
- Bộ dịch đọc sai số tiền (`199.000đ` thành `19`). Trình duyệt tách số, tiền, mã, email, đường dẫn ra trước khi gửi; vùng nào cần giữ nguyên thêm `translate="no"` hoặc `data-dinh-danh`. Cột và mục Filament có tên như `name`, `*.name`, `so_dien_thoai`, `email`, `dia_chi*`, `ma_*`, `so_seri` tự được đánh dấu (`AppServiceProvider::COT_GIU_NGUYEN`); cột `ten` của khách hàng, nhà cung cấp đánh dấu riêng vì sản phẩm cũng dùng tên cột này.

**Nơi nạp bộ chọn.** Tài nguyên (`partials/ngon-ngu.blade.php`: thẻ `meta` cấu hình và `resources/js/ngon-ngu.js`) và bộ chọn (`components/chon-ngon-ngu.blade.php`) chỉ xuất hiện khi `NGON_NGU_BAT=true`. Kiểm thử `NgonNguTichHopTest` giữ mỗi điểm vào nạp đúng một lần.

| Loại trang | Tài nguyên | Bộ chọn |
|---|---|---|
| Cửa hàng, tin tức, tài khoản khách (`layouts/cua-hang`) | `layouts/cua-hang.blade.php` | `components/dau-trang.blade.php` |
| Đăng nhập, đăng ký, quên mật khẩu (`layouts/auth/simple`) | `layouts/auth/simple.blade.php` | cùng tệp |
| Cài đặt tài khoản (`layouts/app/sidebar`) | `partials/head.blade.php` | `layouts/app/sidebar.blade.php` |
| Trang quản trị Filament | móc `HEAD_END` trong `AdminPanelProvider` | móc `USER_MENU_BEFORE` |

Hóa đơn in (`filament/hoa-don.blade.php`) cố ý không nạp: hóa đơn luôn là tiếng Việt. Trang mới phải dùng một trong các bố cục trên. `layouts/auth/card`, `layouts/auth/split` có nạp tài nguyên nhưng không có bộ chọn; hiện không trang nào dùng, dùng thì thêm `<x-chon-ngon-ngu />`.

**Bảng dịch chữ giao diện.** Mỗi ngôn ngữ một tệp `lang/giao-dien/<mã>.json` (mã như trong `config/ngon-ngu.php`, ví dụ `en.json`, `zh-Hant.json`). Tệp là một đối tượng JSON phẳng: khóa là chữ tiếng Việt đúng như hiện trên trang, đã gộp nhiều khoảng trắng thành một và bỏ khoảng trắng đầu cuối; giá trị là bản dịch, không rỗng, không lồng đối tượng. Ví dụ `{"Giỏ hàng": "Cart", "Thêm vào giỏ": "Add to cart"}`. Trình duyệt lấy qua `GET /ngon-ngu/bang/<mã>`; tệp sai định dạng làm đường dẫn báo lỗi `500`. Khóa phải đúng bằng một phần chữ sau khi trang tách số, mã, tiền (ví dụ khóa "Thuộc tính", không phải "Thuộc tính 1"); kiểm thử `tests/JavaScript/ngon-ngu.test.mjs` báo khóa nào không bao giờ khớp và kiểm tra các tệp có cùng bộ khóa với `en.json`, trừ `lo.json`. Tiếng Lào (`lo`) chỉ dịch tay chữ của trang bán hàng và khai `'dich_may' => false` trong `config/ngon-ngu.php`: chữ thiếu hiện tiếng Việt, không bao giờ gọi bộ dịch.

**Tìm chữ còn thiếu bảng.** Bật dịch, mở trang cần kiểm, mở bảng điều khiển của trình duyệt và chạy `await __khoiNghiepNgonNgu.thieuBang('en')`. Kết quả là các chữ ngắn (dưới 8 âm tiết) tiếng Việt trên trang, kể cả chữ đang ẩn, chưa có trong bảng của ngôn ngữ đó; không gửi gì lên máy chủ. Bỏ qua tên riêng, tên sản phẩm, tên tỉnh; thêm chữ giao diện vào cả 14 tệp.

**Thêm vùng giữ nguyên.** Bộ dịch chỉ đổi chữ hiển thị, không đụng giá trị ô nhập, `textarea`, vùng soạn thảo, `code`, `pre`, logo, ảnh đại diện Filament. Khi xuất họ tên, tên đơn vị, tên thương hiệu, email, số điện thoại, địa chỉ, sê-ri, mã:

- Cả phần tử chỉ chứa giá trị: thêm thuộc tính, ví dụ `<b translate="no">{{ $khach->ten }}</b>`.
- Giá trị nằm giữa câu: bọc riêng giá trị để phần chữ vẫn dịch được, ví dụ `Còn ở <span translate="no">{{ $cuaHang->name }}</span>`.
- Thuộc tính `aria-label`, `title`, `alt` được dịch cả câu, không bọc được: đưa tên vào chữ ẩn trong phần tử (`<span class="an-chu"> đến <span translate="no">…</span></span>`) thay cho `aria-label`.
- Tiêu đề Filament dựng bằng chuỗi: dùng `HtmlString` có `<span translate="no">` quanh `e($ten)`.
- Cột Filament mới có tên ngoài quy tắc chung: thêm `->extraAttributes(['translate' => 'no'])`.
- Số, tiền (`₫`, `đ`), phần trăm, đơn vị đo liền số, mã dạng `DH000123`, email, đường dẫn tự được giữ, không cần đánh dấu.

## 4. Địa chỉ

| Trang | Địa chỉ |
|---|---|
| Trang web | http://khoinghiep.test |
| Trang quản trị | http://khoinghiep.test/admin |
| Từ máy khác cùng mạng LAN (khi chạy `composer dev`) | http://<địa chỉ Wi-Fi của máy>:8000 |
| Hộp thư thử (Mailpit) | http://localhost:8025 |
| Meilisearch | http://localhost:7700 |

## 5. Kiểm tra trước khi lưu phiên bản

Chức năng **Nội dung → Bài viết** có bộ soạn kéo thả và SEO; cách sử dụng, kiểm thử và nâng cấp cơ sở dữ liệu tại [Soạn bài viết và SEO](bai-viet.md). Phần JavaScript/CSS của bộ soạn được dựng cùng `npm run build`, không cần sửa hoặc xuất bản lại tệp trong `vendor`.

Bộ kiểm tra chung gồm Pint, PHPStan/Larastan và PHPUnit:

```powershell
composer ci:check
```

Pint báo lỗi định dạng thì để nó tự sửa:

```powershell
composer lint
```

Đổi tài nguyên giao diện hoặc cấu hình Vite thì dựng lại:

```powershell
npm run build
```

## 6. Xử lý sự cố

| Triệu chứng | Nguyên nhân | Cách xử lý |
|---|---|---|
| `khoinghiep.test` hiện trang của XAMPP hoặc WordPress, hoặc báo 404 với `Server: Apache` | Apache của XAMPP (dịch vụ `Apache2.4`) chiếm cổng 80 | Tắt dịch vụ và chuyển sang chạy tay (lệnh 6.1), rồi `herd restart` |
| `Access denied for user 'khoinghiep'` | MySQL của XAMPP (dịch vụ `mysql`) chiếm cổng 3306, MariaDB trong Docker không mở được cổng | Tắt dịch vụ (lệnh 6.1), rồi tạo lại container MariaDB (lệnh 6.2). Dữ liệu nằm trong volume nên không mất |
| `Composer detected issues in your platform ... >= 8.4.1` | Lệnh `php` trỏ vào PHP 8.2 của XAMPP | Trong biến môi trường Path, đưa `%USERPROFILE%\.config\herd\bin` lên trước `C:\xampp\php` (hoặc xóa `C:\xampp\php`), rồi mở cửa sổ PowerShell mới |
| `khoinghiep.test` không kết nối được | Herd chưa chạy | Mở Herd, hoặc `herd restart` |
| Ảnh sản phẩm tải lên được nhưng không hiện | Thiếu liên kết `public/storage` | `php artisan storage:link` |
| Khung tải ảnh ghi tối đa 2 MB thay vì 5 MB | PHP giới hạn dung lượng tải lên (`upload_max_filesize`) | Tìm tệp `php.ini` bằng `php --ini`, đặt `upload_max_filesize = 5M`, rồi `herd restart` |
| Pint báo lỗi `bootstrap/providers.php` sau khi cài gói | Laravel ghi tên lớp đầy đủ khi tự thêm nhà cung cấp dịch vụ | `composer lint` |

**6.1.** Tắt Apache và MySQL của XAMPP, không cho tự bật khi khởi động máy (PowerShell mở bằng quyền quản trị):

```powershell
Stop-Service Apache2.4, mysql; Set-Service Apache2.4 -StartupType Manual; Set-Service mysql -StartupType Manual
```

**6.2.** Tạo lại container MariaDB để mở cổng 3306, rồi kiểm tra:

```powershell
docker compose up -d --force-recreate --wait mariadb
```

```powershell
docker port khoinghiep-mariadb-1
```

Kết quả đúng là `3306/tcp -> 127.0.0.1:3306`.

## 7. Ảnh sản phẩm trên máy chủ thật

- Chạy một lần `php artisan storage:link`, nếu không ảnh tải lên sẽ không hiện.
- Đặt `APP_URL` đúng tên miền thật, vì địa chỉ ảnh được ghép từ giá trị này.
- Đặt `upload_max_filesize` của PHP từ 5M trở lên (`post_max_size` lớn hơn mức đó).
- Ảnh nằm ở thư mục `storage/app/public`, không nằm trong cơ sở dữ liệu. Bản sao lưu theo `config/backup.php` đã gồm thư mục này; nếu sao lưu bằng cách khác thì nhớ lấy cả thư mục đó.

## 8. Sao lưu và khôi phục (VH-02)

### Sao lưu gồm gì, chạy lúc nào

- Mỗi ngày (cần `php artisan schedule:run` chạy mỗi phút), theo giờ Việt Nam: 01:00 dọn bản cũ, 01:30 sao lưu, 03:00 kiểm tra. Một tệp `.zip` gồm bản xuất cơ sở dữ liệu (`db-dumps/`) và ảnh tải lên (`storage/app/public`).
- Không gồm `.env`, `APP_KEY`, mã nguồn (đã ở Git), `vendor`, `node_modules`.
- Luôn lưu trên máy ở `storage/app/private/khoinghiep`. Điền `SAO_LUU_*` trong `.env` thì lưu thêm một bản ở nơi lưu trữ tương thích S3, nên là nhà cung cấp khác với máy chủ.
- Bản sao lưu mới nhất quá 1 ngày, quá 5000 MB hoặc không kết nối được ở bất kỳ nơi nào thì người trực (`NGUOI_TRUC_EMAIL`) nhận thư.
- Máy chủ cần có lệnh `mariadb-dump` (gói `mariadb-client`); nằm ngoài `PATH` thì ghi thư mục chứa nó vào `DB_DUMP_PATH`.

### Cất `APP_KEY` và mật khẩu sao lưu

Số CCCD trong cơ sở dữ liệu được mã hóa bằng `APP_KEY`. **Mất `APP_KEY` thì không đọc lại được**, dù còn bản sao lưu. Tệp `.zip` được mã hóa bằng `BACKUP_ARCHIVE_PASSWORD`; mất mật khẩu thì không mở được tệp.

Chủ cất cả hai giá trị ngoài máy chủ và ngoài nơi lưu bản sao lưu: trong trình quản lý mật khẩu của chủ, kèm một bản giấy cất nơi an toàn. Đổi giá trị nào thì cập nhật cả hai chỗ, và giữ giá trị cũ cho các bản sao lưu cũ.

### Đặt nơi lưu trữ (làm một lần)

1. Tạo thùng chứa **riêng tư** và một khóa truy cập chỉ có quyền trên thùng đó.
2. Ghi vào `.env` trên máy chủ: `SAO_LUU_KEY`, `SAO_LUU_SECRET`, `SAO_LUU_BUCKET`, `SAO_LUU_REGION`, `SAO_LUU_ENDPOINT` (địa chỉ S3 của nhà cung cấp), `SAO_LUU_PATH_STYLE=true` nếu nhà cung cấp yêu cầu, và `BACKUP_ARCHIVE_PASSWORD`. Chạy `php artisan config:clear` (hoặc `config:cache` nếu đang dùng).
3. Chạy `php artisan backup:run`, rồi `php artisan backup:list`: cả `local` và `sao_luu` phải có bản mới và ở trạng thái khỏe.

### Khôi phục lên máy khác

1. Cài máy theo mục 1 và 2 (hoặc tài liệu máy chủ), **chưa** chạy dữ liệu mẫu. Trong `.env` ghi đúng `APP_KEY` cũ, `BACKUP_ARCHIVE_PASSWORD`, `SAO_LUU_*` và thông tin cơ sở dữ liệu mới. Không chạy `php artisan key:generate`.
2. Tải bản mới nhất (hoặc tải bằng trang quản lý của nhà cung cấp):

   ```powershell
   php artisan tinker --execute "file_put_contents('sao-luu.zip', Storage::disk('sao_luu')->readStream(collect(Storage::disk('sao_luu')->files('khoinghiep'))->sort()->last()));"
   ```

3. Giải nén. Lệnh đứng chờ: gõ mật khẩu sao lưu rồi nhấn Enter.

   ```powershell
   php -r '$z = new ZipArchive; ($z->open($argv[1]) === true && $z->setPassword(trim(fgets(STDIN))) && $z->extractTo($argv[2])) or exit(1);' sao-luu.zip khoi-phuc
   ```

4. Nạp cơ sở dữ liệu. **Lệnh này ghi đè các bảng đang có**, kiểm tra kỹ tên máy và tên cơ sở dữ liệu trước khi chạy. Trên máy chủ Linux:

   ```bash
   mariadb -h <máy> -u <người dùng> -p <cơ sở dữ liệu> < khoi-phuc/db-dumps/mariadb-khoinghiep.sql
   ```

   MariaDB chạy trong Docker (PowerShell; không dùng `Get-Content | docker exec` vì hỏng chữ có dấu):

   ```powershell
   docker cp khoi-phuc/db-dumps/mariadb-khoinghiep.sql <tên container>:/tmp/khoi-phuc.sql
   ```

   ```powershell
   docker exec <tên container> sh -c 'mariadb -uroot -p$MARIADB_ROOT_PASSWORD khoinghiep < /tmp/khoi-phuc.sql'
   ```

5. Chép nội dung `khoi-phuc/storage/app/public` vào `storage/app/public`, rồi chạy `php artisan storage:link`, `php artisan optimize:clear` và `php artisan queue:restart`.
6. Kiểm tra: đăng nhập trang quản trị, mở hồ sơ một nhân viên có CCCD (đọc được là đúng `APP_KEY`), mở một sản phẩm có ảnh.
7. Xóa `sao-luu.zip`, thư mục `khoi-phuc` và `/tmp/khoi-phuc.sql`: chúng chứa dữ liệu khách hàng và nhân viên.

### Kết quả khôi phục thử

Ngày 28/12/2026, trên máy phát triển, giữa hai MariaDB 11.8 tạm trong Docker với dữ liệu mẫu nhỏ (60 bảng, 10 tài khoản, 1 ảnh): sao lưu khoảng 3 giây; khôi phục từ lúc tạo MariaDB trống đến lúc kiểm xong **13 giây**. Đăng nhập được, đọc đúng CCCD với cùng `APP_KEY` (khóa khác thì không đọc được), mở được ảnh.

Chưa đo: thời gian dựng máy chủ, tải tệp từ nơi lưu trữ thật và dữ liệu thật. Khi có máy chủ (VH-01) và nơi lưu trữ (QĐ-17), khôi phục thử lại và ghi số phút vào đây.

## 9. Triển khai lên máy chủ thật (VH-01)

Lệnh dưới đây viết cho Ubuntu/Debian, **chưa chạy thử trên máy chủ thật** (chờ QĐ-17 chọn máy và tên miền). Bản phân phối khác thì đổi tên gói. Thay `ten-mien-cua-ban.vn`, `<người triển khai>` (tài khoản SSH có `sudo`) và `<địa chỉ kho mã>`. Mật khẩu và khóa chỉ ghi trên máy chủ, không đưa vào kho mã.

Ba tệp mẫu nằm trong `deploy/`: `nginx-khoinghiep.conf`, `khoinghiep-hang-doi.service`, `khoinghiep-lich.cron`. Đường dẫn trong mẫu là `/var/www/khoinghiep`, PHP 8.4.

### 9.1. Cài phần mềm

- PHP **từ 8.4.1** (`php -v`; bản phân phối cũ hơn thì thêm kho gói PHP của Ondřej Surý) với `php8.4-fpm php8.4-cli php8.4-mysql php8.4-redis php8.4-intl php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-gd php8.4-bcmath`.
- MariaDB **11.8** (bản đang dùng khi phát triển; lấy từ kho gói của MariaDB) kèm `mariadb-client`, Redis, nginx, Composer, Node 22, Git, `cron`, `certbot python3-certbot-nginx`.
- Trong `php.ini` của FPM: `upload_max_filesize = 8M`, `post_max_size = 10M`, `display_errors = Off`.
- Cũng trong `php.ini` của FPM, mở rộng OPcache: `opcache.enable = 1`, `opcache.memory_consumption = 256`, `opcache.interned_strings_buffer = 32`, `opcache.max_accelerated_files = 50000`, `opcache.validate_timestamps = 0`. Mức mặc định chỉ giữ 10.000 tệp, trong khi kho mã có khoảng 24.000 tệp PHP (đếm ngày 30/12/2026, tính cả gói chỉ dùng khi phát triển). Đầy chỗ thì PHP dịch lại mã ở mỗi yêu cầu: đo trên máy phát triển, trang bán hàng mất 0,7 giây, cho đủ chỗ thì còn 0,12–0,15 giây. Vì đã tắt kiểm tra tệp đổi (`validate_timestamps = 0`), mỗi lần cập nhật mã phải nạp lại FPM (mục 9.7), nếu không trang vẫn chạy mã cũ.
- Tường lửa chỉ mở cổng SSH, 80 và 443. MariaDB và Redis chỉ nghe `127.0.0.1` (mặc định, giữ nguyên).

Sau khi cài, cho các dịch vụ tự chạy khi khởi động máy:

```bash
sudo systemctl enable --now nginx php8.4-fpm mariadb redis-server cron
```

Tạo cơ sở dữ liệu (gõ trong `sudo mariadb`, thay mật khẩu bằng chuỗi ngẫu nhiên dài):

```sql
CREATE DATABASE khoinghiep CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'khoinghiep'@'localhost' IDENTIFIED BY '<mật khẩu>';
GRANT ALL PRIVILEGES ON khoinghiep.* TO 'khoinghiep'@'localhost';
```

Quay lui: chưa có dữ liệu thì xóa máy chủ và làm lại.

### 9.2. Lấy mã, tệp `.env` và quyền thư mục

Người triển khai sở hữu mã; `www-data` (máy chủ web, hàng đợi, lịch) chỉ ghi được vào `storage` và `bootstrap/cache`.

```bash
sudo usermod -aG www-data <người triển khai>   # đăng xuất rồi đăng nhập lại
sudo install -d -o <người triển khai> -g www-data /var/www/khoinghiep
git clone <địa chỉ kho mã> /var/www/khoinghiep && cd /var/www/khoinghiep
cp .env.example .env
sudo chgrp -R www-data .env storage bootstrap/cache
sudo chmod 640 .env
sudo chmod -R ug+rwX storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod g+s {} +
```

Sửa `.env` cho bản thật (các dòng khác giữ theo `.env.example`; phần thư xem chú thích trong tệp đó, sao lưu xem mục 8):

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://ten-mien-cua-ban.vn
LOG_STACK=daily
LOG_LEVEL=warning
DB_PASSWORD=<mật khẩu ở bước 9.1>
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=redis
CACHE_STORE=redis
SESSION_DRIVER=redis
NGUOI_TRUC_EMAIL=<email người trực>
```

Xóa giá trị thử của `MEILISEARCH_KEY`, để trống `TAI_KHOAN_DU_AN_*`. `HOA_DON_DIEN_TU_DRIVER=gia_lap` **không phát hành hóa đơn điện tử thật**; đổi khi đã có hợp đồng bên truyền.

`TRUSTED_PROXIES`: để trống nếu khách gọi thẳng vào nginx như tệp mẫu; nếu phía trước còn bộ cân bằng tải, CDN hay nginx `proxy_pass`, điền địa chỉ hoặc dải CIDR của chúng (cách nhau dấu phẩy, không dùng `*`; lớp đó phải chuyển tiếp tên miền trong `Host`), nếu không mọi khách bị tính chung một địa chỉ.

### 9.3. Cài lần đầu

```bash
umask 002
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan key:generate      # CHỈ lần đầu; khôi phục từ bản sao lưu thì dùng APP_KEY cũ
php artisan storage:link
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan db:seed --force
sudo -u www-data php artisan optimize
sudo -u www-data php artisan filament:optimize
```

Ở `production`, `db:seed` chỉ tạo vai trò, không tạo dữ liệu mẫu và chưa bật nhận đơn trực tuyến. Cất `APP_KEY` ngay theo mục 8.

Tạo tài khoản chủ (đơn vị gốc `id = 1` đã được tạo sẵn khi tạo bảng). Lệnh thứ nhất hỏi tên, email, mật khẩu và in ra `id` người dùng, hoặc xem trong bảng `users`:

```bash
sudo -u www-data php artisan make:filament-user
sudo -u www-data php artisan shield:super-admin --user=<id người dùng> --tenant=1 --panel=admin
```

Quay lui: chưa có dữ liệu thật thì xóa cơ sở dữ liệu, tạo lại theo 9.1 và chạy lại.

### 9.4. Web và HTTPS

Trỏ bản ghi A của tên miền về máy chủ trước, rồi:

```bash
sudo cp deploy/nginx-khoinghiep.conf /etc/nginx/sites-available/khoinghiep
sudo nano /etc/nginx/sites-available/khoinghiep   # thay tên miền
sudo ln -s /etc/nginx/sites-available/khoinghiep /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d ten-mien-cua-ban.vn --redirect
sudo certbot renew --dry-run
```

Qua HTTPS, trang tự gửi `Strict-Transport-Security` một năm, gồm cả tên miền con: tên miền con nào còn chạy HTTP sẽ không mở được trên trình duyệt đã vào trang.

Quay lui: `sudo rm /etc/nginx/sites-enabled/khoinghiep && sudo systemctl reload nginx`.

### 9.5. Hàng đợi và lịch chạy tự động

```bash
sudo cp deploy/khoinghiep-hang-doi.service /etc/systemd/system/
sudo systemctl daemon-reload && sudo systemctl enable --now khoinghiep-hang-doi
sudo install -m 644 deploy/khoinghiep-lich.cron /etc/cron.d/khoinghiep
```

Kiểm tra: `systemctl status khoinghiep-hang-doi` báo `active (running)`; `sudo -u www-data php artisan schedule:list` liệt kê các việc.

Dọn nhật ký hoạt động (VH-13): 02:00 giờ Việt Nam mỗi ngày, `activitylog:clean --force` xóa bản ghi quá `clean_after_days` trong `config/activitylog.php` (365 ngày). Lệnh lỗi thì người trực nhận thư (VH-04). Chạy tay trên máy chủ thật cũng cần `--force`; bản đã xóa chỉ còn trong bản sao lưu.

Quay lui: `sudo systemctl disable --now khoinghiep-hang-doi && sudo rm /etc/cron.d/khoinghiep`.

### 9.6. Nghiệm thu

1. Tự kiểm tra, phải báo `Đạt`. Chạy bằng `www-data` để phần quyền thư mục đúng:

   ```bash
   sudo -u www-data php artisan he-thong:kiem-tra-truoc-khi-chay
   ```

2. Mở `https://ten-mien-cua-ban.vn` và `/admin`, đăng nhập, tải thử một ảnh sản phẩm; trang quản trị → Cài đặt → Gửi thư thử.
3. Thử lỗi 500 (khi chưa bán thật): `sudo systemctl stop mariadb`, mở trang chủ, chỉ được thấy trang lỗi chung, không có mã hay cấu hình; bật lại `sudo systemctl start mariadb`.
4. `sudo reboot`, rồi kiểm tra lại mục 1, `systemctl status khoinghiep-hang-doi` và `grep CRON /var/log/syslog | tail` (hoặc `journalctl -u cron`).
5. Chạy `sudo -u www-data php artisan backup:run`, rồi khôi phục thử theo mục 8.

### 9.7. Cập nhật bản mới và quay lui

Trước khi cập nhật, ghi lại phiên bản đang chạy và sao lưu:

```bash
cd /var/www/khoinghiep && umask 002
git rev-parse HEAD                              # ghi lại
sudo -u www-data php artisan backup:run
sudo -u www-data php artisan down
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan db:seed --force    # bổ sung quyền mới cho vai trò mẫu
sudo -u www-data php artisan optimize
sudo -u www-data php artisan filament:optimize
sudo systemctl reload php8.4-fpm                # OPcache không tự đọc mã mới (mục 9.1)
sudo -u www-data php artisan queue:restart
sudo -u www-data php artisan up
```

Quay lui khi bản mới hỏng:

1. `sudo -u www-data php artisan down`
2. `git checkout <phiên bản đã ghi>`, rồi chạy lại `composer install`, `npm ci && npm run build` như trên.
3. Nếu bản mới đã đổi cấu trúc dữ liệu: khôi phục cơ sở dữ liệu từ bản sao lưu vừa tạo (mục 8, bước 3–4). `migrate:rollback` **bị chặn ở `production`**. Dữ liệu phát sinh sau lúc sao lưu sẽ mất, nên giữ trang ở chế độ bảo trì cho tới khi kiểm xong bản mới.
4. `optimize`, nạp lại FPM, `queue:restart`, `up` như trên. Lần cập nhật sau chạy `git checkout main` trước `git pull`.

## 10. Nạp công ty và cửa hàng trên máy chủ thật (VH-03)

1. Lập bảng trong Excel theo mẫu [cong-ty-mau.csv](../database/seeders/du-lieu/cong-ty-mau.csv), lưu dạng "CSV UTF-8" (phân cách bằng dấu phẩy). Cột: `ma,ten,loai,thuoc,tinh,dien_thoai,dia_chi,toa_do`; `loai` là `doanh_nghiep`, `chuoi`, `vung`, `tinh`, `cua_hang` hoặc `kho`. Dòng đầu là doanh nghiệp, mã `DN`. Đơn vị cha (`thuoc`) và tỉnh (`tinh`) khai ở dòng trên.
2. Chép tệp lên máy chủ thành `storage/app/cong-ty.csv`. Không đưa tệp này vào Git.
3. Chạy `php artisan migrate --seed --force`. Tệp sai thì lệnh báo số dòng và không ghi đơn vị nào: sửa rồi chạy lại.
4. Tạo tài khoản chủ: `php artisan make:filament-user`, rồi `php artisan shield:super-admin --user=<id> --tenant=<id đơn vị gốc>`.

Chỉ nạp khi chưa có đơn vị nào dưới doanh nghiệp. Sau đó mọi thay đổi làm trong `/admin`.

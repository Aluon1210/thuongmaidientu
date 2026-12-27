# Tiến độ triển khai ngày 26/12/2026

## Đã thực hiện

- Ghi phê duyệt thiết kế theo lời nhắn “thực hiên cho tôi”.
- Thêm dịch vụ LibreTranslate `v1.11.0`, nhóm Docker `dich`, cổng `127.0.0.1:5005`, nơi lưu mô hình riêng.
- Khởi động Docker đã cài bằng `docker desktop start`, rồi chạy `docker compose --profile dich up -d libretranslate`.
- Nhật ký dịch vụ xác nhận 15 ngôn ngữ, 30 mô hình. Thư mục mô hình khoảng 3,0 GB. Yêu cầu `/health` trả `{"status":"ok"}`. Chưa thử chất lượng và thời gian dịch từng ngôn ngữ.
- Thêm cấu hình, bộ xử lý dịch, xác thực đầu vào, bộ điều khiển, đường dẫn, giới hạn tần suất, giới hạn đồng thời và bộ nhớ đệm theo ngữ cảnh.
- Thêm bộ chọn vào cửa hàng, xác thực, tài khoản và Filament; thêm xử lý văn bản JavaScript, giữ bản gốc và phối hợp các điểm cập nhật Livewire.
- Tạo kiểm thử PHP và kiểm thử JavaScript. Chưa hoàn tất đánh dấu vùng định danh trên các màn hình hiện có và nghiệm thu trình duyệt thật.

## Kết quả đã có

| Kiểm tra | Kết quả |
| --- | --- |
| `docker compose --profile dich config --quiet` | Đạt |
| `npm run build` | Đạt; có cảnh báo thư viện phông tùy chọn sẵn có |
| `node --test tests/JavaScript/ngon-ngu.test.mjs` | 3 kiểm thử đạt |
| `php vendor/bin/phpstan analyse --memory-limit=1G --no-progress` | Lần chạy cuối báo đạt, 0 lỗi |
| `php artisan test --compact --filter=NgonNguTest` | Chưa chạy được tới kiểm thử: cấu hình thư hiện có gây lỗi khởi động |

## Vướng mắc còn lại

Ban đầu `.env` có giá trị `MAIL_PASSWORD` chứa khoảng trắng nhưng thiếu dấu nháy. Đã thêm dấu nháy, giữ nguyên giá trị và không đưa giá trị vào hồ sơ. Sau đó ứng dụng bị thư viện sao lưu từ chối một cấu hình địa chỉ email ở dạng tên kèm địa chỉ trong ngoặc nhọn; cần xác định và sửa đúng cấu hình trước khi kiểm thử tiếp.

Bộ duyệt tự động của công cụ sau đó báo không gian làm việc hết tín dụng, nên lệnh đọc cấu hình thư và kiểm tra các vùng định danh không được thực hiện. Đây là lỗi không thể hoàn tất việc duyệt lệnh, không phải kết luận lệnh không an toàn. Không thử vượt qua kiểm tra này. Cần khôi phục tín dụng công cụ để tiếp tục thực thi và kiểm chứng.

Tính năng có cấu hình mặc định tắt. Chưa đặt `NGON_NGU_BAT=true` trong `.env`; chưa tuyên bố hoàn thành, chưa lưu trữ hồ sơ và chưa triển khai lên máy chủ thật. Dịch vụ LibreTranslate cục bộ đã khởi động vẫn đang chạy.

## Phần cần tiếp tục

1. Xác định và sửa định dạng cấu hình email đang chặn khởi động, không in thông tin bí mật.
2. Chạy kiểm thử PHP mới và sửa lỗi thực tế; hoàn thiện đánh dấu các vùng dữ liệu cần giữ nguyên.
3. Thử dịch thật cho từng ngôn ngữ, đo thời gian và tài nguyên; hoàn thiện tài liệu vận hành và hợp đồng.
4. Kiểm tra giao diện thật, các cập nhật Livewire, quyền theo đơn vị và biểu mẫu đang nhập; sửa các lỗi phát hiện.
5. Chạy bộ kiểm tra chung, cập nhật tiến độ đúng bằng chứng và chỉ bật tính năng khi nghiệm thu đạt.

# Tiến độ ngày 27/12/2026

- Lỗi khởi động do cấu hình thư đã hết; `php artisan test --filter=NgonNguTest` chạy được.
- Hai bài trượt do bài kiểm thử: giả lập trong `setUp` khớp trước giả lập riêng. Thêm hàm `giaLap()` thay toàn bộ giả lập. Kết quả 16/16 đạt, 56 khẳng định.
- Dịch thật Việt → 14 ngôn ngữ đều trả kết quả, mỗi đợt hai câu 1,1–8,9 giây; dịch vụ dùng 2,3 GB RAM. Chất lượng câu ngắn còn kém (tiếng Đức giữ nguyên tiếng Anh, tiếng Trung giản thể sai nghĩa "giỏ hàng").
- Bộ dịch làm hỏng số tiền (`199.000đ` thành `19`). Phát hiện bộ tách JS để chữ `đ` lọt ra gửi dịch vì `\b` của JavaScript chỉ tính chữ ASCII; sửa thành `đ(?!\p{L})`, thêm kiểm thử. `node --test tests/JavaScript/` 4/4 đạt.
- Ghi tài liệu vận hành ở `docs/khoi-chay-du-an.md` và hợp đồng ở `docs/api-contract.md`.

## Bước tiếp (cũ)

Mục 3.2–3.5 và nhóm 4: đánh dấu vùng giữ nguyên trên các trang, thử trình duyệt thật, Livewire, quyền đơn vị. Cờ `NGON_NGU_BAT` vẫn tắt.

# Mục 3.3, ngày 27/12/2026

- Đánh dấu `translate="no"` ở 38 chỗ xuất họ tên, đơn vị, email, số điện thoại, địa chỉ, sê-ri, mã nhân viên, tên thương hiệu trên cửa hàng, tài khoản, xác thực và các trang Filament tự viết. Nhãn trợ năng có tên riêng chuyển thành chữ ẩn bên trong liên kết để phần chữ vẫn dịch được.
- Cột và mục Filament: quy tắc chung theo tên cột trong `AppServiceProvider`; cột `ten` của khách hàng và nhà cung cấp đánh dấu riêng.
- Bộ tách JS giữ thêm đơn vị đo đi liền số (`40mm`, `5000 mAh`, `128GB`) mà không nuốt chữ (`5 món`, `2 giờ`); bỏ qua thanh gỡ lỗi `.phpdebugbar`.
- Thử trên trình duyệt thật ở trang sản phẩm, nạp bản đã build, giả lập hai đường dẫn dịch trong trang (không bật cờ trong `.env` dùng chung): bốn ô nhập giữ nguyên giá trị; 0 vùng giữ nguyên bị dịch; không đoạn nào chứa số, tên cửa hàng hay đơn vị đo được gửi đi. Chưa thử trang quản trị trên trình duyệt vì chưa đăng nhập; thay bằng kiểm thử dựng bảng khách hàng.
- Kiểm thử: `NgonNguTest` 18/18, `KhachHangManHinhTest` 7/7, 20 nhóm cửa hàng, tài khoản, quầy, ca, chấm công, quyền đơn vị 177 bài và nhóm xác thực 20 bài đạt sau khi sửa ba bài tìm nguyên câu có tên đơn vị; `node --test tests/JavaScript/` 5/5; PHPStan trọn bộ 0 lỗi; Pint đạt; `npm run build` đạt.

## Bước tiếp (cũ)

Mục 3.2, 3.4, 3.5 và nhóm 4. Câu hỏi mở: tên sản phẩm (thường là thương hiệu và mẫu máy như "Apple Watch SE") hiện vẫn được dịch như nội dung dữ liệu.

# Mục 3.4, ngày 27/12/2026

Thử trên trình duyệt thật với bản đã build, giả lập hai đường dẫn dịch trong trang (có độ trễ 150–800 ms), không bật cờ trong `.env` dùng chung.

| Tình huống | Trước khi sửa | Sau khi sửa |
| --- | --- | --- |
| Đổi sắp xếp ở `/cua-hang` (cập nhật Livewire) | Khoảng 50 đoạn đã dịch chớp về tiếng Việt khoảng 300 ms; `morph.updating` chạy 352 lần, mỗi lần duyệt mọi bản ghi | Số đoạn chưa dịch trong vùng nhìn giữ nguyên suốt lượt cập nhật; 1 yêu cầu cho chữ mới |
| Trang đứng yên 2,5–3 giây sau khi dịch | 0 yêu cầu | 0 yêu cầu (không lặp dịch) |
| Chọn tiếng Pháp (trả chậm 800 ms) rồi quay về tiếng Việt ngay | — | Phản hồi đến muộn bị bỏ, trang giữ tiếng Việt, `lang="vi"` |
| Đổi Anh → Pháp | — | Không gửi bản tiếng Anh đi dịch; không còn chữ tiếng Anh; vùng đã dịch có `lang="fr"` |
| Mở hộp thoại "Giao đến" (Alpine) | — | Chữ trong hộp thoại được dịch |
| `wire:navigate` đăng nhập → đăng ký → quay lại, rồi chọn tiếng Việt | — | Cả hai trang được dịch; bản ghi không phình (9); chọn tiếng Việt khôi phục hết, không còn bản dịch trong bản chụp quay lại |

Đã sửa trong `resources/js/ngon-ngu.js`:

- Bỏ móc `morph.updating` (móc `morph` đã khôi phục cả thành phần trước khi so sánh); thêm `island.morph` và `island.morphed` cho cập nhật từng mảnh của Livewire 4.
- Sau `morphed` áp ngay bản dịch đã có (`applyCached`) rồi mới hẹn dịch phần mới.
- Bỏ `.so` khỏi danh sách bỏ qua: đây là lớp kiểu chữ số, nằm ở 17 chỗ có chữ ("56 sản phẩm", "Đã bán", "Trang 1/3"). Bộ tách đã giữ số, tiền, mã, ngày; thử lại thấy giá và số không bị gửi đi.

Kiểm thử: `node --test tests/JavaScript/` 5/5, `NgonNguTest` 18/18, `npm run build` đạt.

Chưa đánh dấu xong mục 3.4: chưa thử thông báo và hộp thoại của Filament trên trình duyệt vì trình duyệt chưa đăng nhập; chưa thử cập nhật từng mảnh (dự án chưa dùng island). Sẽ thử trong mục 4.2.

## Bước tiếp (cũ)

Thử thông báo, hộp thoại Filament khi có phiên đăng nhập; sau đó mục 3.2, 3.5 và nhóm 4. Câu hỏi mở: tên sản phẩm có giữ nguyên không.

# Mục 3.4 phần Filament, ngày 27/12/2026

Đăng nhập tài khoản thu ngân B01 trong trình duyệt của ứng dụng (tài khoản này không có quyền xem khách hàng nên thử ở Đơn trực tuyến và Ca làm). Không thao tác ghi dữ liệu.

| Tình huống | Kết quả |
| --- | --- |
| Bảng Đơn trực tuyến, bấm thẻ "Tất cả" | Không chữ nào chớp về tiếng Việt |
| Gõ ô tìm kiếm của bảng | Giá trị gõ giữ nguyên; chữ cũ không chớp; 3 đoạn chữ mới được dịch sau khoảng 0,3 giây; đứng yên 2,5 giây: 0 yêu cầu |
| Mở khung trượt "Thông báo" | Chữ trong khung được dịch |
| Thông báo Filament tạo bằng `FilamentNotification` | Chữ được dịch, giữ nguyên `DH000123` và `1.250.000 ₫`; không lặp dịch |

Lỗi tìm thấy và đã sửa:

- Ảnh đại diện Filament có `alt` "Ảnh đại diện của <tên người>" bị gửi dịch: thêm `.fi-avatar` vào danh sách bỏ qua.
- Tiêu đề khung "Mở ca ở <cửa hàng>" ở trang Ca làm dựng bằng nối chuỗi: chuyển sang `HtmlString` có `translate="no"` quanh tên; sửa ba khẳng định của `CaLamManHinhTest` tìm nguyên câu.

Còn lại, ngoài phạm vi 3.4: tên cửa hàng nối trong chuỗi PHP ở thông báo `ChuongQuay`, `XuLyDonHang`, `NhacKiemKe`, `ViewDonHang`, lý do ở `DonTrongCa` và lời báo vào làm ở trang tài khoản vẫn được dịch máy cùng câu. Đây là tên đơn vị, chỉ ảnh hưởng hiển thị.

Kiểm thử: `CaLamManHinhTest` 4/4, `NgonNguTest` 18/18, `node --test tests/JavaScript/` 5/5, `npm run build` đạt.

## Bước tiếp (cũ)

Mục 3.2, 3.5 và nhóm 4. Câu hỏi mở: tên sản phẩm có giữ nguyên không; có đánh dấu tên đơn vị trong các thông báo dựng bằng PHP không.

# Mục 3.2, ngày 27/12/2026

Đã sửa: bộ tách cắt đoạn dài đúng 900 ký tự nên có thể rơi giữa câu hoặc giữa từ. Nay cắt ở dấu kết câu gần nhất trong khung 900 ký tự, không có thì ở khoảng trắng, chỉ cắt cứng khi không tìm được chỗ sau ký tự thứ 300.

Kiểm thử tự động (`node --test tests/JavaScript/`, 8/8): đoạn dài cắt ở cuối câu và ở khoảng trắng, ghép lại nguyên văn kể cả chuỗi 2.000 ký tự liền; chữ giống HTML được gửi và ghép như chữ thường; nhãn trộn số giữ số và dấu cách hai bên; khoảng trắng; đường dẫn; email; mã.

Thử trên trình duyệt với khối nội dung chèn ngoài vùng Livewire ở `/cua-hang`, bộ dịch giả lập:

| Tình huống | Kết quả |
| --- | --- |
| Đoạn 2.500 ký tự | Chia 3 phần, mỗi phần kết thúc ở "khách hàng."; đoạn dài nhất gửi đi 854 ký tự |
| 80 nhãn khác nhau | 5 đợt, đợt lớn nhất 30 đoạn và 1.189 ký tự; dịch đủ 80 |
| Chữ lồng `<b>`, `<a>` | Từng nút chữ được dịch, thẻ và thuộc tính giữ nguyên, có `lang="en"` ở phần tử đã dịch trọn |
| Khoảng trắng, xuống dòng đầu cuối | Giữ nguyên |
| Bộ dịch trả `<img src=x onerror=...><b>…` | Hiện thành chữ, không thêm ảnh hay thẻ, không chạy mã |
| Đổi liên tục Pháp → Việt → Anh → Pháp → Anh → Việt → Pháp, mỗi phản hồi chậm 300 ms | Dừng ở tiếng Pháp, 80/80 nhãn tiếng Pháp, không còn chữ tiếng Anh, không dịch chồng, không gửi bản dịch đi dịch tiếp |
| Quay về tiếng Việt | HTML khối thử khớp từng ký tự với bản gốc, không còn thuộc tính `lang` thêm vào |

Ghi chú: nội dung chèn vào trong vùng Livewire bị Livewire thay khi thành phần cập nhật; đây là cách Livewire quản lý trang, không phải lỗi của bộ dịch.

## Bước tiếp (cũ)

Mục 3.5 và nhóm 4. Câu hỏi mở: tên sản phẩm có giữ nguyên không; có đánh dấu tên đơn vị trong các thông báo dựng bằng PHP không.

# Mục 3.5, ngày 27/12/2026

- Rà các bố cục: cửa hàng, tin tức, tài khoản khách dùng `layouts/cua-hang` và đều có `x-dau-trang` (11 trang); xác thực dùng `layouts/auth/simple`; cài đặt dùng `layouts/app/sidebar`; Filament nạp qua hai móc trong `AdminPanelProvider`. Hóa đơn in cố ý không nạp. `layouts/app/header`, `layouts/auth/card`, `layouts/auth/split` nạp tài nguyên nhưng không có bộ chọn và không trang nào dùng.
- Thêm `tests/Feature/NgonNguTichHopTest.php`: `/`, `/cua-hang`, `/login`, `/tai-khoan`, `/settings/profile`, `/admin` mỗi trang có đúng một thẻ cấu hình, một bộ chọn, một thẻ nạp `ngon-ngu.js`; tắt cờ thì không có gì. 2/2 đạt, 42 khẳng định.
- Ghi bảng nơi nạp và cách thêm vùng giữ nguyên vào `docs/khoi-chay-du-an.md`.

## Bước tiếp (cũ)

Nhóm 4 (nghiệm thu liên thông). Câu hỏi mở: tên sản phẩm có giữ nguyên không; có đánh dấu tên đơn vị trong các thông báo dựng bằng PHP không.

# Nhóm 4: dừng vì chất lượng dịch, ngày 27/12/2026

Theo lệnh chủ "Bật cờ đi", đặt `NGON_NGU_BAT=true` trong `.env`. `/ngon-ngu` báo sẵn sàng 15 ngôn ngữ. Ở 1280 × 800, bộ chọn mở đúng (tiếng Việt đầu, tên bản địa, mã ngắn); chọn English thì trang chủ dịch được.

Lỗi chặn: LibreTranslate `v1.11.0` dịch nhãn ngắn sai hàng loạt và bịa câu thông báo lỗi. Gọi thẳng `/translate`, nguồn `vi`:

| Chữ gốc | en | fr | ja | zh |
| --- | --- | --- | --- | --- |
| Điện thoại | Organisation | Organisation | 組織体制 | 日历 |
| Giỏ hàng | Row | Ligne | ログイン | 行 |
| Tài khoản | Account | Compte | パスワード | 账户 |
| Hết hàng | Out of line | Hors ligne | ラインアウト | 离诸行 |
| Phụ kiện | Appendix | Annexe | アレンデックス | 附 录 |
| Laptop, Chọn nơi giao | Could not initialise Bonobo | Impossible d'initialiser Bonobo | ボノボを初期化できない | 无法创建对象 |

Câu đầy đủ dịch tạm được, ví dụ "Trả tiền khi nhận hàng." → "Pay on receiving."; "Giá trên web là giá tại quầy, ở mọi cửa hàng." → "The price on the web is the price at the counter, at every store." Lỗi giống nhau ở mọi đích cho thấy mô hình đi qua tiếng Anh trung gian; câu "Bonobo" là câu có trong dữ liệu huấn luyện, không phải lỗi kết nối.

Không tiếp tục 4.1–4.5: cần chủ quyết hướng xử lý chất lượng trước khi nghiệm thu. Trình duyệt đã trả về tiếng Việt. Cờ vẫn bật theo lệnh chủ; mặc định người dùng vẫn thấy tiếng Việt cho tới khi tự chọn ngôn ngữ khác.

# Đo NLLB-200 600M, ngày 27/12/2026

Theo lệnh chủ "Đo NLLB-200". Môi trường riêng trong thư mục tạm của phiên (không thuộc dự án): `torch` bản CPU, `transformers`, mô hình chính thức `facebook/nllb-200-distilled-600M` (2,4 GB), 2 luồng như `LT_THREADS`, `num_beams=2`. Nạp mô hình 5,1 giây, bộ nhớ 2,85 GB. Mỗi lượt 16 nhãn mất 4–8 giây, 6 câu mất 5–7,5 giây (chậm hơn LibreTranslate).

So sánh nhãn sang tiếng Anh (✓ đúng nghĩa, ✗ sai):

| Chữ gốc | LibreTranslate | NLLB-200 600M |
| --- | --- | --- |
| Điện thoại | Organisation ✗ | The phone ✓ |
| Máy tính bảng | Table calculator ✗ | The tablet ✓ |
| Giỏ hàng | Row ✗ | The cart ✓ |
| Đăng nhập | Logon ✓ | I'm going in ✗ |
| Thêm vào giỏ | Add to basket ✓ | Put it in the cart ✓ |
| Mua ngay | Buy it now ✓ | Buy it now ✓ |
| Tài khoản | Account ✓ | Accounts ✓ |
| Tin tức | News ✓ | The News ✓ |
| Hết hàng | Out of line ✗ | Hundreds of them ✗ |
| Chọn nơi giao | Could not initialise Bonobo ✗ | Choose the place of delivery ✓ |
| Laptop | Could not initialise Bonobo ✗ | The laptop ✓ |
| Phụ kiện | Appendix ✗ | The lawsuit ✗ |
| Đồng hồ | — | The clock ✓ |
| Âm thanh | — | Sound ✓ |
| Tạp hóa | Scientology ✗ | Riding ✗ |
| Danh mục | — | It's a mess ✗ |

- NLLB đúng 11/16 nhãn tiếng Anh; LibreTranslate đúng 5/12 nhãn đã thử. NLLB không bịa câu "Bonobo".
- Lỗi của NLLB lặp ở mọi đích: "Hết hàng" thành "hàng trăm", "Phụ kiện" thành "vụ kiện", "Tạp hóa", "Danh mục" sai nghĩa; tiếng Nhật, Trung, Thái dịch "Giỏ hàng" thành "xe chở hàng"; tiếng Trung phồn thể tự thêm câu ("這就是我的手機.").
- Câu đầy đủ khá hơn nhưng vẫn sai chỗ quan trọng: "Giao từ cửa hàng còn hàng gần bạn, trong 2 giờ." thành "Transfer from the nearest store, in two hours."; "Trả tiền khi nhận hàng." thành "Pay when you get it." (tiếng Đức thành "trả khi đặt hàng").

Kết luận: NLLB tốt hơn rõ với nhãn và câu, nhưng nhãn điều hướng vẫn có lỗi gây hiểu lầm cho khách ("vụ kiện", "hàng trăm"), nên chưa đủ để dịch máy toàn bộ giao diện. Đổi sang NLLB cũng phải tự viết dịch vụ thay LibreTranslate. Cần chủ quyết hướng.

# Đổi hướng: kết hợp bảng dịch, ngày 27/12/2026

Người yêu cầu chọn kết hợp bảng dịch soạn sẵn cho chữ giao diện với dịch tự động cho nội dung dài; sửa `proposal.md`, `design.md` (quyết định 5), `specs/ngon-ngu-hien-thi/spec.md`, `tasks.md` (nhóm 5), được duyệt bằng lời nhắn “Duyệt, ghi đi”. `openspec validate doi-ngon-ngu-dich-tu-dong --strict` đạt.

Hai câu hỏi mở trước đây được giải quyết theo hướng này: tên sản phẩm và các thông báo có chèn tên đơn vị là chữ ngắn không có trong bảng nên giữ tiếng Việt.

## Mục 5.1: tệp bảng và đường dẫn trả bảng

- `config('ngon-ngu.thu_muc_bang')` mặc định `lang/giao-dien`; `DichTuDong::bang()` đọc `<mã>.json`, chỉ nhận mã có trong cấu hình và khác `vi`, kiểm tra tệp là đối tượng phẳng chữ → chữ không rỗng, sai thì ném lỗi.
- `GET /ngon-ngu/bang/{ma}` (`ngon-ngu.bang`) nằm ngoài nhóm `KiemTraYeuCauDich` (lớp này đặt `no-store`), vẫn qua `throttle:dich-ngon-ngu`; trả `ETag` SHA-256, `Cache-Control: max-age=300, public`, `304` khi `If-None-Match` khớp.
- Kiểm thử mới trong `NgonNguTest`: `200` kèm nội dung đúng, `ETag`, lưu đệm chung, `304` không thân, bảng rỗng ra `{}`, không gọi dịch vụ dịch; `404` cho `fr` (chưa có tệp), `vi`, `xx` (có tệp nhưng ngoài cấu hình), `..`, `en%2F..%2Fvi`; tệp sai định dạng (mảng, giá trị rỗng, lồng, JSON hỏng) đều báo lỗi. Thư mục bảng trong kiểm thử là thư mục tạm, không đụng `lang/`.
- Kết quả: `NgonNguTest` + `NgonNguTichHopTest` 23/23 đạt, 135 khẳng định; Pint đạt; PHPStan toàn bộ 0 lỗi. Hợp đồng ghi ở `docs/api-contract.md`, định dạng tệp ở `docs/khoi-chay-du-an.md`.
- Chưa có tệp bảng thật nào: mọi ngôn ngữ đang trả `404` cho tới mục 5.4.

## Mục 5.2: tra bảng trước, chữ ngắn giữ tiếng Việt

- `ngon-ngu-noi-dung.js`: `cachDich(chu, bang)` trả `bang` (có bản dịch), `giu` (dưới `NGUONG_AM_TIET` = 8 âm tiết) hoặc `may`; khóa gộp khoảng trắng; chỉ nhận khóa riêng của bảng (`Object.hasOwn`), nên `constructor`, `__proto__` không bị coi là có trong bảng.
- `ngon-ngu.js`: tải `GET /ngon-ngu/bang/<mã>` một lần cho mỗi ngôn ngữ, trước đợt dịch đầu, giữ qua các lần điều hướng. `404` thì coi là bảng rỗng; lỗi mạng thì dùng bảng rỗng tạm thời và tải lại ở lần chọn ngôn ngữ sau. Tra bảng áp cho mỗi phần chữ sau khi tách số, mã, tiền, chỉ khi nguồn là `vi`. Phần chữ ngắn thiếu bảng không gửi đi và không tính là lỗi. `meta[name="ngon-ngu"]` có thêm `bang`.
- Kiểm thử JavaScript 10/10 (thêm 2: tra bảng, gộp khoảng trắng, ngưỡng 7/8 âm tiết, không có bảng, khóa đặc biệt; đếm âm tiết bỏ ký hiệu). `NgonNguTest` + `NgonNguTichHopTest` 23/23. `npm run build` đạt.
- Trình duyệt trong ứng dụng, `/cua-hang`, LibreTranslate thật, bảng tạm `en.json` 4 mục (đã xóa sau khi thử):
  - `en`: "Trang chủ" thành "Home" theo bảng; chỉ một đoạn 23 âm tiết được gửi `POST /ngon-ngu/dich`; các nhãn ngắn khác giữ tiếng Việt; trạng thái `xong`.
  - `fr` (chưa có bảng, `404`): chỉ gửi đoạn dài, "Trang chủ" giữ nguyên, không báo lỗi. Quay về `vi` khôi phục bản gốc, không còn chữ tiếng Anh.
  - Giả lập lỗi mạng khi tải bảng `de`: tải một lần, cuộn trang không tải lại, trạng thái không báo lỗi; chọn ngôn ngữ khác rồi chọn lại `de` thì tải lại.
- Ghi nhận: "Giỏ hàng", "Tin tức" ở đầu trang ẩn ở chiều rộng khi thử nên không được dịch. Đây là cách cũ (chỉ dịch chữ đang thấy), không phải lỗi của mục này.

## Mục 5.3: danh sách ngôn ngữ dựa trên bảng dịch

- `DichTuDong::danhSach()`: khi cờ bật, liệt kê `vi` và các mã trong cấu hình có tệp `<thu_muc_bang>/<mã>.json`; mỗi mục thêm `dich_may` (có cặp Việt → mã trong `/languages`). Mất kết nối hoặc địa chỉ không nội bộ chỉ làm `dich_may: false`. Cờ tắt hoặc chưa có bảng: chỉ `vi`.
- `ngon-ngu.js`: ghi tập `machine` từ danh sách; ngôn ngữ không có dịch máy thì đoạn dài không gửi đi, được tính là chưa dịch, trạng thái `mot_phan` và hiện nút thử lại. Nút thử lại tải lại danh sách như cũ.
- Kiểm thử máy chủ: `NgonNguTest` thêm 2 và sửa 4 (setUp dùng thư mục bảng tạm cho `en`, `fr`, `zh-Hant`); `test_chi_cong_bo_ngon_ngu_co_bang_dich_va_anh_xa_phon_the` (ja có bảng không có mô hình → `dich_may: false`; de có mô hình không có bảng → không liệt kê; `xx` ngoài cấu hình → không liệt kê), `test_may_dich_tat_ngon_ngu_co_bang_van_chon_duoc_va_tra_bang`, `test_chua_co_bang_nao_chi_con_tieng_viet`. `NgonNguTest` + `NgonNguTichHopTest` 25/25.
- Trình duyệt, `/cua-hang`, bảng tạm `en.json` 2 mục (đã xóa):
  - Giả lập danh sách trả `dich_may: false`: "Trang chủ" thành "Home", đoạn dài giữ tiếng Việt, trạng thái `mot_phan`, nút thử lại hiện, chọn `en` vẫn được, không có yêu cầu `POST /ngon-ngu/dich` kể cả sau khi bấm thử lại; quay về `vi` khôi phục bản gốc.
  - LibreTranslate thật đang chạy: `dich_may` của `en` là `true`, chỉ gửi đoạn 23 âm tiết, trạng thái `xong`.
- Hệ quả: trên máy dùng chung, cờ `NGON_NGU_BAT` đang bật nhưng chưa có tệp bảng nào, nên bộ chọn hiện chỉ còn tiếng Việt cho tới mục 5.4.

## Mục 5.4: công cụ, gom chữ, soạn bảng 14 ngôn ngữ

- Công cụ: `await __khoiNghiepNgonNgu.thieuBang('<mã>')` trong bảng điều khiển trình duyệt; duyệt mọi nút chữ và thuộc tính trình bày (cả phần đang ẩn), đọc bản gốc đã ghi nhận chứ không đọc chữ đã dịch, trả các phần chữ ngắn nguồn `vi` chưa có trong bảng. Không gửi gì lên máy chủ.
- Gom chữ (27/12/2026), trên trình duyệt trong ứng dụng, tài khoản nhân viên đang đăng nhập sẵn:
  - Mở từng trang trong khung ẩn rồi gọi công cụ: `/`, `/cua-hang`, `/gio-hang`, 2 trang sản phẩm, `/tin-tuc`, `/tai-khoan`, `/tai-khoan/don-hang`, `/tai-khoan/cham-cong`, `/settings/profile`, `/settings/appearance`, `/settings/security`, `/dashboard` và 44 trang quản trị không tham số (tài khoản nhân viên mở được 10, còn lại `403`).
  - Trang khách `/login`, `/register`, `/forgot-password`: lấy HTML bằng `fetch(..., { credentials: 'omit' })`, nạp vào khung `srcdoc`; không đăng xuất, không dùng mật khẩu.
  - Bổ sung cho các trang quản trị bị chặn: trích chuỗi tiếng Việt ngắn trong mã PHP của `app/` thuộc Filament và `Providers` (571 chuỗi), cùng tệp tiếng Việt dùng chung của Filament (bỏ thanh công cụ soạn thảo, chỉnh ảnh, lưới, bảng màu, nhập/xuất).
  - Lọc bỏ: tên tỉnh, tên sản phẩm, tên nhân viên, các mảnh có tên sản phẩm ("Thêm iPhone"), chữ tiếng Anh của thanh gỡ lỗi và của Filament.
- Bảng: `lang/giao-dien/<mã>.json` cho 14 ngôn ngữ (en, fr, id, cs, de, es, it, nl, pt, th, ja, ko, zh, zh-Hant), mỗi tệp 863 mục, cùng bộ khóa, do Claude soạn. Gồm cả màu sản phẩm thường gặp (Đen, Trắng, Bạc, Cam vũ trụ…) và tên danh mục (Điện thoại, Phụ kiện, Tạp hóa…). 11 khóa có số hoặc mã ban đầu không bao giờ khớp (ví dụ "Thuộc tính 1") đã thay bằng phần chữ tương ứng.
- Kiểm thử: JavaScript 11/11 (thêm kiểm tra bảng thật: đủ 14 tệp, cùng bộ khóa, không giá trị rỗng, mọi khóa tra được); `NgonNguTest` + `NgonNguTichHopTest` 26/26 (thêm `test_bang_dich_that_doc_duoc_cho_moi_ngon_ngu_cau_hinh`: mọi mã trong cấu hình đọc được bảng, `GET /ngon-ngu` có đủ 15 mục).
- Trình duyệt, tiếng Anh, bảng thật: `/cua-hang` dịch điều hướng, danh mục, bộ lọc, nhãn thẻ sản phẩm; `thieuBang('en')` chỉ còn tên tỉnh, tên sản phẩm, "Giao được đến phường Cầu Giấy" (có tên phường) và chữ của thanh gỡ lỗi. `/admin/don-hang` dịch hết, chỉ còn tên nhân viên.
- Phát hiện, chưa sửa (ngoài mục này): ô chọn sắp xếp ở `/cua-hang` vẫn hiện "Gần bạn nhất" vì `visible()` coi `option` trong `select` đóng là không hiện nên không dịch; phần đã có trong bảng.
- Giới hạn: 34 trang quản trị chỉ được gom qua mã nguồn, chưa mở thật; hộp thoại, thông báo và trạng thái chỉ hiện khi thao tác chưa được duyệt hết. Bảng chưa được chủ duyệt (mục 5.5).

## Bước tiếp

Mục 5.5: chủ duyệt bảng dịch. Sau đó nghiệm thu nhóm 4.

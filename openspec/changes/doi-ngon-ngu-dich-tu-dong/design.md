# Thiết kế đổi ngôn ngữ và dịch tự động

## Bối cảnh và căn cứ

Mục tiêu và phạm vi nằm trong `proposal.md`; hành vi nghiệm thu nằm trong `specs/ngon-ngu-hien-thi/spec.md`. Bản thiết kế đã được người yêu cầu duyệt ngày 26/12/2026 bằng lời nhắn “thực hiên cho tôi” ngay sau khi trình phương án LibreTranslate tự chạy. Phê duyệt cho phép triển khai, chưa phải xác nhận nghiệm thu.

### Khảo sát kho mã

Đã gọi CodeGraph trước khi tìm mã, với câu hỏi về ngôn ngữ, bố cục, Filament và cấu hình vận hành. Đã đối chiếu trực tiếp mã hiện hành vì kết quả CodeGraph không tìm ra một cơ chế đổi ngôn ngữ sẵn có.

| Nguồn đã xem | Kết quả và quyết định |
| --- | --- |
| `config/app.php`, `lang/vi.json`, `lang/vi/` | Ngôn ngữ mặc định dự phòng là `vi`, bản dịch dự phòng là `en`; không kết luận giá trị `.env` đang chạy. Nhiều chữ trong Blade và Filament viết trực tiếp bằng tiếng Việt, nên thay riêng ngôn ngữ Laravel không đủ. |
| `resources/views/components/dau-trang.blade.php` | Được các trang bán hàng, tin tức và tài khoản dùng lại. Đặt bộ chọn chung cạnh nhóm tiện ích. |
| `resources/views/layouts/cua-hang.blade.php` | Đang khai báo `lang="vi"`, chỉ tải tài nguyên kiểu cửa hàng; cần thêm tài nguyên dịch và mã chống giả mạo yêu cầu. |
| `resources/views/layouts/auth/simple.blade.php`, `resources/views/partials/head.blade.php`, `resources/views/layouts/app/sidebar.blade.php` | Đăng nhập và thiết lập tài khoản có bố cục riêng; phải nạp cùng bộ xử lý và có bộ chọn. |
| `app/Providers/Filament/AdminPanelProvider.php` | Có điểm chèn thanh trên, tải tài nguyên riêng và cập nhật thông báo. Thêm điểm chèn bộ chọn cạnh tài khoản/đơn vị, tránh chép bố cục của thư viện. |
| `bootstrap/app.php`, `routes/web.php`, `SecurityHeaders` | Chưa có luồng đổi ngôn ngữ. Giữ các lớp kiểm tra bảo mật và xác thực hiện có; thêm hai đường dẫn cùng nguồn trang. |
| `SetActiveOrgUnit`, `SwitchActiveOrgUnitController` | Luồng `active-unit.switch` kiểm phân công, ghi `active_org_unit_id`, chuyển về trang tổng quan; `SetActiveOrgUnit` đặt ngữ cảnh Spatie. Dịch không sửa luồng này. |
| `config/cache.php`, `AppServiceProvider` | Có bộ nhớ đệm Laravel dùng lại; đặt xử lý chung trong `app/Modules/Nen` theo `app/Modules/README.md`. |
| `docker-compose.yml`, `docs/khoi-chay-du-an.md` | PHP chạy bằng Herd; MariaDB, Redis và các dịch vụ khác chạy Docker. Có thể thêm dịch vụ dịch riêng, chỉ mở ở địa chỉ máy cục bộ. Máy phát triển có Docker nhưng dịch vụ Docker hiện không kết nối được. |
| `tests/Feature/StorefrontTest.php` | Có kiểm thử lọc, dữ liệu rỗng và thao tác Livewire. Các bộ liên quan khác đã định vị: `TrangChuTest`, `TrangSanPhamTest`, `TrangTinTucTest`, `TaiKhoanKhachTest`, `ProductAdminTest`, `OrgScopeTest` và nhóm xác thực. |
| `openspec/specs/noi-dung-trang-web/spec.md` | Không thay đổi yêu cầu đăng bài, bình luận có duyệt và quyền đọc; chỉ dịch phần ứng dụng đã cho phép hiển thị. |

### Nguồn thiết kế và thư viện

- Hai ảnh người dùng gửi và `tham-khao/giao-dien-mau/bo-chon-ngon-ngu.html`: quan sát nút gọn, bảng cuộn, tên bản địa, mã ngắn và dòng chọn màu xanh. Dùng lại hình thức; danh sách vùng trong ảnh không chứng minh dịch vụ có mô hình riêng từng vùng.
- Đã thực hiện kỹ năng `thiet-ke-chuc-nang`; dùng `ego-browser` kiểm tra bản mẫu. Ghi chép và kết quả ở `tham-khao/giao-dien-mau/bo-chon-ngon-ngu.md`. Chưa chạy giao diện dịch trên ứng dụng thật.
- [LibreTranslate: tự vận hành](https://docs.libretranslate.com/guides/faq/): có thể tự chạy phần mềm; dịch vụ công cộng của họ yêu cầu mua khóa. Chọn tự chạy, không dùng máy chủ công cộng.
- [Cài LibreTranslate](https://docs.libretranslate.com/guides/installation/): hỗ trợ Docker và giới hạn ngôn ngữ tải bằng `--load-only`. Chỉ tải bộ ngôn ngữ đã cấu hình.
- [Ngôn ngữ LibreTranslate](https://docs.libretranslate.com/guides/supported_languages/): có mô hình Việt → Anh; có thể dịch qua ngôn ngữ trung gian khi thiếu cặp trực tiếp. Chất lượng cần thử trên nội dung dự án.
- [Hợp đồng dịch](https://docs.libretranslate.com/api/operations/translate/) và [danh sách ngôn ngữ](https://docs.libretranslate.com/api/operations/languages/): dùng các đường dẫn `/translate`, `/languages`; gửi văn bản thuần.
- [Livewire 4: JavaScript](https://livewire.laravel.com/docs/4.x/javascript): có các điểm móc cập nhật toàn thành phần và từng phần tử. Cần phối hợp việc dịch với thay đổi cây giao diện, kể cả cập nhật từng phần.
- [Filament 5: điểm chèn giao diện](https://filamentphp.com/docs/5.x/advanced/render-hooks): dùng điểm chèn thay vì sao chép giao diện trong `vendor`.

## Ranh giới thiết kế

Máy chủ ứng dụng tiếp tục tạo nội dung gốc bằng tiếng Việt. Bộ dịch trình bày bản dịch trên trình duyệt; không đổi trạng thái dữ liệu hoặc dùng bản dịch làm giá trị nghiệp vụ. Đảm bảo ngôn ngữ nguồn thực tế là tiếng Việt khi triển khai; chữ nguồn có khai báo ngôn ngữ khác chỉ được dịch nếu ngôn ngữ đó được cấu hình hỗ trợ, nếu không thì giữ nguyên.

Phần xử lý dịch không truy vấn bài viết, đơn hàng hoặc hồ sơ khách theo mã do trình duyệt gửi. Nó chỉ nhận văn bản mà trình duyệt đã có, kiểm tra dữ liệu, gọi dịch vụ nội bộ và trả văn bản. Quyền hiển thị vẫn do đường dẫn và quy tắc phân quyền hiện có quyết định.

Không tạo bảng mới, không bổ sung dữ liệu cũ, không đổi cấu trúc các bảng hiện có. Chỉ ghi lựa chọn ngôn ngữ trong trình duyệt và bản dịch tạm trong bộ nhớ đệm.

## Các quyết định kỹ thuật

### 1. Dịch vụ LibreTranslate tự vận hành

Thêm dịch vụ có thể bật riêng vào `docker-compose.yml`, dùng nhóm `dich`, cổng dự kiến `127.0.0.1:5005:5000`, có nơi lưu mô hình để không tải lại mỗi lần khởi động. Ghim phiên bản đã kiểm thử; phiên bản ứng viên là `v1.11.0`, không dùng nhãn tự thay đổi `latest` khi đưa vào vận hành.

Laravel gọi dịch vụ bằng trình gửi HTTP có sẵn. `config/ngon-ngu.php` chứa địa chỉ nội bộ, cờ bật, thời gian chờ, danh sách ngôn ngữ và giới hạn. `.env.example` chỉ có giá trị mẫu; không tự ghi đè `.env` hoặc bật dịch vụ ngoài hạ tầng tự vận hành. Cần ngăn địa chỉ do người dùng gửi điều khiển nơi gọi dịch; không tự theo chuyển hướng tới nhà cung cấp khác.

Bộ ngôn ngữ dự kiến: `vi`, `en`, `fr`, `id`, `cs`, `de`, `es`, `it`, `nl`, `pt`, `th`, `ja`, `ko`, `zh`, `zh-Hant`. Ánh xạ `zh-Hant` của giao diện sang `zt` của LibreTranslate; danh sách thực bật là giao của cấu hình và các cặp dịch mà `/languages` công bố. Kiểm thử Việt → Anh và Việt → các ngôn ngữ còn lại sau cài mô hình.

Các lựa chọn đã cân nhắc:

- Google Cloud: có thể phát sinh phí dịch vụ, không phù hợp yêu cầu đã chốt.
- GTranslate miễn phí: [bảng tính năng hiện tại](https://gtranslate.io/) không bao gồm sử dụng thương mại.
- Bộ dịch trong trình duyệt: [Translator API](https://developer.chrome.com/docs/ai/translator-api) phụ thuộc khả năng trình duyệt và thiết bị, không dùng làm nền tảng duy nhất cho khách mua hàng.
- Chỉ dùng từ điển: không dịch được nội dung mới, nên kết hợp với dịch máy cho đoạn dài (quyết định 5).

Tự vận hành không có phí mua dịch theo lượt, nhưng không đồng nghĩa tài nguyên máy chủ, điện, mạng và công vận hành bằng không. Không tự tăng cấu hình thuê máy; nếu cần phát sinh chi phí phải trình lại.

### 2. Một bộ chọn và một bộ xử lý dùng chung

Tạo thành phần Blade dùng lại, tài nguyên `resources/js/ngon-ngu.js` và kiểu có tiền tố riêng để không xung đột Filament/Flux. Nạp đúng một lần qua Vite ở cửa hàng, trang xác thực, bố cục tài khoản và điểm chèn của Filament.

Trạng thái lựa chọn gồm ngôn ngữ mong muốn và trạng thái dịch thực tế; không coi đổi mã trên nút là đã dịch thành công. Khóa lưu lựa chọn riêng, thí dụ `khoinghiep_ngon_ngu`, chứa mã ngôn ngữ đã kiểm tra. Không lưu văn bản nội bộ trong `localStorage`. Mở trang mới khôi phục lựa chọn, nhưng bắt đầu từ bản gốc của trang đó.

Tiếng Việt luôn đứng đầu và dùng được khi mất mạng. Danh sách mặc định đóng; có nhãn hỗ trợ đọc màn hình, thứ tự tiêu điểm, cuộn, phím mũi tên, `Home`, `End`, `Enter`, `Esc`. Không dùng cờ quốc gia. Màn hình hẹp giới hạn theo chiều rộng và chiều cao vùng nhìn; không che nút quay về tiếng Việt hoặc hành động thử lại.

### 3. Dịch văn bản, bảo toàn cây giao diện

Thu thập nút văn bản và thuộc tính trình bày được cho phép (`placeholder`, `title`, `aria-label`, `alt`) trong vùng nội dung. Không gửi HTML nguyên trang. Nhóm các chuỗi trùng nhau và gửi từng đợt; ưu tiên nội dung đang thấy, sau đó bổ sung phần mới khi hiện hoặc thay đổi.

Bỏ qua `script`, `style`, `noscript`, `template`, `code`, `pre`, nội dung ẩn chưa cần hiển thị, `translate="no"`, vùng bộ chọn, vùng soạn thảo và giá trị của điều khiển nhập. Nhãn lựa chọn trong ô chọn chỉ được dịch khi có giá trị gửi độc lập, không lấy chính chữ hiển thị làm giá trị. Nút có `value` dùng gửi dữ liệu giữ nguyên giá trị đó.

Đánh dấu giữ nguyên tại nơi xuất mã hàng, mã chứng từ, sê-ri, IMEI, QR, họ tên, thông tin liên hệ, tên thương hiệu và số liệu. Chuỗi trộn chữ với số hoặc mã cần tách phần chữ khỏi giá trị hoặc dùng ký hiệu giữ chỗ có kiểm tra toàn vẹn; nếu mất ký hiệu thì giữ bản gốc và báo phần chưa dịch. Không suy đoán rằng mọi chuỗi chứa chữ đều được phép thay.

Chỉ ghi bản dịch vào `Text.nodeValue` hoặc thuộc tính trình bày được phép. Không dùng `innerHTML`, không thay phần tử cha, không sửa `wire:*`, `x-*`, `name`, `id`, `value`, đường dẫn, khóa trạng thái hoặc dữ liệu Livewire. Dịch trạng thái hiển thị không đổi mã trạng thái nghiệp vụ.

Giữ bản gốc, bản dịch đã áp và phiên nội dung trong bộ nhớ gắn với nút đang tồn tại. Bản gốc chỉ cập nhật khi ứng dụng thực sự đưa nội dung mới; thao tác ghi bản dịch của chính bộ dịch không được coi là nội dung nguồn. Không lấy bản dịch làm nguồn cho ngôn ngữ tiếp theo. Cập nhật thuộc tính ngôn ngữ ở vùng đã dịch khi xác định rõ; phần gốc hoặc dịch dở giữ chỉ báo ngôn ngữ phù hợp.

### 4. Phối hợp với Livewire, Alpine và Filament

Mỗi lần đổi ngôn ngữ, điều hướng hoặc thay ngữ cảnh truy cập tăng số phiên xử lý và hủy các yêu cầu cũ. Chỉ áp phản hồi khi số phiên, ngôn ngữ, bản gốc và nút đích vẫn khớp, nút vẫn nằm trong tài liệu.

Trước khi Livewire cập nhật vùng, khôi phục riêng những đoạn bản dịch còn khớp với trạng thái đã ghi, không đụng giá trị nhập. Phối hợp cả `morph`/`morphed` và điểm móc từng phần tử để bao phủ cập nhật từng phần. Sau cập nhật, ghi nguồn mới và lên lịch dịch phần thay đổi. Theo dõi thay đổi do Alpine và hộp thoại/thông báo thêm ngoài thành phần; có cờ phân biệt thao tác của bộ dịch để tránh vòng lặp.

Khi `wire:navigate` thay trang, dọn bộ theo dõi cũ và thiết lập lại một lần; không đăng ký trùng. Khi người dùng đăng xuất hoặc đổi đơn vị, không mang dữ liệu bản dịch sang ngữ cảnh mới. Luồng chuyển đơn vị hiện tải trang tổng quan mới nên bộ nhớ phía trình duyệt được tạo lại; vẫn kiểm thử yêu cầu dịch đang bay trong lúc chuyển đơn vị.

Đây là rủi ro tích hợp chính. Nghiệm thu bắt buộc gồm biểu mẫu đang nhập, danh sách lọc, hộp thoại, thông báo, cập nhật từng phần và bộ soạn bài. Nếu không đạt, chưa đưa chức năng vào dùng; cập nhật thiết kế trước khi đổi cách tích hợp.

### 5. Bảng dịch soạn sẵn cho chữ giao diện (quyết định 27/12/2026)

Căn cứ: đo thật ở `kiem-chung.md`. LibreTranslate dịch sai nhãn ngắn ở mọi ngôn ngữ ("Giỏ hàng" thành "Row", "Laptop" thành câu bịa "Could not initialise Bonobo"). NLLB-200 600M đúng 11/16 nhãn tiếng Anh nhưng vẫn dịch "Phụ kiện" thành "vụ kiện", "Hết hàng" thành "hàng trăm". Người yêu cầu chọn kết hợp bảng dịch: đủ 14 ngôn ngữ, Claude soạn, chủ duyệt; chữ ngắn chưa có trong bảng giữ tiếng Việt; nội dung dài vẫn dịch bằng LibreTranslate.

- **Tệp bảng:** `lang/giao-dien/<ma>.json`, mỗi ngôn ngữ một tệp. Khóa là chữ tiếng Việt đã gộp khoảng trắng; giá trị là bản dịch. Lưu trong kho mã để rà soát được.
- **Đường dẫn:** `GET /ngon-ngu/bang/{ma}` trả bảng của một ngôn ngữ. Không chứa dữ liệu người dùng nên được lưu đệm chung (`Cache-Control: public`, `ETag` theo nội dung tệp). Mã lạ hoặc chưa có bảng trả `404`.
- **Thứ tự xử lý mỗi đoạn chữ**, sau khi đã tách số, mã, tiền: (1) có trong bảng thì dùng bản dịch của bảng, không gọi máy; (2) ngắn, tức dưới 8 âm tiết, mà không có trong bảng thì giữ tiếng Việt và không gửi đi; (3) từ 8 âm tiết trở lên thì gửi `POST /ngon-ngu/dich` như hiện nay. Ngưỡng 8 âm tiết là giá trị khởi điểm, chỉnh lại sau nghiệm thu.
- **Ngôn ngữ được chọn khi có bảng dịch.** Máy dịch hỏng thì nhãn trong bảng vẫn dịch được, đoạn dài giữ tiếng Việt và báo "Chưa dịch hết nội dung".
- **Chữ ngắn thiếu bảng không tính là lỗi dịch:** không bật trạng thái lỗi, không gửi thử lại. Có công cụ cho người làm liệt kê các chữ thiếu bảng để bổ sung.
- Tên sản phẩm, tên danh mục mới và thông báo có chèn tên đơn vị phần lớn là chữ ngắn, nên giữ tiếng Việt cho tới khi được thêm vào bảng.

## Hợp đồng và luồng dữ liệu

### Danh sách ngôn ngữ

`GET /ngon-ngu`, tên `ngon-ngu.danh-sach`, dùng nhóm đường dẫn trang web. Trả `200` với danh sách lựa chọn và trạng thái dịch vụ. Chỉ công bố mã, tên hiển thị và khả năng dịch; không lộ địa chỉ nội bộ. Ghi đệm danh sách trong 60 giây. Khi dịch vụ lỗi, vẫn trả tiếng Việt cùng trạng thái không sẵn sàng; lựa chọn đang lưu không được báo là dịch thành công.

### Yêu cầu dịch

`POST /ngon-ngu/dich`, tên `ngon-ngu.dich`, dùng phiên trang web, bảo vệ chống giả mạo yêu cầu và giới hạn tần suất. Cả khách chưa đăng nhập và người đã đăng nhập đều gọi được vì đây là chuyển đổi văn bản đầu vào, không phải cửa đọc dữ liệu nghiệp vụ.

Đầu vào dự kiến:

```json
{
  "ngon_ngu_nguon": "vi",
  "ngon_ngu": "en",
  "doan": [{"ma": "doan-1", "noi_dung": "Thêm vào giỏ hàng"}]
}
```

Giới hạn ban đầu là đề xuất, chưa phải số đo: tối đa 30 đoạn mỗi yêu cầu; tối đa 1.000 ký tự mỗi đoạn, tổng tối đa 4.000 ký tự; `ma` duy nhất trong đợt, tối đa 64 ký tự. Cắt bài dài theo ranh giới câu và bảo toàn khoảng trắng. Ngôn ngữ nguồn và đích phải thuộc danh sách được cấu hình và xác minh.

Phản hồi thành công `200` có `ngon_ngu` và `ban_dich`, mỗi mục gồm `ma`, `noi_dung`. Phía máy chủ kiểm tra đủ số lượng và kiểu dữ liệu phản hồi LibreTranslate trước khi ghép; không trả bản dịch trộn sai vị trí. Đích trùng nguồn trả nguyên văn, không gọi dịch vụ.

| Trường hợp | Phản hồi và hành vi |
| --- | --- |
| Sai mã, sai kiểu, quá số đoạn/ký tự | `422`, nêu trường lỗi, chưa gọi dịch vụ |
| Nội dung yêu cầu vượt giới hạn thân HTTP | `413`; thông báo không dịch được đợt này |
| Thiếu hoặc hết mã chống giả mạo | `419`; không tự gửi tiếp vô hạn |
| Quá tần suất hoặc hết chỗ xử lý | `429`, có thời gian thử lại |
| Dịch vụ tắt, mất kết nối, quá thời gian chờ | `503`, giữ bản gốc, cho thử lại |
| Phản hồi dịch không đúng hợp đồng | `502`, không áp kết quả sai |

Không chuyển hướng người dùng hoặc gửi địa chỉ trang hiện tại sang dịch vụ khác. Bộ điều khiển chỉ xác thực và gọi `App\Modules\Nen\Support\DichTuDong`; lớp này phụ trách loại trùng, bộ nhớ đệm, giới hạn đồng thời, gọi HTTP nội bộ và kiểm tra phản hồi. Dùng khả năng sẵn có của Laravel, không tạo lớp trừu tượng cho nhiều nhà cung cấp khi chỉ chọn một nhà cung cấp.

### Bộ nhớ đệm, hiệu năng và riêng tư

Giới hạn đề xuất: 30 yêu cầu/phút theo phiên, 120 yêu cầu/phút theo địa chỉ mạng và tối đa hai đợt dịch đồng thời toàn ứng dụng; một đợt đang xử lý trên mỗi trang. Phía máy chủ giới hạn bằng bộ nhớ dùng chung, không chỉ bằng JavaScript. Trường hợp quá tải trả lỗi có thể thử lại, không xếp hàng không giới hạn trong bộ nhớ PHP.

Kết nối chờ tối đa 2 giây, xử lý tối đa 15 giây mỗi đợt; không lặp tự động ngay sau lỗi. Thời gian cụ thể cần đo lại nhưng thay đổi không được vượt cam kết giữ ứng dụng sử dụng được.

Khóa bộ nhớ đệm gồm phiên bản mô hình, ngôn ngữ nguồn/đích, dấu vân tay nội dung và ngữ cảnh máy chủ (phiên, người dùng nếu có, đơn vị trong phiên). Không nhận ngữ cảnh này từ dữ liệu do trình duyệt gửi. Thời hạn một giờ; có khóa chống gửi trùng. Bản dịch ở máy khách chỉ nằm trong bộ nhớ trang hiện tại. Không tạo chức năng truy xuất bản dịch bằng mã bản ghi hoặc bằng khóa bộ nhớ đệm từ bên ngoài.

Nếu ứng dụng dùng cơ sở dữ liệu làm bộ nhớ đệm thì dùng bảng có sẵn; không thêm giao dịch nghiệp vụ. Nếu không thể lấy khóa giới hạn đồng thời, trả trạng thái bận thay vì bỏ qua giới hạn. Không ghi nội dung văn bản hoặc phản hồi dịch vào nhật ký; ghi số đoạn, thời gian, mã lỗi. Kiểm tra cả bộ ghi gỡ lỗi của môi trường thật để không lưu thân yêu cầu dịch nội bộ.

## Trạng thái giao diện

| Hành động/trạng thái | Dữ liệu, quyền và phản hồi |
| --- | --- |
| Mở bộ chọn | Danh sách cấu hình đã kiểm chứng; không yêu cầu quyền quản trị riêng |
| Chọn tiếng Việt | Hủy việc đang dịch, khôi phục nguồn hiện hành, nhớ lựa chọn, không gọi dịch |
| Chọn ngôn ngữ khác | Nhớ lựa chọn, hiển thị “Đang dịch…”, gửi các đoạn đủ điều kiện; trang vẫn thao tác được |
| Hoàn tất | Hiện mã và dấu tích; ghi chú ngắn “Bản dịch tự động”, có cách quay về tiếng Việt |
| Lỗi hoặc dịch một phần | Giữ phần chưa dịch ở nguồn, báo “Chưa dịch hết nội dung”, có “Thử lại” và “Tiếng Việt”; không che nút mua hàng/lưu |
| Danh sách không có ngôn ngữ khác khả dụng | Tiếng Việt vẫn hiện; giải thích tạm chưa dịch được, không tạo danh sách trống |
| Trình duyệt chặn lưu | Lựa chọn có hiệu lực trong trang hiện tại; không ngăn tiếp tục sử dụng |

Các thông báo điều khiển dịch cần từ điển nhỏ đi kèm tài nguyên để hiển thị được ngay cả khi dịch vụ hỏng; tên bản địa trong danh sách không bị đem dịch lần nữa. Nhãn tĩnh của dự án tiếp tục có nguồn tiếng Việt. Các nút biểu mẫu không bị khóa chỉ vì đang dịch.

## Rủi ro và cách kiểm chứng

- Dịch qua tiếng Anh sai thuật ngữ: đo ngày 27/12/2026 cho thấy nhãn ngắn sai hàng loạt ở cả LibreTranslate và NLLB-200 → chữ giao diện dùng bảng dịch soạn sẵn (quyết định 5); dịch máy chỉ dùng cho đoạn dài; luôn cho xem bản gốc, không dùng bản dịch để tính toán hoặc phân quyền.
- Chậm hoặc thiếu bộ nhớ → lưu lại mô hình, giới hạn ngôn ngữ và đồng thời, đo khi lần đầu/chạy lại; không tự mua thêm hạ tầng.
- Xung đột cập nhật Livewire/Alpine → kiểm thử thực trên các luồng tương tác, hủy phản hồi cũ và khôi phục đúng nguồn trước cập nhật.
- Đoạn chữ lẫn mã hoặc số → đánh dấu vùng giữ nguyên và kiểm tra ký hiệu giữ chỗ; không chỉ dựa vào biểu thức nhận biết số.
- Dịch vụ đang ngừng → nội dung nguồn và nghiệp vụ vẫn dùng được; không tự chuyển nhà cung cấp.
- Dịch bằng JavaScript không tạo nội dung đa ngôn ngữ cho máy tìm kiếm → giữ đường dẫn, dữ liệu có cấu trúc và sơ đồ trang hiện có; không hứa thêm khả năng lập chỉ mục.

## Triển khai và phục hồi

1. Sau khi thiết kế được duyệt, bật Docker đang có, cài dịch vụ/mô hình trong nơi lưu riêng, kiểm tra cặp ngôn ngữ và tài nguyên. Chưa bật tính năng cho người dùng trước khi bước này đạt.
2. Triển khai lớp dịch, hợp đồng HTTP, bộ chọn và xử lý nội dung dưới cờ cấu hình mặc định tắt. Thêm ví dụ biến môi trường và hướng dẫn.
3. Chạy kiểm thử hợp đồng, hồi quy, kiểm tra trình duyệt và thử dịch thật; đo tải trên máy đích trước khi bật cho cả trang quản trị.
4. Bật tính năng khi nghiệm thu đạt. Mọi ngôn ngữ chưa cài mô hình vẫn không được chọn.
5. Phục hồi bằng tắt cờ cấu hình: trả giao diện nguồn, dừng các yêu cầu dịch mới. Có thể dừng riêng dịch vụ dịch; không xóa mô hình hoặc dữ liệu nghiệp vụ. Không có tệp thay đổi cơ sở dữ liệu cần quay lui.

## Tình trạng kiểm chứng và phê duyệt

- Đã kiểm tra bản mẫu HTML: chọn, nhớ lựa chọn, bàn phím, đóng khi bấm ngoài; kích thước 390 × 844 và 1280 × 800. Đây chưa phải bằng chứng dịch thật hoạt động.
- Đã kiểm tra `docker version`: không kết nối được `dockerDesktopLinuxEngine`. Chưa tải mô hình, chạy dịch, đo chất lượng hoặc tài nguyên. Không coi máy phát triển hay máy chủ thật đã đủ điều kiện.
- Người yêu cầu đã xác nhận trong cuộc trao đổi: cả trang web và trang quản trị; dịch cả giao diện và nội dung; giao diện theo ảnh; “tôi muốn miẽn phí hoàn toàn”.
- Nội dung đã duyệt: bản thiết kế này với LibreTranslate tự chạy, 15 ngôn ngữ dự kiến, giới hạn dịch ở lớp hiển thị, tài nguyên máy chủ và tiêu chí nghiệm thu.
- Đổi hướng ngày 27/12/2026 sau khi đo dịch thật: người yêu cầu chọn “Kết hợp bảng dịch”, trả lời bốn câu hỏi: giữ đủ 14 ngôn ngữ; chữ ngắn chưa có trong bảng giữ tiếng Việt; nội dung dài giữ LibreTranslate; Claude soạn bảng, chủ duyệt. Bản sửa hồ sơ được duyệt bằng lời nhắn “Duyệt, ghi đi”.
- Người duyệt thiết kế kỹ thuật: người yêu cầu trong phiên làm việc. Tham chiếu xác nhận: tin nhắn “thực hiên cho tôi” ngày 26/12/2026, trả lời trực tiếp câu hỏi đồng ý triển khai LibreTranslate tự chạy. Đã hoàn thành bước 6 trước khi sửa mã ứng dụng hoặc cấu hình dịch vụ.

# Kế Hoạch Nâng Cấp Tổng Thể Dự Án Sách Hay (`ui/storefront-mobile`)

Tài liệu kỹ thuật quy định lộ trình tái thiết kế giao diện (UI/UX), tối ưu phễu chuyển đổi thương mại điện tử, tái cấu trúc kiến trúc PHP 8.3 MVC + SQLite và chuẩn hóa hiệu năng, bảo mật cho dự án **Sách Hay**. Toàn bộ số liệu và bằng chứng dưới đây được đo đạc trực tiếp trên mã nguồn hiện tại với cơ sở dữ liệu mẫu `412` sản phẩm và `43` mã ưu đãi.

---

## 1. Tổng Quan & Số Liệu Hiện Trạng (Baseline Snapshot)

### 1.1. Thống kê kích thước tệp nguồn & tài nguyên tĩnh lớn nhất

| Tệp nguồn / Tài nguyên | Dung lượng (Byte) | Số dòng | Đánh giá hiện trạng |
|---|---:|---:|---|
| `server/public/fonts/jetbrains-mono.ttf` | 187.208 | — | Font `.ttf` nguyên khối chưa nén WOFF2 |
| `server/public/fonts/plus-jakarta-sans.ttf` | 176.288 | — | Đang `preload` trực tiếp ở `Views/layout.php:20` trên mọi trang |
| `server/public/fonts/be-vietnam-pro-*.woff2` | 11.532 – 22.152 | — | **Đã có sẵn 12 tệp subset tiếng Việt/Latin** trong `fonts/` nhưng Storefront chưa dùng |
| `server/public/sachhay.css` | 175.512 | 6.925 | Tệp CSS độc khối nạp toàn cục ở mọi route, chứa 18 mốc `@media` chồng chéo |
| `php-mvc/Models/BookChatbot.php` | 96.672 | 1.829 | Ôm cả chỉ mục tìm kiếm gợi ý (`/api/books/suggest`), luật hội thoại và gọi LLM |
| `php-mvc/Views/admin.php` | 96.566 | 1.425 | Gộp tính toán thống kê doanh thu 30 ngày, 5 tab quản trị và 55 `onclick` nội tuyến |
| `server/public/admin.css` | 59.089 | 2.088 | Riêng cho `/admin`, đã dùng `Be Vietnam Pro` |
| `php-mvc/Controllers/PageController.php` | 50.381 | 870 | God-Controller xử lý toàn bộ GET/POST Storefront, Giỏ hàng, Checkout, Account, Admin, SEO |
| `php-mvc/Views/basket.php` | 47.233 | 816 | Gộp cả `/cart` lẫn `/checkout`, kèm ~300 dòng `<script>` nội tuyến |
| `php-mvc/Views/account.php` | 44.694 | 705 | Gộp Đăng nhập/Đăng ký, Hồ sơ, Đơn hàng, Kho Voucher, Đổi mật khẩu, 38 handler nội tuyến |
| `php-mvc/Views/book.php` | 40.681 | 795 | Trang chi tiết sản phẩm + Lightbox + Đọc thử + Đánh giá + JS nội tuyến |
| `php-mvc/Views/books.php` | 38.998 | 672 | Gộp nhánh rẽ `home.php`, trang `/books`, `/danh-muc/*`, `/mo-hinh` và Quick View |
| `server/public/sachhay.js` | 32.494 | 817 | Xử lý chung từ Auth, Admin login, Slider, Cart AJAX, Notification, Wishlist |
| `php-mvc/Models/Catalog.php` | 31.535 | 654 | Truy vấn sản phẩm lạm dụng `json_extract(catalog, ...)` chưa có chỉ mục biểu thức |
| `server/public/support/chatbox.js` | 29.326 | 729 | Tải ở mọi trang khách (kể cả `/cart`, `/checkout`), chứa tính năng tìm kiếm gợi ý riêng |

### 1.2. Đo lường HTTP Response, HTML & Số lượng truy vấn SQLite theo Route

*(Đo thực tế trên PHP 8.3.38 + SQLite WAL với 412 sản phẩm; mỗi request phát sinh thêm `+2` câu kiểm tra `schema_ready` trong `Database::__construct`)*

| Route | HTTP | Kích thước HTML (Byte) | Truy vấn SQL (Route + Init) | Thời gian phản hồi Local (ms) | Điểm nghẽn chính |
|---|---:|---:|---:|---:|---|
| `/` (Trang chủ) | 200 | 138.410 | **35 + 2 = 37** | ~203 ms | **18 query N+1** trong `Views/home.php:95` + **2 query thừa** ở `PageController.php:122` + nạp 5 file CSS rời |
| `/books` (Danh sách) | 200 | 150.278 | 10 + 2 = 12 | ~168 ms | Nhúng JSON `data-quick-view` toàn văn mô tả vào từng thẻ sách; nạp mascot SVG `side-promo.php` |
| `/books/book-02` (Chi tiết) | 200 | 76.779 | 8 + 2 = 10 | ~100 ms | Nạp nguyên khối `sachhay.css` 175 KB; thiếu thanh hành động dính đáy trên di động |
| `/mo-hinh` (Mô hình) | 200 | 157.958 | 10 + 2 = 12 | ~172 ms | Dùng chung khung banner đỏ đếm ngược Flash Sale gây lệch nhận diện chuyên mục |
| `/giang-sinh` (Chiến dịch) | 200 | 258.456 | **22 + 2 = 24** | ~267 ms | HTML nặng 258 KB, nhiều hiệu ứng SVG/DOM trang trí và truy vấn lẻ theo từng nhóm kệ |
| `/cart` (Giỏ trống) | 200 | 41.835 | 0 + 2 = 2 | ~67 ms | Nạp `chatbox.css/js` + 300 dòng script nội tuyến ngay cả khi giỏ trống |
| `/account` (Khách) | 200 | 37.364 | 3 + 2 = 5 | ~58 ms | Chưa đăng nhập vẫn query toàn bộ bảng `orders` và `vouchers` ở `PageController.php:218-219` |
| `/wishlist` (Khách) | 200 | 30.647 | 0 + 2 = 2 | ~62 ms | Giao diện đồng bộ client-server ổn nhưng phụ thuộc `sachhay.css` nguyên khối |
| `/about` (Giới thiệu) | 200 | 96.147 | 0 + 2 = 2 | ~115 ms | Nạp thêm `about.css` (32 KB), `about-leadership-3d.css` (18 KB), `three-library-vendor.min.js` (556 KB) |
| `/admin` (Màn đăng nhập) | 200 | 25.915 | 0 + 2 = 2 | ~49 ms | Khi đã đăng nhập, `Catalog::listForAdmin()` đẩy toàn bộ kho ra mảng PHP mỗi lần tải |

### 1.3. Tổng hợp nợ kỹ thuật Frontend & Bảo mật Giao diện

- **137 thuộc tính sự kiện JS nội tuyến** (`onclick`, `onchange`, `onsubmit`) nằm rải rác trên **9 tệp View** (`admin.php`: 55, `account.php`: 38, `book.php`: 14, `basket.php`: 10, `layout.php`: 10, `books.php`: 6, `admin-login.php`: 2, `book-card.php`: 1, `book-preview.php`: 1).
- **8 khối `<script>` thực thi nội tuyến** nằm trực tiếp trong `Views/*.php`, buộc `Http.php:211` phải mở `'unsafe-inline'` cho `script-src`.
- **9 thẻ `<link rel="stylesheet">` chèn giữa `<body>`** (`book-pairs.php:13`, `chatbox.php:2`, `side-promo.php:39`, `home-christmas.php:57`, `about.php`, `about-leadership-3d.php`, `giang-sinh.php`, `admin.php`), gây tính toán lại bố cục (re-layout / FOUC) giữa quá trình dựng trang.

---

## 2. Ma Trận Chẩn Đoán Lỗi & Điểm Nghẽn (Audit Matrix)

| Mã | Phân hệ | Mô tả vấn đề | Bằng chứng trong code (File:Dòng / Số liệu) | Tác động | Ưu tiên |
|---|---|---|---|---|---|
| **UX-01** | Header & Tìm kiếm | Ô tìm kiếm chính trên Header không có gợi ý tức thì (typeahead), trong khi API `/api/books/suggest` đã viết sẵn nhưng lại giấu bên trong khung Chatbox AI đóng kín | `Views/layout.php:53-56`, `Views/chatbox.php:22-46`, `Controllers/StoreController.php:80-93` | Khách gõ tìm sách ở thanh công cụ chính không thấy bìa/giá gợi ý ngay, giảm mạnh tỷ lệ tìm thấy sản phẩm trên mobile | **P0** |
| **UX-02** | Trang chủ `/` | Mật độ khối đầu trang rối và sai thứ tự ưu tiên: ngay dưới Hero banner là băng mời chơi mini-game `Lật sách, mở quà`, tiếp theo là Bento 9 ô lớn, kệ sách, video `<details>` thô, cộng thêm 2 mascot bay hai bên (`side-promo.php`) và nút Chatbox góc dưới | `Views/home.php:22-174`, `Views/book-pairs.php:15-22`, `Views/layout.php:199-200` | Phân tán sự chú ý khỏi sản phẩm chủ lực, cảm giác chật chội ở màn hình `1280px–1366px` và mỏi mắt khi cuộn trên điện thoại | **P0** |
| **UX-03** | Danh mục `/books` | Mọi trang danh mục (`/books`, `/danh-muc/van-hoc`, kết quả tìm kiếm) đều dùng chung khung banner đỏ rực `catalog-banner-flash` kèm đồng hồ đếm ngược `Kết thúc sau: HH:MM:SS` và nhãn `⚡ GIỜ VÀNG GIÁ SỐC` dù khách không hề lọc Flash Sale | `Views/books.php:102-164` (`$isFlashSaleCatalog` chỉ đổi chữ nhỏ, vẫn giữ đồng hồ và pill `GIỜ VÀNG GIÁ SỐC` ở dòng 131, 143, 146, 158) | Làm mất uy tín khuyến mãi thật, gây nhiễu thị giác nghiêm trọng khi khách đang đọc/chọn sách theo thể loại hoặc tác giả | **P0** |
| **UX-04** | Khung `layout.php` | Chuông thông báo đóng cứng số `5` và `5 mới` bằng HTML tĩnh với thời gian giả (`Vừa xong`, `15 phút trước`), trộn thông báo quảng cáo vào tab `Đơn hàng` | `Views/layout.php:58-155` (cũng đã ghi nhận tồn đọng `U1` tại `docs/NANG_CAP.md:28`) | Khách mới vào hoặc khách vừa đặt đơn thấy thông báo giả không khớp đơn hàng thật, giảm độ tin cậy | **P1** |
| **UX-05** | Điều hướng Mobile | Menu điện thoại `<dialog id="mobile-menu">` chỉ là danh sách thẻ `<a>` phẳng không phân nhóm, không icon, không trạng thái trang hiện tại; thiếu thanh điều hướng đáy (Bottom Nav) và thiếu Sticky Buy Bar khi cuộn trang `/books/{id}` | `Views/layout.php:180-191`, `Views/book.php:202-228` | Thao tác một tay ở viewport `375px` bất tiện; ở trang chi tiết sách dài 795 dòng phải cuộn ngược lên mới bấm được `Thêm vào giỏ` | **P0** |
| **UX-06** | Thẻ sản phẩm | `book-card.php` có 2 chế độ hiển thị lệch nhau: trên trang chủ quá sơ sài, còn trên `/books` (`$catalogDetailed`) nhồi cả đoạn mô tả 155 ký tự, ISBN, tồn kho, nút Xem nhanh + Xem chi tiết khiến thẻ cao lê thê trên màn `375px` (lưới 2 cột bị hẹp và lệch dòng giá) | `Views/book-card.php:15-140`, `server/public/sachhay.css:83-88, 4608-4805` | Trên mobile `375px` mỗi màn hình chỉ thấy trọn 2 thẻ sách, chữ bị cắt vụn, nút bấm chật | **P0** |
| **CONV-01** | Luồng `/checkout` | Đặt hàng bị chia làm **2 lần gửi form POST liên tiếp** trên cùng URL `/checkout`: bấm `Kiểm Tra Tổng Tiền & Đặt Hàng` → tải lại trang → phải bấm tiếp `Xác Nhận Đặt Hàng Ngay`; bước `3. Hoàn Tất Đơn` trên thanh tiến trình luôn ở trạng thái `disabled`, đặt xong nhảy thẳng sang `/orders` | `Views/basket.php:55-58, 486-499`, `Controllers/PageController.php:490-515` | Tăng gấp đôi nguy cơ rớt đơn ở bước cuối; khách không có màn hình xác nhận mã đơn/hướng dẫn thanh toán rõ ràng ngay sau khi đặt | **P0** |
| **CONV-02** | Voucher & Khách vãng lai | Toàn bộ chip voucher ở PDP, Giỏ hàng, Checkout và Mini-game đều mời khách bấm áp dụng, nhưng `Orders::quote()` chặn cứng HTTP `401 VOUCHER_LOGIN_REQUIRED` nếu chưa đăng nhập mà không báo rõ trạng thái hoặc mở đăng nhập nhanh giữ nguyên giỏ | `Models/Orders.php:71-72`, `Views/basket.php:412-433`, `Views/book.php:154-174` | Khách vãng lai bấm mã ưu đãi bị báo lỗi đỏ ở bước thanh toán, gây ức chế và bỏ giỏ hàng | **P1** |
| **CONV-03** | Hồ sơ khách hàng | Cập nhật Họ tên, SĐT, Địa chỉ tại `/account` chỉ ghi tạm vào `$_SESSION`, không lưu xuống bảng `customers` trong SQLite; khi đăng xuất hoặc hết phiên 2 giờ là mất sạch thông tin giao hàng đã lưu | `Controllers/PageController.php:372, 376-381`, `php-mvc/schema.sql:8-10` | Tính năng "Sổ địa chỉ / Hồ sơ" hoạt động giả tạo, khách quay lại mua lần 2 phải gõ lại toàn bộ địa chỉ | **P0** |
| **CONV-04** | Cấu hình VietQR | `Orders::bank()` khóa cứng mã BIN `970457` (Woori Bank) và `Orders::transfer()` khóa cứng regex `woori`, từ chối mọi ngân hàng Việt Nam khác dù chủ shop cấu hình đúng `.env` | `Models/Orders.php:13-16, 244` | Không thể cấu hình Vietcombank, MB, Techcombank, ACB, VietinBank, BIDV... khi vận hành thực tế | **P1** |
| **ARCH-01** | N+1 Query trong View | `Views/home.php` gọi trực tiếp `$this->catalog->browse('', $catDbName, 'popular')` bên trong vòng lặp 9 danh mục Bento (mỗi lần chạy 1 `COUNT(*)` + 1 `SELECT`), cộng thêm `PageController.php:122` chạy thừa 1 cặp `browse()` không dùng tới khi `$home = true` | `Views/home.php:88-96`, `Controllers/PageController.php:122-140` | Trang chủ tốn **37 câu SQL / request** (riêng Bento chiếm 18 câu quét bảng), vi phạm ranh giới MVC (View gọi thẳng DB) | **P0** |
| **ARCH-02** | Truy vấn thừa ở `/account` | Khi khách chưa đăng nhập vào `/account`, `PageController` vẫn chạy `customerOrders()` và lấy toàn bộ 43 dòng `vouchers` dù `Views/account.php:19` chỉ render form Đăng nhập / Đăng ký | `Controllers/PageController.php:216-241`, `Views/account.php:19-128` | Tốn tài nguyên DB vô ích ở màn hình xác thực | **P2** |
| **ARCH-03** | Thiếu Index SQLite | Các câu lọc/nhóm sản phẩm và thống kê đơn hàng quét toàn bảng qua `json_extract(catalog, '$.categoryName')`, `price`, `sold_count` và `json_extract(payload, '$.order.status')` mà chỉ có duy nhất index `(active, created_at)` | `php-mvc/schema.sql:1-29`, `Models/Catalog.php:128-168, 210`, `Controllers/PageController.php:250-261` | Khi kho tăng lên vài nghìn đầu sách và hàng nghìn đơn, tốc độ lọc danh mục và mở `/admin` sẽ suy giảm tuyến tính `O(N)` | **P1** |
| **ARCH-04** | God-Files phình to | `PageController.php` (870 dòng), `Views/admin.php` (1.425 dòng), `Views/basket.php` (816 dòng), `Views/book.php` (795 dòng), `Views/account.php` (705 dòng), `BookChatbot.php` (1.829 dòng) ôm quá nhiều trách nhiệm trong một tệp | Thống kê mục 1.1 | Khó bảo trì, dễ phát sinh lỗi hồi quy khi sửa giao diện hoặc nghiệp vụ thanh toán | **P1** |
| **PERF-01** | Font `.ttf` nặng 363 KB | Storefront preload `plus-jakarta-sans.ttf` (176 KB) và khai báo `jetbrains-mono.ttf` (187 KB), bỏ phí bộ font chuẩn tiếng Việt `be-vietnam-pro-*.woff2` (~12 KB/file) đã nằm sẵn trong `server/public/fonts/` | `Views/layout.php:20`, `server/public/sachhay.css:1-14`, `server/public/fonts/` | Chậm First Contentful Paint (FCP) và tốn băng thông gấp ~7 lần so với WOFF2 subset tiếng Việt | **P0** |
| **PERF-02** | CSS độc khối & đặt giữa `<body>` | `sachhay.css` nặng `175.512 B` (6.925 dòng, lặp lại khai báo `.wrap`, `.site-header` từ dòng 143 đè lên dòng 60) nạp ở mọi trang; 9 thẻ `<link rel="stylesheet">` đặt rải rác trong `<body>` | `server/public/sachhay.css:60, 143, 1-6925`, `Views/book-pairs.php:13`, `Views/chatbox.php:2`, `Views/side-promo.php:39` | Trình duyệt phải phân tích gần 7.000 dòng CSS trước khi vẽ trang đầu; CSS giữa `<body>` chặn render từng phần | **P0** |
| **PERF-03** | Cache-Control tắt toàn cục | `PageController::dispatch()` luôn mở session `SachHayCheckoutPhp` và ép `Cache-Control: private, no-store` cho mọi trang công khai (`/`, `/books`, `/about`) ngay cả với khách chưa có giỏ hàng/phiên | `Controllers/PageController.php:29-36` | Trình duyệt bị mất bfcache tối ưu hoặc phải tải lại toàn bộ HTML 140–158 KB khi bấm Back/Forward | **P2** |
| **ADM-01** | Lọc đơn `/admin` sai phạm vi | `Orders::adminOrders()` chỉ `LIMIT 21 OFFSET ?`, còn ô tìm kiếm và lọc trạng thái đơn trên `/admin` chỉ ẩn/hiện 20 dòng HTML của trang hiện tại bằng JS | `Models/Orders.php:159-164`, `server/public/admin.js`, `docs/NANG_CAP.md:26` (`A6`) | Quản trị viên lọc đơn "Đang giao" hoặc tìm mã đơn ở trang 2 trở đi sẽ không thấy kết quả dù đơn tồn tại trong DB | **P0** |
| **ADM-02** | Thiếu xuất báo cáo kho & phiếu giao | `/admin` mới chỉ có `exportRevenueToCsv` trên client từ tối đa 100 đơn gần nhất (`LIMIT 100` ở `PageController.php:263`), chưa có xuất CSV tồn kho, xuất đơn theo khoảng ngày từ server và bản in phiếu giao hàng | `Controllers/PageController.php:262-263`, `server/public/admin.js`, `docs/NANG_CAP.md:27` (`A7`) | Không đáp ứng được quy trình kiểm kho và đóng gói giao vận thực tế tại nhà sách | **P1** |
| **ADM-03** | Thiếu thao tác kho theo nhóm | Trang quản trị mới hỗ trợ Ẩn/Khôi phục theo nhóm, chưa hỗ trợ cập nhật nhanh số lượng tồn kho hoặc chuyển danh mục theo nhóm | `Models/Catalog.php:393-411`, `docs/NANG_CAP.md:56` | Nhập hàng theo lô hoặc phân loại lại đầu sách mất nhiều thao tác lẻ từng sản phẩm | **P2** |
| **SEC-01** | CSP lỏng do Inline JS | 137 handler `on*=` và 8 thẻ `<script>` nội tuyến buộc `Content-Security-Policy` phải giữ `script-src 'self' 'unsafe-inline'` | `php-mvc/Http.php:211`, bảng thống kê mục 1.3 | Vô hiệu hóa lớp phòng thủ quan trọng nhất của CSP trước nguy cơ XSS | **P1** |
| **SEC-02** | Kiểm thử tự động mỏng | Thư mục `tests/` mới có duy nhất `tests/admin-inventory.php` (70 dòng), chưa kiểm thử luồng báo giá `quote()`, đặt đơn `place()`, hoàn kho khi hủy đơn, giới hạn lượt voucher, lọc đơn admin và kiểm tra không còn inline JS | `tests/admin-inventory.php:1-70` | Sửa đổi ở tầng giỏ hàng/thanh toán dễ gây lỗi sai tiền hoặc lệch tồn kho mà không phát hiện sớm | **P1** |

---

## 3. Thiết Kế Đích (Target UI/UX & Technical Architecture)

### 3.1. Hệ thống Design Tokens & Quy chuẩn Giao diện (`server/public/css/tokens.css`)

Định vị phong cách: **Editorial Modern Bookstore** — ấm áp, sáng rõ, tin cậy như một hiệu sách xuất bản chính thống (nền giấy kem sáng ấm `#FAF8F5`, bề mặt thẻ trắng `#FFFFFF`, đỏ thương hiệu Sách Hay `#C92127` chỉ dùng cho điểm nhấn hành động chính và giá bán, tuyệt đối không lạm dụng nền đỏ rực tràn trang ngoài khu vực Flash Sale thật).

- **Typography (Dùng bộ WOFF2 nội bộ có sẵn trong `server/public/fonts/`):**
  - Font chính: `'Be Vietnam Pro', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif` (nạp các tệp `be-vietnam-pro-{400,500,600,700}-{vietnamese,latin}.woff2`, tổng tải ban đầu ~47 KB thay cho 176 KB `.ttf`).
  - Font mã đơn / ISBN / Voucher: `'ui-monospace', 'Cascadia Mono', 'SFMono-Regular', Consolas, monospace` (bỏ tải `jetbrains-mono.ttf` 187 KB trên Storefront).
  - Thang chữ (Type Scale):
    - `--text-xs: 0.75rem` (12px — badge, nhãn phụ, line-height `1.4`)
    - `--text-sm: 0.875rem` (14px — metadata, tác giả, bộ lọc, line-height `1.5`)
    - `--text-base: 1rem` (16px — nội dung chuẩn, ô input mobile chống tự động zoom trên iOS Safari, line-height `1.6`)
    - `--text-lg: 1.125rem` (18px — giá sản phẩm nổi bật, tiêu đề thẻ lớn)
    - `--text-xl: 1.375rem` (22px — tiêu đề kệ sách `h2`)
    - `--text-2xl: clamp(1.5rem, 2.5vw, 2.125rem)` (24–34px — tiêu đề trang `h1`)
- **Bảng màu chuẩn tương phản WCAG AA (`>= 4.5:1` cho chữ thường):**
  - `--bg-page: #FAF8F5` · `--bg-surface: #FFFFFF` · `--bg-subtle: #F3EFEA`
  - `--text-primary: #1C1917` · `--text-secondary: #57534E` · `--text-muted: #78716C`
  - `--brand-primary: #C92127` · `--brand-hover: #9F1218` · `--brand-soft: #FEF2F2`
  - `--accent-gold: #D97706` · `--status-success: #15803D` · `--status-warn: #B45309` · `--status-danger: #B91C1C`
  - `--border-subtle: #E7E2DC` · `--border-strong: #D6CFC7`
- **Hệ khoảng cách (4px/8px Grid) & Kích thước vùng chạm:**
  - `--space-1: 4px`, `--space-2: 8px`, `--space-3: 12px`, `--space-4: 16px`, `--space-5: 20px`, `--space-6: 24px`, `--space-8: 32px`, `--space-10: 40px`, `--space-12: 48px`.
  - Chiều cao vùng chạm tối thiểu trên mobile: `--tap-min: 44px`.
  - Độ rộng khung chuẩn: `--container-max: 1248px`, lề ngang mobile `16px`, desktop `24px`.
- **Chuẩn hóa duy nhất 4 mốc Responsive Breakpoints (thay cho 18 mốc rời rạc):**
  - Mobile nhỏ / chuẩn: mặc định `320px – 639px` (thiết kế gốc kiểm chuẩn tại `375px`).
  - `@media (min-width: 640px)` — Phablet / Mobile ngang (lưới sách 3 cột).
  - `@media (min-width: 768px)` — Tablet (mở thanh tìm kiếm ngang, lưới 3–4 cột).
  - `@media (min-width: 1024px)` — Desktop tiêu chuẩn (mở Sidebar lọc `/books`, bố cục 2 cột PDP & Cart, lưới 4–5 cột).
  - `@media (min-width: 1360px)` — Màn hình rộng (chỉ hiển thị mascot `side-promo` nếu còn đủ khoảng trống hai bên lề container mà không đè lên nội dung).
- **Quy hoạch lớp nổi (`z-index` tokens):**
  - `--z-sticky-header: 100` · `--z-sticky-subbar: 90` · `--z-bottom-nav: 110` · `--z-floating-chat: 115` · `--z-dropdown: 120` · `--z-drawer: 200` · `--z-modal: 300` · `--z-toast: 400`.

### 3.2. Kiến trúc Phân tách Tệp CSS, JS & PHP MVC Mới

Giữ nguyên triết lý **Zero-Framework PHP 8.3 + SQLite**, không dùng bundler phức tạp, mọi tệp tĩnh nằm trực tiếp dưới `server/public/` để tương thích cả `php -S`, `prod-router.php` lẫn Apache/cPanel `.htaccess`:

```text
php-mvc/
├── index.php                          # Entry router + Security headers + Asset cache headers
├── Http.php                           # Request/Response helpers + Strict CSP (không còn 'unsafe-inline' cho script)
├── Controllers/
│   ├── PageController.php             # Front dispatcher mỏng (~150 dòng), điều phối tới 4 Page Handlers
│   ├── StoreController.php            # JSON APIs (/api/*)
│   └── Pages/
│       ├── CatalogPage.php            # Xử lý /, /books, /danh-muc/*, /mo-hinh, /books/{id}, /wishlist
│       ├── CheckoutPage.php           # Xử lý /cart, /checkout (1-step), /checkout/success
│       ├── AccountPage.php            # Xử lý /account, /orders (lưu hồ sơ bền vững vào DB)
│       └── AdminPage.php              # Xử lý /admin, lọc đơn server-side, xuất CSV, phiếu in giao hàng
├── Models/
│   ├── Database.php                   # PDO SQLite + Migration v5 (Indexes + Customer profile columns)
│   ├── Catalog.php                    # Gom batch query trang chủ, lọc catalog có index, batch update kho
│   ├── Orders.php                     # Hỗ trợ đa ngân hàng Napas VietQR, adminOrdersFiltered(), CSV/Print data
│   ├── Accounts.php                   # Xác thực + lưu/đọc hồ sơ người nhận từ bảng customers
│   ├── BookSearchIndex.php            # Tách logic đánh chỉ mục & gợi ý nhanh khỏi BookChatbot.php
│   └── BookChatbot.php                # Chỉ giữ hội thoại tư vấn AI, gọi BookSearchIndex
└── Views/
    ├── layout.php                     # <head> nạp đúng $pageStyles & $pageScripts, Header + Instant Search + Bottom Nav
    ├── partials/
    │   ├── header-notifications.php   # Trung tâm ưu đãi & trạng thái đơn gần nhất (dữ liệu thật, không đóng cứng "5")
    │   ├── mobile-drawer.php          # Ngăn điều hướng phân nhóm + thanh Bottom Nav 5 mục trên mobile
    │   ├── catalog-header.php         # Header danh mục biên tập trang nhã (tách riêng khỏi banner Flash Sale)
    │   ├── catalog-filters.php        # Sidebar desktop / Bottom-sheet mobile cho bộ lọc sản phẩm
    │   ├── pdp-sticky-bar.php         # Thanh hành động Mua ngay / Thêm giỏ dính đáy trên mobile (< 1024px)
    │   ├── basket-cart-items.php      # Danh sách sản phẩm trong giỏ (/cart)
    │   ├── basket-checkout-form.php   # Form giao hàng + thanh toán 1 bước (/checkout)
    │   └── basket-summary.php         # Cột tóm tắt đơn + chọn voucher minh bạch trạng thái đăng nhập
    ├── checkout-success.php           # Màn hình Bước 3: Hoàn tất đơn hàng + Mã VietQR / Hướng dẫn COD
    └── admin/
        ├── dashboard-overview.php     # Thẻ KPI & biểu đồ doanh thu
        ├── orders-panel.php           # Tìm kiếm, lọc trạng thái/ngày & phân trang đơn phía máy chủ + Nút in phiếu
        ├── order-print.php            # Mẫu in phiếu giao hàng A5/A6 tối giản cho máy in nhiệt/laser
        └── vouchers-contacts.php      # Quản lý mã giảm giá & tin nhắn liên hệ

server/public/
├── css/
│   ├── tokens.css                     # Biến màu, font WOFF2 Be Vietnam Pro, spacing, z-index
│   ├── base.css                       # Reset, layout khung, Header, Instant Search dropdown, Footer, Bottom Nav, Toast
│   ├── components.css                 # Chuẩn hóa .book-card, button, badge, dialog/drawer, pagination, empty-state
│   ├── home.css                       # Hero, Service strip, Bento 9 danh mục, Flash Sale shelf, Voucher game cuối trang
│   ├── catalog.css                    # Layout /books, /danh-muc/*, /mo-hinh, Filter sheet, Quick View modal
│   ├── pdp.css                        # Trang chi tiết /books/{id}, Lightbox, Sample Reader, Reviews, Sticky Buy Bar
│   ├── checkout.css                   # /cart, /checkout 1 bước, /checkout/success
│   └── account.css                    # Auth tabs, Hồ sơ khách hàng, Lịch sử đơn, Kho voucher, Tra cứu đơn khách
└── js/
    ├── core.js                        # Event delegation (data-action), Toast, Header search suggest, Mobile drawer, Wishlist
    ├── home.js                        # Hero slider, Flash countdown, Noel tabs
    ├── catalog.js                     # Filter bottom-sheet, Quick view, Sort/View toggle
    ├── pdp.js                         # Stepper số lượng, Mua ngay, Lightbox, Đọc thử, Gửi đánh giá, Sao chép mã
    ├── checkout.js                    # Tính tổng giỏ tức thì, gọi /api/checkout/quote live, đặt hàng 1 bước, polling VietQR
    └── account.js                     # Auth tabs, Xem mật khẩu, Lọc đơn cá nhân, Tra cứu đơn vãng lai
```

*(Giữ tệp chuyển tiếp mỏng hoặc alias đường dẫn cũ nếu có liên kết ngoài, nhưng `layout.php` chỉ nạp `tokens.css + base.css + components.css` (~38 KB tổng cộng) cùng đúng 1 tệp CSS riêng của trang hiện tại (~14–25 KB), cắt giảm ~65% lượng CSS phải phân tích trên mỗi trang).*

### 3.3. Sơ đồ Wireframe Bố cục Đích (Desktop `1440px` vs Mobile `375px`)

#### A. Trang Chủ `/` — Rõ phân cấp, ưu tiên mua sách

```text
DESKTOP (1440px)                                           MOBILE (375px)
+-------------------------------------------------------+  +-------------------------------+
| [Logo Sách Hay]  [ Tìm tên sách, tác giả, ISBN... 🔍 ]|  | [☰] [Sách Hay]     [🔔] [🛒2] |
|                  `-> Gợi ý tức thì 6 sách + giá + bìa |  | [ 🔍 Tìm sách, tác giả...   ] |
| [☰ Danh mục ▾] Trang chủ | Tất cả sách | Mô hình ...  |  +-------------------------------+
+-------------------------------------------------------+  | [ HERO SLIDER 16:9 GỌN      ] |
| [ HERO SLIDER CHÍNH (8 cột, tỉ lệ 16:8) ] [2 BANNER ] |  | [ Tiêu đề + Nút Mua ngay    ] |
|                                           [PHỤ 4 CỘT] |  |           • ○ ○ ○             |
+-------------------------------------------------------+  +-------------------------------+
| [🚚 Freeship 250k] [🛡️ 100% Sách thật] [🔄 Đổi trả 7N]|  | [Văn học][Kinh tế][Manga][...]| <- Thanh chip cuộn ngang
+-------------------------------------------------------+  +-------------------------------+
| [⚡ FLASH SALE GIỜ VÀNG  ⏱ 05:12:40 ]   [Xem tất cả →]|  | ⚡ FLASH SALE    ⏱ 05:12:40   |
| [Card 1]  [Card 2]  [Card 3]  [Card 4]  [Card 5]      |  | [Card 1] [Card 2] -> vuốt ngang|
+-------------------------------------------------------+  +-------------------------------+
| [ KHÁM PHÁ THEO THỂ LOẠI (Bento 4x3 — 1 query gom)  ] |  | SÁCH BÁN CHẠY      [Tất cả →] |
| [Kinh tế (2x1)]  [Văn học]   [Kỹ năng sống]           |  | [Card 1]        [Card 2]      |
| [Thiếu nhi]      [Giáo khoa] [Manga - Comic (2x1)]    |  | [Card 3]        [Card 4]      |
| [Mô hình (2x1)]  [Ngoại văn] [Văn phòng phẩm]         |  +-------------------------------+
+-------------------------------------------------------+  | KHÁM PHÁ DANH MỤC (Lưới 2 cột)|
| [ KỆ SÁCH BÁN CHẠY / VĂN HỌC / MANGA / MÔ HÌNH      ] |  | [📚 Văn học]   [💼 Kinh tế]   |
| [Card 1]  [Card 2]  [Card 3]  [Card 4]  [Card 5]      |  | [🎌 Manga]     [🤖 Mô hình]   |
+-------------------------------------------------------+  +-------------------------------+
| [🎁 KHU SĂN VOUCHER: Lật sách mở quà (đặt cuối trang)]|  | [🎁 Lật sách nhận mã giảm giá]|
+-------------------------------------------------------+  +-------------------------------+
| [ FOOTER 4 CỘT + ĐĂNG KÝ BẢN TIN                    ] |  | [🏠 Chủ][📚 Sách][🔍][🛒][👤] | <- Bottom Nav cố định 56px
+-------------------------------------------------------+  +-------------------------------+
```

#### B. Trang Danh Sách `/books`, `/danh-muc/*`, `/mo-hinh` — Tách bạch Editorial Header & Flash Sale

```text
DESKTOP (1440px)                                           MOBILE (375px)
+-------------------------------------------------------+  +-------------------------------+
| Trang chủ / Tất cả sách / Văn học                     |  | Trang chủ / Văn học           |
| VĂN HỌC (68 đầu sách) — Tiểu thuyết & kinh điển       |  | VĂN HỌC (68 đầu sách)         |
| [Tất cả] [Tiểu thuyết] [Tản văn] [Kinh điển]          |  | [Tiểu thuyết][Tản văn][...]   |
+----------------+--------------------------------------+  +-------------------------------+
| BỘ LỌC (260px) | Hiển thị 1–16 / 68   [Sắp xếp: ▾]   |  | [🎛️ Lọc (2)]   [Sắp xếp: ▾]  | <- Thanh dính dưới Header
| - Danh mục     | [Đang lọc: Còn hàng ×] [Xóa hết]     |  | [Còn hàng ×] [Dưới 100k ×]    |
| - Khoảng giá   +--------------------------------------+  +-------------------------------+
| - Còn hàng [x] | [Card 1]  [Card 2]  [Card 3] [Card 4]|  | [Card 1]       [Card 2]       |
| - Đang giảm[ ] |  Bìa 2:3   Bìa 2:3   Bìa 2:3  Bìa 2:3|  |  Bìa 2:3        Bìa 2:3       |
| - Nhà xuất bản |  Tên 2d    Tên 2d    Tên 2d   Tên 2d |  |  Tên 2 dòng     Tên 2 dòng    |
|                |  ★4.8(12)  ★4.9(8)   ★4.7(5)  ★5.0(3)|  |  85.000 ₫ -15%  112.000 ₫     |
|                |  85.000₫   112.000₫  64.000₫  99.000₫|  |  [+ Thêm giỏ]   [+ Thêm giỏ]  |
|                |  [+ Thêm vào giỏ] (cao 40px đồng bộ) |  +-------------------------------+
+----------------+--------------------------------------+  | [« Trước]  1  [2]  3  [Sau »] |
*(Chỉ khi ?sort=sale mới bật Banner Đỏ + Đồng hồ Flash Sale)*  +-------------------------------+
```

#### C. Trang Chi Tiết Sản Phẩm `/books/{id}` — Tối ưu Above-the-Fold & Sticky CTA Mobile

```text
DESKTOP (1440px)                                           MOBILE (375px)
+-------------------------------------------------------+  +-------------------------------+
| Trang chủ / Văn học / Nhà Giả Kim                     |  | [ ẢNH BÌA SÁCH TỈ LỆ 2:3   ] |
+----------------------+--------------------------------+  | [ Nhấn để phóng to 🔍   -18%] |
| [ ẢNH BÌA LỚN 2:3 ]  | Danh mục · Đã bán 3.420 · ★4.9 |  +-------------------------------+
| [ Nút phóng to 🔍 ]  | NHÀ GIẢ KIM (H1)               |  | NHÀ GIẢ KIM                   |
|                      | Tác giả: Paulo Coelho · NXB... |  | Paulo Coelho · ★ 4.9 (24)     |
| [📖 Đọc thử trích ]  | +----------------------------+ |  | 64.000 ₫   ~79.000 ₫~  (-18%) |
| [♡ Lưu yêu thích  ]  | | 64.000 ₫  ~79.000₫~ (-18%) | |  | ● Còn 42 cuốn · Freeship 250k |
|                      | +----------------------------+ |  +-------------------------------+
| [🛡️ 100% Chính hãng] | Mã giảm: [SACH10K] [FREESHIP]  |  | [📖 Đọc thử]   [♡ Yêu thích]  |
| [📦 Bọc chống sốc ]  | Số lượng: [- 1 +] (Còn 42 cuốn)|  | Mã ưu đãi: [SACH10K] [GIAM10] |
|                      | [🛒 Thêm vào giỏ] [⚡ Mua ngay]|  | Mô tả sách (Thu gọn / Mở rộng)|
+----------------------+--------------------------------+  | Thông tin chi tiết & Đánh giá |
| [Cùng bộ sách] -> [Thông tin xuất bản & Mô tả]        |  +===============================+
| [Đánh giá khách hàng & Form gửi nhận xét]             |  | [- 1 +] [🛒 Thêm] [⚡ Mua ngay]| <- Sticky Buy Bar 64px
| [Sách cùng thể loại]                                  |  +===============================+
```

#### D. Giỏ Hàng `/cart` → Thanh Toán 1 Bước `/checkout` → Hoàn Tất `/checkout/success`

```text
LUỒNG MỚI (3 BƯỚC THẬT, KHÔNG CÒN SUBMIT 2 LẦN TẠI /checkout):

[1. /cart Giỏ hàng]                 [2. /checkout Đặt hàng 1 bước]        [3. /checkout/success Hoàn tất]
+----------------------------+      +-------------------------------+     +-------------------------------+
| Thanh tiến độ Freeship 250k|      | Cột trái:                     |     | ✓ ĐẶT HÀNG THÀNH CÔNG!        |
| Danh sách sách + Checkbox  | ---> | 1. Họ tên, SĐT, Email         | --> | Mã đơn: #SH-8F3A21C0          |
| Gợi ý mua thêm đủ Freeship |      | 2. Tỉnh/Thành, Quận, Phường   |     | - Nếu VietQR: Hiện ảnh QR +   |
| Cột phải / Sticky Mobile:  |      |    (Tự điền từ DB customers)  |     |   tự động báo "Đã thanh toán" |
| Tạm tính + Chọn Voucher    |      | 3. Chọn COD / VietQR / Quầy   |     | - Nếu COD/Quầy: Tóm tắt người |
| [Tiến hành đặt hàng (N) →] |      | Cột phải:                     |     |   nhận, thời gian giao dự kiến|
+----------------------------+      | Đổi mã/phương thức -> cập nhật|     | [Sao chép mã đơn] [Xem đơn →] |
                                    | tổng tiền LIVE qua /quote     |     +-------------------------------+
                                    | [ĐẶT HÀNG NGAY (1 CLICK) →]   |
                                    +-------------------------------+
```

---

## 4. Lộ Trình Triển Khai Theo Từng Giai Đoạn (Phased Execution Plan)

Toàn bộ công việc được chia làm **6 Phase tuần tự**. Kết thúc mỗi Phase, ứng dụng luôn ở trạng thái chạy hoàn chỉnh, vượt qua toàn bộ kiểm tra cú pháp và kiểm thử tự động trước khi sang Phase kế tiếp.

---

### PHASE 1 — Nền Tảng Dữ Liệu SQLite, Tối Ưu Truy Vấn & Mở Rộng Nghiệp Vụ Lõi (P0)

- **Mục tiêu:** Cắt giảm truy vấn trang chủ từ `37` xuống `<= 8` câu SQL; lưu hồ sơ giao hàng khách hàng bền vững vào DB; bổ sung chỉ mục SQLite; mở rộng VietQR đa ngân hàng; hỗ trợ lọc/tìm kiếm đơn hàng phía máy chủ cho `/admin`.
- **Danh sách tệp thay đổi / tạo mới:**
  - Sửa: `php-mvc/schema.sql`
  - Sửa: `php-mvc/Models/Database.php`
  - Sửa: `php-mvc/Models/Catalog.php`
  - Sửa: `php-mvc/Models/Orders.php`
  - Sửa: `php-mvc/Models/Accounts.php`
  - Tạo mới: `php-mvc/Models/BookSearchIndex.php` (tách từ `BookChatbot.php`)
  - Sửa: `php-mvc/Models/BookChatbot.php`
- **Đặc tả kỹ thuật chi tiết:**
  1. **Migration `schema_ready` lên `version = 5` trong `Database.php` & đồng bộ `schema.sql`:**
     - Mở rộng bảng `customers` thêm các cột lưu thông tin giao hàng mặc định (dùng `ALTER TABLE customers ADD COLUMN ...` an toàn trên dữ liệu hiện có): `full_name TEXT`, `phone TEXT`, `province TEXT`, `district TEXT`, `ward TEXT`, `address TEXT`, `updated_at TEXT`.
     - Tạo các chỉ mục biểu thức (SQLite Expression Indexes) tăng tốc truy vấn lọc & quản trị:
       - `CREATE INDEX IF NOT EXISTS books_active_cat ON books(active, json_extract(catalog, '$.categoryName'), sold_count DESC);`
       - `CREATE INDEX IF NOT EXISTS books_active_price ON books(active, price);`
       - `CREATE INDEX IF NOT EXISTS books_active_sold ON books(active, sold_count DESC);`
       - `CREATE INDEX IF NOT EXISTS orders_created ON orders(created_at DESC, id DESC);`
       - `CREATE INDEX IF NOT EXISTS orders_status_created ON orders(json_extract(payload, '$.order.status'), created_at DESC);`
  2. **Xóa N+1 Query trang chủ bằng `Catalog::homeBundle()`:**
     - Thêm phương thức `Catalog::homeBundle()` gom dữ liệu trang chủ:
       - Truy vấn 1 lần danh sách sách `active = 1` đang nổi bật/giảm giá hoặc gom top bìa theo danh mục bằng Window Function SQLite (`ROW_NUMBER() OVER (PARTITION BY json_extract(catalog, '$.categoryName') ORDER BY sold_count DESC)`) để lấy ngay 3 ảnh bìa + số lượng đầu sách cho cả 9 ô Bento trong **1 câu SQL duy nhất** thay vì 18 câu `browse()` lẻ trong `Views/home.php:95`.
       - Thêm tùy chọn `$withCount = true` cho `Catalog::browse()` để các kệ sách trang chủ chỉ cần `LIMIT 5` không phải chạy câu `SELECT COUNT(*)` dư thừa.
  3. **Hồ sơ khách hàng bền vững trong `Accounts.php`:**
     - Thêm `Accounts::getProfile(string $customerId): ?array` và `Accounts::updateProfile(string $customerId, array $profile): void`, đồng bộ ngược vào session khi đăng nhập để thông tin người nhận không bao giờ mất sau khi đăng xuất.
  4. **VietQR hỗ trợ đầy đủ danh mục ngân hàng Napas trong `Orders.php`:**
     - Thay điều kiện khóa cứng `970457` (Woori Bank) ở `Orders::bank()` (`Orders.php:13`) bằng bảng ánh xạ BIN Napas hợp lệ (`970436` Vietcombank, `970415` VietinBank, `970418` BIDV, `970405` Agribank, `970422` MB Bank, `970407` Techcombank, `970416` ACB, `970432` VPBank, `970423` TPBank, `970403` Sacombank, `970457` Woori Bank, cùng tùy chọn `VIETQR_BANK_NAME` trong `.env.example`). Cập nhật `Orders::transfer()` đối chiếu linh hoạt tên `gateway` hoặc số tài khoản đích.
  5. **Lọc, tìm kiếm & xuất dữ liệu đơn hàng phía server trong `Orders.php`:**
     - Thêm `Orders::adminOrdersFiltered(array $criteria, int $page = 1, int $perPage = 20): array` hỗ trợ lọc trên toàn bộ DB theo: `status`, `paymentMethod`, `q` (mã đơn, tên khách, SĐT, email không phân biệt hoa thường/dấu), `dateFrom`, `dateTo`, trả về `orders`, `total`, `page`, `pages`.
- **Rủi ro hồi quy cần tránh:**
  - Khi chạy `ALTER TABLE customers`, phải kiểm tra sự tồn tại của từng cột qua `PRAGMA table_info(customers)` trước khi thêm để chạy lại nhiều lần không báo lỗi `duplicate column name`.
  - Giữ nguyên chữ ký hàm `Orders::adminOrders(int $page)` cũ (ủy quyền sang `adminOrdersFiltered([], $page)`) để không làm gãy bất kỳ lời gọi cũ nào trước Phase 5.

---

### PHASE 2 — Hệ Thống Design Tokens, Font WOFF2 & Tách Mô-đun CSS Chuẩn `<head>` (P0/P1)

- **Mục tiêu:** Bỏ tải 363 KB font `.ttf`, kích hoạt bộ font tiếng Việt `Be Vietnam Pro` `.woff2` nội bộ; xóa toàn bộ 9 thẻ `<link rel="stylesheet">` nằm giữa `<body>`; tách tệp `sachhay.css` (175 KB) thành kiến trúc CSS mô-đun theo trang và chuẩn hóa 4 mốc responsive.
- **Danh sách tệp thay đổi / tạo mới:**
  - Tạo mới: `server/public/css/tokens.css`
  - Tạo mới: `server/public/css/base.css`
  - Tạo mới: `server/public/css/components.css`
  - Tạo mới: `server/public/css/home.css`
  - Tạo mới: `server/public/css/catalog.css`
  - Tạo mới: `server/public/css/pdp.css`
  - Tạo mới: `server/public/css/checkout.css`
  - Tạo mới: `server/public/css/account.css`
  - Sửa: `php-mvc/Views/layout.php`, `php-mvc/index.php`
  - Sửa (xóa `<link rel="stylesheet">` khỏi `<body>`): `Views/book-pairs.php`, `Views/chatbox.php`, `Views/side-promo.php`, `Views/home-christmas.php`, `Views/about.php`, `Views/about-leadership-3d.php`, `Views/giang-sinh.php`
- **Đặc tả kỹ thuật chi tiết:**
  1. **Khai báo `@font-face` chuẩn `unicode-range` trong `tokens.css`:**
     - Nạp `be-vietnam-pro-{400,500,600,700}-{vietnamese,latin,latin-ext}.woff2` từ `/fonts/` với `font-display: swap`.
     - Trong `Views/layout.php:20`, đổi `<link rel="preload" href="/fonts/plus-jakarta-sans.ttf" ...>` thành preload duy nhất 2 tệp quan trọng nhất cho màn đầu tiên: `be-vietnam-pro-400-vietnamese.woff2` và `be-vietnam-pro-700-vietnamese.woff2` (`as="font" type="font/woff2" crossorigin`).
  2. **Quản lý Asset tập trung trên `<head>`:**
     - Controller truyền mảng `$pageStyles` và `$pageScripts` vào `layout.php`.
     - Mọi trang Storefront luôn nạp ở `<head>`: `tokens.css`, `base.css`, `components.css`, `support/chatbox.css` (trừ khi ở `/checkout` tối giản) và đúng tệp CSS của route đó (`home.css` cho `/`, `catalog.css` cho `/books`, `/danh-muc/*`, `/mo-hinh`, `/wishlist`, `pdp.css` cho `/books/{id}`, `checkout.css` cho `/cart` & `/checkout*`, `account.css` cho `/account` & `/orders`).
     - Cập nhật `php-mvc/index.php` phục vụ chính xác header `Cache-Control: public, max-age=604800` cho `/css/*` và `/js/*` khi đi qua PHP router.
  3. **Dọn sạch khai báo trùng lặp của `sachhay.css`:**
     - Gộp phần CSS gốc v1 (dòng 1–142) bị ghi đè bởi dòng 143–460, loại bỏ các selector chết và đồng bộ toàn bộ 18 `@media` cũ về đúng 4 mốc chuẩn `640px / 768px / 1024px / 1360px`.
- **Rủi ro hồi quy cần tránh:**
  - Đối chiếu toàn bộ class đang được render động bởi JS (`is-active`, `unread`, `unselected`, `book-card-detailed`, `book-card-toy`, `catalog-list-mode`) để không bỏ sót bất kỳ trạng thái tương tác nào khi tách khỏi `sachhay.css`.

---

### PHASE 3 — Tái Thiết Kế Khung Giao Diện, Trang Chủ `/` & Trải Nghiệm Mobile `375px` (P0)

- **Mục tiêu:** Đưa gợi ý tìm kiếm tức thì lên thanh Search chính; xóa dữ liệu thông báo giả đóng cứng; làm mới hoàn toàn giao diện Mobile (`375px`) với Drawer phân nhóm + Bottom Nav cố định; sắp xếp lại trang chủ `/` thoáng, sang và tập trung vào sách.
- **Danh sách tệp thay đổi / tạo mới:**
  - Tạo mới: `php-mvc/Views/partials/header-notifications.php`
  - Tạo mới: `php-mvc/Views/partials/mobile-drawer.php`
  - Sửa: `php-mvc/Views/layout.php`
  - Sửa: `php-mvc/Views/home.php`
  - Sửa: `php-mvc/Views/book-card.php`
  - Sửa: `php-mvc/Views/book-pairs.php`
  - Sửa: `php-mvc/Views/side-promo.php` & `server/public/side-promo.css`
  - Tạo mới / Cập nhật: `server/public/js/core.js`, `server/public/js/home.js`
- **Đặc tả kỹ thuật chi tiết:**
  1. **Instant Search Typeahead ngay trên Header (`layout.php` + `core.js`):**
     - Nâng cấp `<form class="search" action="/books">` thành combobox có debounce `160ms` gọi `GET /api/books/suggest?q=...&limit=6`.
     - Hiển thị dropdown gồm: Ảnh bìa nhỏ `40x56px`, Tên sách (tô đậm từ khóa khớp), Tác giả, Giá bán + `%` giảm, nút dẫn thẳng tới `/books/{id}` và dòng cuối `"Xem tất cả kết quả cho '...' →"`. Hỗ trợ phím mũi tên `↑/↓`, `Enter`, `Esc` và đóng khi chạm ra ngoài trên mobile.
  2. **Thay thông báo giả bằng Trung tâm Ưu đãi & Đơn hàng thực (`header-notifications.php`):**
     - Bỏ con số giả `5` / `5 mới` đóng cứng.
     - Nếu khách đã đăng nhập hoặc có đơn trong phiên (`owner_key`), hiển thị trạng thái thật của các đơn hàng gần nhất + danh sách mã ưu đãi còn hiệu lực từ bảng `vouchers`; badge số chưa đọc được tính thực từ `localStorage` đối chiếu ID sự kiện thật (mặc định gọn, không nháy giả).
  3. **Mobile Navigation Drawer & Bottom Navigation Bar (`mobile-drawer.php`, `< 1024px`):**
     - Thay `<dialog id="mobile-menu">` thô bằng Drawer trượt mượt từ cạnh trái: Header thương hiệu + trạng thái tài khoản, Nhóm 1 (Khám phá nhanh: Trang chủ, Flash Sale, Sách bán chạy, Khu Mô hình), Nhóm 2 (8 Danh mục sách kèm số lượng đầu sách), Nhóm 3 (Tài khoản, Yêu thích, Tra cứu đơn hàng, Liên hệ).
     - Bổ sung **Bottom Navigation Bar** cố định đáy cao `56px` (+ `env(safe-area-inset-bottom)`): `Trang chủ` · `Danh mục` (mở Drawer) · `Tất cả sách` · `Giỏ hàng` (có badge số lượng live) · `Tài khoản`.
     - Tự động dịch nút nổi `sh-chat-launch` (`chatbox.css`) lên trên Bottom Nav (`bottom: calc(68px + env(safe-area-inset-bottom))`) và ẩn ở trang `/checkout` để không bao giờ che nút thanh toán.
  4. **Tái cấu trúc nhịp thị giác Trang chủ (`Views/home.php`):**
     - Khối 1: Hero Slider tỷ lệ chuẩn (tối ưu chiều cao trên mobile `200px–240px`, chữ rõ tương phản, không bị nút mũi tên đè chữ) + 2 Banner phụ bên phải trên desktop.
     - Khối 2: Thanh 4 cam kết dịch vụ mỏng gọn (trên mobile thành thanh chip danh mục cuộn ngang chạm nhanh 1 ngón).
     - Khối 3: Kệ **Flash Sale Giờ Vàng** (trên mobile cuộn ngang `scroll-snap-type: x mandatory` mượt thay vì xếp chồng quá dài).
     - Khối 4: Kệ **Sách Bán Chạy Tuyển Chọn** (5 cuốn desktop / lưới 2 cột chuẩn trên mobile).
     - Khối 5: **Bento Khám Phá Theo Thể Loại** (dùng dữ liệu đã gom sẵn từ `Catalog::homeBundle()`, 0 câu query trong View).
     - Khối 6: Các kệ chuyên mục (`Văn Học`, `Manga - Comic`, `Mô Hình`) + Khối **Săn Voucher Tương Tác (`book-pairs.php`)** đặt hợp lý ở nửa dưới trang như phần thưởng khám phá, thay vì chắn ngay dưới Hero.
     - Ẩn hoàn toàn `side-promo.php` ở màn hình `< 1360px` để hai mascot không lấn vào lề sách.
  5. **Chuẩn hóa `Views/book-card.php`:**
     - Khóa khung ảnh bìa `aspect-ratio: 2 / 3` (riêng thẻ `.book-card-toy` dùng `aspect-ratio: 1 / 1` với `padding: 8px` nền sáng sạch), tiêu đề `line-clamp: 2` có chiều cao cố định `2.6em` để các dòng giá và nút `Thêm vào giỏ` của mọi thẻ trên cùng một hàng luôn thẳng tắp tuyệt đối ở cả `375px` và `1440px`.
- **Rủi ro hồi quy cần tránh:**
  - Kiểm tra kỹ `padding-bottom` của `<body>` và `footer` trên mobile khi có Bottom Nav `56px` (hoặc Sticky Buy Bar ở PDP) để không dòng chữ cuối trang nào bị khuất.

---

### PHASE 4 — Tối Ưu Phễu Mua Hàng: `/books`, `/books/{id}`, `/cart` & Checkout 1 Bước (P0/P1)

- **Mục tiêu:** Trả lại sự trang nhã cho trang danh mục `/books`; tối ưu chuyển đổi trang chi tiết sách trên mobile bằng Sticky Buy Bar; xóa bỏ quy trình submit 2 lần ở `/checkout`, bổ sung màn hình Hoàn tất đơn hàng (Bước 3) và đồng bộ rõ điều kiện dùng Voucher.
- **Danh sách tệp thay đổi / tạo mới:**
  - Tạo mới: `php-mvc/Views/partials/catalog-header.php`
  - Tạo mới: `php-mvc/Views/partials/catalog-filters.php`
  - Tạo mới: `php-mvc/Views/partials/pdp-sticky-bar.php`
  - Tạo mới: `php-mvc/Views/partials/basket-cart-items.php`
  - Tạo mới: `php-mvc/Views/partials/basket-checkout-form.php`
  - Tạo mới: `php-mvc/Views/partials/basket-summary.php`
  - Tạo mới: `php-mvc/Views/checkout-success.php`
  - Sửa: `php-mvc/Views/books.php`, `php-mvc/Views/book.php`, `php-mvc/Views/basket.php`
  - Tạo mới: `server/public/js/catalog.js`, `server/public/js/pdp.js`, `server/public/js/checkout.js`
- **Đặc tả kỹ thuật chi tiết:**
  1. **Tách Header Danh mục khỏi Banner Flash Sale (`catalog-header.php` + `Views/books.php`):**
     - Khi `$sort === 'sale'`: giữ Banner Flash Sale đỏ + đồng hồ đếm ngược đến 24:00.
     - Khi duyệt `/books`, `/danh-muc/*`, `/mo-hinh` hoặc tìm kiếm `?q=...`: hiển thị **Editorial Category Header** nền sáng sang trọng, breadcrumb rõ, tiêu đề `H1` + số lượng sản phẩm, mô tả ngắn của thể loại và dải chip chủ đề con (`subtag`) cuộn ngang mượt.
     - Trên mobile `< 1024px`: thanh công cụ dính ngay dưới Header gồm 2 nút chuẩn `44px` `[🎛️ Bộ lọc (số tiêu chí đang bật)]` mở **Bottom-Sheet Drawer** có backdrop + nút `Xem kết quả`, và `[⇅ Sắp xếp]`.
     - Tối ưu payload HTML `/books`: bỏ nhúng chuỗi mô tả dài hàng trăm ký tự lặp lại vào thuộc tính `data-quick-view` của từng thẻ; Quick View đọc dữ liệu tóm tắt gọn hoặc lấy từ endpoint sẵn có, giảm ngay ~25–30% dung lượng HTML `/books`.
  2. **Trang chi tiết sản phẩm `/books/{id}` (`Views/book.php` + `pdp-sticky-bar.php`):**
     - Trên mobile `< 1024px`, khi khối nút mua chính cuộn khuất khỏi màn hình (`IntersectionObserver`), trượt hiện **Sticky Buy Bar** ở đáy (thay vị trí Bottom Nav riêng trên PDP): hiển thị giá bán + nút `[🛒 Thêm giỏ]` + nút nổi bật `[⚡ Mua ngay]`.
     - Thu gọn phần mô tả sách dài trên mobile với nút `Xem thêm nội dung ▾` mềm mại để khách tiếp cận nhanh bảng Thông tin xuất bản và Đánh giá thực.
  3. **Gộp `/checkout` thành 1 Bước Đặt Hàng Duy Nhất & Mở Bước 3 `/checkout/success`:**
     - Tại `/checkout`: tự động điền sẵn Họ tên, SĐT, Tỉnh/Thành, Quận/Huyện, Phường/Xã, Địa chỉ từ hồ sơ DB `customers` (nếu đã đăng nhập) hoặc phiên đặt gần nhất.
     - Khi khách chọn/nhập mã Voucher hoặc đổi phương thức thanh toán (`COD`, `BANK_TRANSFER`, `STORE_PICKUP`), `checkout.js` gọi `POST /api/checkout/quote` cập nhật tức thì Phí vận chuyển, Giảm giá voucher, Tổng thanh toán và `quoteVersion` ngay trên cột Tóm tắt mà không cần tải lại trang.
     - Minh bạch hóa Voucher cho khách vãng lai: nếu `$email === ''`, khu vực Voucher hiển thị nhãn rõ `"Miễn phí giao hàng tự động cho mọi đơn từ 250.000 ₫ (không cần mã). Đăng nhập để áp thêm 43 voucher thành viên"` kèm link `Đăng nhập nhanh` có tham số `?redirect=/checkout` quay lại đúng giỏ đang thanh toán.
     - Nút chính duy nhất tại `/checkout`: **`Đặt Hàng Ngay`** — gửi 1 request duy nhất hoàn tất kiểm tra `quote` + `Orders::place()`, tự động lưu cập nhật thông tin giao hàng vào hồ sơ khách (nếu đã đăng nhập), xóa các món đã đặt khỏi giỏ và chuyển hướng sang **`/checkout/success?code={orderCode}`**.
     - Trang mới `Views/checkout-success.php` (kích hoạt sáng **Bước 3: Hoàn Tất Đơn**): hiển thị mã đơn hàng, nút sao chép mã đơn, danh sách sách đã đặt, địa chỉ nhận; nếu đơn là `BANK_TRANSFER`, hiển thị ngay khung mã VietQR + trạng thái tự động kiểm tra thanh toán từ `/api/checkout/orders/{code}/payment`; nếu `COD` hoặc `STORE_PICKUP`, hiển thị hướng dẫn nhận hàng rõ ràng.
- **Rủi ro hồi quy cần tránh:**
  - Vẫn duy trì cơ chế khóa chống gửi trùng đơn (`Idempotency-Key` / `request_key` trong `Orders::place()`) và disable nút `Đặt Hàng Ngay` ngay khi form submit để khách bấm đúp trên mạng chậm không bao giờ tạo 2 đơn.

---

### PHASE 5 — Tách Nhỏ God-Files MVC & Hoàn Thiện Quản Trị `/admin` (P1)

- **Mục tiêu:** Tách `PageController.php` (870 dòng) và `Views/admin.php` (1.425 dòng) thành các mô-đun nhỏ dễ đọc; giải quyết dứt điểm toàn bộ tồn đọng quản trị (`A6` lọc đơn toàn DB, `A7` xuất CSV tồn kho/đơn hàng & in phiếu giao, cập nhật tồn kho/danh mục theo lô).
- **Danh sách tệp thay đổi / tạo mới:**
  - Tạo mới: `php-mvc/Controllers/Pages/CatalogPage.php`
  - Tạo mới: `php-mvc/Controllers/Pages/CheckoutPage.php`
  - Tạo mới: `php-mvc/Controllers/Pages/AccountPage.php`
  - Tạo mới: `php-mvc/Controllers/Pages/AdminPage.php`
  - Sửa: `php-mvc/Controllers/PageController.php` (thu gọn còn bộ điều phối chung + helper `render`/`seoMeta`)
  - Tạo mới: `php-mvc/Views/admin/dashboard-overview.php`, `orders-panel.php`, `order-print.php`, `vouchers-contacts.php`
  - Sửa: `php-mvc/Views/admin.php`, `php-mvc/Views/account.php`
  - Sửa: `server/public/admin.js`, `server/public/admin-books.js`, `server/public/admin.css`
  - Tạo mới: `server/public/js/account.js`
- **Đặc tả kỹ thuật chi tiết:**
  1. **Tách `PageController.php` thành 4 Page Handlers gọn sạch:**
     - `PageController` giữ khởi tạo session, kiểm tra CSRF cho `POST`, bắt `ApiError` và ủy quyền theo tiền tố đường dẫn sang `CatalogPage`, `CheckoutPage`, `AccountPage`, `AdminPage`.
     - Tại `AccountPage`: khi khách chưa đăng nhập (`$this->customer === null` và không có đơn khách vãng lai trong `owner_key`), bỏ qua truy vấn danh sách `vouchers` nặng nề, chỉ render khung Đăng nhập / Đăng ký + Tra cứu đơn hàng nhanh. Hỗ trợ tham số `?redirect=/checkout` an toàn (chỉ chấp nhận đường dẫn nội bộ bắt đầu bằng một dấu `/`).
  2. **Lọc & Tìm kiếm đơn hàng phía máy chủ trên `/admin#orders` (`A6`):**
     - Kết nối form lọc trên `orders-panel.php` (`q`, `order_status`, `payment_method`, `date_from`, `date_to`, `order_page`) trực tiếp vào `Orders::adminOrdersFiltered()` từ Phase 1 (kèm endpoint JSON nhẹ `GET /api/admin-session.php/orders` hoặc query URL mượt) để tìm chính xác đơn hàng bất kỳ trong hàng nghìn đơn, hiển thị rõ tổng số đơn khớp bộ lọc và thanh phân trang chuẩn.
  3. **Xuất CSV Tồn kho, CSV Đơn hàng theo ngày & In Phiếu Giao Hàng (`A7`):**
     - Bổ sung route quản trị được bảo vệ `GET /admin/export?type=inventory|orders&from=YYYY-MM-DD&to=YYYY-MM-DD`: stream trực tiếp tệp CSV chuẩn UTF-8 BOM (mở tiếng Việt không lỗi font trên Microsoft Excel) cho toàn bộ kho sản phẩm hoặc toàn bộ đơn hàng trong khoảng ngày.
     - Bổ sung route `GET /admin/orders/{id}/print` render `Views/admin/order-print.php`: mẫu phiếu giao hàng chuẩn khổ A5/A6 gồm Logo & địa chỉ Sách Hay, Mã đơn + Mã vạch/QR tra cứu, Người nhận + SĐT + Địa chỉ, Bảng sản phẩm + Số lượng, Số tiền thu hộ COD (`0 ₫` nếu đã thanh toán VietQR) và nút `In phiếu (Ctrl+P)` dùng `@media print`.
  4. **Cập nhật nhanh Tồn kho & Danh mục theo nhóm trên `/admin#books`:**
     - Mở rộng `Catalog::bulkUpdateInventory(string $operation, array $ids, mixed $value)` trong transaction `Database::write()` hỗ trợ: đổi danh mục hàng loạt cho các sản phẩm đang chọn, hoặc cộng thêm / đặt lại mức tồn kho theo lô (giới hạn 1–50 sản phẩm, có hộp thoại xác nhận danh sách tựa sách bị ảnh hưởng và rollback toàn bộ nếu 1 mã không hợp lệ).
- **Rủi ro hồi quy cần tránh:**
  - Mọi endpoint `/admin/export` và `/admin/orders/{id}/print` bắt buộc đi qua cả `Http::enforceAdminEdgeProtection()` lẫn `Accounts::adminAuthorized()`.
  - Trong xuất CSV, bắt buộc chống CSV Formula Injection (tiền tố dấu nháy đơn `'` nếu chuỗi người dùng nhập bắt đầu bằng `=`, `+`, `-`, `@`, `\t`, `\r`).

---

### PHASE 6 — Siết Chặt Bảo Mật CSP (0 Inline JS), Chuẩn Hóa A11y & Bộ Kiểm Thử Tự Động (P1/P2)

- **Mục tiêu:** Đưa số lượng `onclick`/`onchange`/`onsubmit` nội tuyến từ `137` về **`0`** và số khối `<script>` thực thi nội tuyến từ `8` về **`0`**; gỡ bỏ `'unsafe-inline'` khỏi `script-src` trong header `Content-Security-Policy`; đạt chuẩn bàn phím/screen-reader A11y và phủ kiểm thử tự động toàn bộ luồng trọng yếu.
- **Danh sách tệp thay đổi / tạo mới:**
  - Sửa: `php-mvc/Http.php`
  - Sửa (gỡ sạch `on*=` & `<script>` nội tuyến): `Views/layout.php`, `Views/account.php`, `Views/admin.php`, `Views/admin-books.php`, `Views/admin-login.php`, `Views/basket.php`, `Views/book.php`, `Views/book-card.php`, `Views/book-preview.php`, `Views/books.php`
  - Sửa: `server/public/js/core.js`, `catalog.js`, `pdp.js`, `checkout.js`, `account.js`, `server/public/admin.js`, `server/public/admin-books.js`
  - Tạo mới: `tests/storefront-queries.php`
  - Tạo mới: `tests/checkout-flow.php`
  - Tạo mới: `tests/admin-orders-filter.php`
  - Tạo mới: `tests/csp-security-audit.php`
  - Tạo mới: `tests/run-all.php`
- **Đặc tả kỹ thuật chi tiết:**
  1. **Chuyển 100% sự kiện sang Event Delegation (`data-action`):**
     - Thay toàn bộ `onclick="markAllNotifsRead(event)"`, `onclick="openBookQuickView(this)"`, `onclick="stepPdpQty(-1)"`, `onclick="togglePass(...)"`, `onclick="..."` trong `admin.php` bằng thuộc tính dữ liệu ngữ nghĩa (`data-action="qty-step" data-step="-1"`, `data-action="copy-voucher"`, `data-action="toggle-password"`, v.v.) bắt sự kiện tập trung ở `document.addEventListener('click', ...)` trong tệp JS tương ứng.
     - Dữ liệu khởi tạo từ PHP sang JS (ví dụ dữ liệu kho trang hiện tại ở `admin-books.php` hoặc biểu đồ ở `admin.php`) được truyền qua `<script type="application/json" id="admin-boot-data">...</script>` (không phải script thực thi, hoàn toàn hợp lệ với CSP nghiêm ngặt) và đọc bằng `JSON.parse(el.textContent)`.
  2. **Siết `Content-Security-Policy` trong `Http::sendSecurityHeaders()` (`Http.php:211`):**
     - Cập nhật `script-src 'self'` (xóa `'unsafe-inline'`; sử dụng cryptographic nonce `'nonce-...'` cho `<script type="speculationrules">` để trình duyệt Chromium chấp nhận tuyệt đối mà không phát cảnh báo console).
  3. **Kiểm tra Khả năng truy cập (Accessibility WCAG 2.1 AA):**
     - Quản lý bẫy tiêu điểm (focus trap) và trả focus về nút kích hoạt khi đóng mọi `<dialog>` / Bottom-Sheet (Mobile Menu, Filter Sheet, Quick View, Sample Reader, Lightbox, Pairs Game).
     - Đảm bảo thông báo thêm giỏ hàng, lỗi biểu mẫu và cập nhật tổng tiền Checkout có `aria-live="polite"` / `role="alert"`.
  4. **Xây dựng Bộ Kiểm Thử Tự Động CLI (`tests/`):**
     - `tests/admin-inventory.php`: Giữ nguyên và đảm bảo pass 100%, bổ sung test cập nhật tồn kho & danh mục theo lô.
     - `tests/storefront-queries.php`: Kiểm tra `Catalog::homeBundle()`, tìm kiếm không dấu `sachhay_search`, bộ lọc khoảng giá/tồn kho/giảm giá và giới hạn số câu SQL trang chủ `<= 8`.
     - `tests/checkout-flow.php`: Kiểm thử toàn trình trên SQLite `:memory:` gồm tạo tài khoản, lưu hồ sơ bền vững, báo giá `quote()`, áp voucher hợp lệ/quá hạn/hết lượt, đặt đơn `place()` chống trùng `request_key`, trừ kho chính xác, hủy đơn hoàn trả đúng kho & lượt voucher, tra cứu đơn `lookupPublic()` và hỗ trợ BIN ngân hàng Napas mới.
     - `tests/admin-orders-filter.php`: Tạo 45 đơn hàng giả lập đủ trạng thái & ngày, kiểm chứng `Orders::adminOrdersFiltered()` tìm đúng đơn ở trang 2–3, lọc đúng khoảng ngày và chống CSV Formula Injection.
     - `tests/csp-security-audit.php`: Quét tĩnh toàn bộ `php-mvc/Views/**/*.php` khẳng định `0` thuộc tính `on(click|change|submit|input|keydown|keyup)=`, `0` thẻ `<script>` thực thi không có `src`/`nonce`, `0` thẻ `<link rel="stylesheet">` lọt xuống `<body>`, và header CSP không chứa `script-src ... 'unsafe-inline'`.
     - `tests/run-all.php`: Chạy tuần tự toàn bộ suite + `php -l` mọi tệp PHP, trả mã thoát `0` khi đạt 100%.

---

## 5. Tiêu Chí Nghiệm Thu & Quy Trình Kiểm Chứng (Definition of Done & Verification Suite)

### 5.1. Bảng chỉ số mục tiêu định lượng (Before vs Target)

| Chỉ số đo lường | Hiện trạng (Baseline) | Mục tiêu sau nâng cấp (Target) | Phương pháp kiểm chứng |
|---|---:|---:|---|
| Số câu truy vấn SQLite trên `GET /` (bao gồm init) | **37 queries** | **<= 8 queries** (giảm >= 78%) | Script đo `Database` query counter & `tests/storefront-queries.php` |
| Truy vấn DB gọi trực tiếp từ `Views/*.php` | **20 queries** (`home.php` + `book-pairs.php`) | **0 query** trong tầng View | Quét AST/regex `$this->db` và `$this->catalog->browse` trong `Views/` |
| Dung lượng Font tải ở lần mở trang đầu tiên | **176.288 B** (`plus-jakarta-sans.ttf`) | **~24.000 – 47.000 B** (`be-vietnam-pro-*.woff2`) | Kiểm tra `<head>` preload & tab Network / dung lượng tệp `.woff2` |
| Dung lượng CSS nạp trên Trang chủ `/` | **~221.371 B** (`sachhay` + `store-home` + `pairs` + `side-promo` + `chatbox`) | **<= 75.000 B** (`tokens` + `base` + `components` + `home` + `chatbox`) | Đo tổng dung lượng các tệp `<link rel="stylesheet">` trên `GET /` |
| Dung lượng HTML chưa nén tại `GET /books` | **150.278 B** | **<= 105.000 B** (giảm >= 30%) | Đo `Content-Length` thực tế trên `http://127.0.0.1:8787/books` |
| Thẻ `<link rel="stylesheet">` đặt trong `<body>` | **9 vị trí** | **0 vị trí** (100% nằm trong `<head>`) | Kiểm tra tự động trong `tests/csp-security-audit.php` |
| Inline JS event handlers (`on*=`) & inline `<script>` | **137 handlers + 8 scripts** | **0 handler + 0 inline executable script** | Kiểm tra tự động trong `tests/csp-security-audit.php` |
| Chính sách `script-src` trong CSP Header | `'self' 'unsafe-inline'` | `'self' 'nonce-...'` (bỏ `'unsafe-inline'`) | Kiểm tra HTTP Response Header `Content-Security-Policy` |
| Số lần bấm Submit để hoàn tất đặt hàng tại `/checkout` | **2 lần** + không có trang Success | **1 lần bấm duy nhất** + trang `/checkout/success` | Kiểm thử luồng đặt hàng thật & `tests/checkout-flow.php` |
| Độ rộng tràn ngang (Horizontal Overflow) ở `375px` | Rải rác 18 mốc `@media` không đồng nhất | **`0px` tràn ngang** trên mọi route; nút chạm `>= 44x44px` | Kiểm thử DOM `document.documentElement.scrollWidth <= 375` |
| Phạm vi lọc & tìm kiếm đơn hàng tại `/admin` | Chỉ lọc 20 dòng đầu trên trình duyệt | **100% bản ghi** trong bảng `orders` từ máy chủ | Kiểm thử `tests/admin-orders-filter.php` với > 40 đơn |

### 5.2. Danh sách Lệnh CLI Kiểm Chứng Bắt Buộc (Windows PowerShell)

Chạy tại thư mục gốc dự án sau mỗi Phase và trước khi nghiệm thu cuối cùng:

```powershell
# 1. Kiểm tra cú pháp (Lint) toàn bộ 100% tệp PHP trong php-mvc/, server/, scripts/, tests/
Get-ChildItem -Path php-mvc,server,scripts,tests -Recurse -Filter *.php | ForEach-Object {
    & .\.php-runtime\php.exe -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "Lỗi cú pháp PHP tại $($_.FullName)" }
}

# 2. Kiểm tra cú pháp toàn bộ 100% tệp JavaScript trong server/public/
Get-ChildItem -Path server\public -Recurse -Filter *.js | Where-Object { $_.FullName -notmatch 'vendor|pear-scene' } | ForEach-Object {
    node --check $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "Lỗi cú pháp JS tại $($_.FullName)" }
}

# 3. Chạy toàn bộ bộ kiểm thử tích hợp SQLite in-memory & kiểm toán CSP/DOM
& .\.php-runtime\php.exe tests\admin-inventory.php
& .\.php-runtime\php.exe tests\run-all.php

# 4. Smoke-test HTTP Status, CSP Header & kích thước HTML trên máy chủ local 127.0.0.1:8787
@('/', '/books', '/danh-muc/van-hoc', '/books/book-02', '/mo-hinh', '/giang-sinh', '/cart', '/account', '/wishlist', '/about', '/admin', '/robots.txt', '/sitemap.xml') | ForEach-Object {
    $r = Invoke-WebRequest -UseBasicParsing -Uri "http://127.0.0.1:8787$_"
    if ($r.StatusCode -ne 200) { throw "Route $_ trả mã lỗi $($r.StatusCode)" }
    [pscustomobject]@{ Route = $_; Status = $r.StatusCode; Bytes = $r.RawContentLength; CSP = ($r.Headers['Content-Security-Policy'] -notmatch "script-src[^;]*'unsafe-inline'") }
} | Format-Table -AutoSize
```

### 5.3. Kịch bản Kiểm thử Giao diện Thực tế (`375px` Mobile & `1440px` Desktop)

1. **Trang chủ `/` (`375px` & `1440px`):** Gõ `"nha gia"` vào ô tìm kiếm trên Header → hiện danh sách gợi ý có bìa + giá trong `< 200ms`, dùng phím mũi tên/chạm mở thẳng `/books/book-02`; kiểm tra Bottom Nav 5 mục không đè lên nút Chatbox và không che chân trang; Bento 9 danh mục hiển thị đủ số lượng đầu sách và ảnh bìa; mini-game `Lật sách, mở quà` nằm gọn ở khu ưu đãi cuối trang.
2. **Danh mục `/books` & `/danh-muc/van-hoc` (`375px` & `1440px`):** Xác nhận trang danh mục thường hiển thị Editorial Header sáng rõ (không còn đồng hồ đếm ngược đỏ rực), trong khi `/books?sort=sale` hiển thị đúng giao diện Flash Sale Giờ Vàng; trên `375px` bấm `Bộ lọc` mở Bottom-Sheet mượt, lọc `Còn hàng + Dưới 100.000 ₫`, bấm `Đặt lại` xóa sạch filter; các nút `Thêm vào giỏ` trên lưới 2 cột luôn thẳng hàng ngang.
3. **Chi tiết sản phẩm `/books/book-02` (`375px`):** Cuộn xuống khu vực Mô tả & Đánh giá → thanh Sticky Buy Bar hiện ở đáy màn hình, bấm `Thêm vào giỏ` cập nhật badge giỏ hàng tức thì kèm toast thông báo; mở `Đọc thử` và `Phóng to bìa`, nhấn `Esc` hoặc nút đóng trả tiêu điểm đúng chỗ.
4. **Giỏ hàng `/cart` → Thanh toán `/checkout` → `/checkout/success`:**
   - Kịch bản khách vãng lai: Thêm sách < 250k → thấy gợi ý mua thêm để đủ Freeship → sang `/checkout` điền thông tin, bấm `Đặt Hàng Ngay` (1 click) → chuyển thẳng tới `/checkout/success?code=SH-...` hiển thị đầy đủ mã đơn, sao chép mã đơn và tra cứu lại thành công tại `/account`.
   - Kịch bản thành viên đăng nhập: Đăng ký/Đăng nhập, lưu địa chỉ, áp voucher `SACHHAY20K` tại `/checkout` → tổng tiền trừ ngay lập tức qua `/api/checkout/quote` → đặt đơn → đăng xuất rồi đăng nhập lại xác nhận Họ tên, SĐT, Địa chỉ vẫn được điền sẵn từ SQLite.
5. **Quản trị `/admin` (`375px` & `1440px`):** Đăng nhập `/admin`, tìm mã đơn bất kỳ và lọc đơn theo trạng thái + ngày từ server; bấm `In phiếu giao` mở bản in A5 sạch đẹp; bấm `Xuất CSV tồn kho` và `Xuất CSV đơn hàng` tải về tệp mở chuẩn tiếng Việt; chọn 3 sách trong kho cập nhật tồn kho theo nhóm thành công.

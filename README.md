# Sách Hay

Nhà sách trực tuyến viết bằng PHP MVC và SQLite. Khách có thể tìm sách, xem thông tin từng cuốn, thêm vào giỏ và đặt hàng. Quản trị viên quản lý sách, tồn kho và đơn hàng tại trang quản trị.

**[Tải bản báo cáo cho Windows (.zip)](https://github.com/nguyenthinhphuc294-gif/sach-hay/archive/refs/heads/report/php-mvc.zip)** · [Xem mã nguồn báo cáo](https://github.com/nguyenthinhphuc294-gif/sach-hay/tree/report/php-mvc)

## Kiến trúc và nội dung báo cáo

Dự án dùng **PHP thuần theo mô hình MVC**, lưu dữ liệu bằng SQLite qua PDO.
[Xem sơ đồ, mã nguồn từng lớp và các điểm cần cải thiện](docs/MVC.md).

| Phần trình bày | Cách minh họa |
| --- | --- |
| Danh mục | Mở `/books`, tìm theo tên, lọc danh mục rồi xem chi tiết sách. |
| Mua hàng | Thêm sách vào giỏ, thay đổi số lượng và xem tổng tiền trước khi xác nhận. |
| Khách hàng | Mở `/account` để xem hồ sơ, ưu đãi và lịch sử đơn sau khi đăng nhập. |
| Quản trị | Mở `/admin` để xem tồn kho, lọc đơn và đối chiếu doanh thu. |

**Lưu ý khi demo** — Khi bảng đơn hàng trống và chưa chọn chế độ, trang quản trị tự dùng dữ liệu minh họa. Đường dẫn `/admin?demo=revenue` cũng bật chế độ này. Xem [điều kiện trong AdminPage](php-mvc/Controllers/Pages/AdminPage.php#L35-L40). Dữ liệu mẫu ban đầu nằm tại [php-mvc/data](php-mvc/data). Các script Python tạo dữ liệu có thể ghi đè dữ liệu cục bộ. Không cần chạy chúng để mở web.

## Mở web trên Windows

1. Tải bản ZIP ở trên và giải nén toàn bộ. Mở thư mục có tệp [setup.bat](setup.bat).
2. Nhấp đúp vào **setup.bat**. Lần đầu cần Internet để tải PHP nếu máy chưa có bộ chạy của dự án.
3. Trình duyệt sẽ mở trang chủ. Giữ cửa sổ lệnh trong lúc xem và đóng cửa sổ đó khi muốn tắt web.

Trình cài đặt tự chọn cổng trống. Nếu trình duyệt chưa mở, sao chép địa chỉ hiện sau chữ **Sach Hay** trong cửa sổ lệnh. Địa chỉ này chỉ dùng trên máy đang chạy web.

### Vào trang quản trị

Bạn có thể xem cửa hàng mà không cần tài khoản quản trị. Để thử quản lý sách và đơn hàng, hãy làm theo hai bước sau.

1. Sau khi chạy setup, mở [set-admin-password.bat](set-admin-password.bat) và đặt mật khẩu riêng gồm 12–72 ký tự, có chữ hoa, chữ thường, số và ký tự đặc biệt.
2. Thêm đường dẫn **/admin** vào địa chỉ trang chủ, giữ nguyên cổng. Đăng nhập bằng tài khoản **admin** và mật khẩu vừa đặt.

Nếu quên mật khẩu, chạy lại tệp đặt mật khẩu trên máy đang lưu dữ liệu. Kho mã nguồn không kèm mật khẩu quản trị.

## Chạy bằng dòng lệnh

Cài Git và PHP 8.3 trở lên với PDO SQLite, mbstring, session và GD hỗ trợ JPEG, PNG, WebP. Kiểm tra các phần mở rộng bằng lệnh `php -m`.

~~~sh
git clone --branch report/php-mvc https://github.com/nguyenthinhphuc294-gif/sach-hay.git
cd sach-hay
php scripts/set-admin-password.php
php -S 127.0.0.1:8787 -t server/public php-mvc/dev-router.php
~~~

Mở [trang chủ](http://127.0.0.1:8787/) hoặc [trang quản trị](http://127.0.0.1:8787/admin). Nhấn Ctrl+C để dừng máy chủ. Nếu cổng 8787 đang bận, đổi cổng trong lệnh và địa chỉ trình duyệt.

## Tìm mã nguồn và dữ liệu

| Thư mục | Nội dung |
| --- | --- |
| [php-mvc/Controllers](php-mvc/Controllers) | Xử lý yêu cầu và điều phối trang |
| [php-mvc/Models](php-mvc/Models) | Truy vấn dữ liệu, xử lý giỏ hàng và đơn hàng |
| [php-mvc/Views](php-mvc/Views) | Giao diện cửa hàng và quản trị |
| [server/public](server/public) | Thư mục web công khai, gồm CSS, JavaScript, ảnh và API |
| [scripts](scripts) | Công cụ thiết lập và quản lý dữ liệu |
| [docs](docs) | Hướng dẫn vận hành và cấu hình mẫu |

Khi mở web lần đầu, ứng dụng tạo cơ sở dữ liệu tại **php-mvc/storage/sachhay.sqlite**. Sao lưu thư mục **php-mvc/storage/** trước khi thay bản cài đặt. Giữ riêng tệp **.env**, **.sachhay-admin.hash** và dữ liệu đơn hàng.

## Triển khai

- [Chạy trên Linux hoặc cPanel](php-mvc/README.md)
- [Chia sẻ bản demo qua Cloudflare Tunnel](docs/HUONG_DAN_ONLINE.md)
- [Mẫu cấu hình tên miền cố định](docs/cloudflared-config.example.yml)

Chỉ dùng các tệp **start-online.bat** và **stop-online.bat** khi muốn bật hoặc tắt chia sẻ qua Internet. Để xem trên máy cá nhân, chỉ cần **setup.bat**.

## Kiểm thử và bảo trì

Chạy `php tests/run-all.php` từ thư mục gốc để kiểm tra cú pháp và chạy [bộ kiểm thử](tests). Trên Windows sau khi chạy setup, có thể dùng `.\.php-runtime\php.exe tests/run-all.php`.

- [Hướng dẫn nâng cấp](docs/NANG_CAP.md)
- [Ghi chú phát triển](docs/notes)
- [Ảnh menu đồng bộ](public/images/menu) được tạo cùng bộ ảnh phục vụ web trong [server/public/images/menu](server/public/images/menu).

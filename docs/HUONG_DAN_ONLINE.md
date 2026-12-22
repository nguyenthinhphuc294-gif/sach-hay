# Hướng Dẫn Đưa Website Sách Hay Lên Internet (Cloudflare Tunnel)

Tài liệu ngắn gọn hướng dẫn bật, tắt, đổi mật khẩu quản trị và vận hành website **Sách Hay** (`127.0.0.1:8787`) qua **Cloudflare Tunnel** miễn phí.

---

## 1. Đặt mật khẩu Admin mới (Bắt buộc làm ngay trước khi chia sẻ link)

Mật khẩu mặc định cũ đã được vô hiệu hóa. Để tự đặt mật khẩu mạnh riêng của bạn (không lưu dạng chữ thường ở bất kỳ đâu):

1. Nhấp đúp chạy file **`set-admin-password.bat`** (hoặc chạy `.\set-admin-password.bat` trong PowerShell tại thư mục `sach-hay`).
2. Nhập mật khẩu mới (ký tự gõ vào sẽ được ẩn) thỏa điều kiện:
   - Độ dài **từ 12 đến 72 ký tự**.
   - Có đủ **chữ HOA, chữ thường, chữ số và ký tự đặc biệt**.
3. Hệ thống chỉ lưu mã băm `bcrypt (cost=12)` vào file `.sachhay-admin.hash` (nằm ngoài vùng web công khai và đã chặn truy cập trực tiếp).
4. Tên tài khoản đăng nhập tại `/admin` là: `admin`.

---

## 2. Cách Bật, Lấy Link & Tắt Website (Chế độ thử nhanh miễn phí)

> Yêu cầu máy đã cài `cloudflared`. Nếu sang máy Windows mới chưa có, mở PowerShell chạy:
> ```powershell
> winget install --id Cloudflare.cloudflared -e
> ```

### Bật website lên Internet
- Nhấp đúp vào **`start-online.bat`**.
- Script tự động khởi chạy đồng thời:
  1. Cụm máy chủ cục bộ tại `http://127.0.0.1:8787` (Node.js Gateway + 4 tiến trình PHP 8.3 giới hạn gốc tại `server/public/`).
  2. Hầm kết nối `cloudflared tunnel --url http://127.0.0.1:8787`.
- Sau vài giây, màn hình sẽ hiện **Link công khai (HTTPS)** có dạng:
  `https://xxxx-xxxx-xxxx.trycloudflare.com`
- Bạn cũng có thể xem lại link hiện tại bất cứ lúc nào trong file `.online-state\current-url.txt` hoặc cuối file `php-mvc\storage\logs\cloudflared.log`.
- Sau khi thấy thông báo thành công, bạn có thể đóng cửa sổ đen — website vẫn tiếp tục chạy ngầm.

### Tắt website (Ngắt kết nối Internet)
- Nhấp đúp vào **`stop-online.bat`**.
- Script sẽ dừng toàn bộ tiến trình `cloudflared`, Gateway và các worker PHP trên cổng `8787`.

---

## 3. Những việc cần làm khi máy tính khởi động lại

Khi Windows tắt máy, ngủ đông (Sleep/Hibernate) hoặc khởi động lại, các tiến trình chạy ngầm sẽ dừng:
1. Mở lại máy tính và đảm bảo có kết nối mạng.
2. Chạy lại **`start-online.bat`**.
3. Nếu đang dùng chế độ thử nhanh (`trycloudflare.com`), hãy **lấy lại link HTTPS mới** vừa được cấp để gửi cho người xem (link cũ trước khi khởi động lại sẽ không còn hoạt động).
4. *(Mẹo tránh máy tự tắt khi để yên)*: Vào **Settings → System → Power & battery → Screen and sleep**, chỉnh mục *When plugged in, put my device to sleep after* thành **Never**.

---

## 4. Các hạn chế cần lưu ý

- **Máy tính phải luôn bật và có mạng**: Website chạy trực tiếp từ máy của bạn; tắt máy hoặc mất mạng thì khách không truy cập được.
- **Link `*.trycloudflare.com` ĐỔI MỚI mỗi lần chạy lại**: Chế độ thử nhanh không cần tài khoản Cloudflare và không cần mua tên miền, nhưng địa chỉ `trycloudflare.com` sẽ thay đổi mỗi khi bật lại `start-online.bat`, có giới hạn băng thông/tốc độ của Cloudflare Quick Tunnel và **chỉ nên dùng để thử nghiệm hoặc demo ngắn hạn**.
- Để có **địa chỉ cố định lâu dài** và bật được **Cloudflare Access** bảo vệ `/admin`, hãy chuyển sang Mục 5 & 6 bên dưới.

---

## 5. Chế độ cố định với tên miền riêng (Named Tunnel)

Khi bạn đã có tên miền riêng và đã thêm tên miền đó vào tài khoản Cloudflare của bạn, hãy mở **PowerShell** và tự chạy lần lượt các lệnh sau (thay `<TEN_MIEN_CUA_BAN>`, `<TUNNEL_ID>`, `<TEN_USER_WINDOWS>` bằng thông tin thật của bạn):

### Bước 1: Đăng nhập Cloudflare trên trình duyệt
```powershell
cloudflared tunnel login
```
*(Trình duyệt sẽ mở ra để bạn tự đăng nhập và chọn tên miền — chứng chỉ sẽ lưu tại `C:\Users\<TEN_USER_WINDOWS>\.cloudflared\cert.pem`).*

### Bước 2: Tạo Named Tunnel cố định
```powershell
cloudflared tunnel create sach-hay
```
*(Ghi lại mã `<TUNNEL_ID>` dạng UUID xuất hiện trên màn hình).*

### Bước 3: Gắn tên miền (DNS CNAME) vào Tunnel
```powershell
cloudflared tunnel route dns sach-hay sachhay.<TEN_MIEN_CUA_BAN>
```

### Bước 4: Tạo file cấu hình `cloudflared-config.yml` và cập nhật `APP_URL`
1. Sao chép [tệp mẫu trong thư mục docs](cloudflared-config.example.yml) thành **`cloudflared-config.yml`** ở thư mục gốc, bên cạnh `start-online.bat`.
2. Mở `cloudflared-config.yml` và điền `<TUNNEL_ID>`, `<TEN_USER_WINDOWS>`, `sachhay.<TEN_MIEN_CUA_BAN>`.
3. Mở file `.env` trong thư mục `sach-hay` và điền:
   ```env
   APP_URL=https://sachhay.<TEN_MIEN_CUA_BAN>
   ```
4. Từ lúc này, mỗi khi chạy **`start-online.bat`**, script sẽ tự phát hiện `cloudflared-config.yml` và chạy tên miền cố định của bạn!

### Bước 5 (Tùy chọn): Cài `cloudflared` chạy tự động như Dịch vụ Windows (Windows Service)
Mở **PowerShell (Run as Administrator)**:
```powershell
mkdir C:\Windows\System32\config\systemprofile\.cloudflared -Force
copy "C:\Users\<TEN_USER_WINDOWS>\.cloudflared\<TUNNEL_ID>.json" "C:\Windows\System32\config\systemprofile\.cloudflared\"
copy ".\cloudflared-config.yml" "C:\Windows\System32\config\systemprofile\.cloudflared\config.yml"
# Chỉnh đường dẫn credentials-file trong file config.yml vừa chép về C:\Windows\System32\config\systemprofile\.cloudflared\<TUNNEL_ID>.json
cloudflared service install
sc.exe start cloudflared
```
*(Và dùng Task Scheduler chạy `node scripts\prod-server.mjs` khi khởi động máy nếu muốn tự bật cả PHP server).*

---

## 6. Bảo vệ thêm trang `/admin` (Cloudflare Access hoặc chặn IP/Mật khẩu lớp 2)

### Cách A (Khuyên dùng khi có tên miền riêng): Cloudflare Access miễn phí (Zero Trust)
1. Đăng nhập bảng điều khiển **Cloudflare Zero Trust** (`https://one.dash.cloudflare.com/`) — gói **Free** miễn phí tới 50 người dùng.
2. Vào **Access → Applications → Add an application → Self-hosted**.
3. Đặt tên ứng dụng: `Sach Hay Admin`, Subdomain: `sachhay`, Domain: `<TEN_MIEN_CUA_BAN>`, **Path**: `admin` *(thêm 1 ứng dụng hoặc path thứ hai cho `api/admin-session.php` để khóa cả API đăng nhập quản trị)*.
4. Ở bước **Policy**: đặt tên `Chi Minh Toi`, Action = **Allow**, phần Include chọn **Emails** → nhập địa chỉ email cá nhân của bạn.
5. Lưu lại. Từ nay bất kỳ ai mở `/admin` đều bị Cloudflare chặn ngay từ ngoài biên và yêu cầu nhập mã OTP gửi về đúng email của bạn trước khi thấy trang đăng nhập của Sách Hay.

### Cách B (Dùng được ngay cả với `trycloudflare.com` không cần tài khoản Cloudflare)
Mở file **`.env`** trong thư mục `sach-hay` để bật một hoặc cả hai lớp khóa phụ có sẵn ở phía máy chủ:
1. **Giới hạn theo địa chỉ IP** (`ADMIN_ALLOWED_IPS`):
   ```env
   ADMIN_ALLOWED_IPS=127.0.0.1,::1,<IP_4G_HOAC_MANG_NHA_CUA_BAN>
   ```
2. **Khóa HTTP Basic Auth lớp 2 trước `/admin`**:
   Tạo mã băm mật khẩu lớp 2 bằng lệnh:
   ```powershell
   .\.php-runtime\php.exe -r "echo password_hash(trim(fgets(STDIN)), PASSWORD_BCRYPT) . PHP_EOL;"
   ```
   Sau đó dán tên người dùng và mã băm vừa tạo vào `.env` (`ADMIN_BASIC_AUTH_USER=...` và `ADMIN_BASIC_AUTH_HASH="..."`).

---

## 7. Đường dẫn lưu Log & Sao lưu an toàn

- Cơ sở dữ liệu: `php-mvc\storage\sachhay.sqlite` *(nằm ngoài `server/public`, đã chặn 403 trên web)*.
- Nhật ký lỗi PHP & Tunnel: `php-mvc\storage\logs\php-error.log`, `cloudflared.log` *(đã tắt `display_errors=0` trên trình duyệt)*.
- Để sao lưu dữ liệu đơn hàng và kho sách: chỉ cần copy toàn bộ thư mục `php-mvc\storage\` ra ổ đĩa an toàn sau khi chạy `stop-online.bat`.

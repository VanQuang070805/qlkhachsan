# Rosaliza Hotel — Hướng dẫn Khôi phục & Chạy lại từ đầu bằng Docker (Nhánh `Final`)

Nếu bạn xóa toàn bộ container/image Docker cũ hoặc sang máy mới, chỉ cần **clone nhánh `Final`**, điền file `.env.docker`, và chạy `docker compose up -d --build` là toàn bộ **20 container** (MySQL 8.0, Redis Cache, Redis Queue, Kafka KRaft, 3 cổng Laravel + Nginx, Chatbot LangGraph/RAG + Worker, Scheduler) sẽ tự build lại image, nạp sẵn dữ liệu mẫu + chạy migration + đồng bộ tri thức RAG hoàn toàn tự động.

---

## 1. Clone mã nguồn nhánh `Final`

```bash
git clone -b Final https://github.com/VanQuang070805/qlkhachsan.git
cd qlkhachsan
```

## 2. Tạo file cấu hình `.env.docker`

- **Windows (PowerShell):**
  ```powershell
  Copy-Item .env.docker.example .env.docker
  ```
- **Ubuntu / Linux:**
  ```bash
  cp .env.docker.example .env.docker
  ```

Mở `.env.docker` và điền các giá trị thật (các mục khác đã đặt sẵn giá trị chuẩn):
1. **Bắt buộc để hệ thống khởi động:**
   - `APP_KEY`: chuỗi `base64:...` (tạo nhanh bằng `openssl rand -base64 32` rồi thêm `base64:` phía trước).
   - `DB_PASSWORD`, `MYSQL_ROOT_PASSWORD`: đặt mật khẩu bất kỳ (ví dụ `RoyalPass@2026`).
   - `LANGGRAPH_INTERNAL_API_KEY`, `LANGGRAPH_TOOL_API_KEY`: đặt 2 chuỗi ngẫu nhiên dài (ít nhất 24 ký tự).
2. **Dịch vụ ngoài (điền để dùng đầy đủ AI, Email, Google, Thanh toán):**
   - `GOOGLE_API_KEY`: Gemini API Key cho Trợ lý AI Pico (RAG + Chat).
   - `MAIL_USERNAME`, `MAIL_PASSWORD`: Gmail + App Password 16 ký tự (gửi OTP, QR check-in, hoàn tiền).
   - `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`: Đăng nhập Google OAuth.
   - `VNPAY_*`, `MOMO_*`, `ZALOPAY_*`, `SEPAY_TOKEN`: Các cổng thanh toán Sandbox & VietQR.
3. **Lưu ý khi deploy lên Server Ubuntu HTTPS (3 tên miền):**
   - Cập nhật `APP_ENV=production`, `SESSION_SECURE_COOKIE=true`, `CUSTOMER_PORTAL_URL=https://rosalizahotel.duckdns.org`, `STAFF_PORTAL_URL=https://rosaliza-staff.duckdns.org`, `ADMIN_PORTAL_URL=https://rosaliza-admin.duckdns.org`, `GOOGLE_REDIRECT_URI=https://rosalizahotel.duckdns.org/auth/google/callback`.

## 3. Build toàn bộ Image & Khởi chạy 20 Container

- **Windows (PowerShell) hoặc Ubuntu:**
  ```bash
  docker compose --env-file .env.docker up -d --build
  ```
- Kiểm tra trạng thái:
  ```bash
  docker compose --env-file .env.docker ps
  ```
  Khi `app-init`, `chatbot-init`, `kafka-init` chạy xong (`Exited (0)`) và các container còn lại `Up / healthy` là sẵn sàng!

## 4. Địa chỉ truy cập (Local Docker)

- **Cổng Khách hàng:** http://localhost:18080
- **Cổng Nhân viên:** http://localhost:18081/staff/login (mặc định: `staff` / `123456`)
- **Cổng Quản trị:** http://localhost:18082/admin/login (mặc định: `admin` / `123456`)

## 5. Các lệnh vận hành thường dùng

- **Tắt tạm (giữ nguyên toàn bộ dữ liệu DB/Volumes):**
  ```bash
  docker compose --env-file .env.docker stop
  ```
- **Bật lại nhanh (không cần build lại):**
  ```bash
  docker compose --env-file .env.docker up -d
  ```
- **Xóa sạch dữ liệu cũ và khởi tạo lại từ đầu (chú ý mất dữ liệu DB hiện tại):**
  ```bash
  docker compose --env-file .env.docker down -v
  docker compose --env-file .env.docker up -d --build
  ```

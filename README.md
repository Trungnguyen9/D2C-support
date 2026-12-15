# AI Customer Support System for D2C Businesses

Ứng dụng MVP hỗ trợ chăm sóc khách hàng đa tenant cho doanh nghiệp D2C, gồm catalog, đơn hàng COD, Knowledge Base, AI chat có handoff sang nhân viên và dashboard quản trị.

## Công nghệ

- Laravel 12, PHP 8.2+
- Blade, Tailwind CSS 4, Alpine.js
- MySQL 8 / Laragon
- PHPUnit 11
- OpenRouter cho AI (chưa bắt buộc cấu hình trong giai đoạn demo)

## Tính năng chính

- Đăng ký tenant, đăng nhập và phân quyền tenant/platform
- Tenant Admin tạo và quản lý Support Staff riêng cho shop của mình; mỗi tài khoản workspace chỉ thuộc một shop
- Quản lý danh mục, sản phẩm, biến thể và tồn kho
- Giỏ hàng theo tenant và Customer Account (giỏ khách được gộp vào tài khoản khi đăng nhập), checkout COD và lịch sử đơn hàng
- Knowledge Base với chunking và MySQL FULLTEXT
- Chat AI, tool calling có scope tenant/customer, human handoff
- Inbox nhân viên, ticket, ghi chú nội bộ
- Dashboard tenant và platform
- Tenant isolation cho dữ liệu, queue và AI tools

## Kiến trúc

Dự án sử dụng Modular Monolith: Controllers mỏng, Services theo domain, Policies, Form Requests và `tenant_id` làm ranh giới dữ liệu. Tenant context được resolve qua workspace membership hoặc slug của storefront.

Workspace Profile cho Tenant Admin và Support Staff cho phép cập nhật tên, xem email và đổi mật khẩu bằng xác minh mật khẩu hiện tại. Vai trò và tenant không thể thay đổi qua Profile.

Tài liệu chi tiết:

- `docs/product/PRD.md`
- `docs/architecture/ARCHITECTURE.md`
- `docs/design/DESIGN.md`
- `docs/development/SETUP.md`
- `docs/testing/TESTING.md`
- `docs/api/API.md`

## Cài đặt và database

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=DatabaseSeeder
npm install
npm run build
php artisan serve
```

Để nạp riêng dữ liệu demo đa tenant: `php artisan db:seed --class=DatabaseSeeder` hoặc `php artisan db:seed --class=Database\Seeders\DemoSaaSSeeder`. Không chạy `migrate:fresh` trên database đã có dữ liệu sản phẩm.

Cấu hình MySQL trong `.env`, sau đó đối với database mới chạy migration. Database hiện có `d2c_support` đã có bảng nghiệp vụ; không chạy `migrate:fresh` hoặc `db:wipe`. Xem `docs/database/seed.sql` để import dữ liệu demo thủ công.

## Tài khoản demo (DemoSaaSSeeder)

| Role | Shop/Tenant | Email | Password | Access URL |
|---|---|---|---|---|
| Platform Super Admin | All | `superadmin@d2csupport.test` | `Password123!` | `/login` → `/platform/dashboard` |
| Lumiere Support Staff | Lumiere Skincare | `staff@lumiere.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Lumiere Support Staff 2 | Lumiere Skincare | `staff2@lumiere.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Aura Support Staff | Aura Atelier | `staff@aura.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Aura Support Staff 2 | Aura Atelier | `staff2@aura.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Terra Botanics Admin | Terra Botanics | `admin@terra.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Terra Botanics Staff | Terra Botanics | `staff@terra.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Terra Botanics Staff 2 | Terra Botanics | `staff2@terra.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Urban Nest Admin | Urban Nest | `admin@urbannest.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Urban Nest Staff | Urban Nest | `staff@urbannest.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Urban Nest Staff 2 | Urban Nest | `staff2@urbannest.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Lumiere Tenant Admin | Lumiere Skincare | `admin@lumiere.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Aura Tenant Admin | Aura Atelier | `admin@aura.test` | `Password123!` | `/login` → `/workspace/dashboard` |
| Customer (Shop A) | Lumiere Skincare | `customer@gmail.com` | `password_lumiere` | `/t/lumiere-skincare/login` |
| Customer (Shop B) | Aura Atelier | `customer@gmail.com` | `password_aura` | `/t/aura-atelier/login` |
| Customer (Shop C) | Terra Botanics | `customer@terra.test` | `Password123!` | `/t/terra-botanics/login` |
| Customer (Shop D) | Urban Nest | `customer@urbannest.test` | `Password123!` | `/t/urban-nest/login` |

Demo seeder tạo 4 tenants hoạt động; mỗi tenant có một admin, 2 support staff và 5 sản phẩm có biến thể.

Cấu trúc Customer Account là Option A: cùng email có thể tồn tại ở hai shop với `tenant_id + email` là duy nhất; mật khẩu và session được cô lập theo shop.

Mỗi user trong `tenant_user_memberships` chỉ có tối đa một membership; tenant admin chỉ tạo tài khoản `support_staff` cho shop hiện tại. Migration ownership giữ lại một membership hiện hữu (ưu tiên tenant admin active, sau đó membership active và ID nhỏ nhất) nếu phát hiện tài khoản cũ được gán nhiều shop.

Cart được lưu trong session, khóa theo tenant và Customer Account đã đăng nhập; giỏ guest của tenant được gộp vào account sau khi đăng nhập/đăng ký. Customer Chat xác thực bằng guard `customer`, kiểm tra conversation theo account/profile và tenant, đồng thời lưu khách vào `messages.sender_customer_account_id`.

AI được gọi sau khi lưu tin nhắn qua `ProcessAiReplyJob::dispatchSync()`: orchestration tải lịch sử và Knowledge Base đúng tenant, gọi OpenRouter, lưu phản hồi với `sender_type=ai`, hoặc chuyển handoff với thông báo dễ hiểu khi provider lỗi. Cấu hình thật dùng `OPENROUTER_API_KEY` cùng các tùy chọn `OPENROUTER_BASE_URL`, `OPENROUTER_MODEL`, `OPENROUTER_TIMEOUT`; không đưa key vào mã nguồn. Automated tests dùng `Http::fake()` và không gọi OpenRouter thật.

## Chạy kiểm thử

```powershell
php artisan test
npm run build
```

Các test AI dùng `Http::fake()`; không có xác minh với OpenRouter thật nếu môi trường chưa được cấu hình credential hợp lệ.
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
- Quản lý danh mục, sản phẩm, biến thể và tồn kho
- Giỏ hàng, checkout COD và lịch sử đơn hàng
- Knowledge Base với chunking và MySQL FULLTEXT
- Chat AI, tool calling có scope tenant/customer, human handoff
- Inbox nhân viên, ticket, ghi chú nội bộ
- Dashboard tenant và platform
- Tenant isolation cho dữ liệu, queue và AI tools

## Kiến trúc

Dự án sử dụng Modular Monolith: Controllers mỏng, Services theo domain, Policies, Form Requests và `tenant_id` làm ranh giới dữ liệu. Tenant context được resolve qua workspace membership hoặc slug của storefront.

Tài liệu chi tiết:

- `docs/product/PRD.md`
- `docs/architecture/ARCHITECTURE.md`
- `docs/design/DESIGN.md`
- `docs/development/SETUP.md`
- `docs/testing/TESTING.md`
- `docs/api/API.md`

## Cài đặt nhanh

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
npm run build
php artisan serve
```

Cấu hình MySQL trong `.env`, sau đó đối với database mới chạy migration. Database hiện có `d2c_support` đã có bảng nghiệp vụ; không chạy `migrate:fresh` hoặc `db:wipe`. Xem `docs/database/seed.sql` để import dữ liệu demo thủ công.

## Tài khoản demo

Sau khi seed:

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Platform Super Admin | `superadmin@d2csupport.test` | `Password123!` |
| Tenant Admin | `admin@lumiere.test` | `Password123!` |
| Support Staff | `staff@lumiere.test` | `Password123!` |
| Customer | `customer@example.test` | `Password123!` |

## Chạy kiểm thử

```powershell
php artisan test
npm run build
```

Kết quả hiện tại: 18 tests passed, 77 assertions. OpenRouter không được gọi trong test; các response lỗi AI được mô phỏng bằng `Http::fake()`.
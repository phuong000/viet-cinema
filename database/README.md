# Viet Cinema database

Baseline ERD v1.0 được duyệt ngày 28/11/2026. Schema VC-009 dùng MySQL Community 8.0.30, InnoDB và utf8mb4. `schema.sql` và migrations 001–009 dựng cùng một schema trống. `manifest.json` cố định thứ tự, số câu lệnh, loại DDL và SHA-256. [Từ điển dữ liệu](../docs/DATA_DICTIONARY.md) · [ERD VC-009](../docs/erd/schema-009.md)

## MySQL runtime, seed và integration

1. Chạy `tests/Integration/Database/run.ps1` với đường dẫn PHP và MySQL đã cài. Runner tạo instance loopback mới và xác minh phiên bản, quyền, PID và data directory. Phiên PDO dùng UTC.
2. Runner kiểm checksum, tạo `viet_cinema_schema_test` bằng `schema.sql` và `viet_cinema_test` bằng migration theo manifest. Runner kiểm danh sách bảng sau mỗi migration, ghi kết quả ra stdout và đối chiếu metadata trước khi nạp fixture.
3. Chạy chế độ mặc định để kiểm seed, PDO, constraints và tranh chấp. Dùng `-SchemaOnly` để kiểm DDL, `-Upgrade` để kiểm dữ liệu qua các lần nâng cấp 007–009, hoặc `-Dev` để mở instance đã seed. [Hướng dẫn Windows và cấu hình PDO](../docs/DATABASE_SETUP_GUIDE.md) · [Seed mẫu](seeds/README.md)

Có thể kiểm checksum độc lập bằng PowerShell. Các file SQL dùng UTF-8 và LF.

```powershell
$vcManifest = Get-Content -Raw -LiteralPath database/manifest.json | ConvertFrom-Json
foreach ($vcEntry in @($vcManifest.schema) + @($vcManifest.migrations)) {
    $vcPath = Join-Path database $vcEntry.path
    $vcHash = (Get-FileHash -Algorithm SHA256 -LiteralPath $vcPath).Hash
    if ($vcHash -ine $vcEntry.sha256) { throw "Checksum mismatch: $vcPath" }
}
```

## Khôi phục khi DDL dừng giữa chừng

MySQL `CREATE TABLE` và `ALTER TABLE` có implicit commit. Khi có lỗi, giữ nhật ký ngoài DB gồm tên database, mã migration, SHA-256, UTC, người chạy và số thứ tự câu lệnh. Lọc credentials, hash tài khoản, QR và dữ liệu cá nhân. Dùng `SHOW CREATE TABLE` và `information_schema` để xác định phần đã áp. Với instance test dùng một lần, tạo instance sạch và chạy lại. Với database cần giữ dữ liệu, xác minh phần đã áp và review migration sửa tiến tới. [MySQL implicit commit](https://dev.mysql.com/doc/refman/8.0/en/implicit-commit.html)

[Báo cáo runtime](../docs/DATABASE_RUNTIME_REPORT.md) · [Báo cáo kiểm thử](../docs/DATABASE_TEST_REPORT.md)

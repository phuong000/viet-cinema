<?php
$pageTitle = "Đặt vé thành công";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
    <!-- Steps -->
    <div class="booking-steps">
        <div class="step done">
            <div class="step-number"><i class="fas fa-check"></i></div>
            <span>Chọn suất</span>
        </div>
        <div class="step done">
            <div class="step-number"><i class="fas fa-check"></i></div>
            <span>Chọn ghế</span>
        </div>
        <div class="step done">
            <div class="step-number"><i class="fas fa-check"></i></div>
            <span>Combo & Thanh toán</span>
        </div>
        <div class="step active">
            <div class="step-number">4</div>
            <span>Hoàn tất</span>
        </div>
    </div>

    <div class="result-box">
        <div class="result-icon">
            <i class="fas fa-check"></i>
        </div>
        
        <h2 style="margin-bottom: 8px;">Đặt vé thành công!</h2>
        <p style="color: var(--text-secondary); margin-bottom: 24px;">
            Cảm ơn bạn đã đặt vé tại <strong>Viet Cinema</strong>
        </p>

        <div style="background: var(--bg); border-radius: var(--radius-sm); padding: 20px; text-align: left; margin-bottom: 24px;">
            <div class="summary-row">
                <span>Mã đơn hàng</span>
                <span style="font-weight: 700; color: var(--primary);">VC20261129001</span>
            </div>
            <div class="summary-row">
                <span>Phim</span>
                <span>Avengers: Endgame</span>
            </div>
            <div class="summary-row">
                <span>Suất chiếu</span>
                <span>19:30 - 30/11/2026</span>
            </div>
            <div class="summary-row">
                <span>Phòng</span>
                <span>Phòng 3</span>
            </div>
            <div class="summary-row">
                <span>Ghế</span>
                <span style="color: var(--primary); font-weight: 600;">C4, C5</span>
            </div>
            <div class="summary-row">
                <span>Tổng tiền</span>
                <span style="font-weight: 700;">180.000 đ</span>
            </div>
        </div>

        <!-- QR Code -->
        <p style="margin-bottom: 8px; font-weight: 600;">Mã QR nhận vé</p>
        <div class="qr-code">
            <!-- Placeholder QR - sau này tích hợp thư viện thật -->
            <div style="text-align: center;">
                <i class="fas fa-qrcode" style="font-size: 80px; color: #333;"></i>
                <p style="margin-top: 8px; font-size: 0.8rem;">VC20261129001</p>
            </div>
        </div>
        <p style="color: var(--text-secondary); font-size: 0.85rem; margin-top: 12px;">
            Vui lòng đưa mã QR này tại quầy để nhận vé
        </p>

        <div style="display: flex; gap: 12px; justify-content: center; margin-top: 32px;">
            <a href="/VietCinema/" class="btn btn-outline">Về trang chủ</a>
            <a href="#" class="btn btn-primary">Xem lịch sử đặt vé</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
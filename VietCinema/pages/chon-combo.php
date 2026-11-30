<?php
$pageTitle = "Chọn combo & Thanh toán";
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
        <div class="step active">
            <div class="step-number">3</div>
            <span>Combo & Thanh toán</span>
        </div>
        <div class="step">
            <div class="step-number">4</div>
            <span>Hoàn tất</span>
        </div>
    </div>

    <div class="booking-layout">
        <!-- Left content -->
        <div>
            <!-- Combo Section -->
            <h3 style="margin-bottom: 20px;">Chọn combo bắp nước</h3>
            <div class="combo-grid">
                <div class="combo-card" data-price="89000" data-name="Combo Solo">
                    <img src="https://via.placeholder.com/240x140/1a1a1a/ffffff?text=Combo+Solo" alt="Combo Solo">
                    <h4>Combo Solo</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">1 Bắp vừa + 1 Nước ngọt</p>
                    <div class="combo-price">89.000 đ</div>
                </div>

                <div class="combo-card" data-price="129000" data-name="Combo Couple">
                    <img src="https://via.placeholder.com/240x140/1a1a1a/ffffff?text=Combo+Couple" alt="Combo Couple">
                    <h4>Combo Couple</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">1 Bắp lớn + 2 Nước ngọt</p>
                    <div class="combo-price">129.000 đ</div>
                </div>

                <div class="combo-card" data-price="189000" data-name="Combo Family">
                    <img src="https://via.placeholder.com/240x140/1a1a1a/ffffff?text=Combo+Family" alt="Combo Family">
                    <h4>Combo Family</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">2 Bắp lớn + 3 Nước ngọt</p>
                    <div class="combo-price">189.000 đ</div>
                </div>

                <div class="combo-card" data-price="69000" data-name="Chỉ bắp">
                    <img src="https://via.placeholder.com/240x140/1a1a1a/ffffff?text=Bap+Rang" alt="Bắp rang">
                    <h4>Bắp rang bơ</h4>
                    <p style="color: var(--text-secondary); font-size: 0.9rem;">Bắp lớn</p>
                    <div class="combo-price">69.000 đ</div>
                </div>
            </div>

            <!-- Discount Code -->
            <h3 style="margin-bottom: 16px;">Mã giảm giá</h3>
            <div class="discount-box">
                <input type="text" id="discountCode" placeholder="Nhập mã giảm giá...">
                <button class="btn btn-outline" onclick="applyDiscount()">Áp dụng</button>
            </div>
            <p id="discountMessage" style="color: var(--success); font-size: 0.9rem; margin-bottom: 24px; display: none;"></p>

            <!-- Payment Method -->
            <h3 style="margin-bottom: 16px;">Phương thức thanh toán</h3>
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <label style="display: flex; align-items: center; gap: 12px; background: var(--surface); padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border); cursor: pointer;">
                    <input type="radio" name="payment" value="momo" checked style="accent-color: var(--primary);">
                    <span>Ví MoMo</span>
                </label>
                <label style="display: flex; align-items: center; gap: 12px; background: var(--surface); padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border); cursor: pointer;">
                    <input type="radio" name="payment" value="vnpay" style="accent-color: var(--primary);">
                    <span>VNPay / Thẻ ngân hàng</span>
                </label>
                <label style="display: flex; align-items: center; gap: 12px; background: var(--surface); padding: 16px; border-radius: var(--radius-sm); border: 1px solid var(--border); cursor: pointer;">
                    <input type="radio" name="payment" value="zalopay" style="accent-color: var(--primary);">
                    <span>ZaloPay</span>
                </label>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h3>Hóa đơn</h3>
            
            <div class="summary-row">
                <span>Phim</span>
                <span>Avengers: Endgame</span>
            </div>
            <div class="summary-row">
                <span>Suất chiếu</span>
                <span>19:30 - 30/11</span>
            </div>
            <div class="summary-row">
                <span>Ghế</span>
                <span style="color: var(--primary);">C4, C5</span>
            </div>
            <div class="summary-row">
                <span>Vé (2 x 90.000)</span>
                <span>180.000 đ</span>
            </div>
            
            <div class="summary-row" id="comboRow" style="display: none;">
                <span id="comboName">Combo</span>
                <span id="comboPrice">0 đ</span>
            </div>
            
            <div class="summary-row" id="discountRow" style="display: none;">
                <span>Giảm giá</span>
                <span id="discountAmount" style="color: var(--success);">-0 đ</span>
            </div>
            
            <div class="summary-row total">
                <span>Tổng cộng</span>
                <span id="finalTotal">180.000 đ</span>
            </div>

            <a href="ket-qua.php" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 20px;">
                Thanh toán <i class="fas fa-lock"></i>
            </a>
            
            <p style="text-align: center; color: var(--text-secondary); font-size: 0.8rem; margin-top: 12px;">
                Bằng việc thanh toán, bạn đồng ý với điều khoản của Viet Cinema
            </p>
        </div>
    </div>
</div>

<script>
    let comboPrice = 0;
    let discount = 0;
    const ticketPrice = 180000;

    // Combo selection
    document.querySelectorAll('.combo-card').forEach(card => {
        card.addEventListener('click', function() {
            document.querySelectorAll('.combo-card').forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            
            comboPrice = parseInt(this.dataset.price);
            document.getElementById('comboRow').style.display = 'flex';
            document.getElementById('comboName').textContent = this.dataset.name;
            document.getElementById('comboPrice').textContent = comboPrice.toLocaleString('vi-VN') + ' đ';
            
            updateTotal();
        });
    });

    function applyDiscount() {
        const code = document.getElementById('discountCode').value.trim().toUpperCase();
        const msg = document.getElementById('discountMessage');
        
        if (code === 'VIET2026') {
            discount = 30000;
            msg.style.display = 'block';
            msg.style.color = 'var(--success)';
            msg.textContent = 'Áp dụng thành công mã VIET2026 (-30.000đ)';
            document.getElementById('discountRow').style.display = 'flex';
            document.getElementById('discountAmount').textContent = '-30.000 đ';
        } else if (code === '') {
            msg.style.display = 'block';
            msg.style.color = 'var(--danger)';
            msg.textContent = 'Vui lòng nhập mã giảm giá';
            discount = 0;
            document.getElementById('discountRow').style.display = 'none';
        } else {
            msg.style.display = 'block';
            msg.style.color = 'var(--danger)';
            msg.textContent = 'Mã giảm giá không hợp lệ hoặc đã hết lượt';
            discount = 0;
            document.getElementById('discountRow').style.display = 'none';
        }
        updateTotal();
    }

    function updateTotal() {
        const total = ticketPrice + comboPrice - discount;
        document.getElementById('finalTotal').textContent = total.toLocaleString('vi-VN') + ' đ';
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
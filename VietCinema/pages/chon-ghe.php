<?php
$pageTitle = "Chọn ghế";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
    <!-- Steps -->
    <div class="booking-steps">
        <div class="step done">
            <div class="step-number"><i class="fas fa-check"></i></div>
            <span>Chọn suất</span>
        </div>
        <div class="step active">
            <div class="step-number">2</div>
            <span>Chọn ghế</span>
        </div>
        <div class="step">
            <div class="step-number">3</div>
            <span>Combo & Thanh toán</span>
        </div>
        <div class="step">
            <div class="step-number">4</div>
            <span>Hoàn tất</span>
        </div>
    </div>

    <!-- Movie Summary -->
    <div class="movie-summary">
        <img src="https://via.placeholder.com/120x180/1a1a1a/ffffff?text=Poster" alt="Poster" class="movie-poster">
        <div class="movie-info">
            <h2>Avengers: Endgame</h2>
            <div class="movie-meta">
                <span><i class="fas fa-clock"></i> 181 phút</span>
                <span><i class="fas fa-film"></i> Hành động, Khoa học viễn tưởng</span>
                <span><i class="fas fa-calendar"></i> Thứ 7, 30/11/2026</span>
                <span><i class="fas fa-hourglass-half"></i> 19:30</span>
                <span><i class="fas fa-door-open"></i> Phòng 3</span>
            </div>
            <p style="color: var(--text-secondary); font-size: 0.95rem;">
                Suất chiếu 2D | Phụ đề tiếng Việt
            </p>
        </div>
    </div>

    <div class="booking-layout">
        <!-- Seat Map -->
        <div>
            <div class="screen">
                <div class="screen-bar"></div>
                <div class="screen-label">Màn hình</div>
            </div>

            <div class="seat-map" id="seatMap">
                <!-- Row A -->
                <div class="seat-row">
                    <div class="row-label">A</div>
                    <button class="seat available" data-seat="A1">A1</button>
                    <button class="seat available" data-seat="A2">A2</button>
                    <button class="seat available" data-seat="A3">A3</button>
                    <button class="seat sold" data-seat="A4">A4</button>
                    <button class="seat sold" data-seat="A5">A5</button>
                    <button class="seat available" data-seat="A6">A6</button>
                    <button class="seat available" data-seat="A7">A7</button>
                    <button class="seat available" data-seat="A8">A8</button>
                </div>

                <!-- Row B -->
                <div class="seat-row">
                    <div class="row-label">B</div>
                    <button class="seat available" data-seat="B1">B1</button>
                    <button class="seat available" data-seat="B2">B2</button>
                    <button class="seat sold" data-seat="B3">B3</button>
                    <button class="seat available" data-seat="B4">B4</button>
                    <button class="seat available" data-seat="B5">B5</button>
                    <button class="seat available" data-seat="B6">B6</button>
                    <button class="seat available" data-seat="B7">B7</button>
                    <button class="seat available" data-seat="B8">B8</button>
                </div>

                <!-- Row C -->
                <div class="seat-row">
                    <div class="row-label">C</div>
                    <button class="seat available" data-seat="C1">C1</button>
                    <button class="seat available" data-seat="C2">C2</button>
                    <button class="seat available" data-seat="C3">C3</button>
                    <button class="seat available" data-seat="C4">C4</button>
                    <button class="seat sold" data-seat="C5">C5</button>
                    <button class="seat available" data-seat="C6">C6</button>
                    <button class="seat available" data-seat="C7">C7</button>
                    <button class="seat available" data-seat="C8">C8</button>
                </div>

                <!-- Row D - VIP -->
                <div class="seat-row">
                    <div class="row-label">D</div>
                    <button class="seat vip available" data-seat="D1">D1</button>
                    <button class="seat vip available" data-seat="D2">D2</button>
                    <button class="seat vip available" data-seat="D3">D3</button>
                    <button class="seat vip sold" data-seat="D4">D4</button>
                    <button class="seat vip available" data-seat="D5">D5</button>
                    <button class="seat vip available" data-seat="D6">D6</button>
                    <button class="seat vip available" data-seat="D7">D7</button>
                    <button class="seat vip available" data-seat="D8">D8</button>
                </div>

                <!-- Row E - VIP -->
                <div class="seat-row">
                    <div class="row-label">E</div>
                    <button class="seat vip available" data-seat="E1">E1</button>
                    <button class="seat vip available" data-seat="E2">E2</button>
                    <button class="seat vip available" data-seat="E3">E3</button>
                    <button class="seat vip available" data-seat="E4">E4</button>
                    <button class="seat vip available" data-seat="E5">E5</button>
                    <button class="seat vip available" data-seat="E6">E6</button>
                    <button class="seat vip available" data-seat="E7">E7</button>
                    <button class="seat vip available" data-seat="E8">E8</button>
                </div>
            </div>

            <!-- Legend -->
            <div class="seat-legend">
                <div class="legend-item">
                    <div class="legend-box" style="background: #242424;"></div>
                    <span>Còn trống</span>
                </div>
                <div class="legend-item">
                    <div class="legend-box" style="background: #E50914;"></div>
                    <span>Đang chọn</span>
                </div>
                <div class="legend-item">
                    <div class="legend-box" style="background: #333;"></div>
                    <span>Đã bán</span>
                </div>
                <div class="legend-item">
                    <div class="legend-box" style="background: #3d2b1f; border: 1px solid #c9a227;"></div>
                    <span>Ghế VIP</span>
                </div>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h3>Thông tin đặt vé</h3>
            
            <div class="summary-row">
                <span>Phim</span>
                <span>Avengers: Endgame</span>
            </div>
            <div class="summary-row">
                <span>Suất chiếu</span>
                <span>19:30 - 30/11</span>
            </div>
            <div class="summary-row">
                <span>Phòng</span>
                <span>Phòng 3</span>
            </div>
            
            <div class="summary-row" style="margin-top: 16px;">
                <span>Ghế đã chọn</span>
                <span id="selectedSeatsText" style="color: var(--primary); font-weight: 600;">Chưa chọn</span>
            </div>
            
            <div class="summary-row">
                <span>Số lượng</span>
                <span id="seatCount">0 ghế</span>
            </div>
            
            <div class="summary-row total">
                <span>Tạm tính</span>
                <span id="totalPrice">0 đ</span>
            </div>

            <a href="chon-combo.php" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 20px;" id="btnContinue">
                Tiếp tục <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<script>
    const seats = document.querySelectorAll('.seat.available');
    const selectedSeats = new Set();
    const priceNormal = 90000;
    const priceVip = 120000;

    seats.forEach(seat => {
        seat.addEventListener('click', () => {
            const seatId = seat.dataset.seat;
            
            if (selectedSeats.has(seatId)) {
                selectedSeats.delete(seatId);
                seat.classList.remove('selected');
            } else {
                if (selectedSeats.size >= 8) {
                    alert('Bạn chỉ được chọn tối đa 8 ghế!');
                    return;
                }
                selectedSeats.add(seatId);
                seat.classList.add('selected');
            }
            
            updateSummary();
        });
    });

    function updateSummary() {
        const seatsArray = Array.from(selectedSeats).sort();
        const count = seatsArray.length;
        
        document.getElementById('selectedSeatsText').textContent = count > 0 ? seatsArray.join(', ') : 'Chưa chọn';
        document.getElementById('seatCount').textContent = count + ' ghế';
        
        let total = 0;
        seatsArray.forEach(s => {
            total += s.startsWith('D') || s.startsWith('E') ? priceVip : priceNormal;
        });
        
        document.getElementById('totalPrice').textContent = total.toLocaleString('vi-VN') + ' đ';
    }
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
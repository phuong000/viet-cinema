<?php
$pageTitle = "Chọn suất chiếu";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container section">
    <!-- Steps -->
    <div class="booking-steps">
        <div class="step active">
            <div class="step-number">1</div>
            <span>Chọn suất</span>
        </div>
        <div class="step">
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
                <span><i class="fas fa-star" style="color: #F1C40F;"></i> 8.4/10</span>
            </div>
            <p style="color: var(--text-secondary); font-size: 0.95rem;">
                Sau sự kiện hủy diệt của Thanos, các siêu anh hùng còn lại phải tìm cách đảo ngược thảm họa...
            </p>
        </div>
    </div>

    <!-- Date Selection -->
    <div class="showtime-section">
        <h3>Chọn ngày</h3>
        <div class="date-list">
            <div class="date-item active">
                <div class="day">Hôm nay</div>
                <div class="date">29</div>
                <div class="day">Th11</div>
            </div>
            <div class="date-item">
                <div class="day">CN</div>
                <div class="date">30</div>
                <div class="day">Th11</div>
            </div>
            <div class="date-item">
                <div class="day">T2</div>
                <div class="date">01</div>
                <div class="day">Th12</div>
            </div>
            <div class="date-item">
                <div class="day">T3</div>
                <div class="date">02</div>
                <div class="day">Th12</div>
            </div>
            <div class="date-item">
                <div class="day">T4</div>
                <div class="date">03</div>
                <div class="day">Th12</div>
            </div>
            <div class="date-item">
                <div class="day">T5</div>
                <div class="date">04</div>
                <div class="day">Th12</div>
            </div>
            <div class="date-item">
                <div class="day">T6</div>
                <div class="date">05</div>
                <div class="day">Th12</div>
            </div>
        </div>
    </div>

    <!-- Showtime by Cinema -->
    <div class="showtime-section" style="margin-top: 32px;">
        <h3>Viet Cinema - Quận 1</h3>
        <p style="color: var(--text-secondary); margin-bottom: 16px; font-size: 0.9rem;">
            <i class="fas fa-map-marker-alt"></i> 123 Nguyễn Huệ, Quận 1, TP.HCM
        </p>
        
        <div style="margin-bottom: 12px; color: var(--text-secondary); font-size: 0.9rem;">2D - Phụ đề</div>
        <div class="time-list">
            <div class="time-item">10:30</div>
            <div class="time-item">13:15</div>
            <div class="time-item active">16:00</div>
            <div class="time-item">19:30</div>
            <div class="time-item">22:15</div>
        </div>
    </div>

    <div class="showtime-section" style="margin-top: 32px;">
        <h3>Viet Cinema - Quận 7</h3>
        <p style="color: var(--text-secondary); margin-bottom: 16px; font-size: 0.9rem;">
            <i class="fas fa-map-marker-alt"></i> 456 Nguyễn Văn Linh, Quận 7, TP.HCM
        </p>
        
        <div style="margin-bottom: 12px; color: var(--text-secondary); font-size: 0.9rem;">2D - Phụ đề</div>
        <div class="time-list">
            <div class="time-item">11:00</div>
            <div class="time-item">14:30</div>
            <div class="time-item">18:00</div>
            <div class="time-item">21:00</div>
        </div>
    </div>

    <div style="margin-top: 40px; text-align: center;">
        <a href="chon-ghe.php" class="btn btn-primary btn-lg">
            Tiếp tục chọn ghế <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>

<script>
    // Date selection
    document.querySelectorAll('.date-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.date-item').forEach(d => d.classList.remove('active'));
            this.classList.add('active');
        });
    });

    // Time selection
    document.querySelectorAll('.time-item').forEach(item => {
        item.addEventListener('click', function() {
            document.querySelectorAll('.time-item').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
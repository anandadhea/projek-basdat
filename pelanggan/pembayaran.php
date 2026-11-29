<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran</title>
</head>
<body>
    
    <header class="navbar">
        <div class="logo">
            <img src="../assets/images/logo.png" alt="Logo PharmaTrack">
            <span>PharmaTrack</span>
        </div>

        <nav>
            <a href="dashboard.php">Beranda</a>
            <a href="obat/index.php">Katalog Obat</a>
            <a href="keranjang.php">Keranjang</a>
            <a href="pemesanan.php">Pesanan Saya</a>
            <a href="profil.php">Profil Saya</a>
            <a href="../auth/logout.php">Logout</a>
    </nav>
    </header>

    <main class="payment">
        <section class="page-heading">
            <h1>Pembayaran</h1>
            <p>Periksa kembali rincian pesanan sebelum melakukan pembayaran</p>
        </section>

        <div class="payment-content">
            <section class="order">
                <h2>Rincian Pesanan</h2>

                <div class="order-info">
                    <p>ID Pemesanan: <span>-</span></p>
                    <p>Tanggal Pemesanan <span>-</span></p>
                </div>

                <div class="order-item">
                    --ini nanti ambil dari database
                </div>

                <div class="payment total">
                    <span>Total Pembayaran</span>
                    <strong>-</strong>
                </div>
            </section>

            <section class="payment-method">
                <h2>Metode Pembayaran</h2>

                <form action="#" method="POST">
                    <label class="method-option">
                        <input type="radio" name="metode_pembayaran" value="Transfer Bank">

                        <span>
                            <strong>Transfer Bank</strong>
                            <small>Bayar melalui transfer rekening bank.</small>
                        </span>
                    </label>

                    <label class="method-option">
                        <input type="radio" name="metode_pembayaran" value="E-Wallet">
                        <span>
                            <strong>E-Wallet</strong>
                            <small>Bayar menggunakan dompet digital.</small>
                        </span>
                    </label>

                    <label class="method-option">
                        <input type="radio" name="metode_pembayaran" value="COD">
                        <span>
                            <strong>Cash on Delivery (COD)</strong>
                            <small>Bayar ketika pesanan diterima.</small>
                        </span>
                    </label>

                    <button type="submit" class="btn-payment">
                        Konfirmasi Pesanan
                    </button>

                </form>
            </section>
        </div>

    </main>

    <footer>
        <p>&copy; 2026 PharmaTrack. All rights reserved.</p>
    </footer>
</body>
</html>

<?php
session_start();

require __DIR__ . '/config/database.php';
require __DIR__ . '/includes/functions.php';

$pageTitle = 'Manajemen Stok';
$active = 'stock';

// Mengambil total stok bahan baku dari seluruh cabang
$sql = "
    SELECT
        b.idbahan,
        b.namabahan,
        b.satuan,
        COALESCE(SUM(s.jumlahstok), 0) AS totalstok
    FROM bahan_baku b
    LEFT JOIN stok s ON s.idbahan = b.idbahan
    GROUP BY b.idbahan, b.namabahan, b.satuan
    ORDER BY b.namabahan
";

$stocks = $pdo->query($sql)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="welcome">
    <div>
        <h2>Manajemen Stok</h2>
        <p>Pantau total persediaan bahan baku seluruh cabang Dawend Coffee.</p>
    </div>
    <span class="pill-note">READ · STOK</span>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h3>Daftar Stok Bahan Baku</h3>
            <p>Jumlah stok diperbarui otomatis setelah pesanan berhasil dibuat.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Bahan</th>
                    <th>Nama Bahan</th>
                    <th>Satuan</th>
                    <th>Total Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$stocks): ?>
                    <tr>
                        <td colspan="4">Belum ada data stok.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($stocks as $stock): ?>
                        <tr>
                            <td><?= e(trim($stock['idbahan'])) ?></td>
                            <td><?= e($stock['namabahan']) ?></td>
                            <td><?= e($stock['satuan']) ?></td>
                            <td>
                                <strong>
                                    <?= number_format((float)$stock['totalstok'], 2, ',', '.') ?>
                                </strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

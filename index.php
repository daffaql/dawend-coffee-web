<?php
session_start(); require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
$pageTitle='Dashboard'; $active='dashboard';
$stats=$pdo->query("SELECT COUNT(*) FILTER (WHERE p.waktupesan::date=CURRENT_DATE) AS orders_today,
 COALESCE(SUM(x.total) FILTER (WHERE p.waktupesan::date=CURRENT_DATE),0) AS revenue_today,
 COUNT(*) FILTER (WHERE p.statuspesanan='DIPROSES') AS in_process,
 COUNT(*) FILTER (WHERE p.statuspesanan='DISAJIKAN') AS served
 FROM pesanan p LEFT JOIN (SELECT idpesanan,SUM(jumlah*hargasatuan) AS subtotal FROM detail_pesanan GROUP BY idpesanan) d ON d.idpesanan=p.idpesanan
 LEFT JOIN (SELECT p2.idpesanan,COALESCE(SUM(dp.jumlah*dp.hargasatuan),0)-p2.diskon+p2.pajak+p2.servicecharge AS total FROM pesanan p2 LEFT JOIN detail_pesanan dp ON dp.idpesanan=p2.idpesanan GROUP BY p2.idpesanan) x ON x.idpesanan=p.idpesanan")->fetch();
$recent=$pdo->query("SELECT p.idpesanan,p.waktupesan,p.tipepesanan,p.statuspesanan,p.metodebayar,c.namacabang,pg.namapegawai,
 COALESCE(SUM(d.jumlah*d.hargasatuan),0)-p.diskon+p.pajak+p.servicecharge AS total
 FROM pesanan p JOIN shift s ON s.idshift=p.idshift JOIN cabang c ON c.idcabang=s.idcabang JOIN pegawai pg ON pg.idpegawai=p.idkasir
 LEFT JOIN detail_pesanan d ON d.idpesanan=p.idpesanan GROUP BY p.idpesanan,c.namacabang,pg.namapegawai ORDER BY p.waktupesan DESC LIMIT 7")->fetchAll();
require __DIR__.'/includes/header.php'; ?>
<section class="welcome"><div><h2>Selamat datang di Dawend Coffee.</h2><p>Ringkasan aktivitas transaksi dari seluruh cabang.</p></div><a class="btn" href="order_create.php">＋ Buat Pesanan Baru</a></section>
<div class="stats">
 <article class="stat-card"><div class="stat-top">Pesanan Hari Ini <span class="stat-icon">▤</span></div><div class="stat-value"><?= (int)$stats['orders_today'] ?></div><div class="stat-foot">Transaksi berdasarkan tanggal hari ini</div></article>
 <article class="stat-card"><div class="stat-top">Omzet Hari Ini <span class="stat-icon">↗</span></div><div class="stat-value" style="font-size:22px"><?= money($stats['revenue_today']) ?></div><div class="stat-foot">Subtotal − diskon + pajak + service charge</div></article>
 <article class="stat-card"><div class="stat-top">Sedang Diproses <span class="stat-icon">◷</span></div><div class="stat-value"><?= (int)$stats['in_process'] ?></div><div class="stat-foot">Pesanan menunggu disajikan</div></article>
 <article class="stat-card"><div class="stat-top">Telah Disajikan <span class="stat-icon">✓</span></div><div class="stat-value"><?= (int)$stats['served'] ?></div><div class="stat-foot">Akumulasi seluruh data pesanan</div></article>
</div>
<section class="panel"><div class="panel-head"><div><h3>Transaksi Terbaru</h3><p>Pesanan yang terakhir tercatat di database.</p></div><a class="btn secondary small" href="orders.php">Lihat Semua →</a></div><div class="table-wrap"><table><thead><tr><th>ID PESANAN</th><th>WAKTU</th><th>CABANG</th><th>KASIR</th><th>TIPE</th><th>TOTAL</th><th>STATUS</th><th></th></tr></thead><tbody>
<?php if(!$recent): ?><tr><td colspan="8" class="empty">Belum ada transaksi yang tercatat.</td></tr><?php else: foreach($recent as $r): ?><tr><td class="id"><?=e(trim($r['idpesanan']))?></td><td><?=e(date('d/m/Y H:i',strtotime($r['waktupesan'])))?></td><td><?=e($r['namacabang'])?></td><td><?=e($r['namapegawai'])?></td><td><?=e($r['tipepesanan'])?></td><td><b><?=money($r['total'])?></b></td><td><span class="status <?=e($r['statuspesanan'])?>"><?=e($r['statuspesanan'])?></span></td><td><a class="btn secondary small" href="order_view.php?id=<?=urlencode(trim($r['idpesanan']))?>">Detail</a></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
<div class="pill-note">Catatan: angka dashboard dihitung langsung dari tabel PESANAN dan DETAIL_PESANAN pada database PostgreSQL.</div>
<?php require __DIR__.'/includes/footer.php'; ?>

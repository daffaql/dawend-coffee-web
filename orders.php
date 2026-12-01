<?php
session_start(); require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
$pageTitle='Transaksi Pesanan'; $active='orders';
$search=trim($_GET['q']??''); $status=$_GET['status']??'';
$sql="SELECT p.idpesanan,p.waktupesan,p.tipepesanan,p.statuspesanan,p.metodebayar,c.namacabang,pg.namapegawai,
 COALESCE(SUM(d.jumlah*d.hargasatuan),0)-p.diskon+p.pajak+p.servicecharge AS total
 FROM pesanan p JOIN shift s ON s.idshift=p.idshift JOIN cabang c ON c.idcabang=s.idcabang JOIN pegawai pg ON pg.idpegawai=p.idkasir
 LEFT JOIN detail_pesanan d ON d.idpesanan=p.idpesanan WHERE (:q='' OR p.idpesanan ILIKE :term OR pg.namapegawai ILIKE :term OR c.namacabang ILIKE :term) AND (:st='' OR p.statuspesanan=:st)
 GROUP BY p.idpesanan,c.namacabang,pg.namapegawai ORDER BY p.waktupesan DESC";
$q=$pdo->prepare($sql);$q->execute(['q'=>$search,'term'=>"%{$search}%",'st'=>$status]);$orders=$q->fetchAll();
require __DIR__.'/includes/header.php'; ?>
<section class="welcome"><div><h2>Semua transaksi</h2><p>Kelola data pesanan dan pantau status penyajian.</p></div><a class="btn" href="order_create.php">＋ Buat Pesanan</a></section>
<section class="panel"><div class="panel-head"><div><h3>Daftar Pesanan</h3><p><?=count($orders)?> transaksi ditemukan</p></div><form class="filterbar" method="get"><input name="q" placeholder="Cari ID, kasir, cabang..." value="<?=e($search)?>"><select name="status"><option value="">Semua status</option><?php foreach(['DIBAYAR','DIPROSES','DISAJIKAN'] as $s): ?><option value="<?=$s?>" <?=$status===$s?'selected':''?>><?=$s?></option><?php endforeach; ?></select><button class="btn small" type="submit">Filter</button></form></div>
<div class="table-wrap"><table><thead><tr><th>ID PESANAN</th><th>TANGGAL & WAKTU</th><th>CABANG</th><th>KASIR</th><th>TIPE</th><th>PEMBAYARAN</th><th>TOTAL</th><th>STATUS</th><th>AKSI</th></tr></thead><tbody>
<?php if(!$orders): ?><tr><td colspan="9" class="empty">Tidak ada data yang cocok dengan pencarian.</td></tr><?php else: foreach($orders as $o): ?><tr><td class="id"><?=e(trim($o['idpesanan']))?></td><td><?=e(date('d M Y, H:i',strtotime($o['waktupesan'])))?></td><td><?=e($o['namacabang'])?></td><td><?=e($o['namapegawai'])?></td><td><?=e($o['tipepesanan'])?></td><td><?=e($o['metodebayar'])?></td><td><b><?=money($o['total'])?></b></td><td><span class="status <?=e($o['statuspesanan'])?>"><?=e($o['statuspesanan'])?></span></td><td><div class="actions"><a class="btn secondary small" href="order_view.php?id=<?=urlencode(trim($o['idpesanan']))?>">Detail</a><a class="btn secondary small" href="order_edit.php?id=<?=urlencode(trim($o['idpesanan']))?>">Edit</a><form method="post" action="order_delete.php" onsubmit="return confirmDelete('<?=e(trim($o['idpesanan']))?>')"><input type="hidden" name="id" value="<?=e(trim($o['idpesanan']))?>"><button class="btn danger small" type="submit">Hapus</button></form></div></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>

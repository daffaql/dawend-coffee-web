<?php
session_start(); require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
$pageTitle='Laporan'; $active='report';

/* ---------- Filter periode (berlaku untuk semua rekap) ---------- */
$mode=(($_GET['mode']??'harian')==='bulanan')?'bulanan':'harian';
$valid=function($d){return preg_match('/^\d{4}-\d{2}-\d{2}$/',$d) && checkdate((int)substr($d,5,2),(int)substr($d,8,2),(int)substr($d,0,4));};
$dari=trim($_GET['dari']??'');   if(!$valid($dari))$dari='';
$sampai=trim($_GET['sampai']??''); if(!$valid($sampai))$sampai='';
$wT='';$pT=[];$wS='';$pS=[];   // wT: filter pesanan (t), wS: filter shift (s)
if($dari){$wT.=' AND t.waktupesan >= CAST(:dari AS timestamp)';$pT['dari']=$dari.' 00:00:00';
          $wS.=' AND s.tanggal >= CAST(:dari AS date)';$pS['dari']=$dari;}
if($sampai){$wT.=' AND t.waktupesan < CAST(:sampai AS timestamp)';$pT['sampai']=date('Y-m-d',strtotime($sampai.' +1 day')).' 00:00:00';
            $wS.=' AND s.tanggal <= CAST(:sampai AS date)';$pS['sampai']=$sampai;}

function rpt_rows(PDO $pdo,$sql,array $p){$q=$pdo->prepare($sql);$q->execute($p);return $q->fetchAll();}
function rpt_table(array $head,array $rows){
  echo '<div class="table-wrap"><table><thead><tr>';
  foreach($head as $h) echo '<th>'.e($h).'</th>';
  echo '</tr></thead><tbody>';
  if(!$rows) echo '<tr><td colspan="'.count($head).'" class="empty">Belum ada data pada periode ini.</td></tr>';
  foreach($rows as $r){ echo '<tr>'; foreach($r as $c) echo '<td>'.e((string)$c).'</td>'; echo '</tr>'; }
  echo '</tbody></table></div>';
}
function rpt_selisih($d){ return ($d<0?'- ':($d>0?'+ ':'')).money(abs($d)); }

/* Total tiap pesanan = subtotal item - diskon + pajak + service charge (aturan bisnis 2) */
$base="WITH t AS (
 SELECT p.idpesanan,p.idshift,p.idkasir,p.metodebayar,p.waktupesan,p.waktusaji,
  COALESCE(SUM(d.jumlah*d.hargasatuan),0)-p.diskon+p.pajak+p.servicecharge AS total
 FROM pesanan p LEFT JOIN detail_pesanan d ON d.idpesanan=p.idpesanan
 GROUP BY p.idpesanan)";
$join="FROM t JOIN shift s ON s.idshift=t.idshift JOIN cabang c ON c.idcabang=s.idcabang";

/* 1. Rekap per hari / per bulan */
$kolom=($mode==='bulanan')?"to_char(t.waktupesan,'YYYY-MM')":"to_char(t.waktupesan,'YYYY-MM-DD')";
$perPeriode=rpt_rows($pdo,$base." SELECT $kolom AS periode,COUNT(*) AS jumlah,SUM(t.total) AS omzet
 FROM t WHERE 1=1 $wT GROUP BY 1 ORDER BY 1 DESC",$pT);

/* 2. Rekap per kasir */
$perKasir=rpt_rows($pdo,$base." SELECT pg.idpegawai,pg.namapegawai,c.namacabang,COUNT(*) AS jumlah,SUM(t.total) AS nilai $join
 JOIN pegawai pg ON pg.idpegawai=t.idkasir WHERE 1=1 $wT
 GROUP BY pg.idpegawai,pg.namapegawai,c.namacabang ORDER BY nilai DESC",$pT);

/* 3. Rekap per shift + rekonsiliasi kas tunai */
$perShift=rpt_rows($pdo,$base." SELECT s.idshift,c.namacabang,s.tanggal,s.jenisshift,pg.namapegawai AS kasir_penutup,
 COUNT(t.idpesanan) AS jumlah,COALESCE(SUM(t.total),0) AS omzet,
 COALESCE(SUM(t.total) FILTER (WHERE t.metodebayar='TUNAI'),0) AS tunai,s.kasawal,s.kasakhir
 FROM shift s JOIN cabang c ON c.idcabang=s.idcabang
 LEFT JOIN pegawai pg ON pg.idpegawai=s.idkasirpenutup LEFT JOIN t ON t.idshift=s.idshift
 WHERE 1=1 $wS GROUP BY s.idshift,c.namacabang,pg.namapegawai ORDER BY s.tanggal DESC,s.idshift",$pS);

/* 4. Tambahan: omzet per cabang, per cabang + metode bayar, rata-rata lama penyajian */
$perCabang=rpt_rows($pdo,$base." SELECT c.namacabang,COUNT(*) AS jumlah,SUM(t.total) AS omzet $join
 WHERE 1=1 $wT GROUP BY c.namacabang ORDER BY omzet DESC",$pT);
$perMetode=rpt_rows($pdo,$base." SELECT c.namacabang,t.metodebayar,COUNT(*) AS jumlah,SUM(t.total) AS omzet $join
 WHERE 1=1 $wT GROUP BY c.namacabang,t.metodebayar ORDER BY c.namacabang,omzet DESC",$pT);
$perSaji=rpt_rows($pdo,$base." SELECT c.namacabang,COUNT(*) AS jumlah,
 ROUND(AVG(EXTRACT(EPOCH FROM (t.waktusaji-t.waktupesan))/60)::numeric,1) AS rata $join
 WHERE t.waktusaji IS NOT NULL $wT GROUP BY c.namacabang ORDER BY rata",$pT);

/* Susun baris tabel */
$rowsPeriode=[];$totJ=0;$totO=0;
foreach($perPeriode as $r){$rowsPeriode[]=[$r['periode'],$r['jumlah'],money($r['omzet'])];$totJ+=(int)$r['jumlah'];$totO+=(float)$r['omzet'];}
if($rowsPeriode)$rowsPeriode[]=['TOTAL',$totJ,money($totO)];

$rowsShift=[];
foreach($perShift as $r){
  $seharusnya=(float)$r['kasawal']+(float)$r['tunai'];
  $akhir=($r['kasakhir']===null)?'Belum ditutup':money($r['kasakhir']);
  $sel=($r['kasakhir']===null)?'-':rpt_selisih((float)$r['kasakhir']-$seharusnya);
  $rowsShift[]=[trim($r['idshift']),$r['namacabang'],date('d/m/Y',strtotime($r['tanggal'])),$r['jenisshift'],
    $r['kasir_penutup']?:'-',$r['jumlah'],money($r['omzet']),money($r['tunai']),money($r['kasawal']),money($seharusnya),$akhir,$sel];
}

require __DIR__.'/includes/header.php'; ?>
<section class="welcome"><div><h2>Laporan Penjualan</h2><p>Rekap omzet dan aktivitas transaksi dari seluruh cabang.</p></div></section>

<form method="get" class="panel"><div class="panel-head"><div><h3>Filter Periode</h3><p>Kosongkan tanggal untuk menampilkan seluruh data.</p></div>
 <div class="filterbar">
  <select name="mode"><option value="harian" <?=$mode==='harian'?'selected':''?>>Rekap per hari</option><option value="bulanan" <?=$mode==='bulanan'?'selected':''?>>Rekap per bulan</option></select>
  <input type="date" name="dari" value="<?=e($dari)?>" title="Dari tanggal">
  <input type="date" name="sampai" value="<?=e($sampai)?>" title="Sampai tanggal">
  <button class="btn small" type="submit">Tampilkan</button>
 </div></div></form>

<section class="panel"><div class="panel-head"><div><h3>Rekap Omzet <?=$mode==='bulanan'?'per Bulan':'per Hari'?></h3><p>Total semua cabang pada periode yang dipilih.</p></div></div>
<?php rpt_table([$mode==='bulanan'?'BULAN':'TANGGAL','JUMLAH PESANAN','OMZET'],$rowsPeriode); ?></section>

<section class="panel"><div class="panel-head"><div><h3>Rekap per Kasir</h3><p>Jumlah dan nilai transaksi yang dicatat tiap kasir.</p></div></div>
<?php rpt_table(['ID','KASIR','CABANG','JUMLAH TRANSAKSI','TOTAL NILAI'],array_map(function($r){return [trim($r['idpegawai']),$r['namapegawai'],$r['namacabang'],$r['jumlah'],money($r['nilai'])];},$perKasir)); ?></section>

<section class="panel"><div class="panel-head"><div><h3>Rekap per Shift</h3><p>Kas seharusnya = kas awal + penjualan tunai. Selisih = kas akhir - kas seharusnya.</p></div></div>
<?php rpt_table(['SHIFT','CABANG','TANGGAL','JENIS','KASIR PENUTUP','PESANAN','OMZET','TUNAI','KAS AWAL','KAS SEHARUSNYA','KAS AKHIR','SELISIH'],$rowsShift); ?></section>

<section class="panel"><div class="panel-head"><div><h3>Omzet per Cabang</h3><p>Seluruh pesanan pada periode yang dipilih.</p></div></div>
<?php rpt_table(['CABANG','JUMLAH PESANAN','OMZET'],array_map(function($r){return [$r['namacabang'],$r['jumlah'],money($r['omzet'])];},$perCabang)); ?></section>

<section class="panel"><div class="panel-head"><div><h3>Omzet per Cabang dan Metode Pembayaran</h3><p>QRIS, tunai, kartu, dan GoFood.</p></div></div>
<?php rpt_table(['CABANG','METODE BAYAR','JUMLAH PESANAN','OMZET'],array_map(function($r){return [$r['namacabang'],$r['metodebayar'],$r['jumlah'],money($r['omzet'])];},$perMetode)); ?></section>

<section class="panel"><div class="panel-head"><div><h3>Rata-rata Lama Penyajian per Cabang</h3><p>Selisih waktu saji dan waktu pesan (pesanan yang sudah disajikan).</p></div></div>
<?php rpt_table(['CABANG','PESANAN DISAJIKAN','RATA-RATA (MENIT)'],array_map(function($r){return [$r['namacabang'],$r['jumlah'],$r['rata']];},$perSaji)); ?></section>
<?php require __DIR__.'/includes/footer.php'; ?>

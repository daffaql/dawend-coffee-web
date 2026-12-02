<?php
session_start(); require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
$pageTitle='Buat Pesanan'; $active='create'; $errors=[];
$shifts = $pdo->query("
    SELECT
        s.idshift,
        s.idcabang,
        c.namacabang,
        s.jenisshift,
        s.tanggal
    FROM shift s
    JOIN cabang c ON c.idcabang = s.idcabang
    WHERE s.kasakhir IS NULL
    AND (
        -- Shift yang tidak melewati tengah malam
        (
            s.jamselesai > s.jammulai
            AND CURRENT_TIMESTAMP >= (s.tanggal + s.jammulai)
            AND CURRENT_TIMESTAMP < (s.tanggal + s.jamselesai)
        )

        OR

        -- Shift malam yang melewati tengah malam
        (
            s.jamselesai <= s.jammulai
            AND CURRENT_TIMESTAMP >= (s.tanggal + s.jammulai)
            AND CURRENT_TIMESTAMP < (s.tanggal + INTERVAL '1 day' + s.jamselesai)
        )
    )
    ORDER BY s.tanggal DESC, s.idshift
")->fetchAll();
$cashiers=$pdo->query("SELECT idpegawai,namapegawai,idcabang FROM pegawai WHERE iskasir=TRUE ORDER BY namapegawai")->fetchAll();
$tables=$pdo->query("SELECT m.idmeja,m.idcabang,m.nomeja,m.kapasitas,m.area,c.namacabang FROM meja m JOIN cabang c ON c.idcabang=m.idcabang ORDER BY c.namacabang,m.nomeja")->fetchAll();
$menus=$pdo->query("SELECT m.idmenu,m.namamenu,r.ukuran,r.jenispenjualan,r.harga FROM menu m JOIN riwayat_harga r ON r.idmenu=m.idmenu WHERE m.statustersedia=TRUE AND r.tanggalmulai<=CURRENT_DATE AND (r.tanggalselesai IS NULL OR r.tanggalselesai>CURRENT_DATE) ORDER BY m.namamenu,r.jenispenjualan,r.ukuran")->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $shift=trim($_POST['idShift']??'');$kasir=trim($_POST['idKasir']??'');$meja=trim($_POST['idMeja']??'');$type=$_POST['tipePesanan']??'';$online=trim($_POST['kodeOrderOnline']??'');$method=$_POST['metodeBayar']??'';
 $diskon=(float)($_POST['diskon']??0);$pajak=(float)($_POST['pajak']??0);$service=(float)($_POST['serviceCharge']??0);
 $menuIds=$_POST['idMenu']??[];$sizes=$_POST['ukuran']??[];$qtys=$_POST['jumlah']??[];$notes=$_POST['catatan']??[];
 if(!$shift||!$kasir)$errors[]='Shift dan kasir wajib dipilih.';
 if(!in_array($type,['DINE_IN','TAKEAWAY','ONLINE'],true))$errors[]='Tipe pesanan tidak valid.';
 if(!in_array($method,['QRIS','TUNAI','KARTU','GOFOOD'],true))$errors[]='Metode pembayaran tidak valid.';
if ($type === 'DINE_IN' && $method === 'GOFOOD') {
    $errors[] = 'Pembayaran GoFood tidak diperbolehkan untuk pesanan Dine In.';
}
if ($type === 'ONLINE' && $method === 'TUNAI') {
    $errors[] = 'Pembayaran tunai tidak diperbolehkan untuk pesanan Online.';
}
 if($type==='DINE_IN'&&!$meja)$errors[]='Pesanan dine-in wajib memilih meja.';
 if($type!=='DINE_IN')$meja='';
 if($type==='ONLINE'&&!$online)$errors[]='Kode order online wajib diisi.';
 if(min($diskon,$pajak,$service)<0)$errors[]='Komponen biaya tidak boleh negatif.';
$sq = $pdo->prepare("
    SELECT idcabang
    FROM shift
    WHERE idshift = :id
    AND kasakhir IS NULL
    AND (
        (
            jamselesai > jammulai
            AND CURRENT_TIMESTAMP >= (tanggal + jammulai)
            AND CURRENT_TIMESTAMP < (tanggal + jamselesai)
        )
        OR
        (
            jamselesai <= jammulai
            AND CURRENT_TIMESTAMP >= (tanggal + jammulai)
            AND CURRENT_TIMESTAMP < (tanggal + INTERVAL '1 day' + jamselesai)
        )
    )
");;$sq->execute(['id'=>$shift]);$shiftBranch=$sq->fetchColumn();
 $cq=$pdo->prepare('SELECT idcabang FROM pegawai WHERE idpegawai=:id AND iskasir=TRUE');$cq->execute(['id'=>$kasir]);$cashierBranch=$cq->fetchColumn();
 if(!$shiftBranch)$errors[]='Shift tidak ditemukan.';if(!$cashierBranch)$errors[]='Pegawai yang dipilih bukan kasir.';elseif($shiftBranch && trim((string)$cashierBranch)!==trim((string)$shiftBranch))$errors[]='Kasir harus berasal dari cabang yang sama dengan shift.';
 if($meja){$tq=$pdo->prepare('SELECT idcabang FROM meja WHERE idmeja=:id');$tq->execute(['id'=>$meja]);if(trim((string)$tq->fetchColumn())!==trim((string)$shiftBranch))$errors[]='Meja harus berasal dari cabang shift yang dipilih.';}
 $items=[];$subtotal=0;
 foreach($menuIds as $i=>$menuId){if(!$menuId)continue;$qty=(int)($qtys[$i]??0);$size=$sizes[$i]??'';if($qty<1){$errors[]='Jumlah setiap item minimal 1.';continue;}
  $price = $pdo->prepare("
    SELECT r.harga
    FROM riwayat_harga r
    JOIN menu m ON m.idmenu = r.idmenu
    WHERE r.idmenu = :m
      AND r.ukuran = :u
      AND r.jenispenjualan = :j
      AND m.statustersedia = TRUE
      AND r.tanggalmulai <= CURRENT_DATE
      AND (r.tanggalselesai IS NULL
           OR r.tanggalselesai > CURRENT_DATE)
    ORDER BY r.tanggalmulai DESC
    LIMIT 1
");
  $price->execute(['m'=>$menuId,'u'=>$size,'j'=>$type==='ONLINE'?'ONLINE':'LANGSUNG']);$unit=$price->fetchColumn();
  if($unit===false){$errors[]='Harga aktif tidak ditemukan untuk salah satu menu/ukuran. Periksa RIWAYAT_HARGA.';continue;}
  $items[]=['menu'=>$menuId,'size'=>$size,'qty'=>$qty,'price'=>(float)$unit,'note'=>trim($notes[$i]??'')];$subtotal+=$qty*(float)$unit;
 }
 if(!$items)$errors[]='Tambahkan minimal satu item menu.';
 if($diskon>$subtotal)$errors[]='Diskon tidak boleh melebihi subtotal.';
 if(!$errors){try{$pdo->beginTransaction();$id=make_code($pdo,'pesanan','idpesanan','PSN',2);$payment=make_code($pdo,'pesanan','idpembayaran','PAY',5);$now=date('Y-m-d H:i:s');
  $ins=$pdo->prepare("INSERT INTO pesanan(idpesanan,idshift,idkasir,idmeja,idpembayaran,waktupesan,waktusaji,tipepesanan,kodeorderonline,statuspesanan,waktubayar,metodebayar,diskon,pajak,servicecharge) VALUES(:id,:shift,:kasir,:meja,:pay,:now,NULL,:type,:online,'DIBAYAR',:now,:method,:diskon,:pajak,:service)");
  $ins->execute(['id'=>$id,'shift'=>$shift,'kasir'=>$kasir,'meja'=>$meja?:null,'pay'=>$payment,'now'=>$now,'type'=>$type,'online'=>$type==='ONLINE'?$online:null,'method'=>$method,'diskon'=>$diskon,'pajak'=>$pajak,'service'=>$service]);
  $di=$pdo->prepare("INSERT INTO detail_pesanan(idpesanan,noitem,idmenu,ukuran,jumlah,hargasatuan,catatan,jenisitem) VALUES(:id,:no,:menu,:size,:qty,:price,:note,'NORMAL')");
  foreach($items as $i=>$it)$di->execute(['id'=>$id,'no'=>$i+1,'menu'=>$it['menu'],'size'=>$it['size'],'qty'=>$it['qty'],'price'=>$it['price'],'note'=>$it['note']?:null]);

// ==========================================
// PENGURANGAN STOK BERDASARKAN RESEP
// ==========================================

// Hitung kebutuhan bahan baku dari seluruh item
$stockNeeds = [];

$recipeQuery = $pdo->prepare("
    SELECT idBahan, takaran
    FROM resep
    WHERE idMenu = :menu
");

foreach ($items as $item) {
    $recipeQuery->execute(['menu' => $item['menu']]);
    $recipes = $recipeQuery->fetchAll();

    if (!$recipes) {
        throw new Exception(
            'Resep belum tersedia untuk menu ID ' . $item['menu']
        );
    }

    foreach ($recipes as $recipe) {
        $idBahan = trim($recipe['idbahan']);
        $needed = (float)$recipe['takaran'] * $item['qty'];

        if (!isset($stockNeeds[$idBahan])) {
            $stockNeeds[$idBahan] = 0;
        }

        $stockNeeds[$idBahan] += $needed;
    }
}

// Kunci dan periksa stok pada cabang pesanan
$checkStock = $pdo->prepare("
    SELECT jumlahstok
    FROM stok
    WHERE idcabang = :cabang
      AND idbahan = :bahan
    FOR UPDATE
");

$reduceStock = $pdo->prepare("
    UPDATE stok
    SET jumlahstok = jumlahstok - :needed
    WHERE idcabang = :cabang
      AND idbahan = :bahan
      AND jumlahstok >= :needed
");

foreach ($stockNeeds as $idBahan => $needed) {
    $checkStock->execute([
        'cabang' => $shiftBranch,
        'bahan' => $idBahan
    ]);

    $currentStock = $checkStock->fetchColumn();

    if ($currentStock === false) {
        throw new Exception(
            'Catatan stok bahan ' . $idBahan .
            ' tidak tersedia pada cabang pesanan.'
        );
    }

    if ((float)$currentStock < $needed) {
        throw new Exception(
            'Stok bahan ' . $idBahan .
            ' tidak mencukupi. Tersedia: ' .
            $currentStock . ', dibutuhkan: ' . $needed
        );
    }

    $reduceStock->execute([
        'needed' => $needed,
        'cabang' => $shiftBranch,
        'bahan' => $idBahan
    ]);

    if ($reduceStock->rowCount() !== 1) {
        throw new Exception(
            'Gagal memperbarui stok bahan ' . $idBahan
        );
    }
}

  $pdo->commit();flash('success',"Pesanan {$id} berhasil dibuat. Total transaksi: ".money($subtotal-$diskon+$pajak+$service).'.');redirect('order_view.php?id='.urlencode($id));
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();error_log($e->getMessage());$errors[] = 'Transaksi gagal disimpan. Silakan periksa kembali data pesanan.';}}
}
require __DIR__.'/includes/header.php'; ?>
<section class="welcome"><div><h2>Catat transaksi baru</h2><p>Isi informasi transaksi dan item menu yang dipesan pelanggan.</p></div><span class="pill-note">CREATE · PESANAN + DETAIL_PESANAN</span></section>
<?php if($errors): ?><div class="error-list"><b>Periksa kembali data berikut:</b><ul><?php foreach($errors as $err):?><li><?=e($err)?></li><?php endforeach;?></ul></div><?php endif;?>
<form method="post" class="panel"><div class="panel-head"><div><h3>Informasi Pesanan</h3><p>Data utama transaksi, shift, kasir, dan pembayaran.</p></div></div><div class="form-grid">
<div class="field"><label>SHIFT *</label><select name="idShift" required><option value="">Pilih shift</option><?php foreach($shifts as $s):?><option value="<?=e(trim($s['idshift']))?>" <?=($_POST['idShift']??'')===trim($s['idshift'])?'selected':''?>><?=e(trim($s['idshift']).' · '.$s['namacabang'].' · '.$s['jenisshift'].' ('.$s['tanggal'].')')?></option><?php endforeach;?></select><span class="hint">Kasir harus berasal dari cabang yang sama dengan shift.</span></div>
<div class="field"><label>KASIR *</label><select name="idKasir" required><option value="">Pilih kasir</option><?php foreach($cashiers as $c):?><option value="<?=e(trim($c['idpegawai']))?>" <?=($_POST['idKasir']??'')===trim($c['idpegawai'])?'selected':''?>><?=e(trim($c['idpegawai']).' · '.$c['namapegawai'])?></option><?php endforeach;?></select></div>
<div class="field"><label>TIPE PESANAN *</label><select name="tipePesanan" id="tipePesanan" onchange="updateType()"><option value="DINE_IN" <?=($_POST['tipePesanan']??'DINE_IN')==='DINE_IN'?'selected':''?>>DINE IN</option><option value="TAKEAWAY" <?=($_POST['tipePesanan']??'')==='TAKEAWAY'?'selected':''?>>TAKEAWAY</option><option value="ONLINE" <?=($_POST['tipePesanan']??'')==='ONLINE'?'selected':''?>>ONLINE</option></select></div>
<div class="field"><label>MEJA</label><select name="idMeja" id="idMeja"><option value="">Tidak menggunakan meja</option><?php foreach($tables as $t):?><option value="<?=e(trim($t['idmeja']))?>" <?=($_POST['idMeja']??'')===trim($t['idmeja'])?'selected':''?>><?=e($t['namacabang'].' · Meja '.$t['nomeja'].' ('.$t['kapasitas'].' kursi)')?></option><?php endforeach;?></select></div>
<div class="field"><label>KODE ORDER ONLINE</label><input name="kodeOrderOnline" id="kodeOrderOnline" value="<?=e($_POST['kodeOrderOnline']??'')?>" placeholder="Contoh: GF-1002"><span class="hint">Wajib diisi hanya untuk tipe ONLINE.</span></div>
<div class="field"><label>METODE PEMBAYARAN *</label><select name="metodeBayar"><option>QRIS</option><option>TUNAI</option><option>KARTU</option><option>GOFOOD</option></select></div>
<div class="field"><label>DISKON (RP)</label><input type="number" min="0" step="100" name="diskon" value="<?=e($_POST['diskon']??'0')?>"></div><div class="field"><label>PAJAK (RP)</label><input type="number" min="0" step="100" name="pajak" value="<?=e($_POST['pajak']??'0')?>"></div><div class="field"><label>SERVICE CHARGE (RP)</label><input type="number" min="0" step="100" name="serviceCharge" value="<?=e($_POST['serviceCharge']??'0')?>"></div></div></section>
<section class="panel"><div class="panel-head"><div><h3>Item Pesanan</h3><p>Harga diambil dari RIWAYAT_HARGA yang aktif sesuai tipe penjualan.</p></div><button type="button" class="btn secondary small" onclick="addItemRow()">＋ Tambah Item</button></div><div id="items-wrap"><div class="item-row"><div class="field"><label>MENU *</label><select name="idMenu[]" onchange="updateItemSize(this)" required><option value="">Pilih menu</option><?php foreach($menus as $m):?><option value="<?=e(trim($m['idmenu']))?>" data-size="<?=e($m['ukuran'])?>"><?=e($m['namamenu'].' · '.$m['ukuran'].' · '.money($m['harga']).' ('.$m['jenispenjualan'].')')?></option><?php endforeach;?></select></div><div class="field"><label>UKURAN *</label><input name="ukuran[]" placeholder="REG / L" required></div><div class="field"><label>JUMLAH *</label><input type="number" name="jumlah[]" min="1" value="1" required></div><div class="field"><label>CATATAN</label><input name="catatan[]" placeholder="Less sugar, no ice..."></div><button class="remove-item" type="button" onclick="removeItemRow(this)" title="Hapus item">×</button></div></div><div class="hint">Pastikan ukuran yang diisi tersedia pada harga aktif. Untuk setiap item, harga satuan akan ditentukan otomatis dari database saat disimpan.</div><div class="form-actions"><a class="btn secondary" href="orders.php">Batal</a><button class="btn" type="submit">Simpan Pesanan →</button></div></section></form>
<?php require __DIR__.'/includes/footer.php'; ?>

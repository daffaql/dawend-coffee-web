<?php
session_start(); require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
$id=trim($_GET['id']??$_POST['id']??'');$order=fetch_order($pdo,$id);
if ($order['statuspesanan'] === 'DISAJIKAN') {
    flash('error', 'Pesanan yang sudah disajikan tidak dapat diubah lagi.');
    redirect('order_view.php?id='.urlencode($id));
}
if(!$order){flash('error','Pesanan tidak ditemukan.');redirect('orders.php');}
$pageTitle='Ubah Pesanan';$active='orders';$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 $status=$_POST['statusPesanan']??'';$method=$_POST['metodeBayar']??'';$diskon=(float)($_POST['diskon']??0);$pajak=(float)($_POST['pajak']??0);$service=(float)($_POST['serviceCharge']??0);
 if(!in_array($status,['DIBAYAR','DIPROSES','DISAJIKAN'],true))$errors[]='Status tidak valid.';
 if(!in_array($method,['QRIS','TUNAI','KARTU','GOFOOD'],true))$errors[]='Metode pembayaran tidak valid.';
 if(min($diskon,$pajak,$service)<0||$diskon>(float)$order['subtotal'])$errors[]='Nilai diskon/pajak/service charge tidak valid.';
 if(!$errors){$served=$status==='DISAJIKAN'?($order['waktusaji']?:date('Y-m-d H:i:s')):null;$q=$pdo->prepare('UPDATE pesanan SET statuspesanan=:status,metodebayar=:method,diskon=:diskon,pajak=:pajak,servicecharge=:service,waktusaji=:served WHERE idpesanan=:id');$q->execute(['status'=>$status,'method'=>$method,'diskon'=>$diskon,'pajak'=>$pajak,'service'=>$service,'served'=>$served,'id'=>$id]);flash('success','Pesanan '.trim($id).' berhasil diperbarui.');redirect('order_view.php?id='.urlencode($id));}
}
require __DIR__.'/includes/header.php'; ?>
<section class="welcome"><div><h2>Ubah transaksi <?=e(trim($id))?></h2><p>Perbarui status penyajian dan informasi pembayaran.</p></div><a class="btn secondary" href="order_view.php?id=<?=urlencode($id)?>">← Kembali ke Detail</a></section>
<?php if($errors):?><div class="error-list"><b>Data belum dapat disimpan:</b><ul><?php foreach($errors as $er):?><li><?=e($er)?></li><?php endforeach;?></ul></div><?php endif;?>
<form method="post" class="panel"><input type="hidden" name="id" value="<?=e(trim($id))?>"><div class="panel-head"><div><h3>Informasi yang dapat diubah</h3><p>Data item pesanan dan harga satuan tetap tersimpan sebagai riwayat transaksi.</p></div></div><div class="form-grid"><div class="field"><label>STATUS PESANAN *</label><select name="statusPesanan"><?php foreach(['DIBAYAR','DIPROSES','DISAJIKAN'] as $s):?><option value="<?=$s?>" <?=($_POST['statusPesanan']??$order['statuspesanan'])===$s?'selected':''?>><?=$s?></option><?php endforeach;?></select><span class="hint">Saat status diubah menjadi DISAJIKAN, waktu saji akan dicatat otomatis.</span></div><div class="field"><label>METODE PEMBAYARAN *</label><select name="metodeBayar"><?php foreach(['QRIS','TUNAI','KARTU','GOFOOD'] as $m):?><option value="<?=$m?>" <?=($_POST['metodeBayar']??$order['metodebayar'])===$m?'selected':''?>><?=$m?></option><?php endforeach;?></select></div><div class="field"><label>DISKON (RP)</label><input type="number" min="0" step="100" name="diskon" value="<?=e($_POST['diskon']??$order['diskon'])?>"></div><div class="field"><label>PAJAK (RP)</label><input type="number" min="0" step="100" name="pajak" value="<?=e($_POST['pajak']??$order['pajak'])?>"></div><div class="field"><label>SERVICE CHARGE (RP)</label><input type="number" min="0" step="100" name="serviceCharge" value="<?=e($_POST['serviceCharge']??$order['servicecharge'])?>"></div><div class="field"><label>SUBTOTAL (READ ONLY)</label><input value="<?=e(money($order['subtotal']))?>" disabled></div></div><div class="form-actions"><a class="btn secondary" href="order_view.php?id=<?=urlencode($id)?>">Batal</a><button class="btn" type="submit">Simpan Perubahan →</button></div></form>
<?php require __DIR__.'/includes/footer.php'; ?>

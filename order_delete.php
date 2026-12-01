<?php
session_start(); require __DIR__.'/config/database.php'; require __DIR__.'/includes/functions.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){redirect('orders.php');}$id=trim($_POST['id']??'');if(!$id){flash('error','ID pesanan tidak valid.');redirect('orders.php');}
try{$q=$pdo->prepare('DELETE FROM pesanan WHERE idpesanan=:id');$q->execute(['id'=>$id]);if($q->rowCount())flash('success','Pesanan '.e($id).' dan seluruh detailnya berhasil dihapus.');else flash('error','Pesanan tidak ditemukan.');}catch(Throwable $e){flash('error','Pesanan gagal dihapus: '.$e->getMessage());}redirect('orders.php');

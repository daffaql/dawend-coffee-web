<?php
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function money($value): string { return 'Rp ' . number_format((float)$value, 0, ',', '.'); }
function redirect(string $url): never { header('Location: ' . $url); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'] = ['type'=>$type, 'message'=>$message]; }
function get_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function make_code(PDO $pdo, string $table, string $column, string $prefix, int $digits): string {
    // Cek keunikan ID yang dibuat; format mengikuti CHAR pada rancangan Fase 3.
    for ($i=0; $i<30; $i++) {
        $code = $prefix . str_pad((string)random_int(0, (10 ** $digits)-1), $digits, '0', STR_PAD_LEFT);
        $q = $pdo->prepare("SELECT 1 FROM {$table} WHERE {$column} = :id");
        $q->execute(['id'=>$code]);
        if (!$q->fetchColumn()) return $code;
    }
    throw new RuntimeException('Tidak dapat membuat kode transaksi unik. Coba kembali.');
}
function fetch_order(PDO $pdo, string $id): ?array {
    $q = $pdo->prepare("SELECT p.*, s.jenisShift, s.idCabang, c.namaCabang, pg.namaPegawai AS namaKasir,
        COALESCE(SUM(d.jumlah*d.hargaSatuan),0) AS subtotal,
        COALESCE(SUM(d.jumlah*d.hargaSatuan),0)-p.diskon+p.pajak+p.serviceCharge AS total
        FROM pesanan p JOIN shift s ON s.idShift=p.idShift JOIN cabang c ON c.idCabang=s.idCabang
        JOIN pegawai pg ON pg.idPegawai=p.idKasir LEFT JOIN detail_pesanan d ON d.idPesanan=p.idPesanan
        WHERE p.idPesanan=:id GROUP BY p.idPesanan,s.jenisShift,s.idCabang,c.namaCabang,pg.namaPegawai");
    $q->execute(['id'=>$id]); return $q->fetch() ?: null;
}

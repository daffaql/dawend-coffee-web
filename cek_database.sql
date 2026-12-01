-- Jalankan pada database dawend_coffee untuk memeriksa kesiapan data aplikasi.
SELECT 'CABANG' AS tabel, COUNT(*) AS jumlah FROM CABANG
UNION ALL SELECT 'PEGAWAI KASIR', COUNT(*) FROM PEGAWAI WHERE isKasir = TRUE
UNION ALL SELECT 'SHIFT', COUNT(*) FROM SHIFT
UNION ALL SELECT 'MEJA', COUNT(*) FROM MEJA
UNION ALL SELECT 'MENU TERSEDIA', COUNT(*) FROM MENU WHERE statusTersedia = TRUE
UNION ALL SELECT 'HARGA AKTIF', COUNT(*) FROM RIWAYAT_HARGA WHERE tanggalMulai <= CURRENT_DATE AND (tanggalSelesai IS NULL OR tanggalSelesai > CURRENT_DATE);

-- Lihat pesanan dan totalnya (query ringkasan sederhana, tanpa bergantung pada VIEW).
SELECT p.idPesanan, p.waktuPesan, c.namaCabang, pg.namaPegawai AS kasir,
       p.statusPesanan,
       COALESCE(SUM(d.jumlah * d.hargaSatuan), 0) AS subtotal,
       COALESCE(SUM(d.jumlah * d.hargaSatuan), 0) - p.diskon + p.pajak + p.serviceCharge AS total
FROM PESANAN p
JOIN SHIFT s ON s.idShift = p.idShift
JOIN CABANG c ON c.idCabang = s.idCabang
JOIN PEGAWAI pg ON pg.idPegawai = p.idKasir
LEFT JOIN DETAIL_PESANAN d ON d.idPesanan = p.idPesanan
GROUP BY p.idPesanan, c.namaCabang, pg.namaPegawai
ORDER BY p.waktuPesan DESC;


DROP VIEW IF EXISTS v_ringkasan_pesanan;
DROP VIEW IF EXISTS v_omzet_menu;
DROP VIEW IF EXISTS v_stok_kritis;
DROP TABLE IF EXISTS RESERVASI_MEJA, RESERVASI, DETAIL_PESANAN, PESANAN,
 PENGADAAN, PEMASOK, STOK_OPNAME, STOK, RESEP, BAHAN_BAKU,
 RIWAYAT_HARGA, MENU, KATEGORI_MENU, SHIFT, MEJA, PEGAWAI, CABANG CASCADE;

CREATE TABLE CABANG (
 idCabang CHAR(4) PRIMARY KEY,
 namaCabang VARCHAR(60) NOT NULL,
 alamat VARCHAR(150) NOT NULL,
 jamBuka TIME NOT NULL,
 jamTutup TIME NOT NULL,
 kapasitasMaks SMALLINT NOT NULL CHECK (kapasitasMaks >= 0),
 CONSTRAINT uq_cabang_nama UNIQUE (namaCabang),
 CONSTRAINT ck_cabang_jam CHECK (jamTutup > jamBuka),
 CONSTRAINT ck_cabang_kapasitas CHECK (kapasitasMaks > 0)
);

CREATE TABLE PEGAWAI (
 idPegawai CHAR(4) PRIMARY KEY,
 idCabang CHAR(4) NOT NULL,
 idAtasan CHAR(4) NULL,
 namaPegawai VARCHAR(80) NOT NULL,
 tanggalLahir DATE NOT NULL,
 alamat VARCHAR(150),
 noTelepon VARCHAR(20),
 pendidikanTerakhir VARCHAR(30),
 tanggalMasuk DATE NOT NULL,
 isBarista BOOLEAN NOT NULL DEFAULT FALSE,
 isKitchen BOOLEAN NOT NULL DEFAULT FALSE,
 isKasir BOOLEAN NOT NULL DEFAULT FALSE,
 isServer BOOLEAN NOT NULL DEFAULT FALSE,
 isPurchasing BOOLEAN NOT NULL DEFAULT FALSE,
 sertifikasi VARCHAR(100),
 stasiunDapur VARCHAR(40),
 kodeKasir VARCHAR(12) NULL,
 areaTugas VARCHAR(50),
 CONSTRAINT fk_pegawai_cabang FOREIGN KEY (idCabang) REFERENCES CABANG(idCabang)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_pegawai_atasan FOREIGN KEY (idAtasan) REFERENCES PEGAWAI(idPegawai)
   ON UPDATE CASCADE ON DELETE SET NULL,
 CONSTRAINT uq_pegawai_kodekasir UNIQUE (kodeKasir),
 CONSTRAINT ck_pegawai_peran CHECK
   ((CASE WHEN isBarista THEN 1 ELSE 0 END) +
    (CASE WHEN isKitchen THEN 1 ELSE 0 END) +
    (CASE WHEN isKasir THEN 1 ELSE 0 END) +
    (CASE WHEN isServer THEN 1 ELSE 0 END) +
    (CASE WHEN isPurchasing THEN 1 ELSE 0 END) >= 1),
 CONSTRAINT ck_pegawai_kasir CHECK
   ((isKasir = TRUE AND kodeKasir IS NOT NULL) OR (isKasir = FALSE AND kodeKasir IS NULL)),
 CONSTRAINT ck_pegawai_atasan CHECK (idAtasan IS NULL OR idAtasan <> idPegawai)
);

CREATE TABLE MEJA (
 idMeja CHAR(5) PRIMARY KEY,
 idCabang CHAR(4) NOT NULL,
 noMeja SMALLINT NOT NULL CHECK (noMeja >= 0),
 kapasitas SMALLINT NOT NULL CHECK (kapasitas >= 0),
 area VARCHAR(30) NOT NULL,
 CONSTRAINT fk_meja_cabang FOREIGN KEY (idCabang) REFERENCES CABANG(idCabang)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT uq_meja_cabang_nomor UNIQUE (idCabang, noMeja),
 CONSTRAINT ck_meja_kapasitas CHECK (kapasitas > 0)
);

CREATE TABLE SHIFT (
 idShift CHAR(5) PRIMARY KEY,
 idCabang CHAR(4) NOT NULL,
 idKasirPenutup CHAR(4) NULL,
 tanggal DATE NOT NULL,
 jenisShift VARCHAR(10) NOT NULL CHECK (jenisShift IN ('PAGI','SIANG','MALAM')),
 jamMulai TIME NOT NULL,
 jamSelesai TIME NOT NULL,
 kasAwal DECIMAL(14,2) NOT NULL DEFAULT 0,
 kasAkhir DECIMAL(14,2) NULL,
 CONSTRAINT fk_shift_cabang FOREIGN KEY (idCabang) REFERENCES CABANG(idCabang)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_shift_kasir FOREIGN KEY (idKasirPenutup) REFERENCES PEGAWAI(idPegawai)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_shift_jam CHECK (jamSelesai > jamMulai),
 CONSTRAINT ck_shift_kas CHECK (kasAwal >= 0 AND (kasAkhir IS NULL OR kasAkhir >= 0))
);

CREATE TABLE KATEGORI_MENU (
 idKategori CHAR(4) PRIMARY KEY,
 namaKategori VARCHAR(50) NOT NULL,
 stasiun VARCHAR(40) NOT NULL,
 CONSTRAINT uq_kategori_nama UNIQUE (namaKategori)
);

CREATE TABLE MENU (
 idMenu CHAR(4) PRIMARY KEY,
 idKategori CHAR(4) NOT NULL,
 namaMenu VARCHAR(80) NOT NULL,
 deskripsi VARCHAR(255),
 tanggalRilis DATE NOT NULL,
 statusTersedia BOOLEAN NOT NULL DEFAULT TRUE,
 CONSTRAINT fk_menu_kategori FOREIGN KEY (idKategori) REFERENCES KATEGORI_MENU(idKategori)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT uq_menu_nama UNIQUE (namaMenu)
);

CREATE TABLE RIWAYAT_HARGA (
 idMenu CHAR(4) NOT NULL,
 ukuran VARCHAR(10) NOT NULL,
 jenisPenjualan VARCHAR(10) NOT NULL CHECK (jenisPenjualan IN ('LANGSUNG','ONLINE')),
 tanggalMulai DATE NOT NULL,
 tanggalSelesai DATE NULL,
 harga DECIMAL(12,2) NOT NULL,
 PRIMARY KEY (idMenu, ukuran, jenisPenjualan, tanggalMulai),
 CONSTRAINT fk_harga_menu FOREIGN KEY (idMenu) REFERENCES MENU(idMenu)
   ON UPDATE CASCADE ON DELETE CASCADE,
 CONSTRAINT ck_harga_nilai CHECK (harga >= 0),
 CONSTRAINT ck_harga_periode CHECK (tanggalSelesai IS NULL OR tanggalSelesai > tanggalMulai)
);

CREATE TABLE BAHAN_BAKU (
 idBahan CHAR(4) PRIMARY KEY,
 namaBahan VARCHAR(80) NOT NULL,
 satuan VARCHAR(20) NOT NULL,
 CONSTRAINT uq_bahan_nama UNIQUE (namaBahan)
);

CREATE TABLE RESEP (
 idMenu CHAR(4) NOT NULL,
 idBahan CHAR(4) NOT NULL,
 takaran DECIMAL(10,3) NOT NULL,
 PRIMARY KEY (idMenu, idBahan),
 CONSTRAINT fk_resep_menu FOREIGN KEY (idMenu) REFERENCES MENU(idMenu)
   ON UPDATE CASCADE ON DELETE CASCADE,
 CONSTRAINT fk_resep_bahan FOREIGN KEY (idBahan) REFERENCES BAHAN_BAKU(idBahan)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_resep_takaran CHECK (takaran > 0)
);

CREATE TABLE STOK (
 idCabang CHAR(4) NOT NULL,
 idBahan CHAR(4) NOT NULL,
 jumlahStok DECIMAL(12,3) NOT NULL DEFAULT 0,
 stokMinimum DECIMAL(12,3) NOT NULL DEFAULT 0,
 PRIMARY KEY (idCabang, idBahan),
 CONSTRAINT fk_stok_cabang FOREIGN KEY (idCabang) REFERENCES CABANG(idCabang)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_stok_bahan FOREIGN KEY (idBahan) REFERENCES BAHAN_BAKU(idBahan)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_stok_nonneg CHECK (jumlahStok >= 0 AND stokMinimum >= 0)
);

CREATE TABLE STOK_OPNAME (
 idShift CHAR(5) NOT NULL,
 idBahan CHAR(4) NOT NULL,
 stokSistem DECIMAL(12,3) NOT NULL,
 stokFisik DECIMAL(12,3) NOT NULL,
 PRIMARY KEY (idShift, idBahan),
 CONSTRAINT fk_opname_shift FOREIGN KEY (idShift) REFERENCES SHIFT(idShift)
   ON UPDATE CASCADE ON DELETE CASCADE,
 CONSTRAINT fk_opname_bahan FOREIGN KEY (idBahan) REFERENCES BAHAN_BAKU(idBahan)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_opname_nonneg CHECK (stokSistem >= 0 AND stokFisik >= 0)
);

CREATE TABLE PEMASOK (
 idPemasok CHAR(4) PRIMARY KEY,
 namaPemasok VARCHAR(80) NOT NULL,
 noTelepon VARCHAR(20),
 alamat VARCHAR(150) NOT NULL,
 termPembayaran VARCHAR(30) NOT NULL DEFAULT 'TUNAI'
);

CREATE TABLE PENGADAAN (
 idPengadaan CHAR(5) PRIMARY KEY,
 idBahan CHAR(4) NOT NULL,
 idPemasok CHAR(4) NOT NULL,
 idCabang CHAR(4) NOT NULL,
 idPurchasing CHAR(4) NOT NULL,
 tanggalPermintaan DATE NOT NULL,
 tanggalPesan DATE NULL,
 tanggalDiterima DATE NULL,
 jumlah DECIMAL(12,3) NOT NULL,
 hargaBeli DECIMAL(14,2) NOT NULL,
 jatuhTempo DATE NULL,
 statusPengadaan VARCHAR(10) NOT NULL DEFAULT 'DIMINTA' CHECK (statusPengadaan IN ('DIMINTA','DIPESAN','DITERIMA')),
 CONSTRAINT fk_pengadaan_bahan FOREIGN KEY (idBahan) REFERENCES BAHAN_BAKU(idBahan)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_pengadaan_pemasok FOREIGN KEY (idPemasok) REFERENCES PEMASOK(idPemasok)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_pengadaan_cabang FOREIGN KEY (idCabang) REFERENCES CABANG(idCabang)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_pengadaan_purchasing FOREIGN KEY (idPurchasing) REFERENCES PEGAWAI(idPegawai)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_pengadaan_nilai CHECK (jumlah > 0 AND hargaBeli >= 0),
 CONSTRAINT ck_pengadaan_tanggal CHECK
   ((tanggalPesan IS NULL OR tanggalPermintaan <= tanggalPesan) AND
    (tanggalDiterima IS NULL OR (tanggalPesan IS NOT NULL AND tanggalPesan <= tanggalDiterima)))
);

CREATE TABLE PESANAN (
 idPesanan CHAR(5) PRIMARY KEY,
 idShift CHAR(5) NOT NULL,
 idKasir CHAR(4) NOT NULL,
 idMeja CHAR(5) NULL,
 idPembayaran CHAR(8) NOT NULL,
 waktuPesan TIMESTAMP NOT NULL,
 waktuSaji TIMESTAMP NULL,
 tipePesanan VARCHAR(10) NOT NULL CHECK (tipePesanan IN ('DINE_IN','TAKEAWAY','ONLINE')),
 kodeOrderOnline VARCHAR(40) NULL,
 statusPesanan VARCHAR(12) NOT NULL DEFAULT 'DIBAYAR' CHECK (statusPesanan IN ('DIBAYAR','DIPROSES','DISAJIKAN')),
 waktuBayar TIMESTAMP NOT NULL,
 metodeBayar VARCHAR(10) NOT NULL CHECK (metodeBayar IN ('QRIS','TUNAI','KARTU','GOFOOD')),
 diskon DECIMAL(12,2) NOT NULL DEFAULT 0,
 pajak DECIMAL(12,2) NOT NULL DEFAULT 0,
 serviceCharge DECIMAL(12,2) NOT NULL DEFAULT 0,
 CONSTRAINT fk_pesanan_shift FOREIGN KEY (idShift) REFERENCES SHIFT(idShift)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_pesanan_kasir FOREIGN KEY (idKasir) REFERENCES PEGAWAI(idPegawai)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT fk_pesanan_meja FOREIGN KEY (idMeja) REFERENCES MEJA(idMeja)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT uq_pesanan_pembayaran UNIQUE (idPembayaran),
 CONSTRAINT uq_pesanan_online UNIQUE (kodeOrderOnline),
 CONSTRAINT ck_pesanan_meja CHECK
   ((tipePesanan = 'DINE_IN' AND idMeja IS NOT NULL) OR
    (tipePesanan IN ('TAKEAWAY','ONLINE') AND idMeja IS NULL)),
 CONSTRAINT ck_pesanan_online CHECK (tipePesanan <> 'ONLINE' OR kodeOrderOnline IS NOT NULL),
 CONSTRAINT ck_pesanan_waktu CHECK (waktuSaji IS NULL OR waktuSaji >= waktuPesan),
 CONSTRAINT ck_pesanan_biaya CHECK (diskon >= 0 AND pajak >= 0 AND serviceCharge >= 0)
);

CREATE TABLE DETAIL_PESANAN (
 idPesanan CHAR(5) NOT NULL,
 noItem SMALLINT NOT NULL CHECK (noItem >= 0),
 idMenu CHAR(4) NOT NULL,
 ukuran VARCHAR(10) NOT NULL,
 jumlah SMALLINT NOT NULL CHECK (jumlah >= 0),
 hargaSatuan DECIMAL(12,2) NOT NULL,
 catatan VARCHAR(200),
 jenisItem VARCHAR(12) NOT NULL DEFAULT 'NORMAL' CHECK (jenisItem IN ('NORMAL','PENGGANTI')),
 PRIMARY KEY (idPesanan, noItem),
 CONSTRAINT fk_detail_pesanan FOREIGN KEY (idPesanan) REFERENCES PESANAN(idPesanan)
   ON UPDATE CASCADE ON DELETE CASCADE,
 CONSTRAINT fk_detail_menu FOREIGN KEY (idMenu) REFERENCES MENU(idMenu)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_detail_jumlah CHECK (jumlah > 0),
 CONSTRAINT ck_detail_harga CHECK (hargaSatuan >= 0),
 CONSTRAINT ck_detail_pengganti CHECK
   (jenisItem <> 'PENGGANTI' OR (hargaSatuan = 0 AND catatan IS NOT NULL))
);

CREATE TABLE RESERVASI (
 idReservasi CHAR(5) PRIMARY KEY,
 idCabang CHAR(4) NOT NULL,
 namaPemesan VARCHAR(80) NOT NULL,
 noWhatsApp VARCHAR(20) NOT NULL,
 tanggalReservasi DATE NOT NULL,
 jamMulai TIME NOT NULL,
 jumlahOrang SMALLINT NOT NULL CHECK (jumlahOrang >= 0),
 jumlahDP DECIMAL(12,2) NOT NULL,
 statusReservasi VARCHAR(15) NOT NULL DEFAULT 'MENUNGGU' CHECK (statusReservasi IN ('MENUNGGU','DIKONFIRMASI','SELESAI','DIBATALKAN')),
 CONSTRAINT fk_reservasi_cabang FOREIGN KEY (idCabang) REFERENCES CABANG(idCabang)
   ON UPDATE CASCADE ON DELETE RESTRICT,
 CONSTRAINT ck_reservasi_nilai CHECK (jumlahOrang > 0 AND jumlahDP > 0)
);

CREATE TABLE RESERVASI_MEJA (
 idReservasi CHAR(5) NOT NULL,
 idMeja CHAR(5) NOT NULL,
 PRIMARY KEY (idReservasi, idMeja),
 CONSTRAINT fk_rm_reservasi FOREIGN KEY (idReservasi) REFERENCES RESERVASI(idReservasi)
   ON UPDATE CASCADE ON DELETE CASCADE,
 CONSTRAINT fk_rm_meja FOREIGN KEY (idMeja) REFERENCES MEJA(idMeja)
   ON UPDATE CASCADE ON DELETE RESTRICT
);


CREATE INDEX idx_pegawai_cabang ON PEGAWAI(idCabang);
CREATE INDEX idx_meja_cabang ON MEJA(idCabang);
CREATE INDEX idx_shift_tanggal_cabang ON SHIFT(tanggal,idCabang);
CREATE INDEX idx_menu_kategori ON MENU(idKategori);
CREATE INDEX idx_harga_aktif ON RIWAYAT_HARGA(idMenu,jenisPenjualan,tanggalMulai,tanggalSelesai);
CREATE INDEX idx_stok_bahan ON STOK(idBahan);
CREATE INDEX idx_pengadaan_status_tanggal ON PENGADAAN(statusPengadaan,tanggalPermintaan);
CREATE INDEX idx_pesanan_waktu ON PESANAN(waktuPesan);
CREATE INDEX idx_pesanan_kasir ON PESANAN(idKasir);
CREATE INDEX idx_detail_menu ON DETAIL_PESANAN(idMenu);
CREATE INDEX idx_reservasi_waktu ON RESERVASI(idCabang,tanggalReservasi,jamMulai);


INSERT INTO CABANG VALUES
('CB01','Mekarsari','Jl. Raya Mekarsari, Bogor','08:00:00','22:00:00',80),
('CB02','Galaxy','Jl. Boulevard Galaxy, Bekasi','08:00:00','23:00:00',100),
('CB03','Jakarta Timur','Jl. Pemuda, Jakarta Timur','07:00:00','22:00:00',90),
('CB04','Cibubur','Jl. Alternatif Cibubur, Bogor','08:00:00','22:00:00',70),
('CB05','Depok','Jl. Margonda, Depok','08:00:00','22:00:00',75);

INSERT INTO PEGAWAI VALUES
('PG01','CB01',NULL,'Rina Putri','1998-02-10','Bogor','081200000001','SMA','2024-01-10',TRUE,FALSE,TRUE,FALSE,FALSE,'Latte Art',NULL,'KS01',NULL),
('PG02','CB02',NULL,'Budi Santoso','1995-04-12','Bekasi','081200000002','D3','2023-05-01',FALSE,FALSE,TRUE,FALSE,TRUE,NULL,NULL,'KS02','Operasional'),
('PG03','CB03',NULL,'Sari Wulandari','1999-07-15','Jakarta','081200000003','SMA','2024-03-12',TRUE,TRUE,TRUE,FALSE,FALSE,'Barista dasar','Grill','KS03','Bar'),
('PG04','CB01','PG01','Andi Pratama','2000-08-20','Bogor','081200000004','SMA','2025-02-01',FALSE,FALSE,FALSE,TRUE,FALSE,NULL,NULL,NULL,'Lantai 1'),
('PG05','CB02','PG02','Dewi Lestari','2001-11-05','Bekasi','081200000005','SMA','2025-06-01',FALSE,TRUE,FALSE,TRUE,FALSE,NULL,'Dapur',NULL,'Dapur');

INSERT INTO MEJA VALUES
('MJ001','CB01',1,2,'Indoor'),('MJ002','CB01',2,4,'Outdoor'),
('MJ003','CB02',1,2,'Indoor'),('MJ004','CB03',1,4,'Indoor'),
('MJ005','CB02',2,6,'Outdoor');

INSERT INTO SHIFT VALUES
('SH001','CB01','PG01','2026-10-05','PAGI','08:00:00','15:00:00',500000,650000),
('SH002','CB02','PG02','2026-10-05','SIANG','15:00:00','23:00:00',600000,780000),
('SH003','CB03','PG03','2026-10-06','PAGI','07:00:00','14:00:00',500000,620000),
('SH004','CB01','PG01','2026-10-06','MALAM','15:00:00','22:00:00',450000,590000),
('SH005','CB02','PG02','2026-10-07','PAGI','08:00:00','15:00:00',500000,700000);

INSERT INTO KATEGORI_MENU VALUES
('KT01','Kopi','Bar'),('KT02','Non-Kopi','Bar'),('KT03','Teh','Bar'),
('KT04','Makanan Berat','Dapur'),('KT05','Camilan','Dapur');

INSERT INTO MENU VALUES
('MN01','KT01','Kopi Susu Aren','Espresso dengan susu dan gula aren','2025-01-01',TRUE),
('MN02','KT01','Americano','Espresso dan air','2025-01-01',TRUE),
('MN03','KT02','Matcha Latte','Matcha dengan susu','2025-03-01',TRUE),
('MN04','KT04','Bakmie Ayam','Bakmie ayam rumahan','2025-04-01',TRUE),
('MN05','KT05','Kentang Goreng','Kentang goreng renyah','2025-04-01',TRUE);

INSERT INTO RIWAYAT_HARGA VALUES
('MN01','REG','LANGSUNG','2026-01-01',NULL,22000),
('MN01','L','LANGSUNG','2026-01-01',NULL,25000),
('MN02','REG','LANGSUNG','2026-01-01',NULL,18000),
('MN03','REG','LANGSUNG','2026-01-01',NULL,24000),
('MN04','REG','LANGSUNG','2026-01-01',NULL,32000),
('MN05','REG','LANGSUNG','2026-01-01',NULL,20000),
('MN01','REG','ONLINE','2026-01-01',NULL,25000);

INSERT INTO BAHAN_BAKU VALUES
('BB01','Biji Kopi','gram'),('BB02','Susu','ml'),('BB03','Gula Aren','gram'),
('BB04','Bubuk Matcha','gram'),('BB05','Mie','gram');

INSERT INTO RESEP VALUES
('MN01','BB01',18),('MN01','BB02',150),('MN01','BB03',20),
('MN02','BB01',18),('MN03','BB02',150),('MN03','BB04',5),
('MN04','BB05',120);

INSERT INTO STOK VALUES
('CB01','BB01',5000,1000),('CB01','BB02',10000,2000),('CB01','BB03',3000,500),
('CB02','BB01',4500,1000),('CB02','BB02',9000,2000),('CB03','BB04',800,200),
('CB03','BB05',2500,500);

INSERT INTO STOK_OPNAME VALUES
('SH001','BB01',5000,4950),('SH001','BB02',10000,9900),
('SH002','BB01',4500,4480),('SH002','BB02',9000,8950),
('SH003','BB04',800,790);

INSERT INTO PEMASOK VALUES
('PS01','PT Kopi Nusantara','0217000001','Bogor','NET 7'),
('PS02','CV Dairy Sejahtera','0217000002','Bekasi','NET 14'),
('PS03','Aren Makmur','0217000003','Sukabumi','TUNAI'),
('PS04','Matcha Supply','0217000004','Jakarta','NET 7'),
('PS05','Mie Jaya','0217000005','Depok','TUNAI');

INSERT INTO PENGADAAN VALUES
('PD001','BB01','PS01','CB01','PG02','2026-10-01','2026-10-02','2026-10-04',2000,180000, '2026-10-11','DITERIMA'),
('PD002','BB02','PS02','CB01','PG02','2026-10-02','2026-10-03','2026-10-05',5000,75000,'2026-10-19','DITERIMA'),
('PD003','BB03','PS03','CB02','PG02','2026-10-03','2026-10-04',NULL,1000,45000,NULL,'DIPESAN'),
('PD004','BB04','PS04','CB03','PG02','2026-10-04',NULL,NULL,500,125000,NULL,'DIMINTA'),
('PD005','BB05','PS05','CB02','PG02','2026-10-05','2026-10-06','2026-10-07',1500,60000,NULL,'DITERIMA');

INSERT INTO PESANAN VALUES
('PSN01','SH001','PG01','MJ001','PAY00001','2026-10-05 10:15:00','2026-10-05 10:25:00','DINE_IN',NULL,'DISAJIKAN','2026-10-05 10:16:00','QRIS',0,2200,1100),
('PSN02','SH001','PG01',NULL,'PAY00002','2026-10-05 10:22:00',NULL,'TAKEAWAY',NULL,'DIPROSES','2026-10-05 10:23:00','TUNAI',0,2200,0),
('PSN03','SH002','PG02','MJ003','PAY00003','2026-10-05 16:10:00','2026-10-05 16:20:00','DINE_IN',NULL,'DISAJIKAN','2026-10-05 16:11:00','KARTU',2000,2400,1200),
('PSN04','SH003','PG03',NULL,'PAY00004','2026-10-06 09:00:00',NULL,'ONLINE','GF-1001','DIBAYAR','2026-10-06 09:01:00','GOFOOD',0,2500,0),
('PSN05','SH004','PG01','MJ002','PAY00005','2026-10-06 18:30:00','2026-10-06 18:42:00','DINE_IN',NULL,'DISAJIKAN','2026-10-06 18:31:00','QRIS',0,3200,1600);

INSERT INTO DETAIL_PESANAN VALUES
('PSN01',1,'MN01','L',2,25000,NULL,'NORMAL'),
('PSN01',2,'MN02','REG',1,18000,NULL,'NORMAL'),
('PSN02',1,'MN01','REG',1,22000,NULL,'NORMAL'),
('PSN03',1,'MN03','REG',1,24000,NULL,'NORMAL'),
('PSN04',1,'MN04','REG',1,32000,NULL,'NORMAL'),
('PSN05',1,'MN05','REG',2,20000,NULL,'NORMAL');

INSERT INTO RESERVASI VALUES
('RS001','CB01','Nadia','081311110001','2026-10-10','18:00:00',4,50000,'DIKONFIRMASI'),
('RS002','CB02','Rafi','081311110002','2026-10-11','19:00:00',2,30000,'DIKONFIRMASI'),
('RS003','CB03','Mira','081311110003','2026-10-12','17:00:00',4,50000,'MENUNGGU'),
('RS004','CB01','Dito','081311110004','2026-10-13','18:30:00',2,30000,'DIKONFIRMASI'),
('RS005','CB02','Lala','081311110005','2026-10-14','19:30:00',6,75000,'DIKONFIRMASI');

INSERT INTO RESERVASI_MEJA VALUES
('RS001','MJ002'),('RS002','MJ005'),('RS003','MJ004'),
('RS004','MJ001'),('RS005','MJ005');


CREATE VIEW v_ringkasan_pesanan AS
SELECT p.idPesanan, p.waktuPesan, c.namaCabang, pg.namaPegawai AS kasir,
       p.tipePesanan, p.statusPesanan, p.metodeBayar,
       COALESCE(SUM(dp.jumlah * dp.hargaSatuan),0) AS subtotal,
       p.diskon, p.pajak, p.serviceCharge,
       COALESCE(SUM(dp.jumlah * dp.hargaSatuan),0)-p.diskon+p.pajak+p.serviceCharge AS totalBayar
FROM PESANAN p
JOIN SHIFT s ON p.idShift=s.idShift
JOIN CABANG c ON s.idCabang=c.idCabang
JOIN PEGAWAI pg ON p.idKasir=pg.idPegawai
LEFT JOIN DETAIL_PESANAN dp ON p.idPesanan=dp.idPesanan
GROUP BY p.idPesanan,p.waktuPesan,c.namaCabang,pg.namaPegawai,p.tipePesanan,
         p.statusPesanan,p.metodeBayar,p.diskon,p.pajak,p.serviceCharge;

CREATE VIEW v_omzet_menu AS
SELECT m.idMenu,m.namaMenu,SUM(dp.jumlah) AS jumlahTerjual,
       SUM(dp.jumlah*dp.hargaSatuan) AS omzet
FROM MENU m
JOIN DETAIL_PESANAN dp ON m.idMenu=dp.idMenu
JOIN PESANAN p ON p.idPesanan=dp.idPesanan
GROUP BY m.idMenu,m.namaMenu;

CREATE VIEW v_stok_kritis AS
SELECT c.namaCabang,b.namaBahan,s.jumlahStok,s.stokMinimum
FROM STOK s JOIN CABANG c ON s.idCabang=c.idCabang
JOIN BAHAN_BAKU b ON s.idBahan=b.idBahan
WHERE s.jumlahStok <= s.stokMinimum;


CREATE OR REPLACE FUNCTION fn_validasi_pesanan_kasir()
RETURNS TRIGGER AS $$
BEGIN
 IF NOT EXISTS (SELECT 1 FROM PEGAWAI
                WHERE idPegawai=NEW.idKasir AND isKasir=TRUE) THEN
   RAISE EXCEPTION 'Pegawai yang mencatat pesanan harus memiliki peran kasir';
 END IF;
 RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pesanan_kasir_bi
BEFORE INSERT ON PESANAN
FOR EACH ROW EXECUTE FUNCTION fn_validasi_pesanan_kasir();

CREATE OR REPLACE FUNCTION fn_validasi_pengadaan_purchasing()
RETURNS TRIGGER AS $$
BEGIN
 IF NOT EXISTS (SELECT 1 FROM PEGAWAI
                WHERE idPegawai=NEW.idPurchasing AND isPurchasing=TRUE) THEN
   RAISE EXCEPTION 'Pegawai pengadaan harus memiliki peran purchasing';
 END IF;
 RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_pengadaan_purchasing_bi
BEFORE INSERT ON PENGADAAN
FOR EACH ROW EXECUTE FUNCTION fn_validasi_pengadaan_purchasing();

CREATE OR REPLACE FUNCTION fn_validasi_detail_pesanan()
RETURNS TRIGGER AS $$
BEGIN
 IF NEW.jenisItem='PENGGANTI' AND (NEW.hargaSatuan<>0 OR NEW.catatan IS NULL) THEN
   RAISE EXCEPTION 'Item pengganti wajib bernilai nol dan memiliki catatan';
 END IF;
 RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_detail_pesanan_bi
BEFORE INSERT ON DETAIL_PESANAN
FOR EACH ROW EXECUTE FUNCTION fn_validasi_detail_pesanan();


SELECT * FROM v_stok_kritis;
SELECT c.namaCabang,b.namaBahan,s.jumlahStok,s.stokMinimum,
       (s.stokMinimum-s.jumlahStok) AS kekurangan
FROM STOK s JOIN CABANG c ON s.idCabang=c.idCabang
JOIN BAHAN_BAKU b ON s.idBahan=b.idBahan
WHERE s.jumlahStok <= s.stokMinimum
ORDER BY c.namaCabang,b.namaBahan;

.
SELECT idPengadaan,idCabang,idBahan,tanggalPermintaan,tanggalDiterima,
       (tanggalDiterima - tanggalPermintaan) AS lamaHari,
       statusPengadaan
FROM PENGADAAN
WHERE tanggalDiterima IS NOT NULL
ORDER BY lamaHari DESC;


SELECT c.namaCabang,
       ROUND(AVG(EXTRACT(EPOCH FROM (p.waktuSaji - p.waktuPesan)) / 60)::numeric,2) AS rataRataMenit
FROM PESANAN p
JOIN SHIFT s ON p.idShift=s.idShift
JOIN CABANG c ON s.idCabang=c.idCabang
WHERE p.waktuSaji IS NOT NULL
GROUP BY c.idCabang,c.namaCabang
ORDER BY rataRataMenit;


SELECT pg.idPegawai,pg.namaPegawai,c.namaCabang,
       COUNT(p.idPesanan) AS jumlahTransaksi,
       COALESCE(SUM(v.totalBayar),0) AS totalNilaiTransaksi
FROM PEGAWAI pg
JOIN PESANAN p ON pg.idPegawai=p.idKasir
JOIN SHIFT s ON p.idShift=s.idShift
JOIN CABANG c ON s.idCabang=c.idCabang
JOIN v_ringkasan_pesanan v ON p.idPesanan=v.idPesanan
GROUP BY pg.idPegawai,pg.namaPegawai,c.namaCabang
ORDER BY totalNilaiTransaksi DESC;

SELECT c.namaCabang,p.metodeBayar,COUNT(*) AS jumlahPesanan,
       SUM(v.totalBayar) AS omzet
FROM PESANAN p
JOIN SHIFT s ON p.idShift=s.idShift
JOIN CABANG c ON s.idCabang=c.idCabang
JOIN v_ringkasan_pesanan v ON p.idPesanan=v.idPesanan
GROUP BY c.namaCabang,p.metodeBayar
ORDER BY c.namaCabang,omzet DESC;

SELECT m.idMenu,m.namaMenu,m.tanggalRilis,
       COALESCE(SUM(dp.jumlah),0) AS jumlahTerjual,
       COALESCE(SUM(dp.jumlah*dp.hargaSatuan),0) AS omzet
FROM MENU m
LEFT JOIN DETAIL_PESANAN dp ON m.idMenu=dp.idMenu
LEFT JOIN PESANAN p ON dp.idPesanan=p.idPesanan
WHERE m.tanggalRilis >= (CURRENT_DATE - INTERVAL '12 months')
GROUP BY m.idMenu,m.namaMenu,m.tanggalRilis
ORDER BY omzet DESC;


SELECT * FROM v_ringkasan_pesanan ORDER BY waktuPesan;







INSERT INTO shift (
    idshift,
    idcabang,
    idkasirpenutup,
    tanggal,
    jenisshift,
    jammulai,
    jamselesai,
    kasawal,
    kasakhir
)
VALUES
('SH201', 'CB01', NULL, CURRENT_DATE, 'PAGI', '08:00', '15:00', 500000, NULL),
('SH202', 'CB02', NULL, CURRENT_DATE, 'PAGI', '08:00', '15:00', 500000, NULL),
('SH203', 'CB03', NULL, CURRENT_DATE, 'PAGI', '08:00', '15:00', 500000, NULL);

SELECT *
FROM shift
WHERE tanggal = CURRENT_DATE
ORDER BY idshift;


UPDATE shift
SET jamSelesai = '17:00:00'
WHERE jenisShift = 'PAGI';
-- 1. Tabel Promo
CREATE TABLE IF NOT EXISTS promo (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_promo VARCHAR(120) NOT NULL,
    kode_promo VARCHAR(40) NOT NULL UNIQUE,
    jenis_promo ENUM('pelajar', 'season', 'umum') NOT NULL DEFAULT 'umum',
    tipe_diskon ENUM('persen', 'nominal') NOT NULL DEFAULT 'persen',
    nilai_diskon DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    minimal_belanja DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    maksimal_diskon DECIMAL(12,2) NULL,
    jam_mulai TIME NULL,
    jam_selesai TIME NULL,
    tanggal_mulai DATE NULL,
    tanggal_selesai DATE NULL,
    wajib_verifikasi_kasir TINYINT(1) NOT NULL DEFAULT 1,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    keterangan TEXT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2 & 3. Tambah kolom posisi pada meja & kolom diskon pada pesanan (aman jika sudah ada)
DROP PROCEDURE IF EXISTS sp_tmp_upgrade_kolom;
DELIMITER $$
CREATE PROCEDURE sp_tmp_upgrade_kolom()
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meja' AND COLUMN_NAME = 'posisi_baris'
    ) THEN
        ALTER TABLE meja ADD COLUMN posisi_baris INT NOT NULL DEFAULT 1;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'meja' AND COLUMN_NAME = 'posisi_kolom'
    ) THEN
        ALTER TABLE meja ADD COLUMN posisi_kolom INT NOT NULL DEFAULT 1;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pesanan' AND COLUMN_NAME = 'promo_id'
    ) THEN
        ALTER TABLE pesanan ADD COLUMN promo_id INT NULL;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'pesanan' AND COLUMN_NAME = 'diskon_nominal'
    ) THEN
        ALTER TABLE pesanan ADD COLUMN diskon_nominal DECIMAL(12,2) NOT NULL DEFAULT 0.00;
    END IF;

    IF NOT EXISTS (
        SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'pesanan' AND CONSTRAINT_NAME = 'fk_pesanan_promo'
    ) THEN
        ALTER TABLE pesanan
            ADD CONSTRAINT fk_pesanan_promo
            FOREIGN KEY (promo_id) REFERENCES promo(id)
            ON DELETE SET NULL;
    END IF;
END$$
DELIMITER ;
CALL sp_tmp_upgrade_kolom();
DROP PROCEDURE IF EXISTS sp_tmp_upgrade_kolom;

-- 4. Perbarui View v_pesanan_tagihan
DROP VIEW IF EXISTS v_pesanan_tagihan;
CREATE VIEW v_pesanan_tagihan AS
SELECT
    p.id AS pesanan_id,
    p.no_pesanan,
    p.no_antrean,
    p.cabang_id,
    c.nama_cabang,
    p.meja_id,
    m.nomor_meja,
    m.area AS area_meja,
    p.asal_pesanan,
    p.nama_pelanggan,
    p.status,
    p.catatan,
    p.promo_id,
    pr.nama_promo,
    p.diskon_nominal,
    COALESCE(SUM(dp.jumlah), 0) AS total_porsi,
    COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0.00) AS subtotal_tagihan,
    GREATEST(0.00, COALESCE(SUM(dp.jumlah * dp.harga_satuan), 0.00) - COALESCE(p.diskon_nominal, 0.00)) AS total_tagihan,
    p.waktu_pesan
FROM pesanan p
LEFT JOIN cabang c ON c.id = p.cabang_id
LEFT JOIN meja m ON m.id = p.meja_id
LEFT JOIN promo pr ON pr.id = p.promo_id
LEFT JOIN detail_pesanan dp ON dp.pesanan_id = p.id
GROUP BY
    p.id, p.no_pesanan, p.no_antrean, p.cabang_id, c.nama_cabang,
    p.meja_id, m.nomor_meja, m.area, p.asal_pesanan, p.nama_pelanggan,
    p.status, p.catatan, p.promo_id, pr.nama_promo, p.diskon_nominal, p.waktu_pesan;

-- 5. Perbarui Trigger trg_pembayaran_before_insert
DROP TRIGGER IF EXISTS trg_pembayaran_before_insert;
DELIMITER $$
CREATE TRIGGER trg_pembayaran_before_insert
BEFORE INSERT ON pembayaran
FOR EACH ROW
BEGIN
    DECLARE v_total_detail DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_diskon_pesanan DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_tagihan_valid DECIMAL(12,2) DEFAULT 0.00;

    SELECT COALESCE(SUM(jumlah * harga_satuan), 0.00)
      INTO v_total_detail
      FROM detail_pesanan
     WHERE pesanan_id = NEW.pesanan_id;

    SELECT COALESCE(diskon_nominal, 0.00)
      INTO v_diskon_pesanan
      FROM pesanan
     WHERE id = NEW.pesanan_id;

    SET v_tagihan_valid = GREATEST(0.00, v_total_detail - v_diskon_pesanan);

    IF ABS(NEW.nominal_tagihan - v_tagihan_valid) > 0.01 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Nominal tagihan tidak sesuai dengan total pesanan setelah diskon.';
    END IF;
END$$
DELIMITER ;

-- 6. Perbarui Stored Procedure sp_konfirmasi_pembayaran
DROP PROCEDURE IF EXISTS sp_konfirmasi_pembayaran;
DELIMITER $$
CREATE PROCEDURE sp_konfirmasi_pembayaran(
    IN p_pesanan_id INT,
    IN p_kasir_id INT,
    IN p_metode VARCHAR(30),
    IN p_jumlah_bayar DECIMAL(12,2),
    IN p_bukti_qris VARCHAR(255),
    IN p_promo_id INT,
    IN p_diskon_nominal DECIMAL(12,2)
)
BEGIN
    DECLARE v_subtotal DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_diskon DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_tagihan DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_kembalian DECIMAL(12,2) DEFAULT 0.00;

    START TRANSACTION;

    SELECT COALESCE(SUM(subtotal), 0.00)
      INTO v_subtotal
      FROM detail_pesanan
     WHERE pesanan_id = p_pesanan_id;

    SET v_diskon = LEAST(v_subtotal, GREATEST(0.00, COALESCE(p_diskon_nominal, 0.00)));
    SET v_tagihan = GREATEST(0.00, v_subtotal - v_diskon);

    IF p_jumlah_bayar < v_tagihan THEN
        ROLLBACK;
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Jumlah bayar kurang dari total tagihan setelah diskon.';
    END IF;

    SET v_kembalian = GREATEST(0.00, p_jumlah_bayar - v_tagihan);

    UPDATE pesanan
       SET promo_id = p_promo_id,
           diskon_nominal = v_diskon,
           status = 'dibayar',
           waktu_dibayar = NOW()
     WHERE id = p_pesanan_id;

    INSERT INTO pembayaran (
        pesanan_id, kasir_id, metode, nominal_tagihan,
        jumlah_bayar, kembalian, bukti_qris, status, waktu_bayar
    ) VALUES (
        p_pesanan_id, p_kasir_id, p_metode, v_tagihan,
        p_jumlah_bayar, v_kembalian, p_bukti_qris, 'terverifikasi', NOW()
    );

    COMMIT;
END$$
DELIMITER ;
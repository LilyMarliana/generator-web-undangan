-- Foto profil pengguna: nama berkas di penyimpanan (NULL = pakai huruf awal nama)
ALTER TABLE users ADD COLUMN IF NOT EXISTS avatar VARCHAR(255) NULL DEFAULT NULL AFTER name;

<?php
// Koneksi PDO SQLite + pembuatan skema & seed awal (otomatis bila DB kosong).
function db() {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = dirname(__DIR__) . '/database/app.sqlite';
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $schema = ['CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, name TEXT NOT NULL, role TEXT NOT NULL, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS login_attempts (username TEXT PRIMARY KEY, attempts INTEGER NOT NULL DEFAULT 0, locked_until TEXT)', 'CREATE TABLE IF NOT EXISTS kategori_buku (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, keterangan TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS buku (id INTEGER PRIMARY KEY AUTOINCREMENT, judul TEXT, pengarang TEXT, penerbit TEXT, tahun REAL, kategori_id INTEGER REFERENCES kategori_buku(id), stok REAL, rak TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS anggota (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, jenis TEXT, telepon TEXT, alamat TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))', 'CREATE TABLE IF NOT EXISTS peminjaman (id INTEGER PRIMARY KEY AUTOINCREMENT, buku_id INTEGER REFERENCES buku(id), anggota_id INTEGER REFERENCES anggota(id), tanggal_pinjam TEXT, jatuh_tempo TEXT, tanggal_kembali TEXT, denda INTEGER, status TEXT, created_at TEXT DEFAULT (datetime(\'now\',\'localtime\')), updated_at TEXT DEFAULT (datetime(\'now\',\'localtime\')))'];
    foreach ($schema as $sql) $pdo->exec($sql);
    $ada = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($ada === 0) {
        $users = [['username' => 'admin', 'password' => 'admin123', 'name' => 'Pustakawan Utama', 'role' => 'admin'], ['username' => 'staff', 'password' => 'staff123', 'name' => 'Rudi Petugas', 'role' => 'petugas']];
        $st = $pdo->prepare('INSERT INTO users (username, password_hash, name, role) VALUES (?, ?, ?, ?)');
        foreach ($users as $u) $st->execute([$u['username'], password_hash($u['password'], PASSWORD_DEFAULT), $u['name'], $u['role']]);
        $seed = ['kategori_buku' => [['nama' => 'Fiksi', 'keterangan' => 'Novel dan cerita'], ['nama' => 'Nonfiksi Anak', 'keterangan' => 'Pengetahuan anak'], ['nama' => 'Pelajaran', 'keterangan' => 'Buku pegangan sekolah'], ['nama' => 'Sejarah', 'keterangan' => 'Buku sejarah dan biografi']], 'buku' => [['judul' => 'Laskar Pelangi', 'pengarang' => 'Andrea Hirata', 'penerbit' => 'Bentang Pustaka', 'tahun' => 2005, 'kategori_id' => 1, 'stok' => 3, 'rak' => 'F-01'], ['judul' => 'Bumi Manusia', 'pengarang' => 'Pramoedya Ananta Toer', 'penerbit' => 'Hasta Mitra', 'tahun' => 1980, 'kategori_id' => 1, 'stok' => 2, 'rak' => 'F-02'], ['judul' => 'Ensiklopedia Anak Indonesia', 'pengarang' => 'Tim Edukasi', 'penerbit' => 'Cipta Ceria', 'tahun' => 2021, 'kategori_id' => 2, 'stok' => 5, 'rak' => 'A-01'], ['judul' => 'Matematika Kelas 5', 'pengarang' => 'Kemendikbud', 'penerbit' => 'Pusat Kurikulum', 'tahun' => 2022, 'kategori_id' => 3, 'stok' => 8, 'rak' => 'P-05'], ['judul' => 'Sejarah Nusantara', 'pengarang' => 'Slamet Muljana', 'penerbit' => 'Pustaka Agung', 'tahun' => 2019, 'kategori_id' => 4, 'stok' => 4, 'rak' => 'S-01'], ['judul' => 'Dongeng Sebelum Tidur', 'pengarang' => 'Rina Kartika', 'penerbit' => 'Cipta Ceria', 'tahun' => 2020, 'kategori_id' => 2, 'stok' => 1, 'rak' => 'A-02']], 'anggota' => [['nama' => 'Nabila Zahra', 'jenis' => 'Siswa', 'telepon' => '081230001001', 'alamat' => 'Jl. Sekolah No. 5'], ['nama' => 'Galih Permana', 'jenis' => 'Siswa', 'telepon' => '081230001002', 'alamat' => 'Jl. Kenanga No. 11'], ['nama' => 'Bu Hartini', 'jenis' => 'Guru', 'telepon' => '081230001003', 'alamat' => 'Jl. Melati No. 3'], ['nama' => 'Pak Darmawan', 'jenis' => 'Umum', 'telepon' => '081230001004', 'alamat' => 'Jl. Flamboyan No. 8']], 'peminjaman' => [['buku_id' => 1, 'anggota_id' => 1, 'tanggal_pinjam' => '2026-12-01', 'jatuh_tempo' => '2026-12-08', 'status' => 'Dipinjam'], ['buku_id' => 3, 'anggota_id' => 2, 'tanggal_pinjam' => '2026-12-11', 'jatuh_tempo' => '2026-12-18', 'status' => 'Dipinjam'], ['buku_id' => 2, 'anggota_id' => 3, 'tanggal_pinjam' => '2026-11-20', 'jatuh_tempo' => '2026-11-27', 'tanggal_kembali' => '2026-11-30', 'denda' => 3000, 'status' => 'Kembali']]];
        foreach ($seed as $tbl => $rows) {
            foreach ($rows as $row) {
                $cols = array_keys($row);
                $sql = 'INSERT INTO ' . $tbl . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')';
                $pdo->prepare($sql)->execute(array_values($row));
            }
        }
    }
    return $pdo;
}
function q_count($table, $where = '', $params = []) {
    $sql = 'SELECT COUNT(*) FROM ' . $table . ($where ? ' WHERE ' . $where : '');
    $st = db()->prepare($sql); $st->execute($params); return (int)$st->fetchColumn();
}
function q_all($sql, $params = []) { $st = db()->prepare($sql); $st->execute($params); return $st->fetchAll(); }
function q_one($sql, $params = []) { $r = q_all($sql, $params); return $r[0] ?? null; }

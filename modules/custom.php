<?php
// Sirkulasi: pinjam (stok--, jatuh tempo +7 hari) dan kembali (denda otomatis).
function perpus_buku_tersedia() {
    return q_all('SELECT * FROM buku WHERE stok > 0 ORDER BY judul');
}
function perpus_pinjam_form() {
    $buku = perpus_buku_tersedia();
    $anggota = q_all('SELECT * FROM anggota ORDER BY nama');
    layout_header('Pinjam Buku', 'custom:pinjam');
    page_head('Peminjaman Buku', 'Buku di rak, anggota, dan batas pinjam 7 hari. Stok berkurang otomatis.', '<a class="btn btn-hantu" href="?r=custom&c=kelola">Kelola Sirkulasi</a>');
    echo '<form class="kartu form" method="post" action="?r=custom&c=pinjam_simpan">' . csrf_field();
    echo '<label class="field"><span>Buku (stok tersedia) <b class="req">*</b></span><select name="buku_id" required><option value="">— Pilih buku —</option>';
    foreach ($buku as $b) echo '<option value="' . (int)$b['id'] . '">' . e($b['judul']) . ' — stok ' . num($b['stok']) . ' (' . e($b['rak']) . ')</option>';
    echo '</select></label>';
    echo '<label class="field"><span>Anggota <b class="req">*</b></span><select name="anggota_id" required><option value="">— Pilih anggota —</option>';
    foreach ($anggota as $a) echo '<option value="' . (int)$a['id'] . '">' . e($a['nama']) . ' (' . e($a['jenis']) . ')</option>';
    echo '</select></label>';
    echo '<div class="form-aksi"><button class="btn btn-utama">Catat Peminjaman</button></div></form>';
    layout_footer();
}
function perpus_pinjam_simpan() {
    verify_csrf();
    $bid = (int)($_POST['buku_id'] ?? 0);
    $aid = (int)($_POST['anggota_id'] ?? 0);
    $b = q_one('SELECT * FROM buku WHERE id = ?', [$bid]);
    $a = q_one('SELECT * FROM anggota WHERE id = ?', [$aid]);
    if (!$b || !$a || (int)$b['stok'] <= 0) { flash_set('error', 'Buku tidak tersedia atau anggota tidak ditemukan.'); redirect('?r=custom&c=pinjam'); }
    db()->beginTransaction();
    try {
        db()->prepare("INSERT INTO peminjaman (buku_id, anggota_id, tanggal_pinjam, jatuh_tempo, status) VALUES (?,?,date('now','localtime'),date('now','+7 days','localtime'),'Dipinjam')")
            ->execute([$bid, $aid]);
        db()->prepare('UPDATE buku SET stok = stok - 1 WHERE id = ? AND stok > 0')->execute([$bid]);
        db()->commit();
        flash_set('ok', '"' . $b['judul'] . '" dipinjamkan kepada ' . $a['nama'] . '. Jatuh tempo ' . tgl(date('Y-m-d', strtotime('+7 days'))) . '.');
    } catch (Exception $ex) { db()->rollBack(); flash_set('error', 'Gagal mencatat peminjaman.'); }
    redirect('?r=custom&c=kelola');
}
function perpus_denda($jatuhTempo, $kembali) {
    $telat = (int)floor((strtotime($kembali) - strtotime($jatuhTempo)) / 86400);
    return max(0, $telat) * 1000;
}
function perpus_kelola() {
    $rows = q_all('SELECT p.*, b.judul bjudul, a.nama anama FROM peminjaman p JOIN buku b ON b.id = p.buku_id JOIN anggota a ON a.id = p.anggota_id ORDER BY p.id DESC LIMIT 100');
    layout_header('Kelola Sirkulasi', 'custom:kelola');
    page_head('Sirkulasi Buku', 'Terima pengembalian dengan tombol Kembali; denda keterlambatan dihitung otomatis (Rp1.000/hari).', '<a class="btn btn-utama" href="?r=custom&c=pinjam">+ Pinjam Buku</a>');
    if (!$rows) echo '<div class="kosong"><h3>Belum ada sirkulasi</h3><p>Pinjamkan buku pertama dari tombol di atas.</p></div>';
    else {
        echo '<div class="tabel-wrap"><table class="tabel"><thead><tr><th>Buku</th><th>Anggota</th><th>Pinjam</th><th>Jatuh tempo</th><th>Kembali</th><th>Denda</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $telat = $r['status'] === 'Dipinjam' && $r['jatuh_tempo'] < date('Y-m-d');
            echo '<tr><td>' . e($r['bjudul']) . '</td><td>' . e($r['anama']) . '</td><td>' . tgl($r['tanggal_pinjam']) . '</td><td>' . ($telat ? '<span class="badge badge-warn">' . tgl($r['jatuh_tempo']) . ' (telat)</span>' : tgl($r['jatuh_tempo'])) . '</td><td>' . ($r['tanggal_kembali'] ? tgl($r['tanggal_kembali']) : '—') . '</td><td>' . rp($r['denda'] ?? 0) . '</td><td><span class="badge badge-' . badge_kelas($r['status']) . '">' . e($r['status']) . '</span></td><td>';
            if ($r['status'] === 'Dipinjam') echo '<form method="post" class="inline" action="?r=custom&c=kembali&id=' . (int)$r['id'] . '">' . csrf_field() . '<button class="btn btn-kecil btn-utama">Terima Kembali</button></form>';
            else echo '—';
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    layout_footer();
}
function perpus_kembali() {
    verify_csrf();
    $id = (int)($_GET['id'] ?? 0);
    $p = q_one('SELECT * FROM peminjaman WHERE id = ?', [$id]);
    if (!$p || $p['status'] !== 'Dipinjam') { flash_set('error', 'Peminjaman tidak ditemukan atau sudah kembali.'); redirect('?r=custom&c=kelola'); }
    $today = date('Y-m-d');
    $denda = perpus_denda($p['jatuh_tempo'], $today);
    db()->beginTransaction();
    try {
        db()->prepare("UPDATE peminjaman SET status = 'Kembali', tanggal_kembali = ?, denda = ? WHERE id = ?")->execute([$today, $denda, $id]);
        db()->prepare('UPDATE buku SET stok = stok + 1 WHERE id = ?')->execute([$p['buku_id']]);
        db()->commit();
        flash_set('ok', 'Buku diterima kembali.' . ($denda > 0 ? ' Denda keterlambatan: ' . rp($denda) . '.' : ' Tepat waktu, tanpa denda.'));
    } catch (Exception $ex) { db()->rollBack(); flash_set('error', 'Gagal mencatat pengembalian.'); }
    redirect('?r=custom&c=kelola');
}
function custom_laporan() {
    layout_header('Laporan Perpustakaan', 'laporan');
    page_head('Laporan Sirkulasi', 'Daftar keterlambatan dan buku terlaris. Cetak dengan Ctrl+P.', '<button class="btn btn-hantu" onclick="window.print()">Cetak</button>');
    echo '<div class="kartu"><h3>Buku terlambat dikembalikan</h3><table class="tabel"><thead><tr><th>Buku</th><th>Anggota</th><th>Jatuh tempo</th><th>Perkiraan denda hari ini</th></tr></thead><tbody>';
    $rows = q_all("SELECT p.*, b.judul bjudul, a.nama anama FROM peminjaman p JOIN buku b ON b.id = p.buku_id JOIN anggota a ON a.id = p.anggota_id WHERE p.status = 'Dipinjam' AND p.jatuh_tempo < date('now','localtime') ORDER BY p.jatuh_tempo");
    if (!$rows) echo '<tr><td colspan="4" class="muted">Tidak ada buku terlambat. Kerja bagus!</td></tr>';
    foreach ($rows as $r) echo '<tr><td>' . e($r['bjudul']) . '</td><td>' . e($r['anama']) . '</td><td>' . tgl($r['jatuh_tempo']) . '</td><td>' . rp(perpus_denda($r['jatuh_tempo'], date('Y-m-d'))) . '</td></tr>';
    echo '</tbody></table></div>';
    echo '<div class="kartu"><h3>Buku paling sering dipinjam</h3><table class="tabel"><tbody>';
    $rows = q_all('SELECT b.judul, COUNT(p.id) n FROM buku b LEFT JOIN peminjaman p ON p.buku_id = b.id GROUP BY b.id ORDER BY n DESC LIMIT 8');
    foreach ($rows as $r) echo '<tr><td>' . e($r['judul']) . '</td><td>' . num($r['n']) . ' kali dipinjam</td></tr>';
    echo '</tbody></table></div>';
    layout_footer();
}
function custom_dispatch($c) {
    if ($c === 'pinjam') perpus_pinjam_form();
    elseif ($c === 'pinjam_simpan') perpus_pinjam_simpan();
    elseif ($c === 'kelola') perpus_kelola();
    elseif ($c === 'kembali') perpus_kembali();
    else { flash_set('error', 'Modul tidak ditemukan.'); redirect('?r=dashboard'); }
}

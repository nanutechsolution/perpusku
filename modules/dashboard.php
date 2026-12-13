<?php
function dashboard_render() {
    $dipinjam = q_count('peminjaman', "status = 'Dipinjam'");
    $telat = q_count('peminjaman', "status = 'Dipinjam' AND jatuh_tempo < date('now','localtime')");
    layout_header('Dashboard', 'dashboard');
    page_head('Dashboard PerpusKu', 'Ringkasan sirkulasi perpustakaan.', '<a class="btn btn-utama" href="?r=custom&c=pinjam">Pinjam Buku</a> <a class="btn btn-hantu" href="?r=laporan">Laporan</a>');
    echo '<div class="stat-grid">';
    echo stat_card('Judul buku', num(q_count('buku')), num(q_one('SELECT COALESCE(SUM(stok),0) s FROM buku')['s'] ?? 0) . ' eksemplar di rak');
    echo stat_card('Sedang dipinjam', num($dipinjam), $telat . ' terlambat');
    echo stat_card('Anggota', num(q_count('anggota')), 'terdaftar');
    echo stat_card('Denda terkumpul', rp(q_one("SELECT COALESCE(SUM(denda),0) d FROM peminjaman WHERE status = 'Kembali'")['d'] ?? 0), 'dari pengembalian');
    echo '</div>';
    echo '<div class="kartu"><h3>Peminjaman aktif & keterlambatan</h3>';
    $rows = q_all("SELECT p.*, b.judul bjudul, a.nama anama FROM peminjaman p JOIN buku b ON b.id = p.buku_id JOIN anggota a ON a.id = p.anggota_id WHERE p.status = 'Dipinjam' ORDER BY p.jatuh_tempo LIMIT 10");
    if (!$rows) echo '<p class="muted">Tidak ada buku sedang dipinjam.</p>'; else {
        echo '<table class="tabel"><thead><tr><th>Buku</th><th>Anggota</th><th>Jatuh tempo</th><th>Status</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $t = $r['jatuh_tempo'] < date('Y-m-d');
            echo '<tr><td>' . e($r['bjudul']) . '</td><td>' . e($r['anama']) . '</td><td>' . tgl($r['jatuh_tempo']) . '</td><td><span class="badge ' . ($t ? 'badge-warn' : 'badge-ok') . '">' . ($t ? 'Terlambat' : 'Tepat waktu') . '</span></td></tr>';
        }
        echo '</tbody></table>';
    }
    echo '</div>';
    layout_footer();
}

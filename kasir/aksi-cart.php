<?php
declare(strict_types=1);

/**
 * Pengendali aksi keranjang: tambah, ubah qty, hapus, kosongkan.
 *
 * Halaman ini tidak menampilkan apa pun - hanya memproses POST lalu redirect
 * kembali. Pola POST-lalu-redirect membuat refresh tidak mengulang aksi.
 */

require_once __DIR__ . '/../includes/bootstrap.php';
$auth->wajibLogin();

$kembali = base_url('kasir/index.php');

// Hanya menerima POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($kembali);
}

// Token CSRF wajib cocok, mencegah form dikirim dari situs lain.
if (!cek_csrf($_POST['_token'] ?? null)) {
    set_flash('danger', 'Permintaan tidak sah atau sesi kedaluwarsa. Silakan ulangi.');
    redirect($kembali);
}

$produk_model = new Produk($db);
$aksi = post('aksi');

switch ($aksi) {

    // --- Tambah lewat tombol pada kartu produk ---------------------------
    case 'tambah': {
        $produk_id = (int) post('produk_id');
        $qty       = max(1, (int) post('qty', '1'));

        $produk = $produk_model->cariId($produk_id);
        if ($produk === null || (int) $produk['aktif'] !== 1) {
            set_flash('danger', 'Produk tidak ditemukan.');
            break;
        }

        $error = $cart->tambah($produk, $qty);
        if ($error !== null) {
            set_flash('danger', $error);
        } else {
            set_flash('success', $produk['nama'] . ' ditambahkan ke keranjang.');
        }
        break;
    }

    // --- Tambah lewat input kode barang / barcode ------------------------
    case 'tambah_kode': {
        $kode = post('kode');
        $qty  = max(1, (int) post('qty', '1'));

        if ($kode === '') {
            set_flash('warning', 'Kode barang belum diisi.');
            break;
        }

        $produk = $produk_model->cariKode($kode);
        if ($produk === null) {
            set_flash('danger', 'Tidak ada produk dengan kode "' . $kode . '".');
            break;
        }

        $error = $cart->tambah($produk, $qty);
        if ($error !== null) {
            set_flash('danger', $error);
        } else {
            set_flash('success', $produk['nama'] . ' (' . $qty . ') ditambahkan.');
        }
        break;
    }

    // --- Ubah jumlah satu baris -----------------------------------------
    case 'ubah_qty': {
        $produk_id = (int) post('produk_id');
        $qty       = (int) post('qty', '0');

        $error = $cart->ubahQty($produk_id, $qty);
        if ($error !== null) {
            set_flash('danger', $error);
        }
        break;
    }

    // --- Hapus satu baris ------------------------------------------------
    case 'hapus': {
        $produk_id = (int) post('produk_id');
        $items = $cart->items();
        $nama = $items[$produk_id]['nama'] ?? 'Barang';
        $cart->hapus($produk_id);
        set_flash('info', $nama . ' dikeluarkan dari keranjang.');
        break;
    }

    // --- Kosongkan seluruh keranjang ------------------------------------
    case 'kosongkan': {
        $cart->bersihkan();
        set_flash('info', 'Keranjang dikosongkan.');
        break;
    }

    // --- Simpan diskon dari halaman pembayaran --------------------------
    case 'set_diskon': {
        // Buang titik/koma pemisah ribuan: "10.000" dan "10,000" jadi 10000.
        $diskon = (float) preg_replace('/[^0-9]/', '', post('diskon', '0'));
        $cart->setDiskon($diskon);
        $kembali = base_url('kasir/bayar.php');
        break;
    }

    default:
        set_flash('danger', 'Aksi tidak dikenali.');
}

redirect($kembali);

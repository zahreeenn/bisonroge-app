<?php
require_once '../config/db.php';

$id = $_GET['id'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM produk WHERE id_produk = ?");
$stmt->execute([$id]);
$produk = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produk) {
    header("Location: index.php");
    exit;
}

// Ambil data kategori
$stmt_kat = $pdo->query("SELECT * FROM kategori_produk");
$kategori_list = $stmt_kat->fetchAll(PDO::FETCH_ASSOC);

// Ambil varian ukuran jika ada
$stmt_var = $pdo->prepare("SELECT * FROM varian_produk WHERE id_produk = ?");
$stmt_var->execute([$id]);
$varian_list = $stmt_var->fetchAll(PDO::FETCH_ASSOC);
$stok_v = [];
foreach ($varian_list as $v) {
    $stok_v[$v['ukuran']] = $v['stok_ukuran'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_produk   = trim($_POST['nama_produk']);
    $id_kategori   = trim($_POST['id_kategori']);
    $harga         = floatval($_POST['harga']);
    $deskripsi     = trim($_POST['deskripsi']);
    $is_one_of_one = intval($_POST['is_one_of_one']);
    $stok          = ($is_one_of_one == 1) ? 1 : intval($_POST['stok_regular']);

    // Handle Upload Gambar Baru
    $gambar = $produk['gambar'];
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $gambar = 'prod_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['gambar']['tmp_name'], '../uploads/' . $gambar);
        
        // Hapus gambar lama jika ada
        if (!empty($produk['gambar']) && file_exists("../uploads/" . $produk['gambar'])) {
            unlink("../uploads/" . $produk['gambar']);
        }
    }

    // Update produk
    $stmt = $pdo->prepare("UPDATE produk SET nama_produk = ?, id_kategori = ?, harga = ?, stok = ?, deskripsi = ?, gambar = ?, is_one_of_one = ? WHERE id_produk = ?");
    $stmt->execute([$nama_produk, $id_kategori, $harga, $stok, $deskripsi, $gambar, $is_one_of_one, $id]);

    // Update / Input Varian Ukuran jika Regular
    if ($is_one_of_one == 0 && isset($_POST['ukuran']) && isset($_POST['stok_ukuran'])) {
        // Hapus varian lama dulu
        $pdo->prepare("DELETE FROM varian_produk WHERE id_produk = ?")->execute([$id]);
        
        $ukurans = $_POST['ukuran'];
        $stok_ukurans = $_POST['stok_ukuran'];
        $stmt_ins_var = $pdo->prepare("INSERT INTO varian_produk (id_produk, ukuran, stok_ukuran) VALUES (?, ?, ?)");
        
        for ($i = 0; $i < count($ukurans); $i++) {
            if (!empty($ukurans[$i])) {
                $stmt_ins_var->execute([$id, $ukurans[$i], intval($stok_ukurans[$i])]);
            }
        }
    } else {
        // Jika diubah jadi 1-of-1, hapus varian ukurannya
        $pdo->prepare("DELETE FROM varian_produk WHERE id_produk = ?")->execute([$id]);
    }

    header("Location: index.php");
    exit;
}
?>

<?php
session_start();
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../config/db.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Produk - Bisonroge Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">
    <div class="container my-5" style="max-width: 700px;">
        <h2 class="fw-bold mb-4">Edit Data Produk</h2>
        
        <form action="" method="POST" enctype="multipart/form-data" class="bg-white p-4 shadow-sm rounded-0">
            <div class="mb-3">
                <label class="form-label fw-semibold">ID Produk</label>
                <input type="text" class="form-control rounded-0 bg-light" value="<?= htmlspecialchars($produk['id_produk']); ?>" disabled>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Produk</label>
                <input type="text" name="nama_produk" class="form-control rounded-0" value="<?= htmlspecialchars($produk['nama_produk']); ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Kategori</label>
                <select name="id_kategori" class="form-select rounded-0" required>
                    <?php foreach ($kategori_list as $kat): ?>
                        <option value="<?= $kat['id_kategori']; ?>" <?= $produk['id_kategori'] == $kat['id_kategori'] ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($kat['nama_kategori']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Tipe Produk / Drop Jenis</label>
                <select name="is_one_of_one" id="is_one_of_one" class="form-select rounded-0" onchange="toggleVarian()" required>
                    <option value="1" <?= $produk['is_one_of_one'] == 1 ? 'selected' : ''; ?>>1-of-1 Piece (Reworked Eksklusif - Stok Fix 1)</option>
                    <option value="0" <?= $produk['is_one_of_one'] == 0 ? 'selected' : ''; ?>>Regular Drop (Punya Varian Size S, M, L, XL)</option>
                </select>
            </div>

            <!-- Input Stok Regular -->
            <div class="mb-3" id="section-regular-stok" style="<?= $produk['is_one_of_one'] == 1 ? 'display: none;' : ''; ?>">
                <label class="form-label fw-semibold">Pengaturan Varian Ukuran & Stok:</label>
                <div class="border p-3 bg-light">
                    <?php 
                    $sizes = ['S', 'M', 'L', 'XL'];
                    foreach ($sizes as $s): 
                        $val_stok = $stok_v[$s] ?? 0;
                    ?>
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="ukuran[]" class="form-control rounded-0" value="<?= $s; ?>" readonly></div>
                        <div class="col-6"><input type="number" name="stok_ukuran[]" class="form-control rounded-0" value="<?= $val_stok; ?>" placeholder="Stok Size <?= $s; ?>"></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Harga (Rp)</label>
                <input type="number" name="harga" class="form-control rounded-0" value="<?= $produk['harga']; ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Deskripsi / Detail Fisik Produk</label>
                <textarea name="deskripsi" class="form-control rounded-0" rows="3"><?= htmlspecialchars($produk['deskripsi']); ?></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Ganti Gambar Produk (Opsional)</label><br>
                <?php if (!empty($produk['gambar']) && file_exists("../uploads/" . $produk['gambar'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($produk['gambar']); ?>" width="80" class="mb-2 rounded">
                <?php endif; ?>
                <input type="file" name="gambar" class="form-control rounded-0" accept="image/*">
            </div>

            <button type="submit" class="btn btn-primary rounded-0 px-4">Perbarui Produk</button>
            <a href="index.php" class="btn btn-secondary rounded-0">Batal</a>
        </form>
    </div>

    <script>
    function toggleVarian() {
        var tipe = document.getElementById('is_one_of_one').value;
        var section = document.getElementById('section-regular-stok');
        if (tipe == "0") {
            section.style.display = "block";
        } else {
            section.style.display = "none";
        }
    }
    </script>
<script>
    function toggleVarian() {
        var tipe = document.getElementById('is_one_of_one').value;
        var section = document.getElementById('section-regular-stok');
        if (tipe == "0") {
            section.style.display = "block";
        } else {
            section.style.display = "none";
        }
    }

    // Jalankan otomatis saat halaman dibuka agar status awalnya sesuai database
    window.onload = function() {
        toggleVarian();
    };
    </script>
</body>
</html>
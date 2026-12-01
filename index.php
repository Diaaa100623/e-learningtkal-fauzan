<?php
// ==========================================
// KONEKSI & INISIALISASI DATABASE MYSQL OTOMATIS
// ==========================================
$host = getenv('MYSQL_HOST') ?: 'localhost';
$username = getenv('MYSQL_USER') ?: 'root';
$password = getenv('MYSQL_PASSWORD') ?: '';
$dbname = getenv('MYSQL_DATABASE') ?: 'db_child_learning';
$port = getenv('MYSQL_PORT') ?: '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM('guru', 'murid') DEFAULT 'murid',
            foto VARCHAR(255) DEFAULT 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS materi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            semester INT NOT NULL,
            judul VARCHAR(150) NOT NULL,
            kategori VARCHAR(50) NOT NULL,
            konten TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS kuis (
            id INT AUTO_INCREMENT PRIMARY KEY,
            semester INT NOT NULL,
            pertanyaan TEXT NOT NULL,
            opsi_a VARCHAR(100) NOT NULL,
            opsi_b VARCHAR(100) NOT NULL,
            opsi_c VARCHAR(100) NOT NULL,
            jawaban VARCHAR(1) NOT NULL
        );
        CREATE TABLE IF NOT EXISTS galeri (
            id INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(150) NOT NULL,
            kategori VARCHAR(50) NOT NULL,
            deskripsi TEXT NOT NULL,
            foto VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    $adminEmail = 'admin@alfauzan.com';
    $adminPassPlain = 'admin12345';
    
    $stmtAdmin = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmtAdmin->execute([$adminEmail]);
    if ($stmtAdmin->rowCount() == 0) {
        $hashAdmin = password_hash($adminPassPlain, PASSWORD_DEFAULT);
        $pdo->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'guru')")
            ->execute(['Ustadzah Admin Utama', $adminEmail, $hashAdmin]);
    }

    $stmtMateri = $pdo->query("SELECT COUNT(*) FROM materi");
    if ($stmtMateri->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO materi (semester, judul, kategori, konten) VALUES (1, 'Pengenalan Huruf Abjad A-Z', 'Bahasa', 'Modul interaktif suara dan gambar pengenalan huruf abjad awal. Anak-anak diajak mengenal huruf A sampai Z dengan contoh benda di sekitar.')");
        $pdo->exec("INSERT INTO materi (semester, judul, kategori, konten) VALUES (1, 'Mengenal Warna & Bentuk', 'Seni & Kreatif', 'Belajar mengenal berbagai macam warna dasar serta bentuk geometri dasar seperti lingkaran, segitiga, dan kotak.')");
        $pdo->exec("INSERT INTO materi (semester, judul, kategori, konten) VALUES (2, 'Berhitung Angka 1-20', 'Matematika Dasar', 'Modul interaktif menghitung jumlah objek buah dan hewan. Belajar angka jadi lebih seru dan mudah dipahami.')");
        $pdo->exec("INSERT INTO materi (semester, judul, kategori, konten) VALUES (2, 'Doa Sehari-hari & Adab', 'Agama & Moral', 'Belajar menghafal doa sebelum makan, tidur, serta adab sopan santun terhadap orang tua dan guru.')");
        $pdo->exec("INSERT INTO kuis (semester, pertanyaan, opsi_a, opsi_b, opsi_c, jawaban) VALUES (1, 'Hewan manakah yang bersuara Meong?', 'Kucing', 'Bebek', 'Sapi', 'A')");
    }

    $stmtGaleriCheck = $pdo->query("SELECT COUNT(*) FROM galeri");
    if ($stmtGaleriCheck->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO galeri (judul, kategori, deskripsi, foto) VALUES 
            ('Belajar Abjad & Berhitung', 'KBM Kelas', 'Suasana kelas interaktif di mana anak-anak antusias mengenal huruf dan angka menggunakan alat peraga warna-warni.', 'https://images.unsplash.com/photo-1509062522246-3755977927d7?w=600'),
            ('Bermain & Motorik Kasar', 'Ekstrakurikuler', 'Kegiatan luar kelas yang melatih kelincahan, kerja sama tim, serta kesehatan jasmani buah hati tercinta.', 'https://images.unsplash.com/photo-1577896851231-70ef18881754?w=600'),
            ('Lingkungan Belajar Nyaman', 'Fasilitas Sekolah', 'Ruang kelas bersih, ventilasi udara yang baik, serta lingkungan alam Desa Aik Dewa yang asri dan kondusif untuk anak.', 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?w=600')
        ");
    }

} catch (PDOException $e) {
    die("Koneksi Database Gagal: " . $e->getMessage());
}

session_start();

$error = '';
$success = '';
$page = $_GET['page'] ?? 'beranda';

$protectedPages = ['semester1', 'semester2', 'detail_materi', 'latihan', 'game', 'dashboard_guru', 'profil', 'dashboard_siswa', 'tentang'];
if (in_array($page, $protectedPages) && !isset($_SESSION['user_id'])) {
    header("Location: index.php?page=login");
    exit;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php?page=beranda");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare("INSERT INTO users (nama, email, password, role, foto) VALUES (?, ?, ?, 'murid', 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150')");
        $stmt->execute([$nama, $email, $password]);
        $success = "Pendaftaran akun siswa berhasil! Silakan login.";
        $page = 'login';
    } catch (Exception $e) {
        $error = "Email sudah terdaftar di sistem!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['foto'] = $user['foto'];
        
        header("Location: index.php?page=beranda");
        exit;
    } else {
        $error = "Email atau password salah!";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    if (isset($_SESSION['user_id'])) {
        $nama = trim($_POST['nama']);
        $foto = trim($_POST['foto']);

        if (isset($_POST['hapus_foto']) && $_POST['hapus_foto'] === '1') {
            $foto = 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?w=150';
        } 
        else if (isset($_FILES['file_foto']) && $_FILES['file_foto']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['file_foto']['tmp_name'];
            $fileName = $_FILES['file_foto']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = 'avatar_' . $_SESSION['user_id'] . '_' . time() . '.' . $fileExtension;
                $uploadFileDir = './uploads/';
                if (!is_dir($uploadFileDir)) {
                    mkdir($uploadFileDir, 0755, true);
                }
                $dest_path = $uploadFileDir . $newFileName;
                
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $foto = $dest_path;
                }
            }
        }

        $stmt = $pdo->prepare("UPDATE users SET nama = ?, foto = ? WHERE id = ?");
        $stmt->execute([$nama, $foto, $_SESSION['user_id']]);

        $_SESSION['nama'] = $nama;
        $_SESSION['foto'] = $foto;
        $success = "Profil berhasil diperbarui!";
    }
}

if (isset($_SESSION['role']) && $_SESSION['role'] === 'guru' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST['action'] === 'tambah_materi') {
        $stmt = $pdo->prepare("INSERT INTO materi (semester, judul, kategori, konten) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['semester'], $_POST['judul'], $_POST['kategori'], $_POST['konten']]);
        header("Location: index.php?page=dashboard_guru");
        exit;
    }
    if ($_POST['action'] === 'edit_materi') {
        $stmt = $pdo->prepare("UPDATE materi SET semester = ?, judul = ?, kategori = ?, konten = ? WHERE id = ?");
        $stmt->execute([$_POST['semester'], $_POST['judul'], $_POST['kategori'], $_POST['konten'], $_POST['id']]);
        header("Location: index.php?page=dashboard_guru");
        exit;
    }
    if ($_POST['action'] === 'hapus_materi') {
        $stmt = $pdo->prepare("DELETE FROM materi WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        header("Location: index.php?page=dashboard_guru");
        exit;
    }
    if ($_POST['action'] === 'tambah_kuis') {
        $stmt = $pdo->prepare("INSERT INTO kuis (semester, pertanyaan, opsi_a, opsi_b, opsi_c, jawaban) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$_POST['semester'], $_POST['pertanyaan'], $_POST['opsi_a'], $_POST['opsi_b'], $_POST['opsi_c'], $_POST['jawaban']]);
        header("Location: index.php?page=dashboard_guru");
        exit;
    }
    if ($_POST['action'] === 'edit_kuis') {
        $stmt = $pdo->prepare("UPDATE kuis SET semester = ?, pertanyaan = ?, opsi_a = ?, opsi_b = ?, opsi_c = ?, jawaban = ? WHERE id = ?");
        $stmt->execute([$_POST['semester'], $_POST['pertanyaan'], $_POST['opsi_a'], $_POST['opsi_b'], $_POST['opsi_c'], $_POST['jawaban'], $_POST['id']]);
        header("Location: index.php?page=dashboard_guru");
        exit;
    }
    if ($_POST['action'] === 'hapus_kuis') {
        $stmt = $pdo->prepare("DELETE FROM kuis WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        header("Location: index.php?page=dashboard_guru");
        exit;
    }
    if ($_POST['action'] === 'tambah_galeri') {
        $judul = trim($_POST['judul']);
        $kategori = trim($_POST['kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        $fotoUrl = trim($_POST['foto_url'] ?? '');

        if (isset($_FILES['foto_file']) && $_FILES['foto_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['foto_file']['tmp_name'];
            $fileName = $_FILES['foto_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = 'galeri_' . time() . '.' . $fileExtension;
                $uploadFileDir = './uploads/';
                if (!is_dir($uploadFileDir)) { mkdir($uploadFileDir, 0755, true); }
                $dest_path = $uploadFileDir . $newFileName;
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $fotoUrl = $dest_path;
                }
            }
        }
        if (empty($fotoUrl)) {
            $fotoUrl = 'https://images.unsplash.com/photo-1509062522246-3755977927d7?w=600';
        }

        $stmt = $pdo->prepare("INSERT INTO galeri (judul, kategori, deskripsi, foto) VALUES (?, ?, ?, ?)");
        $stmt->execute([$judul, $kategori, $deskripsi, $fotoUrl]);
        header("Location: index.php?page=tentang");
        exit;
    }

    if ($_POST['action'] === 'edit_galeri') {
        $id = $_POST['id'];
        $judul = trim($_POST['judul']);
        $kategori = trim($_POST['kategori']);
        $deskripsi = trim($_POST['deskripsi']);
        $fotoUrl = trim($_POST['foto_lama']);

        if (isset($_FILES['foto_file']) && $_FILES['foto_file']['error'] === UPLOAD_ERR_OK) {
            $fileTmpPath = $_FILES['foto_file']['tmp_name'];
            $fileName = $_FILES['foto_file']['name'];
            $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($fileExtension, $allowedExtensions)) {
                $newFileName = 'galeri_' . time() . '.' . $fileExtension;
                $uploadFileDir = './uploads/';
                if (!is_dir($uploadFileDir)) { mkdir($uploadFileDir, 0755, true); }
                $dest_path = $uploadFileDir . $newFileName;
                if (move_uploaded_file($fileTmpPath, $dest_path)) {
                    $fotoUrl = $dest_path;
                }
            }
        } elseif (!empty($_POST['foto_url'])) {
            $fotoUrl = trim($_POST['foto_url']);
        }

        $stmt = $pdo->prepare("UPDATE galeri SET judul = ?, kategori = ?, deskripsi = ?, foto = ? WHERE id = ?");
        $stmt->execute([$judul, $kategori, $deskripsi, $fotoUrl, $id]);
        header("Location: index.php?page=tentang");
        exit;
    }

    if ($_POST['action'] === 'hapus_galeri') {
        $stmt = $pdo->prepare("DELETE FROM galeri WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        header("Location: index.php?page=tentang");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Media Pembelajaran TK AL-FAUZAN</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts Poppins & Amiri -->
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Link File CSS Eksternal -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="min-h-screen flex flex-col justify-between text-gray-800">

    <!-- NAVBAR UTAMA -->
    <header class="bg-white shadow-sm sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 py-3 flex items-center justify-between">
            <div class="flex items-center space-x-2 bg-emerald-600 text-white px-3.5 py-2 rounded-2xl shadow font-bold text-sm md:text-base tracking-wide flex-shrink-0">
                <i class="fa-solid fa-child-reaching text-lg"></i>
                <span>TK AL-FAUZAN</span>
            </div>

            <nav class="hidden md:flex items-center space-x-1 lg:space-x-2 font-medium text-sm">
                <a href="index.php?page=beranda" class="hover:text-emerald-600 transition px-3 py-2 rounded-xl <?php echo $page=='beranda'?'bg-emerald-50 text-emerald-700 font-bold':''; ?>"><i class="fa-solid fa-house"></i> Beranda</a>
                <a href="index.php?page=tentang" class="hover:text-emerald-600 transition px-3 py-2 rounded-xl <?php echo $page=='tentang'?'bg-emerald-50 text-emerald-700 font-bold':''; ?>"><i class="fa-solid fa-school"></i> Tentang Sekolah</a>
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($_SESSION['role'] === 'murid'): ?>
                        <a href="index.php?page=dashboard_siswa" class="hover:text-emerald-600 transition px-3 py-2 rounded-xl <?php echo $page=='dashboard_siswa'?'bg-emerald-50 text-emerald-700 font-bold':''; ?>"><i class="fa-solid fa-chart-line"></i> Dashboard</a>
                    <?php endif; ?>
                    <a href="index.php?page=latihan" class="hover:text-emerald-600 transition px-3 py-2 rounded-xl <?php echo $page=='latihan'?'bg-emerald-50 text-emerald-700 font-bold':''; ?>"><i class="fa-solid fa-pen-clip"></i> Latihan Soal</a>
                    <a href="index.php?page=game" class="hover:text-emerald-600 transition px-3 py-2 rounded-xl <?php echo $page=='game'?'bg-emerald-50 text-emerald-700 font-bold':''; ?>"><i class="fa-solid fa-gamepad"></i> Zona Game</a>
                    <?php if($_SESSION['role'] === 'guru'): ?>
                        <a href="index.php?page=dashboard_guru" class="text-amber-600 font-bold hover:underline px-3 py-2 <?php echo $page=='dashboard_guru'?'bg-amber-50 rounded-xl':''; ?>"><i class="fa-solid fa-gauge"></i> Guru Admin</a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="index.php?page=login" class="text-gray-400 hover:text-emerald-600 transition px-3"><i class="fa-solid fa-pen-clip"></i> Latihan Soal</a>
                    <a href="index.php?page=login" class="text-gray-400 hover:text-emerald-600 transition px-3"><i class="fa-solid fa-gamepad"></i> Zona Game</a>
                <?php endif; ?>
            </nav>

            <div class="flex items-center space-x-2 flex-shrink-0">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="index.php?page=profil" class="flex items-center space-x-2 bg-gray-100 hover:bg-gray-200 py-1.5 px-3 rounded-full transition border">
                        <img src="<?php echo htmlspecialchars($_SESSION['foto']); ?>" alt="Profil" class="w-7 h-7 rounded-full object-cover border-2 border-emerald-500">
                        <span class="text-xs font-semibold hidden sm:inline"><?php echo htmlspecialchars($_SESSION['nama']); ?></span>
                    </a>
                    <a href="index.php?logout=true" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1.5 rounded-xl text-xs font-bold shadow transition flex items-center space-x-1">
                        <i class="fa-solid fa-right-from-bracket"></i> <span>Keluar</span>
                    </a>
                <?php else: ?>
                    <a href="index.php?page=login" class="bg-emerald-500 text-white px-4 py-2 rounded-xl text-sm font-semibold hover:bg-emerald-600 shadow">Login</a>
                    <a href="index.php?page=register" class="bg-amber-500 text-white px-4 py-2 rounded-xl text-sm font-semibold hover:bg-amber-600 shadow">Registrasi</a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- KONTEN UTAMA -->
    <main class="flex-grow">
        <?php if(!empty($error)): ?>
            <div class="max-w-md mx-auto mt-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl text-sm"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if(!empty($success)): ?>
            <div class="max-w-md mx-auto mt-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl text-sm"><?php echo $success; ?></div>
        <?php endif; ?>

        <?php 
        switch($page) {
            case 'beranda':
        ?>
            <div class="relative hero-bg py-24 text-white">
                <div class="max-w-7xl mx-auto px-4 text-center">
                    <span class="bg-amber-500 text-white text-xs px-3.5 py-1.5 rounded-full uppercase tracking-wider font-bold shadow">Portal Edukasi Ceria</span>
                    <h1 class="text-3xl md:text-5xl font-extrabold mt-4 mb-4 drop-shadow-md">Selamat Datang di Media Pembelajaran TK AL-FAUZAN</h1>
                    <p class="text-base md:text-lg max-w-2xl mx-auto mb-8 text-gray-200">Tempat belajar ceria, interaktif, dan menyenangkan untuk tumbuh kembang buah hati tercinta.</p>
                    
                    <div class="flex flex-wrap justify-center items-center gap-3">
                        <?php if(isset($_SESSION['user_id'])): ?>
                            <a href="index.php?page=semester1" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition transform hover:-translate-y-1"><i class="fa-solid fa-book-open"></i> Semester 1</a>
                            <a href="index.php?page=semester2" class="bg-teal-600 hover:bg-teal-700 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition transform hover:-translate-y-1"><i class="fa-solid fa-book-bookmark"></i> Semester 2</a>
                            <a href="index.php?page=latihan" class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition transform hover:-translate-y-1"><i class="fa-solid fa-pen-clip"></i> Latihan Soal</a>
                            <a href="index.php?page=game" class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition transform hover:-translate-y-1"><i class="fa-solid fa-gamepad"></i> Zona Game</a>
                        <?php else: ?>
                            <a href="index.php?page=login" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition transform hover:-translate-y-1"><i class="fa-solid fa-right-to-bracket"></i> Login Akun</a>
                            <a href="index.php?page=register" class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 rounded-2xl shadow-lg transition transform hover:-translate-y-1"><i class="fa-solid fa-user-plus"></i> Registrasi Siswa</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <section class="bg-white py-12 border-t mt-12">
                <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 md:grid-cols-2 gap-8 items-center">
                    <div>
                        <span class="bg-emerald-100 text-emerald-800 text-xs px-3 py-1 rounded-full font-bold">Informasi Resmi</span>
                        <h2 class="text-2xl font-extrabold text-gray-800 mt-2 mb-4">Kontak & Lokasi TK Al-Fauzan</h2>
                        <p class="text-sm text-gray-600 mb-6 leading-relaxed">Silakan hubungi Ustadzah pengajar kami untuk informasi pendaftaran maupun perkembangan belajar buah hati Anda.</p>
                        <div class="space-y-3 text-sm font-medium">
                            <p class="flex items-center space-x-3"><i class="fa-solid fa-phone text-emerald-600 text-lg"></i> <span>Ustadzah: <b>+62 819 9090 1630</b> / <b>+62 878 6340 0321</b></span></p>
                            <p class="flex items-center space-x-3"><i class="fa-solid fa-location-dot text-emerald-600 text-lg"></i> <span>Desa Aik Dewa, Kecamatan Pringgasela, Lombok Timur, NTB</span></p>
                        </div>
                    </div>
                    <div class="bg-amber-50 p-6 rounded-3xl border border-amber-200">
                        <h3 class="font-bold text-lg mb-2 text-gray-800"><i class="fa-solid fa-school text-amber-600"></i> Profil Singkat TK Al-Fauzan</h3>
                        <p class="text-xs text-gray-600 leading-relaxed">Lembaga pendidikan anak usia dini yang berfokus pada pembentukan karakter islami, keceriaan bermain, serta stimulasi kecerdasan motorik dan kognitif anak secara interaktif.</p>
                    </div>
                </div>
            </section>
        <?php
                break;
            case 'tentang':
                $galeriList = $pdo->query("SELECT * FROM galeri ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                $editGaleriData = null;
                if(isset($_GET['edit_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'guru') {
                    $stmtEdit = $pdo->prepare("SELECT * FROM galeri WHERE id = ?");
                    $stmtEdit->execute([$_GET['edit_id']]);
                    $editGaleriData = $stmtEdit->fetch(PDO::FETCH_ASSOC);
                }
        ?>
            <div class="max-w-7xl mx-auto px-4 py-10 space-y-12">
                <div class="bg-gradient-to-r from-emerald-600 to-teal-700 text-white p-8 md:p-12 rounded-[32px] shadow-xl flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="space-y-3 max-w-2xl">
                        <span class="bg-amber-400 text-gray-900 text-xs font-extrabold px-3.5 py-1.5 rounded-full uppercase tracking-wider">Informasi Pendidikan</span>
                        <h1 class="text-3xl md:text-4xl font-extrabold tracking-tight">Dokumentasi & Profil TK Al-Fauzan</h1>
                        <p class="text-sm md:text-base opacity-90 leading-relaxed">
                            TK Al-Fauzan Desa Aik Dewa, Pringgasela berkomitmen memberikan pelayanan pendidikan anak usia dini yang informatif, interaktif, dan berkualitas untuk mencetak generasi cerdas dan berakhlak mulia.
                        </p>
                    </div>
                    <div class="bg-white/10 p-6 rounded-3xl backdrop-blur-md border border-white/20 text-center flex-shrink-0">
                        <i class="fa-solid fa-school text-5xl text-amber-300 mb-2"></i>
                        <p class="text-xs font-bold uppercase tracking-wider">Terakreditasi Baik</p>
                        <p class="text-[11px] opacity-80">Lombok Timur, NTB</p>
                    </div>
                </div>

                <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'guru'): ?>
                    <div class="bg-amber-50/90 border-2 border-amber-300 p-6 md:p-8 rounded-[32px] shadow-lg space-y-4" id="formGaleriSection">
                        <div class="flex justify-between items-center">
                            <h3 class="font-extrabold text-lg text-gray-800 flex items-center gap-2">
                                <i class="fa-solid fa-camera-retro text-amber-600"></i>
                                <?php echo $editGaleriData ? 'Edit Dokumentasi Foto Galeri' : 'Tambah Foto & Deskripsi Galeri Baru'; ?>
                            </h3>
                            <?php if($editGaleriData): ?>
                                <a href="index.php?page=tentang" class="text-xs font-bold text-red-500 hover:underline">Batal Edit</a>
                            <?php endif; ?>
                        </div>

                        <form method="POST" enctype="multipart/form-data" class="space-y-4">
                            <input type="hidden" name="action" value="<?php echo $editGaleriData ? 'edit_galeri' : 'tambah_galeri'; ?>">
                            <?php if($editGaleriData): ?>
                                <input type="hidden" name="id" value="<?php echo $editGaleriData['id']; ?>">
                                <input type="hidden" name="foto_lama" value="<?php echo htmlspecialchars($editGaleriData['foto']); ?>">
                            <?php endif; ?>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Judul Kegiatan</label>
                                    <input type="text" name="judul" value="<?php echo $editGaleriData ? htmlspecialchars($editGaleriData['judul']) : ''; ?>" placeholder="Contoh: Belajar Mewarnai Bersama" required class="w-full p-3 bg-white border border-amber-200 rounded-2xl text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Kategori Kegiatan</label>
                                    <input type="text" name="kategori" value="<?php echo $editGaleriData ? htmlspecialchars($editGaleriData['kategori']) : ''; ?>" placeholder="Contoh: KBM Kelas / Ekstrakurikuler" required class="w-full p-3 bg-white border border-amber-200 rounded-2xl text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Deskripsi Singkat</label>
                                <textarea name="deskripsi" rows="2" placeholder="Tuliskan deskripsi kegiatan..." required class="w-full p-3 bg-white border border-amber-200 rounded-2xl text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none"><?php echo $editGaleriData ? htmlspecialchars($editGaleriData['deskripsi']) : ''; ?></textarea>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Unggah File Foto Baru dari Perangkat</label>
                                    <input type="file" name="foto_file" accept="image/*" class="w-full p-2 bg-white border border-amber-200 rounded-2xl text-xs file:mr-4 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-500 file:text-white hover:file:bg-amber-600">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 mb-1">Atau Masukkan URL Gambar (Opsional)</label>
                                    <input type="url" name="foto_url" value="<?php echo ($editGaleriData && !str_starts_with($editGaleriData['foto'], './uploads/')) ? htmlspecialchars($editGaleriData['foto']) : ''; ?>" placeholder="https://images.unsplash.com/..." class="w-full p-3 bg-white border border-amber-200 rounded-2xl text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 rounded-2xl text-xs shadow transition">
                                    <i class="fa-solid fa-cloud-arrow-up mr-1"></i> <?php echo $editGaleriData ? 'Simpan Perubahan Galeri' : 'Publikasikan Foto ke Galeri'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="space-y-6">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-extrabold text-gray-800"><i class="fa-solid fa-images text-emerald-600 mr-2"></i> Galeri Dokumentasi Kegiatan</h2>
                        <span class="text-xs text-gray-400 font-semibold">Tahun Ajaran 2026/2027</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <?php if(count($galeriList) > 0): ?>
                            <?php foreach($galeriList as $g): ?>
                                <div class="bg-white rounded-3xl overflow-hidden shadow-md border card-hover flex flex-col justify-between">
                                    <div>
                                        <img src="<?php echo htmlspecialchars($g['foto']); ?>" class="w-full h-52 object-cover" onerror="this.src='https://images.unsplash.com/photo-1509062522246-3755977927d7?w=600'">
                                        <div class="p-6 space-y-2">
                                            <span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2.5 py-1 rounded-full"><?php echo htmlspecialchars($g['kategori']); ?></span>
                                            <h3 class="font-bold text-lg text-gray-800"><?php echo htmlspecialchars($g['judul']); ?></h3>
                                            <p class="text-xs text-gray-600 leading-relaxed"><?php echo htmlspecialchars($g['deskripsi']); ?></p>
                                        </div>
                                    </div>
                                    <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'guru'): ?>
                                        <div class="px-6 pb-6 pt-0 flex justify-between items-center border-t border-gray-50 mt-2 pt-3">
                                            <a href="index.php?page=tentang&edit_id=<?php echo $g['id']; ?>#formGaleriSection" class="text-xs font-bold text-blue-600 hover:underline"><i class="fa-solid fa-pen"></i> Edit Galeri</a>
                                            <form method="POST" onsubmit="return confirm('Hapus foto galeri ini?')">
                                                <input type="hidden" name="action" value="hapus_galeri">
                                                <input type="hidden" name="id" value="<?php echo $g['id']; ?>">
                                                <button type="submit" class="text-xs font-bold text-red-500 hover:underline"><i class="fa-solid fa-trash"></i> Hapus</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-span-3 text-center py-12 bg-white rounded-3xl border">
                                <p class="text-gray-500">Belum ada foto galeri yang diunggah.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-amber-50 border border-amber-200 p-8 rounded-3xl flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="space-y-2">
                        <h3 class="font-bold text-lg text-gray-800"><i class="fa-solid fa-circle-question text-amber-600 mr-1"></i> Ingin Mendaftarkan Buah Hati Anda?</h3>
                        <p class="text-xs text-gray-600 leading-relaxed">Pendaftaran siswa baru TK Al-Fauzan telah dibuka. Hubungi kontak resmi kami atau kunjungi lokasi sekolah.</p>
                    </div>
                    <a href="index.php?page=register" class="bg-amber-500 hover:bg-amber-600 text-white font-bold px-6 py-3 rounded-2xl text-xs shadow transition flex-shrink-0">
                        <i class="fa-solid fa-user-plus mr-1"></i> Registrasi Siswa Sekarang
                    </a>
                </div>
            </div>
        <?php
                break;
            case 'dashboard_siswa':
                if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'murid') {
                    echo "<div class='text-center py-20 text-red-500 font-bold'>Akses Ditolak! Halaman ini khusus Siswa.</div>";
                    break;
                }
        ?>
            <div class="max-w-5xl mx-auto px-4 py-8 space-y-8">
                <div class="bg-gradient-to-r from-blue-500 to-indigo-600 text-white p-8 rounded-3xl shadow-lg flex items-center justify-between">
                    <div>
                        <h1 class="text-3xl font-extrabold mb-1">Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>! 👋</h1>
                        <p class="text-sm opacity-90">Selamat datang di Dashboard Siswa TK Al-Fauzan. Terus semangat belajar dan bermain ya!</p>
                    </div>
                    <img src="<?php echo htmlspecialchars($_SESSION['foto']); ?>" class="w-20 h-20 rounded-full object-cover border-4 border-white shadow-md hidden sm:block">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white p-6 rounded-3xl shadow-md border text-center">
                        <div class="w-14 h-14 mx-auto bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center text-2xl mb-3"><i class="fa-solid fa-book-open"></i></div>
                        <h3 class="font-bold text-lg mb-1">Materi Semester 1 & 2</h3>
                        <p class="text-xs text-gray-500 mb-4">Akses materi belajar interaktif dari guru.</p>
                        <a href="index.php?page=semester1" class="inline-block bg-emerald-500 text-white text-xs px-4 py-2 rounded-xl font-bold hover:bg-emerald-600">Buka Materi</a>
                    </div>
                    <div class="bg-white p-6 rounded-3xl shadow-md border text-center">
                        <div class="w-14 h-14 mx-auto bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center text-2xl mb-3"><i class="fa-solid fa-pen-clip"></i></div>
                        <h3 class="font-bold text-lg mb-1">Latihan Soal</h3>
                        <p class="text-xs text-gray-500 mb-4">Uji kemampuan dan evaluasi harianmu.</p>
                        <a href="index.php?page=latihan" class="inline-block bg-amber-500 text-white text-xs px-4 py-2 rounded-xl font-bold hover:bg-amber-600">Kerjakan Soal</a>
                    </div>
                    <div class="bg-white p-6 rounded-3xl shadow-md border text-center">
                        <div class="w-14 h-14 mx-auto bg-purple-100 text-purple-600 rounded-2xl flex items-center justify-center text-2xl mb-3"><i class="fa-solid fa-gamepad"></i></div>
                        <h3 class="font-bold text-lg mb-1">Zona Game Edukatif</h3>
                        <p class="text-xs text-gray-500 mb-4">Bermain sambil mengasah ketangkasan.</p>
                        <a href="index.php?page=game" class="inline-block bg-purple-500 text-white text-xs px-4 py-2 rounded-xl font-bold hover:bg-purple-600">Main Game</a>
                    </div>
                </div>
            </div>
        <?php
                break;
            case 'semester1':
            case 'semester2':
                $sem = ($page === 'semester1') ? 1 : 2;
                $stmt = $pdo->prepare("SELECT * FROM materi WHERE semester = ?");
                $stmt->execute([$sem]);
                $materiList = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <div class="fun-gradient-bg min-h-[82vh] py-10 px-4">
                <div class="hidden md:block absolute top-8 left-12 text-white/80 text-6xl cloud-anim pointer-events-none"><i class="fa-solid fa-cloud"></i></div>
                <div class="hidden md:block absolute top-12 right-16 text-white/75 text-5xl cloud-anim pointer-events-none" style="animation-delay: 3s;"><i class="fa-solid fa-cloud"></i></div>

                <div class="max-w-6xl mx-auto relative z-10 space-y-8">
                    <div class="bg-gradient-to-r from-emerald-500 via-teal-600 to-sky-600 text-white p-8 rounded-[36px] shadow-2xl border-4 border-white/80 flex flex-col md:flex-row justify-between items-center gap-6">
                        <div class="space-y-2 text-center md:text-left">
                            <span class="bg-amber-400 text-gray-900 text-xs font-extrabold px-3.5 py-1.5 rounded-full uppercase tracking-wider shadow">Kurikulum Ceria TK Al-Fauzan</span>
                            <h1 class="text-3xl md:text-4xl font-extrabold drop-shadow">Materi Pembelajaran Semester <?php echo $sem; ?></h1>
                            <p class="text-sm md:text-base opacity-90">Pilih modul materi di bawah ini untuk mulai belajar dengan seru bersama ustadzah.</p>
                        </div>
                        <div class="flex items-center space-x-3 flex-shrink-0 bg-white/20 p-2 rounded-2xl backdrop-blur-md border border-white/40">
                            <a href="index.php?page=semester1" class="px-5 py-2.5 rounded-xl font-bold text-xs shadow-md transition <?php echo $sem==1?'bg-white text-emerald-700 scale-105':'text-white hover:bg-white/30'; ?>">Semester 1</a>
                            <a href="index.php?page=semester2" class="px-5 py-2.5 rounded-xl font-bold text-xs shadow-md transition <?php echo $sem==2?'bg-white text-teal-700 scale-105':'text-white hover:bg-white/30'; ?>">Semester 2</a>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <?php if(count($materiList) > 0): ?>
                            <?php foreach($materiList as $m): ?>
                                <div class="fun-glass-card rounded-[32px] p-7 card-hover flex flex-col justify-between space-y-4">
                                    <div class="space-y-3">
                                        <div class="flex justify-between items-center">
                                            <span class="bg-emerald-100 text-emerald-800 text-xs px-3 py-1 rounded-full font-extrabold shadow-sm"><i class="fa-solid fa-bookmark mr-1"></i> <?php echo htmlspecialchars($m['kategori']); ?></span>
                                            <span class="text-xs font-bold text-amber-600 bg-amber-100 px-2.5 py-1 rounded-full">Sem. <?php echo $m['semester']; ?></span>
                                        </div>
                                        <h3 class="text-xl font-extrabold text-gray-900 leading-snug"><?php echo htmlspecialchars($m['judul']); ?></h3>
                                        <p class="text-gray-600 text-xs md:text-sm line-clamp-3 leading-relaxed"><?php echo htmlspecialchars($m['konten']); ?></p>
                                    </div>
                                    <a href="index.php?page=detail_materi&id=<?php echo $m['id']; ?>" class="block text-center bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold py-3 px-6 rounded-2xl transition shadow-lg transform hover:-translate-y-0.5 text-xs">
                                        <i class="fa-solid fa-play mr-1"></i> Mulai Belajar Sekarang
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="col-span-3 text-center py-16 fun-glass-card rounded-[32px]">
                                <i class="fa-solid fa-folder-open text-4xl text-amber-500 mb-3"></i>
                                <p class="text-gray-600 font-bold">Belum ada materi untuk Semester <?php echo $sem; ?>. Guru belum menambahkannya.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php
                break;
            case 'detail_materi':
                $idMateri = $_GET['id'] ?? 0;
                $stmtMat = $pdo->prepare("SELECT * FROM materi WHERE id = ?");
                $stmtMat->execute([$idMateri]);
                $mDetail = $stmtMat->fetch(PDO::FETCH_ASSOC);
        ?>
            <div class="fun-gradient-bg min-h-[82vh] py-10 px-4 flex items-center justify-center">
                <div class="max-w-3xl w-full mx-auto">
                    <?php if($mDetail): ?>
                        <div class="fun-glass-card rounded-[36px] p-8 md:p-10 shadow-2xl border-4 border-white space-y-6">
                            <div class="flex justify-between items-center">
                                <span class="bg-emerald-100 text-emerald-800 text-xs px-3.5 py-1.5 rounded-full font-extrabold"><i class="fa-solid fa-tag mr-1"></i> <?php echo htmlspecialchars($mDetail['kategori']); ?></span>
                                <span class="text-xs font-extrabold text-amber-700 bg-amber-100 px-3 py-1 rounded-full">Semester <?php echo $mDetail['semester']; ?></span>
                            </div>
                            <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900"><?php echo htmlspecialchars($mDetail['judul']); ?></h1>
                            <hr class="border-gray-200">
                            <div class="text-gray-700 text-sm md:text-base leading-relaxed bg-white/80 p-6 rounded-3xl border border-amber-200 shadow-inner">
                                <?php echo nl2br(htmlspecialchars($mDetail['konten'])); ?>
                            </div>
                            <div class="flex justify-between items-center pt-2">
                                <a href="index.php?page=semester<?php echo $mDetail['semester']; ?>" class="bg-gray-200 hover:bg-gray-300 text-gray-700 font-bold px-5 py-3 rounded-2xl text-xs transition shadow">
                                    <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Daftar Materi
                                </a>
                                <button onclick="alert('Hebat! Anda telah menyelesaikan membaca materi ini.')" class="bg-gradient-to-r from-emerald-500 to-teal-600 hover:from-emerald-600 hover:to-teal-700 text-white font-bold px-6 py-3 rounded-2xl text-xs transition shadow-lg">
                                    <i class="fa-solid fa-check mr-1"></i> Selesai Belajar
                                </button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-20 fun-glass-card rounded-[32px] shadow-xl">
                            <p class="text-red-500 font-bold mb-4">Materi tidak ditemukan.</p>
                            <a href="index.php?page=beranda" class="bg-emerald-500 text-white px-5 py-2.5 rounded-xl text-xs font-bold">Kembali ke Beranda</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php
                break;
            case 'latihan':
                $kuisList = $pdo->query("SELECT * FROM kuis")->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <div class="fun-gradient-bg min-h-[82vh] py-10 px-4">
                <div class="hidden md:block absolute top-10 left-16 text-white/80 text-6xl cloud-anim pointer-events-none"><i class="fa-solid fa-cloud"></i></div>
                <div class="hidden md:block absolute top-16 right-20 text-white/75 text-5xl cloud-anim pointer-events-none" style="animation-delay: 3s;"><i class="fa-solid fa-cloud"></i></div>

                <div class="max-w-4xl mx-auto relative z-10 space-y-6">
                    <div class="fun-glass-card rounded-[36px] p-8 md:p-10 shadow-2xl border-4 border-white space-y-6">
                        <div class="text-center space-y-2">
                            <div class="inline-block bg-amber-400 text-gray-900 text-xs font-extrabold px-4 py-1.5 rounded-full uppercase tracking-wider shadow-sm">
                                <i class="fa-solid fa-star text-yellow-100"></i> Evaluasi Ceria Anak Soleh
                            </div>
                            <h1 class="text-2xl md:text-3xl font-extrabold text-gray-900">Latihan Soal & Evaluasi Harian</h1>
                            <p class="text-gray-600 text-xs md:text-sm">Pilih jawaban terbaik lalu klik tombol Selesai & Cek Skor di bagian bawah ya!</p>
                        </div>

                        <?php if(count($kuisList) > 0): ?>
                            <form id="formKuis" class="space-y-6">
                                <?php foreach($kuisList as $index => $k): ?>
                                    <div class="p-6 bg-gradient-to-r from-amber-50/90 to-yellow-50/90 rounded-[28px] border-2 border-amber-300 shadow-md kuis-item space-y-4" data-jawaban="<?php echo strtoupper(trim($k['jawaban'])); ?>">
                                        <p class="font-bold text-gray-900 text-sm md:text-base flex items-start gap-2">
                                            <span class="bg-amber-500 text-white w-6 h-6 rounded-full flex items-center justify-center text-xs flex-shrink-0 mt-0.5"><?php echo ($index+1); ?></span>
                                            <span><?php echo htmlspecialchars($k['pertanyaan']); ?></span>
                                        </p>
                                        <div class="space-y-2.5 text-sm pl-8">
                                            <label class="block p-3.5 bg-white hover:bg-amber-100/80 rounded-2xl border-2 border-amber-200 cursor-pointer transition shadow-sm font-medium">
                                                <input type="radio" name="soal_<?php echo $k['id']; ?>" value="A" class="mr-2.5 accent-amber-500"> A. <?php echo htmlspecialchars($k['opsi_a']); ?>
                                            </label>
                                            <label class="block p-3.5 bg-white hover:bg-amber-100/80 rounded-2xl border-2 border-amber-200 cursor-pointer transition shadow-sm font-medium">
                                                <input type="radio" name="soal_<?php echo $k['id']; ?>" value="B" class="mr-2.5 accent-amber-500"> B. <?php echo htmlspecialchars($k['opsi_b']); ?>
                                            </label>
                                            <label class="block p-3.5 bg-white hover:bg-amber-100/80 rounded-2xl border-2 border-amber-200 cursor-pointer transition shadow-sm font-medium">
                                                <input type="radio" name="soal_<?php echo $k['id']; ?>" value="C" class="mr-2.5 accent-amber-500"> C. <?php echo htmlspecialchars($k['opsi_c']); ?>
                                            </label>
                                        </div>
                                        <div class="hasil-soal pl-8 text-xs font-bold"></div>
                                    </div>
                                <?php endforeach; ?>

                                <button type="button" onclick="hitungSkorKuis()" class="w-full bg-gradient-to-r from-amber-500 to-orange-500 hover:from-amber-600 hover:to-orange-600 text-white font-extrabold py-4 rounded-2xl shadow-xl transition transform hover:-translate-y-0.5 text-sm md:text-base tracking-wide">
                                    <i class="fa-solid fa-award mr-2"></i> Selesai & Cek Skor Evaluasi
                                </button>
                            </form>

                            <div id="skorHasilBox" class="hidden mt-6 p-6 bg-emerald-100 border-3 border-emerald-400 rounded-3xl text-center shadow-lg animate-bounce">
                                <h3 class="text-xl font-extrabold text-emerald-900 mb-1">🎉 Yey! Hasil Evaluasi Belajar</h3>
                                <p class="text-2xl font-extrabold text-emerald-950" id="teksSkor">Skor Anda: 0</p>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-12 bg-white/80 rounded-3xl border">
                                <p class="text-gray-500 font-bold">Belum ada soal latihan tersedia dari guru.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php
                break;
            case 'game':
        ?>
            <div class="game-world-bg min-h-[82vh] py-6 px-4">
                <div class="hidden md:block absolute top-10 left-12 text-white/90 text-6xl cloud-anim pointer-events-none"><i class="fa-solid fa-cloud"></i></div>
                <div class="hidden md:block absolute top-16 right-20 text-white/85 text-5xl cloud-anim pointer-events-none" style="animation-delay: 2s;"><i class="fa-solid fa-cloud"></i></div>
                <div class="hidden lg:block absolute top-28 left-1/3 text-white/75 text-4xl cloud-anim pointer-events-none" style="animation-delay: 4s;"><i class="fa-solid fa-cloud"></i></div>

                <div class="max-w-6xl mx-auto relative z-10 space-y-6">
                    <div class="flex flex-wrap justify-between items-center gap-4">
                        <div class="flex items-center space-x-3 bg-white/80 backdrop-blur-md px-4 py-2 rounded-full shadow border border-white">
                            <img src="<?php echo htmlspecialchars($_SESSION['foto']); ?>" class="w-10 h-10 rounded-full object-cover border-2 border-amber-400">
                            <div>
                                <p class="text-xs font-extrabold text-gray-800 uppercase"><?php echo htmlspecialchars($_SESSION['nama']); ?></p>
                                <p class="text-[10px] font-bold text-amber-600">TK AL-FAUZAN • PEMAIN CERIA</p>
                            </div>
                        </div>

                        <div class="flex items-center space-x-2">
                            <div class="bg-slate-800/80 text-white px-4 py-1.5 rounded-full text-xs font-bold flex items-center space-x-2 shadow">
                                <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <span>SIAP BERMAIN</span>
                            </div>
                            <a href="index.php?page=beranda" class="w-9 h-9 rounded-full bg-white/80 hover:bg-white text-gray-700 flex items-center justify-center shadow transition" title="Kembali ke Beranda">
                                <i class="fa-solid fa-house text-sm"></i>
                            </a>
                        </div>
                    </div>

                    <div class="text-center py-2">
                        <div class="inline-block bg-gradient-to-b from-amber-700 to-amber-900 border-4 border-amber-300 px-8 py-4 rounded-3xl shadow-2xl transform -rotate-1">
                            <div class="flex items-center justify-center space-x-2 text-amber-300 text-xs font-bold tracking-widest uppercase mb-1">
                                <i class="fa-solid fa-star"></i>
                                <span>DUNIA BERMAIN & BELAJAR</span>
                                <i class="fa-solid fa-star"></i>
                            </div>
                            <h1 class="text-3xl md:text-5xl font-extrabold text-white tracking-wide drop-shadow-[0_3px_3px_rgba(0,0,0,0.6)]">
                                ZONA GAME
                            </h1>
                            <div class="mt-2 bg-slate-900/80 text-amber-300 text-xs font-bold px-4 py-1 rounded-full inline-block border border-amber-400/50">
                                TK AL-FAUZAN INTERAKTIF
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 max-w-4xl mx-auto pt-2">
                        <button onclick="switchGame(1)" id="btnCard1" class="game-glass-card active-card rounded-3xl p-5 flex flex-col items-center justify-center space-y-3 transition cursor-pointer">
                            <div class="w-16 h-16 rounded-full bg-blue-500 text-white flex items-center justify-center text-2xl shadow-lg border-2 border-white">
                                <i class="fa-solid fa-images"></i>
                            </div>
                            <span class="font-extrabold text-xs md:text-sm text-gray-900 tracking-wide uppercase drop-shadow-sm">TEBAK GAMBAR</span>
                        </button>

                        <button onclick="switchGame(2)" id="btnCard2" class="game-glass-card rounded-3xl p-5 flex flex-col items-center justify-center space-y-3 transition cursor-pointer">
                            <div class="w-16 h-16 rounded-full bg-emerald-500 text-white flex items-center justify-center text-2xl shadow-lg border-2 border-white">
                                <i class="fa-solid fa-calculator"></i>
                            </div>
                            <span class="font-extrabold text-xs md:text-sm text-gray-900 tracking-wide uppercase drop-shadow-sm">BALON HITUNG</span>
                        </button>

                        <button onclick="switchGame(3)" id="btnCard3" class="game-glass-card rounded-3xl p-5 flex flex-col items-center justify-center space-y-3 transition cursor-pointer">
                            <div class="w-16 h-16 rounded-full bg-purple-600 text-white flex items-center justify-center text-2xl shadow-lg border-2 border-white">
                                <i class="fa-solid fa-font"></i>
                            </div>
                            <span class="font-extrabold text-xs md:text-sm text-gray-900 tracking-wide uppercase drop-shadow-sm">ABJAD & HIJAIYAH</span>
                        </button>

                        <button onclick="switchGame(4)" id="btnCard4" class="game-glass-card rounded-3xl p-5 flex flex-col items-center justify-center space-y-3 transition cursor-pointer">
                            <div class="w-16 h-16 rounded-full bg-red-500 text-white flex items-center justify-center text-2xl shadow-lg border-2 border-white">
                                <i class="fa-solid fa-car-side"></i>
                            </div>
                            <span class="font-extrabold text-xs md:text-sm text-gray-900 tracking-wide uppercase drop-shadow-sm">MOBIL BALAP</span>
                        </button>
                    </div>

                    <div class="max-w-4xl mx-auto pt-2 pb-6">
                        <!-- GAME 1 -->
                        <div id="gameBox1" class="bg-white/95 backdrop-blur-md p-6 md:p-8 rounded-[32px] shadow-2xl border-4 border-white text-center">
                            <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
                                <span id="kategoriTebakBadge" class="bg-blue-100 text-blue-700 text-xs font-extrabold px-3.5 py-1.5 rounded-full uppercase">Kategori: Hewan</span>
                                <span class="bg-amber-100 text-amber-800 text-xs font-extrabold px-4 py-1.5 rounded-full">Skor: <span id="skorGame1">0</span></span>
                            </div>
                            <h2 class="text-xl md:text-2xl font-extrabold text-gray-800 mb-1">Tebak Gambar Ceria</h2>
                            <p class="text-base md:text-lg font-semibold text-blue-600 mb-6">Ayo cari gambar: <span id="targetGambarNama" class="underline text-2xl font-extrabold text-gray-900">Kucing</span></p>
                            
                            <div id="opsiGambarContainer" class="flex flex-wrap justify-center gap-4 mb-6"></div>
                            
                            <div id="gameFeedback" class="text-lg font-bold mb-4 min-h-[28px]"></div>
                            <button onclick="resetGameGambar()" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2.5 rounded-2xl text-xs font-bold shadow transition">
                                <i class="fa-solid fa-shuffle mr-1"></i> Ganti / Acak Gambar
                            </button>
                        </div>

                        <!-- GAME 2 -->
                        <div id="gameBox2" class="bg-white/95 backdrop-blur-md p-6 md:p-8 rounded-[32px] shadow-2xl border-4 border-white text-center hidden">
                            <div class="flex justify-between items-center mb-4">
                                <span class="bg-emerald-100 text-emerald-700 text-xs font-extrabold px-3.5 py-1.5 rounded-full uppercase">Matematika Ceria</span>
                                <span class="bg-amber-100 text-amber-800 text-xs font-extrabold px-4 py-1.5 rounded-full">Skor: <span id="skorGame2">0</span></span>
                            </div>
                            <h2 class="text-xl md:text-2xl font-extrabold text-gray-800 mb-1">Balon Operasi Hitung</h2>
                            <p class="text-lg text-emerald-600 font-semibold mb-6">Berapa hasil dari: <span id="soalMatematika" class="text-3xl font-extrabold text-gray-900">2 + 3</span> ?</p>
                            
                            <div class="flex flex-wrap justify-center gap-4 mb-6" id="opsiBalonContainer"></div>
                            <div id="gameFeedback2" class="text-lg font-bold mb-4 min-h-[28px]"></div>
                            <button onclick="initBalonGame()" class="bg-emerald-500 hover:bg-emerald-600 text-white px-6 py-2.5 rounded-2xl text-xs font-bold shadow transition">
                                <i class="fa-solid fa-rotate-right mr-1"></i> Soal Baru Balon
                            </button>
                        </div>

                        <!-- GAME 3 -->
                        <div id="gameBox3" class="bg-white/95 backdrop-blur-md p-6 md:p-8 rounded-[32px] shadow-2xl border-4 border-white text-center hidden">
                            <div class="flex flex-wrap justify-between items-center gap-2 mb-4">
                                <div class="flex space-x-2">
                                    <button onclick="setModeHuruf('abjad')" id="btnModeAbjad" class="bg-purple-600 text-white px-3.5 py-1.5 rounded-full text-xs font-bold shadow">Mode Abjad (A-Z)</button>
                                    <button onclick="setModeHuruf('hijaiyah')" id="btnModeHijaiyah" class="bg-gray-200 text-gray-700 px-3.5 py-1.5 rounded-full text-xs font-bold">Mode Hijaiyah (ا-ي)</button>
                                </div>
                                <span class="bg-amber-100 text-amber-800 text-xs font-extrabold px-4 py-1.5 rounded-full">Skor: <span id="skorGame3">0</span></span>
                            </div>
                            <h2 class="text-xl md:text-2xl font-extrabold text-gray-800 mb-1" id="judulHurufGame">Temukan Huruf Abjad</h2>
                            <p class="text-lg text-purple-600 font-semibold mb-6">Cari huruf: <b id="targetHuruf" class="text-3xl text-gray-900 bg-purple-100 px-4 py-1 rounded-2xl">A</b></p>
                            
                            <div class="grid grid-cols-3 md:grid-cols-6 gap-4 max-w-xl mx-auto mb-6" id="hurufContainer"></div>
                            <div id="gameFeedback3" class="text-lg font-bold mb-4 min-h-[28px]"></div>
                            <button onclick="initHurufGame()" class="bg-purple-600 hover:bg-purple-700 text-white px-6 py-2.5 rounded-2xl text-xs font-bold shadow transition">
                                <i class="fa-solid fa-shuffle mr-1"></i> Acak Huruf Lain
                            </button>
                        </div>

                        <!-- GAME 4 -->
                        <div id="gameBox4" class="bg-white/95 backdrop-blur-md p-6 md:p-8 rounded-[32px] shadow-2xl border-4 border-white text-center hidden">
                            <div class="flex justify-between items-center mb-3">
                                <span class="bg-red-100 text-red-700 text-xs font-extrabold px-3.5 py-1.5 rounded-full uppercase">Ketangkasan Berkendara</span>
                                <span class="bg-amber-100 text-amber-800 text-xs font-extrabold px-4 py-1.5 rounded-full">Skor Bintang: <span id="skorGame4">0</span></span>
                            </div>
                            <h2 class="text-xl md:text-2xl font-extrabold text-gray-800 mb-1">Mobil Ceria Kumpulkan Bintang</h2>
                            <p class="text-xs text-gray-500 mb-4">Gunakan tombol Kiri/Kanan atau panah keyboard untuk mengambil ⭐ dan menghindari 🪨!</p>

                            <div id="roadArena" class="relative w-full max-w-sm h-72 mx-auto bg-slate-700 rounded-3xl overflow-hidden border-4 border-slate-800 shadow-inner mb-4 select-none">
                                <div class="absolute inset-y-0 left-1/3 w-1 border-r-2 border-dashed border-white/40"></div>
                                <div class="absolute inset-y-0 left-2/3 w-1 border-r-2 border-dashed border-white/40"></div>
                                
                                <div id="fallingObject" class="absolute text-3xl transition-none" style="top: -40px; left: 50%; transform: translateX(-50%);">⭐</div>
                                <div id="playerCar" class="absolute bottom-3 text-4xl transition-all duration-150" style="left: 50%; transform: translateX(-50%);">🏎️</div>

                                <div id="carOverlay" class="absolute inset-0 bg-slate-900/75 flex flex-col items-center justify-center text-white p-4">
                                    <p id="carStatusText" class="text-lg font-extrabold mb-3">Siap Melaju?</p>
                                    <button onclick="startCarGame()" class="bg-red-500 hover:bg-red-600 text-white font-bold px-6 py-2.5 rounded-2xl text-sm shadow-lg transition">
                                        <i class="fa-solid fa-play mr-1"></i> Mulai Jalan
                                    </button>
                                </div>
                            </div>

                            <div class="flex justify-center space-x-6">
                                <button onclick="moveCar(-1)" class="bg-slate-800 hover:bg-slate-700 active:scale-95 text-white px-7 py-3 rounded-2xl font-bold text-base shadow-md transition">
                                    <i class="fa-solid fa-arrow-left"></i> Kiri
                                </button>
                                <button onclick="moveCar(1)" class="bg-slate-800 hover:bg-slate-700 active:scale-95 text-white px-7 py-3 rounded-2xl font-bold text-base shadow-md transition">
                                    Kanan <i class="fa-solid fa-arrow-right"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php
                break;
            case 'dashboard_guru':
                if(!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
                    echo "<div class='text-center py-20 text-red-500 font-bold'>Akses Ditolak! Halaman ini khusus Guru/Admin.</div>";
                    break;
                }
                
                $editMateriData = null;
                if(isset($_GET['edit_materi_id'])) {
                    $stmtEditMat = $pdo->prepare("SELECT * FROM materi WHERE id = ?");
                    $stmtEditMat->execute([$_GET['edit_materi_id']]);
                    $editMateriData = $stmtEditMat->fetch(PDO::FETCH_ASSOC);
                }

                $editKuisData = null;
                if(isset($_GET['edit_kuis_id'])) {
                    $stmtEditKuis = $pdo->prepare("SELECT * FROM kuis WHERE id = ?");
                    $stmtEditKuis->execute([$_GET['edit_kuis_id']]);
                    $editKuisData = $stmtEditKuis->fetch(PDO::FETCH_ASSOC);
                }

                $materiAll = $pdo->query("SELECT * FROM materi")->fetchAll(PDO::FETCH_ASSOC);
                $kuisAll = $pdo->query("SELECT * FROM kuis")->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <div class="max-w-[1400px] mx-auto px-4 py-6">
                <div class="bg-white rounded-[32px] shadow-xl border border-gray-100 grid grid-cols-1 lg:grid-cols-12 overflow-hidden">
                    
                    <div class="lg:col-span-3 bg-gray-50/80 p-6 border-r border-gray-100 flex flex-col justify-between space-y-6">
                        <div class="space-y-6">
                            <div class="text-center space-y-2">
                                <img src="<?php echo htmlspecialchars($_SESSION['foto']); ?>" class="w-20 h-20 mx-auto rounded-full object-cover border-4 border-white shadow-md">
                                <h3 class="font-bold text-gray-800 text-base"><?php echo htmlspecialchars($_SESSION['nama']); ?></h3>
                                <p class="text-xs text-gray-400 font-medium">Administrator / Guru</p>
                            </div>

                            <div class="space-y-1">
                                <p class="text-[11px] font-bold text-gray-400 uppercase tracking-wider px-3 mb-2">Menu Utama</p>
                                <a href="index.php?page=dashboard_guru" class="flex items-center space-x-3 bg-emerald-600 text-white px-4 py-3 rounded-2xl font-semibold text-sm shadow-sm transition"><i class="fa-solid fa-gauge w-5"></i> <span>Dashboard</span></a>
                                <a href="index.php?page=tentang" class="flex items-center space-x-3 text-gray-600 hover:bg-gray-200/60 px-4 py-3 rounded-2xl font-medium text-sm transition"><i class="fa-solid fa-school w-5 text-amber-500"></i> <span>Tentang Sekolah</span></a>
                                <a href="index.php?page=semester1" class="flex items-center space-x-3 text-gray-600 hover:bg-gray-200/60 px-4 py-3 rounded-2xl font-medium text-sm transition"><i class="fa-solid fa-book-open w-5 text-emerald-500"></i> <span>Materi Sem 1</span></a>
                                <a href="index.php?page=semester2" class="flex items-center space-x-3 text-gray-600 hover:bg-gray-200/60 px-4 py-3 rounded-2xl font-medium text-sm transition"><i class="fa-solid fa-book-bookmark w-5 text-teal-500"></i> <span>Materi Sem 2</span></a>
                                <a href="index.php?page=latihan" class="flex items-center space-x-3 text-gray-600 hover:bg-gray-200/60 px-4 py-3 rounded-2xl font-medium text-sm transition"><i class="fa-solid fa-pen-clip w-5 text-amber-500"></i> <span>Latihan Soal</span></a>
                                <a href="index.php?page=game" class="flex items-center space-x-3 text-gray-600 hover:bg-gray-200/60 px-4 py-3 rounded-2xl font-medium text-sm transition"><i class="fa-solid fa-gamepad w-5 text-purple-500"></i> <span>Zona Game</span></a>
                                <a href="index.php?page=profil" class="flex items-center space-x-3 text-gray-600 hover:bg-gray-200/60 px-4 py-3 rounded-2xl font-medium text-sm transition"><i class="fa-solid fa-gear w-5 text-gray-400"></i> <span>Pengaturan Akun</span></a>
                            </div>
                        </div>

                        <div class="bg-amber-400 p-4 rounded-2xl text-gray-900 shadow-sm relative overflow-hidden">
                            <div class="relative z-10">
                                <h4 class="font-bold text-xs uppercase tracking-wider mb-1">TK Al-Fauzan App</h4>
                                <p class="text-[11px] opacity-90 mb-2">Portal Belajar Ceria Anak Usia Dini.</p>
                                <span class="inline-block bg-gray-900 text-white text-[10px] font-bold px-3 py-1 rounded-xl">Versi 2.0 Aktif</span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-6 p-6 md:p-8 space-y-8 bg-white border-r border-gray-100">
                        <div class="flex justify-between items-center">
                            <div>
                                <h2 class="text-2xl font-extrabold text-gray-800">Dashboard Guru</h2>
                                <p class="text-xs text-gray-400">Kelola kurikulum, materi, dan soal kuis interaktif.</p>
                            </div>
                            <div class="bg-gray-100 px-4 py-2 rounded-2xl text-xs font-semibold text-gray-600">
                                <i class="fa-solid fa-calendar-days mr-1 text-emerald-600"></i> <?php echo date('d M Y'); ?>
                            </div>
                        </div>

                        <div class="bg-gradient-to-r from-blue-900 to-indigo-900 text-white p-6 md:p-8 rounded-3xl shadow-md flex justify-between items-center relative overflow-hidden">
                            <div class="relative z-10 space-y-2">
                                <h3 class="text-2xl font-extrabold">Halo, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</h3>
                                <p class="text-xs opacity-80 max-w-sm">Selamat datang kembali di panel kontrol pengajar. Pastikan materi dan kuis anak-anak sudah diperbarui.</p>
                            </div>
                            <div class="hidden sm:block text-5xl opacity-80">
                                <i class="fa-solid fa-graduation-cap text-amber-400"></i>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="text-lg font-bold flex items-center gap-2 text-gray-800">
                                <i class="fa-solid fa-book text-emerald-500"></i> Kelola Materi Pembelajaran
                            </h3>
                            
                            <form method="POST" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-center bg-gray-50 p-4 rounded-3xl border border-gray-100">
                                <input type="hidden" name="action" value="<?php echo $editMateriData ? 'edit_materi' : 'tambah_materi'; ?>">
                                <?php if($editMateriData): ?>
                                    <input type="hidden" name="id" value="<?php echo $editMateriData['id']; ?>">
                                <?php endif; ?>

                                <select name="semester" class="p-3 bg-white border border-gray-200 rounded-2xl text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                    <option value="1" <?php echo ($editMateriData && $editMateriData['semester']==1)?'selected':''; ?>>Semester 1</option>
                                    <option value="2" <?php echo ($editMateriData && $editMateriData['semester']==2)?'selected':''; ?>>Semester 2</option>
                                </select>
                                <input type="text" name="judul" value="<?php echo $editMateriData ? htmlspecialchars($editMateriData['judul']) : ''; ?>" placeholder="Judul Materi" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                <input type="text" name="kategori" value="<?php echo $editMateriData ? htmlspecialchars($editMateriData['kategori']) : ''; ?>" placeholder="Kategori" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                <input type="text" name="konten" value="<?php echo $editMateriData ? htmlspecialchars($editMateriData['konten']) : ''; ?>" placeholder="Isi Materi" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs focus:ring-2 focus:ring-emerald-500 focus:outline-none">
                                
                                <button type="submit" class="bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3 px-4 rounded-2xl text-xs transition shadow-sm">
                                    <?php echo $editMateriData ? 'Simpan' : 'Tambah'; ?>
                                </button>
                            </form>
                            <?php if($editMateriData): ?>
                                <div><a href="index.php?page=dashboard_guru" class="text-xs text-red-500 font-bold hover:underline">Batal Edit Materi</a></div>
                            <?php endif; ?>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="text-gray-400 font-semibold border-b border-gray-100">
                                            <th class="pb-3 px-2">Semester</th>
                                            <th class="pb-3 px-2">Judul</th>
                                            <th class="pb-3 px-2">Kategori</th>
                                            <th class="pb-3 px-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach($materiAll as $mat): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="py-3 px-2 font-medium text-gray-600">Sem <?php echo $mat['semester']; ?></td>
                                            <td class="py-3 px-2 font-bold text-gray-800"><?php echo htmlspecialchars($mat['judul']); ?></td>
                                            <td class="py-3 px-2 text-gray-600"><?php echo htmlspecialchars($mat['kategori']); ?></td>
                                            <td class="py-3 px-2 text-right space-x-1">
                                                <a href="index.php?page=dashboard_guru&edit_materi_id=<?php echo $mat['id']; ?>" class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded-xl text-[11px] font-semibold transition">Edit</a>
                                                <form method="POST" class="inline-block" onsubmit="return confirm('Hapus materi ini?')">
                                                    <input type="hidden" name="action" value="hapus_materi">
                                                    <input type="hidden" name="id" value="<?php echo $mat['id']; ?>">
                                                    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-xl text-[11px] font-semibold transition">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="space-y-4 pt-4 border-t border-gray-100">
                            <h3 class="text-lg font-bold flex items-center gap-2 text-gray-800">
                                <i class="fa-solid fa-pen-clip text-amber-500"></i> Kelola Soal Kuis
                            </h3>
                            
                            <form method="POST" class="space-y-3 bg-gray-50 p-4 rounded-3xl border border-gray-100">
                                <input type="hidden" name="action" value="<?php echo $editKuisData ? 'edit_kuis' : 'tambah_kuis'; ?>">
                                <?php if($editKuisData): ?>
                                    <input type="hidden" name="id" value="<?php echo $editKuisData['id']; ?>">
                                <?php endif; ?>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                    <select name="semester" class="p-3 bg-white border border-gray-200 rounded-2xl text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                        <option value="1" <?php echo ($editKuisData && $editKuisData['semester']==1)?'selected':''; ?>>Semester 1</option>
                                        <option value="2" <?php echo ($editKuisData && $editKuisData['semester']==2)?'selected':''; ?>>Semester 2</option>
                                    </select>
                                    <input type="text" name="pertanyaan" value="<?php echo $editKuisData ? htmlspecialchars($editKuisData['pertanyaan']) : ''; ?>" placeholder="Pertanyaan Soal" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none">
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                                    <input type="text" name="opsi_a" value="<?php echo $editKuisData ? htmlspecialchars($editKuisData['opsi_a']) : ''; ?>" placeholder="Opsi A" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs">
                                    <input type="text" name="opsi_b" value="<?php echo $editKuisData ? htmlspecialchars($editKuisData['opsi_b']) : ''; ?>" placeholder="Opsi B" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs">
                                    <input type="text" name="opsi_c" value="<?php echo $editKuisData ? htmlspecialchars($editKuisData['opsi_c']) : ''; ?>" placeholder="Opsi C" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs">
                                    <input type="text" name="jawaban" value="<?php echo $editKuisData ? htmlspecialchars($editKuisData['jawaban']) : ''; ?>" placeholder="Kunci (A/B/C)" required class="p-3 bg-white border border-gray-200 rounded-2xl text-xs uppercase">
                                </div>
                                <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-3 rounded-2xl text-xs transition shadow-sm">
                                    <?php echo $editKuisData ? 'Simpan Perubahan Soal' : 'Tambah Soal Kuis'; ?>
                                </button>
                            </form>
                            <?php if($editKuisData): ?>
                                <div><a href="index.php?page=dashboard_guru" class="text-xs text-red-500 font-bold hover:underline">Batal Edit Soal</a></div>
                            <?php endif; ?>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead>
                                        <tr class="text-gray-400 font-semibold border-b border-gray-100">
                                            <th class="pb-3 px-2">Pertanyaan</th>
                                            <th class="pb-3 px-2">Opsi Pilihan</th>
                                            <th class="pb-3 px-2">Kunci</th>
                                            <th class="pb-3 px-2 text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <?php foreach($kuisAll as $k): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="py-3 px-2 font-bold text-gray-800"><?php echo htmlspecialchars($k['pertanyaan']); ?></td>
                                            <td class="py-3 px-2 text-gray-600">A. <?php echo $k['opsi_a']; ?>, B. <?php echo $k['opsi_b']; ?>, C. <?php echo $k['opsi_c']; ?></td>
                                            <td class="py-3 px-2 font-bold text-emerald-600"><?php echo $k['jawaban']; ?></td>
                                            <td class="py-3 px-2 text-right space-x-1">
                                                <a href="index.php?page=dashboard_guru&edit_kuis_id=<?php echo $k['id']; ?>" class="inline-block bg-blue-500 hover:bg-blue-600 text-white px-3 py-1 rounded-xl text-[11px] font-semibold transition">Edit</a>
                                                <form method="POST" class="inline-block" onsubmit="return confirm('Hapus soal ini?')">
                                                    <input type="hidden" name="action" value="hapus_kuis">
                                                    <input type="hidden" name="id" value="<?php echo $k['id']; ?>">
                                                    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded-xl text-[11px] font-semibold transition">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-3 bg-gray-50/50 p-6 space-y-6">
                        <div class="bg-white p-5 rounded-3xl shadow-sm border border-gray-100 space-y-3">
                            <div class="flex justify-between items-center font-bold text-sm text-gray-800">
                                <span><?php echo date('F Y'); ?></span>
                                <div class="space-x-1 text-gray-400 text-xs">
                                    <i class="fa-solid fa-chevron-left cursor-pointer"></i>
                                    <i class="fa-solid fa-chevron-right cursor-pointer"></i>
                                </div>
                            </div>
                            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-gray-400">
                                <span>Su</span><span>Mo</span><span>Tu</span><span>We</span><span>Th</span><span>Fr</span><span>Sa</span>
                            </div>
                            <div class="grid grid-cols-7 gap-1 text-center text-xs font-medium text-gray-700">
                                <span class="py-1 text-gray-300">28</span><span class="py-1 text-gray-300">29</span><span class="py-1 text-gray-300">30</span>
                                <span class="py-1">1</span><span class="py-1">2</span><span class="py-1">3</span><span class="py-1">4</span>
                                <span class="py-1">5</span><span class="py-1">6</span><span class="py-1 bg-emerald-600 text-white rounded-full font-bold shadow-sm">7</span><span class="py-1">8</span><span class="py-1">9</span><span class="py-1">10</span><span class="py-1">11</span>
                                <span class="py-1">12</span><span class="py-1">13</span><span class="py-1">14</span><span class="py-1">15</span><span class="py-1">16</span><span class="py-1">17</span><span class="py-1">18</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h4 class="font-bold text-xs uppercase tracking-wider text-gray-400 px-1">Aktivitas Mendatang</h4>
                            
                            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 space-y-1">
                                <div class="flex items-center space-x-2 text-xs font-bold text-gray-800">
                                    <i class="fa-solid fa-book-open text-emerald-500"></i>
                                    <span>Materi Abjad A-Z</span>
                                </div>
                                <p class="text-[11px] text-gray-400 pl-5">Aktif - Semester 1</p>
                            </div>

                            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 space-y-1">
                                <div class="flex items-center space-x-2 text-xs font-bold text-gray-800">
                                    <i class="fa-solid fa-pen-clip text-amber-500"></i>
                                    <span>Kuis Evaluasi Harian</span>
                                </div>
                                <p class="text-[11px] text-gray-400 pl-5">Tersedia untuk Siswa</p>
                            </div>

                            <div class="bg-white p-4 rounded-2xl shadow-sm border border-gray-100 space-y-1">
                                <div class="flex items-center space-x-2 text-xs font-bold text-gray-800">
                                    <i class="fa-solid fa-gamepad text-purple-500"></i>
                                    <span>Zona Game Edukasi</span>
                                </div>
                                <p class="text-[11px] text-gray-400 pl-5">Aktif & Siap Dimainkan</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        <?php
                break;
            case 'profil':
                if(!isset($_SESSION['user_id'])) { header("Location: index.php?page=login"); exit; }
        ?>
            <div class="max-w-md mx-auto px-4 py-12">
                <div class="bg-white p-8 rounded-3xl shadow-md border space-y-6">
                    <h1 class="text-2xl font-bold text-center">Pengaturan Akun & Avatar</h1>
                    <div class="flex flex-col items-center justify-center space-y-3">
                        <img src="<?php echo htmlspecialchars($_SESSION['foto']); ?>" class="w-24 h-24 rounded-full object-cover border-4 border-emerald-500 shadow">
                        <p class="text-xs text-gray-400">Foto profil saat ini</p>
                    </div>

                    <form method="POST" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="action" value="update_profile">
                        <input type="hidden" name="foto" value="<?php echo htmlspecialchars($_SESSION['foto']); ?>">
                        
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Lengkap</label>
                            <input type="text" name="nama" value="<?php echo htmlspecialchars($_SESSION['nama']); ?>" required class="w-full p-3 border rounded-2xl text-sm">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Unggah Foto Profil Baru dari Perangkat / Galeri</label>
                            <input type="file" name="file_foto" accept="image/*" class="w-full p-2 border rounded-2xl text-xs bg-gray-50 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
                        </div>

                        <div class="flex items-center space-x-2 pt-1">
                            <input type="checkbox" name="hapus_foto" value="1" id="hapusFotoCheckbox" class="w-4 h-4 text-red-600 border-gray-300 rounded focus:ring-red-500">
                            <label for="hapusFotoCheckbox" class="text-xs font-semibold text-red-500 cursor-pointer">Hapus foto profil dan gunakan avatar default</label>
                        </div>

                        <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3.5 rounded-2xl shadow transition">Simpan Perubahan</button>
                    </form>
                </div>
            </div>
        <?php
                break;
            case 'login':
        ?>
            <div class="max-w-md mx-auto px-4 py-16">
                <div class="bg-white p-8 rounded-3xl shadow-md border">
                    <h1 class="text-2xl font-bold text-center mb-2">Login Akun</h1>
                    <p class="text-center text-xs text-gray-500 mb-6">Masukkan email dan password Anda</p>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="login">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
                            <input type="email" name="email" required class="w-full p-3 border rounded-2xl text-sm" placeholder="email@sekolah.com">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Password</label>
                            <input type="password" name="password" required class="w-full p-3 border rounded-2xl text-sm" placeholder="••••••••">
                        </div>
                        <button type="submit" class="w-full bg-emerald-500 hover:bg-emerald-600 text-white font-bold py-3.5 rounded-2xl shadow transition">Login</button>
                    </form>
                    <p class="text-center text-xs text-gray-500 mt-4">Belum punya akun siswa? <a href="index.php?page=register" class="text-emerald-600 font-bold hover:underline">Registrasi</a></p>
                </div>
            </div>
        <?php
                break;
            case 'register':
        ?>
            <div class="max-w-md mx-auto px-4 py-16">
                <div class="bg-white p-8 rounded-3xl shadow-md border">
                    <h1 class="text-2xl font-bold text-center mb-2">Registrasi Siswa Baru</h1>
                    <p class="text-center text-xs text-gray-500 mb-6">Daftar akun siswa untuk mengakses portal belajar</p>
                    <form method="POST" class="space-y-4">
                        <input type="hidden" name="action" value="register">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Nama Lengkap Siswa</label>
                            <input type="text" name="nama" required class="w-full p-3 border rounded-2xl text-sm" placeholder="Nama Lengkap">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Email</label>
                            <input type="email" name="email" required class="w-full p-3 border rounded-2xl text-sm" placeholder="email@domain.com">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 mb-1">Password</label>
                            <input type="password" name="password" required class="w-full p-3 border rounded-2xl text-sm" placeholder="••••••••">
                        </div>
                        <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-bold py-3.5 rounded-2xl shadow transition">Daftar Akun Siswa</button>
                    </form>
                    <p class="text-center text-xs text-gray-500 mt-4">Sudah punya akun? <span class="text-amber-600 font-bold hover:underline"><a href="index.php?page=login">Login di sini</a></span></p>
                </div>
            </div>
        <?php
                break;
        }
        ?>
    </main>

    <!-- FOOTER -->
    <footer class="bg-white border-t mt-12 py-6 text-center text-xs text-gray-500">
        <p>&copy; 2026 Media Pembelajaran TK AL-FAUZAN. Desa Aik Dewa, Pringgasela, Lombok Timur, NTB. All Rights Reserved.</p>
    </footer>

    <!-- Link File JavaScript Eksternal -->
    <script src="script.js"></script>
</body>
</html>

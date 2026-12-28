<?php
session_start();
require_once 'config.php';

$error = '';
$char_data = null;
$page = $_GET['page'] ?? 'home';

$db = getDB();
if ($db === null && !empty($GLOBALS['db_error'])) {
    // DB gagal — tampilkan error di halaman, jangan hang
}

function getClientIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) return $_SERVER['HTTP_CF_CONNECTING_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function formatMoney($n) {
    return 'Rp ' . number_format((int)$n, 0, ',', '.');
}

function getFractionName($id) {
    $map = [
        0 => 'Penduduk', 1 => 'LSPD', 2 => 'FBI', 3 => 'Angkatan Darat', 4 => 'Pemerintah',
        5 => 'EMS LS', 6 => 'SanNews', 7 => 'Biker', 8 => 'Ballas', 9 => 'Vagos',
        10 => 'Russian Mafia', 11 => 'Grove Street', 12 => 'Aztecas', 13 => 'Rifa',
        14 => 'Angkatan Laut', 15 => 'Angkatan Udara', 16 => 'Yakuza', 17 => 'Columbia',
        18 => 'SFPD', 19 => 'LVPD', 20 => 'EMS SF', 21 => 'EMS LV', 22 => 'Mekanik', 23 => 'Pedagang',
    ];
    return $map[(int)$id] ?? 'Penduduk';
}

function getJobName($id) {
    $map = [
        0 => 'Pengangguran', 1 => 'Supir Kargo', 2 => 'Tukang Ayam', 3 => 'Pemeras Susu',
        4 => 'Petani', 5 => 'Supir Mixer', 7 => 'Pekerja Sawit',
    ];
    return $map[(int)$id] ?? 'Pengangguran';
}

$client_ip = getClientIP();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (isset($_SESSION['char_nama']) && $page !== 'home') {
    $char_data = $_SESSION['char_data'] ?? null;
    if ($char_data) $page = 'dashboard';
}

// ===== LOGIN =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    if (!$db) {
        $error = $GLOBALS['db_error'] ?: 'Database tidak tersedia.';
        $page = 'login';
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($nama) || empty($password)) {
            $error = 'Nama karakter dan password wajib diisi.';
            $page = 'login';
        } else {
            $stmt = $db->prepare("SELECT pName, pPassword, pMail, pLevel, pCash, pBank, pMember, pJob, pSkin FROM accounts WHERE pName = ? LIMIT 1");
            if (!$stmt) {
                $error = 'Query error: ' . $db->error;
                $page = 'login';
            } else {
                $stmt->bind_param("s", $nama);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result && $result->num_rows > 0) {
                    $row = $result->fetch_assoc();
                    if (strcasecmp($password, $row['pPassword']) === 0) {
                        $skin = (int)($row['pSkin'] ?? 0);
                        if ($skin < 0 || $skin > 311) $skin = 0;
                        $bank = $row['pBank'] ?? '0';
                        if (!is_numeric($bank)) $bank = '0';

                        $char_data = [
                            'nama'  => $row['pName'],
                            'mail'  => !empty($row['pMail']) ? $row['pMail'] : '-',
                            'level' => (int)($row['pLevel'] ?? 1),
                            'cash'  => (int)($row['pCash'] ?? 0),
                            'bank'  => $bank,
                            'frac'  => getFractionName($row['pMember'] ?? 0),
                            'job'   => getJobName($row['pJob'] ?? 0),
                            'skin'  => $skin,
                            'time'  => date('d/m/Y H:i'),
                            'new'   => false,
                        ];
                        $_SESSION['char_nama'] = $row['pName'];
                        $_SESSION['char_data'] = $char_data;
                        $page = 'dashboard';
                    } else {
                        $error = 'Nama atau password salah.';
                        $page = 'login';
                    }
                } else {
                    $error = 'Akun tidak ditemukan. Pastikan sudah register di dalam game.';
                    $page = 'login';
                }
                $stmt->close();
            }
        }
    }
}

// ===== REGISTER =====
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    if (!$db) {
        $error = $GLOBALS['db_error'] ?: 'Database tidak tersedia.';
        $page = 'home';
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (!preg_match('/^[A-Za-z]{3,}_[A-Za-z]{3,}$/', $nama)) {
            $error = 'Format nama salah. Gunakan format: Nama_Nama (contoh: Andi_Pratama)';
            $page = 'home';
        } elseif (strlen($nama) > 24) {
            $error = 'Nama terlalu panjang (maksimal 24 karakter).';
            $page = 'home';
        } else {
            $stmt = $db->prepare("SELECT id FROM whitelist WHERE nama = ? LIMIT 1");
            $stmt->bind_param("s", $nama);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = 'Nama karakter tersebut sudah terdaftar di whitelist.';
                $page = 'home';
            } else {
                $stmt_ip = $db->prepare("SELECT id, nama FROM whitelist WHERE ip = ? LIMIT 1");
                $stmt_ip->bind_param("s", $client_ip);
                $stmt_ip->execute();
                $result_ip = $stmt_ip->get_result();

                if ($result_ip->num_rows > 0) {
                    $row = $result_ip->fetch_assoc();
                    $error = 'IP kamu sudah pernah mendaftarkan karakter (' . htmlspecialchars($row['nama']) . ').';
                    $page = 'home';
                } else {
                    $login_code = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                    $phone_num = 0;
                    if (!empty($phone) && preg_match('/^[0-9]{10,15}$/', $phone)) {
                        $phone_num = (int)$phone;
                    }

                    $stmt2 = $db->prepare("INSERT INTO whitelist (nama, login_code, phone_number, ip) VALUES (?, ?, ?, ?)");
                    $stmt2->bind_param("ssis", $nama, $login_code, $phone_num, $client_ip);

                    if ($stmt2->execute()) {
                        $char_data = [
                            'nama'  => $nama, 'mail' => '-', 'level' => 1,
                            'cash'  => 0, 'bank' => '0', 'frac' => 'Penduduk',
                            'job'   => 'Pengangguran', 'skin' => 0,
                            'time'  => date('d/m/Y H:i'), 'new' => true,
                        ];
                        $page = 'dashboard';
                    } else {
                        $error = 'Gagal menyimpan data.';
                        $page = 'home';
                    }
                    $stmt2->close();
                }
                $stmt_ip->close();
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Last Hope Roleplay</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="wrapper">
        <header>
            <img src="logo.jpg" alt="Last Hope Roleplay" class="logo">
            <h1>LAST HOPE <span>ROLEPLAY</span></h1>
            <p class="subtitle">Pendaftaran Karakter Whitelist</p>
        </header>

        <main>
            <?php if (!empty($GLOBALS['db_error'])): ?>
                <div class="card" style="margin-bottom:16px;border-color:#5c2a2a;">
                    <div class="alert" style="margin:0;">
                        <strong>Database error:</strong><br>
                        <?php echo htmlspecialchars($GLOBALS['db_error']); ?><br><br>
                        Cek <code>config.php</code> — host, user, password, nama DB.<br>
                        Kalau pakai Wasmer, remote MySQL sering diblokir. Pakai hosting PHP+MySQL biasa.
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($page === 'dashboard' && $char_data): ?>
                <div class="card dashboard">
                    <div class="dash-header">
                        <?php if (!empty($char_data['new'])): ?>
                            <div class="dash-badge">✓ Whitelist Berhasil</div>
                            <h2>Karakter Terdaftar</h2>
                            <p>Masuk ke server untuk menyelesaikan registrasi akun</p>
                        <?php else: ?>
                            <div class="dash-badge">✓ Karakter Aktif</div>
                            <h2>Dashboard Karakter</h2>
                            <p>Data akun kamu di Last Hope Roleplay</p>
                        <?php endif; ?>
                    </div>

                    <div class="char-profile">
                        <div class="skin-wrap">
                            <img src="https://assets.open.mp/assets/images/skins/<?php echo (int)$char_data['skin']; ?>.png"
                                 alt="Skin" onerror="this.src='https://assets.open.mp/assets/images/skins/0.png'">
                        </div>
                        <div class="char-info">
                            <div class="cname"><?php echo htmlspecialchars($char_data['nama']); ?></div>
                            <div class="clevel">Level <?php echo (int)$char_data['level']; ?></div>
                            <div class="cstatus"><?php echo !empty($char_data['new']) ? 'Whitelist Aktif' : 'Akun Aktif'; ?></div>
                        </div>
                    </div>

                    <div class="stats-grid">
                        <div class="stat-box">
                            <div class="stat-label">💵 Uang Cash</div>
                            <div class="stat-value money"><?php echo formatMoney($char_data['cash']); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-label">🏦 Uang Bank</div>
                            <div class="stat-value bank"><?php echo formatMoney($char_data['bank']); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-label">🛡️ Fraksi</div>
                            <div class="stat-value frac"><?php echo htmlspecialchars($char_data['frac']); ?></div>
                        </div>
                        <div class="stat-box">
                            <div class="stat-label">💼 Pekerjaan</div>
                            <div class="stat-value job"><?php echo htmlspecialchars($char_data['job']); ?></div>
                        </div>
                    </div>

                    <?php if (!empty($char_data['new'])): ?>
                        <p class="copy-hint">Masuk server dengan nama di atas, lalu selesaikan registrasi di dalam game.</p>
                        <a href="index.php" class="btn btn-outline">Kembali</a>
                    <?php else: ?>
                        <p class="copy-hint">Terakhir login: <?php echo htmlspecialchars($char_data['time']); ?></p>
                        <a href="?logout=1" class="btn btn-outline">Keluar</a>
                    <?php endif; ?>
                </div>

            <?php elseif ($page === 'login'): ?>
                <div class="card">
                    <h2>Login Karakter</h2>
                    <p class="desc">Masuk dengan nama & password akun in-game.</p>
                    <?php if ($error): ?><div class="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="login">
                        <div class="form-group">
                            <label>Nama Karakter</label>
                            <input type="text" name="nama" placeholder="Contoh: Andi_Pratama" value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>" required maxlength="24">
                        </div>
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" placeholder="Password akun in-game" required>
                        </div>
                        <button type="submit" class="btn">Masuk</button>
                        <a href="index.php" class="btn btn-outline">Belum whitelist? Daftar</a>
                    </form>
                </div>

            <?php else: ?>
                <div class="card">
                    <h2>Buat Karakter Baru</h2>
                    <p class="desc">Daftarkan nama ke whitelist. Setelah itu masuk game untuk register akun.</p>
                    <?php if ($error): ?><div class="alert"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
                    <form method="POST">
                        <input type="hidden" name="action" value="register">
                        <div class="form-group">
                            <label>Nama Karakter</label>
                            <input type="text" name="nama" placeholder="Contoh: Andi_Pratama" value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>" required maxlength="24">
                            <small>Format wajib: Nama_Nama</small>
                        </div>
                        <div class="form-group">
                            <label>Nomor WhatsApp <span class="optional">(opsional)</span></label>
                            <input type="text" name="phone" placeholder="08xxxxxxxxxx" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" maxlength="15">
                        </div>
                        <button type="submit" class="btn">Daftarkan ke Whitelist</button>
                        <a href="?page=login" class="btn btn-outline">Sudah punya akun? Login</a>
                    </form>
                </div>
            <?php endif; ?>
        </main>

        <footer>
            <p>Last Hope Roleplay &copy; <?php echo date('Y'); ?></p>
            <p class="small">Hanya untuk pendaftaran karakter</p>
        </footer>
    </div>
</body>
</html>

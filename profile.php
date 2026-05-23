<?php
session_start();
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Ambil data user
$sql = "SELECT * FROM users WHERE id = :id";
$stmt = $conn->prepare($sql);
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Update profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    
    $updateSql = "UPDATE users SET full_name = :full_name, email = :email WHERE id = :id";
    $updateStmt = $conn->prepare($updateSql);
    if ($updateStmt->execute([':full_name' => $full_name, ':email' => $email, ':id' => $user_id])) {
        $_SESSION['full_name'] = $full_name;
        $message = "✅ Profil berhasil diupdate!";
        $stmt->execute([':id' => $user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = "❌ Gagal mengupdate profil";
    }
}

// Upload foto profil
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['upload_photo'])) {
    // Debug: cek apakah file terupload
    if (!isset($_FILES['profile_photo']) || $_FILES['profile_photo']['error'] == 4) {
        $error = "❌ Silakan pilih file foto terlebih dahulu";
    } 
    elseif ($_FILES['profile_photo']['error'] != 0) {
        $uploadErrors = [
            1 => "Ukuran file melebihi upload_max_filesize",
            2 => "Ukuran file melebihi MAX_FILE_SIZE",
            3 => "File hanya terupload sebagian",
            4 => "Tidak ada file yang diupload",
            6 => "Missing temporary folder",
            7 => "Gagal menulis file ke disk",
            8 => "Upload diblokir oleh ekstensi PHP"
        ];
        $error = "❌ " . ($uploadErrors[$_FILES['profile_photo']['error']] ?? "Error upload tidak diketahui");
    }
    else {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['profile_photo']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $file_size = $_FILES['profile_photo']['size'];
        
        // Cek ukuran file (max 2MB)
        if ($file_size > 2 * 1024 * 1024) {
            $error = "❌ Ukuran file terlalu besar! Maksimal 2MB";
        }
        elseif (!in_array($ext, $allowed)) {
            $error = "❌ Format file tidak didukung. Gunakan JPG, PNG, GIF, atau WEBP";
        }
        else {
            // Buat folder uploads jika belum ada
            $upload_dir = __DIR__ . '/uploads/';
            if (!file_exists($upload_dir)) {
                if (!mkdir($upload_dir, 0777, true)) {
                    $error = "❌ Gagal membuat folder uploads";
                }
            }
            
            // Cek folder bisa ditulisi
            if (!is_writable($upload_dir)) {
                $error = "❌ Folder uploads tidak bisa ditulisi. Silakan set permission 755 atau 777";
            }
            else {
                // Buat nama file unik
                $new_filename = 'user_' . $user_id . '_' . time() . '.' . $ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_path)) {
                    // Hapus foto lama jika ada
                    if (!empty($user['profile_picture']) && file_exists($upload_dir . $user['profile_picture'])) {
                        unlink($upload_dir . $user['profile_picture']);
                    }
                    
                    // Update database
                    $updateSql = "UPDATE users SET profile_picture = :photo WHERE id = :id";
                    $updateStmt = $conn->prepare($updateSql);
                    if ($updateStmt->execute([':photo' => $new_filename, ':id' => $user_id])) {
                        $message = "✅ Foto profil berhasil diupload!";
                        $stmt->execute([':id' => $user_id]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $error = "❌ Gagal menyimpan foto ke database";
                    }
                } else {
                    $error = "❌ Gagal mengupload foto";
                }
            }
        }
    }
}

// Hapus foto profil
if (isset($_GET['delete_photo'])) {
    $upload_dir = __DIR__ . '/uploads/';
    if (!empty($user['profile_picture']) && file_exists($upload_dir . $user['profile_picture'])) {
        unlink($upload_dir . $user['profile_picture']);
    }
    $updateSql = "UPDATE users SET profile_picture = NULL WHERE id = :id";
    $updateStmt = $conn->prepare($updateSql);
    if ($updateStmt->execute([':id' => $user_id])) {
        $message = "✅ Foto profil berhasil dihapus!";
        $stmt->execute([':id' => $user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    } else {
        $error = "❌ Gagal menghapus foto";
    }
}

// Ganti password
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($old_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $updateSql = "UPDATE users SET password = :password WHERE id = :id";
                $updateStmt = $conn->prepare($updateSql);
                if ($updateStmt->execute([':password' => $new_hash, ':id' => $user_id])) {
                    $message = "✅ Password berhasil diganti!";
                } else {
                    $error = "❌ Gagal mengganti password";
                }
            } else {
                $error = "❌ Password baru minimal 6 karakter!";
            }
        } else {
            $error = "❌ Password baru tidak cocok!";
        }
    } else {
        $error = "❌ Password lama salah!";
    }
}

// Ambil statistik user
$statsSql = "SELECT COUNT(*) as total_tasks, 
             SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_tasks 
             FROM tasks WHERE user_id = :user_id";
$statsStmt = $conn->prepare($statsSql);
$statsStmt->execute([':user_id' => $user_id]);
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);

$pomoSql = "SELECT COUNT(*) as pomo_count FROM pomodoro_sessions WHERE user_id = :user_id";
$pomoStmt = $conn->prepare($pomoSql);
$pomoStmt->execute([':user_id' => $user_id]);
$pomoCount = $pomoStmt->fetchColumn();

// Ambil data streak user
$streakSql = "SELECT current_streak, longest_streak FROM user_streaks WHERE user_id = :user_id";
$streakStmt = $conn->prepare($streakSql);
$streakStmt->execute([':user_id' => $user_id]);
$streakData = $streakStmt->fetch(PDO::FETCH_ASSOC);

$currentStreak = $streakData['current_streak'] ?? 0;
$longestStreak = $streakData['longest_streak'] ?? 0;

$profilePhoto = !empty($user['profile_picture']) ? 'uploads/' . $user['profile_picture'] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - EduFlow</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #EDF67D 0%, #F896D8 50%, #CA7DF9 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 900px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 24px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .back-btn {
            background: linear-gradient(135deg, #724CF9, #564592);
            color: white;
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        h2 { color: #564592; margin-bottom: 10px; }
        .avatar-section {
            text-align: center;
            margin-bottom: 25px;
        }
        .avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #724CF9, #564592);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            margin: 0 auto 15px;
            overflow: hidden;
        }
        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .avatar .default-avatar {
            font-size: 48px;
            font-weight: bold;
        }
        .photo-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 10px;
        }
        .photo-btn {
            background: #f0f0f0;
            border: none;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #564592;
        }
        .photo-btn:hover {
            background: linear-gradient(135deg, #724CF9, #564592);
            color: white;
        }
        .photo-btn.delete-btn:hover {
            background: #ff4757;
            color: white;
        }
        .photo-input {
            display: none;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .info-label { font-weight: 600; color: #564592; }
        .info-value { color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #564592;
            font-weight: 600;
            font-size: 13px;
        }
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 14px;
        }
        .form-group input:focus {
            outline: none;
            border-color: #724CF9;
        }
        .btn {
            background: linear-gradient(135deg, #724CF9, #564592);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            width: 100%;
            font-size: 16px;
            font-weight: 600;
        }
        .message {
            background: #4cd964;
            color: white;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .error {
            background: #ff4757;
            color: white;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 20px;
            text-align: center;
        }
        .divider {
            height: 1px;
            background: #f0f0f0;
            margin: 25px 0;
        }
        .stats-mini {
            display: flex;
            gap: 15px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .stat-mini {
            flex: 1;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 16px;
            text-align: center;
        }
        .stat-mini-number {
            font-size: 24px;
            font-weight: 800;
            color: #724CF9;
        }
        .stat-mini-label {
            font-size: 12px;
            color: #564592;
            margin-top: 5px;
        }
        @media (max-width: 600px) {
            .card { padding: 20px; }
            .stats-mini { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="index.php" class="back-btn"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
        </div>
        
        <div class="card">
            <div class="avatar-section">
                <div class="avatar">
                    <?php if($profilePhoto && file_exists($profilePhoto)): ?>
                        <img src="<?php echo $profilePhoto; ?>?v=<?php echo time(); ?>" alt="Profile Photo">
                    <?php else: ?>
                        <div class="default-avatar"><?php echo strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)); ?></div>
                    <?php endif; ?>
                </div>
                
                <div class="photo-actions">
                    <label class="photo-btn" onclick="document.getElementById('photoInput').click()">
                        <i class="fas fa-camera"></i> Upload Foto
                    </label>
                    <?php if($profilePhoto && file_exists($profilePhoto)): ?>
                        <a href="?delete_photo=1" class="photo-btn delete-btn" onclick="return confirm('Yakin ingin menghapus foto profil?')">
                            <i class="fas fa-trash"></i> Hapus Foto
                        </a>
                    <?php endif; ?>
                </div>
                
                <form id="uploadForm" method="POST" enctype="multipart/form-data">
                    <input type="file" name="profile_photo" id="photoInput" class="photo-input" accept="image/jpeg,image/png,image/gif,image/webp" onchange="this.form.submit()">
                    <input type="hidden" name="upload_photo" value="1">
                </form>
            </div>
            
            <h2 style="text-align: center;">Profil Saya</h2>
            <p style="text-align: center; color: #999; margin-bottom: 25px;">Kelola informasi akun Anda</p>
            
            <?php if($message): ?>
                <div class="message"><?php echo $message; ?></div>
            <?php endif; ?>
            <?php if($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <div class="info-row">
                <span class="info-label"><i class="fas fa-user"></i> Username</span>
                <span class="info-value"><?php echo htmlspecialchars($user['username']); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fas fa-calendar-alt"></i> Bergabung Sejak</span>
                <span class="info-value"><?php echo date('d F Y', strtotime($user['created_at'])); ?></span>
            </div>
            <div class="info-row">
                <span class="info-label"><i class="fas fa-clock"></i> Terakhir Login</span>
                <span class="info-value"><?php echo $user['last_login'] ? date('d F Y H:i', strtotime($user['last_login'])) : 'Belum pernah login'; ?></span>
            </div>
            
            <!-- Statistik Mini -->
            <div class="stats-mini">
                <div class="stat-mini">
                    <div class="stat-mini-number"><?php echo $stats['total_tasks'] ?? 0; ?></div>
                    <div class="stat-mini-label">Total Tugas</div>
                </div>
                <div class="stat-mini">
                    <div class="stat-mini-number"><?php echo $stats['completed_tasks'] ?? 0; ?></div>
                    <div class="stat-mini-label">Tugas Selesai</div>
                </div>
                <div class="stat-mini">
                    <div class="stat-mini-number"><?php echo $pomoCount ?? 0; ?></div>
                    <div class="stat-mini-label">Sesi Pomodoro</div>
                </div>
                <div class="stat-mini" style="background: linear-gradient(135deg, #fff8e7, #fff); border: 1px solid #ffa50233;">
                    <div class="stat-mini-number" style="color: #ffa502;"><?php echo $currentStreak ?? 0; ?></div>
                    <div class="stat-mini-label">🔥 Streak</div>
                </div>
            </div>
            
            <div class="divider"></div>
            
            <h3 style="color: #564592; margin-bottom: 20px;"><i class="fas fa-edit"></i> Edit Profil</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn"><i class="fas fa-save"></i> Simpan Perubahan</button>
            </form>
            
            <div class="divider"></div>
            
            <h3 style="color: #564592; margin-bottom: 20px;"><i class="fas fa-key"></i> Ganti Password</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="old_password" required placeholder="Masukkan password lama">
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="new_password" required placeholder="Minimal 6 karakter">
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" required placeholder="Ketik ulang password baru">
                </div>
                <button type="submit" name="change_password" class="btn"><i class="fas fa-key"></i> Ganti Password</button>
            </form>
        </div>
    </div>

    <script>
        document.getElementById('photoInput')?.addEventListener('change', function(e) {
            if(e.target.files && e.target.files[0]) {
                var reader = new FileReader();
                reader.onload = function(ev) {
                    var avatar = document.querySelector('.avatar');
                    avatar.innerHTML = '<img src="' + ev.target.result + '" alt="Profile Photo">';
                }
                reader.readAsDataURL(e.target.files[0]);
            }
        });
    </script>
</body>
</html>
<?php
function getAdminAvatar($user_id, $pdo) {
    try {
        $stmt = $pdo->prepare("SELECT foto FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if ($user && !empty($user['foto'])) {
            // Check multiple possible paths
            $paths = [
                "../assets/images/admin/" . $user['foto'],
                "../uploads/profiles/" . $user['foto'],
                "../assets/images/" . $user['foto']
            ];
            
            foreach ($paths as $path) {
                if (file_exists($path)) {
                    return $path;
                }
            }
        }
        
        return "../assets/images/default-avatar.svg";
    } catch (Exception $e) {
        return "../assets/images/default-avatar.svg";
    }
}

function renderAdminHeader($current_page = '', $pdo = null) {
    $user_name = $_SESSION['user_name'] ?? 'Admin';
    $user_jabatan = $_SESSION['user_jabatan'] ?? 'Administrator';
    $user_initial = strtoupper(substr($user_name, 0, 1));
    
    $avatar_html = '';
    $has_photo = false;
    
    if (isset($_SESSION['user_id']) && $pdo) {
        $avatar_url = getAdminAvatar($_SESSION['user_id'], $pdo);
        if (strpos($avatar_url, 'default-avatar') === false) {
            $has_photo = true;
            $avatar_html = '<img src="' . htmlspecialchars($avatar_url) . '" alt="Admin Avatar" class="admin-avatar">';
        }
    }
    
    if (!$has_photo) {
        $avatar_html = '<div class="admin-avatar" style="background: #3498db; color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 16px;">' . $user_initial . '</div>';
    }
    
    echo '
    <div class="admin-profile" onclick="toggleDropdown()">
        ' . $avatar_html . '
        <div class="admin-info">
            <span class="admin-name">' . htmlspecialchars($user_name) . '</span>
            <span class="admin-role">' . htmlspecialchars($user_jabatan) . '</span>
        </div>
        <div class="dropdown">
            <button class="btn-dropdown">
                <i class="fas fa-chevron-down"></i>
            </button>
            <div class="dropdown-menu" id="adminDropdown">
                <a href="tambah_admin.php"><i class="fas fa-user-cog"></i> Kelola Admin</a>
                <a href="upload_foto_profil.php"><i class="fas fa-camera"></i> Upload Foto Profil</a>
                <a href="profile.php"><i class="fas fa-user-edit"></i> Edit Profil</a>
                <a href="admin_logout.php" onclick="return confirm(\"Apakah Anda yakin ingin logout?\")"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>';
}
?>
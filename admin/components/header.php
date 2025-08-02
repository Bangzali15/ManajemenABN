<?php
// Header component for admin pages
// Requires: $user_info array and $current_page variable to be set

// Include avatar helper if not already included
if (!function_exists('generateAvatar')) {
    require_once __DIR__ . '/../avatar_helper.php';
}

// Get profile picture info
$profile_picture = $user_info['profile_picture'] ?? '';
$profile_path = '../uploads/profiles/' . $profile_picture;

// Page titles mapping
$page_titles = [
    'dashboard' => 'Dashboard',
    'data_siswa' => 'Data Siswa',
    'data_guru' => 'Data Guru',
    'keuangan' => 'Keuangan',
    'transkrip' => 'Transkrip Nilai',
    'absensi_guru' => 'Absensi Guru',
    'wellness' => 'Wellness',
    'kelola_absensi_guru' => 'Kelola Absensi Guru',
    'tambah_admin' => 'Tambah Admin',
    'profile' => 'Profil',
    'change_password' => 'Ubah Password'
];

$page_title = $page_titles[$current_page] ?? 'Admin Panel';
?>

<!-- Header -->
<div class="header">
    <h1><?php echo htmlspecialchars($page_title); ?></h1>
    <div class="user-dropdown" id="userDropdown">
        <div class="user-info" onclick="toggleDropdown()">
            <div class="user-avatar-dropdown">
                <?php
                // Debug info - tampilkan sementara untuk testing
                echo "<!-- Debug Header Avatar: profile_picture = '$profile_picture', file_exists = " . (file_exists($profile_path) ? 'true' : 'false') . ", path = '$profile_path' -->";

                if (!empty($profile_picture) && file_exists($profile_path)):
                ?>
                    <img src="../uploads/profiles/<?php echo htmlspecialchars($profile_picture); ?>"
                         alt="Profile Picture" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                <?php else: ?>
                    <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                <?php endif; ?>
            </div>
            <div class="user-details">
                <div style="font-weight: 600;"><?php echo htmlspecialchars($user_info['nama'] ?? 'Admin'); ?></div>
                <span><?php echo htmlspecialchars($user_info['jabatan'] ?? 'Administrator'); ?></span>
            </div>
            <i class="fas fa-chevron-down dropdown-arrow"></i>
        </div>
        <div class="dropdown-content" id="dropdownContent">
            <div class="dropdown-header">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                    <div style="width: 50px; height: 50px; border-radius: 50%; overflow: hidden; border: 2px solid rgba(255,255,255,0.3);">
                        <?php
                        echo "<!-- Debug Dropdown Avatar: profile_picture = '$profile_picture', file_exists = " . (file_exists($profile_path) ? 'true' : 'false') . " -->";
                        if (!empty($profile_picture) && file_exists($profile_path)):
                        ?>
                            <img src="../uploads/profiles/<?php echo htmlspecialchars($profile_picture); ?>"
                                 alt="Profile Picture" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 20px;">
                                <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="user-name"><?php echo htmlspecialchars($user_info['nama'] ?? 'Admin'); ?></div>
                        <div class="user-role"><?php echo htmlspecialchars($user_info['jabatan'] ?? 'Administrator'); ?></div>
                    </div>
                </div>
            </div>
            <a href="upload_foto_profil.php" class="dropdown-item">
                <i class="fas fa-camera"></i>
                Upload Foto Profil
            </a>
            <a href="profile.php" class="dropdown-item">
                <i class="fas fa-user-cog"></i>
                Setting Profil
            </a>
            <a href="change_password.php" class="dropdown-item">
                <i class="fas fa-key"></i>
                Ubah Password
            </a>
            <div class="dropdown-divider"></div>
            <a href="../logout.php" class="dropdown-item logout">
                <i class="fas fa-sign-out-alt"></i>
                Logout
            </a>
        </div>
    </div>
</div>

<style>
/* Header Styles */
.header {
    background: white;
    padding: 15px 30px;
    border-bottom: 1px solid #e9ecef;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    color: #2c3e50;
    font-size: 24px;
    font-weight: 600;
    margin: 0;
}

.user-dropdown {
    position: relative;
}

.user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    padding: 8px 12px;
    border-radius: 8px;
    transition: background-color 0.3s;
}

.user-info:hover {
    background-color: #f8f9fa;
}

.user-avatar-dropdown {
    width: 40px;
    height: 40px;
    background: #3498db;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 600;
    position: relative;
    overflow: hidden;
}

.user-avatar-dropdown::after {
    content: '';
    position: absolute;
    bottom: 2px;
    right: 2px;
    width: 8px;
    height: 8px;
    background: #28a745;
    border-radius: 50%;
    border: 2px solid white;
}

.user-details {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
}

.user-details div {
    font-size: 14px;
    color: #2c3e50;
    line-height: 1.2;
}

.user-details span {
    font-size: 12px;
    color: #6c757d;
}

.dropdown-arrow {
    font-size: 12px;
    color: #6c757d;
    transition: transform 0.3s;
}

.user-dropdown.active .dropdown-arrow {
    transform: rotate(180deg);
}

.dropdown-content {
    position: absolute;
    top: 100%;
    right: 0;
    background: white;
    border: 1px solid #e9ecef;
    border-radius: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    min-width: 250px;
    z-index: 1000;
    opacity: 0;
    visibility: hidden;
    transform: translateY(-10px);
    transition: all 0.3s ease;
}

.user-dropdown.active .dropdown-content {
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
}

.dropdown-header {
    padding: 15px;
    background: linear-gradient(135deg, #2c3e50, #34495e);
    color: white;
    border-bottom: 1px solid #e9ecef;
    border-radius: 8px 8px 0 0;
}

.dropdown-header .user-name {
    font-weight: 600;
    font-size: 14px;
    margin-bottom: 2px;
}

.dropdown-header .user-role {
    font-size: 12px;
    opacity: 0.8;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 15px;
    color: #2c3e50;
    text-decoration: none;
    transition: background-color 0.3s;
    font-size: 14px;
}

.dropdown-item:hover {
    background-color: #f8f9fa;
    color: #2c3e50;
}

.dropdown-item.logout {
    color: #dc3545;
    border-top: 1px solid #e9ecef;
}

.dropdown-item.logout:hover {
    background-color: #f8d7da;
    color: #dc3545;
}

.dropdown-divider {
    height: 1px;
    background: #e9ecef;
    margin: 5px 0;
}
</style>

<script>
function toggleDropdown() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('active');
}

// Close dropdown when clicking outside
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('userDropdown');
    if (!dropdown.contains(event.target)) {
        dropdown.classList.remove('active');
    }
});
</script>

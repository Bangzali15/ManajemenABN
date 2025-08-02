<?php
/**
 * Helper function untuk menampilkan avatar user
 */

function displayAvatar($user_info, $size = 40, $class = 'user-avatar') {
    $nama = $user_info['nama'] ?? 'A';
    $profile_picture = $user_info['profile_picture'] ?? '';
    $initial = strtoupper(substr($nama, 0, 1));

    $style = "width: {$size}px; height: {$size}px; border-radius: 50%; display: flex; align-items: center; justify-content: center; overflow: hidden;";

    // Debug: Check if profile picture exists
    $profile_path = '../uploads/profiles/' . $profile_picture;

    if (!empty($profile_picture) && file_exists($profile_path)) {
        return "<div class='{$class}' style='{$style}'>
                    <img src='../uploads/profiles/" . htmlspecialchars($profile_picture) . "'
                         alt='Profile Picture' style='width: 100%; height: 100%; object-fit: cover;'>
                </div>";
    } else {
        return "<div class='{$class}' style='{$style} background: #3498db; color: white; font-weight: 600; font-size: " . ($size * 0.4) . "px;'>
                    {$initial}
                </div>";
    }
}

function displayDropdownAvatar($user_info, $size = 50) {
    $nama = $user_info['nama'] ?? 'A';
    $profile_picture = $user_info['profile_picture'] ?? '';
    $initial = strtoupper(substr($nama, 0, 1));
    
    $style = "width: {$size}px; height: {$size}px; border-radius: 50%; overflow: hidden; border: 2px solid rgba(255,255,255,0.3);";
    
    if (!empty($profile_picture) && file_exists('../uploads/profiles/' . $profile_picture)) {
        return "<div style='{$style}'>
                    <img src='../uploads/profiles/" . htmlspecialchars($profile_picture) . "' 
                         alt='Profile Picture' style='width: 100%; height: 100%; object-fit: cover;'>
                </div>";
    } else {
        return "<div style='{$style}'>
                    <div style='width: 100%; height: 100%; background: rgba(255,255,255,0.2); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: " . ($size * 0.4) . "px;'>
                        {$initial}
                    </div>
                </div>";
    }
}

function displayUserDropdown($user_info) {
    $nama = htmlspecialchars($user_info['nama'] ?? 'Admin');
    $jabatan = htmlspecialchars($user_info['jabatan'] ?? 'Administrator');
    $profile_picture = $user_info['profile_picture'] ?? '';
    $initial = strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
    
    $avatar_html = '';
    if (!empty($profile_picture) && file_exists('../uploads/profiles/' . $profile_picture)) {
        $avatar_html = "<img src='../uploads/profiles/" . htmlspecialchars($profile_picture) . "' 
                             alt='Profile Picture' style='width: 100%; height: 100%; border-radius: 50%; object-fit: cover;'>";
    } else {
        $avatar_html = $initial;
    }
    
    return "
    <div class='user-dropdown' id='userDropdown'>
        <div class='user-info' onclick='toggleDropdown()'>
            <div class='user-avatar-dropdown'>
                {$avatar_html}
            </div>
            <div class='user-details'>
                <div style='font-weight: 600;'>{$nama}</div>
                <span>{$jabatan}</span>
            </div>
            <i class='fas fa-chevron-down dropdown-arrow'></i>
        </div>
        <div class='dropdown-content' id='dropdownContent'>
            <div class='dropdown-header'>
                <div style='display: flex; align-items: center; gap: 12px; margin-bottom: 8px;'>
                    " . displayDropdownAvatar($user_info) . "
                    <div>
                        <div class='user-name'>{$nama}</div>
                        <div class='user-role'>{$jabatan}</div>
                    </div>
                </div>
            </div>
            <a href='profile.php' class='dropdown-item'>
                <i class='fas fa-user-cog'></i>
                Setting Profil
            </a>
            <a href='change_password.php' class='dropdown-item'>
                <i class='fas fa-key'></i>
                Ubah Password
            </a>
            <div class='dropdown-divider'></div>
            <button onclick='logout()' class='dropdown-item logout'>
                <i class='fas fa-sign-out-alt'></i>
                Logout
            </button>
        </div>
    </div>";
}
?>

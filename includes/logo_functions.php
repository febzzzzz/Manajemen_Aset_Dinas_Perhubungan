<?php
/**
 * Logo Functions for Dinas Perhubungan
 * File ini berisi fungsi-fungsi untuk menampilkan logo di berbagai lokasi
 */

/**
 * Get logo path - check if logo exists, use default if not
 */
function getLogoPath($filename = 'logo-dishub.png') {
    $logoPath = 'assets/images/logo/' . $filename;
    $defaultLogo = 'assets/images/logo.png'; // fallback to existing logo
    
    // Check from current directory context
    if (file_exists($logoPath)) {
        return $logoPath;
    } elseif (file_exists('../' . $logoPath)) {
        return '../' . $logoPath;
    } elseif (file_exists('../../' . $logoPath)) {
        return '../../' . $logoPath;
    } elseif (file_exists($defaultLogo)) {
        return $defaultLogo;
    } elseif (file_exists('../' . $defaultLogo)) {
        return '../' . $defaultLogo;
    } else {
        return null;
    }
}

/**
 * Display logo for navbar/header
 */
function displayNavbarLogo($showText = true, $logoFilename = 'logo-dishub.png') {
    $logoPath = getLogoPath($logoFilename);
    
    if ($logoPath) {
        echo '<div class="navbar-logo">';
        echo '<img src="' . $logoPath . '" alt="Logo Dinas Perhubungan" class="logo-dishub">';
        if ($showText) {
            echo '<div>';
            echo '<strong style="font-size: 1rem;">DISHUB</strong><br>';
            echo '<small style="font-size: 0.75rem; opacity: 0.8;">Dinas Perhubungan</small>';
            echo '</div>';
        }
        echo '</div>';
    } else {
        if ($showText) {
            echo '<div class="navbar-logo">';
            echo '<div>';
            echo '<strong style="font-size: 1.1rem;">DISHUB</strong><br>';
            echo '<small style="font-size: 0.8rem; opacity: 0.8;">Dinas Perhubungan</small>';
            echo '</div>';
            echo '</div>';
        }
    }
}

/**
 * Display large logo for login/welcome pages
 */
function displayLoginLogo($showText = true, $logoFilename = 'logo-dishub.png') {
    $logoPath = getLogoPath($logoFilename);
    
    echo '<div class="login-logo">';
    if ($logoPath) {
        echo '<img src="' . $logoPath . '" alt="Logo Dinas Perhubungan" class="logo-dishub-large">';
    }
    if ($showText) {
        echo '<h3 class="mt-3 mb-1">DINAS PERHUBUNGAN</h3>';
        echo '<p class="text-muted">Sistem Manajemen Aset Kendaraan</p>';
    }
    echo '</div>';
}

/**
 * Display small logo for cards/components
 */
function displaySmallLogo($logoFilename = 'logo-dishub.png', $additionalClasses = '') {
    $logoPath = getLogoPath($logoFilename);
    
    if ($logoPath) {
        echo '<img src="' . $logoPath . '" alt="Logo Dinas Perhubungan" class="logo-dishub-small ' . $additionalClasses . '">';
    }
}

/**
 * Display header logo with text for page headers
 */
function displayPageHeaderLogo($title = 'Sistem Manajemen Aset', $subtitle = 'Dinas Perhubungan', $logoFilename = 'logo-dishub.png') {
    $logoPath = getLogoPath($logoFilename);
    
    echo '<div class="logo-container-center mb-4">';
    if ($logoPath) {
        echo '<img src="' . $logoPath . '" alt="Logo Dinas Perhubungan" class="logo-dishub-large">';
    }
    echo '<div class="text-center">';
    echo '<h4 class="mb-1">' . htmlspecialchars($title) . '</h4>';
    echo '<p class="text-muted mb-0">' . htmlspecialchars($subtitle) . '</p>';
    echo '</div>';
    echo '</div>';
}

/**
 * Get logo HTML for flexible placement
 */
function getLogoHTML($size = 'normal', $logoFilename = 'logo-dishub.png', $alt = 'Logo Dinas Perhubungan', $additionalClasses = '') {
    $logoPath = getLogoPath($logoFilename);
    
    if (!$logoPath) {
        return '';
    }
    
    $sizeClass = '';
    switch ($size) {
        case 'small':
            $sizeClass = 'logo-dishub-small';
            break;
        case 'large':
            $sizeClass = 'logo-dishub-large';
            break;
        default:
            $sizeClass = 'logo-dishub';
            break;
    }
    
    return '<img src="' . $logoPath . '" alt="' . htmlspecialchars($alt) . '" class="' . $sizeClass . ' ' . $additionalClasses . '">';
}

/**
 * Include logo CSS
 */
function includeLogoCss() {
    $cssPath = 'assets/css/logo.css';
    
    // Check from current directory context
    if (file_exists($cssPath)) {
        echo '<link rel="stylesheet" href="' . $cssPath . '">';
    } elseif (file_exists('../' . $cssPath)) {
        echo '<link rel="stylesheet" href="../' . $cssPath . '">';
    } elseif (file_exists('../../' . $cssPath)) {
        echo '<link rel="stylesheet" href="../../' . $cssPath . '">';
    }
}

/**
 * Display complete sidebar header for user pages (DISHUB + Kalimantan Tengah subtitle)
 * @param string $cssClass Additional CSS classes for the container
 */
function displayUserSidebarHeader($cssClass = '') {
    $logoPath = getLogoPath();
    
    echo '<div class="sidebar-header-with-logo ' . $cssClass . '">';
    
    // Logo di sebelah kiri
    if ($logoPath) {
        echo '<div class="logo-container">';
        echo '<img src="' . $logoPath . '" alt="Logo Dishub" class="logo-dishub">';
        echo '</div>';
    }
    
    // Teks di sebelah kanan logo
    echo '<div class="brand-text">';
    echo '<h5 class="text-white mb-0">DISHUB</h5>';
    echo '<small class="text-white-50">DINAS PERHUBUNGAN<br>KALIMANTAN TENGAH</small>';
    echo '</div>';
    
    echo '</div>';
}
?>
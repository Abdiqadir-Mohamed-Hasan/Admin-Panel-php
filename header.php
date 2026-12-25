<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$menuAliasMap = [
    'form-view.php' => 'forms.php',
    'form-submissions.php' => 'forms.php',
];
$activeMenuPage = $activeMenuPage ?? ($menuAliasMap[$currentPage] ?? $currentPage);

$menuItems = [
    [
        "title" => "Dashboard",
        "icon" => "fas fa-tachometer-alt",
        "url" => "index.php"
    ],
    [
        "title" => "Admission",
        "icon" => "fas fa-users",
        "children" => [
            [
                "title" => "Application",
                "icon" => "far fa-folder",
                "children" => [
                    ["title" => "All Applications", "url" => "admissions.php"],
                    ["title" => "Quick Application", "url" => "quick-application.php"],
                    ["title" => "Send (SMS)", "url" => "send-sms.php"]
                ]
            ],
            [
                "title" => "Students",
                "icon" => "far fa-folder",
                "children" => [
                    ["title" => "Student Details", "url" => "students.php"],
                    ["title" => "Student Gallery", "url" => "student-gallery.php"],
                    ["title" => "Attendance Sheet", "url" => "attendance-sheet.php"],
                    ["title" => "Student Dropout", "url" => "student-dropout.php"],
                    ["title" => "Cancel Dropout", "url" => "cancel-dropout.php"]
                ]
            ],
            [
                "title" => "Transfer",
                "icon" => "far fa-folder",
                "children" => [
                    ["title" => "Transfer Requests", "url" => "transfer.php"]
                ]
            ]
        ]
    ],
    [
        "title" => "Form Generator",
        "icon" => "fas fa-clipboard-list",
        "children" => [
            ["title" => "All Forms", "icon" => "fas fa-list", "url" => "forms.php"],
            ["title" => "Form Builder", "icon" => "fas fa-tools", "url" => "form-builder.php"]
        ]
    ]
];

function findActiveMenuPath($items, $currentPage, $path = [])
{
    foreach ($items as $item) {
        $currentPath = array_merge($path, [$item]);
        if (isset($item['url']) && $currentPage === $item['url']) {
            return $currentPath;
        }

        if (!empty($item['children'])) {
            $activePath = findActiveMenuPath($item['children'], $currentPage, $currentPath);
            if ($activePath !== null) {
                return $activePath;
            }
        }
    }

    return null;
}

function renderSidebarMenu($items, $activePath, $level = 0)
{
    foreach ($items as $item) {
        $hasChildren = !empty($item['children']);
        $isActive = isset($activePath[$level])
            && ($item['title'] ?? '') === ($activePath[$level]['title'] ?? '')
            && ($item['url'] ?? null) === ($activePath[$level]['url'] ?? null);
        $icon = $item['icon'] ?? ($hasChildren ? 'far fa-folder' : 'far fa-file-alt');
        $liClasses = 'nav-item';
        if ($hasChildren) {
            $liClasses .= ' has-treeview' . ($isActive ? ' menu-is-opening menu-open' : '');
        }
        ?>
        <li class="<?= $liClasses ?>">
            <a href="<?= $hasChildren ? '#' : htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>"
                class="nav-link <?= $isActive ? 'active' : '' ?>"
                <?= $hasChildren ? 'aria-expanded="' . ($isActive ? 'true' : 'false') . '"' : '' ?>>
                <i class="nav-icon <?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"></i>
                <p>
                    <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                    <?php if ($hasChildren): ?><i class="right fas fa-angle-left"></i><?php endif; ?>
                </p>
            </a>
            <?php if ($hasChildren): ?>
                <ul class="nav nav-treeview" <?= $isActive ? 'style="display: block;"' : '' ?>>
                    <?php renderSidebarMenu($item['children'], $activePath, $level + 1); ?>
                </ul>
            <?php endif; ?>
        </li>
        <?php
    }
}

$active_path = findActiveMenuPath($menuItems, $activeMenuPage);
$active_page = $active_path ? $active_path[count($active_path) - 1] : null;
$page_title = $pageTitle ?? ($active_page['title'] ?? 'Dashboard');
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="icon" href="../favicon.ico" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@300;400;600;700&display=swap"
        rel="stylesheet">

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.10.5/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</head>

<body class="hold-transition sidebar-mini">
    <!-- Body started -->
    <div class="wrapper">
        <!-- Wrapper started -->

        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" role="button">
                        <i class="fas fa-bars"></i>
                    </a>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <a href="index.php" class="nav-link">Dashboard</a>
                </li>
            </ul>
        </nav>

        <div class="main-header" style="padding: 0px 10px; background-color: #f4f6f9; border-bottom: none !important;">
            <div class="content-header">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0 text-dark"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item active"><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <aside class="main-sidebar sidebar-dark-primary elevation-4">
            <a href="index.php" class="brand-link">
                <img src="./src/images/loogo.jpg" alt="Logo" class="brand-image img-circle bg-white">
                <span class="brand-text font-weight-light">
                    School Office
                </span>
            </a>
            <div class="sidebar">
                <div class="user-panel mt-3 pb-3 mb-3">
                    <div class="d-flex">
                        <div class="image">
                            <img src="./src/images/profile_picture/mee.jpeg" class="img-circle elevation-2 bg-white" alt="User Image">
                        </div>
                        <div class="info">
                            Abdirisaaq Mohamed
                        </div>
                    </div>
                </div>
                <nav class="mt-2">
                    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                        <?php renderSidebarMenu($menuItems, $active_path ?? []); ?>
                        <li class="nav-item" onclick="logout()">
                            <a href="javascript:void(0);" class="nav-link">
                                <i class="nav-icon fas fa-sign-out-alt"></i>
                                <p>Logout</p>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
        </aside>

        <div class="content-wrapper">
            <!-- Content-wrapper started -->
            <section class="content">
                <!-- Content section started -->
                <div class="container-fluid">
                    <!-- Container-fluid started -->
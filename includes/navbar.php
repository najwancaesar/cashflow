<?php
include_once __DIR__ . "/avatar_helper.php";
include_once __DIR__ . "/csrf_helper.php";

$currentModuleKey = trim((string) ($_GET['module'] ?? 'home'));
$moduleTitleMap = [
    'home' => 'Dashboard',
    'dashboard' => 'Dashboard',
    'wallet' => 'Wallet',
    'transfer_wallet' => 'Transfer Wallet',
    'saving_goal' => 'Celengan Virtual',
    'recurring' => 'Transaksi Berulang',
    'kalender_keuangan' => 'Kalender Keuangan',
    'kategori' => 'Kategori & Budget',
    'pemasukan' => 'Pemasukan',
    'pengeluaran' => 'Pengeluaran',
    'hutang' => 'Utang',
    'piutang' => 'Piutang',
    'laporan' => 'Laporan Keuangan',
    'pengguna' => 'Manajemen Pengguna',
    'audit_log' => 'Audit Log',
    'profile' => 'Profil Akun',
];
$currentModuleTitle = $moduleTitleMap[$currentModuleKey] ?? 'Dashboard';
?>
<nav class="navbar navbar-main navbar-expand-lg px-0 mx-4 shadow-none border-radius-xl" id="navbarBlur"
    navbar-scroll="true">
    <div class="container-fluid py-1 px-3 d-flex">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb bg-transparent mb-0 pb-0 pt-1 px-0 me-sm-6 me-5">
                <li class="breadcrumb-item text-sm"><a class="opacity-5 text-dark" href="javascript:;">Pages</a>
                </li>
                <li class="breadcrumb-item text-sm text-dark active" aria-current="page">CashFlow</li>
            </ol>
            <h6 class="font-weight-bolder mb-0"><?= htmlspecialchars($currentModuleTitle, ENT_QUOTES, 'UTF-8') ?></h6>
        </nav>
        <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">
            <ul class="navbar-nav ms-auto justify-content-end">
                <?php if (strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') { ?>
                    <li class="nav-item d-flex align-items-center me-2">
                        <button type="button" class="btn btn-info btn-sm mb-0 cashflow-global-quick-add"
                            data-bs-toggle="modal" data-bs-target="#globalQuickAddModal"
                            aria-label="Tambah transaksi">
                            <i class="fa fa-plus-circle" aria-hidden="true"></i>
                            <span class="d-none d-md-inline ms-1">Tambah Transaksi</span>
                        </button>
                    </li>
                <?php } ?>
                <li class="nav-item d-flex align-items-center dropdown">
                    <a href="javascript:;" class="nav-link text-body font-weight-bold px-0 dropdown-toggle"
                        id="dropdownMenuButton" data-bs-toggle="dropdown">
                        <i class="fa fa-user-circle me-sm-1"></i>
                        <span class="d-sm-inline d-none"><?= htmlspecialchars($_SESSION['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end px-2 py-3 me-sm-n4" aria-labelledby="dropdownMenuButton">
                        <li class="mb-2">
                            <a class="dropdown-item border-radius-md" href="main.php?module=profile">
                                <div class="d-flex py-1">
                                    <div class="my-auto">
                                        <img src="<?= htmlspecialchars(profile_photo_src($_SESSION['foto'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            class="avatar avatar-sm me-3 " alt="foto-profil">
                                    </div>
                                    <div class="d-flex flex-column justify-content-center">
                                        <h6 class="text-sm font-weight-normal mb-1">
                                            <span class="font-weight-bold"><?= htmlspecialchars($_SESSION['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                        </h6>
                                        <p class="text-xs text-secondary mb-0">
                                            <i class="fa fa-user-circle me-1"></i>
                                        </p>
                                    </div>
                                </div>
                            </a>
                        </li>
                        <li class="d-flex justify-content-end">
                            <form action="actions/aksi_logout.php" method="post" class="w-100 mb-0">
                                <?= csrf_input() ?>
                                <button type="submit" class="w-100 btn btn-info mb-0">
                                    <i class="fa fa-sign-out" aria-hidden="true"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
                <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                    <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav"
                        aria-controls="sidenav-main" aria-expanded="false" aria-label="Buka menu navigasi">
                        <div class="sidenav-toggler-inner">
                            <i class="sidenav-toggler-line"></i>
                            <i class="sidenav-toggler-line"></i>
                            <i class="sidenav-toggler-line"></i>
                        </div>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

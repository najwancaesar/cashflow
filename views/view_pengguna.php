<?php
require_once __DIR__ . "/../includes/session_init.php";
cashflow_start_session();

if (!isset($_SESSION['id_user'])) {
    header('Location: ./');
    exit;
}

if (strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
    header('Location: main.php?module=home');
    exit;
}

include __DIR__ . "/../includes/koneksi.php";
include_once __DIR__ . "/../includes/avatar_helper.php";
include_once __DIR__ . "/../includes/csrf_helper.php";

function format_user_datetime($value)
{
    if (empty($value) || $value === '0000-00-00 00:00:00') {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    if ($timestamp === false) {
        return '-';
    }

    return date('d M Y H:i', $timestamp);
}

function fetch_user_count($con, $table, $userId, $column = 'user')
{
    $allowedTables = ['kategori', 'pemasukan', 'pengeluaran', 'hutang', 'piutang'];
    $allowedColumns = ['user', 'user_id'];
    if (!in_array($table, $allowedTables, true) || !in_array($column, $allowedColumns, true)) {
        return 0;
    }

    $sql = "SELECT COUNT(*) FROM {$table} WHERE {$column} = ?";
    $stmt = mysqli_prepare($con, $sql);
    mysqli_stmt_bind_param($stmt, "i", $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_row($result) : [0];
    mysqli_stmt_close($stmt);

    return (int) ($row[0] ?? 0);
}

$selectedDetailUserId = isset($_GET['detail']) ? (int) $_GET['detail'] : 0;
$detailUser = null;
$detailSummary = [];

if ($selectedDetailUserId > 0) {
    $detailStmt = mysqli_prepare($con, "SELECT * FROM user WHERE id_user = ? LIMIT 1");
    mysqli_stmt_bind_param($detailStmt, "i", $selectedDetailUserId);
    mysqli_stmt_execute($detailStmt);
    $detailResult = mysqli_stmt_get_result($detailStmt);
    $detailUser = mysqli_fetch_assoc($detailResult) ?: null;
    mysqli_stmt_close($detailStmt);

    if ($detailUser) {
        $detailSummary = [
            'kategori' => 0,
            'pemasukan' => 0,
            'pengeluaran' => 0,
            'hutang' => 0,
            'piutang' => 0,
        ];

        if (strtolower((string) ($detailUser['role'] ?? 'user')) === 'user') {
            $detailSummary = [
                'kategori' => fetch_user_count($con, 'kategori', $selectedDetailUserId, 'user_id'),
                'pemasukan' => fetch_user_count($con, 'pemasukan', $selectedDetailUserId),
                'pengeluaran' => fetch_user_count($con, 'pengeluaran', $selectedDetailUserId),
                'hutang' => fetch_user_count($con, 'hutang', $selectedDetailUserId),
                'piutang' => fetch_user_count($con, 'piutang', $selectedDetailUserId),
            ];
        }
    }
}

$users = [];
$userQuery = "SELECT id_user, nama, username, email, no_telp, foto, role, is_active, create_at, last_login_at, last_profile_update_at
              FROM user
              ORDER BY role DESC, create_at DESC, id_user DESC";
$userResult = mysqli_query($con, $userQuery);
while ($row = mysqli_fetch_assoc($userResult)) {
    $users[] = $row;
}
?>

<div class="container-fluid py-4">
    <?php if ($detailUser) { ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                        <div class="bg-gradient-info shadow-info border-radius-lg pt-4 pb-3 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <h6 class="text-white text-capitalize mb-0">Detail User</h6>
                            <a href="main.php?module=pengguna" class="btn btn-sm btn-light mb-0">Tutup Detail</a>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <div class="row align-items-center">
                            <div class="col-md-2 text-center mb-3 mb-md-0">
                                <img src="<?= htmlspecialchars(profile_photo_src($detailUser['foto'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="avatar avatar-xxl shadow" alt="foto-user">
                            </div>
                            <div class="col-md-5">
                                <h5 class="mb-1"><?= htmlspecialchars($detailUser['nama']) ?></h5>
                                <p class="text-sm text-secondary mb-1">@<?= htmlspecialchars($detailUser['username']) ?></p>
                                <p class="text-sm text-secondary mb-0"><?= htmlspecialchars($detailUser['email']) ?></p>
                            </div>
                            <div class="col-md-5">
                                <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                                    <span class="badge badge-sm <?= ($detailUser['role'] ?? 'user') === 'admin' ? 'bg-gradient-dark' : 'bg-gradient-info' ?>">
                                        <?= htmlspecialchars(ucfirst($detailUser['role'] ?? 'user')) ?>
                                    </span>
                                    <span class="badge badge-sm <?= ($detailUser['is_active'] ?? '1') === '1' ? 'bg-gradient-success' : 'bg-gradient-secondary' ?>">
                                        <?= ($detailUser['is_active'] ?? '1') === '1' ? 'Aktif' : 'Nonaktif' ?>
                                    </span>
                                </div>
                                <ul class="list-group mt-3">
                                    <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Tanggal daftar:</strong> <?= htmlspecialchars(format_user_datetime($detailUser['create_at'])) ?></li>
                                    <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Last login:</strong> <?= htmlspecialchars(format_user_datetime($detailUser['last_login_at'])) ?></li>
                                    <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">Perubahan akun terakhir:</strong> <?= htmlspecialchars(format_user_datetime($detailUser['last_profile_update_at'])) ?></li>
                                    <li class="list-group-item border-0 ps-0 text-sm"><strong class="text-dark">No. Telp:</strong> <?= htmlspecialchars($detailUser['no_telp']) ?></li>
                                </ul>
                            </div>
                        </div>
                        <div class="row mt-4 g-3">
                            <div class="col-6 col-sm-4 col-md-2">
                                <div class="border rounded p-3 h-100">
                                    <p class="text-xs text-secondary mb-1">Kategori</p>
                                    <h6 class="mb-0"><?= number_format((float) ($detailSummary['kategori'] ?? 0)) ?></h6>
                                </div>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <div class="border rounded p-3 h-100">
                                    <p class="text-xs text-secondary mb-1">Pemasukan</p>
                                    <h6 class="mb-0"><?= number_format((float) ($detailSummary['pemasukan'] ?? 0)) ?></h6>
                                </div>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <div class="border rounded p-3 h-100">
                                    <p class="text-xs text-secondary mb-1">Pengeluaran</p>
                                    <h6 class="mb-0"><?= number_format((float) ($detailSummary['pengeluaran'] ?? 0)) ?></h6>
                                </div>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <div class="border rounded p-3 h-100">
                                    <p class="text-xs text-secondary mb-1">Utang</p>
                                    <h6 class="mb-0"><?= number_format((float) ($detailSummary['hutang'] ?? 0)) ?></h6>
                                </div>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <div class="border rounded p-3 h-100">
                                    <p class="text-xs text-secondary mb-1">Piutang</p>
                                    <h6 class="mb-0"><?= number_format((float) ($detailSummary['piutang'] ?? 0)) ?></h6>
                                </div>
                            </div>
                            <div class="col-6 col-sm-4 col-md-2">
                                <div class="border rounded p-3 h-100">
                                    <p class="text-xs text-secondary mb-1">Status Akun</p>
                                    <h6 class="mb-0"><?= ($detailUser['is_active'] ?? '1') === '1' ? 'Aktif' : 'Nonaktif' ?></h6>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php } ?>

    <div class="row">
        <div class="col-12">
            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-info shadow-info border-radius-lg pt-4 pb-3">
                        <h6 class="text-white text-capitalize ps-3">Manajemen User</h6>
                    </div>
                </div>
                <div class="card-body px-0 pb-2">
                    <div class="cashflow-table-page-actions">
                        <button type="button" class="btn btn-secondary mb-0" data-bs-toggle="modal"
                            data-bs-target="#modalTambah">
                            <i class="fa fa-plus-circle" aria-hidden="true"></i> Tambah Pengguna
                        </button>
                    </div>
                    <div class="table-responsive cashflow-table-scroll p-4">
                        <table class="table align-items-center mb-0 cashflow-user-table cashflow-responsive-data cashflow-table-xl" id="datatable">
                            <thead>
                                <tr>
                                    <th class="text-center text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Foto</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Nama</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Role</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Status</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Tanggal Daftar</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7">Last Login</th>
                                    <th class="text-uppercase text-secondary text-xxs font-weight-bolder opacity-7 cashflow-action-col">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $row) { ?>
                                    <?php
                                    $isSelf = (int) $row['id_user'] === (int) $_SESSION['id_user'];
                                    $isActive = ($row['is_active'] ?? '1') === '1';
                                    ?>
                                    <tr>
                                        <td class="align-middle text-center cashflow-user-photo-cell">
                                            <img src="<?= htmlspecialchars(profile_photo_src($row['foto'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="avatar avatar-sm cashflow-user-avatar" alt="foto-user">
                                        </td>
                                        <td class="cashflow-user-identity-cell">
                                            <div class="user-mobile-identity">
                                                <strong class="user-mobile-name text-xs font-weight-bold"><?= htmlspecialchars($row['nama']) ?></strong>
                                                <span class="user-mobile-username text-xs text-secondary">@<?= htmlspecialchars($row['username']) ?></span>
                                                <span class="user-mobile-email text-xs text-secondary"><?= htmlspecialchars($row['email']) ?></span>
                                            </div>
                                        </td>
                                        <td data-order="<?= htmlspecialchars((string) $row['create_at'], ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="badge badge-sm cashflow-user-badge <?= ($row['role'] ?? 'user') === 'admin' ? 'bg-gradient-dark' : 'bg-gradient-info' ?>">
                                                <?= htmlspecialchars(ucfirst($row['role'] ?? 'user')) ?>
                                            </span>
                                        </td>
                                        <td data-order="<?= htmlspecialchars((string) ($row['last_login_at'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <span class="badge badge-sm cashflow-user-badge <?= $isActive ? 'bg-gradient-success' : 'bg-gradient-secondary' ?>">
                                                <?= $isActive ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <p class="text-xs text-secondary mb-0"><?= htmlspecialchars(format_user_datetime($row['create_at'])) ?></p>
                                        </td>
                                        <td>
                                            <p class="text-xs text-secondary mb-0"><?= htmlspecialchars(format_user_datetime($row['last_login_at'])) ?></p>
                                        </td>
                                        <td class="align-middle cashflow-user-action-cell cashflow-action-col">
                                            <div class="dropdown cashflow-row-action-dropdown">
                                                <button class="btn btn-outline-secondary btn-sm mb-0 cashflow-row-action-toggle dropdown-toggle"
                                                    type="button" id="userAction<?= (int) $row['id_user'] ?>"
                                                    data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false"
                                                    title="Buka aksi pengguna" aria-label="Buka aksi pengguna <?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <i class="fa fa-ellipsis-v" aria-hidden="true"></i> Aksi
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end cashflow-row-action-menu" aria-labelledby="userAction<?= (int) $row['id_user'] ?>">
                                                    <li><a href="main.php?module=pengguna&amp;detail=<?= (int) $row['id_user'] ?>" class="dropdown-item" title="Detail" aria-label="Detail"><i class="fa fa-eye me-2" aria-hidden="true"></i>Detail</a></li>
                                                    <li>
                                                        <form action="actions/aksi_backup.php" method="post">
                                                            <?= csrf_input() ?>
                                                            <input type="hidden" name="id_user" value="<?= (int) $row['id_user'] ?>">
                                                            <button type="submit" class="dropdown-item" title="Backup Data" aria-label="Backup Data"
                                                                data-confirm="true" data-confirm-title="Backup data user?"
                                                                data-confirm-text="File SQL akan dibuat dan langsung diunduh."
                                                                data-confirm-confirm-text="Ya, Backup" data-confirm-cancel-text="Batal">
                                                                <i class="fa fa-download me-2" aria-hidden="true"></i>Backup Data
                                                            </button>
                                                        </form>
                                                    </li>
                                                    <?php if (!$isSelf) { ?>
                                                        <li>
                                                            <button type="button" class="dropdown-item btnedituser"
                                                                data-id="<?= (int) $row['id_user'] ?>"
                                                                data-nama="<?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                                data-username="<?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?>"
                                                                data-email="<?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?>"
                                                                data-no_telp="<?= htmlspecialchars($row['no_telp'], ENT_QUOTES, 'UTF-8') ?>"
                                                                data-role="<?= htmlspecialchars($row['role'], ENT_QUOTES, 'UTF-8') ?>"
                                                                data-is_active="<?= htmlspecialchars($row['is_active'], ENT_QUOTES, 'UTF-8') ?>"
                                                                title="Edit" aria-label="Edit">
                                                                <i class="fa fa-pencil me-2" aria-hidden="true"></i>Edit
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <form action="actions/aksi_user.php?act=s" method="post">
                                                                <?= csrf_input() ?>
                                                                <input type="hidden" name="id_user" value="<?= (int) $row['id_user'] ?>">
                                                                <input type="hidden" name="value" value="<?= $isActive ? '0' : '1' ?>">
                                                                <button type="submit" class="dropdown-item" data-confirm="true"
                                                                    data-confirm-title="<?= $isActive ? 'Nonaktifkan user ini?' : 'Aktifkan user ini?' ?>"
                                                                    data-confirm-text="<?= $isActive ? 'User tidak akan bisa login sampai diaktifkan kembali.' : 'User akan bisa login kembali ke sistem.' ?>"
                                                                    data-confirm-confirm-text="<?= $isActive ? 'Ya, nonaktifkan' : 'Ya, aktifkan' ?>" data-confirm-cancel-text="Batal"
                                                                    title="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>" aria-label="<?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                                    <i class="fa <?= $isActive ? 'fa-toggle-off' : 'fa-toggle-on' ?> me-2" aria-hidden="true"></i><?= $isActive ? 'Nonaktifkan' : 'Aktifkan' ?>
                                                                </button>
                                                            </form>
                                                        </li>
                                                        <li>
                                                            <button type="button" class="dropdown-item btnresetpassworduser"
                                                                data-id="<?= (int) $row['id_user'] ?>" data-nama="<?= htmlspecialchars($row['nama'], ENT_QUOTES, 'UTF-8') ?>"
                                                                title="Reset Password" aria-label="Reset Password">
                                                                <i class="fa fa-key me-2" aria-hidden="true"></i>Reset Password
                                                            </button>
                                                        </li>
                                                        <li><hr class="dropdown-divider"></li>
                                                        <li>
                                                            <form action="actions/aksi_user.php?act=h" method="post">
                                                                <?= csrf_input() ?>
                                                                <input type="hidden" name="id_user" value="<?= (int) $row['id_user'] ?>">
                                                                <button type="submit" class="dropdown-item text-danger" title="Hapus" aria-label="Hapus"
                                                                    data-confirm="true" data-confirm-title="Hapus pengguna ini?"
                                                                    data-confirm-text="Akun yang dihapus tidak bisa dipulihkan lagi."
                                                                    data-confirm-confirm-text="Ya, hapus" data-confirm-cancel-text="Batal">
                                                                    <i class="fa fa-trash me-2" aria-hidden="true"></i>Hapus
                                                                </button>
                                                            </form>
                                                        </li>
                                                    <?php } else { ?>
                                                        <li><span class="dropdown-item disabled cashflow-row-action-note"><i class="fa fa-lock me-2" aria-hidden="true"></i>Kelola akun sendiri lewat Profil</span></li>
                                                    <?php } ?>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalTambah" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <form action="actions/aksi_user.php?act=t" method="post">
                <?= csrf_input() ?>
                <div class="modal-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="w-100 bg-gradient-info shadow-info border-radius-lg pt-4 pb-3 d-flex justify-content-between">
                        <h6 class="modal-title text-white text-capitalize ps-3">Tambah User</h6>
                        <button type="button" class="btn-close me-2" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Nama</label>
                            <div class="input-group input-group-outline">
                                <input type="text" name="nama" maxlength="50" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Username</label>
                            <div class="input-group input-group-outline">
                                <input type="text" name="username" maxlength="20" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Password</label>
                            <div class="input-group input-group-outline">
                                <input type="password" name="password" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Konfirmasi Password</label>
                            <div class="input-group input-group-outline">
                                <input type="password" name="konfirmasi_password" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Email</label>
                            <div class="input-group input-group-outline">
                                <input type="email" name="email" required class="form-control">
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">No Telp</label>
                            <div class="input-group input-group-outline">
                                <input type="text" maxlength="13" name="no_telp" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Role</label>
                            <div class="input-group input-group-outline">
                                <select name="role" class="form-control" required>
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Status</label>
                            <div class="input-group input-group-outline">
                                <select name="is_active" class="form-control" required>
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="simpan" class="btn btn-info">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalEditUser" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <form action="actions/aksi_user.php?act=u" method="post">
                <?= csrf_input() ?>
                <input type="hidden" name="id_user" id="edit_user_id">
                <div class="modal-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="w-100 bg-gradient-info shadow-info border-radius-lg pt-4 pb-3 d-flex justify-content-between">
                        <h6 class="modal-title text-white text-capitalize ps-3">Edit User</h6>
                        <button type="button" class="btn-close me-2" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Nama</label>
                            <div class="input-group input-group-outline">
                                <input type="text" name="nama" id="edit_nama" maxlength="50" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Username</label>
                            <div class="input-group input-group-outline">
                                <input type="text" name="username" id="edit_username" maxlength="20" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Email</label>
                            <div class="input-group input-group-outline">
                                <input type="email" name="email" id="edit_email" required class="form-control">
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">No Telp</label>
                            <div class="input-group input-group-outline">
                                <input type="text" maxlength="13" name="no_telp" id="edit_no_telp" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Role</label>
                            <div class="input-group input-group-outline">
                                <select name="role" id="edit_role" class="form-control" required>
                                    <option value="user">User</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label">Status</label>
                            <div class="input-group input-group-outline">
                                <select name="is_active" id="edit_is_active" class="form-control" required>
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="simpan" class="btn btn-info">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalResetPasswordUser" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-md">
        <div class="modal-content">
            <form action="actions/aksi_user.php?act=r" method="post">
                <?= csrf_input() ?>
                <input type="hidden" name="id_user" id="reset_user_id">
                <div class="modal-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="w-100 bg-gradient-info shadow-info border-radius-lg pt-4 pb-3 d-flex justify-content-between">
                        <h6 class="modal-title text-white text-capitalize ps-3">Reset Password User</h6>
                        <button type="button" class="btn-close me-2" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <p class="text-sm text-secondary mb-3" id="reset_user_name">Atur password baru untuk user terpilih.</p>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Password Baru</label>
                            <div class="input-group input-group-outline">
                                <input type="password" name="password_baru" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Konfirmasi Password</label>
                            <div class="input-group input-group-outline">
                                <input type="password" name="konfirmasi_password" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="simpan" class="btn btn-info">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('#datatable').DataTable({
        language: {
            "paginate": {
                "first": "&laquo",
                "last": "&raquo",
                "next": "&gt",
                "previous": "&lt"
            },
        },
        columnDefs: [
            { targets: -1, orderable: false, searchable: false }
        ],
        order: [[4, 'desc']],
        dom: '<"cashflow-datatable-top"l<"input-group input-group-outline"f>>rt<"cashflow-datatable-bottom"ip><"clear">'
    });
    $('.cashflow-table-page-actions').appendTo('.cashflow-datatable-top');
});
</script>

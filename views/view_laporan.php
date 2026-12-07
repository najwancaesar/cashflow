<?php
include __DIR__ . "/../includes/koneksi.php";
include_once __DIR__ . "/../includes/csrf_helper.php";
include_once __DIR__ . "/../includes/wallet_type_helper.php";

$userYangSedangLogin = (int) ($_SESSION['id_user'] ?? 0);
$walletCustomTypeMap = $userYangSedangLogin > 0
    ? cashflow_get_wallet_custom_type_map($con, $userYangSedangLogin)
    : [];

if (strtolower((string) ($_SESSION['role'] ?? '')) === 'admin') {
    echo "<script>window.location.href='main.php?module=home';</script>";
    exit;
}

$kategoriOptions = [
    'pemasukan' => [],
    'pengeluaran' => [],
];
$walletOptions = [];
$reportLogoPath = 'assets/img/logocv.jpg';
$hasReportLogo = is_file(dirname(__DIR__) . '/' . $reportLogoPath);

if ($userYangSedangLogin > 0) {
    $kategoriQuery = "SELECT id_kategori, nama_kategori, tipe_kategori
                      FROM kategori
                      WHERE user_id = ?
                      ORDER BY tipe_kategori ASC, nama_kategori ASC";
    $kategoriStmt = mysqli_prepare($con, $kategoriQuery);
    mysqli_stmt_bind_param($kategoriStmt, "i", $userYangSedangLogin);
    mysqli_stmt_execute($kategoriStmt);
    $kategoriResult = mysqli_stmt_get_result($kategoriStmt);

    while ($row = mysqli_fetch_assoc($kategoriResult)) {
        $tipeKategori = $row['tipe_kategori'];
        if (isset($kategoriOptions[$tipeKategori])) {
            $kategoriOptions[$tipeKategori][] = [
                'id_kategori' => (int) $row['id_kategori'],
                'nama_kategori' => $row['nama_kategori'],
            ];
        }
    }

    mysqli_stmt_close($kategoriStmt);

    $walletQuery = "SELECT id_wallet, nama_wallet, tipe_wallet, is_default, is_active
                    FROM wallet
                    WHERE user_id = ?
                    ORDER BY is_default DESC, is_active DESC, nama_wallet ASC";
    $walletStmt = mysqli_prepare($con, $walletQuery);
    mysqli_stmt_bind_param($walletStmt, "i", $userYangSedangLogin);
    mysqli_stmt_execute($walletStmt);
    $walletResult = mysqli_stmt_get_result($walletStmt);

    while ($row = mysqli_fetch_assoc($walletResult)) {
        $walletOptions[] = [
            'id_wallet' => (int) $row['id_wallet'],
            'nama_wallet' => $row['nama_wallet'],
            'tipe_wallet' => $row['tipe_wallet'],
            'wallet_type_meta' => cashflow_wallet_type_meta_from_row($row, $walletCustomTypeMap),
            'is_default' => (int) ($row['is_default'] ?? 0),
            'is_active' => (int) ($row['is_active'] ?? 0),
        ];
    }

    mysqli_stmt_close($walletStmt);
}
?>

<div class="container-fluid py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-8 report-page-column">

            <div class="card my-4">
                <div class="card-header p-0 position-relative mt-n4 mx-3 z-index-2">
                    <div class="bg-gradient-info shadow-info border-radius-lg pt-4 pb-3">
                        <h6 class="text-white text-capitalize ps-3">Laporan Transaksi</h6>
                    </div>
                </div>
                <div class="card-body px-3 px-sm-4 pb-3">
                    <div class="report-form-brand mb-4">
                        <?php if ($hasReportLogo) { ?>
                            <img src="<?= htmlspecialchars($reportLogoPath, ENT_QUOTES, 'UTF-8') ?>" alt="CashFlow Control" class="report-form-logo">
                        <?php } ?>
                        <div>
                            <p class="report-form-title mb-1">CASHFLOW CONTROL</p>
                            <p class="report-form-subtitle mb-0">Laporan transaksi pribadi</p>
                        </div>
                    </div>
                    <form method="POST" action="reports/laprekap.php" target="_blank" id="formLaporan">
                        <?= csrf_input() ?>
                        <input type="hidden" name="output" id="output" value="print">
                        <div class="row g-2">
                            <div class="col-12 col-md-6 text-start text-md-center fw-semibold fw-md-normal">Laporan Transaksi</div>
                            <div class="col-12 col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="pemasukan" value="pemasukan" checked>
                                    <label class="form-check-label" for="pemasukan">
                                        Pemasukan
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="pengeluaran" value="pengeluaran">
                                    <label class="form-check-label" for="pengeluaran">
                                        Pengeluaran
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="hutang" value="hutang">
                                    <label class="form-check-label" for="hutang">
                                        Utang
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="piutang" value="piutang">
                                    <label class="form-check-label" for="piutang">
                                        Piutang
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="transfer_wallet" value="transfer_wallet">
                                    <label class="form-check-label" for="transfer_wallet">
                                        Transfer Wallet
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="saving_goal" value="saving_goal">
                                    <label class="form-check-label" for="saving_goal">
                                        Celengan Virtual
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="tabel"
                                        id="gabungan" value="gabungan">
                                    <label class="form-check-label" for="gabungan">
                                        Gabungan
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2 mt-4">
                            <div class="col-12 col-md-6 text-start text-md-center fw-semibold fw-md-normal">
                                Periode Tanggal
                            </div>
                            <div class="col-12 col-md-5">
                                <input type="hidden" name="tanggal" id="tanggal">
                                <div class="row g-2">
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label text-xs text-secondary mb-1" for="tanggal_awal">Tanggal awal</label>
                                        <div class="input-group input-group-outline">
                                            <input
                                                type="date"
                                                class="form-control report-date-input"
                                                name="tanggal_awal"
                                                id="tanggal_awal"
                                                autocomplete="off"
                                                aria-label="Tanggal awal laporan"
                                                required
                                            >
                                        </div>
                                    </div>
                                    <div class="col-12 col-lg-6">
                                        <label class="form-label text-xs text-secondary mb-1" for="tanggal_akhir">Tanggal akhir</label>
                                        <div class="input-group input-group-outline">
                                            <input
                                                type="date"
                                                class="form-control report-date-input"
                                                name="tanggal_akhir"
                                                id="tanggal_akhir"
                                                autocomplete="off"
                                                aria-label="Tanggal akhir laporan"
                                                required
                                            >
                                        </div>
                                    </div>
                                </div>
                                <small class="text-secondary d-block mt-2">
                                    Pilih rentang tanggal bebas, termasuk beda bulan atau beda tahun.
                                </small>
                            </div>
                        </div>
                        <div class="row g-2 mt-4">
                            <div class="col-12 col-md-6 text-start text-md-center fw-semibold fw-md-normal">
                                Kategori
                            </div>
                            <div class="col-12 col-md-5">
                                <div class="input-group input-group-outline">
                                    <select class="form-control" name="id_kategori" id="id_kategori">
                                        <option value="">Semua kategori</option>
                                    </select>
                                </div>
                                <small class="text-secondary d-block mt-2" id="kategori-help">
                                    Filter kategori tersedia untuk laporan pemasukan dan pengeluaran.
                                </small>
                            </div>
                        </div>
                        <div class="row g-2 mt-4">
                            <div class="col-12 col-md-6 text-start text-md-center fw-semibold fw-md-normal">
                                Wallet
                            </div>
                            <div class="col-12 col-md-5">
                                <div class="input-group input-group-outline">
                                    <select class="form-control" name="id_wallet" id="id_wallet">
                                        <option value="">Semua Wallet</option>
                                        <?php foreach ($walletOptions as $walletOption) { ?>
                                            <?php
                                            $walletLabelParts = [
                                                $walletOption['nama_wallet'],
                                                cashflow_wallet_type_text($walletOption['wallet_type_meta']),
                                            ];
                                            if ((int) $walletOption['is_default'] === 1) {
                                                $walletLabelParts[] = 'Default';
                                            }
                                            if ((int) $walletOption['is_active'] !== 1) {
                                                $walletLabelParts[] = 'Nonaktif';
                                            }
                                            $walletLabel = implode(' - ', $walletLabelParts);
                                            ?>
                                            <option value="<?= (int) $walletOption['id_wallet'] ?>">
                                                <?= htmlspecialchars($walletLabel, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <small class="text-secondary d-block mt-2" id="wallet-help">
                                    Filter wallet tersedia untuk laporan pemasukan dan pengeluaran.
                                </small>
                            </div>
                        </div>
                        <div class="text-center">
                            <div class="d-flex justify-content-center flex-wrap gap-2 my-4 mb-2">
                                <button type="submit" name="cetak" class="btn bg-gradient-info mb-0 report-action" data-output="print">
                                    <i class="fa fa-print" aria-hidden="true"></i>
                                    Preview & Cetak
                                </button>
                                <button type="submit" class="btn btn-outline-info mb-0 report-action" data-output="pdf">
                                    <i class="fa fa-file-pdf-o" aria-hidden="true"></i>
                                    Download PDF
                                </button>
                                <button type="submit" class="btn btn-outline-secondary mb-0 report-action" data-output="csv">
                                    <i class="fa fa-download" aria-hidden="true"></i>
                                    Download CSV
                                </button>
                            </div>
                            <small class="text-secondary d-block">
                                Gunakan preview untuk melihat laporan di tab baru, atau download langsung dalam format PDF dan CSV.
                            </small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<style>
    .report-date-input {
        min-height: 42px;
    }

    .report-form-brand {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        padding: 1rem;
        border: 1px solid rgba(148, 163, 184, 0.22);
        border-radius: 0.85rem;
        background: #f8fafc;
    }

    .report-form-logo {
        width: 46px;
        height: 46px;
        border-radius: 0.75rem;
        object-fit: cover;
    }

    .report-form-title {
        color: #0f172a;
        font-size: 0.95rem;
        font-weight: 800;
        letter-spacing: 0.06em;
    }

    .report-form-subtitle {
        color: #64748b;
        font-size: 0.82rem;
    }
</style>
<script>
    $(function() {
        var start = moment().subtract(29, 'days');
        var end = moment();
        var kategoriOptions = <?= json_encode($kategoriOptions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        function syncDateRangeInput() {
            var tanggalAwal = $('#tanggal_awal').val();
            var tanggalAkhir = $('#tanggal_akhir').val();

            if (tanggalAwal && tanggalAkhir) {
                $('#tanggal').val(tanggalAwal + ' - ' + tanggalAkhir);
            } else {
                $('#tanggal').val('');
            }
        }

        function updateKategoriFilter() {
            var selectedTable = $('input[name="tabel"]:checked').val();
            var categorySelect = $('#id_kategori');
            var categoryHelp = $('#kategori-help');
            var options = kategoriOptions[selectedTable] || [];

            categorySelect.empty();

            if (selectedTable !== 'pemasukan' && selectedTable !== 'pengeluaran') {
                categorySelect.append('<option value="">Tidak menggunakan kategori</option>');
                categorySelect.prop('disabled', true);
                categoryHelp.text('Filter kategori tidak digunakan untuk jenis laporan ini.');
                return;
            }

            categorySelect.append('<option value="">Semua kategori</option>');
            $.each(options, function(_, option) {
                categorySelect.append(
                    $('<option></option>')
                    .val(option.id_kategori)
                    .text(option.nama_kategori)
                );
            });

            categorySelect.prop('disabled', false);

            if (options.length === 0) {
                categoryHelp.text('Belum ada kategori ' + selectedTable + '. Laporan tetap bisa dicetak tanpa filter kategori.');
            } else {
                categoryHelp.text('Pilih kategori tertentu atau biarkan "Semua kategori" untuk melihat seluruh data.');
            }
        }

        function updateWalletFilter() {
            var selectedTable = $('input[name="tabel"]:checked').val();
            var walletSelect = $('#id_wallet');
            var walletHelp = $('#wallet-help');

            if (selectedTable === 'hutang' || selectedTable === 'piutang') {
                walletSelect.prop('disabled', true);
                walletHelp.text('Filter wallet tidak digunakan untuk laporan utang dan piutang.');
                return;
            }

            walletSelect.prop('disabled', false);

            if (walletSelect.find('option').length <= 1) {
                walletHelp.text('Belum ada wallet. Laporan tetap bisa dicetak tanpa filter wallet.');
            } else if (selectedTable === 'transfer_wallet') {
                walletHelp.text('Pilih wallet tertentu untuk melihat transfer yang melibatkan wallet tersebut.');
            } else if (selectedTable === 'saving_goal') {
                walletHelp.text('Pilih wallet tertentu untuk melihat mutasi celengan dari wallet tersebut.');
            } else if (selectedTable === 'gabungan') {
                walletHelp.text('Pilih wallet tertentu untuk melihat semua aktivitas finansial yang terkait wallet tersebut.');
            } else {
                walletHelp.text('Pilih wallet tertentu atau biarkan "Semua Wallet" untuk melihat seluruh data.');
            }
        }

        $('#tanggal_awal').val(start.format('YYYY-MM-DD'));
        $('#tanggal_akhir').val(end.format('YYYY-MM-DD'));
        syncDateRangeInput();
        updateKategoriFilter();
        updateWalletFilter();

        $('#tanggal_awal, #tanggal_akhir').on('change input', function() {
            syncDateRangeInput();
        });

        $('input[name="tabel"]').on('change', function() {
            updateKategoriFilter();
            updateWalletFilter();
        });

        $('.report-action').on('click', function() {
            $('#output').val($(this).data('output') || 'print');
        });

        $('#formLaporan').on('submit', function(e) {
            syncDateRangeInput();

            var tanggalAwal = $('#tanggal_awal').val();
            var tanggalAkhir = $('#tanggal_akhir').val();

            if (!tanggalAwal || !tanggalAkhir) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tanggal belum dipilih',
                        text: 'Silakan pilih rentang tanggal terlebih dahulu.'
                    });
                } else {
                    alert('Silakan pilih rentang tanggal terlebih dahulu');
                }
                return;
            }

            if (tanggalAwal > tanggalAkhir) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Rentang tanggal tidak valid',
                        text: 'Tanggal awal tidak boleh lebih besar dari tanggal akhir.'
                    });
                } else {
                    alert('Tanggal awal tidak boleh lebih besar dari tanggal akhir.');
                }
            }
        });
    });
</script>

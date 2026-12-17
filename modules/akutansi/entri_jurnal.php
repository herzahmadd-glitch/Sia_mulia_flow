<?php
require_once __DIR__ . '/includes/auth.php';
$pdo = db();
$pageTitle = 'Entri Jurnal';
$activePage = 'entri_jurnal.php';
$user = currentUser();

$access = akutansiAccess($pdo, (int)$user['id_user'], 'Jurnal & Laporan');
if (!$access || (int)$access['bisa_lihat'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki akses untuk melihat Jurnal & Laporan.');
}
if ((int)$access['bisa_input'] !== 1) {
    http_response_code(403);
    exit('Akun Anda tidak memiliki hak untuk membuat jurnal.');
}

$cycles = [
    'Pendapatan' => 'Penerimaan',
    'Pengeluaran' => 'Pengeluaran',
    'Produksi' => 'Produksi',
    'Penggajian' => 'Penggajian',
    'Penutupan' => 'Penutupan',
];
$accounts = fetchAll($pdo,
    "SELECT kode_akun, nama_akun, kelompok, saldo_normal
     FROM ak_akun WHERE tipe = 'Detail' AND status_aktif = 1
     ORDER BY kode_akun"
);
$accountMap = [];
foreach ($accounts as $account) {
    $accountMap[$account['kode_akun']] = $account;
}

$error = '';
$success = '';
$editNo = trim((string)($_GET['edit'] ?? ''));
$journal = null;
$details = [];

if ($editNo !== '') {
    $journal = fetchOne($pdo,
        "SELECT * FROM ak_jurnal_umum WHERE no_jurnal = :no AND status_posting = 'Draft' AND sumber = 'Manual'",
        ['no' => $editNo]
    );
    if (!$journal) {
        $error = 'Jurnal draft tidak ditemukan, sudah diposting, atau bukan jurnal manual.';
        $editNo = '';
    } else {
        $details = fetchAll($pdo,
            'SELECT kode_akun, debit, kredit, keterangan FROM ak_detail_jurnal WHERE no_jurnal = :no ORDER BY urutan',
            ['no' => $editNo]
        );
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = (string)($_POST['action'] ?? 'draft');
    $postedNo = trim((string)($_POST['no_jurnal'] ?? ''));
    $tanggal = trim((string)($_POST['tanggal'] ?? ''));
    $siklus = trim((string)($_POST['siklus'] ?? ''));
    $referensi = trim((string)($_POST['no_referensi'] ?? ''));
    $keterangan = trim((string)($_POST['keterangan'] ?? ''));
    $kodeAkun = $_POST['kode_akun'] ?? [];
    $debitValues = $_POST['debit'] ?? [];
    $kreditValues = $_POST['kredit'] ?? [];
    $lineNotes = $_POST['keterangan_baris'] ?? [];
    $lineCount = 0;

    try {
        if (!in_array($action, ['draft', 'post'], true)) {
            throw new RuntimeException('Aksi formulir tidak dikenali.');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            throw new RuntimeException('Tanggal jurnal wajib diisi dengan benar.');
        }
        $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$dateObject || $dateObject->format('Y-m-d') !== $tanggal) {
            throw new RuntimeException('Tanggal jurnal tidak valid.');
        }
        if (!array_key_exists($siklus, $cycles)) {
            throw new RuntimeException('Pilih siklus jurnal yang tersedia.');
        }
        if ($keterangan === '' || mb_strlen($keterangan) > 200) {
            throw new RuntimeException('Keterangan wajib diisi dan maksimal 200 karakter.');
        }
        if (mb_strlen($referensi) > 30) {
            throw new RuntimeException('Nomor referensi maksimal 30 karakter.');
        }
        if (!is_array($kodeAkun) || !is_array($debitValues) || !is_array($kreditValues) || !is_array($lineNotes)) {
            throw new RuntimeException('Format detail jurnal tidak valid.');
        }

        $cleanLines = [];
        $totalDebit = 0.0;
        $totalKredit = 0.0;
        $lineCount = max(count($kodeAkun), count($debitValues), count($kreditValues));
        for ($i = 0; $i < $lineCount; $i++) {
            $accountCode = trim((string)($kodeAkun[$i] ?? ''));
            $debitRaw = trim((string)($debitValues[$i] ?? ''));
            $creditRaw = trim((string)($kreditValues[$i] ?? ''));
            $lineNote = trim((string)($lineNotes[$i] ?? ''));
            $debit = $debitRaw === '' ? 0.0 : filter_var($debitRaw, FILTER_VALIDATE_FLOAT);
            $credit = $creditRaw === '' ? 0.0 : filter_var($creditRaw, FILTER_VALIDATE_FLOAT);
            if ($debit === false || $credit === false || $debit < 0 || $credit < 0) {
                throw new RuntimeException('Nominal debit/kredit harus berupa angka nol atau lebih.');
            }
            if ($accountCode === '' && $debit == 0.0 && $credit == 0.0 && $lineNote === '') {
                continue;
            }
            if (!isset($accountMap[$accountCode])) {
                throw new RuntimeException('Pilih akun detail aktif pada setiap baris yang digunakan.');
            }
            if (($debit > 0 && $credit > 0) || ($debit == 0.0 && $credit == 0.0)) {
                throw new RuntimeException('Setiap baris harus memiliki nominal pada salah satu sisi saja: debit atau kredit.');
            }
            if (mb_strlen($lineNote) > 150) {
                throw new RuntimeException('Keterangan setiap baris maksimal 150 karakter.');
            }
            $cleanLines[] = [
                'kode_akun' => $accountCode,
                'debit' => $debit,
                'kredit' => $credit,
                'keterangan' => $lineNote,
            ];
            $totalDebit += $debit;
            $totalKredit += $credit;
        }
        if (count($cleanLines) < 1) {
            throw new RuntimeException('Tambahkan minimal satu baris detail jurnal.');
        }
        if ($action === 'post') {
            if (count($cleanLines) < 2) {
                throw new RuntimeException('Jurnal harus memiliki minimal dua baris sebelum diposting.');
            }
            if (abs($totalDebit - $totalKredit) > 0.0001 || $totalDebit <= 0) {
                throw new RuntimeException('Jurnal belum seimbang. Total debit harus sama dengan total kredit dan lebih dari nol.');
            }
        }

        $pdo->beginTransaction();
        if ($postedNo !== '') {
            $existing = fetchOne($pdo,
                "SELECT no_jurnal FROM ak_jurnal_umum WHERE no_jurnal = :no AND status_posting = 'Draft' AND sumber = 'Manual'",
                ['no' => $postedNo]
            );
            if (!$existing) {
                throw new RuntimeException('Draft sudah tidak tersedia untuk diubah.');
            }
            $update = $pdo->prepare(
                "UPDATE ak_jurnal_umum
                 SET tanggal = :tanggal, periode = :periode, siklus = :siklus,
                     no_referensi = :referensi, keterangan = :keterangan
                 WHERE no_jurnal = :no AND status_posting = 'Draft'"
            );
            $update->execute([
                'tanggal' => $tanggal,
                'periode' => $dateObject->format('Y-m'),
                'siklus' => $siklus,
                'referensi' => $referensi !== '' ? $referensi : null,
                'keterangan' => $keterangan,
                'no' => $postedNo,
            ]);
            $noJurnal = $postedNo;
            $delete = $pdo->prepare('DELETE FROM ak_detail_jurnal WHERE no_jurnal = :no');
            $delete->execute(['no' => $noJurnal]);
        } else {
            $call = $pdo->prepare("CALL sp_nomor_dokumen('JU', :tanggal, @no_jurnal_baru)");
            $call->execute(['tanggal' => $tanggal]);
            do {
                if ($call->columnCount() > 0) {
                    $call->fetchAll();
                }
            } while ($call->nextRowset());
            $call->closeCursor();
            $noJurnal = (string)$pdo->query('SELECT @no_jurnal_baru')->fetchColumn();
            if ($noJurnal === '') {
                throw new RuntimeException('Nomor jurnal otomatis gagal dibuat.');
            }
            $insert = $pdo->prepare(
                "INSERT INTO ak_jurnal_umum
                 (no_jurnal, tanggal, periode, siklus, sumber, no_referensi, keterangan, status_posting, id_user)
                 VALUES (:no, :tanggal, :periode, :siklus, 'Manual', :referensi, :keterangan, 'Draft', :id_user)"
            );
            $insert->execute([
                'no' => $noJurnal,
                'tanggal' => $tanggal,
                'periode' => $dateObject->format('Y-m'),
                'siklus' => $siklus,
                'referensi' => $referensi !== '' ? $referensi : null,
                'keterangan' => $keterangan,
                'id_user' => $user['id_user'],
            ]);
        }

        $insertDetail = $pdo->prepare(
            'INSERT INTO ak_detail_jurnal (no_jurnal, urutan, kode_akun, debit, kredit, keterangan)
             VALUES (:no, :urutan, :akun, :debit, :kredit, :keterangan)'
        );
        foreach ($cleanLines as $index => $line) {
            $insertDetail->execute([
                'no' => $noJurnal,
                'urutan' => $index + 1,
                'akun' => $line['kode_akun'],
                'debit' => $line['debit'],
                'kredit' => $line['kredit'],
                'keterangan' => $line['keterangan'] !== '' ? $line['keterangan'] : null,
            ]);
        }

        if ($action === 'post') {
            $post = $pdo->prepare(
                "UPDATE ak_jurnal_umum
                 SET status_posting = 'Posted', id_user_posting = :id_user, tgl_posting = NOW()
                 WHERE no_jurnal = :no AND status_posting = 'Draft'"
            );
            $post->execute(['id_user' => $user['id_user'], 'no' => $noJurnal]);
        }

        $pdo->commit();
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => $action === 'post'
                ? "Jurnal {$noJurnal} berhasil diposting. Jurnal sudah terkunci."
                : "Draft {$noJurnal} berhasil disimpan. Kamu masih bisa mengubah atau mempostingnya.",
        ];
        header('Location: ' . appUrl('entri_jurnal.php') . ($action === 'draft' ? '?edit=' . rawurlencode($noJurnal) : '?saved=' . rawurlencode($noJurnal)));
        exit;
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception instanceof PDOException
            ? 'Database menolak proses ini: ' . $exception->getMessage()
            : $exception->getMessage();
        $journal = [
            'no_jurnal' => $postedNo,
            'tanggal' => $tanggal,
            'siklus' => $siklus,
            'no_referensi' => $referensi,
            'keterangan' => $keterangan,
            'status_posting' => 'Draft',
        ];
        $details = [];
        for ($i = 0; $i < $lineCount; $i++) {
            $details[] = [
                'kode_akun' => (string)($kodeAkun[$i] ?? ''),
                'debit' => (string)($debitValues[$i] ?? ''),
                'kredit' => (string)($kreditValues[$i] ?? ''),
                'keterangan' => (string)($lineNotes[$i] ?? ''),
            ];
        }
        $editNo = $postedNo;
    }
}

if (!empty($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $success = (string)($flash['message'] ?? '');
}

$savedNo = trim((string)($_GET['saved'] ?? ''));
$savedJournal = $savedNo !== '' ? fetchOne($pdo,
    'SELECT no_jurnal, status_posting FROM ak_jurnal_umum WHERE no_jurnal = :no', ['no' => $savedNo]) : null;

if (!$journal) {
    $journal = [
        'no_jurnal' => '',
        'tanggal' => date('Y-m-d'),
        'siklus' => 'Pendapatan',
        'no_referensi' => '',
        'keterangan' => '',
        'status_posting' => 'Draft',
    ];
}
if (!$details) {
    $details = [
        ['kode_akun' => '', 'debit' => '', 'kredit' => '', 'keterangan' => ''],
        ['kode_akun' => '', 'debit' => '', 'kredit' => '', 'keterangan' => ''],
    ];
}

$openDrafts = fetchAll($pdo,
    "SELECT j.no_jurnal, j.tanggal, j.siklus, j.keterangan,
            COALESCE(SUM(d.debit), 0) AS total_debit,
            COALESCE(SUM(d.kredit), 0) AS total_kredit
     FROM ak_jurnal_umum j LEFT JOIN ak_detail_jurnal d ON d.no_jurnal = j.no_jurnal
     WHERE j.status_posting = 'Draft' AND j.sumber = 'Manual'
     GROUP BY j.no_jurnal, j.tanggal, j.siklus, j.keterangan
     ORDER BY j.created_at DESC LIMIT 10"
);
require __DIR__ . '/includes/header.php';
?>
<div class="page-heading">
    <div><h1>Entri Jurnal</h1><p>Form F-UM-01 · Membuat jurnal manual pada jurnal_umum dan ak_detail_jurnal.</p></div>
    <a class="btn btn-outline" href="<?= e(appUrl('buku_besar.php')) ?>">Lihat Buku Besar</a>
</div>
<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
<?php if ($savedJournal): ?>
    <div class="alert alert-success">Jurnal <strong><?= e($savedJournal['no_jurnal']) ?></strong> tersimpan dengan status <strong><?= e($savedJournal['status_posting']) ?></strong>.</div>
<?php endif; ?>

<form method="post" id="journal-form" class="journal-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="no_jurnal" value="<?= e($journal['no_jurnal'] ?? '') ?>">
    <section class="panel journal-data-panel">
        <div class="panel-heading"><h2>Data jurnal</h2>
            <?php if (!empty($journal['no_jurnal'])): ?><span class="pill pill-warning">Draft · <?= e($journal['no_jurnal']) ?></span><?php endif; ?>
        </div>
        <div class="journal-meta-grid">
            <label>No. Jurnal<input type="text" value="<?= e($journal['no_jurnal'] ?: 'Otomatis saat disimpan') ?>" readonly></label>
            <label>Tanggal *<input type="date" name="tanggal" value="<?= e($journal['tanggal']) ?>" required></label>
            <label>Siklus *<select name="siklus" required>
                <?php foreach ($cycles as $value => $label): ?><option value="<?= e($value) ?>" <?= ($journal['siklus'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></label>
            <label class="span-3">Nomor referensi<input type="text" name="no_referensi" maxlength="30" value="<?= e($journal['no_referensi'] ?? '') ?>" placeholder="Opsional, misalnya INV-202612-0001"></label>
            <label class="span-3">Keterangan *<input type="text" name="keterangan" maxlength="200" value="<?= e($journal['keterangan'] ?? '') ?>" placeholder="Masukkan keterangan transaksi" required></label>
        </div>
    </section>

    <section class="panel detail-panel">
        <div class="panel-heading"><h2>Detail jurnal</h2><span class="muted">Isi salah satu: debit atau kredit pada setiap baris.</span></div>
        <div class="table-wrap">
            <table class="entry-table" id="entry-table">
                <thead><tr><th style="width:46px">No</th><th style="min-width:115px">Kode akun</th><th style="min-width:230px">Nama akun</th><th style="min-width:160px">Debit (Rp)</th><th style="min-width:160px">Kredit (Rp)</th><th style="min-width:190px">Keterangan baris</th><th style="width:52px"></th></tr></thead>
                <tbody id="entry-rows">
                <?php foreach ($details as $index => $detail): ?>
                    <tr>
                        <td class="line-number"><?= $index + 1 ?></td>
                        <td><select name="kode_akun[]" class="account-select"><option value="">Pilih akun</option><?php foreach ($accounts as $account): ?><option value="<?= e($account['kode_akun']) ?>" <?= ($detail['kode_akun'] ?? '') === $account['kode_akun'] ? 'selected' : '' ?>><?= e($account['kode_akun']) ?></option><?php endforeach; ?></select></td>
                        <td class="account-name muted"><?php $selectedName = $accountMap[$detail['kode_akun']]['nama_akun'] ?? 'Nama akun muncul otomatis'; echo e($selectedName); ?></td>
                        <td><input type="number" name="debit[]" class="money-input debit-input" min="0" step="0.01" value="<?= e($detail['debit'] ?? '') ?>" placeholder="0"></td>
                        <td><input type="number" name="kredit[]" class="money-input credit-input" min="0" step="0.01" value="<?= e($detail['kredit'] ?? '') ?>" placeholder="0"></td>
                        <td><input type="text" name="keterangan_baris[]" maxlength="150" value="<?= e($detail['keterangan'] ?? '') ?>" placeholder="Opsional"></td>
                        <td><button type="button" class="icon-button remove-line" aria-label="Hapus baris" title="Hapus baris">×</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="3" class="text-right">Total</th><th class="text-right" id="total-debit">Rp 0</th><th class="text-right" id="total-kredit">Rp 0</th><th colspan="2"></th></tr></tfoot>
            </table>
        </div>
        <div class="entry-footer">
            <button type="button" class="btn btn-outline" id="add-line">＋ Tambah baris</button>
            <div class="balance-indicator" id="balance-indicator"><span class="balance-dot"></span><span id="balance-text">Isi nominal untuk melihat keseimbangan.</span></div>
        </div>
    </section>
    <div class="form-actions">
        <a class="btn btn-outline" href="<?= e(appUrl('jurnal_umum.php')) ?>">Batal</a>
        <button class="btn btn-outline" type="submit" name="action" value="draft">Simpan draft</button>
        <button class="btn btn-primary" type="submit" name="action" value="post" id="post-button">Posting Jurnal</button>
    </div>
</form>

<?php if ($openDrafts): ?>
<section class="panel draft-panel">
    <div class="panel-heading"><h2>Draft jurnal yang belum diposting</h2><span class="muted">Maksimal 10 draft terakhir</span></div>
    <div class="table-wrap"><table><thead><tr><th>No. jurnal</th><th>Tanggal</th><th>Siklus</th><th>Keterangan</th><th class="text-right">Debit</th><th class="text-right">Kredit</th><th>Aksi</th></tr></thead><tbody>
    <?php foreach ($openDrafts as $draft): ?>
        <tr><td><strong><?= e($draft['no_jurnal']) ?></strong></td><td><?= e(date('d-m-Y', strtotime($draft['tanggal']))) ?></td><td><?= e($draft['siklus'] === 'Pendapatan' ? 'Penerimaan' : $draft['siklus']) ?></td><td><?= e($draft['keterangan']) ?></td><td class="text-right"><?= e(rupiah($draft['total_debit'])) ?></td><td class="text-right"><?= e(rupiah($draft['total_kredit'])) ?></td><td><a class="btn btn-outline btn-small" href="<?= e(appUrl('entri_jurnal.php?edit=' . rawurlencode($draft['no_jurnal']))) ?>">Buka draft</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>

<script>
(() => {
    const accountNames = <?= json_encode(array_column($accounts, 'nama_akun', 'kode_akun'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const accountOptions = <?= json_encode(array_map(static fn($a) => ['kode' => $a['kode_akun'], 'nama' => $a['nama_akun']], $accounts), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const tbody = document.getElementById('entry-rows');
    const fmt = value => new Intl.NumberFormat('id-ID', {style: 'currency', currency: 'IDR', maximumFractionDigits: 0}).format(value || 0);
    const numberValue = input => Number.parseFloat(input.value || '0') || 0;

    function renumber() {
        [...tbody.querySelectorAll('tr')].forEach((row, index) => {
            row.querySelector('.line-number').textContent = String(index + 1);
        });
    }
    function recalculate() {
        let debit = 0, credit = 0;
        tbody.querySelectorAll('.debit-input').forEach(input => debit += numberValue(input));
        tbody.querySelectorAll('.credit-input').forEach(input => credit += numberValue(input));
        document.getElementById('total-debit').textContent = fmt(debit);
        document.getElementById('total-kredit').textContent = fmt(credit);
        const indicator = document.getElementById('balance-indicator');
        const text = document.getElementById('balance-text');
        indicator.classList.remove('is-balanced', 'is-unbalanced');
        if (debit === 0 && credit === 0) {
            text.textContent = 'Isi nominal untuk melihat keseimbangan.';
        } else if (Math.abs(debit - credit) < 0.005 && debit > 0) {
            indicator.classList.add('is-balanced');
            text.textContent = 'Seimbang';
        } else {
            indicator.classList.add('is-unbalanced');
            text.textContent = `Belum seimbang · Selisih ${fmt(Math.abs(debit - credit))}`;
        }
    }
    function bindRow(row) {
        const select = row.querySelector('.account-select');
        select.addEventListener('change', () => {
            row.querySelector('.account-name').textContent = accountNames[select.value] || 'Nama akun muncul otomatis';
        });
        row.querySelectorAll('.money-input').forEach(input => input.addEventListener('input', () => {
            const debitInput = row.querySelector('.debit-input');
            const creditInput = row.querySelector('.credit-input');
            if (input.classList.contains('debit-input') && numberValue(debitInput) > 0) creditInput.value = '';
            if (input.classList.contains('credit-input') && numberValue(creditInput) > 0) debitInput.value = '';
            recalculate();
        }));
        row.querySelector('.remove-line').addEventListener('click', () => {
            if (tbody.querySelectorAll('tr').length <= 1) {
                row.querySelectorAll('input').forEach(input => input.value = '');
                select.value = '';
                row.querySelector('.account-name').textContent = 'Nama akun muncul otomatis';
            } else {
                row.remove();
            }
            renumber();
            recalculate();
        });
    }
    function addRow() {
        const row = document.createElement('tr');
        const options = accountOptions.map(account => `<option value="${String(account.kode).replaceAll('&', '&amp;').replaceAll('"', '&quot;')}">${String(account.kode).replaceAll('&', '&amp;').replaceAll('<', '&lt;')}</option>`).join('');
        row.innerHTML = `<td class="line-number"></td><td><select name="kode_akun[]" class="account-select"><option value="">Pilih akun</option>${options}</select></td><td class="account-name muted">Nama akun muncul otomatis</td><td><input type="number" name="debit[]" class="money-input debit-input" min="0" step="0.01" placeholder="0"></td><td><input type="number" name="kredit[]" class="money-input credit-input" min="0" step="0.01" placeholder="0"></td><td><input type="text" name="keterangan_baris[]" maxlength="150" placeholder="Opsional"></td><td><button type="button" class="icon-button remove-line" aria-label="Hapus baris">×</button></td>`;
        tbody.appendChild(row);
        bindRow(row);
        renumber();
    }
    tbody.querySelectorAll('tr').forEach(bindRow);
    document.getElementById('add-line').addEventListener('click', addRow);
    document.getElementById('journal-form').addEventListener('submit', event => {
        if (event.submitter && event.submitter.value === 'post') {
            const debit = [...tbody.querySelectorAll('.debit-input')].reduce((sum, input) => sum + numberValue(input), 0);
            const credit = [...tbody.querySelectorAll('.credit-input')].reduce((sum, input) => sum + numberValue(input), 0);
            if (Math.abs(debit - credit) >= 0.005 || debit <= 0) {
                event.preventDefault();
                alert('Jurnal belum seimbang. Pastikan total debit sama dengan total kredit dan nilainya lebih dari nol.');
            }
        }
    });
    recalculate();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>

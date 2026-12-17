<?php
/**
 * Mesin jurnal otomatis PostgreSQL untuk persetujuan integrasi.
 * Dipanggil di dalam transaksi PDO yang sudah dibuka oleh halaman persetujuan.
 */
function siaPgFlag($value): bool
{
    return in_array(strtolower(trim((string)$value)), ['1', 't', 'true', 'yes', 'on'], true);
}

function siaPostApprovedIntegration(PDO $pdo, array $item, array $components, int $userId): string
{
    $code = (string)($item['kode_peristiwa'] ?? '');
    $ref = (string)($item['no_referensi'] ?? '');
    $date = (string)($item['tanggal'] ?? '');
    if ($code === '' || $ref === '' || $date === '' || $userId <= 0) {
        throw new RuntimeException('Data sumber jurnal atau pengguna pencatat tidak lengkap.');
    }

    // Idempotency guard: a source event may only produce one journal.
    // This also protects legacy/manual journals that predate the integration queue.
    $existingJournal = $pdo->prepare(
        "SELECT no_jurnal, status_posting FROM ak_jurnal_umum
         WHERE kode_peristiwa = ? AND no_referensi = ?
         LIMIT 1 FOR UPDATE"
    );
    $existingJournal->execute([$code, $ref]);
    $existing = $existingJournal->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        throw new RuntimeException(
            'Peristiwa ini sudah memiliki jurnal ' . $existing['no_jurnal'] .
            ' (status ' . $existing['status_posting'] . '). Periksa jurnal tersebut; sistem membatalkan pembuatan duplikat.'
        );
    }

    $source = $pdo->prepare("SELECT siklus,keterangan_awal,status_aktif
        FROM ak_sumber_peristiwa WHERE kode_peristiwa=? LIMIT 1");
    $source->execute([$code]);
    $event = $source->fetch(PDO::FETCH_ASSOC);
    if (!$event || !siaPgFlag($event['status_aktif'] ?? false)) {
        throw new RuntimeException('Kode peristiwa tidak ditemukan atau sedang nonaktif.');
    }

    $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
        throw new RuntimeException('Tanggal transaksi tidak valid.');
    }
    $period = $dateObject->format('Y-m');

    // Serialisasi pembuatan/penguncian periode, termasuk saat baris periode belum ada.
    $periodLock = $pdo->prepare('SELECT pg_advisory_xact_lock(20261218, hashtext(?))');
    $periodLock->execute([$period]);

    // Recheck only after acquiring the period lock. Two approvals for the same
    // source event can both pass the initial lookup before either owns this lock.
    // The second transaction must observe the journal committed by the first.
    $existingJournal->execute([$code, $ref]);
    $existing = $existingJournal->fetch(PDO::FETCH_ASSOC);
    if ($existing) {
        throw new RuntimeException(
            'Peristiwa ini sudah memiliki jurnal ' . $existing['no_jurnal'] .
            ' (status ' . $existing['status_posting'] . '). Periksa jurnal tersebut; sistem membatalkan pembuatan duplikat.'
        );
    }

    $periodRow = $pdo->prepare("SELECT status FROM ak_periode_akuntansi WHERE periode=? FOR UPDATE");
    $periodRow->execute([$period]);
    $periodStatus = $periodRow->fetchColumn();
    if ($periodStatus === false) {
        $start = $dateObject->modify('first day of this month')->format('Y-m-d');
        $end = $dateObject->modify('last day of this month')->format('Y-m-d');
        $bounds = $pdo->prepare("INSERT INTO ak_periode_akuntansi
            (periode,tgl_mulai,tgl_selesai,status)
            SELECT ?,?::date,?::date,'Terbuka'
            WHERE NOT EXISTS (SELECT 1 FROM ak_periode_akuntansi WHERE periode=?)");
        $bounds->execute([$period, $start, $end, $period]);
        $periodRow->execute([$period]);
        $periodStatus = $periodRow->fetchColumn();
    }
    if ($periodStatus === false) {
        throw new RuntimeException('Periode akuntansi gagal disiapkan.');
    }
    if ($periodStatus !== 'Terbuka') {
        throw new RuntimeException('Periode akuntansi '.$period.' sudah dikunci.');
    }

    $componentMap = [];
    foreach ($components as $component) {
        if (!is_array($component) || !isset($component['k']) || !array_key_exists('n', $component)) {
            throw new RuntimeException('Format komponen jurnal tidak valid.');
        }
        $name = (string)$component['k'];
        $amount = filter_var($component['n'], FILTER_VALIDATE_FLOAT);
        if ($name === '' || $amount === false || !is_finite((float)$amount) || (float)$amount < 0) {
            throw new RuntimeException('Nama atau nilai komponen jurnal tidak valid.');
        }
        $componentMap[$name] = [
            'nilai' => round((float)$amount, 2),
            'akun' => isset($component['akun']) && $component['akun'] !== '' ? (string)$component['akun'] : null
        ];
    }

    // Ambil template saja; akun dinamis divalidasi sesudah komponen dibaca.
    // Hindari membandingkan kolom BOOLEAN PostgreSQL dengan integer (=1).
    $rules = $pdo->prepare("SELECT urutan,kode_akun,posisi,komponen,akun_dinamis,keterangan_baris
        FROM ak_aturan_jurnal WHERE kode_peristiwa=? ORDER BY urutan");
    $rules->execute([$code]);
    $ruleRows = $rules->fetchAll(PDO::FETCH_ASSOC);
    if (count($ruleRows) < 2) {
        throw new RuntimeException('Aturan jurnal untuk '.$code.' belum lengkap.');
    }

    $lines = [];
    $debit = 0.0; $credit = 0.0;
    foreach ($ruleRows as $rule) {
        $key = (string)$rule['komponen'];
        if (!isset($componentMap[$key]) || $componentMap[$key]['nilai'] <= 0) continue;
        $amount = $componentMap[$key]['nilai'];
        $account = (siaPgFlag($rule['akun_dinamis']) && $componentMap[$key]['akun'])
            ? $componentMap[$key]['akun'] : (string)$rule['kode_akun'];
        $accountCheck = $pdo->prepare("SELECT tipe,status_aktif FROM ak_akun WHERE kode_akun=?");
        $accountCheck->execute([$account]);
        $accountRow = $accountCheck->fetch(PDO::FETCH_ASSOC);
        if (!$accountRow || $accountRow['tipe'] !== 'Detail' ||
            !siaPgFlag($accountRow['status_aktif'] ?? false)) {
            throw new RuntimeException('Akun '.$account.' tidak ditemukan, nonaktif, atau bukan akun Detail.');
        }
        $isDebit = $rule['posisi'] === 'Debit';
        $d = $isDebit ? $amount : 0.0;
        $k = $isDebit ? 0.0 : $amount;
        $debit += $d; $credit += $k;
        $lines[] = [
            'urutan' => (int)$rule['urutan'], 'akun' => $account,
            'debit' => $d, 'kredit' => $k,
            'keterangan' => $rule['keterangan_baris'] ?: $key
        ];
    }
    if (count($lines) < 2) throw new RuntimeException('Komponen bernilai harus membentuk minimal dua baris jurnal.');
    if (round($debit, 2) !== round($credit, 2) || $debit <= 0) {
        throw new RuntimeException('Jurnal tidak seimbang. Debit: '.number_format($debit,2,'.','').
            '; kredit: '.number_format($credit,2,'.','').'.');
    }

    // Kunci nomor dokumen per periode untuk mencegah nomor jurnal ganda pada transaksi bersamaan.
    $lock = $pdo->prepare('SELECT pg_advisory_xact_lock(20261217, hashtext(?))');
    $lock->execute([$period]);
    $prefix = 'JU-'.str_replace('-', '', $period).'-';
    $last = $pdo->prepare("SELECT COALESCE(MAX(substring(no_jurnal from 11)::integer),0)
        FROM ak_jurnal_umum WHERE no_jurnal LIKE ?");
    $last->execute([$prefix.'%']);
    $number = (int)$last->fetchColumn() + 1;
    $journalNo = $prefix.str_pad((string)$number, 4, '0', STR_PAD_LEFT);

    $description = trim((string)($item['keterangan'] ?? ''));
    if ($description === '') $description = $event['keterangan_awal'].' '.$ref;
    $insert = $pdo->prepare("INSERT INTO ak_jurnal_umum
        (no_jurnal,tanggal,periode,siklus,sumber,kode_peristiwa,no_referensi,
         no_referensi_bank,keterangan,status_posting,id_user)
        VALUES (?,?,?,?,'Otomatis',?,?,?,?, 'Draft',?)");
    $insert->execute([
        $journalNo,$date,$period,$event['siklus'],$code,$ref,
        $item['no_referensi_bank'] ?: null,$description,$userId
    ]);

    $detail = $pdo->prepare("INSERT INTO ak_detail_jurnal
        (no_jurnal,urutan,kode_akun,debit,kredit,keterangan) VALUES (?,?,?,?,?,?)");
    foreach ($lines as $line) {
        $detail->execute([$journalNo,$line['urutan'],$line['akun'],$line['debit'],
            $line['kredit'],$line['keterangan']]);
    }
    $post = $pdo->prepare("UPDATE ak_jurnal_umum
        SET status_posting='Posted',id_user_posting=?,tgl_posting=NOW()
        WHERE no_jurnal=? AND status_posting='Draft'");
    $post->execute([$userId,$journalNo]);
    if ($post->rowCount() !== 1) {
        throw new RuntimeException('Jurnal gagal diposting; transaksi dibatalkan.');
    }
    return $journalNo;
}

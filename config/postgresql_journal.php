<?php
/**
 * Mesin jurnal otomatis PostgreSQL untuk persetujuan integrasi.
 * Dipanggil di dalam transaksi PDO yang sudah dibuka oleh halaman persetujuan.
 */
function siaPostApprovedIntegration(PDO $pdo, array $item, array $components, int $userId): string
{
    $code = (string)($item['kode_peristiwa'] ?? '');
    $ref = (string)($item['no_referensi'] ?? '');
    $date = (string)($item['tanggal'] ?? '');
    if ($code === '' || $ref === '' || $date === '' || $userId <= 0) {
        throw new RuntimeException('Data sumber jurnal atau pengguna pencatat tidak lengkap.');
    }

    $source = $pdo->prepare("SELECT siklus,keterangan_awal,status_aktif
        FROM ak_sumber_peristiwa WHERE kode_peristiwa=? LIMIT 1");
    $source->execute([$code]);
    $event = $source->fetch(PDO::FETCH_ASSOC);
    if (!$event || !in_array($event['status_aktif'], [1,'1',true,'t','true'], true)) {
        throw new RuntimeException('Kode peristiwa tidak ditemukan atau sedang nonaktif.');
    }

    $period = substr($date, 0, 7);
    if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
        throw new RuntimeException('Tanggal transaksi tidak valid.');
    }
    $periodRow = $pdo->prepare("SELECT status FROM ak_periode_akuntansi WHERE periode=? FOR UPDATE");
    $periodRow->execute([$period]);
    $periodStatus = $periodRow->fetchColumn();
    if ($periodStatus === false) {
        $bounds = $pdo->prepare("INSERT INTO ak_periode_akuntansi
            (periode,tgl_mulai,tgl_selesai,status)
            VALUES (?,?::date,?::date,'Terbuka') ON CONFLICT (periode) DO NOTHING");
        $bounds->execute([$period, $period.'-01', date('Y-m-t', strtotime($date))]);
        $periodRow->execute([$period]);
        $periodStatus = $periodRow->fetchColumn();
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

    $rules = $pdo->prepare("SELECT r.urutan,r.kode_akun,r.posisi,r.komponen,r.akun_dinamis,
            r.keterangan_baris,k.tipe,k.status_aktif
        FROM ak_aturan_jurnal r
        LEFT JOIN ak_akun k ON k.kode_akun =
            CASE WHEN r.akun_dinamis=1 THEN COALESCE(
                (SELECT NULLIF(x->>'akun','') FROM jsonb_array_elements(?::jsonb) x
                 WHERE x->>'k'=r.komponen LIMIT 1), r.kode_akun)
            ELSE r.kode_akun END
        WHERE r.kode_peristiwa=?
        ORDER BY r.urutan");
    $rules->execute([json_encode($components, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $code]);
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
        $account = ((int)$rule['akun_dinamis'] === 1 && $componentMap[$key]['akun'])
            ? $componentMap[$key]['akun'] : (string)$rule['kode_akun'];
        $accountCheck = $pdo->prepare("SELECT tipe,status_aktif FROM ak_akun WHERE kode_akun=?");
        $accountCheck->execute([$account]);
        $accountRow = $accountCheck->fetch(PDO::FETCH_ASSOC);
        if (!$accountRow || $accountRow['tipe'] !== 'Detail' ||
            !in_array($accountRow['status_aktif'], [1,'1',true,'t','true'], true)) {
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

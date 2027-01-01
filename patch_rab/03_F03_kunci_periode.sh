#!/usr/bin/env bash
# F-03: tolak hapus jurnal di periode tertutup
source "$(dirname "$(realpath "$0")")/lib.sh"
f=php-func/function.all.php; backup $f
A='    $stmtDelLines  = $db->prepare("DELETE FROM journal_lines WHERE journal_id = :jid");' \
B='    // [F-03] jurnal di periode tertutup tidak boleh dihapus
    $stmtClosed = $db->prepare("SELECT 1 FROM journal_entries j JOIN accounting_periods p ON j.journal_date BETWEEN p.start_date AND p.end_date
                                WHERE j.reference_type = :rtype AND j.reference_id = :rid AND p.is_closed LIMIT 1");
    $stmtClosed->execute(['"'"'rtype'"'"' => $referenceType, '"'"'rid'"'"' => $referenceId]);
    if ($stmtClosed->fetchColumn()) {
        throw new Exception("Periode akuntansi jurnal ini sudah ditutup. Buka periode atau buat jurnal koreksi di periode berjalan.");
    }
    $stmtDelLines  = $db->prepare("DELETE FROM journal_lines WHERE journal_id = :jid");' edit $f replace
lint

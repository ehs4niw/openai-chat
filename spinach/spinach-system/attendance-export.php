<?php
defined('ABSPATH') || exit;

// An inline string remains text even if a student's display name starts with "=".
function spinach_attendance_workbook($rows) {
    if (!class_exists('ZipArchive')) return false;
    $path = wp_tempnam('attendance.xlsx');
    if (!$path) return false;
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
        wp_delete_file($path);
        return false;
    }
    $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $pkg = 'http://schemas.openxmlformats.org/package/2006';
    $zip->addFromString('[Content_Types].xml', '<Types xmlns="'.$pkg.'/content-types">
        <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
        <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
        <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
    $zip->addFromString('_rels/.rels', '<Relationships xmlns="'.$pkg.'/relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $zip->addFromString('xl/workbook.xml', '<workbook xmlns="'.$main.'" xmlns:r="'.$rel.'"><sheets><sheet name="حضور و غیاب" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="'.$pkg.'/relationships"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
    $xml = '<worksheet xmlns="'.$main.'"><sheetViews><sheetView workbookViewId="0" rightToLeft="1"/></sheetViews><cols><col min="1" max="6" width="26" customWidth="1"/></cols><sheetData>';
    foreach ($rows as $i => $row) {
        $xml .= '<row r="'.($i + 1).'">';
        foreach ($row as $j => $value) {
            $cell = chr(65 + $j).($i + 1);
            $xml .= '<c r="'.$cell.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8').'</t></is></c>';
        }
        $xml .= '</row>';
    }
    $zip->addFromString('xl/worksheets/sheet1.xml', $xml.'</sheetData></worksheet>');
    if ($zip->close()) return $path;
    wp_delete_file($path);
    return false;
}

add_action('admin_post_sn_oc_export', function () {
    $id = absint($_POST['id'] ?? 0);
    check_admin_referer('sn_oc_export_'.$id);
    if (!sn_oc_class($id) || !sn_oc_manage($id)) sn_oc_fail();
    $session = absint($_POST['session'] ?? 0);
    $record = sn_oc_record($id, $session);
    if (!$record) wp_die('جلسه هنوز ثبت نشده است.', '', ['response'=>404]);
    $rows = [['نام کلاس','جلسه','تاریخ','دانش‌آموز','وضعیت','ثبت‌کننده']];
    $author = get_userdata($record['by'])->display_name ?? '';
    foreach ($record['rows'] as $user_id => $state) {
        $name = get_userdata($user_id)->display_name ?? ('ID '.$user_id);
        $rows[] = [get_the_title($id), $session, $record['date'], $name, sn_oc_statuses()[$state] ?? '', $author];
    }
    nocache_headers();
    $file = 'attendance-'.$id.'-'.$session;
    $path = sn_oc_text('format') === 'xlsx' ? spinach_attendance_workbook($rows) : false;
    if ($path) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="'.$file.'.xlsx"');
        readfile($path);
        wp_delete_file($path);
        exit;
    }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$file.'.csv"');
    $stream = fopen('php://output','w');
    fwrite($stream, "\xEF\xBB\xBF");
    foreach ($rows as $row) {
        foreach ($row as &$cell) {
            if (preg_match('/^\s*[=+@-]/u', (string) $cell)) $cell = "'".$cell;
        }
        unset($cell);
        fputcsv($stream, $row, ',', '"', '');
    }
    fclose($stream);
    exit;
});

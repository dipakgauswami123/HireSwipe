<?php
/**
 * HireSwipe — Secure File Upload Helper (Images <= 1MB, PDFs <= 5MB)
 */

function upload_image_file(array $file, string $subdir, string $missingErrorKey = 'err_upload_picture'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => __($missingErrorKey)];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => __('err_image_size')];
        }
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $maxSize = (int)app_config('uploads.max_image_size', 1048576);
    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        return ['ok' => false, 'error' => __('err_image_size')];
    }

    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
    ];
    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'error' => __('err_image_type')];
    }

    // Double-check actual image header
    $imgInfo = @getimagesize($tmp);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => __('err_image_type')];
    }

    $ext = $allowed[$mime];
    $subdir = trim($subdir, '/\\');
    $targetDir = rtrim(app_config('uploads.base_dir'), '/\\') . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $safeName = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($tmp, $destPath)) {
        return ['ok' => false, 'error' => __('err_generic')];
    }

    return [
        'ok'            => true,
        'relative_path' => $subdir . '/' . $safeName,
        'original_name' => basename((string)($file['name'] ?? $safeName)),
        'size_bytes'    => (int)$file['size'],
    ];
}

function upload_pdf_file(array $file, string $subdir, string $missingErrorKey = 'err_upload_cv'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'error' => __($missingErrorKey)];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => __('err_pdf_size')];
        }
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $maxSize = (int)app_config('uploads.max_cv_size', 5242880);
    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        return ['ok' => false, 'error' => __('err_pdf_size')];
    }

    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $header = file_get_contents($tmp, false, null, 0, 5);

    if ($ext !== 'pdf' || !in_array($mime, ['application/pdf', 'application/x-pdf'], true) || strpos((string)$header, '%PDF-') !== 0) {
        return ['ok' => false, 'error' => __('err_pdf_type')];
    }

    $subdir = trim($subdir, '/\\');
    $targetDir = rtrim(app_config('uploads.base_dir'), '/\\') . DIRECTORY_SEPARATOR . $subdir;
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $safeName = bin2hex(random_bytes(16)) . '.pdf';
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($tmp, $destPath)) {
        return ['ok' => false, 'error' => __('err_generic')];
    }

    $origName = preg_replace('/[^A-Za-z0-9\.\-\_\s]/', '_', basename((string)($file['name'] ?? 'document.pdf')));
    return [
        'ok'            => true,
        'relative_path' => $subdir . '/' . $safeName,
        'original_name' => mb_substr($origName, 0, 200),
        'size_bytes'    => (int)$file['size'],
    ];
}

function delete_uploaded_file(?string $relativePath): void
{
    if (!$relativePath) {
        return;
    }
    $clean = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
    $full = rtrim(app_config('uploads.base_dir'), '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
    if (is_file($full) && strpos(basename($full), 'sample_') !== 0) {
        @unlink($full);
    }
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return $bytes . ' B';
}

<?php
declare(strict_types=1);

final class UploadService
{
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    public function handleProductImage(array $file): array
    {
        if (!isset($file['error']) || !is_int($file['error'])) {
            return ['ok' => false, 'message' => 'Format file unggahan tidak valid.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => $this->uploadErrorMessage($file['error'])];
        }

        $maxBytes = (int) Helpers::appConfig('upload_max_bytes', 2097152);
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxBytes) {
            $mb = round($maxBytes / 1048576, 1);
            return ['ok' => false, 'message' => "Ukuran file melebihi batas maksimal ({$mb} MB)."];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'message' => 'File unggahan tidak valid.'];
        }

        $origName = basename((string) ($file['name'] ?? ''));
        if (str_contains($origName, '..') || str_contains($origName, "\0")) {
            return ['ok' => false, 'message' => 'Nama file tidak aman.'];
        }
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return ['ok' => false, 'message' => 'Ekstensi file tidak diizinkan. Gunakan JPG, JPEG, PNG, atau WEBP.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpPath);
        if (!is_string($detectedMime) || !isset(self::MIME_TO_EXT[$detectedMime])) {
            return ['ok' => false, 'message' => 'Isi file bukan gambar JPG, PNG, atau WEBP yang valid.'];
        }

        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false) {
            return ['ok' => false, 'message' => 'File gambar rusak atau tidak dapat diproses.'];
        }

        $safeExt = self::MIME_TO_EXT[$detectedMime];
        $uploadRelDir = trim((string) Helpers::appConfig('upload_dir', 'uploads/products'), '/');
        $targetDir = PUBLIC_PATH . '/' . $uploadRelDir;

        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'message' => 'Folder upload tidak dapat dibuat. Periksa izin direktori server.'];
        }
        if (!is_writable($targetDir)) {
            return ['ok' => false, 'message' => 'Folder upload tidak memiliki izin tulis.'];
        }

        $safeFileName = sprintf('prod_%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(8)), $safeExt);
        $destFullPath = $targetDir . '/' . $safeFileName;

        if (!move_uploaded_file($tmpPath, $destFullPath)) {
            return ['ok' => false, 'message' => 'Gagal menyimpan file gambar ke server.'];
        }

        @chmod($destFullPath, 0644);

        return [
            'ok' => true,
            'relative_path' => $uploadRelDir . '/' . $safeFileName,
        ];
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file terlalu besar.',
            UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian. Silakan coba lagi.',
            UPLOAD_ERR_NO_FILE => 'Tidak ada file foto yang dipilih.',
            default => 'Terjadi kesalahan saat mengunggah foto produk.',
        };
    }
}

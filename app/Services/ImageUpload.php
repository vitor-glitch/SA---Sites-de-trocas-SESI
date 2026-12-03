<?php
/** Upload de uma foto (JPG, PNG ou WebP, até 5 MB) para storage/uploads/<pasta>. */
class ImageUpload
{
    public const MAX_BYTES = 5 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Retorna a mensagem de erro, ou null se a foto é válida (ou não foi enviada e é opcional). */
    public static function error(?array $file, bool $required = false): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $required ? 'Envie uma foto.' : null;
        }
        $name = $file['name'] ?? 'foto';
        if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::MAX_BYTES) {
            return "A foto \"{$name}\" é grande demais (máximo 5 MB).";
        }
        if ($file['error'] !== UPLOAD_ERR_OK) return "Não foi possível receber a foto \"{$name}\". Tente de novo.";
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::TYPES[$mime])) return "A foto \"{$name}\" não está em um formato aceito (use JPG, PNG ou WebP).";
        return null;
    }

    /** Salva a foto já validada e devolve o caminho relativo (ex.: lost-found/abc.jpg), ou null se não houver foto. */
    public static function store(?array $file, string $folder): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        $dir = dirname(__DIR__, 2) . '/storage/uploads/' . $folder;
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException('não foi possível criar ' . $dir);
        if (!is_writable($dir)) throw new RuntimeException('sem permissão de escrita em ' . $dir);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $name = bin2hex(random_bytes(16)) . '.' . self::TYPES[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('falha ao salvar a foto em ' . $dir);
        return $folder . '/' . $name;
    }
}

<?php
/**
 * Safe uploads of pictures and room videos: size, real file type, random name.
 */
const MAX_UPLOAD_BYTES = 2 * 1024 * 1024;
const MAX_VIDEO_BYTES = 25 * 1024 * 1024;
const MAX_VIDEO_SECONDS = 15;

function has_upload(string $field): bool
{
    return isset($_FILES[$field]) && is_int($_FILES[$field]['error']) && $_FILES[$field]['error'] !== UPLOAD_ERR_NO_FILE;
}

/** Check an uploaded picture. Returns an error text, or null when it is fine. */
function upload_error(string $field): ?string
{
    if (!has_upload($field)) {
        return null;
    }
    $file = $_FILES[$field];
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_UPLOAD_BYTES) {
        return 'The picture is too large. Use at most 2 MB.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'The picture could not be uploaded. Please try again.';
    }
    return image_extension($file['tmp_name']) === null ? 'Use a JPG, PNG or WebP picture.' : null;
}

/** Look inside the file. The name and type sent by the browser are not trusted. */
function image_extension(string $path): ?string
{
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
    $size = @getimagesize($path);
    if (!isset($types[$mime]) || !$size || $size['mime'] !== $mime || $size[0] > 6000 || $size[1] > 6000) {
        return null;
    }
    return $types[$mime];
}

/** Check an uploaded video: MP4, at most 25 MB and 15 seconds. */
function video_error(string $field): ?string
{
    if (!has_upload($field)) {
        return null;
    }
    $file = $_FILES[$field];
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > MAX_VIDEO_BYTES) {
        return 'The video is too large. Use at most 25 MB.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'The video could not be uploaded. Please try again.';
    }
    $seconds = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) === 'video/mp4' ? video_seconds($file['tmp_name']) : null;
    if (!$seconds) {
        return 'Use an MP4 video.';
    }
    // Half a second more is fine, because cameras do not stop exactly.
    return $seconds > MAX_VIDEO_SECONDS + 0.5 ? 'The video is ' . ceil($seconds) . ' seconds long. Use at most ' . MAX_VIDEO_SECONDS . ' seconds.' : null;
}

/** Length of an MP4 file. The file is a row of boxes, and the box "moov" holds the length in "mvhd". */
function video_seconds(string $path): ?float
{
    $file = fopen($path, 'rb');
    $end = filesize($path);
    $start = 0;
    $seconds = null;
    while ($start + 16 <= $end) {
        fseek($file, $start);
        $box = unpack('Nsize/a4type/Jlong', fread($file, 16));
        $size = $box['size'] === 1 ? $box['long'] : ($box['size'] ?: $end - $start);
        if ($size < 8) {
            break;
        }
        if ($box['type'] === 'moov') {
            fseek($file, $start);
            $data = fread($file, min($size, 4 * 1024 * 1024));
            $at = strpos($data, 'mvhd');
            if ($at !== false && strlen($data) >= $at + 36) {
                $format = ord($data[$at + 4]) === 1 ? 'x20/Nscale/Jlength' : 'x12/Nscale/Nlength';
                $time = unpack($format, substr($data, $at + 4, 32));
                $seconds = $time['scale'] > 0 ? $time['length'] / $time['scale'] : null;
            }
            break;
        }
        $start += $size;
    }
    fclose($file);
    return $seconds;
}

/** Move a checked picture or video to uploads/<folder> and return its path. */
function save_upload(string $field, string $folder): ?string
{
    $is_video = $field === 'video';
    if (!has_upload($field) || ($is_video ? video_error($field) : upload_error($field)) !== null) {
        return null;
    }
    $temporary = $_FILES[$field]['tmp_name'];
    $path = 'uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . ($is_video ? 'mp4' : image_extension($temporary));
    if (!move_uploaded_file($temporary, dirname(__DIR__) . '/' . $path)) {
        throw new RuntimeException('Upload folder is not writable');
    }
    return $path;
}

/** Delete an old uploaded picture or video. The files in assets always stay. */
function delete_upload(?string $path): void
{
    if ($path && preg_match('#^uploads/(rooms|profiles|site)/[a-f0-9]{32}\.(jpg|png|webp|mp4)$#', $path)) {
        @unlink(dirname(__DIR__) . '/' . $path);
    }
}

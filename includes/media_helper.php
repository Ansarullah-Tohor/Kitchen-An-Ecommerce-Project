<?php
function get_recipe_image_url(?string $image_name): string {
    if ($image_name && file_exists(__DIR__ . '/../assets/images/recipes/' . basename($image_name))) {
        return '/kitchen/assets/images/recipes/' . rawurlencode(basename($image_name));
    }
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="360" viewBox="0 0 600 360">'
         . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
         . '<stop offset="0%" stop-color="#146c53"/><stop offset="100%" stop-color="#0c4737"/></linearGradient></defs>'
         . '<rect width="600" height="360" fill="url(#g)"/>'
         . '<circle cx="300" cy="155" r="58" fill="rgba(255,255,255,0.14)"/>'
         . '<text x="300" y="172" font-size="52" text-anchor="middle">🍲</text>'
         . '<text x="300" y="245" font-size="20" font-family="Arial,sans-serif" font-weight="bold" fill="#ffffff" text-anchor="middle">Traditional Bangla Recipe</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

function get_product_image_url(?string $image_name): string {
    if ($image_name && file_exists(__DIR__ . '/../assets/images/products/' . basename($image_name))) {
        return '/kitchen/assets/images/products/' . rawurlencode(basename($image_name));
    }
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="500" height="320" viewBox="0 0 500 320">'
         . '<rect width="500" height="320" fill="#e9f6f1"/>'
         . '<circle cx="250" cy="135" r="48" fill="#ffffff"/>'
         . '<text x="250" y="150" font-size="44" text-anchor="middle">🛒</text>'
         . '<text x="250" y="215" font-size="18" font-family="Arial,sans-serif" font-weight="bold" fill="#146c53" text-anchor="middle">Fresh Grocery Pack</text>'
         . '</svg>';
    return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
}

function handle_image_upload(array $file, string $target_dir, string $prefix): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new Exception("File upload failed with error code: " . (int)$file['error']);
    }
    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new Exception("Image size must be 3 MB or less.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        throw new Exception("Only JPG, PNG, and WEBP images are allowed.");
    }

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    $destination = rtrim($target_dir, '/\\') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new Exception("Could not save uploaded image to directory.");
    }

    return $filename;
}
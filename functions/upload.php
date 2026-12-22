<?php
// functions/upload.php

function upload_poster_image($file) {
    // 1. エラーチェック
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('画像のアップロードに失敗しました。');
    }

    // 2. ファイルサイズチェック（2MB上限）[cite: 1]
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception('ファイルサイズは2MB以下にしてください。');
    }

    // 3. 画像形式（MIMEタイプ）チェック[cite: 1]
    $image_type = exif_imagetype($file['tmp_name']);
    $allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
    
    if (!in_array($image_type, $allowed_types, true)) {
        throw new Exception('許可されていない画像形式です（JPG, PNG, GIFのみ可）。');
    }

    // 4. ランダムファイル名の生成（ファイル名重複・スクリプト実行の防止）[cite: 1]
    $extension = image_type_to_extension($image_type);
    $filename = uniqid('poster_', true) . $extension;
    $upload_path = __DIR__ . '/../uploads/' . $filename;

    // 5. ディレクトリ移動
    if (!move_uploaded_file($file['tmp_name'], $upload_path)) {
        throw new Exception('ファイルの保存に失敗しました。');
    }

    return 'uploads/' . $filename;
}
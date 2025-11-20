<?php
/**
 * Image compression helper functions
 */

/**
 * Check if a GIF is animated
 * @param string $filename Path to GIF file
 * @return bool True if animated, false otherwise
 */
function isAnimatedGif($filename) {
    if (!($fh = @fopen($filename, 'rb'))) {
        return false;
    }
    
    $count = 0;
    while (!feof($fh) && $count < 2) {
        $chunk = fread($fh, 1024 * 100); // Read 100kb at a time
        $count += preg_match_all('#\x00\x21\xF9\x04.{4}\x00(\x2C|\x21)#s', $chunk, $matches);
    }
    
    fclose($fh);
    return $count > 1;
}

/**
 * Compress and resize an image
 * @param string $source Source file path
 * @param string $destination Destination file path
 * @param int $quality Quality (0-100)
 * @param int $maxWidth Maximum width (0 = no limit)
 * @param int $maxHeight Maximum height (0 = no limit)
 * @return bool Success status
 */
function compressImage($source, $destination, $quality = 80, $maxWidth = 0, $maxHeight = 0) {
    $info = getimagesize($source);
    
    if (!$info) {
        return false;
    }
    
    $mime = $info['mime'];
    $width = $info[0];
    $height = $info[1];
    
    // For animated GIFs, just copy the file to preserve animation
    if ($mime == 'image/gif' && isAnimatedGif($source)) {
        return copy($source, $destination);
    }
    
    // Calculate new dimensions if limits are set
    if ($maxWidth > 0 || $maxHeight > 0) {
        $ratio = $width / $height;
        
        if ($maxWidth > 0 && $maxHeight > 0) {
            if ($width > $maxWidth || $height > $maxHeight) {
                if ($width / $maxWidth > $height / $maxHeight) {
                    $newWidth = $maxWidth;
                    $newHeight = $maxWidth / $ratio;
                } else {
                    $newHeight = $maxHeight;
                    $newWidth = $maxHeight * $ratio;
                }
            } else {
                $newWidth = $width;
                $newHeight = $height;
            }
        } elseif ($maxWidth > 0 && $width > $maxWidth) {
            $newWidth = $maxWidth;
            $newHeight = $maxWidth / $ratio;
        } elseif ($maxHeight > 0 && $height > $maxHeight) {
            $newHeight = $maxHeight;
            $newWidth = $maxHeight * $ratio;
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }
    } else {
        $newWidth = $width;
        $newHeight = $height;
    }
    
    // Create image resource from source
    switch ($mime) {
        case 'image/jpeg':
            $image = imagecreatefromjpeg($source);
            break;
        case 'image/png':
            $image = imagecreatefrompng($source);
            break;
        case 'image/gif':
            $image = imagecreatefromgif($source);
            break;
        default:
            return false;
    }
    
    if (!$image) {
        return false;
    }
    
    // Create new image with new dimensions
    $newImage = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency for PNG and GIF
    if ($mime == 'image/png' || $mime == 'image/gif') {
        imagealphablending($newImage, false);
        imagesavealpha($newImage, true);
        $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
        imagefilledrectangle($newImage, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Resize image
    imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Save compressed image
    $result = false;
    switch ($mime) {
        case 'image/jpeg':
            $result = imagejpeg($newImage, $destination, $quality);
            break;
        case 'image/png':
            // PNG quality is 0-9, convert from 0-100
            $pngQuality = 9 - round(($quality / 100) * 9);
            $result = imagepng($newImage, $destination, $pngQuality);
            break;
        case 'image/gif':
            $result = imagegif($newImage, $destination);
            break;
    }
    
    // Free memory
    imagedestroy($image);
    imagedestroy($newImage);
    
    return $result;
}

/**
 * Handle image upload with compression
 * @param array $file $_FILES array element
 * @param string $uploadDir Upload directory path
 * @param string $prefix Filename prefix
 * @param int $userId User ID
 * @param int $maxWidth Maximum width
 * @param int $maxHeight Maximum height
 * @param int $quality Compression quality
 * @return string|false Relative URL on success, false on failure
 */
function handleImageUpload($file, $uploadDir, $prefix, $userId, $maxWidth = 1920, $maxHeight = 1080, $quality = 85) {
    if (!isset($file) || $file['error'] !== 0) {
        return false;
    }
    
    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    
    if (!in_array($ext, $allowed) || $file['size'] > 10000000) { // 10MB max
        return false;
    }
    
    // Create directory if it doesn't exist
    $fullUploadDir = __DIR__ . '/../' . $uploadDir;
    if (!file_exists($fullUploadDir)) {
        mkdir($fullUploadDir, 0777, true);
    }
    
    $newFilename = $prefix . '_' . $userId . '_' . time() . '.' . $ext;
    $uploadPath = $fullUploadDir . '/' . $newFilename;
    
    // Compress and save image
    if (compressImage($file['tmp_name'], $uploadPath, $quality, $maxWidth, $maxHeight)) {
        return '/tracker/' . $uploadDir . '/' . $newFilename;
    }
    
    return false;
}
?>

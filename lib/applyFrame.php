<?php

function applyFrame($sourceResource, $framePath) {
    try {
        $img = $sourceResource;
        $pic_width = imagesx($img);
        $pic_height = imagesy($img);

        if (!file_exists($framePath)) {
            return $sourceResource;
        }

        $frame = @imagecreatefrompng($framePath);
        if (!$frame) {
            throw new Exception('Cannot load PNG frame.');
        }

        imagesavealpha($frame, true);
        imagealphablending($frame, false);
        imagealphablending($img, true);

        $resized = imagecreatetruecolor($pic_width, $pic_height);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $trans = imagecolorallocatealpha($resized, 0, 0, 0, 127);
        imagefill($resized, 0, 0, $trans);
        imagecopyresampled($resized, $frame, 0, 0, 0, 0, $pic_width, $pic_height, imagesx($frame), imagesy($frame));
        imagedestroy($frame);

        if (!imagecopy($img, $resized, 0, 0, 0, 0, $pic_width, $pic_height)) {
            imagedestroy($resized);
            throw new Exception('Error applying frame to image.');
        }
        imagedestroy($resized);
    } catch (Exception $e) {
        return $sourceResource;
    }

    return $img;
}

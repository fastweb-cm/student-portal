<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Tell browser this is an image */
header('Content-Type: image/png');

/* Generate random captcha */
$random = rand(100, 999);
$_SESSION['captcha'] = $random;

/* Load background image */
$image = imagecreatefromjpeg(__DIR__ . '/images/captcha.jpg');

/* Text color */
$color = imagecolorallocate($image, 0, 0, 0);

/* Font path (VERY IMPORTANT) */
$font = __DIR__ . '/code.otf';

/* Write text */
imagettftext(
    $image,
    20,
    0,
    30,
    40,
    $color,
    $font,
    $random
);

/* Output image */
imagepng($image);
imagedestroy($image);
exit;

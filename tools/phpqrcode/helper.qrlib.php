<?php

function QRCodeImg($value, $fileid)
{
    //set it to writable location, a place for temp generated PNG files
    $PNG_TEMP_DIR = dirname(__FILE__).DIRECTORY_SEPARATOR.'temp'.DIRECTORY_SEPARATOR;

    //html PNG location prefix
    $PNG_WEB_DIR = 'tools/phpqrcode/temp/';

    include_once "qrlib.php";

    //ofcourse we need rights to create temp dir
    if (!file_exists($PNG_TEMP_DIR)) {
        mkdir($PNG_TEMP_DIR);
    }

    $errorCorrectionLevel = 'L';
    $matrixPointSize = min(max(4, 1), 10);

    $filename = $PNG_TEMP_DIR.$fileid.'.png';
    QRcode::png("$value", $filename, $errorCorrectionLevel, $matrixPointSize, 2);
    // benchmark
    //QRtools::timeBenchmark();


    echo '<img class="qrcodeimg" src="'.$PNG_WEB_DIR.basename($filename).'" />';
}

<?php
require_once 'vendor/autoload.php';

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

$options = new QROptions([
    'outputType' => QRCode::OUTPUT_IMAGE_PNG,
    'eccLevel'   => QRCode::ECC_L,
    'imageBase64' => false,
]);

$qrcode = new QRCode($options);
$qrcode->render('SAF_USER:123', 'qr_test_new.png');

echo "QR generado con nueva librería: qr_test_new.png";
?>
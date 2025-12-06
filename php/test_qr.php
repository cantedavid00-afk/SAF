<?php
require_once '../includes/phpqrcode/qrlib.php';

QRcode::png('SAF_USER:123', 'qr_test.png', QR_ECLEVEL_L, 10, 2);
echo "QR generado: qr_test.png";
?>
<?php
@require __DIR__ . '/../app/ThirdParty/dompdf/autoload.inc.php';
echo class_exists('\Dompdf\Dompdf') ? 'OK' : 'FAIL';

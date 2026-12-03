<?php
// Validasi implementasi SigV4 dengan contoh resmi dokumentasi AWS S3 (presigned URL).
// php tests/s3_signature_test.php
require __DIR__ . '/../src/S3.php';

$s3 = new S3('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', null, 'us-east-1', 'examplebucket');
$url = $s3->presign('test.txt', 86400, gmmktime(0, 0, 0, 5, 24, 2013));
$expected = 'aeeed9bbccd4d02ee5c0109b86d86835f995330da4c265957d157751f604d404';
if (str_ends_with($url, "X-Amz-Signature=$expected")) {
    echo "PASS: tanda tangan SigV4 cocok dengan vektor uji AWS\n";
    exit(0);
}
echo "FAIL\n$url\n";
exit(1);

<?php
// تشخيص فقط. احذف الملف بعد الاختبار.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/fusion.php';

echo 'fusion_enabled: ' . (fusion_enabled() ? 'true' : 'false') . PHP_EOL;
try {
    var_dump(fusion_check_password('invalid-test-user', 'wrong-test'));
} catch (Throwable $e) {
    echo 'ERROR: ' . $e->getMessage() . PHP_EOL;
}
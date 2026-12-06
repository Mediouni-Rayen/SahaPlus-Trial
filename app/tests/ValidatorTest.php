<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Models/Validator.php';

$tests = [
    'nom latin valide' => (new Validator())->name('name', 'Rayen Lakhal')->valid(),
    'nom arabe valide' => (new Validator())->name('name', 'محمد علي')->valid(),
    'nom avec chiffres refusé' => !(new Validator())->name('name', 'Rayen123')->valid(),
    'téléphone tunisien valide' => (new Validator())->phone('phone', '+216 25 123 456')->valid(),
    'faux téléphone refusé' => !(new Validator())->phone('phone', '........')->valid(),
    'code suivi valide' => (new Validator())->trackingCode('code', 'DON-A1B2C3D4')->valid(),
    'code suivi invalide refusé' => !(new Validator())->trackingCode('code', 'DON-123')->valid(),
    'quantité décimale refusée' => !(new Validator())->integerBetween('quantity', '1.5', 0, 1000, 'Quantité')->valid(),
    'date réelle valide' => (new Validator())->dateBetween('date', '2027-01-12', '2026-12-06', '2027-02-04')->valid(),
    'date impossible refusée' => !(new Validator())->dateBetween('date', '2027-02-31', '2026-12-06', '2027-02-04')->valid(),
];

$failed = 0;
foreach ($tests as $label => $passed) {
    echo ($passed ? '[OK] ' : '[ÉCHEC] ') . $label . PHP_EOL;
    if (!$passed) $failed++;
}
echo count($tests) . ' tests ; ' . $failed . ' échec(s).' . PHP_EOL;
exit($failed === 0 ? 0 : 1);

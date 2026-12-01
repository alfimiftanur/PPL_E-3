<?php

$all = ['PM', 'TL', 'ADMIN', 'COO', 'CTO', 'AM', 'TW', 'EMPLOYEE', 'SPECIALIST', 'CEO', 'CFO'];
$execs = ['ADMIN', 'COO', 'CTO'];
$readers = ['PM', 'TL', ...$execs, 'AM', 'CEO', 'CFO'];

return [
    'roles' => $all,
    'permissions' => [
        'plan.read' => $readers,
        'plan.write' => ['PM', ...$execs],
        'baseline.approve' => ['PM', ...$execs],
        'estimate.read' => ['PM', 'TL', ...$execs, 'CEO', 'CFO'],
        'estimate.write' => ['TL'],
        'resource.read' => ['PM', 'TL', ...$execs, 'CEO', 'CFO'],
        'resource.write' => ['PM', 'TL'],
        'raci.read' => $all,
        'kickoff.read' => $all,
        'kickoff.write' => ['PM'],
        'mom.read' => $readers,
        'mom.write' => ['PM'],
        // Usulan E-3 (konfirmasi final ke Kamal/Rafi): PM, ADMIN, COO, CTO
        'audit.read' => ['PM', ...$execs],
    ],
];

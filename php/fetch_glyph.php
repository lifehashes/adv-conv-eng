<?php
include_once __DIR__ . '/../../../priv/db_conf_laniakea.php';

header('Content-Type: application/json');

try {
    // Select a random registered binary string and battle name from GLYPHREG
    $stmt = $pdo->query("SELECT BIN, BATTLE_NAME, OWNER, ITERATIONS as GENERATIONS FROM GLYPHREG WHERE GRID_SIZE=16 AND HASHWAR=1 ORDER BY RAND() LIMIT 1");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($result && !empty($result['BIN'])) {
        echo json_encode([
            'success' => true,
            'bin' => $result['BIN'],
            'name' => $result['BATTLE_NAME'],
            'owner' => $result['OWNER'],
            'generations' => isset($result['GENERATIONS']) ? (int)$result['GENERATIONS'] : null
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'No database patterns registered.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
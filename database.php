<?php
// ==================== DATABASE FUNCTIONS ====================

function loadData($file) {
    if (!file_exists($file)) {
        file_put_contents($file, json_encode([]));
        return [];
    }
    $data = file_get_contents($file);
    return json_decode($data, true) ?: [];
}

function saveData($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

// ==================== INITIALIZE FILES ====================
function initializeFiles() {
    $files = ['users.json', 'accounts.json', 'codes.json', 'userState.json'];
    foreach ($files as $file) {
        if (!file_exists($file)) {
            file_put_contents($file, json_encode([]));
        }
    }
}

// Call this once
initializeFiles();
?>
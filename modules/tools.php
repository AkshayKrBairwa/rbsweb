<?php
require_once __DIR__ . '/../app/config.php';

function getToolsByServiceId($service_id) {
    $db = getDB();
    $stmt = $db->prepare("
        SELECT t.name, t.icon 
        FROM tools t
        INNER JOIN service_tools st ON t.id = st.tool_id
        WHERE st.service_id = ?
    ");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $tools = [];
    while ($row = $result->fetch_assoc()) {
        $tools[] = $row;
    }
    
    return $tools;
}

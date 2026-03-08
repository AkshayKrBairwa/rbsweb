<?php
require_once __DIR__ . '/../app/config.php';

function getPricingPlansByServiceId($service_id) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM pricing_plans WHERE service_id = ? ORDER BY plan_price ASC");
    $stmt->bind_param("i", $service_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $plans = [];
    while ($row = $result->fetch_assoc()) {
        $plans[] = $row;
    }
    
    return $plans;
}

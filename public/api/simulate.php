<?php
header('Content-Type: application/json; charset=utf-8');
require dirname(__DIR__) . '/_runtime.php';
try{$configFile=eging_config_file();}catch(Throwable $e){$configFile='';}
if(!is_file($configFile)){
    http_response_code(503);
    echo json_encode(['error'=>'service_unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}
try{
    eging_require_bootstrap();
}catch(Throwable $e){
    error_log('EGING simulate bootstrap error.');
    http_response_code(503);
    echo json_encode(['error'=>'service_unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = $_POST;
if (!$input) {
    $input = json_decode(file_get_contents('php://input'), true);
}
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid_request'], JSON_UNESCAPED_UNICODE);
    exit;
}
$allowed = [
    'season' => ['spring','autumn'],
    'field_type' => ['port','rock','surf'],
    'depth_band' => ['shallow','mid','deep'],
    'wind_band' => ['low','mid','strong'],
    'tide_phase' => ['rising','falling','slack'],
    'target_size' => ['small','medium','large'],
    'time_of_day' => ['dawn','day','dusk','night'],
];
foreach ($allowed as $key => $values) {
    if (!isset($input[$key]) || !in_array($input[$key], $values, true)) {
        http_response_code(422);
        echo json_encode(['error' => 'invalid_condition', 'field' => $key], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
$sql = "SELECT output, rationale
FROM simulator_rules
WHERE enabled = 1
AND (season IS NULL OR season = :season)
AND (field_type IS NULL OR field_type = :field_type)
AND (depth_band IS NULL OR depth_band = :depth_band)
AND (wind_band IS NULL OR wind_band = :wind_band)
AND current_band IS NULL
AND (tide_phase IS NULL OR tide_phase = :tide_phase)
AND (target_size IS NULL OR target_size = :target_size)
AND (time_of_day IS NULL OR time_of_day = :time_of_day)
ORDER BY priority ASC, id ASC
LIMIT 1";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':season' => $input['season'],
        ':field_type' => $input['field_type'],
        ':depth_band' => $input['depth_band'],
        ':wind_band' => $input['wind_band'],
        ':tide_phase' => $input['tide_phase'],
        ':target_size' => $input['target_size'],
        ':time_of_day' => $input['time_of_day'],
    ]);
    $row = $stmt->fetch();
} catch (Throwable $e) {
    error_log('EGING simulate query error.');
    http_response_code(503);
    echo json_encode(['error'=>'service_unavailable'], JSON_UNESCAPED_UNICODE);
    exit;
}
if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'no_rule'], JSON_UNESCAPED_UNICODE);
    exit;
}
$output = json_decode($row['output'], true);
$models = require dirname(__DIR__) . '/_comparison_egis.php';
$model = $output['model'] ?? null;
// Never infer a product from free-text recommendations or accept a URL from the DB.
$detail = is_string($model) && isset($models[$model])
    ? '/gear-compare-item.php?model=' . rawurlencode($model)
    : null;
echo json_encode([
    'output' => $output,
    'detail_url' => $detail,
    'rationale' => $row['rationale'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

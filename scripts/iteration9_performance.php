<?php
declare(strict_types=1);
// CLI only; read-only benchmark on the configured database.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/admin_usage_statistics.php';
$pdo = getDBConnection();
$queries = adminUsageQueries();
$base = 'SELECT s.scholarship_id, s.scholarship_name, s.official_url,
 s.national_or_state_local, s.award_amount_max, s.application_deadline,
 s.notes, p.provider_name, st.state_name FROM scholarships s
 JOIN providers p ON p.provider_id=s.provider_id LEFT JOIN states st ON st.state_id=s.state_id
 WHERE s.status=\'active\' AND (s.application_deadline IS NULL OR s.application_deadline >= CURRENT_DATE())';
$cases = ['Unfiltered' => [$base, []]];
foreach (['states'=>'state_id','fields_of_study'=>'field_id','grade_levels'=>'grade_id'] as $table=>$column) {
    $id = $pdo->query("SELECT MIN($column) FROM $table")->fetchColumn();
    if ($id === null || $id === false) continue;
    $condition = $table === 'states' ? "(s.state_id = ? OR s.national_or_state_local = 'National')" :
        ($table === 'fields_of_study' ? 'EXISTS (SELECT 1 FROM scholarship_fields f WHERE f.scholarship_id=s.scholarship_id AND f.field_id=?)' : 'EXISTS (SELECT 1 FROM scholarship_grades g WHERE g.scholarship_id=s.scholarship_id AND g.grade_id=?)');
    $cases[$table] = [$base . ' AND ' . $condition, [(int)$id]];
}
$work = [];
foreach ($queries as $name=>$sql) $work[$name] = [$sql, []];
foreach ($cases as $name=>[$sql,$params]) {
    $work[$name.' count'] = ['SELECT COUNT(*) FROM ('.$sql.') AS matches', $params];
    $work[$name.' page'] = [$sql.' ORDER BY s.application_deadline IS NULL, s.application_deadline ASC, s.scholarship_id ASC LIMIT 10', $params];
}
$report = ['timestamp'=>gmdate('c'), 'server'=>$pdo->getAttribute(PDO::ATTR_SERVER_VERSION), 'dataset'=>[], 'indexes'=>[], 'queries'=>[]];
foreach (['scholarships','users','saved_scholarships','search_log','scholarship_fields','scholarship_grades'] as $table) {
    $report['dataset'][$table] = (int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
    $report['indexes'][$table] = $pdo->query("SHOW INDEX FROM $table")->fetchAll();
}
foreach ($work as $name=>[$sql,$params]) {
    $explain=$pdo->prepare('EXPLAIN '.$sql); $explain->execute($params); $plan=$explain->fetchAll();
    $stmt=$pdo->prepare($sql); $times=[];
    for ($i=0;$i<21;$i++) {
        $start=hrtime(true); $stmt->execute($params); $rows=$stmt->fetchAll();
        if ($i>0) $times[]=(hrtime(true)-$start)/1e6;
    }
    sort($times);
    $report['queries'][$name]=['parameters'=>$params,'median_ms'=>($times[9]+$times[10])/2,'p95_ms'=>$times[18],'returned_rows'=>count($rows),'explain'=>$plan];
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;

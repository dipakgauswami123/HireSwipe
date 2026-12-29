<?php
/**
 * Debounced Paginated Job Search for Job Seeker "More jobs for you" (PDF E4-E6)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$seeker = require_seeker(true);
$seekerId = (int)$seeker['id'];
$q = trim((string)($_GET['q'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)app_config('pagination.per_page', 10);
$offset = ($page - 1) * $perPage;

$params = [$seekerId, $seekerId, $seekerId];
$where = 'j.is_deleted = 0
          AND e.is_deleted = 0
          AND e.user_id <> ?
          AND NOT EXISTS (SELECT 1 FROM job_swipes js WHERE js.job_seeker_id = ? AND js.job_id = j.id AND js.action = \'rejected\')
          AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_seeker_id = ? AND a.job_id = j.id AND a.applied = 1 AND a.is_deleted = 0)';
$params = [(int)$seeker['user_id'], $seekerId, $seekerId];

if ($q !== '') {
    $where .= ' AND (j.title LIKE ? OR e.company_name LIKE ? OR j.address LIKE ? OR j.job_type LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

$pdo = db();
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM jobs j JOIN employer_profiles e ON e.id = j.employer_id WHERE {$where}");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();

$sql = "SELECT j.id, j.title, j.description, j.employment_type, j.job_type, j.workplace_type,
               j.experience_required, j.salary, j.address, e.company_name, e.logo_path, i.name AS industry_name
        FROM jobs j
        JOIN employer_profiles e ON e.id = j.employer_id
        JOIN industries i ON i.id = e.industry_id
        WHERE {$where}
        ORDER BY j.created_at DESC, j.id DESC
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['logo_url'] = media_url($r['logo_path'], 'logo');
    $r['salary_fmt'] = format_salary($r['salary']);
}

json_response([
    'ok'       => true,
    'items'    => $rows,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $perPage,
    'has_more' => ($offset + count($rows)) < $total,
]);

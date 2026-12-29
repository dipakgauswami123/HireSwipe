<?php
/**
 * Debounced Paginated Candidate Search with Industry / Experience / Location Filters (PDF H2, H8)
 */
require_once __DIR__ . '/../includes/bootstrap.php';

$employer = require_employer(true);
$employerId = (int)$employer['id'];

$q = trim((string)($_GET['q'] ?? ''));
$industryId = (int)($_GET['industry_id'] ?? 0);
$minExp = ($_GET['min_exp'] ?? '') !== '' ? (int)$_GET['min_exp'] : null;
$location = trim((string)($_GET['location'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = (int)app_config('pagination.per_page', 10);
$offset = ($page - 1) * $perPage;

$where = 's.is_deleted = 0 AND s.user_id <> ?';
$params = [(int)$employer['user_id']];

if ($q !== '') {
    $where .= ' AND (s.full_name LIKE ? OR s.qualification LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like);
}
if ($industryId > 0) {
    $where .= ' AND EXISTS (SELECT 1 FROM job_seeker_industries jsi WHERE jsi.job_seeker_id = s.id AND jsi.industry_id = ?)';
    $params[] = $industryId;
}
if ($minExp !== null && $minExp >= 0) {
    $where .= ' AND s.experience_years >= ?';
    $params[] = $minExp;
}
if ($location !== '') {
    $where .= ' AND s.address LIKE ?';
    $params[] = '%' . $location . '%';
}

$pdo = db();
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM job_seeker_profiles s WHERE {$where}");
$cntStmt->execute($params);
$total = (int)$cntStmt->fetchColumn();

$sql = "SELECT s.id, s.full_name, s.age, s.address, s.qualification, s.experience_years,
               s.expected_salary, s.employment_type, s.profile_picture_path, s.cv_path,
               GROUP_CONCAT(DISTINCT i.name ORDER BY i.name SEPARATOR ', ') AS industries
        FROM job_seeker_profiles s
        LEFT JOIN job_seeker_industries jsi ON jsi.job_seeker_id = s.id
        LEFT JOIN industries i ON i.id = jsi.industry_id
        WHERE {$where}
        GROUP BY s.id
        ORDER BY s.created_at DESC, s.id DESC
        LIMIT {$perPage} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['avatar_url'] = media_url($r['profile_picture_path'], 'avatar');
    $r['salary_fmt'] = format_salary($r['expected_salary']);
    $r['cv_url'] = $r['cv_path'] ? url('employer/view-cv.php?seeker_id=' . (int)$r['id']) : null;
}

json_response([
    'ok'       => true,
    'items'    => $rows,
    'total'    => $total,
    'page'     => $page,
    'per_page' => $perPage,
    'has_more' => ($offset + count($rows)) < $total,
]);

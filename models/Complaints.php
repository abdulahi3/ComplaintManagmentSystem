<?php
declare(strict_types=1);

function model_user_dashboard(int $userId): array
{
    $counts = model_prepare("SELECT COUNT(*) total,SUM(status='pending') pending,SUM(status='in progress') progress,SUM(status='resolved') resolved FROM Complaints WHERE user_id=?");
    $counts->execute([$userId]);
    $recent = model_prepare('SELECT c.complaint_id,c.subject,c.status,c.created_at,ca.category_name FROM Complaints c JOIN Categories ca ON ca.category_id=c.category_id WHERE c.user_id=? ORDER BY c.created_at DESC LIMIT 5');
    $recent->execute([$userId]);
    return ['counts' => $counts->fetch(), 'recent' => $recent->fetchAll()];
}

function model_user_complaints(int $userId): array
{
    $statement = model_prepare('SELECT c.complaint_id,c.subject,c.status,c.created_at,c.updated_at,ca.category_name FROM Complaints c JOIN Categories ca ON ca.category_id=c.category_id WHERE c.user_id=? ORDER BY c.created_at DESC');
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function model_admin_dashboard(): array
{
    $counts = model_prepare("SELECT COUNT(*) total,SUM(status='pending') pending,SUM(status='in progress') progress,SUM(status='resolved') resolved,SUM(status='rejected') rejected FROM Complaints");
    $counts->execute();
    $users = model_prepare("SELECT COUNT(*) FROM Users WHERE user_type='user'");
    $users->execute();
    $recent = model_prepare('SELECT c.complaint_id,c.subject,c.status,c.created_at,u.first_name,u.last_name,ca.category_name FROM Complaints c JOIN Users u ON u.user_id=c.user_id JOIN Categories ca ON ca.category_id=c.category_id ORDER BY c.created_at DESC LIMIT 8');
    $recent->execute();
    return ['counts' => $counts->fetch(), 'users' => (int) $users->fetchColumn(), 'recent' => $recent->fetchAll()];
}

function model_admin_complaints(string $status): array
{
    $sql = 'SELECT c.complaint_id,c.subject,c.status,c.created_at,u.first_name,u.last_name,ca.category_name FROM Complaints c JOIN Users u ON u.user_id=c.user_id JOIN Categories ca ON ca.category_id=c.category_id';
    $params = [];
    if ($status !== '') {
        $sql .= ' WHERE c.status=?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY c.created_at DESC';
    $statement = model_prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function model_response_history(): array
{
    $statement = model_prepare('SELECT r.response_id,r.response_message,r.created_at,c.complaint_id,c.subject,u.first_name,u.last_name FROM Responses r JOIN Complaints c ON c.complaint_id=r.complaint_id JOIN Users u ON u.user_id=r.admin_id ORDER BY r.created_at DESC');
    $statement->execute();
    return $statement->fetchAll();
}

function model_complaint_detail(int $complaintId, array $user): ?array
{
    if ($user['user_type'] === 'admin') {
        $statement = model_prepare('SELECT c.*,ca.category_name,u.first_name,u.last_name,u.email,u.phone FROM Complaints c JOIN Categories ca ON ca.category_id=c.category_id JOIN Users u ON u.user_id=c.user_id WHERE c.complaint_id=?');
        $statement->execute([$complaintId]);
    } else {
        $statement = model_prepare('SELECT c.*,ca.category_name FROM Complaints c JOIN Categories ca ON ca.category_id=c.category_id WHERE c.complaint_id=? AND c.user_id=?');
        $statement->execute([$complaintId, $user['user_id']]);
    }
    $complaint = $statement->fetch();
    if (!$complaint) {
        return null;
    }
    $responses = model_prepare('SELECT r.response_message,r.created_at,u.first_name,u.last_name FROM Responses r JOIN Users u ON u.user_id=r.admin_id WHERE r.complaint_id=? ORDER BY r.created_at DESC');
    $responses->execute([$complaintId]);
    return ['complaint' => $complaint, 'responses' => $responses->fetchAll()];
}

function model_create_complaint(int $userId, int $categoryId, string $subject, string $description, ?string $image): void
{
    model_prepare('INSERT INTO Complaints (user_id,category_id,subject,description,image_path) VALUES (?,?,?,?,?)')
        ->execute([$userId, $categoryId, $subject, $description, $image]);
}

function model_update_complaint_status(int $complaintId, string $status): void
{
    model_prepare('UPDATE Complaints SET status=? WHERE complaint_id=?')->execute([$status, $complaintId]);
}

function model_complaint_exists(int $complaintId): bool
{
    $statement = model_prepare('SELECT complaint_id FROM Complaints WHERE complaint_id=?');
    $statement->execute([$complaintId]);
    return (bool) $statement->fetch();
}

function model_add_complaint_response(int $complaintId, int $adminId, string $message): void
{
    model_begin_transaction();
    model_prepare('INSERT INTO Responses (complaint_id,admin_id,response_message) VALUES (?,?,?)')
        ->execute([$complaintId, $adminId, $message]);
    model_prepare("UPDATE Complaints SET status='in progress' WHERE complaint_id=? AND status='pending'")
        ->execute([$complaintId]);
    model_commit();
}

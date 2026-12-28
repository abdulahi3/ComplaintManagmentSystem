<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['admin_dashboard', 'admin_complaints', 'response_history']);
switch ($action) {
    case 'admin_dashboard':
        api_admin_required();
        api_reply(true, '', model_admin_dashboard());
    case 'admin_complaints':
        api_admin_required();
        $status = api_input('status');
        $allowed = ['pending', 'in progress', 'resolved', 'rejected'];
        if ($status !== '' && !in_array($status, $allowed, true)) {
            api_reply(false, 'Select a valid complaint status.', null, 422);
        }
        api_reply(true, '', ['complaints' => model_admin_complaints($status)]);
    case 'response_history':
        api_admin_required();
        api_reply(true, '', ['responses' => model_response_history()]);
}

api_reply(false, 'Invalid action.', null, 400);

<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['complaint_detail', 'complaint_create', 'complaint_status', 'complaint_response']);
switch ($action) {
    case 'complaint_detail':
        $user = api_login_required();
        $id = api_id('complaint_id');
        $detail = model_complaint_detail($id, $user);
        if (!$detail) {
            api_reply(false, 'Complaint not found.', null, 404);
        }
        api_reply(true, '', $detail);
    case 'complaint_create':
        $user = api_regular_user_required();
        $categoryId = api_id('category_id');
        $subject = api_input('subject');
        $description = api_input('description');
        if (!$categoryId || !model_category_exists($categoryId)) {
            api_reply(false, 'Select a valid category.', null, 422);
        }
        if ($subject === '' || strlen($subject) > 150) {
            api_reply(false, 'Subject is required and must be at most 150 characters.', null, 422);
        }
        if ($description === '') {
            api_reply(false, 'Describe the issue.', null, 422);
        }
        $image = null;
        try {
            $image = save_upload('image', 'complaints');
            model_create_complaint((int) $user['user_id'], $categoryId, $subject, $description, $image);
        } catch (RuntimeException $exception) {
            if ($image) {
                delete_upload($image);
            }
            api_reply(false, $exception->getMessage(), null, 422);
        } catch (Throwable $exception) {
            if ($image) {
                delete_upload($image);
            }
            throw $exception;
        }
        api_reply(true, 'Your complaint has been submitted.', ['redirect' => 'user/my_complaints.php']);
    case 'complaint_status':
        api_admin_required();
        $id = api_id('complaint_id');
        $status = api_input('status');
        if (!in_array($status, ['pending', 'in progress', 'resolved', 'rejected'], true)) {
            api_reply(false, 'Select a valid complaint status.', null, 422);
        }
        model_update_complaint_status($id, $status);
        api_reply(true, 'Complaint status updated.');
    case 'complaint_response':
        $admin = api_admin_required();
        $id = api_id('complaint_id');
        $message = api_input('response_message');
        if ($message === '') {
            api_reply(false, 'Response message is required.', null, 422);
        }
        if (!$id || !model_complaint_exists($id)) {
            api_reply(false, 'Complaint not found.', null, 404);
        }
        model_add_complaint_response($id, (int) $admin['user_id'], $message);
        api_reply(true, 'Your response has been added.');
}

api_reply(false, 'Invalid action.', null, 400);

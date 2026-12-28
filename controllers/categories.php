<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['admin_categories', 'category_save', 'category_delete']);
switch ($action) {
    case 'admin_categories':
        api_admin_required();
        api_reply(true, '', ['categories' => model_admin_category_rows()]);
    case 'category_save':
        api_admin_required();
        $id = api_id('category_id');
        $name = api_input('category_name');
        $description = api_input('description');
        if ($name === '' || strlen($name) > 100) {
            api_reply(false, 'Category name is required and must be at most 100 characters.', null, 422);
        }
        try {
            model_save_category($id, $name, $description);
        } catch (DatabaseQueryException $exception) {
            if ($exception->getCode() === 1062) {
                api_reply(false, 'A category with that name already exists.', null, 409);
            }
            throw $exception;
        }
        api_reply(true, 'Category saved.');
    case 'category_delete':
        api_admin_required();
        $id = api_id('category_id');
        if (!$id) {
            api_reply(false, 'Select a valid category.', null, 422);
        }
        try {
            model_delete_category($id);
        } catch (DatabaseQueryException $exception) {
            if ($exception->getCode() === 1451) {
                api_reply(false, 'This category is used by complaints and cannot be deleted.', null, 409);
            }
            throw $exception;
        }
        api_reply(true, 'Category deleted.');
}

api_reply(false, 'Invalid action.', null, 400);

(function () {
    'use strict';

    var basePath = new URL(document.baseURI).pathname.replace(/\/$/, '');
    var apiRoutes = {
        bootstrap: 'session.php',
        login: 'auth.php',
        logout: 'auth.php',
        register: 'auth.php',
        forgot_password: 'auth.php',
        reset_validate: 'auth.php',
        reset_password: 'auth.php',
        user_dashboard: 'user.php',
        my_complaints: 'user.php',
        user_profile: 'user.php',
        profile_update: 'user.php',
        public_categories: 'public.php',
        admin_dashboard: 'admin.php',
        admin_complaints: 'admin.php',
        response_history: 'admin.php',
        admin_categories: 'categories.php',
        category_save: 'categories.php',
        category_delete: 'categories.php',
        admin_users: 'users.php',
        admin_user_get: 'users.php',
        admin_user_create: 'users.php',
        admin_user_update: 'users.php',
        admin_user_toggle: 'users.php',
        complaint_detail: 'complaints.php',
        complaint_create: 'complaints.php',
        complaint_status: 'complaints.php',
        complaint_response: 'complaints.php'
    };
    var csrfToken = '';
    var currentUser = null;

    function pageUrl(path) {
        return (basePath || '') + '/' + path.replace(/^\/+/, '');
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            }[character];
        });
    }

    async function request(action, values, skipCsrf) {
        var route = apiRoutes[action];
        if (!route) {
            throw new Error('The requested action is not available.');
        }
        var body = values instanceof FormData ? values : new FormData();
        if (!(values instanceof FormData)) {
            Object.keys(values || {}).forEach(function (key) {
                body.append(key, values[key] == null ? '' : String(values[key]));
            });
        }
        body.set('action', action);
        if (!skipCsrf) {
            body.set('csrf_token', csrfToken);
        }

        var response = await fetch(pageUrl('controllers/' + route), {
            method: 'POST',
            credentials: 'same-origin',
            body: body
        });
        var result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error('The server returned an invalid response.');
        }
        if (!response.ok || !result.status) {
            throw new Error(result.message || 'The request could not be completed.');
        }
        return result;
    }

    function showAlert(message, type) {
        var target = document.getElementById('alerts');
        if (!target) {
            return;
        }
        target.innerHTML = '<div class="alert alert-' + escapeHtml(type || 'error') + '" role="status">' +
            escapeHtml(message) + '</div>';
        target.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function showFlashes(flashes) {
        var target = document.getElementById('alerts');
        if (!target) {
            return;
        }
        target.innerHTML = (flashes || []).map(function (item) {
            if (item.type === 'welcome') {
                showWelcomePopup(item.message);
                return '';
            }
            return '<div class="alert alert-' + escapeHtml(item.type || 'success') + '" role="status">' +
                escapeHtml(item.message) + '</div>';
        }).join('');
    }

    function showWelcomePopup(message) {
        var popup = document.createElement('div');
        popup.className = 'welcome-popup';
        popup.setAttribute('role', 'status');
        popup.setAttribute('aria-live', 'polite');

        var text = document.createElement('span');
        text.textContent = message;
        var closeButton = document.createElement('button');
        closeButton.className = 'welcome-popup-close';
        closeButton.type = 'button';
        closeButton.setAttribute('aria-label', 'Close welcome message');
        closeButton.textContent = '×';
        closeButton.addEventListener('click', function () {
            popup.remove();
        });

        popup.appendChild(text);
        popup.appendChild(closeButton);
        document.body.appendChild(popup);
        window.setTimeout(function () {
            popup.remove();
        }, 6000);
    }

    function avatarIcon(sex) {
        if (sex === 'Female') {
            return '<svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 5c-9 0-14 7-14 16v8h5v-8c0-6 3-10 9-10s9 4 9 10v8h5v-8C38 12 33 5 24 5z"/><circle cx="24" cy="21" r="7.5"/><path d="M8 43c1-8 6-13 13-14l3 5 3-5c7 1 12 6 13 14v1H8z"/></svg>';
        }
        if (sex === 'Male') {
            return '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="16" r="8"/><path d="M8 42c1-9 7-14 16-14s15 5 16 14v2H8z"/></svg>';
        }
        return '<svg viewBox="0 0 48 48" aria-hidden="true"><circle cx="24" cy="16" r="8" fill="none" stroke="currentColor" stroke-width="4"/><path d="M8 42c1-9 7-14 16-14s15 5 16 14" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>';
    }

    function renderNavigation() {
        var header = document.querySelector('.site-header');
        var nav = document.getElementById('siteNav');
        var sidebar = document.getElementById('appSidebar');
        if (currentUser) {
            document.body.classList.add('authenticated-app');
            var admin = currentUser.user_type === 'admin';
            var items = admin
                ? [
                    ['Dashboard', 'admin/dashboard.php', '⌂'],
                    ['Manage users', 'admin/users.php', '♙'],
                    ['Manage complaints', 'admin/complaints.php', '▤'],
                    ['Manage categories', 'admin/categories.php', '▧'],
                    ['Responses', 'admin/responses.php', '↩']
                ]
                : [
                    ['Dashboard', 'user/dashboard.php', '⌂'],
                    ['Submit complaint', 'user/submit_complaint.php', '＋'],
                    ['My complaints', 'user/my_complaints.php', '▤'],
                    ['Profile', 'user/profile.php', '●']
                ];
            if (!sidebar) {
                sidebar = document.createElement('aside');
                sidebar.id = 'appSidebar';
                sidebar.className = 'app-sidebar';
                header.insertAdjacentElement('afterend', sidebar);
            }
            var currentPath = window.location.pathname.slice(basePath.length).replace(/^\/+/, '');
            sidebar.innerHTML = '<p class="sidebar-caption">' + (admin ? 'ADMIN MENU' : 'MY WORKSPACE') + '</p>' +
                '<nav aria-label="Main navigation">' + items.map(function (item) {
                    var active = currentPath === item[1]
                        || (item[1] === 'admin/complaints.php' && currentPath === 'admin/view_complaint.php')
                        || (item[1] === 'admin/users.php' && ['admin/add_user.php', 'admin/edit_user.php'].indexOf(currentPath) !== -1)
                        || (item[1] === 'user/my_complaints.php' && currentPath === 'user/view_complaint.php');
                    return '<a class="sidebar-link' + (active ? ' active' : '') + '" href="' + pageUrl(item[1]) + '">' +
                        '<span class="menu-icon" aria-hidden="true">' + item[2] + '</span><span>' +
                        escapeHtml(item[0]) + '</span></a>';
                }).join('') + '<button class="sidebar-link sidebar-logout" id="logoutButton" type="button">' +
                '<span class="menu-icon" aria-hidden="true">⇥</span><span>Sign out</span></button></nav>';
            var name = [currentUser.first_name, currentUser.last_name].filter(Boolean).join(' ');
            var avatarClass = currentUser.sex === 'Female'
                ? 'avatar-icon avatar-icon-female'
                : currentUser.sex === 'Male' ? 'avatar-icon avatar-icon-male' : 'avatar-icon';
            nav.innerHTML = '<div class="account-chip"><span class="' + avatarClass + '" aria-hidden="true">' +
                avatarIcon(currentUser.sex) + '</span><span class="account-details"><strong>' +
                escapeHtml(name || currentUser.username) +
                '</strong><small>' + (admin ? 'Administrator' : 'Account') +
                '</small></span><span class="account-chevron" aria-hidden="true">⌄</span></div>';
        } else {
            document.body.classList.remove('authenticated-app');
            if (sidebar) {
                sidebar.remove();
            }
            nav.innerHTML = '<a href="' + pageUrl('index.php') + '">Home</a>' +
                '<a href="' + pageUrl('auth/login.php') + '">Login</a>' +
                '<a href="' + pageUrl('auth/register.php') + '">Register</a>';
        }
        var logoutButton = document.getElementById('logoutButton');
        if (logoutButton) {
            logoutButton.addEventListener('click', signOut);
        }
    }

    function statusBadge(status) {
        var safeStatus = String(status || '');
        return '<span class="badge badge-' + escapeHtml(safeStatus.replace(/ /g, '-')) + '">' +
            escapeHtml(safeStatus.charAt(0).toUpperCase() + safeStatus.slice(1)) + '</span>';
    }

    function emptyRow(columns, message) {
        return '<tr><td colspan="' + columns + '" class="empty-state">' + escapeHtml(message) + '</td></tr>';
    }

    function requireUser(adminOnly, regularOnly) {
        if (!currentUser) {
            window.location.replace(pageUrl('auth/login.php'));
            return false;
        }
        if (adminOnly && currentUser.user_type !== 'admin') {
            document.querySelector('main.container').innerHTML =
                '<div id="alerts"></div><section class="content-card"><h1>Access denied</h1>' +
                '<p>You do not have permission to access this page.</p></section>';
            return false;
        }
        if (regularOnly && currentUser.user_type !== 'user') {
            window.location.replace(pageUrl('admin/dashboard.php'));
            return false;
        }
        return true;
    }

    function setValue(name, value) {
        var field = document.querySelector('[name="' + name + '"]');
        if (field) {
            field.value = value == null ? '' : value;
        }
    }

    function bindForm(formId, action, onSuccess) {
        var form = document.getElementById(formId);
        if (!form || form.dataset.bound === 'true') {
            return;
        }
        form.dataset.bound = 'true';
        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            var button = form.querySelector('button[type="submit"],button:not([type])');
            if (button) {
                button.disabled = true;
            }
            try {
                var result = await request(action, new FormData(form));
                if (onSuccess) {
                    await onSuccess(result, form);
                }
            } catch (error) {
                showAlert(error.message, 'error');
            } finally {
                if (button && document.body.contains(button)) {
                    button.disabled = false;
                }
            }
        });
    }

    function renderLogin() {
        bindForm('loginForm', 'login', function (result) {
            window.location.href = pageUrl(result.data.redirect);
        });
    }

    function renderRegister() {
        bindForm('registerForm', 'register', function (result) {
            try {
                sessionStorage.setItem('registration_message', result.message);
            } catch (error) {
                // Continue to sign-in if browser storage is unavailable.
            }
            window.location.href = pageUrl('auth/login.php');
        });
    }

    function renderForgotPassword() {
        bindForm('forgotForm', 'forgot_password', function (result) {
            showAlert(result.message, 'success');
        });
    }

    async function renderResetPassword() {
        var token = new URL(window.location.href).searchParams.get('token') || '';
        var validation = await request('reset_validate', { token: token }, true);
        if (!validation.data.valid) {
            document.getElementById('resetInvalid').hidden = false;
            return;
        }
        document.getElementById('resetToken').value = token;
        document.getElementById('resetValid').hidden = false;
        bindForm('resetForm', 'reset_password', function (result) {
            window.location.href = pageUrl(result.data.redirect);
        });
    }

    async function renderUserDashboard() {
        if (!requireUser(false, true)) {
            return;
        }
        var result = await request('user_dashboard');
        var counts = result.data.counts || {};
        document.getElementById('userFirstName').textContent = currentUser.first_name;
        ['total', 'pending', 'progress', 'resolved'].forEach(function (key) {
            document.querySelector('[data-count="' + key + '"]').textContent = Number(counts[key] || 0);
        });
        var rows = result.data.recent.map(function (item) {
            return '<tr><td><a href="' + pageUrl('user/view_complaint.php?id=' + Number(item.complaint_id)) + '">' +
                escapeHtml(item.subject) + '</a></td><td>' + escapeHtml(item.category_name) + '</td><td>' +
                statusBadge(item.status) + '</td><td>' + escapeHtml(item.created_at) + '</td></tr>';
        }).join('');
        document.getElementById('recentComplaints').innerHTML = rows ||
            emptyRow(4, 'You have not submitted any complaints yet.');
    }

    async function renderMyComplaints() {
        if (!requireUser(false, true)) {
            return;
        }
        var result = await request('my_complaints');
        var rows = result.data.complaints.map(function (item) {
            return '<tr><td>' + escapeHtml(item.subject) + '</td><td>' + escapeHtml(item.category_name) + '</td><td>' +
                statusBadge(item.status) + '</td><td>' + escapeHtml(item.created_at) + '</td><td><a href="' +
                pageUrl('user/view_complaint.php?id=' + Number(item.complaint_id)) + '">View</a></td></tr>';
        }).join('');
        document.getElementById('complaintRows').innerHTML = rows ||
            emptyRow(5, 'No complaints have been submitted.');
    }

    async function renderComplaintForm() {
        if (!requireUser(false, true)) {
            return;
        }
        var result = await request('public_categories');
        var options = result.data.categories.map(function (category) {
            return '<option value="' + Number(category.category_id) + '">' +
                escapeHtml(category.category_name) + '</option>';
        }).join('');
        document.getElementById('categoryId').insertAdjacentHTML('beforeend', options);
        bindForm('complaintForm', 'complaint_create', function (result) {
            window.location.href = pageUrl(result.data.redirect);
        });
    }

    function renderResponseHistory(responses) {
        if (!responses.length) {
            return '<p class="muted">There are no updates yet.</p>';
        }
        return responses.map(function (response) {
            return '<article class="response"><div class="section-heading"><strong>' +
                escapeHtml(response.first_name + ' ' + response.last_name) + '</strong><time>' +
                escapeHtml(response.created_at) + '</time></div><p class="preserve-lines">' +
                escapeHtml(response.response_message) + '</p></article>';
        }).join('');
    }

    async function renderComplaintDetail(adminView) {
        if (!requireUser(adminView, !adminView)) {
            return;
        }
        var id = new URL(window.location.href).searchParams.get('id') || '';
        var result = await request('complaint_detail', { complaint_id: id });
        var complaint = result.data.complaint;
        document.getElementById('complaintSubject').textContent = complaint.subject;
        document.getElementById('complaintStatus').innerHTML = statusBadge(complaint.status);
        document.getElementById('complaintCategory').textContent = complaint.category_name;
        document.getElementById('complaintCreated').textContent = complaint.created_at;
        document.getElementById('complaintUpdated').textContent = complaint.updated_at;
        document.getElementById('complaintDescription').textContent = complaint.description;
        if (adminView) {
            document.getElementById('complaintUser').textContent =
                complaint.first_name + ' ' + complaint.last_name + ' (' + complaint.email + ', ' + complaint.phone + ')';
            setValue('status', complaint.status);
            setValue('complaint_id', complaint.complaint_id);
            bindForm('statusForm', 'complaint_status', async function (response) {
                showAlert(response.message, 'success');
                await renderComplaintDetail(true);
            });
            bindForm('responseForm', 'complaint_response', async function (response, form) {
                showAlert(response.message, 'success');
                form.reset();
                await renderComplaintDetail(true);
            });
        }
        if (complaint.image_path && /^uploads\/complaints\/[a-f0-9]{32}\.(jpg|png|gif|webp)$/i.test(complaint.image_path)) {
            document.getElementById('complaintImage').innerHTML =
                '<p><a href="' + pageUrl(complaint.image_path) + '" target="_blank" rel="noopener">View attached photo</a></p>';
        }
        document.querySelectorAll('#statusForm [name="complaint_id"],#responseForm [name="complaint_id"]').forEach(function (field) {
            field.value = complaint.complaint_id;
        });
        document.getElementById('responseHistory').innerHTML = renderResponseHistory(result.data.responses);
    }

    async function renderProfile() {
        if (!requireUser(false, true)) {
            return;
        }
        var result = await request('user_profile');
        var user = result.data.user;
        ['first_name', 'last_name', 'sex', 'email', 'phone', 'username'].forEach(function (key) {
            setValue(key, user[key]);
        });
        var picture = user.profile_picture && /^uploads\/profiles\/[a-f0-9]{32}\.(jpg|png|gif|webp)$/i.test(user.profile_picture)
            ? '<img class="avatar" src="' + pageUrl(user.profile_picture) + '" alt="Current profile picture">'
            : '';
        document.getElementById('profilePicture').innerHTML = picture;
        bindForm('profileForm', 'profile_update', async function (response) {
            showAlert(response.message, 'success');
            await renderProfile();
        });
    }

    async function renderAdminDashboard() {
        if (!requireUser(true, false)) {
            return;
        }
        var result = await request('admin_dashboard');
        var counts = result.data.counts || {};
        var cards = [
            ['All complaints', counts.total],
            ['Pending', counts.pending],
            ['In progress', counts.progress],
            ['Resolved', counts.resolved],
            ['Rejected', counts.rejected],
            ['Registered users', result.data.users]
        ].map(function (item) {
            return '<div class="stat-card"><span>' + escapeHtml(item[0]) + '</span><strong>' +
                Number(item[1] || 0) + '</strong></div>';
        }).join('');
        document.getElementById('adminStats').innerHTML = cards;
        var chart = document.getElementById('complaintChart');
        if (chart) {
            var chartValues = [
                ['Pending', Number(counts.pending || 0), 'pending'],
                ['In progress', Number(counts.progress || 0), 'progress'],
                ['Resolved', Number(counts.resolved || 0), 'resolved'],
                ['Rejected', Number(counts.rejected || 0), 'rejected']
            ];
            var maximum = Math.max.apply(null, chartValues.map(function (item) { return item[1]; })) || 1;
            chart.innerHTML = chartValues.map(function (item) {
                var height = Math.max(8, Math.round(item[1] / maximum * 100));
                return '<div class="chart-column"><strong>' + item[1] + '</strong><div class="chart-track">' +
                    '<span class="chart-bar chart-bar-' + item[2] + '" style="height:' + height + '%"></span>' +
                    '</div><small>' + item[0] + '</small></div>';
            }).join('');
        }
        var rows = result.data.recent.map(function (item) {
            return '<tr><td><a href="' + pageUrl('admin/view_complaint.php?id=' + Number(item.complaint_id)) + '">' +
                escapeHtml(item.subject) + '</a></td><td>' + escapeHtml(item.first_name + ' ' + item.last_name) +
                '</td><td>' + escapeHtml(item.category_name) + '</td><td>' + statusBadge(item.status) +
                '</td><td>' + escapeHtml(item.created_at) + '</td></tr>';
        }).join('');
        document.getElementById('recentComplaints').innerHTML = rows ||
            emptyRow(5, 'No complaints have been submitted yet.');
    }

    async function renderCategories() {
        if (!requireUser(true, false)) {
            return;
        }
        var result = await request('admin_categories');
        var editId = Number(new URL(window.location.href).searchParams.get('edit') || 0);
        var editing = result.data.categories.find(function (item) {
            return Number(item.category_id) === editId;
        }) || null;
        var rows = result.data.categories.map(function (category) {
            return '<tr><td>' + escapeHtml(category.category_name) + '</td><td>' +
                escapeHtml(category.description) + '</td><td>' + Number(category.complaint_count) +
                '</td><td class="actions"><a href="' + pageUrl('admin/categories.php?edit=' + Number(category.category_id)) +
                '">Edit</a> <button class="link-button delete-category" data-id="' +
                Number(category.category_id) + '" type="button">Delete</button></td></tr>';
        }).join('');
        document.getElementById('categoryRows').innerHTML = rows ||
            emptyRow(4, 'No categories are available.');
        if (editing) {
            document.getElementById('categoryFormHeading').textContent = 'Edit category';
            document.getElementById('categorySubmit').textContent = 'Save changes';
            document.getElementById('cancelCategoryEdit').hidden = false;
            setValue('category_id', editing.category_id);
            setValue('category_name', editing.category_name);
            setValue('description', editing.description);
        }
        bindForm('categoryForm', 'category_save', function () {
            window.location.href = pageUrl('admin/categories.php');
        });
        document.querySelectorAll('.delete-category').forEach(function (button) {
            button.addEventListener('click', async function () {
                if (!window.confirm('Delete this category?')) {
                    return;
                }
                try {
                    var response = await request('category_delete', { category_id: this.dataset.id });
                    showAlert(response.message, 'success');
                    await renderCategories();
                } catch (error) {
                    showAlert(error.message, 'error');
                }
            });
        });
    }

    async function renderAdminUsers() {
        if (!requireUser(true, false)) {
            return;
        }
        var result = await request('admin_users');
        var rows = result.data.users.map(function (user) {
            var action = user.user_status === 'active' ? 'Deactivate' : 'Activate';
            return '<tr><td>' + escapeHtml(user.first_name + ' ' + user.last_name) + '</td><td>' +
                escapeHtml(user.username) + '</td><td>' + escapeHtml(user.email) + '</td><td>' +
                escapeHtml(user.user_type) + '</td><td>' + escapeHtml(user.user_status) + '</td><td>' +
                escapeHtml(user.created_at) + '</td><td class="actions"><a href="' +
                pageUrl('admin/edit_user.php?id=' + Number(user.user_id)) + '">Edit</a> ' +
                '<button class="link-button toggle-user" data-id="' + Number(user.user_id) +
                '" data-action="' + action + '" type="button">' + action + '</button></td></tr>';
        }).join('');
        document.getElementById('userRows').innerHTML = rows || emptyRow(7, 'No user accounts found.');
        document.querySelectorAll('.toggle-user').forEach(function (button) {
            button.addEventListener('click', async function () {
                if (!window.confirm(this.dataset.action + ' this account?')) {
                    return;
                }
                try {
                    var response = await request('admin_user_toggle', { user_id: this.dataset.id });
                    showAlert(response.message, 'success');
                    await renderAdminUsers();
                } catch (error) {
                    showAlert(error.message, 'error');
                }
            });
        });
    }

    async function renderAdminUserForm(creating) {
        if (!requireUser(true, false)) {
            return;
        }
        if (!creating) {
            var id = new URL(window.location.href).searchParams.get('id') || '';
            var result = await request('admin_user_get', { user_id: id });
            var user = result.data.user;
            ['user_id', 'first_name', 'last_name', 'sex', 'username', 'email', 'phone', 'user_type', 'user_status']
                .forEach(function (key) {
                    setValue(key, user[key]);
                });
            document.getElementById('editUserHeading').textContent = 'Edit user: ' + user.username;
        }
        bindForm('adminUserForm', creating ? 'admin_user_create' : 'admin_user_update', function () {
            window.location.href = pageUrl('admin/users.php');
        });
    }

    async function renderAdminComplaints() {
        if (!requireUser(true, false)) {
            return;
        }
        var currentUrl = new URL(window.location.href);
        var status = currentUrl.searchParams.get('status') || '';
        var result = await request('admin_complaints', { status: status });
        setValue('status', status);
        var rows = result.data.complaints.map(function (item) {
            return '<tr><td>' + escapeHtml(item.subject) + '</td><td>' +
                escapeHtml(item.first_name + ' ' + item.last_name) + '</td><td>' +
                escapeHtml(item.category_name) + '</td><td>' + statusBadge(item.status) +
                '</td><td>' + escapeHtml(item.created_at) + '</td><td><a href="' +
                pageUrl('admin/view_complaint.php?id=' + Number(item.complaint_id)) + '">Manage</a></td></tr>';
        }).join('');
        document.getElementById('complaintRows').innerHTML = rows ||
            emptyRow(6, 'No complaints match this filter.');
        document.getElementById('complaintFilter').addEventListener('submit', function (event) {
            event.preventDefault();
            var selected = new FormData(this).get('status') || '';
            window.location.href = pageUrl('admin/complaints.php') +
                (selected ? '?status=' + encodeURIComponent(selected) : '');
        });
    }

    async function renderResponseHistoryPage() {
        if (!requireUser(true, false)) {
            return;
        }
        var result = await request('response_history');
        var rows = result.data.responses.map(function (response) {
            var message = response.response_message.length > 130
                ? response.response_message.substring(0, 127) + '...'
                : response.response_message;
            return '<tr><td><a href="' + pageUrl('admin/view_complaint.php?id=' + Number(response.complaint_id)) +
                '">' + escapeHtml(response.subject) + '</a></td><td>' + escapeHtml(message) +
                '</td><td>' + escapeHtml(response.first_name + ' ' + response.last_name) +
                '</td><td>' + escapeHtml(response.created_at) + '</td></tr>';
        }).join('');
        document.getElementById('responseRows').innerHTML = rows ||
            emptyRow(4, 'No responses have been sent yet.');
    }

    async function signOut() {
        try {
            var result = await request('logout', {});
            window.location.href = pageUrl(result.data.redirect);
        } catch (error) {
            showAlert(error.message, 'error');
        }
    }

    async function renderRoute() {
        var path = window.location.pathname.slice(basePath.length).replace(/^\/+/, '');
        if (!path || path === 'index.php') {
            if (currentUser) {
                window.location.replace(pageUrl(currentUser.user_type === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
                return;
            }
            return;
        }
        if (path === 'auth/login.php') {
            if (currentUser) {
                window.location.replace(pageUrl(currentUser.user_type === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
                return;
            }
            var registrationMessage = '';
            try {
                registrationMessage = sessionStorage.getItem('registration_message') || '';
                sessionStorage.removeItem('registration_message');
            } catch (error) {
                registrationMessage = '';
            }
            if (registrationMessage) {
                showAlert(registrationMessage, 'success');
            }
            return renderLogin();
        }
        if (path === 'auth/register.php') {
            if (currentUser) {
                window.location.replace(pageUrl(currentUser.user_type === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php'));
                return;
            }
            return renderRegister();
        }
        if (path === 'auth/forgot_password.php') {
            return renderForgotPassword();
        }
        if (path === 'auth/reset_password.php') {
            return renderResetPassword();
        }
        if (path === 'auth/logout.php') {
            return signOut();
        }
        if (path === 'user/dashboard.php') {
            return renderUserDashboard();
        }
        if (path === 'user/my_complaints.php') {
            return renderMyComplaints();
        }
        if (path === 'user/submit_complaint.php') {
            return renderComplaintForm();
        }
        if (path === 'user/profile.php') {
            return renderProfile();
        }
        if (path === 'user/view_complaint.php') {
            return renderComplaintDetail(false);
        }
        if (path === 'admin/dashboard.php') {
            return renderAdminDashboard();
        }
        if (path === 'admin/users.php' || path === 'admin/delete_user.php') {
            return renderAdminUsers();
        }
        if (path === 'admin/add_user.php') {
            return renderAdminUserForm(true);
        }
        if (path === 'admin/edit_user.php') {
            return renderAdminUserForm(false);
        }
        if (path === 'admin/categories.php') {
            return renderCategories();
        }
        if (path === 'admin/complaints.php') {
            return renderAdminComplaints();
        }
        if (path === 'admin/view_complaint.php') {
            return renderComplaintDetail(true);
        }
        if (path === 'admin/responses.php') {
            return renderResponseHistoryPage();
        }
    }

    request('bootstrap', {}, true).then(function (result) {
        currentUser = result.data.user;
        csrfToken = result.data.csrf_token;
        renderNavigation();
        showFlashes(result.data.flashes || []);
        return renderRoute();
    }).catch(function (error) {
        showAlert(error.message || 'Could not load the application.', 'error');
    });
}());

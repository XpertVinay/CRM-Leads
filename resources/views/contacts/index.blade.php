@extends('layouts.crm')

@section('title', __('Contacts') . ' — ' . config('app.name', 'RELXCRM'))

@section('content')
    <div class="crm-page-header">
        <div>
            <h1 class="crm-page-title">{{ __('Contacts') }}</h1>
            <p class="crm-muted" style="margin:0;">{{ __('People you sell to—both individual B2C buyers and decision-makers linked to B2B company accounts.') }}</p>
        </div>
        <button type="button" class="crm-btn crm-btn-primary" onclick="CRM.modal('create-contact-modal')">+ {{ __('New Contact') }}</button>
    </div>

    <div class="crm-card">
        <div class="crm-toolbar">
            <input type="text" id="contact-search" class="crm-input" placeholder="Search contacts..."
                style="max-width:300px;">
        </div>
        <div class="crm-table-wrap">
            <table class="crm-table" id="contacts-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Account</th>
                        <th>Preferred Channel</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="contacts-tbody"></tbody>
            </table>
        </div>
    </div>

    <!-- Create Contact Modal -->
    <div id="create-contact-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-modal-header">
                <h2>New Contact</h2>
                <button class="crm-modal-close" onclick="CRM.closeModal('create-contact-modal')">&times;</button>
            </div>
            <form id="create-contact-form" onsubmit="return CRM.submitContactForm(event)">
                <div class="crm-form-row">
                    <div class="crm-form-group">
                        <label for="contact-first-name">First Name *</label>
                        <input type="text" id="contact-first-name" name="first_name" required class="crm-input">
                    </div>
                    <div class="crm-form-group">
                        <label for="contact-last-name">Last Name</label>
                        <input type="text" id="contact-last-name" name="last_name" class="crm-input">
                    </div>
                </div>
                <div class="crm-form-group">
                    <label for="contact-email">Email</label>
                    <input type="email" id="contact-email" name="email" class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label for="contact-phone">Phone</label>
                    <input type="text" id="contact-phone" name="phone" class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label class="crm-label" for="contact-account">{{ __('Company / Account (Optional)') }}</label>
                    <select id="contact-account" name="account_id" class="crm-select">
                        <option value="">{{ __('-- Standalone Individual (B2C) --') }}</option>
                        @foreach(($accounts ?? collect()) as $account)
                            <option value="{{ $account->id }}">{{ $account->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="crm-form-group">
                    <label for="contact-job-title">Job Title</label>
                    <input type="text" id="contact-job-title" name="job_title" class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label for="contact-channel">Preferred Channel</label>
                    <select id="contact-channel" name="preferred_channel" class="crm-select">
                        <option value="email">Email</option>
                        <option value="phone">Phone</option>
                        <option value="whatsapp">WhatsApp</option>
                    </select>
                </div>
                <div class="crm-modal-footer">
                    <button type="button" class="crm-btn crm-btn-secondary"
                        onclick="CRM.closeModal('create-contact-modal')">Cancel</button>
                    <button type="submit" class="crm-btn crm-btn-primary">Create Contact</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Contact Modal -->
    <div id="edit-contact-modal" class="crm-modal-backdrop">
        <div class="crm-modal">
            <div class="crm-modal-header">
                <h2>Edit Contact</h2>
                <button class="crm-modal-close" onclick="CRM.closeModal('edit-contact-modal')">&times;</button>
            </div>
            <form id="edit-contact-form" onsubmit="return CRM.submitEditContactForm(event)">
                <input type="hidden" id="edit-contact-id">
                <div class="crm-form-row">
                    <div class="crm-form-group">
                        <label for="edit-contact-first-name">First Name *</label>
                        <input type="text" id="edit-contact-first-name" name="first_name" required class="crm-input">
                    </div>
                    <div class="crm-form-group">
                        <label for="edit-contact-last-name">Last Name</label>
                        <input type="text" id="edit-contact-last-name" name="last_name" class="crm-input">
                    </div>
                </div>
                <div class="crm-form-group">
                    <label for="edit-contact-email">Email</label>
                    <input type="email" id="edit-contact-email" name="email" class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label for="edit-contact-phone">Phone</label>
                    <input type="text" id="edit-contact-phone" name="phone" class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label for="edit-contact-job-title">Job Title</label>
                    <input type="text" id="edit-contact-job-title" name="job_title" class="crm-input">
                </div>
                <div class="crm-form-group">
                    <label for="edit-contact-channel">Preferred Channel</label>
                    <select id="edit-contact-channel" name="preferred_channel" class="crm-select">
                        <option value="email">Email</option>
                        <option value="phone">Phone</option>
                        <option value="whatsapp">WhatsApp</option>
                    </select>
                </div>
                <div class="crm-modal-footer">
                    <button type="button" class="crm-btn crm-btn-secondary"
                        onclick="CRM.closeModal('edit-contact-modal')">Cancel</button>
                    <button type="submit" class="crm-btn crm-btn-primary">Save</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            CRM.loadContacts = function (search) {
                $.get('{{ route("ajax.contacts.index") }}', { search: search || '' }, function (resp) {
                    var tbody = $('#contacts-tbody');
                    tbody.empty();
                    var esc = CRM.escapeHtml;
                    (resp.data || []).forEach(function (c) {
                        var fullName = (c.first_name + ' ' + (c.last_name || '')).trim();
                        var $row = $('<tr></tr>');
                        $row.append('<td><a href="/contacts/' + encodeURIComponent(c.id) + '">' + esc(fullName) + '</a></td>');
                        $row.append('<td>' + esc(c.email || '—') + '</td>');
                        $row.append('<td>' + esc(c.phone || '—') + '</td>');
                        $row.append('<td>' + esc(c.account ? c.account.name : '—') + '</td>');
                        $row.append('<td>' + esc(c.preferred_channel || 'email') + '</td>');
                        $row.append('<td>' + esc(c.created_at ? new Date(c.created_at).toLocaleDateString() : '') + '</td>');
                        var $actions = $('<td></td>');
                        var $editBtn = $('<button type="button" class="crm-btn crm-btn-secondary crm-btn-sm">Edit</button>').on('click', function () {
                            CRM.openEditContact(c);
                        });
                        var $delBtn = $('<button type="button" class="crm-btn crm-btn-danger crm-btn-sm">Delete</button>').on('click', function () {
                            CRM.deleteContact(c.id);
                        });
                        $actions.append($editBtn).append(' ').append($delBtn);
                        $row.append($actions);
                        tbody.append($row);
                    });
                });
            };

            CRM.submitContactForm = function (e) {
                e.preventDefault();
                var form = document.getElementById('create-contact-form');
                var data = {
                    first_name: form.querySelector('[name=first_name]').value,
                    last_name: form.querySelector('[name=last_name]').value || null,
                    email: form.querySelector('[name=email]').value || null,
                    phone: form.querySelector('[name=phone]').value || null,
                    account_id: form.querySelector('[name=account_id]').value || null,
                    job_title: form.querySelector('[name=job_title]').value || null,
                    preferred_channel: form.querySelector('[name=preferred_channel]').value
                };
                $.ajax({
                    url: '{{ route("ajax.contacts.store") }}',
                    method: 'POST',
                    data: JSON.stringify(data),
                    contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () {
                        CRM.closeModal('create-contact-modal');
                        form.reset();
                        CRM.flash('Contact created.', 'success');
                        CRM.loadContacts();
                    },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || 'Error.', 'error'); }
                });
                return false;
            };

            CRM.openEditContact = function (c) {
                document.getElementById('edit-contact-id').value = c.id;
                document.getElementById('edit-contact-first-name').value = c.first_name || '';
                document.getElementById('edit-contact-last-name').value = c.last_name || '';
                document.getElementById('edit-contact-email').value = c.email || '';
                document.getElementById('edit-contact-phone').value = c.phone || '';
                document.getElementById('edit-contact-job-title').value = c.job_title || '';
                document.getElementById('edit-contact-channel').value = c.preferred_channel || 'email';
                CRM.modal('edit-contact-modal');
            };

            CRM.submitEditContactForm = function (e) {
                e.preventDefault();
                var id = document.getElementById('edit-contact-id').value;
                var form = document.getElementById('edit-contact-form');
                $.ajax({
                    url: '/ajax/contacts/' + id,
                    method: 'PATCH',
                    data: JSON.stringify({
                        first_name: form.querySelector('[name=first_name]').value,
                        last_name: form.querySelector('[name=last_name]').value || null,
                        email: form.querySelector('[name=email]').value || null,
                        phone: form.querySelector('[name=phone]').value || null,
                        job_title: form.querySelector('[name=job_title]').value || null,
                        preferred_channel: form.querySelector('[name=preferred_channel]').value
                    }),
                    contentType: 'application/json',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () {
                        CRM.closeModal('edit-contact-modal');
                        CRM.flash('Contact updated.', 'success');
                        CRM.loadContacts();
                    },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || 'Error.', 'error'); }
                });
                return false;
            };

            CRM.deleteContact = function (id) {
                if (!confirm('Delete this contact?')) return;
                $.ajax({
                    url: '/ajax/contacts/' + id,
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content') },
                    success: function () {
                        CRM.flash('Contact deleted.', 'success');
                        CRM.loadContacts();
                    },
                    error: function (xhr) { CRM.flash(xhr.responseJSON?.message || 'Error.', 'error'); }
                });
            };

            $(function () {
                CRM.loadContacts();
                var debounce;
                $('#contact-search').on('input', function () {
                    clearTimeout(debounce);
                    var val = $(this).val();
                    debounce = setTimeout(function () { CRM.loadContacts(val); }, 300);
                });
            });
        </script>
    @endpush
@endsection
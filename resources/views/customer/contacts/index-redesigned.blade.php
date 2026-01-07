@extends('layouts.nexus-design-system')

@section('title', 'Contact Management')

@section('extra-css')
<style>
    /* Contact Cards */
    .contacts-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
    }

    .contact-card {
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 1.5rem;
        background: var(--nexus-background-color);
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
        cursor: pointer;
        position: relative;
    }

    .contact-card:hover {
        transform: translateY(-2px);
        box-shadow: var(--nexus-shadow-lg);
        border-color: var(--nexus-primary-light);
    }

    .contact-card.selected {
        border-color: var(--nexus-primary);
        background: var(--nexus-primary-light);
    }

    .contact-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--nexus-primary);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 600;
        font-size: 1.125rem;
        margin-bottom: 1rem;
    }

    .contact-name {
        font-weight: 600;
        color: var(--nexus-text-color);
        margin-bottom: 0.5rem;
        font-size: 1.125rem;
    }

    .contact-number {
        color: var(--nexus-primary);
        font-weight: 500;
        margin-bottom: 0.5rem;
    }

    .contact-details {
        color: var(--nexus-text-muted);
        font-size: 0.875rem;
        line-height: 1.4;
    }

    .contact-actions {
        position: absolute;
        top: 1rem;
        right: 1rem;
        opacity: 0;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
    }

    .contact-card:hover .contact-actions {
        opacity: 1;
    }

    /* Search and filters */
    .contacts-toolbar {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .search-container {
        position: relative;
    }

    .search-input {
        padding-left: 2.5rem;
    }

    .search-icon {
        position: absolute;
        left: 0.75rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--nexus-text-muted);
    }

    /* Filter chips */
    .filter-chips {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
        margin-top: 1rem;
    }

    .filter-chip {
        padding: 0.5rem 1rem;
        background: var(--nexus-background-secondary);
        border: 1px solid var(--nexus-border-color);
        border-radius: 20px;
        font-size: 0.875rem;
        cursor: pointer;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
    }

    .filter-chip:hover, .filter-chip.active {
        background: var(--nexus-primary);
        color: white;
        border-color: var(--nexus-primary);
    }

    /* Bulk actions */
    .bulk-actions-bar {
        background: var(--nexus-primary);
        color: white;
        padding: 1rem 1.5rem;
        border-radius: var(--nexus-border-radius);
        margin-bottom: 1rem;
        transform: translateY(-100%);
        opacity: 0;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
    }

    .bulk-actions-bar.show {
        transform: translateY(0);
        opacity: 1;
    }

    /* Statistics cards */
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 1.5rem;
        text-align: center;
    }

    .stat-number {
        font-size: 2rem;
        font-weight: 700;
        color: var(--nexus-primary);
        display: block;
        margin-bottom: 0.5rem;
    }

    .stat-label {
        color: var(--nexus-text-muted);
        font-size: 0.875rem;
    }

    /* Table view toggle */
    .view-toggle {
        display: flex;
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius);
        overflow: hidden;
    }

    .view-toggle-btn {
        padding: 0.5rem 1rem;
        border: none;
        background: var(--nexus-background-color);
        color: var(--nexus-text-muted);
        cursor: pointer;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
    }

    .view-toggle-btn.active {
        background: var(--nexus-primary);
        color: white;
    }

    /* Table view */
    .table-view {
        background: var(--nexus-background-color);
        border: 1px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        overflow: hidden;
    }

    .nexus-table {
        margin: 0;
    }

    .table-responsive {
        border-radius: var(--nexus-border-radius-lg);
    }

    /* Import modal */
    .import-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1rem;
        margin: 1.5rem 0;
    }

    .import-option {
        border: 2px solid var(--nexus-border-color);
        border-radius: var(--nexus-border-radius-lg);
        padding: 1.5rem;
        text-align: center;
        cursor: pointer;
        transition: all var(--nexus-transition-duration) var(--nexus-transition-timing);
    }

    .import-option:hover {
        border-color: var(--nexus-primary);
        background: var(--nexus-primary-light);
    }

    .import-option-icon {
        font-size: 2.5rem;
        color: var(--nexus-primary);
        margin-bottom: 1rem;
    }

    /* Responsive design */
    @media (max-width: 768px) {
        .contacts-toolbar {
            padding: 1rem;
        }
        
        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .contacts-grid {
            grid-template-columns: 1fr;
        }
        
        .filter-chips {
            overflow-x: auto;
            flex-wrap: nowrap;
            padding-bottom: 0.5rem;
        }
    }

    /* Loading states */
    .contact-skeleton {
        background: linear-gradient(90deg, #f0f0f0 25%, transparent 37%, #f0f0f0 63%);
        background-size: 400% 100%;
        animation: skeleton 1.5s ease-in-out infinite;
    }

    @keyframes skeleton {
        0% { background-position: 100% 50%; }
        100% { background-position: -100% 50%; }
    }
</style>
@endsection

@section('content')
<div class="nexus-container">
    <!-- Header -->
    <div class="nexus-page-header">
        <div class="nexus-page-title">
            <h1>Contact Management</h1>
            <p class="nexus-text-muted">Organize and manage your contacts efficiently</p>
        </div>
        <div class="nexus-page-actions">
            <button type="button" class="nexus-btn nexus-btn-secondary" data-toggle="modal" data-target="#importModal">
                <i class="fas fa-upload"></i> Import Contacts
            </button>
            <a href="{{route('customer.contacts.create')}}" class="nexus-btn nexus-btn-primary">
                <i class="fas fa-plus"></i> Add Contact
            </a>
        </div>
    </div>

    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <span class="stat-number" id="total-contacts">0</span>
            <div class="stat-label">Total Contacts</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="active-contacts">0</span>
            <div class="stat-label">Active</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="recent-contacts">0</span>
            <div class="stat-label">Added This Month</div>
        </div>
        <div class="stat-card">
            <span class="stat-number" id="blocked-contacts">0</span>
            <div class="stat-label">Blocked</div>
        </div>
    </div>

    <!-- Bulk Actions Bar -->
    <div class="bulk-actions-bar" id="bulk-actions-bar">
        <div class="nexus-d-flex nexus-justify-between nexus-align-center">
            <div>
                <strong id="selected-count">0</strong> contacts selected
            </div>
            <div class="nexus-d-flex nexus-gap-2">
                <button type="button" class="nexus-btn nexus-btn-secondary nexus-btn-sm" id="add-to-group-btn">
                    <i class="fas fa-users"></i> Add to Group
                </button>
                <button type="button" class="nexus-btn nexus-btn-secondary nexus-btn-sm" id="export-selected-btn">
                    <i class="fas fa-download"></i> Export
                </button>
                <button type="button" class="nexus-btn nexus-btn-danger nexus-btn-sm" id="delete-selected-btn">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </div>
        </div>
    </div>

    <!-- Search and Filters -->
    <div class="contacts-toolbar">
        <div class="nexus-grid nexus-grid-cols-1 nexus-grid-lg-cols-3 nexus-gap-4">
            <div class="nexus-grid-span-2">
                <div class="search-container">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" 
                           class="nexus-form-input search-input" 
                           id="contact-search"
                           placeholder="Search contacts by name, number, email...">
                </div>
            </div>
            <div>
                <div class="nexus-d-flex nexus-justify-between nexus-align-center">
                    <div class="view-toggle">
                        <button type="button" class="view-toggle-btn active" data-view="grid">
                            <i class="fas fa-th"></i>
                        </button>
                        <button type="button" class="view-toggle-btn" data-view="table">
                            <i class="fas fa-list"></i>
                        </button>
                    </div>
                    <select class="nexus-form-input" id="sort-select" style="max-width: 150px;">
                        <option value="name">Sort by Name</option>
                        <option value="number">Sort by Number</option>
                        <option value="recent">Recently Added</option>
                        <option value="company">Sort by Company</option>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="filter-chips">
            <div class="filter-chip active" data-filter="all">All Contacts</div>
            <div class="filter-chip" data-filter="recent">Recent</div>
            <div class="filter-chip" data-filter="active">Active</div>
            <div class="filter-chip" data-filter="blocked">Blocked</div>
            <div class="filter-chip" data-filter="no-group">No Group</div>
        </div>
    </div>

    <!-- Contacts Display -->
    <div id="contacts-container">
        <!-- Grid View -->
        <div class="contacts-grid" id="grid-view">
            <!-- Contacts will be loaded here -->
        </div>

        <!-- Table View (hidden by default) -->
        <div class="table-view" id="table-view" style="display: none;">
            <div class="table-responsive">
                <table class="nexus-table" id="contacts-table">
                    <thead>
                        <tr>
                            <th width="40">
                                <input type="checkbox" id="select-all-checkbox">
                            </th>
                            <th>Contact</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Company</th>
                            <th>Location</th>
                            <th>Groups</th>
                            <th width="100">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="contacts-table-body">
                        <!-- Table rows will be loaded here -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    <div class="nexus-d-flex nexus-justify-between nexus-align-center nexus-mt-6">
        <div class="nexus-text-muted">
            Showing <span id="showing-from">0</span>-<span id="showing-to">0</span> of <span id="total-count">0</span> contacts
        </div>
        <div class="nexus-pagination" id="pagination-container">
            <!-- Pagination will be loaded here -->
        </div>
    </div>
</div>

<!-- Import Contacts Modal -->
<div class="modal fade" id="importModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Import Contacts</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="import-options">
                    <div class="import-option" onclick="selectImportType('file')">
                        <div class="import-option-icon">
                            <i class="fas fa-file-csv"></i>
                        </div>
                        <h4>Upload File</h4>
                        <p>Import from CSV or Excel file</p>
                    </div>
                    <div class="import-option" onclick="selectImportType('paste')">
                        <div class="import-option-icon">
                            <i class="fas fa-clipboard"></i>
                        </div>
                        <h4>Paste Data</h4>
                        <p>Copy and paste contact information</p>
                    </div>
                    <div class="import-option" onclick="selectImportType('manual')">
                        <div class="import-option-icon">
                            <i class="fas fa-edit"></i>
                        </div>
                        <h4>Manual Entry</h4>
                        <p>Add contacts one by one</p>
                    </div>
                </div>
                
                <!-- File Upload Section -->
                <div id="file-import-section" style="display: none;">
                    <h5>Upload Contact File</h5>
                    <div class="nexus-form-group">
                        <input type="file" class="nexus-form-input" accept=".csv,.xlsx,.xls" id="contact-file">
                        <small class="nexus-form-help">Supported formats: CSV, Excel (.xlsx, .xls)</small>
                    </div>
                    <div class="nexus-mt-3">
                        <a href="#" class="nexus-text-link">
                            <i class="fas fa-download"></i> Download Sample Template
                        </a>
                    </div>
                </div>

                <!-- Paste Data Section -->
                <div id="paste-import-section" style="display: none;">
                    <h5>Paste Contact Data</h5>
                    <div class="nexus-form-group">
                        <textarea class="nexus-form-input" 
                                  rows="10" 
                                  id="paste-contacts"
                                  placeholder="Paste contact data here...&#10;Format: Name, Phone, Email, Company&#10;John Doe, 1234567890, john@example.com, Company Inc&#10;Jane Smith, 0987654321, jane@example.com, Business LLC"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="nexus-btn nexus-btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="nexus-btn nexus-btn-primary" id="import-contacts-btn">Import Contacts</button>
            </div>
        </div>
    </div>
</div>

<!-- Add to Group Modal -->
<div class="modal fade" id="addToGroupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add to Group</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="nexus-form-group">
                    <label class="nexus-form-label">Select Group</label>
                    <select class="nexus-form-input" id="group-select">
                        <option value="">Choose a group...</option>
                        <!-- Groups will be loaded here -->
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="nexus-btn nexus-btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="nexus-btn nexus-btn-primary" id="confirm-add-to-group">Add to Group</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('extra-scripts')
<script>
"use strict";

let currentView = 'grid';
let currentFilter = 'all';
let currentSort = 'name';
let selectedContacts = new Set();
let contacts = [];
let filteredContacts = [];
let currentPage = 1;
const itemsPerPage = 20;

// Initialize page
$(document).ready(function() {
    initializeEventHandlers();
    loadContacts();
    loadGroups();
    updateStatistics();
});

function initializeEventHandlers() {
    // Search functionality
    $('#contact-search').on('input', debounce(function() {
        filterContacts();
    }, 300));

    // View toggle
    $('.view-toggle-btn').on('click', function() {
        const view = $(this).data('view');
        switchView(view);
    });

    // Filter chips
    $('.filter-chip').on('click', function() {
        $('.filter-chip').removeClass('active');
        $(this).addClass('active');
        currentFilter = $(this).data('filter');
        currentPage = 1;
        filterContacts();
    });

    // Sort select
    $('#sort-select').on('change', function() {
        currentSort = $(this).val();
        sortContacts();
    });

    // Select all checkbox
    $('#select-all-checkbox').on('change', function() {
        const isChecked = $(this).is(':checked');
        if (isChecked) {
            selectAllVisible();
        } else {
            clearSelection();
        }
        updateBulkActionsBar();
    });

    // Bulk actions
    $('#delete-selected-btn').on('click', deleteSelectedContacts);
    $('#add-to-group-btn').on('click', function() {
        $('#addToGroupModal').modal('show');
    });
    $('#export-selected-btn').on('click', exportSelectedContacts);

    // Import functionality
    $('#import-contacts-btn').on('click', importContacts);
}

function loadContacts() {
    showLoadingSkeleton();
    
    // Simulated API call - replace with actual endpoint
    $.ajax({
        url: '{{route('customer.contact.get.all')}}',
        method: 'GET',
        success: function(response) {
            contacts = response.data || [];
            filteredContacts = [...contacts];
            renderContacts();
            updateStatistics();
        },
        error: function() {
            showError('Failed to load contacts');
        }
    });
}

function showLoadingSkeleton() {
    const skeletonHTML = Array(6).fill().map(() => `
        <div class="contact-card contact-skeleton">
            <div style="height: 48px; width: 48px; border-radius: 50%; margin-bottom: 1rem;"></div>
            <div style="height: 20px; width: 70%; margin-bottom: 0.5rem;"></div>
            <div style="height: 16px; width: 50%; margin-bottom: 0.5rem;"></div>
            <div style="height: 14px; width: 80%;"></div>
        </div>
    `).join('');
    
    $('#grid-view').html(skeletonHTML);
}

function renderContacts() {
    const start = (currentPage - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    const pageContacts = filteredContacts.slice(start, end);

    if (currentView === 'grid') {
        renderGridView(pageContacts);
    } else {
        renderTableView(pageContacts);
    }

    updatePagination();
}

function renderGridView(contacts) {
    const gridHTML = contacts.map(contact => {
        const isSelected = selectedContacts.has(contact.id);
        const initials = getInitials(contact.name || 'Unknown');
        
        return `
            <div class="contact-card ${isSelected ? 'selected' : ''}" data-id="${contact.id}">
                <div class="contact-actions">
                    <div class="nexus-dropdown">
                        <button class="nexus-btn nexus-btn-sm nexus-btn-secondary" data-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="nexus-dropdown-menu">
                            <a class="nexus-dropdown-item" href="#" onclick="editContact(${contact.id})">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a class="nexus-dropdown-item" href="#" onclick="sendMessage(${contact.id})">
                                <i class="fas fa-sms"></i> Send SMS
                            </a>
                            <a class="nexus-dropdown-item text-danger" href="#" onclick="deleteContact(${contact.id})">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                </div>
                
                <input type="checkbox" class="contact-checkbox" data-id="${contact.id}" ${isSelected ? 'checked' : ''} style="position: absolute; top: 1rem; left: 1rem;">
                
                <div class="contact-avatar">${initials}</div>
                <div class="contact-name">${contact.name || 'Unknown'}</div>
                <div class="contact-number">${formatPhoneNumber(contact.number)}</div>
                <div class="contact-details">
                    ${contact.email ? `<div><i class="fas fa-envelope"></i> ${contact.email}</div>` : ''}
                    ${contact.company ? `<div><i class="fas fa-building"></i> ${contact.company}</div>` : ''}
                    ${contact.city && contact.state ? `<div><i class="fas fa-map-marker-alt"></i> ${contact.city}, ${contact.state}</div>` : ''}
                </div>
            </div>
        `;
    }).join('');

    $('#grid-view').html(gridHTML);
    
    // Bind click events
    $('.contact-card').on('click', function(e) {
        if ($(e.target).is('input[type="checkbox"]') || $(e.target).closest('.contact-actions').length) {
            return;
        }
        toggleContactSelection($(this).data('id'));
    });

    $('.contact-checkbox').on('change', function() {
        toggleContactSelection($(this).data('id'));
    });
}

function renderTableView(contacts) {
    const tableHTML = contacts.map(contact => {
        const isSelected = selectedContacts.has(contact.id);
        
        return `
            <tr class="${isSelected ? 'table-row-selected' : ''}">
                <td>
                    <input type="checkbox" class="contact-checkbox" data-id="${contact.id}" ${isSelected ? 'checked' : ''}>
                </td>
                <td>
                    <div class="nexus-d-flex nexus-align-center">
                        <div class="contact-avatar nexus-mr-3" style="width: 32px; height: 32px; font-size: 0.75rem;">
                            ${getInitials(contact.name || 'Unknown')}
                        </div>
                        <div>
                            <div class="font-weight-medium">${contact.name || 'Unknown'}</div>
                            ${contact.note ? `<small class="text-muted">${contact.note}</small>` : ''}
                        </div>
                    </div>
                </td>
                <td>${formatPhoneNumber(contact.number)}</td>
                <td>${contact.email || '-'}</td>
                <td>${contact.company || '-'}</td>
                <td>
                    ${contact.city && contact.state ? `${contact.city}, ${contact.state}` : '-'}
                    ${contact.zip_code ? ` ${contact.zip_code}` : ''}
                </td>
                <td>
                    <span class="badge badge-secondary">Default</span>
                </td>
                <td>
                    <div class="nexus-dropdown">
                        <button class="nexus-btn nexus-btn-sm nexus-btn-secondary" data-toggle="dropdown">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="nexus-dropdown-menu">
                            <a class="nexus-dropdown-item" href="#" onclick="editContact(${contact.id})">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a class="nexus-dropdown-item" href="#" onclick="sendMessage(${contact.id})">
                                <i class="fas fa-sms"></i> Send SMS
                            </a>
                            <a class="nexus-dropdown-item text-danger" href="#" onclick="deleteContact(${contact.id})">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                        </div>
                    </div>
                </td>
            </tr>
        `;
    }).join('');

    $('#contacts-table-body').html(tableHTML);
    
    // Bind checkbox events
    $('.contact-checkbox').on('change', function() {
        toggleContactSelection($(this).data('id'));
    });
}

function switchView(view) {
    currentView = view;
    $('.view-toggle-btn').removeClass('active');
    $(`.view-toggle-btn[data-view="${view}"]`).addClass('active');
    
    if (view === 'grid') {
        $('#table-view').hide();
        $('#grid-view').show();
    } else {
        $('#grid-view').hide();
        $('#table-view').show();
    }
    
    renderContacts();
}

function filterContacts() {
    const searchTerm = $('#contact-search').val().toLowerCase();
    
    filteredContacts = contacts.filter(contact => {
        const matchesSearch = !searchTerm || 
            (contact.name && contact.name.toLowerCase().includes(searchTerm)) ||
            (contact.number && contact.number.includes(searchTerm)) ||
            (contact.email && contact.email.toLowerCase().includes(searchTerm)) ||
            (contact.company && contact.company.toLowerCase().includes(searchTerm));
        
        const matchesFilter = currentFilter === 'all' || 
            (currentFilter === 'recent' && isRecent(contact.created_at)) ||
            (currentFilter === 'active' && contact.status === 'active') ||
            (currentFilter === 'blocked' && contact.status === 'blocked') ||
            (currentFilter === 'no-group' && !contact.groups?.length);
        
        return matchesSearch && matchesFilter;
    });
    
    currentPage = 1;
    sortContacts();
}

function sortContacts() {
    filteredContacts.sort((a, b) => {
        switch (currentSort) {
            case 'name':
                return (a.name || '').localeCompare(b.name || '');
            case 'number':
                return (a.number || '').localeCompare(b.number || '');
            case 'recent':
                return new Date(b.created_at) - new Date(a.created_at);
            case 'company':
                return (a.company || '').localeCompare(b.company || '');
            default:
                return 0;
        }
    });
    
    renderContacts();
}

function toggleContactSelection(contactId) {
    if (selectedContacts.has(contactId)) {
        selectedContacts.delete(contactId);
    } else {
        selectedContacts.add(contactId);
    }
    
    updateBulkActionsBar();
    updateContactDisplay(contactId);
}

function selectAllVisible() {
    const start = (currentPage - 1) * itemsPerPage;
    const end = start + itemsPerPage;
    const pageContacts = filteredContacts.slice(start, end);
    
    pageContacts.forEach(contact => {
        selectedContacts.add(contact.id);
    });
    
    updateBulkActionsBar();
    renderContacts();
}

function clearSelection() {
    selectedContacts.clear();
    updateBulkActionsBar();
    renderContacts();
}

function updateBulkActionsBar() {
    const count = selectedContacts.size;
    $('#selected-count').text(count);
    
    if (count > 0) {
        $('#bulk-actions-bar').addClass('show');
    } else {
        $('#bulk-actions-bar').removeClass('show');
    }
}

function updateContactDisplay(contactId) {
    const isSelected = selectedContacts.has(contactId);
    $(`.contact-card[data-id="${contactId}"]`).toggleClass('selected', isSelected);
    $(`.contact-checkbox[data-id="${contactId}"]`).prop('checked', isSelected);
}

function updatePagination() {
    const totalPages = Math.ceil(filteredContacts.length / itemsPerPage);
    const start = Math.min((currentPage - 1) * itemsPerPage + 1, filteredContacts.length);
    const end = Math.min(currentPage * itemsPerPage, filteredContacts.length);
    
    $('#showing-from').text(start);
    $('#showing-to').text(end);
    $('#total-count').text(filteredContacts.length);
    
    // Generate pagination buttons
    let paginationHTML = '';
    
    if (totalPages > 1) {
        paginationHTML += `<button class="nexus-btn nexus-btn-secondary nexus-btn-sm" ${currentPage <= 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})">Previous</button>`;
        
        for (let i = 1; i <= totalPages; i++) {
            if (i === currentPage) {
                paginationHTML += `<button class="nexus-btn nexus-btn-primary nexus-btn-sm">${i}</button>`;
            } else if (Math.abs(i - currentPage) <= 2 || i === 1 || i === totalPages) {
                paginationHTML += `<button class="nexus-btn nexus-btn-secondary nexus-btn-sm" onclick="goToPage(${i})">${i}</button>`;
            } else if (Math.abs(i - currentPage) === 3) {
                paginationHTML += `<span class="nexus-pagination-ellipsis">...</span>`;
            }
        }
        
        paginationHTML += `<button class="nexus-btn nexus-btn-secondary nexus-btn-sm" ${currentPage >= totalPages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})">Next</button>`;
    }
    
    $('#pagination-container').html(paginationHTML);
}

function goToPage(page) {
    currentPage = page;
    renderContacts();
}

function updateStatistics() {
    $('#total-contacts').text(contacts.length);
    $('#active-contacts').text(contacts.filter(c => c.status !== 'blocked').length);
    $('#recent-contacts').text(contacts.filter(c => isRecent(c.created_at)).length);
    $('#blocked-contacts').text(contacts.filter(c => c.status === 'blocked').length);
}

function loadGroups() {
    // Load available groups for the "Add to Group" functionality
    $.ajax({
        url: '{{route('customer.group.get.all')}}',
        method: 'GET',
        success: function(response) {
            const groupOptions = response.data?.map(group => 
                `<option value="${group.id}">${group.name}</option>`
            ).join('');
            $('#group-select').append(groupOptions);
        }
    });
}

// Utility functions
function getInitials(name) {
    return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
}

function formatPhoneNumber(number) {
    if (!number) return '';
    const cleaned = number.toString().replace(/\D/g, '');
    if (cleaned.length === 11 && cleaned[0] === '1') {
        return `+1 (${cleaned.slice(1, 4)}) ${cleaned.slice(4, 7)}-${cleaned.slice(7)}`;
    }
    return number;
}

function isRecent(dateString) {
    const date = new Date(dateString);
    const oneMonthAgo = new Date();
    oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1);
    return date > oneMonthAgo;
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Action functions
function editContact(contactId) {
    window.location.href = `{{route('customer.contacts.edit', '')}}/${contactId}`;
}

function deleteContact(contactId) {
    if (confirm('Are you sure you want to delete this contact?')) {
        $.ajax({
            url: `{{route('customer.contacts.destroy', '')}}/${contactId}`,
            method: 'DELETE',
            data: { _token: '{{csrf_token()}}' },
            success: function() {
                showSuccess('Contact deleted successfully');
                loadContacts();
            },
            error: function() {
                showError('Failed to delete contact');
            }
        });
    }
}

function sendMessage(contactId) {
    const contact = contacts.find(c => c.id === contactId);
    if (contact) {
        window.location.href = `{{route('customer.smsbox.compose')}}?to=${contact.number}`;
    }
}

function deleteSelectedContacts() {
    if (selectedContacts.size === 0) return;
    
    if (confirm(`Are you sure you want to delete ${selectedContacts.size} selected contacts?`)) {
        const contactIds = Array.from(selectedContacts);
        
        $.ajax({
            url: '{{route('customer.contacts.index')}}',
            method: 'POST',
            data: {
                _token: '{{csrf_token()}}',
                action: 'bulk_delete',
                contact_ids: contactIds
            },
            success: function() {
                showSuccess('Selected contacts deleted successfully');
                clearSelection();
                loadContacts();
            },
            error: function() {
                showError('Failed to delete selected contacts');
            }
        });
    }
}

function exportSelectedContacts() {
    if (selectedContacts.size === 0) return;
    
    const contactIds = Array.from(selectedContacts);
    window.location.href = `{{route('customer.contacts.index')}}?action=export&contact_ids=${contactIds.join(',')}`;
}

// Import functionality
function selectImportType(type) {
    $('.import-option').removeClass('selected');
    $(`.import-option:contains('${type === 'file' ? 'Upload File' : type === 'paste' ? 'Paste Data' : 'Manual Entry'}')`).addClass('selected');
    
    $('#file-import-section, #paste-import-section').hide();
    
    if (type === 'file') {
        $('#file-import-section').show();
    } else if (type === 'paste') {
        $('#paste-import-section').show();
    } else if (type === 'manual') {
        $('#importModal').modal('hide');
        window.location.href = '{{route('customer.contacts.create')}}';
    }
}

function importContacts() {
    const selectedType = $('.import-option.selected');
    
    if (selectedType.text().includes('Upload File')) {
        const file = $('#contact-file')[0].files[0];
        if (!file) {
            showError('Please select a file to import');
            return;
        }
        
        const formData = new FormData();
        formData.append('file', file);
        formData.append('_token', '{{csrf_token()}}');
        
        $.ajax({
            url: '{{route('customer.contact.import.contacts')}}',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                $('#importModal').modal('hide');
                showSuccess('Contacts imported successfully');
                loadContacts();
            },
            error: function() {
                showError('Failed to import contacts');
            }
        });
    } else if (selectedType.text().includes('Paste Data')) {
        const pasteData = $('#paste-contacts').val();
        if (!pasteData.trim()) {
            showError('Please paste contact data');
            return;
        }
        
        // Process paste data and import
        $.ajax({
            url: '{{route('customer.contacts.store')}}',
            method: 'POST',
            data: {
                _token: '{{csrf_token()}}',
                paste_data: pasteData
            },
            success: function(response) {
                $('#importModal').modal('hide');
                showSuccess('Contacts imported successfully');
                loadContacts();
            },
            error: function() {
                showError('Failed to import contacts');
            }
        });
    }
}

// Notification functions
function showSuccess(message) {
    // Implement toast notification for success
    console.log('Success:', message);
}

function showError(message) {
    // Implement toast notification for error
    console.error('Error:', message);
}
</script>
@endsection
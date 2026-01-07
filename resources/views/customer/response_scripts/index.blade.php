@extends('layouts.customer')

@section('title', 'Response Scripts')

@section('extra-css')
<!-- IBM Plex Sans Font -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<style>
/* ============================================
   RESPONSE SCRIPTS - SHADCN DESIGN SYSTEM
   ============================================ */

:root {
  /* Brand Colors */
  --brand-primary: #3b82f6;
  --brand-primary-dark: #2563eb;
  --brand-secondary: #f1f5f9;

  /* Semantic Colors */
  --success: #10b981;
  --warning: #f59e0b;
  --error: #ef4444;
  --info: #06b6d4;

  /* Neutrals */
  --background: #ffffff;
  --foreground: #0f172a;
  --muted: #f8fafc;
  --muted-foreground: #64748b;
  --border: #e2e8f0;
  --card: #ffffff;
  --card-foreground: #0f172a;

  /* Shadows */
  --shadow-sm: 0 1px 2px 0 rgb(0 0 0 / 0.05);
  --shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
  --shadow-md: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
  --shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
  --shadow-xl: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);

  /* Radius */
  --radius-sm: 6px;
  --radius: 8px;
  --radius-md: 10px;
  --radius-lg: 12px;
  --radius-xl: 16px;
}

body {
    background: var(--muted);
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.response-scripts-container {
    padding: 2rem;
    max-width: 1600px;
    margin: 0 auto;
}

/* Page Header */
.page-header {
    margin-bottom: 2rem;
}

.page-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 1rem;
}

.page-title {
    font-size: 2rem;
    font-weight: 700;
    color: var(--foreground);
    margin: 0 0 0.5rem 0;
    letter-spacing: -0.025em;
}

.page-description {
    color: var(--muted-foreground);
    font-size: 0.95rem;
    margin: 0;
}

.header-actions {
    display: flex;
    gap: 0.75rem;
}

/* Shadcn Button Styles */
.btn-shadcn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius);
    font-size: 0.875rem;
    font-weight: 500;
    height: 40px;
    padding: 0 1rem;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
    white-space: nowrap;
}

.btn-shadcn i {
    margin-right: 0.5rem;
    font-size: 0.9rem;
}

.btn-primary-shadcn {
    background: var(--brand-primary);
    color: white;
    box-shadow: var(--shadow-sm);
}

.btn-primary-shadcn:hover {
    background: var(--brand-primary-dark);
    box-shadow: var(--shadow);
    transform: translateY(-1px);
    color: white;
}

.btn-secondary-shadcn {
    background: var(--background);
    color: var(--foreground);
    border: 1px solid var(--border);
    box-shadow: var(--shadow-sm);
}

.btn-secondary-shadcn:hover {
    background: var(--muted);
    border-color: var(--muted-foreground);
    transform: translateY(-1px);
    color: var(--foreground);
}

/* Main Grid Layout */
.content-grid {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 1.5rem;
}

@media (max-width: 1024px) {
    .content-grid {
        grid-template-columns: 1fr;
    }
}

/* Shadcn Card Component */
.card-shadcn {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-sm);
    transition: all 0.2s ease;
}

.card-shadcn-header {
    padding: 1.25rem;
    border-bottom: 1px solid var(--border);
}

.card-shadcn-title {
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--foreground);
    margin: 0;
    letter-spacing: -0.01em;
}

.card-shadcn-content {
    padding: 1.25rem;
}

/* Groups Sidebar */
.group-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.625rem 0.875rem;
    border-radius: var(--radius);
    color: var(--foreground);
    text-decoration: none;
    transition: all 0.15s ease;
    margin-bottom: 0.25rem;
    cursor: pointer;
}

.group-item:hover {
    background: var(--muted);
    color: var(--foreground);
    text-decoration: none;
}

.group-item.active {
    background: var(--brand-primary);
    color: white !important;
}

.group-item.active:hover {
    background: var(--brand-primary-dark);
    color: white !important;
}

.group-item-content {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    flex: 1;
    min-width: 0;
}

.group-icon {
    font-size: 1rem;
    width: 20px;
    text-align: center;
    flex-shrink: 0;
}

.group-name {
    font-size: 0.875rem;
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.group-badge {
    background: var(--muted);
    color: var(--muted-foreground);
    font-size: 0.75rem;
    font-weight: 500;
    padding: 0.125rem 0.5rem;
    border-radius: var(--radius-sm);
    flex-shrink: 0;
}

.group-item.active .group-badge {
    background: rgba(255, 255, 255, 0.2);
    color: white;
}

.group-divider {
    height: 1px;
    background: var(--border);
    margin: 0.75rem 0;
}

.empty-state {
    text-align: center;
    padding: 2rem 1rem;
    color: var(--muted-foreground);
    font-size: 0.875rem;
}

/* Search Bar */
.search-container {
    margin-bottom: 1.5rem;
}

.search-form {
    display: flex;
    gap: 0.75rem;
}

.search-input {
    flex: 1;
    height: 40px;
    padding: 0 1rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    font-size: 0.875rem;
    transition: all 0.2s ease;
    background: var(--background);
}

.search-input:focus {
    outline: none;
    border-color: var(--brand-primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.search-btn {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: var(--brand-primary);
    color: white;
    border: none;
    border-radius: var(--radius);
    cursor: pointer;
    transition: all 0.2s ease;
}

.search-btn:hover {
    background: var(--brand-primary-dark);
    transform: scale(1.05);
}

/* Response Cards */
.responses-grid {
    display: grid;
    gap: 1rem;
}

.response-card {
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 1.25rem;
    transition: all 0.2s ease;
    cursor: pointer;
}

.response-card:hover {
    border-color: var(--brand-primary);
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

.response-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 0.75rem;
}

.response-card-title-section {
    flex: 1;
    min-width: 0;
}

.response-card-title {
    font-size: 1.05rem;
    font-weight: 600;
    color: var(--foreground);
    margin: 0 0 0.5rem 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.response-badges {
    display: flex;
    gap: 0.375rem;
    flex-wrap: wrap;
}

.badge-shadcn {
    display: inline-flex;
    align-items: center;
    padding: 0.125rem 0.625rem;
    font-size: 0.75rem;
    font-weight: 500;
    border-radius: var(--radius-sm);
    white-space: nowrap;
}

.badge-group {
    background: rgba(59, 130, 246, 0.1);
    color: var(--brand-primary);
}

.badge-shortcut {
    background: rgba(6, 182, 212, 0.1);
    color: var(--info);
}

.response-card-content {
    color: var(--muted-foreground);
    font-size: 0.875rem;
    line-height: 1.6;
    margin-bottom: 0.875rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.response-card-footer {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    padding-top: 0.875rem;
    border-top: 1px solid var(--border);
}

.response-stat {
    display: flex;
    align-items: center;
    gap: 0.375rem;
    font-size: 0.8125rem;
    color: var(--muted-foreground);
}

.response-stat i {
    font-size: 0.875rem;
}

.response-actions {
    display: flex;
    gap: 0.5rem;
    margin-left: auto;
}

.btn-icon {
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--border);
    background: var(--background);
    color: var(--foreground);
    border-radius: var(--radius);
    cursor: pointer;
    transition: all 0.2s ease;
}

.btn-icon:hover {
    border-color: var(--brand-primary);
    color: var(--brand-primary);
    transform: scale(1.1);
}

.btn-icon.btn-danger:hover {
    border-color: var(--error);
    color: var(--error);
}

/* Empty State */
.empty-responses {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-icon {
    font-size: 4rem;
    color: var(--border);
    margin-bottom: 1.5rem;
}

.empty-title {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--foreground);
    margin: 0 0 0.5rem 0;
}

.empty-description {
    color: var(--muted-foreground);
    margin-bottom: 1.5rem;
}

/* Modal Styles */
.modal-content {
    border: none;
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-xl);
}

.modal-header {
    padding: 1.5rem;
    border-bottom: 1px solid var(--border);
}

.modal-title {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--foreground);
}

.modal-body {
    padding: 1.5rem;
}

.modal-footer {
    padding: 1rem 1.5rem;
    border-top: 1px solid var(--border);
    display: flex;
    gap: 0.75rem;
    justify-content: flex-end;
}

.form-group {
    margin-bottom: 1.25rem;
}

.form-group label {
    display: block;
    font-size: 0.875rem;
    font-weight: 500;
    color: var(--foreground);
    margin-bottom: 0.5rem;
}

.form-control {
    width: 100%;
    padding: 0.625rem 0.875rem;
    font-size: 0.875rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    transition: all 0.2s ease;
}

.form-control:focus {
    outline: none;
    border-color: var(--brand-primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

textarea.form-control {
    resize: vertical;
    font-family: inherit;
}

.form-text {
    font-size: 0.8125rem;
    color: var(--muted-foreground);
    margin-top: 0.375rem;
}

.form-check {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.form-check-input {
    width: 18px;
    height: 18px;
    cursor: pointer;
}

.form-check-label {
    font-size: 0.875rem;
    color: var(--foreground);
    cursor: pointer;
    margin: 0;
}

/* Animations */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.response-card {
    animation: fadeInUp 0.3s ease;
}

.response-card:nth-child(1) { animation-delay: 0.05s; }
.response-card:nth-child(2) { animation-delay: 0.1s; }
.response-card:nth-child(3) { animation-delay: 0.15s; }

/* Loading State */
.skeleton {
    background: linear-gradient(90deg, var(--muted) 25%, var(--border) 50%, var(--muted) 75%);
    background-size: 200% 100%;
    animation: loading 1.5s ease-in-out infinite;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* ============================================
   MODAL IMPROVEMENTS
   ============================================ */

.modal-dialog {
    max-width: 600px;
}

.modal-dialog.modal-lg {
    max-width: 800px;
}

.modal-content {
    border-radius: var(--radius-lg);
    border: none;
    box-shadow: var(--shadow-xl);
    margin-top: 0 !important;
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
}

.modal-header {
    padding: 1.5rem 2rem;
    border-bottom: 1px solid var(--border);
    background: var(--background);
}

.modal-title {
    font-size: 18px;
    font-weight: 600;
    color: var(--foreground);
    margin: 0;
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    letter-spacing: -0.01em;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.modal-header .close {
    padding: 0;
    margin: 0;
    width: 32px;
    height: 32px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius);
    background: transparent;
    border: none;
    color: var(--muted-foreground);
    font-size: 1.5rem;
    opacity: 1;
    transition: all 0.2s ease;
}

.modal-header .close:hover {
    background: var(--muted);
    color: var(--foreground);
}

.modal-body {
    padding: 2rem;
}

.modal-footer {
    padding: 1.5rem 2rem;
    border-top: 1px solid var(--border);
    background: var(--muted);
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
}

.modal-body .form-group {
    margin-bottom: 1.5rem;
}

.modal-body .form-group:last-child {
    margin-bottom: 0;
}

.modal-body label {
    display: block;
    font-size: 14px;
    font-weight: 500;
    color: var(--foreground);
    margin-bottom: 0.5rem;
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.modal-body .form-control {
    width: 100%;
    padding: 0.625rem 0.875rem;
    font-size: 14px;
    font-weight: 400;
    line-height: 1.5;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--background);
    color: var(--foreground);
    transition: all 0.2s ease;
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.modal-body .form-control:focus {
    outline: none;
    border-color: var(--brand-primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.modal-body .form-control::placeholder {
    color: #9ca3af;
    opacity: 1;
    font-weight: 400;
}

.modal-body textarea.form-control {
    resize: vertical;
    min-height: 120px;
    line-height: 1.6;
    font-weight: 400;
}

.modal-body select.form-control {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.5em 1.5em;
    padding-right: 2.5rem;
}

.modal-body input[type="color"].form-control {
    height: 42px;
    padding: 0.25rem;
    cursor: pointer;
}

.modal-body .form-text {
    display: block;
    margin-top: 0.375rem;
    font-size: 13px;
    font-weight: 400;
    color: var(--muted-foreground);
    line-height: 1.4;
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

.modal-body .form-check {
    display: flex;
    align-items: center;
    padding: 0.875rem 1rem;
    background: var(--muted);
    border-radius: var(--radius);
    margin-top: 1rem;
    border: 1px solid var(--border);
}

.modal-body .form-check-input {
    width: 20px;
    height: 20px;
    min-width: 20px;
    margin: 0;
    margin-right: 0.75rem;
    cursor: pointer;
    accent-color: var(--brand-primary);
    flex-shrink: 0;
}

.modal-body .form-check-label {
    font-size: 14px;
    font-weight: 500;
    color: var(--foreground);
    margin: 0;
    cursor: pointer;
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    line-height: 1.5;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    flex: 1;
}

.modal-footer .btn-shadcn {
    font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    font-weight: 500;
    font-size: 14px;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
}

/* Better button hover states */
.modal-footer .btn-primary-shadcn {
    background: var(--brand-primary);
    border-color: var(--brand-primary);
}

.modal-footer .btn-primary-shadcn:hover {
    background: var(--brand-primary-dark);
    border-color: var(--brand-primary-dark);
}

.modal-footer .btn-secondary-shadcn {
    background: transparent;
    border: 1px solid var(--border);
    color: var(--foreground);
}

.modal-footer .btn-secondary-shadcn:hover {
    background: var(--muted);
}
</style>
@endsection

@section('content')
<div class="response-scripts-container">
    <!-- Page Header -->
    <div class="page-header">
        <div class="page-header-content">
            <div>
                <h1 class="page-title">Response Scripts</h1>
                <p class="page-description">Manage quick response templates for faster messaging</p>
            </div>
            <div class="header-actions">
                <button id="addGroupBtn" class="btn-shadcn btn-secondary-shadcn">
                    <i class="fas fa-folder-plus"></i>Add Group
                </button>
                <button id="addResponseBtn" class="btn-shadcn btn-primary-shadcn">
                    <i class="fas fa-plus"></i>Add Response
                </button>
            </div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="content-grid">
        <!-- Groups Sidebar -->
        <div>
            <div class="card-shadcn">
                <div class="card-shadcn-header">
                    <h6 class="card-shadcn-title">Groups</h6>
                </div>
                <div class="card-shadcn-content">
                    <!-- All Responses -->
                    <a href="{{route('customer.response.scripts.index')}}"
                       class="group-item {{$selectedGroupId == 'all' ? 'active' : ''}}">
                        <div class="group-item-content">
                            <i class="fas fa-inbox group-icon"></i>
                            <span class="group-name">All Responses</span>
                        </div>
                        <span class="group-badge">{{$totalResponses}}</span>
                    </a>

                    <div class="group-divider"></div>

                    <!-- Group List -->
                    @forelse($groups as $group)
                    <a href="{{route('customer.response.scripts.index', ['group_id' => $group->id])}}"
                       class="group-item {{$selectedGroupId == $group->id ? 'active' : ''}}">
                        <div class="group-item-content">
                            <i class="{{$group->icon}} group-icon" style="color: {{$group->color}}"></i>
                            <span class="group-name">{{$group->name}}</span>
                        </div>
                        <span class="group-badge">{{$group->responses_count}}</span>
                    </a>
                    @empty
                    <div class="empty-state">
                        <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 0.5rem; display: block; color: var(--border);"></i>
                        <p style="margin: 0;">No groups yet</p>
                    </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Responses Content -->
        <div>
            <!-- Search Bar -->
            <div class="search-container">
                <div class="card-shadcn">
                    <div class="card-shadcn-content">
                        <form method="GET" action="{{route('customer.response.scripts.index')}}" class="search-form">
                            <input type="hidden" name="group_id" value="{{$selectedGroupId}}">
                            <input type="text"
                                   name="search"
                                   value="{{request('search')}}"
                                   placeholder="Search responses by title, content, or shortcut..."
                                   class="search-input">
                            <button type="submit" class="search-btn">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Responses Grid -->
            <div class="responses-grid">
                @forelse($responses as $response)
                <div class="response-card" data-response-id="{{$response->id}}">
                    <div class="response-card-header">
                        <div class="response-card-title-section">
                            <div class="response-card-title">
                                <span>{{$response->title}}</span>
                            </div>
                            <div class="response-badges">
                                @if($response->group)
                                <span class="badge-shadcn badge-group">
                                    <i class="{{$response->group->icon}}" style="margin-right: 0.25rem;"></i>
                                    {{$response->group->name}}
                                </span>
                                @endif
                                @if($response->shortcut)
                                <span class="badge-shadcn badge-shortcut">
                                    {{$response->shortcut}}
                                </span>
                                @endif
                            </div>
                        </div>
                        <div class="response-actions">
                            <button class="btn-icon editResponseBtn" data-id="{{$response->id}}" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon btn-danger deleteResponseBtn" data-id="{{$response->id}}" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="response-card-content">
                        {{$response->content}}
                    </div>
                    <div class="response-card-footer">
                        <div class="response-stat">
                            <i class="fas fa-chart-line"></i>
                            <span>Used {{$response->usage_count}}x</span>
                        </div>
                        @if($response->variables_support)
                        <div class="response-stat">
                            <i class="fas fa-code"></i>
                            <span>Variables</span>
                        </div>
                        @endif
                    </div>
                </div>
                @empty
                <div class="card-shadcn">
                    <div class="card-shadcn-content">
                        <div class="empty-responses">
                            <i class="fas fa-inbox empty-icon"></i>
                            <h5 class="empty-title">No responses yet</h5>
                            <p class="empty-description">Create your first response template to get started with quick replies</p>
                            <button id="addResponseBtnEmpty" class="btn-shadcn btn-primary-shadcn">
                                <i class="fas fa-plus"></i>Create Response
                            </button>
                        </div>
                    </div>
                </div>
                @endforelse
            </div>

            <!-- Pagination -->
            @if($responses->hasPages())
            <div style="margin-top: 1.5rem;">
                {{$responses->links()}}
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Add/Edit Group Modal -->
<div class="modal fade" id="groupModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="groupModalTitle">Add Group</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="groupForm">
                @csrf
                <input type="hidden" id="groupId" name="group_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="groupName">Group Name <span style="color: var(--error);">*</span></label>
                        <input type="text" class="form-control" id="groupName" name="name" required placeholder="e.g., Greetings">
                    </div>
                    <div class="form-group">
                        <label for="groupDescription">Description</label>
                        <textarea class="form-control" id="groupDescription" name="description" rows="2" placeholder="Optional description"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="groupColor">Color</label>
                        <input type="color" class="form-control" id="groupColor" name="color" value="#3b82f6">
                    </div>
                    <div class="form-group">
                        <label for="groupIcon">Icon</label>
                        <select class="form-control" id="groupIcon" name="icon">
                            <option value="fas fa-folder">Folder</option>
                            <option value="fas fa-comments">Comments</option>
                            <option value="fas fa-star">Star</option>
                            <option value="fas fa-heart">Heart</option>
                            <option value="fas fa-flag">Flag</option>
                            <option value="fas fa-bookmark">Bookmark</option>
                            <option value="fas fa-lightbulb">Lightbulb</option>
                            <option value="fas fa-thumbs-up">Thumbs Up</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-shadcn btn-secondary-shadcn" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-shadcn btn-primary-shadcn">Save Group</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add/Edit Response Modal -->
<div class="modal fade" id="responseModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="responseModalTitle">Add Response</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="responseForm">
                @csrf
                <input type="hidden" id="responseId" name="response_id">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="responseTitle">Title <span style="color: var(--error);">*</span></label>
                        <input type="text" class="form-control" id="responseTitle" name="title" required placeholder="e.g., Welcome Message">
                    </div>
                    <div class="form-group">
                        <label for="responseGroup">Group</label>
                        <select class="form-control" id="responseGroup" name="response_group_id">
                            <option value="">No Group</option>
                            @foreach($groups as $group)
                            <option value="{{$group->id}}">{{$group->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="responseContent">Content <span style="color: var(--error);">*</span></label>
                        <textarea class="form-control" id="responseContent" name="content" rows="5" required placeholder="Enter your response text here..."></textarea>
                        <small class="form-text">Use @{{first_name}}, @{{last_name}}, @{{campaign_name}} for variables</small>
                    </div>
                    <div class="form-group">
                        <label for="responseShortcut">Shortcut (Optional)</label>
                        <input type="text" class="form-control" id="responseShortcut" name="shortcut" placeholder="/greeting">
                        <small class="form-text">Quick command to insert this response (e.g., /greeting)</small>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="responseVariables" name="variables_support" checked>
                        <label class="form-check-label" for="responseVariables">
                            Support variable replacement
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-shadcn btn-secondary-shadcn" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-shadcn btn-primary-shadcn">Save Response</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('extra-scripts')
<script>
// Debug check
console.log('jQuery loaded:', typeof $ !== 'undefined');
console.log('Bootstrap modal:', typeof $.fn.modal !== 'undefined');

$(document).ready(function() {
    console.log('Response Scripts JS loaded');
    console.log('Add Response Button exists:', $('#addResponseBtn').length);
    console.log('Response Modal exists:', $('#responseModal').length);

    // CSRF Token Setup
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Add Group Button - with better event handling
    $(document).on('click', '#addGroupBtn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('Add Group clicked');
        try {
            $('#groupModalTitle').text('Add Group');
            $('#groupForm')[0].reset();
            $('#groupId').val('');
            $('#groupModal').modal('show');
        } catch(error) {
            console.error('Error opening group modal:', error);
            alert('Error opening modal. Check console.');
        }
    });

    // Add Response Buttons - with better event handling
    $(document).on('click', '#addResponseBtn, #addResponseBtnEmpty', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('Add Response button clicked!');
        try {
            $('#responseModalTitle').text('Add Response');
            $('#responseForm')[0].reset();
            $('#responseId').val('');
            console.log('About to show modal...');
            $('#responseModal').modal('show');
            console.log('Modal show called');
        } catch(error) {
            console.error('Error opening response modal:', error);
            alert('Error opening modal: ' + error.message);
        }
    });

    // Save Group
    $('#groupForm').submit(function(e) {
        e.preventDefault();
        console.log('Group form submitted!');

        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const originalBtnText = $submitBtn.html();

        // Disable button and show loading
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        const groupId = $('#groupId').val();
        const formData = $form.serialize();
        const url = groupId
            ? '{{url("")}}/response-scripts/groups/' + groupId
            : '{{route("customer.response.groups.store")}}';
        const method = groupId ? 'PUT' : 'POST';

        console.log('URL:', url);
        console.log('Method:', method);
        console.log('Form Data:', formData);

        $.ajax({
            url: url,
            method: method,
            data: formData,
            success: function(response) {
                console.log('Group save - Success response:', response);
                console.log('Group saved - reloading page NOW');

                // Reload page immediately
                location.reload();
            },
            error: function(xhr, status, error) {
                console.error('Error status:', status);
                console.error('Error:', error);
                console.error('Response:', xhr.responseText);

                let errorMessage = 'Error saving group. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                }

                toastr.error(errorMessage);
                $submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });

    // Save Response
    $('#responseForm').submit(function(e) {
        e.preventDefault();
        console.log('Response form submitted!');

        const $form = $(this);
        const $submitBtn = $form.find('button[type="submit"]');
        const originalBtnText = $submitBtn.html();

        // Disable button and show loading
        $submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Saving...');

        const responseId = $('#responseId').val();
        const formData = $form.serialize();
        const url = responseId
            ? '{{url("")}}/response-scripts/' + responseId
            : '{{route("customer.response.scripts.store")}}';
        const method = responseId ? 'PUT' : 'POST';

        console.log('URL:', url);
        console.log('Method:', method);
        console.log('Form Data:', formData);

        $.ajax({
            url: url,
            method: method,
            data: formData,
            success: function(response) {
                console.log('Response save - Success response:', response);
                console.log('Response saved - reloading page NOW');

                // Reload page immediately
                location.reload();
            },
            error: function(xhr, status, error) {
                console.error('Error status:', status);
                console.error('Error:', error);
                console.error('Response:', xhr.responseText);

                let errorMessage = 'Error saving response. Please try again.';
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    errorMessage = xhr.responseJSON.message;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    errorMessage = Object.values(xhr.responseJSON.errors).flat().join(', ');
                }

                toastr.error(errorMessage);
                $submitBtn.prop('disabled', false).html(originalBtnText);
            }
        });
    });

    // Edit Response - Using delegated event handler
    $(document).on('click', '.editResponseBtn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('Edit Response clicked');

        const responseId = $(this).data('id');
        console.log('Response ID:', responseId);

        $.get('{{url("")}}/response-scripts/' + responseId, function(response) {
            console.log('Edit response data:', response);
            if(response.success) {
                const data = response.response;
                $('#responseModalTitle').text('Edit Response');
                $('#responseId').val(data.id);
                $('#responseTitle').val(data.title);
                $('#responseGroup').val(data.response_group_id || '');
                $('#responseContent').val(data.content);
                $('#responseShortcut').val(data.shortcut || '');
                $('#responseVariables').prop('checked', data.variables_support);
                $('#responseModal').modal('show');
            }
        }).fail(function(xhr) {
            console.error('Error loading response:', xhr.responseText);
            toastr.error('Error loading response data.');
        });
    });

    // Delete Response - Using delegated event handler
    $(document).on('click', '.deleteResponseBtn', function(e) {
        e.preventDefault();
        e.stopPropagation();
        console.log('Delete Response clicked');

        const responseId = $(this).data('id');
        console.log('Response ID to delete:', responseId);

        if(confirm('Are you sure you want to delete this response? This action cannot be undone.')) {
            console.log('Delete confirmed, making AJAX call...');

            $.ajax({
                url: '{{url("")}}/response-scripts/' + responseId,
                method: 'DELETE',
                success: function(response) {
                    console.log('Delete response:', response);
                    console.log('Delete successful - reloading page NOW');

                    // Reload page immediately - don't wait for anything
                    location.reload();
                },
                error: function(xhr, status, error) {
                    console.error('Delete error status:', status);
                    console.error('Delete error:', error);
                    console.error('Delete error response:', xhr.responseText);
                    toastr.error('Error deleting response. Please try again.');
                }
            });
        } else {
            console.log('Delete cancelled by user');
        }
    });

    // Click anywhere on card to view (except buttons) - Using delegated event handler
    $(document).on('click', '.response-card', function(e) {
        if (!$(e.target).closest('.response-actions').length && !$(e.target).closest('button').length) {
            const responseId = $(this).data('response-id');
            console.log('Card clicked, response ID:', responseId);
            $('.editResponseBtn[data-id="' + responseId + '"]').trigger('click');
        }
    });
});
</script>
@endsection

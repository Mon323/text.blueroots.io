{{-- Nexus SMS Design System --}}
<style>
/* ===== NEXUS SMS DESIGN SYSTEM ===== */

/* Color System */
:root {
  /* Primary Brand Colors - BlueRoots Inspired */
  --nexus-primary: #1e40af;
  --nexus-primary-light: #3b82f6;
  --nexus-primary-dark: #1e3a8a;
  --nexus-primary-50: #eff6ff;
  --nexus-primary-100: #dbeafe;
  --nexus-primary-500: var(--nexus-primary);
  
  /* Secondary Palette */
  --nexus-success: #10b981;
  --nexus-success-light: #34d399;
  --nexus-success-dark: #047857;
  --nexus-warning: #f59e0b;
  --nexus-warning-light: #fbbf24;
  --nexus-warning-dark: #d97706;
  --nexus-danger: #ef4444;
  --nexus-danger-light: #f87171;
  --nexus-danger-dark: #dc2626;
  
  /* Neutral System */
  --nexus-white: #ffffff;
  --nexus-gray-50: #f9fafb;
  --nexus-gray-100: #f3f4f6;
  --nexus-gray-200: #e5e7eb;
  --nexus-gray-300: #d1d5db;
  --nexus-gray-400: #9ca3af;
  --nexus-gray-500: #6b7280;
  --nexus-gray-600: #4b5563;
  --nexus-gray-700: #374151;
  --nexus-gray-800: #1f2937;
  --nexus-gray-900: #111827;
  
  /* Typography */
  --nexus-font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  --nexus-font-mono: 'JetBrains Mono', 'Fira Code', 'Courier New', monospace;
  
  /* Font Sizes */
  --nexus-text-xs: 0.75rem;    /* 12px */
  --nexus-text-sm: 0.875rem;   /* 14px */
  --nexus-text-base: 1rem;     /* 16px */
  --nexus-text-lg: 1.125rem;   /* 18px */
  --nexus-text-xl: 1.25rem;    /* 20px */
  --nexus-text-2xl: 1.5rem;    /* 24px */
  --nexus-text-3xl: 1.875rem;  /* 30px */
  --nexus-text-4xl: 2.25rem;   /* 36px */
  
  /* Spacing System */
  --nexus-space-1: 0.25rem;    /* 4px */
  --nexus-space-2: 0.5rem;     /* 8px */
  --nexus-space-3: 0.75rem;    /* 12px */
  --nexus-space-4: 1rem;       /* 16px */
  --nexus-space-5: 1.25rem;    /* 20px */
  --nexus-space-6: 1.5rem;     /* 24px */
  --nexus-space-8: 2rem;       /* 32px */
  --nexus-space-10: 2.5rem;    /* 40px */
  --nexus-space-12: 3rem;      /* 48px */
  --nexus-space-16: 4rem;      /* 64px */
  
  /* Border Radius */
  --nexus-radius-sm: 0.25rem;  /* 4px */
  --nexus-radius: 0.5rem;      /* 8px */
  --nexus-radius-lg: 0.75rem;  /* 12px */
  --nexus-radius-xl: 1rem;     /* 16px */
  
  /* Shadows */
  --nexus-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
  --nexus-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
  --nexus-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
  --nexus-shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
  
  /* Transitions */
  --nexus-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  --nexus-transition-fast: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Typography System */
.nexus-heading-1 {
  font-size: var(--nexus-text-4xl);
  font-weight: 700;
  line-height: 1.2;
  color: var(--nexus-gray-900);
  margin-bottom: var(--nexus-space-6);
}

.nexus-heading-2 {
  font-size: var(--nexus-text-3xl);
  font-weight: 600;
  line-height: 1.3;
  color: var(--nexus-gray-800);
  margin-bottom: var(--nexus-space-5);
}

.nexus-heading-3 {
  font-size: var(--nexus-text-2xl);
  font-weight: 600;
  line-height: 1.4;
  color: var(--nexus-gray-800);
  margin-bottom: var(--nexus-space-4);
}

.nexus-text-body {
  font-size: var(--nexus-text-base);
  line-height: 1.6;
  color: var(--nexus-gray-700);
}

.nexus-text-muted {
  font-size: var(--nexus-text-sm);
  color: var(--nexus-gray-500);
  line-height: 1.5;
}

/* Button System */
.nexus-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: var(--nexus-space-2);
  font-family: var(--nexus-font-family);
  font-weight: 500;
  border: 1px solid transparent;
  border-radius: var(--nexus-radius);
  transition: var(--nexus-transition);
  cursor: pointer;
  text-decoration: none;
  outline: none;
  position: relative;
  overflow: hidden;
}

.nexus-btn:focus {
  outline: 2px solid var(--nexus-primary-light);
  outline-offset: 2px;
}

.nexus-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Button Sizes */
.nexus-btn-sm {
  padding: var(--nexus-space-2) var(--nexus-space-3);
  font-size: var(--nexus-text-sm);
  min-height: 2rem;
}

.nexus-btn-md {
  padding: var(--nexus-space-3) var(--nexus-space-4);
  font-size: var(--nexus-text-base);
  min-height: 2.5rem;
}

.nexus-btn-lg {
  padding: var(--nexus-space-4) var(--nexus-space-6);
  font-size: var(--nexus-text-lg);
  min-height: 3rem;
}

/* Button Variants */
.nexus-btn-primary {
  background: linear-gradient(135deg, var(--nexus-primary) 0%, var(--nexus-primary-dark) 100%);
  color: white;
  border-color: var(--nexus-primary);
}

.nexus-btn-primary:hover {
  background: linear-gradient(135deg, var(--nexus-primary-dark) 0%, var(--nexus-primary) 100%);
  transform: translateY(-1px);
  box-shadow: var(--nexus-shadow-lg);
}

.nexus-btn-success {
  background: linear-gradient(135deg, var(--nexus-success) 0%, var(--nexus-success-dark) 100%);
  color: white;
  border-color: var(--nexus-success);
}

.nexus-btn-success:hover {
  background: linear-gradient(135deg, var(--nexus-success-dark) 0%, var(--nexus-success) 100%);
  transform: translateY(-1px);
  box-shadow: var(--nexus-shadow-lg);
}

.nexus-btn-warning {
  background: linear-gradient(135deg, var(--nexus-warning) 0%, var(--nexus-warning-dark) 100%);
  color: white;
  border-color: var(--nexus-warning);
}

.nexus-btn-danger {
  background: linear-gradient(135deg, var(--nexus-danger) 0%, var(--nexus-danger-dark) 100%);
  color: white;
  border-color: var(--nexus-danger);
}

.nexus-btn-outline {
  background: transparent;
  border-color: var(--nexus-gray-300);
  color: var(--nexus-gray-700);
}

.nexus-btn-outline:hover {
  background: var(--nexus-gray-50);
  border-color: var(--nexus-primary);
  color: var(--nexus-primary);
}

.nexus-btn-ghost {
  background: transparent;
  border: none;
  color: var(--nexus-gray-600);
}

.nexus-btn-ghost:hover {
  background: var(--nexus-gray-100);
  color: var(--nexus-gray-800);
}

/* Card System */
.nexus-card {
  background: var(--nexus-white);
  border-radius: var(--nexus-radius-lg);
  box-shadow: var(--nexus-shadow);
  border: 1px solid var(--nexus-gray-200);
  overflow: hidden;
  transition: var(--nexus-transition);
}

.nexus-card:hover {
  box-shadow: var(--nexus-shadow-lg);
  transform: translateY(-2px);
}

.nexus-card-header {
  padding: var(--nexus-space-6);
  border-bottom: 1px solid var(--nexus-gray-200);
  background: var(--nexus-gray-50);
}

.nexus-card-body {
  padding: var(--nexus-space-6);
}

.nexus-card-footer {
  padding: var(--nexus-space-6);
  border-top: 1px solid var(--nexus-gray-200);
  background: var(--nexus-gray-50);
  display: flex;
  justify-content: flex-end;
  gap: var(--nexus-space-3);
}

/* Form System */
.nexus-form-group {
  margin-bottom: var(--nexus-space-5);
}

.nexus-form-label {
  display: block;
  font-weight: 500;
  color: var(--nexus-gray-700);
  margin-bottom: var(--nexus-space-2);
  font-size: var(--nexus-text-sm);
}

.nexus-form-input {
  width: 100%;
  padding: var(--nexus-space-3) var(--nexus-space-4);
  border: 1px solid var(--nexus-gray-300);
  border-radius: var(--nexus-radius);
  font-size: var(--nexus-text-base);
  transition: var(--nexus-transition);
  background: var(--nexus-white);
}

.nexus-form-input:focus {
  outline: none;
  border-color: var(--nexus-primary);
  box-shadow: 0 0 0 3px var(--nexus-primary-50);
}

.nexus-form-input:invalid {
  border-color: var(--nexus-danger);
}

.nexus-form-textarea {
  resize: vertical;
  min-height: 100px;
}

.nexus-form-select {
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
  background-position: right 0.5rem center;
  background-repeat: no-repeat;
  background-size: 1.5em 1.5em;
  padding-right: 2.5rem;
}

/* Alert System */
.nexus-alert {
  padding: var(--nexus-space-4);
  border-radius: var(--nexus-radius);
  border: 1px solid transparent;
  margin-bottom: var(--nexus-space-4);
  display: flex;
  align-items: start;
  gap: var(--nexus-space-3);
}

.nexus-alert-success {
  background: #ecfdf5;
  color: var(--nexus-success-dark);
  border-color: #a7f3d0;
}

.nexus-alert-warning {
  background: #fffbeb;
  color: var(--nexus-warning-dark);
  border-color: #fde68a;
}

.nexus-alert-danger {
  background: #fef2f2;
  color: var(--nexus-danger-dark);
  border-color: #fecaca;
}

.nexus-alert-info {
  background: var(--nexus-primary-50);
  color: var(--nexus-primary-dark);
  border-color: var(--nexus-primary-100);
}

/* Badge System */
.nexus-badge {
  display: inline-flex;
  align-items: center;
  padding: var(--nexus-space-1) var(--nexus-space-2);
  font-size: var(--nexus-text-xs);
  font-weight: 500;
  border-radius: var(--nexus-radius-sm);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.nexus-badge-success {
  background: var(--nexus-success-light);
  color: var(--nexus-success-dark);
}

.nexus-badge-warning {
  background: var(--nexus-warning-light);
  color: var(--nexus-warning-dark);
}

.nexus-badge-danger {
  background: var(--nexus-danger-light);
  color: var(--nexus-danger-dark);
}

.nexus-badge-primary {
  background: var(--nexus-primary-light);
  color: var(--nexus-primary-dark);
}

.nexus-badge-gray {
  background: var(--nexus-gray-200);
  color: var(--nexus-gray-700);
}

/* Progress System */
.nexus-progress {
  width: 100%;
  height: 0.5rem;
  background: var(--nexus-gray-200);
  border-radius: var(--nexus-radius-sm);
  overflow: hidden;
}

.nexus-progress-bar {
  height: 100%;
  background: linear-gradient(90deg, var(--nexus-primary-light), var(--nexus-primary));
  transition: width var(--nexus-transition);
  border-radius: inherit;
}

/* Table System */
.nexus-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  background: var(--nexus-white);
  border-radius: var(--nexus-radius-lg);
  overflow: hidden;
  box-shadow: var(--nexus-shadow);
}

.nexus-table th {
  background: var(--nexus-gray-50);
  color: var(--nexus-gray-700);
  font-weight: 600;
  text-align: left;
  padding: var(--nexus-space-4);
  border-bottom: 1px solid var(--nexus-gray-200);
  font-size: var(--nexus-text-sm);
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.nexus-table td {
  padding: var(--nexus-space-4);
  border-bottom: 1px solid var(--nexus-gray-100);
  vertical-align: middle;
}

.nexus-table tr:hover {
  background: var(--nexus-gray-50);
}

/* Layout System */
.nexus-container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 var(--nexus-space-4);
}

.nexus-sidebar {
  background: var(--nexus-white);
  border-right: 1px solid var(--nexus-gray-200);
  height: 100vh;
  overflow-y: auto;
}

.nexus-main-content {
  background: var(--nexus-gray-50);
  min-height: 100vh;
  padding: var(--nexus-space-6);
}

.nexus-page-header {
  background: var(--nexus-white);
  border-bottom: 1px solid var(--nexus-gray-200);
  padding: var(--nexus-space-6) 0;
  margin-bottom: var(--nexus-space-6);
}

/* Navigation System */
.nexus-nav {
  padding: var(--nexus-space-4) 0;
}

.nexus-nav-item {
  display: block;
  padding: var(--nexus-space-3) var(--nexus-space-4);
  color: var(--nexus-gray-600);
  text-decoration: none;
  transition: var(--nexus-transition);
  border-radius: var(--nexus-radius);
  margin: var(--nexus-space-1) var(--nexus-space-2);
}

.nexus-nav-item:hover {
  background: var(--nexus-primary-50);
  color: var(--nexus-primary);
  text-decoration: none;
}

.nexus-nav-item.active {
  background: var(--nexus-primary);
  color: white;
}

.nexus-nav-icon {
  width: 1.25rem;
  height: 1.25rem;
  margin-right: var(--nexus-space-3);
}

/* Modal System */
.nexus-modal-backdrop {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.5);
  z-index: 1000;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: var(--nexus-space-4);
}

.nexus-modal {
  background: var(--nexus-white);
  border-radius: var(--nexus-radius-lg);
  box-shadow: var(--nexus-shadow-xl);
  max-width: 600px;
  width: 100%;
  max-height: 90vh;
  overflow-y: auto;
}

.nexus-modal-header {
  padding: var(--nexus-space-6);
  border-bottom: 1px solid var(--nexus-gray-200);
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.nexus-modal-body {
  padding: var(--nexus-space-6);
}

.nexus-modal-footer {
  padding: var(--nexus-space-6);
  border-top: 1px solid var(--nexus-gray-200);
  display: flex;
  justify-content: flex-end;
  gap: var(--nexus-space-3);
}

/* Utility Classes */
.nexus-sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.nexus-loading {
  display: inline-block;
  width: 1.5rem;
  height: 1.5rem;
  border: 2px solid var(--nexus-gray-300);
  border-radius: 50%;
  border-top-color: var(--nexus-primary);
  animation: nexus-spin 1s linear infinite;
}

@keyframes nexus-spin {
  to { transform: rotate(360deg); }
}

/* Responsive Design */
@media (max-width: 768px) {
  .nexus-container {
    padding: 0 var(--nexus-space-3);
  }
  
  .nexus-main-content {
    padding: var(--nexus-space-4);
  }
  
  .nexus-btn-lg {
    padding: var(--nexus-space-3) var(--nexus-space-5);
    font-size: var(--nexus-text-base);
  }
  
  .nexus-modal {
    margin: var(--nexus-space-2);
  }
  
  .nexus-table {
    font-size: var(--nexus-text-sm);
  }
  
  .nexus-card-body,
  .nexus-card-header,
  .nexus-card-footer {
    padding: var(--nexus-space-4);
  }
}

/* Dark Mode Support */
@media (prefers-color-scheme: dark) {
  :root {
    --nexus-gray-50: #1f2937;
    --nexus-gray-100: #374151;
    --nexus-gray-200: #4b5563;
    --nexus-white: #1f2937;
  }
}

/* Accessibility Enhancements */
@media (prefers-reduced-motion: reduce) {
  :root {
    --nexus-transition: none;
    --nexus-transition-fast: none;
  }
  
  .nexus-loading {
    animation: none;
  }
}

/* Focus Styles for Better Accessibility */
.nexus-btn:focus-visible,
.nexus-form-input:focus-visible,
.nexus-nav-item:focus-visible {
  outline: 2px solid var(--nexus-primary);
  outline-offset: 2px;
}
</style>
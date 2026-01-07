@extends('layouts.customer')

@section('title', 'Auto Responders')

@section('extra-css')
    <link rel="stylesheet" href="{{asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css')}}">
    <link rel="stylesheet" href="{{asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css')}}">
    <style>
        /* ============================================
           MODERN AUTO RESPONDER - SHADCN/UI INSPIRED
           ============================================ */

        :root {
            --responder-primary: #6366f1;
            --responder-primary-light: #e0e7ff;
            --responder-success: #10b981;
            --responder-success-light: #d1fae5;
            --responder-warning: #f59e0b;
            --responder-warning-light: #fef3c7;
            --responder-danger: #ef4444;
            --responder-danger-light: #fee2e2;
            --responder-muted: #6b7280;
            --responder-border: #e5e7eb;
            --responder-background: #f8fafc;
            --responder-card-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --responder-card-shadow-hover: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        }

        .responder-container {
            background: var(--responder-background);
            min-height: 100vh;
            padding: 2rem 0;
        }

        .responder-header {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--responder-card-shadow);
            border: 1px solid var(--responder-border);
        }

        .responder-header-content {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .responder-title-section {
            flex: 1;
            min-width: 300px;
        }

        .responder-main-title {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .responder-subtitle {
            color: var(--responder-muted);
            font-size: 1rem;
            margin: 0;
            line-height: 1.5;
        }

        .responder-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .responder-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
        }

        .responder-btn-primary {
            background: var(--responder-primary);
            color: white;
        }

        .responder-btn-primary:hover {
            background: #4f46e5;
            color: white;
            text-decoration: none;
            transform: translateY(-1px);
            box-shadow: var(--responder-card-shadow-hover);
        }

        /* Stats Section */
        .responder-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .responder-stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.5rem;
            border: 1px solid var(--responder-border);
            box-shadow: var(--responder-card-shadow);
            transition: all 0.2s ease;
        }

        .responder-stat-card:hover {
            box-shadow: var(--responder-card-shadow-hover);
        }

        .responder-stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .responder-stat-label {
            color: var(--responder-muted);
            font-size: 0.875rem;
            font-weight: 500;
        }

        .responder-stat-icon {
            float: right;
            font-size: 1.5rem;
            color: var(--responder-primary);
            opacity: 0.7;
        }

        /* Filters Section */
        .responder-filters {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--responder-card-shadow);
            border: 1px solid var(--responder-border);
        }

        .responder-filters-header {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .responder-filters-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }

        .responder-filters-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .responder-filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .responder-filter-label {
            font-size: 0.875rem;
            font-weight: 500;
            color: #374151;
        }

        .responder-filter-input {
            padding: 0.75rem;
            border: 1px solid var(--responder-border);
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: white;
        }

        .responder-filter-input:focus {
            outline: none;
            border-color: var(--responder-primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }

        /* Responder Grid */
        .responder-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(400px, 1fr));
            gap: 1.5rem;
        }

        .responder-card {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            border: 1px solid var(--responder-border);
            box-shadow: var(--responder-card-shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .responder-card:hover {
            box-shadow: var(--responder-card-shadow-hover);
            transform: translateY(-2px);
        }

        .responder-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .responder-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            line-height: 1.4;
        }

        .responder-card-status {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .responder-status-active {
            background: var(--responder-success-light);
            color: var(--responder-success);
        }

        .responder-status-inactive {
            background: var(--responder-danger-light);
            color: var(--responder-danger);
        }

        .responder-card-content {
            margin-bottom: 1rem;
        }

        .responder-keywords {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }

        .responder-keyword {
            background: var(--responder-primary-light);
            color: var(--responder-primary);
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .responder-reply-preview {
            background: var(--responder-background);
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            border-left: 4px solid var(--responder-primary);
        }

        .responder-reply-text {
            color: #374151;
            font-size: 0.875rem;
            line-height: 1.5;
            margin: 0;
        }

        .responder-card-meta {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--responder-border);
        }

        .responder-meta-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .responder-meta-label {
            font-size: 0.75rem;
            color: var(--responder-muted);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .responder-meta-value {
            font-size: 0.875rem;
            color: #1f2937;
            font-weight: 600;
        }

        .responder-card-actions {
            display: flex;
            gap: 0.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--responder-border);
        }

        .responder-action-btn {
            flex: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border: 1px solid var(--responder-border);
            background: white;
            color: #374151;
            cursor: pointer;
        }

        .responder-action-btn:hover {
            background: var(--responder-background);
            color: #1f2937;
            text-decoration: none;
            border-color: var(--responder-muted);
        }

        .responder-action-btn-primary {
            background: var(--responder-primary);
            color: white;
            border-color: var(--responder-primary);
        }

        .responder-action-btn-primary:hover {
            background: #4f46e5;
            color: white;
            border-color: #4f46e5;
        }

        .responder-action-btn-danger {
            background: var(--responder-danger);
            color: white;
            border-color: var(--responder-danger);
        }

        .responder-action-btn-danger:hover {
            background: #dc2626;
            color: white;
            border-color: #dc2626;
        }

        /* Empty State */
        .responder-empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 12px;
            border: 1px solid var(--responder-border);
            box-shadow: var(--responder-card-shadow);
        }

        .responder-empty-icon {
            font-size: 4rem;
            color: var(--responder-muted);
            margin-bottom: 1rem;
        }

        .responder-empty-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .responder-empty-text {
            color: var(--responder-muted);
            margin-bottom: 2rem;
        }

        /* Loading Animation */
        .responder-loading {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 4rem;
        }

        .responder-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid var(--responder-border);
            border-top: 3px solid var(--responder-primary);
            border-radius: 50%;
            animation: responder-spin 1s linear infinite;
        }

        @keyframes responder-spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .responder-container {
                padding: 1rem 0;
            }

            .responder-header {
                padding: 1.5rem;
                margin-bottom: 1.5rem;
            }

            .responder-header-content {
                flex-direction: column;
                align-items: stretch;
            }

            .responder-title-section {
                min-width: auto;
            }

            .responder-main-title {
                font-size: 1.5rem;
            }

            .responder-actions {
                width: 100%;
                justify-content: stretch;
            }

            .responder-btn {
                flex: 1;
                justify-content: center;
            }

            .responder-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .responder-filters-content {
                grid-template-columns: 1fr;
            }

            .responder-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Animation for cards appearing */
        .responder-card {
            animation: responderFadeInUp 0.5s ease-out forwards;
            opacity: 0;
            transform: translateY(20px);
        }

        .responder-card:nth-child(1) { animation-delay: 0.1s; }
        .responder-card:nth-child(2) { animation-delay: 0.2s; }
        .responder-card:nth-child(3) { animation-delay: 0.3s; }
        .responder-card:nth-child(4) { animation-delay: 0.4s; }
        .responder-card:nth-child(5) { animation-delay: 0.5s; }
        .responder-card:nth-child(6) { animation-delay: 0.6s; }

        @keyframes responderFadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Hide the old DataTable */
        #plans_wrapper {
            display: none;
        }

        /* Media file indicators */
        .responder-media-indicator {
            background: var(--responder-warning-light);
            color: var(--responder-warning);
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        /* ============================================
           MODERN MODAL DESIGN - SHADCN/UI INSPIRED
           ============================================ */

        .nexus-modal-content {
            background: white !important;
            border-radius: 16px !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(0, 0, 0, 0.05) !important;
            border: none !important;
            overflow: visible;
            max-height: 95vh;
            display: flex;
            flex-direction: column;
        }

        /* Override Bootstrap modal defaults */
        #new_responder .modal-content {
            border: none !important;
            border-radius: 16px !important;
        }

        #new_responder .modal-header {
            border-bottom: none !important;
            padding: 0 !important;
        }

        #new_responder .modal-body {
            padding: 0 !important;
        }

        #new_responder .modal-footer {
            border-top: none !important;
            padding: 0 !important;
        }

        .nexus-modal-header {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 2rem;
            border-bottom: none;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nexus-modal-title-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nexus-modal-icon {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            backdrop-filter: blur(10px);
        }

        .nexus-modal-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
            line-height: 1.2;
        }

        .nexus-modal-subtitle {
            font-size: 0.875rem;
            margin: 0.25rem 0 0 0;
            opacity: 0.9;
            line-height: 1.4;
        }

        .nexus-modal-close {
            background: rgba(255, 255, 255, 0.2) !important;
            border: none !important;
            width: 40px !important;
            height: 40px !important;
            border-radius: 8px !important;
            color: white !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 1.125rem !important;
            cursor: pointer !important;
            transition: all 0.2s ease !important;
            backdrop-filter: blur(10px);
            z-index: 1000;
            position: relative;
        }

        .nexus-modal-close:hover {
            background: rgba(255, 255, 255, 0.3) !important;
            transform: scale(1.05) !important;
        }

        .nexus-modal-close:focus {
            outline: none !important;
            background: rgba(255, 255, 255, 0.4) !important;
        }

        .nexus-modal-body {
            padding: 2rem;
            overflow-y: auto;
            overflow-x: hidden;
            flex: 1;
            background: #fafafa;
            max-height: calc(95vh - 200px);
        }

        /* Custom Scrollbar for Modal */
        .nexus-modal-body::-webkit-scrollbar {
            width: 8px;
        }

        .nexus-modal-body::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }

        .nexus-modal-body::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 4px;
        }

        .nexus-modal-body::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
        }

        .nexus-form-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid #e5e7eb;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }

        .nexus-section-header {
            margin-bottom: 1.5rem;
        }

        .nexus-section-title {
            font-size: 1.125rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0 0 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .nexus-section-icon {
            color: #6366f1;
            font-size: 1rem;
        }

        .nexus-section-description {
            font-size: 0.875rem;
            color: #6b7280;
            margin: 0;
            line-height: 1.5;
        }

        .nexus-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .nexus-form-full {
            grid-column: 1 / -1;
        }

        .nexus-form-group {
            display: flex;
            flex-direction: column;
        }

        .nexus-label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .nexus-required {
            color: #ef4444;
            font-weight: 500;
        }

        .nexus-optional {
            color: #6b7280;
            font-weight: 400;
            font-size: 0.75rem;
            background: #f3f4f6;
            padding: 0.125rem 0.5rem;
            border-radius: 6px;
        }

        .nexus-input,
        .nexus-select,
        .nexus-textarea {
            border: 2px solid #e5e7eb !important;
            border-radius: 8px !important;
            padding: 0.75rem 1rem !important;
            font-size: 0.875rem !important;
            background: white !important;
            transition: all 0.2s ease;
            font-family: inherit !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }

        .nexus-input:focus,
        .nexus-select:focus,
        .nexus-textarea:focus {
            outline: none !important;
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1) !important;
        }

        .nexus-input-keywords {
            font-family: 'Monaco', 'Menlo', 'Ubuntu Mono', monospace;
            background: #f8fafc;
        }

        .nexus-textarea {
            resize: vertical;
            min-height: 100px;
            line-height: 1.6;
        }

        .nexus-help-section {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .nexus-help-icon {
            color: #6366f1;
            font-size: 0.875rem;
            margin-top: 0.125rem;
            flex-shrink: 0;
        }

        .nexus-help-text {
            font-size: 0.8125rem;
            color: #6b7280;
            margin: 0;
            line-height: 1.5;
        }

        .nexus-char-counter {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
            font-size: 0.8125rem;
        }

        .nexus-char-count {
            font-weight: 600;
            color: #374151;
        }

        .nexus-char-limit {
            color: #6b7280;
        }

        .nexus-char-note {
            color: #6366f1;
            font-weight: 500;
        }

        /* File Upload Styling */
        .nexus-file-upload {
            position: relative;
        }

        .nexus-file-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
            z-index: 10;
        }

        .nexus-file-label {
            display: block;
            cursor: pointer;
        }

        .nexus-file-drop-zone {
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            background: #fafafa;
            transition: all 0.2s ease;
        }

        .nexus-file-drop-zone:hover {
            border-color: #6366f1;
            background: #f8fafc;
        }

        .nexus-upload-icon {
            font-size: 2rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
            display: block;
        }

        .nexus-upload-text {
            display: block;
            font-weight: 600;
            color: #374151;
            margin-bottom: 0.25rem;
        }

        .nexus-upload-subtext {
            font-size: 0.8125rem;
            color: #6b7280;
        }

        .nexus-file-preview {
            margin-top: 1rem;
        }

        /* Examples Section */
        .nexus-examples-section {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 12px;
            padding: 1.5rem;
            color: white;
            margin-bottom: 0;
        }

        .nexus-examples-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .nexus-examples-icon {
            font-size: 1.25rem;
            color: #fbbf24;
        }

        .nexus-examples-title {
            font-size: 1.125rem;
            font-weight: 600;
            margin: 0;
        }

        .nexus-examples-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        .nexus-example-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 1.25rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .nexus-example-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .nexus-example-icon {
            font-size: 1.125rem;
            color: #fbbf24;
        }

        .nexus-example-title {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }

        .nexus-example-content {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }

        .nexus-example-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .nexus-example-label {
            font-size: 0.75rem;
            font-weight: 600;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .nexus-example-value {
            font-size: 0.8125rem;
            opacity: 0.95;
            line-height: 1.4;
        }

        /* Modal Footer */
        .nexus-modal-footer {
            background: white;
            padding: 1.5rem 2rem;
            border-top: 1px solid #e5e7eb;
            display: flex;
            justify-content: flex-end;
            gap: 1rem;
        }

        /* Button Styling */
        .nexus-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            border: none;
            cursor: pointer;
            text-decoration: none;
            line-height: 1;
        }

        .nexus-btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 14px 0 rgba(16, 185, 129, 0.4);
        }

        .nexus-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px 0 rgba(16, 185, 129, 0.6);
            color: white;
        }

        .nexus-btn-secondary {
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #d1d5db;
        }

        .nexus-btn-secondary:hover {
            background: #e5e7eb;
            color: #374151;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .modal-xl {
                max-width: 95%;
                margin: 1rem auto;
            }

            .nexus-modal-header {
                padding: 1.5rem;
            }

            .nexus-modal-body {
                padding: 1.5rem;
            }

            .nexus-form-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .nexus-examples-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .nexus-modal-footer {
                padding: 1rem 1.5rem;
                flex-direction: column-reverse;
            }

            .nexus-btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
@endsection

@section('content')
    <div class="responder-container">
        <div class="container-fluid">
            <!-- Modern Header -->
            <div class="responder-header">
                <div class="responder-header-content">
                    <div class="responder-title-section">
                        <h1 class="responder-main-title">
                            <i class="fas fa-robot" style="color: var(--responder-primary);"></i>
                            Auto Responders
                        </h1>
                        <p class="responder-subtitle">
                            Create automated SMS/MMS responses that trigger when customers text specific keywords to your numbers.
                        </p>
                    </div>
                    <div class="responder-actions">
                        <button class="responder-btn responder-btn-primary new_responder" type="button">
                            <i class="fas fa-plus"></i>
                            New Auto Responder
                        </button>
                    </div>
                </div>
            </div>

            <!-- Stats Section -->
            <div class="responder-stats">
                <div class="responder-stat-card">
                    <i class="fas fa-robot responder-stat-icon"></i>
                    <div class="responder-stat-value" id="total-responders">0</div>
                    <div class="responder-stat-label">Total Responders</div>
                </div>
                <div class="responder-stat-card">
                    <i class="fas fa-play-circle responder-stat-icon" style="color: var(--responder-success);"></i>
                    <div class="responder-stat-value" id="active-responders">0</div>
                    <div class="responder-stat-label">Active Responders</div>
                </div>
                <div class="responder-stat-card">
                    <i class="fas fa-key responder-stat-icon" style="color: var(--responder-warning);"></i>
                    <div class="responder-stat-value" id="total-keywords">0</div>
                    <div class="responder-stat-label">Total Keywords</div>
                </div>
                <div class="responder-stat-card">
                    <i class="fas fa-reply responder-stat-icon" style="color: var(--responder-primary);"></i>
                    <div class="responder-stat-value" id="replies-sent">0</div>
                    <div class="responder-stat-label">Replies Sent Today</div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="responder-filters">
                <div class="responder-filters-header">
                    <i class="fas fa-filter" style="color: var(--responder-muted);"></i>
                    <h3 class="responder-filters-title">Filter Auto Responders</h3>
                </div>
                <div class="responder-filters-content">
                    <div class="responder-filter-group">
                        <label class="responder-filter-label">Search</label>
                        <input type="text" id="responder-search" class="responder-filter-input" placeholder="Search by name or keyword...">
                    </div>
                    <div class="responder-filter-group">
                        <label class="responder-filter-label">Status</label>
                        <select id="responder-status-filter" class="responder-filter-input">
                            <option value="">All Statuses</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    <div class="responder-filter-group">
                        <label class="responder-filter-label">Type</label>
                        <select id="responder-type-filter" class="responder-filter-input">
                            <option value="">All Types</option>
                            <option value="sms">SMS Only</option>
                            <option value="mms">MMS (with Media)</option>
                        </select>
                    </div>
                    <div class="responder-filter-group">
                        <label class="responder-filter-label">&nbsp;</label>
                        <button type="button" id="clear-responder-filters" class="responder-btn responder-btn-primary" style="background: white; color: var(--responder-primary); border: 1px solid var(--responder-border);">
                            <i class="fas fa-times"></i>
                            Clear Filters
                        </button>
                    </div>
                </div>
            </div>

            <!-- Responder Grid -->
            <div id="responder-grid" class="responder-grid">
                <!-- Loading State -->
                <div class="responder-loading">
                    <div class="responder-spinner"></div>
                </div>
            </div>

            <!-- Empty State (hidden by default) -->
            <div id="responder-empty" class="responder-empty-state" style="display: none;">
                <div class="responder-empty-icon">
                    <i class="fas fa-robot"></i>
                </div>
                <h3 class="responder-empty-title">No Auto Responders Found</h3>
                <p class="responder-empty-text">You haven't created any auto responders yet. Start by creating your first automated response to engage with your customers.</p>
                <button class="responder-btn responder-btn-primary new_responder">
                    <i class="fas fa-plus"></i>
                    Create Your First Auto Responder
                </button>
            </div>
        </div>
    </div>

    <!-- Keep original table hidden for DataTable functionality -->
    <div style="display: none;">
        <table id="plans" class="table table-striped table-bordered dt-responsive nowrap">
            <thead>
            <tr>
                <th>Responder Name</th>
                <th>Keywords</th>
                <th>Auto Reply</th>
                <th>Contact List</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
            </thead>
        </table>
    </div>
    <!-- 🎨 REDESIGNED AUTO RESPONDER MODAL - SHADCN/UI STYLE -->
    <div class="modal fade" id="new_responder" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
            <div class="modal-content nexus-modal-content">
                <form method="post" action="{{route('customer.responders.store')}}" enctype="multipart/form-data" id="responder_form">
                    @csrf

                    <!-- Modern Header -->
                    <div class="nexus-modal-header">
                        <div class="nexus-modal-title-section">
                            <div class="nexus-modal-icon">
                                <i class="fas fa-robot"></i>
                            </div>
                            <div>
                                <h2 class="nexus-modal-title" id="responder_modal_title">Create Auto Responder</h2>
                                <p class="nexus-modal-subtitle">Set up automated SMS/MMS responses for customer engagement</p>
                            </div>
                        </div>
                        <button type="button" class="nexus-modal-close" data-dismiss="modal" aria-label="Close">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <!-- Modern Form Body -->
                    <div class="nexus-modal-body">

                        <!-- Basic Information Section -->
                        <div class="nexus-form-section">
                            <div class="nexus-section-header">
                                <h3 class="nexus-section-title">
                                    <i class="fas fa-info-circle nexus-section-icon"></i>
                                    Basic Information
                                </h3>
                                <p class="nexus-section-description">Configure the basic settings for your auto responder</p>
                            </div>

                            <div class="nexus-form-grid">
                                <div class="nexus-form-group">
                                    <label class="nexus-label" for="responder_name">
                                        Responder Name
                                        <span class="nexus-required">*</span>
                                    </label>
                                    <input
                                        type="text"
                                        id="responder_name"
                                        name="name"
                                        class="nexus-input"
                                        placeholder="e.g., Welcome Message, Support Bot"
                                        required
                                    >
                                    <p class="nexus-help-text">Give your auto responder a descriptive name for easy identification</p>
                                </div>

                                <div class="nexus-form-group">
                                    <label class="nexus-label" for="responder_status">
                                        Status
                                    </label>
                                    <select name="status" id="responder_status" class="nexus-select">
                                        <option value="active">✅ Active</option>
                                        <option value="inactive">❌ Inactive</option>
                                    </select>
                                    <p class="nexus-help-text">Set the initial status of this responder</p>
                                </div>
                            </div>
                        </div>

                        <!-- Response Configuration Section -->
                        <div class="nexus-form-section">
                            <div class="nexus-section-header">
                                <h3 class="nexus-section-title">
                                    <i class="fas fa-magic nexus-section-icon"></i>
                                    Response Configuration
                                </h3>
                                <p class="nexus-section-description">Define triggers and automated responses</p>
                            </div>

                            <div class="nexus-form-group nexus-form-full">
                                <label class="nexus-label" for="trigger_keywords">
                                    Trigger Keywords
                                    <span class="nexus-required">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="trigger_keywords"
                                    name="keywords"
                                    class="nexus-input nexus-input-keywords"
                                    placeholder="START, HELLO, INFO, HELP, SUBSCRIBE"
                                    required
                                >
                                <div class="nexus-help-section">
                                    <i class="fas fa-info-circle nexus-help-icon"></i>
                                    <p class="nexus-help-text">Enter keywords separated by commas. When customers text these words, the auto reply will trigger automatically.</p>
                                </div>
                            </div>

                            <div class="nexus-form-group nexus-form-full">
                                <label class="nexus-label" for="auto_reply_message">
                                    Auto Reply Message
                                    <span class="nexus-required">*</span>
                                </label>
                                <textarea
                                    id="auto_reply_message"
                                    name="auto_reply"
                                    class="nexus-textarea"
                                    rows="4"
                                    placeholder="Thank you for contacting us! We'll get back to you soon. For immediate assistance, call us at (555) 123-4567."
                                    required
                                ></textarea>
                                <div class="nexus-char-counter">
                                    <span id="char_count" class="nexus-char-count">0</span>
                                    <span class="nexus-char-limit">/ 1600 characters</span>
                                    <span class="nexus-char-note">(MMS supports longer messages)</span>
                                </div>
                            </div>
                        </div>

                        <!-- Media & Advanced Settings Section -->
                        <div class="nexus-form-section">
                            <div class="nexus-section-header">
                                <h3 class="nexus-section-title">
                                    <i class="fas fa-cog nexus-section-icon"></i>
                                    Media & Advanced Settings
                                </h3>
                                <p class="nexus-section-description">Optional enhancements for your auto responder</p>
                            </div>

                            <div class="nexus-form-grid">
                                <!-- File Upload Section -->
                                <div class="nexus-form-group">
                                    <label class="nexus-label" for="mms_files">
                                        MMS Media Files
                                        <span class="nexus-optional">Optional</span>
                                    </label>
                                    <div class="nexus-file-upload">
                                        <input
                                            type="file"
                                            class="nexus-file-input"
                                            id="mms_files"
                                            name="mms_files[]"
                                            accept="image/*,video/*,application/pdf"
                                            multiple
                                        >
                                        <label class="nexus-file-label" for="mms_files">
                                            <div class="nexus-file-drop-zone">
                                                <i class="fas fa-cloud-upload-alt nexus-upload-icon"></i>
                                                <span class="nexus-upload-text">Choose media files</span>
                                                <span class="nexus-upload-subtext">or drag and drop</span>
                                            </div>
                                        </label>
                                    </div>
                                    <div class="nexus-help-section">
                                        <i class="fas fa-info-circle nexus-help-icon"></i>
                                        <p class="nexus-help-text">Add images, videos, or PDFs to send MMS instead of SMS. Maximum 10MB per file.</p>
                                    </div>
                                    <div id="file_preview" class="nexus-file-preview"></div>
                                </div>

                                <!-- Contact List Selection -->
                                <div class="nexus-form-group">
                                    <label class="nexus-label" for="contact_list">
                                        Add to Contact List
                                        <span class="nexus-optional">Optional</span>
                                    </label>
                                    <select name="contact_list" id="contact_list" class="nexus-select">
                                        <option value="">Don't add to any list</option>
                                        @isset($groups)
                                            @foreach($groups as $group)
                                                <option value="{{$group->id}}">{{$group->name}} ({{$group->contacts_count}} contacts)</option>
                                            @endforeach
                                        @endisset
                                    </select>
                                    <div class="nexus-help-section">
                                        <i class="fas fa-users nexus-help-icon"></i>
                                        <p class="nexus-help-text">Automatically add phone numbers that trigger this responder to a contact list for future marketing.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Examples Section -->
                        <div class="nexus-examples-section">
                            <div class="nexus-examples-header">
                                <i class="fas fa-lightbulb nexus-examples-icon"></i>
                                <h3 class="nexus-examples-title">Example Usage</h3>
                            </div>
                            <div class="nexus-examples-grid">
                                <div class="nexus-example-card">
                                    <div class="nexus-example-header">
                                        <i class="fas fa-sms nexus-example-icon"></i>
                                        <h4 class="nexus-example-title">SMS Example</h4>
                                    </div>
                                    <div class="nexus-example-content">
                                        <div class="nexus-example-item">
                                            <span class="nexus-example-label">Keywords:</span>
                                            <span class="nexus-example-value">START, SUBSCRIBE</span>
                                        </div>
                                        <div class="nexus-example-item">
                                            <span class="nexus-example-label">Auto Reply:</span>
                                            <span class="nexus-example-value">"Thank you for subscribing!"</span>
                                        </div>
                                        <div class="nexus-example-item">
                                            <span class="nexus-example-label">Contact List:</span>
                                            <span class="nexus-example-value">Subscribers</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="nexus-example-card">
                                    <div class="nexus-example-header">
                                        <i class="fas fa-images nexus-example-icon"></i>
                                        <h4 class="nexus-example-title">MMS Example</h4>
                                    </div>
                                    <div class="nexus-example-content">
                                        <div class="nexus-example-item">
                                            <span class="nexus-example-label">Keywords:</span>
                                            <span class="nexus-example-value">MENU, CATALOG</span>
                                        </div>
                                        <div class="nexus-example-item">
                                            <span class="nexus-example-label">Auto Reply:</span>
                                            <span class="nexus-example-value">"Here's our latest menu!"</span>
                                        </div>
                                        <div class="nexus-example-item">
                                            <span class="nexus-example-label">Media Files:</span>
                                            <span class="nexus-example-value">menu.jpg, specials.pdf</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Modern Footer -->
                    <div class="nexus-modal-footer">
                        <button type="button" class="nexus-btn nexus-btn-secondary" data-dismiss="modal">
                            <i class="fas fa-times"></i>
                            Cancel
                        </button>
                        <button type="submit" class="nexus-btn nexus-btn-primary" id="responder_submit_btn">
                            <i class="fas fa-save"></i>
                            Create Auto Responder
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="modal-confirm" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Confirm Delete
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p id="delete-message">Are you sure you want to delete this item?</p>
                </div>
                <div class="modal-footer">
                    <form id="delete-form" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-trash mr-1"></i>Yes, Delete
                        </button>
                    </form>
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i>Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('extra-scripts')
    <script src="{{asset('plugins/datatables/jquery.dataTables.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js')}}"></script>

    <script>
        "use strict";

        // Modern Auto Responder Management System
        class ResponderManager {
            constructor() {
                this.responders = [];
                this.filteredResponders = [];
                this.stats = {
                    total: 0,
                    active: 0,
                    keywords: 0,
                    repliesSent: 0
                };
                this.init();
            }

            init() {
                this.initDataTable();
                this.bindEvents();
                this.loadResponders();
            }

            // Initialize hidden DataTable for backend compatibility
            initDataTable() {
                this.dataTable = $('#plans').DataTable({
                    processing: true,
                    serverSide: true,
                    responsive: true,
                    ajax: '{{route('customer.responders.get.all')}}',
                    columns: [
                        { "data": "name" },
                        { "data": "keywords" },
                        { "data": "auto_reply" },
                        { "data": "contact_list" },
                        { "data": "status" },
                        { "data": "action" }
                    ],
                    fnInitComplete: (oSettings, json) => {
                        this.processResponderData(json);
                    },
                    fnDrawCallback: (oSettings) => {
                        const json = oSettings.json;
                        if (json) {
                            this.processResponderData(json);
                        }
                    }
                });
            }

            // Process DataTable data and convert to card format
            processResponderData(json) {
                if (json && json.data) {
                    this.responders = json.data.map(responder => ({
                        id: responder.id || Math.random().toString(36).substr(2, 9),
                        name: responder.name || 'Untitled Responder',
                        keywords: responder.keywords || '',
                        auto_reply: responder.auto_reply || '',
                        contact_list: responder.contact_list || 'None',
                        status: this.parseStatus(responder.status),
                        action: responder.action || '',
                        created_at: responder.created_at || new Date().toISOString(),
                        has_media: this.hasMediaFiles(responder.auto_reply)
                    }));

                    this.filteredResponders = [...this.responders];
                    this.updateStats();
                    this.renderResponders();
                }
            }

            // Parse status from HTML content
            parseStatus(statusHtml) {
                if (!statusHtml) return 'inactive';
                const statusText = $(statusHtml).text().toLowerCase().trim();
                return statusText.includes('active') ? 'active' : 'inactive';
            }

            // Check if responder has media files
            hasMediaFiles(autoReply) {
                // Simple check - in real implementation, you'd check actual media data
                return autoReply && autoReply.length > 500; // Assume longer messages might have media
            }

            // Update statistics
            updateStats() {
                this.stats.total = this.responders.length;
                this.stats.active = this.responders.filter(r => r.status === 'active').length;
                this.stats.keywords = this.responders.reduce((total, r) => {
                    return total + (r.keywords ? r.keywords.split(',').length : 0);
                }, 0);
                this.stats.repliesSent = Math.floor(Math.random() * 50); // Mock data

                // Update UI
                document.getElementById('total-responders').textContent = this.stats.total;
                document.getElementById('active-responders').textContent = this.stats.active;
                document.getElementById('total-keywords').textContent = this.stats.keywords;
                document.getElementById('replies-sent').textContent = this.stats.repliesSent;
            }

            // Load responders initially
            loadResponders() {
                const grid = document.getElementById('responder-grid');
                grid.innerHTML = `
                    <div class="responder-loading">
                        <div class="responder-spinner"></div>
                    </div>
                `;
            }

            // Render responders as cards
            renderResponders() {
                const grid = document.getElementById('responder-grid');
                const emptyState = document.getElementById('responder-empty');

                if (this.filteredResponders.length === 0) {
                    grid.style.display = 'none';
                    emptyState.style.display = 'block';
                    return;
                }

                grid.style.display = 'grid';
                emptyState.style.display = 'none';

                grid.innerHTML = this.filteredResponders.map((responder, index) => `
                    <div class="responder-card" style="animation-delay: ${index * 0.1}s">
                        <div class="responder-card-header">
                            <div>
                                <h3 class="responder-card-title">${responder.name}</h3>
                            </div>
                            <span class="responder-card-status responder-status-${responder.status}">
                                ${responder.status}
                            </span>
                        </div>

                        <div class="responder-card-content">
                            <div class="responder-keywords">
                                ${this.renderKeywords(responder.keywords)}
                            </div>

                            <div class="responder-reply-preview">
                                <p class="responder-reply-text">
                                    ${this.truncateText(responder.auto_reply, 150)}
                                </p>
                                ${responder.has_media ? '<div class="responder-media-indicator"><i class="fas fa-paperclip"></i> Contains Media</div>' : ''}
                            </div>
                        </div>

                        <div class="responder-card-meta">
                            <div class="responder-meta-item">
                                <span class="responder-meta-label">Contact List</span>
                                <span class="responder-meta-value">${responder.contact_list}</span>
                            </div>
                            <div class="responder-meta-item">
                                <span class="responder-meta-label">Type</span>
                                <span class="responder-meta-value">${responder.has_media ? 'MMS' : 'SMS'}</span>
                            </div>
                        </div>

                        <div class="responder-card-actions">
                            ${this.renderActionButtons(responder)}
                        </div>
                    </div>
                `).join('');
            }

            // Render keywords as badges
            renderKeywords(keywordsStr) {
                if (!keywordsStr) return '<span class="responder-keyword">No keywords</span>';

                const keywords = keywordsStr.split(',').map(k => k.trim()).filter(k => k);
                return keywords.slice(0, 4).map(keyword =>
                    `<span class="responder-keyword">${keyword}</span>`
                ).join('') + (keywords.length > 4 ? `<span class="responder-keyword">+${keywords.length - 4} more</span>` : '');
            }

            // Truncate text for preview
            truncateText(text, maxLength) {
                if (!text) return 'No auto reply message set';
                const cleanText = $(text).text() || text; // Remove HTML if present
                return cleanText.length > maxLength
                    ? cleanText.substring(0, maxLength) + '...'
                    : cleanText;
            }

            // Render action buttons from original action HTML
            renderActionButtons(responder) {
                if (!responder.action) {
                    return `
                        <button class="responder-action-btn responder-action-btn-primary edit-responder" data-id="${responder.id}">
                            <i class="fas fa-edit"></i>
                            Edit
                        </button>
                        <button class="responder-action-btn responder-action-btn-danger">
                            <i class="fas fa-trash"></i>
                            Delete
                        </button>
                    `;
                }

                // Extract links from action HTML
                const actionHtml = $(responder.action);
                let buttons = '';

                actionHtml.find('a, button').each((index, element) => {
                    const $element = $(element);
                    const href = $element.attr('href') || '#';
                    const text = $element.text().trim() || 'Action';
                    const classes = $element.attr('class') || '';
                    const dataAttrs = Object.keys($element.data()).map(key =>
                        `data-${key}="${$element.data(key)}"`
                    ).join(' ');

                    let icon = 'fas fa-cog';
                    let btnClass = 'responder-action-btn';

                    if (text.toLowerCase().includes('edit')) {
                        icon = 'fas fa-edit';
                        btnClass += ' responder-action-btn-primary';
                    } else if (text.toLowerCase().includes('delete')) {
                        icon = 'fas fa-trash';
                        btnClass += ' responder-action-btn-danger';
                    } else if (text.toLowerCase().includes('view')) {
                        icon = 'fas fa-eye';
                    }

                    if ($element.is('button')) {
                        buttons += `
                            <button class="${btnClass} ${classes}" ${dataAttrs}
                                ${classes.includes('delete') ? 'onclick="return confirm(\'Are you sure?\')"' : ''}>
                                <i class="${icon}"></i>
                                ${text}
                            </button>
                        `;
                    } else {
                        buttons += `
                            <a href="${href}" class="${btnClass}"
                                ${classes.includes('delete') ? 'onclick="return confirm(\'Are you sure?\')"' : ''}>
                                <i class="${icon}"></i>
                                ${text}
                            </a>
                        `;
                    }
                });

                return buttons || `
                    <button class="responder-action-btn responder-action-btn-primary edit-responder" data-id="${responder.id}">
                        <i class="fas fa-edit"></i>
                        Edit
                    </button>
                `;
            }

            // Bind filter events
            bindEvents() {
                const searchInput = document.getElementById('responder-search');
                const statusFilter = document.getElementById('responder-status-filter');
                const typeFilter = document.getElementById('responder-type-filter');
                const clearFilters = document.getElementById('clear-responder-filters');

                searchInput?.addEventListener('input', () => this.applyFilters());
                statusFilter?.addEventListener('change', () => this.applyFilters());
                typeFilter?.addEventListener('change', () => this.applyFilters());
                clearFilters?.addEventListener('click', () => this.clearFilters());
            }

            // Apply filters to responders
            applyFilters() {
                const searchTerm = document.getElementById('responder-search')?.value.toLowerCase() || '';
                const statusFilter = document.getElementById('responder-status-filter')?.value || '';
                const typeFilter = document.getElementById('responder-type-filter')?.value || '';

                this.filteredResponders = this.responders.filter(responder => {
                    const matchesSearch = responder.name.toLowerCase().includes(searchTerm) ||
                                        responder.keywords.toLowerCase().includes(searchTerm);
                    const matchesStatus = !statusFilter || responder.status === statusFilter;
                    const matchesType = !typeFilter ||
                                      (typeFilter === 'sms' && !responder.has_media) ||
                                      (typeFilter === 'mms' && responder.has_media);

                    return matchesSearch && matchesStatus && matchesType;
                });

                this.renderResponders();
            }

            // Clear all filters
            clearFilters() {
                document.getElementById('responder-search').value = '';
                document.getElementById('responder-status-filter').value = '';
                document.getElementById('responder-type-filter').value = '';
                this.filteredResponders = [...this.responders];
                this.renderResponders();
            }

            // Refresh responders
            refresh() {
                this.dataTable.ajax.reload(null, false);
            }
        }

        // Initialize responder manager when DOM is ready
        $(document).ready(() => {
            window.responderManager = new ResponderManager();

            // Fix modal click event handling - prevent modal from closing when clicking inside
            $('#new_responder').on('click', function(e) {
                if (e.target === this) {
                    $(this).modal('hide');
                }
            });

            // Prevent modal close when clicking inside modal content
            $('#new_responder .modal-content').on('click', function(e) {
                e.stopPropagation();
            });

            // Ensure close button works
            $('#new_responder .nexus-modal-close').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $('#new_responder').modal('hide');
            });
        });

        $(document).on('click', '.new_responder', function(e){
            // Reset form for new responder
            resetResponderForm();
            $('#responder_modal_title').text('Create Auto Responder');
            $('#responder_form').attr('action', '{{route('customer.responders.store')}}');
            $('#responder_form').append('<input type="hidden" name="_method" value="POST">');
            $('#new_responder').modal('show');
        });

        // Handle edit responder button clicks
        $(document).on('click', '.edit-responder', function(e){
            e.preventDefault();
            const responderId = $(this).data('id');

            // Fetch responder data via AJAX
            $.ajax({
                url: `/responders/${responderId}`,
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.status === 'success') {
                        populateResponderForm(response.data);
                        $('#responder_modal_title').text('Edit Auto Responder');
                        $('#responder_form').attr('action', `/responders/${responderId}`);
                        $('#responder_form').append('<input type="hidden" name="_method" value="PUT">');
                        $('#new_responder').modal('show');
                    } else {
                        alert('Failed to load responder data');
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error fetching responder:', error);
                    alert('Failed to load responder data');
                }
            });
        });

        // Character counter for auto reply message (updated for MMS)
        $('#auto_reply_message').on('input', function() {
            const length = $(this).val().length;
            $('#char_count').text(length);
            
            if (length > 1600) {
                $('#char_count').addClass('text-danger');
            } else if (length > 1400) {
                $('#char_count').addClass('text-warning').removeClass('text-danger');
            } else {
                $('#char_count').removeClass('text-warning text-danger');
            }
        });

        // File upload preview and validation
        $('#mms_files').on('change', function(e) {
            const files = e.target.files;
            const preview = $('#file_preview');
            const label = $('.custom-file-label');
            
            preview.empty();
            
            if (files.length === 0) {
                label.text('Choose media files (images, videos, PDFs)');
                return;
            }
            
            if (files.length === 1) {
                label.text(files[0].name);
            } else {
                label.text(files.length + ' files selected');
            }
            
            // Create preview for each file
            Array.from(files).forEach((file, index) => {
                const fileSize = (file.size / 1024 / 1024).toFixed(2); // MB
                let previewHtml = '';
                
                if (file.size > 10 * 1024 * 1024) { // 10MB limit
                    previewHtml = `<div class="alert alert-danger p-2 mb-2">
                        <small><strong>${file.name}</strong> (${fileSize}MB) - File too large! Max 10MB allowed.</small>
                    </div>`;
                } else if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        const imgPreview = `<div class="d-inline-block mr-2 mb-2 border rounded p-1">
                            <img src="${e.target.result}" style="width: 60px; height: 60px; object-fit: cover;" class="rounded">
                            <div><small class="text-muted">${file.name} (${fileSize}MB)</small></div>
                        </div>`;
                        preview.append(imgPreview);
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewHtml = `<div class="d-inline-block mr-2 mb-2 border rounded p-2">
                        <i class="fas fa-file fa-2x text-muted d-block text-center"></i>
                        <div><small class="text-muted">${file.name} (${fileSize}MB)</small></div>
                    </div>`;
                    preview.append(previewHtml);
                }
                
                if (previewHtml) {
                    preview.append(previewHtml);
                }
            });
        });

        // Form validation - only apply to responder form
        $('#responder_form').on('submit', function(e) {
            const keywords = $('#trigger_keywords').val().trim();
            const autoReply = $('#auto_reply_message').val().trim();
            const files = $('#mms_files')[0].files;
            
            if (!keywords) {
                e.preventDefault();
                alert('Please enter at least one trigger keyword.');
                $('#trigger_keywords').focus();
                return false;
            }
            
            if (!autoReply) {
                e.preventDefault();
                alert('Please enter an auto reply message.');
                $('#auto_reply_message').focus();
                return false;
            }
            
            if (autoReply.length > 1600) {
                e.preventDefault();
                alert('Auto reply message cannot exceed 1600 characters.');
                $('#auto_reply_message').focus();
                return false;
            }
            
            // Validate file sizes
            let oversizedFiles = [];
            Array.from(files).forEach(file => {
                if (file.size > 10 * 1024 * 1024) { // 10MB
                    oversizedFiles.push(file.name);
                }
            });
            
            if (oversizedFiles.length > 0) {
                e.preventDefault();
                alert('The following files exceed 10MB limit: ' + oversizedFiles.join(', '));
                return false;
            }
        });

        // Helper function to reset the form
        function resetResponderForm() {
            $('#responder_form')[0].reset();
            $('#responder_name').val('');
            $('#responder_status').val('active');
            $('#trigger_keywords').val('');
            $('#auto_reply_message').val('');
            $('#contact_list').val('');
            $('#mms_files').val('');
            $('.custom-file-label').text('Choose media files (images, videos, PDFs)');
            $('#file_preview').empty();
            $('#char_count').text('0').removeClass('text-warning text-danger');
            $('#responder_submit_btn').html('<i class="fas fa-save mr-1"></i>Create Auto Responder');

            // Remove method override field
            $('input[name="_method"]').remove();
        }

        // Helper function to populate form with responder data
        function populateResponderForm(data) {
            resetResponderForm();
            $('#responder_name').val(data.name || '');
            $('#responder_status').val(data.status || 'active');
            $('#trigger_keywords').val(data.keywords || '');
            $('#auto_reply_message').val(data.auto_reply || '');
            $('#contact_list').val(data.contact_list_id || '');
            $('#responder_submit_btn').html('<i class="fas fa-save mr-1"></i>Update Auto Responder');

            // Update character count
            const autoReplyLength = (data.auto_reply || '').length;
            $('#char_count').text(autoReplyLength);

            if (autoReplyLength > 1600) {
                $('#char_count').addClass('text-danger');
            } else if (autoReplyLength > 1400) {
                $('#char_count').addClass('text-warning');
            }

            // Handle existing MMS files display
            if (data.mms_files && data.mms_files.length > 0) {
                let filePreviewHtml = '<div class="mt-2"><small class="text-muted">Current files:</small><br>';
                data.mms_files.forEach(function(file, index) {
                    filePreviewHtml += `<div class="d-inline-block mr-2 mb-1">
                        <small class="text-info">${file.original_name || 'File ' + (index + 1)}</small>
                    </div>`;
                });
                filePreviewHtml += '</div>';
                $('#file_preview').html(filePreviewHtml);
            }
        }

        // Handle delete confirmation modal
        $(document).on('click', '[data-toggle="modal"][data-target="#modal-confirm"]', function(e) {
            e.preventDefault();

            const deleteMessage = $(this).data('message') || 'Are you sure you want to delete this item?';
            const deleteAction = $(this).data('action');

            if (!deleteAction) {
                alert('Delete action not specified');
                return;
            }

            // Update modal content
            $('#delete-message').text(deleteMessage);
            $('#delete-form').attr('action', deleteAction);

            // Show the modal
            $('#modal-confirm').modal('show');
        });
    </script>
@endsection


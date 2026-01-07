@extends('layouts.frontLayout')

@section('title', 'Server Error')

@section('content')
<div class="error-page">
    <style>
        .error-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            color: white;
            font-family: 'Inter', sans-serif;
        }
        
        .error-container {
            text-align: center;
            padding: 3rem;
            max-width: 600px;
        }
        
        .error-code {
            font-size: 8rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 1rem;
            opacity: 0.8;
        }
        
        .error-title {
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .error-message {
            font-size: 1.125rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }
        
        .error-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-error {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            text-decoration: none;
            border-radius: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }
        
        .btn-error:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }
        
        @media (max-width: 640px) {
            .error-code { font-size: 6rem; }
            .error-title { font-size: 2rem; }
            .error-container { padding: 2rem 1rem; }
        }
    </style>
    
    <div class="error-container">
        <div class="error-code">500</div>
        <h1 class="error-title">Server Error</h1>
        <p class="error-message">
            Something went wrong on our end. Our team has been notified and is working to fix this issue.
        </p>
        
        <div class="error-actions">
            <a href="/" class="btn-error">
                <i class="fas fa-home"></i>
                Go Home
            </a>
            <a href="javascript:location.reload()" class="btn-error">
                <i class="fas fa-refresh"></i>
                Try Again
            </a>
            <a href="/contact" class="btn-error">
                <i class="fas fa-envelope"></i>
                Contact Support
            </a>
        </div>
    </div>
</div>
@endsection
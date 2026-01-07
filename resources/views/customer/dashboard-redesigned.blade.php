@extends('customer.layout.app')

@section('title', 'Dashboard')

@push('css')
@include('layouts.nexus-design-system')
<style>
/* Dashboard-specific styles */
.dashboard-hero {
  background: linear-gradient(135deg, var(--nexus-primary) 0%, var(--nexus-primary-dark) 100%);
  color: white;
  padding: var(--nexus-space-8) 0;
  margin-bottom: var(--nexus-space-8);
  border-radius: var(--nexus-radius-lg);
  position: relative;
  overflow: hidden;
}

.dashboard-hero::before {
  content: '';
  position: absolute;
  top: 0;
  right: 0;
  width: 300px;
  height: 300px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
  transform: translate(100px, -150px);
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: var(--nexus-space-6);
  margin-bottom: var(--nexus-space-8);
}

.stat-card {
  background: var(--nexus-white);
  padding: var(--nexus-space-6);
  border-radius: var(--nexus-radius-lg);
  box-shadow: var(--nexus-shadow);
  text-align: center;
  transition: var(--nexus-transition);
  border-top: 4px solid var(--nexus-primary);
}

.stat-card:hover {
  transform: translateY(-4px);
  box-shadow: var(--nexus-shadow-lg);
}

.stat-value {
  font-size: var(--nexus-text-4xl);
  font-weight: 700;
  color: var(--nexus-primary);
  margin-bottom: var(--nexus-space-2);
}

.stat-label {
  color: var(--nexus-gray-600);
  font-weight: 500;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  font-size: var(--nexus-text-sm);
}

.quick-actions {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: var(--nexus-space-6);
  margin-bottom: var(--nexus-space-8);
}

.action-card {
  background: var(--nexus-white);
  border-radius: var(--nexus-radius-lg);
  overflow: hidden;
  box-shadow: var(--nexus-shadow);
  transition: var(--nexus-transition);
}

.action-card:hover {
  transform: translateY(-2px);
  box-shadow: var(--nexus-shadow-lg);
}

.action-header {
  background: linear-gradient(135deg, var(--nexus-primary-light) 0%, var(--nexus-primary) 100%);
  color: white;
  padding: var(--nexus-space-5);
  display: flex;
  align-items: center;
  gap: var(--nexus-space-3);
}

.action-icon {
  width: 2rem;
  height: 2rem;
  background: rgba(255, 255, 255, 0.2);
  border-radius: var(--nexus-radius);
  display: flex;
  align-items: center;
  justify-content: center;
}

.action-body {
  padding: var(--nexus-space-6);
}

.recent-activity {
  background: var(--nexus-white);
  border-radius: var(--nexus-radius-lg);
  box-shadow: var(--nexus-shadow);
  overflow: hidden;
}

.activity-header {
  background: var(--nexus-gray-50);
  padding: var(--nexus-space-5);
  border-bottom: 1px solid var(--nexus-gray-200);
}

.activity-item {
  padding: var(--nexus-space-4);
  border-bottom: 1px solid var(--nexus-gray-100);
  display: flex;
  align-items: center;
  gap: var(--nexus-space-4);
}

.activity-item:last-child {
  border-bottom: none;
}

.activity-icon {
  width: 2.5rem;
  height: 2.5rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.activity-success { background: var(--nexus-success-light); color: var(--nexus-success-dark); }
.activity-warning { background: var(--nexus-warning-light); color: var(--nexus-warning-dark); }
.activity-info { background: var(--nexus-primary-100); color: var(--nexus-primary); }

.activity-content {
  flex: 1;
}

.activity-title {
  font-weight: 600;
  color: var(--nexus-gray-800);
  margin-bottom: var(--nexus-space-1);
}

.activity-description {
  color: var(--nexus-gray-600);
  font-size: var(--nexus-text-sm);
}

.activity-time {
  color: var(--nexus-gray-500);
  font-size: var(--nexus-text-xs);
  white-space: nowrap;
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .quick-actions {
    grid-template-columns: 1fr;
  }
  
  .dashboard-hero {
    padding: var(--nexus-space-6) 0;
  }
  
  .stat-value {
    font-size: var(--nexus-text-3xl);
  }
}
</style>
@endpush

@section('content')
<div class="nexus-container">
  <!-- Hero Section -->
  <div class="dashboard-hero">
    <div class="nexus-container">
      <div class="row align-items-center">
        <div class="col-md-8">
          <h1 class="nexus-heading-1" style="color: white; margin-bottom: var(--nexus-space-4);">
            Welcome back, {{ auth()->user()->first_name }}! 👋
          </h1>
          <p style="font-size: var(--nexus-text-lg); margin-bottom: 0; opacity: 0.9;">
            Ready to reach your audience? Your messaging dashboard is here to help.
          </p>
        </div>
        <div class="col-md-4 text-right d-none d-md-block">
          <a href="{{ route('customer.campaign.create') }}" class="nexus-btn nexus-btn-lg" style="background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3);">
            <i class="fas fa-paper-plane"></i>
            Send Campaign
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Statistics Grid -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-value">{{ number_format($total_contacts ?? 0) }}</div>
      <div class="stat-label">Total Contacts</div>
    </div>
    <div class="stat-card">
      <div class="stat-value">{{ number_format($campaigns_sent ?? 0) }}</div>
      <div class="stat-label">Campaigns Sent</div>
    </div>
    <div class="stat-card">
      <div class="stat-value">{{ number_format($messages_today ?? 0) }}</div>
      <div class="stat-label">Messages Today</div>
    </div>
    <div class="stat-card">
      <div class="stat-value">{{ number_format(($delivery_rate ?? 0.95) * 100, 1) }}%</div>
      <div class="stat-label">Delivery Rate</div>
    </div>
  </div>

  <!-- Quick Actions -->
  <div class="quick-actions">
    <!-- Send Campaign -->
    <div class="action-card">
      <div class="action-header">
        <div class="action-icon">
          <i class="fas fa-paper-plane"></i>
        </div>
        <div>
          <h3 style="margin: 0; font-size: var(--nexus-text-xl);">Send Campaign</h3>
          <p style="margin: 0; opacity: 0.8; font-size: var(--nexus-text-sm);">Broadcast to your contacts</p>
        </div>
      </div>
      <div class="action-body">
        <p class="nexus-text-muted">Create and send SMS/MMS campaigns to your contact groups.</p>
        <div class="d-flex gap-2">
          <a href="{{ route('customer.campaign.create') }}" class="nexus-btn nexus-btn-primary nexus-btn-sm">
            <i class="fas fa-plus"></i> New Campaign
          </a>
          <a href="{{ route('customer.smsbox.compose') }}" class="nexus-btn nexus-btn-outline nexus-btn-sm">
            <i class="fas fa-edit"></i> Compose
          </a>
        </div>
      </div>
    </div>

    <!-- Manage Contacts -->
    <div class="action-card">
      <div class="action-header" style="background: linear-gradient(135deg, var(--nexus-success) 0%, var(--nexus-success-dark) 100%);">
        <div class="action-icon">
          <i class="fas fa-users"></i>
        </div>
        <div>
          <h3 style="margin: 0; font-size: var(--nexus-text-xl);">Manage Contacts</h3>
          <p style="margin: 0; opacity: 0.8; font-size: var(--nexus-text-sm);">Upload and organize</p>
        </div>
      </div>
      <div class="action-body">
        <p class="nexus-text-muted">Upload phone numbers and create contact groups for targeted messaging.</p>
        <div class="d-flex gap-2">
          <a href="{{ route('customer.contacts.create') }}" class="nexus-btn nexus-btn-success nexus-btn-sm">
            <i class="fas fa-upload"></i> Upload Contacts
          </a>
          <a href="{{ route('customer.contacts.index') }}" class="nexus-btn nexus-btn-outline nexus-btn-sm">
            <i class="fas fa-list"></i> View All
          </a>
        </div>
      </div>
    </div>

    <!-- View Reports -->
    <div class="action-card">
      <div class="action-header" style="background: linear-gradient(135deg, var(--nexus-warning) 0%, var(--nexus-warning-dark) 100%);">
        <div class="action-icon">
          <i class="fas fa-chart-bar"></i>
        </div>
        <div>
          <h3 style="margin: 0; font-size: var(--nexus-text-xl);">View Reports</h3>
          <p style="margin: 0; opacity: 0.8; font-size: var(--nexus-text-sm);">Track performance</p>
        </div>
      </div>
      <div class="action-body">
        <p class="nexus-text-muted">Monitor campaign performance and message delivery analytics.</p>
        <div class="d-flex gap-2">
          <a href="{{ route('customer.reports.message') }}" class="nexus-btn nexus-btn-warning nexus-btn-sm">
            <i class="fas fa-chart-line"></i> View Reports
          </a>
          <a href="{{ route('customer.campaign.index') }}" class="nexus-btn nexus-btn-outline nexus-btn-sm">
            <i class="fas fa-history"></i> Campaign History
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Activity & Campaign Performance -->
  <div class="row">
    <div class="col-lg-8">
      <div class="recent-activity">
        <div class="activity-header">
          <h3 class="nexus-heading-3" style="margin: 0;">Recent Activity</h3>
        </div>
        @if(!empty($recent_activities))
          @foreach($recent_activities as $activity)
          <div class="activity-item">
            <div class="activity-icon activity-{{ $activity['type'] ?? 'info' }}">
              <i class="fas fa-{{ $activity['icon'] ?? 'info-circle' }}"></i>
            </div>
            <div class="activity-content">
              <div class="activity-title">{{ $activity['title'] ?? 'Activity' }}</div>
              <div class="activity-description">{{ $activity['description'] ?? 'No description available' }}</div>
            </div>
            <div class="activity-time">
              {{ $activity['time'] ?? 'Just now' }}
            </div>
          </div>
          @endforeach
        @else
          <div class="activity-item">
            <div class="activity-icon activity-info">
              <i class="fas fa-rocket"></i>
            </div>
            <div class="activity-content">
              <div class="activity-title">Welcome to Nexus SMS!</div>
              <div class="activity-description">Start by uploading your contacts or sending your first campaign.</div>
            </div>
            <div class="activity-time">Now</div>
          </div>
          <div class="activity-item">
            <div class="activity-icon activity-success">
              <i class="fas fa-users"></i>
            </div>
            <div class="activity-content">
              <div class="activity-title">Upload Your Contacts</div>
              <div class="activity-description">Import phone numbers from CSV, Excel, or enter them manually.</div>
            </div>
            <div class="activity-time">Next step</div>
          </div>
          <div class="activity-item">
            <div class="activity-icon activity-warning">
              <i class="fas fa-paper-plane"></i>
            </div>
            <div class="activity-content">
              <div class="activity-title">Send Your First Campaign</div>
              <div class="activity-description">Create and send SMS or MMS messages to your audience.</div>
            </div>
            <div class="activity-time">After contacts</div>
          </div>
        @endif
      </div>
    </div>
    
    <div class="col-lg-4">
      <div class="nexus-card">
        <div class="nexus-card-header">
          <h4 style="margin: 0;">Quick Stats</h4>
        </div>
        <div class="nexus-card-body">
          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="nexus-text-muted">Account Balance</span>
              <span class="font-weight-bold">${{ number_format($account_balance ?? 0, 2) }}</span>
            </div>
            <div class="nexus-progress">
              <div class="nexus-progress-bar" style="width: {{ min(100, (($account_balance ?? 0) / 100) * 100) }}%"></div>
            </div>
            <small class="nexus-text-muted">Last 30 days usage</small>
          </div>

          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="nexus-text-muted">This Month</span>
              <span class="font-weight-bold">{{ number_format($messages_this_month ?? 0) }} messages</span>
            </div>
          </div>

          <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center">
              <span class="nexus-text-muted">Avg. Delivery Time</span>
              <span class="font-weight-bold">{{ $avg_delivery_time ?? '2.3s' }}</span>
            </div>
          </div>
        </div>
        <div class="nexus-card-footer">
          <a href="{{ route('customer.billings.index') }}" class="nexus-btn nexus-btn-outline nexus-btn-sm">
            <i class="fas fa-credit-card"></i> Billing
          </a>
        </div>
      </div>

      <!-- Quick Help -->
      <div class="nexus-card mt-4">
        <div class="nexus-card-header">
          <h4 style="margin: 0;">Need Help?</h4>
        </div>
        <div class="nexus-card-body">
          <div class="mb-3">
            <a href="#" class="text-decoration-none">
              <i class="fas fa-question-circle text-primary mr-2"></i>
              How to upload contacts?
            </a>
          </div>
          <div class="mb-3">
            <a href="#" class="text-decoration-none">
              <i class="fas fa-question-circle text-primary mr-2"></i>
              Creating effective campaigns
            </a>
          </div>
          <div class="mb-3">
            <a href="#" class="text-decoration-none">
              <i class="fas fa-question-circle text-primary mr-2"></i>
              Understanding delivery reports
            </a>
          </div>
        </div>
        <div class="nexus-card-footer">
          <a href="#" class="nexus-btn nexus-btn-outline nexus-btn-sm">
            <i class="fas fa-life-ring"></i> Get Support
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // Add smooth animations
  const cards = document.querySelectorAll('.action-card, .stat-card');
  
  const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
  };
  
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, index) => {
      if (entry.isIntersecting) {
        setTimeout(() => {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }, index * 100);
      }
    });
  }, observerOptions);
  
  cards.forEach(card => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(20px)';
    card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
    observer.observe(card);
  });

  // Auto-refresh stats every 30 seconds
  setInterval(function() {
    // Refresh dashboard stats via AJAX
    fetch('{{ route("customer.dashboard") }}?ajax=1')
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Update stats without page reload
          updateDashboardStats(data.stats);
        }
      })
      .catch(error => console.log('Stats refresh failed:', error));
  }, 30000);
});

function updateDashboardStats(stats) {
  // Update stat values
  const statCards = document.querySelectorAll('.stat-value');
  const newValues = [
    stats.total_contacts || 0,
    stats.campaigns_sent || 0,
    stats.messages_today || 0,
    (stats.delivery_rate || 0.95) * 100
  ];
  
  statCards.forEach((card, index) => {
    if (newValues[index] !== undefined) {
      const currentValue = parseInt(card.textContent.replace(/[,%]/g, ''));
      const newValue = Math.round(newValues[index]);
      
      if (currentValue !== newValue) {
        animateNumber(card, currentValue, newValue, index === 3 ? '%' : '');
      }
    }
  });
}

function animateNumber(element, start, end, suffix = '') {
  const duration = 1000;
  const startTime = Date.now();
  
  function update() {
    const elapsed = Date.now() - startTime;
    const progress = Math.min(elapsed / duration, 1);
    
    const current = Math.round(start + (end - start) * progress);
    element.textContent = current.toLocaleString() + suffix;
    
    if (progress < 1) {
      requestAnimationFrame(update);
    }
  }
  
  requestAnimationFrame(update);
}
</script>
@endpush
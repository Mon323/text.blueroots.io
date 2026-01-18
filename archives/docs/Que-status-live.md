# LIVE QUEUE STATUS DASHBOARD - PLANNING DOCUMENT
## Date: September 28, 2025
## Project: Nexus SMS Platform Queue Monitoring

---

## 🎯 **PROJECT OVERVIEW**

### **Objective:**
Create a real-time, password-protected queue monitoring dashboard accessible at `https://text.blueroots.io/queue-status` for administrators to monitor SMS/MMS queue health, processing statistics, and system performance.

### **Business Requirements:**
- **Real-time monitoring** of queue status without database overhead
- **Password protection** to prevent public access to sensitive system data
- **Live updates** without manual page refresh
- **Comprehensive metrics** for troubleshooting and optimization
- **Mobile responsive** for monitoring on-the-go

---

## 🔐 **SECURITY REQUIREMENTS**

### **Authentication Method:**
- **Simple Password Protection**: Single admin password (not user-based)
- **Session-based**: Password valid for 24 hours
- **Environment Variable**: Password stored in `.env` file
- **No User Registration**: Direct password entry only

### **Security Features:**
- Rate limiting: Max 5 login attempts per hour per IP
- IP logging for security monitoring
- Session timeout after 4 hours of inactivity
- HTTPS-only access (already configured)

### **Proposed Password System:**
```php
// .env configuration
QUEUE_MONITOR_PASSWORD=NexusQueue2025!

// Simple middleware for protection
if (session('queue_access_granted') !== true) {
    if (request()->password === env('QUEUE_MONITOR_PASSWORD')) {
        session(['queue_access_granted' => true, 'queue_access_time' => now()]);
    } else {
        return redirect()->back()->withErrors(['Invalid password']);
    }
}
```

---

## 📊 **DASHBOARD FEATURES & METRICS**

### **Primary Queue Statistics:**
1. **Live Queue Counts**
   - Pending Messages: Real-time count
   - Processing Messages: Currently being sent
   - Sent Messages: Successfully sent to Infobip
   - Delivered Messages: Confirmed delivered
   - Failed Messages: Failed with error details

2. **Performance Metrics**
   - Messages per minute: Processing rate
   - Average processing time: Queue → Infobip
   - Queue worker status: Running/stopped/crashed
   - Redis connection status: Healthy/disconnected

3. **System Health Indicators**
   - Database connection: Response time
   - Infobip API status: Last successful call
   - Disk space: Available storage
   - Memory usage: Current system load

### **Advanced Analytics:**
4. **Historical Trends (Last 24 Hours)**
   - Message volume chart: Messages sent per hour
   - Success rate trend: Delivery percentage over time
   - Error frequency: Failed message patterns
   - Peak usage times: Busiest periods

5. **Customer Insights**
   - Top customers by volume: Message counts
   - Campaign performance: Success rates by customer
   - Cost tracking: Revenue and expenses
   - Gateway distribution: Infobip vs other providers

6. **Real-time Activity Feed**
   - Recent messages: Last 10 processed messages
   - Error alerts: Failed messages with reasons
   - System events: Worker restarts, API errors
   - Performance warnings: Slow processing alerts

---

## 🎨 **UI/UX DESIGN PLAN**

### **Dashboard Layout:**
```
┌─────────────────────────────────────────────────────────────┐
│  🔒 NEXUS SMS - Queue Monitor (Auto-refresh: 30s)          │
├─────────────────────────────────────────────────────────────┤
│  📊 LIVE QUEUE STATUS                    🟢 All Systems OK │
│  ┌─────────┬─────────┬─────────┬─────────┬─────────────────┐ │
│  │Pending  │Running  │Sent     │Delivered│Failed           │ │
│  │   124   │    3    │ 15,432  │ 12,891  │      7          │ │
│  │   🟡    │   🔄    │   ✅    │   📱    │     ❌          │ │
│  └─────────┴─────────┴─────────┴─────────┴─────────────────┘ │
├─────────────────────────────────────────────────────────────┤
│  ⚡ PERFORMANCE METRICS                                     │
│  • Processing Rate: 45 msg/min    • Worker Status: Running  │
│  • Avg Response: 2.3s             • Redis: Connected        │
│  • Success Rate: 94.2%            • API Status: Healthy     │
├─────────────────────────────────────────────────────────────┤
│  📈 24-HOUR TRENDS                                          │
│  [Interactive Chart: Message Volume & Success Rate]         │
├─────────────────────────────────────────────────────────────┤
│  🔍 RECENT ACTIVITY                                         │
│  • 19:45:32 - SMS sent to +1817... (Kevin Campaign)        │
│  • 19:45:31 - MMS delivered to +1214... (Jefferson)        │
│  • 19:45:29 - ERROR: Rate limit hit for customer #3        │
│  • 19:45:28 - SMS sent to +1469... (Sam Campaign)          │
├─────────────────────────────────────────────────────────────┤
│  🏢 TOP CUSTOMERS (Today)           💰 COST TRACKING       │
│  1. Kevin (1,247 msgs)              Revenue: $623.50       │
│  2. Jefferson (892 msgs)            Costs: $446.00         │
│  3. Sam (234 msgs)                  Profit: $177.50        │
└─────────────────────────────────────────────────────────────┘
```

### **Color Coding System:**
- 🟢 **Green**: Healthy, delivered, successful
- 🟡 **Yellow**: Pending, processing, warnings
- 🔴 **Red**: Failed, errors, critical alerts
- 🔵 **Blue**: Information, statistics, neutral data

### **Responsive Design:**
- **Desktop**: Full dashboard with all metrics
- **Tablet**: Condensed layout with essential metrics
- **Mobile**: Stacked cards with swipe navigation

---

## 🛠️ **TECHNICAL IMPLEMENTATION PLAN**

### **Backend Architecture:**

#### **1. Route Structure:**
```php
// routes/web.php
Route::group(['prefix' => 'queue-status'], function () {
    Route::get('/', [QueueMonitorController::class, 'login'])->name('queue.login');
    Route::post('/', [QueueMonitorController::class, 'authenticate'])->name('queue.auth');

    Route::middleware(['queue.auth'])->group(function () {
        Route::get('/dashboard', [QueueMonitorController::class, 'dashboard'])->name('queue.dashboard');
        Route::get('/api/stats', [QueueMonitorController::class, 'getStats'])->name('queue.api.stats');
        Route::get('/api/activity', [QueueMonitorController::class, 'getActivity'])->name('queue.api.activity');
        Route::post('/logout', [QueueMonitorController::class, 'logout'])->name('queue.logout');
    });
});
```

#### **2. Controller Methods:**
```php
class QueueMonitorController extends Controller {
    public function dashboard() {
        return view('queue.dashboard');
    }

    public function getStats() {
        return response()->json([
            'queue_counts' => $this->getQueueCounts(),
            'performance' => $this->getPerformanceMetrics(),
            'system_health' => $this->getSystemHealth(),
            'trends' => $this->getTrendData(),
        ]);
    }

    private function getQueueCounts() {
        return [
            'pending' => DB::table('sms_queues')->whereNull('status')->orWhere('status', '')->count(),
            'processing' => DB::table('sms_queues')->where('status', 'running')->count(),
            'sent' => DB::table('sms_queues')->where('status', 'sent')->count(),
            'delivered' => DB::table('sms_queues')->where('status', 'delivered')->count(),
            'failed' => DB::table('sms_queues')->where('status', 'failed')->count(),
        ];
    }
}
```

#### **3. Middleware Implementation:**
```php
class QueueAuthMiddleware {
    public function handle($request, Closure $next) {
        if (!session('queue_access_granted')) {
            return redirect()->route('queue.login');
        }

        // Check session timeout (4 hours)
        if (session('queue_access_time') < now()->subHours(4)) {
            session()->forget(['queue_access_granted', 'queue_access_time']);
            return redirect()->route('queue.login')->withErrors(['Session expired']);
        }

        return $next($request);
    }
}
```

### **Frontend Architecture:**

#### **4. Real-time Updates:**
```javascript
// Auto-refresh every 30 seconds
setInterval(updateDashboard, 30000);

function updateDashboard() {
    fetch('/queue-status/api/stats')
        .then(response => response.json())
        .then(data => {
            updateQueueCounts(data.queue_counts);
            updatePerformanceMetrics(data.performance);
            updateSystemHealth(data.system_health);
            updateCharts(data.trends);
        })
        .catch(error => {
            console.error('Dashboard update failed:', error);
            showErrorAlert('Connection lost - trying to reconnect...');
        });
}
```

#### **5. Interactive Charts:**
```javascript
// Using Chart.js for trends visualization
const trendChart = new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: [], // Time periods
        datasets: [{
            label: 'Messages Sent',
            data: [], // Message counts
            borderColor: '#3b82f6',
            tension: 0.1
        }, {
            label: 'Success Rate %',
            data: [], // Success percentages
            borderColor: '#10b981',
            yAxisID: 'y1'
        }]
    },
    options: {
        responsive: true,
        interaction: { intersect: false },
        scales: {
            y: { type: 'linear', position: 'left' },
            y1: { type: 'linear', position: 'right', grid: { drawOnChartArea: false } }
        }
    }
});
```

---

## 🔧 **DATABASE OPTIMIZATIONS**

### **Query Performance:**
- **Indexed Queries**: Add indexes for status and created_at columns
- **Cached Results**: Redis cache for frequently accessed statistics
- **Aggregated Views**: Pre-calculated daily/hourly summaries

### **Proposed Database Indexes:**
```sql
-- Optimize queue status queries
CREATE INDEX idx_sms_queues_status_created ON sms_queues(status, created_at);
CREATE INDEX idx_sms_queues_customer_status ON sms_queues(customer_id, status);
CREATE INDEX idx_message_logs_status_time ON message_logs(status, created_at);

-- Optimize customer analytics
CREATE INDEX idx_campaigns_customer_created ON campaigns(customer_id, created_at);
CREATE INDEX idx_sms_queues_cost_tracking ON sms_queues(customer_id, created_at, actual_cost);
```

### **Caching Strategy:**
```php
// Cache expensive queries for 60 seconds
Cache::remember('queue_stats', 60, function () {
    return [
        'total_today' => DB::table('sms_queues')->whereDate('created_at', today())->count(),
        'success_rate' => $this->calculateSuccessRate(),
        'top_customers' => $this->getTopCustomers(),
    ];
});
```

---

## 📱 **MOBILE RESPONSIVENESS PLAN**

### **Breakpoint Strategy:**
- **Desktop** (≥1024px): Full dashboard layout
- **Tablet** (768px-1023px): Two-column condensed layout
- **Mobile** (≤767px): Single-column stacked cards

### **Mobile-First Features:**
- **Touch-friendly buttons**: Larger tap targets
- **Swipe navigation**: Between dashboard sections
- **Simplified metrics**: Essential data only
- **Push notifications**: Critical alerts (future enhancement)

---

## 🚨 **ALERTING SYSTEM PLAN**

### **Alert Conditions:**
1. **Queue Backup**: > 1000 pending messages
2. **High Failure Rate**: > 10% failed messages in last hour
3. **Worker Crash**: Queue worker not processing for > 5 minutes
4. **API Errors**: > 50 consecutive Infobip API failures
5. **Disk Space**: < 1GB remaining storage

### **Alert Methods:**
- **Dashboard Banners**: Red alert bars at top of dashboard
- **Email Notifications**: To admin email (configurable)
- **Log Alerts**: Detailed logging for troubleshooting
- **Browser Notifications**: When dashboard is open (future)

---

## 🧪 **TESTING STRATEGY**

### **Unit Tests:**
- Controller method responses
- Middleware authentication logic
- Statistics calculation accuracy
- API endpoint functionality

### **Integration Tests:**
- End-to-end dashboard access flow
- Real-time update functionality
- Database query performance
- Cache invalidation behavior

### **Load Testing:**
- Dashboard performance with high queue volumes
- Concurrent user access (multiple admin sessions)
- API response times under load
- Database query optimization validation

---

## 🚀 **DEPLOYMENT PLAN**

### **Phase 1: Basic Dashboard (Week 1)**
- Password protection implementation
- Basic queue statistics display
- Simple auto-refresh functionality
- Mobile-responsive design

### **Phase 2: Advanced Features (Week 2)**
- Interactive charts and trends
- Real-time activity feed
- Customer analytics section
- Performance optimization

### **Phase 3: Enhanced Monitoring (Week 3)**
- Advanced alerting system
- Historical data analysis
- Export functionality
- System health monitoring

---

## 📋 **FILE STRUCTURE PLAN**

### **New Files to Create:**
```
app/Http/Controllers/QueueMonitorController.php    - Main dashboard controller
app/Http/Middleware/QueueAuthMiddleware.php        - Password protection
app/Services/QueueAnalyticsService.php             - Statistics calculations
resources/views/queue/login.blade.php              - Password entry page
resources/views/queue/dashboard.blade.php          - Main dashboard view
resources/views/queue/partials/stats.blade.php     - Statistics components
public/css/queue-dashboard.css                     - Dashboard styling
public/js/queue-dashboard.js                       - Real-time functionality
routes/queue.php                                   - Queue monitoring routes
```

### **Modified Files:**
```
routes/web.php                                     - Include queue routes
config/app.php                                     - Register middleware
.env                                               - Add monitor password
database/migrations/add_queue_indexes.php          - Performance indexes
```

---

## 💰 **COST-BENEFIT ANALYSIS**

### **Development Time Estimate:**
- **Planning & Design**: 4 hours ✅ (This document)
- **Backend Implementation**: 8 hours
- **Frontend Development**: 12 hours
- **Testing & Debugging**: 6 hours
- **Documentation**: 2 hours
- **Total**: ~32 hours (4 development days)

### **Business Benefits:**
- **Proactive Monitoring**: Catch issues before customers complain
- **Performance Optimization**: Identify bottlenecks and optimize
- **Cost Tracking**: Real-time revenue and expense monitoring
- **Troubleshooting**: Faster problem diagnosis and resolution
- **Peace of Mind**: 24/7 visibility into system health

### **Technical Benefits:**
- **Real-time Insights**: No more manual database queries
- **Historical Trends**: Identify patterns and optimize accordingly
- **Mobile Access**: Monitor from anywhere
- **Security**: Protected admin-only access
- **Scalability**: Foundation for advanced monitoring features

---

## 🔮 **FUTURE ENHANCEMENTS**

### **Phase 4: Advanced Analytics (Future)**
- Machine learning for predictive queue management
- Customer behavior pattern analysis
- Automated scaling recommendations
- Integration with external monitoring tools (New Relic, DataDog)

### **Phase 5: API Integration (Future)**
- REST API for external monitoring systems
- Webhook notifications for critical alerts
- Integration with Slack/Discord for team notifications
- Mobile app for queue monitoring

---

## ✅ **SUCCESS CRITERIA**

### **Functional Requirements:**
- ✅ Dashboard loads within 3 seconds
- ✅ Real-time updates every 30 seconds
- ✅ Password protection prevents unauthorized access
- ✅ Mobile responsive on all devices
- ✅ Accurate queue statistics and trends

### **Performance Requirements:**
- ✅ Dashboard queries execute within 1 second
- ✅ Supports concurrent admin access
- ✅ Minimal impact on production database performance
- ✅ Graceful degradation during high load

### **Security Requirements:**
- ✅ Password protection with session management
- ✅ Rate limiting for login attempts
- ✅ HTTPS-only access
- ✅ No sensitive data exposure to unauthorized users

---

**Document Status**: COMPLETE - Ready for implementation
**Next Step**: Begin Phase 1 development with basic dashboard
**Owner**: Development Team
**Review Date**: Upon completion of Phase 1 implementation
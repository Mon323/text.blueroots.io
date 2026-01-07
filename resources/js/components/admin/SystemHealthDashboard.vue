<template>
  <div class="system-health-dashboard">
    <!-- Real-time Metrics Cards -->
    <div class="row mb-4">
      <div class="col-lg-3 col-md-6 mb-4" v-for="metric in primaryMetrics" :key="metric.key">
        <div class="metric-card" :class="getStatusClass(metric.status)">
          <div class="metric-header">
            <i :class="metric.icon"></i>
            <h6>{{ metric.label }}</h6>
          </div>
          <div class="metric-value">{{ formatMetricValue(metric.value, metric.unit) }}</div>
          <div class="metric-trend">
            <i :class="getTrendIcon(metric.trend)"></i>
            <span class="trend-text">{{ metric.trendText }}</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Real-time Charts -->
    <div class="row mb-4">
      <div class="col-lg-8 mb-4">
        <div class="card h-100">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">System Performance</h6>
            <div class="chart-controls">
              <select v-model="selectedTimeRange" @change="updateChartTimeRange" class="form-control form-control-sm">
                <option value="1h">Last Hour</option>
                <option value="6h">Last 6 Hours</option>
                <option value="24h">Last 24 Hours</option>
                <option value="7d">Last 7 Days</option>
              </select>
            </div>
          </div>
          <div class="card-body">
            <canvas ref="performanceChart" height="300"></canvas>
          </div>
        </div>
      </div>

      <div class="col-lg-4 mb-4">
        <div class="card h-100">
          <div class="card-header">
            <h6 class="m-0 font-weight-bold text-primary">System Health</h6>
          </div>
          <div class="card-body d-flex flex-column justify-content-center align-items-center">
            <div class="health-score-circle" :class="getHealthScoreClass(healthScore)">
              <div class="score-value">{{ healthScore }}</div>
              <div class="score-label">Health Score</div>
            </div>
            <div class="mt-3">
              <div v-for="component in healthComponents" :key="component.name" 
                   class="health-component d-flex justify-content-between align-items-center mb-2">
                <span class="component-name">{{ component.name }}</span>
                <div class="component-status" :class="getStatusClass(component.status)">
                  <i :class="getStatusIcon(component.status)"></i>
                  {{ component.status }}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Active Alerts Panel -->
    <div class="row mb-4" v-if="activeAlerts.length > 0">
      <div class="col-12">
        <div class="card border-left-danger">
          <div class="card-header bg-danger text-white">
            <h6 class="m-0"><i class="fas fa-exclamation-triangle"></i> Active Alerts ({{ activeAlerts.length }})</h6>
          </div>
          <div class="card-body">
            <div v-for="alert in activeAlerts" :key="alert.id" 
                 class="alert-item d-flex justify-content-between align-items-start mb-3">
              <div class="alert-info flex-grow-1">
                <h6 class="alert-title" :class="getSeverityClass(alert.severity)">
                  {{ alert.name }}
                  <span class="badge ml-2" :class="getSeverityBadgeClass(alert.severity)">
                    {{ alert.severity }}
                  </span>
                </h6>
                <p class="alert-description text-muted mb-1">{{ alert.description }}</p>
                <small class="alert-meta text-muted">
                  {{ alert.metric_type }}
                  <span v-if="alert.component">({{ alert.component }})</span>
                  : {{ alert.trigger_value }}
                  | Triggered: {{ formatTimeAgo(alert.triggered_at) }}
                </small>
              </div>
              <div class="alert-actions">
                <button @click="acknowledgeAlert(alert.id)" 
                        class="btn btn-sm btn-outline-success">
                  <i class="fas fa-check"></i> Acknowledge
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- API Status Grid -->
    <div class="row">
      <div class="col-lg-6 mb-4" v-for="api in apiStatus" :key="api.name">
        <div class="card">
          <div class="card-header">
            <h6 class="m-0 font-weight-bold" :class="getStatusClass(api.status)">
              <i :class="api.icon"></i> {{ api.name }}
            </h6>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-6">
                <div class="api-metric">
                  <div class="metric-value">{{ api.responseTime }}ms</div>
                  <div class="metric-label">Response Time</div>
                </div>
              </div>
              <div class="col-6">
                <div class="api-metric">
                  <div class="metric-value">{{ api.uptime }}%</div>
                  <div class="metric-label">Uptime</div>
                </div>
              </div>
            </div>
            <div class="row mt-3">
              <div class="col-6">
                <div class="api-metric">
                  <div class="metric-value">{{ api.requestCount }}</div>
                  <div class="metric-label">Requests (24h)</div>
                </div>
              </div>
              <div class="col-6">
                <div class="api-metric">
                  <div class="metric-value">{{ api.errorRate }}%</div>
                  <div class="metric-label">Error Rate</div>
                </div>
              </div>
            </div>
            <div class="mt-3">
              <div class="progress" style="height: 4px;">
                <div class="progress-bar" :class="getStatusProgressClass(api.status)" 
                     :style="{ width: api.uptime + '%' }"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { Chart, registerables } from 'chart.js';
import 'chartjs-adapter-date-fns';

Chart.register(...registerables);

export default {
  name: 'SystemHealthDashboard',
  data() {
    return {
      // Configuration
      refreshInterval: 30000, // 30 seconds
      refreshTimer: null,
      chart: null,
      selectedTimeRange: '24h',
      
      // Dashboard state
      isLoading: false,
      lastUpdated: null,
      
      // Metrics data
      healthScore: 85,
      primaryMetrics: [
        {
          key: 'cpu',
          label: 'CPU Usage',
          value: 45.2,
          unit: '%',
          icon: 'fas fa-microchip text-danger',
          status: 'healthy',
          trend: 'up',
          trendText: '+2.1% from last hour'
        },
        {
          key: 'memory',
          label: 'Memory Usage', 
          value: 67.8,
          unit: '%',
          icon: 'fas fa-memory text-warning',
          status: 'warning',
          trend: 'stable',
          trendText: 'Stable'
        },
        {
          key: 'disk',
          label: 'Disk Usage',
          value: 23.4,
          unit: '%',
          icon: 'fas fa-hdd text-success',
          status: 'healthy',
          trend: 'down',
          trendText: '-1.5% from last hour'
        },
        {
          key: 'queue',
          label: 'Queue Depth',
          value: 12,
          unit: 'jobs',
          icon: 'fas fa-list text-info',
          status: 'healthy',
          trend: 'stable',
          trendText: 'Normal processing'
        }
      ],
      
      healthComponents: [
        { name: 'Database', status: 'healthy' },
        { name: 'Queue Workers', status: 'healthy' },
        { name: 'Webhooks', status: 'warning' },
        { name: 'Infobip API', status: 'healthy' }
      ],
      
      activeAlerts: [],
      
      apiStatus: [
        {
          name: 'Infobip API',
          icon: 'fas fa-cloud',
          status: 'healthy',
          responseTime: 234,
          uptime: 99.9,
          requestCount: 15420,
          errorRate: 0.1
        },
        {
          name: 'Database',
          icon: 'fas fa-database',
          status: 'healthy',
          responseTime: 12,
          uptime: 100,
          requestCount: 89340,
          errorRate: 0.0
        },
        {
          name: 'Webhooks',
          icon: 'fas fa-link',
          status: 'warning',
          responseTime: 567,
          uptime: 98.5,
          requestCount: 3240,
          errorRate: 1.2
        },
        {
          name: 'Cache System',
          icon: 'fas fa-bolt',
          status: 'healthy',
          responseTime: 3,
          uptime: 100,
          requestCount: 234590,
          errorRate: 0.0
        }
      ]
    };
  },
  
  mounted() {
    this.initializeChart();
    this.startAutoRefresh();
    this.loadInitialData();
  },
  
  beforeDestroy() {
    this.stopAutoRefresh();
    if (this.chart) {
      this.chart.destroy();
    }
  },
  
  methods: {
    initializeChart() {
      const ctx = this.$refs.performanceChart.getContext('2d');
      
      this.chart = new Chart(ctx, {
        type: 'line',
        data: {
          datasets: [
            {
              label: 'CPU Usage (%)',
              borderColor: '#e74a3b',
              backgroundColor: 'rgba(231, 74, 59, 0.1)',
              data: [],
              tension: 0.4,
              fill: true
            },
            {
              label: 'Memory Usage (%)',
              borderColor: '#f6c23e',
              backgroundColor: 'rgba(246, 194, 62, 0.1)',
              data: [],
              tension: 0.4,
              fill: true
            },
            {
              label: 'Response Time (ms)',
              borderColor: '#1cc88a',
              backgroundColor: 'rgba(28, 200, 138, 0.1)',
              data: [],
              tension: 0.4,
              yAxisID: 'y1',
              fill: true
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: {
            mode: 'index',
            intersect: false,
          },
          scales: {
            x: {
              type: 'time',
              time: {
                displayFormats: {
                  hour: 'HH:mm',
                  day: 'MMM DD'
                }
              },
              title: {
                display: true,
                text: 'Time'
              }
            },
            y: {
              type: 'linear',
              display: true,
              position: 'left',
              min: 0,
              max: 100,
              title: {
                display: true,
                text: 'CPU/Memory (%)'
              }
            },
            y1: {
              type: 'linear',
              display: true,
              position: 'right',
              title: {
                display: true,
                text: 'Response Time (ms)'
              },
              grid: {
                drawOnChartArea: false,
              },
            }
          },
          plugins: {
            legend: {
              position: 'top',
            },
            tooltip: {
              mode: 'index',
              intersect: false,
            }
          }
        }
      });
    },
    
    startAutoRefresh() {
      this.refreshTimer = setInterval(() => {
        this.refreshData();
      }, this.refreshInterval);
    },
    
    stopAutoRefresh() {
      if (this.refreshTimer) {
        clearInterval(this.refreshTimer);
        this.refreshTimer = null;
      }
    },
    
    async loadInitialData() {
      await this.refreshData();
      await this.loadTrendData();
      await this.loadApiStatus();
    },
    
    async refreshData() {
      if (this.isLoading) return;
      
      try {
        this.isLoading = true;
        
        const response = await fetch('/admin/system/health/metrics');
        const data = await response.json();
        
        if (data.success) {
          this.updateMetrics(data.data);
          this.lastUpdated = new Date();
          this.$emit('metrics-updated', data.data);
        }
      } catch (error) {
        console.error('Failed to refresh metrics:', error);
        this.$emit('error', 'Failed to refresh dashboard data');
      } finally {
        this.isLoading = false;
      }
    },
    
    async loadTrendData() {
      try {
        const response = await fetch(`/admin/system/health/metrics?range=${this.selectedTimeRange}`);
        const data = await response.json();
        
        if (data.success && data.data.trends) {
          this.updateChart(data.data.trends);
        }
      } catch (error) {
        console.error('Failed to load trend data:', error);
      }
    },
    
    async loadApiStatus() {
      try {
        const response = await fetch('/admin/system/health/api-status');
        const data = await response.json();
        
        if (data.success) {
          this.updateApiStatus(data.data);
        }
      } catch (error) {
        console.error('Failed to load API status:', error);
      }
    },
    
    updateMetrics(data) {
      if (data.current) {
        // Update primary metrics
        if (data.current.resources) {
          this.updateMetric('cpu', data.current.resources.cpu_usage?.percentage || 0);
          this.updateMetric('memory', data.current.resources.memory_usage?.percentage || 0);
          this.updateMetric('disk', data.current.resources.disk_usage?.percentage || 0);
        }
        
        if (data.current.queue) {
          this.updateMetric('queue', data.current.queue.pending_messages || 0, 'jobs');
        }
        
        // Update health score
        if (data.current.health_score !== undefined) {
          this.healthScore = Math.round(data.current.health_score);
        }
      }
      
      // Update active alerts
      if (data.alerts) {
        this.activeAlerts = data.alerts;
      }
    },
    
    updateMetric(key, value, unit = '%') {
      const metric = this.primaryMetrics.find(m => m.key === key);
      if (metric) {
        const oldValue = metric.value;
        metric.value = value;
        metric.unit = unit;
        
        // Update status based on value
        if (key === 'cpu' || key === 'memory' || key === 'disk') {
          if (value >= 90) {
            metric.status = 'critical';
          } else if (value >= 75) {
            metric.status = 'warning';
          } else {
            metric.status = 'healthy';
          }
        } else {
          metric.status = value > 100 ? 'warning' : 'healthy';
        }
        
        // Update trend
        const diff = value - oldValue;
        if (Math.abs(diff) < 1) {
          metric.trend = 'stable';
          metric.trendText = 'Stable';
        } else if (diff > 0) {
          metric.trend = 'up';
          metric.trendText = `+${diff.toFixed(1)}${unit} from last check`;
        } else {
          metric.trend = 'down';
          metric.trendText = `${diff.toFixed(1)}${unit} from last check`;
        }
      }
    },
    
    updateChart(trendData) {
      if (!this.chart || !trendData) return;
      
      const chart = this.chart;
      
      // Update CPU data
      if (trendData.cpu) {
        chart.data.datasets[0].data = trendData.cpu.map(point => ({
          x: point.timestamp,
          y: point.value
        }));
      }
      
      // Update Memory data
      if (trendData.memory) {
        chart.data.datasets[1].data = trendData.memory.map(point => ({
          x: point.timestamp,
          y: point.value
        }));
      }
      
      // Update Response Time data (from database metrics)
      if (trendData.database) {
        chart.data.datasets[2].data = trendData.database.map(point => ({
          x: point.timestamp,
          y: point.value
        }));
      }
      
      chart.update('none');
    },
    
    updateApiStatus(data) {
      // Update API status with real data
      if (data.infobip) {
        const infobipApi = this.apiStatus.find(api => api.name === 'Infobip API');
        if (infobipApi) {
          infobipApi.responseTime = Math.round(data.infobip.avg_response_time || 0);
          infobipApi.errorRate = parseFloat((data.infobip.error_rate || 0).toFixed(1));
          infobipApi.status = data.infobip.error_rate > 5 ? 'critical' : 
                            data.infobip.error_rate > 2 ? 'warning' : 'healthy';
        }
      }
      
      if (data.database) {
        const dbApi = this.apiStatus.find(api => api.name === 'Database');
        if (dbApi) {
          dbApi.responseTime = Math.round(data.database.query_response_time || 0);
          dbApi.status = data.database.query_response_time > 1000 ? 'warning' : 'healthy';
        }
      }
    },
    
    updateChartTimeRange() {
      this.loadTrendData();
    },
    
    async acknowledgeAlert(alertId) {
      try {
        const response = await fetch(`/admin/system/alerts/${alertId}/acknowledge`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
          },
          body: JSON.stringify({ notes: 'Acknowledged from dashboard' })
        });
        
        const result = await response.json();
        
        if (result.success) {
          // Remove acknowledged alert from the list
          this.activeAlerts = this.activeAlerts.filter(alert => alert.id !== alertId);
          this.$emit('alert-acknowledged', alertId);
        } else {
          this.$emit('error', result.error);
        }
      } catch (error) {
        console.error('Failed to acknowledge alert:', error);
        this.$emit('error', 'Failed to acknowledge alert');
      }
    },
    
    // Utility methods for styling
    formatMetricValue(value, unit) {
      if (typeof value === 'number') {
        return unit === '%' ? `${value.toFixed(1)}${unit}` : 
               unit === 'ms' ? `${Math.round(value)}${unit}` :
               `${Math.round(value)} ${unit}`;
      }
      return `${value} ${unit}`;
    },
    
    formatTimeAgo(timestamp) {
      const date = new Date(timestamp);
      const now = new Date();
      const diff = Math.round((now - date) / 1000 / 60); // minutes
      
      if (diff < 1) return 'Just now';
      if (diff < 60) return `${diff}m ago`;
      if (diff < 1440) return `${Math.round(diff / 60)}h ago`;
      return `${Math.round(diff / 1440)}d ago`;
    },
    
    getStatusClass(status) {
      switch (status) {
        case 'healthy': return 'text-success';
        case 'warning': return 'text-warning';
        case 'critical': return 'text-danger';
        default: return 'text-secondary';
      }
    },
    
    getStatusIcon(status) {
      switch (status) {
        case 'healthy': return 'fas fa-check-circle';
        case 'warning': return 'fas fa-exclamation-triangle';
        case 'critical': return 'fas fa-times-circle';
        default: return 'fas fa-question-circle';
      }
    },
    
    getStatusProgressClass(status) {
      switch (status) {
        case 'healthy': return 'bg-success';
        case 'warning': return 'bg-warning';
        case 'critical': return 'bg-danger';
        default: return 'bg-secondary';
      }
    },
    
    getHealthScoreClass(score) {
      if (score >= 80) return 'health-excellent';
      if (score >= 60) return 'health-good';
      if (score >= 40) return 'health-fair';
      return 'health-poor';
    },
    
    getTrendIcon(trend) {
      switch (trend) {
        case 'up': return 'fas fa-arrow-up text-danger';
        case 'down': return 'fas fa-arrow-down text-success';
        case 'stable': return 'fas fa-minus text-muted';
        default: return 'fas fa-question text-muted';
      }
    },
    
    getSeverityClass(severity) {
      return severity === 'critical' ? 'text-danger' : 'text-warning';
    },
    
    getSeverityBadgeClass(severity) {
      return severity === 'critical' ? 'badge-danger' : 'badge-warning';
    }
  }
};
</script>

<style scoped>
.system-health-dashboard {
  padding: 20px;
}

.metric-card {
  background: white;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.1);
  border: 1px solid #e3e6f0;
  transition: all 0.3s ease;
  height: 140px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.metric-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.metric-header {
  display: flex;
  align-items: center;
  gap: 10px;
}

.metric-header i {
  font-size: 1.5rem;
}

.metric-header h6 {
  margin: 0;
  color: #5a5c69;
  font-weight: 600;
}

.metric-value {
  font-size: 2rem;
  font-weight: 700;
  color: #2c3e50;
  text-align: center;
  margin: 10px 0;
}

.metric-trend {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  font-size: 0.875rem;
}

.trend-text {
  color: #6c757d;
}

.health-score-circle {
  width: 120px;
  height: 120px;
  border-radius: 50%;
  display: flex;
  flex-direction: column;
  justify-content: center;
  align-items: center;
  position: relative;
  border: 8px solid;
  transition: all 0.3s ease;
}

.health-excellent {
  border-color: #28a745;
  color: #28a745;
}

.health-good {
  border-color: #20c997;
  color: #20c997;
}

.health-fair {
  border-color: #ffc107;
  color: #ffc107;
}

.health-poor {
  border-color: #dc3545;
  color: #dc3545;
}

.score-value {
  font-size: 2.5rem;
  font-weight: 700;
  line-height: 1;
}

.score-label {
  font-size: 0.875rem;
  font-weight: 500;
  margin-top: 5px;
}

.health-component {
  padding: 8px 0;
  border-bottom: 1px solid #f1f1f1;
}

.health-component:last-child {
  border-bottom: none;
}

.component-name {
  font-weight: 500;
  color: #495057;
}

.component-status {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 0.875rem;
  font-weight: 500;
}

.alert-item {
  padding: 15px;
  background: #f8f9fa;
  border-radius: 8px;
  border-left: 4px solid #dc3545;
}

.alert-item:last-child {
  margin-bottom: 0;
}

.alert-title {
  font-size: 1.1rem;
  margin-bottom: 5px;
}

.alert-description {
  margin-bottom: 5px;
}

.alert-meta {
  font-size: 0.8rem;
}

.alert-actions {
  flex-shrink: 0;
  margin-left: 15px;
}

.api-metric {
  text-align: center;
  padding: 10px;
}

.api-metric .metric-value {
  font-size: 1.5rem;
  font-weight: 600;
  color: #2c3e50;
  margin-bottom: 5px;
}

.api-metric .metric-label {
  font-size: 0.8rem;
  color: #6c757d;
  text-transform: uppercase;
  font-weight: 500;
}

.chart-controls {
  min-width: 150px;
}

/* Loading states */
.metric-card.loading {
  opacity: 0.6;
  pointer-events: none;
}

.metric-card.loading::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 20px;
  height: 20px;
  margin: -10px 0 0 -10px;
  border: 2px solid #f3f3f3;
  border-top: 2px solid #3498db;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

/* Responsive adjustments */
@media (max-width: 768px) {
  .metric-card {
    height: auto;
    margin-bottom: 15px;
  }
  
  .health-score-circle {
    width: 100px;
    height: 100px;
  }
  
  .score-value {
    font-size: 2rem;
  }
  
  .alert-item {
    flex-direction: column;
    gap: 10px;
  }
  
  .alert-actions {
    margin-left: 0;
    align-self: flex-end;
  }
}
</style>
import React from 'react';
import { cn } from '@/lib/utils';
import { Users, RotateCcw, AlertTriangle, Ban, TrendingUp, DollarSign } from 'lucide-react';
import { Card, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';

interface ContactStatsProps {
  totalContacts: number;
  duplicates: number;
  invalid: number;
  optedOut: number;
  validContacts?: number;
  estimatedCost?: number;
  className?: string;
}

interface StatCardProps {
  title: string;
  value: number;
  icon: React.ReactNode;
  color: 'blue' | 'green' | 'yellow' | 'red' | 'gray' | 'purple';
  subtitle?: string;
  trend?: {
    direction: 'up' | 'down';
    value: string;
  };
}

function StatCard({ title, value, icon, color, subtitle, trend }: StatCardProps) {
  const colorClasses = {
    blue: 'border-blue-200 bg-blue-50 text-blue-700',
    green: 'border-green-200 bg-green-50 text-green-700',
    yellow: 'border-yellow-200 bg-yellow-50 text-yellow-700',
    red: 'border-red-200 bg-red-50 text-red-700',
    gray: 'border-gray-200 bg-gray-50 text-gray-700',
    purple: 'border-purple-200 bg-purple-50 text-purple-700',
  };

  const iconColorClasses = {
    blue: 'text-blue-500',
    green: 'text-green-500',
    yellow: 'text-yellow-500',
    red: 'text-red-500',
    gray: 'text-gray-500',
    purple: 'text-purple-500',
  };

  return (
    <Card className={cn('border-2 transition-all duration-200 hover:shadow-md', colorClasses[color])}>
      <CardContent className="p-4">
        <div className="flex items-center justify-between">
          <div className="flex items-center space-x-3">
            <div className={cn('p-2 rounded-lg bg-white', iconColorClasses[color])}>
              {icon}
            </div>
            <div>
              <p className="text-xs font-medium text-gray-600 uppercase tracking-wide">
                {title}
              </p>
              <p className="text-2xl font-bold">
                {value.toLocaleString()}
              </p>
              {subtitle && (
                <p className="text-xs text-gray-500 mt-1">{subtitle}</p>
              )}
            </div>
          </div>

          {trend && (
            <div className="text-right">
              <div className={cn(
                'flex items-center space-x-1 text-xs',
                trend.direction === 'up' ? 'text-green-600' : 'text-red-600'
              )}>
                <TrendingUp className="w-3 h-3" />
                <span>{trend.value}</span>
              </div>
            </div>
          )}
        </div>
      </CardContent>
    </Card>
  );
}

export function ContactStats({
  totalContacts,
  duplicates,
  invalid,
  optedOut,
  validContacts,
  estimatedCost,
  className
}: ContactStatsProps) {
  const finalValidContacts = validContacts ?? Math.max(0, totalContacts - duplicates - invalid - optedOut);
  const hasIssues = duplicates > 0 || invalid > 0 || optedOut > 0;

  return (
    <div className={cn('space-y-4', className)}>
      {/* Summary Badge */}
      <div className="flex items-center justify-between">
        <div>
          <h3 className="text-lg font-semibold text-gray-900">Contact Analysis</h3>
          <p className="text-sm text-gray-500">Real-time validation and statistics</p>
        </div>
        {hasIssues ? (
          <Badge variant="warning" className="animate-pulse">
            Issues Detected
          </Badge>
        ) : (
          <Badge variant="success">
            All Good
          </Badge>
        )}
      </div>

      {/* Main Stats Grid */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Total Contacts"
          value={totalContacts}
          icon={<Users className="w-5 h-5" />}
          color="blue"
          subtitle="Uploaded contacts"
        />

        <StatCard
          title="Valid Contacts"
          value={finalValidContacts}
          icon={<Users className="w-5 h-5" />}
          color="green"
          subtitle="Ready to send"
        />

        <StatCard
          title="Duplicates"
          value={duplicates}
          icon={<RotateCcw className="w-5 h-5" />}
          color="yellow"
          subtitle="Will be removed"
        />

        <StatCard
          title="Invalid Numbers"
          value={invalid}
          icon={<AlertTriangle className="w-5 h-5" />}
          color="red"
          subtitle="Cannot deliver"
        />
      </div>

      {/* Secondary Stats */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <StatCard
          title="Opted Out"
          value={optedOut}
          icon={<Ban className="w-5 h-5" />}
          color="gray"
          subtitle="Previously opted out"
        />

        {estimatedCost !== undefined && (
          <StatCard
            title="Estimated Cost"
            value={estimatedCost}
            icon={<DollarSign className="w-5 h-5" />}
            color="purple"
            subtitle="USD approximate"
          />
        )}
      </div>

      {/* Health Score */}
      <Card className="border-l-4 border-l-blue-500">
        <CardContent className="p-4">
          <div className="flex items-center justify-between">
            <div>
              <h4 className="font-medium text-gray-900">Contact Quality Score</h4>
              <p className="text-sm text-gray-500">Based on validation results</p>
            </div>
            <div className="text-right">
              {(() => {
                const score = totalContacts > 0 ? Math.round((finalValidContacts / totalContacts) * 100) : 0;
                const scoreColor = score >= 90 ? 'text-green-600' : score >= 70 ? 'text-yellow-600' : 'text-red-600';

                return (
                  <>
                    <div className={cn('text-3xl font-bold', scoreColor)}>
                      {score}%
                    </div>
                    <div className="w-24 bg-gray-200 rounded-full h-2 mt-2">
                      <div
                        className={cn(
                          'h-2 rounded-full transition-all duration-500',
                          score >= 90 ? 'bg-green-500' : score >= 70 ? 'bg-yellow-500' : 'bg-red-500'
                        )}
                        style={{ width: `${score}%` }}
                      />
                    </div>
                  </>
                );
              })()}
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Issues Summary */}
      {hasIssues && (
        <Card className="border-yellow-200 bg-yellow-50">
          <CardContent className="p-4">
            <div className="flex items-start space-x-3">
              <AlertTriangle className="w-5 h-5 text-yellow-600 mt-0.5" />
              <div>
                <h4 className="font-medium text-yellow-800">Contact Issues Detected</h4>
                <ul className="mt-2 space-y-1 text-sm text-yellow-700">
                  {duplicates > 0 && (
                    <li>• {duplicates} duplicate contact{duplicates !== 1 ? 's' : ''} will be automatically removed</li>
                  )}
                  {invalid > 0 && (
                    <li>• {invalid} invalid phone number{invalid !== 1 ? 's' : ''} cannot receive messages</li>
                  )}
                  {optedOut > 0 && (
                    <li>• {optedOut} contact{optedOut !== 1 ? 's have' : ' has'} previously opted out</li>
                  )}
                </ul>
                <p className="mt-2 text-xs text-yellow-600">
                  Only valid, unique contacts will receive your campaign.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      )}
    </div>
  );
}

// Simplified version for mobile or compact layouts
export function ContactStatsCompact({
  totalContacts,
  duplicates,
  invalid,
  optedOut,
  className
}: ContactStatsProps) {
  const validContacts = Math.max(0, totalContacts - duplicates - invalid - optedOut);
  const hasIssues = duplicates > 0 || invalid > 0 || optedOut > 0;

  return (
    <div className={cn('space-y-3', className)}>
      <div className="flex items-center justify-between">
        <h4 className="font-medium text-gray-900">Contact Summary</h4>
        {hasIssues && (
          <Badge variant="warning" className="text-xs">
            {duplicates + invalid + optedOut} Issues
          </Badge>
        )}
      </div>

      <div className="grid grid-cols-2 gap-3">
        <div className="text-center p-3 bg-green-50 rounded-lg border border-green-200">
          <div className="text-2xl font-bold text-green-700">{validContacts}</div>
          <div className="text-xs text-green-600">Valid</div>
        </div>

        <div className="text-center p-3 bg-red-50 rounded-lg border border-red-200">
          <div className="text-2xl font-bold text-red-700">{duplicates + invalid + optedOut}</div>
          <div className="text-xs text-red-600">Issues</div>
        </div>
      </div>

      {hasIssues && (
        <div className="text-xs text-gray-600 space-y-1">
          {duplicates > 0 && <div>• {duplicates} duplicates</div>}
          {invalid > 0 && <div>• {invalid} invalid</div>}
          {optedOut > 0 && <div>• {optedOut} opted out</div>}
        </div>
      )}
    </div>
  );
}
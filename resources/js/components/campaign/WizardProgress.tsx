import React from 'react';
import { cn } from '@/lib/utils';
import { Check, Circle } from 'lucide-react';

export interface WizardStep {
  id: string;
  title: string;
  description: string;
  icon?: React.ReactNode;
}

interface WizardProgressProps {
  steps: WizardStep[];
  currentStep: number;
  className?: string;
}

export function WizardProgress({ steps, currentStep, className }: WizardProgressProps) {
  return (
    <div className={cn('w-full py-8', className)}>
      <div className="flex items-center justify-center">
        {steps.map((step, index) => (
          <React.Fragment key={step.id}>
            {/* Step Circle */}
            <div className="flex flex-col items-center">
              <div
                className={cn(
                  'relative flex items-center justify-center w-12 h-12 rounded-full border-2 transition-all duration-300',
                  {
                    // Completed step
                    'bg-blue-600 border-blue-600 text-white': index < currentStep,
                    // Current step
                    'bg-blue-50 border-blue-600 text-blue-600 ring-4 ring-blue-100': index === currentStep,
                    // Future step
                    'bg-gray-100 border-gray-300 text-gray-400': index > currentStep,
                  }
                )}
              >
                {index < currentStep ? (
                  <Check className="w-6 h-6" />
                ) : (
                  <span className="text-sm font-semibold">{index + 1}</span>
                )}

                {/* Pulse animation for current step */}
                {index === currentStep && (
                  <div className="absolute inset-0 rounded-full border-2 border-blue-300 animate-pulse-ring" />
                )}
              </div>

              {/* Step Label */}
              <div className="mt-3 text-center max-w-24">
                <p
                  className={cn(
                    'text-sm font-medium transition-colors duration-300',
                    {
                      'text-blue-600': index <= currentStep,
                      'text-gray-500': index > currentStep,
                    }
                  )}
                >
                  {step.title}
                </p>
                <p
                  className={cn(
                    'text-xs mt-1 transition-colors duration-300',
                    {
                      'text-blue-500': index <= currentStep,
                      'text-gray-400': index > currentStep,
                    }
                  )}
                >
                  {step.description}
                </p>
              </div>
            </div>

            {/* Connector Line */}
            {index < steps.length - 1 && (
              <div className="flex items-center mx-4 mb-8">
                <div
                  className={cn(
                    'h-0.5 w-16 transition-colors duration-300',
                    {
                      'bg-blue-600': index < currentStep,
                      'bg-gray-300': index >= currentStep,
                    }
                  )}
                />
              </div>
            )}
          </React.Fragment>
        ))}
      </div>
    </div>
  );
}

// Minimal mobile version for smaller screens
export function WizardProgressMobile({ steps, currentStep, className }: WizardProgressProps) {
  const currentStepData = steps[currentStep];

  return (
    <div className={cn('w-full py-4', className)}>
      <div className="flex items-center justify-between px-4">
        <div className="flex-1">
          <div className="flex items-center space-x-2">
            <div className="flex items-center justify-center w-8 h-8 bg-blue-600 text-white rounded-full text-sm font-medium">
              {currentStep + 1}
            </div>
            <div>
              <p className="text-sm font-medium text-gray-900">{currentStepData.title}</p>
              <p className="text-xs text-gray-500">{currentStepData.description}</p>
            </div>
          </div>
        </div>

        <div className="text-right">
          <p className="text-xs text-gray-500">
            Step {currentStep + 1} of {steps.length}
          </p>
          <div className="w-24 bg-gray-200 rounded-full h-2 mt-1">
            <div
              className="bg-blue-600 h-2 rounded-full transition-all duration-300"
              style={{ width: `${((currentStep + 1) / steps.length) * 100}%` }}
            />
          </div>
        </div>
      </div>
    </div>
  );
}

// Circular progress indicator for enhanced visual appeal
export function CircularProgress({ progress, size = 120, strokeWidth = 8 }: {
  progress: number;
  size?: number;
  strokeWidth?: number;
}) {
  const radius = (size - strokeWidth) / 2;
  const circumference = radius * 2 * Math.PI;
  const offset = circumference - progress * circumference;

  return (
    <div className="relative inline-flex items-center justify-center">
      <svg
        className="progress-ring"
        width={size}
        height={size}
      >
        {/* Background circle */}
        <circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          stroke="#e5e7eb"
          strokeWidth={strokeWidth}
          fill="transparent"
        />
        {/* Progress circle */}
        <circle
          className="progress-circle"
          cx={size / 2}
          cy={size / 2}
          r={radius}
          stroke="#3b82f6"
          strokeWidth={strokeWidth}
          fill="transparent"
          strokeDasharray={circumference}
          strokeDashoffset={offset}
          strokeLinecap="round"
        />
      </svg>
      <div className="absolute inset-0 flex items-center justify-center">
        <span className="text-2xl font-bold text-blue-600">
          {Math.round(progress * 100)}%
        </span>
      </div>
    </div>
  );
}
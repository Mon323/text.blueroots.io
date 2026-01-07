import React, { useState, useCallback } from 'react';
import { WizardProgress, WizardProgressMobile, type WizardStep } from './WizardProgress';
import { PhonePreview } from './PhonePreview';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { ArrowLeft, ArrowRight, Send, Calendar } from 'lucide-react';
import { cn } from '@/lib/utils';

// Import wizard steps (we'll create these next)
import { BasicsStep } from './steps/BasicsStep';
import { SenderStep } from './steps/SenderStep';
import { RecipientsStep } from './steps/RecipientsStep';
import { ContentStep } from './steps/ContentStep';
import { ReviewStep } from './steps/ReviewStep';

export interface CampaignFormData {
  // Step 1: Campaign Basics
  title: string;
  messageType: 'sms' | 'mms' | 'whatsapp' | 'voicecall';

  // Step 2: Sender Configuration
  senderType: 'number' | 'sender_id';
  selectedSenders: any[];

  // Step 3: Recipients
  recipientType: 'paste_number' | 'group' | 'import_xls';
  pastedNumbers: string;
  selectedGroups: any[];
  importedFile?: File;
  excludeOptOut: boolean;
  contactStats: {
    total: number;
    valid: number;
    duplicates: number;
    invalid: number;
    optedOut: number;
  };

  // Step 4: Content
  messageBody: string;
  files: File[];
  templateVariables: any[];
  selectedTemplate?: any;

  // Step 5: Schedule & Review
  scheduleType: 'now' | 'later';
  scheduleDate?: string;
  startTime?: string;
  endTime?: string;

  // Additional metadata
  submissionToken: string;
}

interface CampaignWizardProps {
  onSubmit: (data: CampaignFormData) => Promise<void>;
  className?: string;
}

const WIZARD_STEPS: WizardStep[] = [
  {
    id: 'basics',
    title: 'Basics',
    description: 'Campaign details',
  },
  {
    id: 'sender',
    title: 'Sender',
    description: 'Choose sender',
  },
  {
    id: 'recipients',
    title: 'Recipients',
    description: 'Select contacts',
  },
  {
    id: 'content',
    title: 'Content',
    description: 'Write message',
  },
  {
    id: 'review',
    title: 'Review',
    description: 'Send campaign',
  },
];

export function CampaignWizard({ onSubmit, className }: CampaignWizardProps) {
  const [currentStep, setCurrentStep] = useState(0);
  const [isLoading, setIsLoading] = useState(false);
  const [formData, setFormData] = useState<CampaignFormData>({
    title: '',
    messageType: 'sms',
    senderType: 'number',
    selectedSenders: [],
    recipientType: 'paste_number',
    pastedNumbers: '',
    selectedGroups: [],
    excludeOptOut: true,
    contactStats: {
      total: 0,
      valid: 0,
      duplicates: 0,
      invalid: 0,
      optedOut: 0,
    },
    messageBody: '',
    files: [],
    templateVariables: window.campaignData?.templateVariables || [],
    scheduleType: 'now',
    submissionToken: generateSubmissionToken(),
  });

  function generateSubmissionToken(): string {
    return Date.now().toString() + Math.random().toString(36).substr(2, 9);
  }

  const updateFormData = useCallback((updates: Partial<CampaignFormData>) => {
    setFormData(prev => ({ ...prev, ...updates }));
  }, []);

  const validateStep = useCallback((step: number): boolean => {
    switch (step) {
      case 0: // Basics
        return formData.title.trim().length > 0 && formData.messageType.length > 0;
      case 1: // Sender
        return formData.selectedSenders.length > 0;
      case 2: // Recipients
        if (formData.recipientType === 'paste_number') {
          return formData.pastedNumbers.trim().length > 0 && formData.contactStats.valid > 0;
        } else if (formData.recipientType === 'group') {
          return formData.selectedGroups.length > 0;
        } else if (formData.recipientType === 'import_xls') {
          return formData.importedFile !== undefined && formData.contactStats.valid > 0;
        }
        return false;
      case 3: // Content
        if (formData.messageType === 'mms') {
          return formData.messageBody.trim().length > 0 || formData.files.length > 0;
        }
        return formData.messageBody.trim().length > 0;
      case 4: // Review
        return true; // All validation should be done by previous steps
      default:
        return false;
    }
  }, [formData]);

  const handleNext = useCallback(() => {
    if (validateStep(currentStep) && currentStep < WIZARD_STEPS.length - 1) {
      setCurrentStep(prev => prev + 1);
    }
  }, [currentStep, validateStep]);

  const handleBack = useCallback(() => {
    if (currentStep > 0) {
      setCurrentStep(prev => prev - 1);
    }
  }, [currentStep]);

  const handleSubmit = useCallback(async () => {
    if (!validateStep(currentStep)) return;

    setIsLoading(true);
    try {
      await onSubmit(formData);
    } catch (error) {
      console.error('Campaign submission failed:', error);
      // Handle error (show toast, etc.)
    } finally {
      setIsLoading(false);
    }
  }, [formData, onSubmit, currentStep, validateStep]);

  const renderStep = () => {
    const stepProps = {
      data: formData,
      onUpdate: updateFormData,
      onNext: handleNext,
      onBack: handleBack,
    };

    switch (currentStep) {
      case 0:
        return <BasicsStep {...stepProps} />;
      case 1:
        return <SenderStep {...stepProps} />;
      case 2:
        return <RecipientsStep {...stepProps} />;
      case 3:
        return (
          <ContentStep
            {...stepProps}
            showPreview={false} // We'll show preview separately
          />
        );
      case 4:
        return (
          <ReviewStep
            {...stepProps}
            onSubmit={handleSubmit}
            isLoading={isLoading}
          />
        );
      default:
        return null;
    }
  };

  const isStepValid = validateStep(currentStep);
  const progress = (currentStep + 1) / WIZARD_STEPS.length;

  return (
    <div className={cn('w-full max-w-7xl mx-auto', className)}>
      {/* Desktop Progress */}
      <div className="hidden md:block">
        <WizardProgress steps={WIZARD_STEPS} currentStep={currentStep} />
      </div>

      {/* Mobile Progress */}
      <div className="md:hidden">
        <WizardProgressMobile steps={WIZARD_STEPS} currentStep={currentStep} />
      </div>

      {/* Main Content */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {/* Wizard Steps */}
        <div className="lg:col-span-8">
          <Card className="shadow-lg border-0">
            <CardContent className="p-0">
              <div className="p-8">
                {/* Step Header */}
                <div className="mb-8">
                  <div className="flex items-center justify-between">
                    <div>
                      <h2 className="text-2xl font-bold text-gray-900">
                        {WIZARD_STEPS[currentStep].title}
                      </h2>
                      <p className="text-gray-600 mt-1">
                        {WIZARD_STEPS[currentStep].description}
                      </p>
                    </div>
                    <div className="text-sm text-gray-500">
                      Step {currentStep + 1} of {WIZARD_STEPS.length}
                    </div>
                  </div>
                </div>

                {/* Step Content */}
                <div className="animate-fade-in-up">
                  {renderStep()}
                </div>

                {/* Navigation */}
                <div className="flex items-center justify-between mt-8 pt-6 border-t">
                  <Button
                    variant="outline"
                    onClick={handleBack}
                    disabled={currentStep === 0}
                    className="flex items-center space-x-2"
                  >
                    <ArrowLeft className="w-4 h-4" />
                    <span>Back</span>
                  </Button>

                  <div className="flex items-center space-x-3">
                    {currentStep === WIZARD_STEPS.length - 1 ? (
                      <>
                        <Button
                          variant="outline"
                          onClick={handleSubmit}
                          disabled={!isStepValid || isLoading}
                          className="flex items-center space-x-2"
                        >
                          <Calendar className="w-4 h-4" />
                          <span>{isLoading ? 'Scheduling...' : 'Schedule'}</span>
                        </Button>
                        <Button
                          variant="wizard"
                          onClick={handleSubmit}
                          disabled={!isStepValid || isLoading}
                          className="flex items-center space-x-2"
                        >
                          <Send className="w-4 h-4" />
                          <span>{isLoading ? 'Sending...' : 'Send Now'}</span>
                        </Button>
                      </>
                    ) : (
                      <Button
                        variant="wizard"
                        onClick={handleNext}
                        disabled={!isStepValid}
                        className="flex items-center space-x-2"
                      >
                        <span>Continue</span>
                        <ArrowRight className="w-4 h-4" />
                      </Button>
                    )}
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* Phone Preview */}
        <div className="lg:col-span-4">
          <div className="sticky top-8">
            <PhonePreview
              messageType={formData.messageType}
              content={formData.messageBody}
              files={formData.files}
              senderNumber={formData.selectedSenders[0]?.number}
              className="animate-slide-in-right"
            />

            {/* Quick Stats */}
            {formData.contactStats.valid > 0 && (
              <Card className="mt-6 border-blue-200 bg-blue-50">
                <CardContent className="p-4">
                  <div className="text-center">
                    <div className="text-2xl font-bold text-blue-700">
                      {formData.contactStats.valid}
                    </div>
                    <div className="text-sm text-blue-600">
                      Recipients Ready
                    </div>
                  </div>
                </CardContent>
              </Card>
            )}
          </div>
        </div>
      </div>
    </div>
  );
}
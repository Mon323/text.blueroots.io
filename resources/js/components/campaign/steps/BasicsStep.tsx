import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import { MessageSquare, Smartphone, MessageCircle, Phone } from 'lucide-react';
import type { CampaignFormData } from '../CampaignWizard';

interface BasicsStepProps {
  data: CampaignFormData;
  onUpdate: (updates: Partial<CampaignFormData>) => void;
  onNext: () => void;
  onBack: () => void;
}

interface MessageTypeOption {
  value: 'sms' | 'mms' | 'whatsapp' | 'voicecall';
  label: string;
  description: string;
  icon: React.ReactNode;
  features: string[];
  recommended?: boolean;
}

const MESSAGE_TYPE_OPTIONS: MessageTypeOption[] = [
  {
    value: 'sms',
    label: 'SMS',
    description: 'Text messages up to 160 characters',
    icon: <MessageSquare className="w-6 h-6" />,
    features: ['160 chars per message', 'Universal compatibility', 'Lowest cost'],
    recommended: true,
  },
  {
    value: 'mms',
    label: 'MMS',
    description: 'Rich media messages with images, videos, and PDFs',
    icon: <Smartphone className="w-6 h-6" />,
    features: ['Images & videos', 'Up to 1600 characters', 'Rich content'],
  },
  {
    value: 'whatsapp',
    label: 'WhatsApp',
    description: 'Messages via WhatsApp Business API',
    icon: <MessageCircle className="w-6 h-6" />,
    features: ['WhatsApp users only', 'Rich formatting', 'Read receipts'],
  },
  {
    value: 'voicecall',
    label: 'Voice Call',
    description: 'Automated voice messages',
    icon: <Phone className="w-6 h-6" />,
    features: ['Text-to-speech', 'Multiple languages', 'High engagement'],
  },
];

function MessageTypeCard({
  option,
  selected,
  onSelect
}: {
  option: MessageTypeOption;
  selected: boolean;
  onSelect: () => void;
}) {
  return (
    <Card
      className={cn(
        'cursor-pointer transition-all duration-200 hover:shadow-md border-2',
        selected
          ? 'border-blue-500 bg-blue-50 shadow-md'
          : 'border-gray-200 hover:border-blue-300'
      )}
      onClick={onSelect}
    >
      <CardContent className="p-6">
        <div className="flex items-start space-x-4">
          <div className={cn(
            'p-3 rounded-lg transition-colors',
            selected ? 'bg-blue-500 text-white' : 'bg-gray-100 text-gray-600'
          )}>
            {option.icon}
          </div>

          <div className="flex-1">
            <div className="flex items-center space-x-2 mb-2">
              <h3 className="text-lg font-semibold text-gray-900">
                {option.label}
              </h3>
              {option.recommended && (
                <Badge variant="success" className="text-xs">
                  Recommended
                </Badge>
              )}
            </div>

            <p className="text-sm text-gray-600 mb-3">
              {option.description}
            </p>

            <div className="space-y-1">
              {option.features.map((feature, index) => (
                <div key={index} className="flex items-center space-x-2">
                  <div className="w-1.5 h-1.5 bg-blue-500 rounded-full" />
                  <span className="text-xs text-gray-500">{feature}</span>
                </div>
              ))}
            </div>
          </div>

          <div className={cn(
            'w-5 h-5 rounded-full border-2 transition-colors',
            selected
              ? 'border-blue-500 bg-blue-500'
              : 'border-gray-300'
          )}>
            {selected && (
              <div className="w-full h-full flex items-center justify-center">
                <div className="w-2 h-2 bg-white rounded-full" />
              </div>
            )}
          </div>
        </div>
      </CardContent>
    </Card>
  );
}

export function BasicsStep({ data, onUpdate }: BasicsStepProps) {
  const handleTitleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    onUpdate({ title: e.target.value });
  };

  const handleMessageTypeChange = (messageType: 'sms' | 'mms' | 'whatsapp' | 'voicecall') => {
    onUpdate({
      messageType,
      // Reset files if switching away from MMS
      files: messageType === 'mms' ? data.files : [],
    });
  };

  return (
    <div className="space-y-8">
      {/* Campaign Title */}
      <div className="space-y-4">
        <div>
          <Label htmlFor="campaign-title" className="text-base font-medium">
            Campaign Title *
          </Label>
          <p className="text-sm text-gray-500 mt-1">
            Give your campaign a memorable name for easy identification
          </p>
        </div>

        <Input
          id="campaign-title"
          value={data.title}
          onChange={handleTitleChange}
          placeholder="e.g., Weekly Newsletter, Product Launch, Event Reminder..."
          className="text-lg py-3"
          maxLength={100}
        />

        <div className="flex justify-between text-xs text-gray-500">
          <span>This name is for your reference only</span>
          <span>{data.title.length}/100</span>
        </div>
      </div>

      {/* Message Type Selection */}
      <div className="space-y-4">
        <div>
          <Label className="text-base font-medium">
            Message Type *
          </Label>
          <p className="text-sm text-gray-500 mt-1">
            Choose the type of message you want to send
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {MESSAGE_TYPE_OPTIONS.map((option) => (
            <MessageTypeCard
              key={option.value}
              option={option}
              selected={data.messageType === option.value}
              onSelect={() => handleMessageTypeChange(option.value)}
            />
          ))}
        </div>
      </div>

      {/* Information Cards */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <Card className="border-blue-200 bg-blue-50">
          <CardContent className="p-4">
            <div className="flex items-start space-x-3">
              <div className="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white text-sm">
                💡
              </div>
              <div>
                <h4 className="font-medium text-blue-900">Pro Tip</h4>
                <p className="text-sm text-blue-700 mt-1">
                  SMS messages have the highest delivery rates and work on all devices.
                  Choose MMS for rich content like images and longer messages.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>

        <Card className="border-green-200 bg-green-50">
          <CardContent className="p-4">
            <div className="flex items-start space-x-3">
              <div className="w-8 h-8 bg-green-500 rounded-full flex items-center justify-center text-white text-sm">
                ✓
              </div>
              <div>
                <h4 className="font-medium text-green-900">Best Practice</h4>
                <p className="text-sm text-green-700 mt-1">
                  Use clear, descriptive campaign names. This helps with organization
                  and makes it easier to track performance later.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  );
}
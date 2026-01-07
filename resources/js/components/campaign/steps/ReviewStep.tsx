import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Label } from '@/components/ui/label';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Send, Calendar, Users, MessageSquare, Phone, Hash, Clock } from 'lucide-react';
import type { CampaignFormData } from '../CampaignWizard';

interface ReviewStepProps {
  data: CampaignFormData;
  onUpdate: (updates: Partial<CampaignFormData>) => void;
  onSubmit: () => void;
  isLoading: boolean;
}

export function ReviewStep({ data, onUpdate, onSubmit, isLoading }: ReviewStepProps) {
  const getMessageTypeIcon = () => {
    switch (data.messageType) {
      case 'mms': return <MessageSquare className="w-5 h-5" />;
      case 'whatsapp': return <MessageSquare className="w-5 h-5" />;
      case 'voicecall': return <Phone className="w-5 h-5" />;
      default: return <MessageSquare className="w-5 h-5" />;
    }
  };

  const getSenderTypeIcon = () => {
    return data.senderType === 'number' ? <Phone className="w-5 h-5" /> : <Hash className="w-5 h-5" />;
  };

  return (
    <div className="space-y-6">
      {/* Campaign Summary */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center space-x-2">
            <MessageSquare className="w-5 h-5" />
            <span>Campaign Summary</span>
          </CardTitle>
        </CardHeader>
        <CardContent className="space-y-4">
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div className="space-y-4">
              <div>
                <Label className="text-sm font-medium text-gray-500">Campaign Title</Label>
                <p className="text-lg font-semibold">{data.title}</p>
              </div>

              <div>
                <Label className="text-sm font-medium text-gray-500">Message Type</Label>
                <div className="flex items-center space-x-2 mt-1">
                  {getMessageTypeIcon()}
                  <span className="font-medium">{data.messageType.toUpperCase()}</span>
                  <Badge variant="outline">{data.messageType}</Badge>
                </div>
              </div>

              <div>
                <Label className="text-sm font-medium text-gray-500">Sender Type</Label>
                <div className="flex items-center space-x-2 mt-1">
                  {getSenderTypeIcon()}
                  <span className="font-medium">
                    {data.senderType === 'number' ? 'Phone Numbers' : 'Sender IDs'}
                  </span>
                </div>
              </div>
            </div>

            <div className="space-y-4">
              <div>
                <Label className="text-sm font-medium text-gray-500">Recipients</Label>
                <div className="flex items-center space-x-2 mt-1">
                  <Users className="w-5 h-5" />
                  <span className="font-semibold text-lg">{data.contactStats.valid}</span>
                  <span className="text-gray-500">valid contacts</span>
                </div>
              </div>

              <div>
                <Label className="text-sm font-medium text-gray-500">Selected Senders</Label>
                <p className="text-sm mt-1">
                  {data.selectedSenders.length} sender{data.selectedSenders.length !== 1 ? 's' : ''} selected
                </p>
              </div>

              {data.files.length > 0 && (
                <div>
                  <Label className="text-sm font-medium text-gray-500">Media Files</Label>
                  <p className="text-sm mt-1">
                    {data.files.length} file{data.files.length !== 1 ? 's' : ''} attached
                  </p>
                </div>
              )}
            </div>
          </div>
        </CardContent>
      </Card>

      {/* Message Preview */}
      <Card>
        <CardHeader>
          <CardTitle>Message Preview</CardTitle>
        </CardHeader>
        <CardContent>
          <div className="bg-gray-50 rounded-lg p-4 border-l-4 border-blue-500">
            <p className="text-sm text-gray-800 whitespace-pre-wrap">
              {data.messageBody || 'No message content'}
            </p>
            {data.files.length > 0 && (
              <div className="mt-3 pt-3 border-t border-gray-200">
                <p className="text-xs text-gray-500 mb-2">Attached files:</p>
                <div className="space-y-1">
                  {data.files.map((file, index) => (
                    <div key={index} className="text-xs text-blue-600">
                      📎 {file.name}
                    </div>
                  ))}
                </div>
              </div>
            )}
          </div>
        </CardContent>
      </Card>

      {/* Schedule Options */}
      <Card>
        <CardHeader>
          <CardTitle className="flex items-center space-x-2">
            <Clock className="w-5 h-5" />
            <span>Delivery Schedule</span>
          </CardTitle>
        </CardHeader>
        <CardContent>
          <RadioGroup
            value={data.scheduleType}
            onValueChange={(value: 'now' | 'later') => onUpdate({ scheduleType: value })}
            className="space-y-4"
          >
            <div className="flex items-center space-x-3">
              <RadioGroupItem value="now" id="send-now" />
              <Label htmlFor="send-now" className="flex items-center space-x-2 cursor-pointer">
                <Send className="w-4 h-4" />
                <span>Send Now</span>
              </Label>
            </div>

            <div className="flex items-center space-x-3">
              <RadioGroupItem value="later" id="schedule-later" />
              <Label htmlFor="schedule-later" className="flex items-center space-x-2 cursor-pointer">
                <Calendar className="w-4 h-4" />
                <span>Schedule for Later</span>
              </Label>
            </div>
          </RadioGroup>

          {data.scheduleType === 'later' && (
            <div className="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
              <div>
                <Label htmlFor="schedule-date">Date</Label>
                <Input
                  id="schedule-date"
                  type="date"
                  value={data.scheduleDate || ''}
                  onChange={(e) => onUpdate({ scheduleDate: e.target.value })}
                />
              </div>
              <div>
                <Label htmlFor="start-time">Start Time</Label>
                <Input
                  id="start-time"
                  type="time"
                  value={data.startTime || ''}
                  onChange={(e) => onUpdate({ startTime: e.target.value })}
                />
              </div>
              <div>
                <Label htmlFor="end-time">End Time</Label>
                <Input
                  id="end-time"
                  type="time"
                  value={data.endTime || ''}
                  onChange={(e) => onUpdate({ endTime: e.target.value })}
                />
              </div>
            </div>
          )}
        </CardContent>
      </Card>

      {/* Final Actions */}
      <Card className="border-green-200 bg-green-50">
        <CardContent className="p-6">
          <div className="text-center space-y-4">
            <div>
              <h3 className="text-lg font-semibold text-green-900">
                Ready to Launch Campaign!
              </h3>
              <p className="text-sm text-green-700 mt-1">
                Your campaign will be sent to {data.contactStats.valid} recipients
              </p>
            </div>

            <div className="flex justify-center space-x-3">
              <Button
                variant="outline"
                onClick={onSubmit}
                disabled={isLoading}
                className="flex items-center space-x-2"
              >
                <Calendar className="w-4 h-4" />
                <span>{isLoading ? 'Scheduling...' : 'Schedule Campaign'}</span>
              </Button>

              <Button
                variant="wizard"
                onClick={onSubmit}
                disabled={isLoading}
                className="flex items-center space-x-2"
              >
                <Send className="w-4 h-4" />
                <span>{isLoading ? 'Sending...' : 'Send Campaign Now'}</span>
              </Button>
            </div>

            <p className="text-xs text-green-600">
              You can track campaign progress in the campaigns dashboard
            </p>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
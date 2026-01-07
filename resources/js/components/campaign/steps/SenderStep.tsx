import React, { useState, useEffect } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { Phone, Hash, Users, Search } from 'lucide-react';
import type { CampaignFormData } from '../CampaignWizard';

interface SenderStepProps {
  data: CampaignFormData;
  onUpdate: (updates: Partial<CampaignFormData>) => void;
  onNext: () => void;
  onBack: () => void;
}

interface SenderOption {
  number: string;
  id?: string;
  type: 'from' | 'group';
  capabilities?: string[];
  isActive?: boolean;
}

export function SenderStep({ data, onUpdate }: SenderStepProps) {
  const [availableSenders, setAvailableSenders] = useState<SenderOption[]>([]);
  const [loading, setLoading] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');

  useEffect(() => {
    loadSenders();
  }, [data.senderType, data.messageType]);

  const loadSenders = async () => {
    setLoading(true);
    try {
      const campaignData = window.campaignData;
      let senders: SenderOption[] = [];

      if (data.senderType === 'number') {
        senders = [
          ...(campaignData.senderNumbers || []),
          ...(campaignData.senderGroups || [])
        ];
      } else {
        senders = [
          ...(campaignData.senderIds || []),
          ...(campaignData.senderIdGroups || [])
        ];
      }

      // Filter by capabilities if needed
      const capabilityFilter = getCapabilityFilter(data.messageType);
      if (capabilityFilter) {
        // In a real implementation, you'd fetch capability-filtered senders
        // For now, we'll use all available senders
      }

      setAvailableSenders(senders);
    } catch (error) {
      console.error('Failed to load senders:', error);
    } finally {
      setLoading(false);
    }
  };

  const getCapabilityFilter = (messageType: string) => {
    switch (messageType) {
      case 'sms': return 'sms_capability';
      case 'mms': return 'mms_capability';
      case 'whatsapp': return 'whatsapp_capability';
      case 'voicecall': return 'voice_capability';
      default: return null;
    }
  };

  const handleSenderTypeChange = (senderType: 'number' | 'sender_id') => {
    onUpdate({
      senderType,
      selectedSenders: [], // Reset selection when changing type
    });
  };

  const toggleSender = (sender: SenderOption) => {
    const isSelected = data.selectedSenders.some(s =>
      s.number === sender.number && s.type === sender.type
    );

    let newSelectedSenders;
    if (isSelected) {
      newSelectedSenders = data.selectedSenders.filter(s =>
        !(s.number === sender.number && s.type === sender.type)
      );
    } else {
      newSelectedSenders = [...data.selectedSenders, sender];
    }

    onUpdate({ selectedSenders: newSelectedSenders });
  };

  const filteredSenders = availableSenders.filter(sender =>
    sender.number.toLowerCase().includes(searchQuery.toLowerCase())
  );

  return (
    <div className="space-y-8">
      {/* Sender Type Selection */}
      <div className="space-y-4">
        <div>
          <Label className="text-base font-medium">
            Sender Type *
          </Label>
          <p className="text-sm text-gray-500 mt-1">
            Choose whether to send from phone numbers or sender IDs
          </p>
        </div>

        <RadioGroup
          value={data.senderType}
          onValueChange={handleSenderTypeChange}
          className="grid grid-cols-1 md:grid-cols-2 gap-4"
        >
          <Card className={cn(
            'cursor-pointer transition-all duration-200 border-2',
            data.senderType === 'number'
              ? 'border-blue-500 bg-blue-50'
              : 'border-gray-200 hover:border-blue-300'
          )}>
            <CardContent className="p-6">
              <div className="flex items-center space-x-4">
                <RadioGroupItem value="number" id="sender-number" />
                <div className="flex items-center space-x-3">
                  <div className={cn(
                    'p-2 rounded-lg',
                    data.senderType === 'number' ? 'bg-blue-500 text-white' : 'bg-gray-100'
                  )}>
                    <Phone className="w-5 h-5" />
                  </div>
                  <div>
                    <Label htmlFor="sender-number" className="text-lg font-medium cursor-pointer">
                      Phone Numbers
                    </Label>
                    <p className="text-sm text-gray-500">
                      Send from dedicated phone numbers
                    </p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>

          <Card className={cn(
            'cursor-pointer transition-all duration-200 border-2',
            data.senderType === 'sender_id'
              ? 'border-blue-500 bg-blue-50'
              : 'border-gray-200 hover:border-blue-300'
          )}>
            <CardContent className="p-6">
              <div className="flex items-center space-x-4">
                <RadioGroupItem value="sender_id" id="sender-id" />
                <div className="flex items-center space-x-3">
                  <div className={cn(
                    'p-2 rounded-lg',
                    data.senderType === 'sender_id' ? 'bg-blue-500 text-white' : 'bg-gray-100'
                  )}>
                    <Hash className="w-5 h-5" />
                  </div>
                  <div>
                    <Label htmlFor="sender-id" className="text-lg font-medium cursor-pointer">
                      Sender IDs
                    </Label>
                    <p className="text-sm text-gray-500">
                      Send from custom alphanumeric IDs
                    </p>
                  </div>
                </div>
              </div>
            </CardContent>
          </Card>
        </RadioGroup>
      </div>

      {/* Sender Selection */}
      <div className="space-y-4">
        <div className="flex items-center justify-between">
          <div>
            <Label className="text-base font-medium">
              Select Senders *
            </Label>
            <p className="text-sm text-gray-500 mt-1">
              Choose one or more senders for your campaign
            </p>
          </div>
          <Badge variant="outline">
            {data.selectedSenders.length} selected
          </Badge>
        </div>

        {/* Search */}
        <div className="relative">
          <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
          <input
            type="text"
            placeholder="Search senders..."
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            className="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md text-sm focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          />
        </div>

        {/* Sender List */}
        <div className="space-y-2 max-h-64 overflow-y-auto custom-scrollbar">
          {loading ? (
            <div className="text-center py-8">
              <div className="animate-spin w-6 h-6 border-2 border-blue-500 border-t-transparent rounded-full mx-auto"></div>
              <p className="text-sm text-gray-500 mt-2">Loading senders...</p>
            </div>
          ) : filteredSenders.length === 0 ? (
            <div className="text-center py-8">
              <div className="w-12 h-12 bg-gray-100 rounded-full flex items-center justify-center mx-auto mb-3">
                <Users className="w-6 h-6 text-gray-400" />
              </div>
              <p className="text-sm text-gray-500">
                {searchQuery ? 'No senders found matching your search' : 'No senders available'}
              </p>
            </div>
          ) : (
            filteredSenders.map((sender, index) => {
              const isSelected = data.selectedSenders.some(s =>
                s.number === sender.number && s.type === sender.type
              );

              return (
                <Card
                  key={`${sender.number}-${sender.type}-${index}`}
                  className={cn(
                    'cursor-pointer transition-all duration-200 border-2',
                    isSelected
                      ? 'border-blue-500 bg-blue-50'
                      : 'border-gray-200 hover:border-blue-300'
                  )}
                  onClick={() => toggleSender(sender)}
                >
                  <CardContent className="p-4">
                    <div className="flex items-center justify-between">
                      <div className="flex items-center space-x-3">
                        <div className={cn(
                          'w-4 h-4 rounded border-2 transition-colors',
                          isSelected
                            ? 'border-blue-500 bg-blue-500'
                            : 'border-gray-300'
                        )}>
                          {isSelected && (
                            <div className="w-full h-full flex items-center justify-center">
                              <div className="w-1.5 h-1.5 bg-white rounded-full" />
                            </div>
                          )}
                        </div>

                        <div>
                          <p className="font-medium text-gray-900">
                            {sender.number}
                          </p>
                          <div className="flex items-center space-x-2 mt-1">
                            <Badge variant={sender.type === 'group' ? 'secondary' : 'outline'} className="text-xs">
                              {sender.type === 'group' ? 'Group' : 'Individual'}
                            </Badge>
                            {sender.capabilities && sender.capabilities.length > 0 && (
                              <Badge variant="info" className="text-xs">
                                {sender.capabilities.join(', ').toUpperCase()}
                              </Badge>
                            )}
                          </div>
                        </div>
                      </div>

                      {sender.isActive !== false && (
                        <Badge variant="success" className="text-xs">
                          Active
                        </Badge>
                      )}
                    </div>
                  </CardContent>
                </Card>
              );
            })
          )}
        </div>

        {/* Quick Actions */}
        {filteredSenders.length > 0 && (
          <div className="flex space-x-2">
            <Button
              variant="outline"
              size="sm"
              onClick={() => onUpdate({ selectedSenders: [...filteredSenders] })}
            >
              Select All
            </Button>
            <Button
              variant="outline"
              size="sm"
              onClick={() => onUpdate({ selectedSenders: [] })}
              disabled={data.selectedSenders.length === 0}
            >
              Clear All
            </Button>
          </div>
        )}
      </div>

      {/* Information */}
      <Card className="border-yellow-200 bg-yellow-50">
        <CardContent className="p-4">
          <div className="flex items-start space-x-3">
            <div className="w-8 h-8 bg-yellow-500 rounded-full flex items-center justify-center text-white text-sm">
              ℹ️
            </div>
            <div>
              <h4 className="font-medium text-yellow-900">Sender Selection Tips</h4>
              <ul className="text-sm text-yellow-700 mt-1 space-y-1">
                <li>• Multiple senders will distribute the campaign load</li>
                <li>• Phone numbers show the actual number to recipients</li>
                <li>• Sender IDs show custom alphanumeric names</li>
                <li>• Groups contain multiple individual senders</li>
              </ul>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
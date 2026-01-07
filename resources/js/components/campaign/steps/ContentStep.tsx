import React, { useState } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { Upload, Plus, X } from 'lucide-react';
import { formatFileSize } from '@/lib/utils';
import type { CampaignFormData } from '../CampaignWizard';

interface ContentStepProps {
  data: CampaignFormData;
  onUpdate: (updates: Partial<CampaignFormData>) => void;
  onNext: () => void;
  onBack: () => void;
  showPreview?: boolean;
}

export function ContentStep({ data, onUpdate }: ContentStepProps) {
  const [smsCount, setSmsCount] = useState(1);
  const [charactersLeft, setCharactersLeft] = useState(160);

  const handleMessageChange = (messageBody: string) => {
    onUpdate({ messageBody });

    // Calculate SMS segments
    const length = messageBody.length;
    const segments = length <= 160 ? 1 : Math.ceil(length / 153);
    const remaining = length <= 160 ? 160 - length : 153 - (length % 153);

    setSmsCount(segments);
    setCharactersLeft(remaining);
  };

  const insertVariable = (variable: string) => {
    const newMessage = data.messageBody + variable;
    handleMessageChange(newMessage);
  };

  const handleFileUpload = (files: FileList) => {
    const newFiles = Array.from(files);
    onUpdate({ files: [...data.files, ...newFiles] });
  };

  const removeFile = (index: number) => {
    const newFiles = data.files.filter((_, i) => i !== index);
    onUpdate({ files: newFiles });
  };

  return (
    <div className="space-y-6">
      {/* Message Content */}
      <div className="space-y-4">
        <div>
          <Label htmlFor="message">Message Content *</Label>
          <p className="text-sm text-gray-500 mt-1">
            Write your message. Use variables to personalize content.
          </p>
        </div>

        <Textarea
          id="message"
          value={data.messageBody}
          onChange={(e) => handleMessageChange(e.target.value)}
          placeholder="Type your message here..."
          className="min-h-32 resize-none"
        />

        <div className="flex items-center justify-between text-sm">
          <div className="flex items-center space-x-4">
            <Badge variant="outline">
              {smsCount} SMS
            </Badge>
            <span className="text-gray-500">
              {charactersLeft} characters left
            </span>
          </div>
          <span className="text-gray-500">
            {data.messageBody.length} characters
          </span>
        </div>
      </div>

      {/* Template Variables */}
      <div className="space-y-3">
        <Label>Template Variables</Label>
        <div className="flex flex-wrap gap-2">
          {(data.templateVariables || []).map((variable: any) => (
            <Button
              key={variable.key}
              variant="outline"
              size="sm"
              onClick={() => insertVariable(variable.key)}
              className="text-xs"
            >
              <Plus className="w-3 h-3 mr-1" />
              {variable.label}
            </Button>
          ))}
        </div>
      </div>

      {/* File Upload for MMS */}
      {data.messageType === 'mms' && (
        <div className="space-y-4">
          <div>
            <Label>Media Files</Label>
            <p className="text-sm text-gray-500 mt-1">
              Upload images, videos, or documents for MMS messages
            </p>
          </div>

          <div className="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
            <Upload className="w-8 h-8 text-gray-400 mx-auto mb-3" />
            <p className="text-sm text-gray-600 mb-3">
              Drag files here or click to browse
            </p>
            <Button
              variant="outline"
              onClick={() => {
                const input = document.createElement('input');
                input.type = 'file';
                input.multiple = true;
                input.accept = 'image/*,video/*,application/pdf';
                input.onchange = (e) => {
                  const files = (e.target as HTMLInputElement).files;
                  if (files) handleFileUpload(files);
                };
                input.click();
              }}
            >
              Choose Files
            </Button>
          </div>

          {/* File List */}
          {data.files.length > 0 && (
            <div className="space-y-2">
              {data.files.map((file, index) => (
                <Card key={index} className="border-gray-200">
                  <CardContent className="p-3">
                    <div className="flex items-center justify-between">
                      <div className="flex items-center space-x-3">
                        <div className="w-10 h-10 bg-blue-100 rounded flex items-center justify-center">
                          {file.type.startsWith('image/') ? '🖼️' :
                           file.type.startsWith('video/') ? '🎥' : '📄'}
                        </div>
                        <div>
                          <p className="text-sm font-medium text-gray-900">
                            {file.name}
                          </p>
                          <p className="text-xs text-gray-500">
                            {formatFileSize(file.size)}
                          </p>
                        </div>
                      </div>
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => removeFile(index)}
                      >
                        <X className="w-4 h-4" />
                      </Button>
                    </div>
                  </CardContent>
                </Card>
              ))}
            </div>
          )}
        </div>
      )}

      {/* Message Guidelines */}
      <Card className="border-blue-200 bg-blue-50">
        <CardContent className="p-4">
          <div className="flex items-start space-x-3">
            <div className="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white text-sm">
              💡
            </div>
            <div>
              <h4 className="font-medium text-blue-900">Message Best Practices</h4>
              <ul className="text-sm text-blue-700 mt-1 space-y-1">
                <li>• Keep messages clear and concise</li>
                <li>• Include a clear call-to-action</li>
                <li>• Use personalization variables when possible</li>
                <li>• For MMS: Images should be under 5MB each</li>
                <li>• Always include opt-out instructions for marketing messages</li>
              </ul>
            </div>
          </div>
        </CardContent>
      </Card>
    </div>
  );
}
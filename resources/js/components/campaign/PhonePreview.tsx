import React, { useState } from 'react';
import { cn } from '@/lib/utils';
import { Clock, Signal, Wifi, Battery } from 'lucide-react';

interface PhonePreviewProps {
  messageType: 'sms' | 'mms' | 'whatsapp' | 'voicecall';
  content: string;
  files?: File[];
  senderNumber?: string;
  className?: string;
}

interface MessageBubbleProps {
  type: 'sms' | 'mms' | 'whatsapp' | 'voicecall';
  content: string;
  files?: File[];
  timestamp: string;
}

function MessageBubble({ type, content, files, timestamp }: MessageBubbleProps) {
  const [imageUrls, setImageUrls] = useState<string[]>([]);

  React.useEffect(() => {
    if (files && files.length > 0) {
      const urls: string[] = [];
      files.forEach((file) => {
        if (file.type.startsWith('image/')) {
          const url = URL.createObjectURL(file);
          urls.push(url);
        }
      });
      setImageUrls(urls);

      return () => {
        urls.forEach(url => URL.revokeObjectURL(url));
      };
    }
  }, [files]);

  const getMessageIcon = () => {
    switch (type) {
      case 'whatsapp':
        return '📱';
      case 'mms':
        return '📎';
      case 'voicecall':
        return '📞';
      default:
        return '💬';
    }
  };

  return (
    <div className="flex justify-end mb-4">
      <div className="max-w-xs">
        {/* Image previews for MMS */}
        {type === 'mms' && imageUrls.length > 0 && (
          <div className="mb-2">
            <div className="grid grid-cols-1 gap-2">
              {imageUrls.slice(0, 3).map((url, index) => (
                <div key={index} className="relative">
                  <img
                    src={url}
                    alt={`Preview ${index + 1}`}
                    className="w-full h-32 object-cover rounded-lg shadow-sm"
                  />
                  {index === 2 && imageUrls.length > 3 && (
                    <div className="absolute inset-0 bg-black bg-opacity-50 rounded-lg flex items-center justify-center">
                      <span className="text-white text-sm font-medium">
                        +{imageUrls.length - 3} more
                      </span>
                    </div>
                  )}
                </div>
              ))}
            </div>
          </div>
        )}

        {/* File indicators for non-image files */}
        {type === 'mms' && files && files.length > imageUrls.length && (
          <div className="mb-2">
            {files.slice(imageUrls.length).map((file, index) => (
              <div key={index} className="bg-blue-100 rounded-lg p-3 mb-2">
                <div className="flex items-center space-x-2">
                  <div className="w-8 h-8 bg-blue-500 rounded flex items-center justify-center">
                    <span className="text-white text-xs">📄</span>
                  </div>
                  <div className="flex-1 min-w-0">
                    <p className="text-xs font-medium text-blue-900 truncate">
                      {file.name}
                    </p>
                    <p className="text-xs text-blue-600">
                      {(file.size / 1024 / 1024).toFixed(1)} MB
                    </p>
                  </div>
                </div>
              </div>
            ))}
          </div>
        )}

        {/* Message content */}
        {content && (
          <div className="message-bubble">
            <p className="text-sm whitespace-pre-wrap break-words">
              {content}
            </p>
            <div className="flex items-center justify-end mt-2 space-x-1">
              <span className="text-xs opacity-75">{timestamp}</span>
              <div className="flex space-x-0.5">
                <div className="w-3 h-3 text-xs opacity-75">✓</div>
                <div className="w-3 h-3 text-xs opacity-75">✓</div>
              </div>
            </div>
          </div>
        )}

        {/* Voice call indicator */}
        {type === 'voicecall' && (
          <div className="bg-green-500 text-white px-4 py-2 rounded-lg">
            <div className="flex items-center space-x-2">
              <div className="w-4 h-4">📞</div>
              <span className="text-sm">Voice Call</span>
            </div>
            <p className="text-xs opacity-75 mt-1">Tap to call</p>
          </div>
        )}
      </div>
    </div>
  );
}

function PhoneHeader() {
  const now = new Date();
  const time = now.toLocaleTimeString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    hour12: false
  });

  return (
    <div className="flex items-center justify-between px-4 py-2 bg-gray-900 text-white text-xs">
      <div className="flex items-center space-x-1">
        <Signal className="w-3 h-3" />
        <span className="font-medium">Carrier</span>
      </div>

      <div className="font-medium">{time}</div>

      <div className="flex items-center space-x-1">
        <Wifi className="w-3 h-3" />
        <Battery className="w-4 h-3" />
        <span>100%</span>
      </div>
    </div>
  );
}

function MessagingInterface({ messageType, content, files }: {
  messageType: string;
  content: string;
  files?: File[];
}) {
  const now = new Date();
  const timestamp = now.toLocaleTimeString('en-US', {
    hour: 'numeric',
    minute: '2-digit',
    hour12: true
  });

  return (
    <div className="flex-1 bg-gray-50 overflow-hidden">
      {/* Chat Header */}
      <div className="bg-white border-b border-gray-200 px-4 py-3">
        <div className="flex items-center space-x-3">
          <div className="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center text-white text-sm font-medium">
            👤
          </div>
          <div>
            <p className="text-sm font-medium text-gray-900">Contact</p>
            <p className="text-xs text-gray-500">
              {messageType.toUpperCase()} Message
            </p>
          </div>
        </div>
      </div>

      {/* Messages Area */}
      <div className="p-4 h-64 overflow-y-auto custom-scrollbar">
        {content || files?.length ? (
          <MessageBubble
            type={messageType as any}
            content={content}
            files={files}
            timestamp={timestamp}
          />
        ) : (
          <div className="flex items-center justify-center h-full">
            <div className="text-center">
              <div className="w-16 h-16 bg-gray-200 rounded-full flex items-center justify-center mx-auto mb-2">
                <span className="text-2xl">💬</span>
              </div>
              <p className="text-sm text-gray-500">
                Type your message to see preview
              </p>
            </div>
          </div>
        )}
      </div>

      {/* Input Area */}
      <div className="bg-white border-t border-gray-200 px-4 py-3">
        <div className="flex items-center space-x-2">
          <div className="flex-1 bg-gray-100 rounded-full px-4 py-2">
            <span className="text-sm text-gray-500">Type a message...</span>
          </div>
          <div className="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
            <span className="text-white text-sm">➤</span>
          </div>
        </div>
      </div>
    </div>
  );
}

export function PhonePreview({
  messageType,
  content,
  files,
  senderNumber,
  className
}: PhonePreviewProps) {
  return (
    <div className={cn('flex justify-center', className)}>
      <div className="relative">
        {/* Phone Frame */}
        <div className="phone-shadow bg-gradient-to-b from-gray-800 to-gray-900 rounded-[2.5rem] p-2 w-80">
          {/* Screen */}
          <div className="bg-white rounded-[2rem] overflow-hidden h-[600px] flex flex-col">
            {/* Phone Header */}
            <PhoneHeader />

            {/* Messaging Interface */}
            <MessagingInterface
              messageType={messageType}
              content={content}
              files={files}
            />
          </div>

          {/* Home Indicator */}
          <div className="absolute bottom-2 left-1/2 transform -translate-x-1/2 w-32 h-1 bg-gray-600 rounded-full"></div>
        </div>

        {/* Floating Info Badge */}
        <div className="absolute -top-4 -right-4 bg-blue-600 text-white px-3 py-1 rounded-full text-xs font-medium shadow-lg">
          Live Preview
        </div>

        {/* Sender Info */}
        {senderNumber && (
          <div className="absolute -bottom-8 left-0 right-0 text-center">
            <p className="text-xs text-gray-500">
              From: <span className="font-medium">{senderNumber}</span>
            </p>
          </div>
        )}
      </div>
    </div>
  );
}

// Compact version for smaller screens
export function PhonePreviewCompact({
  messageType,
  content,
  files,
  className
}: PhonePreviewProps) {
  return (
    <div className={cn('w-full', className)}>
      <div className="bg-gray-100 rounded-lg p-4">
        <div className="flex items-center justify-between mb-3">
          <h4 className="text-sm font-medium text-gray-900">Message Preview</h4>
          <span className="text-xs text-gray-500 bg-gray-200 px-2 py-1 rounded">
            {messageType.toUpperCase()}
          </span>
        </div>

        <div className="bg-white rounded-lg p-3 border-l-4 border-blue-500">
          {files && files.length > 0 && (
            <div className="mb-2">
              <span className="text-xs text-gray-500">
                📎 {files.length} file(s) attached
              </span>
            </div>
          )}

          {content ? (
            <p className="text-sm text-gray-800 whitespace-pre-wrap">
              {content}
            </p>
          ) : (
            <p className="text-sm text-gray-400 italic">
              No message content yet...
            </p>
          )}
        </div>
      </div>
    </div>
  );
}
import React, { useState, useRef, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
  Send,
  Paperclip,
  Smile,
  Phone,
  MessageSquare,
  Image as ImageIcon,
  FileText,
  Download,
  Check,
  CheckCheck,
  Clock,
  AlertCircle
} from 'lucide-react';
import { cn } from '@/lib/utils';

interface Contact {
  id: string;
  phone: string;
  name?: string;
  is_online?: boolean;
}

interface Message {
  id: string;
  conversation_id: string;
  direction: 'inbound' | 'outbound';
  message_type: 'sms' | 'mms';
  content: string;
  media_files?: any[];
  status: 'sending' | 'sent' | 'delivered' | 'failed';
  timestamp: Date;
  read: boolean;
}

interface Conversation {
  id: string;
  contact: Contact;
  unread_count: number;
  is_flagged: boolean;
}

interface ChatMainProps {
  conversation?: Conversation | null;
  messages: Message[];
  onSendMessage: (content: string, files?: File[]) => void;
  loading: boolean;
  className?: string;
}

export const ChatMain: React.FC<ChatMainProps> = ({
  conversation,
  messages,
  onSendMessage,
  loading,
  className
}) => {
  const [messageText, setMessageText] = useState('');
  const [selectedFiles, setSelectedFiles] = useState<File[]>([]);
  const messagesEndRef = useRef<HTMLDivElement>(null);
  const fileInputRef = useRef<HTMLInputElement>(null);
  const inputRef = useRef<HTMLInputElement>(null);

  // Auto-scroll to bottom when new messages arrive
  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
  }, [messages]);

  // Clear input when switching conversations, but preserve typing state
  useEffect(() => {
    setMessageText('');
    setSelectedFiles([]);
  }, [conversation?.id]);

  const handleSendMessage = () => {
    if (!messageText.trim() && selectedFiles.length === 0) return;

    onSendMessage(messageText, selectedFiles);
    setMessageText('');
    setSelectedFiles([]);
  };

  const handleKeyPress = (e: React.KeyboardEvent) => {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      handleSendMessage();
    }
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    setSelectedFiles(files);
  };

  const removeFile = (index: number) => {
    setSelectedFiles(prev => prev.filter((_, i) => i !== index));
  };

  const formatTime = (date: Date) => {
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
  };

  const formatDate = (date: Date) => {
    const today = new Date();
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);

    if (date.toDateString() === today.toDateString()) {
      return 'Today';
    } else if (date.toDateString() === yesterday.toDateString()) {
      return 'Yesterday';
    } else {
      return date.toLocaleDateString();
    }
  };

  const getStatusIcon = (status: Message['status']) => {
    switch (status) {
      case 'sending':
        return <Clock className="h-3 w-3 text-gray-400" />;
      case 'sent':
        return <Check className="h-3 w-3 text-gray-400" />;
      case 'delivered':
        return <CheckCheck className="h-3 w-3 text-blue-500" />;
      case 'failed':
        return <AlertCircle className="h-3 w-3 text-red-500" />;
      default:
        return null;
    }
  };

  const renderMediaFile = (file: any) => {
    const isImage = file.type?.startsWith('image/') || file.url?.match(/\.(jpg|jpeg|png|gif|webp)$/i);

    if (isImage) {
      return (
        <div className="relative group">
          <img
            src={file.url}
            alt="Attachment"
            className="max-w-xs rounded-lg cursor-pointer hover:opacity-90"
            onClick={() => window.open(file.url, '_blank')}
          />
          <Button
            size="sm"
            variant="secondary"
            className="absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity"
            onClick={() => window.open(file.url, '_blank')}
          >
            <Download className="h-3 w-3" />
          </Button>
        </div>
      );
    }

    return (
      <div className="flex items-center space-x-2 p-3 bg-gray-100 rounded-lg max-w-xs">
        <FileText className="h-5 w-5 text-gray-600" />
        <div className="flex-1 min-w-0">
          <p className="text-sm font-medium truncate">{file.name || 'File'}</p>
          {file.size && (
            <p className="text-xs text-gray-500">
              {(file.size / 1024 / 1024).toFixed(1)} MB
            </p>
          )}
        </div>
        <Button
          size="sm"
          variant="ghost"
          onClick={() => window.open(file.url, '_blank')}
        >
          <Download className="h-3 w-3" />
        </Button>
      </div>
    );
  };

  if (!conversation) {
    return (
      <div className={cn("flex items-center justify-center bg-gray-50", className)}>
        <div className="text-center">
          <MessageSquare className="h-16 w-16 text-gray-300 mx-auto mb-4" />
          <h2 className="text-xl font-semibold text-gray-600 mb-2">Welcome to Chat Beta</h2>
          <p className="text-gray-500 mb-4">Select a conversation to start messaging</p>
          <Button
            variant="outline"
            onClick={() => window.location.href = '/customer/chat/index'}
          >
            Back to Original Chat
          </Button>
        </div>
      </div>
    );
  }

  // Group messages by date
  const groupedMessages = messages.reduce((groups: { [key: string]: Message[] }, message) => {
    const date = message.timestamp.toDateString();
    if (!groups[date]) {
      groups[date] = [];
    }
    groups[date].push(message);
    return groups;
  }, {});

  return (
    <div className={cn("flex flex-col bg-white", className)}>
      {/* Chat Header */}
      <div className="p-4 border-b border-gray-200 bg-gray-50">
        <div className="flex items-center space-x-3">
          <div className="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
            <Phone className="h-5 w-5 text-blue-600" />
          </div>
          <div>
            <h2 className="font-semibold text-gray-900">
              {conversation.contact.name || conversation.contact.phone}
            </h2>
            <div className="flex items-center space-x-2">
              <p className="text-sm text-gray-500">{conversation.contact.phone}</p>
              {conversation.contact.is_online && (
                <Badge variant="secondary" className="bg-green-100 text-green-800 text-xs">
                  Online
                </Badge>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Messages Area */}
      <div className="flex-1 overflow-y-auto p-4 space-y-4" style={{
        backgroundImage: 'url("data:image/svg+xml,%3Csvg width="60" height="60" viewBox="0 0 60 60" xmlns="http://www.w3.org/2000/svg"%3E%3Cg fill="none" fill-rule="evenodd"%3E%3Cg fill="%23f3f4f6" fill-opacity="0.1"%3E%3Ccircle cx="30" cy="30" r="1"/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")'
      }}>
        {loading && messages.length === 0 ? (
          <div className="text-center py-8">
            <div className="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600 mx-auto mb-2"></div>
            <p className="text-gray-500">Loading messages...</p>
          </div>
        ) : Object.keys(groupedMessages).length === 0 ? (
          <div className="text-center py-8">
            <MessageSquare className="h-12 w-12 text-gray-300 mx-auto mb-2" />
            <p className="text-gray-500">No messages yet</p>
            <p className="text-sm text-gray-400">Start the conversation!</p>
          </div>
        ) : (
          Object.entries(groupedMessages).map(([date, dateMessages]) => (
            <div key={date}>
              {/* Date Separator */}
              <div className="text-center my-4">
                <span className="px-3 py-1 bg-gray-100 text-gray-500 text-sm rounded-full">
                  {formatDate(new Date(date))}
                </span>
              </div>

              {/* Messages for this date */}
              {dateMessages.map((message, index) => {
                const isOutbound = message.direction === 'outbound';
                const showAvatar = index === 0 || dateMessages[index - 1]?.direction !== message.direction;

                return (
                  <div
                    key={message.id}
                    className={cn(
                      "flex items-end space-x-2 mb-3",
                      isOutbound ? "justify-end" : "justify-start"
                    )}
                  >
                    {/* Avatar for inbound messages */}
                    {!isOutbound && showAvatar && (
                      <div className="w-8 h-8 bg-gray-300 rounded-full flex items-center justify-center mb-1">
                        <Phone className="h-4 w-4 text-gray-600" />
                      </div>
                    )}
                    {!isOutbound && !showAvatar && <div className="w-8" />}

                    {/* Message Bubble */}
                    <div className={cn(
                      "max-w-xs lg:max-w-md xl:max-w-lg",
                      isOutbound ? "order-1" : "order-2"
                    )}>
                      <div className={cn(
                        "rounded-lg px-4 py-2 shadow-sm",
                        isOutbound
                          ? "bg-blue-600 text-white rounded-br-sm"
                          : "bg-gray-100 text-gray-900 rounded-bl-sm"
                      )}>
                        {/* Text Content */}
                        {message.content && (
                          <p className="text-sm whitespace-pre-wrap break-words">
                            {message.content}
                          </p>
                        )}

                        {/* Media Files */}
                        {message.media_files && message.media_files.length > 0 && (
                          <div className="mt-2 space-y-2">
                            {message.media_files.map((file, fileIndex) => (
                              <div key={fileIndex}>
                                {renderMediaFile(file)}
                              </div>
                            ))}
                          </div>
                        )}

                        {/* Message Type Badge */}
                        {message.message_type === 'mms' && (
                          <div className="mt-1">
                            <Badge variant="secondary" className="text-xs">
                              <ImageIcon className="h-3 w-3 mr-1" />
                              MMS
                            </Badge>
                          </div>
                        )}
                      </div>

                      {/* Message Info */}
                      <div className={cn(
                        "flex items-center space-x-1 mt-1 text-xs text-gray-500",
                        isOutbound ? "justify-end" : "justify-start"
                      )}>
                        <span>{formatTime(message.timestamp)}</span>
                        {isOutbound && getStatusIcon(message.status)}
                      </div>
                    </div>

                    {/* Spacer for outbound messages */}
                    {isOutbound && <div className="w-8" />}
                  </div>
                );
              })}
            </div>
          ))
        )}
        <div ref={messagesEndRef} />
      </div>

      {/* File Preview */}
      {selectedFiles.length > 0 && (
        <div className="p-4 border-t border-gray-200 bg-gray-50">
          <div className="flex flex-wrap gap-2">
            {selectedFiles.map((file, index) => (
              <div key={index} className="flex items-center space-x-2 bg-white rounded-lg p-2 border">
                <FileText className="h-4 w-4 text-gray-600" />
                <span className="text-sm truncate max-w-32">{file.name}</span>
                <Button
                  size="sm"
                  variant="ghost"
                  onClick={() => removeFile(index)}
                  className="h-6 w-6 p-0 text-gray-400 hover:text-red-500"
                >
                  ×
                </Button>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Message Input */}
      <div className="p-4 border-t border-gray-200 bg-white">
        <div className="flex items-end space-x-2">
          {/* File Input */}
          <input
            ref={fileInputRef}
            type="file"
            multiple
            accept="image/*,video/*,.pdf,.doc,.docx"
            onChange={handleFileSelect}
            className="hidden"
          />

          {/* Attachment Button */}
          <Button
            variant="ghost"
            size="sm"
            onClick={() => fileInputRef.current?.click()}
            className="flex-shrink-0 mb-1"
          >
            <Paperclip className="h-4 w-4" />
          </Button>

          {/* Text Input */}
          <div className="flex-1">
            <Input
              ref={inputRef}
              value={messageText}
              onChange={(e) => setMessageText(e.target.value)}
              onKeyPress={handleKeyPress}
              placeholder="Type a message..."
              className="min-h-[40px] resize-none"
              autoComplete="off"
              spellCheck="false"
            />
          </div>

          {/* Emoji Button */}
          <Button variant="ghost" size="sm" className="flex-shrink-0 mb-1">
            <Smile className="h-4 w-4" />
          </Button>

          {/* Send Button */}
          <Button
            onClick={handleSendMessage}
            disabled={!messageText.trim() && selectedFiles.length === 0}
            className="flex-shrink-0 mb-1"
          >
            <Send className="h-4 w-4" />
          </Button>
        </div>

        {/* Character Counter for SMS */}
        {messageText && selectedFiles.length === 0 && (
          <div className="mt-1 text-right">
            <span className={cn(
              "text-xs",
              messageText.length > 160 ? "text-amber-600" : "text-gray-500"
            )}>
              {messageText.length}/160 {messageText.length > 160 ? 'MMS' : 'SMS'}
            </span>
          </div>
        )}
      </div>
    </div>
  );
};
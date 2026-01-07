import React from 'react';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { ArrowLeft, MessageSquare, Info, Settings, Users } from 'lucide-react';

interface Contact {
  id: string;
  phone: string;
  name?: string;
  is_online?: boolean;
}

interface Conversation {
  id: string;
  contact: Contact;
  unread_count: number;
  is_flagged: boolean;
}

interface ChatHeaderProps {
  selectedConversation?: Conversation | null;
  onToggleContactInfo?: () => void;
  showBackButton?: boolean;
  onBackClick?: () => void;
}

export const ChatHeader: React.FC<ChatHeaderProps> = ({
  selectedConversation,
  onToggleContactInfo,
  showBackButton = false,
  onBackClick
}) => {
  return (
    <div className="bg-white border-b border-gray-200 px-4 py-3 flex items-center justify-between">
      <div className="flex items-center space-x-3">
        {/* Back Button (Mobile) */}
        {showBackButton && (
          <Button
            variant="ghost"
            size="sm"
            onClick={onBackClick}
            className="md:hidden"
          >
            <ArrowLeft className="h-4 w-4" />
          </Button>
        )}

        {/* Chat Title */}
        <div className="flex items-center space-x-2">
          <MessageSquare className="h-5 w-5 text-blue-600" />
          <h1 className="text-lg font-semibold text-gray-900">
            {selectedConversation ? (
              <span className="flex items-center space-x-2">
                <span>{selectedConversation.contact.name || selectedConversation.contact.phone}</span>
                {selectedConversation.contact.is_online && (
                  <Badge variant="secondary" className="bg-green-100 text-green-800">
                    Online
                  </Badge>
                )}
                {selectedConversation.is_flagged && (
                  <Badge variant="destructive">
                    Flagged
                  </Badge>
                )}
              </span>
            ) : (
              'Chat'
            )}
          </h1>
        </div>

        {/* Contact Phone (if conversation selected) */}
        {selectedConversation && (
          <span className="text-sm text-gray-500 hidden sm:inline">
            {selectedConversation.contact.phone}
          </span>
        )}
      </div>

      {/* Header Actions */}
      <div className="flex items-center space-x-2">
        {/* Back to Original Chat */}
        <Button
          variant="outline"
          size="sm"
          onClick={() => window.location.href = '/customer/chat/index'}
          className="hidden sm:flex"
        >
          <span className="text-xs">Original Chat</span>
        </Button>

        {/* Contact Info Toggle */}
        {selectedConversation && (
          <Button
            variant="ghost"
            size="sm"
            onClick={onToggleContactInfo}
            className="hidden md:flex"
          >
            <Info className="h-4 w-4" />
          </Button>
        )}

        {/* Settings */}
        <Button variant="ghost" size="sm">
          <Settings className="h-4 w-4" />
        </Button>
      </div>
    </div>
  );
};
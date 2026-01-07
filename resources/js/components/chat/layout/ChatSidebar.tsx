import React, { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { Card } from '@/components/ui/card';
import {
  Search,
  Filter,
  Mail,
  MailOpen,
  Star,
  Archive,
  Users,
  MessageSquare,
  Image,
  FileText,
  Phone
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
  content: string;
  message_type: 'sms' | 'mms';
  timestamp: Date;
}

interface Conversation {
  id: string;
  contact: Contact;
  last_message?: Message;
  unread_count: number;
  is_flagged: boolean;
  is_archived: boolean;
  campaign_source?: string;
  updated_at: Date;
}

interface ChatSidebarProps {
  conversations: Conversation[];
  selectedConversation?: Conversation | null;
  onSelectConversation: (conversation: Conversation) => void;
  onSearch: (query: string) => void;
  onFilter: (filters: any) => void;
  loading: boolean;
  className?: string;
}

export const ChatSidebar: React.FC<ChatSidebarProps> = ({
  conversations,
  selectedConversation,
  onSelectConversation,
  onSearch,
  onFilter,
  loading,
  className
}) => {
  const [searchQuery, setSearchQuery] = useState('');
  const [activeFilter, setActiveFilter] = useState<'all' | 'unread' | 'flagged' | 'archived'>('all');

  const handleSearch = (query: string) => {
    setSearchQuery(query);
    onSearch(query);
  };

  const handleFilter = (filter: typeof activeFilter) => {
    setActiveFilter(filter);
    onFilter({
      unread: filter === 'unread',
      flagged: filter === 'flagged',
      archived: filter === 'archived'
    });
  };

  const formatLastSeen = (date: Date) => {
    const now = new Date();
    const diff = now.getTime() - date.getTime();
    const minutes = Math.floor(diff / (1000 * 60));
    const hours = Math.floor(diff / (1000 * 60 * 60));
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));

    if (minutes < 1) return 'now';
    if (minutes < 60) return `${minutes}m`;
    if (hours < 24) return `${hours}h`;
    return `${days}d`;
  };

  const getMessagePreview = (message?: Message) => {
    if (!message) return 'No messages yet';

    if (message.message_type === 'mms') {
      return '📷 Photo';
    }

    return message.content.length > 50
      ? message.content.substring(0, 50) + '...'
      : message.content;
  };

  const getMessageIcon = (message?: Message) => {
    if (!message) return <MessageSquare className="h-4 w-4 text-gray-400" />;

    switch (message.message_type) {
      case 'mms':
        return <Image className="h-4 w-4 text-blue-500" />;
      default:
        return <MessageSquare className="h-4 w-4 text-gray-400" />;
    }
  };

  const totalUnread = conversations.reduce((sum, conv) => sum + conv.unread_count, 0);
  const flaggedCount = conversations.filter(conv => conv.is_flagged).length;
  const archivedCount = conversations.filter(conv => conv.is_archived).length;

  return (
    <div className={cn("flex flex-col bg-white h-full", className)}>
      {/* Search */}
      <div className="p-4 border-b border-gray-200">
        <div className="relative">
          <Search className="absolute left-3 top-1/2 transform -translate-y-1/2 h-4 w-4 text-gray-400" />
          <Input
            placeholder="Search conversations..."
            value={searchQuery}
            onChange={(e) => handleSearch(e.target.value)}
            className="pl-10"
          />
        </div>
      </div>

      {/* Filters */}
      <div className="p-4 border-b border-gray-200">
        <div className="flex flex-wrap gap-2">
          <Button
            variant={activeFilter === 'all' ? 'default' : 'outline'}
            size="sm"
            onClick={() => handleFilter('all')}
            className="flex items-center space-x-1"
          >
            <Mail className="h-3 w-3" />
            <span>All</span>
            <Badge variant="secondary" className="ml-1">
              {conversations.length}
            </Badge>
          </Button>

          <Button
            variant={activeFilter === 'unread' ? 'default' : 'outline'}
            size="sm"
            onClick={() => handleFilter('unread')}
            className="flex items-center space-x-1"
          >
            <MailOpen className="h-3 w-3" />
            <span>Unread</span>
            {totalUnread > 0 && (
              <Badge variant="destructive" className="ml-1">
                {totalUnread}
              </Badge>
            )}
          </Button>

          <Button
            variant={activeFilter === 'flagged' ? 'default' : 'outline'}
            size="sm"
            onClick={() => handleFilter('flagged')}
            className="flex items-center space-x-1"
          >
            <Star className="h-3 w-3" />
            <span>Flagged</span>
            {flaggedCount > 0 && (
              <Badge variant="secondary" className="ml-1">
                {flaggedCount}
              </Badge>
            )}
          </Button>
        </div>
      </div>

      {/* Conversation List */}
      <div className="flex-1 overflow-y-auto">
        {loading ? (
          <div className="p-4 text-center text-gray-500">
            <div className="animate-spin rounded-full h-6 w-6 border-b-2 border-blue-600 mx-auto mb-2"></div>
            Loading conversations...
          </div>
        ) : conversations.length === 0 ? (
          <div className="p-4 text-center text-gray-500">
            <MessageSquare className="h-12 w-12 mx-auto mb-2 text-gray-300" />
            <p>No conversations found</p>
            {searchQuery && (
              <p className="text-sm">Try adjusting your search</p>
            )}
          </div>
        ) : (
          <div className="space-y-1 p-2">
            {conversations.map((conversation) => (
              <Card
                key={conversation.id}
                className={cn(
                  "p-3 cursor-pointer transition-colors hover:bg-gray-50 border-0 shadow-none",
                  selectedConversation?.id === conversation.id && "bg-blue-50 border-l-4 border-l-blue-600"
                )}
                onClick={() => onSelectConversation(conversation)}
              >
                <div className="flex items-start space-x-3">
                  {/* Avatar */}
                  <div className="relative">
                    <div className="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center">
                      <Phone className="h-5 w-5 text-blue-600" />
                    </div>
                    {conversation.contact.is_online && (
                      <div className="absolute -bottom-0.5 -right-0.5 w-3 h-3 bg-green-500 border-2 border-white rounded-full"></div>
                    )}
                  </div>

                  {/* Content */}
                  <div className="flex-1 min-w-0">
                    <div className="flex items-center justify-between mb-1">
                      <h3 className={cn(
                        "text-sm font-medium truncate",
                        conversation.unread_count > 0 && "font-semibold"
                      )}>
                        {conversation.contact.name || conversation.contact.phone}
                      </h3>
                      <div className="flex items-center space-x-1">
                        {conversation.last_message && (
                          <span className="text-xs text-gray-500">
                            {formatLastSeen(conversation.last_message.timestamp)}
                          </span>
                        )}
                        {conversation.unread_count > 0 && (
                          <Badge variant="destructive" className="text-xs h-5 w-5 rounded-full p-0 flex items-center justify-center">
                            {conversation.unread_count > 9 ? '9+' : conversation.unread_count}
                          </Badge>
                        )}
                      </div>
                    </div>

                    <div className="flex items-center justify-between">
                      <div className="flex items-center space-x-1 flex-1 min-w-0">
                        {getMessageIcon(conversation.last_message)}
                        <p className={cn(
                          "text-sm text-gray-600 truncate",
                          conversation.unread_count > 0 && "font-medium"
                        )}>
                          {getMessagePreview(conversation.last_message)}
                        </p>
                      </div>

                      <div className="flex items-center space-x-1 ml-2">
                        {conversation.is_flagged && (
                          <Star className="h-3 w-3 text-yellow-500 fill-current" />
                        )}
                        {conversation.campaign_source && (
                          <Badge variant="outline" className="text-xs">
                            {conversation.campaign_source}
                          </Badge>
                        )}
                      </div>
                    </div>

                    {/* Contact Phone (if name exists) */}
                    {conversation.contact.name && conversation.contact.name !== conversation.contact.phone && (
                      <p className="text-xs text-gray-400 mt-1">
                        {conversation.contact.phone}
                      </p>
                    )}
                  </div>
                </div>
              </Card>
            ))}
          </div>
        )}
      </div>

      {/* New Chat Button */}
      <div className="p-4 border-t border-gray-200">
        <Button className="w-full" variant="outline">
          <Users className="h-4 w-4 mr-2" />
          New Chat
        </Button>
      </div>
    </div>
  );
};
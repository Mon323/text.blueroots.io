import React from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';
import {
  X,
  Phone,
  Star,
  Archive,
  UserPlus,
  Tag,
  Flag,
  Trash2,
  MessageSquare,
  Image,
  FileText,
  Link as LinkIcon,
  Users,
  Calendar,
  Clock
} from 'lucide-react';
import { cn } from '@/lib/utils';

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
  is_archived: boolean;
  campaign_source?: string;
  updated_at: Date;
}

interface ChatInfoProps {
  conversation: Conversation;
  onClose: () => void;
  className?: string;
}

export const ChatInfo: React.FC<ChatInfoProps> = ({
  conversation,
  onClose,
  className
}) => {
  const handleAction = (action: string) => {
    // TODO: Implement actions
    console.log(`Action: ${action} for conversation ${conversation.id}`);
  };

  const formatDate = (date: Date) => {
    return date.toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  };

  const quickActions = [
    {
      icon: <Star className="h-4 w-4" />,
      label: conversation.is_flagged ? 'Unflag' : 'Flag Contact',
      action: 'flag',
      variant: conversation.is_flagged ? 'default' : 'outline' as const
    },
    {
      icon: <UserPlus className="h-4 w-4" />,
      label: 'Assign Staff',
      action: 'assign',
      variant: 'outline' as const
    },
    {
      icon: <Tag className="h-4 w-4" />,
      label: 'Add Label',
      action: 'label',
      variant: 'outline' as const
    },
    {
      icon: <Archive className="h-4 w-4" />,
      label: conversation.is_archived ? 'Unarchive' : 'Archive',
      action: 'archive',
      variant: 'outline' as const
    },
    {
      icon: <Flag className="h-4 w-4" />,
      label: 'Add to Campaign',
      action: 'campaign',
      variant: 'outline' as const
    },
    {
      icon: <Trash2 className="h-4 w-4" />,
      label: 'Delete Chat',
      action: 'delete',
      variant: 'destructive' as const
    }
  ];

  const mediaFiles = [
    // TODO: Get actual media files from conversation
    { type: 'image', url: '/placeholder-image.jpg', name: 'image1.jpg' },
    { type: 'document', url: '/placeholder-doc.pdf', name: 'document.pdf' }
  ];

  return (
    <div className={cn("bg-white flex flex-col", className)}>
      {/* Header */}
      <div className="p-4 border-b border-gray-200 flex items-center justify-between">
        <h2 className="font-semibold text-gray-900">Contact Info</h2>
        <Button variant="ghost" size="sm" onClick={onClose}>
          <X className="h-4 w-4" />
        </Button>
      </div>

      {/* Scrollable Content */}
      <div className="flex-1 overflow-y-auto p-4 space-y-6">
        {/* Contact Profile */}
        <Card className="p-4">
          <div className="text-center space-y-3">
            {/* Avatar */}
            <div className="w-20 h-20 bg-blue-100 rounded-full flex items-center justify-center mx-auto relative">
              <Phone className="h-10 w-10 text-blue-600" />
              {conversation.contact.is_online && (
                <div className="absolute bottom-1 right-1 w-4 h-4 bg-green-500 border-2 border-white rounded-full"></div>
              )}
            </div>

            {/* Name & Phone */}
            <div>
              <h3 className="font-semibold text-lg text-gray-900">
                {conversation.contact.name || 'Unknown Contact'}
              </h3>
              <p className="text-gray-600">{conversation.contact.phone}</p>
              {conversation.contact.is_online && (
                <Badge variant="secondary" className="bg-green-100 text-green-800 mt-1">
                  Online now
                </Badge>
              )}
            </div>

            {/* Status Badges */}
            <div className="flex justify-center space-x-2">
              {conversation.is_flagged && (
                <Badge variant="destructive">
                  <Star className="h-3 w-3 mr-1" />
                  Flagged
                </Badge>
              )}
              {conversation.is_archived && (
                <Badge variant="secondary">
                  <Archive className="h-3 w-3 mr-1" />
                  Archived
                </Badge>
              )}
              {conversation.campaign_source && (
                <Badge variant="outline">
                  <Flag className="h-3 w-3 mr-1" />
                  {conversation.campaign_source}
                </Badge>
              )}
            </div>
          </div>
        </Card>

        {/* Quick Actions */}
        <Card className="p-4">
          <h4 className="font-medium text-gray-900 mb-3 flex items-center">
            <Users className="h-4 w-4 mr-2" />
            Quick Actions
          </h4>
          <div className="grid grid-cols-2 gap-2">
            {quickActions.map((action, index) => (
              <Button
                key={index}
                variant={action.variant}
                size="sm"
                onClick={() => handleAction(action.action)}
                className="justify-start"
              >
                {action.icon}
                <span className="ml-2 text-xs">{action.label}</span>
              </Button>
            ))}
          </div>
        </Card>

        {/* Contact Details */}
        <Card className="p-4">
          <h4 className="font-medium text-gray-900 mb-3 flex items-center">
            <Phone className="h-4 w-4 mr-2" />
            Contact Details
          </h4>
          <div className="space-y-3 text-sm">
            <div className="flex justify-between">
              <span className="text-gray-600">Phone Number:</span>
              <span className="font-medium">{conversation.contact.phone}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-600">Status:</span>
              <span className="font-medium">
                {conversation.contact.is_online ? 'Online' : 'Offline'}
              </span>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-600">Unread Messages:</span>
              <Badge variant={conversation.unread_count > 0 ? 'destructive' : 'secondary'}>
                {conversation.unread_count}
              </Badge>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-600">Last Activity:</span>
              <span className="font-medium">{formatDate(conversation.updated_at)}</span>
            </div>
          </div>
        </Card>

        {/* Campaign Information */}
        {conversation.campaign_source && (
          <Card className="p-4">
            <h4 className="font-medium text-gray-900 mb-3 flex items-center">
              <Flag className="h-4 w-4 mr-2" />
              Campaign Info
            </h4>
            <div className="space-y-2 text-sm">
              <div className="flex justify-between">
                <span className="text-gray-600">Source Campaign:</span>
                <Badge variant="outline">{conversation.campaign_source}</Badge>
              </div>
              <div className="flex justify-between">
                <span className="text-gray-600">Added:</span>
                <span className="font-medium">{formatDate(conversation.updated_at)}</span>
              </div>
            </div>
          </Card>
        )}

        {/* Shared Media */}
        <Card className="p-4">
          <h4 className="font-medium text-gray-900 mb-3 flex items-center">
            <Image className="h-4 w-4 mr-2" />
            Shared Media
          </h4>
          {mediaFiles.length > 0 ? (
            <div className="space-y-2">
              {/* Media Grid */}
              <div className="grid grid-cols-3 gap-2">
                {mediaFiles.filter(f => f.type === 'image').slice(0, 6).map((file, index) => (
                  <div key={index} className="aspect-square bg-gray-100 rounded-lg overflow-hidden">
                    <img
                      src={file.url}
                      alt={file.name}
                      className="w-full h-full object-cover cursor-pointer hover:opacity-80"
                      onClick={() => window.open(file.url, '_blank')}
                    />
                  </div>
                ))}
              </div>

              {/* Documents */}
              {mediaFiles.filter(f => f.type === 'document').map((file, index) => (
                <div key={index} className="flex items-center space-x-2 p-2 bg-gray-50 rounded-lg">
                  <FileText className="h-4 w-4 text-gray-600" />
                  <span className="text-sm flex-1 truncate">{file.name}</span>
                  <Button size="sm" variant="ghost" onClick={() => window.open(file.url, '_blank')}>
                    <LinkIcon className="h-3 w-3" />
                  </Button>
                </div>
              ))}

              <Button variant="outline" size="sm" className="w-full mt-2">
                View All Media
              </Button>
            </div>
          ) : (
            <p className="text-gray-500 text-sm text-center py-4">
              No shared media yet
            </p>
          )}
        </Card>

        {/* Conversation Settings */}
        <Card className="p-4">
          <h4 className="font-medium text-gray-900 mb-3 flex items-center">
            <MessageSquare className="h-4 w-4 mr-2" />
            Conversation Settings
          </h4>
          <div className="space-y-2">
            <Button variant="outline" size="sm" className="w-full justify-start">
              <Star className="h-4 w-4 mr-2" />
              Mute Notifications
            </Button>
            <Button variant="outline" size="sm" className="w-full justify-start">
              <Clock className="h-4 w-4 mr-2" />
              Set Reminder
            </Button>
            <Button variant="outline" size="sm" className="w-full justify-start">
              <Archive className="h-4 w-4 mr-2" />
              Export Chat
            </Button>
          </div>
        </Card>

        {/* Danger Zone */}
        <Card className="p-4 border-red-200">
          <h4 className="font-medium text-red-900 mb-3 flex items-center">
            <Trash2 className="h-4 w-4 mr-2" />
            Danger Zone
          </h4>
          <div className="space-y-2">
            <Button
              variant="destructive"
              size="sm"
              className="w-full"
              onClick={() => handleAction('block')}
            >
              Block Contact
            </Button>
            <Button
              variant="outline"
              size="sm"
              className="w-full text-red-600 border-red-300 hover:bg-red-50"
              onClick={() => handleAction('delete')}
            >
              Delete Conversation
            </Button>
          </div>
        </Card>
      </div>
    </div>
  );
};
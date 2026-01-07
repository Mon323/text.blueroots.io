import { useState, useEffect, useCallback } from 'react';

interface Contact {
  id: string;
  phone: string;
  name?: string;
  last_seen?: Date;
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
  last_message?: Message;
  unread_count: number;
  is_flagged: boolean;
  is_archived: boolean;
  campaign_source?: string;
  updated_at: Date;
}

interface ChatFilters {
  unread: boolean;
  flagged: boolean;
  archived: boolean;
  campaign: string | null;
  staff: string | null;
}

export const useChatState = () => {
  const [conversations, setConversations] = useState<Conversation[]>([]);
  const [selectedConversation, setSelectedConversation] = useState<Conversation | null>(null);
  const [messages, setMessages] = useState<Message[]>([]);
  const [contacts, setContacts] = useState<Contact[]>([]);
  const [loading, setLoading] = useState(false);
  const [searchQuery, setSearchQuery] = useState('');
  const [filters, setFilters] = useState<ChatFilters>({
    unread: false,
    flagged: false,
    archived: false,
    campaign: null,
    staff: null
  });

  // Get CSRF token from meta tag
  const getCSRFToken = () => {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  };

  // Load conversations
  const loadConversations = useCallback(async () => {
    setLoading(true);
    try {
      const response = await fetch('/customer/chat/get/chats', {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': getCSRFToken(),
        },
      });

      if (response.ok) {
        const data = await response.json();
        // Transform the data to match our interface
        const transformedConversations = data.map((item: any) => ({
          id: item.id || item.contact_id,
          contact: {
            id: item.contact_id,
            phone: item.to || item.phone,
            name: item.contact_name || item.name || 'Unknown',
            last_seen: item.last_seen ? new Date(item.last_seen) : undefined,
            is_online: item.is_online || false
          },
          last_message: item.last_message ? {
            id: item.last_message.id,
            conversation_id: item.id,
            direction: item.last_message.direction || 'inbound',
            message_type: item.last_message.type || 'sms',
            content: item.last_message.content || item.last_message.message || '',
            status: item.last_message.status || 'delivered',
            timestamp: new Date(item.last_message.created_at || item.updated_at),
            read: item.last_message.read || false
          } : undefined,
          unread_count: item.unread_count || 0,
          is_flagged: item.is_flagged || false,
          is_archived: item.is_archived || false,
          campaign_source: item.campaign_name,
          updated_at: new Date(item.updated_at || item.created_at)
        }));

        setConversations(transformedConversations);
      }
    } catch (error) {
      console.error('Error loading conversations:', error);
    } finally {
      setLoading(false);
    }
  }, []);

  // Load messages for selected conversation
  const loadMessages = useCallback(async (conversation: Conversation) => {
    if (!conversation) return;

    setLoading(true);
    try {
      const response = await fetch(`/customer/chat/get/data?to=${conversation.contact.phone}`, {
        method: 'GET',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': getCSRFToken(),
        },
      });

      if (response.ok) {
        const data = await response.json();
        // Transform messages data
        const transformedMessages = data.map((item: any) => ({
          id: item.id,
          conversation_id: conversation.id,
          direction: item.direction || (item.type === 'sent' ? 'outbound' : 'inbound'),
          message_type: item.message_type || 'sms',
          content: item.message || item.content || '',
          media_files: item.media_files || [],
          status: item.status || 'delivered',
          timestamp: new Date(item.created_at),
          read: item.read || true
        }));

        setMessages(transformedMessages);
      }
    } catch (error) {
      console.error('Error loading messages:', error);
    } finally {
      setLoading(false);
    }
  }, []);

  // Send message
  const sendMessage = useCallback(async (content: string, files?: File[]) => {
    if (!selectedConversation || !content.trim()) return;

    const formData = new FormData();
    formData.append('to', selectedConversation.contact.phone);
    formData.append('message', content);
    formData.append('_token', getCSRFToken());

    if (files && files.length > 0) {
      files.forEach((file, index) => {
        formData.append(`media_files[${index}]`, file);
      });
    }

    try {
      const response = await fetch('/customer/chat/pop/up/message', {
        method: 'POST',
        body: formData,
      });

      if (response.ok) {
        // Add optimistic message
        const newMessage: Message = {
          id: `temp-${Date.now()}`,
          conversation_id: selectedConversation.id,
          direction: 'outbound',
          message_type: files && files.length > 0 ? 'mms' : 'sms',
          content,
          status: 'sending',
          timestamp: new Date(),
          read: true
        };

        setMessages(prev => [...prev, newMessage]);

        // Reload messages to get the actual sent message
        setTimeout(() => {
          loadMessages(selectedConversation);
          loadConversations(); // Refresh conversation list
        }, 1000);
      }
    } catch (error) {
      console.error('Error sending message:', error);
    }
  }, [selectedConversation, loadMessages, loadConversations]);

  // Search conversations
  const searchConversations = useCallback((query: string) => {
    setSearchQuery(query);
  }, []);

  // Filter conversations
  const filterConversations = useCallback((newFilters: Partial<ChatFilters>) => {
    setFilters(prev => ({ ...prev, ...newFilters }));
  }, []);

  // Load initial data
  useEffect(() => {
    loadConversations();

    // Set up polling for conversations only (every 10 seconds)
    const interval = setInterval(() => {
      loadConversations();
    }, 10000);

    return () => clearInterval(interval);
  }, [loadConversations]);

  // Separate polling for messages that doesn't interfere with typing
  useEffect(() => {
    if (!selectedConversation) return;

    // Load messages immediately when conversation changes
    loadMessages(selectedConversation);

    // Set up message polling with longer interval and better logic
    const messageInterval = setInterval(() => {
      // Only poll if user is not actively typing (no input focus)
      const activeElement = document.activeElement;
      const isTyping = activeElement &&
        (activeElement.tagName === 'INPUT' || activeElement.tagName === 'TEXTAREA');

      if (!isTyping) {
        loadMessages(selectedConversation);
      }
    }, 15000); // Longer interval to reduce interruptions

    return () => clearInterval(messageInterval);
  }, [selectedConversation, loadMessages]);

  // Note: Message loading is now handled in the polling effect above

  // Filter conversations based on search and filters
  const filteredConversations = conversations.filter(conversation => {
    // Search filter
    if (searchQuery) {
      const query = searchQuery.toLowerCase();
      const matchesContact = conversation.contact.name?.toLowerCase().includes(query) ||
                           conversation.contact.phone.includes(query);
      const matchesMessage = conversation.last_message?.content.toLowerCase().includes(query);
      if (!matchesContact && !matchesMessage) return false;
    }

    // Other filters
    if (filters.unread && conversation.unread_count === 0) return false;
    if (filters.flagged && !conversation.is_flagged) return false;
    if (filters.archived && !conversation.is_archived) return false;
    if (filters.campaign && conversation.campaign_source !== filters.campaign) return false;

    return true;
  });

  return {
    conversations: filteredConversations,
    selectedConversation,
    setSelectedConversation,
    messages,
    contacts,
    loading,
    sendMessage,
    searchConversations,
    filterConversations,
    loadConversations,
    loadMessages
  };
};
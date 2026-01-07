import React, { useState, useEffect } from 'react';
import { ChatHeader } from './layout/ChatHeader';
import { ChatSidebar } from './layout/ChatSidebar';
import { ChatMain } from './layout/ChatMain';
import { ChatInfo } from './layout/ChatInfo';
import { useChatState } from './hooks/useChatState';

export const ChatApp: React.FC = () => {
  const {
    conversations,
    selectedConversation,
    messages,
    contacts,
    loading,
    setSelectedConversation,
    sendMessage,
    searchConversations,
    filterConversations
  } = useChatState();

  const [showContactInfo, setShowContactInfo] = useState(false);
  const [isMobile, setIsMobile] = useState(window.innerWidth < 768);

  useEffect(() => {
    const handleResize = () => {
      setIsMobile(window.innerWidth < 768);
    };

    window.addEventListener('resize', handleResize);
    return () => window.removeEventListener('resize', handleResize);
  }, []);

  return (
    <div className="h-screen flex flex-col bg-gray-50">
      {/* Header */}
      <ChatHeader
        selectedConversation={selectedConversation}
        onToggleContactInfo={() => setShowContactInfo(!showContactInfo)}
        showBackButton={isMobile && selectedConversation}
        onBackClick={() => setSelectedConversation(null)}
      />

      {/* Main Content */}
      <div className="flex-1 flex overflow-hidden">
        {/* Mobile: Show only one panel at a time */}
        {isMobile ? (
          <>
            {!selectedConversation ? (
              <ChatSidebar
                conversations={conversations}
                selectedConversation={selectedConversation}
                onSelectConversation={setSelectedConversation}
                onSearch={searchConversations}
                onFilter={filterConversations}
                loading={loading}
                className="w-full"
              />
            ) : (
              <div className="flex-1 flex">
                <ChatMain
                  conversation={selectedConversation}
                  messages={messages}
                  onSendMessage={sendMessage}
                  loading={loading}
                  className="flex-1"
                />
                {showContactInfo && (
                  <ChatInfo
                    conversation={selectedConversation}
                    onClose={() => setShowContactInfo(false)}
                    className="absolute inset-0 bg-white z-50"
                  />
                )}
              </div>
            )}
          </>
        ) : (
          /* Desktop: Three-panel layout */
          <>
            <ChatSidebar
              conversations={conversations}
              selectedConversation={selectedConversation}
              onSelectConversation={setSelectedConversation}
              onSearch={searchConversations}
              onFilter={filterConversations}
              loading={loading}
              className="w-80 border-r border-gray-200"
            />

            <ChatMain
              conversation={selectedConversation}
              messages={messages}
              onSendMessage={sendMessage}
              loading={loading}
              className="flex-1"
            />

            {selectedConversation && showContactInfo && (
              <ChatInfo
                conversation={selectedConversation}
                onClose={() => setShowContactInfo(false)}
                className="w-80 border-l border-gray-200"
              />
            )}
          </>
        )}
      </div>
    </div>
  );
};
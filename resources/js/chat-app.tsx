import React from 'react';
import { createRoot } from 'react-dom/client';
import { ChatApp } from '@/components/chat/ChatApp';

// Initialize chat app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
  const container = document.getElementById('chat-app-root');
  if (container) {
    const root = createRoot(container);
    root.render(<ChatApp />);
  }
});

export { ChatApp };
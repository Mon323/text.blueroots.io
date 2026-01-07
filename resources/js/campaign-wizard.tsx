import React from 'react';
import { createRoot } from 'react-dom/client';
import { CampaignWizard, type CampaignFormData } from './components/campaign/CampaignWizard';
import '../css/wizard.css';

// Extend global window interface for TypeScript
declare global {
  interface Window {
    campaignData: {
      templates: any[];
      groups: any[];
      senderNumbers: any[];
      senderGroups: any[];
      senderIds: any[];
      senderIdGroups: any[];
      plainSms: number;
      staffs: any[];
      csrfToken: string;
      routes: {
        store: string;
        checkDuplicates: string;
        getNumbers: string;
        getCapabilities: string;
        getSenders: string;
        getTemplate: string;
      };
      user: {
        timezone: string;
        locale: string;
      };
      templateVariables: Array<{
        key: string;
        label: string;
      }>;
      config: {
        enableOptOutExclusion: boolean;
        maxFileSize: string;
        supportedFormats: string;
        maxRecipients: number;
      };
    };
  }
}

// Campaign submission handler
async function handleCampaignSubmit(data: CampaignFormData): Promise<void> {
  try {
    // Format data for backend compatibility
    const formData = new FormData();

    // Basic campaign data
    formData.append('title', data.title);
    formData.append('from_selected_type', data.messageType);
    formData.append('type', data.senderType);
    formData.append('recipient_type', data.recipientType);
    formData.append('template_body', data.messageBody);
    formData.append('submission_token', data.submissionToken);

    // Sender configuration
    data.selectedSenders.forEach((sender, index) => {
      formData.append(`from_number[${index}]`, JSON.stringify(sender));
    });

    // Recipients
    if (data.recipientType === 'paste_number') {
      formData.append('paste_numbers', data.pastedNumbers);
    } else if (data.recipientType === 'group') {
      data.selectedGroups.forEach((group, index) => {
        formData.append(`groups[${index}]`, group.id.toString());
      });
    } else if (data.recipientType === 'import_xls' && data.importedFile) {
      formData.append('import_xls', data.importedFile);
    }

    // Opt-out exclusion
    if (data.excludeOptOut) {
      formData.append('exclude_opt_out', '1');
    }

    // Files for MMS
    data.files.forEach((file, index) => {
      formData.append(`message_files[${index}]`, file);
    });

    // Schedule data
    if (data.scheduleType === 'later') {
      formData.append('check_schedule', 'yes');
      if (data.scheduleDate) formData.append('start_date', data.scheduleDate);
      if (data.scheduleDate) formData.append('end_date', data.scheduleDate);
      if (data.startTime) formData.append('start_time', data.startTime);
      if (data.endTime) formData.append('end_time', data.endTime);
    }

    // CSRF token
    formData.append('_token', window.campaignData.csrfToken);

    // Submit to backend
    const response = await fetch(window.campaignData.routes.store, {
      method: 'POST',
      body: formData,
      credentials: 'same-origin',
    });

    if (!response.ok) {
      const errorText = await response.text();
      throw new Error(`Campaign submission failed: ${response.status} ${errorText}`);
    }

    const result = await response.json();

    if (result.status === 'success') {
      // Show success message
      showSuccessNotification('Campaign created successfully!');

      // Redirect to campaigns list
      setTimeout(() => {
        window.location.href = '/campaign';
      }, 2000);
    } else {
      throw new Error(result.message || 'Campaign creation failed');
    }

  } catch (error) {
    console.error('Campaign submission error:', error);
    showErrorNotification(error instanceof Error ? error.message : 'Campaign submission failed');
    throw error;
  }
}

// Notification helpers
function showSuccessNotification(message: string) {
  // Create a simple success notification
  const notification = document.createElement('div');
  notification.className = 'fixed top-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300';
  notification.innerHTML = `
    <div class="flex items-center space-x-2">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
      </svg>
      <span>${message}</span>
    </div>
  `;
  document.body.appendChild(notification);

  setTimeout(() => {
    notification.style.opacity = '0';
    notification.style.transform = 'translateX(100%)';
    setTimeout(() => notification.remove(), 300);
  }, 3000);
}

function showErrorNotification(message: string) {
  const notification = document.createElement('div');
  notification.className = 'fixed top-4 right-4 bg-red-500 text-white px-6 py-3 rounded-lg shadow-lg z-50 transition-all duration-300';
  notification.innerHTML = `
    <div class="flex items-center space-x-2">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
      </svg>
      <span>${message}</span>
    </div>
  `;
  document.body.appendChild(notification);

  setTimeout(() => {
    notification.style.opacity = '0';
    notification.style.transform = 'translateX(100%)';
    setTimeout(() => notification.remove(), 300);
  }, 5000);
}

// Main App Component
function CampaignWizardApp() {
  return (
    <div className="min-h-screen bg-gradient-to-br from-blue-50 to-indigo-100">
      <CampaignWizard onSubmit={handleCampaignSubmit} />
    </div>
  );
}

// Initialize the application
function initializeCampaignWizard() {
  const rootElement = document.getElementById('campaign-wizard-root');

  if (!rootElement) {
    console.error('Campaign wizard root element not found');
    return;
  }

  // Validate that we have the required campaign data
  if (!window.campaignData) {
    console.error('Campaign data not found on window object');
    rootElement.innerHTML = `
      <div class="text-center py-12">
        <div class="bg-red-50 border border-red-200 rounded-lg p-6 max-w-md mx-auto">
          <div class="flex items-center justify-center w-12 h-12 bg-red-100 rounded-full mx-auto mb-4">
            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
          </div>
          <h3 class="text-lg font-medium text-red-800 mb-2">Configuration Error</h3>
          <p class="text-red-700 mb-4">Campaign data is not properly configured. Please refresh the page or contact support.</p>
          <a href="${window.location.pathname}" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors">
            Refresh Page
          </a>
        </div>
      </div>
    `;
    return;
  }

  try {
    const root = createRoot(rootElement);
    root.render(<CampaignWizardApp />);
  } catch (error) {
    console.error('Failed to initialize campaign wizard:', error);
    rootElement.innerHTML = `
      <div class="text-center py-12">
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-6 max-w-md mx-auto">
          <h3 class="text-lg font-medium text-yellow-800 mb-2">Loading Error</h3>
          <p class="text-yellow-700 mb-4">Failed to load the campaign wizard. Please try again.</p>
          <button onclick="window.location.reload()" class="inline-flex items-center px-4 py-2 bg-yellow-600 text-white rounded-lg hover:bg-yellow-700 transition-colors">
            Try Again
          </button>
        </div>
      </div>
    `;
  }
}

// Initialize when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initializeCampaignWizard);
} else {
  initializeCampaignWizard();
}
// Modern CSV Mapping Dialog for Campaign Create - shadcn/ui styled (Plain JavaScript)
console.log('🚀🚀🚀 CAMPAIGN CSV MAPPING: SCRIPT LOADING STARTED! 🚀🚀🚀');
console.log('🎨 Campaign CSV Mapping: Loading modern dialog solution...');

document.addEventListener('DOMContentLoaded', function() {
    console.log('🎨 Campaign CSV Mapping: DOM ready, setting up modern mapping dialog...');

    const fileInput = document.getElementById('import-file');
    if (!fileInput) {
        console.log('❌ Campaign CSV Mapping: File input not found');
        return;
    }

    console.log('✅ Campaign CSV Mapping: File input found, setting up modern dialog...');

    // Loading overlay functions - defined before use
    function showLoadingOverlay() {
        // Remove any existing overlay
        const existingOverlay = document.getElementById('csv-loading-overlay');
        if (existingOverlay) {
            existingOverlay.remove();
        }

        const overlayHTML = `
            <div id="csv-loading-overlay" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.7); z-index: 9998; display: flex; align-items: center; justify-content: center; animation: fadeIn 0.2s ease;">
                <div style="background: white; border-radius: 12px; padding: 2.5rem; text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); max-width: 400px;">
                    <!-- Spinner -->
                    <div style="margin: 0 auto 1.5rem; width: 60px; height: 60px; position: relative;">
                        <div style="width: 60px; height: 60px; border: 4px solid #e5e7eb; border-top-color: #3b82f6; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                    </div>

                    <!-- Loading text -->
                    <h3 style="margin: 0 0 0.5rem 0; font-size: 18px; font-weight: 600; color: #111827;">
                        Processing Your File
                    </h3>
                    <p style="margin: 0; font-size: 14px; color: #6b7280; line-height: 1.5;">
                        Reading file headers and preparing column mapping...
                    </p>

                    <!-- Progress dots -->
                    <div style="margin-top: 1.5rem; display: flex; justify-content: center; gap: 6px;">
                        <div style="width: 8px; height: 8px; background: #3b82f6; border-radius: 50%; animation: pulse 1.5s ease-in-out infinite;"></div>
                        <div style="width: 8px; height: 8px; background: #3b82f6; border-radius: 50%; animation: pulse 1.5s ease-in-out 0.3s infinite;"></div>
                        <div style="width: 8px; height: 8px; background: #3b82f6; border-radius: 50%; animation: pulse 1.5s ease-in-out 0.6s infinite;"></div>
                    </div>
                </div>
            </div>

            <style>
                @keyframes fadeIn {
                    from { opacity: 0; }
                    to { opacity: 1; }
                }
                @keyframes spin {
                    from { transform: rotate(0deg); }
                    to { transform: rotate(360deg); }
                }
                @keyframes pulse {
                    0%, 100% { opacity: 0.3; transform: scale(0.8); }
                    50% { opacity: 1; transform: scale(1.2); }
                }
            </style>
        `;

        document.body.insertAdjacentHTML('beforeend', overlayHTML);
        console.log('📊 Loading overlay shown');
    }

    function hideLoadingOverlay() {
        const overlay = document.getElementById('csv-loading-overlay');
        if (overlay) {
            overlay.style.animation = 'fadeOut 0.2s ease';
            overlay.style.opacity = '0';
            setTimeout(() => overlay.remove(), 200);
            console.log('✅ Loading overlay hidden');
        }
    }

    fileInput.addEventListener('change', async function(e) {
        console.log('🎯🎯🎯 CAMPAIGN FILE INPUT CHANGE EVENT TRIGGERED! 🎯🎯🎯');
        console.log('Event object:', e);
        console.log('Target:', e.target);
        console.log('Files:', e.target.files);

        const file = e.target.files[0];
        if (!file) {
            console.log('❌ No file selected');
            return;
        }

        console.log('✅ Campaign file selected:', file.name, 'Type:', file.type, 'Size:', file.size);

        // Show loading overlay immediately
        showLoadingOverlay();

        // Wait for next animation frame to ensure overlay is rendered
        await new Promise(resolve => {
            requestAnimationFrame(() => {
                requestAnimationFrame(resolve); // Double RAF for better reliability
            });
        });

        try {
            let headers = [];

            // Check file type and read headers
            console.log('🔍 Checking file type...');
            if (file.name.toLowerCase().endsWith('.csv')) {
                console.log('📄 CSV file detected, reading headers...');
                headers = await readCSVHeaders(file);
            } else if (file.name.toLowerCase().endsWith('.xls') || file.name.toLowerCase().endsWith('.xlsx')) {
                console.log('📊 Excel file detected, checking XLSX library...');
                if (typeof XLSX === 'undefined') {
                    console.error('❌ XLSX library not available!');
                    hideLoadingOverlay();
                    alert('Excel support not available. Please convert to CSV or check if libraries are loaded.');
                    return;
                }
                console.log('✅ XLSX library available, reading Excel headers...');
                headers = await readExcelHeaders(file);
                console.log('📊 Excel headers read:', headers);
            } else {
                console.log('❌ Unsupported file type');
                hideLoadingOverlay();
                alert('Please select a CSV or Excel file (.csv, .xls, .xlsx)');
                fileInput.value = '';
                return;
            }

            console.log('📋 Headers extracted:', headers);
            if (headers.length > 0) {
                console.log('✅ Headers found, showing dialog...');
                hideLoadingOverlay();
                showModernMappingDialog(headers, file.name);
                console.log('🎨 Dialog function called');
            } else {
                console.log('❌ No headers found');
                hideLoadingOverlay();
                alert('No headers found in the file');
                fileInput.value = '';
            }
        } catch (error) {
            console.error('Error processing file:', error);
            hideLoadingOverlay();
            alert('Error reading file: ' + error.message);
            fileInput.value = '';
        }
    });

    // Read CSV headers
    async function readCSVHeaders(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const text = e.target.result;
                    const lines = text.split('\n');
                    if (lines.length > 0) {
                        const headers = parseCSVLine(lines[0]);
                        resolve(headers.filter(h => h.trim()));
                    } else {
                        reject(new Error('Empty CSV file'));
                    }
                } catch (error) {
                    reject(error);
                }
            };
            reader.onerror = () => reject(new Error('Failed to read CSV file'));
            reader.readAsText(file);
        });
    }

    // Read Excel headers
    async function readExcelHeaders(file) {
        return new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const data = new Uint8Array(e.target.result);
                    const workbook = XLSX.read(data, {type: 'array'});
                    const firstSheetName = workbook.SheetNames[0];
                    const worksheet = workbook.Sheets[firstSheetName];
                    const jsonData = XLSX.utils.sheet_to_json(worksheet, {header: 1});

                    if (jsonData.length > 0) {
                        const headers = jsonData[0].filter(header => header && header.toString().trim());
                        resolve(headers);
                    } else {
                        reject(new Error('No data found in Excel file'));
                    }
                } catch (error) {
                    reject(error);
                }
            };
            reader.onerror = () => reject(new Error('Failed to read Excel file'));
            reader.readAsArrayBuffer(file);
        });
    }

    // Simple CSV line parser
    function parseCSVLine(line) {
        return line.split(',').map(header => header.trim().replace(/"/g, ''));
    }

    // Show modern mapping dialog with shadcn-style design
    function showModernMappingDialog(headers, filename) {
        console.log('🎨🎨🎨 CREATING MODERN MAPPING DIALOG 🎨🎨🎨');
        console.log('📋 Headers received:', headers);
        console.log('📄 Filename:', filename);

        // Remove any existing dialog
        const existingDialog = document.getElementById('modern-mapping-dialog');
        if (existingDialog) {
            existingDialog.remove();
        }

        // Create clean dialog HTML with inline styles only
        const dialogHTML = `
            <div id="modern-mapping-dialog" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 9999; display: flex; align-items: center; justify-content: center;">
                <div style="background: white; border-radius: 8px; padding: 24px; width: 90%; max-width: 800px; max-height: 80vh; overflow: auto; position: relative; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">

                    <!-- Header -->
                    <div style="border-bottom: 1px solid #e5e7eb; padding-bottom: 16px; margin-bottom: 20px;">
                        <h2 style="font-size: 18px; font-weight: 600; margin: 0 0 8px 0; color: #111827; display: flex; align-items: center; gap: 8px;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color: #3b82f6;">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14,2 14,8 20,8"/>
                                <line x1="16" y1="13" x2="8" y2="13"/>
                                <line x1="16" y1="17" x2="8" y2="17"/>
                                <polyline points="10,9 9,9 8,9"/>
                            </svg>
                            Map Your ${filename.endsWith('.xlsx') ? 'Excel' : 'CSV'} Columns
                        </h2>
                        <p style="font-size: 14px; color: #6b7280; margin: 0;">
                            Match your file's columns to the system fields. Phone Number is required.
                        </p>
                    </div>

                    <!-- File info -->
                    <div style="margin-bottom: 20px;">
                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #dbeafe; color: #1e40af; padding: 6px 10px; border-radius: 12px; font-size: 12px; margin-right: 8px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14,2 14,8 20,8"/>
                            </svg>
                            ${filename}
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 4px; background: #dcfce7; color: #166534; padding: 6px 10px; border-radius: 12px; font-size: 12px;">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                <line x1="9" y1="9" x2="15" y2="9"/>
                                <line x1="9" y1="15" x2="15" y2="15"/>
                            </svg>
                            ${headers.length} columns found
                        </span>
                    </div>

                    <!-- Mapping content -->
                    <div id="mapping-fields" style="margin-bottom: 24px;">
                        ${generateMappingFields(headers)}
                    </div>

                    <!-- Footer -->
                    <div style="border-top: 1px solid #e5e7eb; padding-top: 16px; text-align: right;">
                        <button type="button" onclick="cancelModernMapping()" style="background: #f3f4f6; color: #374151; border: 1px solid #d1d5db; padding: 8px 16px; border-radius: 6px; margin-right: 8px; cursor: pointer; font-size: 14px;">
                            Cancel
                        </button>
                        <button type="button" onclick="confirmModernMapping()" style="background: #2563eb; color: white; border: none; padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 14px; display: inline-flex; align-items: center; gap: 6px;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20,6 9,17 4,12"/>
                            </svg>
                            Confirm Mapping & Import
                        </button>
                    </div>

                    <!-- Close button -->
                    <button onclick="cancelModernMapping()" style="position: absolute; top: 16px; right: 16px; background: none; border: none; cursor: pointer; color: #6b7280; padding: 4px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"/>
                            <line x1="6" y1="6" x2="18" y2="18"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;

        // Add to body
        document.body.insertAdjacentHTML('beforeend', dialogHTML);

        console.log('✅ Clean mapping dialog created and displayed');
    }

    // Generate mapping fields HTML
    function generateMappingFields(headers) {
        const systemFields = [
            {value: '', label: '-- Skip this column --'},
            {value: 'number', label: 'Phone Number (Required)', required: true},
            {value: 'unique_id', label: 'Unique ID'},
            {value: 'country_code', label: 'Country Code'},
            {value: 'first_name', label: 'First Name'},
            {value: 'last_name', label: 'Last Name'},
            {value: 'email', label: 'Email'},
            {value: 'company', label: 'Company'},
            {value: 'address', label: 'Address'},
            {value: 'city', label: 'City'},
            {value: 'state', label: 'State'},
            {value: 'zip_code', label: 'ZIP Code'},
            {value: 'note', label: 'Note'}
        ];

        return headers.map((header, index) => {
            // Auto-mapping logic
            let autoSelected = '';
            const headerLower = header.toLowerCase().replace(/[^a-z0-9]/g, '');

            if (['number', 'phone', 'phonenumber', 'mobile', 'cell', 'telephone'].includes(headerLower)) {
                autoSelected = 'number';
            } else if (['uniqueid', 'voterid', 'vanid', 'voterfileid', 'voterfilevanid', 'voterno', 'voternumber', 'id', 'uid'].includes(headerLower)) {
                autoSelected = 'unique_id';
            } else if (['firstname', 'fname', 'first'].includes(headerLower)) {
                autoSelected = 'first_name';
            } else if (['lastname', 'lname', 'last', 'surname'].includes(headerLower)) {
                autoSelected = 'last_name';
            } else if (['email', 'emailaddress', 'mail'].includes(headerLower)) {
                autoSelected = 'email';
            } else if (['company', 'organization', 'org', 'business'].includes(headerLower)) {
                autoSelected = 'company';
            }

            const optionsHTML = systemFields.map(field =>
                `<option value="${field.value}" ${field.value === autoSelected ? 'selected' : ''}>
                    ${field.label}
                </option>`
            ).join('');

            return `
                <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 12px; background: #fafafa; transition: all 0.2s ease; box-shadow: 0 1px 3px rgba(0,0,0,0.1);" onmouseover="this.style.background='#f1f5f9'; this.style.borderColor='#cbd5e1';" onmouseout="this.style.background='#fafafa'; this.style.borderColor='#e5e7eb';">
                    <div style="display: flex; align-items: center; gap: 16px;">
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 500; color: #111827; margin-bottom: 4px; font-size: 14px;">
                                Column ${index + 1}: "${header}"
                            </div>
                            <span style="display: inline-flex; align-items: center; gap: 4px; background: #f3f4f6; color: #374151; padding: 4px 8px; border-radius: 4px; font-size: 11px;">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                                    <line x1="9" y1="9" x2="15" y2="9"/>
                                    <line x1="9" y1="15" x2="15" y2="15"/>
                                </svg>
                                Source Column
                            </span>
                        </div>
                        <div style="color: #9ca3af;">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="9,18 15,12 9,6"/>
                            </svg>
                        </div>
                        <div style="flex: 1;">
                            <select id="mapping_${index}" data-header="${header}" style="width: 100%; padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; background: white; transition: border-color 0.2s ease;" onfocus="this.style.borderColor='#3b82f6'; this.style.outline='none';" onblur="this.style.borderColor='#d1d5db';">
                                ${optionsHTML}
                            </select>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    // Global functions for modal
    window.cancelModernMapping = function() {
        console.log('❌ Campaign mapping cancelled');
        const dialog = document.getElementById('modern-mapping-dialog');
        if (dialog) {
            dialog.setAttribute('data-state', 'closed');
            setTimeout(() => dialog.remove(), 200);
        }
        const fileInput = document.getElementById('import-file');
        if (fileInput) {
            fileInput.value = '';
        }
    };

    window.confirmModernMapping = function() {
        console.log('✅ Confirming modern mapping...');

        // Collect mapping data
        const mappingSelects = document.querySelectorAll('#modern-mapping-dialog select[id^="mapping_"]');
        const mapping = {};
        let phoneNumberMapped = false;

        mappingSelects.forEach(select => {
            const header = select.getAttribute('data-header');
            const systemField = select.value;

            if (systemField && systemField !== '') {
                mapping[header] = systemField;
                if (systemField === 'number') {
                    phoneNumberMapped = true;
                }
            }
        });

        // Validate that phone number is mapped
        if (!phoneNumberMapped) {
            alert('Please map at least one column to Phone Number (required field)');
            return;
        }

        console.log('📋 Mapping data:', mapping);

        // Update hidden form field for campaign
        let mappingInput = document.querySelector('input[name="csv_mapping"]');
        if (!mappingInput) {
            mappingInput = document.createElement('input');
            mappingInput.type = 'hidden';
            mappingInput.name = 'csv_mapping';
            // Add to the campaign form (assuming it has an ID or we'll add to body)
            const campaignForm = document.querySelector('form') || document.body;
            campaignForm.appendChild(mappingInput);
        }
        mappingInput.value = JSON.stringify(mapping);

        // Update UI for campaign page
        const fileInput = document.getElementById('import-file');
        const checkButton = document.getElementById('checkDuplicate');
        const importSection = document.getElementById('import-section');

        // Style the file input to show success
        if (fileInput) {
            fileInput.style.borderColor = '#059669';
            fileInput.style.background = 'linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%)';
            fileInput.style.transition = 'all 0.3s ease';
        }

        // DON'T modify the check button at all - leave it completely untouched
        // This preserves the original blue button functionality in beta campaign wizard
        console.log('✅ CSV mapping complete - Check Upload button left untouched');

        // Add a success message to the import section
        if (importSection) {
            // Remove any existing success message
            const existingSuccess = importSection.querySelector('.mapping-success-message');
            if (existingSuccess) {
                existingSuccess.remove();
            }

            // Add new success message
            const successMessage = document.createElement('div');
            successMessage.className = 'mapping-success-message';
            successMessage.innerHTML = `
                <div style="background: #ecfdf5; border: 1px solid #bbf7d0; border-radius: 8px; padding: 1rem; margin-bottom: 1rem;">
                    <div style="display: flex; align-items: center; gap: 8px; color: #059669;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="20,6 9,17 4,12"/>
                        </svg>
                        <div>
                            <div style="font-weight: 600; margin-bottom: 4px;">✅ CSV Mapping Complete!</div>
                            <div style="font-size: 14px; color: #047857;">
                                <strong>Next Step:</strong> Click the blue <strong>"Check Upload"</strong> button to validate contacts and continue.
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Insert after the file input container
            const fileContainer = fileInput.closest('div');
            fileContainer.parentNode.insertBefore(successMessage, fileContainer.nextSibling);
        }

        // Add animations CSS
        const style = document.createElement('style');
        style.textContent = `
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            @keyframes glow {
                from {
                    box-shadow: 0 6px 12px rgba(5, 150, 105, 0.3);
                }
                to {
                    box-shadow: 0 6px 12px rgba(5, 150, 105, 0.6);
                }
            }
        `;
        document.head.appendChild(style);

        // Close dialog
        const dialog = document.getElementById('modern-mapping-dialog');
        if (dialog) {
            dialog.setAttribute('data-state', 'closed');
            setTimeout(() => dialog.remove(), 200);
        }

        console.log('✅ Campaign mapping completed successfully!');
    };

    console.log('🎧 Campaign CSV Mapping: Event listeners attached, ready for file selection');
});
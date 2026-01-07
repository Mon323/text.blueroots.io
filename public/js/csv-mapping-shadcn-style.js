// Modern CSV Mapping Dialog - shadcn/ui styled (Plain JavaScript)

document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('contact_csv');
    if (!fileInput) {
        return;
    }

    fileInput.addEventListener('change', async function(e) {
        const file = e.target.files[0];
        if (!file) {
            return;
        }

        try {
            let headers = [];

            // Check file type and read headers
            if (file.name.toLowerCase().endsWith('.csv')) {
                headers = await readCSVHeaders(file);
            } else if (file.name.toLowerCase().endsWith('.xls') || file.name.toLowerCase().endsWith('.xlsx')) {
                if (typeof XLSX === 'undefined') {
                    alert('Excel support not available. Please convert to CSV or check if libraries are loaded.');
                    return;
                }
                headers = await readExcelHeaders(file);
            } else {
                alert('Please select a CSV or Excel file (.csv, .xls, .xlsx)');
                fileInput.value = '';
                return;
            }

            if (headers.length > 0) {
                showModernMappingDialog(headers, file.name);
            } else {
                alert('No headers found in the file');
                fileInput.value = '';
            }
        } catch (error) {
            console.error('Error processing file:', error);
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

    // Show modern mapping dialog with proper shadcn/ui design
    function showModernMappingDialog(headers, filename) {
        // Remove any existing dialog
        const existingDialog = document.getElementById('modern-mapping-dialog');
        if (existingDialog) {
            existingDialog.remove();
        }

        // Create modern dialog with inline styles for guaranteed positioning
        const dialogHTML = `
            <div id="modern-mapping-dialog" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 16px;">
                <div style="background: white; border-radius: 8px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); width: 100%; max-width: 896px; max-height: 90vh; overflow: hidden; display: flex; flex-direction: column; border: 1px solid #e5e7eb;">

                    <!-- Header -->
                    <div style="display: flex; flex-direction: column; text-align: left; border-bottom: 1px solid #e5e7eb; padding: 24px; gap: 8px;">
                        <h2 style="font-size: 18px; font-weight: 600; color: #111827; display: flex; align-items: center; gap: 8px; margin: 0;">
                            <svg style="height: 20px; width: 20px; color: #2563eb;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            Map CSV Columns
                        </h2>
                        <p style="font-size: 14px; color: #6b7280; margin: 0;">
                            Map your CSV columns to our system fields. Required fields must be mapped to proceed.
                        </p>
                    </div>

                    <!-- Content Area -->
                    <div style="flex: 1; overflow-y: auto; padding: 24px;">
                        <!-- File info badges -->
                        <div style="display: flex; gap: 16px; margin-bottom: 24px; padding: 12px; background: #f9fafb; border-radius: 8px;">
                            <span style="display: inline-flex; align-items: center; gap: 6px; background: #dbeafe; color: #1e40af; font-size: 12px; font-weight: 500; padding: 4px 10px; border-radius: 9999px;">
                                📄 ${filename}
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 6px; background: #dcfce7; color: #166534; font-size: 12px; font-weight: 500; padding: 4px 10px; border-radius: 9999px;">
                                ${headers.length} columns mapped
                            </span>
                            <span style="display: inline-flex; align-items: center; gap: 6px; background: #fee2e2; color: #991b1b; font-size: 12px; font-weight: 500; padding: 4px 10px; border-radius: 9999px;">
                                Phone Number Required
                            </span>
                        </div>

                        <!-- Mapping content - scrollable -->
                        <div style="display: flex; flex-direction: column; gap: 12px;" id="mapping-fields">
                            ${generateShadcnMappingFields(headers)}
                        </div>
                    </div>

                    <!-- Footer -->
                    <div style="display: flex; justify-content: flex-end; gap: 12px; padding: 24px; border-top: 1px solid #e5e7eb;">
                        <button type="button" onclick="cancelModernMapping()" style="display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-size: 14px; font-weight: 500; border: 1px solid #d1d5db; background: white; color: #374151; height: 40px; padding: 0 16px; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="button" onclick="confirmModernMapping()" style="display: inline-flex; align-items: center; justify-content: center; border-radius: 6px; font-size: 14px; font-weight: 500; background: #2563eb; color: white; height: 40px; padding: 0 16px; gap: 8px; border: none; cursor: pointer;">
                            <svg style="height: 16px; width: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                            </svg>
                            Confirm Mapping & Import
                        </button>
                    </div>

                    <!-- Close button -->
                    <button onclick="cancelModernMapping()" style="position: absolute; right: 16px; top: 16px; border-radius: 2px; opacity: 0.7; background: none; border: none; color: #6b7280; cursor: pointer; padding: 4px;">
                        <svg style="height: 16px; width: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>
        `;

        // Add to body
        document.body.insertAdjacentHTML('beforeend', dialogHTML);
    }

    // Generate modern shadcn-styled mapping fields
    function generateShadcnMappingFields(headers) {
        const systemFields = [
            {value: '', label: '⏭️ Skip this column', required: false, description: 'Ignore this column during import'},
            {value: 'number', label: '📱 Phone Number', required: true, description: 'Contact phone number (required)'},
            {value: 'unique_id', label: '🔑 Unique ID', required: false, description: 'Unique identification number (VANID, voter ID, etc.)'},
            {value: 'country_code', label: '🌍 Country Code', required: false, description: 'Country code (e.g., +1, +44)'},
            {value: 'first_name', label: '👤 First Name', required: false, description: 'Contact first name'},
            {value: 'last_name', label: '👤 Last Name', required: false, description: 'Contact last name'},
            {value: 'email', label: '📧 Email', required: false, description: 'Email address'},
            {value: 'company', label: '🏢 Company', required: false, description: 'Company name'},
            {value: 'address', label: '🏠 Address', required: false, description: 'Street address'},
            {value: 'city', label: '🏙️ City', required: false, description: 'City name'},
            {value: 'state', label: '📍 State', required: false, description: 'State or province'},
            {value: 'zip_code', label: '📮 ZIP Code', required: false, description: 'Postal/ZIP code'},
            {value: 'note', label: '📝 Note', required: false, description: 'Additional notes'}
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
            } else if (['address', 'street', 'addr'].includes(headerLower)) {
                autoSelected = 'address';
            } else if (['city', 'town'].includes(headerLower)) {
                autoSelected = 'city';
            } else if (['state', 'province', 'region'].includes(headerLower)) {
                autoSelected = 'state';
            } else if (['zip', 'zipcode', 'postal', 'postcode'].includes(headerLower)) {
                autoSelected = 'zip_code';
            } else if (['country', 'countrycode', 'cc'].includes(headerLower)) {
                autoSelected = 'country_code';
            } else if (['note', 'notes', 'comment', 'comments'].includes(headerLower)) {
                autoSelected = 'note';
            }

            const optionsHTML = systemFields.map(field => {
                const isSelected = field.value === autoSelected ? 'selected' : '';
                const requiredBadge = field.required ?
                    `<span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 ml-2">Required</span>` :
                    '';

                return `<option value="${field.value}" ${isSelected}>
                    ${field.label}${field.required ? ' (Required)' : ''}
                </option>`;
            }).join('');

            // Get selected field info for description
            const selectedField = systemFields.find(f => f.value === autoSelected);
            const descriptionHTML = selectedField ?
                `<div class="mt-1 text-xs text-gray-600">${selectedField.description}</div>` : '';

            return `
                <div style="border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; background: white;">
                    <div style="display: flex; align-items: flex-start; gap: 16px;">
                        <!-- CSV Column Info -->
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-weight: 500; color: #111827; margin-bottom: 4px;">
                                Column ${index + 1}: "${header}"
                            </div>
                            <span style="display: inline-flex; align-items: center; gap: 6px; background: #f3f4f6; color: #374151; font-size: 12px; font-weight: 500; padding: 2px 10px; border-radius: 9999px;">
                                Source Column
                            </span>
                        </div>

                        <!-- Arrow -->
                        <div style="display: flex; align-items: center;">
                            <svg style="height: 16px; width: 16px; color: #9ca3af;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </div>

                        <!-- System Field Mapping -->
                        <div style="flex: 1;">
                            <select id="mapping_${index}"
                                    data-header="${header}"
                                    style="display: flex; height: 40px; width: 100%; align-items: center; justify-content: space-between; border-radius: 6px; border: 1px solid #d1d5db; background: white; padding: 0 12px; font-size: 14px;"
                                    onchange="updateFieldDescription(this, ${index})">
                                ${optionsHTML}
                            </select>

                            <!-- Field Description -->
                            <div id="description_${index}" style="margin-top: 4px; font-size: 12px; color: #6b7280;">
                                ${selectedField ? selectedField.description : 'Select a field to see description'}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }).join('');
    }

    // Update field description when selection changes
    window.updateFieldDescription = function(selectElement, index) {
        const systemFields = [
            {value: '', label: '⏭️ Skip this column', description: 'Ignore this column during import'},
            {value: 'number', label: '📱 Phone Number', description: 'Contact phone number (required)'},
            {value: 'unique_id', label: '🔑 Unique ID', description: 'Unique identification number (VANID, voter ID, etc.)'},
            {value: 'country_code', label: '🌍 Country Code', description: 'Country code (e.g., +1, +44)'},
            {value: 'first_name', label: '👤 First Name', description: 'Contact first name'},
            {value: 'last_name', label: '👤 Last Name', description: 'Contact last name'},
            {value: 'email', label: '📧 Email', description: 'Email address'},
            {value: 'company', label: '🏢 Company', description: 'Company name'},
            {value: 'address', label: '🏠 Address', description: 'Street address'},
            {value: 'city', label: '🏙️ City', description: 'City name'},
            {value: 'state', label: '📍 State', description: 'State or province'},
            {value: 'zip_code', label: '📮 ZIP Code', description: 'Postal/ZIP code'},
            {value: 'note', label: '📝 Note', description: 'Additional notes'}
        ];

        const selectedValue = selectElement.value;
        const selectedField = systemFields.find(f => f.value === selectedValue);
        const descriptionElement = document.getElementById(`description_${index}`);

        if (descriptionElement) {
            descriptionElement.textContent = selectedField ? selectedField.description : 'Select a field to see description';
        }
    };

    // Global functions for modal
    window.cancelModernMapping = function() {
        const dialog = document.getElementById('modern-mapping-dialog');
        if (dialog) {
            dialog.setAttribute('data-state', 'closed');
            setTimeout(() => dialog.remove(), 200);
        }
        fileInput.value = '';
    };

    window.confirmModernMapping = function() {

        // Collect mapping data
        const mappingSelects = document.querySelectorAll('#modern-mapping-dialog select[id^="mapping_"]');
        const mapping = {};
        const mappedValues = [];
        let phoneNumberMapped = false;
        let errors = [];

        mappingSelects.forEach(select => {
            const header = select.getAttribute('data-header');
            const systemField = select.value;

            if (systemField && systemField !== '') {
                mapping[header] = systemField;

                if (systemField === 'number') {
                    phoneNumberMapped = true;
                }

                // Check for duplicate mappings (excluding 'skip')
                if (systemField !== '' && mappedValues.includes(systemField)) {
                    errors.push(`Multiple columns cannot be mapped to the same field: ${systemField}`);
                } else if (systemField !== '') {
                    mappedValues.push(systemField);
                }
            }
        });

        // Validate that phone number is mapped
        if (!phoneNumberMapped) {
            errors.push('Required field "📱 Phone Number" must be mapped');
        }

        // Show validation errors
        if (errors.length > 0) {
            // Create a modern error alert with inline styles
            const errorHTML = `
                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 6px; padding: 16px; margin-bottom: 16px;">
                    <div style="display: flex;">
                        <div style="flex-shrink: 0;">
                            <svg style="height: 20px; width: 20px; color: #f87171;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.732-.833-2.5 0L4.732 18.5c-.77.833.192 2.5 1.732 2.5z"/>
                            </svg>
                        </div>
                        <div style="margin-left: 12px;">
                            <h3 style="font-size: 14px; font-weight: 500; color: #991b1b; margin: 0;">
                                Mapping Validation Errors
                            </h3>
                            <div style="margin-top: 8px; font-size: 14px; color: #b91c1c;">
                                <ul style="list-style-type: disc; padding-left: 20px; margin: 0;">
                                    ${errors.map(error => `<li style="margin-bottom: 4px;">${error}</li>`).join('')}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            // Insert error message before mapping fields
            const mappingFields = document.getElementById('mapping-fields');
            const existingError = document.getElementById('mapping-errors');
            if (existingError) {
                existingError.remove();
            }

            mappingFields.insertAdjacentHTML('beforebegin', `<div id="mapping-errors">${errorHTML}</div>`);
            return;
        }

        // Remove any existing error messages
        const existingError = document.getElementById('mapping-errors');
        if (existingError) {
            existingError.remove();
        }


        // Update hidden form field
        let mappingInput = document.querySelector('input[name="csv_mapping"]');
        if (!mappingInput) {
            mappingInput = document.createElement('input');
            mappingInput.type = 'hidden';
            mappingInput.name = 'csv_mapping';
            document.getElementById('groupForm').appendChild(mappingInput);
        }
        mappingInput.value = JSON.stringify(mapping);

        // Show success message and update UI
        const uploadText = document.querySelector('.group-upload-text');
        const uploadSubtext = document.querySelector('.group-upload-subtext');
        const uploadIcon = document.querySelector('.group-upload-icon');
        const dropZone = document.querySelector('.group-file-drop-zone');

        if (uploadText && uploadSubtext) {
            uploadText.innerHTML = `
                <div style="display: flex; align-items: center; gap: 8px;">
                    <svg style="width: 16px; height: 16px; color: #16a34a;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span style="color: #15803d; font-weight: 500;">File mapped and ready to import</span>
                </div>
            `;
            uploadSubtext.innerHTML = `
                <div style="display: flex; align-items: center; justify-content: space-between; width: 100%;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <svg style="width: 12px; height: 12px; color: #16a34a;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"/>
                        </svg>
                        <span style="color: #16a34a; font-size: 14px;">Column mapping completed successfully</span>
                    </div>
                    <a href="/download/sample/group"
                       target="_blank"
                       style="display: inline-flex; align-items: center; gap: 4px; color: #2563eb; font-size: 12px; text-decoration: underline;">
                        <svg style="width: 12px; height: 12px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        Need help? Download sample CSV
                    </a>
                </div>
            `;
        }

        // Update the upload icon to show success
        if (uploadIcon) {
            uploadIcon.innerHTML = `
                <svg style="width: 48px; height: 48px; color: #16a34a;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            `;
        }

        // Update drop zone styling to show success state
        if (dropZone) {
            dropZone.style.borderColor = '#86efac';
            dropZone.style.backgroundColor = '#f0fdf4';
            dropZone.style.transform = 'scale(1.02)';
            dropZone.style.transition = 'all 0.3s ease';
        }


        // Close dialog
        const dialog = document.getElementById('modern-mapping-dialog');
        if (dialog) {
            dialog.setAttribute('data-state', 'closed');
            setTimeout(() => dialog.remove(), 200);
        }

    };



});

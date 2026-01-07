// Modern CSV Mapping Dialog - shadcn/ui styled (Plain JavaScript)
console.log('🎨 CSV Mapping shadcn: Loading modern dialog solution...');

document.addEventListener('DOMContentLoaded', function() {
    console.log('🎨 CSV Mapping shadcn: DOM ready, setting up modern mapping dialog...');

    const fileInput = document.getElementById('contact_csv');
    if (!fileInput) {
        console.log('❌ CSV Mapping shadcn: File input not found');
        return;
    }

    console.log('✅ CSV Mapping shadcn: File input found, setting up modern dialog...');

    fileInput.addEventListener('change', async function(e) {
        const file = e.target.files[0];
        if (!file) return;

        console.log('🎯 CSV Mapping shadcn: File selected:', file.name);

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

    // Show modern mapping dialog with shadcn-style design
    function showModernMappingDialog(headers, filename) {
        console.log('🎨 Creating modern mapping dialog for:', filename);

        // Remove any existing dialog
        const existingDialog = document.getElementById('modern-mapping-dialog');
        if (existingDialog) {
            existingDialog.remove();
        }

        // Create modern dialog HTML
        const dialogHTML = `
            <div id="modern-mapping-dialog" class="fixed inset-0 z-50 bg-black/80 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0">
                <div class="fixed left-[50%] top-[50%] z-50 grid w-full max-w-4xl translate-x-[-50%] translate-y-[-50%] gap-4 border bg-background p-6 shadow-lg duration-200 data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[state=closed]:slide-out-to-left-1/2 data-[state=closed]:slide-out-to-top-[48%] data-[state=open]:slide-in-from-left-1/2 data-[state=open]:slide-in-from-top-[48%] sm:rounded-lg bg-white">

                    <!-- Header -->
                    <div class="flex flex-col space-y-1.5 text-center sm:text-left">
                        <h2 class="text-lg font-semibold leading-none tracking-tight flex items-center gap-2">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            Map Your CSV Columns
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Match your file's columns to the system fields. Required fields must be mapped to proceed.
                        </p>
                    </div>

                    <!-- File info -->
                    <div class="flex gap-2 mb-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                            📄 ${filename}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                            📊 ${headers.length} columns found
                        </span>
                    </div>

                    <!-- Mapping content -->
                    <div class="max-h-[60vh] overflow-y-auto">
                        <div id="mapping-fields" class="space-y-3">
                            ${generateMappingFields(headers)}
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2">
                        <button type="button" onclick="cancelModernMapping()" class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 border border-input bg-background hover:bg-accent hover:text-accent-foreground h-10 px-4 py-2">
                            Cancel
                        </button>
                        <button type="button" onclick="confirmModernMapping()" class="inline-flex items-center justify-center rounded-md text-sm font-medium ring-offset-background transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50 bg-blue-600 text-primary-foreground hover:bg-blue-700 h-10 px-4 py-2 text-white">
                            <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                            </svg>
                            Confirm Mapping & Import
                        </button>
                    </div>

                    <!-- Close button -->
                    <button onclick="cancelModernMapping()" class="absolute right-4 top-4 rounded-sm opacity-70 ring-offset-background transition-opacity hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:pointer-events-none">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                        <span class="sr-only">Close</span>
                    </button>
                </div>
            </div>
        `;

        // Add to body
        document.body.insertAdjacentHTML('beforeend', dialogHTML);

        // Add animation classes
        const dialog = document.getElementById('modern-mapping-dialog');
        dialog.setAttribute('data-state', 'open');

        console.log('✅ Modern mapping dialog created and displayed');
    }

    // Generate mapping fields HTML
    function generateMappingFields(headers) {
        const systemFields = [
            {value: '', label: '-- Skip this column --', icon: '⏭️'},
            {value: 'number', label: 'Phone Number', icon: '📱', required: true},
            {value: 'country_code', label: 'Country Code', icon: '🌍'},
            {value: 'first_name', label: 'First Name', icon: '👤'},
            {value: 'last_name', label: 'Last Name', icon: '👤'},
            {value: 'email', label: 'Email', icon: '📧'},
            {value: 'company', label: 'Company', icon: '🏢'},
            {value: 'address', label: 'Address', icon: '🏠'},
            {value: 'city', label: 'City', icon: '🏙️'},
            {value: 'state', label: 'State', icon: '📍'},
            {value: 'zip_code', label: 'ZIP Code', icon: '📮'},
            {value: 'note', label: 'Note', icon: '📝'}
        ];

        return headers.map((header, index) => {
            // Auto-mapping logic
            let autoSelected = '';
            const headerLower = header.toLowerCase().replace(/[^a-z0-9]/g, '');

            if (['number', 'phone', 'phonenumber', 'mobile', 'cell', 'telephone'].includes(headerLower)) {
                autoSelected = 'number';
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
                    ${field.icon} ${field.label}${field.required ? ' (Required)' : ''}
                </option>`
            ).join('');

            return `
                <div class="border rounded-lg p-4 bg-white hover:bg-gray-50 transition-colors">
                    <div class="flex items-center gap-4">
                        <div class="flex-1 min-w-0">
                            <div class="font-medium text-gray-900 mb-1">
                                Column ${index + 1}: "${header}"
                            </div>
                            <span class="inline-flex items-center px-2 py-1 rounded text-xs bg-gray-100 text-gray-700">
                                CSV Column
                            </span>
                        </div>
                        <div class="flex items-center">
                            <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5-5 5M6 17l5-5-5-5"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <select id="mapping_${index}" data-header="${header}" class="flex h-10 w-full items-center justify-between rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50">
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
        console.log('❌ Modern mapping cancelled');
        const dialog = document.getElementById('modern-mapping-dialog');
        if (dialog) {
            dialog.setAttribute('data-state', 'closed');
            setTimeout(() => dialog.remove(), 200);
        }
        fileInput.value = '';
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

        // Update hidden form field
        let mappingInput = document.querySelector('input[name="csv_mapping"]');
        if (!mappingInput) {
            mappingInput = document.createElement('input');
            mappingInput.type = 'hidden';
            mappingInput.name = 'csv_mapping';
            document.getElementById('groupForm').appendChild(mappingInput);
        }
        mappingInput.value = JSON.stringify(mapping);

        // Update UI
        const uploadText = document.querySelector('.group-upload-text');
        const uploadSubtext = document.querySelector('.group-upload-subtext');
        if (uploadText && uploadSubtext) {
            uploadText.textContent = 'File mapped and ready to upload';
            uploadSubtext.textContent = 'Mapping completed - click Create Group to proceed';
        }

        // Close dialog
        const dialog = document.getElementById('modern-mapping-dialog');
        if (dialog) {
            dialog.setAttribute('data-state', 'closed');
            setTimeout(() => dialog.remove(), 200);
        }

        console.log('✅ Modern mapping completed successfully!');
    };

    console.log('🎧 CSV Mapping shadcn: Event listeners attached, ready for file selection');
});
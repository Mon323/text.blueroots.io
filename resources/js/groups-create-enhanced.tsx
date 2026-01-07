import * as React from "react"
import { createRoot } from "react-dom/client"
import { CsvMappingDialog } from "./components/groups/CsvMappingDialog"

// Declare XLSX for Excel support
declare global {
  interface Window {
    XLSX: any;
  }
}

interface GroupsCreateAppProps {
  csrfToken: string
}

function GroupsCreateApp({ csrfToken }: GroupsCreateAppProps) {
  const [isDialogOpen, setIsDialogOpen] = React.useState(false)
  const [currentFile, setCurrentFile] = React.useState<File | null>(null)
  const [convertedCsvFile, setConvertedCsvFile] = React.useState<File | null>(null)

  // Handle file selection from the external file input
  React.useEffect(() => {
    const fileInput = document.getElementById('contact_csv') as HTMLInputElement
    if (!fileInput) return

    const handleFileChange = async (e: Event) => {
      const file = (e.target as HTMLInputElement).files?.[0]
      if (file) {
        console.log('🎯 Groups Enhanced: File selected:', file.name, 'Type:', file.type, 'Size:', file.size)

        // Check if it's CSV or Excel
        const isCSV = file.name.toLowerCase().endsWith('.csv')
        const isExcel = file.name.toLowerCase().endsWith('.xls') || file.name.toLowerCase().endsWith('.xlsx')

        if (isCSV) {
          setCurrentFile(file)
          setConvertedCsvFile(file)
          setIsDialogOpen(true)
        } else if (isExcel) {
          // Convert Excel to CSV for the dialog
          try {
            const csvFile = await convertExcelToCsv(file)
            setCurrentFile(file) // Keep original file reference
            setConvertedCsvFile(csvFile) // Use converted CSV for dialog
            setIsDialogOpen(true)
          } catch (error) {
            console.error('Error converting Excel file:', error)
            alert('Error reading Excel file. Please ensure it\'s a valid Excel file.')
            fileInput.value = ''
          }
        } else {
          alert('Please select a CSV or Excel file (.csv, .xls, .xlsx)')
          fileInput.value = ''
        }
      }
    }

    const convertExcelToCsv = async (file: File): Promise<File> => {
      return new Promise((resolve, reject) => {
        if (!window.XLSX) {
          reject(new Error('XLSX library not loaded'))
          return
        }

        const reader = new FileReader()
        reader.onload = function(e) {
          try {
            const data = new Uint8Array(e.target?.result as ArrayBuffer)
            const workbook = window.XLSX.read(data, {type: 'array'})

            // Get first worksheet
            const firstSheetName = workbook.SheetNames[0]
            const worksheet = workbook.Sheets[firstSheetName]

            // Convert to CSV
            const csvData = window.XLSX.utils.sheet_to_csv(worksheet)

            // Create a new File object with CSV data
            const csvFile = new File([csvData], file.name.replace(/\.(xlsx?|xls)$/i, '.csv'), {
              type: 'text/csv'
            })

            resolve(csvFile)
          } catch (error) {
            reject(error)
          }
        }
        reader.onerror = () => reject(new Error('Failed to read file'))
        reader.readAsArrayBuffer(file)
      })
    }

    fileInput.addEventListener('change', handleFileChange)

    return () => {
      fileInput.removeEventListener('change', handleFileChange)
    }
  }, [])

  const handleMappingComplete = (mapping: Record<string, string>) => {
    console.log('Mapping confirmed:', mapping)

    // Update the hidden form field with mapping information
    const form = document.getElementById('groupForm') as HTMLFormElement
    if (form) {
      // Remove any existing mapping input
      const existingMappingInput = form.querySelector('input[name="csv_mapping"]')
      if (existingMappingInput) {
        existingMappingInput.remove()
      }

      // Add new mapping input
      const mappingInput = document.createElement('input')
      mappingInput.type = 'hidden'
      mappingInput.name = 'csv_mapping'
      mappingInput.value = JSON.stringify(mapping)
      form.appendChild(mappingInput)

      console.log('Mapping data stored:', JSON.stringify(mapping))
    }

    // Update UI to show mapping is complete
    const uploadText = document.querySelector('.group-upload-text')
    const uploadSubtext = document.querySelector('.group-upload-subtext')
    if (uploadText && uploadSubtext) {
      uploadText.textContent = 'File mapped and ready to upload'
      uploadSubtext.textContent = 'Mapping completed - click Create Group to proceed'
    }

    setIsDialogOpen(false)
  }

  const handleDialogClose = () => {
    setIsDialogOpen(false)

    // Clear file selection if dialog is canceled
    const fileInput = document.getElementById('contact_csv') as HTMLInputElement
    if (fileInput) {
      fileInput.value = ''
    }
    setCurrentFile(null)
    setConvertedCsvFile(null)
  }

  return (
    <div id="csv-mapping-react-root">
      <CsvMappingDialog
        isOpen={isDialogOpen}
        onOpenChange={setIsDialogOpen}
        file={convertedCsvFile}
        onMappingComplete={handleMappingComplete}
      />
    </div>
  )
}

// Initialize the app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
  console.log('🚀 Groups Create Enhanced: DOM loaded, looking for container...')

  // Check if we're on the right page
  const fileInput = document.getElementById('contact_csv')
  if (!fileInput) {
    console.log('❌ Groups Create Enhanced: File input not found, not on groups create page')
    return
  }

  console.log('✅ Groups Create Enhanced: File input found, setting up React app...')

  // Create a container for our React app if it doesn't exist
  let container = document.getElementById('csv-mapping-react-root')
  if (!container) {
    container = document.createElement('div')
    container.id = 'csv-mapping-react-root'
    document.body.appendChild(container)
    console.log('📦 Groups Create Enhanced: Created container for React app')
  }

  if (container) {
    console.log('🎯 Groups Create Enhanced: Container ready, initializing React app...')
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

    try {
      const root = createRoot(container)
      root.render(<GroupsCreateApp csrfToken={csrfToken} />)
      console.log('✅ Groups Create Enhanced: React app rendered successfully!')
      console.log('🎧 Groups Create Enhanced: Listening for file selection events...')
    } catch (error) {
      console.error('💥 Groups Create Enhanced: Error rendering React app:', error)
    }
  } else {
    console.error('❌ Groups Create Enhanced: Container not found!')
  }
})

export default GroupsCreateApp
import * as React from "react"
import { createRoot } from "react-dom/client"
import { EnhancedCsvUpload } from "./components/groups/EnhancedCsvUpload"

// CSS imports are handled by Laravel/Vite

interface GroupsCreateAppProps {
  csrfToken: string
  uploadRoute: string
}

function GroupsCreateApp({ csrfToken, uploadRoute }: GroupsCreateAppProps) {
  const [csvFile, setCsvFile] = React.useState<File | null>(null)
  const [csvMapping, setCsvMapping] = React.useState<Record<string, string>>({})

  const handleFileProcessed = (file: File, mapping: Record<string, string>) => {
    setCsvFile(file)
    setCsvMapping(mapping)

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

      // Update the hidden file input to trigger Laravel validation
      const hiddenInput = form.querySelector('input[name="contact_csv"]') as HTMLInputElement
      if (hiddenInput) {
        // Create a new file list with our file
        const dt = new DataTransfer()
        dt.items.add(file)
        hiddenInput.files = dt.files
        console.log('File transferred to hidden input:', file.name, 'Size:', file.size)
        console.log('Mapping data:', JSON.stringify(mapping))
      } else {
        console.error('Hidden input not found!')
      }
    }
  }

  return (
    <div className="enhanced-csv-upload-container">
      <EnhancedCsvUpload
        onFileProcessed={handleFileProcessed}
        className="w-full"
      />
    </div>
  )
}

// Initialize the app when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
  console.log('Groups Create: DOM loaded, looking for container...')
  const container = document.getElementById('enhanced-csv-upload-root')
  if (container) {
    console.log('Groups Create: Container found, initializing React app...')
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const uploadRoute = container.dataset.uploadRoute || ''

    try {
      const root = createRoot(container)
      root.render(<GroupsCreateApp csrfToken={csrfToken} uploadRoute={uploadRoute} />)
      console.log('Groups Create: React app rendered successfully')
    } catch (error) {
      console.error('Groups Create: Error rendering React app:', error)
    }
  } else {
    console.error('Groups Create: Container not found!')
  }
})

export default GroupsCreateApp
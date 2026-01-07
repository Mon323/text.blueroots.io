import * as React from "react"
import { useState, useRef } from "react"
import { Upload, FileText, AlertCircle, CheckCircle2 } from "lucide-react"
import { CsvMappingDialog } from "./CsvMappingDialog"
import { Button } from "../ui/button"
import { Alert, AlertDescription } from "../ui/alert"

interface EnhancedCsvUploadProps {
  onFileProcessed: (file: File, mapping: Record<string, string>) => void
  className?: string
}

export function EnhancedCsvUpload({ onFileProcessed, className = '' }: EnhancedCsvUploadProps) {
  const [selectedFile, setSelectedFile] = useState<File | null>(null)
  const [showMappingDialog, setShowMappingDialog] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [isProcessed, setIsProcessed] = useState(false)
  const [mapping, setMapping] = useState<Record<string, string>>({})
  const fileInputRef = useRef<HTMLInputElement>(null)

  console.log('EnhancedCsvUpload: Component rendered')

  const handleFileSelect = (file: File) => {
    console.log('EnhancedCsvUpload: File selected:', file.name, file.type, file.size)
    // Validate file type - support CSV and Excel files
    const validTypes = [
      'text/csv',
      'application/vnd.ms-excel',
      'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ]
    const validExtensions = ['.csv', '.xls', '.xlsx']

    const isValidType = validTypes.includes(file.type) ||
      validExtensions.some(ext => file.name.toLowerCase().endsWith(ext))

    if (!isValidType) {
      setError('Please select a valid CSV or Excel file (.csv, .xls, .xlsx)')
      return
    }

    // Validate file size (max 10MB)
    const maxSize = 10 * 1024 * 1024 // 10MB
    if (file.size > maxSize) {
      setError('File size must be less than 10MB')
      return
    }

    setError(null)
    setSelectedFile(file)
    setIsProcessed(false)
    setShowMappingDialog(true)
  }

  const handleFileInputChange = (event: React.ChangeEvent<HTMLInputElement>) => {
    const file = event.target.files?.[0]
    if (file) {
      handleFileSelect(file)
    }
  }

  const handleDrop = (event: React.DragEvent<HTMLDivElement>) => {
    event.preventDefault()
    const file = event.dataTransfer.files[0]
    if (file) {
      handleFileSelect(file)
    }
  }

  const handleDragOver = (event: React.DragEvent<HTMLDivElement>) => {
    event.preventDefault()
  }

  const handleMappingComplete = (finalMapping: Record<string, string>) => {
    if (selectedFile) {
      setMapping(finalMapping)
      setIsProcessed(true)
      onFileProcessed(selectedFile, finalMapping)
    }
  }

  const resetUpload = () => {
    setSelectedFile(null)
    setIsProcessed(false)
    setMapping({})
    setError(null)
    if (fileInputRef.current) {
      fileInputRef.current.value = ''
    }
  }

  const openMappingDialog = () => {
    if (selectedFile) {
      setShowMappingDialog(true)
    }
  }

  return (
    <div className={className}>
      {/* File Upload Area */}
      <div
        className="group-file-upload"
        onDrop={handleDrop}
        onDragOver={handleDragOver}
      >
        <input
          ref={fileInputRef}
          type="file"
          className="group-file-input"
          name="react_file_upload"
          id="react_contact_csv"
          accept=".csv,.xls,.xlsx"
          onChange={handleFileInputChange}
        />
        <label className="group-file-label" htmlFor="react_contact_csv">
          <div className="group-file-drop-zone">
            {!selectedFile ? (
              <>
                <Upload className="group-upload-icon" />
                <span className="group-upload-text">Choose CSV or Excel file</span>
                <span className="group-upload-subtext">or drag and drop (.csv, .xls, .xlsx)</span>
              </>
            ) : isProcessed ? (
              <>
                <CheckCircle2 className="group-upload-icon text-green-600" />
                <span className="group-upload-text text-green-700">
                  {selectedFile.name}
                </span>
                <span className="group-upload-subtext text-green-600">
                  Mapped and ready for import ({(selectedFile.size / 1024).toFixed(1)} KB)
                </span>
              </>
            ) : (
              <>
                <FileText className="group-upload-icon text-blue-600" />
                <span className="group-upload-text text-blue-700">
                  {selectedFile.name}
                </span>
                <span className="group-upload-subtext text-blue-600">
                  Ready for column mapping ({(selectedFile.size / 1024).toFixed(1)} KB)
                </span>
              </>
            )}
          </div>
        </label>
      </div>

      {/* Error Display */}
      {error && (
        <Alert variant="destructive" className="mt-3">
          <AlertCircle className="h-4 w-4" />
          <AlertDescription>{error}</AlertDescription>
        </Alert>
      )}

      {/* File Actions */}
      {selectedFile && (
        <div className="mt-4 flex gap-2 flex-wrap">
          {!isProcessed && (
            <Button
              onClick={openMappingDialog}
              className="bg-blue-600 hover:bg-blue-700"
              size="sm"
            >
              <FileText className="h-4 w-4 mr-2" />
              Map Columns
            </Button>
          )}

          {isProcessed && (
            <Button
              onClick={openMappingDialog}
              variant="outline"
              size="sm"
            >
              <FileText className="h-4 w-4 mr-2" />
              Edit Mapping
            </Button>
          )}

          <Button
            onClick={resetUpload}
            variant="outline"
            size="sm"
          >
            Remove File
          </Button>
        </div>
      )}

      {/* Mapping Summary */}
      {isProcessed && Object.keys(mapping).length > 0 && (
        <div className="mt-4 p-3 bg-green-50 border border-green-200 rounded-lg">
          <div className="flex items-start gap-2">
            <CheckCircle2 className="h-4 w-4 text-green-600 mt-0.5 flex-shrink-0" />
            <div className="flex-1">
              <div className="font-medium text-green-800 text-sm">
                Column Mapping Configured
              </div>
              <div className="text-green-700 text-xs mt-1">
                {Object.entries(mapping).map(([csvColumn, systemField]) => (
                  <span key={csvColumn} className="inline-block mr-3 mb-1">
                    "{csvColumn}" → {systemField}
                  </span>
                ))}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Help Text */}
      <div className="group-help-section mt-3">
        <FileText className="group-help-icon" />
        <p className="group-help-text">
          Upload a CSV or Excel file (.csv, .xls, .xlsx) with contact information. You'll be able to map your file's columns to our system fields.
          {!selectedFile && (
            <>
              {' '}Make sure to include a phone number column for successful import.
            </>
          )}
        </p>
      </div>

      {/* Sample CSV Link */}
      <a
        target="_blank"
        href="/download/sample/group"
        className="group-sample-link mt-2 inline-flex"
      >
        <Upload className="h-4 w-4" />
        Download Sample CSV
      </a>

      {/* CSV Mapping Dialog */}
      <CsvMappingDialog
        isOpen={showMappingDialog}
        onOpenChange={setShowMappingDialog}
        file={selectedFile}
        onMappingComplete={handleMappingComplete}
      />
    </div>
  )
}
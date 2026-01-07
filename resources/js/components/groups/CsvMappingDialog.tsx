import * as React from "react"
import { useState, useEffect } from "react"
import { Upload, FileText, CheckCircle2, AlertCircle, ArrowRight, Download } from "lucide-react"
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogDescription, DialogFooter } from "../ui/dialog"
import { Button } from "../ui/button"
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "../ui/select"
import { Badge } from "../ui/badge"
import { Alert, AlertDescription } from "../ui/alert"

interface CsvHeader {
  original: string
  mapped?: string
  index: number
  sampleData?: string[]
}

interface CsvMappingDialogProps {
  isOpen: boolean
  onOpenChange: (open: boolean) => void
  file: File | null
  onMappingComplete: (mapping: Record<string, string>) => void
}

// System expected fields
const SYSTEM_FIELDS = [
  { value: 'number', label: '📱 Phone Number', required: true, description: 'Contact phone number (required)' },
  { value: 'country_code', label: '🌍 Country Code', required: false, description: 'Country code (e.g., +1, +44)' },
  { value: 'first_name', label: '👤 First Name', required: false, description: 'Contact first name' },
  { value: 'last_name', label: '👤 Last Name', required: false, description: 'Contact last name' },
  { value: 'email', label: '📧 Email', required: false, description: 'Email address' },
  { value: 'company', label: '🏢 Company', required: false, description: 'Company name' },
  { value: 'address', label: '🏠 Address', required: false, description: 'Street address' },
  { value: 'city', label: '🏙️ City', required: false, description: 'City name' },
  { value: 'state', label: '📍 State', required: false, description: 'State or province' },
  { value: 'zip_code', label: '📮 ZIP Code', required: false, description: 'Postal/ZIP code' },
  { value: 'note', label: '📝 Note', required: false, description: 'Additional notes' },
  { value: 'skip', label: '⏭️ Skip this column', required: false, description: 'Ignore this column during import' }
]

export function CsvMappingDialog({ isOpen, onOpenChange, file, onMappingComplete }: CsvMappingDialogProps) {
  const [csvHeaders, setCsvHeaders] = useState<CsvHeader[]>([])
  const [mapping, setMapping] = useState<Record<string, string>>({})
  const [isLoading, setIsLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [previewData, setPreviewData] = useState<string[][]>([])

  // Parse CSV file when file changes
  useEffect(() => {
    if (file && isOpen) {
      parseCSVFile(file)
    }
  }, [file, isOpen])

  const parseCSVFile = async (file: File) => {
    setIsLoading(true)
    setError(null)

    try {
      const text = await file.text()
      const lines = text.split('\n').filter(line => line.trim())

      if (lines.length === 0) {
        throw new Error('CSV file appears to be empty')
      }

      // Parse header row
      const headerLine = lines[0]
      const headers = parseCSVLine(headerLine)

      // Parse preview data (first 3 rows)
      const preview: string[][] = []
      for (let i = 1; i < Math.min(4, lines.length); i++) {
        preview.push(parseCSVLine(lines[i]))
      }

      setPreviewData(preview)

      // Create header objects with sample data
      const csvHeaderObjects: CsvHeader[] = headers.map((header, index) => ({
        original: header.trim(),
        index,
        sampleData: preview.map(row => row[index] || '').filter(cell => cell.trim())
      }))

      setCsvHeaders(csvHeaderObjects)

      // Auto-map obvious matches
      const autoMapping: Record<string, string> = {}
      csvHeaderObjects.forEach(header => {
        const normalizedHeader = header.original.toLowerCase().replace(/[^a-z0-9]/g, '')

        // Auto-mapping logic
        if (['number', 'phone', 'phonenumber', 'mobile', 'cell', 'telephone'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'number'
        } else if (['firstname', 'fname', 'first'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'first_name'
        } else if (['lastname', 'lname', 'last', 'surname'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'last_name'
        } else if (['email', 'emailaddress', 'mail'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'email'
        } else if (['company', 'organization', 'org', 'business'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'company'
        } else if (['address', 'street', 'addr'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'address'
        } else if (['city', 'town'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'city'
        } else if (['state', 'province', 'region'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'state'
        } else if (['zip', 'zipcode', 'postal', 'postcode'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'zip_code'
        } else if (['country', 'countrycode', 'cc'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'country_code'
        } else if (['note', 'notes', 'comment', 'comments'].includes(normalizedHeader)) {
          autoMapping[header.original] = 'note'
        }
      })

      setMapping(autoMapping)

    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to parse CSV file')
    } finally {
      setIsLoading(false)
    }
  }

  const parseCSVLine = (line: string): string[] => {
    const result: string[] = []
    let current = ''
    let inQuotes = false

    for (let i = 0; i < line.length; i++) {
      const char = line[i]

      if (char === '"') {
        inQuotes = !inQuotes
      } else if (char === ',' && !inQuotes) {
        result.push(current.trim())
        current = ''
      } else {
        current += char
      }
    }

    result.push(current.trim())
    return result.map(cell => cell.replace(/^"|"$/g, '')) // Remove surrounding quotes
  }

  const handleMappingChange = (csvHeader: string, systemField: string) => {
    setMapping(prev => ({
      ...prev,
      [csvHeader]: systemField
    }))
  }

  const validateMapping = (): string[] => {
    const errors: string[] = []
    const requiredFields = SYSTEM_FIELDS.filter(field => field.required)

    // Check if required fields are mapped
    const mappedValues = Object.values(mapping)
    for (const field of requiredFields) {
      if (!mappedValues.includes(field.value)) {
        errors.push(`Required field "${field.label}" must be mapped`)
      }
    }

    // Check for duplicate mappings (excluding 'skip')
    const nonSkipMappings = Object.values(mapping).filter(value => value !== 'skip')
    const duplicates = nonSkipMappings.filter((value, index) => nonSkipMappings.indexOf(value) !== index)
    if (duplicates.length > 0) {
      errors.push(`Multiple columns cannot be mapped to the same field: ${duplicates.join(', ')}`)
    }

    return errors
  }

  const handleConfirm = () => {
    const errors = validateMapping()
    if (errors.length > 0) {
      setError(errors.join('. '))
      return
    }

    // Filter out skip mappings and return the mapping
    const finalMapping = Object.fromEntries(
      Object.entries(mapping).filter(([_, value]) => value !== 'skip')
    )

    onMappingComplete(finalMapping)
    onOpenChange(false)
  }

  const getMappingStats = () => {
    const mapped = Object.values(mapping).filter(value => value && value !== 'skip').length
    const total = csvHeaders.length
    const required = SYSTEM_FIELDS.filter(field => field.required && Object.values(mapping).includes(field.value)).length
    const totalRequired = SYSTEM_FIELDS.filter(field => field.required).length

    return { mapped, total, required, totalRequired }
  }

  const stats = getMappingStats()
  const errors = validateMapping()

  if (!isOpen) return null

  return (
    <Dialog open={isOpen} onOpenChange={onOpenChange}>
      <DialogContent className="max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">
        <DialogHeader>
          <DialogTitle className="flex items-center gap-2">
            <FileText className="h-5 w-5" />
            Map CSV Columns
          </DialogTitle>
          <DialogDescription>
            Map your CSV columns to our system fields. Required fields must be mapped to proceed.
          </DialogDescription>
        </DialogHeader>

        {isLoading && (
          <div className="flex items-center justify-center py-8">
            <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-blue-600"></div>
            <span className="ml-2">Analyzing CSV file...</span>
          </div>
        )}

        {error && (
          <Alert variant="destructive">
            <AlertCircle className="h-4 w-4" />
            <AlertDescription>{error}</AlertDescription>
          </Alert>
        )}

        {!isLoading && csvHeaders.length > 0 && (
          <div className="flex-1 overflow-hidden flex flex-col">
            {/* Mapping Stats */}
            <div className="flex gap-4 mb-4 p-3 bg-gray-50 rounded-lg">
              <Badge variant={stats.mapped === stats.total ? "default" : "secondary"}>
                {stats.mapped}/{stats.total} columns mapped
              </Badge>
              <Badge variant={stats.required === stats.totalRequired ? "default" : "destructive"}>
                {stats.required}/{stats.totalRequired} required fields
              </Badge>
              {file && (
                <Badge variant="outline">
                  📄 {file.name} ({Math.round(file.size / 1024)}KB)
                </Badge>
              )}
            </div>

            {/* Mapping Interface */}
            <div className="flex-1 overflow-y-auto space-y-3">
              {csvHeaders.map((header) => (
                <div
                  key={header.index}
                  className="border rounded-lg p-4 bg-white hover:bg-gray-50 transition-colors"
                >
                  <div className="flex items-start gap-4">
                    {/* CSV Column Info */}
                    <div className="flex-1 min-w-0">
                      <div className="font-medium text-gray-900 mb-1">
                        Column {header.index + 1}: "{header.original}"
                      </div>
                      {header.sampleData && header.sampleData.length > 0 && (
                        <div className="text-sm text-gray-600">
                          <span className="font-medium">Sample data:</span>
                          <div className="mt-1">
                            {header.sampleData.slice(0, 3).map((sample, idx) => (
                              <span
                                key={idx}
                                className="inline-block bg-gray-100 px-2 py-1 rounded text-xs mr-2 mb-1"
                              >
                                {sample || '(empty)'}
                              </span>
                            ))}
                            {header.sampleData.length > 3 && (
                              <span className="text-xs text-gray-500">
                                +{header.sampleData.length - 3} more...
                              </span>
                            )}
                          </div>
                        </div>
                      )}
                    </div>

                    {/* Arrow */}
                    <div className="flex items-center">
                      <ArrowRight className="h-4 w-4 text-gray-400" />
                    </div>

                    {/* System Field Mapping */}
                    <div className="flex-1">
                      <Select
                        value={mapping[header.original] || ''}
                        onValueChange={(value) => handleMappingChange(header.original, value)}
                      >
                        <SelectTrigger className="w-full">
                          <SelectValue placeholder="Select field to map to..." />
                        </SelectTrigger>
                        <SelectContent>
                          {SYSTEM_FIELDS.map((field) => (
                            <SelectItem key={field.value} value={field.value}>
                              <div className="flex items-center gap-2">
                                <span>{field.label}</span>
                                {field.required && (
                                  <Badge variant="destructive" className="text-xs">Required</Badge>
                                )}
                              </div>
                            </SelectItem>
                          ))}
                        </SelectContent>
                      </Select>

                      {/* Field Description */}
                      {mapping[header.original] && (
                        <div className="mt-1 text-xs text-gray-600">
                          {SYSTEM_FIELDS.find(f => f.value === mapping[header.original])?.description}
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              ))}
            </div>

            {/* Sample CSV Download Link */}
            <div className="mt-4 p-3 bg-blue-50 rounded-lg">
              <div className="flex items-center gap-2 text-sm text-blue-700">
                <Download className="h-4 w-4" />
                <span>Need help?</span>
                <a
                  href="/download/sample/group"
                  target="_blank"
                  className="font-medium underline hover:no-underline"
                >
                  Download our sample CSV format
                </a>
              </div>
            </div>
          </div>
        )}

        <DialogFooter className="flex-shrink-0">
          <Button
            variant="outline"
            onClick={() => onOpenChange(false)}
          >
            Cancel
          </Button>
          <Button
            onClick={handleConfirm}
            disabled={errors.length > 0 || isLoading}
            className="bg-blue-600 hover:bg-blue-700"
          >
            <CheckCircle2 className="h-4 w-4 mr-2" />
            Confirm Mapping & Import
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
  )
}
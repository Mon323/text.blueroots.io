import React, { useState } from 'react';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Button } from '@/components/ui/button';
import { ContactStats } from '../ContactStats';
import { Badge } from '@/components/ui/badge';
import { Upload, Users, Type } from 'lucide-react';
import type { CampaignFormData } from '../CampaignWizard';

interface RecipientsStepProps {
  data: CampaignFormData;
  onUpdate: (updates: Partial<CampaignFormData>) => void;
  onNext: () => void;
  onBack: () => void;
}

export function RecipientsStep({ data, onUpdate }: RecipientsStepProps) {
  const [isProcessing, setIsProcessing] = useState(false);
  const [fileSelected, setFileSelected] = useState(false);
  const [uploadValidated, setUploadValidated] = useState(false);
  const [importResults, setImportResults] = useState<any>(null);

  const handleNumbersChange = (pastedNumbers: string) => {
    onUpdate({ pastedNumbers });
    // Process numbers for validation
    processNumbers(pastedNumbers);
  };

  const processNumbers = (numbers: string) => {
    const lines = numbers.split('\n').filter(line => line.trim());
    const total = lines.length;
    const duplicates = 0; // Simplified for demo
    const invalid = 0;
    const optedOut = 0;
    const valid = total - duplicates - invalid - optedOut;

    onUpdate({
      contactStats: { total, valid, duplicates, invalid, optedOut }
    });
  };

  const handleFileSelect = (file: File) => {
    setFileSelected(true);
    setUploadValidated(false);
    setImportResults(null);
    onUpdate({ importedFile: file });
  };

  const handleCheckUpload = async () => {
    if (!data.importedFile) {
      alert('Please select a file first');
      return;
    }

    setIsProcessing(true);

    const formData = new FormData();
    formData.append('import_xls', data.importedFile);
    formData.append('_token', (window as any).campaignData.csrfToken);

    if (data.excludeOptOut) {
      formData.append('exclude_opt_out', '1');
    }

    try {
      const response = await fetch((window as any).campaignData.routes.checkDuplicates, {
        method: 'POST',
        body: formData
      });

      const result = await response.json();

      if (result.valid_count !== undefined) {
        setUploadValidated(true);
        setImportResults(result);
        onUpdate({
          contactStats: {
            total: result.total_count || 0,
            valid: result.valid_count || 0,
            duplicates: result.duplicate_count || 0,
            invalid: result.invalid_count || 0,
            optedOut: result.opted_out_count || 0
          }
        });
      }
    } catch (error) {
      console.error('Upload validation failed:', error);
      alert('Failed to validate upload. Please try again.');
    } finally {
      setIsProcessing(false);
    }
  };

  return (
    <div className="space-y-6">
      <Tabs value={data.recipientType} onValueChange={(value: any) => onUpdate({ recipientType: value })}>
        <TabsList className="grid w-full grid-cols-3">
          <TabsTrigger value="paste_number" className="flex items-center space-x-2">
            <Type className="w-4 h-4" />
            <span>Type Numbers</span>
          </TabsTrigger>
          <TabsTrigger value="group" className="flex items-center space-x-2">
            <Users className="w-4 h-4" />
            <span>Select Groups</span>
          </TabsTrigger>
          <TabsTrigger value="import_xls" className="flex items-center space-x-2">
            <Upload className="w-4 h-4" />
            <span>Import File</span>
          </TabsTrigger>
        </TabsList>

        <TabsContent value="paste_number" className="space-y-4">
          <div>
            <Label htmlFor="numbers">Phone Numbers</Label>
            <p className="text-sm text-gray-500 mt-1">Enter phone numbers, one per line</p>
          </div>
          <Textarea
            id="numbers"
            value={data.pastedNumbers}
            onChange={(e) => handleNumbersChange(e.target.value)}
            placeholder="Enter phone numbers (one per line)&#10;Example:&#10;+1-234-567-8900&#10;234-567-8901&#10;2345678902"
            className="min-h-32"
          />
        </TabsContent>

        <TabsContent value="group" className="space-y-4">
          <div>
            <Label>Contact Groups</Label>
            <p className="text-sm text-gray-500 mt-1">Select existing contact groups</p>
          </div>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {(window.campaignData?.groups || []).map((group: any) => (
              <Card key={group.id} className="cursor-pointer hover:shadow-md transition-shadow">
                <CardContent className="p-4">
                  <div className="flex items-center justify-between">
                    <div>
                      <h4 className="font-medium">{group.name}</h4>
                      <p className="text-sm text-gray-500">{group.contacts_count} contacts</p>
                    </div>
                    <Badge variant="outline">{group.contacts_count}</Badge>
                  </div>
                </CardContent>
              </Card>
            ))}
          </div>
        </TabsContent>

        <TabsContent value="import_xls" className="space-y-4">
          <div>
            <Label>Import Contacts File</Label>
            <p className="text-sm text-gray-500 mt-1">Upload CSV or Excel file with contacts</p>
          </div>

          {/* File Upload Section */}
          <div className="grid grid-cols-2 gap-4">
            <div>
              <input
                type="file"
                id="import-file"
                accept=".xlsx,.xls,.csv"
                onChange={(e) => {
                  const file = e.target.files?.[0];
                  if (file) handleFileSelect(file);
                }}
                className="w-full p-3 border-2 border-gray-300 rounded-lg file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
              />
            </div>
            <div>
              <Button
                onClick={handleCheckUpload}
                disabled={!fileSelected || isProcessing}
                className={`w-full ${uploadValidated ? 'bg-green-600 hover:bg-green-700' : 'bg-blue-600 hover:bg-blue-700'}`}
              >
                {isProcessing ? (
                  <>
                    <div className="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
                    Processing...
                  </>
                ) : uploadValidated ? (
                  <>
                    <svg className="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <polyline points="20,6 9,17 4,12"></polyline>
                    </svg>
                    Check Upload ✓
                  </>
                ) : (
                  'Check Upload'
                )}
              </Button>
            </div>
          </div>

          {/* File Upload Status */}
          {fileSelected && !uploadValidated && (
            <Card className="border-yellow-200 bg-yellow-50">
              <CardContent className="p-4">
                <div className="flex items-center space-x-2 text-yellow-700">
                  <svg className="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 15.5c-.77.833.192 2.5 1.732 2.5z" />
                  </svg>
                  <span className="font-medium">File selected - Click "Check Upload" to validate contacts</span>
                </div>
              </CardContent>
            </Card>
          )}

          {/* Upload Results */}
          {uploadValidated && importResults && (
            <Card className="border-green-200 bg-green-50">
              <CardContent className="p-4">
                <div className="grid grid-cols-3 gap-4 text-center">
                  <div>
                    <div className="text-2xl font-bold text-green-600">{importResults.valid_count || 0}</div>
                    <div className="text-sm text-green-700">Valid Contacts</div>
                  </div>
                  {importResults.duplicate_count > 0 && (
                    <div>
                      <div className="text-2xl font-bold text-yellow-600">{importResults.duplicate_count}</div>
                      <div className="text-sm text-yellow-700">Duplicates</div>
                    </div>
                  )}
                  {importResults.invalid_count > 0 && (
                    <div>
                      <div className="text-2xl font-bold text-red-600">{importResults.invalid_count}</div>
                      <div className="text-sm text-red-700">Invalid</div>
                    </div>
                  )}
                </div>
              </CardContent>
            </Card>
          )}

          {/* Opt-out Exclusion Checkbox */}
          <Card className="border-blue-200 bg-blue-50">
            <CardContent className="p-4">
              <div className="flex items-center space-x-2">
                <input
                  type="checkbox"
                  checked={data.excludeOptOut}
                  onChange={(e) => onUpdate({ excludeOptOut: e.target.checked })}
                  className="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded"
                />
                <label className="text-sm text-blue-700 font-medium">
                  Automatically exclude opt-out contacts
                </label>
              </div>
            </CardContent>
          </Card>
        </TabsContent>
      </Tabs>

      {data.contactStats.total > 0 && (
        <ContactStats {...data.contactStats} />
      )}
    </div>
  );
}
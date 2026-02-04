<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Imports\ContactsImport;
use App\Models\Contact;
use App\Models\ContactGroup;
use App\Models\Group;
use App\Models\KeywordContact;
use App\Models\Label;
use App\Models\OptOutNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Facades\Excel;
use App\Services\SmartImportService;

class ContactController extends Controller
{
    public function create()
    {
        // Billing restrictions removed - allow unlimited contact creation
        return view('customer.contacts.create');
    }

    public function index()
    {
        return view('customer.contacts.index');
    }

    public function indexRedesigned()
    {
        return view('customer.contacts.index-redesigned');
    }

    public function import_contacts()
    {
        // Billing restrictions removed - allow unlimited contact import
        return view('customer.contacts.import_create');
    }

    public function getAll()
    {
        $contacts = auth('customer')->user()->contacts()->select(['id', 'number', 'first_name', 'last_name', 'email', 'company', 'address', 'zip_code', 'city', 'state', 'note', 'contact_dial_code', 'unique_id']);
        return datatables()->of($contacts)
            ->addColumn('checkbox', function ($q) {
                return '<input type="checkbox" class="contact-checkbox" value="' . $q->id . '">';
            })
            ->addColumn('action', function ($q) {
                return "<a class='btn btn-sm btn-info' href='" . route('customer.contacts.edit', [$q->id]) . "' title='Edit'><i class='fa fa-pencil-alt'></i></a> &nbsp; &nbsp;" .
                        '<button class="btn btn-sm btn-danger" data-message="Are you sure you want to delete this number?"
                                        data-action=' . route('customer.contacts.destroy', [$q]) . '
                                        data-input={"_method":"delete"}
                                        data-toggle="modal" data-target="#modal-confirm" title="Delete"><i class="fa fa-trash"></i></button>';
            })
            ->addColumn('number', function ($q) {
                return $q->full_number;
            })
            ->addColumn('name', function ($q) {
                return $q->first_name . ' ' . $q->last_name;
            })
            ->addColumn('unique_id', function ($q) {
                return $q->unique_id ?? '';
            })
            ->rawColumns(['checkbox', 'action'])
            ->toJson();
    }

    public function store(Request $request)
    {
        $request->validate([
            'number' => 'required|regex:/^[0-9\-\+]{9,15}$/',
            'contact_dial_code' => 'required'
        ]);

        // Billing restrictions removed - allow unlimited contact creation

        $notification = auth('customer')->user()->settings()->where('name', 'email_notification')->first();
        $request['email_notification'] = isset($notification->value)?$notification->value:'';
        $request['number'] = getPhoneNumberWithoutDialCode($request->contact_dial_code.$request->number);
        $label = auth('customer')->user()->labels()->where('title', 'new')->first();
        if (!$label) {
            $label = new Label();
            $label->title = 'new';
            $label->status = 'active';
            $label->customer_id = auth('customer')->user()->id;
            $label->color = 'red';
            $label->save();
        }
        $request['label_id'] = $label->id;
        $request['number']=$request->number;
        auth('customer')->user()->contacts()->create($request->all());

        return back()->with('success', trans('customer.messages.contact_created'));
    }

    public function edit(Contact $contact)
    {
        $data['contact'] = $contact;
        return view('customer.contacts.edit', $data);
    }

    public function update(Contact $contact, Request $request)
    {
        $request->validate([
            'first_name' => 'required',
        ]);

        $notification = auth('customer')->user()->settings()->where('name', 'email_notification')->first();

        $valid_data = $request->only('first_name', 'last_name', 'email', 'company', 'forward_to', 'forward_to_dial_code', 'address', 'zip_code', 'city', 'state', 'note');
        $valid_data['email_notification'] = isset($notification->value)?$notification->value:'';

        //update the model
        $contact->update($valid_data);

        return back()->with('success',  trans('customer.messages.contact_updated'));
    }

    public function destroy(Contact $contact)
    {
        ContactGroup::where('contact_id', $contact->id)->delete();
        KeywordContact::where('contact_id', $contact->id)->delete();

        $contact->delete();
        return back()->with('success',  trans('customer.messages.contact_deleted'));
    }

    public function import_contacts_show(Request $request)
    {

        $request->validate([
            'import_contact_csv' => 'required|mimes:xlsx'
        ]);

        $import_contact_data = Excel::toArray(new class implements ToCollection,WithCustomCsvSettings {
            public function collection(\Illuminate\Support\Collection $rows)
            {
                return $rows;
            }
            public function getCsvSettings(): array
            {
                return [
                    'input_encoding' => 'ISO-8859-1'
                ];
            }
        }, $request->file('import_contact_csv')
        );
        $import_contact_contact_array = [];

        $importHeaders=$import_contact_data[0][0];
        $importHeaders = array_filter($importHeaders, function($value) {
            return !is_null($value);
        });
        $importHeaders = array_values($importHeaders);

        return response()->json(['status' => 'success', 'headers' => $importHeaders]);
    }

    public function import_contacts_store(Request $request)
    {

        if (env("APP_DEMO")){
            return redirect()->back()->withErrors(['msg' => trans('admin.app_demo_message')]);
        }
        $request->validate([
            'import_name' => 'required',
//            'import_contact_csv' => 'required|mimes:csv,txt'
        ]);
        DB::beginTransaction();

        try {
            $preGroup = auth('customer')->user()->groups()->where('name', $request->import_name)->first();
            if ($preGroup) return back()->withErrors(['msg' => "Import name already exists"]);

            $customRequestData = $request->only('country_code', 'number', 'first_name', 'last_name', 'email', 'address',
                'city', 'zip_code', 'company', 'note', 'add_default_country_code');

            $importContact = new Group();
            $importContact->customer_id = auth('customer')->id();
            $importContact->name = $request->import_name;
            $importContact->save();
            $imploded_header = implode(",", $request->input_headers);
            $all_headers = explode(",", $imploded_header);


            if ($request->paste_contacts) {
                $request_all_numbers = '';
                $seperate_type = 'comma';
                if ($request->seperate_type == 'semiclone') {
                    $request_all_numbers = explode(';', $request->paste_contacts);
                } else if ($request->seperate_type == 'bar') {
                    $request_all_numbers = explode('|', $request->paste_contacts);
                } else if ($request->seperate_type == 'tab') {
                    $request_all_numbers = explode('  ', $request->paste_contacts);
                } else if ($request->seperate_type == 'new_line') {
                    $request_all_numbers = explode('  ', $request->paste_contacts);
                } else if ($request->seperate_type == 'comma') {
                    $request_all_numbers = explode(',', $request->paste_contacts);
                }
                $request_all_contacts = array_unique($request_all_numbers);
                if (!is_array($request_all_contacts)) {
                    return back()->withErrors(['msg' => "Invalid Number Format"]);
                }
                $label = auth('customer')->user()->labels()->where('title', 'new')->first();
                if (!$label) {
                    $label = new Label();
                    $label->title = 'new';
                    $label->status = 'active';
                    $label->customer_id = auth('customer')->user()->id;
                    $label->color = 'red';
                    $label->save();
                }

                $genContactGroupData = [];
                foreach ($request_all_contacts as $request_all_contact) {
                    $contactData = [
                        'contact_dial_code' => getCountryDialCode($request_all_contact),
                        'number' => getPhoneNumberWithoutDialCode($request_all_contact),
                        'label_id' => $label->id
                    ];

                    $contact = auth('customer')->user()->contacts()->create($contactData);

                    $genContactGroupData[] = [
                        'customer_id' => auth('customer')->user()->id,
                        'group_id' => $importContact->id,
                        'contact_id' => $contact->id,
                        'created_at' => now(),
                        'updated_at' => now()
                    ];
                }
                ContactGroup::insert($genContactGroupData);
            }


            if ($request->hasFile('import_contact_csv')) {
                $data = $request->file('import_contact_csv');
                $fileName = $importContact->id . '.' . $data->getClientOriginalExtension();
                $data->move(public_path() . '/uploads', $fileName);
                $file_url = public_path() . '/uploads/' . $fileName;

                try {
                    (new ContactsImport($importContact->id, auth('customer')->user(), $grp_id = null, $customRequestData))->import($file_url);
                } catch (\Exception $ex) {
                    // Check if this is an OLE file format error
                    if (strpos($ex->getMessage(), 'OLE file') !== false ||
                        strpos($ex->getMessage(), 'not recognised') !== false) {

                        \Log::warning("ContactController: OLE file error detected, using CloudConvert", [
                            'file' => $fileName,
                            'error' => $ex->getMessage()
                        ]);

                        try {
                            // Use CloudConvert API to convert to CSV
                            $cloudConvert = new \App\Services\CloudConvertService();
                            $inputFormat = $data->getClientOriginalExtension();

                            $conversionResult = $cloudConvert->convertToCsv($file_url, $inputFormat);

                            if (!$conversionResult['success']) {
                                throw new \Exception($conversionResult['error'] ?? 'CloudConvert conversion failed');
                            }

                            $csvPath = $conversionResult['file_path'];

                            \Log::info("ContactController: CloudConvert conversion successful", [
                                'original' => $fileName,
                                'csv' => basename($csvPath),
                                'format' => $inputFormat
                            ]);

                            // Retry import with CSV file
                            (new ContactsImport($importContact->id, auth('customer')->user(), $grp_id = null, $customRequestData))->import($csvPath);

                            // Clean up original file
                            @unlink($file_url);

                        } catch (\Exception $conversionEx) {
                            DB::rollBack();
                            \Log::error("ContactController: CloudConvert conversion failed", [
                                'error' => $conversionEx->getMessage()
                            ]);
                            return redirect()->back()->withErrors([
                                'msg' => 'Error importing file: ' . $conversionEx->getMessage() .
                                        '. Please save your file as CSV format and try again.'
                            ]);
                        }
                    } else {
                        // Other errors
                        DB::rollBack();

                        if (isset($ex->validator)) {
                            return redirect()->back()->withErrors(['failed'=>$ex->validator->errors()]);
                        } else {
                            return redirect()->back()->withErrors(['msg' => $ex->getMessage()]);
                        }
                    }
                }
            }

            DB::commit();
            return back()->with('success', trans('customer.messages.import_contact_created'));
        }catch(\Exception $ex){
            DB::rollBack();
            return redirect()->back()->withErrors(['msg' => $ex->getMessage()]);
        }
    }

    public function search(Request $request)
    {
        $contacts = auth('customer')->user()->contacts();
        $contactsForCount=auth('customer')->user()->contacts();
        if ($request->ajax())
        {
            $page = $request->page;
            $resultCount = 25;

            $offset = ($page - 1) * $resultCount;

            if ($request->search) {
                $contacts->where('number', 'like', "%" . $request->search . "%")
                    ->orWhere('first_name', 'like', "%" . $request->search . "%")
                    ->orWhere('zip_code', 'like', "%" . $request->search . "%")
                    ->orWhere('address', 'like', "%" . $request->search . "%")
                    ->orWhere('last_name', 'like', "%" . $request->search . "%");

                $contactsForCount->where('number', 'like', "%" . $request->search . "%")
                    ->orWhere('first_name', 'like', "%" . $request->search . "%")
                    ->orWhere('zip_code', 'like', "%" . $request->search . "%")
                    ->orWhere('address', 'like', "%" . $request->search . "%")
                    ->orWhere('last_name', 'like', "%" . $request->search . "%");
            }

            $results=$contacts->skip($offset)->take($resultCount)->get();
            $count = $contactsForCount->count();
            $endCount = $offset + $resultCount;
            $morePages = $count > $endCount;
            $finalResults = [];
            foreach ($results as $contact) {
                $finalResults[] = [
                    'id' => $contact->id,
                    'text' => $contact->number.' '.($contact->first_name?'('.$contact->first_name.' '.$contact->last_name.')':'')
                ];
            }
            $results = array(
                "results" => $finalResults,
                "pagination" => array(
                    "more" => $morePages
                )
            );

            return response()->json($results);
        }
    }


    public function otpNumbers(){

        return view('customer.contacts.opt_out_number');
    }
    public function getAllOtpNumbers()
    {
        $numbers=OptOutNumber::where('customer_id', auth()->user('customer')->id)->pluck('contact_id');
        $contacts=auth()->user('customer')->contacts()->whereIn('id', $numbers);

        return datatables()->of($contacts)
            ->addColumn('number', function ($q) {
                return $q->full_number;
            })
            ->addColumn('name', function ($q) {
                return $q->first_name . ' ' . $q->last_name;
            })
            ->toJson();
    }

    public function exportOtpNumbers(){
        $numbers=OptOutNumber::where('customer_id', auth()->user('customer')->id)->pluck('contact_id');
        $contacts=auth()->user('customer')->contacts()->whereIn('id', $numbers)->get();
        if(count($contacts) <= 0){
            return redirect()->back()->withErrors(['failed'=>'No Data Available']);
        }

        $random=Str::random(4);
        $fileName = 'Opt-out-number'.$random.'.csv';
        $headers = array(
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$fileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        );
        $columns = array('contact_dial_code','number','first_name','last_name','email','address','city','state','zip_code','company','note');
        $callback = function() use($contacts, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            foreach ($contacts as $contact){
                $row['country_code']  =$contact->contact_dial_code;
                $row['number'] = $contact->number;
                $row['first_name']    = $contact->first_name;
                $row['last_name']    = $contact->last_name;
                $row['email']  = $contact->email;
                $row['address']  = $contact->address;
                $row['city']  = $contact->city;
                $row['state']  = $contact->state;
                $row['zip_code']  = $contact->zip_code;
                $row['company']  = $contact->company;
                $row['note']  = $contact->note;
                fputcsv($file, array($row['country_code'],$row['number'],$row['first_name'],$row['last_name'],$row['email'],$row['address'], $row['city'],
                    $row['state'],$row['zip_code'],$row['company'],$row['note']));
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }

    public function bulkDelete(Request $request)
    {
        if (env("APP_DEMO")){
            return response()->json(['success' => false, 'message' => trans('admin.app_demo_message')]);
        }

        $request->validate([
            'contact_ids' => 'required|array',
            'contact_ids.*' => 'integer|exists:contacts,id'
        ]);

        try {
            $contactIds = $request->contact_ids;
            $customer = auth('customer')->user();

            // Ensure contacts belong to the authenticated customer
            $contacts = $customer->contacts()->whereIn('id', $contactIds)->get();

            if ($contacts->count() !== count($contactIds)) {
                return response()->json(['success' => false, 'message' => 'Some contacts do not belong to you.']);
            }

            // Delete related records first
            ContactGroup::whereIn('contact_id', $contactIds)->delete();
            KeywordContact::whereIn('contact_id', $contactIds)->delete();

            // Delete the contacts
            $deletedCount = $customer->contacts()->whereIn('id', $contactIds)->delete();

            return response()->json([
                'success' => true,
                'message' => "Successfully deleted {$deletedCount} contact(s)."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while deleting contacts: ' . $e->getMessage()
            ]);
        }
    }

    public function deleteAll(Request $request)
    {
        if (env("APP_DEMO")){
            return response()->json(['success' => false, 'message' => trans('admin.app_demo_message')]);
        }

        try {
            $customer = auth('customer')->user();

            // Count total contacts first
            $totalContacts = $customer->contacts()->count();

            if ($totalContacts === 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'No contacts found to delete.'
                ]);
            }

            // Delete in chunks to avoid MySQL placeholder limit (65535)
            // Use chunks of 1000 for safe deletion
            $chunkSize = 1000;

            // Get contact IDs in chunks and delete related records
            $customer->contacts()->chunkById($chunkSize, function ($contacts) {
                $contactIds = $contacts->pluck('id')->toArray();

                // Delete related records in chunks
                ContactGroup::whereIn('contact_id', $contactIds)->delete();
                KeywordContact::whereIn('contact_id', $contactIds)->delete();
            });

            // Now delete all contacts (direct delete on the model relationship)
            $customer->contacts()->delete();

            return response()->json([
                'success' => true,
                'message' => "Successfully deleted all {$totalContacts} contact(s)."
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while deleting all contacts: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * Smart Import: Analyze uploaded file
     * Supports 200+ formats via CloudConvert + Pandas fuzzy matching
     */
    public function smartImportAnalyze(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|max:51200' // 50MB max
            ]);

            $smartImport = new SmartImportService();

            // Analyze only (no import yet)
            $result = $smartImport->analyzeOnly($request->file('file'));

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['error']
                ], 400);
            }

            // Return analysis for user review
            return response()->json([
                'success' => true,
                'data' => $result['data'],
                'message' => 'File analyzed successfully. Please review column mappings.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Analysis failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Smart Import: Import contacts with column mapping
     */
    public function smartImportExecute(Request $request)
    {
        try {
            $request->validate([
                'file' => 'required|file|max:51200', // 50MB max
                'phone_column' => 'required|string',
                'first_name_column' => 'nullable|string',
                'last_name_column' => 'nullable|string',
                'full_name_column' => 'nullable|string',
                'email_column' => 'nullable|string',
                'group_id' => 'nullable|exists:groups,id'
            ]);

            $smartImport = new SmartImportService();

            // Execute full import pipeline
            $result = $smartImport->import($request->file('file'), [
                'phone_column' => $request->phone_column,
                'first_name_column' => $request->first_name_column,
                'last_name_column' => $request->last_name_column,
                'full_name_column' => $request->full_name_column,
                'email_column' => $request->email_column,
            ]);

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['error'],
                    'stage' => $result['stage'] ?? 'unknown'
                ], 400);
            }

            // Import contacts into database
            $importedCount = 0;
            $skippedCount = 0;
            $groupId = $request->group_id;
            $customer = auth('customer')->user();

            foreach ($result['data']['contacts'] as $contactData) {
                try {
                    // Create or update contact
                    $contact = Contact::updateOrCreate(
                        [
                            'customer_id' => $customer->id,
                            'number' => $contactData['phone_number']
                        ],
                        [
                            'first_name' => $contactData['first_name'],
                            'last_name' => $contactData['last_name'],
                            'email' => $contactData['email'],
                            // Store custom fields in note for now
                            'note' => !empty($contactData['custom_fields'])
                                ? json_encode($contactData['custom_fields'])
                                : null
                        ]
                    );

                    // Add to group if specified
                    if ($groupId) {
                        ContactGroup::updateOrCreate([
                            'contact_id' => $contact->id,
                            'group_id' => $groupId
                        ]);
                    }

                    $importedCount++;

                } catch (\Exception $e) {
                    $skippedCount++;
                    \Log::warning('Smart Import: Failed to import contact', [
                        'phone' => $contactData['phone_number'],
                        'error' => $e->getMessage()
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'imported' => $importedCount,
                    'skipped' => $skippedCount,
                    'total_processed' => $result['data']['total_processed'],
                    'original_format' => $result['original_format']
                ],
                'message' => "Successfully imported {$importedCount} contacts"
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check if smart import services are available
     */
    public function smartImportStatus()
    {
        $smartImport = new SmartImportService();

        return response()->json([
            'success' => true,
            'data' => [
                'pandas_service_healthy' => $smartImport->isPandasServiceHealthy(),
                'cloudconvert_configured' => !empty(config('services.cloudconvert.api_key')),
                'supported_formats' => $smartImport->getSupportedFormats()
            ]
        ]);
    }

    /**
     * Get all phone numbers from a contact group (for suppression list feature)
     */
    public function getGroupNumbers($groupId)
    {
        $customer = auth('customer')->user();
        
        // Verify group belongs to customer
        $group = Group::where('id', $groupId)
            ->where('customer_id', $customer->id)
            ->first();
        
        if (!$group) {
            return response()->json([
                'success' => false,
                'message' => 'Group not found'
            ], 404);
        }
        
        // Get all contact numbers from this group
        $numbers = Contact::join('contact_groups', 'contacts.id', '=', 'contact_groups.contact_id')
            ->where('contact_groups.group_id', $groupId)
            ->where('contacts.customer_id', $customer->id)
            ->pluck('contacts.number')
            ->map(function($number) {
                // Normalize phone number
                return preg_replace('/[^0-9+]/', '', $number);
            })
            ->filter(function($number) {
                return strlen($number) >= 10;
            })
            ->values()
            ->toArray();
        
        return response()->json([
            'success' => true,
            'numbers' => $numbers,
            'count' => count($numbers),
            'group_name' => $group->name
        ]);
    }


}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DynamicGateway;
use App\Models\GatewayPrefill;
use App\Models\Number;
use App\Models\SenderId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GatewayController extends Controller
{
    /**
     * Allowed transformations for gateway configuration values.
     * Maps transformation names to their handlers.
     */
    protected $allowedTransformations = [
        'base64_encode' => 'transformBase64Encode',
    ];

    public function index()
    {
        return view('admin.gateway.index');
    }

    public function getAll(Request $request)
    {
        $gateways = DynamicGateway::orderByDesc('created_at');

        $gateways = $gateways->get();


        return datatables()->of($gateways)
            ->addColumn('name', function ($q) {
                return $q->name;
            })
            ->addColumn('status', function ($q) {
                $status = '';
                if ($q->status == 'active') {
                    $status = '<strong class="badge badge-success text-white">' . ucfirst($q->status) . '</strong>';
                } else {
                    $status = '<strong class="badge badge-danger text-white">' . ucfirst($q->status) . '</strong>';
                }
                return $status;
            })
            ->addColumn('weblink', function ($q) {
                $weblink = json_decode($q->weblink);
                return isset($weblink->url) ? $weblink->url : '';
            })
            ->addColumn('message_key', function ($q) {
                return $q->message_key;
            })
            ->addColumn('to_mobile_key', function ($q) {
                return $q->to_mobile_key;
            })
            ->addColumn('from_mobile_key', function ($q) {
                return $q->from_mobile_key;
            })
            ->addColumn('prefixes', function ($q) {
                return $q->getFormattedPrefixes();
            })
            ->addColumn('action', function ($q) {
                return '<a class="btn btn-sm custom-btn-sm btn-info edit text-left"
                                                   href="' . route('admin.gateway.edit', [$q->id]) . '">Edit</a>
                                                   <button class="btn btn-sm btn-danger text-white custom-btn-sm ml-2" data-message="' . trans('admin.message.gateway_delete_warn') . '"
                                                                    data-action=' . route('admin.gateway.destroy', [$q->id]) . '
                                                                    data-input={"_method":"delete"}
                                                                    data-toggle="modal" data-target="#modal-confirm">' . trans('customer.delete') . '</button>';
            })
            ->rawColumns(['action','status'])
            ->toJson();
    }

    public function create()
    {
        $data['gatewayPrefill'] = GatewayPrefill::pluck('name');
        $data['countries'] = $this->getCountryPrefixes();
        return view('admin.gateway.create', $data);
    }

    public function store(Request $request)
    {
        DB::beginTransaction();

        try {

            $request->validate([
                'name' => 'required|unique:dynamic_gateways',
                'weblink_value' => 'required',
                'message_key' => 'required',
                'to_mobile_key' => 'required',
                'from_mobile_key' => 'required',
            ]);

            $weblink = [
                'method' => $request->url_type,
                'url' => $request->weblink_value,
            ];

            $others = [];
            if ($request->key) {
                foreach ($request->key as $key => $keyVal) {
                    $others[$keyVal] = isset($request->value[$key]) ? $request->value[$key] : null;
                }
            }
            $headers = [];
            if ($request->header_key) {
                foreach ($request->header_key as $key => $keyVal) {
                    $headers[$keyVal] = isset($request->header_value[$key]) ? $request->header_value[$key] : null;
                }
            }

            $days = [];
            if ($request->offday) {
                foreach ($request->offday as $key => $day) {
                    $days[] = strtolower($day);
                }
            }
            $request['offdays'] = json_encode($days);

            // Handle prefixes
            $prefixes = [];
            $globalPrefix = $request->input('global_prefix', false);
            
            if (!$globalPrefix && $request->prefix_countries) {
                foreach ($request->prefix_countries as $key => $country) {
                    if (isset($request->prefix_codes[$key])) {
                        $prefixes[] = [
                            'country' => $country,
                            'code' => $request->prefix_codes[$key]
                        ];
                    }
                }
            }

            $gateway = new DynamicGateway();
            $gateway->admin_id = auth()->user()->id;
            $gateway->name = $request->name;
            $gateway->updated_from_gateway_prefill = 'false';
            $gateway->weblink = json_encode($weblink);
            $gateway->to_mobile_key = $request->to_mobile_key;
            $gateway->message_key = $request->message_key;
            $gateway->from_mobile_key = $request->from_mobile_key;
            $gateway->voice_sms_lang_key = $request->voice_sms_lang_key;
            $gateway->voice_sms_voice_key = $request->voice_sms_voice_key;
            $gateway->mms_mobile_key = $request->mms_mobile_key;
            $gateway->others = json_encode($others);
            $gateway->headers = json_encode($headers);
            $gateway->status = $request->status;
            $gateway->prefixes = json_encode($prefixes);
            $gateway->global_prefix = $globalPrefix;
//            Sending Settings
            $gateway->start_time = $request->start_time;
            $gateway->end_time = $request->end_time;
            $gateway->offdays = $request->offdays;
            $gateway->daily_limit = $request->daily_limit;
            $gateway->monthly_limit = $request->monthly_limit;
            $gateway->minute_limit = $request->minute_limit;
            $gateway->send_limit = $request->send_limit; //limit according to minute_limit
            $gateway->save();

            DB::commit();
            return redirect()->route('admin.gateway.index')->with('success', trans('admin.message.gateway_added'));
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect()->back()->withErrors(['error' => $ex->getMessage()])->withInput($request->all());
        }
    }

    public function edit(DynamicGateway $gateway)
    {
        $data['gateway'] = $gateway;
        
        // Handle weblink - could be JSON string or already decoded array/object
        $weblink = $gateway->weblink;
        if (is_string($weblink)) {
            $weblink = json_decode($weblink);
        } elseif (is_array($weblink)) {
            $weblink = (object) $weblink;
        }
        $data['method'] = (isset($weblink->method)) ? $weblink->method : 'post';
        $data['url'] = (isset($weblink->url)) ? $weblink->url : '';
        
        // Handle others - could be JSON string or already decoded array
        $others = $gateway->others;
        if (is_string($others) && !empty($others)) {
            $others = json_decode($others);
        } elseif (is_null($others) || (is_array($others) && empty($others))) {
            $others = '';
        }
        $data['others'] = $others;
        
        // Handle headers - could be JSON string or already decoded array
        $headers = $gateway->headers;
        if (is_string($headers) && !empty($headers)) {
            $headers = json_decode($headers);
        } elseif (is_null($headers) || (is_array($headers) && empty($headers))) {
            $headers = '';
        }
        $data['headers'] = $headers;
        
        // Handle offdays - could be JSON string or already decoded array
        $offdays = $gateway->offdays;
        if (is_string($offdays) && !empty($offdays)) {
            $offdays = json_decode($offdays);
        } elseif (is_null($offdays)) {
            $offdays = [];
        }
        $data['offdays'] = $offdays;
        
        // Handle prefixes - could be JSON string or already decoded array
        $prefixes = $gateway->prefixes;
        if (is_string($prefixes) && !empty($prefixes)) {
            $prefixes = json_decode($prefixes, true);
        } elseif (is_null($prefixes)) {
            $prefixes = [];
        }
        $data['prefixes'] = $prefixes;
        
        $data['global_prefix'] = $gateway->global_prefix ?? false;
        $data['countries'] = $this->getCountryPrefixes();
        
        return view('admin.gateway.edit', $data);
    }

    public function update(DynamicGateway $gateway, Request $request)
    {

        DB::beginTransaction();
        $pre_gateway=DynamicGateway::where('id',$gateway->id)->firstOrFail();

        try {
            if($pre_gateway->updated_from_gateway_prefill=='false') {
                if($pre_gateway->name !='Smpp') {
                    $request->validate([
                        'name' => 'required|unique:dynamic_gateways,name,' . $gateway->id,
                    ]);
                }
                $weblink = [
                    'method' => $request->url_type,
                    'url' => $request->weblink_value,
                ];
                $others = [];
                if ($request->key) {
                    foreach ($request->key as $key => $keyVal) {
                        $others[$keyVal] = isset($request->value[$key]) ? $request->value[$key] : null;
                    }
                }
                if ($request->new_key) {
                    foreach ($request->new_key as $key => $keyVal) {
                        $others[$keyVal] = isset($request->new_value[$key]) ? $request->new_value[$key] : null;
                    }
                }
                $headers = [];
                if ($request->header_key) {
                    foreach ($request->header_key as $key => $keyVal) {
                        $headers[$keyVal] = isset($request->header_value[$key]) ? $request->header_value[$key] : null;
                    }
                }
                if ($request->new_header_key) {
                    foreach ($request->new_header_key as $key => $keyVal) {
                        $headers[$keyVal] = isset($request->new_header_value[$key]) ? $request->new_header_value[$key] : null;
                    }
                }

                $to_mobile_key=$request->to_mobile_key;
                $message_key=$request->message_key;
                $from_mobile_key=$request->from_mobile_key;
                $mms_mobile_key=$request->mms_mobile_key;

            }else{
                if($pre_gateway->name !='Smpp') {
                    $request->validate([
                        'name' => 'required|unique:dynamic_gateways,name,' . $gateway->id
                    ]);
                }

                $to_mobile_key=$gateway->to_mobile_key;
                $message_key=$gateway->message_key;
                $from_mobile_key=$gateway->from_mobile_key;
                $mms_mobile_key=$gateway->mms_mobile_key;


                $gatewayPrefill = GatewayPrefill::whereId($gateway->gateway_prefill_id)->firstOrFail();
                $preFillData=$this->generatePrefillData($gatewayPrefill,$request->only(json_decode($gatewayPrefill->inputs)));
                $weblink=$preFillData->weblink;
                $others=$preFillData->others;
                $headers=$preFillData->headers;
                $gateway->inputs=json_encode($preFillData->inputs);
            }

            $days = [];
            if ($request->offday) {
                foreach ($request->offday as $key => $day) {
                    $days[] = strtolower($day);
                }
            }
            $request['offdays'] = json_encode($days);

            // Handle prefixes for update
            $prefixes = [];
            $globalPrefix = $request->input('global_prefix', false);
            
            if (!$globalPrefix && $request->prefix_countries) {
                foreach ($request->prefix_countries as $key => $country) {
                    if (isset($request->prefix_codes[$key])) {
                        $prefixes[] = [
                            'country' => $country,
                            'code' => $request->prefix_codes[$key]
                        ];
                    }
                }
            }

            if($pre_gateway->name !='Smpp') {
                $gateway->name = $request->name;
            }
            $gateway->weblink = json_encode($weblink);
            $gateway->to_mobile_key = $to_mobile_key;
            $gateway->message_key = $message_key;
            $gateway->from_mobile_key = $from_mobile_key;
            $gateway->mms_mobile_key = $mms_mobile_key;
            $gateway->voice_sms_lang_key = $request->voice_sms_lang_key;
            $gateway->voice_sms_voice_key = $request->voice_sms_voice_key;
            $gateway->others = json_encode($others);
            $gateway->headers = json_encode($headers);
            $gateway->updated_from_gateway_prefill = $request->gateway_prefill_enable;
            $gateway->status = $request->status;
            $gateway->prefixes = json_encode($prefixes);
            $gateway->global_prefix = $globalPrefix;
//            Sending Setting
            $gateway->start_time = $request->start_time;
            $gateway->end_time = $request->end_time;
            $gateway->offdays = $request->offdays;
            $gateway->daily_limit = $request->daily_limit;
            $gateway->monthly_limit = $request->monthly_limit;
            $gateway->minute_limit = $request->minute_limit;
            $gateway->send_limit = $request->send_limit;
            $gateway->save();

            DB::commit();
            return redirect()->route('admin.gateway.index')->with('success', trans('admin.message.gateway_update'));
        } catch (\Exception $ex) {
            DB::rollback();
            return redirect()->back()->withErrors(['error' => $ex->getMessage()]);
        }
    }

    public function destroy(DynamicGateway $gateway)
    {
        $numbers=Number::where('dynamic_gateway_id', $gateway->id)->count();
        $senderId=SenderId::where('dynamic_gateway_id', $gateway->id)->count();

        if($numbers > 0 || $senderId > 0){
            return redirect()->route('admin.gateway.index')->withErrors(['msg'=> trans('admin.message.gateway_userd')]);
        }
        $gateway->delete();
        return redirect()->route('admin.gateway.index')->with('success', trans('admin.message.gateway_delete'));
    }

    public function getPrefill(Request $request)
    {
        $prefill = GatewayPrefill::whereName($request->name)->first(['description', 'from_mobile_key', 'headers', 'inputs', 'message_key', 'mms_mobile_key', 'name', 'others', 'to_mobile_key', 'weblink']);
        if (!$prefill) {
            return response()->json(['status' => 'failed', 'message' => trans('admin.message.prefill_not_found')]);
        }

        return response()->json($prefill);
    }

    public function storePrefillGateway(Request $request)
    {
        $request->validate([
            'gateway' => 'required'
        ]);
        $gateway = GatewayPrefill::whereName($request->gateway)->firstOrFail();
        $preFillData=$this->generatePrefillData($gateway,$request->only(json_decode($gateway->inputs)));

        $dGateway = new DynamicGateway();
        $dGateway->admin_id = auth()->user()->id;
        $dGateway->gateway_prefill_id = $gateway->id;
        $dGateway->name = $gateway->name;
        $dGateway->weblink = json_encode(['method'=>$preFillData->weblink->method,'url'=>$preFillData->weblink->url]);
        $dGateway->to_mobile_key = $gateway->to_mobile_key;
        $dGateway->message_key = $gateway->message_key;
        $dGateway->from_mobile_key = $gateway->from_mobile_key;
        $dGateway->updated_from_gateway_prefill = 'true';
        $dGateway->mms_mobile_key = $gateway->mms_mobile_key;
        $dGateway->others = json_encode($preFillData->others);
        $dGateway->inputs = json_encode($preFillData->inputs);
        $dGateway->headers = json_encode($preFillData->headers);
        $dGateway->offdays = json_encode([]);
        $dGateway->save();

        return redirect()->route('admin.gateway.edit',[$dGateway])->with('success', trans('admin.message.gateway_added'));

    }

    /**
     * Apply a transformation to a value.
     *
     * @param string $transformation The transformation name (e.g., 'base64_encode')
     * @param string $value The value to transform
     * @return string The transformed value
     */
    private function applyTransformation($transformation, $value)
    {
        // Validate transformation is allowed
        if (!isset($this->allowedTransformations[$transformation])) {
            \Log::warning('Attempted to use unauthorized transformation', [
                'transformation' => $transformation,
                'allowed' => array_keys($this->allowedTransformations)
            ]);
            return $value; // Return unchanged if transformation not allowed
        }

        $handler = $this->allowedTransformations[$transformation];

        // Call the transformation handler
        return $this->$handler($value);
    }

    /**
     * Base64 encode transformation handler.
     * Used for Basic Authentication headers.
     *
     * @param string $value The value to encode
     * @return string The base64 encoded value
     */
    private function transformBase64Encode($value)
    {
        // Sanitize input to prevent injection
        // Allow only alphanumeric, colons, hyphens, underscores for credentials
        if (!preg_match('/^[a-zA-Z0-9:_\-]+$/', $value)) {
            \Log::warning('Invalid characters in base64_encode transformation', [
                'value' => $value
            ]);
            return base64_encode(''); // Return empty encode if invalid
        }

        return base64_encode($value);
    }

    /**
     * Process template string with transformations.
     * Handles patterns like [base64_encode(value)]
     *
     * @param string $template The template string
     * @return string The processed string
     */
    private function processTransformations($template)
    {
        // Pattern to match [function_name(parameter)]
        // More secure regex that validates structure
        $pattern = '/\[([a-z_]+)\(([^)]+)\)\]/';

        return preg_replace_callback($pattern, function ($matches) {
            $transformationName = $matches[1];
            $parameter = $matches[2];

            // Apply the transformation
            $result = $this->applyTransformation($transformationName, $parameter);

            return $result;
        }, $template);
    }

    private function generatePrefillData($gateway,$data){
        if (!$data) abort(404);
        /*
         * $data will be like ["tw_sid" => "qqqq","tw_token" => "aaaaaaa"]
        */
        $keysToCheck=[];
        foreach ($data as $key=>$value){
            $keysToCheck[]="{".$key."}";
        }
        $weblinkData=json_decode($gateway->weblink);
        if(!isset($weblinkData->url) || !isset($weblinkData->method)) abort(404);

        $weblink = Str::replace($keysToCheck, array_values($data), $weblinkData->url);

        $headers=[];
        $others=[];
        if($gateway->headers){
            foreach (json_decode($gateway->headers) as $key=>$header){
                // First replace template variables
                $replacedHeader = Str::replace($keysToCheck, array_values($data), $header);

                // Then process any transformations securely
                $replacedHeader = $this->processTransformations($replacedHeader);

                $headers[$key] = $replacedHeader;
            }
        }

        if($gateway->others){
            foreach (json_decode($gateway->others) as $key=>$other){
                // First replace template variables
                $replacedHeader = Str::replace($keysToCheck, array_values($data), $other);

                // Then process any transformations securely
                $replacedHeader = $this->processTransformations($replacedHeader);

                $others[$key] = $replacedHeader;
            }
        }
        $preFillData=[
            'weblink'=>[
                'method'=>$weblinkData->method,
                'url'=>$weblink,
            ],
            'others'=>$others,
            'inputs'=>$data,
            'headers'=>$headers
        ];
        return json_decode (json_encode ($preFillData), FALSE);
    }

    /**
     * Get list of countries with their phone number prefixes
     */
    private function getCountryPrefixes()
    {
        return [
            'United States' => '+1',
            'United Kingdom' => '+44',
            'Canada' => '+1',
            'Australia' => '+61',
            'Germany' => '+49',
            'France' => '+33',
            'Italy' => '+39',
            'Spain' => '+34',
            'Netherlands' => '+31',
            'Belgium' => '+32',
            'Switzerland' => '+41',
            'Austria' => '+43',
            'Sweden' => '+46',
            'Norway' => '+47',
            'Denmark' => '+45',
            'Finland' => '+358',
            'Poland' => '+48',
            'Czech Republic' => '+420',
            'Hungary' => '+36',
            'Romania' => '+40',
            'Bulgaria' => '+359',
            'Greece' => '+30',
            'Portugal' => '+351',
            'Ireland' => '+353',
            'Luxembourg' => '+352',
            'Malta' => '+356',
            'Cyprus' => '+357',
            'India' => '+91',
            'China' => '+86',
            'Japan' => '+81',
            'South Korea' => '+82',
            'Singapore' => '+65',
            'Thailand' => '+66',
            'Malaysia' => '+60',
            'Indonesia' => '+62',
            'Philippines' => '+63',
            'Vietnam' => '+84',
            'Bangladesh' => '+880',
            'Pakistan' => '+92',
            'Sri Lanka' => '+94',
            'Nepal' => '+977',
            'Myanmar' => '+95',
            'Cambodia' => '+855',
            'Laos' => '+856',
            'Brunei' => '+673',
            'Maldives' => '+960',
            'Brazil' => '+55',
            'Argentina' => '+54',
            'Chile' => '+56',
            'Colombia' => '+57',
            'Peru' => '+51',
            'Venezuela' => '+58',
            'Ecuador' => '+593',
            'Bolivia' => '+591',
            'Paraguay' => '+595',
            'Uruguay' => '+598',
            'Mexico' => '+52',
            'Nigeria' => '+234',
            'South Africa' => '+27',
            'Egypt' => '+20',
            'Kenya' => '+254',
            'Ghana' => '+233',
            'Morocco' => '+212',
            'Algeria' => '+213',
            'Tunisia' => '+216',
            'Libya' => '+218',
            'Ethiopia' => '+251',
            'Tanzania' => '+255',
            'Uganda' => '+256',
            'Rwanda' => '+250',
            'Cameroon' => '+237',
            'Ivory Coast' => '+225',
            'Senegal' => '+221',
            'Mali' => '+223',
            'Burkina Faso' => '+226',
            'Niger' => '+227',
            'Chad' => '+235',
            'Central African Republic' => '+236',
            'Democratic Republic of Congo' => '+243',
            'Republic of Congo' => '+242',
            'Gabon' => '+241',
            'Equatorial Guinea' => '+240',
            'Russia' => '+7',
            'Ukraine' => '+380',
            'Belarus' => '+375',
            'Moldova' => '+373',
            'Lithuania' => '+370',
            'Latvia' => '+371',
            'Estonia' => '+372',
            'Georgia' => '+995',
            'Armenia' => '+374',
            'Azerbaijan' => '+994',
            'Kazakhstan' => '+7',
            'Uzbekistan' => '+998',
            'Turkmenistan' => '+993',
            'Kyrgyzstan' => '+996',
            'Tajikistan' => '+992',
            'Mongolia' => '+976',
            'Israel' => '+972',
            'Palestine' => '+970',
            'Jordan' => '+962',
            'Lebanon' => '+961',
            'Syria' => '+963',
            'Iraq' => '+964',
            'Iran' => '+98',
            'Turkey' => '+90',
            'Saudi Arabia' => '+966',
            'United Arab Emirates' => '+971',
            'Kuwait' => '+965',
            'Qatar' => '+974',
            'Bahrain' => '+973',
            'Oman' => '+968',
            'Yemen' => '+967',
            'Afghanistan' => '+93',
        ];
    }
}

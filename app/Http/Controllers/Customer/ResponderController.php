<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Keyword;
use App\Models\KeywordGroup;
use App\Models\KeywordText;
use App\Models\Responder;
use App\Models\ResponderDetail;
use App\Models\SmsTemplate;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use App\Services\MmsFileProcessor;

class ResponderController extends Controller
{
    /**
     * Clear auto-reply cache for customer
     */
    protected function clearAutoReplyCache($customerId)
    {
        // Clear cache for both SMS and MMS message types
        Cache::forget("responders_{$customerId}_SMS");
        Cache::forget("responders_{$customerId}_sms");
        Cache::forget("responders_{$customerId}_MMS");
        Cache::forget("responders_{$customerId}_mms");

        Log::info('Auto-reply cache cleared for customer', [
            'customer_id' => $customerId,
            'reason' => 'Responder CRUD operation'
        ]);
    }

    public function index(){
        $data['groups'] = auth('customer')->user()->active_groups;
        return view('customer.responder.index', $data);
    }

    public function getAll(){
        $authUser = auth('customer')->user();
        $responders = $authUser->responders()->with('contactList');
        
        return datatables()->of($responders)
            ->addColumn('keywords', function($q){
                if($q->keywords) {
                    $keywords = explode(',', $q->keywords);
                    $badges = '';
                    foreach(array_slice($keywords, 0, 3) as $keyword) {
                        $badges .= '<span class="badge badge-primary mr-1">'.trim($keyword).'</span>';
                    }
                    if(count($keywords) > 3) {
                        $badges .= '<span class="badge badge-secondary">+'.(count($keywords)-3).' more</span>';
                    }
                    return $badges;
                }
                return '<span class="text-muted">No keywords</span>';
            })
            ->addColumn('auto_reply', function($q){
                if($q->auto_reply) {
                    $messageType = $q->message_type == 'mms' ? 
                        '<i class="fas fa-images text-info mr-1" title="MMS Message"></i>' : 
                        '<i class="fas fa-sms text-primary mr-1" title="SMS Message"></i>';
                    
                    $fileCount = '';
                    if($q->mms_files && is_array($q->mms_files)) {
                        $fileCount = ' <span class="badge badge-info badge-sm">'.count($q->mms_files).' files</span>';
                    }
                    
                    return '<div style="max-width: 200px;">'.
                           $messageType.
                           '<span title="'.htmlspecialchars($q->auto_reply).'">'.
                           htmlspecialchars(Str::limit($q->auto_reply, 40)).'</span>'.
                           $fileCount.'</div>';
                }
                return '<span class="text-muted">No auto reply</span>';
            })
            ->addColumn('contact_list', function($q){
                if($q->contact_list_id && $q->contactList) {
                    return '<span class="badge badge-info">'.$q->contactList->name.'</span>';
                }
                return '<span class="text-muted">None</span>';
            })
            ->addColumn('action', function($q){
                return '<button class="btn btn-sm btn-info edit-responder" data-id="'.$q->id.'" title="Edit">
                            <i class="fa fa-pencil-alt"></i>
                        </button> &nbsp; &nbsp;'.
                       '<button class="btn btn-sm btn-danger" data-message="Are you sure you want to delete this responder?"
                                        data-action=' . route('customer.responders.destroy', [$q]) . '
                                        data-input={"_method":"delete"}
                                        data-toggle="modal" data-target="#modal-confirm" title="Delete">
                            <i class="fa fa-trash"></i>
                        </button>';
            })
            ->addColumn('status', function($q){
                if($q->status == 'active'){
                    return '<span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i>Active</span>';
                } else {
                    return '<span class="badge badge-danger"><i class="fas fa-times-circle mr-1"></i>Inactive</span>';
                }
            })
            ->rawColumns(['keywords', 'auto_reply', 'contact_list', 'action', 'status'])
            ->toJson();
    }

    function generateChildLoop($all_responders){

        $html_data='';

       foreach ($all_responders as $key=>$s_responder){

           $style=$s_responder->style?$s_responder->style:"position:relative;left:0;top:0;";
           $templates='';
           if($s_responder->template && json_decode($s_responder->template)){
               $templates=SmsTemplate::whereIn('id', json_decode($s_responder->template))->pluck('title')->toArray();
               $templates=implode(',', $templates);
           }


           if($s_responder->parent_id){

                   $this->generateChildLoop($s_responder->responders);

               $html_data .= '<div class="draggable-item get_style_'.$s_responder->id.'" data-id="'.$s_responder->id.'" id="start_' . $s_responder->id . '" style='.$style.'>
                                            <div class="p-2">
                                                <div>
                                                <span class="box-element-title">
                                                    Node # <span class="node-counter">' . $s_responder->id . '</span>
                                                </span>

                                                    <span class="float-right box-element-icon-section">
                                                    <i class="fa fa-file d-none"></i>
                                                    <i data-detail-id="' . $s_responder->id . '" data-parent-node="' . $s_responder->parent_id . '"
                                                       class="fa fa-eye ml-1 preview_modal preview_element_' . $s_responder->id . '"></i>
                                                    <i class="fa fa-copy d-none ml-1"></i>

                                                    <i data-id="start_'.$s_responder->id.'" data-parent-node="' . $s_responder->parent_id . '"
                                                    data-parent-id="' . $s_responder->id . '" data-current-node="' . $s_responder->id . '" class="add_new_element fa fa-plus ml-1"></i>

                                                    <i  data-parent-node="' . $s_responder->parent_id . '" data-current-node="' . $s_responder->id . '"
                                                        data-detail-id="' . $s_responder->id . '" class="delete_element fa fa-trash ml-1"></i>
                                                </span>
                                                </div>
                                                <h6 class="mb-1 box-element-secondary-title d-none">
                                                    0 replied(2)
                                                </h6>
                                                <h6 class="mb-1 box-element-secondary-title d-none">
                                                    0 clicked(2)
                                                </h6>
                                                <h6 class="mb-1 box-element-secondary-title d-none">
                                                    0 listened(2)
                                                </h6>
                                                <h6 class="mb-1 box-element-secondary-title"><strong>Keyword</strong>:
                                                    <span class="keyword_section_' . $s_responder->id . '">'.$s_responder->keyword.'</span></h6>
                                                <h6 class="mb-1 box-element-secondary-title"><strong>Intend</strong>: <span class="show_intends_'.$s_responder->id.'">'.$templates.'</span></h6>
                                            </div>
                                            <div class="start_dot"><div class="dot-black"></div></div>
                                            <div class="end_dot"><div class="dot-black"></div></div>
                                        </div>';

           } else {
               $html_data .= '<div class="draggable-item get_style_'.$s_responder->id.'" data-id="'.$s_responder->id.'" id="start_' . $s_responder->id . '" style='.$style.'>
                                            <div class="p-2">
                                                <div>
                                                <span class="box-element-title">
                                                    Node # <span class="node-counter">' . $s_responder->id . '</span>
                                                </span>

                                                    <span class="float-right box-element-icon-section">
                                                    <i class="fa fa-file d-none"></i>
                                                    <i data-detail-id="' . $s_responder->id . '" data-parent-node="' . $s_responder->parent_id . '"
                                                       class="fa fa-eye ml-1 preview_modal preview_element_' . $s_responder->id . '"></i>
                                                    <i class="fa fa-copy d-none ml-1"></i>

                                                    <i data-id="start_'.$s_responder->id.'" data-parent-node="root"
                                                    data-parent-id="' . $s_responder->id . '" data-current-node="' . $s_responder->id . '" class="add_new_element fa fa-plus ml-1"></i>

                                                    <i  data-parent-node="' . $s_responder->parent_id . '" data-current-node="' . $s_responder->id . '"
                                                        data-detail-id="' . $s_responder->id . '" class="delete_element fa fa-trash ml-1"></i>
                                                </span>
                                                </div>
                                                <h6 class="mb-1 box-element-secondary-title d-none">
                                                    0 replied(2)
                                                </h6>
                                                <h6 class="mb-1 box-element-secondary-title d-none">
                                                    0 clicked(2)
                                                </h6>
                                                <h6 class="mb-1 box-element-secondary-title d-none">
                                                    0 listened(2)
                                                </h6>
                                                <h6 class="mb-1 box-element-secondary-title"><strong>Keyword</strong>:
                                                    <span class="keyword_section_' . $s_responder->id . '">'.$s_responder->keyword.'</span></h6>
                                                <h6 class="mb-1 box-element-secondary-title"><strong>Intend</strong>: <span class="show_intends_'.$s_responder->id.'">'.$templates.'</span></h6>
                                            </div>
                                            <div class="start_dot"><div class="dot-black"></div></div>
                                            <div class="end_dot"><div class="dot-black"></div></div>
                                        </div>';

           }
       }

       return $html_data;

    }



    public function create(){

        $data['contact_groups']=auth('customer')->user()->active_groups;

        return view('customer.responder.create', $data);
    }

    public function store(Request $request){
        $request->validate([
            'name'=>'required|string|max:255',
            'status'=>'required|in:active,inactive',
            'keywords'=>'required|string',
            'auto_reply'=>'nullable|string|max:1600',
            'contact_list'=>'nullable|exists:groups,id',
            'mms_files.*'=>'nullable|file|max:10240|mimes:jpeg,jpg,png,gif,bmp,webp,mp4,mov,avi,pdf,doc,docx'
        ]);

        $responder = new Responder();
        $responder->customer_id = auth('customer')->user()->id;
        $responder->name = $request->name;
        $responder->status = $request->status;
        $responder->keywords = $request->keywords;
        $responder->auto_reply = $request->auto_reply;
        $responder->contact_list_id = $request->contact_list;

        // Handle MMS file uploads
        $mmsFiles = [];
        $messageType = 'sms'; // Default to SMS

        if ($request->hasFile('mms_files')) {
            $messageType = 'mms'; // Switch to MMS if files are uploaded
            $fileProcessor = new MmsFileProcessor();
            
            foreach ($request->file('mms_files') as $file) {
                try {
                    $processedFile = $fileProcessor->processFile($file);
                    if ($processedFile && isset($processedFile['cdn_url'])) {
                        $mmsFiles[] = [
                            'url' => $processedFile['cdn_url'],
                            'original_name' => $file->getClientOriginalName(),
                            'size' => $file->getSize(),
                            'type' => $file->getMimeType()
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error('MMS file processing failed for auto responder: ' . $e->getMessage());
                    return redirect()->back()->withErrors(['mms_files' => 'Failed to process file: ' . $file->getClientOriginalName()]);
                }
            }
        }

        $responder->mms_files = !empty($mmsFiles) ? $mmsFiles : null;
        $responder->message_type = $messageType;
        $responder->save();

        // Clear auto-reply cache so new responder is immediately available
        $this->clearAutoReplyCache($responder->customer_id);

        return redirect()->route('customer.responders.index')->with('success', 'Auto responder created successfully!');
    }

    public function edit(Responder $responder)
    {
        $data['responder']=$responder;

        $data['contact_groups']=auth('customer')->user()->active_groups;

        $data['keyword_groups']=auth('customer')->user()->keyword_groups()->get();
       $return_html= $this->generateChildLoop($responder->details);

       $data['return_html']=$return_html;

        return view('customer.responder.create', $data);
    }

    public function show(Responder $responder)
    {
        // Check authorization
        if ($responder->customer_id !== auth('customer')->user()->id) {
            abort(403, 'Unauthorized access to responder');
        }

        // Return JSON for AJAX requests
        if (request()->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $responder->id,
                    'name' => $responder->name,
                    'status' => $responder->status,
                    'keywords' => $responder->keywords,
                    'auto_reply' => $responder->auto_reply,
                    'contact_list_id' => $responder->contact_list_id,
                    'mms_files' => $responder->mms_files,
                    'message_type' => $responder->message_type
                ]
            ]);
        }

        // Return view for regular requests
        return view('customer.responder.show', compact('responder'));
    }

    public function update(Request $request, Responder $responder)
    {
        // Check authorization
        if ($responder->customer_id !== auth('customer')->user()->id) {
            abort(403, 'Unauthorized access to responder');
        }

        $request->validate([
            'name'=>'required|string|max:255',
            'status'=>'required|in:active,inactive',
            'keywords'=>'required|string',
            'auto_reply'=>'nullable|string|max:1600',
            'contact_list'=>'nullable|exists:groups,id',
            'mms_files.*'=>'nullable|file|max:10240|mimes:jpeg,jpg,png,gif,bmp,webp,mp4,mov,avi,pdf,doc,docx'
        ]);

        $responder->name = $request->name;
        $responder->status = $request->status;
        $responder->keywords = $request->keywords;
        $responder->auto_reply = $request->auto_reply;
        $responder->contact_list_id = $request->contact_list;

        // Handle MMS file uploads
        $mmsFiles = [];
        $messageType = 'sms'; // Default to SMS

        if ($request->hasFile('mms_files')) {
            $messageType = 'mms'; // Switch to MMS if files are uploaded
            $fileProcessor = new MmsFileProcessor();

            foreach ($request->file('mms_files') as $file) {
                try {
                    $processedFile = $fileProcessor->processFile($file);
                    if ($processedFile && isset($processedFile['cdn_url'])) {
                        $mmsFiles[] = [
                            'url' => $processedFile['cdn_url'],
                            'original_name' => $file->getClientOriginalName(),
                            'size' => $file->getSize(),
                            'type' => $file->getMimeType()
                        ];
                    }
                } catch (\Exception $e) {
                    Log::error('MMS file processing failed for auto responder update: ' . $e->getMessage());
                    return redirect()->back()->withErrors(['mms_files' => 'Failed to process file: ' . $file->getClientOriginalName()]);
                }
            }
        }

        // Only update MMS files if new ones were uploaded
        if (!empty($mmsFiles)) {
            $responder->mms_files = $mmsFiles;
            $responder->message_type = $messageType;
        }

        $responder->save();

        // Clear auto-reply cache so updated responder is immediately available
        $this->clearAutoReplyCache($responder->customer_id);

        return redirect()->route('customer.responders.index')->with('success', 'Auto responder updated successfully!');
    }

    public function destroy(Responder $responder)
    {
        // Check authorization
        if ($responder->customer_id !== auth('customer')->user()->id) {
            abort(403, 'Unauthorized access to responder');
        }

        if ($responder->details) {
            ResponderDetail::where('responder_id', $responder->id)->delete();
        }

        // Store customer ID before deletion
        $customerId = $responder->customer_id;

        $responder->delete();

        // Clear auto-reply cache so deleted responder is immediately removed
        $this->clearAutoReplyCache($customerId);

        return redirect()->back()->with('success', 'Auto responder deleted successfully!');
    }


    public function redponder_detail(Request $request)
    {
        $responder_detail=ResponderDetail::where('responder_id', $request->responder_id)->where('id', $request->detail_id)->first();

        if(!$responder_detail){
            return response()->json(['status'=>'failed', 'message'=>'Invalid Request']);
        }

        return response()->json(['status'=>'success', 'data'=>$responder_detail]);

    }
    public function create_responder_details(Request $request)
    {

        $responder=Responder::where('customer_id', auth('customer')->user()->id)->where('id', $request->responder_id)->first();
        if(!$responder){
            return response()->json(['status'=>'failed', 'message'=>'Something went wrong, try again after sometimes']);
        }

        $responder_detail=new ResponderDetail();
        $responder_detail->responder_id=$responder->id;
        if($request->parent_id) {
            $responder_detail->parent_id=$request->parent_id;
        }
        $responder_detail->save();

        return response()->json(['status'=>'success', 'data'=>$responder_detail->id,'message'=>'Responder Successfully Updated']);
    }


    public function detail_store(Request $request)
    {

//        $validator = Validator::make($request->all(), [
//            'title' => 'required|unique:posts|max:255',
//            'body' => 'required',
//        ]);
//
//        if ($validator->fails()) {
//
//        }
        DB::beginTransaction();

        $responder_detail=ResponderDetail::where('responder_id', $request->responder_id)->where('id', $request->id)->first();
        if(!$responder_detail){
            return response()->json(['status'=>'failed', 'message'=>'Invalid Request']);
        }

        $responder_detail->group=$request->group_id;
        $responder_detail->keyword=$request->keywords;
        $responder_detail->template=$request->templates?json_encode($request->templates):null;
        $responder_detail->keyword_groups=$request->keyword_groups?json_encode($request->keyword_groups):null;
        $responder_detail->style=$request->style?json_encode($request->style):null;
        $responder_detail->save();

        if($request->keywords) {
            $responder_detail->keyword_texts()->delete();

            $keywords = explode(',', $request->keywords);
            if($keywords && is_array($keywords)) {
                foreach ($keywords as $keyword) {
                    $position = getTextPosition($keyword, '%');
                    $responder_kw_text = new KeywordText();
                    $responder_kw_text->customer_id = auth('customer')->user()->id;
                    $responder_kw_text->responder_detail_id = $responder_detail->id;
                    $responder_kw_text->key = $keyword;
                    $responder_kw_text->position = $position;
                    $responder_kw_text->save();
                }
            }
        }

        if($request->keyword_groups) {
            $keyword_groups = KeywordGroup::where('customer_id', auth('customer')->user()->id)->whereIn('name', $request->keyword_groups)->get();

            $keywordIds = [];
            foreach ($keyword_groups as $keyword_group) {
                if ($keyword_group->keyword_ids) {
                    foreach (json_decode($keyword_group->keyword_ids) as $ids) {
                        $keywordIds[] = $ids;
                    }
                }
            }
            $keywordIds = array_unique($keywordIds);
            $allKeywords = Keyword::where('customer_id', auth('customer')->user()->id)->whereIn('id', $keywordIds)->get();
            foreach ($allKeywords as $k_word) {

                $position = getTextPosition($k_word->word, '%');
                $responder_kw_text = new KeywordText();
                $responder_kw_text->customer_id = auth('customer')->user()->id;
                $responder_kw_text->responder_detail_id = $responder_detail->id;
                $responder_kw_text->key = $k_word->word;
                $responder_kw_text->position = $position ? $position : 'left';
                $responder_kw_text->save();

            }
        }

        DB::commit();
        return response()->json(['status'=>'success','data'=>$responder_detail]);

    }

    public function getTemplates(Request $request){

        $sms_templates=SmsTemplate::where('customer_id', auth('customer')->user()->id)->where('status', 'active')
            ->orderByDesc('created_at')->get();

        return response()->json(['status'=>'success', 'data'=>$sms_templates]);
    }

    public function saveTemplates(Request $request){

        try{
            $user = auth('customer')->user();

            $template =new SmsTemplate();
            $template->customer_id = $user->id;
            $template->title = $request->title;
            $template->status = 'active';
            $template->body = $request->body;
            $template->save();

            return response()->json(['status'=>'success', 'message'=>'Template Successfully Created']);

        }catch(\Exception $ex){
            return response()->json(['status'=>'failed', 'message'=>$ex->getMessage()]);
        }

    }



    public function delete_detail(Request $request)
    {
        $detail=ResponderDetail::where('id', $request->id)->first();
        if(!$detail){
            return response()->json(['status'=>'failed', 'message'=>'Invalid Response Detail']);
        }
        if($detail->responders){
            ResponderDetail::whereIn('id', $detail->responders->pluck('id'))->delete();
        }

        $detail->delete();

        return response()->json(['status'=>'success', 'message'=>'Response Detail Successfully Deleted']);

    }

}

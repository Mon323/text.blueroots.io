<?php

namespace App\Listeners;

use App\Events\SmsProcessed;
use App\Models\DynamicGateway;
use App\Models\MessageLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendSmsListener implements ShouldQueue
{
    use InteractsWithQueue;
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  \App\Events\SmsProcessed  $event
     * @return void
     */
    public function handle(SmsProcessed $event)
    {
      try{
          $val=[
              'language'=>'en',
              'voice_type'=>'men'
          ];


          $to=$event->to;
          $from=$event->from;
          $body=$event->body;

          $dynamicGateway = DynamicGateway::where('id', $event->dynamic_gateway_id)->first();

          if (!$dynamicGateway) {
              throw new \Exception('Invalid Gateway');
          }

          //Create / Update MessageLog
          if ($event->sms_type && $event->sms_type=='inbox') {
              $type = 'inbox';
          }else{
              $type = 'sent';
          }

          $event->message_log=MessageLog::updateOrCreate([
              'to'=>$to,
              'from'=>$from,
              'body'=>$body,
              'message_id'=>$event->message->message_id,
              'customer_id'=>$event->customer_id,
              'type'=>$type,
          ],['status'=>'succeed','queue_id'=>$event->message_id]);


          try {

            dd($dynamicGateway);

              $sendingUrl = json_decode($dynamicGateway->weblink)->url;
              $sendingUrlMethod = json_decode($dynamicGateway->weblink)->method;

              $parameters = [];
              if ($dynamicGateway->others) {
                  foreach (json_decode($dynamicGateway->others) as $key => $gt) {
                      $parameters[$key] = $gt;
                  }
              }
              $headers = [];
              if ($dynamicGateway->headers) {
                  foreach (json_decode($dynamicGateway->headers) as $key => $hd) {
                      $headers[$key] = $hd;
                  }
              }

              $templateBody = $body;
              //SMS Body
              $parameters[$dynamicGateway->message_key] = $templateBody;
              //From Number
              $parameters[$dynamicGateway->from_mobile_key] = $from;
              // To Number
              $parameters[$dynamicGateway->to_mobile_key] = $to;

              if($event->from_type && $event->from_type=='voicecall') {
                  $queue=$event->message;
                  $msg =$queue->message;
                  $voice_data = isset($msg->voice_obj) ? json_decode($msg->voice_obj) : '';
                  if (isset($dynamicGateway->voice_sms_lang_key) && isset($voice_data->language) && $voice_data->language && $dynamicGateway->voice_sms_lang_key) {
                      $parameters[$dynamicGateway->voice_sms_lang_key] = $voice_data->language;
                  }
                  if (isset($dynamicGateway->voice_sms_voice_key) && isset($voice_data->voice_type) && $voice_data->voice_type && $dynamicGateway->voice_sms_voice_key) {
                      $parameters[$dynamicGateway->voice_sms_voice_key] = $voice_data->voice_type;
                  }
              }


              if($event->from_type=='mms' || $event->from_type=='whatsapp') {
                  if (isset($dynamicGateway->mms_mobile_key) && isset($event->message->message_files) && $event->message->message_files) {
                      $newMessageFiles = json_decode($event->message->message_files);
                      array_walk($newMessageFiles, function (&$value, $index) {
                          $value = asset('uploads/' . $value);
                      });
                      // MMS File
                      $parameters[$dynamicGateway->mms_mobile_key] = $newMessageFiles;
                  }
              }

              $param_type='form_params';
              if($dynamicGateway->prefill && $dynamicGateway->prefill->name=='Plivo'){
                  $param_type='json';
              }else{
                  $param_type='form_params';
              }


              if($dynamicGateway->prefill && $dynamicGateway->prefill->name=='Call DXING TTS'){
                  $param_type='json';
                  //From Number
                  $parameters[$dynamicGateway->from_mobile_key] = str_replace('+','',$from);
              }

              if($dynamicGateway->prefill && $dynamicGateway->prefill->name=='Ejointech'){
                  $param_type='json';

                  $parameters['type']='send-sms';
                  $gen_task_parameters=[];
                  unset($parameters[$dynamicGateway->message_key]);
                  unset($parameters[$dynamicGateway->from_mobile_key]);
                  unset($parameters[$dynamicGateway->to_mobile_key]);
                  $gen_new_para=[];
                  if ($dynamicGateway->others) {
                      foreach (json_decode($dynamicGateway->others) as $key => $gt) {
                          unset($parameters[$key]);
                          $gen_new_para[$key]=$gt;
                      }
                  }
                  $sendingUrl = $sendingUrl . '?' . http_build_query($gen_new_para);

                  $gen_task_parameters[$dynamicGateway->message_key] = $templateBody;
                  $gen_task_parameters[$dynamicGateway->from_mobile_key] = str_replace('+','',$from);
                  $gen_task_parameters[$dynamicGateway->to_mobile_key] = $to;
                  $gen_task_parameters['tid']=$event->message->id;


                  $parameters['type']='send-sms';
                  $parameters['tasks']=[$gen_task_parameters];
                  $headers=[];
                  $headers['Content-Type']="application/json;charset=utf-8.";
              }


              if($event->message->from_type=='whatsapp' && $dynamicGateway->prefill && $dynamicGateway->prefill->name=='Twilio'){
                  $parameters[$dynamicGateway->to_mobile_key]='whatsapp:'.$to;
                  $parameters[$dynamicGateway->from_mobile_key]='whatsapp:'.$from;
              }

              if ($sendingUrlMethod == 'post') {
                  $sending_url = $sendingUrl;
                  $client = new \GuzzleHttp\Client(['verify' => false]);
                  $response = $client->post($sending_url, [
                      $param_type => $parameters,
                      'headers' => $headers,
                  ]);
                  $responseString = $response->getBody()->getContents();
                  Log::info($responseString);
              } else {
                  $sending_url = $sendingUrl . '?' . http_build_query($parameters);
                  $client = new \GuzzleHttp\Client(['verify' => false]);
                  $response = $client->get($sending_url, [
                      'headers' => $headers,
                  ]);
                  $responseString = $response->getBody()->getContents();
                   Log::info($responseString);
              }
              if($event->message){
                  $sms_queue=$event->message;
                  $sms_queue->delivered_at=now();
                  $sms_queue->save();
              }
              if($event->message_log){
                  $sms_log=$event->message_log;
                  $sms_log->updated_at=now();
                  if($dynamicGateway->prefill->name=='clicksend'){
                        $xml_file = simplexml_load_string($responseString);
                        $json = json_encode($xml_file );
                        $array = json_decode($json,TRUE);
                        if(isset($array['messages']) && isset($array['messages']['message']) && isset($array['messages']['message']['messageid'])) {
                            $sms_log->response_code=$array['messages']['message']['messageid'];
                        }
                  }
                  $sms_log->save();
              }
          } catch (\Exception $ex) {
              throw new \Exception($ex->getMessage());
          }
      }catch(\Exception $ex){
          \Log::info($ex->getMessage());
      }
    }
}

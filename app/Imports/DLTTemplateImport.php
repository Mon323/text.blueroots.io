<?php

namespace App\Imports;

use App\Models\DLTTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Maatwebsite\Excel\Concerns\ToCollection;
use Illuminate\Support\Collection;

class DLTTemplateImport implements ToCollection
{
    public $auth_user;
    public $custom_request_data;

    public function __construct($auth_user, $customRequestData)
    {
        $this->auth_user = $auth_user;
        $this->custom_request_data = $customRequestData;
    }

    /**
     * @param Collection $rows
     * @throws \Throwable
     */
    public function collection(Collection $rows)
    {
        DB::beginTransaction();

        try {
            $data = [];
            $custom_request_data = $this->custom_request_data;

            foreach ($rows as $i => $row) {
                if ($i == 0) {
                    continue;
                }

                $data[$i]['name'] = $row[isset($custom_request_data['name']) ? $custom_request_data['name'] : 0];
                $data[$i]['dlt_template_id'] = $row[isset($custom_request_data['dlt_template_id']) ? $custom_request_data['dlt_template_id'] : 1];
                $data[$i]['entity_id'] = $row[isset($custom_request_data['entity_id']) ? $custom_request_data['entity_id'] : 2];
                $data[$i]['category'] = $row[isset($custom_request_data['category']) ? $custom_request_data['category'] : 3];
                $data[$i]['message'] = $row[isset($custom_request_data['message']) ? $custom_request_data['message'] : 4] ?? '';
                $data[$i]['customer_id'] = $this->auth_user->id;
            }
            if ($data) {
                foreach (array_chunk($data, 1000) as $contactChunk) {
                    DLTTemplate::insert($contactChunk);
                }
            }

            DB::commit();
        } catch (\Exception $ex) {
            DB::rollBack();
            Log::error('Error importing row: ' . json_encode($rows) . ' - ' . $ex->getMessage());
            return null;
        }
    }

}

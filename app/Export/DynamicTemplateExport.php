<?php


// app/Exports/CallResponseExport.php

namespace App\Export;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use App\Models\CallResponse;

class DynamicTemplateExport implements FromCollection, WithHeadings
{
    private $fields;

    public function __construct($fields)
    {
        $this->fields=$fields;
    }

    public function collection()
    {

        $organizedData = [];

        return collect($organizedData);
    }

    public function headings(): array
    {
        $fields=$this->fields;

        $headers=[];
        foreach($fields as $field){
            $headers[]= $field;
        }

        return $headers;
    }
}

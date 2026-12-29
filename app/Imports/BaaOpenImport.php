<?php

namespace App\Imports;

use App\Models\BaaOpen;

class BaaOpenImport extends OpenPipelineImport
{
    protected function modelClass(): string
    {
        return BaaOpen::class;
    }

    protected function sheetName(): string
    {
        return 'List BAA Open';
    }
}

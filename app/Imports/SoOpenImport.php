<?php

namespace App\Imports;

use App\Models\SoOpen;

class SoOpenImport extends OpenPipelineImport
{
    protected function modelClass(): string
    {
        return SoOpen::class;
    }

    protected function sheetName(): string
    {
        return 'SO Open';
    }
}

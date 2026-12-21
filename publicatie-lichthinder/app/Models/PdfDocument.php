<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'path', 'thumbnail_path', 'page_names'])]
class PdfDocument extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Tabs entered by hand on the edit page: a list of ['title' => ..., 'page' => ...].
            'page_names' => 'array',
        ];
    }
}

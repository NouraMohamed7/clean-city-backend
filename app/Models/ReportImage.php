<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\Uploads;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportImage extends Model
{
    use HasFactory;

    protected $fillable = ['report_id', 'image_path', 'type'];

    /**
     * The stored path is what the database keeps; image_url is resolved against
     * whichever disk uploads live on, so the client does not need to know.
     */
    protected $appends = ['image_url'];

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class);
    }

    public function getImageUrlAttribute(): ?string
    {
        return Uploads::url($this->image_path);
    }
}
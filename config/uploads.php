<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Upload Disk
    |--------------------------------------------------------------------------
    |
    | Which filesystem disk user uploads (report photos) are written to and
    | read from. The default is the "public" local disk, so local development
    | keeps working exactly as before. On a host with an ephemeral filesystem
    | (Render, any container platform) set UPLOADS_DISK=s3 and fill in the
    | AWS_* variables in .env so uploads survive a restart or redeploy.
    |
    */

    'disk' => env('UPLOADS_DISK', 'public'),

    /*
    |--------------------------------------------------------------------------
    | Temporary URL Lifetime
    |--------------------------------------------------------------------------
    |
    | When uploads live on a private object-storage bucket, image URLs are
    | signed. This is how long a signed URL stays valid, in minutes.
    |
    */

    'temporary_url_minutes' => (int) env('UPLOADS_TEMP_URL_MINUTES', 360),

];

<?php

$disk = env('MEDIA_DISK', 'local');
if (! in_array($disk, ['local', 's3'], true)) {
    throw new RuntimeException('Pilih disk media privat local atau s3.');
}

return ['disk' => $disk, 'image_bytes' => (int) env('MEDIA_IMAGE_BYTES', 10485760), 'video_bytes' => (int) env('MEDIA_VIDEO_BYTES', 104857600), 'video_seconds' => (int) env('MEDIA_VIDEO_SECONDS', 60), 'quota_bytes' => (int) env('MEDIA_QUOTA_BYTES', 1073741824), 'max_assets' => (int) env('MEDIA_MAX_ASSETS', 100), 'categories' => ['kuliner', 'oleh-oleh', 'kerajinan', 'lainnya']];

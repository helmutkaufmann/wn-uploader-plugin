<?php
require __DIR__ . '/bootstrap.php';

use Illuminate\Http\UploadedFile;
use Mercator\Uploader\Controllers\FrontendRoutes;
use Mercator\Uploader\Models\UploadForm;

$dir = 'uploader-test-' . Str::random(8);
DB::beginTransaction();
try {
    $form = new UploadForm;
    $form->forceFill([
        'title' => 'Test', 'upload_dir' => $dir, 'allowed_types' => 'jpg,pdf,svg,html,php', 'max_file_size' => 1,
        'start_date' => now()->subDay(), 'end_date' => now()->addDay(), 'restricted' => false,
    ])->forceSave();

    $send = function (string $name, int $kb = 1, ?string $formId = null, ?string $content = null) use ($form) {
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, $content ?? str_repeat('a', $kb * 1024));
        $request = Request::create('/x', 'POST', [], [], ['file' => new UploadedFile($path, $name, null, null, true)]);
        app()->instance('request', $request);
        Request::clearResolvedInstances();
        return (new FrontendRoutes)->upload($formId ?? $form->form_id, 'none')->getStatusCode();
    };

    t('allowed file', $send('a.pdf') === 200);
    t('runnable types refused', $send('a.svg') === 415 && $send('a.HTML') === 415 && $send('a.php') === 415);
    $page = '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>';
    t('page disguised as a picture refused', $send('photo.jpg', 1, null, $page) === 415);
    Storage::disk('local')->put("media/$dir/old.jpg", $page);
    $old = Mercator\Uploader\Models\UploadedFile::create(['upload_form_id' => $form->id, 'disk' => 'local', 'path' => "media/$dir/old.jpg",
        'original_name' => 'old.jpg', 'mime_type' => 'text/html', 'size' => 10]);
    $served = (new FrontendRoutes)->media($form->form_id, $old->file_token, 'NONE');
    t('stored page is downloaded, not shown', $served->headers->get('Content-Type') === 'application/octet-stream'
        && str_starts_with((string) $served->headers->get('Content-Disposition'), 'attachment'));
    Storage::disk('local')->delete("media/$dir/old.jpg");

    t('unlisted type', $send('a.exe') === 415);
    t('too large', $send('b.pdf', 1100) === 413);
    t('unknown form', $send('a.pdf', 1, 'nosuchform00') === 404);

    $form->forceFill(['restricted' => true])->forceSave();
    t('restricted form needs a token', $send('a.pdf') === 403);

    $form->forceFill(['restricted' => false, 'end_date' => now()->subHour()])->forceSave();
    t('closed window', $send('a.pdf') === 403);

    $form->forceFill(['end_date' => now()->addDay()])->forceSave();
    config(['mercator.uploader::uploads_per_address' => 1]);
    t('too many uploads', $send('a.pdf') === 429);

    t('only the allowed file is on disk', count(Storage::disk('local')->files("media/$dir")) === 1);
} finally {
    DB::rollBack();
    Storage::disk('local')->deleteDirectory("media/$dir");
}
echo "$ok passed, $bad failed\n";

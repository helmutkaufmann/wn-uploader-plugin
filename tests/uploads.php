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

    $send = function (string $name, int $kb = 1, ?string $formId = null) use ($form) {
        $path = tempnam(sys_get_temp_dir(), 'up');
        file_put_contents($path, str_repeat('a', $kb * 1024));
        $request = Request::create('/x', 'POST', [], [], ['file' => new UploadedFile($path, $name, null, null, true)]);
        app()->instance('request', $request);
        Request::clearResolvedInstances();
        return (new FrontendRoutes)->upload($formId ?? $form->form_id, 'none')->getStatusCode();
    };

    t('allowed file', $send('a.pdf') === 200);
    t('runnable types refused', $send('a.svg') === 415 && $send('a.HTML') === 415 && $send('a.php') === 415);
    t('unlisted type', $send('a.exe') === 415);
    t('too large', $send('b.pdf', 1100) === 413);
    t('unknown form', $send('a.pdf', 1, 'nosuchform00') === 404);

    $form->forceFill(['restricted' => true])->forceSave();
    t('restricted form needs a token', $send('a.pdf') === 403);

    $form->forceFill(['restricted' => false, 'end_date' => now()->subHour()])->forceSave();
    t('closed window', $send('a.pdf') === 403);

    t('only the allowed file is on disk', count(Storage::disk('local')->files("media/$dir")) === 1);
} finally {
    DB::rollBack();
    Storage::disk('local')->deleteDirectory("media/$dir");
}
echo "$ok passed, $bad failed\n";

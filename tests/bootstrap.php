<?php
/*
 * Shared setup. These checks run against the local database inside a
 * transaction that is rolled back, and read the mail they send from Mailpit.
 */
chdir(dirname(__DIR__, 4));
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$mailer = config('mail.mailers.' . config('mail.default'), []);
if (!in_array($mailer['host'] ?? '', ['127.0.0.1', 'localhost']) || (int) ($mailer['port'] ?? 0) !== 1025) {
    exit("Refusing to run: mail does not go to a local Mailpit, so real people could be emailed.\n");
}

$ok = $bad = 0;
function t($name, $condition)
{
    global $ok, $bad;
    $condition ? $ok++ : $bad++;
    if (!$condition) {
        echo "FAIL $name\n";
    }
}

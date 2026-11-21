<?php

namespace App\Console\Commands;

use App\Services\BackupExporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupNightly extends Command
{
    /**
     * @var string
     */
    protected $signature = 'backup:nightly {--keep=14 : How many nightly backups to keep}';

    /**
     * @var string
     */
    protected $description = 'Write tonight\'s backup to storage and remove the oldest ones (spec section 10)';

    private const DIRECTORY = 'backups';

    private const PREFIX = 'thoth-backup-';

    /**
     * Writes the same JSON backup the settings page downloads, which the settings page can restore.
     */
    public function handle(BackupExporter $exporter): int
    {
        $keep = max(1, (int) $this->option('keep'));
        $disk = Storage::disk('local');
        $path = self::DIRECTORY.'/'.self::PREFIX.now()->toDateString().'.json';

        $disk->put($path, $exporter->toJson());

        $backups = collect($disk->files(self::DIRECTORY))
            ->filter(fn (string $file): bool => str_starts_with(basename($file), self::PREFIX))
            ->sort()
            ->values();

        $stale = $backups->slice(0, max(0, $backups->count() - $keep));
        $disk->delete($stale->all());

        $this->info("Wrote {$path}. Removed {$stale->count()} older backup(s), keeping {$keep}.");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\SyncAlert;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Sauvegarde compressée de la base (mysqldump / mariadb-dump, ou copie du fichier SQLite),
 * avec rotation. Les fichiers vidéo, volumineux, se sauvegardent au niveau du disque (Time Machine, rsync).
 */
class BackupCommand extends Command
{
    protected $signature = 'creatoros:backup';

    protected $description = 'Sauvegarde la base de données (avec rotation des anciennes sauvegardes)';

    public function handle(): int
    {
        $config = config('creatoros.backups');
        $disk = Storage::disk($config['disk']);
        $disk->makeDirectory($config['directory']);
        $connection = config('database.connections.'.config('database.default'));
        $file = $config['directory'].'/creatoros-'.now()->format('Y-m-d-His').'.sql.gz';

        try {
            $connection['driver'] === 'sqlite'
                ? $this->dumpSqlite($connection, $disk->path($file))
                : $this->dumpMysql($connection, $disk->path($file));
        } catch (\Throwable $exception) {
            @unlink($disk->path($file));
            Notification::send(User::query()->get(), new SyncAlert('Sauvegarde échouée', $exception->getMessage(), kind: 'backup'));
            $this->components->error('Sauvegarde échouée : '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->rotate($disk, $config['directory'], $config['keep']);
        $this->components->info('Sauvegarde créée : '.$file);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function dumpMysql(array $connection, string $path): void
    {
        $gzip = gzopen($path, 'wb6');

        $result = Process::timeout(1800)
            ->env(['MYSQL_PWD' => (string) $connection['password']])
            ->run([
                env('CREATOROS_DUMP_BINARY', 'mysqldump'),
                '--host='.$connection['host'],
                '--port='.$connection['port'],
                '--user='.$connection['username'],
                '--single-transaction',
                '--quick',
                '--routines',
                '--default-character-set=utf8mb4',
                $connection['database'],
            ], function (string $type, string $output) use ($gzip): void {
                if ($type === 'out') {
                    gzwrite($gzip, $output);
                }
            });

        gzclose($gzip);

        if ($result->failed()) {
            throw new \RuntimeException(trim($result->errorOutput()) ?: 'mysqldump a échoué (code '.$result->exitCode().').');
        }
    }

    /**
     * @param  array<string, mixed>  $connection
     */
    private function dumpSqlite(array $connection, string $path): void
    {
        $source = $connection['database'];

        if ($source === ':memory:' || ! is_file($source)) {
            throw new \RuntimeException('Base SQLite introuvable.');
        }

        file_put_contents($path, gzencode((string) file_get_contents($source), 6));
    }

    private function rotate(Filesystem $disk, string $directory, int $keep): void
    {
        collect($disk->files($directory))
            ->filter(fn (string $file): bool => str_starts_with(basename($file), 'creatoros-'))
            ->sortDesc()
            ->slice($keep)
            ->each(fn (string $file) => $disk->delete($file));
    }
}

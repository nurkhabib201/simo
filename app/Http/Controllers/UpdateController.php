<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
/**
 * Update Aplikasi dari GitHub (khusus Admin RO).
 * Repo publik nurkhabib201/simo, jadi git pull tanpa token/kredensial.
 * Update hanya jalan bila folder aplikasi adalah repo git dengan working
 * tree bersih; selain itu ditolak dengan penjelasan (tidak dipaksa).
 */
class UpdateController extends Controller {
    private string $repo = 'nurkhabib201/simo';
    public function index(Request $request) {
        $local = $this->localInfo();
        $remote = null; $remoteError = null; $updateAvailable = null;
        if ($request->boolean('check')) {
            [$remote, $remoteError] = $this->remoteInfo();
            if ($remote && $local['commit']) {
                $updateAvailable = !str_starts_with($remote['sha'], $local['commit'])
                    && !str_starts_with($local['commit'], $remote['sha_short']);
            }
            ActivityLog::record('update', $remote
                ? 'Cek update: lokal '.($local['commit'] ?? '-').', GitHub '.$remote['sha_short'].' — '.($updateAvailable ? 'ada update tersedia.' : 'sudah versi terbaru.')
                : 'Cek update gagal: '.$remoteError);
        }
        return view('settings.update', compact('local','remote','remoteError','updateAvailable') + ['repo'=>$this->repo]);
    }
    public function run(Request $request) {
        $request->validate(['confirm'=>'accepted'], ['confirm.accepted'=>'Centang konfirmasi backup dulu sebelum update.']);
        $local = $this->localInfo();
        if (!$local['is_git']) {
            return back()->withErrors(['update'=>'Folder aplikasi ini bukan repo git, jadi update otomatis tidak bisa jalan. Update manual: download ZIP terbaru dari GitHub lalu timpa file aplikasi (data & .env jangan ditimpa), lalu jalankan php artisan migrate --force.']);
        }
        if ($local['dirty']) {
            return back()->withErrors(['update'=>'Ada perubahan file lokal yang belum di-commit, update dibatalkan agar tidak menimpa perubahan Anda. Commit/stash dulu perubahan itu, atau update manual. File berubah: '.implode(', ', array_slice($local['dirty_files'],0,8))]);
        }
        $steps = [];
        foreach ([
            ['git','pull','origin','main'],
            [PHP_BINARY,'artisan','migrate','--force'],
            [PHP_BINARY,'artisan','optimize:clear'],
        ] as $cmd) {
            $result = Process::path(base_path())->timeout(300)->run($cmd);
            $steps[] = '$ '.implode(' ',$cmd)."\n".trim($result->output().$result->errorOutput());
            if (!$result->successful()) {
                ActivityLog::record('update', 'Update dari GitHub GAGAL pada langkah: '.implode(' ',$cmd));
                return back()->withErrors(['update'=>'Update gagal pada langkah: '.implode(' ',$cmd)])
                    ->with('update_output', implode("\n\n", $steps));
            }
        }
        $after = $this->localInfo();
        ActivityLog::record('update', 'Update aplikasi dari GitHub berhasil. Commit sekarang: '.($after['commit'] ?? '-').'.');
        return redirect()->route('settings.update', ['check'=>1])
            ->with('success', 'Update selesai. Aplikasi sekarang di commit '.($after['commit'] ?? '-').'.')
            ->with('update_output', implode("\n\n", $steps));
    }
    private function localInfo(): array {
        $isGit = is_dir(base_path('.git'));
        $commit = $branch = null; $dirtyFiles = [];
        if ($isGit) {
            $commit = trim(Process::path(base_path())->run(['git','rev-parse','--short','HEAD'])->output()) ?: null;
            $branch = trim(Process::path(base_path())->run(['git','rev-parse','--abbrev-ref','HEAD'])->output()) ?: null;
            $status = trim(Process::path(base_path())->run(['git','status','--porcelain'])->output());
            // File database sqlite lokal bukan perubahan kode; abaikan agar tidak memblokir update.
            $dirtyFiles = collect(explode("\n", $status))->filter()
                ->map(fn($l)=>trim(substr($l,3)))
                ->reject(fn($f)=>in_array($f, ['simo','database/database.sqlite']))
                ->values()->all();
        }
        return ['is_git'=>$isGit,'commit'=>$commit,'branch'=>$branch,
            'dirty'=>!empty($dirtyFiles),'dirty_files'=>$dirtyFiles];
    }
    private function remoteInfo(): array {
        try {
            $res = Http::timeout(15)->acceptJson()
                ->withHeaders(['User-Agent'=>'SIMO-Update-Checker'])
                ->get("https://api.github.com/repos/{$this->repo}/commits/main");
            if (!$res->successful()) return [null, 'GitHub menjawab HTTP '.$res->status().'. Coba lagi nanti.'];
            $j = $res->json();
            return [[
                'sha'=>$j['sha'] ?? '', 'sha_short'=>substr($j['sha'] ?? '',0,7),
                'message'=>strtok($j['commit']['message'] ?? '', "\n"),
                'date'=>$j['commit']['committer']['date'] ?? null,
                'url'=>$j['html_url'] ?? "https://github.com/{$this->repo}",
            ], null];
        } catch (\Throwable $e) {
            return [null, 'Tidak bisa menghubungi GitHub (offline?): '.$e->getMessage()];
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Tagging;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaggingImportController extends Controller
{
    /**
     * Mencatat aktivitas pada tabel lama.
     */
    private function recordActivity($tagging, $activity, $description)
    {
        DB::table('tagging_activities')->insert([
            'tagging_id' => $tagging->id,
            'assignment_id' => $tagging->assignment_id,
            'activity' => $activity,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Mencatat aktivitas import pada riwayat terpusat.
     */
    private function recordUnifiedActivity(
        $filename,
        $jumlahData,
        $jumlahLama
    ) {
        DB::table('activity_logs')->insert([
            'actor_id' => auth()->id(),
            'subject_type' => 'tagging',
            'subject_id' => null,
            'activity' => 'import',
            'description' => 'Import file CSV: ' . $filename .
                '. Sebanyak ' . $jumlahData .
                ' data berhasil diimpor. Sebanyak ' .
                $jumlahLama . ' data lama digantikan.',
            'changes' => json_encode([
                'source_file' => $filename,
                'jumlah_data_diimpor' => $jumlahData,
                'jumlah_data_lama' => $jumlahLama,
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Menampilkan halaman import CSV.
     */
    public function index()
    {
        return view('tagging.import');
    }

    /**
     * Mengganti seluruh data tagging berdasarkan CSV terbaru.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $file = $request->file('file');

        $namaFile = basename($file->getClientOriginalName());

        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors([
                'file' => 'File CSV tidak dapat dibuka',
            ]);
        }

        // Membaca header.
        $header = false;

        while (($baris = fgetcsv($handle)) !== false) {
            if (count($baris) === 1 && trim($baris[0]) === '') {
                continue;
            }

            $header = $baris;
            break;
        }

        if ($header === false) {
            fclose($handle);

            return back()->withErrors([
                'file' => 'File CSV kosong atau tidak memiliki header',
            ]);
        }

        // Membersihkan header.
        $header = array_map(function ($column) {
            $column = preg_replace('/^\xEF\xBB\xBF/', '', $column);

            return trim($column);
        }, $header);

        $headerYangDiharapkan = [
            'assignment_id',
            'assignment_status_alias',
            'level_6_full_code',
            'nama_usaha_bang',
            'nama_kk',
            'ada_keluarga_label',
            'ada_bang_usaha_label',
            'geotag_accuracy',
            'geotag_latitude',
            'geotag_longitude',
        ];

        if ($header !== $headerYangDiharapkan) {
            fclose($handle);

            return back()->withErrors([
                'file' => 'Format kolom CSV tidak sesuai dengan format data tagging',
            ]);
        }

        $dataImport = [];
        $assignmentIds = [];
        $nomorBaris = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $nomorBaris++;

            if (count($row) === 1 && trim($row[0] ?? '') === '') {
                continue;
            }

            if (count($row) !== 10) {
                fclose($handle);

                return back()->withErrors([
                    'file' => "Jumlah kolom pada baris $nomorBaris tidak sesuai, harus 10 kolom",
                ]);
            }

            $assignmentId = trim($row[0]);

            if ($assignmentId === '') {
                fclose($handle);

                return back()->withErrors([
                    'file' => "Assignment ID pada baris $nomorBaris tidak boleh kosong",
                ]);
            }

            if (in_array($assignmentId, $assignmentIds, true)) {
                fclose($handle);

                return back()->withErrors([
                    'file' => "Assignment ID duplikat ditemukan pada baris $nomorBaris",
                ]);
            }

            $assignmentIds[] = $assignmentId;

            $data = [
                'assignment_id' => $assignmentId,
                'source_file' => $namaFile,
                'assignment_status_alias' => trim($row[1]) ?: null,
                'level_6_full_code' => trim($row[2]) ?: null,
                'nama_usaha_bang' => trim($row[3]) ?: null,
                'nama_kk' => trim($row[4]) ?: null,
                'ada_keluarga_label' => trim($row[5]) ?: null,
                'ada_bang_usaha_label' => trim($row[6]) ?: null,
                'geotag_accuracy' => trim($row[7]) ?: null,
                'geotag_latitude' => trim($row[8]) ?: null,
                'geotag_longitude' => trim($row[9]) ?: null,
            ];

            $kolomNumerik = [
                'geotag_accuracy',
                'geotag_latitude',
                'geotag_longitude',
            ];

            foreach ($kolomNumerik as $kolom) {
                if (
                    $data[$kolom] !== null &&
                    !is_numeric($data[$kolom])
                ) {
                    fclose($handle);

                    return back()->withErrors([
                        'file' => "Nilai $kolom tidak valid pada baris $nomorBaris",
                    ]);
                }
            }

            $dataImport[] = $data;
        }

        fclose($handle);

        if (count($dataImport) === 0) {
            return back()->withErrors([
                'file' => 'CSV tidak memiliki data untuk diimport',
            ]);
        }

        $jumlahLama = Tagging::count();
        $jumlahBaru = count($dataImport);

        DB::transaction(function () use (
            $dataImport,
            $namaFile,
            $jumlahBaru,
            $jumlahLama
        ) {
            // Menghapus data tagging sebelumnya.
            DB::table('taggings')->delete();

            // Memasukkan data CSV terbaru.
            foreach ($dataImport as $data) {
                $tagging = Tagging::create($data);

                $this->recordActivity(
                    $tagging,
                    'created',
                    'Data tagging ditambahkan melalui import CSV: ' . $namaFile
                );
            }

            // Menghapus penanda file aktif sebelumnya.
            DB::table('active_imports')->delete();

            // Menetapkan file CSV terbaru sebagai file aktif.
            DB::table('active_imports')->insert([
                'source_file' => $namaFile,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Mencatat aktivitas import.
            $this->recordUnifiedActivity(
                $namaFile,
                $jumlahBaru,
                $jumlahLama
            );
        });

        return redirect()
            ->route('tagging.import')
            ->with(
                'success',
                "$jumlahBaru data tagging berhasil diimport dari file $namaFile"
            );
    }
}

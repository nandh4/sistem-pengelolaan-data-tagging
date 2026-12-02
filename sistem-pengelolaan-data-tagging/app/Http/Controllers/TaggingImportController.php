<?php

namespace App\Http\Controllers;

use App\Models\Tagging;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaggingImportController extends Controller
{
    /**
     * Mencatat aktivitas pada tabel tagging_activities.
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
     * Mencatat aktivitas import pada activity_logs.
     */
 private function recordUnifiedActivity($filename, $jumlahData, $jumlahLama, $jumlahDilewati, $batchId)
{
    DB::table('activity_logs')->insert([
        'actor_id' => auth()->id(),
        'subject_type' => 'tagging',
        'subject_id' => null,
        'import_batch_id' => $batchId,
        'activity' => 'import',
        'description' => 'Import file CSV: ' . $filename . '. Dataset: ' . $filename,
        'changes' => json_encode([
            'batch_name' => $filename,
            'source_file' => $filename,
            'import_batch_id' => $batchId,
            'batch_id' => $batchId,
            'jumlah_data' => $jumlahData,
            'jumlah_data_lama' => $jumlahLama,
            'jumlah_dilewati' => $jumlahDilewati,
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
     * Mengimpor CSV sebagai batch baru.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        $adminId = auth()->id();

        $file = $request->file('file');
        $namaFile = basename($file->getClientOriginalName());

        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors([
                'file' => 'File CSV tidak dapat dibuka',
            ]);
        }

        // Membaca header CSV.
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

        // Membaca seluruh isi CSV.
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

            // Mencegah ID ganda dalam satu file CSV.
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

            // Validasi kolom numerik.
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

        $jumlahBaris = count($dataImport);

        // Jumlah data admin sebelum import baru.
        $jumlahLama = Tagging::where('assigned_to', $adminId)->count();

        $jumlahBerhasil = 0;
        $jumlahDilewati = 0;

        DB::transaction(function () use (
            $dataImport,
            $namaFile,
            $adminId,
            $jumlahBaris,
            $jumlahLama,
            &$jumlahBerhasil,
            &$jumlahDilewati
        ) {

            /*
             * 1. Mengarsipkan batch aktif sebelumnya
             * milik admin yang sedang login.
             */
            DB::table('import_batches')
                ->where('user_id', $adminId)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);

            /*
             * 2. Membuat batch import baru
             * dan menjadikannya batch aktif.
             */
          $batchId = DB::table('import_batches')->insertGetId([
    'user_id' => $adminId,
    'batch_name' => $namaFile,
    'source_file' => $namaFile,
    'total_rows' => $jumlahBaris,
    'imported_rows' => 0,
    'skipped_rows' => 0,
    'is_active' => true,
    'created_at' => now(),
    'updated_at' => now(),
]);

            /*
             * 3. Memasukkan data ke batch masing-masing.
             *
             * Assignment ID yang sama pada batch berbeda
             * tetap diperbolehkan.
             */
            foreach ($dataImport as $data) {

                $data['assigned_to'] = $adminId;
                $data['created_by'] = $adminId;
                $data['updated_by'] = null;
                $data['import_batch_id'] = $batchId;

                $tagging = Tagging::create($data);

                // Mencatat riwayat penambahan data.
                $this->recordActivity(
                    $tagging,
                    'created',
                    'Data tagging ditambahkan melalui import CSV: ' . $namaFile
                );

                $jumlahBerhasil++;
            }

            /*
             * 4. Memperbarui jumlah data dalam batch.
             */
            DB::table('import_batches')
                ->where('id', $batchId)
                ->update([
                    'imported_rows' => $jumlahBerhasil,
                    'skipped_rows' => $jumlahDilewati,
                    'updated_at' => now(),
                ]);

            /*
             * 5. Mencatat aktivitas import.
             */
            $this->recordUnifiedActivity(
                $namaFile,
                $jumlahBerhasil,
                $jumlahLama,
                $jumlahDilewati,
                $batchId
            );
        });

        return redirect()
            ->route('tagging.import')
            ->with(
                'success',
                "$jumlahBerhasil data berhasil diimport sebagai dataset baru, file sebelumnya otomatis menjadi arsip"
            );
    }
}

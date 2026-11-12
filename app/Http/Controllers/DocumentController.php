<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Support\Unggahan;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;


class DocumentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $docs = Document::all();

        return view('document.index', compact('docs'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // dd($request);
        // Validate the request
        $validatedData = $request->validate([
            'nama_berkas' => 'required|string|max:255',
            'nomor_tanggal' => 'required|string|max:255',
            'file_berkas' => 'required|'.Unggahan::ATURAN_DOKUMEN,
        ]);
        // Nama berkas acak: dokumen dengan nama_berkas sama tidak saling menimpa.
        $filePath = 'documents/'.Unggahan::simpan($request->file('file_berkas'), 'documents');
        // dd($filePath);
        // Store document metadata in the database
        $document = Document::create([
            'nama_berkas' => $validatedData['nama_berkas'],
            'nomor_tanggal' => $validatedData['nomor_tanggal'],
            'file_berkas' => $filePath, // Store file path in the database
        ]);

        // Return a response indicating success
        return redirect()->route('documents.index')->with(['success'=> 'Dokumen berhasil diunggah!']);
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($nomor)
    {
        $nomor = urldecode($nomor);
        $data['document'] = Document::where('nomor_tanggal', $nomor)->first();
        // dd($data);
        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        // Validasi data yang masuk
        $validatedData = $request->validate([
            'nama_berkas' => 'required|string|max:255',
            'nomor_tanggal' => 'required|string|max:255',
            'file_berkas' => 'nullable|'.Unggahan::ATURAN_DOKUMEN, // File tidak wajib di-upload
        ]);
        // dd($validatedData);
        // Cari dokumen berdasarkan ID
        $document = Document::findOrFail($id);

        // Cek apakah ada perubahan di nama_berkas atau nomor_tanggal
        if ($document->nama_berkas !== $validatedData['nama_berkas']) {
            $document->nama_berkas = $validatedData['nama_berkas'];
        }

        if ($document->nomor_tanggal !== $validatedData['nomor_tanggal']) {
            $document->nomor_tanggal = $validatedData['nomor_tanggal'];
        }

        // Cek apakah file baru di-upload
        if ($request->hasFile('file_berkas')) {
            // Hapus file lama jika ada
            if ($document->file_berkas && Storage::disk('public')->exists($document->file_berkas)) {
                Storage::disk('public')->delete($document->file_berkas);
            }

            $filePath = 'documents/'.Unggahan::simpan($request->file('file_berkas'), 'documents');
            $document->file_berkas = $filePath;
        }
        // dd($document);
        // Simpan perubahan ke database
        $document->save();

        // Redirect atau return response
        return redirect()->route('documents.index')->with(['success' => 'Dokumen berhasil diperbarui!']);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($nomor)
    {
        $doc = Document::where("nomor_tanggal", $nomor)->first();

        if (!$doc) {
            return response()->json([
                'success' => false,
                'message' => 'Document not found!'
            ], 404);
        }

        try {
            $doc->delete();

            return response()->json([
                'success' => 'Record deleted successfully!'
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error deleting document!'
            ], 500);
        }
    }

    public function fetchDocuments()
    {
        $docs = Document::all();

        if ($docs->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No documents found',
                'data' => []
            ], 404);
        }

        try {
            return response()->json([
                'success' => true,
                'message' => 'Documents retrieved successfully',
                'data' => $docs
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while retrieving documents',
                'data' => []
            ], 500);
        }
    }
    /**
     * Download a document by its nomor.
     *
     * @param string $nomor
     * @return \Illuminate\Http\Response
     */
    public function download($nomor)
    {
        // Find the document by nama_berkas
        $document = Document::where('nomor_tanggal', $nomor)->first();

        if ($document === null) {
            return redirect()->back()->with(['error' => 'Document not found!']);
        }

        // Get the file path from the database
        $filePath = $document->file_berkas;

        // Verify if the file exists
        if (!Storage::disk('public')->exists($filePath)) {
            return redirect()->back()->with(['error' => 'File not found!']);
        }

        try {
            // Download the file
            // Berkas disimpan dengan nama acak; nama unduhan diambil dari nama_berkas.
            $namaUnduh = (\Illuminate\Support\Str::slug($document->nama_berkas) ?: 'dokumen')
                .'.'.pathinfo($filePath, PATHINFO_EXTENSION);

            return Storage::disk('public')->download($filePath, $namaUnduh);
        } catch (\Throwable $e) {
            return redirect()->back()->with(['error' => 'Error downloading file!']);
        }
    }

    /**
     * View a document by its nomor.
     *
     * @param string $nomor
     * @return \Illuminate\Http\Response
     */
    
    public function view(string $nomor)
    {
        $nomor = urldecode($nomor);
        $document = Document::whereNomorTanggal($nomor)->first();

        if (!$document) {
            return redirect()->back()->with('error', 'Document not found!');
        }

        $filePath = $document->file_berkas;

        if (!Storage::disk('public')->exists($filePath)) {
            return redirect()->back()->with('error', 'File not found!');
        }

        try {
            // Kirim langsung lewat controller (rute ini di dalam grup auth),
            // jangan redirect ke URL /storage publik.
            return Storage::disk('public')->response($filePath, basename($filePath), [
                'Cache-Control' => 'private, no-store',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error viewing file!');
        }
        
    }
}

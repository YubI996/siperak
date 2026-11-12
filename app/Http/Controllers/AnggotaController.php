<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;

class AnggotaController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $agts = Anggota::orderBy('created_at', 'desc')
               ->orderBy('updated_at', 'desc')
               ->get();
            //    return response()->json($agts);

        return view('anggota_pokmas.index', compact('agts'));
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
        // Validate the request data
        $validatedData = $request->validate([
            'nama' => 'required|string|max:255',
            'NIK' => 'required|digits:16',
            'jabatan' => 'required|in:Ketua,Pengawas,Sekretaris,Persiapan,Bendahara,Penjamah Makanan,Juru Masak,Petugas Pembersih,Pengantar Makanan/Kurir',
            'alamat' => 'required|string|max:255',
            'noHp' => 'required|digits_between:10,15',
        ], [
            'nama.required' => 'Nama harus diisi.',
            'NIK.required' => 'NIK harus diisi.',
            'NIK.digits' => 'NIK harus 16 digit.',
            'jabatan.in' => 'Pilihlah Jabatan yang sesuai.',
            'noHp.digits_between' => 'No. HP harus 10-15 digit.',
        ]);

        // Store the data in the database
        $anggota = new Anggota();
        $anggota->nama = $validatedData['nama'];
        $anggota->nik = $validatedData['NIK'];
        $anggota->jabatan = $validatedData['jabatan'];
        $anggota->alamat = $validatedData['alamat'];
        $anggota->nohp = $validatedData['noHp'];
        $anggota->save();
        // dd("yooo");
        // Return a response indicating success
        return redirect()->route('anggotas.index')->with('success', 'Data anggota berhasil disimpan!');
    }


    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Anggota  $anggota
     * @return \Illuminate\Http\Response
     */
    // public function show(Anggota $anggota)
    public function show($nik)
    {
        $data['agt'] = Anggota::select('nama','NIK','jabatan','alamat','noHp')->where('nik', $nik)->first();
        return response()->json($data);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Anggota  $anggota
     * @return \Illuminate\Http\Response
     */
    public function edit($nik)
    {
        $data['agt'] = Anggota::select('nama','NIK','jabatan','alamat','noHp')->where('nik', $nik)->first();
        return response()->json($data);       
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Anggota  $anggota
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Anggota $anggota)
    {
        // dd($request);
        // Validasi data yang diterima dari form
        $validatedData = $request->validate([
            'nama' => 'required|string|max:255',
            'NIK' => 'required|digits:16',
            'jabatan' => 'required|string|max:50',
            'alamat' => 'required|string|max:255',
            'noHp' => 'required|regex:/^[0-9]{10,15}$/',
        ]);
        // dd($validatedData);
        // Update data anggota dengan data yang sudah divalidasi
        $anggota->nama = $validatedData['nama'];
        $anggota->NIK = $validatedData['NIK'];
        $anggota->jabatan = $validatedData['jabatan'];
        $anggota->alamat = $validatedData['alamat'];
        $anggota->noHp = $validatedData['noHp'];

        // Simpan perubahan ke database
        $anggota->touch();
        $anggota->save();

        // Redirect atau response setelah update
        return redirect()->route('anggotas.index')->with('success', 'Data anggota berhasil diupdate.');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Anggota  $anggota
     * @return \Illuminate\Http\Response
     */
    public function destroy($nik)
    {
        $agt = Anggota::where("NIK", $nik)->first();
        $agt->delete();

        return response()->json([
            'success' => 'Record deleted successfully!'
        ]);      
    }
}

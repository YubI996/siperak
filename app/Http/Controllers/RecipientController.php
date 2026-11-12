<?php

namespace App\Http\Controllers;

use App\Models\Recipient;
use App\Models\History;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Rt;
use App\Models\Log as l;

use App\Http\Requests\StoreRecipientRequest;
use App\Http\Requests\UpdateRecipientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Auth;
use PDF;
use Illuminate\Database\QueryException;
use App\Support\Unggahan;

class RecipientController extends Controller
{
    /** Kolom foto penerima; juga nama folder di disk public. */
    private const FOTO = ['foto_penerima', 'foto_ktp', 'foto_kk', 'foto_rumah'];

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        if (Auth::check()) {
            $role = Auth::user()->role_id;
        }else{
            return redirect()->route('login');
        }
        $this->authorize('viewAny', Recipient::class);
        $r = new Recipient();
        if ($role <= 4 || $role == 7) {//para admin dan pokmas
            $penerima = Recipient::with('Histories')->where('status_verif', 'Diverifikasi')->orderBy('created_at', 'desc')->get();
        }
        elseif ($role == 5) {
            $penerima = $r->getByKecamatan(); //kecamatan
        }
        elseif ($role == 6) {$penerima = $r->getByKelurahan();}

        else{$penerima = false;}
        $kecs = Kecamatan::all();
        // if ((Session()->get('showIt')!== NULL)){
        //     dd(Session()->get('showIt'));
        // }
        return view('recipients.index', compact('penerima', 'kecs'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $kecs = Kecamatan::all();
        $kels = Kelurahan::all();
        $rts = Rt::all();
        return view('recipients.create', compact('kecs', 'kels', 'rts'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreRecipientRequest  $request
     * @return \Illuminate\Http\Response
     */
    // public function store(StoreRecipientRequest $request)
    public function store(Request $request)
    {
        $this->authorize('create', [Recipient::class, $request->input('rt')]);
        $this->validate($request, array_fill_keys(self::FOTO, 'nullable|'.Unggahan::ATURAN_FOTO));

        $input = $request->except(self::FOTO);
        $input["slug"] = random_slug();
        foreach (self::FOTO as $field) {
            if ($request->hasFile($field)) {
                $input[$field] = Unggahan::simpan($request->file($field), $field);
            }
        }

        // dd($input);
        // $recipient = Recipient::create($input);
        try {
            $recipient = Recipient::create($input);
            $recipient->slug = $input["slug"];
            $penerima = $recipient->save();
        } catch (\Exception $e) {
            report($e);
            return back()->withInput()->with('warning', 'Data penerima gagal disimpan. Periksa kembali isian (mis. NIK atau data lain yang sudah terdaftar) lalu coba lagi.');
        }

        // dd($recipient);
        // Storage::disk('local')->put('foto_'.$request->id, $request->foto_penerima);

        $history = History::create([
            'recipient' => $recipient->id,
            'status_trima' => 'Diajukan',
            'alasan' => $request->input('alasan'),
            'actor' => Auth::id(),
        ]);
        if($penerima && $history->id){
            logit('Input data Penerima. Records: |'.$recipient->id.'|'.$history->id.'|');//fungsi ada di Helpers
            return back()->with('success', 'Data penerima berhasil disimpan.');

        }
        else{
            return back()->with('warning', 'Data penerima gagal disimpan.');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Recipient  $Recipient
     * @return \Illuminate\Http\Response
     */
    public function show($slug)
    {
        $data['penerima'] = Recipient::where('slug', $slug)->with('Histories','Rts.Kelurahan.Kecamatan')->firstOrFail();
        $this->authorize('view', $data['penerima']);
        return response()->json($data);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Recipient  $Recipient
     * @return \Illuminate\Http\Response
     */
    public function profil($slug)
    {
        // dd(Auth::user() === NULL);
        $usernow = Auth::user();
        if ($usernow === NULL) {
            $data = Recipient::select('nama', 'foto_penerima', 'jenkel', 'alamat', 'penyakit', 'status_rumah', 'status_trima')
                            ->where('slug', $slug)
                            ->get();
        }
        elseif ($usernow->role_id == 1) {
            $data = Recipient::where('slug', $slug)->get();
        }
        else{
            return redirect()->route('recipients.index')->with('slug', $slug);
                // $data = Recipient::where('slug', $slug)->with('Histories','Rts.Kelurahan.Kecamatan')->get();
        }

        return view('profil', compact('data'));
        // return view('profil');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Recipient  $recipient
     * @return \Illuminate\Http\Response
     */
    public function edit($slug)
    {
        $data['penerima'] = Recipient::where('slug', $slug)->with('Histories','Rts.Kelurahan.Kecamatan')->firstOrFail();
        $this->authorize('update', $data['penerima']);
        return response()->json($data);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateRecipientRequest  $request
     * @param  \App\Models\Recipient  $recipient
     * @return \Illuminate\Http\Response
     */
    // public function update(UpdateRecipientRequest $request, $slug)
    public function update(Request $request, $slug)
    {
        // dd($request);
         //validate form
        // $validator = $this->validate($request, [
        //     'nama' => 'required|min:3|max:100|string',
        //     'bd' => 'required|date|before:01/01/1996',
        //     'nik' => 'numeric|digits:16',
        //     'foto_penerima' => 'mimes:jpg,bmp,png,jpeg,svg,tiff,tif|image',
        //     'no_hp' => 'numeric',
        //     'jenkel' => 'required',
        //     'alamat' => 'required',
        //     'pekerjaan' => 'required',
        //     'penyakit' => '',
        //     'rt' => 'numeric',
        //     'foto_ktp' => 'mimes:jpg,bmp,png,jpeg,svg,tiff,tif|image',
        //     'foto_kk' => 'mimes:jpg,bmp,png,jpeg,svg,tiff,tif|image',
        //     'foto_rumah' => 'mimes:jpg,bmp,png,jpeg,svg,tiff,tif|image',
        //     'status_rumah' => '',
        //     'long' => '',
        //     'lat' => ''
        // ]);

        // //check if validator fails
        // if ($validator->fails()) {
        //     return back()
        //         ->withErrors($validator)
        //         ->withInput();
        // }
        $receptor = Recipient::where("slug", $slug)->firstOrFail();
        $this->authorize('update', [$receptor, $request->input('rt')]);
        $this->validate($request, array_fill_keys(self::FOTO, 'nullable|'.Unggahan::ATURAN_FOTO));

        $input = $request->except(self::FOTO);
        foreach (self::FOTO as $field) {
            if ($request->hasFile($field)) {
                $baru = Unggahan::simpan($request->file($field), $field);
                Unggahan::hapus($field, $receptor->$field);
                $input[$field] = $baru;
            }
        }

        $receptor->fill($input);
        $hasil = $receptor->save();
        if($hasil){
            return back()->with(['success' => 'Data Berhasil Diubah!']);
        }
        else{
            return back()->with(['warning' => 'Data Gagal Diubah!']);
        }

        //redirect to index
    }

    /**
     * Remove the specified resource from storage.
     * menggunakan slug sebagai id
     * @param  \App\Models\Recipient  $recipient
     * @return \Illuminate\Http\Response
     */
    public function destroy($idx)
    {

        $rec = Recipient::where("slug", $idx)->firstOrFail();
        $this->authorize('delete', $rec);
        $his = History::where("recipient", $rec->id)->get();
        foreach ($his as $hi) {
            $hi->delete();
        }
        $rec->delete();
        logit('Hapus data Penerima. Records: |'.$rec->id.'|');
            // dd($rec);
        // return back()->with(['success' => 'Data Berhasil Dihapus!']);

        return response()->json([
            'success' => 'Record deleted successfully!'
        ]);
    }

    public function qr($slug)
    {
        $p = Recipient::where('slug', $slug)->firstOrFail();
        $this->authorize('view', $p);
        $nama = $p->nama;
        $sejak = optional($p->get_latest_history()->first())->created_at;

        // simple-qrcode format('png') butuh imagick; qr_png() (app/Helpers.php) cukup GD.
        // Logo dibaca dari disk, bukan lewat asset() URL, karena /storage kini wajib login.
        $image = qr_png(
            route('recipients.scan', $slug),
            400,
            Storage::disk('public')->path('logo/logo-bontang.png')
        );

        // Ditanam sebagai data URI agar DomPDF tidak perlu mengambil gambar lewat HTTP.
        $qr = 'data:image/png;base64,'.base64_encode($image);
        $pdf = PDF::loadView('qrcode', compact(['qr', 'nama', 'sejak']));

        return $pdf->stream('kodeqr.pdf');
    }

    public function get_penerima()
    {
        $penerimas = Recipient::whereHas('Rts', function($q)
        {
            $q->whereHas('Kelurahan', function($qr)
            {
                // $qr->where('nama_kel', "Belimbing");
                $qr->where('nama_kel', Auth::user()->Rts->Kelurahan->nama_kel);
            });
        })->get();
        if ($penerimas->isEmpty()) {
            return response()->json([
                'error' => 'Data Penerima tidak ditemukan!'
            ]);
        }
        Return response()->json($penerimas);
    }

    public function upStat(Request $request)
    {
        // dd($request);
        $r = Recipient::where('slug', $request->slug)->firstOrFail();
        $this->authorize('ubahStatus', $r);
        $hist = new History();
        $hist->recipient = $r->id;
        if (in_array(Auth::user()->role_id,[1,5,3])) {
            if (($request->status_trima == 'Menerima' || $request->status_trima == 'Mengajukan Penolakan')) {
                $r->status_trima = 'Menerima';
                $r->save();
            }
            else{
                $r->status_trima = 'tidak Menerima';
                $r->save();
            }
        }
        $hist->status_trima = $request->status_trima;
        $hist->alasan = $request->alasan;
        $hist->actor = Auth::id();
        $hasil = $hist->save();
        if($hasil){
            return back()->with(['success' => 'Data Berhasil Diubah!']);
        }
        else{
            return back()->with(['warning' => 'Data Gagal Diubah!']);
        }
    }

    public function upStatVer($slug) {
        $recipient = Recipient::where('slug', $slug)->first();

        if (!$recipient) {
            return response()->json(['error' => 'Recipient not found'], 404);
        }
        $this->authorize('verifikasi', $recipient);
        $stat = $recipient->status_verif;
        if ($stat == 'Belum Diverifikasi'){
            $recipient->status_verif = 'Diverifikasi'; // Update the status_verif field
        }
        else{
            $recipient->status_verif = 'Belum Diverifikasi'; // Update the status_verif field
        }
        $recipient->save();
        logit('Verifikasi penerima. Records: |'.$recipient->id.'|');//fungsi ada di Helpers

        return response()->json(['success' => true]);
    }

}

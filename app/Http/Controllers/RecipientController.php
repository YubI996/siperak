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
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Database\QueryException;

class RecipientController extends Controller
{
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
        $r = new Recipient();
        // dd();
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
        // dd($request);
        $validasi = $this->validate($request, [
            'foto_penerima' => 'image|nullable|max:10000',
            'foto_ktp' => 'image|nullable|max:10000',
            'foto_kk' => 'image|nullable|max:10000',
            'foto_rumah' => 'image|nullable|max:10000'
        ]);
        // dd($validasi);

        $input = $request->all();
        // $slug = ["slug" => random_slug()];
        // $input = array_merge($input, $slug);
        $input["slug"] = random_slug();
        $files = $request->file();
        if (count($files) > 0){
            foreach ($files as $fileField => $val) {
                $filenameWithExt = $val->getClientOriginalName();
                $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                $extension = $val->getClientOriginalExtension();
                $filenameSimpan = $filename.'_'.$input["slug"].'.'.$extension;
                $path = $val->storeAs('public/'.$fileField, $filenameSimpan);
                // array_fill($fileField,1,$path);
                $input[$fileField] = $filenameSimpan;
                // dd($input);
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
            'alasan' => $input['alasan'],
            'actor' => $input['actor']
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
        $data['penerima'] = Recipient::where('slug', $slug)->with('Histories','Rts.Kelurahan.Kecamatan')->first();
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
        $data['penerima'] = Recipient::where('slug', $slug)->with('Histories','Rts.Kelurahan.Kecamatan')->first();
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
        $input = $request->all();
        $receptor = Recipient::where("slug", $slug)->first();
        //check if image is uploaded
        $files = $request->file();
        if (count($files) > 0) {

            //upload new files
            foreach ($files as $fileField => $val) {
            $filenameWithExt = $val->getClientOriginalName();
            $filename = pathinfo($filenameWithExt, PATHINFO_FILENAME);
            $extension = $val->getClientOriginalExtension();
            $filenameSimpan = $filename.'_'.$slug['slug'].'.'.$extension;
            $path = $val->storeAs('public/'.$fileField, $filenameSimpan);
            $input[$fileField] = $filenameSimpan;

            //delete old image
            Storage::delete('public/'.$fileField.'/'.$receptor->$fileField);
            }

            //update post with new image
            // $post->update([
            //     'image'     => $image->hashName(),
            //     'title'     => $request->title,
            //     'content'   => $request->content
            // ]);
            $receptor->fill($input);
            $changes = $receptor->getDirty();
            $hasil = $receptor->save();
            // $receptor->update(Input::all());
        } else {
            //update post without file
            $receptor->fill($input);
            $changes = $receptor->getDirty();
            $hasil = $receptor->save();
        }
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

        $rec = Recipient::where("slug", $idx)->first();
        $his = History::where("recipient", $rec->id)->get();
        foreach ($his as $hi) {
            $hi->delete();
        }
        $rec->delete();
            // dd("deleting ".$rec->nama." and its histories");
            // dd($rec);
        // return back()->with(['success' => 'Data Berhasil Dihapus!']);

        return response()->json([
            'success' => 'Record deleted successfully!'
        ]);
    }

    public function qr($slug)
    {
        $p = Recipient::where('slug', $slug)->firstOrFail();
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
        $r= Recipient::where('slug', $request->slug)->first();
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

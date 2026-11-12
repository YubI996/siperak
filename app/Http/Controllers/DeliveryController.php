<?php

namespace App\Http\Controllers;

use App\Models\Delivery as D;
use App\Http\Requests\StoreDeliveryRequest;
use App\Http\Requests\UpdateDeliveryRequest;
use App\Policies\DeliveryPolicy;
use App\Support\Peran;
use App\Support\Unggahan;
use Illuminate\Support\Facades\Auth;

class DeliveryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $this->authorize('viewAny', D::class);
        $Dvs = DeliveryPolicy::batasi(D::query(), Auth::user())->with('Penerima', 'Pengantar', 'Menus.Pokmas')->get();
        return view('deliveries.index', compact(['Dvs']));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        // return view('deliveries.index', compact(['Dvs']));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreDeliveryRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreDeliveryRequest $request)
    {
        $this->authorize('create', [D::class, $request->input('menu'), $request->input('penerima')]);
        $request->validate(['dok' => 'nullable|'.Unggahan::ATURAN_FOTO]);

        $input = $request->except('dok');
        if ($request->hasFile('dok')) {
            $input['dok'] = Unggahan::simpan($request->file('dok'), 'dok_deliv');
        }
        $delivery = D::create($input);
        $pengiriman = $delivery->save();
        if($pengiriman){
            logit('Input data pengiriman. Records: |'.$delivery->id.'|');//fungsi ada di Helpers
            return back()->with('success', 'Data pengiriman berhasil disimpan.');

        }
        else{
            return back()->with('warning', 'Data pengiriman gagal disimpan.');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Delivery  $delivery
     * @return \Illuminate\Http\Response
     */
    public function show(D $delivery)
    {
        $this->authorize('view', $delivery);
        $delivery = D::where('id', $delivery->id)->with('Penerima', 'Pengantar', 'Menus.Pokmas.Rts.Kelurahan.Kecamatan')->get();
        return response()->json($delivery);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Delivery  $delivery
     * @return \Illuminate\Http\Response
     */
    public function edit(D $delivery)
    {
        $this->authorize('update', $delivery);

        // $data['penerima'] = D::find(->with('Histories','Rts.Kelurahan.Kecamatan')->first();
        $delivery = D::where('id', $delivery->id)->with('Penerima','Pengantar', 'Menus.Pokmas.Rts.Kelurahan.Kecamatan')->get();
        return response()->json($delivery);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateDeliveryRequest  $request
     * @param  \App\Models\Delivery  $delivery
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateDeliveryRequest $request, D $delivery)
    {
        $this->authorize('update', $delivery);
        $request->validate(['dok' => 'nullable|'.Unggahan::ATURAN_FOTO]);

        // Selain admin, penerima dan menu tidak boleh dipindah (bisa keluar dari wilayah/pokmasnya).
        $admin = in_array((int) Auth::user()->role_id, [Peran::SUPER_ADMIN, Peran::ADMIN_DINSOS], true);
        $input = $request->except($admin ? ['dok'] : ['dok', 'penerima', 'menu']);
        if ((int) Auth::user()->role_id === Peran::JURU_ANTAR) {
            $input['pengantar'] = Auth::id();
        }
        if ($request->hasFile('dok')) {
            $baru = Unggahan::simpan($request->file('dok'), 'dok_deliv');
            Unggahan::hapus('dok_deliv', $delivery->dok);
            $input['dok'] = $baru;
        }
        $delivery->fill($input);
        $hasil = $delivery->save();
        $Dvs = DeliveryPolicy::batasi(D::query(), Auth::user())->with('Penerima', 'Pengantar', 'Menus.Pokmas')->get();
        if($hasil){
            return view('deliveries.index', compact(['Dvs']))->with(['success' => 'Pengantaran berhasil dicatat!']);
        }
        else{
            return view('deliveries.index', compact(['Dvs']))->with(['warning' => 'Pengantaran gagal dicatat!']);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Delivery  $delivery
     * @return \Illuminate\Http\Response
     */
    public function destroy(D $delivery)
    {
        $this->authorize('delete', $delivery);
        $del = $delivery->delete();
        if ($del) {
            logit('Hapus data pengiriman. Records: |'.$delivery->id.'|');//fungsi ada di Helpers
            // return back()->with(['success' => 'Data Berhasil Dihapus!']);
            return response()->json([
                'warning' => 'Data Berhasil Dihapus!'
            ]);

        }
        else{
            logit('Gagal hapus data pengiriman. Records: |'.$delivery->id.'|');
            return response()->json([
                'warning' => 'Data Gagal Dihapus!'
            ]);
        }
    }

    public function catat($slug)
    {
        $Dv = D::with('Penerima', 'Pengantar', 'Menus.Pokmas.Rts.Kelurahan.Kecamatan')
                ->whereHas('Penerima', function ($query) use ($slug) {
                    $query->where('slug', $slug)->where('status', 'Belum diantar');
                })
    ->first();
                // dd($Dv);
        return view('deliveries.create', compact('Dv'));
    }
}

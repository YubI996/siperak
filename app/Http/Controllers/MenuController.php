<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use Illuminate\Http\Request;
use App\Support\Peran;
use App\Support\Unggahan;
use App\Support\Wilayah;
class MenuController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $this->authorize('viewAny', Menu::class);
        $menu = Menu::with('pokmas')->get();
        return view('menus.index', compact('menu'));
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
     * @param  \App\Http\Requests\StoreMenuRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreMenuRequest $request)
    {
        $this->authorize('create', [Menu::class, $request->input('pokmas')]);
        $request->validate(['foto' => 'required|'.Unggahan::ATURAN_FOTO]);

        $input = $request->except('foto');
        $input['foto'] = Unggahan::simpan($request->file('foto'), 'menu');
        $save = Menu::create($input);
        if($save->id)
        {
            logit('Membuat menu : '.$save->id);
            return back()->with('success', 'Data Pokmas berhasil disimpan.');
        }
        else
        {
            return back()->with('warning', 'Data Pokmas gagal disimpan.');
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Menu  $menu
     * @return \Illuminate\Http\Response
     */
    public function show(Menu $menu)
    {
        $this->authorize('view', $menu);
        $menu = Menu::with('Pokmas')->find($menu->id);
        return response()->json($menu);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Menu  $menu
     * @return \Illuminate\Http\Response
     */
    public function edit(Menu $menu)
    {
        $this->authorize('update', $menu);
        $menu = Menu::with('Pokmas')->find($menu->id);
        return response()->json($menu);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateMenuRequest  $request
     * @param  \App\Models\Menu  $menu
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateMenuRequest $request, Menu $menu)
    {
        $this->authorize('update', $menu);
        $request->validate(['foto' => 'nullable|'.Unggahan::ATURAN_FOTO]);

        $input = $request->except('foto');
        // Ketua pokmas tidak boleh memindahkan menu ke pokmas lain.
        if (! in_array((int) $request->user()->role_id, [1, 3], true)) {
            unset($input['pokmas']);
        }
        if ($request->hasFile('foto')) {
            $baru = Unggahan::simpan($request->file('foto'), 'menu');
            Unggahan::hapus('menu', $menu->foto);
            $input['foto'] = $baru;
        }
        $menu->update($input);
        $menu->save();
        return back()->with(['success' => 'Data Berhasil Diubah!']);

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Menu  $menu
     * @return \Illuminate\Http\Response
     */
    public function destroy(Menu $menu)
    {
        $this->authorize('delete', $menu);
        Unggahan::hapus('menu', $menu->foto);
        $menu->delete();
        return response()->json([
            'success' => 'Record deleted successfully!'
        ]);
    }

    public function get_menu()
    {
        // Kecamatan: menu sekecamatan (perilaku produksi). Ketua pokmas: menu pokmasnya.
        // Admin/walikota: semua. Kelurahan dan peran lain: menu sekelurahan.
        $user = \Auth::user();
        $role = (int) $user->role_id;
        $query = Menu::with('Pokmas')->latest('created_at');

        if ($role === Peran::KECAMATAN) {
            $kecId = Wilayah::kecamatanId($user);
            $query->whereHas('Pokmas.Rts.Kelurahan', fn ($q) => $q->where('kecamatan_id', $kecId));
        } elseif ($role === Peran::POKMAS) {
            $query->whereHas('Pokmas', fn ($q) => $q->where('ketua', $user->id));
        } elseif (! in_array($role, [Peran::SUPER_ADMIN, Peran::WALIKOTA, Peran::ADMIN_DINSOS, Peran::ADMIN_DINKES], true)) {
            $kelId = Wilayah::kelurahanId($user);
            $query->whereHas('Pokmas.Rts', fn ($q) => $q->where('kelurahan_id', $kelId));
        }

        $menus = $query->get();

        if (empty($menus)) {
            return response()->json([
                'error' => 'Data Penerima tidak ditemukan!'
            ]);
        }
        Return response()->json($menus);
    }
}

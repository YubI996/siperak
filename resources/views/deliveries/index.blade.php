@extends('admin::layouts.app')

@section('custom-css')
    <link rel="stylesheet" type="text/css" href="{{asset('admin/src/plugins/datatables/css/dataTables.bootstrap4.min.css')}}" />
	<link rel="stylesheet" type="text/css" href="{{asset('admin/src/plugins/datatables/css/responsive.bootstrap4.min.css')}}" />
@endsection
@section('title', 'Pengantaran')
@section('item')
    <a href="{{route('home2')}}">Home</a>
@endsection

@section('papan-kanan')
    <button id="tambah-button" type="button" class="btn btn-outline-primary pull-right">Tambah Pengantaran</button>
    <button id="kembali-button" type="button" class="btn btn-outline-secondary pull-right">Batal</button>
@endsection

@section('item-active', 'Pengantaran')

@section('content')
    <!-- Simple Datatable start -->
        <div class="card-box mb-30" id="data-box">
            <div class="pb-20">
                <table class="data-table table stripe hover nowrap">
                    <thead>
                        <tr>
                            <th>Pokmas</th>
                            <th>Penerima</th>
                            <th>Pengantar</th>
                            <th>Status</th>
                            <th class="datatable-nosort">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($Dvs as $data)
                            <tr>
                                <td>{{$data->Menus->Pokmas->nama.' RT '.$data->Menus->Pokmas->Rts->nama_rt.' '.$data->Menus->Pokmas->Rts->Kelurahan->nama_kel}}</td>
                                <td>{{$data->Penerima->nama}}</td>
                                <td>{{$data->Pengantar->name}}</td>
                                <td>{{$data->status}}</td>
                                <td>
                                    <div class="dropdown">
                                        <a class="btn btn-link font-24 p-0 line-height-1 no-arrow dropdown-toggle"
                                            href="#" role="button" data-toggle="dropdown">
                                            <i class="dw dw-more"></i>
                                        </a>
                                        <div class="dropdown-menu dropdown-menu-right dropdown-menu-icon-list">
                                            <a class="dropdown-item view-data" id="{{$data->id}}" url="{{ url('deliveries', $data->id) }}" href="#"  data-toggle="modal" data-target="#view-Pengantaran"><i class="dw dw-eye"></i>View</a>
                                            <a class="dropdown-item edit-data" id="edit-{{$data->id}}" url="{{ route('deliveries.edit', $data->id) }}" aksi="{{ route('deliveries.update', $data->id) }}" href="#"><i class="dw dw-edit2"></i> Edit</a>
                                            @if (\Auth::user()->role_id != 8)
                                                <a class="dropdown-item delete-data" href="#" data-toggle="modal" url="{{ route('deliveries.destroy', $data->id) }}" idx="{{$data->id}}" data-target="#confirm-hapus"><i class="dw dw-delete-3"></i>
                                                    Delete</a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <center><h4>Tidak ada data Pengantaran.</h4></center>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>
        </div>
    <!-- Simple Datatable End -->

    <!-- form input Pengantaran-->
    {{-- ubah form input ini menjadi form input dan edit, keterangan input atau edit diset lewat jquery.
        pemanggilan input lewat button tambah Pengantaran, menyiapkan form untuk input dengan ngeset action form ke insert, dan keterangan form input.
        trigger edit lewat menu edit di data row. Menyiapkan form untuk edit dengan mengeset action form ke update, populating old values, dan keterangan form edit.--}}
        <div class="pd-20 card-box mb-30" id="form-box">
            <div class="clearfix">
                <div class="pull-left">
                    <h4 class="text-blue h4 judul-form"></h4>{{--set judul form--}}
                    <p class="mb-30 ket-form"></p>{{--set keterangan form, +edit data {{nama_Pengantaran}} --}}
                </div>

            </div>
            <form name="input-Pengantaran" id="input-Pengantaran" method="POST" action="" enctype="multipart/form-data">
                @csrf
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Penerima</label>
                    <div class="col-sm-12 col-md-10">
                        <select class="custom-select" name="penerima" id="penerima">
                            <option selected="0">Pilih penerima...</option>
                            {{-- @forelse ($kecs as $dc) --}}
                            {{-- <option value="{{$dc->id}}">Kecamatan {{$dc->nama_kec}}</option> --}}
                            {{-- @empty --}}
                            <option value="">Data Penerima tidak ditemukan</option>
                            {{-- @endforelse --}}
                        </select>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Menu</label>
                    <div class="col-sm-12 col-md-10">
                        <select class="custom-select" name="menu" id="menu">
                            <option selected="0">Pilih menu...</option>
                            {{-- @forelse ($kecs as $dc) --}}
                            {{-- <option value="{{$dc->id}}">Kecamatan {{$dc->nama_kec}}</option> --}}
                            {{-- @empty --}}
                            <option value="">Data menu tidak ditemukan</option>
                            {{-- @endforelse --}}
                        </select>
                    </div>
                </div>
                {{-- <input class="form-control" type="hidden" id="menu" name="menu" value="10"/> --}}
                <input class="form-control" type="hidden" id="pengantar" name="pengantar" value="{{\Auth::id()}}"/>

                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Status Pengantaran</label>
                    <div class="custom-control custom-radio mb-5">
                        <input type="radio" id="Belum_diantar" name="status" class="custom-control-input" value="Belum diantar" />
                        <label class="custom-control-label" for="Belum_diantar">Belum Diantarkan.</label>
                    </div>
                    <div class="custom-control custom-radio mb-5">
                        <input type="radio" id="Sudah_diantar" name="status" class="custom-control-input" value="Sudah diantar" />
                        <label class="custom-control-label" for="Sudah_diantar">Sudah Diantarkan.</label>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Pengaduan</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" type="text" placeholder="Pengaduan terkait menu" id="pengaduan" name="pengaduan"/>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Dokumentasi Pengantaran</label>
                    <div class="custom-file col-sm-12 col-md-10">
                        <input type="file" class="form-control-file form-control height-auto" name="dok" id="dok"/>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Total konsumsi karbohidrat</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" id="karbo_consmd" name="karbo_consmd" value="0.5" step="0.25" type="range" min="0" max="1" oninput="this.nextElementSibling.value = this.value">
                        <output></output>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Total konsumsi Protein Hewani</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" id="l_hwn_consmd" name="l_hwn_consmd" value="0.5" step="0.25" type="range" min="0" max="1" oninput="this.nextElementSibling.value = this.value">
                        <output></output>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Total konsumsi Protein Nabati</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" id="l_nbt_consmd" name="l_nbt_consmd" value="0.5" step="0.25" type="range" min="0" max="1" oninput="this.nextElementSibling.value = this.value">
                        <output></output>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Total konsumsi Sayur</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" id="sayur_consmd" name="sayur_consmd" value="0.5" step="0.25" type="range" min="0" max="1" oninput="this.nextElementSibling.value = this.value">
                        <output></output>
                    </div>
                </div>
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Total konsumsi Buah</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" id="buah_consmd" name="buah_consmd" value="0.5" step="0.25" type="range" min="0" max="1" oninput="this.nextElementSibling.value = this.value">
                        <output></output>
                    </div>
                </div>

                <div class="form-group row">
                    <div class="col-md-10 col-sm-12"></div>
                    <div class="col-md-2 col-sm-12">
                        <button type="submit" class="btn btn-primary btn-block">Simpan</button>
                    </div>
                </div>
            </form>

        </div>
    <!-- akhir form input Pengantaran -->

    {{-- modal view --}}
        <div class="modal fade bs-example-modal-lg" id="view-Pengantaran" tabindex="-1"
            role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true" >
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="myLargeModalLabel">
                            Biodata Pengantaran Bantuan
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">
                            ×
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-lg-12 col-md-12 col-sm-12">
                                <div id="carouselPengantaran" class="carousel slide" data-ride="carousel">
                                    <ol class="carousel-indicators">
                                        <li data-target="#carouselPengantaran" data-slide-to="0"></li>
                                        <li data-target="#carouselPengantaran" data-slide-to="1"></li>
                                        <li data-target="#carouselPengantaran" data-slide-to="2"></li>
                                        <li data-target="#carouselPengantaran" data-slide-to="3"></li>
                                    </ol>
                                    <div class="carousel-inner">
                                        <div class="carousel-item active">
                                            {{-- <img class="d-block w-50 h-50 ft-Pengantaran" id="ft-Pengantaran" src="" alt="Foto Pengantaran" > --}}
                                            <img class="d-block w-50 h-50 ft-Pengantaran" src="" alt="Foto Pengantaran" onerror="this.onerror=null;this.src='{{asset('admin/vendors/images/img404.gif')}}';">
                                            <div class="carousel-caption d-none d-md-block">
                                                <h5 class="">Foto Pengantaran</h5>
                                                {{-- <p>Nulla vitae elit libero, a pharetra augue mollis interdum.</p> --}}
                                            </div>
                                        </div>
                                    </div>
                                    <a class="carousel-control-prev" href="#carouselPengantaran" role="button" data-slide="prev">
                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                        <span class="sr-only">Previous</span>
                                    </a>
                                    <a class="carousel-control-next" href="#carouselPengantaran" role="button" data-slide="next">
                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                        <span class="sr-only">Next</span>
                                    </a>
                                </div>

                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-12 col-md-12 col-sm-12">
                                <table class="table table-striped table-responsive table-bordered tableView">
                                    <tbody>
                                    <tr>
                                        <td><strong>Nama</strong></td>
                                        <td style="text-align: center;" valign="middle" id="nama"></td>
                                        <td><strong>Pokmas</strong></td>
                                        <td style="text-align: center;" valign="middle" id="pokmas"></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Komponen Karbohidrat</strong></td>
                                        <td style="text-align: center;" valign="middle" id="karbo"></td>
                                        <td><strong>Komponen Sayur</strong></td>
                                        <td style="text-align: center;" valign="middle" id="sayur"></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Komponen Protein Hewani</strong></td>
                                        <td style="text-align: center;" valign="middle" id="l_hewani"></td>
                                        <td><strong>Komponen Protein Nabati</strong></td>
                                        <td style="text-align: center;" valign="middle" id="l_nabati"></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Komponen Buah</strong></td>
                                        <td style="text-align: center;" valign="middle" id="buah"></td>
                                        <td><strong>Pengaduan</strong></td>
                                        <td style="text-align: center;" valign="middle" id="adu"></td>
                                    </tr>
                                    <tr>
                                        <td colspan="2"><strong>Status Pengantaran</strong></td>
                                        <td colspan="2" style="text-align: center;" valign="middle" id="stat"> </td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    {{-- akhir modal view --}}

    {{-- modal hapus --}}
        <div class="modal fade" id="confirm-hapus" tabindex="-1" role="dialog"
            aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-sm modal-dialog-centered">
                <div class="modal-content bg-danger text-white">
                    <div class="modal-body text-center">
                        <h3 class="text-white mb-15">
                            <i class="fa fa-exclamation-triangle"></i> KONFIRMASI
                        </h3>
                        <p>
                            Anda akan menghapus data <strong></strong>.
                        </p>
                        <div class="padding-bottom-30 row" style="max-width: 170px; margin: 0 auto">
                            <div class="col-6">
                                <button type="button"
                                    class="btn btn-secondary border-radius-100 btn-block confirmation-btn"
                                    data-dismiss="modal">
                                    <i class="fa fa-times"></i>
                                </button>

                            </div>
                            <div class="col-6">
                                <button type="button"
                                    class="btn btn-primary border-radius-100 btn-block confirmation-btn confirm-hapus"
                                    data-dismiss="modal" url="" idx="">
                                    <i class="fa fa-check"></i>
                                </button>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    {{-- akhir modal hapus --}}
@endsection

@section('custom-scripts')
    	<script src="{{asset('admin/src/plugins/datatables/js/jquery.dataTables.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/dataTables.bootstrap4.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/dataTables.responsive.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/responsive.bootstrap4.min.js')}}"></script>
        <!-- buttons for Export datatable -->
        <script src="{{asset('admin/src/plugins/datatables/js/dataTables.buttons.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/buttons.bootstrap4.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/buttons.print.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/buttons.html5.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/buttons.flash.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/pdfmake.min.js')}}"></script>
        <script src="{{asset('admin/src/plugins/datatables/js/vfs_fonts.js')}}"></script>
        <!-- Datatable Setting js -->
        <script src="{{asset('admin/vendors/scripts/datatable-setting.js')}}"></script>
        <script>
            $(document).ready(function() {
                $("#alert").hide();
                $("#form-box").hide();
                $("#tambah-button").click;
                $("#kembali-button").hide();

                // $("#myWish").click(function showAlert() {
                //     $("#alert").fadeTo(10000, 10000).slideUp(10000, function() {
                //     $("#alert").slideUp(10000);
                //     });
                // });


            });
            $(".delete-data").click(function(){
                $(".confirm-hapus").attr("url", $(this).attr('url'));
                $(".confirm-hapus").attr("idx", $(this).attr('idx'));
            });
            $(".confirm-hapus").click(function(){
                var url_hapus = $(this).attr("url");
                var idx =  $(this).attr("idx");
                // console.log(url_hapus);
                $.ajax({
                    type: "delete",
                    // headers: {
                    //     'X-CSRF-TOKEN': '{{csrf_token()}}'
                    // },
                    url: url_hapus,
                    dataType: "json",
                    data: {
                        // _method: 'delete',
                        idx: idx,
                        _token: '{{csrf_token()}}'
                    },
                    success: function (response) {
                        // console.log(response);
                        window.location.replace("{{route('deliveries.index')}}");
                        // location.reload();
                    },
                    error: function(response) {

                    }
                });
            });

            $(".view-data").click(function(){
                var url = $(this).attr('url');
                var linkAsset = "{{asset('storage')}}";
                // console.log(url);
                $.ajax({
                    url: url,
                    type: "GET",
                    dataType: 'json',
                    success: function (result) {
                        console.log(result[0]);
                        $('.tableView #nama').text(result[0].penerima.nama);
                        $('.tableView #pokmas').text(result[0].menus.pokmas.nama);
                        $('.tableView #karbo').text(result[0].menus.karbo+" "+result[0].karbo_consmd*100+"% Habis");
                        $('.tableView #sayur').text(result[0].menus.sayur+" "+result[0].sayur_consmd*100+"% Habis");
                        $('.tableView #buah').text(result[0].menus.buah+" "+result[0].buah_consmd*100+"% Habis");
                        $('.tableView #adu').text(result[0].pengaduan);
                        $('.tableView #stat').text(result[0].status);
                        $('.tableView #l_hewani').text(result[0].menus.l_hewani+" "+result[0].l_hwn_consmd*100+"% Habis");
                        $('.tableView #l_nabati').text(result[0].menus.l_nabati+" "+result[0].l_nbt_consmd*100+"% Habis");
                        $('#carouselPengantaran .ft-Pengantaran').attr("src",  linkAsset+"/dok_deliv/"+ result[0].dok);
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                    console.log('Error:', errorThrown);
                    }
                });
                // $(".gambar-Pengantaran").attr('')
                    // $('body').on('click', '#view-data', function (){
                    var userURL = $(this).attr('url');
                    $.get(userURL, function (result) {
                        // console.log(data);
                            // $('#userShowModal').modal('show');
                            // $('.tableView #nama').text(data.nama);
                            $('.tableView #penyakit').text(data.penyakit);
                            $('.tableView #nik').text(data.nik);
                            $('.tableView #status').text(data.status_rumah);

                            var dob = new Date(data.bd);

                            //calculate month difference from current date in time
                            var month_diff = Date.now() - dob.getTime();

                            //convert the calculated difference in date format
                            var age_dt = new Date(month_diff);

                            //extract year from date
                            var year = age_dt.getUTCFullYear();

                            //now calculate the age of the user
                            var umur = Math.abs(year - 1970);

                            $('.tableView #tgl').text(data.bd +' ('+ umur+' Tahun)');
                            $('.tableView #ktp').text(data.foto_ktp);
                            $('.tableView #pekerjaan').text(data.pekerjaan);
                            $('.tableView #hp').text(data.no_hp);
                            $('.tableView #ft_kk').text(data.foto_kk);
                            $('.tableView #jk').text(data.jenkel);
                            $('.tableView #ft_rmh').text(data.foto_rumah);
                            $('.tableView #alamat').text(data.alamat+" RT "+data.rts.nama_rt+", Kelurahan "+data.rts.kelurahan.nama_kel+", "+"Kecamatan "+data.rts.kelurahan.kecamatan.nama_kec+".");
                            $('.tableView #lokasi').attr("href", 'https://www.google.com/maps/place/'+data.lat+','+data.long+'/@'+data.lat+','+data.long+'/data=!3m1!1e3');
                            // $('.tableView #lokasi').attr("href", 'https://www.google.com/maps/search/?api=1&query='+data.lat+','+data.long );
                            $('.tableView #lokasi').children('u').text('Tautan Lokasi Google Map' );
                            var linkAsset = "{{asset('storage')}}";
                    })
            });
            function listmenu(selectedValue) {
                $.ajax({
                    url: "{{url('fetch-menu')}}",
                    type: "GET",
                    dataType: 'json',
                    success: function (result) {
                    if (result.includes("error")) {
                        alert("Data menu tidak ditemukan");
                    } else {
                        console.log(result);
                        // $('#menu').html('<option value="">-- Pilih Menu --</option>');
                        // $.each(result, function (key, value) {
                        // const selected = value.id === selectedValue ? 'selected' : '';
                        // const menuOption = '<option value="' + value.id + '" ' + selected + '>'  + value.nama + '</option>';
                        // $("#menu").append(menuOption);
                        // });
                        $('#menu').html('<option value="">-- Pilih Menu --</option>');
                        $.each(result, function (key, value) {
                            const selected = value.id === selectedValue ? 'selected' : '';
                            const waktu = value.waktu === 'Siang' ? 'Makan Siang' : 'Makan Malam';
                            const menuOption = '<option value="' + value.id + '" ' + selected + '>' + waktu + ' Pokmas ' + value.pokmas.nama + '</option>';
                            $("#menu").append(menuOption);
                        });

                    }
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                    console.log('Error:', errorThrown);
                    }
                });
            }
            function listpenerima(selectedValue) {
                $.ajax({
                    url: "{{url('fetch-penerima')}}",
                    type: "GET",
                    dataType: 'json',
                    success: function (result) {
                    if (result.includes("error")) {
                        alert("Data penerima dalam kelurahan tidak ditemukan");
                    } else {
                        $('#penerima').html('<option value="">-- Pilih Penerima --</option>');
                        $.each(result, function (key, value) {
                        const selected = value.id === selectedValue ? 'selected' : '';
                        const PenerimaOption = '<option value="' + value.id + '" ' + selected + '>'  + value.nama + '</option>';
                        $("#penerima").append(PenerimaOption);
                        });
                    }
                    },
                    error: function (jqXHR, textStatus, errorThrown) {
                    console.log('Error:', errorThrown);
                    }
                });
            }
            $("#tambah-button").click(function(){

                $(".text-blue,.judul-form").text('Input Data Pengantaran');
                $(".ket-form").text('Mendaftarkan Pengantaran Rantang Kasih');
                $("#input-Pengantaran").attr("action","{{route('deliveries.store')}}");
                var patcher = $(".patcher");
                if (jQuery.contains(document, patcher[0])) {
                    // $("#input-Pengantaran").remove($(".patcher"));
                    patcher.remove();
                }
                listpenerima();
                listmenu();
                $("#form-box").show();
                $("#data-box").hide();
                $("#tambah-button").hide();
                $("#kembali-button").show();
            });

            $(".edit-data").click(function(){
                // conditioning
                $(".text-blue,.judul-form").text('Edit Data Pengantaran');
                $(".ket-form").text('Mengubah Data Pengantaran Rantang Kasih');
                var url_edit = $(this).attr('aksi');
                $("#input-Pengantaran").attr("action", url_edit);
                $("#input-Pengantaran").append('<input class="patcher" type="hidden" name="_method" value="patch">');
                $("#form-box").show();
                $("#data-box").hide();
                $("#tambah-button").hide();
                $("#kembali-button").show();
                // EO conditioning

                // populating fields
                var userURL = $(this).attr('url');

                $.get(userURL, function (data) {
                    data = data[0];
                    var idp = data.penerima.id;
                    // console.log(idp);
                    console.log(data.menu);
                $("#pengantar").val(data.pengantar.id);
                $("#menu").val(data.menu);
                if (data.status == 'Sudah diantar') {
                    $("#Sudah_diantar").attr("checked", true);
                }else{
                    $("#Belum_diantar").attr("checked", true);
                }
                $("#karbo_consmd").val(data.karbo_consmd);
                $("#l_hwn_consmd").val(data.l_hwn_consmd);
                $("#l_nbt_consmd").val(data.l_nbt_consmd);
                $("#sayur_consmd").val(data.sayur_consmd);
                $("#buah_consmd").val(data.buah_consmd);
                $("#pengaduan").val(data.pengaduan);
                // if (result.includes("error")) {
                //             alert("Data penerima dalam kelurahan tidak ditemukan");
                // } else {
                //     $('#penerima').html('<option value="">-- Pilih Penerima --</option>');
                //     $.each(result, function (key, value) {
                //         const PenerimaOption = '<option value="' + value.id + '" >'  + value.nama + '</option>';
                //         $("#penerima").append(PenerimaOption);
                //     });
                // }
                        listpenerima(idp);
                        listmenu(idp);
                })
                // $("#penerima option[ value]").val(data.penerima.id).change();
                // EO populating fields
            });

            $("#kembali-button").click(function(){
                $("#form-box").hide();
                $("#data-box").show();
                $("#tambah-button").show();
                $("#kembali-button").hide();
                $('input').each(function() {
                    $(this).val("");
                    // console.log($(this));
                });
            });

        </script>
        {{-- @include('peta.index')
        @include('aplikasi.dropdown') --}}
@endsection

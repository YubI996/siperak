@extends('admin::layouts.app')

@section('custom-css')
    <link rel="stylesheet" type="text/css" href="{{asset('admin/src/plugins/datatables/css/dataTables.bootstrap4.min.css')}}" />
	<link rel="stylesheet" type="text/css" href="{{asset('admin/src/plugins/datatables/css/responsive.bootstrap4.min.css')}}" />
    <style>
        .leaflet-container{
            height: 73.5vh;
                width: 90vw;
                max-width: 101%;
                max-height: 100%;
                z-index: 1;
                /* padding-left: 82vw */
        }
    </style>
@endsection
@section('title', 'Anggota Pokmas')
@section('item')
    <a href="{{route('home2')}}">Home</a>
@endsection

@section('papan-kanan')
    <button id="tambah-button" type="button" class="btn btn-outline-primary pull-right">Tambah Anggota Pokmas</button>
    <button id="kembali-button" type="button" class="btn btn-outline-secondary pull-right">Batal</button>
@endsection

@section('item-active', 'Anggota Pokmas')

@section('content')
    <!-- Simple Datatable start -->
        <div class="card-box mb-30" id="data-box">
            <div class="pb-20">
                <table class="data-table table stripe hover nowrap" id="table-anggotas">
                    <thead>
                        <tr>
                            <!-- <th>Pokmas</th> -->
                            <th>Nama</th>
                            <th>Jabatan</th>
                            <th>Nomor HP</th>
                            <th class="datatable-nosort">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($agts as $data)
                            <tr>
                            <td>{{$data->nama}}</td>
                            <td>{{$data->jabatan}}</td>
                            <td>{{$data->noHp}}</td>
                            <td>
                                <div class="dropdown">
                                    <a class="btn btn-link font-24 p-0 line-height-1 no-arrow dropdown-toggle"
                                        href="#" role="button" data-toggle="dropdown">
                                        <i class="dw dw-more"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-icon-list">
                                        <a class="dropdown-item view-data" id="{{$data->id}}" url="{{ route('anggotas.show', $data->NIK) }}" href="#"  data-toggle="modal" data-target="#view-anggota"><i class="dw dw-eye"></i>View</a>
                                        <a class="dropdown-item edit-data" id="edit-{{$data->id}}" url="{{ route('anggotas.edit', $data->NIK) }}" aksi="{{ route('anggotas.update', $data->id) }}" href="#"><i class="dw dw-edit2"></i>Edit</a>
                                        <a class="dropdown-item delete-data" href="#" data-toggle="modal" url="{{ route('anggotas.destroy', $data->NIK) }}" idx="{{$data->id}}" data-target="#confirm-hapus"><i class="dw dw-delete-3"></i>
                                            Delete</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <center><h4>Tidak ada data Anggota Pokmas.</h4></center>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>
                </table>
            </div>
        </div>
    <!-- Simple Datatable End -->

    <!-- form input penerima-->
    {{-- ubah form input ini menjadi form input dan edit, keterangan input atau edit diset lewat jquery.
        pemanggilan input lewat button tambah penerima, menyiapkan form untuk input dengan ngeset action form ke insert, dan keterangan form input.
        trigger edit lewat menu edit di data row. Menyiapkan form untuk edit dengan mengeset action form ke update, populating old values, dan keterangan form edit.--}}
        <div class="pd-20 card-box mb-30" id="form-box">
            <div class="clearfix">
                <div class="pull-left">
                    <h4 class="text-blue h4 judul-form"></h4>{{--set judul form--}}
                    <p class="mb-30 ket-form"></p>{{--set keterangan form, +edit data {{nama_penerima}} --}}
                </div>

            </div>
            <form name="input-anggota" id="input-anggota" method="POST" action="" enctype="multipart/form-data">
            @csrf
            <div class="form-group row">
                <label class="col-sm-12 col-md-2 col-form-label">Nama</label>
                <div class="col-sm-12 col-md-10">
                    <input class="form-control" type="text" placeholder="Nama" id="nama" name="nama" />
                    @error('nama')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="form-group row">
                <label class="col-sm-12 col-md-2 col-form-label">NIK</label>
                <div class="col-sm-12 col-md-10">
                    <input class="form-control" type="number" placeholder="NIK" id="NIK" name="NIK" maxlength="16" minlength="16" pattern="\d{16}" required />
                    @error('NIK')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="form-group row">
                <label class="col-sm-12 col-md-2 col-form-label">Jabatan</label>
                <div class="col-sm-12 col-md-10">
                    <select class="custom-select" name="jabatan" id="jabatan">
                        <option value="">-=Pilih Jabatan...</option>
                        <option value="Ketua">Ketua</option>
                        <option value="Pengawas">Pengawas</option>
                        <option value="Sekretaris">Sekretaris</option>
                        <option value="Persiapan">Persiapan</option>
                        <option value="Bendahara">Bendahara</option>
                        <option value="Penjamah Makanan">Penjamah Makanan</option>
                        <option value="Juru Masak">Juru Masak</option>
                        <option value="Petugas Pembersih">Petugas Pembersih</option>
                        <option value="Pengantar Makanan/Kurir">Pengantar Makanan/Kurir</option>
                    </select>
                    @error('jabatan')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="form-group row">
                <label class="col-sm-12 col-md-2 col-form-label">Alamat</label>
                <div class="col-sm-12 col-md-10">
                    <input class="form-control" type="text" placeholder="Alamat" id="alamat" name="alamat" />
                    @error('alamat')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            
            <div class="form-group row">
                <label class="col-sm-12 col-md-2 col-form-label">No. HP</label>
                <div class="col-sm-12 col-md-10">
                    <input class="form-control" type="tel" placeholder="No. HP" id="noHp" name="noHp" pattern="[0-9]{10,15}" />
                    @error('noHp')
                        <div class="text-danger">{{ $message }}</div>
                    @enderror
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
    <!-- akhir form input penerima -->

    {{-- modal view --}}
        <div class="modal fade bs-example-modal-lg" id="view-anggota" tabindex="-1"
            role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="myLargeModalLabel">
                            Biodata Anggota PokMas
                        </h4>
                        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">
                            ×
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="row" style="display: flex; justify-content: center;">
                            <div class="col-lg-12 col-md-12 col-sm-12">
                                <table class="table table-striped table-bordered tableView">
                                    <tbody>
                                        <tr>
                                            <td><strong>Nama</strong></td>
                                            <td style="text-align: center;" valign="middle" id="nama"></td>
                                            <td><strong>NIK</strong></td>
                                            <td style="text-align: center;" valign="middle" id="nik"></td>
                                        </tr>
                                        <tr>
                                            <td><strong>Jabatan</strong></td>
                                            <td style="text-align: center;" valign="middle" id="jabatan"></td>
                                            <td><strong>Alamat</strong></td>
                                            <td style="text-align: center;" valign="middle" id="alamat"></td>
                                        </tr>
                                        <tr>
                                            <td><strong>No HP</strong></td>
                                            <td style="text-align: center;" valign="middle" id="nohp"></td>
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
                var idx = $(this).attr("idx");
                console.log("URL to delete:", url_hapus); // Log URL for debugging

                $.ajax({
                    type: "DELETE", // Ensure method is DELETE
                    url: url_hapus,
                    dataType: "json",
                    data: {
                        idx: idx,
                        _token: '{{ csrf_token() }}' // Ensure CSRF token is included
                    },
                    success: function(response) {
                        console.log("Response:", response); // Log response for debugging
                        location.reload(); // Reload the page on success
                    },
                    error: function(response) {
                        console.log("Error response:", response); // Log error response for debugging
                    }
                });
            });

            $(".view-data").click(function(){
                var anggotaURL = $(this).attr('url');
                $.get(anggotaURL, function (data) {
                    var data = data.agt;
                    // Mengisi data ke dalam tabel
                    $('.tableView #nama').text(data.nama);
                    $('.tableView #nik').text(data.NIK);
                    $('.tableView #jabatan').text(data.jabatan);
                    $('.tableView #alamat').text(data.alamat);
                    $('.tableView #nohp').text(data.noHp);
                });
            });

            $("#tambah-button").click(function(){
                console.log("clicked");
                $(".text-blue,.judul-form").text('Input Data Anggota Pokmas');
                $(".ket-form").text('Mengajukan Anggota Pokmas Rantang Kasih');
                $("#input-anggota").attr("action","{{route('anggotas.store')}}");
                var patcher = $(".patcher");
                if (jQuery.contains(document, patcher[0])) {
                    // $("#input-penerima").remove($(".patcher"));
                    patcher.remove();
                }
                populatePokmas();
                $("#form-box").show();
                $("#data-box").hide();
                $("#tambah-button").hide();
                $("#kembali-button").show();
            });
            $(".edit-data").click(function(){
                // conditioning
                populatePokmas();
                $(".text-blue,.judul-form").text('Edit Data Anggota Pokmas');
                $(".ket-form").text('Mengubah Data Anggota Pokmas');
                var url_edit = $(this).attr('aksi');
                $("#input-anggota").attr("action", url_edit);
                $("#input-anggota").append('<input class="patcher" type="hidden" name="_method" value="patch">');
                $("#form-box").show();
                $("#data-box").hide();
                $("#tambah-button").hide();
                $("#kembali-button").show();
                // EO conditioning

                // populating fields
                var userURL = $(this).attr('url');
                $.get(userURL, function (data) {
                    // console.log(data.agt);
                var data = data.agt;
                $("#nama").val(data.nama);
                $("#NIK").val(data.NIK);
                $("#jabatan").val(data.jabatan);
                $("#alamat").val(data.alamat);
                $("#noHp").val(data.noHp);
            });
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
            function populatePokmas() {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                    $.ajax({
                        url: '{{route("api.pokmas")}}',
                        success: function(response) {
                            $('#pokmas').empty();
                            // console.log(response);
                            $.each(response, function(id, name) {
                                $('#pokmas').append(new Option(name, id))
                            })
                        }
                    });
            }
        </script>
@endsection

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
@section('title', 'Dokumen')
@section('item')
    <a href="{{route('home2')}}">Home</a>
@endsection

@section('papan-kanan')
    <button id="tambah-button" type="button" class="btn btn-outline-primary pull-right">Tambah Dokumen</button>
    <button id="kembali-button" type="button" class="btn btn-outline-secondary pull-right">Batal</button>
@endsection

@section('item-active', 'Dokumen')

@section('content')
    <!-- Simple Datatable start -->
        <div class="card-box mb-30" id="data-box">
            <div class="pb-20">
                <table class="data-table table stripe hover nowrap" id="table-dokumen">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Nomor</th>
                            <th>file</th>
                            <th class="datatable-nosort">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($docs as $data)
                            <tr>
                            <td>{{$data->nama_berkas.' '}}</td>
                            <td>{{$data->nomor_tanggal}}, {{__(date_format($data->created_at,"l, d F Y H:i"))}}</td>
                            <td>
                                <!-- <a href="{{ route('documents.download', $data->id) }}">
                                <i class="dw dw-file"></i> Download
                                </a> -->
                                <a href="{{ route('documents.view', $data->nomor_tanggal) }}" target="_blank">
                                    <i class="dw dw-eye"></i>View
                                </a>
                                <!-- <a href="{{ asset('storage/' . $data->file_berkas) }}" target="_blank">
                                    <i class="fas fa-file-alt"></i> View
                                </a> -->
                            </td>
                            <td>
                                <div class="dropdown">
                                    <a class="btn btn-link font-24 p-0 line-height-1 no-arrow dropdown-toggle"
                                        href="#" role="button" data-toggle="dropdown">
                                        <i class="dw dw-more"></i>
                                    </a>
                                    <div class="dropdown-menu dropdown-menu-right dropdown-menu-icon-list">
                                        <!-- <a class="dropdown-item view-data" id="{{$data->id}}" url="{{ url('documents', $data->id) }}" href="#"  data-toggle="modal" data-target="#view-dokumen"><i class="dw dw-eye"></i></a> -->
                                        <a class="dropdown-item edit-data" id="edit-{{$data->id}}" url="{{ route('documents.edit', $data->nomor_tanggal) }}" aksi="{{ route('documents.update', $data->id) }}" href="#"><i class="dw dw-edit2"></i> Edit</a>
                                        <a class="dropdown-item delete-data" href="#" data-toggle="modal" url="{{ route('documents.destroy', $data->nomor_tanggal) }}" idx="{{$data->id}}" data-target="#confirm-hapus"><i class="dw dw-delete-3"></i>
                                            Delete</a>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <center><h4>Tidak ada data dokumen.</h4></center>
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
        trigger edit lewat dokumen edit di data row. Menyiapkan form untuk edit dengan mengeset action form ke update, populating old values, dan keterangan form edit.--}}
        <div class="pd-20 card-box mb-30" id="form-box">
            <div class="clearfix">
                <div class="pull-left">
                    <h4 class="text-blue h4 judul-form"></h4>{{--set judul form--}}
                    <p class="mb-30 ket-form"></p>{{--set keterangan form, +edit data {{nama_penerima}} --}}
                </div>

            </div>
            <form name="input-dokumen" id="input-dokumen" method="POST" action="" enctype="multipart/form-data">
                @csrf

                <!-- Judul -->
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Judul</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" type="text" placeholder="Judul Dokumen" id="judul" name="nama_berkas" required />
                    </div>
                </div>

                <!-- Nomor -->
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">Nomor</label>
                    <div class="col-sm-12 col-md-10">
                        <input class="form-control" type="text" placeholder="Nomor Dokumen" id="nomor" name="nomor_tanggal" required />
                    </div>
                </div>

                <!-- File Upload -->
                <div class="form-group row">
                    <label class="col-sm-12 col-md-2 col-form-label">File Dokumen</label>
                    <div class="col-sm-12 col-md-10">
                        <input type="file" id="file-berkas" name="file_berkas" class="form-control" required />
                    </div>
                </div>

                <!-- Action -->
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
    <div class="modal fade bs-example-modal-lg" id="view-dokumen" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title" id="myLargeModalLabel">
                        Detail Dokumen
                    </h4>
                    <button type="button" class="close" data-dismiss="modal" aria-hidden="true">
                        ×
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-lg-12 col-md-12 col-sm-12">
                            <!-- Document Image -->
                            <div style="display: flex; justify-content: center;">
                                <img class="d-block w-50 h-50" id="ft-dokumen" src="" alt="Dokumen Foto">
                            </div>
                        </div>
                    </div>

                    <div class="row" style="display: flex; justify-content: center;">
                        <div class="col-lg-12 col-md-12 col-sm-12">
                            <table class="table table-striped table-bordered tableView">
                                <tbody>
                                    <tr>
                                        <td><strong>Judul</strong></td>
                                        <td style="text-align: center;" valign="middle" id="judul"></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Nomor</strong></td>
                                        <td style="text-align: center;" valign="middle" id="nomor"></td>
                                    </tr>
                                    <tr>
                                        <td><strong>File</strong></td>
                                        <td style="text-align: center;" valign="middle" id="file">
                                            <a id="file-link" href="" target="_blank">Lihat Dokumen</a>
                                        </td>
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
                var idx =  $(this).attr("idx");
                // console.log(url_hapus);
                $.ajax({
                    type: "DELETE",
                    url: url_hapus,
                    dataType: "json",
                    data: {
                        idx: idx,
                        _token: '{{csrf_token()}}'
                    },
                    success: function (response) {
                        // console.log(response);
                        location.reload();
                    },
                    error: function(response) {

                    }
                });
            });
            $("#tambah-button").click(function(){

                $(".text-blue,.judul-form").text('Input Data Dokumen');
                $(".ket-form").text('Mengunggah dokumen');
                $("#input-dokumen").attr("action","{{route('documents.store')}}");
                document.getElementById('file-berkas').setAttribute('required', true);
                var patcher = $(".patcher");
                if (jQuery.contains(document, patcher[0])) {
                    // $("#input-penerima").remove($(".patcher"));
                    patcher.remove();
                }
                // populateDokumen();
                $("#form-box").show();
                $("#data-box").hide();
                $("#tambah-button").hide();
                $("#kembali-button").show();
            });
            $(".edit-data").click(function(){
                // conditioning
                populateDokumen();
                $(".text-blue,.judul-form").text('Edit Data Dokumen');
                $(".ket-form").text('Mengubah Data Dokumen Rantang Kasih');
                var url_edit = $(this).attr('aksi');
                $("#input-dokumen").attr("action", url_edit);
                $("#input-dokumen").append('<input class="patcher" type="hidden" name="_method" value="patch">');
                $("#form-box").show();
                $("#data-box").hide();
                $("#tambah-button").hide();
                $("#kembali-button").show();
                $("input#file-berkas").removeAttr('required');
                // EO conditioning

                // populating fields
                var userURL = $(this).attr('url');
                // console.log(userURL);

                $.get(userURL, function (data) {
                    // console.log(data.document);
                    var data = data.document;
                    // console.log("aaaaaaaaaaaa3");
                    // $("#Dokumen").val(data.Dokumen.nama);
                    // $("#dokumen option[value='"+data.dokumen.id+"']").attr("selected",true);
                    $("input#judul").val(data.nama_berkas);
                    $("input#nomor").val(data.nomor_tanggal);
                    var linkAsset = "{{asset('storage/dokumen')}}";
                    $('input#file-berkas').attr("src",  '');
                    $('input#file-berkas').attr("src", data.file_berkas != null ? linkAsset+"/"+ data.file_berkas : "{{asset('admin/vendors/images/img404.gif')}}");
                });
            });

            $("#kembali-button").click(function(){
                $("#form-box").hide();
                $("#data-box").show();
                $("#tambah-button").show();
                $("#kembali-button").hide();
                $('input').each(function() {
                    $(this).val("");
                    console.log($(this));
                });
            });
            function populateDokumen() {
                $.ajaxSetup({
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    }
                });
                    $.ajax({
                        url: '{{route("api.documents")}}',
                        success: function(response) {
                            $('#dokumen').empty();
                            // console.log(response);
                            $.each(response, function(id, name) {
                                $('#dokumen').append(new Option(name, id))
                            })
                        }
                    });
            }
        </script>
@endsection

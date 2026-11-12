@if (Auth::user() !== NULL)
    <div class="left-side-bar">
		<div class="brand-logo">
			<a href="{{route('home2')}}">
				<img src="{{asset('admin/vendors/images/siperak-logo.png')}}" alt="" class="dark-logo">
				<img src="{{asset('admin/vendors/images/siperak-logo.png')}}" alt="" class="light-logo">
			</a>
			<div class="close-sidebar" data-toggle="left-sidebar-close">
				<i class="ion-close-round"></i>
			</div>
		</div>
        {{-- @if (Auth::user !== NULL) --}}
            <div class="menu-block customscroll">
                <div class="sidebar-menu">
                    <ul id="accordion-menu">
                        @if (in_array(\Auth::user()->role_id, [1,3]))
                        <li>
                            <a href="{{route('documents.index')}}" class="dropdown-toggle no-arrow">
                                <span class="micon dw dw-user-2"></span><span class="mtext">Dokumen</span>
                            </a>
                        </li>
                        @endif
                        @if (\Auth::user()->role_id != 8)
                            <li>
                                <a href="{{route('recipients.index')}}" class="dropdown-toggle no-arrow">
                                    <span class="micon dw dw-user-2"></span><span class="mtext">Penerima</span>
                                </a>
                            </li>
                        @endif
                        @if (\Auth::user()->role_id == 8)
                            <li>
                                <a href="{{route('scan')}}" class="dropdown-toggle no-arrow">
                                    <span class="micon dw dw-user-2"></span><span class="mtext">Pemindai</span>
                                </a>
                            </li>
                        @endif
                        @if (in_array(\Auth::user()->role_id, [1,3,4]))
                            <li>
                                <a href="{{route('pokmases.index')}}" class="dropdown-toggle no-arrow">
                                    <span class="micon dw dw-user-11"></span><span class="mtext">Kelompok Masyarakat</span>
                                </a>
                            </li>
                                <li>
                                    <a href="{{route('anggotas.index')}}" class="dropdown-toggle no-arrow">
                                        <span class="micon dw dw-user-11"></span><span class="mtext"> Anggota PokMas</span>
                                    </a>
                                </li>
                        @endif
                        {{-- Akun dibuat dan dikelola super admin saja (rute users: role:1). --}}
                        @if (\Auth::user()->role_id == 1)
                                <li>
                                    <a href="{{route('users.index')}}" class="dropdown-toggle no-arrow">
                                        <span class="micon dw dw-user-12"></span><span class="mtext">Pengguna</span>
                                    </a>
                                </li>
                        @endif
                        @if (\Auth::user()->role_id != 8)
                            <li>
                                <a href="{{route('menus.index')}}" class="dropdown-toggle no-arrow">
                                    <span class="micon dw dw-food-cart"></span><span class="mtext">Senarai Pangan</span>
                                </a>
                            </li>
                        @endif
                        <li>
                            <a href="{{route('deliveries.index')}}" class="dropdown-toggle no-arrow">
                                <span class="micon dw dw-user-2"></span><span class="mtext">Pengantaran</span>
                            </a>
                        </li>
                        {{-- <li>
                            <a href="sitemap.html" class="dropdown-toggle no-arrow">
                                <span class="micon dw dw-diagram"></span><span class="mtext">Sitemap</span>
                            </a>
                        </li> --}}
                    </ul>
                </div>
            </div>
	</div>
	<div class="mobile-menu-overlay"></div>
@endif

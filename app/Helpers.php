<?php
    use App\Models\Recipient as P;
    use App\Models\Pokmas as Po;
    use App\Models\Log as l;
    use App\Models\History as H;
    use Carbon\Carbon;
    use SimpleSoftwareIO\QrCode\Facades\QrCode;
    use Illuminate\Support\Facades\DB;

    /**
     * Write a log of the current user's action.
     *
     * @param string $ket description of the action
     * @return void
     */
    function logit($ket){
        l::insert([
            'action' => $ket,
            'actor' => Auth::id(),
            'created_at' => Carbon::now()
        ]);
    }
    /**
     * Generate a random string of a specified length from a given character set.
     * 
     * @param int $length The length of the string to generate. Defaults to 15.
     * @param string $keyspace The character set to use. Defaults to alphanumeric.
     * @return string The generated string.
     * @throws \RangeException if $length is not a positive integer.
     */
    function random_slug(int $length = 15,
        string $keyspace = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'): string
    {
        if ($length < 1) {
            throw new \RangeException("Length must be a positive integer");
        }
        $keyspace_length = strlen($keyspace);
        $random_string = '';
        for ($i = 0; $i < $length; $i++) {
            $random_string .= $keyspace[random_int(0, $keyspace_length - 1)];
        }
        return $random_string;
    }
    // status penerimaan bantuan terbaru berdasarkan slug
    function get_status_trima($slug):String
    {
        $P = P::where("slug", $slug)->first();
        $H = $P->Histories()->latest()->first();
        $status_adm = $H->status_trima;
        return $status_adm;
    }
    /**
     * Jumlah penerima bantuan yang mengajukan penerimaan.
     * 
     * @return int The count of recipients who have submitted a request for assistance.
     */
    function get_pengajuan_count() {
        try {
            $count = H::whereIn('id', function ($query)
            {
                $query->select(DB::raw('MAX(id)'))
                    ->from('histories')
                    ->whereRaw('histories.recipient = histories.recipient')
                    ->groupBy('recipient');
            })
            ->where('status_trima', '=', 'Mengajukan Penerimaan')
            ->count();
            return $count;
        } catch (\Exception $e) {
            return 0;
        }
    }
    // jumlah penerima bantuan aktif
    function count_active_recipient():int
    {
        return P::where('status_trima', 'Menerima')->count();
    }

    function get_penyakit_count() {
    $penyakit_count = P::where('status_trima', 'Menerima')
                                    ->selectRaw('penyakit, count(*) as count')
                                    ->groupBy('penyakit')
                                    ->get()
                                    ->pluck('count', 'penyakit')
                                    ->toArray();
    if ($penyakit_count === null) {
        $penyakit_count = 0;
    }
    return $penyakit_count;
    }
    function getMonthlyCounts($status_trima){
        // Get the oldest and newest history records
        $oldestHistory = DB::table('histories')->orderBy('created_at', 'asc')->first();
        $newestHistory = DB::table('histories')->orderBy('created_at', 'desc')->first();
    
        if (null === $oldestHistory || null === $newestHistory) {
            throw new \Exception('No history records found');
        }
    
        $startingMonth = new DateTime($oldestHistory->created_at);
        $endingMonth = new DateTime($newestHistory->created_at);
        $currentMonth = new DateTime();
    
        $monthlyCounts = [];
        $monthlyRec = [];
        
        while ($startingMonth <= $endingMonth && $startingMonth <= $currentMonth) {
            $monthName = $startingMonth->format('F Y');
            $filteredRec = [];
    
            foreach ($monthlyRec as $key => $recID) {
                $statusRec = H::whereYear('created_at', '=', $startingMonth->format('Y'))
                    ->whereMonth('created_at', '=', $startingMonth->format('m'))
                    ->where('recipient', $recID)
                    ->value('status_trima');
                if (!empty($statusRec) && ($statusRec == $status_trima)) {
                    $filteredRec[] = $recID;
                }
            }
    
            if (!empty($filteredRec)) {
                $monthlyRec = $filteredRec;
            }
    
            $currentRec = H::where('status_trima', $status_trima)
                ->whereYear('created_at', '=', $startingMonth->format('Y'))
                ->whereMonth('created_at', '=', $startingMonth->format('m'))
                ->pluck('recipient')
                ->toArray();
    
            if (empty($currentRec) && !empty($monthlyRec)) {
                $monthlyCounts[$monthName] = !empty($monthlyCounts) ? end($monthlyCounts) : 0;
            } elseif (empty($currentRec) && empty($monthlyRec)) {
                $monthlyCounts[$monthName] = 0;
            } elseif (!empty($currentRec) && !empty($monthlyRec)) {
                $monthlyRec = array_merge($monthlyRec, $currentRec);
                $monthlyCounts[$monthName] = count($monthlyRec);
            } else {
                $monthlyCounts[$monthName] = count($currentRec);
                $monthlyRec = $currentRec;
            }
    
            $startingMonth->modify('+1 month');
        }
    
        return $monthlyCounts;
    }
    
    function getStatusRumahCounts() {
        $counts = DB::table('recipients')
                    ->select('status_rumah', DB::raw('count(*) as count'))
                    ->where('status_trima', 'Menerima')
                    ->groupBy('status_rumah')
                    ->get();

        $data = [];
        foreach ($counts as $count) {
            // $data["asa"] = $count->count;
            $data[$count->status_rumah] = $count->count;
        }
        return $data;
    }


    // Jumlah penerima Laki-laki
    function count_laki()
    {
        return P::where('status_trima', 'Menerima')->where('jenkel', 'Laki-laki')->count();
    }

    // Jumlah penerima Perempuan
    function count_bini():int
    {
        return P::where('status_trima', 'Menerima')->where('jenkel', 'Perempuan')->count();
    }

    // rata-rata umur PENERIMA
    function avg_age(){
        $rs = P::where('status_trima', 'Menerima')->get();
        if($rs->count()<1)
        {
            return 0;
        }
        $avgAge = $rs->avg(function ($r) {
            return $r->getAge();
        });

        return round($avgAge);
    }

    function get_pokmas():int
    {
        return Po::count();
    }

    function count_kel():int
    {
        return P::where('status_trima', 'Menerima')->get()->groupBy('Rts.Kelurahan')->count();
    }

    // QR (SVG) yang mengarah ke rute pemindaian penerima (recipients.scan).
    function QrIt($slug)
    {
        return QrCode::size(300)->errorCorrection('H')->generate(route('recipients.scan', $slug));
    }

    /**
     * Buat QR code PNG dengan GD, opsional dengan logo di tengah.
     *
     * Pengganti QrCode::format('png') dari simple-qrcode, yang mewajibkan
     * ekstensi imagick (tidak terpasang di server ini).
     *
     * @param string      $text      isi QR
     * @param int         $size      lebar/tinggi gambar dalam piksel
     * @param string|null $logoPath  path file lokal logo (bukan URL)
     * @param float       $logoRatio lebar logo relatif terhadap QR; jaga <= 0.3 agar tetap terbaca (koreksi galat H)
     * @return string biner PNG
     */
    function qr_png(string $text, int $size = 300, ?string $logoPath = null, float $logoRatio = 0.3): string
    {
        $matrix = \BaconQrCode\Encoder\Encoder::encode(
            $text,
            \BaconQrCode\Common\ErrorCorrectionLevel::H(),
            'UTF-8'
        )->getMatrix();

        $quiet = 4; // zona sepi standar, dalam modul
        $modules = $matrix->getWidth() + 2 * $quiet;
        $scale = max(1, intdiv($size, $modules));
        $px = $modules * $scale;

        $img = imagecreatetruecolor($px, $px);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        imagefill($img, 0, 0, $white);

        for ($y = 0; $y < $matrix->getHeight(); $y++) {
            for ($x = 0; $x < $matrix->getWidth(); $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $x0 = ($x + $quiet) * $scale;
                    $y0 = ($y + $quiet) * $scale;
                    imagefilledrectangle($img, $x0, $y0, $x0 + $scale - 1, $y0 + $scale - 1, $black);
                }
            }
        }

        if ($px !== $size) {
            $resized = imagecreatetruecolor($size, $size);
            imagecopyresized($resized, $img, 0, 0, 0, 0, $size, $size, $px, $px);
            imagedestroy($img);
            $img = $resized;
        }

        if ($logoPath !== null && is_file($logoPath)) {
            $logo = @imagecreatefromstring(file_get_contents($logoPath));
            if ($logo !== false) {
                $lw = imagesx($logo);
                $lh = imagesy($logo);
                $tw = (int) round($size * $logoRatio);
                $th = (int) round($tw * $lh / max(1, $lw));
                imagealphablending($img, true);
                imagecopyresampled($img, $logo, intdiv($size - $tw, 2), intdiv($size - $th, 2), 0, 0, $tw, $th, $lw, $lh);
                imagedestroy($logo);
            }
        }

        ob_start();
        imagepng($img);
        imagedestroy($img);

        return ob_get_clean();
    }

    /**
     * URL bertanda tangan (signed) dan berbatas waktu untuk berkas di storage/app/public.
     *
     * Rute /storage mewajibkan login; pakai ini bila berkas perlu dibuka oleh
     * pihak yang tidak login, misalnya tautan yang dibagikan.
     *
     * @param string $path    path relatif terhadap storage/app/public, mis. "documents/sk.pdf"
     * @param int    $minutes masa berlaku tautan
     */
    function berkas_url(string $path, int $minutes = 30): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'storage.show',
            now()->addMinutes($minutes),
            ['path' => ltrim(str_replace('\\', '/', $path), '/')]
        );
    }
?>

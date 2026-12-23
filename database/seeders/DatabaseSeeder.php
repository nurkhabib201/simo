<?php
namespace Database\Seeders;
use App\Models\Category;
use App\Models\EmployeeEvaluation;
use App\Models\EyeExamination;
use App\Models\WorkSchedule;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder {
    public function run(): void {
        // Admin = petugas RO (akses penuh); Kasir = magang SMK/mahasiswa (terbatas)
        $admin = User::updateOrCreate(['email'=>'admin@simo.test'],
            ['name'=>'Admin RO','role'=>'admin','position'=>'Petugas RO (Refractionist Optician)','is_active'=>true,'password'=>Hash::make('password')]);
        $kasir = User::updateOrCreate(['email'=>'kasir@simo.test'],
            ['name'=>'Kasir Magang','role'=>'kasir','position'=>'Kasir Magang SMK/Mahasiswa','is_active'=>true,'password'=>Hash::make('password')]);
        // Jadwal kerja demo: admin Senin-Sabtu 09-20, kasir Senin-Jumat 09-16 + Sabtu 09-14, Minggu libur.
        foreach (range(1,7) as $day) {
            WorkSchedule::updateOrCreate(['user_id'=>$admin->id,'day_of_week'=>$day],
                $day === 7 ? ['is_off'=>true,'start_time'=>null,'end_time'=>null]
                           : ['is_off'=>false,'start_time'=>'09:00','end_time'=>'20:00']);
            WorkSchedule::updateOrCreate(['user_id'=>$kasir->id,'day_of_week'=>$day],
                $day === 7 ? ['is_off'=>true,'start_time'=>null,'end_time'=>null]
                    : ['is_off'=>false,'start_time'=>'09:00','end_time'=>$day === 6 ? '14:00' : '16:00']);
        }
        // Evaluasi demo kasir bulan ini.
        $demoEval = EmployeeEvaluation::where('user_id',$kasir->id)
            ->whereDate('period_start', Carbon::today()->startOfMonth())->first()
            ?? new EmployeeEvaluation(['user_id'=>$kasir->id,
                'period_start'=>Carbon::today()->startOfMonth()->toDateString()]);
        $demoEval->fill(['evaluator_id'=>$admin->id,'period_end'=>Carbon::today()->endOfMonth()->toDateString(),
             'target_amount'=>5000000,'score'=>85,
             'notes'=>'Demo: pelayanan ramah, pencatatan pembayaran rapi. Tingkatkan kecepatan input resep.'])->save();
        // Master kategori (slug sama dengan kolom string lama products.category)
        $categories = collect([
            ['Frame','frame','Frame / bingkai kacamata'],
            ['Lensa','lensa','Lensa kacamata (single vision, progresif, dll)'],
            ['Softlens','softlens','Lensa kontak / softlens'],
            ['Aksesori','aksesori','Aksesori: case, cairan, lap, tali, dll'],
        ])->mapWithKeys(fn($c)=>[$c[1]=>Category::updateOrCreate(['slug'=>$c[1]],
            ['name'=>$c[0],'description'=>$c[2],'is_active'=>true])]);
        $suppliers = collect([
            ['PT Optik Nusantara','Bapak Hadi','081298765001','sales@optiknusantara.co.id','Jl. Mangga Dua Raya No. 8','Jakarta','Frame & lensa, kirim 2-3 hari kerja.'],
            ['CV Lensa Sejahtera','Ibu Rina','082198765002','order@lensasejahtera.co.id','Jl. Asia Afrika No. 120','Bandung','Lensa progresif & photochromic.'],
            ['Sinar Softlens Indonesia','Bapak Dodi','085798765003',null,'Jl. Tunjungan No. 45','Surabaya','Softlens & cairan perawatan.'],
        ])->map(fn($x)=>Supplier::updateOrCreate(['name'=>$x[0]],
            ['contact_person'=>$x[1],'phone'=>$x[2],'email'=>$x[3],'address'=>$x[4],'city'=>$x[5],'notes'=>$x[6],'is_active'=>true]));
        $supplierByCategory = ['frame'=>$suppliers[0]->id,'lensa'=>$suppliers[1]->id,
            'softlens'=>$suppliers[2]->id,'aksesori'=>$suppliers[0]->id];
        // Pengaturan default: profil usaha + struk (tidak menimpa yang sudah diubah user)
        foreach ([
            'business_name'=>'SIMO Optikal','business_owner'=>'Admin SIMO',
            'business_address'=>'Jl. Merdeka No. 12, Jakarta Pusat',
            'business_phone'=>'021-5550123','business_whatsapp'=>'081234567890',
            'business_email'=>'halo@simo-optikal.test','business_hours'=>'Senin–Sabtu 09.00–20.00',
            'receipt_header'=>'Terima kasih sudah berkunjung',
            'receipt_footer'=>'Terima kasih sudah mempercayakan kebutuhan kacamata Anda kepada kami. Mohon bawa nota ini saat pengambilan.',
            'receipt_show_logo'=>'1','receipt_show_address'=>'1','receipt_show_phone'=>'1','receipt_paper_width'=>'80',
        ] as $key=>$value) {
            Setting::firstOrCreate(['key'=>$key], ['value'=>$value]);
        }
        $customers = collect([
            ['Budi Santoso','081234567890','budi.santoso@gmail.com','Jl. Merdeka No. 12, Jakarta Pusat','1990-05-14','Kontrol resep tiap 6 bulan.'],
            ['Siti Rahmawati','082198765432','siti.rahma@gmail.com','Jl. Sudirman No. 88, Bandung','1995-09-02',null],
            ['Andi Wijaya','085711223344',null,'Jl. Ahmad Yani No. 5, Surabaya','1987-01-27','Suka frame ringan.'],
            ['Dewi Lestari','081398765400','dewi.lestari@yahoo.com','Jl. Diponegoro No. 21, Yogyakarta','2000-12-08',null],
            ['Rizky Pratama','087812340987',null,'Jl. Gajah Mada No. 3, Semarang','1998-03-19','Pekerja kantoran, sering depan layar.'],
            ['Maya Kusuma','081677788899','maya.kusuma@gmail.com','Jl. Asia Afrika No. 10, Bandung','1993-07-25',null],
            ['Fajar Nugroho','085244455566',null,'Jl. Veteran No. 44, Malang','1985-11-30',null],
            ['Putri Ayu','089611122233','putri.ayu@gmail.com','Jl. Kenanga No. 7, Denpasar','2002-04-16','Mahasiswa.'],
        ])->map(fn($c)=>Customer::updateOrCreate(['name'=>$c[0]],['phone'=>$c[1],'email'=>$c[2],'address'=>$c[3],'birth_date'=>$c[4],'notes'=>$c[5]]));
        $products = collect([
            ['FRM-001','Frame Aviator Hitam','RayBan Style','frame',250000,450000,18,3,'pcs'],
            ['FRM-002','Frame Kotak Premium','Oakley Style','frame',320000,575000,12,3,'pcs'],
            ['FRM-003','Frame Bulat Retro','Vintage Co','frame',180000,350000,2,3,'pcs'],
            ['FRM-004','Frame Titanium Ringan','Titan Pro','frame',450000,850000,9,2,'pcs'],
            ['FRM-005','Frame Anak Fleksibel','KidsFlex','frame',120000,225000,15,4,'pcs'],
            ['LEN-001','Lensa Single Vision 1.56','Essilor Style','lensa',150000,300000,40,5,'pasang'],
            ['LEN-002','Lensa Anti Radiasi Bluecut','BlueGuard','lensa',220000,425000,32,5,'pasang'],
            ['LEN-003','Lensa Progresif 1.60','ProgMax','lensa',550000,975000,14,3,'pasang'],
            ['LEN-004','Lensa Photochromic','SunAdapt','lensa',380000,675000,3,3,'pasang'],
            ['SOF-001','Softlens Bening Bulanan -1.00 s/d -6.00','ClearView','softlens',65000,125000,50,10,'box'],
            ['SOF-002','Softlens Warna Cokelat','ColorPop','softlens',80000,150000,1,5,'box'],
            ['AKS-001','Cairan Softlens 120ml','FreshCare','aksesori',28000,55000,60,10,'botol'],
            ['AKS-002','Hardcase Kacamata Premium','SIMO','aksesori',35000,75000,45,8,'pcs'],
            ['AKS-003','Lap Microfiber + Spray Pembersih','SIMO','aksesori',18000,40000,80,15,'set'],
            ['AKS-004','Tali Kacamata Sport','SportStrap','aksesori',15000,35000,25,5,'pcs'],
        ])->map(function($p) use ($categories,$supplierByCategory){
            // Stok hanya diisi saat produk pertama dibuat; seed ulang tidak me-reset stok.
            $product = Product::firstOrCreate(['sku'=>$p[0]],['name'=>$p[1],'brand'=>$p[2],'category'=>$p[3],
                'category_id'=>$categories[$p[3]]->id,'supplier_id'=>$supplierByCategory[$p[3]],
                'purchase_price'=>$p[4],'selling_price'=>$p[5],'stock'=>$p[6],'min_stock'=>$p[7],'unit'=>$p[8],
                'description'=>'Produk demo SIMO.','is_active'=>true]);
            $product->update(['category_id'=>$categories[$p[3]]->id,'supplier_id'=>$supplierByCategory[$p[3]]]);
            return $product;
        })->keyBy('sku');
        // [customerIdx, [sku...], daysAgo, status, paidFraction, discount, method, resep]
        $demo = [
            [0,['FRM-001','LEN-002'],0,'diproses',0.5,25000,'transfer',[-2.25,-0.50,180,null,-2.00,-0.75,170,null,62]],
            [1,['FRM-004','LEN-003'],0,'diterima',0.3,0,'qris',[-1.50,0,0,1.75,-1.75,-0.25,90,1.75,64]],
            [2,['FRM-002','LEN-001','AKS-002'],1,'selesai',1.0,50000,'tunai',[-3.00,-1.00,175,null,-2.75,-0.50,10,null,63]],
            [3,['SOF-001','AKS-001'],2,'diambil',1.0,0,'qris',[-2.50,0,0,null,-2.50,0,0,null,0]],
            [4,['FRM-003','LEN-004'],3,'diproses',0.5,0,'transfer',[-0.75,0,0,null,-1.00,-0.25,180,null,61]],
            [5,['FRM-001','LEN-002','AKS-003'],5,'diambil',1.0,30000,'edc',[-4.00,-1.25,15,null,-3.75,-1.00,165,null,60]],
            [6,['FRM-005','LEN-001'],6,'selesai',0.0,0,null,[-1.25,0,0,null,-1.00,0,0,null,54]],
            [7,['SOF-002','AKS-001'],8,'diambil',1.0,0,'tunai',[-1.75,0,0,null,-1.75,0,0,null,0]],
            [0,['AKS-002','AKS-003'],12,'diambil',1.0,0,'tunai',[null,null,null,null,null,null,null,null,null]],
            [1,['FRM-002','LEN-002'],18,'diambil',1.0,75000,'transfer',[-2.00,-0.50,180,1.50,-2.25,0,0,1.50,63]],
        ];
        // Detail pembayaran kasir demo per indeks transaksi di atas.
        // QRIS/EDC Bank Jateng = pencatatan mesin bank; 'cash' => uang diterima
        // ('pas' = sebesar nominal tercatat, tanpa kembalian).
        $paymentDetails = [
            0 => ['provider'=>'BRI','notes'=>'Transfer BRI','reference_number'=>'TRF-BRI-20261223-001'],
            1 => ['provider'=>'Bank Jateng','notes'=>'QRIS Bank Jateng','reference_number'=>'QRIS-JTG-20261223-001'],
            2 => ['notes'=>'Pembayaran tunai lunas','cash'=>1000000],
            3 => ['provider'=>'Bank Jateng','notes'=>'QRIS Bank Jateng','reference_number'=>'QRIS-JTG-20261221-002'],
            4 => ['provider'=>'Mandiri','notes'=>'Transfer Mandiri','reference_number'=>'TRF-MDR-20261220-003'],
            5 => ['provider'=>'Bank Jateng','notes'=>'EDC Bank Jateng','reference_number'=>'APPR-482910',
                  'card_type'=>'debit','card_last4'=>'4321'],
            7 => ['notes'=>'Pembayaran tunai (uang pas)','cash'=>'pas'],
            8 => ['notes'=>'Pembayaran tunai (uang pas)','cash'=>'pas'],
            9 => ['provider'=>'BCA','notes'=>'Transfer BCA','reference_number'=>'TRF-BCA-20261205-004'],
        ];
        $paymentAttrs = function (int $i, float $paid, ?string $method) use ($paymentDetails, $admin) {
            $detail = $paymentDetails[$i] ?? [];
            $cash = $detail['cash'] ?? null;
            unset($detail['cash']);
            if ($method === 'tunai') {
                $cashReceived = $cash === 'pas' || $cash === null ? $paid : (float) $cash;
                $detail['cash_received'] = $cashReceived;
                $detail['change_amount'] = max($cashReceived - $paid, 0);
            }
            return array_merge(['amount'=>$paid,'payment_method'=>$method,'user_id'=>$admin->id], $detail);
        };
        foreach ($demo as $i => [$ci,$skus,$daysAgo,$status,$fraction,$discount,$method,$rx]) {
            $date = Carbon::today()->subDays($daysAgo);
            $demoCode = 'TRX-'.$date->format('Ymd').'-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
            $existing = Transaction::where('code',$demoCode)->first();
            if ($existing) {
                // Idempoten: seed ulang tidak menduplikasi transaksi/stok,
                // hanya melengkapi detail pembayaran demo yang masih kosong
                // (termasuk memetakan metode lama 'kartu' menjadi 'edc').
                if ($existing->payment_method === 'kartu') $existing->update(['payment_method'=>'edc']);
                $paidExisting = (float) $existing->paid_amount;
                if ($paidExisting > 0) {
                    $attrs = $paymentAttrs($i, $paidExisting, $method);
                    $payment = $existing->payments()->oldest('id')->first();
                    if (!$payment) {
                        $existing->payments()->create(array_merge($attrs, ['paid_at'=>$date->toDateString()]));
                    } else {
                        $fill = [];
                        foreach (['provider','reference_number','cash_received','change_amount','card_type','card_last4','user_id'] as $field) {
                            if ($payment->{$field} === null && ($attrs[$field] ?? null) !== null) $fill[$field] = $attrs[$field];
                        }
                        if ($payment->payment_method === 'kartu') $fill['payment_method'] = 'edc';
                        if (in_array($payment->notes, ['Lunas','DP / pembayaran awal'], true) && !empty($attrs['notes'])) {
                            $fill['notes'] = $attrs['notes'];
                        }
                        if ($fill) $payment->update($fill);
                    }
                }
                continue;
            }
            $subtotal = collect($skus)->sum(fn($s)=>(float)$products[$s]->selling_price);
            $total = $subtotal - $discount;
            $paid = round($total * $fraction);
            $trx = new Transaction([
                'code'=>$demoCode,
                'customer_id'=>$customers[$ci]->id,'user_id'=>$admin->id,
                'transaction_date'=>$date,'pickup_date'=>$date->copy()->addDays(3),
                'status'=>$status,'subtotal'=>$subtotal,'discount'=>$discount,'total'=>$total,
                'paid_amount'=>$paid,'payment_method'=>$method,
                'od_sph'=>$rx[0],'od_cyl'=>$rx[1],'od_axis'=>$rx[2],'od_add'=>$rx[3],
                'os_sph'=>$rx[4],'os_cyl'=>$rx[5],'os_axis'=>$rx[6],'os_add'=>$rx[7],
                'pd'=>$rx[8] ?: null,'notes'=>'Transaksi contoh (data demo).',
            ]);
            $trx->refreshPaymentStatus(); $trx->save();
            foreach ($skus as $sku) {
                $p = $products[$sku];
                $trx->items()->create(['product_id'=>$p->id,'product_name'=>trim($p->brand.' '.$p->name),
                    'category'=>$p->category_name,'price'=>$p->selling_price,'cost_price'=>$p->purchase_price,
                    'qty'=>1,'subtotal'=>$p->selling_price]);
                $p->decrement('stock');
            }
            if ($paid > 0) $trx->payments()->create(array_merge(
                $paymentAttrs($i, (float) $paid, $method),
                ['paid_at'=>$date->toDateString(),'notes'=>$paymentDetails[$i]['notes']
                    ?? ($fraction >= 1 ? 'Lunas' : 'DP / pembayaran awal')]));
        }
        // Rekam medis demo (idempoten per pelanggan + tanggal pemeriksaan).
        $exams = [
            // [customerIdx, daysAgo, complaint, visusOd, visusOs, rx, recommendation, controlMonths]
            [0, 0, 'Pandangan jauh mulai buram, mata cepat lelah di depan layar.', '6/12', '6/9',
                [-2.25,-0.50,180,null,-2.00,-0.75,170,null,62], 'Lensa anti radiasi bluecut, istirahat mata 20-20-20.', 6],
            [0, 180, 'Kontrol rutin 6 bulan, kacamata lama terasa kurang tajam.', '6/18', '6/12',
                [-2.00,-0.50,180,null,-1.75,-0.50,170,null,62], 'Naik minus 0.25, ganti lensa.', 6],
            [1, 0, 'Sulit membaca tulisan kecil, butuh kacamata progresif.', '6/9', '6/12',
                [-1.50,0,0,1.75,-1.75,-0.25,90,1.75,64], 'Lensa progresif 1.60, adaptasi 1-2 minggu.', 12],
            [2, 1, 'Minus bertambah, silau saat berkendara malam.', '6/18', '6/12',
                [-3.00,-1.00,175,null,-2.75,-0.50,10,null,63], 'Lensa single vision anti silau.', 6],
        ];
        foreach ($exams as [$ci,$daysAgo,$complaint,$visusOd,$visusOs,$rx,$recommendation,$controlMonths]) {
            $date = Carbon::today()->subDays($daysAgo);
            $exam = EyeExamination::where('customer_id',$customers[$ci]->id)
                ->whereDate('examined_at', $date)->first()
                ?? new EyeExamination(['customer_id'=>$customers[$ci]->id,'examined_at'=>$date->toDateString()]);
            $exam->fill(
                ['user_id'=>$admin->id,'complaint'=>$complaint,'visus_od'=>$visusOd,'visus_os'=>$visusOs,
                 'od_sph'=>$rx[0],'od_cyl'=>$rx[1],'od_axis'=>$rx[2],'od_add'=>$rx[3],
                 'os_sph'=>$rx[4],'os_cyl'=>$rx[5],'os_axis'=>$rx[6],'os_add'=>$rx[7],
                 'pd'=>$rx[8] ?: null,'recommendation'=>$recommendation,
                 'notes'=>'Pemeriksaan contoh (data demo).',
                 'next_control_date'=>$date->copy()->addMonths($controlMonths)->toDateString()])->save();
        }
        // Backfill snapshot HPP item demo lama yang belum punya cost_price.
        \App\Models\TransactionItem::where('cost_price', 0)->whereNotNull('product_id')
            ->with('product')->get()->each(function ($item) {
                if ($item->product) $item->update(['cost_price'=>$item->product->purchase_price]);
            });

    }
}

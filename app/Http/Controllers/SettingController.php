<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
class SettingController extends Controller {
    public function profile() {
        return view('settings.profile', ['settings'=>Setting::allValues()]);
    }
    public function updateProfile(Request $request) {
        $data = $request->validate([
            'business_name'=>'required|string|max:150',
            'business_owner'=>'nullable|string|max:150',
            'business_address'=>'nullable|string|max:1000',
            'business_phone'=>'nullable|string|max:30',
            'business_whatsapp'=>'nullable|string|max:30',
            'business_email'=>'nullable|email|max:150',
            'business_hours'=>'nullable|string|max:150',
            'business_npwp'=>'nullable|string|max:50',
        ], ['business_name.required'=>'Nama usaha wajib diisi.','business_email.email'=>'Format email usaha tidak valid.']);
        Setting::setValues($data);
        ActivityLog::record('pengaturan', "Memperbarui profil usaha \"{$data['business_name']}\".");
        return back()->with('success','Profil usaha berhasil disimpan.');
    }
    public function receipt() {
        return view('settings.receipt', ['settings'=>Setting::allValues()]);
    }
    public function updateReceipt(Request $request) {
        $data = $request->validate([
            'receipt_header'=>'nullable|string|max:255',
            'receipt_footer'=>'nullable|string|max:1000',
            'receipt_show_logo'=>'nullable|boolean',
            'receipt_show_address'=>'nullable|boolean',
            'receipt_show_phone'=>'nullable|boolean',
            'receipt_paper_width'=>['required', Rule::in(['58','80'])],
            'logo'=>'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:2048',
            'remove_logo'=>'nullable|boolean',
        ], [
            'logo.image'=>'Logo harus berupa file gambar.',
            'logo.mimes'=>'Format logo harus JPG, PNG, WebP, atau GIF.',
            'logo.max'=>'Ukuran logo maksimal 2 MB.',
            'receipt_paper_width.in'=>'Lebar kertas harus 58mm atau 80mm.',
        ]);
        $values = [
            'receipt_header'=>$data['receipt_header'] ?? '',
            'receipt_footer'=>$data['receipt_footer'] ?? '',
            'receipt_show_logo'=>$request->boolean('receipt_show_logo') ? '1' : '0',
            'receipt_show_address'=>$request->boolean('receipt_show_address') ? '1' : '0',
            'receipt_show_phone'=>$request->boolean('receipt_show_phone') ? '1' : '0',
            'receipt_paper_width'=>$data['receipt_paper_width'],
        ];
        $oldLogo = Setting::getValue('receipt_logo');
        if ($request->hasFile('logo')) {
            // Simpan di storage/app/public/logos, diakses via asset('storage/...')
            // setelah `php artisan storage:link`.
            $path = $request->file('logo')->store('logos', 'public');
            $values['receipt_logo'] = $path;
            if ($oldLogo) Storage::disk('public')->delete($oldLogo);
        } elseif ($request->boolean('remove_logo')) {
            if ($oldLogo) Storage::disk('public')->delete($oldLogo);
            $values['receipt_logo'] = '';
        }
        Setting::setValues($values);
        ActivityLog::record('pengaturan', 'Memperbarui pengaturan struk (header/footer/logo/lebar kertas '.$values['receipt_paper_width'].'mm).');
        return back()->with('success','Pengaturan struk berhasil disimpan.');
    }
}

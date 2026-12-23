<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
class CustomerRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        return ['name'=>'required|string|max:150','phone'=>'nullable|string|max:30',
            'email'=>'nullable|email|max:150','address'=>'nullable|string|max:1000',
            'birth_date'=>'nullable|date|before_or_equal:today','notes'=>'nullable|string|max:1000'];
    }
    public function messages(): array {
        return ['name.required'=>'Nama pelanggan wajib diisi.','email.email'=>'Format email tidak valid.',
            'birth_date.before_or_equal'=>'Tanggal lahir tidak boleh melebihi hari ini.'];
    }
}

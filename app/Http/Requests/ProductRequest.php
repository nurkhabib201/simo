<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class ProductRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        $id = $this->route('product')?->id;
        return ['sku'=>['required','string','max:50', Rule::unique('products','sku')->ignore($id)],
            'name'=>'required|string|max:200','brand'=>'nullable|string|max:100',
            'category_id'=>'required|exists:categories,id',
            'supplier_id'=>'nullable|exists:suppliers,id',
            'purchase_price'=>'required|numeric|min:0','selling_price'=>'required|numeric|min:0',
            // Stok TIDAK diedit langsung: hanya stok awal saat produk baru dibuat,
            // perubahan berikutnya lewat Stok Opname.
            'initial_stock'=>'nullable|integer|min:0',
            'min_stock'=>'required|integer|min:0',
            'unit'=>'nullable|string|max:30','description'=>'nullable|string|max:2000','is_active'=>'nullable|boolean'];
    }
    public function messages(): array {
        return ['sku.required'=>'Kode/SKU wajib diisi.','sku.unique'=>'Kode/SKU sudah dipakai produk lain.',
            'name.required'=>'Nama produk wajib diisi.','category_id.required'=>'Kategori wajib dipilih.',
            'category_id.exists'=>'Kategori tidak ditemukan.','supplier_id.exists'=>'Supplier tidak ditemukan.',
            'purchase_price.required'=>'Harga beli wajib diisi.','selling_price.required'=>'Harga jual wajib diisi.',
            'initial_stock.min'=>'Stok awal tidak boleh negatif.'];
    }
    protected function prepareForValidation(): void {
        $this->merge(['is_active' => $this->boolean('is_active')]);
        if ($this->input('supplier_id') === '') $this->merge(['supplier_id'=>null]);
    }
}

<?php
namespace App\Http\Requests;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
class ProductRequest extends FormRequest {
    public function authorize(): bool { return true; }
    public function rules(): array {
        $id = $this->route('product')?->id;
        return ['sku'=>['required','string','max:50', Rule::unique('products','sku')->ignore($id)],
            'name'=>'required|string|max:200','brand'=>'nullable|string|max:100',
            'category'=>['required', Rule::in(array_keys(Product::CATEGORIES))],
            'purchase_price'=>'required|numeric|min:0','selling_price'=>'required|numeric|min:0',
            'stock'=>'required|integer|min:0','min_stock'=>'required|integer|min:0',
            'unit'=>'nullable|string|max:30','description'=>'nullable|string|max:2000','is_active'=>'nullable|boolean'];
    }
    public function messages(): array {
        return ['sku.required'=>'Kode/SKU wajib diisi.','sku.unique'=>'Kode/SKU sudah dipakai produk lain.',
            'name.required'=>'Nama produk wajib diisi.','category.required'=>'Kategori wajib dipilih.',
            'selling_price.required'=>'Harga jual wajib diisi.','stock.min'=>'Stok tidak boleh negatif.'];
    }
    protected function prepareForValidation(): void {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}

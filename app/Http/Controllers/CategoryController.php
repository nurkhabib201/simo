<?php
namespace App\Http\Controllers;
use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
class CategoryController extends Controller {
    public function index(Request $request) {
        $q = trim((string) $request->query('q'));
        $categories = Category::when($q, fn($query)=>$query->where(fn($w)=>
                $w->where('name','like',"%$q%")->orWhere('description','like',"%$q%")))
            ->withCount('products')->orderBy('name')->paginate(12)->withQueryString();
        return view('categories.index', compact('categories','q'));
    }
    public function create() { return view('categories.form', ['category'=>new Category(['is_active'=>true])]); }
    public function store(Request $request) {
        $data = $this->validated($request);
        $category = Category::create($data);
        ActivityLog::record('kategori', "Menambah kategori \"{$category->name}\".");
        return redirect()->route('categories.index')->with('success','Kategori berhasil ditambahkan.');
    }
    public function show(Category $category) { return redirect()->route('categories.edit', $category); }
    public function edit(Category $category) { return view('categories.form', compact('category')); }
    public function update(Request $request, Category $category) {
        $category->update($this->validated($request, $category));
        ActivityLog::record('kategori', "Memperbarui kategori \"{$category->name}\".");
        return redirect()->route('categories.index')->with('success','Kategori berhasil diperbarui.');
    }
    public function destroy(Category $category) {
        if ($category->products()->exists()) {
            return back()->with('error','Kategori tidak bisa dihapus karena masih dipakai '.$category->products()->count().' produk. Pindahkan produk ke kategori lain dulu, atau nonaktifkan kategori ini.');
        }
        $name = $category->name;
        $category->delete();
        ActivityLog::record('kategori', "Menghapus kategori \"{$name}\".");
        return redirect()->route('categories.index')->with('success','Kategori berhasil dihapus.');
    }
    private function validated(Request $request, ?Category $category = null): array {
        $data = $request->validate([
            'name'=>['required','string','max:100', Rule::unique('categories','name')->ignore($category?->id)],
            'description'=>'nullable|string|max:1000',
            'is_active'=>'nullable|boolean',
        ], ['name.required'=>'Nama kategori wajib diisi.','name.unique'=>'Nama kategori sudah ada.']);
        $data['is_active'] = $request->boolean('is_active');
        // Slug stabil: dibuat dari nama saat pertama kali, tidak berubah saat rename
        // agar kolom string products.category tetap konsisten.
        if (!$category) {
            $base = Str::slug($data['name']) ?: 'kategori';
            $slug = $base; $i = 2;
            while (Category::where('slug',$slug)->exists()) { $slug = $base.'-'.$i; $i++; }
            $data['slug'] = $slug;
        }
        return $data;
    }
}

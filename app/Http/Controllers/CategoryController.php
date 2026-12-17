<?php
namespace App\Http\Controllers;
use App\Models\{Category,Poll};
use App\Http\Requests\{CategoryRequest,AdminRequest};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class CategoryController extends Controller {
    public function index() { return view('admin.categories',['categories'=>Category::withCount('polls')->orderBy('title')->get()]); }
    public function store(CategoryRequest $request) { Category::create($request->validated()); return back()->with('success','Категория создана'); }
    public function update(CategoryRequest $request,Category $category) { $category->update($request->validated()); return back()->with('success','Категория обновлена'); }
    public function destroy(AdminRequest $request,Category $category) {
        DB::transaction(function () use ($category) {
            $category=Category::lockForUpdate()->findOrFail($category->id);
            $count=Poll::withTrashed()->where('category_id',$category->id)->count();
            if ($count) throw ValidationException::withMessages(['category'=>'Нельзя удалить категорию: опросов (включая удалённые) — '.$count]);
            $category->delete();
        });
        return back()->with('success','Категория удалена');
    }
}

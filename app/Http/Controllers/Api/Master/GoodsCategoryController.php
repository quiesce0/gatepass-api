<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreGoodsCategoryRequest;
use App\Http\Requests\Master\UpdateGoodsCategoryRequest;
use App\Http\Resources\GoodsCategoryResource;
use App\Models\GoodsCategory;
use App\Services\GoodsCategoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class GoodsCategoryController extends Controller
{
    public function __construct(private readonly GoodsCategoryService $categories) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,inactive'],
            'per_page' => ['integer', 'min:1', 'max:100'],
        ]);

        $categories = GoodsCategory::query()
            ->addSelect(['permits_count' => DB::table('goods_permits')
                ->join('permits', 'permits.id', '=', 'goods_permits.permit_id')
                ->selectRaw('count(*)')
                ->whereColumn('goods_permits.category_id', 'goods_categories.id')
                ->whereNull('permits.deleted_at')])
            ->when($filters['q'] ?? null, fn (Builder $query, string $search) => $query->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('is_active', $status === 'active'))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate($request->integer('per_page', 25));

        return GoodsCategoryResource::collection($categories);
    }

    public function store(StoreGoodsCategoryRequest $request): JsonResponse
    {
        $category = $this->categories->create($request->validated());

        return $this->resource($category)->response()->setStatusCode(201);
    }

    public function show(GoodsCategory $goodsCategory): GoodsCategoryResource
    {
        return $this->resource($goodsCategory);
    }

    public function update(UpdateGoodsCategoryRequest $request, GoodsCategory $goodsCategory): GoodsCategoryResource
    {
        return $this->resource($this->categories->update($goodsCategory, $request->validated()));
    }

    /** Deletes an unused category, otherwise deactivates it. */
    public function destroy(GoodsCategory $goodsCategory): JsonResponse
    {
        $deleted = $this->categories->destroy($goodsCategory);

        return response()->json([
            'deleted' => $deleted,
            'message' => $deleted
                ? 'Kategori dihapus.'
                : 'Kategori sudah dipakai, sehingga hanya dinonaktifkan.',
        ]);
    }

    private function resource(GoodsCategory $category): GoodsCategoryResource
    {
        $category->setAttribute(
            'permits_count',
            DB::table('goods_permits')
                ->join('permits', 'permits.id', '=', 'goods_permits.permit_id')
                ->where('goods_permits.category_id', $category->id)
                ->whereNull('permits.deleted_at')
                ->count(),
        );

        return new GoodsCategoryResource($category);
    }
}


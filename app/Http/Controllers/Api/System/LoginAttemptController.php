<?php

namespace App\Http\Controllers\Api\System;

use App\Http\Controllers\Controller;
use App\Http\Resources\LoginAttemptResource;
use App\Models\LoginAttempt;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LoginAttemptController extends Controller
{
    /**
     * List login attempts with totals over the same filtered set.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            "per_page" => ["integer", "min:1", "max:100"],
            "q" => ["nullable", "string", "max:100"],
            "status" => ["nullable", "in:success,failed"],
            "from" => ["nullable", "date"],
            "to" => ["nullable", "date", "after_or_equal:from"],
            "sort" => ["nullable", "in:newest,oldest,identifier_asc,identifier_desc"],
        ]);

        $search = $request->string("q")->trim()->toString();

        $query = LoginAttempt::query()
            ->when($search !== "", fn(Builder $query) => $query->where("identifier", "like", "%" . addcslashes($search, "%_\\") . "%"))
            ->when($request->input("status"), fn(Builder $query, string $status) => $query->where("is_success", $status === "success"))
            ->when($request->date("from"), fn(Builder $query, $from) => $query->where("attempted_at", ">=", $from->startOfDay()))
            ->when($request->date("to"), fn(Builder $query, $to) => $query->where("attempted_at", "<=", $to->endOfDay()));

        $sorted = clone $query;

        match ($request->input("sort")) {
            "oldest" => $sorted->oldest("attempted_at")->oldest("id"),
            "identifier_asc" => $sorted->orderBy("identifier")->latest("attempted_at")->latest("id"),
            "identifier_desc" => $sorted->orderByDesc("identifier")->latest("attempted_at")->latest("id"),
            default => $sorted->latest("attempted_at")->latest("id"),
        };

        return LoginAttemptResource::collection($sorted->paginate($request->integer("per_page", 25)))
            ->additional(["summary" => $this->summary($query)]);
    }

    /**
     * @param Builder<LoginAttempt> $query
     * @return array{total: int, success: int, failed: int, unique_users: int}
     */
    private function summary(Builder $query): array
    {
        $row = $query
            ->toBase()
            ->selectRaw(
                "count(*) as total,
                coalesce(sum(is_success), 0) as success,
                coalesce(sum(not is_success), 0) as failed,
                count(distinct user_id) as unique_users",
            )
            ->first();

        return [
            "total" => (int) $row->total,
            "success" => (int) $row->success,
            "failed" => (int) $row->failed,
            "unique_users" => (int) $row->unique_users,
        ];
    }
}

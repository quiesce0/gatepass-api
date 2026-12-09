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
     * List login attempts, newest first, with totals over the same set.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            "per_page" => ["integer", "min:1", "max:100"],
            "q" => ["nullable", "string", "max:100"],
            "status" => ["nullable", "in:success,failed"],
            "from" => ["nullable", "date"],
            "to" => ["nullable", "date", "after_or_equal:from"],
            "sort" => ["nullable", "in:newest,oldest,username_asc,username_desc"],
        ]);

        $query = LoginAttempt::query();

        if ($q = $request->string("q")->trim()->toString()) {
            $query->where("username", "like", "%{$q}%");
        }

        if ($request->input("status") === "success") {
            $query->where("is_success", true);
        }

        if ($request->input("status") === "failed") {
            $query->where("is_success", false);
        }

        if ($request->filled("from")) {
            $query->whereDate("attempted_at", ">=", $request->date("from"));
        }

        if ($request->filled("to")) {
            $query->whereDate("attempted_at", "<=", $request->date("to"));
        }

        $attempts = (clone $query)
            ->when(
                $request->input("sort", "newest"),
                fn(Builder $q, string $sort) => match ($sort) {
                    "oldest" => $q->oldest("attempted_at")->oldest("id"),
                    "username_asc" => $q->orderBy("username")->latest("attempted_at"),
                    "username_desc" => $q->orderByDesc("username")->latest("attempted_at"),
                    default => $q->latest("attempted_at")->latest("id"),
                },
            )
            ->paginate($request->integer("per_page", 25));

        return LoginAttemptResource::collection($attempts)->additional([
            "summary" => $this->summary($query),
        ]);
    }

    /**
     * Generate login attempt summary.
     *
     * @param Builder $query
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

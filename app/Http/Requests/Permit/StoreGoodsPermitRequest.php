<?php

namespace App\Http\Requests\Permit;

use App\Enums\OwnershipStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGoodsPermitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'requester_id' => ['required', 'uuid', Rule::exists('employees', 'id')->withoutTrashed()],
            'category_id' => ['required', 'uuid', Rule::exists('goods_categories', 'id')->withoutTrashed()],
            'planned_out_at' => ['required', 'date_format:Y-m-d H:i', 'after_or_equal:today'],
            'planned_return_at' => ['nullable', 'date_format:Y-m-d H:i', 'after:planned_out_at'],
            'purpose' => ['required', 'string', 'max:500'],
            'ownership_status' => ['required', Rule::enum(OwnershipStatus::class)],
            'borrow_note' => ['nullable', 'string', 'max:255'],
            'vehicle_plate_no' => ['nullable', 'string', 'max:20'],
            'vehicle_driver' => ['nullable', 'string', 'max:100'],
            'items' => ['sometimes', 'array', 'max:20'],
            'items.*.item_name' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'string', 'max:50'],
            'photos' => ['sometimes', 'array', 'max:5'],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'planned_out_at.after_or_equal' => 'Tanggal keluar tidak boleh sebelum hari ini.',
            'planned_return_at.after' => 'Waktu kembali harus setelah waktu keluar.',
            'photos.max' => 'Foto maksimal 5.',
            'photos.*.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
            'photos.*.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }
}

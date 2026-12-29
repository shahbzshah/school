<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RemainingLeaveResource extends JsonResource
{
    /**
     * Precomputed approved-leave day totals keyed by leave_define_id.
     * Set once per request by the controller to avoid N+1 queries.
     *
     * @var array<int, int|float>
     */
    protected static array $approvedDaysMap = [];

    public static function setApprovedDaysMap(array $map): void
    {
        self::$approvedDaysMap = $map;
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $approved_leaves = self::$approvedDaysMap[$this->id] ?? 0;

        $remaining_days = $this->days - $approved_leaves;

        return [
            'id' => (int) $this->id,
            'leave_type' => (string) @$this->leaveType->type,
            'remaining_days' => (int) $remaining_days >= 0 ? $remaining_days : 0,
        ];
    }
}

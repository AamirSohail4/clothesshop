<?php

namespace App\Models;

use App\Enums\DeliveryChallanStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliveryChallan extends Model
{
    use HasFactory;

    protected $fillable = [
        'challan_no',
        'sale_id',
        'challan_date',
        'status',
        'driver_name',
        'vehicle_no',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'challan_date' => 'date',
            'status' => DeliveryChallanStatus::class,
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(DeliveryChallanLine::class);
    }

    #[Scope]
    protected function draft(Builder $query): void
    {
        $query->where('status', DeliveryChallanStatus::Draft);
    }

    #[Scope]
    protected function status(Builder $query, DeliveryChallanStatus $status): void
    {
        $query->where('status', $status);
    }
}

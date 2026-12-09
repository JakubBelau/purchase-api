<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'sku', 'price_cents', 'stock'];

    protected function casts(): array
    {
        return ['price_cents' => 'integer', 'stock' => 'integer'];
    }
}

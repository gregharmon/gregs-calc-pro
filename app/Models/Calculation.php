<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Persisted calculator history entry tied to a browser session.
 *
 * Why: this model represents user-visible history and supports soft deletes so "clear" and
 * single-row deletes are reversible/auditable at the database level if needed.
 * Example: clearing history hides rows from normal queries, but soft-deleted records remain
 * recoverable via `withTrashed()` for diagnostics.
 */
class Calculation extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Attributes that can be mass-assigned when creating history entries.
     *
     * Why: explicit allow-listing prevents accidental mass-assignment of unintended columns.
     * Example: `expression` is assignable, but undeclared attributes like `is_admin` are ignored.
     *
     * @var list<string>
     */
    protected $fillable = [
        'session_id',
        'expression',
        'result',
    ];
}

<?php

namespace App\Services;

use App\Models\BorrowRequest;
use App\Models\Item;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Concurrency rules shared by every state-changing service.
 *
 * Locks are always taken in the same order (borrower, then request, then items by
 * id) so two transactions cannot deadlock by grabbing them in opposite orders.
 * Take all locks BEFORE any plain SELECT inside the transaction.
 */
trait LocksRows
{
    /** Retries the callback if the database reports a deadlock. */
    protected function atomic(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback) {
            $this->lockSqliteDatabase();

            return $callback();
        }, 3);
    }

    /**
     * SQLite ignores SELECT ... FOR UPDATE, and Laravel only honours
     * `transaction_mode` on PHP 8.4+. A write that matches no rows takes the
     * database write lock up front, so competing requests queue (busy_timeout)
     * instead of reading the same state and then failing with "database is locked".
     */
    private function lockSqliteDatabase(): void
    {
        if (DB::getDriverName() === 'sqlite' && DB::transactionLevel() === 1) {
            DB::table('settings')->where('key', '')->update(['key' => '']);
        }
    }

    protected function lockUser(int $id): User
    {
        return User::query()->lockForUpdate()->findOrFail($id);
    }

    protected function lockRequest(int $id): BorrowRequest
    {
        $request = BorrowRequest::query()->lockForUpdate()->findOrFail($id);
        $request->setRelation('lines', $request->lines()->lockForUpdate()->orderBy('id')->get());

        return $request;
    }

    /**
     * @param  iterable<int>  $ids
     * @return Collection<int, Item> keyed by id, soft-deleted rows included
     */
    protected function lockItems(iterable $ids): Collection
    {
        return Item::withTrashed()->whereKey(collect($ids)->sort()->values())
            ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
    }
}

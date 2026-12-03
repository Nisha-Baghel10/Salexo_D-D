<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Hands out the next number of a sequence (invoice numbers, order references).
 *
 * How duplicates are prevented:
 * 1. ensure() creates the counter row for a (type, prefix) with INSERT IGNORE in
 *    its own statement, BEFORE any locking transaction. (Creating the row inside
 *    competing transactions can deadlock when two first payments of a new prefix
 *    arrive together.)
 * 2. next() reads the row with SELECT ... FOR UPDATE inside a transaction, so
 *    concurrent requests queue up and each gets the following number.
 * 3. When next() runs inside an outer transaction (invoice creation during payment
 *    activation) the row lock is held until that transaction commits, so a
 *    rolled-back payment does not consume an invoice number.
 * 4. Database errors (e.g. a deadlock) are never swallowed: the whole
 *    transaction fails instead of continuing without the lock.
 * 5. The unique keys on clinic_invoices (invoice_number, prefix+sequence) are the last line of defence.
 */
class SequenceService
{
    /** Make sure the counter row exists. Call this outside of (before) the transaction that uses next(). */
    public function ensure(string $type, string $prefix, int $startAt = 1): void
    {
        $exists = DocumentSequence::where('sequence_type', $type)->where('prefix', $prefix)->exists();

        if (!$exists) {
            DocumentSequence::query()->insertOrIgnore([
                'sequence_type' => $type,
                'prefix' => $prefix,
                'last_number' => max(1, $startAt) - 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function next(string $type, string $prefix, int $startAt = 1): int
    {
        $startAt = max(1, $startAt);

        if (DB::transactionLevel() === 0) {
            $this->ensure($type, $prefix, $startAt);
        }

        return DB::transaction(function () use ($type, $prefix, $startAt) {
            $row = $this->lockedRow($type, $prefix);

            if (!$row) {
                // Caller did not ensure() the row first (should not happen); create it now.
                $this->ensure($type, $prefix, $startAt);
                $row = $this->lockedRow($type, $prefix);
            }

            if (!$row) {
                throw new RuntimeException("Sequence [{$type}/{$prefix}] could not be locked.");
            }

            // A higher starting number set by the Super Admin moves the counter forward (never backwards).
            $last = max($row->last_number, $startAt - 1);
            $row->last_number = $last + 1;
            $row->save();

            return $row->last_number;
        });
    }

    /** Number the next call would return (for previews on the Settings page). */
    public function peek(string $type, string $prefix, int $startAt = 1): int
    {
        $last = (int) DocumentSequence::where('sequence_type', $type)->where('prefix', $prefix)->value('last_number');

        return max($last, max(1, $startAt) - 1) + 1;
    }

    private function lockedRow(string $type, string $prefix): ?DocumentSequence
    {
        return DocumentSequence::where('sequence_type', $type)
            ->where('prefix', $prefix)
            ->lockForUpdate()
            ->first();
    }
}

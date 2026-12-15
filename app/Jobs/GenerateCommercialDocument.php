<?php

namespace App\Jobs;

use App\Actions\Documents\CommercialDocuments;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GenerateCommercialDocument implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(private readonly int $transaction, private readonly ?int $revision = null) {}

    public static function schedule(int $transaction, ?int $revision = null): void
    {
        DB::afterCommit(static function () use ($transaction, $revision): void {
            rescue(static function () use ($transaction, $revision): void {
                self::dispatch($transaction, $revision);
            });
        });
    }

    public function handle(CommercialDocuments $documents): void
    {
        try {
            if ($this->revision === null) {
                $documents->receipt($this->transaction);
            } else {
                $documents->purchaseOrder($this->transaction, $this->revision);
            }
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 404) {
                throw $exception;
            }
        }
    }
}

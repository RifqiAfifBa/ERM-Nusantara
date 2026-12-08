<?php

namespace App\Services;

use App\Models\Appointment;
use App\Support\ClinicCatalog;

/**
 * Menghasilkan nomor antrean berhuruf, misalnya A-05, per poliklinik dan tanggal.
 */
class QueueNumberService
{
    public function __construct(private readonly ClinicCatalog $catalog) {}

    public function next(string $polyclinicName): string
    {
        $letter = $this->catalog->letterFor($polyclinicName);
        $sequence = Appointment::query()
            ->whereDate('visit_date', today())
            ->where('polyclinic_name', $polyclinicName)
            ->count() + 1;

        do {
            $queueNumber = $letter.'-'.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Appointment::query()
            ->whereDate('visit_date', today())
            ->where('queue_number', $queueNumber)
            ->exists());

        return $queueNumber;
    }
}
